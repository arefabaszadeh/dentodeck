# ۲. سوپابیس — جدول‌ها، RPCها، Edge Functions

## پروژه

| مورد | مقدار |
|---|---|
| URL | `https://ypzupqhfyrjmykrnrwvh.supabase.co` |
| Project Ref | `ypzupqhfyrjmykrnrwvh` |
| anon key | داخل `index.html` خط ۱۱۰۳ |
| service_role key | **فقط** در داشبورد سوپابیس → Settings → API |

جایی که در کد استفاده می‌شود:
- `public/index.html` خط ۱۱۰۲–۱۱۰۳
- `public/admin.html`
- `public/payment-callback.html`

> برای مهاجرت به سرور دیگر (مثلاً نسخه‌ی self-host روی آروان‌کلود)
> فقط همین دو ثابت در این سه فایل عوض می‌شوند. جزئیات: [docs/04-deploy.md](04-deploy.md)

---

## جدول‌ها (استخراج‌شده از کد)

### محتوا
| جدول | کاربرد |
|---|---|
| `specialties` | تخصص‌ها (سطح اول دسته‌بندی)، قابل مرتب‌سازی با drag |
| `decks` | دک‌ها (سطح دوم)، متعلق به یک تخصص |
| `cards` | فلش‌کارت‌ها (سؤال / جواب / موضوع) |
| `user_decks` | ارتباط کاربر با دک (کدام دک‌ها را برداشته) |
| `card_progress` | وضعیت SRS هر کارت برای هر کاربر |
| `card_reports` | گزارش خطای کارت توسط کاربر |
| `quiz_questions` | بانک سؤال مسابقه (۴گزینه‌ای) |

### کاربر و بازی
| جدول | کاربرد |
|---|---|
| `profiles` | پروفایل کاربر (نام، XP، لِوِل، سکه، نقش، کد دعوت) |
| `daily_activity` | فعالیت روزانه (استریک، آمار) |
| `matches` | مسابقه‌های ۱ به ۱ |

### اقتصاد
| جدول | کاربرد |
|---|---|
| `coin_rules` | قوانین کسب سکه (چه کاری چقدر سکه) |
| `coin_claims` | ثبت دریافت سکه (برای سقف روزانه) |
| `coin_ledger` | دفتر کل سکه — تراکنش‌های سکه |
| `coin_log` | لاگ سکه |
| `rewards` | جوایز قابل خرید با سکه |
| `reward_claims` | درخواست دریافت جایزه |
| `reward_codes` | کدهای جایزه |

### پرداخت
| جدول | کاربرد |
|---|---|
| `plans` | پلن‌های اشتراک (قیمت به **ریال** ذخیره می‌شود) |
| `subscriptions` | اشتراک فعال کاربر |
| `payment_requests` | درخواست‌های پرداخت (trackId زیبال) |
| `manual_payments` | پرداخت‌های دستی (کارت به کارت) |
| `discount_codes` | کد تخفیف — درصدی یا مبلغی، با سقف استفاده |

### سیستم
| جدول | کاربرد |
|---|---|
| `notifications` | اعلان‌های درون‌برنامه‌ای |
| `push_subscriptions` | اشتراک‌های Web Push (endpoint مرورگر) |
| `app_settings` | تنظیمات متغیر اپ (متن‌ها، حالت تعمیر و…) |

> ⚠️ **قیمت‌ها در دیتابیس به ریال‌اند.** در UI تقسیم بر ۱۰ می‌شوند تا تومان نشان داده شوند.

---

## RPCها

### فراخوانی‌شده از `index.html` (کاربر)
```
award_review_xp            دادن XP بعد از مرور کارت
claim_coin_rule            دریافت سکه طبق یک قانون
claim_reward               درخواست جایزه
find_match                 ورود به صف مسابقه (اتمیک)
cancel_match_queue         خروج از صف
check_match_status         بررسی وضعیت مسابقه
finish_match               پایان مسابقه
force_finish_match         پایان اجباری (انصراف/تایم‌اوت)
get_match_stats            آمار مسابقات
get_my_notifications       اعلان‌های من
get_my_unread_count        تعداد خوانده‌نشده
mark_all_notifications_read
hide_notification
hide_all_notifications
submit_manual_payment      ثبت پرداخت کارت‌به‌کارت
```

### فراخوانی‌شده از `admin.html`
```
admin_send_notification    ارسال اعلان
admin_update_notification  ویرایش اعلان
admin_delete_notification  حذف اعلان
approve_manual_payment     تأیید پرداخت دستی
reject_manual_payment      رد پرداخت دستی
deck_card_counts           تعداد کارت هر دک (دور زدن محدودیت ۱۰۰۰)
user_stats_summary         خلاصه‌ی آمار کاربران
user_growth                نمودار رشد کاربر
```

### توابع کمکی داخلی (صدا زده نمی‌شوند، ولی وجود دارند)
```
is_current_user_admin()    برای SECURITY DEFINERها
```

> فهرست کامل و **کد واقعی** توابع را با روش [docs/03-schema-export.md](03-schema-export.md) استخراج کن.

---

## Edge Functions

| نام | صدا زده می‌شود از | کار |
|---|---|---|
| `send-push` | `admin.html` (صفحه‌ی ارسال اعلان) | فرستادن Web Push به همه یا یک کاربر |
| `admin-set-password` | `admin.html` (ویرایش کاربر) | تغییر رمز کاربر با service_role |

هر دو با هدر `Authorization: Bearer <access_token>` صدا زده می‌شوند و
باید داخل خودشان چک کنند که کاربر ادمین است.

**Secrets مورد نیاز:**
- `send-push` → VAPID public + private key، subject
- `admin-set-password` → `SUPABASE_SERVICE_ROLE_KEY`

جای تنظیم: Supabase Dashboard → Edge Functions → Secrets

---

## pg_cron

برای اعلان‌های خودکار (صفحه‌ی «🤖 اعلان خودکار» در پنل ادمین).

⚠️ زمان‌بندی cron به **UTC** است، نه تهران. برای ساعت ۹ صبح تهران باید `30 5 * * *` بنویسی
(تهران = UTC+3:30).

برای دیدن jobهای فعلی:
```sql
SELECT jobid, jobname, schedule, command, active FROM cron.job ORDER BY jobid;
```

---

## نکات RLS

- هر جدول کاربری RLS دارد و کاربر فقط ردیف‌های `auth.uid()` خودش را می‌بیند
- ادمین با RLS معمولی نمی‌تواند همه را ببیند → از `SECURITY DEFINER` استفاده شده
- برای دیدن policyهای فعلی:
```sql
SELECT tablename, policyname, cmd, roles, qual, with_check
FROM pg_policies WHERE schemaname = 'public' ORDER BY tablename;
```

---

## قواعد نوشتن SQL در این پروژه

همه‌ی مایگریشن‌ها باید **idempotent** باشند (چند بار اجرا شدن خرابی نسازد):

```sql
CREATE OR REPLACE FUNCTION ...
DROP POLICY IF EXISTS ... ; CREATE POLICY ...
CREATE TABLE IF NOT EXISTS ...
CREATE INDEX IF NOT EXISTS ...
ALTER TABLE ... ADD COLUMN IF NOT EXISTS ...
```

چون همه چیز دستی در SQL Editor اجرا می‌شود و ممکن است اشتباهی دوباره Run بزنی.
