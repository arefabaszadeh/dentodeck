# ۸. عیب‌یابی — باگ‌هایی که قبلاً خورده‌ایم

## روش کلی

```
۱. علامت را دقیق ببین (اسکرین‌شات / پیام خطای کنسول)
۲. در Incognito تست کن ← کش SW اولین مظنون است
۳. کنسول مرورگر (F12) را باز کن
۴. کوئری تشخیصی در SQL Editor بزن
۵. تازه بعدش فرضیه بساز
```

**عجله در تشخیص نکن.** الگویی که جواب داده: اول خروجی SQL را ببین، بعد علت را بگو.

---

## جدول علائم

| علامت | علت محتمل | راه‌حل |
|---|---|---|
| تغییر UI اعمال نمی‌شود | کش Service Worker | Incognito → Unregister SW → Clear site data |
| «فقط ۱۰۰۰ ردیف می‌آید» | محدودیت پیش‌فرض سوپابیس | RPC با `GROUP BY` بنویس، نه `.range()` |
| ادمین داده‌ی بقیه را نمی‌بیند | RLS | تابع `SECURITY DEFINER` + `is_current_user_admin()` |
| سکه دو برابر ثبت می‌شود | برخورد trigger | unique index + `ON CONFLICT DO NOTHING` |
| آپلود فایل بزرگ 403 می‌دهد | ModSecurity | با **Upload** در File Manager، نه کپی/پیست |
| قیمت ۱۰ برابر/یک‌دهم | ریال ↔ تومان | DB ریال است، UI تقسیم بر ۱۰ |
| پرداخت موفق، اشتراک فعال نشد | race نشست یا CHECK constraint | callback را در کنسول ببین |
| «اتصال به زیبال ناموفق» | دسترسی هاست | `pay-test.php` |
| push نمی‌رسد | subscription یتیم یا فرمت VAPID | `{sent, failed}` را ببین |
| نوتیف‌ها روی هم می‌نویسند | `tag` تکراری | `tag` باید یکتا باشد |
| اعلان خودکار ۳٫۵ ساعت جابه‌جا | cron به UTC است | تهران = UTC+3:30 |
| push در آیفون نمی‌آید | محدودیت اپل | باید به Home Screen اضافه شده باشد (iOS 16.4+) |
| آپلود تصویر «دسترسی غیرمجاز» | کلید ناهماهنگ | `upload.php` خط ۲۰ = `index.html` خط ۳۴۸۲ |

---

## باگ‌های تاریخی (شرح کامل)

### ۱. ثبت دوبل در دفتر سکه
**چه شد:** تریگرهای `trg_log_coins` و `guard_profile_columns` هر دو `BEFORE UPDATE`
روی `profiles` بودند و در سناریوهایی دو بار شلیک می‌کردند → دو ردیف در `coin_ledger`.

**راه‌حل:** یک unique index روی کلید منطقی تراکنش + `ON CONFLICT DO NOTHING`.

**چطور بفهمی برگشته:**
```sql
SELECT user_id, created_at, amount, reason, count(*)
FROM coin_ledger
GROUP BY 1,2,3,4 HAVING count(*) > 1
ORDER BY created_at DESC LIMIT 20;
```

### ۲. سکه خرج شد، لِوِل افتاد
**چه شد:** سکه‌ی خرج‌شدنی و XP قاطی شده بودند.
**قانون:** سکه و XP/لِوِل **دو سیستم کاملاً جدا** هستند. خرج کردن سکه هرگز نباید
XP یا لِوِل را کم کند.

### ۳. پرداخت موفق ولی درج اشتراک شکست خورد
**چه شد:** پلن جدید در `plans` اضافه شد ولی `CHECK constraint` روی `subscriptions.plan`
آپدیت نشد.
**قانون:** هر بار پلن جدید اضافه کردی، constraint را هم آپدیت کن.
```sql
SELECT conname, pg_get_constraintdef(oid)
FROM pg_constraint
WHERE conrelid = 'public.subscriptions'::regclass AND contype = 'c';
```

### ۴. تکه‌کد در جای اشتباه فرود آمد
**چه شد:** درج دستی CSS/JS در فایل‌های ۵۰۰۰ خطی، در بلوک اشتباه می‌نشست.
**راه‌حل:** پچ‌های جراحی با اسکریپت پایتون + assert یکتایی:
```python
assert html.count(anchor) == 1, f"لنگر {html.count(anchor)} بار پیدا شد، باید ۱ باشد"
html = html.replace(anchor, anchor + new_code)
```
بعد چک سینتکس، بعد تحویل فایل کامل.

---

## چک سینتکس بدون محیط لوکال

قبل از آپلود، بلوک‌های `<script>` را استخراج و با `new Function()` تست کن:

```bash
node -e "
const fs=require('fs');
const h=fs.readFileSync('index.html','utf8');
const blocks=[...h.matchAll(/<script(?![^>]*src=)[^>]*>([\s\S]*?)<\/script>/g)];
blocks.forEach((m,i)=>{
  try{ new Function(m[1]); console.log('بلوک',i,'✅'); }
  catch(e){ console.log('بلوک',i,'❌',e.message); }
});
"
```

---

## کوئری‌های تشخیصی پرکاربرد

```sql
-- آخرین تراکنش‌ها
SELECT id,user_id,plan,amount,track_id,status,created_at
FROM payment_requests ORDER BY created_at DESC LIMIT 20;

-- اشتراک‌های فعال
SELECT count(*) FROM subscriptions WHERE expires_at > now();

-- کاربران بدون پروفایل (یتیم در auth)
SELECT u.id,u.email FROM auth.users u
LEFT JOIN public.profiles p ON p.id=u.id WHERE p.id IS NULL;

-- subscriptionهای push
SELECT count(*) FROM push_subscriptions;

-- مسابقه‌های گیرکرده
SELECT * FROM matches
WHERE status NOT IN ('finished','cancelled')
  AND created_at < now() - interval '1 hour';

-- کندترین کوئری‌ها
SELECT query, calls, mean_exec_time FROM pg_stat_statements
ORDER BY mean_exec_time DESC LIMIT 10;
```
