# DentoDeck — دنتو دِک

اپلیکیشن وب (PWA) فلش‌کارت و مسابقه‌ی دندانپزشکی، فارسی/RTL.

**دامنه‌ی زنده:** https://flashcard.dentocourse.ir
**بخشی از:** Dentocourse (dentocourse.ir)

---

## ⚠️ قبل از هر کاری این را بخوان

این مخزن شامل **کلیدهای واقعی و در حال استفاده** است (merchant زیبال، کلید آپلود، anon key سوپابیس).
**این مخزن باید Private باشد.** جزئیات در [SECURITY.md](SECURITY.md).

---

## این پروژه چیست

یک اپ آموزشی برای دانشجویان و دندانپزشکان با این امکانات:

| بخش | توضیح |
|---|---|
| فلش‌کارت SRS | مرور فاصله‌دار (Spaced Repetition) + حالت مطالعه‌ی آزاد |
| دک و تخصص | دسته‌بندی محتوا در دو سطح: تخصص ← دک ← کارت |
| مسابقه‌ی ۱ به ۱ | matchmaking اتمیک، موتور بازی، مدیریت انصراف |
| سکه و جایزه | سکه‌ی خرج‌شدنی جدا از XP/لِوِل، سقف روزانه، کد دعوت |
| اشتراک و پرداخت | درگاه زیبال + کد تخفیف (درصدی و مبلغی) + پرداخت دستی |
| اعلان | اعلان درون‌برنامه‌ای (polling هر ۶۰ ثانیه) + Web Push واقعی |
| پنل ادمین | ۲۱ صفحه — از آمار فروش تا ایمپورت اکسل |
| PWA | manifest + service worker + بنر نصب |

---

## استک فنی

```
┌─────────────────────────────────────────────┐
│  مرورگر کاربر                                │
│  index.html / admin.html  (وانیلا JS)        │
└───────┬─────────────────────────┬───────────┘
        │                         │
        │ همه‌ی کارهای دیتابیس    │ فقط پرداخت
        │ (auth, RPC, RLS)        │
        ▼                         ▼
┌───────────────────┐   ┌─────────────────────┐
│  Supabase         │   │ هاست cPanel (PHP)   │
│  Postgres + RLS   │   │ pay-create.php      │
│  RPC + Edge Func  │   │ pay-verify.php      │
│  pg_cron          │   │ upload.php          │
└───────────────────┘   └──────────┬──────────┘
                                   ▼
                        ┌─────────────────────┐
                        │  درگاه زیبال        │
                        └─────────────────────┘
```

**قانون طلایی معماری:** PHP هرگز با Supabase حرف نمی‌زند.
دلیل: هاست cPanel ایران به AWS/Supabase دسترسی ندارد. مرورگر کاربر دارد.
هر تغییری در آینده باید این قانون را حفظ کند. توضیح کامل: [docs/01-architecture.md](docs/01-architecture.md)

---

## ساختار مخزن

```
├── public/                  ← دقیقاً همان چیزی که در public_html هاست می‌رود
│   ├── index.html           اپ اصلی کاربر (۴۰۱۴ خط)
│   ├── admin.html           پنل مدیریت (۵۱۹۳ خط)
│   ├── payment-callback.html صفحه‌ی بازگشت از درگاه
│   ├── manifest.json        PWA
│   ├── sw.js                Service Worker + Web Push
│   ├── pay-create.php       ساخت تراکنش در زیبال
│   ├── pay-verify.php       تأیید تراکنش در زیبال
│   ├── pay-test.php         تست دسترسی هاست به اینترنت خارج
│   └── upload.php           آپلود امن تصویر
├── docs/                    ← راهنمای کامل (اینجا شروع کن)
├── sql/
│   ├── export/              کوئری‌های استخراج schema از سوپابیس
│   └── schema/              جای فایل‌های خروجی (فعلاً خالی — باید پر کنی)
└── SECURITY.md
```

---

## از کجا شروع کنم

| اگر می‌خواهی… | برو به |
|---|---|
| بفهمی کل سیستم چطور کار می‌کند | [docs/01-architecture.md](docs/01-architecture.md) |
| **دیتابیس را بکشی بیرون و اینجا ذخیره کنی (فوری)** | [docs/03-schema-export.md](docs/03-schema-export.md) |
| از صفر روی یک هاست جدید راه بیندازی | [docs/04-deploy.md](docs/04-deploy.md) |
| این پروژه را روی گیت‌هاب بگذاری | [docs/09-github.md](docs/09-github.md) |
| نسخه‌ی جدید برای مشتری دیگر بسازی | [docs/10-clone-new-client.md](docs/10-clone-new-client.md) |
| باگی را دیباگ کنی | [docs/08-troubleshooting.md](docs/08-troubleshooting.md) |

### فهرست کامل مستندات

1. [معماری و چراییِ آن](docs/01-architecture.md)
2. [سوپابیس: جدول‌ها، RPCها، Edge Functions](docs/02-supabase.md)
3. [استخراج و بکاپ schema](docs/03-schema-export.md) ⭐ اول این
4. [استقرار روی cPanel](docs/04-deploy.md)
5. [پرداخت زیبال](docs/05-payment.md)
6. [اعلان و Web Push](docs/06-notifications.md)
7. [پنل ادمین](docs/07-admin.md)
8. [عیب‌یابی — باگ‌های تکراری](docs/08-troubleshooting.md)
9. [آپلود روی گیت‌هاب](docs/09-github.md)
10. [کلون کردن برای مشتری جدید](docs/10-clone-new-client.md)

---

## چرخه‌ی کاری استاندارد

```
تغییر در فایل → چک سینتکس → آپلود از File Manager → تست در Incognito
```

نکته‌ی مهم: فایل‌های HTML بزرگ را حتماً با **Upload** در File Manager بفرست،
نه با کپی/پیست در ادیتور cPanel (ModSecurity بلاک می‌کند).

هر تغییر مهم → `APP_VERSION` در `index.html` (خط ۱۱۰۱) را یک عدد بالا ببر.
