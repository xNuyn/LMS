# Giải Pháp Migration Quiz và Flashcard Từ Old System

Project: LMS Rebuild
Document Type: Migration Solution
Status: Implemented for tooling/import phase
Created: 2026-05-26
Last Updated: 2026-05-27
Scope: Quiz, quiz media, flashcard/quizlet data

---

## 1. Kết Luận Tổng Hợp

Migration khả thi, nhưng không nên import old course/roadmap thành course chính thức trong LMS mới. Hướng đúng là biến dữ liệu cũ thành content library có metadata tốt, sau đó dùng content đó để tạo course mới hợp lý hơn.

Solution được chọn:

```text
Old PostgreSQL DB + old media files
=> Python extractor/normalizer
=> normalized JSON/JSONL staging files
=> Laravel JSON importer
=> LMS database + media storage
```

Nguyên tắc chính:

- Chỉ migrate quiz và flashcard.
- Không migrate avatar.
- Không dùng old roadmaps làm source of truth cho course mới.
- Có thể dùng old roadmaps/categories/tags/titles làm metadata để infer level/topic/source.
- `series_name`/`source_set` không để ẩn trong JSON metadata cho nhu cầu quản lý. Importer chuẩn hóa thành `lms_content_series` và pivot links để có thể filter quiz theo series trực tiếp trên màn hình quản lý.
- Không dùng Python ghi trực tiếp vào LMS database.
- Python chỉ đọc old data, parse, normalize, validate và xuất JSON/JSONL.
- Laravel importer đọc JSON/JSONL và ghi database theo đúng invariants của LMS hiện tại.
- Phase test có thể copy media vào `public` disk để kiểm tra khả thi.
- Importer phải nhận `--disk=public` hoặc `--disk=s3` để sau này đổi storage mà không viết lại parser.

Với quiz:

```text
old quizzes.items[n]
=> lms_question_bank_questions
=> lms_question_versions version 1
=> lms_quiz_question_items(question_id, question_version_id)
=> lms_quiz_versions snapshot
=> lms_content_series_quizzes for series filtering
```

Với flashcard:

```text
old quizlets.items
=> normalized flashcard JSON
=> private/draft "Legacy Cosmos Flashcard Library" course container
=> lms_lessons.lesson_type = flashcard
=> lms_lesson_flashcard_bindings.cards_json
=> lms_content_series_lessons for series filtering/reuse
```

Lý do cần course container cho flashcard: current LMS không có standalone flashcard deck table. `lms_lessons` bắt buộc có `course_id` và `module_id`. Container này chỉ là technical library, không phải course học chính thức cho learner.

## 2. Phạm Vi

Tài liệu này phân tích migration từ:

- `public/old-system-data/cosmos_db_2023-07-16.Sunday.sql`
- local PostgreSQL database `cosmos_db`
- `public/old-system-data/quizzes/**`

Trong phạm vi:

- Old quizzes.
- Old quiz items/questions.
- Quiz media: audio/image trong `public/old-system-data/quizzes/**`.
- Old quizlets/flashcards.
- Metadata đủ để filter/search/rebuild course sau này.

Không nằm trong phạm vi phase đầu:

- `public/old-system-data/avatar/**`
- blog/page/tracker data
- migrate old roadmaps thành learner-facing courses
- slideshow migration
- learner attempt/result migration
- user/classroom migration
- deduplicate câu hỏi cũ

Roadmaps chỉ được dùng như metadata tham khảo:

- old quiz/quizlet nằm trong roadmap nào
- old unit/group title
- old order
- dấu hiệu về sách/giáo trình/level nếu infer được

Không tự động tạo course chính thức từ roadmaps cũ.

## 3. Source Inventory

SQL dump là PostgreSQL 10.6 `pg_dump`. Hiện có thể query qua local database `cosmos_db`.

| Source | Count | Ghi chú |
|---|---:|---|
| `quizzes` | 1,979 | Bảng quiz/test cũ. 1,862 rows có `items`. |
| Old quiz JSON items | 82,076 | Parse từ `quizzes.items::jsonb`; nên tin JSON length hơn `quizzes.total`. |
| `quizlets` | 818 | Bảng flashcard/deck cũ. 784 rows có `items`. |
| Old flashcard cards | 38,263 | Parse từ `quizlets.items::jsonb`. |
| `public/old-system-data/quizzes` folders | 173 | Toàn bộ 173 folder UUID đều match `quizzes.uuid`. |
| Referenced quiz media | 1,849 | 1,179 audio references và 670 image references. Toàn bộ referenced files đều tồn tại. |
| Quiz media files on disk | 1,877 | 1,206 mp3, 662 jpg, 8 png, 1 wav. Có 28 files không được JSON reference. |
| `roadmaps` | 69 | Chỉ dùng làm metadata/reference, không import thành course chính thức. |
| Roadmap units | 866 | Nested roadmap sections. |
| Roadmap quiz refs | 1,868 | 1,760 refs có non-null `fkey`; toàn bộ valid với `quizzes.id`. |
| Roadmap quizlet refs | 892 | 886 refs có non-null `fkey`; toàn bộ valid với `quizlets.id`. |
| `class_contests` | 364 | Cung cấp context như `contest`, `exercise`, `homework`. |
| `contest_results` | 2,013 | Không migrate phase đầu. |
| `users` | 156 | Không có email overlap với current `dev_lms_db.users` trong environment này. |

Các old tables cần đọc:

- Quiz content: `quizzes`, `quiz_categories`, `quiz_tags`, `quiz_map_categories`, `quiz_map_tags`, `pretests`
- Flashcards: `quizlets`, `quizlet_categories`, `quizlet_tags`, `quizlet_map_categories`, `quizlet_map_tags`
- Context metadata: `roadmaps`, `classrooms`, `class_roadmaps`, `class_contests`
- Optional runtime reference only: `contest_results`

## 4. Current LMS Model và Invariants

Các bảng hiện tại liên quan:

- Media: `lms_media_assets`, `lms_media_attachments`
- Question taxonomy: `lms_question_subjects`, `lms_question_levels`, `lms_question_topics`
- Question bank: `lms_question_bank_questions`, `lms_question_versions`
- Quiz authoring: `lms_quizzes`, `lms_quiz_settings`, `lms_quiz_sections`, `lms_quiz_question_items`, `lms_quiz_versions`
- Course/lesson container: `lms_courses`, `lms_course_modules`, `lms_lessons`
- Lesson bindings: `lms_lesson_flashcard_bindings`, `lms_lesson_quiz_bindings`
- Content grouping: `lms_content_series`, `lms_content_series_quizzes`, `lms_content_series_lessons`

Invariants cần giữ:

- LMS IDs là UUID. Importer nên generate deterministic UUIDv7 bằng `Modules\Core\Support\Uuid\Uuid7::forSeed()`.
- `lms_question_bank_questions` là source record có thể edit/filter/search.
- `lms_question_versions` là immutable snapshot của question tại thời điểm publish.
- `lms_quiz_question_items` không clone full question content; nó reference `question_id` và `question_version_id`.
- `lms_quiz_versions.snapshot_json` clone snapshot của quiz và question versions khi publish quiz.
- Runtime nên dùng quiz version snapshot, không query live question bank.
- Flashcard hiện không có standalone deck table. Flashcard bắt buộc đi qua `lms_lessons` + `lms_lesson_flashcard_bindings`.
- `series_name`/`source_set` là grouping nghiệp vụ để quản lý content theo sách, bộ đề, chủ đề hoặc legacy series. Không filter quản trị bằng JSON metadata khi có nhu cầu dùng thường xuyên.

Ý nghĩa cho migration:

- Import mỗi old quiz item thành một question bank question.
- Tạo question version ngay sau khi import question.
- Tạo quiz item reference tới đúng question version.
- Publish/create quiz version để đóng băng bài test.
- Sửa question bank sau migration không được làm thay đổi quiz đã publish.
- Tạo content series first-class và link quiz/flashcard vào pivot tương ứng để sau này lọc, gom nhóm, hoặc gán lại vào course mới.

## 5. Vì Sao Không Dùng Python Ghi Trực Tiếp LMS DB

Python rất phù hợp để xử lý legacy data một lần:

- parse old JSON blobs
- normalize HTML/text
- parse answer/correct token
- resolve media files
- generate report
- xuất JSON/JSONL để review

Nhưng Python không nên insert trực tiếp vào LMS database vì dễ bypass invariants của Laravel app:

- UUID convention
- enum values
- company context
- question version snapshot
- quiz version snapshot
- media asset conventions
- Eloquent casts/status expectations
- relationship constraints
- idempotency mapping

Do đó phân vai như sau:

| Layer | Nhiệm vụ | Có ghi LMS DB không |
|---|---|---|
| Python extractor | Read old DB/files, normalize, validate, export JSON/JSONL | Không |
| JSON staging | Contract trung gian, review được, diff được | Không |
| Laravel importer | Read JSON, create LMS records, copy media via `Storage`, write mappings | Có |

## 6. Proposed File Layout

Không cần biến migration thành product feature lớn. Nhưng cần đủ structure để agent coding triển khai ổn định.

Python side:

```text
scripts/legacy-cosmos/
  export_legacy.py
  parsers.py
  normalizers.py
  media.py
  README.md
```

Staging output:

```text
storage/app/legacy/cosmos/staging/
  manifest.json
  taxonomy_manifest.jsonl
  media_manifest.jsonl
  questions.jsonl
  quizzes.jsonl
  quiz_sections.jsonl
  quiz_items.jsonl
  flashcard_decks.jsonl
  import_report.json
```

Laravel side:

```text
app/Console/Commands/Legacy/CosmosImportJsonCommand.php
app/Console/Commands/Legacy/CosmosVerifyCommand.php
modules/lms/Services/Legacy/Cosmos/
  CosmosJsonReader.php
  CosmosImportRunService.php
  CosmosMediaImportService.php
  CosmosQuestionImportService.php
  CosmosQuizImportService.php
  CosmosFlashcardImportService.php
  CosmosImportVerifier.php
```

Operational migrations:

```text
database/migrations/*_create_legacy_import_runs_table.php
database/migrations/*_create_legacy_import_mappings_table.php
database/migrations/*_create_lms_content_series_tables.php
database/migrations/*_update_lms_content_series_unique_constraints.php
```

Không thêm app dependency mới nếu chưa cần. Nếu Python cần package như `psycopg`, dùng local script environment riêng, không thêm vào Composer/npm dependencies.

## 7. Python Extractor Contract

Python extractor có nhiệm vụ làm mềm dữ liệu cũ thành JSON contract ổn định. Nó không được biết chi tiết Eloquent service, nhưng phải xuất đủ dữ liệu để Laravel importer tạo records đúng.

Command đề xuất:

```bash
python scripts/legacy-cosmos/export_legacy.py \
  --db-name=cosmos_db \
  --db-host=127.0.0.1 \
  --db-port=5432 \
  --media-root=public/old-system-data/quizzes \
  --out=storage/app/legacy/cosmos/staging
```

Options cần support:

- `--limit-quizzes=`
- `--only-quiz-id=`
- `--limit-quizlets=`
- `--only-quizlet-id=`
- `--strict`
- `--pretty`
- `--report-only`

Extractor outputs phải deterministic:

- Cùng input thì JSON output ổn định.
- Sort records theo old ID/display order.
- Stable keys không đổi giữa các lần chạy.
- Không embed absolute local path vào JSON ngoài `source_path`.
- Tất cả warnings phải vào `import_report.json`.

Python extractor nên validate:

- JSON parse được hay không.
- `quizzes.items` count có lệch `quizzes.total` không.
- question media reference có file thật không.
- answer/correct parse được không.
- question type có map được không.
- flashcard card có `front`/`back` sau normalize không.
- old roadmap/course chỉ dùng làm metadata, không tạo course output chính thức.

## 8. JSON Staging Schema

### 8.1 `manifest.json`

```json
{
  "schema_version": 1,
  "source": "cosmos_db_2023_07_16",
  "generated_at": "2026-05-26T00:00:00Z",
  "source_database": "cosmos_db",
  "media_root": "public/old-system-data/quizzes",
  "counts": {
    "quizzes": 1979,
    "questions": 82076,
    "quizlets": 818,
    "flashcard_cards": 38263,
    "media_references": 1849
  }
}
```

### 8.2 `questions.jsonl`

Mỗi line là một old quiz item đã normalize thành question bank candidate.

```json
{
  "stable_key": "cosmos:quiz:1133:item:1",
  "legacy": {
    "source": "cosmos",
    "old_quiz_id": 1133,
    "old_quiz_uuid": "55037474-40f6-4cfa-aa56-299ac13c727d",
    "old_item_id": 1,
    "old_question_type": "audio",
    "old_answer_type": "text",
    "old_group": "N3 Listening",
    "old_sub_group": "Mondai 1",
    "old_raw": {}
  },
  "taxonomy": {
    "subject": "Legacy Cosmos",
    "level": "N3",
    "topic": "Listening",
    "skill": "listening",
    "source_set": "unknown",
    "source_confidence": "medium"
  },
  "question": {
    "question_type": "listening",
    "prompt_md": "Question text",
    "stimulus_json": {
      "media": [
        {
          "legacy_media_key": "cosmos:media:55037474-40f6-4cfa-aa56-299ac13c727d:017.mp3",
          "type": "audio",
          "title": "017.mp3"
        }
      ]
    },
    "choices_json": [
      {"key": "a", "text": "Choice A"},
      {"key": "b", "text": "Choice B"}
    ],
    "correct_answer_json": {"key": "b"},
    "answer_schema_json": null,
    "explanation_md": null,
    "points": 1,
    "difficulty": null,
    "grading_method": "auto",
    "status": "published",
    "visibility": "company"
  },
  "quality": {
    "import_confidence": "high",
    "warnings": [],
    "has_audio": true,
    "has_image": false,
    "requires_manual_review": false
  }
}
```

Rules:

- `stable_key` là key chính để Laravel importer generate deterministic UUID.
- `legacy.old_raw` có thể là selected payload, không cần dump toàn bộ nếu quá lớn.
- `status = published` chỉ khi question có snapshot usable.
- Nếu no correct answer nhưng có thể chấm manual, dùng `question_type = essay` hoặc `short_answer`, `grading_method = manual`, vẫn có thể publish.
- Nếu unsupported format, set `status = draft`, `requires_manual_review = true`; quiz chứa câu này không nên publish tự động.

### 8.3 `media_manifest.jsonl`

```json
{
  "stable_key": "cosmos:media:55037474-40f6-4cfa-aa56-299ac13c727d:017.mp3",
  "legacy": {
    "old_quiz_uuid": "55037474-40f6-4cfa-aa56-299ac13c727d",
    "file_name": "017.mp3",
    "source_path": "public/old-system-data/quizzes/55037474-40f6-4cfa-aa56-299ac13c727d/017.mp3"
  },
  "asset": {
    "asset_type": "audio",
    "mime_type": "audio/mpeg",
    "size_bytes": 123456,
    "sha256": "..."
  },
  "usage": {
    "referenced": true,
    "orphan": false
  }
}
```

Rules:

- JSON chỉ lưu source path và metadata.
- Laravel importer quyết định target disk/path.
- Phase test dùng `--disk=public`.
- Later S3 dùng lại staging JSON với `--disk=s3`.

### 8.4 `quizzes.jsonl`

```json
{
  "stable_key": "cosmos:quiz:1133",
  "legacy": {
    "old_quiz_id": 1133,
    "old_quiz_uuid": "55037474-40f6-4cfa-aa56-299ac13c727d",
    "old_status": "ready",
    "old_licensed": "teacher",
    "old_total": 40,
    "old_context": {
      "pretest": false,
      "class_contest_types": ["exercise"],
      "roadmap_refs": []
    }
  },
  "quiz": {
    "title": "Legacy quiz title",
    "description": null,
    "quiz_type": "practice",
    "status": "published",
    "visibility": "company"
  },
  "settings": {
    "time_limit_minutes": 30,
    "attempt_limit": null,
    "shuffle_questions": false,
    "shuffle_choices": false,
    "randomize_sections": false,
    "pass_score": null,
    "grading_mode": "auto",
    "question_selection_mode": "fixed",
    "show_result_policy": "after_submit"
  },
  "quality": {
    "publishable": true,
    "warnings": []
  }
}
```

`quiz_type` precedence:

1. Nếu referenced bởi `pretests`, dùng `placement_test`.
2. Nếu referenced bởi `class_contests.type = homework`, dùng `homework`.
3. Nếu referenced bởi `class_contests.type = contest`, dùng `exam`.
4. Nếu referenced bởi `class_contests.type = exercise`, dùng `practice`.
5. Còn lại dùng `checkpoint`.

### 8.5 `quiz_sections.jsonl`

```json
{
  "stable_key": "cosmos:quiz:1133:section:N3 Listening/Mondai 1",
  "quiz_stable_key": "cosmos:quiz:1133",
  "title": "N3 Listening / Mondai 1",
  "display_order": 1,
  "legacy": {
    "old_group": "N3 Listening",
    "old_sub_group": "Mondai 1"
  }
}
```

Nếu old item không có group/sub group, dùng section title `Questions`.

### 8.6 `quiz_items.jsonl`

```json
{
  "stable_key": "cosmos:quiz:1133:item:1",
  "quiz_stable_key": "cosmos:quiz:1133",
  "section_stable_key": "cosmos:quiz:1133:section:N3 Listening/Mondai 1",
  "question_stable_key": "cosmos:quiz:1133:item:1",
  "item_type": "fixed_question",
  "display_order": 1,
  "points": 1,
  "is_required": true,
  "settings_json": {}
}
```

### 8.7 `flashcard_decks.jsonl`

Mỗi old quizlet thành một flashcard deck candidate. Khi import vào LMS, deck này sẽ thành một flashcard lesson trong technical library course.

```json
{
  "stable_key": "cosmos:quizlet:818",
  "legacy": {
    "old_quizlet_id": 818,
    "old_quizlet_uuid": "...",
    "old_status": "published",
    "old_licensed": "teacher",
    "old_categories": [],
    "old_tags": [],
    "old_roadmap_refs": []
  },
  "taxonomy": {
    "subject": "Legacy Cosmos",
    "level": "N5",
    "topic": "Vocabulary",
    "source_set": "unknown",
    "source_confidence": "medium"
  },
  "lesson": {
    "title": "Legacy flashcards title",
    "status": "draft"
  },
  "cards": [
    {
      "stable_key": "cosmos:quizlet:818:card:1",
      "front": "みます",
      "back": "xem, kham benh",
      "legacy": {
        "old_card_id": 1,
        "old_category": null
      }
    }
  ],
  "quality": {
    "card_count": 20,
    "warnings": []
  }
}
```

Rules:

- `cards_json` trong LMS chỉ nên chứa fields UI cần: `front`, `back`.
- Legacy card IDs/categories/settings lưu trong import mappings hoặc lesson metadata/report.
- Cards không có `front` hoặc `back` sau normalize phải đưa vào warning.

## 9. Parser và Normalization Rules

Old question type distribution:

- `paragraph/text`: 61,245
- `multiplechoice/text`: 8,751
- `text/text`: 6,986
- `typing/input`: 1,976
- `audio/text`: 1,452
- `ordering/drop`: 792
- typo/edge values khác: số lượng nhỏ

Question type mapping:

| Old type | Old answer type | New type | Rule |
|---|---|---|---|
| `paragraph`, `text` | `text` | `single_choice` hoặc `multiple_choice` | Parse choices từ `answer`; chỉ dùng multiple khi có hơn một correct token. |
| `multiplechoice`, `mutiplechoice` | `text` | `single_choice` hoặc `multiple_choice` | Tên cũ không đáng tin vì đa số rows chỉ có một correct answer. |
| `audio` | `text` | `listening` | Add audio/image vào `stimulus_json.media`; parse choices như trên. |
| `ordering` | `drop` | `ordering` | Parse choices từ `answer`; parse correct order từ `correct`. |
| `typing` | `input`/`text` | `short_answer` hoặc `essay` | Dùng `short_answer` khi có accepted answers; nếu không thì `essay` manual. |
| blank/unknown | any | `essay` hoặc `single_choice` | Infer từ answers; nếu không infer được thì manual `essay`. |

Answer parser:

- Old delimiter thường là `brhx;`.
- Convert `brhx;` thành item boundaries cho choices và correct tokens.
- Strip numbering đầu dòng như `1.`, `2.`, `1)`.
- Xem `1` và `true` là correct.
- Xem `0`, `false`, blank là incorrect.
- Generate choice keys `a`, `b`, `c`, ...
- Single choice: `correct_answer_json = {"key": "b"}`.
- Multiple choice: `correct_answer_json = {"keys": ["a", "c"]}`.
- Ordering: `correct_answer_json = {"order": ["a", "c", "b"]}`.
- Nếu không có correct token, chuyển sang manual grading hoặc mark review tùy question type.

Text normalizer:

- `html_entity_decode()`
- Convert `<br>`, `<br/>`, `<p>`, `</p>`, `div` boundaries, và `brhx;` thành newline.
- Convert đơn giản `<b>`, `<strong>`, `<i>`, `<u>` sang Markdown khi thực tế làm được.
- Strip unsafe tags và toàn bộ attributes.
- Trim repeated whitespace.
- Preserve raw/selected original trong `legacy.old_raw` hoặc mapping payload.

Không import raw HTML trực tiếp vào UI-facing fields.

## 10. Taxonomy và Filter Metadata

Mục tiêu là sau này filter được question bank dễ dàng, không chỉ import cho có dữ liệu.

Mỗi question nên có:

- `subject`: mặc định `Legacy Cosmos`
- `level`: `N5`, `N4`, `N3`, `N2`, `N1` nếu infer được
- `topic`: vocabulary, grammar, reading, listening, kanji, mixed, hoặc category/tag cụ thể
- `skill`: vocabulary, grammar, reading, listening, kanji, mixed
- `source_set`: tên quiz/quizlet/category/tag/book nếu infer được
- `source_confidence`: high/medium/low
- `import_confidence`: high/medium/low
- `requires_manual_review`: boolean
- `has_audio`, `has_image`
- `old_quiz_id`, `old_item_id`, `old_group`, `old_sub_group`

Mapping vào DB:

- `lms_question_subjects`, `lms_question_levels`, `lms_question_topics` dùng cho taxonomy chuẩn.
- `lms_content_series` dùng cho `source_set`/`series_name` để filter ở màn hình quản lý.
- `lms_content_series_quizzes` link quiz vào series; một quiz có thể thuộc nhiều series nếu các câu hỏi đến từ nhiều `source_set`.
- `lms_content_series_lessons` link flashcard lesson vào series.
- `lms_question_bank_questions.metadata_json.legacy` dùng cho source/debug/filter phụ.
- `legacy_import_mappings.source_payload_json` dùng cho payload audit chi tiết.

Không deduplicate ở phase đầu. Nếu câu giống nhau xuất hiện ở nhiều quiz, vẫn import từng old item thành question riêng. Dedup chỉ nên làm sau content QA.

Quy tắc `series`:

- Unique identity của legacy series là `company_id + source + source_key`; với Cosmos, `source = cosmos`, `source_key = source_set` gốc.
- `slug` chỉ dùng cho display/search-friendly URL sau này, không unique, vì old data có nhiều tên khác nhau normalize ra cùng slug.
- `series_type` mặc định `legacy_series`; sau QA có thể đổi sang `book`, `exam_pack`, `topic_pack`, hoặc `custom`.
- `level_id`, `skill`, `subject_id` infer từ taxonomy tốt nhất hiện có, nhưng không được làm mất `source_key` gốc.

## 11. Laravel Importer Contract

Command đề xuất:

```bash
php artisan legacy:cosmos:import-json \
  --path=storage/app/legacy/cosmos/staging \
  --company=opendev \
  --disk=public \
  --media-prefix=lms/legacy/cosmos \
  --dry-run
```

Run thật:

```bash
php artisan legacy:cosmos:import-json \
  --path=storage/app/legacy/cosmos/staging \
  --company=opendev \
  --disk=public \
  --media-prefix=lms/legacy/cosmos
```

Verify:

```bash
php artisan legacy:cosmos:verify \
  --path=storage/app/legacy/cosmos/staging \
  --company=opendev
```

Options cần support:

- `--dry-run`
- `--force`
- `--only=media|taxonomy|questions|quizzes|flashcards`
- `--only-quiz-id=`
- `--only-quizlet-id=`
- `--limit=`
- `--disk=public`
- `--media-prefix=lms/legacy/cosmos`

Importer responsibilities:

1. Validate `manifest.json.schema_version`.
2. Create `legacy_import_runs`.
3. Create/update taxonomy records.
4. Import media assets and copy files through Laravel `Storage`.
5. Import question bank questions.
6. Create question versions from imported question snapshots.
7. Normalize `source_set`/`series_name` thành `lms_content_series`.
8. Import quizzes/settings/sections/items và link vào `lms_content_series_quizzes`.
9. Create quiz versions for publishable quizzes.
10. Create technical flashcard library course/module if missing.
11. Import flashcard lessons, `cards_json`, và link vào `lms_content_series_lessons`.
12. Write `legacy_import_mappings`.
13. Produce summary report.

Importer phải idempotent:

- Rerun không duplicate rows.
- Deterministic UUIDv7 từ `stable_key`.
- Mapping unique theo `source`, `source_table`, `source_id`, `target_table`.
- Nếu checksum không đổi thì skip.
- Nếu checksum đổi và không có `--force`, report conflict.

## 12. Import Mapping Tables

Các bảng LMS hiện tại không có `legacy_id` columns. Cần thêm operational tables để import idempotent và audit được.

`legacy_import_runs`:

| Column | Mục đích |
|---|---|
| `id` UUID | Run ID |
| `source` string | `cosmos_db_2023_07_16` |
| `status` string | `running`, `completed`, `failed` |
| `started_at`, `finished_at` | Audit timing |
| `summary_json` jsonb | Counts và warnings |

`legacy_import_mappings`:

| Column | Mục đích |
|---|---|
| `id` UUID | Mapping ID |
| `run_id` UUID | Import run |
| `source` string | `cosmos` |
| `source_table` string | old table/artifact name |
| `source_id` string | old integer ID, UUID, hoặc stable key |
| `target_table` string | new LMS table |
| `target_id` UUID | new LMS UUID |
| `checksum` string nullable | row/file checksum |
| `source_payload_json` jsonb nullable | selected legacy fields không có target column |

Suggested unique index:

```php
$table->unique(['source', 'source_table', 'source_id', 'target_table']);
```

## 12.1. Content Series Tables

Content series là phần refactor bắt buộc để giải quyết nhu cầu lọc quiz theo `series_name` trên màn hình quản lý mà không phải query sâu vào JSON metadata.

`lms_content_series`:

| Column | Mục đích |
|---|---|
| `id` UUID | Series ID |
| `company_id` UUID | Tenant scope |
| `subject_id`, `level_id` UUID nullable | Taxonomy infer được |
| `name` string | Tên hiển thị, ví dụ `N5 choukai` |
| `slug` string | Slug không unique, chỉ hỗ trợ display/search |
| `series_type` string | `legacy_series`, `book`, `exam_pack`, `topic_pack`, `custom` |
| `skill` string nullable | vocabulary/grammar/reading/listening/kanji/mixed |
| `source` string | `cosmos` với import cũ, `manual` với series tạo tay |
| `source_key` string nullable | `source_set` gốc, giữ nguyên để audit/idempotency |
| `metadata_json` jsonb | Taxonomy/source trace phụ |

Indexes/constraints:

- Primary key: `id`.
- Unique: `company_id`, `source`, `source_key`.
- Non-unique index: `company_id`, `slug`.
- Non-unique index: `company_id`, `series_type`.
- Non-unique index: `company_id`, `level_id`, `skill`.

Không dùng unique trên `company_id + slug`: old data có case khác nhau hoặc dấu khác nhau nhưng normalize ra cùng slug, ví dụ `N5_Minna_Tu vung` và `N5_Minna_Tu Vung`.

`lms_content_series_quizzes`:

| Column | Mục đích |
|---|---|
| `series_id` UUID | FK tới `lms_content_series` |
| `quiz_id` UUID | FK tới `lms_quizzes` |
| `display_order` int | Order theo old quiz id/order nếu có |
| `is_primary` bool | Series chính của quiz, chọn theo số câu nhiều nhất |
| `question_count` int nullable | Số câu trong quiz thuộc series này |
| `metadata_json` jsonb | Trace `quiz_stable_key`, `series_source_set` |

Unique: `series_id`, `quiz_id`.

`lms_content_series_lessons`:

| Column | Mục đích |
|---|---|
| `series_id` UUID | FK tới `lms_content_series` |
| `lesson_id` UUID | FK tới `lms_lessons` |
| `display_order` int | Order theo old quizlet id/order nếu có |
| `is_primary` bool | Mặc định true cho flashcard import |
| `card_count` int nullable | Số cards trong old deck |
| `metadata_json` jsonb | Trace `deck_stable_key`, `series_source_set` |

Unique: `series_id`, `lesson_id`.

UI quản lý quiz nên filter bằng `series_id` query param và `whereHas('contentSeries')`, không đọc `question_bank.metadata_json`. Điều này giữ query rõ ràng, index được, và phù hợp với việc sau này tạo/merge course mới từ các series đã QA.

## 13. Media Import Strategy

Facts:

- 173 quiz UUID folders.
- Toàn bộ 173 match `quizzes.uuid`.
- 1,849 distinct media references có trên disk.
- Có 28 unreferenced files trong các folders đó.

Phase test:

- Dùng `--disk=public`.
- Target path: `lms/legacy/cosmos/quizzes/{quiz_uuid}/{filename}`.
- Register vào `lms_media_assets` với `disk = public`.
- `asset_type = audio` cho `mp3`/`wav`.
- `asset_type = image` cho `jpg`/`jpeg`/`png`.
- Lưu SHA-256 checksum.
- Với referenced files, replace `legacy_media_key` trong question `stimulus_json.media` bằng `media_asset_id`.
- Tạo `lms_media_attachments` với `purpose = question_stimulus`.

Sau này S3:

- Không đổi Python staging JSON.
- Chạy importer với `--disk=s3`.
- Target path vẫn dùng prefix ổn định.
- Không hardcode `public` vào JSON.

Orphan media:

- 28 unreferenced files nên import thành unattached media assets với metadata `orphan = true`, hoặc skip nếu được approve rõ ràng.
- Recommendation: import unattached trong phase đầu để không mất dữ liệu.

## 14. Quiz Import Details

Old `quizzes` sang new `lms_quizzes`:

| Old field | New field | Rule |
|---|---|---|
| `quizzes.id` | mapping only | Giữ làm `source_id`. |
| `quizzes.uuid` | mapping/source payload | Preserve, không dùng làm target primary key. |
| `name` | `title` | Fallback sang `series_name`, rồi `Legacy quiz #{id}`. |
| `meta_description` | `description` | Fallback null. |
| `duration` | `lms_quiz_settings.time_limit_minutes` | Null hoặc `0` thành null. |
| `status` | `status` | `ready` => `published` nếu toàn bộ items publishable; còn lại `draft`. |
| `licensed` | `visibility` | `public` => `public`; `teacher` => `company`; `private` => `private`; còn lại `private`. |
| `created_by`/`updated_by` | `created_by` | Null hoặc system import user. |
| `created_at`/`updated_at` | timestamps | Preserve nếu có thể. |

Quiz publish rule:

- Nếu mọi fixed item có `question_version_id`, quiz có thể publish và tạo `lms_quiz_versions`.
- Nếu có unsupported/draft question chưa có usable version, quiz giữ `draft` và report warning.
- Không publish quiz chỉ để “đủ count”.

Quiz series link:

- Sau khi import quiz items, gom `source_set` từ question snapshots trong quiz.
- Tạo một row `lms_content_series_quizzes` cho mỗi `source_set` xuất hiện trong quiz.
- `is_primary = true` cho series có nhiều câu nhất trong quiz.
- `question_count` lưu số câu thuộc series đó để audit và hỗ trợ QA.
- Màn hình quản lý quiz lọc bằng `series_id`, không cần inspect question metadata.

Quiz settings default:

| Field | Rule |
|---|---|
| `time_limit_minutes` | old `duration` nếu positive |
| `attempt_limit` | null |
| `shuffle_questions` | false |
| `shuffle_choices` | false |
| `randomize_sections` | false |
| `pass_score` | null |
| `grading_mode` | `auto` nếu toàn bộ items auto-scorable; `mixed` nếu có manual item |
| `question_selection_mode` | `fixed` |
| `show_result_policy` | `after_submit` |

Section mapping:

- Section key: `group` + `sub_group` khi có.
- Section title:
  - `group / sub_group` khi có cả hai
  - `group` khi chỉ có group
  - `sub_group` khi chỉ có sub group
  - fallback `Questions`
- Preserve original group metadata trong mapping payload.

## 15. Flashcard Import Details

Old `quizlets.items` rows có dạng:

```json
{"term": "みます", "definition": "xem, kham benh", "image": null, "audio": null, "id": 1}
```

Observed facts:

- 818 old quizlets.
- 784 quizlets có items.
- 38,263 total flashcard cards.
- Keys `image` và `audio` tồn tại, nhưng toàn bộ cards hiện có media null/empty.

Current constraint:

- `lms_lesson_flashcard_bindings` cần `lesson_id`.
- `lms_lessons` cần `course_id` và `module_id`.
- Vì vậy cần technical library course để chứa flashcards.

Technical container:

```text
Course: Legacy Cosmos Flashcard Library
Status: draft
Module examples:
  - N5 Vocabulary
  - N4 Vocabulary
  - Unclassified
Lessons:
  - one lesson per old quizlet
```

Rules:

- Đây không phải learner-facing course.
- Không publish course này.
- Dùng để giữ flashcard content trong schema hiện tại.
- Khi tạo course mới sau này, có thể copy/rebind flashcard lesson content sang course chính thức.
- Link mỗi flashcard lesson vào `lms_content_series_lessons` bằng `source_set`/taxonomy của deck để có thể lọc và reuse theo series.

Mapping:

| Old field | New field | Rule |
|---|---|---|
| `quizlets.title` | `lms_lessons.title` | Fallback `Legacy flashcards #{id}`. |
| `quizlets.uuid` | mapping payload | Preserve để audit. |
| `quizlets.status` | lesson status | Default `draft` trong library container. |
| `quizlets.licensed` | metadata | Store trong mapping. |
| card `term` | card `front` | Normalize HTML/separators. |
| card `definition` | card `back` | Normalize HTML/separators. |

Recommended `cards_json`:

```json
[
  {
    "front": "みます",
    "back": "xem, kham benh"
  }
]
```

Không đưa legacy-only fields vào UI-facing `cards_json` trừ khi product chấp nhận.

## 16. Course Reconstruction Sau Migration

Không tạo course chính thức từ old roadmaps trong phase đầu.

Sau khi quiz/question/flashcard import ổn, bước tiếp theo nên là tạo `Course-Reconstruction-Proposal.md` dựa trên dữ liệu thực tế:

- group theo JLPT level
- group theo skill: vocabulary, grammar, listening, reading, kanji
- group theo topic/category/tag
- detect source book/series nếu title/category đủ rõ
- đưa ambiguous content vào review bucket

Course mới nên được thiết kế từ mục tiêu học hiện tại, không phụ thuộc mù quáng vào old roadmap.

Ví dụ course mới có thể là:

- `JLPT N5 Vocabulary Practice`
- `JLPT N5 Grammar Checkpoints`
- `JLPT N4 Listening Practice`
- `JLPT N3 Mixed Review`

Rules khi tạo course mới:

- Chỉ bind quiz/flashcard đã import và đã QA.
- Không dùng old roadmap order nếu chưa review.
- Với flashcards, copy/recreate lesson bindings từ library container sang course thật.
- Với quiz, bind tới published `lms_quiz_versions`.

## 17. Optional Runtime Result Migration

Không đưa `contest_results` vào phase đầu.

Lý do:

- Current DB không có email overlap với old users.
- `lms_quiz_attempts.learner_id` cần current `users.id`.
- Classroom/course context cần mapping từ old `classrooms`, `class_members`, `class_contests`, `class_roadmaps`.
- Nếu course mới khác course cũ, runtime history cũ có thể gây hiểu nhầm.

Nếu sau này cần runtime migration:

1. Import/map users trước.
2. Import/map classrooms và classroom members.
3. Quyết định cách map old course context sang course mới.
4. Convert `contest_results` sang `lms_quiz_attempts`.
5. Convert từng result item sang `lms_quiz_attempt_answers`.

Không implement runtime migration trong task quiz/flashcard content migration.

## 18. Import Order

Recommended implementation order:

1. Implement Python parser/normalizer unit fixtures.
2. Generate JSON/JSONL staging với small sample.
3. Review `import_report.json`.
4. Add `legacy_import_runs` và `legacy_import_mappings`.
5. Add `lms_content_series`, `lms_content_series_quizzes`, `lms_content_series_lessons`.
6. Implement Laravel JSON reader và dry-run validator.
7. Import taxonomy.
8. Import media to `public` disk.
9. Import question bank questions.
10. Create question versions.
11. Import quizzes/settings/sections/items và content series links.
12. Create quiz versions for publishable quizzes.
13. Create flashcard library course/module.
14. Import flashcard lessons/bindings và content series links.
15. Run verifier.
16. Sample QA trong management preview và student runtime.

Recommended first smoke run:

```bash
python scripts/legacy-cosmos/export_legacy.py \
  --db-name=cosmos_db \
  --media-root=public/old-system-data/quizzes \
  --out=storage/app/legacy/cosmos/staging \
  --limit-quizzes=5 \
  --limit-quizlets=5 \
  --pretty

php artisan legacy:cosmos:import-json \
  --path=storage/app/legacy/cosmos/staging \
  --company=opendev \
  --disk=public \
  --media-prefix=lms/legacy/cosmos \
  --dry-run
```

## 19. Validation and Test Plan

Python tests/fixtures:

- parse `brhx;` choice strings
- map `true`/`1` correct tokens
- handle no-correct và multi-correct cases
- parse ordering answers
- normalize HTML thành safe text/Markdown
- resolve `question_audio` và `image` sang expected paths
- report missing media
- generate deterministic stable keys

Laravel Pest tests:

- imports one media manifest row into `lms_media_assets`
- imports one single-choice question and creates question version
- imports one audio/image question and attaches media
- imports one quiz with one fixed question item
- creates quiz version snapshot containing `question_snapshot`
- creates `lms_content_series` and links imported quiz by `series_id`
- imports one quizlet as flashcard lesson in library course
- links imported flashcard lesson by `series_id`
- rerun import is idempotent
- dry-run creates no rows
- unsupported question keeps quiz draft and reports warning

Minimum commands after implementation:

```bash
php artisan test --compact --filter=LegacyCosmos
vendor/bin/pint --dirty --format agent
```

## 20. Verification Checklist

After full content import:

- Imported question count equals intended old quiz item scope.
- Imported quiz count equals intended old quiz scope.
- Every imported fixed quiz item has `question_id`.
- Every publishable fixed quiz item has `question_version_id`.
- Every published quiz has at least one `lms_quiz_versions` row.
- Quiz version snapshot contains `items[*].question_snapshot`.
- Imported flashcard lesson count equals intended old quizlet scope.
- Every imported flashcard lesson has non-empty `cards_json`.
- Imported content series count matches distinct `source_set` scope.
- Quiz management can filter by `series_id` without reading question metadata.
- Referenced media count is 1,849.
- Missing referenced media count is 0.
- Orphan/unreferenced quiz media count is 28.
- No raw unsafe HTML visible in quiz preview.
- Sample listening quiz renders both audio and image.
- Flashcard library course remains draft/private and is not treated as final learner course.

Useful verification queries:

```sql
select count(*) from lms_question_bank_questions;
select count(*) from lms_question_versions;
select count(*) from lms_quizzes;
select count(*) from lms_quiz_question_items where question_version_id is not null;
select count(*) from lms_quiz_versions where version_no = 1;
select count(*) from lms_lesson_flashcard_bindings;
select count(*) from lms_media_assets where metadata_json->'legacy'->>'source' = 'cosmos';
select count(*) from lms_content_series where source = 'cosmos';
select count(*) from lms_content_series_quizzes;
select count(*) from lms_content_series_lessons;
```

## 21. Risks and Decisions

| Risk / decision | Recommendation |
|---|---|
| Python direct DB insert | Không làm. Python chỉ export JSON; Laravel importer ghi LMS DB. |
| Old course/roadmap không chính xác | Không import thành course chính thức. Chỉ preserve metadata. |
| Flashcard không có standalone table | Dùng draft/private `Legacy Cosmos Flashcard Library` container. |
| Raw HTML trong old prompts/cards | Normalize thành safe text/Markdown; preserve selected raw payload. |
| Old no-correct questions | Convert sang manual grading nếu hợp lý; nếu không thì draft/review. |
| Old duplicate questions | Không deduplicate phase đầu. |
| Old `series_name` normalize trùng slug | Không unique theo slug; unique theo `company_id + source + source_key`. |
| Filter series qua JSON metadata | Không làm cho màn hình quản lý. Dùng `lms_content_series_*` để query rõ ràng và index được. |
| Reusing old UUIDs | Không dùng old UUID làm target primary key; preserve trong mappings. |
| Media storage phase test | Dùng `--disk=public`; importer phải support đổi sang S3 sau này. |
| Unreferenced media | Import unattached với `orphan = true`, trừ khi được approve skip. |
| Unsupported questions inside quiz | Không publish quiz tự động; report warning. |
| User/runtime history | Không migrate phase đầu. |

## 22. Final Target State

Sau migration phase đầu, hệ thống nên có:

1. Question bank chứa từng old quiz item, có taxonomy và legacy metadata để filter.
2. Question versions đóng băng nội dung từng imported question.
3. Quizzes mới tương ứng old quizzes, reference đúng question/version.
4. Quiz versions snapshot để runtime ổn định.
5. Media assets đã copy/register, trước mắt có thể dùng `public` disk.
6. Flashcard lessons nằm trong draft/private technical library course.
7. Content series first-class để lọc quiz/flashcard theo book/series/source set.
8. JSON staging và import mappings để audit, rerun, debug.

Chưa có:

- learner-facing courses mới
- old roadmap import chính thức
- runtime attempts/results
- user/classroom mapping
- deduplicated question bank

Các bước này nên làm sau khi content migration đã pass QA.
