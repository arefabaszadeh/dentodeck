# ۵. پرداخت — زیبال

## پیکربندی

| مورد | مقدار |
|---|---|
| درگاه | زیبال (`gateway.zibal.ir`) |
| Merchant | `6a4282d629191d3358e57b0a` |
| Callback | `https://flashcard.dentocourse.ir/payment-callback.html` |
| واحد ارسالی به زیبال | **ریال** |

> قیمت‌ها در جدول `plans` هم به ریال ذخیره می‌شوند. در UI برای نمایش تومان تقسیم بر ۱۰ می‌شوند.
> اگر جایی قیمت ۱۰ برابر یا یک‌دهم شد، اول همین را چک کن.

---

## جریان کامل پرداخت

```
۱. کاربر پلن را انتخاب می‌کند (index.html)
      ↓
۲. مرورگر → Supabase: ردیف در payment_requests می‌سازد (status: pending)
      ↓
۳. مرورگر → pay-create.php  { amount (ریال), orderId, description }
      ↓
۴. pay-create.php → zibal /v1/request
      ↓
۵. زیبال → trackId  →  PHP → مرورگر  { trackId, payUrl }
      ↓
۶. مرورگر: trackId را در payment_requests ذخیره می‌کند
      ↓
۷. redirect به  gateway.zibal.ir/start/{trackId}
      ↓
۸. کاربر پرداخت می‌کند
      ↓
۹. زیبال → payment-callback.html?trackId=...&success=...
      ↓
۱۰. callback → pay-verify.php  { trackId }
      ↓
۱۱. pay-verify.php → zibal /v1/verify  →  { success, amount, refNumber }
      ↓
۱۲. ❗ اگر verify موفق بود، **مرورگر** اشتراک را در Supabase فعال می‌کند
      (PHP نمی‌تواند — به سوپابیس دسترسی ندارد)
```

---

## قوانینی که با خون به دست آمده‌اند

### ۱. `verify` منبع حقیقت است، نه پارامتر `success` در URL
پارامتر `success=1` در آدرس بازگشتی قابل جعل است.
**فقط وقتی اشتراک فعال شود که `pay-verify.php` بگوید `success: true`.**

### ۲. کد ۲۰۱ هم موفق است
```
100 = تأیید موفق
201 = قبلاً تأیید شده  ← این هم موفق است!
```
اگر ۲۰۱ را ناموفق حساب کنی، کاربری که صفحه‌ی callback را دوباره باز کند
اشتراکش فعال نمی‌شود. در `pay-verify.php` هر دو قبول شده‌اند.

### ۳. مسابقه‌ی نشست (session race) در callback
وقتی `payment-callback.html` باز می‌شود، ممکن است supabase-js هنوز نشست را از
localStorage نخوانده باشد. **قبل از هر کوئری، منتظر `getSession()` بمان.**
وگرنه گاهی «کاربر لاگین نیست» می‌دهد و اشتراک فعال نمی‌شود.

### ۴. محدودیت CHECK روی ستون plan
جدول `subscriptions` روی نام پلن `CHECK constraint` دارد.
اگر پلن جدیدی در `plans` اضافه کردی، **حتماً constraint را هم آپدیت کن** وگرنه
پرداخت موفق می‌شود ولی درج اشتراک شکست می‌خورد — بدترین حالت ممکن.

### ۵. RLS و پنل ادمین
ادمین برای دیدن تراکنش همه‌ی کاربران به `SECURITY DEFINER` نیاز دارد.
با policy معمولی فقط تراکنش‌های خودش را می‌بیند.

---

## کد تخفیف

جدول `discount_codes` از دو نوع پشتیبانی می‌کند:
- **درصدی** — مثلاً ۲۰٪
- **مبلغی** — مثلاً ۵۰٬۰۰۰ ریال

با سقف استفاده به‌ازای هر کاربر.

**مسیر تخفیف ۱۰۰٪:** اگر بعد از تخفیف قیمت صفر شد، **اصلاً به درگاه نرو**.
مستقیم اشتراک را فعال کن. زیبال مبلغ صفر را قبول نمی‌کند.
(در `pay-create.php` هم `amount <= 0` خطا می‌دهد.)

---

## پرداخت دستی (کارت به کارت)

مسیر جایگزین برای وقتی درگاه مشکل دارد:
```
کاربر: RPC submit_manual_payment  → جدول manual_payments (pending)
ادمین: صفحه‌ی «تراکنش‌ها» → RPC approve_manual_payment / reject_manual_payment
```

---

## دیباگ

| نشانه | اول اینجا را نگاه کن |
|---|---|
| «اتصال به زیبال ناموفق» | `pay-test.php` را باز کن — هاست به بیرون دسترسی دارد؟ |
| «خطای درگاه: کد X» | کد خطای زیبال را در مستنداتشان چک کن (اغلب merchant یا مبلغ) |
| پرداخت موفق ولی اشتراک فعال نشد | کنسول مرورگر در صفحه‌ی callback؛ احتمالاً race نشست یا CHECK constraint |
| قیمت ۱۰ برابر | ریال/تومان قاطی شده |
| trackId گم شد | جدول `payment_requests` را با orderId بگرد |

کوئری مفید:
```sql
SELECT id, user_id, plan, amount, track_id, status, created_at
FROM payment_requests
ORDER BY created_at DESC LIMIT 20;
```
