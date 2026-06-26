<?php

namespace Modules\Core\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'code', 'status', 'logo', 'email', 'phone', 'address', 'website', 'settings', 'is_active'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes' default values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'settings' => '[]',
        'is_active' => true,
        'status' => 'active',
    ];

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Company $company): void {
            if (blank($company->slug)) {
                $company->slug = static::generateUniqueSlug($company->name);
            }

            if (blank($company->code)) {
                $company->code = static::generateUniqueCode($company->slug);
            }
        });

        static::updating(function (Company $company): void {
            if ($company->isDirty('name') && ! $company->isDirty('slug')) {
                $company->slug = static::generateUniqueSlug($company->name, $company->id);
            }
        });
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<SampleItem, $this>
     */
    public function sampleItems(): HasMany
    {
        return $this->hasMany(SampleItem::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function generateUniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'company';
        $slug = $baseSlug;
        $suffix = 1;

        while (static::query()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->withTrashed()
            ->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    protected static function generateUniqueCode(string $slug, ?string $ignoreId = null): string
    {
        $baseCode = Str::upper(Str::slug($slug, '_')) ?: 'COMPANY';
        $code = $baseCode;
        $suffix = 1;

        while (static::query()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('code', $code)
            ->withTrashed()
            ->exists()) {
            $code = "{$baseCode}_{$suffix}";
            $suffix++;
        }

        return $code;
    }
}
