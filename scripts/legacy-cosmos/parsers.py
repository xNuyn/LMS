"""Legacy Cosmos quiz and flashcard parser helpers."""

from __future__ import annotations

import re
from collections.abc import Iterable
from typing import Any

from normalizers import normalize_text, nullable_string, split_legacy_delimited


CORRECT_TRUE_VALUES = {"1", "true", "t", "yes", "y", "correct"}
CORRECT_FALSE_VALUES = {"0", "false", "f", "no", "n", "incorrect", ""}
JLPT_RE = re.compile(r"(?<![A-Za-z0-9])N([1-5])(?=$|[^A-Za-z0-9])", re.IGNORECASE)
LESSON_RE = re.compile(r"\b(?:b(?:ai|ài)?|lesson|unit)\s*[_\-\s]*(\d{1,3})\b", re.IGNORECASE)


def stable_key(*parts: object) -> str:
    return ":".join(str(part).strip(":") for part in parts if part is not None and str(part) != "")


def is_correct_token(value: Any) -> bool:
    token = "" if value is None else str(value).strip().lower()

    if token in CORRECT_TRUE_VALUES:
        return True

    if token in CORRECT_FALSE_VALUES:
        return False

    return False


def split_correct_tokens(value: Any) -> list[str]:
    if value is None:
        return []

    text = str(value)
    parts = text.split("brhx;") if "brhx;" in text else [text]

    return [part.strip() for part in parts]


def choices_from_answer(answer: Any) -> list[dict[str, str]]:
    parts = split_legacy_delimited(answer)

    return [{"key": chr(97 + index), "text": part} for index, part in enumerate(parts)]


def correct_answer_for_choices(correct: Any, choices: list[dict[str, str]]) -> tuple[dict[str, Any] | None, str, list[str]]:
    tokens = split_correct_tokens(correct)
    warnings: list[str] = []

    if not choices:
        return None, "manual", ["missing_choices"]

    correct_keys = [
        choices[index]["key"]
        for index, token in enumerate(tokens[: len(choices)])
        if is_correct_token(token)
    ]

    if not correct_keys:
        return None, "manual", ["missing_correct_answer"]

    if len(correct_keys) == 1:
        return {"key": correct_keys[0]}, "auto", warnings

    return {"keys": correct_keys}, "auto", warnings


def correct_order_for_choices(correct: Any, choices: list[dict[str, str]]) -> tuple[dict[str, Any] | None, list[str]]:
    tokens = split_correct_tokens(correct)

    if not choices:
        return None, ["missing_ordering_choices"]

    numeric_order: list[str] = []
    for token in tokens:
        if token.isdigit():
            index = int(token) - 1
            if 0 <= index < len(choices):
                numeric_order.append(choices[index]["key"])

    if numeric_order:
        return {"order": numeric_order}, []

    return {"order": [choice["key"] for choice in choices]}, ["ordering_correct_order_inferred_from_choice_order"]


def infer_level(*values: Any) -> tuple[str | None, str]:
    haystack = " ".join(str(value) for value in values if value)
    match = JLPT_RE.search(haystack)

    if not match:
        return None, "low"

    return f"N{match.group(1)}".upper(), "high"


def infer_subject(*values: Any) -> str:
    haystack = " ".join(str(value).lower() for value in values if value)

    if any(token in haystack for token in ["minna", "みんな", "mina"]):
        return "Minna no Nihongo"

    return "Legacy Cosmos"


def infer_lesson(*values: Any) -> str | None:
    haystack = " ".join(str(value) for value in values if value)
    match = LESSON_RE.search(haystack)

    if not match:
        return None

    return f"Bài {int(match.group(1))}"


def infer_skill(*values: Any, has_audio: bool = False) -> str:
    haystack = " ".join(str(value).lower() for value in values if value)

    if has_audio or any(token in haystack for token in ["listening", "choukai", "聴解", "audio"]):
        return "listening"

    if any(token in haystack for token in ["kanji", "漢字"]):
        return "kanji"

    if any(token in haystack for token in ["grammar", "bunpou", "文法"]):
        return "grammar"

    if any(token in haystack for token in ["reading", "dokkai", "読解"]):
        return "reading"

    if any(token in haystack for token in ["vocab", "vocabulary", "từ vựng", "tu vung", "語彙"]):
        return "vocabulary"

    return "mixed"


def infer_topic(skill: str, categories: Iterable[str], tags: Iterable[str], *values: Any) -> str:
    for candidate in [*categories, *tags]:
        normalized = normalize_text(candidate)
        if normalized:
            return normalized

    if skill != "mixed":
        return skill.title()

    haystack = " ".join(str(value) for value in values if value)
    level, _ = infer_level(haystack)

    return f"{level} Mixed" if level else "Unclassified"


def map_question_item(
    *,
    quiz: dict[str, Any],
    item: dict[str, Any],
    categories: list[str],
    tags: list[str],
    media_keys: list[dict[str, str]],
) -> dict[str, Any]:
    old_quiz_id = quiz["id"]
    old_item_id = item.get("id") or item.get("question_parent") or f"ord:{item.get('__ordinal', 0)}"
    key = stable_key("cosmos", "quiz", old_quiz_id, "item", old_item_id)
    old_question_type = nullable_string(item.get("question_type")) or "unknown"
    old_answer_type = nullable_string(item.get("answer_type")) or "unknown"
    has_audio = any(media["type"] == "audio" for media in media_keys)
    has_image = any(media["type"] == "image" for media in media_keys)
    new_type = map_question_type(old_question_type, old_answer_type, has_audio)
    choices = choices_from_answer(item.get("answer"))
    warnings: list[str] = []
    correct_answer: dict[str, Any] | None = None
    answer_schema: dict[str, Any] | None = None
    grading_method = "auto"

    if new_type in {"single_choice", "multiple_choice", "listening"}:
        correct_answer, grading_method, parse_warnings = correct_answer_for_choices(item.get("correct"), choices)
        warnings.extend(parse_warnings)
        if correct_answer and "keys" in correct_answer:
            new_type = "multiple_choice"
        elif new_type != "listening":
            new_type = "single_choice"
    elif new_type == "ordering":
        correct_answer, parse_warnings = correct_order_for_choices(item.get("correct"), choices)
        warnings.extend(parse_warnings)
    elif new_type == "short_answer":
        accepted = split_legacy_delimited(item.get("answer"))
        if accepted:
            correct_answer = {"accepted": accepted}
            answer_schema = {"case_sensitive": False}
        else:
            new_type = "essay"
            grading_method = "manual"
            warnings.append("missing_short_answer_accepted_values")
    else:
        grading_method = "manual"

    prompt = normalize_text(item.get("question"))
    explanation = normalize_text(item.get("question_hint"))
    subject = infer_subject(quiz.get("series_name"), quiz.get("name"), categories, tags)
    level, level_confidence = infer_level(quiz.get("series_name"), quiz.get("name"), item.get("group"), item.get("sub_group"), categories, tags)
    skill = infer_skill(quiz.get("series_name"), quiz.get("name"), item.get("group"), item.get("sub_group"), categories, tags, has_audio=has_audio)
    topic = infer_topic(skill, categories, tags, quiz.get("name"), item.get("group"), item.get("sub_group"))
    lesson = infer_lesson(quiz.get("series_name"), quiz.get("name"), item.get("group"), item.get("sub_group"), categories, tags)
    stimulus_media = [
        {
            "legacy_media_key": media["stable_key"],
            "type": media["type"],
            "title": media["file_name"],
        }
        for media in media_keys
    ]

    if not prompt:
        warnings.append("missing_prompt")

    requires_manual_review = bool({"missing_prompt", "missing_choices"} & set(warnings))
    import_confidence = "low" if requires_manual_review else ("medium" if warnings else "high")

    return {
        "stable_key": key,
        "legacy": {
            "source": "cosmos",
            "old_quiz_id": old_quiz_id,
            "old_quiz_uuid": quiz.get("uuid"),
            "old_item_id": old_item_id,
            "old_question_type": old_question_type,
            "old_answer_type": old_answer_type,
            "old_group": nullable_string(item.get("group")),
            "old_sub_group": nullable_string(item.get("sub_group")),
            "old_raw": {
                field: item.get(field)
                for field in [
                    "id",
                    "question_type",
                    "answer_type",
                    "group",
                    "sub_group",
                    "question_audio",
                    "image",
                    "question_hint",
                ]
                if field in item
            },
        },
        "taxonomy": {
            "subject": subject,
            "level": level,
            "topic": topic,
            "skill": skill,
            "lesson": lesson,
            "source_set": nullable_string(quiz.get("series_name")) or "unknown",
            "source_confidence": level_confidence,
        },
        "question": {
            "question_type": new_type,
            "prompt_md": prompt,
            "stimulus_json": {"media": stimulus_media} if stimulus_media else None,
            "choices_json": choices if choices and new_type in {"single_choice", "multiple_choice", "listening", "ordering"} else None,
            "correct_answer_json": correct_answer,
            "answer_schema_json": answer_schema,
            "explanation_md": explanation or None,
            "points": numeric_score(item.get("score_rate")) or 1,
            "difficulty": None,
            "grading_method": grading_method,
            "status": "draft" if requires_manual_review else "published",
            "visibility": "company",
        },
        "quality": {
            "import_confidence": import_confidence,
            "warnings": warnings,
            "has_audio": has_audio,
            "has_image": has_image,
            "requires_manual_review": requires_manual_review,
        },
    }


def map_question_type(old_question_type: str, old_answer_type: str, has_audio: bool) -> str:
    question_type = old_question_type.strip().lower()
    answer_type = old_answer_type.strip().lower()

    if question_type == "audio" or has_audio:
        return "listening"

    if question_type == "ordering" or answer_type == "drop":
        return "ordering"

    if question_type == "typing":
        return "short_answer"

    if question_type in {"paragraph", "text", "multiplechoice", "mutiplechoice", "blank"}:
        return "single_choice"

    return "essay"


def numeric_score(value: Any) -> float | None:
    if value in (None, ""):
        return None

    try:
        score = float(value)
    except (TypeError, ValueError):
        return None

    return score if score > 0 else None


def normalize_flashcard_card(card: dict[str, Any], deck_id: int) -> tuple[dict[str, Any], list[str]]:
    old_card_id = card.get("id") or f"ord:{card.get('__ordinal', 0)}"
    front = normalize_text(card.get("term"))
    back = normalize_text(card.get("definition"))
    warnings: list[str] = []

    if not front:
        warnings.append("missing_front")

    if not back:
        warnings.append("missing_back")

    return {
        "stable_key": stable_key("cosmos", "quizlet", deck_id, "card", old_card_id),
        "front": front,
        "back": back,
        "legacy": {
            "old_card_id": old_card_id,
            "old_category": card.get("category"),
        },
    }, warnings
