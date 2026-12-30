<?php

use App\Filament\Pages\BotHome;
use App\Jobs\AnswerChat;
use App\Models\Consultation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('full demo binds the landing and public chat to the customer workspace only', function () {
    $owner = User::factory()->create(['legal_admin' => true]);
    $owner->ensureOrganization();
    $customer = User::factory()->create(['legal_admin' => true]);
    $org = Organization::create(['name' => 'Preview', 'slug' => 'preview-customer']);
    $org->members()->attach([$owner->id, $customer->id], ['role' => 'owner']);
    $bot = $org->bots()->create(['name' => 'Demo', 'enabled' => true]);
    config(['app.demo_workspace' => $org->slug]);
    $this->get('/')->assertOk();
    $this->get("/widget/{$bot->id}")->assertOk();
    $this->get('/widget/1')->assertNotFound();
    $this->get('/embed/1/widget.js')->assertNotFound();
    $this->withToken(str_repeat('c', 64))->getJson('/api/widget/1')->assertNotFound();
    $this->get('/join')->assertNotFound();
    $this->actingAs($customer)->get('/admin/inbox-management')->assertOk();
    $this->get('/admin/llm-management')->assertForbidden();
    $this->actingAs($owner)->get('/admin/bot-home')->assertForbidden();
    config(['app.demo_workspace' => null]);
    $this->get('/')->assertOk();
});

test('when the monthly quota is reached new chats reach the human queue', function () {
    Queue::fake();
    $org = Organization::where('slug', 'sewing-guide')->firstOrFail();
    $org->update(['monthly_conversation_quota' => 1]);
    $this->withToken(str_repeat('c', 64));
    $first = $this->postJson('/api/widget/1', ['text' => 'سلام', 'external' => false])->assertOk()->json('id');
    $second = $this->postJson('/api/widget/1', ['text' => 'سؤال جدید', 'external' => true])->assertOk()->json('id');
    expect(Consultation::find($first)->state)->toBe('bot')
        ->and(Consultation::find($second)->state)->toBe('waiting');
    Queue::assertPushed(AnswerChat::class, 1);
});
