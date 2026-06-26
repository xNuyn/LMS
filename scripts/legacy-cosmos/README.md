# Legacy Cosmos Quiz/Flashcard Migration

Tool này dùng cho migration một lần từ hệ thống Cosmos cũ sang LMS hiện tại, chỉ tập trung vào quiz, question bank, flashcard và media liên quan. Không migration avatar và không migration course cũ.

## Luồng Chạy

1. Export dữ liệu cũ từ PostgreSQL Cosmos sang JSON/JSONL staging.
2. Dry-run importer để kiểm tra parser và số lượng record.
3. Chạy migration Laravel để tạo bảng audit/idempotency.
4. Import JSON/JSONL vào database LMS và copy media vào disk `public`.
5. Verify counts trong database và số file media.

## Export Smoke Test

```bash
PGPASSWORD=<legacy-db-password> python3 scripts/legacy-cosmos/export_legacy.py \
  --db-name=cosmos_db \
  --db-host=127.0.0.1 \
  --db-port=5432 \
  --db-user=postgres \
  --media-root=public/old-system-data/quizzes \
  --out=storage/app/legacy/cosmos/staging-smoke \
  --limit-quizzes=5 \
  --limit-quizlets=5
```

## Export Full Dataset

```bash
PGPASSWORD=<legacy-db-password> python3 scripts/legacy-cosmos/export_legacy.py \
  --db-name=cosmos_db \
  --db-host=127.0.0.1 \
  --db-port=5432 \
  --db-user=postgres \
  --media-root=public/old-system-data/quizzes \
  --out=storage/app/legacy/cosmos/staging
```

Staging files:

- `manifest.json`
- `taxonomy_manifest.jsonl`
- `media_manifest.jsonl`
- `questions.jsonl`
- `quizzes.jsonl`
- `quiz_sections.jsonl`
- `quiz_items.jsonl`
- `flashcard_decks.jsonl`
- `import_report.json`

## Import Vào LMS

Chạy migrations trước:

```bash
php artisan migrate --no-interaction
```

Dry-run:

```bash
php artisan legacy:cosmos:import-json \
  --path=storage/app/legacy/cosmos/staging \
  --company=opendev \
  --disk=public \
  --media-prefix=lms/legacy/cosmos \
  --dry-run \
  --no-interaction
```

Import thật:

```bash
php artisan legacy:cosmos:import-json \
  --path=storage/app/legacy/cosmos/staging \
  --company=opendev \
  --disk=public \
  --media-prefix=lms/legacy/cosmos \
  --no-interaction
```

Importer dùng deterministic UUID và `upsert`, nên có thể rerun cùng staging mà không tạo record trùng. Hai bảng `legacy_import_runs` và `legacy_import_mappings` chỉ phục vụ audit/idempotency cho migration: biết lần import nào completed/failed, và map old source id sang target id mới.

## Clean Và Import Lại

Trong giai đoạn development có thể xoá sạch dữ liệu Cosmos đã import rồi export/import lại:

```bash
php artisan legacy:cosmos:purge \
  --company=opendev \
  --disk=public \
  --dry-run \
  --no-interaction
```

Xoá thật:

```bash
php artisan legacy:cosmos:purge \
  --company=opendev \
  --disk=public \
  --force \
  --no-interaction
```

Command này chỉ xoá dữ liệu có mapping/source Cosmos: quiz, question bank, flashcard lessons, content series, media assets, media files và audit rows. Không xoá user/company/admin hiện tại.

## Normalization Khi Import

- Quiz cũ có `question_count = 0` được import với `question_count = null` để đúng constraint hiện tại.
- `lms_quiz_sections.title` bị giới hạn 255 ký tự; importer cắt title khi ghi vào table chính.
- Full payload gốc vẫn được giữ trong `legacy_import_mappings.source_payload_json`.
- Flashcard được import vào Flashcard Bank (`lms_flashcard_decks`, `lms_flashcard_cards`, `lms_flashcard_deck_versions`) và đồng thời tạo lesson binding trong draft course kỹ thuật `Legacy Cosmos Flashcard Library`.
- Lesson flashcard legacy không còn ghi `cards_json`; binding trỏ tới deck version v1 và giữ `flashcard_snapshot_json` để course publish/student runtime đọc snapshot ổn định.
- `series_name` cũ được chuẩn hóa thành `lms_content_series`, rồi gán quiz vào `lms_content_series_quizzes` và flashcard lessons vào `lms_content_series_lessons`.
- Section quiz được normalize theo skill/question type, ví dụ `Từ vựng - Chọn đáp án đúng`, thay vì giữ section generic `Questions` hoặc section chỉ có 1 câu do dữ liệu cũ lệch group.
- Taxonomy cố gắng nhận diện sách/bộ học phổ biến từ tên cũ, ví dụ `Minna no Nihongo`, `N5`, `Vocabulary`, `Bài 17`.
- Media được copy vào disk `public`, mặc định dưới `storage/app/public/lms/legacy/cosmos`.
- Một số file nghe cũ có đuôi `.mp3` nhưng container thực tế là ASF/WMA, browser không play được nếu stream như MP3. Importer sẽ tự detect ASF header và transcode sang MP3 thật bằng `ffmpeg`, giữ nguyên tên file/URL nhưng cập nhật `mime_type`, `size_bytes`, `checksum` và `metadata_json.normalization`.

Nếu chỉ muốn sửa lại media đã import sau khi cập nhật code:

```bash
php artisan legacy:cosmos:import-json \
  --path=storage/app/legacy/cosmos/staging \
  --company=opendev \
  --disk=public \
  --media-prefix=lms/legacy/cosmos \
  --only=media \
  --no-interaction
```

Máy chạy import cần có `ffmpeg` trong `PATH` khi dữ liệu cũ chứa ASF/WMA giả `.mp3`.

## Verify Sau Import

Kiểm tra mapping counts:

```sql
select target_table, count(*)
from legacy_import_mappings
where source = 'cosmos'
group by target_table
order by target_table;
```

Kiểm tra question bank:

```sql
select count(*) as question_count
from lms_question_bank_questions
where metadata_json->'legacy'->>'source' = 'cosmos';
```

Kiểm tra media files:

```bash
find storage/app/public/lms/legacy/cosmos -type f | wc -l
```

Kiểm tra series:

```sql
select count(*) as series_count
from lms_content_series
where source = 'cosmos';

select count(*) as quiz_series_links
from lms_content_series_quizzes;

select s.name, count(sq.quiz_id) as quiz_count
from lms_content_series s
join lms_content_series_quizzes sq on sq.series_id = s.id
where s.name ilike '%N5%choukai%'
group by s.id, s.name
order by quiz_count desc;
```

Expected full import hiện tại:

- `lms_question_bank_questions`: 82,076
- `lms_question_versions`: 82,076
- `lms_quizzes`: 1,862
- `lms_quiz_versions`: 1,842
- `lms_quiz_sections`: 1,948
- `lms_quiz_question_items`: 82,076
- `lms_media_assets`: 1,877
- `lms_content_series`: 879
- `lms_content_series_quizzes`: 1,840
- `lms_content_series_lessons`: 784
- `lms_flashcard_decks`: 784
- `lms_flashcard_cards`: theo `flashcard_cards` trong `import_report.json`
- `lms_flashcard_deck_versions`: 784
- `lms_lessons`: 784
- `lms_lesson_flashcard_bindings`: 784
- media files on disk: 1,877

## Tests

Python parser tests:

```bash
python3 -m unittest discover -s scripts/legacy-cosmos/tests
```

Laravel importer test:

```bash
php artisan test --compact tests/Feature/LegacyCosmosImportJsonCommandTest.php
```

Quiz management series filter test:

```bash
php artisan test --compact tests/Feature/LMS/AssessmentManagementTest.php --filter='quiz index can filter by content series without reading question metadata'
```
