#!/bin/bash
# Meldet, welche Vereinskameras gerade per FTP am VPS angemeldet sind.
# Schreibt data/camera-live.json auf das MCM-Webhosting.

set -euo pipefail
export PATH="/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"

ENV_FILE="/home/ubuntu/.mcm-ftp.env"
OUT="/tmp/mcm-camera-live.json"
LOCK="/tmp/mcm-camera-live.lock"

if [ -f "$LOCK" ]; then
    exit 0
fi

touch "$LOCK"
trap 'rm -f "$LOCK"' EXIT

if [ -f "$ENV_FILE" ]; then
    # shellcheck disable=SC1090
    source "$ENV_FILE"
fi

connected_clubs() {
    ps -eo user=,args= | awk '
        $1 ~ /^mcm[a-z0-9]+$/ && $0 ~ /vsftpd/ {
            user = $1
            sub(/^mcm/, "", user)
            if (user != "") print user
        }
    ' | sort -u
}

write_status() {
    local now clubs first club
    now=$(date +%s)
    clubs=""
    first=1
    while IFS= read -r club; do
        [ -n "$club" ] || continue
        if [ "$first" -eq 1 ]; then
            clubs="\"$club\""
            first=0
        else
            clubs="$clubs,\"$club\""
        fi
    done < <(connected_clubs)
    printf '{"updated":%s,"clubs":[%s]}\n' "$now" "$clubs" > "$OUT"
}

publish_status() {
    if [ -z "${FTP_HOST:-}" ] || [ -z "${FTP_USER:-}" ] || [ -z "${FTP_PASS:-}" ]; then
        return 0
    fi
    lftp -u "$FTP_USER","$FTP_PASS" "$FTP_HOST" -e "put '$OUT' -o /data/camera-live.json; bye" >/dev/null
}

for _ in 1 2 3 4 5 6 7; do
    write_status
    publish_status
    sleep 8
done
