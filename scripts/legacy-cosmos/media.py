"""Media helpers for the Cosmos legacy migration exporter."""

from __future__ import annotations

import hashlib
import mimetypes
from pathlib import Path
from typing import Any

from normalizers import nullable_string
from parsers import stable_key


AUDIO_EXTENSIONS = {".mp3", ".wav", ".m4a", ".aac", ".ogg"}
IMAGE_EXTENSIONS = {".jpg", ".jpeg", ".png", ".gif", ".webp"}


def media_type_for_file(file_name: str) -> str:
    extension = Path(file_name).suffix.lower()

    if extension in AUDIO_EXTENSIONS:
        return "audio"

    if extension in IMAGE_EXTENSIONS:
        return "image"

    return "other"


def media_refs_for_item(media_root: Path, quiz_uuid: str | None, item: dict[str, Any]) -> list[dict[str, str]]:
    if not quiz_uuid:
        return []

    refs: list[dict[str, str]] = []

    for field, asset_type in [("question_audio", "audio"), ("image", "image")]:
        file_name = nullable_string(item.get(field))
        if not file_name:
            continue

        refs.append(media_reference(media_root, quiz_uuid, file_name, asset_type))

    return refs


def media_reference(media_root: Path, quiz_uuid: str, file_name: str, asset_type: str | None = None) -> dict[str, str]:
    return {
        "stable_key": stable_key("cosmos", "media", quiz_uuid, file_name),
        "old_quiz_uuid": quiz_uuid,
        "file_name": file_name,
        "source_path": str(media_root / quiz_uuid / file_name),
        "type": asset_type or media_type_for_file(file_name),
    }


def build_media_manifest_rows(media_root: Path, quiz_uuids: set[str], referenced_keys: set[str]) -> list[dict[str, Any]]:
    rows: list[dict[str, Any]] = []

    for quiz_uuid in sorted(quiz_uuids):
        folder = media_root / quiz_uuid
        if not folder.is_dir():
            continue

        for path in sorted(candidate for candidate in folder.iterdir() if candidate.is_file() and candidate.name != ".DS_Store"):
            ref = media_reference(media_root, quiz_uuid, path.name)
            rows.append(
                {
                    "stable_key": ref["stable_key"],
                    "legacy": {
                        "old_quiz_uuid": quiz_uuid,
                        "file_name": path.name,
                        "source_path": str(path),
                    },
                    "asset": {
                        "asset_type": media_type_for_file(path.name),
                        "mime_type": mimetypes.guess_type(path.name)[0] or "application/octet-stream",
                        "size_bytes": path.stat().st_size,
                        "sha256": sha256_file(path),
                    },
                    "usage": {
                        "referenced": ref["stable_key"] in referenced_keys,
                        "orphan": ref["stable_key"] not in referenced_keys,
                    },
                }
            )

    return rows


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()

    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)

    return digest.hexdigest()

