<!-- نمای تولیدشده؛ منبع JSON است. دستی ویرایش نکنید. -->
# روزنگار و تاریخچه مهندسی

**زیرساخت 0.3 | نیازمندی 0.1 | آخرین ثبت: 2026-12-03**

این تاریخچه از بسته ۰٫۱ و گفتگوی راهبری حاضر بازسازی شده است؛ تاریخچه Git یا ساعات کار گذشته جعل نشده. رخداد تازه به events.json افزوده شود، رکورد قدیمی حفظ شود.

## EVT-001 | 2026-11-29 | تحویل پیش‌نویس تحلیل دامنه و نیازمندی‌ها
**نوع:** delivery | **فاعل:** کاربر و دستیار؛ بر اساس بسته ۰٫۱ | **وضعیت:** observed

۱۵۰ فایل، ۵۲ نیازمندی و ۱۰۴ سناریو؛ کنترل ساختاری ثبت شده؛ بدون تأیید ذی‌نفع. تاریخ از خود بسته.

**کار:** T-001 | **شواهد:** [history/v0.1-manifest.json](v0.1-manifest.json)، [05-validation/structural-check.json](../05-validation/structural-check.json)، [04-requirements/validation-report.md](../04-requirements/validation-report.md)

## EVT-002 | 2026-12-03 | پیشنهاد چرخه تکرارشونده و ممیزی پیش از طراحی
**نوع:** planning | **فاعل:** دستیار؛ پیشنهاد در گفتگو | **وضعیت:** proposed

پالایش، نمونه UX، تحلیل معماری، PoC و برش عمودی پیشنهاد شدند؛ ممیزی کامل انجام نشده. پیشنهاد انتقال VAL-12 به پذیرش محصول و تفسیر STK-012.

**کار:** T-020 | **شواهد:** [04-requirements/validation-report.md](../04-requirements/validation-report.md)، [05-validation/structural-check.json](../05-validation/structural-check.json)

## EVT-003 | 2026-12-03 | تأیید ساخت زیرساخت مستقل از عامل و نقش
**نوع:** authorization | **فاعل:** کاربر؛ تأیید صریح در گفتگو | **وضعیت:** observed

تأکید بر نقشه مطالعه دقیق، تاریخچه، راهبری پویا و انتقال به تیم انسانی/عامل. این مجوز ساخت زیرساخت است نه تصویب محصول.

**کار:** T-010 | **شواهد:** [history/decisions.md](decisions.md)

## EVT-004 | 2026-12-03 | ایجاد زیرساخت ۰٫۲
**نوع:** delivery | **فاعل:** دستیار؛ تولید نسخه زیرساخت | **وضعیت:** observed

افزودن مسیر ورود، رجیستری و نماهای راهبری، قالب‌ها، درگاه فارسی و کنترل‌ها. مصنوعات ۰٫۱ حفظ شده‌اند؛ پذیرش مستقل هنوز انجام نشده.

**کار:** T-010 | **شواهد:** [history/v0.1-manifest.json](v0.1-manifest.json)، [05-validation/foundation-check.json](../05-validation/foundation-check.json)

## EVT-005 | 2026-12-03 | تأیید آماده‌سازی مخزن GitHub
**نوع:** authorization | **فاعل:** کاربر؛ تأیید در گفتگو | **وضعیت:** observed

درخواست حفظ قابلیت‌ها و امکان Clone برای انسان و عامل؛ انتشار توسط مالک.

**کار:** T-011 | **شواهد:** [publication/README.md](../publication/README.md)

## EVT-006 | 2026-12-03 | تحویل زیرساخت GitHub-ready ۰٫۳
**نوع:** delivery | **فاعل:** دستیار آماده‌ساز | **وضعیت:** observed

ورود snapshot واقعی، قواعد و راهنمای انتشار، CI و Pages اختیاری؛ بدون push عمومی و بدون تغییر SRS.

**کار:** T-011 | **شواهد:** [history/git-history.md](git-history.md)، [publication/verification.md](../publication/verification.md)
