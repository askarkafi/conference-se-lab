# تاریخچه Git و منشأ نسخه‌ها

دو ZIP واقعی تحویل‌شده (۰٫۱ و ۰٫۲) به ترتیب وارد Git شده‌اند. کامیت‌های import در زمان آماده‌سازی نسخه ۰٫۳ ساخته شده‌اند و **کامیت‌های واقعی تاریخی ۲۹ نوامبر نیستند**. تاریخ رخدادهای قبلی فقط در رجیستری `history/events.json` با منشأ ثبت می‌شود. هیچ نام همکلاسی، استاد یا کاربر به عنوان نویسنده کامیت جعل نشده است؛ شناسه محلی «Repository preparation» و دامنه example.invalid برای import و آماده‌سازی به کار رفته، و باید برای کارهای آتی هویت واقعی تنظیم شود.

| Tag | معنا |
| --- | --- |
| v0.1.0-requirements-draft | snapshot واقعی بسته ۰٫۱؛ پیش‌نویس DA/RE |
| v0.2.0-engineering-foundation | snapshot واقعی بسته ۰٫۲؛ راهبری و درگاه |
| v0.3.0-github-ready | آماده‌سازی Git و انتشار؛ نه نسخه محصول یا SRS جدید |

`git log --oneline --decorate --graph --all`، `git show v0.1.0-requirements-draft:README.md`، `git diff v0.1.0-requirements-draft v0.2.0-engineering-foundation --stat` و `git diff v0.2.0-engineering-foundation v0.3.0-github-ready --stat` مسیر بررسی‌اند. Tag را پس از انتشار تغییر ندهید؛ هر اصلاح انتشار tag جدید. تاریخچه رویداد و دلیل تصمیم‌ها کنار Git نگهداری می‌شود، زیرا diff توضیح معنایی کامل نیست.
