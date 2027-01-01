<?php

use App\Models\AiService;
use App\Models\Organization;
use App\Services\ProviderResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('customer key wins, is encrypted, isolated, and excluded from platform cost', function () {
    $org = Organization::firstOrFail();
    $bot = $org->bots->firstOrFail();
    $service = AiService::create(['name' => 'my key', 'type' => $bot->provider, 'organization_id' => $org->id,
        'key_owner' => 'customer', 'purpose' => 'any', 'api_key' => 'customer-secret-999', 'enabled' => true]);
    expect(app(ProviderResolver::class)->resolve($bot, 'chat', $bot->provider)->id)->toBe($service->id)
        ->and(app(ProviderResolver::class)->keyOwner($bot, 'chat', $bot->provider))->toBe('customer')
        ->and(json_encode($service->toArray()))->not->toContain('customer-secret-999')
        ->and(DB::table('ai_services')->where('id', $service->id)->value('api_key'))->not->toContain('customer-secret-999');
    $other = Organization::create(['name' => 'دیگر', 'slug' => 'other-'.uniqid()]);
    $otherBot = $other->bots()->create(['name' => 'ربات دیگر', 'provider' => $bot->provider]);
    expect(app(ProviderResolver::class)->resolve($otherBot, 'chat', $bot->provider))->toBeNull();
    DB::table('usage_events')->insert(['organization_id' => $org->id, 'bot_id' => $bot->id, 'channel' => 'web',
        'provider' => $bot->provider, 'model' => 'm', 'cost' => 99,
        'meta' => json_encode(['key_owner' => 'customer']), 'created_at' => now(), 'updated_at' => now()]);
    expect($org->fresh()->monthCost())->toBe(0.0);
});
