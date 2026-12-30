<?php

use App\Filament\Pages\KnowledgeManagement;
use App\Models\CatalogItem;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\Organization;
use App\Models\User;
use App\Services\CatalogManager;
use App\Services\LegalAnswer;
use App\Services\SewingBotTemplate;
use App\Services\TutorialManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function catalogBot(): LegalSetting
{
    config(['legal.providers.avalai.key' => 'test']);
    Http::fake([
        '*/embeddings' => fn ($request) => Http::response([
            'data' => array_map(fn ($i) => ['embedding' => [0.1, 0.99], 'index' => $i], array_keys((array) $request['input'])),
            'usage' => ['total_tokens' => 10],
        ]),
        '*/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => 'پاسخ بر اساس کاتالوگ']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);
    $bot = LegalSetting::findOrFail(1);
    $bot->update([
        'embedding_provider' => 'avalai', 'embedding_model' => 'text-embedding-3-small',
        'provider' => 'avalai', 'model' => null, 'dadras' => false,
        'access_qa' => true, 'access_articles' => true, 'access_tutorials' => true, 'access_knowledge' => true,
    ]);

    return $bot->fresh();
}

test('catalog csv import upserts parts and products with real price stock image and link', function () {
    $bot = catalogBot();
    $manager = app(CatalogManager::class);
    $csv = "نوع,نام,کد,توضیح,عکس,مدل‌های سازگار,دسته,برچسب‌ها,قیمت,موجودی,لینک محصول\n"
        ."قطعه,تسمه موتور مدل الف,BELT-A,برای لغزش تسمه,https://example.com/belt.jpg,مدل الف,موتور,\"تسمه, موتور\",۴۵۰٬۰۰۰,۳,https://example.com/products/belt-a\n"
        ."محصول,چرخ خانگی مدل ب,MACHINE-B,برای پارچه ضخیم,https://example.com/machine.jpg,خانگی,چرخ خانگی,\"خرید, جین\",,ناموجود,https://example.com/products/machine-b\n"
        .",,NO-NAME,,,,,,,,\n";
    $result = $manager->importText($bot, $csv);
    expect($result['created'])->toBe(2)->and($result['skipped'])->toBe(1);
    $belt = CatalogItem::where('code', 'BELT-A')->firstOrFail();
    expect($belt->kind)->toBe('part')
        ->and($belt->price_toman)->toBe(450000)
        ->and($belt->stock)->toBe(3)
        ->and($belt->card()['image_url'])->toBe('https://example.com/belt.jpg')
        ->and($belt->card()['product_url'])->toBe('https://example.com/products/belt-a')
        ->and(LegalSource::where('catalog_item_id', $belt->id)->exists())->toBeTrue()
        ->and(DB::table('knowledge_chunks')->where('catalog_item_id', $belt->id)->exists())->toBeTrue();
    $machine = CatalogItem::where('code', 'MACHINE-B')->firstOrFail();
    expect($machine->price_toman)->toBeNull()
        ->and($machine->stock)->toBe(0)
        ->and($machine->card()['price_label'])->toContain('نامشخص');

    $again = $manager->importText($bot, str_replace('۴۵۰٬۰۰۰', '460000', $csv));
    expect($again['updated'])->toBe(2)
        ->and(CatalogItem::where('bot_id', $bot->id)->count())->toBe(2)
        ->and($belt->fresh()->price_toman)->toBe(460000);
});

test('bot answer carries up to five catalog cards and panel catalog mode renders', function () {
    $bot = catalogBot();
    $manager = app(CatalogManager::class);
    foreach (range(1, 7) as $i) {
        $manager->save($bot, [
            'kind' => 'part', 'name' => 'تسمه موتور نمونه '.$i, 'code' => 'BELT-'.$i,
            'description' => 'قطعه تسمه موتور برای تعویض', 'compatible_models' => 'مدل الف',
            'price_toman' => $i === 1 ? 450000 : null, 'stock' => $i === 1 ? 2 : null,
            'product_url' => 'https://example.com/belt-'.$i, 'is_sample' => true,
        ]);
    }
    $answer = app(LegalAnswer::class)->answer('برای تعویض قطعه تسمه موتور چی پیشنهاد میدی؟', true, $bot);
    $cards = collect($answer['refs'])->filter(fn ($ref) => ! empty($ref['catalog']))->values();
    expect($cards)->not->toBeEmpty()
        ->and($cards->count())->toBeLessThanOrEqual(5)
        ->and($cards[0]['catalog']['is_sample'])->toBeTrue()
        ->and($cards[0]['catalog']['sample_label'])->toBe('نمونه');

    Livewire::actingAs(User::factory()->create(['legal_admin' => true]))
        ->test(KnowledgeManagement::class)
        ->call('setMode', 'catalog')
        ->assertSee(__('media.src_catalog'))
        ->assertSee(__('media.catalog_import'));
});

test('tutorial external customer video opens at step timestamp and linked parts are shown', function () {
    $bot = catalogBot();
    $tutorial = app(TutorialManager::class)->save($bot, [
        'title' => 'آموزش تنظیم تسمه با ویدیوی سایت مشتری',
        'description' => 'تنظیم تسمه', 'category' => 'عیب‌یابی', 'status' => 'published',
        'external_video_url' => 'https://example.com/videos/belt',
        'external_video_start_seconds' => '0:10',
    ], [
        ['title' => 'قطع برق', 'body' => 'چرخ را خاموش و از برق جدا کن و قاب را باز کن.', 'video_start' => '1:30', 'video_end' => '2:00'],
    ]);
    expect($tutorial->externalVideoUrlAt())->toBe('https://example.com/videos/belt#t=10')
        ->and($tutorial->externalVideoUrlAt(90))->toBe('https://example.com/videos/belt#t=90');
    $this->get('/tutorials/'.$tutorial->slug)->assertOk()
        ->assertSee('https://example.com/videos/belt#t=10', false)
        ->assertSee(__('media.tutorial_watch_video'));

    app(CatalogManager::class)->save($bot, [
        'kind' => 'part', 'name' => 'تسمه مرتبط با آموزش', 'code' => 'BELT-TUT',
        'description' => 'قطعه مرتبط', 'tutorial_id' => $tutorial->id,
    ]);
    $answer = app(LegalAnswer::class)->answer('آموزش تنظیم تسمه با ویدیوی سایت مشتری را بگو', true, $bot);
    expect(collect($answer['refs'])->contains(fn ($ref) => ($ref['link_type'] ?? null) === 'tutorial_video'
        && ($ref['link_url'] ?? null) === 'https://example.com/videos/belt#t=90'))->toBeTrue()
        ->and(collect($answer['refs'])->contains(fn ($ref) => ($ref['catalog']['code'] ?? null) === 'BELT-TUT'))->toBeTrue();
});

test('sewing sample catalog is labelled sample with no invented price stock or product link', function () {
    $bot = catalogBot();
    $sewing = app(SewingBotTemplate::class)->create(Organization::firstOrFail());
    $items = CatalogItem::where('bot_id', $sewing->id)->get();
    expect($items->where('kind', 'part')->count())->toBeGreaterThanOrEqual(5)
        ->and($items->where('kind', 'product')->count())->toBeGreaterThanOrEqual(2)
        ->and($items->every(fn ($item) => $item->is_sample && str_contains($item->name, 'نمونه')))->toBeTrue()
        ->and($items->every(fn ($item) => $item->price_toman === null && $item->stock === null && $item->product_url === null))->toBeTrue()
        ->and($items->every(fn ($item) => $item->imageUrl() !== null))->toBeTrue();
    app(SewingBotTemplate::class)->create(Organization::firstOrFail());
    expect(CatalogItem::where('bot_id', $sewing->id)->count())->toBe($items->count());
});
