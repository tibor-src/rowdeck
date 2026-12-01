#!/usr/bin/env python3
"""Pack PNG files into a multi-size ICO. Windows Vista+ and browsers accept PNG-in-ICO."""

from __future__ import annotations

import struct
import sys
from pathlib import Path


def png_size(data: bytes) -> tuple[int, int]:
    if data[:8] != b"\x89PNG\r\n\x1a\n":
        raise ValueError("not a PNG")
    width, height = struct.unpack(">II", data[16:24])
    return width, height


def write_ico(destination: Path, png_paths: list[Path]) -> None:
    images: list[tuple[int, int, bytes]] = []
    for path in png_paths:
        blob = path.read_bytes()
        width, height = png_size(blob)
        images.append((width, height, blob))

    count = len(images)
    header = struct.pack("<HHH", 0, 1, count)
    offset = 6 + 16 * count
    entries = bytearray()
    payload = bytearray()
    for width, height, blob in images:
        entries += struct.pack(
            "<BBBBHHII",
            0 if width >= 256 else width,
            0 if height >= 256 else height,
            0,
            0,
            1,
            32,
            len(blob),
            offset,
        )
        payload += blob
        offset += len(blob)

    destination.write_bytes(header + entries + payload)


if __name__ == "__main__":
    if len(sys.argv) < 3:
        raise SystemExit("usage: pngs-to-ico.py DEST.png.ico PNG...")
    write_ico(Path(sys.argv[1]), [Path(item) for item in sys.argv[2:]])
