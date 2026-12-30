<x-filament-panels::page>
    <div dir="rtl" style="display:grid;gap:16px">
        <p>{{ __('users.help') }}</p>
        <section class="dadban-card" style="display:grid;gap:12px">
            @foreach($this->getUsers() as $user)
                <div style="display:flex;justify-content:space-between;gap:12px">
                    <strong>{{ $user->name }}</strong>
                    <span dir="ltr">{{ $user->email }}</span>
                    <span>{{ method_exists($user, 'getRoleNames') ? $user->getRoleNames()->implode('، ') : '' }}</span>
                </div>
            @endforeach
        </section>
        <section class="dadban-card" style="display:grid;gap:12px">
            <label>{{ __('users.name') }}<input wire:model="name" class="dadban-input"></label>
            <label>{{ __('users.email') }}<input wire:model="email" class="dadban-input" dir="ltr"></label>
            <label>{{ __('users.password') }}<input type="password" wire:model="password" class="dadban-input"></label>
            <label>{{ __('users.role') }}
                <select wire:model="role" class="dadban-input">
                    <option value="admin">{{ __('users.admin') }}</option>
                    <option value="support">{{ __('users.support') }}</option>
                    <option value="content_editor">{{ __('users.content_editor') }}</option>
                    <option value="viewer">{{ __('users.viewer') }}</option>
                </select>
            </label>
            <button type="button" wire:click="createUser" class="dadban-btn">{{ __('users.create') }}</button>
        </section>
    </div>
</x-filament-panels::page>
