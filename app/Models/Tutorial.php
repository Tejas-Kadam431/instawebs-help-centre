<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tutorial extends Model
{
    protected $fillable = [
        'youtube_video_id',
        'title',
        'thumbnail_url',
        'feature',
        'screen_key',
        'platform',
        'language',
        'status',
        'replaces_id',
        'health_status',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'last_checked_at' => 'datetime',
        ];
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(Tutorial::class, 'replaces_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(Tutorial::class, 'replaces_id');
    }
}
