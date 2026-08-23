<?php
// ════════════════════════════════════════════════════════════════════
//  DentoDeck — upload.php  (آپلود امن تصویر روی هاست)
//  در پوشه‌ی اصلی هاست (کنار admin.html) بذار.
//
//  امنیت:
//   - فقط عکس (jpg/png/webp/gif) می‌پذیره
//   - نوع واقعی فایل رو با getimagesize چک می‌کنه (نه فقط پسوند)
//   - اسم فایل رو کاملاً تصادفی می‌کنه (جلوی overwrite و اجرای اسکریپت)
//   - سقف حجم می‌ذاره
//   - با یه کلید مخفی محافظت می‌شه (فقط پنل ادمین که کلید رو داره می‌تونه آپلود کنه)
// ════════════════════════════════════════════════════════════════════

// ─── تنظیمات ───
// ⚠️ این کلید رو به یه رشته‌ی تصادفی و طولانی عوض کن (همون رو در admin.html هم بذار)
$SECRET = 'cbe4282b9dd621ae147d165c214304543c2bc2c08deb8f15';

$UPLOAD_DIR = __DIR__ . '/uploads';      // پوشه‌ی ذخیره (خودکار ساخته می‌شه)
$PUBLIC_BASE = 'uploads';                 // مسیر عمومی برای URL
$MAX_SIZE = 5 * 1024 * 1024;              // حداکثر ۵ مگابایت
$ALLOWED = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif'];

// ─── CORS (اجازه به دامنه‌ی خودت) ───
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Upload-Key');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function fail($msg, $code = 400) {
  http_response_code($code);
  echo json_encode(['ok'=>false,'error'=>$msg], JSON_UNESCAPED_UNICODE);
  exit;
}

// ─── چک کلید مخفی ───
$key = $_SERVER['HTTP_X_UPLOAD_KEY'] ?? ($_POST['key'] ?? '');
if (!hash_equals($SECRET, $key)) {
  fail('دسترسی غیرمجاز', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('فقط POST');
if (!isset($_FILES['file'])) fail('فایلی ارسال نشد');

$f = $_FILES['file'];
if ($f['error'] !== UPLOAD_ERR_OK) fail('خطا در آپلود (کد '.$f['error'].')');
if ($f['size'] > $MAX_SIZE) fail('حجم فایل بیش از حد مجاز (۵ مگابایت)');
if ($f['size'] <= 0) fail('فایل خالیه');

// ─── چک نوع واقعی فایل (نه فقط پسوند) ───
$info = @getimagesize($f['tmp_name']);
if ($info === false) fail('فایل یک تصویر معتبر نیست');
$mime = $info['mime'] ?? '';
$ext = array_search($mime, $ALLOWED, true);
if ($ext === false) fail('فرمت تصویر مجاز نیست (فقط jpg/png/webp/gif)');

// ─── ساخت پوشه (+ زیرپوشه اختیاری برای دسته‌بندی) ───
$folder = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['folder'] ?? '');
$targetDir = $UPLOAD_DIR;
$publicDir = $PUBLIC_BASE;
if ($folder !== '') {
  $targetDir .= '/' . $folder;
  $publicDir .= '/' . $folder;
}
if (!is_dir($targetDir)) {
  if (!@mkdir($targetDir, 0755, true)) fail('ساخت پوشه ناموفق بود', 500);
}

// ─── اسم تصادفی (جلوی overwrite و اجرای کد) ───
$name = bin2hex(random_bytes(10)) . '_' . time() . '.' . $ext;
$dest = $targetDir . '/' . $name;

// ─── ذخیره ───
if (!move_uploaded_file($f['tmp_name'], $dest)) fail('ذخیره‌ی فایل ناموفق بود', 500);
@chmod($dest, 0644);

// ─── آدرس عمومی ───
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$url = $scheme . '://' . $host . '/' . $publicDir . '/' . $name;

echo json_encode([
  'ok' => true,
  'url' => $url,
  'name' => $name,
  'folder' => $folder,
  'size' => $f['size']
], JSON_UNESCAPED_UNICODE);
