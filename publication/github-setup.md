# راه‌اندازی مخزن عمومی و ادامه کار پس از Clone

## مالک مخزن: یک بار انجام دهید
1. [چک‌لیست انتشار](README.md) و حقوق نشر را تعیین تکلیف کنید. در GitHub مخزن **خالی** با نام `conference-se-lab` بسازید؛ گزینه README/License/gitignore خودکار را انتخاب نکنید. ابتدا Private برای بازبینی و سپس Public توصیه می‌شود. از مالک واقعی حساب استفاده کنید.
2. ZIP تحویلی را کامل استخراج کنید؛ پوشه پنهان `.git` باید همراه آن باشد. در همان ریشه در PowerShell یا ترمینال اجرا کنید:

```powershell
git status
git log --oneline --decorate --graph --all
git tag --list
git fsck --full
# هویت واقعی خود را برای کامیت‌های بعدی تنظیم کنید
git config --local user.name "Your real contributor name"
git config --local user.email "Your verified email or GitHub noreply address"
# پس از تکمیل بازبینی انتشار و ساخت مخزن خالی:
git remote add origin https://github.com/YOUR-ACCOUNT/conference-se-lab.git
git push -u origin main
git push origin --tags
```

عبارت `YOUR-ACCOUNT` را جایگزین کنید. اگر origin وجود دارد، قبل از تغییر `git remote -v` را بررسی کنید. اگر مخزن مقصد تاریخچه دارد از force push استفاده نکنید. در صورت از دست رفتن `.git`، فایل bundle جداگانه را با `git clone path/to/conference-se-lab-v0.3.bundle conference-se-lab` بازیابی کنید. برای حفظ تاریخچه از آپلود دستی فایل‌ها در رابط وب استفاده نکنید. هویت و تاریخ کامیت‌های import مربوط به آماده‌سازی حاضر است نه مشارکت‌کننده تاریخی.
3. Settings → General: Issues را فعال؛ Settings → Security: گزارش خصوصی آسیب‌پذیری را فعال؛ Actions با دسترسی read-only و بازبینی گردش‌کار. در Rulesets/branch protection برای main، PR، حداقل یک بازبین مستقل، وضعیت موفق بررسی‌های docs و جلوگیری از force push/delete را تنظیم کنید. اگر قابلیت‌ها در طرح حساب موجود نیستند، کنترل را دستی اجرا و مستند کنید. نمونه CODEOWNERS را پس از تخصیص واقعی اعضا فعال کنید. در GitHub Projects یک Board با فیلدهای T-ID، مرحله، گیت، وضعیت و بازبین بسازید؛ `project.json` مرجع اصلی وضعیت است؛ Board و issue تنها نمای همکاری هستند، همگام‌سازی خودکار هنوز وجود ندارد.
4. Settings → Pages → Source: GitHub Actions. پس از بازبینی انتشار، Settings → Secrets and variables → Actions → Variables: متغیر `ENABLE_PUBLIC_PAGES` را با مقدار `true` بسازید. سپس Actions → Publish Persian engineering portal → Run workflow روی main. CI باید سبز شود؛ لینک سایت را از Settings → Pages دریافت کنید. معمولاً الگو `https://YOUR-ACCOUNT.github.io/conference-se-lab/` است (تا deploy تأیید نشده لینک زنده نیست). Pages فقط snapshot فایل‌های commit شده را بدون `.git` و تنظیمات عامل/CI منتشر می‌کند. نام و مجوز و هویت واقعی را در release note نهایی ثبت کنید. از tag موجود `v0.3.0-github-ready` release بسازید؛ اگر قبل از انتشار تغییرات جدیدی دادید، tag جدید با نسخه بعدی بسازید، tag قبلی را جابه‌جا نکنید.

## همکلاسی یا استاد: مرور یا Clone
- مرور ساده: README و درگاه Pages پس از فعال‌سازی. هیچ Python یا نصب دیگری لازم نیست.
- ادامه کار: `git clone https://github.com/YOUR-ACCOUNT/conference-se-lab.git` و `cd conference-se-lab`؛ [نقشه ورود](../onboarding/START.md) را طی کنید. اگر فقط ZIP از GitHub دانلود شود تاریخچه Git دریافت نمی‌شود.
- برای مشارکت بیرونی: fork، clone فورک، شاخه مستقل `work/T-020-requirements-audit` و PR به main مخزن اصلی. برای اعضای دارای دسترسی: branch در همان مخزن. ابتدا `git status` و نسخه مبنا؛ بعد از کار آزمون‌ها و تحویل طبق [CONTRIBUTING](../CONTRIBUTING.md). برای همگام‌سازی fork از upstream و بدون بازنویسی main مشترک استفاده کنید.
- برای عامل: ریشه clone را در ابزار باز کنید و پرامپت زیر را بدهید: «AGENTS.md را بخوان، سپس مسیر نقش و وضعیت پروژه را واقعاً باز کن؛ فقط وظیفه تخصیص‌یافته را طبق گیت‌ها پیش ببر. ابتدا شناسه و محدوده را گزارش کن؛ کد محصول بدون مجوز و گیت لازم ممنوع است.»
- نصب کنترل‌ها: [راهنمای ابزارها](../engineering-tools/README.md). اگر محیط Windows است و `python` در PATH نیست از `py -3` استفاده کنید. Python فقط برای کنترل و تولید نما لازم است.

## منابع رسمی تنظیمات
[Pages](https://docs.github.com/en/pages/getting-started-with-github-pages/configuring-a-publishing-source-for-your-github-pages-site)؛ [CODEOWNERS](https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/about-code-owners)؛ [Citation](https://docs.github.com/en/repositories/managing-your-repositorys-settings-and-features/customizing-your-repository/about-citation-files).
