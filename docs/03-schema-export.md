# ۳. استخراج و بکاپ دیتابیس ⭐

## چرا این مهم‌ترین سند است

الان **کل ساختار دیتابیس فقط در یک جا وجود دارد: سرورهای سوپابیس**.
کدهای HTML/PHP در گیت‌هاب‌اند، ولی جدول‌ها، RPCها، policyها و triggerها هیچ نسخه‌ی
پشتیبانی خارج از سوپابیس ندارند.

اگر پروژه‌ی سوپابیس پاک شود یا دسترسی از دست برود، **از صفر باید بازسازی شود.**
همچنین برای ساخت نسخه‌ی مشتری جدید، این فایل‌ها همان چیزی‌اند که لازم داری.

**این کار یک بار انجام می‌شود و حدود ۲۰ دقیقه وقت می‌گیرد. همین الان انجامش بده.**

---

## روش: کوئری در SQL Editor

چون محیط لوکال و `pg_dump` نداری، از کوئری‌هایی استفاده می‌کنیم که خودِ Postgres
کد SQL هر چیز را برای ما تولید می‌کند.

### مراحل

برای هر فایل داخل `sql/export/`:

1. باز کن: Supabase Dashboard → **SQL Editor** → New query
2. محتوای فایل را کپی کن و Run بزن
3. خروجی را انتخاب کن → **Download CSV** (یا کپی کن)
4. محتوای ستون خروجی را در فایل متناظر داخل `sql/schema/` بریز

| کوئری | فایل خروجی که باید بسازی |
|---|---|
| `01-tables.sql` | `sql/schema/01-tables.sql` |
| `02-constraints.sql` | `sql/schema/02-constraints.sql` |
| `03-indexes.sql` | `sql/schema/03-indexes.sql` |
| `04-functions.sql` | `sql/schema/04-functions.sql` |
| `05-triggers.sql` | `sql/schema/05-triggers.sql` |
| `06-rls.sql` | `sql/schema/06-rls.sql` |
| `07-cron.sql` | `sql/schema/07-cron.sql` |

**ترتیب اجرای بازسازی هم دقیقاً همین ۱ تا ۷ است.**

---

## داده‌های تنظیماتی (نه داده‌ی کاربران)

این جدول‌ها محتوای تنظیماتی دارند و باید بکاپ شوند:

| جدول | چرا |
|---|---|
| `specialties` | ساختار محتوا |
| `decks` | ساختار محتوا |
| `plans` | پلن‌های اشتراک و قیمت‌ها |
| `coin_rules` | قوانین سکه |
| `rewards` | جوایز |
| `app_settings` | متن‌ها و تنظیمات اپ |

**روش:** Table Editor → جدول را باز کن → منوی سه‌نقطه → **Export as CSV**
→ در `sql/data/` بگذار.

⚠️ جدول‌های `profiles`، `payment_requests`، `subscriptions`، `manual_payments`،
`push_subscriptions` **داده‌ی شخصی کاربران** دارند — اینها را در گیت‌هاب نگذار.
(در `.gitignore` بلاک شده‌اند.)

برای `cards` و `quiz_questions` (که ممکن است هزاران ردیف باشند) از همان Export as CSV
استفاده کن ولی جداگانه و خارج از گیت نگه دار — حجم زیاد است.

---

## بکاپ خودکار سوپابیس

بررسی کن: Dashboard → **Database → Backups**
- در پلن Free بکاپ روزانه‌ی خودکار نیست
- در پلن Pro هست (۷ روز نگهداری)

اگر روی Free هستی، همین استخراج دستی تنها بکاپ توست. هر چند ماه یک‌بار تکرارش کن.

---

## بازسازی روی یک سوپابیس جدید (یا self-host آروان)

```
۱. پروژه‌ی جدید بساز
۲. Extensionها را فعال کن:  pg_cron, pgcrypto, uuid-ossp
۳. sql/schema/01-tables.sql   را اجرا کن
۴. sql/schema/02-constraints.sql
۵. sql/schema/03-indexes.sql
۶. sql/schema/04-functions.sql
۷. sql/schema/05-triggers.sql
۸. sql/schema/06-rls.sql
۹. sql/schema/07-cron.sql        (زمان‌ها را چک کن — UTC)
۱۰. CSVهای sql/data/ را با Table Editor → Import ببر بالا
۱۱. Edge Functionها را دوباره deploy کن + Secretها را ست کن
۱۲. SUPABASE_URL و SUPABASE_KEY را در سه فایل عوض کن (docs/04-deploy.md)
```

---

## چک‌لیست سلامت بعد از بازسازی

```sql
-- تعداد جدول‌ها (باید ~۲۵ باشد)
SELECT count(*) FROM pg_tables WHERE schemaname='public';

-- تعداد توابع (باید ~۲۵+ باشد)
SELECT count(*) FROM pg_proc WHERE pronamespace='public'::regnamespace;

-- جدول‌هایی که RLS ندارند (باید خالی یا خیلی کم باشد)
SELECT relname FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
WHERE n.nspname='public' AND c.relkind='r' AND NOT c.relrowsecurity;

-- جدول‌هایی که RLS دارند ولی هیچ policy ندارند (خطرناک: هیچ‌کس دسترسی ندارد)
SELECT c.relname FROM pg_class c
JOIN pg_namespace n ON n.oid=c.relnamespace
WHERE n.nspname='public' AND c.relkind='r' AND c.relrowsecurity
  AND NOT EXISTS (SELECT 1 FROM pg_policies p WHERE p.tablename=c.relname AND p.schemaname='public');
```
