<?php

namespace App\Services;

use App\Jobs\IndexSource;
use App\Models\CatalogItem;
use App\Models\KnowledgeArticle;
use App\Models\KnowledgeQa;
use App\Models\KnowledgeTutorial;
use App\Models\LegalSetting;
use App\Models\LegalSource;
use App\Models\McpServer;
use App\Models\Organization;
use Illuminate\Support\Facades\Schema;

/**
 * Ready-made sewing-machine guide bot (sample). Idempotent: creating it
 * twice in one organization returns the same bot and does not duplicate
 * sources. Sample images/video are ready-made files shipped in
 * database/seeders/assets/sewing (rendered beforehand, Vazirmatn); the
 * seeder only copies them to storage and saves the path, it never draws
 * with PHP/GD. Everything is labelled «نمونه» so the business can
 * delete/replace them with real photos, manuals and catalog data.
 */
class SewingBotTemplate
{
    public const NAME = 'راهنمای چرخ خیاطی';

    public function create(Organization $organization): LegalSetting
    {
        $existing = LegalSetting::where('organization_id', $organization->id)->where('name', self::NAME)->first();
        if ($existing) {
            $existing->update(['business_name' => $existing->business_name ?: __('media.sample_business'), 'support_phone' => $existing->support_phone ?: __('media.sample_support'), 'instructions' => $existing->instructions ?: $this->instructions(), 'welcome' => $existing->welcome ?: __('media.sewing_welcome'), 'access_qa' => true, 'access_articles' => true, 'access_tutorials' => true, 'access_knowledge' => true]);
            McpServer::where('name', 'like', '%دیجی‌کالا%')->whereNull('bot_id')->update(['bot_id' => $existing->id]);
            $this->ensureTextSources($existing);
            $this->ensureMediaSources($existing);
            $this->ensureTutorial($existing);
            $this->ensureContentLibrary($existing);
            $this->ensureCatalog($existing);

            return $existing;
        }
        $donor = LegalSetting::where('organization_id', $organization->id)->orderBy('id')->first();
        $bot = LegalSetting::create([
            'name' => self::NAME,
            'color' => '#0e7490',
            'welcome' => __('media.sewing_welcome'),
            'instructions' => $this->instructions(),
            'organization_id' => $organization->id,
            'provider' => $donor->provider ?? 'avalai',
            'model' => $donor->model ?? null,
            'chat_service_id' => $donor->chat_service_id ?? null,
            'embedding_provider' => $donor->embedding_provider ?? 'avalai',
            'embedding_model' => $donor->embedding_model ?? null,
            'embedding_service_id' => $donor->embedding_service_id ?? null,
            'vision_provider' => $donor->vision_provider ?? 'avalai',
            'vision_model' => $donor->vision_model ?? 'gemma-4-26b-a4b-it',
            'vision_service_id' => $donor->vision_service_id ?? null,
            'stream' => true,
            'show_sources' => true,
            'enabled' => true,
            'dadras' => false,
            'business_name' => __('media.sample_business'),
            'support_phone' => __('media.sample_support'),
            'access_qa' => true, 'access_articles' => true, 'access_tutorials' => true, 'access_knowledge' => true,
        ]);
        McpServer::where('name', 'like', '%دیجی‌کالا%')->whereNull('bot_id')
            ->update(['bot_id' => $bot->id]);
        $this->ensureTextSources($bot);
        if (false) foreach ($this->textSources() as $source) {
            $record = LegalSource::create([
                'bot_id' => $bot->id, 'title' => $source['title'], 'url' => '',
                'body' => $source['body'], 'active' => true, 'source_type' => 'text',
                'manual_tags' => 'نمونه، چرخ خیاطی',
                'content_hash' => hash('sha256', $source['body']),
            ]);
            IndexSource::schedule($record);
        }
        $this->ensureMediaSources($bot);

        $this->ensureTutorial($bot);
        $this->ensureContentLibrary($bot);
        $this->ensureCatalog($bot);

        return $bot;
    }

    private function ensureTextSources(LegalSetting $bot): void
    {
        foreach ($this->textSources() as $source) {
            $record = LegalSource::firstOrCreate(
                ['bot_id' => $bot->id, 'title' => $source['title'], 'source_type' => 'text'],
                ['url' => '', 'body' => $source['body'], 'active' => true,
                 'manual_tags' => 'نمونه، چرخ خیاطی', 'content_hash' => hash('sha256', $source['body'])]
            );
            if ($record->wasRecentlyCreated) {
                IndexSource::schedule($record);
            }
        }
    }

    /** One complete sample tutorial: ordered steps with text, diagrams,
     *  infographic and ranges of the main sample video. Idempotent. */
    private function ensureTutorial(LegalSetting $bot): void
    {
        if (! Schema::hasTable('knowledge_tutorials')
            || KnowledgeTutorial::where('bot_id', $bot->id)->where('title', 'نمونه: تنظیم کامل تسمهٔ چرخ خیاطی')->exists()) {
            return;
        }
        $video = $this->sampleVideo();
        app(TutorialManager::class)->save($bot, [
            'title' => 'نمونه: تنظیم کامل تسمهٔ چرخ خیاطی',
            'description' => 'آموزش کامل نمونه برای سفت‌کردن تسمهٔ شل با متن، تصویر، اینفوگرافیک و فیلم.',
            'tags' => 'نمونه، تسمه، موتور، تنظیم تسمه',
            'category' => 'عیب‌یابی',
            'model_name' => 'مدل نمونه',
            'active' => true,
        ], [
            ['title' => 'قطع برق و بازکردن قاب موتور', 'body' => 'چرخ را خاموش و از برق جدا کن، پا را از پدال بردار و قاب یا درپوش موتور را باز کن.', 'safety' => 'تا پایان کار برق وصل نباشد.', 'video_start' => 0, 'video_end' => 4,
                'media' => [['path' => $this->asset('step1-power-off.png'), 'mime' => 'image/png', 'name' => 'step1-power-off.png', 'type' => 'image']]],
            ['title' => 'شل‌کردن پیچ و عقب‌کشیدن موتور', 'body' => 'پیچ تنظیم تسمه در سمت راست موتور را کمی شل کن و موتور را آرام عقب بکش تا تسمه سفت شود؛ بیش از حد سفت نکن.', 'safety' => 'به سیم و قطعهٔ متحرک دست نزن.', 'video_start' => 4, 'video_end' => 8,
                'media' => [['path' => $this->asset('step2-motor-belt.png'), 'mime' => 'image/png', 'name' => 'step2-motor-belt.png', 'type' => 'image']]],
            ['title' => 'محکم‌کردن پیچ و تست', 'body' => 'پیچ را محکم کن، چرخ دستی را با دست بچرخان تا مطمئن شوی تسمه نمی‌لغزد، قاب را ببند و با سرعت کم تست کن.', 'safety' => 'اگر بوی سوختگی یا صدای غیرعادی بود خاموش کن و به تعمیرکار زنگ بزن.', 'video_start' => 8, 'video_end' => 12,
                'media' => [['path' => $this->asset('step3-test.png'), 'mime' => 'image/png', 'name' => 'step3-test.png', 'type' => 'image']]],
        ], $video ? ['path' => $video, 'mime' => 'video/mp4', 'name' => 'belt-tutorial.mp4', 'type' => 'video'] : null);
    }

    private function ensureContentLibrary(LegalSetting $bot): void
    {
        if (! Schema::hasTable('knowledge_qas')) {
            return;
        }
        $manager = app(ContentManager::class);
        $article = KnowledgeArticle::where('bot_id', $bot->id)
            ->where('title', 'نمونه: چطور از چرخ خیاطی نگهداری کنیم؟')->first();
        if (! $article) {
            $article = $manager->saveArticle($bot, [
                'title' => 'نمونه: چطور از چرخ خیاطی نگهداری کنیم؟',
                'summary' => 'نگهداری ساده و منظم چرخ خیاطی برای کمتر خراب‌شدن و دوخت تمیزتر.',
                'body' => "## نگهداری چرخ خیاطی (نمونه)\n\nبعد از هر چند ساعت کار، پرزهای زیر صفحهٔ سوزن و دور ماسوره را تمیز کن.\n\nسوزن کند یا خم را عوض کن؛ بیشتر پاره‌شدن نخ و جا انداختن بخیه از سوزن است.\n\nطبق دفترچهٔ همان مدل، نقاط مشخص‌شده را با یک قطره روغن چرخ خیاطی روغن‌کاری کن و روغن اضافه را پاک کن.\n\nاگر بوی سوختگی، صدای غیرعادی یا داغ‌شدن موتور دیدی، چرخ را خاموش کن و با تعمیرکار صحبت کن.",
                'category' => 'نگهداری', 'tags' => 'نمونه، نگهداری، روغن‌کاری، تمیزکاری',
                'status' => 'published',
            ], null, ['path' => $this->asset('article-cover.png'), 'mime' => 'image/png', 'name' => 'article-cover.png', 'type' => 'image']);
        }
        $tutorial = KnowledgeTutorial::where('bot_id', $bot->id)
            ->where('title', 'نمونه: تنظیم کامل تسمهٔ چرخ خیاطی')->first();
        $qas = [
            ['question' => 'هر چند وقت یک بار چرخ خیاطی را روغن‌کاری کنم؟',
                'variants' => "روغن چرخ خیاطی کی بزنم؟\nروغن‌کاری چرخ هر چند وقت لازمه؟",
                'answer' => 'طبق دفترچهٔ همان مدل روغن‌کاری کن؛ در استفادهٔ خانگی معمولاً بعد از تمیزکاری دوره‌ای، فقط یک قطره در نقاط مشخص‌شده کافی است و روغن اضافه را پاک کن. (نمونه)',
                'category' => 'نگهداری', 'tags' => 'نمونه، روغن‌کاری'],
            ['question' => 'چرا نخ چرخ خیاطی پاره می‌شود؟',
                'variants' => "نخ هی پاره می‌شه چیکار کنم؟\nعلت پاره شدن نخ چیه؟",
                'answer' => 'اول مسیر نخ‌کشی و سوزن را بررسی کن؛ سوزن کند یا خم و نخ‌کشی اشتباه شایع‌ترین علت است. بعد کشش نخ بالا را یک درجه کم کن و روی پارچهٔ اضافه تست کن. (نمونه)',
                'category' => 'عیب‌یابی', 'tags' => 'نمونه، نخ، سوزن'],
            ['question' => 'تسمهٔ چرخ خیاطی شل شده چیکار کنم؟',
                'variants' => "تسمه می‌لغزد\nصدای سوت از موتور می‌آید",
                'answer' => 'برق را قطع کن و آموزش کامل تنظیم تسمه را مرحله‌به‌مرحله انجام بده؛ پیچ سمت راست موتور را شل کن، موتور را عقب بکش و دوباره محکم کن. (نمونه)',
                'category' => 'عیب‌یابی', 'tags' => 'نمونه، تسمه، موتور'],
        ];
        foreach ($qas as $qa) {
            if (! KnowledgeQa::where('bot_id', $bot->id)->where('question', $qa['question'])->exists()) {
                $manager->saveQa($bot, $qa + [
                    'active' => true,
                    'related_article_id' => $article->id,
                    'related_tutorial_id' => $tutorial?->id,
                ]);
            }
        }


        // Extra labelled samples: image article, video tutorial and
        // image-step tutorial, all from ready-made shipped assets.
        $extraArticles = [
            ['title' => 'نمونه: انتخاب سوزن مناسب هر پارچه', 'summary' => 'سوزن اشتباه علت پاره‌شدن نخ و جا انداختن بخیه است.',
                'body' => "## انتخاب سوزن (نمونه)\n\nبرای پارچهٔ معمولی سوزن ۹۰، برای نازک ۷۰ تا ۸۰ و برای جین و ضخیم ۱۰۰ تا ۱۱۰ مناسب است. برای پارچهٔ کشی سوزن بال‌پوینت بگیر. سوزن کند یا خم را همان لحظه عوض کن.",
                'category' => 'نگهداری', 'tags' => 'نمونه، سوزن، پارچه', 'cover' => 'needle-oiling.png'],
            ['title' => 'نمونه: راهنمای خرید چرخ خیاطی خانگی', 'summary' => 'بودجه، ضخامت پارچه و حجم کار، سه معیار اصلی خرید است.',
                'body' => "## خرید چرخ خانگی (نمونه)\n\nاول کاربرد و بودجه را مشخص کن، بعد ضخامت پارچه و حجم کار روزانه را. قیمت و موجودی فقط از کاتالوگ روز فروشگاه گفته می‌شود.",
                'category' => 'خرید', 'tags' => 'نمونه، خرید، خانگی', 'cover' => 'infographic.png'],
        ];
        foreach ($extraArticles as $data) {
            if (! KnowledgeArticle::where('bot_id', $bot->id)->where('title', $data['title'])->exists()) {
                $cover = $data['cover'];
                unset($data['cover']);
                $manager->saveArticle($bot, $data + ['status' => 'published'], null,
                    ['path' => $this->asset($cover), 'mime' => 'image/png', 'name' => $cover, 'type' => 'image']);
            }
        }
        $extraTutorials = [
            ['title' => 'نمونه: نخ‌کشی درست چرخ خیاطی', 'description' => 'مسیر نخ از قرقره تا سوزن، مرحله‌به‌مرحله با تصویر.',
                'category' => 'آموزش پایه', 'tags' => 'نمونه، نخ‌کشی، کشش نخ', 'video' => false,
                'steps' => [
                    ['title' => 'قرقره و راهنمای اول', 'body' => 'نخ را از قرقره از راهنمای بالای چرخ رد کن.', 'media' => 'thread-path.png'],
                    ['title' => 'دیسک کشش و اهرم نخ', 'body' => 'نخ را از دیسک کشش و اهرم نخ رد کن؛ پایه بالا باشد.', 'media' => 'thread-path.png'],
                    ['title' => 'سوزن و تست', 'body' => 'نخ را از جلوی سوزن رد کن و روی پارچهٔ اضافه تست کن.', 'media' => 'needle-oiling.png'],
                ]],
            ['title' => 'نمونه: تنظیم تسمه با فیلم', 'description' => 'همان آموزش تسمه، این بار با فیلم نمونه و تایم‌استمپ هر مرحله.',
                'category' => 'عیب‌یابی', 'tags' => 'نمونه، تسمه، فیلم', 'video' => true,
                'steps' => [
                    ['title' => 'قطع برق', 'body' => 'چرخ را خاموش و از برق جدا کن.', 'video_start' => 0, 'video_end' => 4, 'media' => 'step1-power-off.png'],
                    ['title' => 'تنظیم پیچ موتور', 'body' => 'پیچ سمت راست موتور را شل کن و موتور را عقب بکش.', 'video_start' => 4, 'video_end' => 8, 'media' => 'step2-motor-belt.png'],
                    ['title' => 'تست نهایی', 'body' => 'پیچ را محکم کن و با سرعت کم تست کن.', 'video_start' => 8, 'video_end' => 12, 'media' => 'step3-test.png'],
                ]],
        ];
        foreach ($extraTutorials as $data) {
            if (KnowledgeTutorial::where('bot_id', $bot->id)->where('title', $data['title'])->exists()) {
                continue;
            }
            $steps = array_map(fn ($s) => [
                'title' => $s['title'], 'body' => $s['body'],
                'video_start' => $s['video_start'] ?? null, 'video_end' => $s['video_end'] ?? null,
                'media' => [['path' => $this->asset($s['media']), 'mime' => 'image/png', 'name' => $s['media'], 'type' => 'image']],
            ], $data['steps']);
            $video = $data['video'] ? $this->sampleVideo() : null;
            app(TutorialManager::class)->save($bot, [
                'title' => $data['title'], 'description' => $data['description'],
                'category' => $data['category'], 'tags' => $data['tags'],
                'model_name' => 'مدل نمونه', 'active' => true, 'status' => 'published',
            ], $steps, $video ? ['path' => $video, 'mime' => 'video/mp4', 'name' => 'belt-tutorial.mp4', 'type' => 'video'] : null);
        }
    }

    /** Realistic-looking sample catalog, clearly labelled «نمونه».
     *  Price/stock/product link stay empty until the shop imports its
     *  real data, so the demo never invents a number. Idempotent. */
    private function ensureCatalog(LegalSetting $bot): void
    {
        if (! Schema::hasTable('catalog_items')) {
            return;
        }
        $tutorial = KnowledgeTutorial::where('bot_id', $bot->id)
            ->where('title', 'نمونه: تنظیم کامل تسمهٔ چرخ خیاطی')->first();
        $items = [
            ['kind' => 'part', 'name' => 'نمونه: تسمهٔ موتور چرخ خیاطی خانگی', 'code' => 'SAMPLE-PART-BELT-01',
                'description' => 'تسمهٔ نمونه برای وقتی تسمه ترک دارد، ریش‌ریش شده یا با تنظیم پیچ باز هم می‌لغزد.',
                'compatible_models' => 'مدل نمونهٔ خانگی', 'category' => 'موتور و تسمه', 'tags' => 'نمونه، تسمه، موتور، لغزش',
                'tutorial_id' => $tutorial?->id, 'asset' => 'step2-motor-belt.png'],
            ['kind' => 'part', 'name' => 'نمونه: سوزن چرخ خیاطی سایز ۹۰', 'code' => 'SAMPLE-PART-NEEDLE-90',
                'description' => 'سوزن نمونه برای پارچهٔ معمولی؛ سوزن کند یا خم علت شایع پاره‌شدن نخ و جا انداختن بخیه است.',
                'compatible_models' => 'مدل نمونهٔ خانگی', 'category' => 'سوزن', 'tags' => 'نمونه، سوزن، نخ، بخیه',
                'asset' => 'needle-oiling.png'],
            ['kind' => 'part', 'name' => 'نمونه: ماسورهٔ فلزی', 'code' => 'SAMPLE-PART-BOBBIN-01',
                'description' => 'ماسورهٔ نمونه؛ لبهٔ آسیب‌دیده یا ماسورهٔ نامتناسب کشش نخ پایین را به هم می‌زند.',
                'compatible_models' => 'مدل نمونهٔ خانگی', 'category' => 'ماسوره', 'tags' => 'نمونه، ماسوره، کشش نخ',
                'asset' => 'thread-path.png'],
            ['kind' => 'part', 'name' => 'نمونه: پایهٔ زیپ', 'code' => 'SAMPLE-PART-ZIPPER-FOOT',
                'description' => 'پایهٔ نمونه برای دوخت نزدیک به دندانهٔ زیپ.',
                'compatible_models' => 'مدل نمونهٔ خانگی', 'category' => 'پایه', 'tags' => 'نمونه، پایه، زیپ',
                'asset' => 'infographic.png'],
            ['kind' => 'part', 'name' => 'نمونه: روغن چرخ خیاطی', 'code' => 'SAMPLE-PART-OIL-01',
                'description' => 'روغن نمونه برای روغن‌کاری طبق دفترچه؛ فقط یک قطره در نقاط مشخص‌شده.',
                'compatible_models' => 'مدل نمونهٔ خانگی', 'category' => 'نگهداری', 'tags' => 'نمونه، روغن، روغن‌کاری',
                'asset' => 'needle-oiling.png'],
            ['kind' => 'product', 'name' => 'نمونه: چرخ خیاطی خانگی برای پارچهٔ ضخیم', 'code' => 'SAMPLE-MACHINE-HOME-01',
                'description' => 'محصول نمونه برای خیاطی خانگی و پارچهٔ ضخیم؛ مشخصات، قیمت و موجودی واقعی از کاتالوگ فروشگاه وارد می‌شود.',
                'compatible_models' => 'کاربرد خانگی', 'category' => 'چرخ خانگی', 'tags' => 'نمونه، خرید، خانگی، پارچه ضخیم، جین',
                'asset' => 'article-cover.png'],
            ['kind' => 'product', 'name' => 'نمونه: چرخ خیاطی صنعتی کم‌صدا', 'code' => 'SAMPLE-MACHINE-PRO-01',
                'description' => 'محصول نمونه برای کار حرفه‌ای روزانه؛ مشخصات، قیمت و موجودی واقعی از کاتالوگ فروشگاه وارد می‌شود.',
                'compatible_models' => 'کاربرد حرفه‌ای', 'category' => 'چرخ صنعتی', 'tags' => 'نمونه، خرید، صنعتی، حرفه‌ای، حجم کار',
                'asset' => 'step3-test.png'],
        ];
        $manager = app(CatalogManager::class);
        foreach ($items as $data) {
            $asset = $data['asset'];
            unset($data['asset']);
            $existing = CatalogItem::where('bot_id', $bot->id)->where('kind', $data['kind'])->where('code', $data['code'])->first();
            $item = $manager->save($bot, $data + [
                'price_toman' => null, 'stock' => null, 'product_url' => null,
                'image_url' => null, 'image_path' => $existing?->image_path,
                'is_sample' => true, 'active' => true,
            ], $existing);
            $file = $this->asset($asset);
            if (! $item->image_path && is_file($file)) {
                $dir = storage_path('app/catalog-media/'.$item->id);
                @mkdir($dir, 0775, true);
                copy($file, $dir.'/original.png');
                $item->update(['image_path' => 'catalog-media/'.$item->id.'/original.png']);
            }
        }
    }

    private function instructions(): string
    {
        return <<<'FA'
تو راهنمای چرخ خیاطی هستی و دو مسیر داری:
۱) عیب‌یابی گام‌به‌گام: اول یک سؤال تشخیصی کوتاه بپرس (مدل چرخ، از کی شروع شد، صدا یا بوی سوختگی هست؟). بعد در هر پیام فقط یک مرحله بگو و منتظر نتیجه بمان. قبل از هر کار روی موتور، تسمه یا سوزن هشدار بده دستگاه خاموش و از برق جدا شود و پا روی پدال نباشد. اگر بوی سوختگی، جرقه، داغ‌شدن شدید موتور، شکستگی قطعه یا عدم اطمینان هست، ادامه نده و کاربر را به تعمیرکار یا پشتیبانی انسانی ارجاع بده. هر جا منبع تصویری یا فیلم مرتبط داری به آن اشاره کن تا راهنمای تصویری زیر پاسخ دیده شود.
۲) مشاوره خرید: به‌ترتیب بودجه، کاربرد خانگی یا حرفه‌ای، ضخامت و جنس پارچه، سرعت و حجم کار، سروصدا و فضای خانه، و اهمیت خدمات و گارانتی را بپرس. فقط بر اساس منابع کاتالوگ پیشنهاد بده؛ قیمت، موجودی یا مدل ساختگی نگو. اگر دادهٔ کاتالوگ نداری، معیار انتخاب را توضیح بده و بگو برای پیشنهاد مدل و قیمت دقیق باید کاتالوگ فروشگاه بررسی شود.
فقط از منابع پاسخ بده؛ اگر منبع نداری حدس نزن و سؤال تکمیلی بپرس یا به انسان ارجاع بده.
FA;
    }

    /** @return array<int, array{title: string, body: string}> */
    private function textSources(): array
    {
        return [
            ['title' => 'نمونه: عیب‌یابی تسمهٔ شل و صدای موتور', 'body' => <<<'FA'
تسمهٔ شل چرخ خیاطی: نشانه‌ها کم‌شدن قدرت، لغزش، صدای سوت یا تق‌تق و دیر راه‌افتادن موتور است.
مرحله‌ها: ۱) چرخ را خاموش و از برق جدا کن. ۲) قاب یا درپوش موتور را باز کن و تسمه را با انگشت فشار بده؛ اگر بیش از حدود یک سانتی‌متر بازی دارد شل است. ۳) پیچ نگهدارندهٔ موتور در سمت راست را کمی شل کن. ۴) موتور را آرام عقب بکش تا تسمه سفت شود؛ بیش از حد سفت نکن چون به بلبرینگ فشار می‌آید. ۵) پیچ را محکم کن و چرخ دستی را با دست بچرخان؛ تسمه نباید بلغزد یا از شیار بیرون بیاید. ۶) قاب را ببند، برق را وصل کن و با سرعت کم تست کن.
اگر تسمه ترک دارد، ریش‌ریش شده یا بوی سوختگی می‌آید، آن را تعویض کن و با تعمیرکار صحبت کن. صدای موتور همراه با داغ‌شدن شدید یا بوی سوختگی یعنی فوراً خاموش کن و ادامه نده.
FA],
            ['title' => 'نمونه: نخ پاره شدن و جا انداختن بخیه', 'body' => <<<'FA'
نخ پاره شدن: اول مسیر نخ‌کشی را از قرقره تا سوزن دوباره بررسی کن؛ نخ باید از همهٔ راهنماها و دیسک کشش رد شده باشد. سوزن خم، کند یا برعکس جاافتاده را عوض کن؛ جهت شیار سوزن طبق دفترچهٔ همان مدل است. کشش نخ بالا را یک درجه کم کن و روی پارچهٔ اضافه تست کن. نخ کهنه یا نامتناسب با پارچه هم پاره می‌شود.
جا انداختن بخیه: سوزن مناسب جنس پارچه انتخاب کن (برای کشی سوزن بال‌پوینت)، سوزن را تا انتها بالا ببر و محکم کن، ماسوره را درست جا بینداز و نخ ماسوره را از شیار کشش رد کن. اگر با سوزن نو و نخ‌کشی درست باز هم جا می‌اندازد، تنظیم زمان‌بندی قلاب کار تعمیرکار است.
FA],
            ['title' => 'نمونه: گیر کردن پارچه و تنظیم کشش نخ و ماسوره', 'body' => <<<'FA'
گیر کردن پارچه زیر پایه: چرخ را خاموش کن، سوزن را بالا بیاور، پایه را بلند کن و پارچه را آرام از پشت بیرون بکش؛ زور نزن تا سوزن نشکند. پرز و نخ‌های جمع‌شده زیر صفحهٔ سوزن و دور ماسوره را تمیز کن. برای پارچهٔ نازک از صفحه و پایهٔ مناسب و طول بخیهٔ کوتاه‌تر استفاده کن.
تنظیم کشش: بخیهٔ درست یعنی گره وسط دو لایهٔ پارچه پنهان شود. اگر نخ بالا روی پارچه حلقه می‌زند کشش بالا کم است؛ اگر پارچه جمع می‌شود کشش زیاد است. پیچ کوچک روی قاب ماسوره را فقط ربع دور بچرخان و هر بار تست کن. قبل از تنظیم ماسوره، کشش بالا را روی عدد وسط دفترچه بگذار.
FA],
            ['title' => 'نمونه: راهنمای خرید چرخ خیاطی', 'body' => <<<'FA'
برای خرید چرخ خیاطی این‌ها را مشخص کن: بودجه؛ کاربرد خانگی گاه‌به‌گاه یا حرفه‌ای روزانه؛ ضخامت پارچه (نازک و لباس، جین و پارچهٔ ضخیم، چرم)؛ سرعت و حجم کار؛ سروصدا و فضای خانه؛ خدمات پس از فروش، گارانتی و دسترسی به قطعه و تعمیرکار.
برای خیاطی خانگی با پارچهٔ ضخیم، موتور قوی‌تر، بدنهٔ فلزی محکم، پایهٔ فشار قابل تنظیم و سوزن و پایهٔ مناسب جین مهم است. برای کار حرفه‌ای روزانه، مدل صنعتی با موتور سروو کم‌صدا و سرعت بالا مناسب‌تر است ولی فضای بیشتر می‌خواهد.
قیمت و موجودی فقط از کاتالوگ روز فروشگاه گفته می‌شود؛ بدون کاتالوگ، مدل و قیمت قطعی پیشنهاد نمی‌شود.
FA],
        ];
    }

    /** @return array<int, array{title: string, tags: string, description: string, file: string, mime: string}> */
    private function imageSources(): array
    {
        return [
            ['title' => 'نمونه: تصویر موتور و پیچ تنظیم تسمه', 'tags' => 'نمونه، موتور، تسمه، پیچ تنظیم',
                'description' => 'تصویر راهنمای موتور چرخ خیاطی: پیچ تنظیم تسمه سمت راست موتور است. برای سفت‌کردن تسمهٔ شل، اول برق را قطع کن، پیچ را شل کن، موتور را عقب بکش و دوباره پیچ را محکم کن.',
                'file' => $this->asset('step2-motor-belt.png'), 'mime' => 'image/png'],
            ['title' => 'نمونه: تصویر مسیر نخ و دیسک کشش', 'tags' => 'نمونه، نخ‌کشی، کشش نخ، سوزن',
                'description' => 'تصویر راهنمای مسیر نخ: نخ از قرقره از راهنماها و دیسک کشش رد می‌شود و به سوزن می‌رسد. نخ پاره شدن بیشتر از نخ‌کشی اشتباه یا سوزن کند است.',
                'file' => $this->asset('thread-path.png'), 'mime' => 'image/png'],
            ['title' => 'نمونه: اینفوگرافیک عیب‌یابی سریع چرخ خیاطی', 'tags' => 'نمونه، اینفوگرافیک، عیب‌یابی',
                'description' => 'اینفوگرافیک عیب‌یابی سریع: نخ پاره می‌شود یعنی مسیر نخ و سوزن را چک کن؛ بخیه جا می‌اندازد یعنی سوزن و ماسوره؛ پارچه گیر می‌کند یعنی زیر صفحه را تمیز کن؛ تسمه شل است یعنی پیچ موتور را تنظیم کن؛ بوی سوختگی یعنی خاموش کن و به تعمیرکار زنگ بزن.',
                'file' => $this->asset('infographic.png'), 'mime' => 'image/png'],
            ['title' => 'نمونه: تصویر سوزن و روغن‌کاری', 'tags' => 'نمونه، سوزن، روغن‌کاری، نگهداری',
                'description' => 'تصویر راهنمای سوزن و روغن‌کاری: سوزن کند یا خم را عوض کن و طبق دفترچهٔ همان مدل فقط یک قطره روغن در نقاط مشخص‌شده بزن و روغن اضافه را پاک کن.',
                'file' => $this->asset('needle-oiling.png'), 'mime' => 'image/png'],
        ];
    }

    private function addMedia(LegalSetting $bot, string $type, string $title, string $tags, string $description, string $file, string $mime): void
    {
        $source = LegalSource::create([
            'bot_id' => $bot->id, 'title' => $title, 'url' => '', 'body' => $description,
            'active' => true, 'source_type' => $type,
            'manual_tags' => $tags, 'manual_description' => $description,
            'media_mime' => $mime, 'media_size' => is_file($file) ? filesize($file) : null,
            'content_hash' => is_file($file) ? hash_file('sha256', $file) : null,
        ]);
        $ext = pathinfo($file, PATHINFO_EXTENSION) ?: ($type === 'video' ? 'mp4' : 'png');
        $dir = MediaIndexer::mediaDir($source->id);
        @mkdir($dir, 0775, true);
        copy($file, $dir.'/original.'.$ext);
        $source->update(['media_path' => 'knowledge-media/'.$source->id.'/original.'.$ext]);
        IndexSource::schedule($source->fresh());
    }

    /** Ready-made sample asset shipped in the repo (never drawn by PHP).
     *  Binary assets are stored base64-encoded (.b64) because they are
     *  pushed through a text-only channel; decoding the ready-made file
     *  is not drawing it — no GD or image generation happens here. */
    private function asset(string $name): string
    {
        $path = database_path('seeders/assets/sewing/'.$name);
        if (is_file($path)) {
            return $path;
        }
        $encoded = $path.'.b64';
        if (! is_file($encoded)) {
            return $path;
        }
        // Unique temp file per call: a shared fixed path can be truncated
        // by a concurrent seed/test run while another copy is reading it.
        $decoded = tempnam(sys_get_temp_dir(), 'dadban-sewing-').'-'.$name;
        $binary = base64_decode((string) file_get_contents($encoded), true);
        if ($binary === false || file_put_contents($decoded, $binary) === false) {
            return $path;
        }

        return $decoded;
    }

    /** Copy ready-made image/video assets to storage; idempotent by title,
     *  so re-running after a partial seed completes it without duplicates. */
    private function ensureMediaSources(LegalSetting $bot): void
    {
        foreach ($this->imageSources() as $image) {
            if (is_file($image['file'])
                && ! LegalSource::where('bot_id', $bot->id)->where('title', $image['title'])->exists()) {
                $this->addMedia($bot, 'image', $image['title'], $image['tags'], $image['description'], $image['file'], $image['mime']);
            }
        }
        $video = $this->sampleVideo();
        $title = 'نمونه: تنظیم تسمهٔ موتور (فیلم آموزشی)';
        if ($video && ! LegalSource::where('bot_id', $bot->id)->where('title', $title)->exists()) {
            $this->addMedia($bot, 'video', $title,
                'نمونه، تسمه، موتور، تنظیم تسمه',
                'فیلم نمونهٔ تنظیم تسمه: اول برق را قطع کن. پیچ سمت راست موتور را شل کن، موتور را کمی عقب بکش تا تسمه سفت شود، پیچ را محکم کن و با دست چرخ را بچرخان تا مطمئن شوی تسمه نمی‌لغزد.',
                $video, 'video/mp4');
        }
    }

    /** Ready-made 12s sample clip shipped in the repo; null if absent. */
    private function sampleVideo(): ?string
    {
        $path = $this->asset('belt-tutorial.mp4');

        return is_file($path) ? $path : null;
    }
}
