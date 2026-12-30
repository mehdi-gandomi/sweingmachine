<?php
use App\Models\Consultation;
use App\Models\LegalMessage;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\ListUsers;

uses(RefreshDatabase::class);

test('login lands on dashboard with real counts and users is a filament resource', function () {
    (new RolesPermissionsSeeder)->run();
    $owner = User::factory()->create(['legal_admin' => true, 'name' => 'مدیر']);
    $owner->ensureOrganization();
    $owner->assignRole('admin');
    $chat = Consultation::create(['bot_id' => \App\Models\LegalSetting::sole()->id, 'owner' => 'test', 'title' => 'تسمه شل', 'state' => 'waiting', 'channel' => 'widget']);
    LegalMessage::forceCreate(['consultation_id' => $chat->id, 'role' => 'user', 'body' => 'سلام']);
    LegalMessage::forceCreate(['consultation_id' => $chat->id, 'role' => 'bot', 'body' => 'پاسخ']);

    $this->actingAs($owner)->get('/admin')->assertRedirect('/admin/dashboard');
    $this->get('/admin/dashboard')->assertOk()->assertSee('داشبورد')->assertSee('پیام‌های کاربران')->assertSee('روند ۱۴ روز اخیر')->assertSee('تسمه شل');
    $this->get('/admin/users')->assertOk()->assertSee('مدیریت کاربران')->assertSee('ساخت کاربر');
    $this->get('/admin/users-management')->assertNotFound();

    Livewire::actingAs($owner)->test(CreateUser::class)
        ->fillForm(['name' => 'پشتیبان یک', 'email' => 'support1@example.test', 'password' => 'long-password-123', 'role' => 'support', 'operator_status' => 'online'])
        ->call('create')->assertHasNoFormErrors();
    $created = User::where('email', 'support1@example.test')->sole();
    expect($created->hasRole('support'))->toBeTrue()
        ->and($created->legal_admin)->toBeTrue()
        ->and($created->organizations()->exists())->toBeTrue();
    Livewire::actingAs($owner)->test(ListUsers::class)->assertCanSeeTableRecords([$owner, $created]);
});

test('browser notification plugin translations are published in persian and english', function () {
    app()->setLocale('fa');
    expect(__('filament-browser-notifications::prompt.title'))->toBe('فعال کردن نوتیف‌ها')
        ->and(__('filament-browser-notifications::profile.enable'))->toBe('فعال کردن نوتیف‌ها');
    app()->setLocale('en');
    expect(__('filament-browser-notifications::prompt.title'))->toBe('Enable notifications');
});
