<?php
// ════════════════════════════════════════════════════════════
//  DentoDeck — pay-create.php  (فقط زیبال — بدون Supabase)
//  چون هاست به Supabase وصل نمی‌شه، این فایل فقط با زیبال حرف می‌زنه.
//  همه‌ی کارهای دیتابیس رو خود اپ (JS) با Supabase انجام می‌ده.
//
//  کاری که می‌کنه: مبلغ و orderId رو از اپ می‌گیره، به زیبال وصل می‌شه،
//  و trackId + لینک پرداخت رو برمی‌گردونه.
// ════════════════════════════════════════════════════════════

$ZIBAL_MERCHANT = '6a4282d629191d3358e57b0a';
$APP_URL        = 'https://flashcard.dentocourse.ir';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: content-type');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function out($d, $c = 200){ http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$amount  = isset($body['amount']) ? (int)$body['amount'] : 0;   // ریال
$orderId = $body['orderId'] ?? ('order-' . time());
$desc    = $body['description'] ?? 'اشتراک دنتو دِک';

if ($amount <= 0) out(['error' => 'مبلغ نامعتبر'], 400);

$ch = curl_init('https://gateway.zibal.ir/v1/request');
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_TIMEOUT => 15,
  CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
  CURLOPT_POSTFIELDS => json_encode([
    'merchant'    => $ZIBAL_MERCHANT,
    'amount'      => $amount,
    'callbackUrl' => $APP_URL . '/payment-callback.html',
    'description' => $desc,
    'orderId'     => $orderId,
  ], JSON_UNESCAPED_UNICODE),
]);
$zibalRaw = curl_exec($ch);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($zibalRaw === false) out(['error' => 'اتصال به زیبال ناموفق: ' . $curlErr], 502);

$zibal = json_decode($zibalRaw, true);
if (($zibal['result'] ?? 0) != 100) {
  out(['error' => 'خطای درگاه: کد ' . ($zibal['result'] ?? '?') . ' — ' . ($zibal['message'] ?? ''), 'zibal' => $zibal], 400);
}

out([
  'trackId' => (string)$zibal['trackId'],
  'payUrl'  => 'https://gateway.zibal.ir/start/' . $zibal['trackId'],
]);