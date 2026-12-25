#!/usr/bin/env python3
"""Build an ImageMagick hald PNG from a .cube LUT."""

import struct
import sys
import zlib
from pathlib import Path


def parse_cube(text: str):
    size = 0
    rows = []
    for raw in text.splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or line.startswith("TITLE") or line.startswith("DOMAIN_") or line.startswith("LUT_1D_SIZE"):
            continue
        if line.startswith("LUT_3D_SIZE"):
            size = int(line.split()[1])
            continue
        parts = line.split()
        if len(parts) < 3:
            continue
        try:
            rows.append((float(parts[0]), float(parts[1]), float(parts[2])))
        except ValueError:
            continue
    if size < 2 or size > 64 or len(rows) != size ** 3:
        raise SystemExit("ungueltige cube")
    peak = max(max(row) for row in rows)
    if peak > 1.5:
        rows = [(r / 255, g / 255, b / 255) for r, g, b in rows]
    return size, rows


def sample(size, rows, r, g, b):
    top = size - 1
    rf = min(top, max(0.0, r * top))
    gf = min(top, max(0.0, g * top))
    bf = min(top, max(0.0, b * top))
    r0, g0, b0 = int(rf), int(gf), int(bf)
    r1, g1, b1 = min(top, r0 + 1), min(top, g0 + 1), min(top, b0 + 1)
    rd, gd, bd = rf - r0, gf - g0, bf - b0

    def at(ri, gi, bi):
        return rows[ri + gi * size + bi * size * size]

    def lerp(a, c, t):
        return tuple(a[i] + (c[i] - a[i]) * t for i in range(3))

    c00 = lerp(at(r0, g0, b0), at(r1, g0, b0), rd)
    c10 = lerp(at(r0, g1, b0), at(r1, g1, b0), rd)
    c01 = lerp(at(r0, g0, b1), at(r1, g0, b1), rd)
    c11 = lerp(at(r0, g1, b1), at(r1, g1, b1), rd)
    c0 = lerp(c00, c10, gd)
    c1 = lerp(c01, c11, gd)
    return lerp(c0, c1, bd)


def write_png(path: Path, width: int, pixels: bytes) -> None:
    def chunk(tag: bytes, data: bytes) -> bytes:
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data) & 0xFFFFFFFF)

    raw = b"".join(b"\x00" + pixels[y * width * 3:(y + 1) * width * 3] for y in range(width))
    png = b"\x89PNG\r\n\x1a\n"
    png += chunk(b"IHDR", struct.pack(">IIBBBBB", width, width, 8, 2, 0, 0, 0))
    png += chunk(b"IDAT", zlib.compress(raw, 6))
    png += chunk(b"IEND", b"")
    path.write_bytes(png)


def main() -> None:
    source = Path(sys.argv[1])
    target = Path(sys.argv[2])
    size, rows = parse_cube(source.read_text(errors="replace"))
    level = 64
    width = 512
    out = bytearray(width * width * 3)
    for index in range(width * width):
        mapped = sample(
            size,
            rows,
            (index % level) / (level - 1),
            ((index // level) % level) / (level - 1),
            (index // (level * level)) / (level - 1),
        )
        offset = index * 3
        out[offset] = max(0, min(255, round(mapped[0] * 255)))
        out[offset + 1] = max(0, min(255, round(mapped[1] * 255)))
        out[offset + 2] = max(0, min(255, round(mapped[2] * 255)))
    write_png(target, width, bytes(out))


if __name__ == "__main__":
    main()
