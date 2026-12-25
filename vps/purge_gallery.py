#!/usr/bin/env python3
"""Delete gallery JPEGs 48 hours after upload, locally and on the web host."""

from __future__ import annotations

import calendar
import ftplib
import os
import time
from pathlib import Path

TTL = 48 * 3600
ROOT = Path("/var/www/cineluuk-mcm/uploads/processed")
ENV_FILE = Path("/home/ubuntu/.mcm-ftp.env")
JPEG_SUFFIXES = {".jpg", ".jpeg"}


def log(message: str) -> None:
    print(f"[mcm-gallery-purge] {message}", flush=True)


def is_jpeg(name: str) -> bool:
    return Path(name).suffix.lower() in JPEG_SUFFIXES


def load_env(path: Path) -> dict[str, str]:
    values: dict[str, str] = {}
    if not path.is_file():
        return values
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        values[key.strip()] = value.strip().strip('"').strip("'")
    return values


def purge_local(now: float) -> int:
    deleted = 0
    if not ROOT.is_dir():
        return 0
    for path in ROOT.iterdir():
        if not path.is_file() or not is_jpeg(path.name):
            continue
        age = now - path.stat().st_mtime
        if age < TTL:
            continue
        path.unlink(missing_ok=True)
        deleted += 1
        log(f"VPS gelöscht: {path.name}")
    return deleted


def ftp_host(value: str) -> str:
    host = value.strip()
    for prefix in ("ftps://", "ftp://"):
        if host.lower().startswith(prefix):
            host = host[len(prefix) :]
    return host.split("/", 1)[0]


def connect_ftp(env: dict[str, str]) -> ftplib.FTP:
    host = ftp_host(env.get("FTP_HOST", ""))
    user = env.get("FTP_USER", "")
    password = env.get("FTP_PASS", "")
    if not host or not user or not password:
        raise RuntimeError("FTP nicht konfiguriert")

    try:
        ftp: ftplib.FTP = ftplib.FTP_TLS(host, timeout=30)
        ftp.login(user, password)
        ftp.prot_p()
        return ftp
    except Exception:
        ftp = ftplib.FTP(host, timeout=30)
        ftp.login(user, password)
        return ftp


def remote_mtime(ftp: ftplib.FTP, name: str) -> float | None:
    try:
        stamp = ftp.voidcmd(f"MDTM {name}")
    except ftplib.error_perm:
        return None
    parts = stamp.split()
    if len(parts) < 2 or len(parts[1]) < 14:
        return None
    try:
        parsed = time.strptime(parts[1][:14], "%Y%m%d%H%M%S")
    except ValueError:
        return None
    return float(calendar.timegm(parsed))


def purge_remote(env: dict[str, str], now: float) -> int:
    remote_dir = env.get("FTP_REMOTE_DIR", "/uploads/processed") or "/uploads/processed"
    ftp = connect_ftp(env)
    deleted = 0
    try:
        ftp.cwd(remote_dir)
        names = ftp.nlst()
        for name in names:
            base = os.path.basename(name)
            if not is_jpeg(base):
                continue
            mtime = remote_mtime(ftp, base)
            if mtime is None or now - mtime < TTL:
                continue
            ftp.delete(base)
            deleted += 1
            log(f"Galerie gelöscht: {base}")
    finally:
        try:
            ftp.quit()
        except Exception:
            ftp.close()
    return deleted


def main() -> int:
    now = time.time()
    local_deleted = purge_local(now)
    env = load_env(ENV_FILE)
    remote_deleted = 0
    if env.get("FTP_HOST") and env.get("FTP_USER") and env.get("FTP_PASS"):
        remote_deleted = purge_remote(env, now)
    else:
        log("Kein FTP konfiguriert, nur VPS-Kopien geprüft.")
    log(f"Fertig: VPS {local_deleted}, Galerie {remote_deleted}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
