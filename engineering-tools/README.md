# ابزارهای مهندسی؛ نه کد محصول

**نسخه:** 0.3 | Python 3.10+ | مسیر اجرا از ریشه مخزن

## راه‌اندازی
در محیط Python مستقل (ترجیحاً venv)، وابستگی‌های کنترل و تولید نما را نصب کنید:

```powershell
python -m venv .venv
# Windows: .venv\Scripts\Activate.ps1
# Linux/macOS: source .venv/bin/activate
python -m pip install -r engineering-tools/requirements.txt
```

برای خواندن HTML/Word/PDF نیازی به Python نیست. نصب بسته‌ها در محیط جدید ممکن است اینترنت یا cache محلی بخواهد. هیچ‌یک از اسکریپت‌های این تحویل شبکه، پرداخت یا کد محصول اجرا نمی‌کند.

## گردش کار بعد از تغییر

```text
python engineering-tools/build_views.py
python engineering-tools/validate.py
python engineering-tools/build_views.py --check
python engineering-tools/validate_requirements.py
python -m unittest discover -s engineering-tools -p 'test_*.py'
```

| ابزار | کارکرد |
| --- | --- |
| build_views.py | تولید تکرارپذیر وضعیت، نقشه‌ها، مسیر نقش، backlog، گیت، تاریخچه، ریسک و درگاه آفلاین. --check اختلاف نما را گزارش می‌کند. |
| validate.py | بررسی رجیستری‌ها، وابستگی بدون چرخه، مسیر اسناد، شرایط تغییر وضعیت، پیوند HTML؛ --baseline حفظ بیت‌به‌بیت نسخه ۰٫۱ را در این تحویل کنترل می‌کند. |
| validate_requirements.py | کنترل شناسه‌ها و ردیابی DA/RE با درنظرگرفتن وضعیت‌های آینده؛ کنترل ساختاری نه معنایی. |
| test_foundation.py | آزمون منفی خود ابزار، از جمله وابستگی نامعتبر، چرخه، تصویب بدون شاهد. |
| 05-validation/check_links.py | کنترل اصلی ۰٫۱؛ فرض می‌کند همه نیازمندی proposed و آزمون‌ها اجرا نشده‌اند. برای نسخه تکامل‌یافته استفاده نشود. |

## به‌روزرسانی داده‌ها
`management/project.json`، `management/issues.json`، `onboarding/roles.json` و `history/events.json` را به‌عنوان منبع اصلی تغییر دهید. تاریخ به‌روزرسانی metadata را اصلاح کنید. پس از بازتولید، تغییر نماها را با diff مرور کنید. در تغییر نام/حذف سند، پیوندهای مرجع را به‌روز کنید؛ اگر یک صفحه تولیدشده قدیمی گزارش شد، پس از بررسی آن را حذف کنید. `--baseline` فقط آزمون حفظ نسخه اولیه در تحویل ۰٫۲ است؛ در تغییر مجاز DA/RE طبیعی است اختلاف بدهد. manifest قبلی را بازنویسی نکنید.

## حد و مرز کنترل‌ها
کنترل‌ها جایگزین بازبینی معنایی، مصاحبه، تأیید انسانی، تست محصول و اجرای واقعی روی عامل‌های گوناگون نیستند. گزارش ساختاری باید با تاریخ و نسخه ثبت شود. هیچ ارزیابی امنیت یا برتری مدل AI از این اسکریپت‌ها استنتاج نشود. فایل CI پیشنهادی GitHub Actions فقط پس از ایجاد مخزن و تنظیمات محیط عمل خواهد کرد؛ در این تحویل روی سرویس خارجی اجرا نشده.

## انتشار درگاه از Git
`python engineering-tools/stage_pages.py --output ../conference-site` یک snapshot از HEAD را در پوشه جدید خارج از مخزن می‌سازد. تنظیمات خصوصی، `.git` و adapter/CI کپی نمی‌شوند؛ از [راهنمای انتشار](../publication/github-setup.md) استفاده کنید. تغییرات commit نشده در سایت وارد نمی‌شوند.
