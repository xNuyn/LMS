<?php

namespace Modules\LMS\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Core\Models\User;

#[Fillable(['company_id', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum', 'asset_type', 'title', 'metadata_json', 'uploaded_by'])]
class MediaAsset extends LmsModel
{
    use SoftDeletes;

    protected $table = 'lms_media_assets';

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<MediaAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(MediaAttachment::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata_json' => 'array',
            'size_bytes' => 'integer',
        ];
    }
}
