<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportFileUploads\WithFileUploads;

/** Admin creates users and assigns a Shield role. No team invite. */
class UsersManagement extends Page
{
    use WithFileUploads;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.users-management';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'support';
    public ?int $profileUserId = null;
    public string $displayName = '';
    public string $operatorStatus = 'offline';
    public string $workingHours = '';
    public string $workingDays = '';
    public string $operatorWelcome = '';
    public $avatar = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && $user->legal_admin
            && (! method_exists($user, 'hasRole') || $user->hasRole('admin') || $user->organizations()->wherePivot('role', 'owner')->exists());
    }

    public static function getNavigationLabel(): string
    {
        return __('users.users');
    }

    public function getTitle(): string
    {
        return __('users.users');
    }

    public function getUsers()
    {
        return User::orderBy('name')->get();
    }

    public function createUser(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:254|unique:users,email',
            'password' => 'required|string|min:12',
            'role' => 'required|in:admin,support,content_editor,viewer',
        ]);
        $user = new User(['name' => $this->name, 'email' => strtolower(trim($this->email)), 'password' => $this->password]);
        $user->legal_admin = true;
        $user->save();
        $org = auth()->user()->ensureOrganization();
        $org->members()->attach($user->id, ['role' => $this->role === 'admin' ? 'owner' : 'operator']);
        if (Schema::hasTable('roles') && method_exists($user, 'assignRole')) {
            $user->assignRole($this->role);
        }
        $this->reset(['name', 'email', 'password', 'role']);
        Notification::make()->title(__('users.created'))->success()->send();
    }

    public function editProfile(int $id): void
    {
        $user = User::findOrFail($id);
        $this->profileUserId = $id;
        $this->displayName = (string) ($user->display_name ?? $user->name);
        $this->operatorStatus = (string) ($user->operator_status ?? 'offline');
        $this->workingHours = (string) ($user->working_hours ?? '');
        $this->workingDays = (string) ($user->working_days ?? '');
        $this->operatorWelcome = (string) ($user->operator_welcome ?? '');
    }

    public function saveProfile(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->validate([
            'profileUserId' => 'required|exists:users,id',
            'displayName' => 'nullable|string|max:120',
            'operatorStatus' => 'required|in:online,offline,busy',
            'workingHours' => 'nullable|string|max:120',
            'workingDays' => 'nullable|string|max:120',
            'operatorWelcome' => 'nullable|string|max:300',
            'avatar' => 'nullable|image|max:2048',
        ]);
        $user = User::findOrFail($this->profileUserId);
        $data = [
            'display_name' => $this->displayName ?: null,
            'operator_status' => $this->operatorStatus,
            'working_hours' => $this->workingHours ?: null,
            'working_days' => $this->workingDays ?: null,
            'operator_welcome' => $this->operatorWelcome ?: null,
        ];
        if ($this->avatar) {
            $data['avatar_path'] = $this->avatar->store('operators', 'public');
        }
        $user->forceFill($data)->save();
        $this->avatar = null;
        Notification::make()->title(__('users.profile_saved'))->success()->send();
    }
}
