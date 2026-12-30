<x-filament-panels::page>
    <div dir="rtl" style="display:grid;gap:16px">
        <section class="dadban-card" style="display:grid;gap:12px">
            <strong>{{ __('content.import_title') }}</strong>
            <p>{{ __('content.import_help') }}</p>
            <label>{{ __('content.import_url') }}<input wire:model="importUrl" class="dadban-input" dir="ltr"></label>
            <label>{{ __('content.import_text') }}<textarea wire:model="importText" class="dadban-input" rows="4"></textarea></label>
            <button type="button" wire:click="previewImport" class="dadban-btn">{{ __('content.preview') }}</button>
            @foreach($preview as $i => $row)
                <label style="display:flex;gap:8px;align-items:center">
                    <input type="checkbox" wire:model="selected" value="{{ $i }}">
                    <span>{{ $row['title'] }}</span><span dir="ltr">{{ $row['url'] }}</span>
                </label>
            @endforeach
            @if($preview)
                <button type="button" wire:click="importSelected" class="dadban-btn">{{ __('content.import_selected') }}</button>
            @endif
        </section>
        <section class="dadban-card" style="display:grid;gap:12px">
            <input wire:model.live.debounce.300ms="search" class="dadban-input" placeholder="{{ __('content.search') }}">
            @foreach($this->getTutorials() as $tutorial)
                <div style="display:flex;gap:12px;align-items:center;justify-content:space-between">
                    <span><strong>{{ $tutorial->title }}</strong>
                        <span class="dadban-badge">{{ $tutorial->steps_count }} {{ __('content.steps') }}</span>
                        <span class="dadban-badge">{{ $tutorial->active ? __('content.published') : __('content.draft') }}</span></span>
                    <span style="display:flex;gap:8px">
                        <button type="button" wire:click="toggle({{ $tutorial->id }})" class="dadban-btn">{{ __('content.toggle') }}</button>
                        <button type="button" wire:click="edit({{ $tutorial->id }})" class="dadban-btn">{{ __('content.edit') }}</button>
                    </span>
                </div>
            @endforeach
        </section>
        <section class="dadban-card" style="display:grid;gap:12px">
            <label>{{ __('content.title') }}<input wire:model="formTitle" class="dadban-input"></label>
            <label>{{ __('content.description') }}<textarea wire:model="description" class="dadban-input" rows="4"></textarea></label>
            <label>{{ __('content.external_url') }}<input wire:model="externalUrl" class="dadban-input" dir="ltr"></label>
            <button type="button" wire:click="save" class="dadban-btn">{{ __('content.save') }}</button>
        </section>
    </div>
</x-filament-panels::page>
