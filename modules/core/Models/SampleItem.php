<?php

namespace Modules\Core\Models;

use Database\Factories\SampleItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Enums\SampleItemPriority;
use Modules\Core\Enums\SampleItemStatus;
use Modules\Core\Models\Concerns\BelongsToCompany;

#[Fillable(['company_id', 'created_by_id', 'sample_code', 'title', 'summary', 'status', 'priority', 'category', 'owner_name', 'due_date', 'estimate_hours', 'is_public', 'tags'])]
class SampleItem extends Model
{
    /** @use HasFactory<SampleItemFactory> */
    use BelongsToCompany, HasFactory, HasUuids, SoftDeletes;

    /**
     * The attributes' default values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'priority' => 'medium',
        'category' => 'operations',
        'estimate_hours' => 0,
        'is_public' => false,
        'tags' => '[]',
    ];

    public function getRouteKeyName(): string
    {
        return 'sample_code';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SampleItemStatus::class,
            'priority' => SampleItemPriority::class,
            'due_date' => 'date',
            'estimate_hours' => 'decimal:2',
            'is_public' => 'boolean',
            'tags' => 'array',
        ];
    }
}
