# راهنمای چرخ خیاطی | Sewing Machine Assistant

چت‌بات فروش و خدمات پس از فروش چرخ خیاطی، با پنل مدیریت فارسی (Laravel + Filament)، ویجت چت، آموزش ویدیویی مرحله‌ای، قطعه و تصویر، و تحویل گفتگو به پشتیبان انسانی.

## دو حالت ربات
- **خدمات پس از فروش:** کاربر مشکل را می‌گوید یا عکس می‌فرستد؛ ربات آموزش مرتبط را پیدا می‌کند، حداکثر ۵ قطعهٔ شبیه را با عکس نشان می‌دهد و به ویدیوی آموزشی هدایت می‌کند.
- **فروش:** الگوریتم سؤال (کاربرد، نوع دوخت، حجم کار، ضخامت پارچه، بودجه) و پیشنهاد چرخ با لینک محصول. قیمت و موجودی از کاتالوگ خوانده می‌شود و هرگز ساخته نمی‌شود.

## سرویس‌های مدل (همه در پنل قابل انتخاب)
AvalAI، Hormouz (https://api.hormouz.net/v1)، OpenAI، سرویس سفارشی OpenAI-compatible، OpenWebUI، Dify و Ollama لوکال برای چت و امبدینگ. LightRAG هم پشتیبانی می‌شود. کلیدها فقط در `rag/.env` یا پنل رمزنگاری‌شده‌اند؛ هرگز در گیت یا چت.

## اجرا روی ویندوز
```powershell
git clone https://github.com/mehdi-gandomi/sweingmachine.git
cd sweingmachine
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --build
# همهٔ سرویس‌های اصلی با همین یک دستور بالا می‌آیند: app، queue، reverb، scheduler، vite، tinyasr، db و redis؛ نام سرویس ننویسید تا هیچ‌کدام جا نماند.
docker compose -f docker-compose.yml -f docker-compose.dev.yml ps
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan db:seed --class=SewingMachineDemoSeeder
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan legal:admin you@example.com
```
- لندینگ: http://localhost:8078/ و http://localhost:8078/sewing
- پنل: http://localhost:8078/admin
- پورت‌های هاست با استک‌های دیگر تداخل ندارند (اپ 8078، ریورب 8088، دیتابیس 5433، ردیس 6380) و در `.env` ریشه با `APP_FORWARD_PORT` و `REVERB_FORWARD_PORT` و `DB_FORWARD_PORT` و `REDIS_FORWARD_PORT` قابل تغییرند.

## ویدیو، قطعه و محصول
- هر آموزش در پنل «لینک ویدیوی آموزشی در سایت مشتری» و زمان شروع دارد؛ زمان شروع هر مرحله همان لینک را از ثانیهٔ مرتبط باز می‌کند. آپلود ویدیوی اصلی و ویدیوی هر مرحله جایگزین لینک خارجی است.
- کارت «قطعه و محصول» در منابع دانش: افزودن دستی با عکس، کد، مدل‌های سازگار، قیمت، موجودی و لینک محصول؛ یا ورود گروهی CSV/Excel با همان ستون‌ها (قالب: `docs/catalog-import-sample.csv`). ربات حداکثر ۵ کارت مرتبط را زیر پاسخ نشان می‌دهد.
- دادهٔ نمونه با برچسب «نمونه» سید می‌شود و قیمت، موجودی و لینک محصول ندارد؛ تا وقتی فروشگاه دادهٔ واقعی ندهد ربات عددی حدس نمی‌زند.
- میزبانی به سرور خاصی وابسته نیست؛ با Docker روی سرور مشتری، سرور مهدی یا ابری بالا می‌آید.

## دیپلوی روی سرور

راهنمای کامل قدم‌به‌قدم (دامنه و HTTPS، بکاپ، آپدیت و برگشت): [docs/deployment-fa.md](docs/deployment-fa.md)

عیب‌یابی خطاهای رایج (Vite، Reverb، پنل، صف، نوتیف و بقیه): [docs/troubleshooting-fa.md](docs/troubleshooting-fa.md)

## منتظر جواب مشتری
نوع فروشگاه و اتصالش (API یا خروجی Excel/CSV)، الگوریتم دقیق فروش، لینک نهایی ویدیوهای آموزشی، دادهٔ واقعی قطعه و محصول، میزبانی و دامنه.

## تغییر استایل و جاوااسکریپت (بدون بیلد مجدد ایمیج)

در حالت dev سرویس `vite` با HMR روی سورس بایندشده کار می‌کند؛ تغییر CSS/JS لحظه‌ای اعمال می‌شود. پورت Vite: 5174 (با `VITE_FORWARD_PORT` قابل تغییر).

بیلد نهایی فرانت و ساخت manifest با یک دستور از ریشهٔ پروژه:

```powershell
.\build-front.ps1
```

یا معادلش:

```powershell
docker compose -f docker-compose.yml -f docker-compose.dev.yml run --rm --no-deps vite sh docker/vite-build.sh
```
