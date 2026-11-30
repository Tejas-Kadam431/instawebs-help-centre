<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

class Tutorial extends Model
{
    protected $fillable = [
        'youtube_video_id', 'title', 'thumbnail_url', 'feature', 'screen_key',
        'platform', 'language', 'status', 'replaces_id', 'health_status', 'last_checked_at',
    ];

    protected function casts(): array
    {
        return ['last_checked_at' => 'datetime'];
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'replaces_id');
    }

    public function scopePubliclyListed(Builder $query): void
    {
        $query->where('status', 'published')
            ->where('health_status', '!=', 'unavailable')
            ->whereDoesntHave('replacement', fn (Builder $next) => $next->where('status', 'published'));
    }

    // Draft successors pause the chain; health never changes its destination.
    public function publishedDestination(): ?self
    {
        $current = $this;
        $visited = [];
        while ($current->status === 'published') {
            if (isset($visited[$current->id])) {
                return null;
            }
            $visited[$current->id] = true;
            $next = $current->replacement()->where('status', 'published')->first();
            if (! $next) {
                return $current;
            }
            $current = $next;
        }

        return null;
    }

    public function validateReplacement(): void
    {
        $fail = fn (string $message) => throw ValidationException::withMessages(['replaces_id' => $message]);
        $previous = $this->replaces_id ? self::find($this->replaces_id) : null;
        if ($this->replaces_id && ! $previous) {
            $fail('The selected tutorial no longer exists.');
        }

        $next = $this->exists ? $this->replacement()->first() : null;
        foreach ([$previous, $next] as $neighbor) {
            if ($neighbor && collect(['feature', 'screen_key', 'platform', 'language'])
                ->contains(fn (string $field) => $this->$field !== $neighbor->$field)) {
                $fail('Linked tutorials must have the same feature, screen key, platform, and language.');
            }
        }

        if ($previous && $previous->replacement()->when($this->exists,
            fn (Builder $query) => $query->where('id', '!=', $this->id))->exists()) {
            $fail('That tutorial already has a replacement. Replace the latest tutorial in its chain.');
        }

        $visited = $this->exists ? [$this->id => true] : [];
        while ($previous) {
            if (isset($visited[$previous->id])) {
                $fail('A tutorial cannot replace itself or create a circular replacement chain.');
            }
            $visited[$previous->id] = true;
            $previous = $previous->replaces()->first();
        }
    }

    public function watchUrl(): string
    {
        return 'https://www.youtube.com/watch?v='.$this->youtube_video_id;
    }

    public function embedUrl(): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$this->youtube_video_id;
    }
}
