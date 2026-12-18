# طراحی برش تصمیم علمی T-063

مبنا `ef05af4`، G3 و SAD مصوب، FR-DEC-001..003، BR-013..015 و BR-026، Q-003. تهیه‌کننده Codex، بازبین مالک و بازبین مستقل. T-062 با تأیید مالک ادغام شده است. محدوده فایل‌ها Decision، Notification، قراردادهای Submission/Review/Conference/Identity، رابط و آزمون مرتبط و همین اسناد است. G4 باز است.

```mermaid
erDiagram
    PAPER ||--o| SCIENTIFIC_DECISION : internal
    SCIENTIFIC_DECISION ||--o{ DECISION_PUBLICATION : versions
    DECISION_PUBLICATION ||--|| NOTIFICATION_INTENT : unique
    PAPER ||--o{ FINAL_VERSION : accepted
    PAPER ||--o{ WITHDRAWAL_REQUEST : referred
```

Decision مالک تصمیم داخلی و نسخه‌های منتشرشده است، Submission مالک وضعیت و فایل‌های اثر، Review مالک داوری و اعتبار، Notification مالک قصد اعلان و وضعیت تلاش. Conference حداقل داوری را در سیاست نسخه‌دار نگه می‌دارد. همه عملیات تصمیم با قفل مشترک کنفرانس و اثر و کنترل نقش علمی در تراکنش اجرا می‌شوند. تصمیم داخلی به `decision_pending` منتقل می‌شود و نمای نویسنده وضعیت `under_review` را نشان می‌دهد. انتشار با بررسی مجدد شمار معتبر انجام می‌شود. در افت شمار، نسخه داخلی حفظ و انتشار رد می‌شود. اصلاح منتشرشده نسخه تازه با دلیل و اعلان یکتا دارد و تصمیم سابق حفظ می‌شود. برای اثر دارای نسخه نهایی یا آرشیوشده، اصلاح مستقیم مسدود و رسیدگی مستند لازم است.

```mermaid
sequenceDiagram
    participant C as دبیر
    participant D as Decision
    participant R as Review
    participant S as Submission
    participant N as Notification
    C->>D: ثبت تصمیم داخلی
    D->>R: شمار معتبر زیر قفل
    D->>S: وضعیت در انتظار انتشار
    C->>D: انتشار
    D->>R: بازشماری با سیاست جاری
    alt حداقل برقرار
      D->>S: وضعیت نتیجه منتشرشده
      D->>N: قصد اعلان یکتا و کار صف پایگاهی
    else افت اعتبار
      D-->>C: توقف، حفظ تصمیم داخلی
    end
```

نسخه نهایی در جدول و فایل خصوصی مستقل از نسخه ناشناس داوری ثبت می‌شود. انصراف بعد از تصمیم به درخواست رسیدگی ثبت می‌شود و وضعیت نتیجه را تغییر نمی‌دهد. نظرهای داوری برای دبیر مجاز از قرارداد Review بدون هویت غیرضروری عرضه می‌شوند؛ پاسخ اختیاری نویسنده به نظرهای منتشرشده در پنجره فعال پیگیری می‌شود. داده مصنوعی و رابط رواق، فارسی و انگلیسی.

[مشخصات اجرایی](../../10-specifications/decision/management.md) · [معماری](../../08-architecture/sad.md)
