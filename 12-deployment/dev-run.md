# اجرای محلی محصول | T-051

**محیط** Windows با PHP 8.4 و افزونه‌های PDO MySQL، DOM، XML و mbstring، Composer 2، Node 24 و MariaDB 10.11. Composer و npm از lockfileهای `src` نصب می‌کنند. Docker برای اجرای محلی لازم نیست. [راهنمای Laravel 13](https://laravel.com/docs/13.x/installation)

## راه‌اندازی از Clone

در MariaDB محلی، پایگاه‌های مستقل `conferencese_dev` و `conferencese_test` با `utf8mb4` بسازید. برای هر پایگاه، کاربر loopback و رمز مجزا تعریف کنید و دسترسی را به همان پایگاه محدود کنید. میزبان و پورت واقعی نصب محلی را در فایل‌های محیطی وارد کنید.

```sql
CREATE DATABASE conferencese_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE conferencese_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

از ریشه مخزن در PowerShell اجرا کنید:

```powershell
Set-Location src
composer install --prefer-dist
npm.cmd ci --ignore-scripts
npm.cmd run build
Copy-Item .env.example .env
# Configure the development database and its account in .env.
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8051
```

اگر `.env` و کلید از اجرای قبلی وجود دارند، همان‌ها را نگه دارید. برای بازبینی در مرورگر به [ورود فارسی](http://127.0.0.1:8051/fa/login) یا [ورود انگلیسی](http://127.0.0.1:8051/en/login) بروید. این نشانی فقط روی رایانه‌ای باز می‌شود که برنامه آنجا اجراست. دارایی‌های CSS/JS را پس از تغییر رابط با `npm.cmd run build` بازتولید کنید.

## تنظیم پالت رواق

پیش‌فرض محصول `APP_PALETTE=navy-gold` است. در صورت نیاز همین مقدار را در `.env` به `university-blue`، `charcoal-silver`، `burgundy-cream` یا `forest` تغییر دهید. اگر پیکربندی cache شده باشد، `php artisan config:clear` را اجرا کنید. هر پنج پالت در همان خروجی CSS موجودند و تغییر شناسه به build مجدد نیاز ندارد. [قرارداد تم](../09-design/appearance/theme-design.md)

| حساب آزمایشی | نتیجه مورد انتظار |
| --- | --- |
| `organizer.a@example.test` | سازمان آفتاب و پیش‌نویس «همایش ملی مهندسی نرم‌افزار» |
| `organizer.b@example.test` | سازمان Mehr و پیش‌نویس «Research Systems Forum» |
| `member@example.test` | ورود و محیط کار بدون دسترسی برگزارکننده |

رمز هر سه حساب ساختگی `LocalDemo!051` است. Seed فقط برای محیط local/testing و پایگاه نام‌گذاری‌شده اجرا می‌شود. در محیط بهره‌برداری ریشه وب `src/public`، HTTPS، کوکی نشست امن و پیکربندی و کلید مستقل لازم‌اند. فایل‌های `.env`، `.env.testing` و داده‌های محلی در Git وارد نمی‌شوند.

## آزمون

برای اجرای PHPUnit، `.env.example` را به `.env.testing` کپی کنید، `APP_ENV=testing` و `DB_DATABASE=conferencese_test` و حساب همان پایگاه را تنظیم کنید. آزمون قبل از اجرای مهاجرت پاک، نوع موتور، loopback و نام پایگاه را بررسی می‌کند.

```powershell
php artisan key:generate --env=testing
composer test
```

Workflow `product-check.yml` همان نصب، ساخت دارایی و آزمون را روی محیط CI با MariaDB 10.11 اجرا می‌کند. [سناریوهای G3 و محدوده T-060](../10-specifications/conference/create-conference.md)

## شاهد اجرای T-051

در Windows، PHP 8.4.24، Laravel 13.46.0 و MariaDB 10.11.18، migration و seed از پایگاه توسعه خالی و build دارایی‌های Vite موفق بودند. PHPUnit روی پایگاه آزمون واقعی ۹ آزمون و ۵۴ assertion را موفق اجرا کرد. دامنه آزمون شامل حساب فعال و غیرفعال، ورود و خروج، جداسازی، لغو اختیار، قید یکتایی و جهت وابستگی importهای ماژول‌ها بود. درخواست واقعی HTTP در هر دو زبان، رد ارسال بدون CSRF، نمایش پیش‌نویس خود، رد شناسه سازمان دیگر و رد مسیر `/.env` را بررسی کرد. Edge در عرض‌های ۱۴۴۰ و ۳۹۰ از ورود تا نمایش جزئیات و جهت‌های RTL و LTR بررسی شد.

تفاوت کاربردی الگوهای T-041 در این برش دیده می‌شود. کلید یکتا حتی با دو مسیر تولید رکورد از پایگاه محافظت می‌کند. ثبت در این مرحله فقط از seed انجام می‌شود و آزمون یکتایی تنها رفتار قید را بررسی کرده است. آزمون تکرار درخواست HTTP، تراکنش ایجاد، انتشار فراخوان و سناریوهای کامل پذیرش ایجاد در T-060 اجرا می‌شوند. استقرار مقصد و آزمون‌های جامع امنیت و کاربردپذیری در گیت‌های مربوط پیگیری می‌شوند.

پس از اعمال رواق، build Vite و ۱۱ آزمون PHPUnit با ۱۰۱ وارسی روی MariaDB محلی موفق شدند. Edge روی برنامه واقعی ۶۰ ترکیب صفحه، پالت، زبان و اندازهٔ صفحه، و ۱۰ حالت ورود در عرض ۳۲۰ پیکسل را بررسی کرد. بارگیری محلی فونت‌ها، خطای ورود، نمایش و پنهان‌کردن رمز، ورود و خروج و حفظ مقصد هنگام تغییر زبان نیز بررسی شدند. تغییر تنظیم متمرکز و مسیر جایگزین برای نام نامعتبر در آزمون Laravel کنترل می‌شوند.
