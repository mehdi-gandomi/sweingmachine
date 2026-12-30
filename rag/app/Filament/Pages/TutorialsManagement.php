<?php

namespace App\Filament\Pages;

use App\Models\KnowledgeTutorial;
use App\Models\LegalSetting;
use App\Services\ContentImportService;
use App\Services\TutorialManager;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Separate tutorials section of the knowledge base: list, search,
 *  edit, enable/disable, and import the customer site tutorial list
 *  (sitemap/feed/CSV) with preview and selection. Tutorials are
 *  embedded through the same source pipeline as other knowledge. */
class TutorialsManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.tutorials-management';

    public string $search = '';

    public ?int $editingId = null;

    public string $formTitle = '';

    public string $description = '';

    public string $externalUrl = '';

    public string $importUrl = '';

    public string $importText = '';

    /** @var array<int, array{title:string,url:string,summary:string}> */
    public array $preview = [];

    /** @var array<int, int> */
    public array $selected = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->legal_admin ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('content.tutorials');
    }

    public function getTitle(): string
    {
        return __('content.tutorials_title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }

    private function bot(): LegalSetting
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->firstOrFail();
    }

    public function getTutorials()
    {
        return KnowledgeTutorial::where('bot_id', $this->bot()->id)
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', '%'.$this->search.'%')
                ->orWhere('category', 'like', '%'.$this->search.'%')))
            ->withCount('steps')->latest('updated_at')->get();
    }

    public function toggle(int $id): void
    {
        $tutorial = KnowledgeTutorial::where('bot_id', $this->bot()->id)->findOrFail($id);
        $tutorial->update(['active' => ! $tutorial->active]);
    }

    public function edit(int $id): void
    {
        $tutorial = KnowledgeTutorial::where('bot_id', $this->bot()->id)->findOrFail($id);
        $this->editingId = $tutorial->id;
        $this->formTitle = $tutorial->title;
        $this->description = (string) $tutorial->description;
        $this->externalUrl = (string) $tutorial->external_video_url;
    }

    public function save(): void
    {
        $this->validate(['formTitle' => 'required|string|max:300']);
        $tutorial = $this->editingId
            ? KnowledgeTutorial::where('bot_id', $this->bot()->id)->findOrFail($this->editingId) : null;
        $steps = $tutorial
            ? $tutorial->steps->map(fn ($s) => ['title' => $s->title, 'body' => $s->body, 'safety' => $s->safety,
                'video_start' => $s->video_start, 'video_end' => $s->video_end])->all()
            : [['title' => $this->formTitle, 'body' => $this->description ?: $this->formTitle]];
        app(TutorialManager::class)->save($this->bot(), [
            'title' => $this->formTitle, 'description' => $this->description,
            'active' => $tutorial?->active ?? true,
            'status' => $tutorial?->status ?? 'draft',
            'external_video_url' => $this->externalUrl ?: null,
        ], $steps, null, $tutorial);
        $this->reset(['editingId', 'formTitle', 'description', 'externalUrl']);
    }

    public function previewImport(): void
    {
        $this->preview = app(ContentImportService::class)->preview($this->importUrl, $this->importText);
        $this->selected = array_keys($this->preview);
    }

    public function importSelected(): void
    {
        $count = 0;
        foreach ($this->selected as $index) {
            $row = $this->preview[$index] ?? null;
            if (! $row) {
                continue;
            }
            if (KnowledgeTutorial::where('bot_id', $this->bot()->id)->where('external_video_url', $row['url'])->exists()) {
                continue;
            }
            app(TutorialManager::class)->save($this->bot(), [
                'title' => $row['title'], 'description' => $row['summary'],
                'active' => true, 'status' => 'draft',
                'external_video_url' => $row['url'] ?: null,
            ], [['title' => $row['title'], 'body' => $row['summary'] ?: $row['title']]]);
            $count++;
        }
        $this->preview = [];
        $this->selected = [];
        Notification::make()->title($count.' '.__('content.imported'))->success()->send();
    }
}
