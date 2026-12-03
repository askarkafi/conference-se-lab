# رجیستری مرجع حقیقت و سیاست همگام‌سازی | GOV-02

**نسخه زیرساخت:** 0.3 | **تاریخ تدوین:** 2026-12-03

مبنای این نسخه: فایل‌های محتوایی ۰٫۱ دست‌نخورده‌اند. تغییرات بعدی باید با مالک قلم هماهنگ شود و نماهای خواندنی در انتشار بعد بازتولید یا صریحاً آرشیوی بمانند.

| قلم | مرجع اصلی | نمای مشتق/سابقه |
| --- | --- | --- |
| شواهد محصول | [evidence.csv](../03-domain/evidence.csv)، پروفایل‌ها برای شرح | feature-comparison.csv و HTML |
| قابلیت‌ها | [feature-catalog.yaml](../03-domain/feature-catalog.yaml) | MD/CSV |
| قواعد | [business-rules.yaml](../03-domain/business-rules.yaml) | MD |
| واژه‌ها و مدل | [domain-glossary.md](../03-domain/domain-glossary.md)، domain-model.mmd | شرح و SVG |
| نیاز ذی‌نفع | [stakeholder-requirements.yaml](../04-requirements/stakeholder-requirements.yaml) | MD |
| نیازمندی | [requirements.yaml](../04-requirements/requirements.yaml) | SRS و مجلد خواندنی |
| سناریوی پذیرش | [acceptance-criteria.yaml](../04-requirements/acceptance-criteria.yaml) | MD |
| ردیابی | [traceability.csv](../04-requirements/traceability.csv) | traceability.md |
| تصمیم محصول/پرسش | [decisions.md](decisions.md) (DEC/Q)، رکورد تصمیم جدید در history/decisions.md | management/issues.json برای پیگیری وضعیت |
| محدوده | [vision-and-scope.md](../04-requirements/vision-and-scope.md) | خلاصه وضعیت |
| مراحل و کارها | [project.json](../management/project.json) | ROADMAP، LEARNING-ROADMAP، PROJECT-STATUS، backlog، gates و درگاه |
| مسیر نقش | [roles.json](../onboarding/roles.json) | نقش‌ها و صفحات نقش‌محور |
| تاریخچه | [events.json](../history/events.json) | journal.md و درگاه |
| یافته و ریسک | [issues.json](../management/issues.json) | issues.md |
| تاریخچه تصمیم جدید | [decisions.md](../history/decisions.md) | ارجاع در رخداد/CR |
| معماری/طراحی/آزمون | آینده؛ رجیستری هنگام ایجاد به‌روز شود | هیچ مصنوع تکمیل‌شده موجود نیست |

## مرجع Git و همکاری عمومی
Git مرجع نسخه فایل‌ها و diff است؛ `history/events.json` مرجع رخدادهای مهندسی و `management/project.json` مرجع وضعیت وظیفه. GitHub Issues/Projects مکمل و نمای همکاری هستند، نه مرجع دوم. نسخه‌های ۰٫۱/۰٫۲ از ZIPهای واقعی بازسازی و با tag نگهداری می‌شوند؛ [منشأ تاریخچه](../history/git-history.md).

## قاعده تغییر
شناسه پایدار، معنای یکتا و ارجاع از طریق مسیر نسبی؛ فایل‌ها را بی‌دلیل جابه‌جا نکنید. اگر داده مشتق تغییر می‌کند، ابتدا منبع را اصلاح کنید و نما را بازتولید کنید. برای DA/RE نسخه ۰٫۱ هنوز مولد کامل Word/PDF/MD وجود ندارد؛ در تغییر این مصنوعات همگام‌سازی دستی با کنترل diff و بازبین لازم است، و 06-reading به‌عنوان snapshot ۰٫۱ ثابت می‌ماند. مولد جدید فقط نماهای راهبری و درگاه را تولید می‌کند. مسیرهای مرجع باید به‌روزرسانی شوند اگر مدل داده تغییر کند.

## شناسه و فرمت
UTF-8، تاریخ میلادی ISO، شناسه ASCII. شناسه‌های موجود FEAT/BR/STK/FR/NFR/AC/UC/DEC/Q/VAL محفوظ. شناسه‌های تازه T (وظیفه)، P (مرحله)، G (گیت)، EVT (رخداد)، CR (تغییر)، ADR (تصمیم معماری)، RISK (ریسک)، PO (نمونه)، TC (آزمون) و EXP (آزمایش) از رجیستری تخصیص یابند. حذف شناسه یا تغییر معنا فقط با رکورد جایگزینی؛ شمارنده جدید پس از بررسی عدم تکرار.
