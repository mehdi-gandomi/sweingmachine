<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;

/** Admin creates users and assigns a Shield role. No team invite. */
class UsersManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.users-management';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $role = 'support';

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
}
