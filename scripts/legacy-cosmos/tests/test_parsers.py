from __future__ import annotations

import sys
import unittest
from pathlib import Path


SCRIPT_DIR = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(SCRIPT_DIR))

from normalizers import normalize_text, split_legacy_delimited
from parsers import choices_from_answer, correct_answer_for_choices, infer_lesson, infer_level, infer_subject, map_question_item


class LegacyParserTest(unittest.TestCase):
    def test_splits_legacy_choices(self) -> None:
        self.assertEqual(
            split_legacy_delimited("1. a brhx;2. b brhx;3. c"),
            ["a", "b", "c"],
        )

    def test_maps_single_correct_token(self) -> None:
        choices = choices_from_answer("a brhx;b brhx;c")
        correct, grading_method, warnings = correct_answer_for_choices("falsebrhx;1brhx;false", choices)

        self.assertEqual(correct, {"key": "b"})
        self.assertEqual(grading_method, "auto")
        self.assertEqual(warnings, [])

    def test_maps_multiple_correct_tokens(self) -> None:
        choices = choices_from_answer("a brhx;b brhx;c")
        correct, grading_method, warnings = correct_answer_for_choices("truebrhx;falsebrhx;1", choices)

        self.assertEqual(correct, {"keys": ["a", "c"]})
        self.assertEqual(grading_method, "auto")
        self.assertEqual(warnings, [])

    def test_normalizes_html(self) -> None:
        self.assertEqual(
            normalize_text("<p>Hello<br>World</p><script>alert(1)</script>"),
            "Hello\nWorld",
        )

    def test_infers_jlpt_level(self) -> None:
        self.assertEqual(infer_level("N5_Minna_Tu vung")[0], "N5")

    def test_infers_minna_subject_and_lesson(self) -> None:
        self.assertEqual(infer_subject("N5_Minna_Tu vung", "Bai 17"), "Minna no Nihongo")
        self.assertEqual(infer_lesson("Bai 17"), "Bài 17")

    def test_maps_audio_question_to_listening(self) -> None:
        question = map_question_item(
            quiz={"id": 1133, "uuid": "quiz-uuid", "name": "N3 Choukai", "series_name": None},
            item={
                "id": 1,
                "question_type": "audio",
                "answer_type": "text",
                "question": "Choose the answer",
                "answer": "A brhx;B",
                "correct": "falsebrhx;1",
                "question_audio": "017.mp3",
            },
            categories=[],
            tags=[],
            media_keys=[
                {
                    "stable_key": "cosmos:media:quiz-uuid:017.mp3",
                    "type": "audio",
                    "file_name": "017.mp3",
                }
            ],
        )

        self.assertEqual(question["question"]["question_type"], "listening")
        self.assertEqual(question["question"]["correct_answer_json"], {"key": "b"})
        self.assertTrue(question["quality"]["has_audio"])

    def test_uses_ordinal_fallback_for_missing_item_id(self) -> None:
        question = map_question_item(
            quiz={"id": 9, "uuid": "quiz-uuid", "name": "N5", "series_name": None},
            item={
                "__ordinal": 3,
                "question_type": "multiplechoice",
                "answer_type": "text",
                "question": "Prompt",
                "answer": "A brhx;B",
                "correct": "1brhx;false",
            },
            categories=[],
            tags=[],
            media_keys=[],
        )

        self.assertEqual(question["stable_key"], "cosmos:quiz:9:item:ord:3")


if __name__ == "__main__":
    unittest.main()
