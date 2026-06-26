# WBS-01.12: Setup MinIO / AWS S3 Storage Disk

## 1. Mục tiêu

Thiết lập private object storage cho Laravel để lưu file gốc của tài liệu.

Theo ADR-010, hệ thống dùng **S3-compatible Object Storage**, trong đó:

```text
- Local / Dev: MinIO
- Production: AWS S3 hoặc S3-compatible managed storage
````

File binary gốc lưu ở S3/MinIO.

PostgreSQL chỉ lưu metadata như:

```text
- storage_disk
- storage_bucket
- storage_key
- file_size
- mime_type
- checksum_sha256
- indexing_status
```

WBS-01.12 yêu cầu output là:

```text
Storage integration verified
```

Tức Laravel phải test được:

```text
- put object
- get object
- exists object
- delete object
```

---

## 2. Storage Strategy

| Environment | Storage                  | Ghi chú                                                                    |
| ----------- | ------------------------ | -------------------------------------------------------------------------- |
| Local / Dev | MinIO                    | Cài trực tiếp trên macOS bằng Homebrew, data nằm trong `.local/minio-data` |
| Staging     | MinIO hoặc S3-compatible | Có thể dùng giống dev hoặc managed storage                                 |
| Production  | AWS S3                   | Không cần cài, chỉ cấu hình bucket/IAM/env                                 |

Nguyên tắc bắt buộc:

```text
- Bucket private.
- Không dùng public URL cố định.
- Download/preview phải qua Laravel permission.
- RAG worker chỉ đọc file do Laravel dispatch job.
- PostgreSQL không lưu file binary.
- Không commit local MinIO data lên Git.
```

---

## 3. Local Dev: MinIO Setup on macOS

Dev local dùng MinIO cài trực tiếp trên macOS để giả lập S3-compatible object storage.

### 3.1. Cài MinIO

```bash
brew install minio
```

Kiểm tra:

```bash
minio --version
```

Expected example:

```text
minio version RELEASE.xxxx
Runtime: go...
```

---

### 3.2. Tạo thư mục data trong project

Đứng ở root project:

```bash
mkdir -p .local/minio-data
mkdir -p scripts
```

Thêm vào `.gitignore`:

```gitignore
.local/
```

Lý do:

```text
.local/minio-data là dữ liệu object storage local.
Không được commit lên Git.
```

---

### 3.3. Tạo script start MinIO

Tạo file:

```bash
nano scripts/minio-start.sh
```

Nội dung:

```bash
#!/usr/bin/env bash
set -e

export MINIO_ROOT_USER="${MINIO_ROOT_USER:-admin}"
export MINIO_ROOT_PASSWORD="${MINIO_ROOT_PASSWORD:-password123}"

mkdir -p ./.local/minio-data

minio server "$(pwd)/.local/minio-data" \
  --address "127.0.0.1:9000" \
  --console-address "127.0.0.1:9001"
```

Set quyền chạy:

```bash
chmod +x scripts/minio-start.sh
```

---

### 3.4. Chạy MinIO

```bash
./scripts/minio-start.sh
```

Nếu chạy thành công, terminal sẽ hiển thị endpoint tương tự:

```text
API: http://127.0.0.1:9000
WebUI: http://127.0.0.1:9001
```

Giữ terminal này đang chạy trong lúc dev.

---

### 3.5. Login MinIO Console

Mở browser:

```text
http://127.0.0.1:9001
```

Login:

```text
Username: admin
Password: password123
```

Tạo bucket:

```text
lms-storage
```

Bucket để private, không bật public access.

---

### 3.6. Nếu login MinIO bị lỗi

Dừng MinIO đang chạy:

```bash
pkill -f "minio server"
```

Kiểm tra port:

```bash
lsof -nP -iTCP:9000 -sTCP:LISTEN
lsof -nP -iTCP:9001 -sTCP:LISTEN
```

Nếu cần reset data dev local:

```bash
rm -rf .local/minio-data
mkdir -p .local/minio-data
```

Chạy lại:

```bash
./scripts/minio-start.sh
```

Login lại:

```text
Username: admin
Password: password123
```

---

## 4. Laravel Package

Nếu project chưa có S3 adapter:

```bash
composer require league/flysystem-aws-s3-v3
```

---

## 5. Laravel `.env`

### 5.1. Dev dùng MinIO local

```env
FILESYSTEM_DISK=s3

AWS_ACCESS_KEY_ID=admin
AWS_SECRET_ACCESS_KEY=password123
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=lms-storage
AWS_ENDPOINT=http://127.0.0.1:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_URL=
```

Ghi chú:

```text
AWS_DEFAULT_REGION:
- Với MinIO local, region không quá quan trọng.
- Laravel/AWS SDK vẫn cần có giá trị.
- Dùng us-east-1 là ổn.

AWS_BUCKET:
- Bắt buộc phải điền.
- Phải đúng tên bucket đã tạo trong MinIO Console.
```

Sau khi sửa `.env`:

```bash
php artisan config:clear
```

---

### 5.2. Production dùng AWS S3

Production không cần cài S3 vì S3 là managed service của AWS.

Cần chuẩn bị:

```text
- Private S3 bucket
- IAM User hoặc IAM Role
- Access policy giới hạn theo bucket/prefix
- Environment variables cho Laravel
```

`.env` production:

```env
FILESYSTEM_DISK=s3

AWS_ACCESS_KEY_ID=change_me
AWS_SECRET_ACCESS_KEY=change_me
AWS_DEFAULT_REGION=ap-northeast-1
AWS_BUCKET=prod-lms-storage
AWS_ENDPOINT=
AWS_USE_PATH_STYLE_ENDPOINT=false
AWS_URL=
```

Production nên dùng IAM User/Role có quyền tối thiểu:

```text
s3:PutObject
s3:GetObject
s3:DeleteObject
s3:ListBucket
```

Chỉ giới hạn trong bucket/prefix của application.

Ví dụ prefix application:

```text
companies/*
```

Không dùng public bucket.

---

## 6. Laravel Disk Config

Kiểm tra `config/filesystems.php` có disk `s3`:

```php
's3' => [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    'bucket' => env('AWS_BUCKET'),
    'url' => env('AWS_URL'),
    'endpoint' => env('AWS_ENDPOINT'),
    'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
    'throw' => true,
],
```

Sau khi sửa config hoặc `.env`:

```bash
php artisan config:clear
```

---

## 7. Storage Key Convention

Không dùng tên file gốc làm key chính.

Dùng ID để tránh conflict và giảm lộ thông tin.

Format đề xuất:

```text
companies/{company_id}/projects/{project_id}/documents/{document_id}/versions/{document_version_id}/original/{safe_filename}
```

Ví dụ:

```text
companies/c1/projects/p1/documents/doc_001/versions/v001/original/requirement.pdf
```

Rule:

```text
- Mỗi document version có storage_key riêng.
- Không overwrite file version cũ.
- Không expose storage_key trực tiếp ra public nếu không cần.
- Download/preview phải check permission trước.
```

---

## 8. Smoke Test Command

Tạo command test nhanh:

```bash
php artisan make:command StorageSmokeTestCommand
```

File:

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class StorageSmokeTestCommand extends Command
{
    protected $signature = 'storage:smoke-test';

    protected $description = 'Test S3/MinIO put, get, exists and delete operations';

    public function handle(): int
    {
        $disk = Storage::disk('s3');

        $key = 'smoke-tests/storage-smoke-test.txt';
        $content = 'storage smoke test ' . now()->toISOString();

        $disk->put($key, $content);

        if (! $disk->exists($key)) {
            $this->error('Storage put/exists failed.');
            return self::FAILURE;
        }

        $readContent = $disk->get($key);

        if ($readContent !== $content) {
            $this->error('Storage get failed.');
            return self::FAILURE;
        }

        $disk->delete($key);

        if ($disk->exists($key)) {
            $this->error('Storage delete failed.');
            return self::FAILURE;
        }

        $this->info('Storage smoke test passed.');

        return self::SUCCESS;
    }
}
```

Chạy test:

```bash
php artisan storage:smoke-test
```

Expected:

```text
Storage smoke test passed.
```

---

## 9. Kiểm tra object trên MinIO Console

Sau khi chạy smoke test, có thể kiểm tra trên MinIO Console:

```text
http://127.0.0.1:9001
```

Bucket:

```text
lms-storage
```

Vì smoke test có delete cuối cùng nên object test sẽ không còn sau khi command chạy xong.

Nếu muốn debug put/get thủ công, tạm comment đoạn delete:

```php
$disk->delete($key);
```

Sau khi kiểm tra xong thì bật lại delete.

---

## 10. Document Upload Flow

Flow backend sau này nên theo thứ tự:

```text
1. User upload file.
2. Laravel check permission: document.upload + project can_upload.
3. Validate extension, MIME type, file size.
4. Tạo documents / document_versions metadata.
5. Upload file vào private S3/MinIO bucket.
6. Tính checksum SHA-256.
7. Lưu storage_disk, storage_bucket, storage_key, file_size, mime_type.
8. Dispatch indexing job.
9. Ghi audit log document.upload.
```

Laravel chịu trách nhiệm upload file và lưu metadata.

Python RAG Worker sau đó đọc file từ S3/MinIO để parse/index.

---

## 11. Download / Preview Rule

MVP khuyến nghị:

```text
- Download: stream file qua Laravel hoặc tạo signed URL ngắn hạn.
- Preview: vẫn phải check permission giống download.
- Không expose permanent public URL.
```

Flow:

```text
1. User request download/preview.
2. Laravel load document/version metadata.
3. Laravel check DocumentPolicy.
4. Nếu không có quyền: 403 + audit denied.
5. Nếu có quyền: stream file hoặc tạo signed URL TTL ngắn.
6. Ghi audit log document.download hoặc document.preview.
```

Storage layer không thay thế application permission.

Không được để user truy cập file chỉ bằng raw object URL.

---

## 12. `.env.example` đề xuất

Thêm block này vào `.env.example`:

```env
# Storage
FILESYSTEM_DISK=s3

# Local MinIO default
AWS_ACCESS_KEY_ID=admin
AWS_SECRET_ACCESS_KEY=password123
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=lms-storage
AWS_ENDPOINT=http://127.0.0.1:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
AWS_URL=
```

Ghi chú trong docs:

```text
- Dev local dùng MinIO nên giữ AWS_ENDPOINT.
- Production dùng AWS S3 thì để AWS_ENDPOINT rỗng và AWS_USE_PATH_STYLE_ENDPOINT=false.
```

---

## 13. Git Ignore

Đảm bảo `.gitignore` có:

```gitignore
.local/
```

Có thể commit:

```text
scripts/minio-start.sh
```

Không commit:

```text
.local/minio-data
.env
```

---

## 14. Troubleshooting

### 14.1. Login MinIO invalid

Nguyên nhân thường gặp:

```text
- MinIO process cũ đang chạy bằng credential khác.
- Script mới chưa được chạy.
- Browser cache/session cũ.
```

Cách xử lý:

```bash
pkill -f "minio server"
rm -rf .local/minio-data
mkdir -p .local/minio-data
./scripts/minio-start.sh
```

Mở lại bằng incognito:

```text
http://127.0.0.1:9001
```

Login:

```text
admin / password123
```

---

### 14.2. Laravel không connect được MinIO

Kiểm tra MinIO API port:

```bash
lsof -nP -iTCP:9000 -sTCP:LISTEN
```

Kiểm tra `.env`:

```env
AWS_ENDPOINT=http://127.0.0.1:9000
AWS_USE_PATH_STYLE_ENDPOINT=true
```

Clear config:

```bash
php artisan config:clear
```

---

### 14.3. Bucket not found

Tạo bucket trong MinIO Console:

```text
lms-storage
```

Hoặc kiểm tra `.env`:

```env
AWS_BUCKET=lms-storage
```

Tên bucket trong `.env` phải đúng với bucket đã tạo.

---

### 14.4. Port 9000 hoặc 9001 bị chiếm

Kiểm tra:

```bash
lsof -nP -iTCP:9000 -sTCP:LISTEN
lsof -nP -iTCP:9001 -sTCP:LISTEN
```

Kill process nếu cần:

```bash
kill -9 <PID>
```

---

## 15. Acceptance Criteria

Task WBS-01.12 hoàn thành khi:

```text
- MinIO cài được trên macOS local dev.
- Có script `scripts/minio-start.sh` để chạy MinIO trong project.
- MinIO data nằm trong `.local/minio-data`.
- `.local/` được ignore khỏi Git.
- Bucket `lms-storage` được tạo và private.
- Laravel `.env` dùng MinIO ở dev.
- Laravel `.env` có mẫu config AWS S3 cho production.
- `php artisan storage:smoke-test` pass.
- Laravel test được put/get/exists/delete object.
- Không dùng public bucket hoặc permanent public URL.
- Storage key convention đã thống nhất.
- `.env.example` có đủ biến storage.
```

---

## 16. Revision History

| Version | Date       | Author | Notes                                                                |
| ------- | ---------- | ------ | -------------------------------------------------------------------- |
| 0.1     | 2026-05-16 | Draft  | Initial MinIO/S3 storage setup guide                                 |
| 0.2     | 2026-05-16 | Draft  | Update local dev setup to direct macOS MinIO with project-local data |

