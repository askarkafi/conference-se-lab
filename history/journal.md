<!-- نمای تولیدشده؛ منبع JSON است. دستی ویرایش نکنید. -->
# روزنگار و تاریخچه مهندسی

**زیرساخت 0.3 | نیازمندی 0.2-rc1 | آخرین ثبت: 2026-12-28**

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

## EVT-007 | 2026-12-10 | واگذاری ممیزی T-020 به Codex
**نوع:** authorization | **فاعل:** کاربر | **وضعیت:** observed

کاربر ممیزی T-020 و نصب وابستگی محلی را واگذار کرد و تعیین بازبین مستقل را بر عهده گرفت. مبنای کار af78bf603b8e2f1c12ed6afe9f93d57facaca4e8 است.

**کار:** T-020 | **شواهد:** [04-requirements/audit-report.md](../04-requirements/audit-report.md)

## EVT-008 | 2026-12-10 | تحویل ممیزی محتوایی برای بازبینی مستقل
**نوع:** delivery | **فاعل:** Codex در نقش تحلیلگر | **وضعیت:** observed

۵۲ نیازمندی، ۲۸ قاعده و ۱۰۴ سناریو بررسی و ۱۷ یافته تازه ثبت شد. پیشنهادهای VAL-12 و STK-012 و کنترل‌های محلی در تحویل مستند شده‌اند. وظیفه در بازبینی است و تعیین بازبین با کاربر است.

**کار:** T-020 | **شواهد:** [04-requirements/audit-report.md](../04-requirements/audit-report.md)، [management/issues.json](../management/issues.json)، [history/handovers/HO-003-T-020.md](handovers/HO-003-T-020.md)

## EVT-009 | 2026-12-10 | تأیید ناسازگاری معیار کاربردپذیری در AUD-016
**نوع:** review | **فاعل:** کاربر در نقش بازبین بخش کاربردپذیری | **وضعیت:** observed

کاربر بر پایه مثال پنج کاربر و سه وظیفه، ناسازگاری معیار پذیرش با NFR-USA-001 و پیشنهاد همسوسازی را تأیید کرد. انتخاب سنجه نهایی به مالک نیازمندی ارجاع شد. این بازبینی مربوط به بخش کاربردپذیری AUD-016 است.

**کار:** T-020 | **شواهد:** [history/handovers/HO-003-T-020.md](handovers/HO-003-T-020.md)، [04-requirements/audit-report.md](../04-requirements/audit-report.md)، [management/issues.json](../management/issues.json)

## EVT-010 | 2026-12-10 | تأیید اختلاف اعتبار داوری میان ثبت و انتشار تصمیم
**نوع:** review | **فاعل:** کاربر در نقش بازبین | **وضعیت:** observed

کاربر یافته را تأیید کرد و کنترل دوباره در انتشار، توقف در صورت کمبود و حفظ تصمیم داخلی را پیشنهاد داد. پیشنهاد و سناریوی پذیرش برای تصویب دبیر علمی ذیل VAL-07 و Q-003 ثبت شدند.

**کار:** T-020 | **شواهد:** [history/handovers/HO-003-T-020.md](handovers/HO-003-T-020.md)، [management/issues.json](../management/issues.json)، [04-requirements/requirements-models.md](../04-requirements/requirements-models.md)، [02-governance/decisions.md](../02-governance/decisions.md)

## EVT-011 | 2026-12-10 | تأیید یافته‌های ناشناس‌سازی و سازگاری پرداخت در ممیزی
**نوع:** review | **فاعل:** کاربر در نقش بازبین | **وضعیت:** observed

کاربر AUD-008 و AUD-010 را تأیید کرد. سناریوهای تکمیلی در تحویل ثبت شدند. Q-008 و Q-004 برای تصویب سیاست بازند و جمع‌بندی بازبینی و پیش‌نیازهای T-030 ثبت شدند.

**کار:** T-020 | **شواهد:** [history/handovers/HO-003-T-020.md](handovers/HO-003-T-020.md)، [management/issues.json](../management/issues.json)

## EVT-012 | 2026-12-10 | تحویل جمع‌بندی T-020 برای تصمیم نهایی بازبین
**نوع:** delivery | **فاعل:** Codex در نقش تحلیلگر | **وضعیت:** observed

برای ۲۹ یافته AUD و VAL مثال، شاهد، پیامد و پیشنهاد ثبت شد. مسیر پیگیری، مالک، مقصد و معیار تعیین تکلیف ۴۳ مسئله بررسی شدند. آمادگی T-020 و پیش‌نیاز آغاز T-030 برای تصمیم کاربر مستند شدند.

**کار:** T-020 | **شواهد:** [04-requirements/audit-closeout-review.md](../04-requirements/audit-closeout-review.md)، [history/handovers/HO-003-T-020.md](handovers/HO-003-T-020.md)، [management/issues.json](../management/issues.json)، [management/project.json](../management/project.json)

## EVT-013 | 2026-12-10 | تأیید انسانی و تکمیل رسمی T-020
**نوع:** review | **فاعل:** کاربر در مقام تأییدکننده تکمیل ممیزی | **وضعیت:** observed

کاربر اعلام کرد بازبینی مستقل d1ce84b پوشش ۱۸۴ رکورد، مسیر ۴۳ مسئله و چهار کنترل خودکار را تأیید کرد. پس از اصلاح شاهد AUD-002، ارجاع تفکیک شدت AUD-016 و تثبیت مسیرهای پیگیری، تکمیل ممیزی ثبت شد. ۴۳ مسئله برای تعیین تکلیف باقی مانده‌اند.

**کار:** T-020 | **شواهد:** [04-requirements/audit-report.md](../04-requirements/audit-report.md)، [04-requirements/audit-closeout-review.md](../04-requirements/audit-closeout-review.md)، [management/issues.json](../management/issues.json)، [history/handovers/HO-003-T-020.md](handovers/HO-003-T-020.md)

## EVT-014 | 2026-12-10 | آغاز نخستین نمونه تعاملی ارسال اثر
**نوع:** start | **فاعل:** Codex | **وضعیت:** observed

نمونه دورریختنی نقش نویسنده با سه حالت مصنوعی آماده مرور انسانی است. کار روی مسیرهای بعد و بازخورد ادامه دارد.

**کار:** T-030 | **شواهد:** [07-prototypes/ux/index.html](../07-prototypes/ux/index.html)، [07-prototypes/ux/README.md](../07-prototypes/ux/README.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-015 | 2026-12-10 | آغاز اخذ تصمیم‌های سیاستی ذی‌نفعان
**نوع:** start | **فاعل:** Codex | **وضعیت:** observed

بسته اخذ تصمیم و ورودی T-022 آماده است. پاسخ یا فرضیه مورد توافق هنوز از ذی‌نفع دریافت نشده است.

**کار:** T-021 | **شواهد:** [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-016 | 2026-12-10 | آغاز ثبت مشاهدات واقعی همکاری انسان و عامل
**نوع:** start | **فاعل:** Codex | **وضعیت:** observed

مشاهدات مستند بازبینی و اصلاح شواهد ثبت شدند. زمان و هزینه اندازه‌گیری‌نشده خالی‌اند.

**کار:** T-100 | **شواهد:** [13-evaluation/observations.csv](../13-evaluation/observations.csv)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-017 | 2026-12-10 | ثبت تطبیق گیت‌های سند مادر و توسعه محتوای آموزشی
**نوع:** planning | **فاعل:** Codex | **وضعیت:** observed

T-012 برای تطبیق شماره و معنای گیت‌ها و T-102 برای تدوین درس عملی از ممیزی و نمونه ثبت شدند.

**کار:** T-012، T-102 | **شواهد:** [00-guide/master-document.md](../00-guide/master-document.md)، [management/project.json](../management/project.json)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-018 | 2026-12-10 | رضایت کاربر از سه حالت نسخه اول نمونه ارسال
**نوع:** review | **فاعل:** کاربر در نقش مرورکننده نمونه | **وضعیت:** observed

کاربر گزارش کرد شخصاً نمونه را در سه سناریوی ارائه‌شده آزمایش کرده و عملکرد را در همان محدوده رضایت‌بخش دیده است. مرور مسیرهای اصلی ادامه دارد.

**کار:** T-030، T-100 | **شواهد:** [07-prototypes/ux/index.html](../07-prototypes/ux/index.html)، [07-prototypes/ux/README.md](../07-prototypes/ux/README.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-019 | 2026-12-10 | آغاز مطالعه محرک‌ها و گزینه‌های معماری
**نوع:** start | **فاعل:** Codex در نقش تحلیلگر معماری | **وضعیت:** observed

پیش‌نویس سناریوهای کیفی و مقایسه سه ساختار تهیه شد. اولویت نهایی، اعداد محیط و شواهد PoC هنوز در بررسی‌اند.

**کار:** T-040 | **شواهد:** [08-architecture/drivers.md](../08-architecture/drivers.md)، [08-architecture/options.md](../08-architecture/options.md)

## EVT-020 | 2026-12-10 | آغاز مسیر مطالعه موردی هم‌زمان با مهندسی
**نوع:** start | **فاعل:** کاربر در نقش تعیین‌کننده هدف و Codex در نقش تدوین‌گر | **وضعیت:** observed

به درخواست کاربر، درگاه زمان‌محور و فصل آموزشی از منابع موجود ساخته شدند. نمونه‌ها، اصلاحات و فعالیت‌های موازی در همین تکرار به رخدادها پیوند خوردند.

**کار:** T-102 | **شواهد:** [handbook/08-audit-to-prototype-case.md](../handbook/08-audit-to-prototype-case.md)، [history/events.json](events.json)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-021 | 2026-12-10 | ثبت رویه بازبینی و ادغام شاخه‌های کاری
**نوع:** planning | **فاعل:** کاربر و Codex | **وضعیت:** observed

طبق درخواست کاربر، رویه شاخه کاری، بازبینی PR، ادغام با حفظ کامیت‌ها، بررسی CI و Pages و حذف ایمن در راهنمای همکاری ثبت شد. ادغام شاخه این نقطه عطف به تأیید انسانی PR وابسته است.

**کار:**  | **شواهد:** [CONTRIBUTING.md](../CONTRIBUTING.md)

## EVT-022 | 2026-12-11 | آماده‌سازی گزینه‌های داده و محدوده پایلوت
**نوع:** planning | **فاعل:** Codex در نقش تحلیلگر | **وضعیت:** observed

برای هر پرسش سه گزینه و اثر آن‌ها ثبت شد. پیشنهاد تحلیلگر داده مصنوعی در گام فعلی و ارزیابی مرحله‌ای پایلوت است. تمرین خواننده این است که دو حالت «داوطلب با اثر ساختگی» و «کاربر با اثر واقعی» را از نظر تعهد نگهداری مقایسه کند. استاد مالک تصمیم است.

**کار:** T-021، T-100، T-102 | **شواهد:** [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)، [04-requirements/vision-and-scope.md](../04-requirements/vision-and-scope.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-023 | 2026-12-11 | پیاده‌سازی و اجرای فنی مسیر دعوت داور
**نوع:** review | **فاعل:** عامل پیاده‌ساز و عامل بازبین طراحی در Codex | **وضعیت:** observed

دعوت فعال، رد، انقضا و مهلت بسته با اثر کاملاً ساختگی بررسی شدند. بازبین ابتدا نبود نام کنفرانس را گزارش کرد. نام اضافه شد و بازبینی مستقل Edge در سه عرض گذشت. تمرین خواننده مقایسه دعوت پذیرفته‌شده در مهلت باز و بسته است. مرور انسانی مسیر داور باز است.

**کار:** T-030، T-100، T-102 | **شواهد:** [07-prototypes/ux/reviewer.html](../07-prototypes/ux/reviewer.html)، [07-prototypes/ux/README.md](../07-prototypes/ux/README.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-024 | 2026-12-11 | مقایسه رومیزی جداسازی داده دو کنفرانس
**نوع:** review | **فاعل:** Codex در نقش معمار | **وضعیت:** observed

نمای کاربر، API، فایل، صادرات و تغییر عضویت با دو کنفرانس ساختگی روی کاغذ مرور شدند. مثال کنترل مثبت و معیار رد مشترک اضافه شدند. مطالعه تفاوت مرز مجوز و هزینه تهیه شاهد را برای سه گزینه نشان داد. تمرین خواننده ردیابی محدوده صادرات در یکی از گزینه‌هاست. بازبینی انسانی و PoC در انتظارند.

**کار:** T-040، T-100، T-102 | **شواهد:** [08-architecture/options.md](../08-architecture/options.md)، [08-architecture/drivers.md](../08-architecture/drivers.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-025 | 2026-12-11 | نظر انسانی درباره داده ساختگی و ترتیب ارزیابی
**نوع:** review | **فاعل:** کاربر و Codex در نقش تحلیلگر | **وضعیت:** observed

کاربر از گزینه الف و ج حمایت کرد و گردش ایجاد کنفرانس تا اعلام نتیجه را در اولویت گذاشت. تحلیلگر معیار و شاهد جدا برای UX، نقطه عطف اجرایی و پذیرش کامل پیشنهاد کرد. تمرین خواننده مقایسه شاهد اعلان در سه مرحله است. تصویب رسمی و اجرای این برنامه در انتظارند.

**کار:** T-021، T-100، T-102 | **شواهد:** [history/decisions.md](decisions.md)، [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-026 | 2026-12-11 | طراحی مقایسه تغییر اعتبار داوری و انتشار تکراری
**نوع:** review | **فاعل:** Codex در نقش معمار | **وضعیت:** observed

سه گزینه با چهار حالت مشترک انتشار مقایسه شدند. در برنامه PoC، نسخه شمارش و ترتیب رقابت ثبت می‌شوند و اعلان منطقی از تلاش تحویل جداست. تمرین خواننده مقایسه تعارض قبل و بعد از انتشار است. اجرای PoC، نتیجه فنی و انتخاب فناوری باقی‌اند.

**کار:** T-040، T-100، T-102 | **شواهد:** [08-architecture/options.md](../08-architecture/options.md)، [08-architecture/drivers.md](../08-architecture/drivers.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-027 | 2026-12-11 | آماده‌سازی گفت‌وگوی سیاست داوری، هویت و انتشار
**نوع:** planning | **فاعل:** Codex در نقش تحلیلگر | **وضعیت:** observed

برای سه پرسش، گزینه‌ها، پیامدها و شاهد پیشنهادی ثبت شدند. مثالِ نام در اعلان، فرق ناشناس‌سازی در یک کانال و اجرای سیاست در تمام کانال‌ها را نشان می‌دهد. سیاست‌ها در انتظار صاحب اختیارند.

**کار:** T-021، T-100 | **شواهد:** [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)، [04-requirements/audit-closeout-review.md](../04-requirements/audit-closeout-review.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-028 | 2026-12-11 | طراحی اجرای مقایسه‌ای برای PoC معماری
**نوع:** planning | **فاعل:** Codex در نقش معمار | **وضعیت:** observed

متغیر مستقل، داده ثابت، نقاط توقف رقابت، معیار رد و شکل شاهد برای T-041 مشخص شدند. اجرای PoC، نتیجه فنی، معماری و فناوری همچنان بازند.

**کار:** T-040، T-100 | **شواهد:** [08-architecture/options.md](../08-architecture/options.md)، [08-architecture/drivers.md](../08-architecture/drivers.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-029 | 2026-12-11 | درس چهار مفهوم از دعوت داور تا انتشار نتیجه
**نوع:** review | **فاعل:** Codex در نقش نویسنده آموزشی | **وضعیت:** observed

چهار مفهوم با مثال و شاهد آموزش داده شدند. خط زمانی تفاوت اصلاح رابطِ مشاهده‌شده و آزمون فنیِ برنامه‌ریزی‌شده را حفظ می‌کند. تمرین خواننده دو ترتیب تعارض و انتشار همراه با تکرار است.

**کار:** T-102، T-100 | **شواهد:** [handbook/08-audit-to-prototype-case.md](../handbook/08-audit-to-prototype-case.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-030 | 2026-12-11 | ادغام بازبینی‌شده طرح ارزیابی و کنترل انتشار
**نوع:** review | **فاعل:** کاربر، بازبین مستقل گزارش‌شده و Codex | **وضعیت:** observed

کاربر انجام بازبینی مستقل و تأیید ادغام 74f54dd را اعلام کرد. تاریخچه حفظ شد، CI و Pages موفق شدند و سه صفحه زنده با کامیت ادغام تطبیق داشتند. شاخه ادغام‌شده حذف شد. کد نمونه داور برای بازبینی انسانی ارائه می‌شود و تصویب سیاست‌ها و گیت‌ها در انتظار است.

**کار:** T-021، T-030 | **شواهد:** [publication/verification.md](../publication/verification.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)، [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)

## EVT-031 | 2026-12-11 | مرور انسانی نمونه داور و انتشار نسخه بازبینی‌شده
**نوع:** review | **فاعل:** کاربر در نقش بازبین انسانی نمونه و Codex | **وضعیت:** observed

کاربر گزارش کرد نمونه داور را شخصاً آزموده و عملکرد را در محدوده سناریوهای ارائه‌شده رضایت‌بخش دانسته است. کاربر ادغام همان نسخه را تأیید کرد. تاریخچه حفظ شد، CI و Pages موفق شدند و شاخه ادغام‌شده پس از کنترل حذف شد. امنیت محصول، Q-008 و تکمیل T-030 همچنان به شواهد و اختیار مربوطه نیاز دارند.

**کار:** T-030، T-100، T-102 | **شواهد:** [07-prototypes/ux/README.md](../07-prototypes/ux/README.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)، [publication/verification.md](../publication/verification.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-032 | 2026-12-11 | تکمیل مطالعه معماری و تأیید پروتکل آزمایش
**نوع:** review | **فاعل:** کاربر، بازبین مستقل گزارش‌شده و Codex | **وضعیت:** observed

کاربر بازبینی مستقل PR شماره ۴ و تأیید ادغام و پروتکل را گزارش کرد. مطالعه با پوشش ASR، سناریوها، گزینه‌ها، ریسک‌ها و فرضیات تکمیل شد. CI و Pages روی b89b5a5 گذشتند و شاخه ادغام‌شده حذف شد. یکپارچه ماژولار فرضیه مقایسه است و تصویب معماری، فناوری و G2 بازند.

**کار:** T-040، T-100 | **شواهد:** [08-architecture/drivers.md](../08-architecture/drivers.md)، [08-architecture/options.md](../08-architecture/options.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-033 | 2026-12-11 | اجرای اولیه مقایسه سه ساختار با داده ساختگی
**نوع:** review | **فاعل:** Codex در نقش معمار و آزمون‌گر | **وضعیت:** observed

با Python و ورودی ثابت، ۷۵ اجرای نهایی جداسازی، مجوز، محرمانگی، سازگاری و تکرار گذشتند. شکست محیط محدود ویندوز و اجرای مجدد فرایند واقعی ثبت شدند. آزمون دو ترتیب کنترل‌شده و مشاهده ترتیب رقابت به نتایج پیوند دارند. نتیجه برای بازبینی T-041 آماده است.

**کار:** T-041، T-100، T-102 | **شواهد:** [08-architecture/poc-report.md](../08-architecture/poc-report.md)، [07-prototypes/technical/t041_experiment.py](../07-prototypes/technical/t041_experiment.py)، [07-prototypes/technical/t041-results.json](../07-prototypes/technical/t041-results.json)

## EVT-034 | 2026-12-11 | اجرای مرورگر گردش یکپارچه علمی
**نوع:** review | **فاعل:** عامل پیاده‌ساز و عامل بازبین طراحی در Codex | **وضعیت:** observed

هفت مورد کاربرد در یک نمونه آفلاین پیاده و در Edge در سه عرض بررسی شدند. کنترل‌های توقف، ناشناس‌بودن نمایش، نتیجه مخفی تا انتشار و بازنشانی در نمونه مشاهده شدند. مرور انسانی این نسخه و آزمون محصول بازند.

**کار:** T-030، T-100، T-102 | **شواهد:** [07-prototypes/ux/scientific-flow.html](../07-prototypes/ux/scientific-flow.html)، [07-prototypes/ux/README.md](../07-prototypes/ux/README.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-035 | 2026-12-11 | روشن‌کردن محدوده تصمیم استثنایی در Q-003
**نوع:** review | **فاعل:** Codex در نقش تحلیلگر | **وضعیت:** observed

در بازبینی PR شماره ۵ روشن شد که گزینه تصمیم استثنایی باید با قید محدوده پیش‌نویس BR-013 ارائه شود. متن بسته روشن می‌کند که ورود این گزینه به پایلوت نیازمند تصویب تغییر دامنه است. Q-003 همچنان باز است.

**کار:** T-021 | **شواهد:** [03-domain/business-rules.yaml](../03-domain/business-rules.yaml)، [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-036 | 2026-12-11 | اصلاح ترتیب مرور فنی و انسانی نمونه داور در درس
**نوع:** review | **فاعل:** Codex در نقش نویسنده آموزشی | **وضعیت:** observed

مرور محتوایی PR شماره ۶ یک جمله با زمان نادرست را مشخص کرد. درس اکنون مرور انسانی گزارش‌شده در EVT-031 را پس از بازبینی فنی توضیح می‌دهد. شواهد مرور به نمونه داور محدود است. PR شماره ۵ با تأیید کاربر ادغام شد و شواهد انتشار آن ثبت شده‌اند.

**کار:** T-102 | **شواهد:** [handbook/08-audit-to-prototype-case.md](../handbook/08-audit-to-prototype-case.md)، [07-prototypes/ux/README.md](../07-prototypes/ux/README.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-037 | 2026-12-12 | ارزیابی پیشنهادی فناوری با قیود هاست اشتراکی و رشد
**نوع:** review | **فاعل:** کاربر در تعیین قیود محصول و Codex در نقش معمار | **وضعیت:** observed

کاربر مقصد عملیاتی، محدودیت هزینه میزبانی و توسعه ویندوز را تعیین کرد. شاهد رسمی ۱۵ محصول، نگاشت ۵۲ نیازمندی و طرح آزمایش پایدار برای تصمیم آماده شد. معیار ارتقا، هزینه و خطر وابستگی ثبت شدند. اجرای برش فنی و انتخاب رسمی بازند.

**کار:** T-041، T-100، T-102 | **شواهد:** [03-domain/domain-research.md](../03-domain/domain-research.md)، [08-architecture/options.md](../08-architecture/options.md)، [08-architecture/poc-report.md](../08-architecture/poc-report.md)، [handbook/08-audit-to-prototype-case.md](../handbook/08-audit-to-prototype-case.md)

## EVT-038 | 2026-12-12 | اجرای برش علمی T-041 روی MariaDB و بازآزمایی بسته cPanel
**نوع:** delivery | **فاعل:** کاربر برای مجوز آزمایش و Codex برای پیاده‌سازی و اجرای آزمون | **وضعیت:** observed

در ویندوز، فرایندهای هم‌زمان PHP روی MariaDB مستقل یک تصمیم و اعلان را ثبت کردند. بازگشت اجباری، کنترل دسترسی، PDF خصوصی، یکتایی و تکرار صف بررسی شدند. SQL بسته در یک پایگاه خالی دوم وارد و خود برنامه از ZIP اجرا شد. PHP CLI و Cron هاست هنوز احراز نشده‌اند. انتخاب فناوری و بازبینی انسانی بازند.

**کار:** T-041، T-100، T-102 | **شواهد:** [08-architecture/poc-report.md](../08-architecture/poc-report.md)، [07-prototypes/technical/laravel-slice/README.md](../07-prototypes/technical/laravel-slice/README.md)، [07-prototypes/technical/laravel-slice/tests/run.py](../07-prototypes/technical/laravel-slice/tests/run.py)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)، [handbook/08-audit-to-prototype-case.md](../handbook/08-audit-to-prototype-case.md)

## EVT-039 | 2026-12-12 | آماده‌سازی برش T-041 برای بازبینی محلی و انتقال آزمون استقرار به T-090
**نوع:** delivery | **فاعل:** کاربر برای تعیین محیط آزمایش و Codex برای آماده‌سازی بازبینی | **وضعیت:** observed

همان برش از نسخه 5ca29d5 و با داده ساختگی روی Windows و MariaDB مستقل بالا آمد. ورود یک نویسنده، پاسخ پرونده و دریافت فایل‌های رابط بررسی شدند. سناریوهای بازبینی انسانی در گزارش ثبت شدند. آزمون استقرار واقعی اجرا نشده و با معیار و مسئول نقش به T-090 ارجاع شده است.

**کار:** T-041، T-090، T-100، T-102 | **شواهد:** [08-architecture/poc-report.md](../08-architecture/poc-report.md)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)، [management/project.json](../management/project.json)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-040 | 2026-12-13 | تأیید بازبینی انسانی محلی و تکمیل برش آزمایشی T-041
**نوع:** review | **فاعل:** کاربر در نقش بازبین انسانی برش و Codex برای ثبت مستند | **وضعیت:** observed

کاربر اجرای شخصی و بررسی محلی برش، رضایت از نتیجه کلی و نبود مانع برای ادامه را گزارش کرد. نتیجه تک‌سناریوها به او نسبت داده نشد. CI با بازبینی نسخه d63c424 تطبیق داده شد و PR شماره ۷ با دو والد ادغام شد. کاربر پشته و ساختار را برای ادامه قابل قبول دانست. تصویب رسمی با G0 و G2 و آزمون استقرار واقعی با T-090 پیگیری می‌شوند.

**کار:** T-041، T-042، T-100، T-102 | **شواهد:** [08-architecture/poc-report.md](../08-architecture/poc-report.md)، [history/decisions.md](decisions.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)، [history/handovers/HO-004-first-prototype.md](handovers/HO-004-first-prototype.md)

## EVT-041 | 2026-12-13 | نظر کاربر درباره سیاست آزمایشی و آماده‌سازی پیش‌نویس نسخه مبنا
**نوع:** review | **فاعل:** کاربر برای اعلام نظر واقعی و Codex برای ثبت و آماده‌سازی پیش‌نویس | **وضعیت:** observed

کاربر با بسته آزمایشی موافقت کرد. قواعد ثابت، تنظیمات رویداد و حدود پایلوت تفکیک شدند. پچ معیارهای اثرپذیرفته روی نسخه پاک بررسی شد و اصل ۰٫۱ مرجع تاریخی باقی ماند. جلوگیری از بازگشت داده حذف‌شده پس از بازیابی و مسئولیت نویسنده، کنترل فراداده و بررسی انسانی فایل در پیشنهاد ثبت شدند. تأیید رسمی نقش‌ها، مرور انسانی G1 و تصویب گیت‌ها همچنان بازند.

**کار:** T-021، T-022، T-030، T-031، T-100 | **شواهد:** [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)، [04-requirements/elicitation-records/T-022-baseline-candidate.patch](../04-requirements/elicitation-records/T-022-baseline-candidate.patch)، [history/decisions.md](decisions.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-042 | 2026-12-13 | تصویب تقسیم اختیار و سیاست‌های آزمایشی و ارائه نامزد نسخه مبنا
**نوع:** decision | **فاعل:** کاربر در نقش صاحب اختیار داخلی کنفرانس آزمایشی | **وضعیت:** observed

کاربر اختیار نقش‌های درون مطالعه و Q-001 تا Q-010 را با شش ملاحظه برای پایلوت تصویب کرد. اختیار دانشگاهی استاد محفوظ ماند. T-021 تکمیل شد و پچ توافق‌شده T-022 با حفظ اصل ۰٫۱ اعمال و نسخه 0.2-rc1 برای G0 آماده شد. شواهد پیشین UX مبنای تعیین خلأ G1 ماندند. تصویب نسخه مبنا و گیت‌ها هنوز ثبت نشده است.

**کار:** T-021، T-022، T-030، T-031، T-042، T-100 | **شواهد:** [02-governance/operating-model.md](../02-governance/operating-model.md)، [history/decisions.md](decisions.md)، [04-requirements/elicitation-records/T-021-decision-brief.md](../04-requirements/elicitation-records/T-021-decision-brief.md)، [04-requirements/srs.md](../04-requirements/srs.md)، [04-requirements/traceability.csv](../04-requirements/traceability.csv)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-043 | 2026-12-13 | ثبت بازبینی مستقل AI و اصلاح موضعی نامزد G0
**نوع:** review | **فاعل:** کاربر برای نقل نتیجه بازبینی مستقل ChatGPT و Codex برای اصلاح مستندات | **وضعیت:** observed

کاربر موفقیت کنترل ۵۲ نیازمندی، ۱۰۴ معیار، ۳۵۵۱ پیوند، ۲۰۱ نما و ۱۲ آزمون ابزار و حفظ اولویت‌های ۳۹ Must، ۱۰ Should و ۳ Could را از ChatGPT گزارش کرد. آزمون Chromium/Playwright مسیر علمی، نمای نویسنده، توقف پایدار و انتشار موفق را پوشش داد. این شاهد مستقل AI است. اصلاح‌های سندی اعمال و ۴۳ مسئله بررسی شدند. موافقت محصولی کاربر به رفع موارد گزارش‌شده وابسته بود. G0 و تأیید مالک محصول برای G1 در انتظارند.

**کار:** T-022، T-030، T-031، T-100 | **شواهد:** [04-requirements/validation-report.md](../04-requirements/validation-report.md)، [04-requirements/srs.md](../04-requirements/srs.md)، [management/issues.json](../management/issues.json)، [history/decisions.md](decisions.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-044 | 2026-12-13 | تأیید محصولی نامزد G0، عبور G1 و ارائه بسته T-042
**نوع:** decision | **فاعل:** کاربر در مقام مالک محصول و Codex برای تدوین نامزد معماری | **وضعیت:** observed

مالک محصول d297454 و دامنه ۳۹ Must، ۱۰ Should و ۳ Could را تأیید کرد. تأیید رسمی G0 در مسیر محفوظ راهبری می‌ماند. مالک محصول d7c1f52 را در محدوده شواهد انسانی قبلی و بازبینی فنی AI پذیرفت و G1 ثبت شد. بسته معماری با شواهد موجود برای G2 آماده شد و ۲۷ مسئله باز به قوت خود باقی ماندند.

**کار:** T-022، T-030، T-031، T-042، T-100 | **شواهد:** [04-requirements/srs.md](../04-requirements/srs.md)، [04-requirements/validation-report.md](../04-requirements/validation-report.md)، [07-prototypes/ux-review.md](../07-prototypes/ux-review.md)، [08-architecture/sad.md](../08-architecture/sad.md)، [08-architecture/adr/ADR-001-modular-monolith.md](../08-architecture/adr/ADR-001-modular-monolith.md)، [08-architecture/threat-model.md](../08-architecture/threat-model.md)، [08-architecture/traceability.csv](../08-architecture/traceability.csv)، [history/decisions.md](decisions.md)

## EVT-045 | 2026-12-13 | تأیید فنی بسته معماری و پیشنهاد تفکیک تصویب G0
**نوع:** decision | **فاعل:** کاربر در نقش مالک محصول و راهبر فنی، گزارش‌دهنده بازبینی مستقل ChatGPT | **وضعیت:** observed

کاربر نتیجه مثبت بازبینی مستقل ChatGPT روی SAD، ADR-001، مدل تهدید، رجیستری گیت‌ها، مدل راهبری و CI نسخه d229870 را گزارش کرد و بسته معماری را در مقام مالک محصول و راهبر فنی تأیید کرد. PR شماره ۹ همراه با چهار کامیت در 42b12b0 ادغام شد. G2 در انتظار G0 باقی ماند. CR-002 برای استقلال تصویب مهندسی G0 از پذیرش دانشگاهی پیشنهاد شد و اختیار رسمی موجود پابرجاست.

**کار:** T-042، T-022، T-050، T-100 | **شواهد:** [02-governance/operating-model.md](../02-governance/operating-model.md)، [08-architecture/sad.md](../08-architecture/sad.md)، [08-architecture/adr/ADR-001-modular-monolith.md](../08-architecture/adr/ADR-001-modular-monolith.md)، [08-architecture/threat-model.md](../08-architecture/threat-model.md)، [history/decisions.md](decisions.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-046 | 2026-12-13 | ثبت تفکیک مسیر مهندسی و دانشگاهی و عبور G0 و G2
**نوع:** decision | **فاعل:** مالک پروژه، گزارش‌دهنده موافقت استاد با CR-002؛ مالک محصول و راهبر فنی در تأییدهای قبلی | **وضعیت:** observed

مالک پروژه در گفت‌وگو اعلام کرد استاد با CR-002 موافقت کرده است. با ثبت این منشأ، اختیار تصویب مبنای مهندسی G0 به مالک محصول سپرده شد. اختیار دانشگاهی استاد و معیارها و وابستگی‌های گیت‌ها حفظ شدند. G0 و T-022 با تأیید d297454 در EVT-044 و شواهد بازبینی نیازمندی ثبت شدند. سپس G2 و T-042 بر اساس تأیید فنی d229870 در EVT-045 ثبت شدند. تصمیم دانشگاهی درباره پذیرش محصول یا ارزیابی علمی در این رخداد ثبت نشده است.

**کار:** T-022، T-042 | **شواهد:** [02-governance/operating-model.md](../02-governance/operating-model.md)، [history/decisions.md](decisions.md)، [04-requirements/srs.md](../04-requirements/srs.md)، [04-requirements/validation-report.md](../04-requirements/validation-report.md)، [08-architecture/sad.md](../08-architecture/sad.md)، [08-architecture/adr/ADR-001-modular-monolith.md](../08-architecture/adr/ADR-001-modular-monolith.md)، [08-architecture/threat-model.md](../08-architecture/threat-model.md)، [management/project.json](../management/project.json)، [management/issues.json](../management/issues.json)

## EVT-047 | 2026-12-13 | طراحی ایجاد کنفرانس و آماده‌سازی تصمیم G3
**نوع:** delivery | **فاعل:** Codex، طراح برش T-050 | **وضعیت:** observed

مدل داده، رابطه سازمان مالک و حساب ایجادکننده، قرارداد اختیار سازمان، ثبت خصوصی پیش‌نویس، رابط فارسی و انگلیسی و سناریوهای مثبت و منفی طراحی شدند. نحوه استفاده از قید یکتایی و تراکنش T-041 بررسی شد. T-050 به بازبینی ارائه شد. G3 منتظر تصمیم راهبر فنی/آزمون است. T-051 و آزمون‌های محصول آغاز نشده‌اند.

**کار:** T-050، T-100 | **شواهد:** [09-design/conference/create-conference.md](../09-design/conference/create-conference.md)، [10-specifications/conference/create-conference.md](../10-specifications/conference/create-conference.md)، [08-architecture/poc-report.md](../08-architecture/poc-report.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-048 | 2026-12-13 | حفظ نمونه یکپارچه گردش علمی و شواهد نسخه بازبینی‌شده
**نوع:** delivery | **فاعل:** Codex، یکپارچه‌سازی نسخه بازبینی‌شده نمونه | **وضعیت:** observed

فایل HTML و تصویر نمونه با محتوای d7c1f52 و با حفظ کامیت اصلی وارد شاخه بازبینی شدند. EVT-034 و OBS-017 از شاخه نمونه به رجیستری جاری اضافه شدند. ثبت تأیید G1 و شواهد EVT-043 و EVT-044 برقرارند. این یکپارچه‌سازی آزمون اجرایی تازه محصول یا تصمیم دانشگاهی ایجاد نکرد.

**کار:** T-030، T-031، T-100 | **شواهد:** [07-prototypes/ux/scientific-flow.html](../07-prototypes/ux/scientific-flow.html)، [07-prototypes/ux/scientific-flow-desktop.png](../07-prototypes/ux/scientific-flow-desktop.png)، [07-prototypes/ux/README.md](../07-prototypes/ux/README.md)، [07-prototypes/ux-review.md](../07-prototypes/ux-review.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-049 | 2026-12-13 | تثبیت GitHub Flow و جمع‌کردن شاخه‌های ادغام‌شده
**نوع:** decision | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

مالک پروژه GitHub Flow با main دائمی و ترجیح یک شاخه کوتاه‌عمر فعال را تعیین کرد. پس از تأیید دسترسی به نوک شاخه‌ها از main، شاخه‌های محلی T-012، T-100 و T-041 حذف شدند. تنها شاخه دوردست موجود از این سه، شاخه T-041 بود و پس از تطبیق نسخه حذف شد. حذف شاخه و Worktree نمونه علمی پس از دسترسی به نسخه آن از main انجام می‌شود.

**کار:**  | **شواهد:** [CONTRIBUTING.md](../CONTRIBUTING.md)، [history/decisions.md](decisions.md)، [history/handover.md](handover.md)

## EVT-050 | 2026-12-13 | تصویب طراحی ایجاد کنفرانس و عبور G3
**نوع:** decision | **فاعل:** کاربر در نقش مالک محصول و راهبر فنی، گزارش‌دهنده بازبینی مستقل ChatGPT | **وضعیت:** observed

کاربر نتیجه مثبت بازبینی مستقل ChatGPT روی طرح T-050، بسته G3، تاریخچه PR شماره ۱۰ و CI را گزارش کرد و طراحی و گیت را تصویب کرد. PR شماره ۱۰ با حفظ هفت کامیت در 5126607 ادغام شد. این تصمیم آمادگی طراحی برای ساخت را ثبت می‌کند. آزمون محصول و پذیرش دانشگاهی در مسیرهای مربوط ثبت می‌شوند.

**کار:** T-050، T-051 | **شواهد:** [09-design/conference/create-conference.md](../09-design/conference/create-conference.md)، [10-specifications/conference/create-conference.md](../10-specifications/conference/create-conference.md)، [history/decisions.md](decisions.md)

## EVT-051 | 2026-12-14 | تحویل زیربنای Laravel و آزمون نشست و جداسازی
**نوع:** delivery | **فاعل:** Codex، پیاده‌ساز و اجراکننده آزمون‌های زیربنا | **وضعیت:** observed

Laravel 13، PHP 8.4 و MariaDB 10.11 با Migration، Identity، اختیار سازمانی، نمایش خصوصی پیش‌نویس و رابط دوزبانه آماده شدند. در Windows، ۹ آزمون PHPUnit و ۵۴ assertion روی MariaDB موفق شدند. اجرای زنده HTTP در هر دو زبان CSRF، ورود و خروج، فهرست مجاز و منع دسترسی متقاطع را تأیید کرد. مرورگر Edge در ۱۴۴۰ و ۳۹۰ پیکسل بررسی شد. T-051 در انتظار بازبینی است. ایجاد و انتشار کنفرانس در T-060 پیگیری می‌شوند.

**کار:** T-051، T-100 | **شواهد:** [src/README.md](../src/README.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)، [tests/README.md](../tests/README.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-052 | 2026-12-14 | مقایسه هویت بصری T-051 و سه جهت پیشنهادی محصول
**نوع:** review | **فاعل:** Codex، ارزیاب رابط و طراح جهت‌های پیشنهادی | **وضعیت:** observed

رابط جاری 762c561 و سه گزینه سپهر، رواق و مدار بررسی شدند. چهار صفحه با داده یکسان در فارسی و انگلیسی و در عرض ۱۴۴۰ و ۳۹۰ پیکسل اجرا شدند. شش حالت اضافی فرم در ۳۲۰ پیکسل بررسی شد. رواق برای حفظ هویت دانشگاهی و رشد منو پیشنهاد شد. انتخاب مالک و پیاده‌سازی اجزای محصول در انتظارند.

**کار:** T-051، T-100 | **شواهد:** [09-design/design-review.md](../09-design/design-review.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-053 | 2026-12-14 | تأیید اولیه ساختار رواق و بررسی پنج پالت مستقل
**نوع:** review | **فاعل:** مالک محصول برای تأیید اولیه ساختار؛ Codex برای طراحی و کنترل پالت‌ها | **وضعیت:** observed

پالت‌های سرمه‌ای و طلایی، آبی دانشگاهی، ذغالی و نقره‌ای، زرشکی و کرم، و سبز فعلی روی یک ساختار مشترک ارائه شدند. ۱۰۰ ترکیب در Edge و ۱۰ فرم در عرض ۳۲۰ بررسی شدند. ۲۳ زوج رنگ برای هر پالت، حفظ داده فرم و استقلال محدوده‌های تم بررسی شدند. پیش‌نیاز شروع پیاده‌سازی در محصول، انتخاب پالت پیش‌فرض توسط مالک است.

**کار:** T-051، T-100 | **شواهد:** [09-design/appearance/theme-design.md](../09-design/appearance/theme-design.md)، [09-design/appearance/palettes.css](../09-design/appearance/palettes.css)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-054 | 2026-12-14 | تصویب رواق و تحویل نسخه اجرایی T-051
**نوع:** delivery | **فاعل:** مالک محصول برای تصویب قالب و پیش‌فرض؛ Codex برای پیاده‌سازی و اجرای آزمون | **وضعیت:** observed

رواق در Laravel با پالت متمرکز، توکن‌های CSS/Tailwind، اجزای Blade، فونت محلی و دو پوسته ورود و فضای کار اعمال شد. آزمون PHPUnit روی MariaDB در ۱۱ آزمون و ۱۰۱ وارسی موفق بود. مرور Edge ۶۰ چیدمان و ۱۰ حالت باریک ورود را بررسی کرد. صفحه عمومی، ایجاد و فراخوان به برش T-060 وابسته‌اند. نسخه برای بازبینی T-051 ارائه شده است.

**کار:** T-051، T-100 | **شواهد:** [09-design/appearance/theme-design.md](../09-design/appearance/theme-design.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)، [history/decisions.md](decisions.md)، [tests/README.md](../tests/README.md)

## EVT-055 | 2026-12-14 | تکمیل و ادغام نسخه اجرایی T-051
**نوع:** decision | **فاعل:** مالک محصول، گزارش‌دهنده بازبینی مستقل ChatGPT | **وضعیت:** observed

مالک محصول نسخه 1392454 را تأیید کرد و نتیجه مثبت بازبینی ChatGPT روی PR شماره ۱۱، تنظیمات پالت، قرارداد سیستم طراحی و CI را گزارش کرد. PR با حفظ هر پنج کامیت در 6e7de84 ادغام شد. توسعه برش ایجاد و انتشار فراخوان در T-060 ادامه دارد.

**کار:** T-051، T-060 | **شواهد:** [history/decisions.md](decisions.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)، [09-design/appearance/theme-design.md](../09-design/appearance/theme-design.md)

## EVT-056 | 2026-12-14 | اولین گردش واقعی مدیریت کنفرانس و انتشار فراخوان
**نوع:** delivery | **فاعل:** Codex، پیاده‌ساز و اجراکننده کنترل‌های خودکار | **وضعیت:** observed

ایجاد پیش‌نویس، مدیریت محور و زمان، و انتشار در محصول Laravel اجرا شدند. اختلاف میان پیش‌نویس قابل تغییر و نسخه‌ای که عموم می‌بینند با ذخیرهٔ نسخه عمومی در همان تراکنش رفع شد. ۲۰ آزمون PHPUnit با ۲۶۵ وارسی، اجرای دو اتصال MariaDB و مسیر مرورگر از فرم ایجاد تا انتشار موفق بودند. بازبینی محصول و G4 باز هستند.

**کار:** T-060، T-100، T-102 | **شواهد:** [10-specifications/conference/management.md](../10-specifications/conference/management.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)، [tests/README.md](../tests/README.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-057 | 2026-12-14 | ممیزی منشأ و مجوز Skillهای محلی طراحی
**نوع:** review | **فاعل:** Codex، ممیز ابزارهای توسعه | **وضعیت:** observed

از ۱۷۲ فایل ثبت‌نشده، ۱۷۱ فایل با بسته رسمی ui-ux-pro-max-cli نسخه 2.15.0 بایت‌به‌بایت مطابق بودند. یک فایل از قالب Codex همان نسخه بازتولید شد. هفت مسیر بسته در Git نادیده گرفته می‌شوند. نسخه منبع و ناسازگاری‌های موجود در اظهار مجوز ثبت شدند.

**کار:** T-060، T-100، T-102 | **شواهد:** [agents/README.md](../agents/README.md)، [.gitignore](../.gitignore)

## EVT-058 | 2026-12-14 | بازبینی مالک و آماده‌سازی T-060 برای ارائه ادغام
**نوع:** review | **فاعل:** مالک محصول، گزارش‌دهنده بازبینی نسخه اجرایی؛ Codex، اجراکننده کنترل آیکون | **وضعیت:** observed

موافقت انسانی به c4d003c و ادامه توسعه مربوط است. در اصلاح پیش از PR، آیکون محلی با پاسخ ۲۰۰ و تطبیق هش پاسخ با فایل تأیید شد. ۲۰ آزمون PHPUnit و ۲۶۷ وارسی موفق بودند. بازبینی نسخه نهایی PR و G4 هنوز در انتظارند. آزمون‌های مصرف واقعی سیاست در T-061 و T-062 اجرا نشده‌اند.

**کار:** T-060، T-061، T-062 | **شواهد:** [12-deployment/dev-run.md](../12-deployment/dev-run.md)، [tests/README.md](../tests/README.md)، [history/handover.md](handover.md)

## EVT-059 | 2026-12-14 | ادغام و تکمیل برش مدیریت کنفرانس T-060
**نوع:** decision | **فاعل:** مالک محصول، گزارش‌دهندهٔ بازبینی مستقل ChatGPT و تأییدکنندهٔ نسخه نهایی | **وضعیت:** observed

مالک پس از گزارش بازبینی مستقل PR شماره ۱۲ و کنترل‌های CI، قرارداد، قواعد ابزار طراحی و رجیستری گیت‌ها، ادغام نسخه دقیق 58ddb25 را تأیید کرد. ادغام d3eedb3 هر چهار کامیت را حفظ کرد. تأیید کیفی به برش مدیریت کنفرانس مربوط است. G4 در انتظار شواهد سایر برش‌هاست.

**کار:** T-060، T-061 | **شواهد:** [history/handover.md](handover.md)، [tests/README.md](../tests/README.md)، [agents/README.md](../agents/README.md)

## EVT-060 | 2026-12-14 | ثبت و نسخه‌بندی مقاله و غربال اولیه در محصول
**نوع:** delivery | **فاعل:** Codex، توسعه‌دهنده و اجراکنندهٔ کنترل؛ بازبینی مالک در انتظار | **وضعیت:** observed

۲۸ آزمون PHPUnit و ۴۰۵ وارسی با MariaDB موفق شدند. مصرف واقعی بازه ارسال، رد پایان دقیق و تمدید، مرز فایل، کنترل مالکیت، برگشت ثبت و غربال بررسی شدند. Edge ثبت فارسی موبایل، دانلود خصوصی و غربال انگلیسی دسکتاپ را اجرا کرد. تخصیص داور، اتصال پذیرش و آزمون انسانی باقی‌اند.

**کار:** T-061، T-100، T-102 | **شواهد:** [09-design/submission/management.md](../09-design/submission/management.md)، [10-specifications/submission/management.md](../10-specifications/submission/management.md)، [tests/README.md](../tests/README.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)، [13-evaluation/evidence/t061-author-fa.png](../13-evaluation/evidence/t061-author-fa.png)

## EVT-061 | 2026-12-14 | رفع دو یافته بازبینی مستقل غربال T-061
**نوع:** review | **فاعل:** مالک محصول، گزارش‌دهندهٔ بازبینی مستقل ChatGPT؛ Codex، اجراکنندهٔ اصلاح و آزمون | **وضعیت:** observed

دانلود نسخهٔ جاریِ بدون علامت به مجوز همان کنفرانس یا محور محدود شد. گزارش هویت مسیر عادی را می‌بندد و بررسی استثنایی دلیل و شاهد ممیزی دارد. اصلاح مقالهٔ غربال‌شده وضعیت را در همان تراکنش به صف غربال بازمی‌گرداند. مهاجرت داده رکوردهای قدیمی ناسازگار را اصلاح می‌کند. ۳۲ آزمون با ۴۸۳ وارسی و اجرای واقعی HTTP موفق بودند. تأیید مالک برای نسخهٔ اصلاح‌شده در انتظار است.

**کار:** T-061، T-100 | **شواهد:** [09-design/submission/management.md](../09-design/submission/management.md)، [10-specifications/submission/management.md](../10-specifications/submission/management.md)، [tests/README.md](../tests/README.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)

## EVT-062 | 2026-12-14 | تکمیل T-061 و توقف توسعه پیش از برش داوری
**نوع:** decision | **فاعل:** مالک محصول، گزارش‌دهندهٔ بازبینی فنی ChatGPT و تأییدکنندهٔ ادغام | **وضعیت:** observed

مالک تأیید کرد که هر دو اصلاح در بازبینی فنی ChatGPT پذیرفته شدند و ادغام نسخهٔ دقیق 1bbc0c7 را مجاز اعلام کرد. PR شماره ۱۳ در 81fd43b با حفظ هر سه کامیت ادغام شد. توسعه به درخواست مالک موقتاً متوقف است. T-062 برنامه‌ریزی‌شده و G4 در انتظار شواهد برش‌های بعدی است.

**کار:** T-061، T-062 | **شواهد:** [history/handover.md](handover.md)، [tests/README.md](../tests/README.md)، [10-specifications/submission/management.md](../10-specifications/submission/management.md)

## EVT-063 | 2026-12-18 | همگام‌سازی ردیابی و نقشه راه پیش از داوری
**نوع:** delivery | **فاعل:** Codex، مهندس و تهیه‌کننده برای بازبینی مالک | **وضعیت:** observed

شش معیار دارای شاهد آزمون موجود به ردیابی افزوده شدند. موارد پوشش جزئی همچنان بازند. تطبیق گیت‌های تاریخی و فعلی آماده بازبینی شد. T-064 برای قابلیت‌های باقی‌مانده هویت، ممیزی و حفاظت داده پیشنهاد و پیش از G4 در نقشه راه ثبت شد. طرح اجرایی ارزیابی مقایسه‌ای پیشنهاد شد.

**کار:** T-012، T-064، T-100 | **شواهد:** [00-guide/gate-crosswalk.md](../00-guide/gate-crosswalk.md)، [tests/README.md](../tests/README.md)، [05-validation/evaluation-plan.md](../05-validation/evaluation-plan.md)، [management/project.json](../management/project.json)

## EVT-064 | 2026-12-18 | ادغام تطبیق ردیابی و آغاز برش داوری
**نوع:** delivery | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

مالک نسخه 0b6ddcc را برای ادغام تأیید کرد و آغاز T-062 را خواست. ادغام 222e6de با دو والد و CI مستندات و انتشار Pages موفق بررسی شد. طراحی اولیه داوری بر همان مبنا آغاز شد.

**کار:** T-012، T-062، T-064 | **شواهد:** [00-guide/gate-crosswalk.md](../00-guide/gate-crosswalk.md)، [09-design/review/management.md](../09-design/review/management.md)، [10-specifications/review/management.md](../10-specifications/review/management.md)

## EVT-065 | 2026-12-18 | برش اجرایی داوری و شواهد آزمون واقعی
**نوع:** delivery | **فاعل:** Codex، توسعه‌دهنده و آزمون‌گر | **وضعیت:** observed

پیاده‌سازی نقش داور، تعارض مستند، دعوت، فرم داوری، شمار معتبر، کنترل فایل و لغو هماهنگ انصراف. ۴۰ آزمون با ۵۷۳ وارسی موفق و چهار مسابقه واقعی ظرفیت، انصراف، تغییر نسخه و گزارش افشا موفق شدند. بازبینی انسانی اجرا نشده است.

**کار:** T-062، T-100، T-102 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/review/management.md](../09-design/review/management.md)، [10-specifications/review/management.md](../10-specifications/review/management.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-066 | 2026-12-18 | ادغام داوری و آغاز تصمیم علمی
**نوع:** delivery | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

مالک ادغام 2926932 را تأیید کرد. PR15 در ef05af4 با سه کامیت ادغام شد و CI و سه صفحه درگاه تأیید شدند. طراحی برش تصمیم آغاز شد.

**کار:** T-062، T-063 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/decision/management.md](../09-design/decision/management.md)، [10-specifications/decision/management.md](../10-specifications/decision/management.md)

## EVT-067 | 2026-12-19 | برش اجرایی تصمیم و اعلان و آزمون گردش علمی
**نوع:** delivery | **فاعل:** Codex، توسعه‌دهنده و آزمون‌گر | **وضعیت:** observed

ثبت و انتشار مجزا، بازشماری اعتبار، اصلاح نسخه‌دار، اعلان در صندوق داخلی، نسخه نهایی و درخواست انصراف انجام شدند. ۴۶ آزمون با ۶۷۸ وارسی و مسابقه دو پردازه انتشار موفق بودند. دو خطای قالب Blade در اجرای تکمیلی اصلاح شدند. بازبینی انسانی اجرا نشده است.

**کار:** T-063، T-100، T-102 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/decision/management.md](../09-design/decision/management.md)، [10-specifications/decision/management.md](../10-specifications/decision/management.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)

## EVT-068 | 2026-12-20 | ادغام تصمیم علمی و آغاز تکمیل هویت و حفاظت داده
**نوع:** delivery | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

مالک پس از بازبینی مستقل ادغام 0c664ce را تأیید کرد. PR16 در ba7f8f5 با دو کامیت ادغام شد و CI و سه صفحه درگاه تأیید شدند. بهبود پیام حداقل داوری در Issue17 ثبت شد. طراحی T-064 آغاز شد.

**کار:** T-063، T-064، T-080 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/identity-privacy/management.md](../09-design/identity-privacy/management.md)

## EVT-069 | 2026-12-20 | واحد اجرایی بازیابی حساب
**نوع:** delivery | **فاعل:** Codex، توسعه‌دهنده و آزمون‌گر | **وضعیت:** observed

کد یک‌بارمصرف هش‌شده، انقضا، جلوگیری از استفاده مجدد، تغییر نسخه نشست و حذف نشست‌های پیشین پیاده شد. ۴۸ آزمون با ۷۰۳ وارسی روی MariaDB واقعی موفق شدند. کانال ایمیل در آزمون شبیه‌سازی شد.

**کار:** T-064، T-100، T-102 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/identity-privacy/management.md](../09-design/identity-privacy/management.md)

## EVT-070 | 2026-12-20 | برش اجرایی تفویض، ممیزی و نگهداری داده
**نوع:** delivery | **فاعل:** Codex، توسعه‌دهنده و آزمون‌گر | **وضعیت:** observed

تفویض صریح علمی و داور، نما و صادرات محدود، حذف سررسید PDF و متن داوری، ممیزی سراسری و کنفرانسی و بازپخش دفتر حذف امضاشده در داده مصنوعی پیاده و آزموده شدند. ۵۱ آزمون با ۷۸۳ وارسی موفق. اجرای دمو ابتدا اتصال تنظیمات محلی به پایگاه غیرهدف را رد کرد و سپس با اتصال صریح به پایگاه اختصاصی موفق شد. بازبینی انسانی و بازیابی واقعی باقی است.

**کار:** T-064، T-100، T-102 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/identity-privacy/management.md](../09-design/identity-privacy/management.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)

## EVT-071 | 2026-12-20 | بازبینی مستقل T-064 روی کامیت 0cde409
**نوع:** review | **فاعل:** بازبین مستقل؛ گزارش ارائه‌شده توسط مالک پروژه | **وضعیت:** observed

گزارش مستقل ۵۱ آزمون محصول با ۷۸۳ بررسی، ۵ آزمون هم‌زمانی، ۱۳ آزمون مهندسی، ساخت Vite و ۲۲۰ نما را تأیید کرد. آزمون وب نقش، ممیزی و CSV موفق بود. ایراد غیرمسدودکننده UX-001 ثبت شد. ایمیل واقعی و بازیابی بکاپ واقعی آزموده نشدند.

**کار:** T-064، T-080 | **شواهد:** [tests/README.md](../tests/README.md)، [management/issues.json](../management/issues.json)

## EVT-072 | 2026-12-20 | ادغام حفاظت داده و آغاز ثبت‌نام آزمایشی
**نوع:** delivery | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

مالک ادغام PR18 روی cec81ee را تأیید کرد. ادغام e01d5c0 با چهار کامیت، CI و سه صفحه درگاه تأیید شد. T-070 بر مبنای Q-004 آغاز شد.

**کار:** T-064، T-070 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/registration/management.md](../09-design/registration/management.md)

## EVT-073 | 2026-12-20 | برش اجرایی ثبت‌نام و پرداخت آزمایشی
**نوع:** delivery | **فاعل:** Codex، توسعه‌دهنده و آزمون‌گر | **وضعیت:** observed

ثبت‌نام، ظرفیت، رزرو، پاسخ پرداخت، رسید، لغو و گزارش مالی محدود پیاده و آزموده شدند. ۵۵ آزمون با ۸۴۶ وارسی موفق و دو مسابقه مستقل آخرین ظرفیت و پاسخ تکراری پرداخت موفق شدند. اصلاح خواندن تراکنشی پس از رقابت پاسخ پرداخت، یکتایی و پاسخ تکرارپذیر را تأیید کرد. بازبینی انسانی باقی است.

**کار:** T-070، T-100، T-102 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/registration/management.md](../09-design/registration/management.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)

## EVT-074 | 2026-12-21 | تأیید و ادغام ثبت‌نام و پرداخت آزمایشی
**نوع:** delivery | **فاعل:** مالک محصول، بازبین مستقل ChatGPT و Codex | **وضعیت:** observed

در بازبینی مستقل نسخه 84ca0575842886af09d7331d3907420a23694d80، کد و شواهد CI بررسی شدند؛ بازاجرای محلی مستقل انجام نشد. تأیید ادغام همان نسخه توسط مالک در گفت‌وگوی خصوصی اعلام و پیام آن به Codex منتقل شد. PR ۱۹ با merge commit 50be6993ecc0d22683d6fac952df4382ef5cabae ادغام شد. CI محصول و مستندات و انتشار Pages شاخه اصلی موفق بودند. پرداخت واقعی آزموده نشده و G4 باز است.

**کار:** T-070 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/registration/management.md](../09-design/registration/management.md)، [history/handover.md](handover.md)

## EVT-075 | 2026-12-21 | آغاز طراحی برنامه علمی
**نوع:** activity | **فاعل:** Codex، توسعه‌دهنده | **وضعیت:** observed

مبنای main نسخه 50be699 و پیش‌نیاز T-063 و G3 احراز شد. طرح مکان و نشست، بازه نیمه‌باز، پذیرش منتشرشده، کنترل هم‌زمانی و snapshot نسخه عمومی برای FR-SCH-001 تا FR-SCH-003 ثبت شد. اجرای آزمون این برش هنوز شروع نشده است.

**کار:** T-071، T-102 | **شواهد:** [09-design/scheduling/management.md](../09-design/scheduling/management.md)

## EVT-076 | 2026-12-21 | برش اجرایی برنامه علمی و انتشار نسخه
**نوع:** delivery | **فاعل:** Codex، توسعه‌دهنده و آزمون‌گر | **وضعیت:** observed

مکان، نشست، انتساب اثر پذیرفته و کنترل تداخل در تراکنش پیاده شدند. ۵۹ آزمون با ۹۴۴ وارسی، سه رقابت محل، ارائه‌دهنده و انتشار موفق بودند. گردش تصمیم تا انتشار برنامه در آزمون محصول ادامه یافت. Migration و seed محیط مصنوعی موفق بودند؛ بازبینی انسانی باقی است.

**کار:** T-071، T-100، T-102 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/scheduling/management.md](../09-design/scheduling/management.md)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)

## EVT-077 | 2026-12-21 | اصلاح تداخل بین کنفرانس‌ها و تلاش مجدد اعلان برنامه
**نوع:** review | **فاعل:** بازبین مستقل AI، مالک محصول و Codex | **وضعیت:** observed

عامل بازبین مستقل PR ۲۰ نسخه eeefd69 را از نظر کد و شواهد بررسی کرد و دو یافته گزارش داد: محدوده تداخل ارائه‌دهنده و نبود تلاش مجدد اعلان. مالک محصول کنترل تداخل سراسری حساب بدون افشای کنفرانس دیگر را تأیید کرد. اصلاح و آزمون واقعی ۶۱ آزمون/۹۸۱ وارسی و چهار رقابت از جمله رقابت بین دو کنفرانس موفق بود. تأیید نهایی نسخه اصلاحی باقی است. بازبین مستقل اصلاحات را دوباره از نظر کد مرور کرد و مانع دیگری برای ارائه نسخه اصلاحی پیدا نکرد؛ رقابت وسیع قفل‌ها در T-081 بررسی می‌شود.

**کار:** T-071، T-100، T-102 | **شواهد:** [tests/README.md](../tests/README.md)، [09-design/scheduling/management.md](../09-design/scheduling/management.md)، [history/decisions.md](decisions.md)

## EVT-078 | 2026-12-21 | تعویق موارد تکمیلی تا پس از کیفیت یکپارچگی
**نوع:** decision | **فاعل:** مالک محصول | **وضعیت:** observed

مالک محصول در گفت‌وگو تعویق امکانات تکمیلی باقی‌مانده T-072 تا پس از G4/G5 و حفظ اولویت‌های مصوب را تصویب کرد. قابلیت‌های قبلاً پیاده‌شده حفظ شدند؛ باقیمانده در T-072 برنامه‌ریزی شده می‌ماند. گیت کیفیت برش‌ها و یکپارچگی مطابق معیارهای قبلی ادامه دارد.

**کار:** T-072، T-080 | **شواهد:** [history/decisions.md](decisions.md)، [management/backlog.md](../management/backlog.md)، [04-requirements/vision-and-scope.md](../04-requirements/vision-and-scope.md)

## EVT-079 | 2026-12-21 | تأیید و ادغام برنامه علمی و آغاز بازبینی کیفیت
**نوع:** decision | **فاعل:** مالک محصول، Codex | **وضعیت:** observed

مالک محصول در گفت‌وگو ادغام PR ۲۰ نسخه دقیق 32a974960ba61ca1939df2fb1c2f94ddd5d4603e و شروع T-080 را تأیید کرد. ادغام 595322cb0adfecb25eb55ed90cb88ab6ca345233 چهار کامیت را حفظ کرد. CI محصول و مستندات و انتشار Pages main موفق بودند. G4 همچنان در انتظار گزارش کیفیت و تأیید مجاز است.

**کار:** T-071، T-080 | **شواهد:** [tests/README.md](../tests/README.md)، [history/handover.md](handover.md)، [09-design/scheduling/management.md](../09-design/scheduling/management.md)

## EVT-080 | 2026-12-21 | تطبیق ردیابی و آماده‌سازی بازبینی کیفیت G4
**نوع:** review | **فاعل:** Codex، مهندس آزمون | **وضعیت:** observed

شش معیار عملکردی Must فاقد شاهد با آزمون‌های واقعی تطبیق و پوشش یافتند. دو UX مربوط به حداقل داوری و دلیل تغییر ظرفیت اصلاح شدند؛ ۶۱ آزمون محصول و ۱۰۲۰ وارسی و آزمون مثبت/منفی کنترل ردیابی موفق بود. معیارهای جامع NFR و تصویب نگه‌دارنده G4 باقی‌اند. بازبین مستقل AI تغییرات موضعی، تطبیق شش معیار و کنترل ردیابی را بررسی کرد و مانع دیگری برای ارائه نسخه پیدا نکرد؛ بازاجرای مستقل آزمون‌ها انجام نشد.

**کار:** T-080، T-100، T-102 | **شواهد:** [11-testing/code-quality-report.md](../11-testing/code-quality-report.md)، [tests/README.md](../tests/README.md)، [04-requirements/traceability.csv](../04-requirements/traceability.csv)

## EVT-081 | 2026-12-21 | تصویب کیفیت برش‌ها G4 و آغاز آزمون یکپارچگی
**نوع:** decision | **فاعل:** مالک در مقام نگه‌دارنده مخزن و Codex | **وضعیت:** observed

مالک پس از گزارش بازبینی مستقل و موفقیت CI، ادغام PR ۲۱ نسخه 96a7e39a72f9d7af4d1b41314b57a79c97c4e258 و تصویب G4 و شروع T-081 را صریحاً تأیید کرد. ادغام df0beb2e18397066a32170604f2fd5459cdf1079 هر دو کامیت را حفظ کرد؛ CI اصلی و Pages موفق بودند. ده AC کیفیتی Must باز و G5/G6 در انتظار شواهد خود هستند.

**کار:** T-080، T-081 | **شواهد:** [11-testing/code-quality-report.md](../11-testing/code-quality-report.md)، [11-testing/test-report.md](../11-testing/test-report.md)، [tests/README.md](../tests/README.md)، [history/decisions.md](decisions.md)

## EVT-082 | 2026-12-21 | آزمون بیست درخواست هم‌زمان ثبت‌نام و پرداخت
**نوع:** review | **فاعل:** Codex، مهندس آزمون | **وضعیت:** observed

MariaDB جداگانه با داده مصنوعی. یک رزرو و نوزده رد ظرفیت؛ بیست پاسخ پرداخت موفق با یک پرداخت و رسید. زمان آزادسازی تا جمع‌آوری پاسخ به ترتیب ۳٫۲۵۸ و ۰٫۴ ثانیه. شاخه T-070 پس از احراز ادغام در main و نبود worktree وابسته جمع شد. T-081 و G5 باز هستند.

**کار:** T-081 | **شواهد:** [11-testing/test-report.md](../11-testing/test-report.md)، [04-requirements/traceability.csv](../04-requirements/traceability.csv)

## EVT-083 | 2026-12-21 | آزمون جامع دفاعی، بار، بازیابی و بومی‌سازی
**نوع:** review | **فاعل:** Codex، مهندس آزمون | **وضعیت:** observed

۲ آزمون متمرکز جدید ۲۵۷ وارسی موفق، مرورگر دو زبانه ۱۲ حالت موفق، بازیابی SQL و فایل با دفتر حذف موفق، حریم داده نمونه مصنوعی و توقف منفی موفق. آزمون بار ۵۰ کاربر/۱۰۰۰ اثر، ۱۲۴۶ پاسخ ۲۰۰ و p95 ۲۶٫۶۴۲ ثانیه؛ هدف ناموفق. TLS غیرمحلی و دسترس‌پذیری دستی باز است. G5 در انتظار تعیین تکلیف موارد و تأیید مسئول آزمون است.

**کار:** T-081، T-100، T-102 | **شواهد:** [11-testing/test-report.md](../11-testing/test-report.md)، [11-testing/defects.md](../11-testing/defects.md)، [04-requirements/traceability.csv](../04-requirements/traceability.csv)

## EVT-084 | 2026-12-26 | بار چندفرایندی و بررسی دوطرفهٔ تمرکز
**نوع:** review | **فاعل:** Codex، مهندس آزمون | **وضعیت:** observed

روی 30d3c78 با پایگاه مستقل و داده مصنوعی، 6695 درخواست در پروفایل ده‌دقیقه‌ای ثبت شد. در اجرای هشت‌فرایندی محلی p95 برابر 7.808 ثانیه شد. هدف بار احراز نشد. مرور دستی دسترس‌پذیری و TLS مقصد (T-090) بازند. G5 در انتظار بررسی مسئول آزمون است. در مرورگر، پیام‌های چهار خطای فرم ارسال در هر زبان به فیلد مربوط متصل بودند.

**کار:** T-081، T-100، T-102 | **شواهد:** [11-testing/test-report.md](../11-testing/test-report.md)، [11-testing/defects.md](../11-testing/defects.md)، [04-requirements/traceability.csv](../04-requirements/traceability.csv)

## EVT-085 | 2026-12-26 | تحلیل زمان پاسخ و خطاهای نمایش مقاله برای G5
**نوع:** review | **فاعل:** Codex، مهندس آزمون | **وضعیت:** observed

بررسی کد روی 5b6c235 دو بار خواندن اطلاعات انتشار و سیاست را نشان داد. رقابت در کش Blade فرضیهٔ قابل بررسی است. بازبینی به شواهد ثبت‌شده محدود بود. تصمیم مسئول آزمون و مالک باز است.

**کار:** T-081، T-100، T-102 | **شواهد:** [11-testing/test-report.md](../11-testing/test-report.md)، [management/gates.md](../management/gates.md)، [04-requirements/traceability.csv](../04-requirements/traceability.csv)

## EVT-086 | 2026-12-26 | کاهش خواندن‌های مقاله و ردیابی پاسخ‌های خطادار
**نوع:** review | **فاعل:** Codex، مهندس آزمون | **وضعیت:** observed

اصلاح خواندن مقاله و ثبت شناسهٔ خطا در 6978c8b با ۶۴ آزمون Feature و ۱۲۰۴ وارسی موفق بررسی شد. نتیجهٔ بار EVT-084 ناموفق است. شاهد TLS مستقل و کنترل دستی دسترس‌پذیری بازند. G5 pending. درس آزمون، تفکیک شواهد تعداد خواندن و ردیابی خطا از سنجش زمان پاسخ است.

**کار:** T-081، T-100، T-102 | **شواهد:** [11-testing/test-report.md](../11-testing/test-report.md)، [src/tests/Feature/PapersTest.php](../src/tests/Feature/PapersTest.php)، [src/tests/Feature/PaperErrorContextTest.php](../src/tests/Feature/PaperErrorContextTest.php)

## EVT-087 | 2026-12-26 | تغییر موقت اولویت به یادگیری و توقف آزمون بار
**نوع:** decision | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

مالک خواست شواهد قبلی حفظ شوند و تکمیل درگاه به اولویت جاری برسد. در P-07 دو برش تحویل شده و T-072 طبق EVT-078 در انتظار G5 است. نمای مرحله اکنون تحویل جزئی را از وظایف فرزند استخراج می‌کند.

**کار:** T-081، T-102 | **شواهد:** [management/project.json](../management/project.json)، [11-testing/test-report.md](../11-testing/test-report.md)، [11-testing/defects.md](../11-testing/defects.md)

## EVT-088 | 2026-12-26 | تدوین هفت درس از آزمایش معماری تا سنجش کیفیت برای مرور انسانی
**نوع:** delivery | **فاعل:** Codex، نویسنده آموزشی | **وضعیت:** observed

تا EVT-086 شواهد محصول در خط زمانی موجود بود و فصل مطالعه در آزمایش اولیه متوقف می‌شد. هفت درس با تصاویر آرشیوی، نمودارهای آموزشی، قطعه‌های نسخه‌دار، بررسی بازخورد محدود مالک و تمرین پژوهشی به مسیر افزوده شد. EVT-087 اثر تصمیم توقف بار بر تفسیر شواهد را نشان می‌دهد. ارزیابی خوانندهٔ تازه در انتظار اجراست. مرور فنی در Edge در دو عرض ۳۹۰ و ۱۴۴۰ انجام شد. هر پنج تصویر بار گرفت و هشت پاسخ باز شد. آزمون پیوند رفت‌وبرگشت ۵۱ رخداد موفق شد. بازخورد خوانندهٔ تازه هنوز ثبت نشده است.

**کار:** T-102، T-100 | **شواهد:** [handbook/09-product-case.md](../handbook/09-product-case.md)، [handbook/08-audit-to-prototype-case.md](../handbook/08-audit-to-prototype-case.md)، [13-evaluation/observations.csv](../13-evaluation/observations.csv)، [07-prototypes/ux-review.md](../07-prototypes/ux-review.md)

## EVT-089 | 2026-12-27 | تغییر اولویت به T-072 و ارجاع وابستگی G5 برای تصمیم
**نوع:** planning | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

مالک اولویت را به سه قابلیت Should در T-072 داد. T-070 و T-071 تکمیل و G3 تصویب شده‌اند. طبق EVT-078 شروع برش به G5 وابسته است. CR-003 برای تقدم محدود این سه قابلیت در انتظار تصمیم مالک است. کد محصول و آزمون‌های این برش پس از تعیین اختیار آغاز می‌شوند.

**کار:** T-072 | **شواهد:** [history/decisions.md](decisions.md)، [management/project.json](../management/project.json)، [management/workflow.md](../management/workflow.md)

## EVT-090 | 2026-12-27 | تأیید CR-003 و آغاز سه قابلیت مصوب T-072
**نوع:** decision | **فاعل:** مالک پروژه و Codex | **وضعیت:** observed

CR-003 با تأیید مستقیم مالک فقط ثبت ورود، گواهی حضور و صادرات نشر را پیش از G5 مجاز کرد. FR-REV-009/010 و FR-WKS-001 به آینده موکول شدند. G5 باز و اجرای بار متوقف است.

**کار:** T-072 | **شواهد:** [history/decisions.md](decisions.md)، [09-design/extensions/management.md](../09-design/extensions/management.md)، [10-specifications/extensions/management.md](../10-specifications/extensions/management.md)

## EVT-091 | 2026-12-28 | تحویل حضور، گواهی و بسته نشر برای بازبینی
**نوع:** delivery | **فاعل:** Codex | **وضعیت:** observed

سه قابلیت CR-003 در d869864 برای بازبینی مستقل و مالک آماده‌اند. شش معیار عملکردی شاهد دارند. سه Could معوق، G5 باز و آزمون بار متوقف است. در اجرای ایزوله، نمایش مقاله پیش از فایل نهایی اصلاح و تمام DecisionTest دوباره اجرا شد. شواهد ۶۰ آزمون دیگر حفظ شدند.

**کار:** T-072 | **شواهد:** [src/tests/Feature/RegistrationTest.php](../src/tests/Feature/RegistrationTest.php)، [src/tests/Feature/DecisionTest.php](../src/tests/Feature/DecisionTest.php)، [11-testing/test-report.md](../11-testing/test-report.md)، [04-requirements/traceability.csv](../04-requirements/traceability.csv)، [12-deployment/dev-run.md](../12-deployment/dev-run.md)
