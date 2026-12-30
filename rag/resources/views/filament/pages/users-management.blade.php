<x-filament-panels::page>
    <div dir="rtl" style="display:grid;gap:16px">
        <p>{{ __('users.help') }}</p>
        <section class="dadban-card" style="display:grid;gap:12px">
            @foreach($this->getUsers() as $user)
                <div style="display:flex;justify-content:space-between;gap:12px">
                    <strong>{{ $user->name }}</strong>
                    <span dir="ltr">{{ $user->email }}</span>
                    <span>{{ method_exists($user, 'getRoleNames') ? $user->getRoleNames()->implode('، ') : '' }}</span><button type="button" wire:click="editProfile({{ $user->id }})" class="dadban-btn">{{ __('users.profile') }}</button>
                </div>
            @endforeach
        </section>

        @if($profileUserId)
        <section class="dadban-card" style="display:grid;gap:12px">
            <strong>{{ __('users.profile') }}</strong>
            <label>{{ __('users.display_name') }}<input wire:model="displayName" class="dadban-input"></label>
            <label>{{ __('users.avatar') }}<input type="file" wire:model="avatar" accept="image/*" class="dadban-input"></label>
            <label>{{ __('users.status') }}
                <select wire:model="operatorStatus" class="dadban-input">
                    <option value="online">{{ __('users.online') }}</option>
                    <option value="busy">{{ __('users.busy') }}</option>
                    <option value="offline">{{ __('users.offline') }}</option>
                </select>
            </label>
            <label>{{ __('users.working_hours') }}<input wire:model="workingHours" class="dadban-input" placeholder="۹ تا ۱۷"></label>
            <label>{{ __('users.working_days') }}<input wire:model="workingDays" class="dadban-input" placeholder="شنبه تا پنجشنبه"></label>
            <label>{{ __('users.operator_welcome') }}<input wire:model="operatorWelcome" class="dadban-input"></label>
            <button type="button" wire:click="saveProfile" class="dadban-btn">{{ __('users.save_profile') }}</button>
        </section>
        @endif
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
