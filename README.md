# LMS Core

LMS Core là nền Laravel/Inertia dùng để phát triển module LMS mới. Repository
hiện giữ lại phần core: authentication, company context, user management,
settings/security, shared UI, routing typed bằng Wayfinder, sample CRUD và bộ
test nền.

## Trạng Thái Hiện Tại

- Laravel 13, Fortify, Inertia v3, React 19, TailwindCSS v4 và Wayfinder.
- Authentication, password reset, email verification, 2FA/security settings.
- Company-scoped users, roles, permissions và profile/settings.
- Shared app shell, sidebar, layout, shadcn/Radix UI primitives.
- Sample CRUD/workbench để làm mẫu cho module mới.
- KG, PM và hạ tầng RAG/vector cũ đã được gỡ khỏi code runtime.

## Stack Chính

| Layer | Công nghệ |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+ / 8.4 |
| Auth | Laravel Fortify |
| Frontend | Inertia.js v3, React 19, TypeScript |
| UI | TailwindCSS v4, shadcn/ui, Radix UI, lucide-react |
| Routing TS | Laravel Wayfinder |
| Database | SQLite local mặc định, PostgreSQL theo deployment design |
| Queue/Cache | Laravel Queue, Redis theo design |
| Test | Pest 4, PHPUnit 12 |
| Quality | Pint, Larastan/PHPStan, ESLint, Prettier, TypeScript |

## Cài Đặt Local

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
pnpm install
pnpm build
```

Chạy môi trường phát triển:

```bash
composer dev
```

Lệnh `composer dev` chạy đồng thời Laravel server, queue listener, log tail và
Vite dev server. Nếu muốn chạy riêng từng process:

```bash
php artisan serve
php artisan queue:listen --tries=1 --timeout=0
php artisan pail --timeout=0
pnpm dev
```

## Kiểm Thử Và Chất Lượng

Backend:

```bash
php artisan test --compact
composer lint:php
composer analyse:php
composer quality:php
```

Frontend:

```bash
pnpm lint:check
pnpm format:check
pnpm types:check
pnpm build
```

CI quality gate:

```bash
composer ci:check
```

## Nguyên Tắc Phát Triển

- Ưu tiên conventions hiện có trong codebase trước khi tạo abstraction mới.
- Sử dụng named routes, Laravel policies/gates và Wayfinder cho frontend route calls.
- Module mới phải nằm trong namespace/thư mục module riêng, không trộn vào core.
- Mỗi thay đổi chức năng cần có test Pest phù hợp và chạy tập test liên quan.
- Khi thay đổi PHP, chạy Pint trước khi hoàn tất.

## Đội Ngũ Phát Triển

Phát triển bởi [OpenDev Co., Ltd](https://open-dev.io).
