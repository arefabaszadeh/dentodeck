<?php
// تست اتصال هاست به سرورهای خارجی
// این فایل رو روی هاست بذار و مستقیم بازش کن:
// https://flashcard.dentocourse.ir/pay-test.php
header('Content-Type: application/json; charset=utf-8');

function testUrl($name, $url, $post = null) {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_CONNECTTIMEOUT => 8,
  ]);
  if ($post !== null) {
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
  }
  $t0 = microtime(true);
  $res = curl_exec($ch);
  $t = round((microtime(true) - $t0) * 1000);
  $err = curl_error($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  return [
    'name' => $name,
    'ok' => ($res !== false && !$err),
    'http_code' => $code,
    'time_ms' => $t,
    'error' => $err ?: null,
    'sample' => $res ? substr($res, 0, 120) : null,
  ];
}

$results = [
  'curl_enabled' => function_exists('curl_init'),
  'zibal'    => testUrl('zibal',    'https://gateway.zibal.ir/v1/request', json_encode(['merchant'=>'test','amount'=>1000])),
  'supabase' => testUrl('supabase', 'https://ypzupqhfyrjmykrnrwvh.supabase.co/auth/v1/health'),
  'google'   => testUrl('google',   'https://www.google.com'),
];

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
