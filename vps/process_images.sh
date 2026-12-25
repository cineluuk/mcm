#!/bin/bash
# Läuft auf dem Infomaniak-VPS, nicht auf dem Webhosting.
# Sony legt .ARW in uploads/clubs/<slug>/ ab.
# Der Worker wartet auf fertige Dateien, entrauscht nach ISO,
# legt die Club-LUT auf, schreibt JPEG und lädt es in die Galerie.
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

if [ "${1:-}" = "--once" ]; then
    ONCE=1
fi

mkdir -p "$OUTPUT" "$INPUT_CLUBS" "$LUTS"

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
    local size age now mtime
    [ -f "$file" ] || return 1
    size=$(stat -c%s "$file" 2>/dev/null || echo 0)
    [ "$size" -gt 100000 ] || return 1
    now=$(date +%s)
    mtime=$(stat -c%Y "$file" 2>/dev/null || echo 0)
    age=$((now - mtime))
    [ "$age" -ge 2 ]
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

upload_gallery() {
    local src="$1"
    local remote_dir="${FTP_REMOTE_DIR:-/uploads/processed}"
    have_ftp || {
        log "Kein FTP konfiguriert. JPG bleibt nur auf dem VPS."
        return 0
    }
    lftp -u "$FTP_USER","$FTP_PASS" "$FTP_HOST" -e "cd $remote_dir; put '$src'; bye"
}

next_ready_file() {
    local candidate
    while IFS= read -r candidate; do
        [ -n "$candidate" ] || continue
        if file_ready "$candidate"; then
            echo "$candidate"
            return 0
        fi
    done < <(find "$INPUT_CLUBS" -mindepth 2 -maxdepth 2 \( -iname "*.ARW" -o -iname "*.arw" \) -type f -printf '%T@ %p\n' 2>/dev/null | sort -n | awk '{ $1=""; sub(/^ /, ""); print }')
    return 1
}

process_one() {
    local file="$1"
    local slug filename name out iso start
    slug=$(basename "$(dirname "$file")")
    filename=$(basename "$file")
    name="${filename%.*}"
    out="$OUTPUT/${slug}__${name}.jpg"
    start=$(date +%s)

    if [ -f "$out" ]; then
        log "Bereits verarbeitet: $slug/$filename"
        rm -f "$file" || true
        return 0
    fi

    iso=$(read_iso "$file")
    log "Starte Verarbeitung: $slug/$filename ISO ${iso}"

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

    if ! upload_gallery "$out"; then
        log "Upload fehlgeschlagen: $name.jpg"
        return 1
    fi
    log "Upload zur Gallery: ${slug}__${name}.jpg"

    rm -f "$file" || true
    log "Fertig in $(( $(date +%s) - start ))s: $slug/$filename"
}

process_queue() {
    local file processed=0
    while file=$(next_ready_file); do
        if process_one "$file"; then
            processed=$((processed + 1))
        else
            sleep 2
            break
        fi
    done
    return 0
}

log "Worker gestartet."
sync_luts || true

while true; do
    if next_ready_file >/dev/null; then
        process_queue
        continue
    fi
    sync_luts || true
    if [ "$ONCE" -eq 1 ]; then
        log "Keine fertige RAW-Datei gefunden."
        exit 0
    fi
    sleep 1
done
