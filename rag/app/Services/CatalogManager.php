<?php

namespace App\Services;

use App\Jobs\IndexSource;
use App\Models\CatalogItem;
use App\Models\KnowledgeTutorial;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Real part/product catalog for one bot. Every item also owns a
 * knowledge source, so retrieval finds it by name/code/model/problem
 * and the answer can show its card. Price and stock are copied only
 * from panel/import data; empty stays unknown, never invented.
 */
class CatalogManager
{
    /** @param array<string,mixed> $data */
    public function save(LegalSetting $bot, array $data, ?CatalogItem $item = null): CatalogItem
    {
        $data = $this->normalize($data);
        $item ??= $this->findExisting($bot, $data) ?? new CatalogItem(['bot_id' => $bot->id]);
        $item->fill($data + ['bot_id' => $bot->id])->save();
        $this->syncSource($bot, $item->fresh());

        return $item->fresh();
    }

    public function delete(CatalogItem $item): void
    {
        DB::transaction(function () use ($item) {
            LegalSource::where('catalog_item_id', $item->id)->get()->each->delete();
            if ($item->image_path) {
                @unlink(storage_path('app/'.$item->image_path));
            }
            $item->delete();
        });
    }

    /**
     * Import CSV/Excel-extracted rows. First row is the header; Persian
     * and English header names are both accepted. Returns counts and
     * per-line errors instead of failing the whole file silently.
     *
     * @return array{created:int,updated:int,skipped:int,errors:array<int,string>}
     */
    public function importText(LegalSetting $bot, string $text, string $defaultKind = 'part', bool $isSample = false): array
    {
        $rows = $this->rows($text);
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
        if (count($rows) < 2) {
            $result['errors'][] = __('media.catalog_import_empty');

            return $result;
        }
        $headers = array_map(fn ($h) => $this->headerKey((string) $h), $rows[0]);
        if (! in_array('name', $headers, true)) {
            $result['errors'][] = __('media.catalog_import_no_name');

            return $result;
        }
        foreach (array_slice($rows, 1) as $index => $row) {
            if (! array_filter(array_map(fn ($v) => trim((string) $v), $row))) {
                continue;
            }
            $data = ['kind' => $defaultKind, 'is_sample' => $isSample];
            foreach ($headers as $column => $key) {
                if ($key && array_key_exists($column, $row)) {
                    $data[$key] = trim((string) $row[$column]);
                }
            }
            if (trim((string) ($data['name'] ?? '')) === '') {
                $result['skipped']++;
                $result['errors'][] = __('media.catalog_import_line', ['line' => $index + 2]);

                continue;
            }
            $existing = $this->findExisting($bot, $this->normalize($data));
            $this->save($bot, $data, $existing);
            $result[$existing ? 'updated' : 'created']++;
        }

        return $result;
    }

    /** Up to five active items matching the question, best first. */
    public function search(LegalSetting $bot, string $query, ?string $kind = null, int $limit = 5): array
    {
        if (! Schema::hasTable('catalog_items')) {
            return [];
        }
        $words = array_values(array_diff(array_unique(PersianText::tokens($query)),
            explode(' ', 'و یا از به را در با برای یک چیست چه چیه است آیا هست که میشه بشه بگو قیمت خرید بخرم پیشنهاد قطعه محصول')));
        $items = CatalogItem::where('bot_id', $bot->id)->where('active', true)
            ->when($kind, fn ($q) => $q->where('kind', $kind))->get();
        $scored = [];
        foreach ($items as $item) {
            $haystack = PersianText::normalize(implode(' ', array_filter([
                $item->name, $item->code, $item->description, $item->compatible_models,
                $item->category, $item->tags, $item->kind === 'product' ? 'چرخ خیاطی محصول خرید' : 'قطعه یدکی تعویض',
            ])));
            $score = 0;
            foreach ($words as $word) {
                if ($word !== '' && str_contains($haystack, PersianText::normalize($word))) {
                    $score += mb_strlen($word) >= 4 ? 2 : 1;
                }
            }
            if ($item->code && str_contains(PersianText::normalize($query), PersianText::normalize($item->code))) {
                $score += 10;
            }
            // Buying/part intent with no specific word still surfaces the
            // catalog instead of an invented recommendation.
            if ($score === 0 && preg_match('/خرید|بخرم|قیمت|بودجه|پیشنهاد|قطعه|یدکی/u', $query)
                && (($kind && $item->kind === $kind) || ! $kind)) {
                $score = 1;
            }
            if ($score > 0) {
                $scored[] = ['score' => $score, 'item' => $item];
            }
        }
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score'] ?: $a['item']->id <=> $b['item']->id);

        return array_slice(array_map(fn ($row) => $row['item'], $scored), 0, max(1, min(5, $limit)));
    }

    /** Items explicitly linked to a tutorial (parts to choose from). */
    public function forTutorial(LegalSetting $bot, KnowledgeTutorial $tutorial, int $limit = 5): array
    {
        if (! Schema::hasTable('catalog_items')) {
            return [];
        }

        return CatalogItem::where('bot_id', $bot->id)->where('active', true)
            ->where('tutorial_id', $tutorial->id)->orderBy('kind')->orderBy('id')
            ->limit(max(1, min(5, $limit)))->get()->all();
    }

    public function ref(CatalogItem $item): array
    {
        return [
            'source_id' => $item->source?->id,
            'title' => $item->name,
            'url' => $item->product_url ?: '',
            'text' => $this->body($item),
            'source' => __($item->kind === 'product' ? 'media.catalog_product' : 'media.catalog_part'),
            'catalog_item_id' => $item->id,
            'catalog' => $item->card(),
            'link_type' => 'catalog',
            'link_url' => $item->product_url ?: '',
            'link_label' => __('media.catalog_view_product'),
        ];
    }

    public function body(CatalogItem $item): string
    {
        $lines = [
            __($item->kind === 'product' ? 'media.catalog_product' : 'media.catalog_part').': '.$item->name.($item->is_sample ? ' ('.__('media.catalog_sample').')' : ''),
            $item->code ? __('media.catalog_code').': '.$item->code : '',
            $item->description ?: '',
            $item->compatible_models ? __('media.catalog_models').': '.$item->compatible_models : '',
            $item->category ? __('media.tutorial_category').': '.$item->category : '',
            $item->tags ? __('media.tutorial_tags_label').': '.$item->tags : '',
            $item->price_toman !== null ? __('media.catalog_price').': '.number_format($item->price_toman).' '.__('media.catalog_toman') : __('media.catalog_price_unknown'),
            $item->stock !== null ? __('media.catalog_stock').': '.number_format($item->stock) : __('media.catalog_stock_unknown'),
            $item->product_url ? __('media.catalog_product_url').': '.$item->product_url : '',
        ];

        return implode("\n", array_filter($lines, fn ($line) => trim((string) $line) !== ''));
    }

    private function syncSource(LegalSetting $bot, CatalogItem $item): void
    {
        $body = $this->body($item);
        $source = LegalSource::where('catalog_item_id', $item->id)->first()
            ?? new LegalSource(['bot_id' => $bot->id]);
        $source->fill([
            'bot_id' => $bot->id,
            'title' => $item->name,
            'url' => $item->product_url ?: '',
            'body' => $body,
            'active' => $item->active,
            'source_type' => $item->kind === 'product' ? 'catalog_product' : 'catalog_part',
            'manual_tags' => $item->tags,
            'manual_description' => $item->description,
            'content_hash' => hash('sha256', $body),
            'catalog_item_id' => $item->id,
            'tutorial_id' => $item->tutorial_id,
        ])->save();
        IndexSource::schedule($source->fresh());
    }

    /** @param array<string,mixed> $data */
    private function findExisting(LegalSetting $bot, array $data): ?CatalogItem
    {
        $query = CatalogItem::where('bot_id', $bot->id)->where('kind', $data['kind'] ?? 'part');
        if (! empty($data['code'])) {
            return $query->where('code', $data['code'])->first();
        }

        return $query->where('name', $data['name'] ?? '')->first();
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    private function normalize(array $data): array
    {
        $kind = strtolower(trim((string) ($data['kind'] ?? 'part')));
        $kind = in_array($kind, ['product', 'محصول', 'چرخ', 'machine'], true) ? 'product' : 'part';
        $clean = fn ($key) => isset($data[$key]) && trim((string) $data[$key]) !== '' ? trim((string) $data[$key]) : null;
        $url = fn ($key) => ($value = $clean($key)) && preg_match('#^https?://#i', $value) ? $value : null;

        return [
            'kind' => $kind,
            'name' => trim((string) ($data['name'] ?? '')),
            'code' => $clean('code'),
            'description' => $clean('description'),
            'image_url' => $url('image_url'),
            'image_path' => $clean('image_path'),
            'compatible_models' => $clean('compatible_models'),
            'category' => $clean('category'),
            'tags' => $clean('tags'),
            'price_toman' => $this->number($data['price_toman'] ?? null),
            'stock' => $this->number($data['stock'] ?? null, true),
            'product_url' => $url('product_url'),
            'tutorial_id' => $this->number($data['tutorial_id'] ?? null),
            'is_sample' => $this->boolean($data['is_sample'] ?? false),
            'active' => array_key_exists('active', $data) ? $this->boolean($data['active'], true) : true,
        ];
    }

    private function number(mixed $value, bool $allowZero = false): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $text = strtr((string) $value, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        if (preg_match('/ناموجود|تمام/u', $text)) {
            return $allowZero ? 0 : null;
        }
        $digits = preg_replace('/[^\d]/', '', $text);

        return $digits === '' ? null : (int) $digits;
    }

    private function boolean(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        $text = mb_strtolower(trim((string) $value));
        if ($text === '') {
            return $default;
        }

        return in_array($text, ['1', 'true', 'yes', 'بله', 'فعال', 'نمونه'], true);
    }

    /** @return array<int,array<int,string>> */
    private function rows(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', trim($text)) ?? '';
        $lines = preg_split('/\R/u', $text) ?: [];
        $first = $lines[0] ?? '';
        $delimiter = str_contains($first, "\t") ? "\t" : (str_contains($first, '|') ? '|' : (substr_count($first, ';') > substr_count($first, ',') ? ';' : ','));
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), str_getcsv($line, $delimiter));
        }

        return $rows;
    }

    private function headerKey(string $header): ?string
    {
        $key = mb_strtolower(trim(str_replace([' ', '-'], '_', PersianText::normalize($header))));
        $aliases = [
            'kind' => ['kind', 'type', 'نوع'],
            'name' => ['name', 'title', 'نام', 'عنوان', 'نام_قطعه', 'نام_محصول'],
            'code' => ['code', 'sku', 'کد', 'کد_قطعه', 'کد_محصول'],
            'description' => ['description', 'توضیح', 'توضیحات', 'شرح'],
            'image_url' => ['image_url', 'image', 'photo', 'عکس', 'تصویر', 'لینک_عکس'],
            'compatible_models' => ['compatible_models', 'models', 'model', 'مدل', 'مدل_های_سازگار', 'سازگار'],
            'category' => ['category', 'دسته', 'دسته_بندی'],
            'tags' => ['tags', 'برچسب', 'برچسب_ها'],
            'price_toman' => ['price_toman', 'price', 'قیمت', 'قیمت_تومان'],
            'stock' => ['stock', 'inventory', 'موجودی', 'تعداد'],
            'product_url' => ['product_url', 'url', 'link', 'لینک', 'لینک_محصول'],
            'tutorial_id' => ['tutorial_id', 'آموزش', 'شناسه_آموزش'],
            'active' => ['active', 'فعال'],
            'is_sample' => ['is_sample', 'sample', 'نمونه'],
        ];
        foreach ($aliases as $field => $names) {
            if (in_array($key, $names, true)) {
                return $field;
            }
        }

        return null;
    }
}
