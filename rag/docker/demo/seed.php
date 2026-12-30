<?php

use App\Models\LegalSetting;
use Illuminate\Contracts\Console\Kernel;

require '/var/www/html/vendor/autoload.php';
$app = require '/var/www/html/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== '/tmp/preview.sqlite') {
    throw new RuntimeException('An isolated demo database is required.');
}
$bot = LegalSetting::findOrFail(1);
$bot->update([
    'name' => 'راهنمای چرخ خیاطی | نمونه',
    'enabled' => true, 'provider' => 'avalai', 'model' => 'gpt-4o-mini', 'stream' => true,
    'embedding_model' => null, 'dadras' => false,
    'instructions' => 'فقط بر اساس منابع چرخ خیاطی پاسخ بده. برای موارد نامشخص حدس نزن و به پشتیبان انسانی ارجاع بده.',
    'welcome' => 'سلام! این نسخهٔ آزمایشی راهنمای چرخ خیاطی است. دربارهٔ عیب‌یابی یا خرید چرخ خیاطی بپرسید. اطلاعات شخصی نفرستید.',
]);
foreach (require __DIR__.'/samples.php' as $title => $body) {
    $bot->sources()->updateOrCreate(['title' => $title], ['body' => $body, 'url' => '', 'active' => true]);
}
