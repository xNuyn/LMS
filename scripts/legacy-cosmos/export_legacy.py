#!/usr/bin/env python3
"""Export Cosmos legacy quiz/flashcard data into normalized JSONL staging files."""

from __future__ import annotations

import argparse
import json
import os
import subprocess
import sys
from collections import Counter
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

from media import build_media_manifest_rows, media_refs_for_item
from normalizers import normalize_text, nullable_string
from parsers import infer_lesson, infer_level, infer_skill, infer_subject, infer_topic, map_question_item, normalize_flashcard_card, stable_key


SOURCE_NAME = "cosmos_db_2023_07_16"
SCHEMA_VERSION = 1
STAGING_JSONL_FILES = [
    "taxonomy_manifest.jsonl",
    "media_manifest.jsonl",
    "questions.jsonl",
    "quizzes.jsonl",
    "quiz_sections.jsonl",
    "quiz_items.jsonl",
    "flashcard_decks.jsonl",
]


class PsqlClient:
    def __init__(self, args: argparse.Namespace) -> None:
        self.args = args

    def fetch_json(self, sql: str) -> list[dict[str, Any]]:
        env = os.environ.copy()

        if self.args.db_password:
            env["PGPASSWORD"] = self.args.db_password

        command = [
            self.args.psql_bin,
            "-X",
            "-qAt",
            "-v",
            "ON_ERROR_STOP=1",
            "-h",
            self.args.db_host,
            "-p",
            str(self.args.db_port),
            "-U",
            self.args.db_user,
            "-d",
            self.args.db_name,
            "-c",
            sql,
        ]

        result = subprocess.run(command, check=True, capture_output=True, env=env, text=True)
        rows: list[dict[str, Any]] = []

        for line in result.stdout.splitlines():
            if line.strip():
                rows.append(json.loads(line))

        return rows


def main() -> int:
    args = parse_args()
    out_dir = Path(args.out)
    media_root = Path(args.media_root)
    out_dir.mkdir(parents=True, exist_ok=True)
    client = PsqlClient(args)

    quizzes = client.fetch_json(quizzes_sql(args))
    quizlets = client.fetch_json(quizlets_sql(args))
    quiz_categories = mapped_names(client, "quiz")
    quiz_tags = mapped_names(client, "quiz", tags=True)
    quizlet_categories = mapped_names(client, "quizlet")
    quizlet_tags = mapped_names(client, "quizlet", tags=True)
    pretest_quiz_ids = {row["quiz_id"] for row in client.fetch_json("select row_to_json(q)::text from (select quiz_id from pretests where quiz_id is not null order by quiz_id) q")}
    contest_types = contest_type_map(client)

    questions: list[dict[str, Any]] = []
    quizzes_out: list[dict[str, Any]] = []
    sections_out: list[dict[str, Any]] = []
    items_out: list[dict[str, Any]] = []
    flashcard_decks: list[dict[str, Any]] = []
    referenced_media_keys: set[str] = set()
    quiz_uuids: set[str] = set()
    report = new_report()
    taxonomy_rows: dict[tuple[str, str | None, str | None], dict[str, Any]] = {}

    for quiz in quizzes:
        quiz_uuid = nullable_string(quiz.get("uuid"))
        if quiz_uuid:
            quiz_uuids.add(quiz_uuid)

        categories = quiz_categories.get(int(quiz["id"]), [])
        tags = quiz_tags.get(int(quiz["id"]), [])
        parsed_items = parse_items(quiz, "quizzes", report)
        section_keys: dict[str, str] = {}
        publishable = True
        has_manual_grading = False

        for index, item in enumerate(parsed_items, start=1):
            media_refs = media_refs_for_item(media_root, quiz_uuid, item)
            for media_ref in media_refs:
                referenced_media_keys.add(media_ref["stable_key"])

            question = map_question_item(
                quiz=quiz,
                item=item,
                categories=categories,
                tags=tags,
                media_keys=media_refs,
            )
            record_quality_warnings(report, "questions", question["stable_key"], question["quality"]["warnings"])
            questions.append(question)
            remember_taxonomy(taxonomy_rows, question["taxonomy"])

            if question["question"]["status"] != "published":
                publishable = False

            if question["question"]["grading_method"] != "auto":
                has_manual_grading = True

            section = section_for_item(quiz, item, question, section_keys)
            if section["stable_key"] not in section_keys.values():
                section_keys[section["title"]] = section["stable_key"]
                sections_out.append(section)

            items_out.append(
                {
                    "stable_key": question["stable_key"],
                    "quiz_stable_key": stable_key("cosmos", "quiz", quiz["id"]),
                    "section_stable_key": section["stable_key"],
                    "question_stable_key": question["stable_key"],
                    "item_type": "fixed_question",
                    "display_order": index,
                    "points": question["question"]["points"],
                    "is_required": True,
                    "settings_json": {},
                }
            )

        quizzes_out.append(map_quiz(quiz, categories, tags, pretest_quiz_ids, contest_types, publishable, has_manual_grading, parsed_items))

    for quizlet in quizlets:
        categories = quizlet_categories.get(int(quizlet["id"]), [])
        tags = quizlet_tags.get(int(quizlet["id"]), [])
        cards_raw = parse_items(quizlet, "quizlets", report)
        cards: list[dict[str, Any]] = []
        warnings: list[str] = []

        for card in cards_raw:
            normalized_card, card_warnings = normalize_flashcard_card(card, int(quizlet["id"]))
            warnings.extend([f"{normalized_card['stable_key']}:{warning}" for warning in card_warnings])
            if normalized_card["front"] or normalized_card["back"]:
                cards.append(normalized_card)

        subject = infer_subject(quizlet.get("title"), categories, tags)
        level, level_confidence = infer_level(quizlet.get("title"), categories, tags)
        skill = infer_skill(quizlet.get("title"), categories, tags)
        topic = infer_topic(skill, categories, tags, quizlet.get("title"))
        lesson = infer_lesson(quizlet.get("title"), categories, tags)
        flashcard_decks.append(
            {
                "stable_key": stable_key("cosmos", "quizlet", quizlet["id"]),
                "legacy": {
                    "old_quizlet_id": quizlet["id"],
                    "old_quizlet_uuid": quizlet.get("uuid"),
                    "old_status": quizlet.get("status"),
                    "old_licensed": quizlet.get("licensed"),
                    "old_categories": categories,
                    "old_tags": tags,
                    "old_roadmap_refs": [],
                },
                "taxonomy": {
                    "subject": subject,
                    "level": level,
                    "topic": topic,
                    "lesson": lesson,
                    "source_set": nullable_string(quizlet.get("title")) or "unknown",
                    "source_confidence": level_confidence,
                },
                "lesson": {
                    "title": normalize_text(quizlet.get("title")) or f"Legacy flashcards {quizlet['id']}",
                    "status": "draft",
                },
                "cards": cards,
                "quality": {
                    "card_count": len(cards),
                    "warnings": warnings,
                },
            }
        )
        record_quality_warnings(report, "flashcard_decks", stable_key("cosmos", "quizlet", quizlet["id"]), warnings)

    media_rows = build_media_manifest_rows(media_root, quiz_uuids, referenced_media_keys)
    media_row_keys = {row["stable_key"] for row in media_rows}
    missing_media_keys = sorted(referenced_media_keys - media_row_keys)
    for media_key in missing_media_keys:
        report["warnings"].append(
            {
                "source_table": "media_manifest",
                "source_id": media_key,
                "warning": "missing_referenced_media",
                "detail": media_key,
            }
        )

    report["counts"].update(
        {
            "quizzes": len(quizzes_out),
            "questions": len(questions),
            "quiz_sections": len(sections_out),
            "quiz_items": len(items_out),
            "quizlets": len(flashcard_decks),
            "flashcard_cards": sum(len(deck["cards"]) for deck in flashcard_decks),
            "media_assets": len(media_rows),
            "referenced_media": sum(1 for row in media_rows if row["usage"]["referenced"]),
            "orphan_media": sum(1 for row in media_rows if row["usage"]["orphan"]),
            "missing_referenced_media": len(missing_media_keys),
        }
    )
    report["warning_summary"] = dict(sorted(Counter(warning["warning"] for warning in report["warnings"]).items()))

    write_json(out_dir / "manifest.json", manifest(args, quizzes_out, questions, quizlets, flashcard_decks, media_rows))

    if not args.report_only:
        write_jsonl(out_dir / "taxonomy_manifest.jsonl", sorted(taxonomy_rows.values(), key=lambda row: (row["subject"], row.get("level") or "", row.get("topic") or "")))
        write_jsonl(out_dir / "media_manifest.jsonl", media_rows)
        write_jsonl(out_dir / "questions.jsonl", questions)
        write_jsonl(out_dir / "quizzes.jsonl", quizzes_out)
        write_jsonl(out_dir / "quiz_sections.jsonl", sections_out)
        write_jsonl(out_dir / "quiz_items.jsonl", items_out)
        write_jsonl(out_dir / "flashcard_decks.jsonl", flashcard_decks)
    else:
        remove_stale_staging_files(out_dir)

    write_json(out_dir / "import_report.json", report)

    print(f"Exported staging files to {out_dir}")
    print(json.dumps(report["counts"], ensure_ascii=False, indent=2, sort_keys=True))

    if args.strict and report["warnings"]:
        print(f"Strict mode failed with {len(report['warnings'])} warnings", file=sys.stderr)

        return 2

    return 0


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--db-name", default=os.getenv("LEGACY_COSMOS_DB_NAME", "cosmos_db"))
    parser.add_argument("--db-host", default=os.getenv("LEGACY_COSMOS_DB_HOST", "127.0.0.1"))
    parser.add_argument("--db-port", type=int, default=int(os.getenv("LEGACY_COSMOS_DB_PORT", "5432")))
    parser.add_argument("--db-user", default=os.getenv("LEGACY_COSMOS_DB_USER", "postgres"))
    parser.add_argument("--db-password", default=os.getenv("LEGACY_COSMOS_DB_PASSWORD") or os.getenv("PGPASSWORD"))
    parser.add_argument("--psql-bin", default=os.getenv("PSQL_BIN", "psql"))
    parser.add_argument("--media-root", default="public/old-system-data/quizzes")
    parser.add_argument("--out", default="storage/app/legacy/cosmos/staging")
    parser.add_argument("--limit-quizzes", type=positive_int)
    parser.add_argument("--only-quiz-id", type=positive_int)
    parser.add_argument("--limit-quizlets", type=positive_int)
    parser.add_argument("--only-quizlet-id", type=positive_int)
    parser.add_argument("--strict", action="store_true")
    parser.add_argument("--pretty", action="store_true")
    parser.add_argument("--report-only", action="store_true")

    return parser.parse_args()


def positive_int(value: str) -> int:
    parsed = int(value)

    if parsed < 1:
        raise argparse.ArgumentTypeError("value must be >= 1")

    return parsed


def quizzes_sql(args: argparse.Namespace) -> str:
    where = ["items is not null"]

    if args.only_quiz_id:
        where.append(f"id = {args.only_quiz_id}")

    limit = f" limit {args.limit_quizzes}" if args.limit_quizzes else ""

    return f"""
select row_to_json(q)::text
from (
    select id, uuid::text as uuid, series_name, name, items, duration, licensed, status, type,
           total, created_by, updated_by, created_at::text as created_at, updated_at::text as updated_at,
           meta_description
    from quizzes
    where {' and '.join(where)}
    order by id
    {limit}
) q
"""


def quizlets_sql(args: argparse.Namespace) -> str:
    where = ["items is not null"]

    if args.only_quizlet_id:
        where.append(f"id = {args.only_quizlet_id}")

    limit = f" limit {args.limit_quizlets}" if args.limit_quizlets else ""

    return f"""
select row_to_json(q)::text
from (
    select id, uuid::text as uuid, title, description, items, licensed, status, type, total,
           created_by, updated_by, created_at::text as created_at, updated_at::text as updated_at
    from quizlets
    where {' and '.join(where)}
    order by id
    {limit}
) q
"""


def mapped_names(client: PsqlClient, target: str, tags: bool = False) -> dict[int, list[str]]:
    if target == "quiz":
        map_table = "quiz_map_tags" if tags else "quiz_map_categories"
        name_table = "quiz_tags" if tags else "quiz_categories"
        foreign_key = "tag_id" if tags else "category_id"
        owner_key = "quiz_id"
    else:
        map_table = "quizlet_map_tags" if tags else "quizlet_map_categories"
        name_table = "quizlet_tags" if tags else "quizlet_categories"
        foreign_key = "tag_id" if tags else "category_id"
        owner_key = "quizlet_id"

    rows = client.fetch_json(
        f"""
select row_to_json(q)::text
from (
    select m.{owner_key} as owner_id, array_agg(n.name order by n.name) as names
    from {map_table} m
    join {name_table} n on n.id = m.{foreign_key}
    group by m.{owner_key}
    order by m.{owner_key}
) q
"""
    )

    return {int(row["owner_id"]): [str(name) for name in row.get("names", []) if name] for row in rows}


def contest_type_map(client: PsqlClient) -> dict[int, list[str]]:
    rows = client.fetch_json(
        """
select row_to_json(q)::text
from (
    select quiz_id, array_agg(distinct type order by type) filter (where type is not null) as types
    from class_contests
    where quiz_id is not null
    group by quiz_id
    order by quiz_id
) q
"""
    )

    return {int(row["quiz_id"]): [str(value) for value in row.get("types") or []] for row in rows}


def parse_items(row: dict[str, Any], source_table: str, report: dict[str, Any]) -> list[dict[str, Any]]:
    try:
        items = json.loads(row.get("items") or "[]")
    except json.JSONDecodeError as exc:
        report["warnings"].append(
            {
                "source_table": source_table,
                "source_id": row.get("id"),
                "warning": "invalid_items_json",
                "message": str(exc),
            }
        )
        return []

    if not isinstance(items, list):
        report["warnings"].append(
            {
                "source_table": source_table,
                "source_id": row.get("id"),
                "warning": "items_not_array",
            }
        )
        return []

    normalized_items: list[dict[str, Any]] = []

    for index, item in enumerate(items, start=1):
        if not isinstance(item, dict):
            continue

        item_with_ordinal = dict(item)
        item_with_ordinal["__ordinal"] = index
        normalized_items.append(item_with_ordinal)

    return normalized_items


def record_quality_warnings(report: dict[str, Any], source_table: str, source_id: str, warnings: list[str]) -> None:
    for warning in warnings:
        warning_code = warning.rsplit(":", 1)[-1]
        report["warnings"].append(
            {
                "source_table": source_table,
                "source_id": source_id,
                "warning": warning_code,
                "detail": warning,
            }
        )


def section_for_item(quiz: dict[str, Any], item: dict[str, Any], question: dict[str, Any], section_keys: dict[str, str]) -> dict[str, Any]:
    group = nullable_string(item.get("group"))
    sub_group = nullable_string(item.get("sub_group"))
    title = pedagogical_section_title(question) or raw_section_title(group, sub_group)

    section_key = section_keys.get(title) or stable_key("cosmos", "quiz", quiz["id"], "section", title)

    return {
        "stable_key": section_key,
        "quiz_stable_key": stable_key("cosmos", "quiz", quiz["id"]),
        "title": normalize_text(title) or "Questions",
        "display_order": len(section_keys) + 1 if title not in section_keys else list(section_keys).index(title) + 1,
        "legacy": {
            "old_group": group,
            "old_sub_group": sub_group,
        },
    }


def raw_section_title(group: str | None, sub_group: str | None) -> str:
    if group and sub_group:
        return f"{group} / {sub_group}"

    return group or sub_group or "Questions"


def pedagogical_section_title(question: dict[str, Any]) -> str | None:
    taxonomy = question.get("taxonomy", {})
    question_payload = question.get("question", {})
    skill = str(taxonomy.get("skill") or "mixed")
    question_type = str(question_payload.get("question_type") or "single_choice")
    skill_label = {
        "vocabulary": "Từ vựng",
        "grammar": "Ngữ pháp",
        "listening": "Nghe hiểu",
        "reading": "Đọc hiểu",
        "kanji": "Kanji",
        "mixed": "Câu hỏi",
    }.get(skill, "Câu hỏi")
    task_label = {
        "single_choice": "Chọn đáp án đúng",
        "multiple_choice": "Chọn đáp án đúng",
        "listening": "Chọn đáp án đúng",
        "ordering": "Sắp xếp",
        "short_answer": "Điền câu trả lời",
        "fill_blank": "Điền câu trả lời",
        "essay": "Tự luận",
    }.get(question_type, "Trả lời")

    return f"{skill_label} - {task_label}"


def map_quiz(
    quiz: dict[str, Any],
    categories: list[str],
    tags: list[str],
    pretest_quiz_ids: set[int],
    contest_types: dict[int, list[str]],
    publishable: bool,
    has_manual_grading: bool,
    items: list[dict[str, Any]],
) -> dict[str, Any]:
    quiz_id = int(quiz["id"])
    types = contest_types.get(quiz_id, [])

    return {
        "stable_key": stable_key("cosmos", "quiz", quiz_id),
        "legacy": {
            "old_quiz_id": quiz_id,
            "old_quiz_uuid": quiz.get("uuid"),
            "old_status": quiz.get("status"),
            "old_licensed": quiz.get("licensed"),
            "old_total": quiz.get("total"),
            "old_categories": categories,
            "old_tags": tags,
            "old_context": {
                "pretest": quiz_id in pretest_quiz_ids,
                "class_contest_types": types,
                "roadmap_refs": [],
            },
        },
        "quiz": {
            "title": normalize_text(quiz.get("name")) or normalize_text(quiz.get("series_name")) or f"Legacy quiz {quiz_id}",
            "description": normalize_text(quiz.get("meta_description")) or None,
            "quiz_type": quiz_type(quiz_id, pretest_quiz_ids, types),
            "status": "published" if publishable and items else "draft",
            "visibility": visibility(quiz.get("licensed")),
        },
        "settings": {
            "time_limit_minutes": positive_or_null(quiz.get("duration")),
            "attempt_limit": None,
            "shuffle_questions": False,
            "shuffle_choices": False,
            "randomize_sections": False,
            "pass_score": None,
            "grading_mode": "mixed" if has_manual_grading else "auto",
            "question_selection_mode": "fixed",
            "show_result_policy": "after_submit",
        },
        "quality": {
            "publishable": publishable and bool(items),
            "warnings": [] if publishable and items else ["quiz_contains_unpublishable_or_empty_items"],
        },
    }


def quiz_type(quiz_id: int, pretest_quiz_ids: set[int], contest_types: list[str]) -> str:
    if quiz_id in pretest_quiz_ids:
        return "placement_test"

    if "homework" in contest_types:
        return "homework"

    if "contest" in contest_types:
        return "exam"

    if "exercise" in contest_types:
        return "practice"

    return "checkpoint"


def visibility(value: Any) -> str:
    licensed = (str(value).lower().strip() if value is not None else "")

    if licensed == "public":
        return "public"

    if licensed == "teacher":
        return "company"

    return "private"


def positive_or_null(value: Any) -> int | None:
    if value in (None, ""):
        return None

    try:
        parsed = int(value)
    except (TypeError, ValueError):
        return None

    return parsed if parsed > 0 else None


def remember_taxonomy(rows: dict[tuple[str, str | None, str | None], dict[str, Any]], taxonomy: dict[str, Any]) -> None:
    key = (taxonomy["subject"], taxonomy.get("level"), taxonomy.get("topic"))
    rows[key] = {
        "subject": taxonomy["subject"],
        "level": taxonomy.get("level"),
        "topic": taxonomy.get("topic"),
        "skill": taxonomy.get("skill"),
    }


def manifest(
    args: argparse.Namespace,
    quizzes: list[dict[str, Any]],
    questions: list[dict[str, Any]],
    quizlets: list[dict[str, Any]],
    flashcard_decks: list[dict[str, Any]],
    media_rows: list[dict[str, Any]],
) -> dict[str, Any]:
    return {
        "schema_version": SCHEMA_VERSION,
        "source": SOURCE_NAME,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "source_database": args.db_name,
        "media_root": args.media_root,
        "counts": {
            "quizzes": len(quizzes),
            "questions": len(questions),
            "quizlets": len(quizlets),
            "flashcard_decks": len(flashcard_decks),
            "flashcard_cards": sum(len(deck["cards"]) for deck in flashcard_decks),
            "media_references": sum(1 for row in media_rows if row["usage"]["referenced"]),
            "media_assets": len(media_rows),
        },
    }


def new_report() -> dict[str, Any]:
    return {
        "source": SOURCE_NAME,
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "counts": {},
        "warnings": [],
        "warning_summary": {},
    }


def write_json(path: Path, data: dict[str, Any]) -> None:
    path.write_text(json.dumps(data, ensure_ascii=False, indent=2, sort_keys=True) + "\n")


def write_jsonl(path: Path, rows: list[dict[str, Any]]) -> None:
    with path.open("w", encoding="utf-8") as handle:
        for row in rows:
            handle.write(json.dumps(row, ensure_ascii=False, sort_keys=True) + "\n")


def remove_stale_staging_files(out_dir: Path) -> None:
    for file_name in STAGING_JSONL_FILES:
        path = out_dir / file_name
        if path.exists():
            path.unlink()


if __name__ == "__main__":
    raise SystemExit(main())
