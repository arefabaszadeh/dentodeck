# ۴. استقرار روی cPanel

## هاست فعلی

| مورد | مقدار |
|---|---|
| سرویس | hostdl — سرور `ir16` |
| IP ثابت | `185.120.222.153` |
| دامنه | `flashcard.dentocourse.ir` |
| مسیر فایل‌ها | `public_html/` (ریشه‌ی همان ساب‌دامنه) |

---

## چه چیزی کجا می‌رود

محتویات پوشه‌ی `public/` این مخزن، **مستقیم** در ریشه‌ی `public_html` می‌روند:

```
public_html/
├── index.html
├── admin.html
├── payment-callback.html
├── manifest.json
├── sw.js
├── pay-create.php
├── pay-verify.php
├── pay-test.php
├── upload.php
├── icon-192.png          ← در مخزن نیست، روی هاست هست
├── icon-512.png          ← همان
└── uploads/              ← upload.php خودش می‌سازد
```

⚠️ `sw.js` و `manifest.json` **باید در ریشه باشند**، نه در زیرپوشه.
اگر در زیرپوشه بگذاری، Service Worker فقط همان زیرپوشه را کنترل می‌کند و PWA می‌شکند.

---

## روش آپلود (مهم)

**❌ کپی/پیست در File Editor کار نمی‌کند** برای `index.html` و `admin.html`.
ModSecurity هاست، بدنه‌های بزرگ حاوی JS را بلاک می‌کند و خطای 403 می‌دهد.

**✅ روش درست:**
```
cPanel → File Manager → وارد public_html شو → دکمه‌ی Upload
→ فایل را از کامپیوتر انتخاب کن → Overwrite existing file را بزن
```

برای فایل‌های کوچک (`sw.js`, `manifest.json`, PHPها) ادیتور مشکلی ندارد.

---

## بعد از هر آپلود

1. `APP_VERSION` را در `index.html` خط ۱۱۰۱ بالا برده باشی
2. سایت را در **پنجره‌ی Incognito** باز کن — نه تب معمولی
3. اگر باز هم تغییر را ندیدی:
   - DevTools → Application → Service Workers → **Unregister**
   - DevTools → Application → Storage → **Clear site data**
   - Hard reload (`Ctrl+Shift+R`)

---

## تنظیم اولیه روی یک هاست جدید

### گام ۱ — دامنه و SSL
- ساب‌دامنه بساز
- SSL رایگان (Let's Encrypt) را از AutoSSL فعال کن
- ⚠️ بدون HTTPS: Service Worker کار نمی‌کند، Web Push کار نمی‌کند، درگاه هم قبول نمی‌کند

### گام ۲ — چک کن PHP به بیرون دسترسی دارد
`pay-test.php` را آپلود کن و در مرورگر باز کن:
```
https://دامنه‌ات/pay-test.php
```
انتظار:
```json
{ "curl_enabled": true,
  "zibal":    { "ok": true },
  "supabase": { "ok": false },   ← طبیعی است
  "google":   { "ok": true } }
```
اگر `zibal.ok = false` بود → به پشتیبانی هاست بگو `curl` به `gateway.zibal.ir` باز شود.

### گام ۳ — کلیدها را عوض کن
| فایل | خط | چه چیزی |
|---|---|---|
| `pay-create.php` | ۱۲ | `$ZIBAL_MERCHANT` |
| `pay-create.php` | ۱۳ | `$APP_URL` ← دامنه‌ی جدید |
| `pay-verify.php` | ۷ | `$ZIBAL_MERCHANT` |
| `upload.php` | ۲۰ | `$SECRET` |
| `index.html` | ۳۴۸۲ | `C2C_UPLOAD_KEY` ← **باید با `$SECRET` بالا یکی باشد** |
| `index.html` | ۱۱۰۲–۱۱۰۳ | `SUPABASE_URL` / `SUPABASE_KEY` |
| `admin.html` | (همان دو ثابت) | `SUPABASE_URL` / `SUPABASE_KEY` |
| `payment-callback.html` | (همان دو ثابت) | `SUPABASE_URL` / `SUPABASE_KEY` |
| `index.html` | ۳۷۰۹ | `VAPID_PUBLIC_KEY` |
| `manifest.json` | — | نام، رنگ، آیکون‌ها |

برای ساخت `$SECRET` جدید: یک رشته‌ی هگز ۴۸ کاراکتری تصادفی.

### گام ۴ — آیکون‌ها
`icon-192.png` و `icon-512.png` را در ریشه بگذار. اینها در مخزن نیستند.

### گام ۵ — ادرس بازگشت درگاه
در پنل زیبال، callback باید `https://دامنه‌ات/payment-callback.html` باشد.

---

## مهاجرت به سوپابیس دیگر (مثلاً self-host آروان‌کلود)

**فقط دو ثابت در سه فایل عوض می‌شوند:**

```js
const SUPABASE_URL = 'https://...';
const SUPABASE_KEY = '...';   // anon key
```

فایل‌ها: `index.html` · `admin.html` · `payment-callback.html`

قبلش مطمئن شو دیتابیس مقصد کامل بازسازی شده — [docs/03-schema-export.md](03-schema-export.md)

### سرور آروان‌کلود (آماده‌سازی)
| مورد | مقدار |
|---|---|
| IP | `188.121.118.232` |
| OS | Ubuntu 24.04 + Docker |

⚠️ سرورهای ایرانی به مخازن خارجی دسترسی ندارند. حتماً از میرور آروان استفاده کن:
- APT: `mirror.arvancloud.ir`
- Docker: `docker.arvancloud.ir`

بدون این، `apt update` و `docker pull` شکست می‌خورند.
