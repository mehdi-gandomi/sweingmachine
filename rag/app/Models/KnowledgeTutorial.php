<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KnowledgeTutorial extends Model
{
    protected $fillable = ['bot_id', 'title', 'description', 'tags', 'category', 'model_name', 'active', 'status', 'slug', 'main_video_source_id', 'external_video_url', 'external_video_start_seconds'];

    protected $casts = ['active' => 'boolean', 'external_video_start_seconds' => 'float'];

    public function steps(): HasMany
    {
        return $this->hasMany(KnowledgeTutorialStep::class, 'tutorial_id')->orderBy('position');
    }

    public function sources(): HasMany
    {
        return $this->hasMany(LegalSource::class, 'tutorial_id');
    }

    public function publicUrl(): string
    {
        return url('/tutorials/'.$this->slug);
    }

    public function mainVideo()
    {
        return $this->belongsTo(LegalSource::class, 'main_video_source_id');
    }

    public function catalogItems(): HasMany
    {
        return $this->hasMany(CatalogItem::class, 'tutorial_id');
    }

    /** Customer-site video link opened at the relevant second. The
     *  uploaded main video remains the fallback when no link is set. */
    public function externalVideoUrlAt(?float $seconds = null): ?string
    {
        if (! $this->external_video_url) {
            return null;
        }
        $start = max(0, (int) round($seconds ?? $this->external_video_start_seconds ?? 0));
        if ($start === 0) {
            return $this->external_video_url;
        }
        $host = strtolower((string) parse_url($this->external_video_url, PHP_URL_HOST));
        if (str_contains($host, 'youtube') || str_contains($host, 'youtu.be')) {
            return $this->external_video_url.(str_contains($this->external_video_url, '?') ? '&' : '?').'t='.$start.'s';
        }
        if (str_contains($host, 'aparat')) {
            return $this->external_video_url.(str_contains($this->external_video_url, '?') ? '&' : '?').'t='.$start;
        }

        return $this->external_video_url.'#t='.$start;
    }
}
