<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CatalogItem extends Model
{
    protected $fillable = [
        'bot_id', 'kind', 'name', 'code', 'description', 'image_url', 'image_path',
        'compatible_models', 'category', 'tags', 'price_toman', 'stock',
        'product_url', 'tutorial_id', 'is_sample', 'active',
    ];

    protected $casts = [
        'price_toman' => 'integer',
        'stock' => 'integer',
        'is_sample' => 'boolean',
        'active' => 'boolean',
    ];

    public function bot(): BelongsTo
    {
        return $this->belongsTo(LegalSetting::class, 'bot_id');
    }

    public function tutorial(): BelongsTo
    {
        return $this->belongsTo(KnowledgeTutorial::class, 'tutorial_id');
    }

    public function source(): HasOne
    {
        return $this->hasOne(LegalSource::class, 'catalog_item_id');
    }

    public function imageUrl(): ?string
    {
        if ($this->image_url) {
            return $this->image_url;
        }
        if ($this->image_path) {
            return url('/catalog-media/'.$this->id.'/'.basename($this->image_path));
        }

        return null;
    }

    /** Card payload shown under the bot answer; null price/stock stays
     *  unknown instead of being guessed. */
    public function card(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'kind_label' => __($this->kind === 'product' ? 'media.catalog_product' : 'media.catalog_part'),
            'name' => $this->name,
            'code' => $this->code,
            'description' => $this->description,
            'image_url' => $this->imageUrl(),
            'compatible_models' => $this->compatible_models,
            'category' => $this->category,
            'price_toman' => $this->price_toman,
            'stock' => $this->stock,
            'product_url' => $this->product_url,
            'tutorial_id' => $this->tutorial_id,
            'is_sample' => (bool) $this->is_sample,
            'sample_label' => $this->is_sample ? __('media.catalog_sample') : null,
            'price_label' => $this->price_toman !== null
                ? number_format($this->price_toman).' '.__('media.catalog_toman')
                : __('media.catalog_price_unknown'),
            'stock_label' => $this->stock === null
                ? __('media.catalog_stock_unknown')
                : ($this->stock > 0 ? __('media.catalog_in_stock', ['count' => number_format($this->stock)]) : __('media.catalog_out_of_stock')),
        ];
    }
}
