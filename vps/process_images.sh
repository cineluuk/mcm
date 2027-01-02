#!/bin/bash
# Läuft auf dem Infomaniak-VPS, nicht auf dem Webhosting.
# Die Kamera legt .ARW, .JPG oder .JPEG in uploads/clubs/<slug>/ ab.
# RAW wird entwickelt. Kamera-JPEGs werden in einem FFmpeg-Durchlauf
# entrauscht, bei Bedarf farblich angepasst und auf Galeriegrösse gebracht.
#
# Zugangsdaten liegen in /home/ubuntu/.mcm-ftp.env (nicht ins Git).

set -euo pipefail
export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"

ROOT="/var/www/cineluuk-mcm"
INPUT_CLUBS="$ROOT/uploads/clubs"
OUTPUT="$ROOT/uploads/processed"
LUTS="$ROOT/luts"
LOCK="/tmp/cineluuk-mcm-processing.lock"
ENV_FILE="/home/ubuntu/.mcm-ftp.env"
LOG_PREFIX="[mcm-photo]"
ONCE=0
LUT_SYNC_EVERY=180
LAST_LUT_SYNC=0
PENDING_RETRY_EVERY=20
LAST_PENDING_RETRY=0
STAMP_DIR="$OUTPUT/.uploaded"
PHOTO_TTL_MINUTES=$((48 * 60))
CLEANUP_EVERY=60
LAST_CLEANUP=0

if [ "${1:-}" = "--once" ]; then
    ONCE=1
fi

mkdir -p "$OUTPUT" "$INPUT_CLUBS" "$LUTS" "$STAMP_DIR"

exec 9>"$LOCK"
if ! flock -n 9; then
    echo "$LOG_PREFIX Worker läuft bereits."
    exit 0
fi

if [ -f "$ENV_FILE" ]; then
    # shellcheck disable=SC1090
    source "$ENV_FILE"
fi

log() {
    echo "$LOG_PREFIX $*"
}

photo_expired() {
    local mtime
    mtime=$(stat -c%Y -- "$1" 2>/dev/null) || return 1
    [ "$(( $(date +%s) - mtime ))" -ge "$((PHOTO_TTL_MINUTES * 60))" ]
}

camera_uploads() {
    find "$INPUT_CLUBS" -mindepth 2 -maxdepth 2 -type f \
        \( -iname '*.arw' -o -iname '*.jpg' -o -iname '*.jpeg' \) "$@"
}

cleanup_expired_photos() {
    local now stamp
    now=$(date +%s)
    if [ $((now - LAST_CLEANUP)) -lt "$CLEANUP_EVERY" ]; then
        return 0
    fi
    LAST_CLEANUP=$now

    # find rounds down to whole minutes, so +2879 starts at 48 hours.
    if ! camera_uploads -mmin "+$((PHOTO_TTL_MINUTES - 1))" -delete; then
        log "Alte Kamera-Uploads konnten nicht vollständig bereinigt werden."
    fi
    if ! find "$OUTPUT" -maxdepth 1 -type f \( -iname '*.jpg' -o -iname '*.jpeg' -o -name '.camera-jpeg-*.part' \) \
        -mmin "+$((PHOTO_TTL_MINUTES - 1))" -delete; then
        log "Alte JPEG-Dateien konnten nicht vollständig bereinigt werden."
    fi
    for stamp in "$STAMP_DIR/"*.[jJ][pP][gG] "$STAMP_DIR/"*.[jJ][pP][eE][gG]; do
        [ -f "$stamp" ] || continue
        [ ! -f "$OUTPUT/${stamp##*/}" ] || continue
        rm -f -- "$stamp" || log "Verwaiste Upload-Markierung konnte nicht gelöscht werden."
    done
}

have_ftp() {
    [ -n "${FTP_HOST:-}" ] && [ -n "${FTP_USER:-}" ] && [ -n "${FTP_PASS:-}" ]
}

sync_luts() {
    local now cube club built
    now=$(date +%s)
    if [ $((now - LAST_LUT_SYNC)) -lt "$LUT_SYNC_EVERY" ]; then
        return 0
    fi
    LAST_LUT_SYNC=$now
    have_ftp || return 0

    lftp -u "$FTP_USER","$FTP_PASS" "$FTP_HOST" -e "mirror --delete --only-newer /data/luts $LUTS; bye" >/dev/null || true

    shopt -s nullglob
    for cube in "$LUTS"/*.cube; do
        club=$(basename "$cube" .cube)
        built="$LUTS/${club}-hald.png"
        if [ ! -f "$built" ] || [ "$cube" -nt "$built" ]; then
            if python3 "$ROOT/build_luts.py" "$cube" "$built"; then
                log "LUT vorbereitet: $club"
            else
                rm -f "$built"
                log "LUT unlesbar: $club"
            fi
        fi
        if [ -f "$built" ]; then
            lftp -u "$FTP_USER","$FTP_PASS" "$FTP_HOST" -e "put '$built' -o /data/luts/${club}-hald.png; bye" >/dev/null || true
        fi
    done
    for built in "$LUTS"/*-hald.png; do
        club=$(basename "$built" -hald.png)
        if [ ! -f "$LUTS/${club}.cube" ]; then
            rm -f "$built"
        fi
    done
    shopt -u nullglob
}

file_ready() {
    local file="$1"
    local size age now mtime min_size=0
    [ -f "$file" ] || return 1
    case "$file" in
        *.[aA][rR][wW]) min_size=100000 ;;
        *.[jJ][pP][gG]|*.[jJ][pP][eE][gG]) min_size=8000 ;;
    esac
    size=$(stat -c%s "$file" 2>/dev/null || echo 0)
    [ "$size" -gt "$min_size" ] || return 1
    now=$(date +%s)
    mtime=$(stat -c%Y "$file" 2>/dev/null || echo 0)
    age=$((now - mtime))
    [ "$age" -ge 2 ] && [ "$age" -lt "$((PHOTO_TTL_MINUTES * 60))" ]
}

read_iso() {
    local file="$1"
    local iso=""
    if command -v exiftool >/dev/null 2>&1; then
        iso=$(exiftool -s -s -s -ISO "$file" 2>/dev/null | awk '{print $1}')
    fi
    if ! [[ "$iso" =~ ^[0-9]+$ ]]; then
        iso=$(identify -format '%[EXIF:PhotographicSensitivity]' "$file" 2>/dev/null | awk '{print $1}')
    fi
    if ! [[ "$iso" =~ ^[0-9]+$ ]]; then
        iso=$(identify -format '%[EXIF:ISOSpeedRatings]' "$file" 2>/dev/null | awk '{print $1}')
    fi
    if ! [[ "$iso" =~ ^[0-9]+$ ]]; then
        iso=1600
    fi
    echo "$iso"
}

denoise_filter() {
    local iso="$1"
    if [ "$iso" -le 400 ]; then
        echo "unsharp=5:5:0.4"
    elif [ "$iso" -le 800 ]; then
        echo "hqdn3d=1.6:2.2:3:4,unsharp=5:5:0.45"
    elif [ "$iso" -le 1600 ]; then
        echo "hqdn3d=2.6:3.2:4.5:5.5,unsharp=5:5:0.45"
    elif [ "$iso" -le 3200 ]; then
        echo "hqdn3d=4:4.6:6:7,unsharp=5:5:0.4"
    elif [ "$iso" -le 6400 ]; then
        echo "hqdn3d=6:6.5:8.5:9.5,unsharp=5:5:0.35"
    elif [ "$iso" -le 12800 ]; then
        echo "hqdn3d=8.5:9:11:12,unsharp=5:5:0.3"
    else
        echo "hqdn3d=10:10:13:14,unsharp=5:5:0.25"
    fi
}

apply_denoise() {
    local src="$1"
    local iso="$2"
    local tmp="${src%.jpg}.denoise.jpg"
    local filter
    filter=$(denoise_filter "$iso")
    if ffmpeg -y -loglevel error -i "$src" -vf "$filter" -q:v 2 -frames:v 1 "$tmp" && [ -f "$tmp" ]; then
        mv "$tmp" "$src"
        log "Entrauschen ISO ${iso}: $filter"
        return 0
    fi
    rm -f "$tmp"
    log "Entrauschen fehlgeschlagen, JPEG bleibt unverändert."
    return 0
}

apply_lut() {
    local src="$1"
    local slug="$2"
    local cube="$LUTS/${slug}.cube"
    local graded="${src%.jpg}.lut.jpg"
    [ -f "$cube" ] || return 0
    if ffmpeg -y -loglevel error -i "$src" -vf "lut3d=${cube}" -q:v 2 -frames:v 1 "$graded" && [ -f "$graded" ]; then
        mv "$graded" "$src"
        log "LUT angewendet: $slug"
    else
        rm -f "$graded"
        log "LUT fehlgeschlagen: $slug"
    fi
}

render_camera_jpeg() {
    local source="$1" target="$2" filters="$3"
    ffmpeg -y -loglevel error -xerror \
        -f image2 -pattern_type none -c:v mjpeg -i "$source" \
        -vf "$filters" -frames:v 1 -c:v mjpeg -q:v 2 -map_metadata -1 \
        -f image2 -update 1 "$target" && [ -s "$target" ]
}

process_camera_jpeg() {
    local source="$1" out="$2" iso="$3" slug="$4"
    local tmp="$OUTPUT/.camera-jpeg-${out##*/}.part"
    local cube="$LUTS/$slug.cube"
    local denoise resize
    denoise=$(denoise_filter "$iso")
    resize="scale='min(2560,iw)':'min(2560,ih)':force_original_aspect_ratio=decrease"

    if [ -f "$cube" ]; then
        if render_camera_jpeg "$source" "$tmp" "$denoise,lut3d=$cube,$resize"; then
            mv -f -- "$tmp" "$out" || return 1
            log "LUT angewendet: $slug"
            return 0
        fi
        log "JPEG mit LUT fehlgeschlagen: $slug. Neuer Versuch ohne LUT."
    fi
    if render_camera_jpeg "$source" "$tmp" "$denoise,$resize"; then
        mv -f -- "$tmp" "$out"
        return $?
    fi

    rm -f -- "$tmp"
    return 1
}

resize_gallery_jpeg() {
    local src="$1"
    local max=2560
    local width height tmp
    [ -f "$src" ] || return 1
    width=$(identify -format '%w' "$src" 2>/dev/null || echo 0)
    height=$(identify -format '%h' "$src" 2>/dev/null || echo 0)
    if [ "$width" -le "$max" ] && [ "$height" -le "$max" ]; then
        return 0
    fi
    tmp="${src%.jpg}.resize.jpg"
    if command -v convert >/dev/null 2>&1; then
        if convert "$src" -auto-orient -resize "${max}x${max}>" -quality 88 "$tmp" && [ -f "$tmp" ]; then
            touch -r "$src" "$tmp"
            mv "$tmp" "$src"
            rm -f "$(stamp_path "$src")"
            log "JPEG verkleinert auf max. ${max}px: $(basename "$src")"
            return 0
        fi
    elif command -v ffmpeg >/dev/null 2>&1; then
        if ffmpeg -y -loglevel error -i "$src" -vf "scale='min(${max},iw)':'min(${max},ih)':force_original_aspect_ratio=decrease" -q:v 3 -frames:v 1 "$tmp" && [ -f "$tmp" ]; then
            touch -r "$src" "$tmp"
            mv "$tmp" "$src"
            rm -f "$(stamp_path "$src")"
            log "JPEG verkleinert auf max. ${max}px: $(basename "$src")"
            return 0
        fi
    fi
    rm -f "$tmp"
    log "JPEG-Verkleinerung fehlgeschlagen: $(basename "$src")"
    return 1
}

stamp_path() {
    echo "$STAMP_DIR/$(basename "$1")"
}

mark_uploaded() {
    mkdir -p "$STAMP_DIR"
    touch "$(stamp_path "$1")"
}

remote_jpeg_size() {
    local remote_name="$1"
    python3 - "$ENV_FILE" "${FTP_REMOTE_DIR:-/uploads/processed}" "$remote_name" <<'PY'
import ftplib
import ssl
import sys
from pathlib import Path

env_file, remote_dir, remote_name = sys.argv[1], sys.argv[2], sys.argv[3]
values = {}
path = Path(env_file)
if path.is_file():
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        values[key.strip()] = value.strip().strip('"').strip("'")

host = values.get("FTP_HOST", "")
user = values.get("FTP_USER", "")
password = values.get("FTP_PASS", "")
if not host or not user or not password:
    print(-1)
    raise SystemExit(0)

remote = remote_dir.rstrip("/") + "/" + remote_name
try:
    ftp = ftplib.FTP_TLS(context=ssl.create_default_context(), timeout=30)
    ftp.connect(host, 21)
    ftp.login(user, password)
    ftp.prot_p()
    ftp.set_pasv(True)
    ftp.voidcmd("TYPE I")
    size = ftp.size(remote)
    print(size if size is not None else -1)
    ftp.quit()
except Exception:
    print(-1)
PY
}

gallery_has_file() {
    local src="$1"
    local local_size remote_size
    [ -f "$src" ] || return 1
    have_ftp || return 1
    if [ -f "$(stamp_path "$src")" ]; then
        return 0
    fi
    local_size=$(stat -c%s "$src" 2>/dev/null || echo 0)
    remote_size=$(remote_jpeg_size "$(basename "$src")" 2>/dev/null || echo -1)
    if [ "$local_size" -gt 0 ] && [ "$remote_size" = "$local_size" ]; then
        mark_uploaded "$src"
        return 0
    fi
    return 1
}

upload_gallery() {
    local src="$1"
    local remote_dir="${FTP_REMOTE_DIR:-/uploads/processed}"
    have_ftp || {
        log "Kein FTP konfiguriert. JPG bleibt nur auf dem VPS."
        return 1
    }
    # Publish the final JPG only after a complete transfer to the web host.
    if ! lftp -u "$FTP_USER","$FTP_PASS" "$FTP_HOST" -e "
        set cmd:fail-exit yes;
        set xfer:use-temp-file yes;
        set xfer:temp-file-name '.camera-*.part';
        cd '$remote_dir';
        put '$src';
        bye
    "; then
        return 1
    fi
    if gallery_has_file "$src"; then
        mark_uploaded "$src"
        return 0
    fi
    log "Upload nicht bestätigt: $(basename "$src")"
    return 1
}

finish_if_uploaded() {
    local file="$1"
    local out="$2"
    local label="$3"
    if gallery_has_file "$out"; then
        rm -f "$file" || true
        log "Bereits in der Galerie: $label"
        return 0
    fi
    log "Upload erneut versuchen: $(basename "$out")"
    if ! upload_gallery "$out"; then
        log "Upload fehlgeschlagen: $(basename "$out")"
        return 1
    fi
    log "Upload zur Gallery: $(basename "$out")"
    rm -f "$file" || true
    return 0
}

retry_pending_uploads() {
    local now src
    now=$(date +%s)
    if [ $((now - LAST_PENDING_RETRY)) -lt "$PENDING_RETRY_EVERY" ]; then
        return 0
    fi
    LAST_PENDING_RETRY=$now
    have_ftp || return 0

    shopt -s nullglob
    for src in "$OUTPUT"/*.jpg "$OUTPUT"/*.JPG "$OUTPUT"/*.jpeg "$OUTPUT"/*.JPEG; do
        [ -f "$src" ] || continue
        if photo_expired "$src"; then
            continue
        fi
        resize_gallery_jpeg "$src" || true
        if gallery_has_file "$src"; then
            continue
        fi
        log "Upload erneut versuchen: $(basename "$src")"
        if upload_gallery "$src"; then
            log "Upload zur Gallery: $(basename "$src")"
        else
            log "Upload fehlgeschlagen: $(basename "$src")"
        fi
    done
    shopt -u nullglob
}

develop_raw_photo() {
    local file="$1" out="$2" iso="$3" slug="$4"
    local filename="${file##*/}"
    if ! darktable-cli "$file" "$out" --core --conf plugins/imageio/format/jpeg/quality=92; then
        log "Fehler: darktable für $filename"
        rm -f "$out"
        return 1
    fi
    if [ ! -f "$out" ]; then
        log "Fehler: JPG wurde nicht erstellt für $filename"
        return 1
    fi

    apply_denoise "$out" "$iso"
    apply_lut "$out" "$slug"
    if command -v exiftool >/dev/null 2>&1; then
        exiftool -overwrite_original -TagsFromFile "$file" -all:all "$out" >/dev/null || true
    fi
    resize_gallery_jpeg "$out" || true
}

process_one() {
    local file="$1"
    local slug filename name out iso start format
    slug=$(basename "$(dirname "$file")")
    filename="${file##*/}"
    name="${filename%.*}"
    case "$filename" in
        *.[aA][rR][wW]) format=RAW ;;
        *.[jJ][pP][gG]|*.[jJ][pP][eE][gG])
            format=JPEG
            name="CAMJPEG_${name//[^a-zA-Z0-9._-]/_}"
            ;;
        *) return 1 ;;
    esac
    out="$OUTPUT/${slug}__${name}.jpg"
    start=$(date +%s)

    if [ -f "$out" ] && photo_expired "$out"; then
        rm -f -- "$out" "$(stamp_path "$out")" || return 1
    fi
    if [ -f "$out" ]; then
        resize_gallery_jpeg "$out" || true
        finish_if_uploaded "$file" "$out" "$slug/$filename"
        return $?
    fi

    iso=$(read_iso "$file")
    log "Starte $format-Verarbeitung: $slug/$filename ISO $iso"
    if [ "$format" = JPEG ]; then
        if ! process_camera_jpeg "$file" "$out" "$iso" "$slug"; then
            log "Fehler: Kamera-JPEG konnte nicht verarbeitet werden: $filename"
            return 1
        fi
    else
        develop_raw_photo "$file" "$out" "$iso" "$slug" || return 1
    fi

    if ! upload_gallery "$out"; then
        log "Upload fehlgeschlagen: $name.jpg"
        return 1
    fi
    log "Upload zur Gallery: ${slug}__${name}.jpg"

    rm -f "$file" || true
    log "Fertig in $(( $(date +%s) - start ))s: $slug/$filename"
}

process_queue() {
    local entry file failed=0
    while IFS= read -r -d '' entry; do
        cleanup_expired_photos
        file="${entry#* }"
        if file_ready "$file" && ! process_one "$file"; then
            failed=1
        fi
    done < <(camera_uploads -printf '%T@ %p\0' | sort -z -n)
    return "$failed"
}

log "Worker gestartet."
sync_luts || true

while true; do
    cleanup_expired_photos
    if [ "$ONCE" -eq 1 ]; then
        process_queue
        exit
    fi
    process_queue || sleep 2
    retry_pending_uploads || true
    sync_luts || true
    sleep 1
done
