# ۶. اعلان‌ها

دو سیستم مستقل وجود دارد:

| سیستم | کجا دیده می‌شود | وقتی اپ بسته است |
|---|---|---|
| اعلان درون‌برنامه‌ای | زنگوله داخل اپ | ❌ |
| Web Push | نوتیفیکیشن مرورگر/سیستم | ✅ |

پنل ادمین می‌تواند همزمان هر دو را بفرستد (تیک «push» در صفحه‌ی ارسال اعلان).

---

## الف) اعلان درون‌برنامه‌ای

**جدول:** `notifications`

**RPCها:**
```
get_my_notifications        لیست اعلان‌های من
get_my_unread_count         تعداد خوانده‌نشده (برای بج زنگوله)
mark_all_notifications_read
hide_notification           مخفی کردن یکی
hide_all_notifications      مخفی کردن همه
```

**سمت ادمین:**
```
admin_send_notification(p_title, p_body, p_type, p_audience,
                        p_target_role, p_target_user_id, p_link)
admin_update_notification
admin_delete_notification
```

**مخاطب (`p_audience`):** `all` / `user` / بر اساس نقش یا وضعیت اشتراک

### ⚠️ چرا polling و نه Realtime

اپ هر **۶۰ ثانیه** یک بار `get_my_unread_count` را صدا می‌زند.
عمداً از Realtime استفاده نشده تا سهمیه‌ی کانکشن Realtime برای **مسابقه‌ی زنده**
باقی بماند. این را عوض نکن مگر اینکه پلن سوپابیس را ارتقا داده باشی.

---

## ب) Web Push

**جدول:** `push_subscriptions` (endpoint + کلیدهای مرورگر هر دستگاه)

**Edge Function:** `send-push`

**VAPID public key** (در `index.html` خط ۳۷۰۹):
```
BJD6kJ1naIDSHAg7wx8TbuUuT1N6YD6xvGRqyXb4AorSaCuDdqkfZjhLUTJYxrKZSXcjpeIvF2enfvtV-1RNDp4
```
**VAPID private key** فقط در Supabase → Edge Functions → Secrets است. هرگز اینجا نگذارش.

### جریان

```
۱. کاربر اجازه می‌دهد
۲. مرورگر: reg.pushManager.subscribe({ applicationServerKey: VAPID_PUBLIC })
۳. مرورگر: subscription را در push_subscriptions ذخیره می‌کند
۴. ادمین: fetch → /functions/v1/send-push  { title, body, url, target, user_id }
۵. Edge Function: برای هر subscription یک push می‌فرستد
۶. sw.js → رویداد 'push' → showNotification
۷. کلیک کاربر → 'notificationclick' → اپ باز/فوکوس می‌شود
```

خروجی Edge Function: `{ sent, failed }` — در پنل ادمین نمایش داده می‌شود.

---

## دام‌هایی که قبلاً گرفتارشان شدیم

### ۱. کش Service Worker
اگر `sw.js` را عوض کردی و رفتار قدیمی ماند:
DevTools → Application → Service Workers → **Unregister** → hard reload.
همیشه در Incognito تست کن.

### ۲. برخورد `tag` نوتیفیکیشن‌ها
اگر همه‌ی نوتیف‌ها `tag` یکسان داشته باشند، **روی هم می‌نویسند** و کاربر فقط آخری را می‌بیند.
در `sw.js` عمداً `tag: 'dentodeck-' + Date.now()` گذاشته شده. دست نزن.

### ۳. subscriptionهای یتیم
وقتی کاربر مرورگر را پاک می‌کند یا اجازه را برمی‌دارد، ردیف در `push_subscriptions` می‌ماند
ولی endpoint مرده است → کد ۴۱۰ یا ۴۰۴ برمی‌گردد.
**Edge Function باید این ردیف‌ها را حذف کند** وگرنه عدد «ناموفق» مدام بالا می‌رود.

### ۴. فرمت کلید VAPID
کتابخانه‌ی push در Deno معمولاً کلید را به شکل **JWK** می‌خواهد، نه base64url خام.
اگر خطای «invalid key» گرفتی، فرمت را چک کن — نه خود کلید را.

### ۵. زمان cron به UTC است
```
ساعت ۹:۰۰ صبح تهران  →  '30 5 * * *'
ساعت ۹:۰۰ شب تهران   →  '30 17 * * *'
```
اگر اعلان خودکار ۳٫۵ ساعت زودتر/دیرتر رسید، همین است.

### ۶. iOS
Web Push در iOS **فقط وقتی کار می‌کند که اپ به Home Screen اضافه شده باشد** (iOS 16.4+).
در سافاری معمولی کار نمی‌کند. این محدودیت اپل است، باگ ما نیست.

---

## اعلان خودکار

صفحه‌ی «🤖 اعلان خودکار» در پنل ادمین + jobهای `pg_cron`.

برای دیدن وضعیت:
```sql
SELECT jobid, jobname, schedule, active FROM cron.job;
SELECT * FROM cron.job_run_details ORDER BY start_time DESC LIMIT 20;
```
