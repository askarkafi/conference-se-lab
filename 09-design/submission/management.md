# طراحی برش ارسال مقاله | T-061

مبنا `d3eedb3` و G3 مصوب است. مسیر نیازمندی FR-SUB-001 تا FR-SUB-005، FR-CON-003، NFR-SEC-003 و قواعد BR-003 تا BR-006، BR-010، BR-014 و BR-026 است. بازبین مالک محصول است. مسیرهای عملیاتی و آزمون‌ها در [قرارداد اجرایی](../../10-specifications/submission/management.md) ثبت می‌شوند.

```mermaid
erDiagram
    CONFERENCES ||--o{ PAPERS : owns
    CONFERENCE_TRACKS ||--o{ PAPERS : scopes
    USERS ||--o{ PAPERS : corresponds
    PAPERS ||--|{ PAPER_AUTHORS : lists
    PAPERS ||--|{ PAPER_VERSIONS : versions
    CONFERENCE_POLICY_VERSIONS ||--o{ PAPER_VERSIONS : governs
    PAPERS ||--o{ PAPER_SCREENINGS : screens
    PAPER_VERSIONS ||--o{ PAPER_SCREENINGS : reviewed
```

```mermaid
classDiagram
    PaperController --> PaperWorkflow
    PaperWorkflow --> SubmissionConference
    PaperWorkflow --> ScientificAccess
    PaperWorkflow --> PrivatePdf
    PaperWorkflow --> Paper
    Paper "1" --> "*" PaperVersion
```

```mermaid
sequenceDiagram
    actor Author as نویسنده مسئول
    participant Submission as Submission
    participant Identity as Identity
    participant Conference as Conference
    participant Storage as Private PDF
    Author->>Submission: فرم، PDF و کلید تکرار
    Submission->>Submission: بررسی حجم، نوع محتوا و نشانه‌های هویت
    Submission->>Identity: قفل حساب فعال
    Submission->>Conference: قفل کنفرانس و خواندن بازه و محور منتشرشده
    Submission->>Storage: ذخیره با نام تولیدشده
    Submission->>Submission: ثبت اتمی اثر و نویسندگان و نسخه اعمال‌شده
    Submission-->>Author: نمایش شناسه اثر
```

```mermaid
stateDiagram-v2
    [*] --> Submitted: ثبت کامل در بازه
    Submitted --> Screened: عبور مجاز نسخه جاری
    Submitted --> DeskRejected: رد اولیه با دلیل
    Submitted --> Withdrawn: انصراف نویسنده مسئول
    Screened --> Submitted: ثبت نسخهٔ اصلاحی در بازهٔ مجاز
    Screened --> Withdrawn: انصراف نویسنده مسئول
    note right of Screened
        صلاحیت تخصیص به نسخه غربال‌شده وابسته است.
        داوری و پذیرش در برش‌های بعدی فعال می‌شوند.
    end note
```

پیش‌نویس فرم در مرورگر است. وضعیت علمی از ثبت موفق شروع می‌شود. تاریخچه PDF تغییرناپذیر است. عنوان و چکیده هر نسخه نیز حفظ می‌شوند. نویسنده مسئول همان حساب فعال ثبت‌کننده و نخستین نویسنده است. نام هم‌نویسندگان مجوز خواندن یا تغییر ایجاد نمی‌کند.

Identity مالک نقش علمی کنفرانس یا محور است. عضویت برگزارکننده به‌خودی‌خود مجوز غربال ایجاد نمی‌کند. Conference شناسه محورهای منتشرشده و شناسهٔ سیاست اعمال‌شده را می‌دهد. Submission مالک نسخه‌ها، غربال و سابقه دسترسی استثنایی به فایل مشکوک است. صفحهٔ عادی فهرست نویسندگان را نمایش نمی‌دهد. دبیر مجاز همان کنفرانس یا محور، PDF بدون علامت نسخهٔ جاری را به شکل پیوست خصوصی دریافت می‌کند. کنترل نقش، وضعیت مقاله، نسخه و علامت فایل برای هر درخواست تکرار می‌شود. در مورد علامت یا گزارش هویت، مسیر استثنایی به دبیر علمی همان کنفرانس و ثبت دلیل محدود است. عبور نسخه علامت‌خورده تا ارسال نسخهٔ اصلاح‌شده و تأیید انسانی همان نسخه مسدود است. بررسی ماشینی نشانه‌های شناخته‌شده را پیدا می‌کند و پوشش متن، تصویر یا فراداده فشرده به بررسی انسانی وابسته است.

ثبت نسخه تازه روی مقالهٔ غربال‌شده، وضعیت را در همان تراکنش به «در انتظار غربال» برمی‌گرداند. نتیجه و فایل نسخهٔ قبلی در تاریخچه می‌مانند. دبیر می‌تواند فقط نسخهٔ جاری را دوباره تأیید کند یا با دلیل رد کند. قاعدهٔ تطبیق نسخهٔ جاری و نتیجهٔ غربال در قرارداد صلاحیت تخصیص اجرا می‌شود.

در این برش تخصیص فعال وجود ندارد. هماهنگی لغو تخصیص با انصراف هنگام ساخت Review در T-062 لازم است. مسیر نسخه نهایی پس از پذیرش منتشرشده به Decision متصل خواهد شد. [الگوی امنیت بارگذاری OWASP](https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html)
