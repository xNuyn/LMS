"""Text normalization helpers for the Cosmos legacy migration exporter."""

from __future__ import annotations

import html
import re
from typing import Any


BLOCK_TAG_RE = re.compile(r"</?(?:p|div|section|article|li|ul|ol|tr|td|th)[^>]*>", re.IGNORECASE)
BR_TAG_RE = re.compile(r"<br\s*/?>", re.IGNORECASE)
TAG_RE = re.compile(r"<[^>]+>")
SCRIPT_STYLE_RE = re.compile(r"<(script|style)[^>]*>.*?</\1>", re.IGNORECASE | re.DOTALL)
WHITESPACE_RE = re.compile(r"[ \t\r\f\v]+")
NEWLINE_RE = re.compile(r"\n{3,}")
NUMBERING_RE = re.compile(r"^\s*(?:\d+[\.)]|[A-Za-z][\.)])\s*")


def nullable_string(value: Any) -> str | None:
    if value is None:
        return None

    text = str(value).strip()

    return text if text else None


def normalize_text(value: Any) -> str:
    """Convert old HTML/custom separators to safe Markdown-ish plain text."""
    if value is None:
        return ""

    text = html.unescape(str(value))
    text = text.replace("\ufeff", "")
    text = SCRIPT_STYLE_RE.sub("", text)
    text = text.replace("brhx;", "\n")
    text = BR_TAG_RE.sub("\n", text)
    text = BLOCK_TAG_RE.sub("\n", text)
    text = re.sub(r"</?(?:strong|b)[^>]*>", "**", text, flags=re.IGNORECASE)
    text = re.sub(r"</?(?:em|i)[^>]*>", "_", text, flags=re.IGNORECASE)
    text = re.sub(r"</?u[^>]*>", "", text, flags=re.IGNORECASE)
    text = TAG_RE.sub("", text)
    text = WHITESPACE_RE.sub(" ", text)
    lines = [line.strip() for line in text.splitlines()]
    text = "\n".join(line for line in lines if line)
    text = NEWLINE_RE.sub("\n\n", text)

    return text.strip()


def strip_choice_numbering(value: Any) -> str:
    return NUMBERING_RE.sub("", normalize_text(value)).strip()


def split_legacy_delimited(value: Any) -> list[str]:
    if value is None:
        return []

    text = str(value)

    if "brhx;" in text:
        parts = text.split("brhx;")
    else:
        parts = [text]

    return [strip_choice_numbering(part) for part in parts if strip_choice_numbering(part)]
