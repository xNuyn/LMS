<?php

namespace Modules\LMS\Http\Requests\Courses;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Core\Models\User;
use Modules\Core\Support\CompanyContext;
use Modules\LMS\Enums\LessonType;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\FlashcardDeckVersion;
use Modules\LMS\Models\Lesson;

class StoreLessonRequest extends FormRequest
{
    /**
     * @var list<string>
     */
    private const SUPPORTED_LESSON_TYPES = [
        LessonType::Text->value,
        LessonType::Embed->value,
        LessonType::Quiz->value,
        LessonType::Flashcard->value,
    ];

    /**
     * @var list<string>
     */
    private const SUPPORTED_EMBED_TYPES = ['video', 'audio', 'iframe'];

    public function authorize(): bool
    {
        $course = $this->route('course');
        $user = $this->user();

        return $course instanceof Course
            && $user instanceof User
            && $user->can('update', $course)
            && $user->can('create', Lesson::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $companyId = app(CompanyContext::class)->id();
        $course = $this->route('course');
        $courseId = $course instanceof Course ? $course->id : null;

        return [
            'module_id' => [
                'required',
                'uuid',
                Rule::exists('lms_course_modules', 'id')
                    ->where(fn ($query) => $query
                        ->where('company_id', $companyId)
                        ->where('course_id', $courseId)),
            ],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash:ascii',
                Rule::unique('lms_lessons', 'slug')
                    ->where(fn ($query) => $query->where('course_id', $courseId)),
            ],
            'lesson_type' => ['required', Rule::in(self::SUPPORTED_LESSON_TYPES)],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:1'],
            'is_free_preview' => ['required', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            ...$this->contentRules(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => $this->uniqueSlugForTitle((string) $this->input('title')),
            'is_free_preview' => $this->boolean('is_free_preview'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('lesson_type') === LessonType::Embed->value) {
                $this->validateEmbedUrlMatchesType($validator);
            }

            if ($this->input('lesson_type') !== LessonType::Flashcard->value) {
                return;
            }

            $deckId = $this->input('flashcard_deck_id');
            $versionId = $this->input('flashcard_deck_version_id');

            if (! is_string($deckId) || ! is_string($versionId)) {
                return;
            }

            $versionBelongsToDeck = FlashcardDeckVersion::query()
                ->where('company_id', app(CompanyContext::class)->id())
                ->where('deck_id', $deckId)
                ->where('id', $versionId)
                ->exists();

            if (! $versionBelongsToDeck) {
                $validator->errors()->add('flashcard_deck_version_id', __('validation.exists', ['attribute' => 'flashcard deck version']));
            }
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function contentRules(): array
    {
        return match ($this->input('lesson_type')) {
            LessonType::Text->value => [
                'body_md' => ['required', 'string'],
            ],
            LessonType::Embed->value => [
                'embed_type' => ['required', 'string', Rule::in(self::SUPPORTED_EMBED_TYPES)],
                'embed_url' => ['required', 'url', 'max:2000'],
                'embed_title' => ['nullable', 'string', 'max:255'],
            ],
            LessonType::Flashcard->value => [
                'flashcard_deck_id' => [
                    'required',
                    'uuid',
                    Rule::exists('lms_flashcard_decks', 'id')
                        ->where(fn ($query) => $query
                            ->where('company_id', app(CompanyContext::class)->id())
                            ->where('status', 'published')),
                ],
                'flashcard_deck_version_id' => [
                    'required',
                    'uuid',
                    Rule::exists('lms_flashcard_deck_versions', 'id')
                        ->where(fn ($query) => $query->where('company_id', app(CompanyContext::class)->id())),
                ],
            ],
            LessonType::Slideshow->value => [
                'slides' => ['required', 'array', 'min:1'],
                'slides.*.title' => ['required', 'string', 'max:255'],
                'slides.*.body_md' => ['required', 'string'],
            ],
            LessonType::Quiz->value => [
                'quiz_id' => [
                    'required',
                    'uuid',
                    Rule::exists('lms_quizzes', 'id')
                        ->where(fn ($query) => $query->where('company_id', app(CompanyContext::class)->id())),
                ],
                'quiz_version_id' => [
                    'required',
                    'uuid',
                    Rule::exists('lms_quiz_versions', 'id')
                        ->where(fn ($query) => $query->where('company_id', app(CompanyContext::class)->id())),
                ],
            ],
            default => [],
        };
    }

    private function validateEmbedUrlMatchesType(Validator $validator): void
    {
        $embedType = $this->input('embed_type');
        $embedUrl = $this->input('embed_url');

        if (! is_string($embedType) || ! is_string($embedUrl) || ! in_array($embedType, self::SUPPORTED_EMBED_TYPES, true)) {
            return;
        }

        if ($embedType === 'iframe') {
            return;
        }

        $host = mb_strtolower((string) parse_url($embedUrl, PHP_URL_HOST));
        $path = mb_strtolower((string) parse_url($embedUrl, PHP_URL_PATH));

        $matches = $embedType === 'video'
            ? str_contains($host, 'youtube.')
                || $host === 'youtu.be'
                || str_contains($host, 'vimeo.')
                || str_ends_with($path, '.mp4')
                || str_ends_with($path, '.webm')
                || str_ends_with($path, '.mov')
                || str_ends_with($path, '.m3u8')
            : str_contains($host, 'soundcloud.')
                || str_contains($host, 'spotify.')
                || str_ends_with($path, '.mp3')
                || str_ends_with($path, '.wav')
                || str_ends_with($path, '.m4a')
                || str_ends_with($path, '.aac')
                || str_ends_with($path, '.ogg');

        if (! $matches) {
            $validator->errors()->add(
                'embed_url',
                __('Embed URL does not match the selected embed type.'),
            );
        }
    }

    private function uniqueSlugForTitle(string $title): string
    {
        $baseSlug = str($title)->slug()->toString();

        if ($baseSlug === '') {
            return '';
        }

        $course = $this->route('course');
        $lesson = $this->route('lesson');
        $courseId = $course instanceof Course ? $course->id : null;
        $ignoreLessonId = $lesson instanceof Lesson ? $lesson->id : null;
        $slug = $baseSlug;
        $suffix = 2;

        while (Lesson::query()
            ->withTrashed()
            ->where('course_id', $courseId)
            ->where('slug', $slug)
            ->when($ignoreLessonId !== null, fn ($query) => $query->where('id', '!=', $ignoreLessonId))
            ->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
