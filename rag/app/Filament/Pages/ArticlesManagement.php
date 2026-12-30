<?php

namespace App\Filament\Pages;

use App\Models\KnowledgeArticle;
use App\Models\LegalSetting;
use App\Services\ContentImportService;
use App\Services\ContentManager;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** Separate articles section of the knowledge base: list, search,
 *  edit, publish/draft, and import the customer site article list
 *  (sitemap/feed/CSV) with preview and selection. Articles are
 *  embedded through the same source pipeline as other knowledge. */
class ArticlesManagement extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.articles-management';

    public string $search = '';

    public ?int $editingId = null;

    public string $formTitle = '';

    public string $summary = '';

    public string $body = '';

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
        return __('content.articles');
    }

    public function getTitle(): string
    {
        return __('content.articles_title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('ui.muchat.group_bot');
    }

    private function bot(): LegalSetting
    {
        return LegalSetting::visibleTo(auth()->user())->orderBy('id')->firstOrFail();
    }

    public function getArticles()
    {
        return KnowledgeArticle::where('bot_id', $this->bot()->id)
            ->when($this->search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', '%'.$this->search.'%')
                ->orWhere('category', 'like', '%'.$this->search.'%')))
            ->with('cover')->latest('updated_at')->get();
    }

    public function toggle(int $id): void
    {
        $article = KnowledgeArticle::where('bot_id', $this->bot()->id)->findOrFail($id);
        app(ContentManager::class)->saveArticle($this->bot(), [
            'title' => $article->title, 'summary' => $article->summary, 'body' => $article->body,
            'category' => $article->category, 'tags' => $article->tags,
            'status' => $article->status === 'published' ? 'draft' : 'published',
            'external_url' => $article->external_url,
        ], $article);
    }

    public function edit(int $id): void
    {
        $article = KnowledgeArticle::where('bot_id', $this->bot()->id)->findOrFail($id);
        $this->editingId = $article->id;
        $this->formTitle = $article->title;
        $this->summary = (string) $article->summary;
        $this->body = $article->body;
        $this->externalUrl = (string) $article->external_url;
    }

    public function save(): void
    {
        $this->validate(['formTitle' => 'required|string|max:300', 'body' => 'required|string|max:50000']);
        $article = $this->editingId
            ? KnowledgeArticle::where('bot_id', $this->bot()->id)->findOrFail($this->editingId) : null;
        app(ContentManager::class)->saveArticle($this->bot(), [
            'title' => $this->formTitle, 'summary' => $this->summary, 'body' => $this->body,
            'status' => $article?->status ?? 'draft', 'external_url' => $this->externalUrl ?: null,
        ], $article);
        $this->reset(['editingId', 'formTitle', 'summary', 'body', 'externalUrl']);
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
            if (KnowledgeArticle::where('bot_id', $this->bot()->id)->where('external_url', $row['url'])->exists()) {
                continue;
            }
            app(ContentManager::class)->saveArticle($this->bot(), [
                'title' => $row['title'], 'summary' => $row['summary'],
                'body' => $row['summary'] ?: $row['title'],
                'status' => 'draft', 'external_url' => $row['url'] ?: null,
            ]);
            $count++;
        }
        $this->preview = [];
        $this->selected = [];
        Notification::make()->title($count.' '.__('content.imported'))->success()->send();
    }
}
