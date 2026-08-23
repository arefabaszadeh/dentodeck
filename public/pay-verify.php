<?php
// ════════════════════════════════════════════════════════════
//  DentoDeck — pay-verify.php  (فقط زیبال — بدون Supabase)
//  فقط پرداخت رو نزد زیبال تأیید می‌کنه و نتیجه رو برمی‌گردونه.
//  فعال‌سازی اشتراک رو خود اپ (JS) با Supabase انجام می‌ده.
// ════════════════════════════════════════════════════════════

$ZIBAL_MERCHANT = '6a4282d629191d3358e57b0a';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: content-type');
header('Access-Control-Allow-Methods: POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

function out($d, $c = 200){ http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

$body = json_decode(file_get_contents('php://input'), true);
$trackId = $body['trackId'] ?? null;
if (!$trackId) out(['error' => 'trackId نیست'], 400);

$ch = curl_init('https://gateway.zibal.ir/v1/verify');
curl_setopt_array($ch, [
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_POST => true,
  CURLOPT_TIMEOUT => 15,
  CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
  CURLOPT_POSTFIELDS => json_encode(['merchant' => $ZIBAL_MERCHANT, 'trackId' => $trackId]),
]);
$raw = curl_exec($ch);
$curlErr = curl_error($ch);
curl_close($ch);

if ($raw === false) out(['error' => 'اتصال به زیبال ناموفق: ' . $curlErr], 502);

$verify = json_decode($raw, true);
$result = $verify['result'] ?? 0;

// 100 = تأیید موفق، 201 = قبلاً تأیید شده
if ($result == 100 || $result == 201) {
  out([
    'success'  => true,
    'amount'   => $verify['amount'] ?? null,
    'refNumber'=> $verify['refNumber'] ?? null,
    'result'   => $result,
  ]);
}

out(['success' => false, 'error' => 'پرداخت تأیید نشد: ' . ($verify['message'] ?? $result), 'result' => $result], 400);