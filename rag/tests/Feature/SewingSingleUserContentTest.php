<?php

use App\Models\KnowledgeArticle;
use App\Models\KnowledgeTutorial;
use App\Models\LegalSetting;
use App\Models\Organization;
use App\Models\User;
use App\Services\ContentImportService;
use Database\Seeders\RolesPermissionsSeeder;
use Database\Seeders\SewingMachineDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

test('fresh install has only the sewing guide organization and bot, no dadban brand', function () {
    expect(Organization::sole()->name)->toBe('راهنمای چرخ خیاطی')
        ->and(Organization::sole()->slug)->toBe('sewing-guide')
        ->and(LegalSetting::sole()->name)->toBe('راهنمای چرخ خیاطی');
});

test('panel is single user: no team invite, no team members, no workspace switcher', function () {
    $owner = User::factory()->create(['legal_admin' => true]);
    $owner->ensureOrganization();
    $this->get('/join')->assertNotFound();
    $this->actingAs($owner)->get('/admin/bot-home')->assertOk()
        ->assertDontSee('اعضای تیم')->assertDontSee('فضای کاری')->assertDontSee('دادبان');
    $this->get('/admin/team-management')->assertNotFound();
    $this->get('/admin/inbox-management')->assertOk();
    $this->get('/admin/users-management')->assertOk();
});

test('articles and tutorials have separate panel sections and public list pages', function () {
    Queue::fake();
    $owner = User::factory()->create(['legal_admin' => true]);
    $owner->ensureOrganization();
    (new SewingMachineDemoSeeder)->run();
    expect(KnowledgeArticle::count())->toBeGreaterThanOrEqual(3)
        ->and(KnowledgeTutorial::count())->toBeGreaterThanOrEqual(3);
    $this->actingAs($owner)->get('/admin/articles-management')->assertOk()->assertSee('مقالات');
    $this->get('/admin/tutorials-management')->assertOk()->assertSee('آموزش‌ها');
    $this->get('/articles')->assertOk()->assertSee('مقالات چرخ خیاطی')->assertSee('نمونه');
    $this->get('/tutorials')->assertOk()->assertSee('آموزش‌های چرخ خیاطی')->assertSee('نمونه');
});

test('customer site list import parses sitemap, feed and csv with preview rows', function () {
    $service = app(ContentImportService::class);
    $sitemap = $service->parse('<urlset><url><loc>https://shop.example/articles/belt</loc></url></urlset>');
    expect($sitemap)->toHaveCount(1)->and($sitemap[0]['url'])->toBe('https://shop.example/articles/belt');
    $feed = $service->parse('<rss><channel><item><title>آموزش تسمه</title><link>https://shop.example/t/1</link><description>خلاصه</description></item></channel></rss>');
    expect($feed[0]['title'])->toBe('آموزش تسمه');
    $csv = $service->parse("عنوان,لینک,خلاصه\nمقاله یک,https://shop.example/a/1,متن");
    expect($csv[0]['title'])->toBe('مقاله یک');
});

test('shield roles seeder creates ready roles', function () {
    (new RolesPermissionsSeeder)->run();
    foreach (['admin', 'support', 'content_editor', 'viewer'] as $role) {
        $this->assertDatabaseHas('roles', ['name' => $role]);
    }
});

test('human handoff notifies operators and inbox shows waiting queue', function () {
    $owner = User::factory()->create(['legal_admin' => true]);
    $owner->ensureOrganization();
    $chat = \App\Models\Consultation::create([
        'owner' => 'customer', 'bot_id' => LegalSetting::sole()->id,
        'title' => 'تسمه شل شده', 'state' => 'waiting', 'summary' => 'کاربر تسمه را تنظیم کرده و هنوز می‌لغزد.',
    ]);
    app(\App\Services\OperatorNotifier::class)->waiting($chat);
    expect($owner->notifications()->count())->toBe(1);
    $this->actingAs($owner)->get('/admin/inbox-management')->assertOk()->assertSee('در صف انتظار');
});
