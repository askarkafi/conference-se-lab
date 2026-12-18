# نقشه مصنوعات و تحویل‌های مهندسی

**نسخه زیرساخت:** 0.2 | **تاریخ:** 2026-12-03

این فهرست مکمل [نقشه کار](backlog.md) است و نقش هر نوع مصنوع را نشان می‌دهد. نسخه تاریخی ۰٫۱ محفوظ و مبنای جاری DA/RE در G0 مصوب است. برای وضعیت واقعی معماری، نمونه‌ها، برش‌های محصول و شواهد آنها به [تحویل جاری](../history/handover.md) و project.json مراجعه کنید. جدول مسیرهای پیشنهادی در ادامه راهنمای نوع مصنوع است.

## مصنوعات واقعی موجود و مرجع مطالعه

| شناسه | مصنوع | مسیر معتبر | قالب |
| --- | --- | --- | --- |
| DA-01 | گزارش تحقیق دامنه | [domain-research.md](../03-domain/domain-research.md) | [DA-01](../01-templates/DA-01.md) |
| DA-02 | تحلیل محصولات | [فهرست محصولات](../03-domain/domain-research.md) و [شواهد](../03-domain/evidence.csv) | [DA-02](../01-templates/DA-02.md) |
| DA-03 | کاتالوگ قابلیت | [YAML](../03-domain/feature-catalog.yaml)، [نمای انسانی](../03-domain/feature-catalog.md) | [DA-03](../01-templates/DA-03.md) |
| DA-04 | ماتریس تطبیقی | [CSV](../03-domain/feature-comparison.csv)، [شرح](../03-domain/feature-comparison.md) | [DA-04](../01-templates/DA-04.md) |
| DA-05 | واژه‌نامه | [domain-glossary.md](../03-domain/domain-glossary.md) | [DA-05](../01-templates/DA-05.md) |
| DA-06 | مدل دامنه | [شرح](../03-domain/domain-model.md)، [مدل](../03-domain/domain-model.mmd) | [DA-06](../01-templates/DA-06.md) |
| DA-07 | فرایندهای دامنه | [domain-processes.md](../03-domain/domain-processes.md) | [DA-07](../01-templates/DA-07.md) |
| DA-08 | قواعد کسب‌وکار | [YAML](../03-domain/business-rules.yaml)، [نمای انسانی](../03-domain/business-rules.md) | [DA-08](../01-templates/DA-08.md) |
| RE-01 | چشم‌انداز و محدوده | [vision-and-scope.md](../04-requirements/vision-and-scope.md) | [RE-01](../01-templates/RE-01.md) |
| RE-02 | ذی‌نفعان | [stakeholders.md](../04-requirements/stakeholders.md) | [RE-02](../01-templates/RE-02.md) |
| RE-03 | استخراج | [elicitation.md](../04-requirements/elicitation.md)؛ پاسخ واقعی هنوز ندارد | [RE-03](../01-templates/RE-03.md) |
| RE-04 | نیاز ذی‌نفع | [YAML](../04-requirements/stakeholder-requirements.yaml)، [نمای انسانی](../04-requirements/stakeholder-requirements.md) | [RE-04](../01-templates/RE-04.md) |
| RE-05 | SRS | [YAML](../04-requirements/requirements.yaml)، [SRS](../04-requirements/srs.md) | [RE-05](../01-templates/RE-05.md) |
| RE-06 | مدل نیازمندی | [requirements-models.md](../04-requirements/requirements-models.md)، [state](../04-requirements/submission-state.mmd) | [RE-06](../01-templates/RE-06.md) |
| RE-07 | پذیرش | [YAML](../04-requirements/acceptance-criteria.yaml)، [نمای انسانی](../04-requirements/acceptance-criteria.md) | [RE-07](../01-templates/RE-07.md) |
| RE-08 | ردیابی | [CSV](../04-requirements/traceability.csv)، [شرح](../04-requirements/traceability.md) | [RE-08](../01-templates/RE-08.md) |
| RE-09 | اعتبارسنجی اولیه | [validation-report.md](../04-requirements/validation-report.md) | [RE-09](../01-templates/RE-09.md) |

## مصنوعات آینده (همگی برنامه‌ریزی‌شده مگر راهنمای آموزشی)

| شناسه پیشنهادی | خروجی | زمان/وظیفه | مسیر مقصد یا مرجع قالب |
| --- | --- | --- | --- |
| RE-AUD | ممیزی محتوایی | T-020 | 04-requirements/audit-report.md؛ [قالب](../01-templates/foundation/requirements-audit.md) |
| UX-01 | طرح، نمونه و مرور UX | T-030/031 | [07-prototypes](../07-prototypes/README.md)؛ [قالب](../01-templates/foundation/prototype.md) |
| ARCH-01 | سند مادر معماری | راهنمای آموزشی اولیه موجود؛ تکمیل در T-040 | [فصل معماری](../handbook/04-architecture.md) |
| ARCH-02 | محرک‌ها و ASR | T-040 | 08-architecture/drivers.md؛ [قالب](../01-templates/foundation/asr.md) |
| ARCH-03 | سناریوهای کیفیت | T-040 | بخش drivers؛ همان قالب ASR |
| ARCH-04 | تحلیل گزینه‌ها | T-040 | 08-architecture/options.md؛ [قالب تصمیم](../01-templates/foundation/adr.md) |
| ARCH-05 | SAD | T-042 | 08-architecture/sad.md؛ [قالب](../01-templates/foundation/sad.md) |
| ARCH-06 | نمودار C4 | T-042 | 08-architecture/diagrams/؛ context/container و در صورت نیاز component |
| ARCH-07 | مرزهای ماژول | T-042 | بخش ماژول SAD و نمودار؛ مالکیت داده و وابستگی |
| ARCH-08 | ADR | T-042 و تغییرات | 08-architecture/adr/؛ [قالب](../01-templates/foundation/adr.md) |
| ARCH-09 | معماری داده | T-042 | 08-architecture/data.md؛ بخش داده SAD |
| ARCH-10 | امنیت و مدل تهدید | T-042 | 08-architecture/threat-model.md؛ [قالب](../01-templates/foundation/threat-model.md) |
| ARCH-11 | معماری یکپارچگی | T-042 | 08-architecture/integration.md؛ رابط و خطا |
| ARCH-12 | معماری استقرار | T-042 | 08-architecture/deployment.md؛ قیود و نما |
| ARCH-13 | گزارش PoC | T-041 | 08-architecture/poc-report.md؛ [قالب](../01-templates/foundation/poc.md) |
| ARCH-14 | ارزیابی معماری | T-042 | 08-architecture/evaluation.md؛ [قالب بازبینی](../01-templates/foundation/review.md) |
| ARCH-15 | ردیابی معماری | T-042 | 08-architecture/traceability.csv؛ ASR/ADR/جزء/شاهد |
| DES-01 | طراحی تفصیلی برش | T-050 و هر برش | [09-design](../09-design/README.md)؛ [قالب](../01-templates/foundation/detailed-design.md) |
| SPEC-01 | مشخصات برش | پیش از G3 محلی | [10-specifications](../10-specifications/README.md)؛ [قالب](../01-templates/foundation/feature-spec.md) |
| TEST-01 | راهبرد آزمون | از پالایش | [قالب](../01-templates/foundation/test-strategy.md) |
| TEST-02 | مورد آزمون و oracle | پیش از کد برش | [قالب](../01-templates/foundation/test-case.md) |
| TEST-03 | اجرای آزمون و پذیرش | G4/G5/G6 | [11-testing](../11-testing/README.md)؛ [قالب](../01-templates/foundation/test-report.md) |
| OPS-01 | راهنمای استقرار و انتشار | T-051/T-090 | [12-deployment](../12-deployment/README.md)؛ [قالب](../01-templates/foundation/release.md) |
| EVAL-01 | ارزیابی و درس‌آموخته | T-100/101 | [13-evaluation](../13-evaluation/README.md) |

هر شناسه این جدول سطح نوع مصنوع است؛ نمونه‌های متعدد ADR/TC/CR باید شناسه رکورد مجزا داشته باشند. در بازبینی هر مرحله، خروجی‌های برنامه‌ریزی‌شده، وابستگی‌ها و مرجع حقیقت را هم‌زمان اصلاح کنید. تولید همه فایل‌های جداگانه الزامی نیست اگر اطلاعات به‌صورت کامل، روشن و قابل ردیابی در مصنوع مشترک قرار دارد.
