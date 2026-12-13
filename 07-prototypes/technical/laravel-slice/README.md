# برش اجرایی T-041

این برنامه آزمایشی یک تصمیم داخلی را با حداقل دو داوری معتبر منتشر و اعلان آن را در یک مقصد محلی ثبت می‌کند. دو کنفرانس و حساب‌های ساختگی برای مشاهده جداسازی داده دارند. حداقل داوری و رفتار تصمیم بخشی از آزمایش‌اند و تصویب سیاست محصول باید در مسیر خودش ثبت شود. فایل بارگذاری‌شده عیناً تحویل می‌شود. در این آزمایش فقط از PDF از پیش ناشناس استفاده کنید، چون نام و فراداده داخل PDF بررسی نمی‌شود.

## راه‌اندازی ویندوز از clone پاک

از ریشه مخزن وارد `07-prototypes/technical/laravel-slice` شوید. ابتدا نسخه ابزارها و افزونه‌ها را بررسی کنید. PHP 8.4، Composer 2، Node سازگار با Vite 8، npm و MariaDB 10.11 لازم‌اند. برای آزمون خودکار و ساخت ZIP، Python 3.11 یا جدیدتر و کارخواه خط فرمان MariaDB هم لازم‌اند. محیط می‌تواند با ابزارهای موجود ویندوز کار کند.

```powershell
Get-Command php,composer,node,npm.cmd,python
php -v
php -m
composer --version
node --version
npm.cmd --version
composer install --no-dev --prefer-dist --optimize-autoloader
npm.cmd ci
npm.cmd run build
Copy-Item .env.example .env
$runtime = @('storage/app/private','storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs')
$runtime | ForEach-Object { New-Item -ItemType Directory -Force $_ | Out-Null }
php -r "echo 'base64:', base64_encode(random_bytes(32)), PHP_EOL;"
```

خروجی آخر را به‌عنوان `APP_KEY` در فایل محلی `.env` قرار دهید. با ابزار مدیریت MariaDB یک پایگاه تازه و یک کاربر محدود به همان پایگاه بسازید و مقادیر `DB_*` را در فایل محلی وارد کنید. سپس مهاجرت را اجرا کنید. برای بارگذاری PDF حداکثر ۲۰ MiB، تنظیمات نمونه زیر در اجرای محلی اندازه سربار درخواست را هم پوشش می‌دهند.

```powershell
php artisan migrate
php -d upload_max_filesize=22M -d post_max_size=24M -S 127.0.0.1:8000 -t public
```

برای مشاهده نمونه به رکوردهای ساختگی نیاز دارید. در PowerShell یک گذرواژه تصادفی آزمایشی و فایل SQL محلی بسازید. این فایل را فقط در پایگاه خالی‌ای که مهاجرت روی آن اجرا شده وارد کنید. حساب‌های ساختگی گذرواژه مشترک دارند. آن را برای بازبینی از مسیر خصوصی بفرستید و پس از آزمایش حساب‌ها را برچینید.

```powershell
$demoPassword = php -r "echo bin2hex(random_bytes(18));"
$demoPassword | php tools/demo-sql.php | Set-Content -Encoding ascii demo.sql
```

با `author-a@example.test` یک PDF ناشناس در پرونده ۱۰۰ ثبت کنید. با `reviewer-a@example.test` همان فایل را ببینید. `reviewer-b@example.test` فقط به کنفرانس دوم دسترسی دارد. با `chair-a@example.test` در پرونده ۱۰۱ ابتدا اعتبار یکی از دو داوری را لغو کنید و توقف انتشار را ببینید. در پرونده ۱۰۰ تصمیم را منتشر کنید و با حساب نویسنده وضعیت نتیجه را ببینید. فرمان زیر اعلان را در `captured_deliveries` ثبت می‌کند.

```powershell
php artisan queue:work database --queue=notifications --stop-when-empty --timeout=0
```

## آزمون قابل تکرار و ساخت بسته

مانند توسعه، پیش‌نیازها را نصب و فایل‌های رابط را build کنید. برای آزمون یک نمونه MariaDB مستقل با اتصال TCP روی `127.0.0.1` و پورت اختصاصی فراهم کنید. دو پایگاه خالی `t041_slice_test` و `t041_slice_import` بسازید و به کاربر آزمایش فقط در همین دو پایگاه دسترسی بدهید. یک فایل JSON خارج از Git، با فیلدهای `host`، `port`، `user` و `password` برای ابزار آماده کنید. خروجی را خارج از فایل‌های قابل ثبت در Git قرار دهید. هر اجرا به دو پایگاه خالی و یک پوشه خروجی تازه نیاز دارد.

```powershell
python tests/run.py --php php --mariadb mariadb --db-config C:/lab-private/local-db.json --output C:/lab-private/t041-run
```

آزمون با ورود واقعی جلسه در HTTP و کارخواه MariaDB کار می‌کند. در ZIP از طرح پایگاه قبل از ورود داده نمونه استفاده می‌شود. ابزار بسته را در پوشه دیگر باز و SQL آن را در پایگاه دوم وارد می‌کند، با Migrationها و وضعیت نصب تطبیق می‌دهد و ورود و فایل‌های ساخته‌شده رابط را دوباره بررسی می‌کند. گزارش آزمون ظهور هر خط `PASS` را به بررسی همان سناریو مشروط می‌کند.

## نصب اولیه در cPanel بدون SSH

1. در cPanel یک زیردامنه آزمایشی، یک پوشه مستقل مانند `/home/ACCOUNT/conference-t041` و یک پایگاه و کاربر تازه با Database Wizard بسازید. کاربر فقط روی همان پایگاه مجوز داشته باشد. ریشه وب زیردامنه را **دقیقاً** `/home/ACCOUNT/conference-t041/public` تنظیم کنید. اگر میزبان تعیین این ریشه را خارج از ریشه‌های وب موجود محدود کرده است، ادامه نصب به تنظیم ارائه‌دهنده میزبانی وابسته است. [راهنمای Domains](https://docs.cpanel.net/cpanel/domains/domains/) و [راهنمای Database Wizard](https://docs.cpanel.net/cpanel/databases/database-wizard/)
2. بسته را در پوشه مستقل باز کنید و ZIP را بیرون ریشه وب نگه دارید. در File Manager نمایش فایل‌های مخفی را روشن کنید و وجود `public/.htaccess` را بررسی کنید. PHP وب همان زیردامنه را روی 8.4 تنظیم کنید و HTTPS را برای همان زیردامنه تأیید کنید. افزونه‌های [موردنیاز Laravel](https://laravel.com/docs/13.x/deployment#server-requirements)، به‌ویژه `pdo_mysql` و `fileinfo`، لازم‌اند. کاربر PHP باید روی `storage` و `bootstrap/cache` دسترسی نوشتن داشته باشد. حد بارگذاری زیردامنه را حداقل `upload_max_filesize=22M` و `post_max_size=24M` بگذارید و محدودیت اضافی PHP یا پراکسی را برای فایل ۲۰ MiB بررسی کنید. [راهنمای PHP در cPanel](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/)
3. فایل `.env.example` را در پوشه برنامه به `.env` کپی کنید. `APP_ENV=production`، `APP_DEBUG=false`، `APP_URL=https://SUBDOMAIN` و `SESSION_SECURE_COOKIE=true` را اعمال کنید. یک `APP_KEY` تازه با فرمان PHP محلی تولید کنید و نام کامل پایگاه و کاربر (با پیشوند واقعی cPanel)، `DB_HOST`، `DB_PORT` و گذرواژه ویژه آزمایش را فقط در همین فایل تنظیم کنید. مقدار درگاه را از ارائه‌دهنده بگیرید. اگر PHP با کاربر مالک اجرا می‌شود، سطح دسترسی `.env` را `0600` بگذارید. دسترسی نوشتن به کاربرهای دیگر روی مسیرهای برنامه و فایل‌های خصوصی مجاز نباشد. در هاستی با کاربر سیستم مشترک، پوشه جدا معادل ایزوله‌سازی سطح کاربر سیستم نیست. از داده ساختگی استفاده کنید.
4. در phpMyAdmin دقیقاً پایگاه خالی آزمایش را انتخاب و `deployment/install.sql` را یک بار وارد کنید. SQL شامل DDL و سابقه دو Migration در جدول `migrations` است. در صورت خطای میانه نصب، DDL می‌تواند بخشی از جدول‌ها را باقی بگذارد. برای سنجش دوباره از یک پایگاه آزمایشی تازه استفاده کنید. در صورت نیاز گزینه آزمایشی `demo.sql` را جداگانه وارد کنید. `deployment/synthetic-example.pdf` برای آزمایش بارگذاری است. قرارداد ساختار بعدی با فایل‌های نسخه‌بندی‌شده `database/migrations/` نگهداری می‌شود. [راهنمای Import در phpMyAdmin](https://docs.phpmyadmin.net/en/latest/import_export.html#import)
5. زیردامنه را باز کنید و ورود، مشاهده نتیجه و امکان دریافت PDF برای نقش مجاز را بسنجید. مسیرهای `/.env`، `/composer.lock`، `/deployment/install.sql` و مسیر مستقیم فایل خصوصی باید از HTTP بیرون دسترس باشند. پس از انتشار آزمایشی، یک رکورد در `notices` و یک رکورد در `jobs` انتظار می‌رود. برای بررسی CLI ابتدا در Cron Jobs مسیر مطلق PHP 8.4 مختص میزبان را با `-v` و خروجی لاگ در پوشه مستقل احراز کنید. Cron به ورود SSH وابسته نیست و به مسیر PHP CLI قابل اجرا نیاز دارد.

```cron
* * * * * /ABSOLUTE/PHP84/CLI /home/ACCOUNT/conference-t041/artisan schedule:run >> /home/ACCOUNT/conference-t041/storage/logs/cron-lab.log 2>&1
```

پس از اجرای دوره‌ای، `jobs` باید تخلیه و یک ثبت در `captured_deliveries` دیده شود. در صورت نامشخص‌بودن PHP CLI یا سیاست زمان‌بندی میزبان، آزمایش صف روی هاست باز می‌ماند. نسخه وب ابزار اجرای صف ارائه نمی‌کند. [راهنمای Cron Jobs در cPanel](https://docs.cpanel.net/cpanel/advanced/cron-jobs/) و [زمان‌بندی Laravel](https://laravel.com/docs/13.x/scheduling)

## طرح داده و دلیل انتخاب

| رابطه | کاربرد در آزمایش |
|---|---|
| `users`، `conferences`، `memberships` | نقش هر کاربر در محدوده یک کنفرانس |
| `submissions`، `reviews`، `decisions` | قطعه علمی با کلید خارجی مرکب حوزه و شناسه اثر و یکتایی داوری و تصمیم |
| `audit_events`، `notices`، `jobs` | ثبت اثر تصمیم، اعلان یکتا و کار صف در همان تراکنش و همان اتصال پایگاه |
| `captured_deliveries`، `failed_jobs` | یک ثبت محلی به‌ازای اعلان و محل ثبت شکست نهایی صف |

قفل سطر اثر نقطه مشترک انتشار و لغو اعتبار است. بررسی پس از گرفتن قفل انجام می‌شود تا نتیجه وضعیت همان لحظه را ببیند. درج اعلان، کار صف و رخداد ممیزی همراه تغییر وضعیت commit می‌شوند. اگر بعداً صف به سرویس جدا منتقل شود، تضمین تراکنش مشترک از بین می‌رود و ثبت تحویل‌دادنی در پایگاه و ارسال قابل‌تکرار از آن (Transactional Outbox) باید بررسی شود. مقصد فعلی فقط دریافت محلی را اثبات می‌کند. یکتایی تحویل به سرویس واقعی، ظرفیت هاست و مسیر ارتقای نصب در این آزمایش شواهد جدا می‌خواهند. [مستند صف Laravel](https://laravel.com/docs/13.x/queues)
