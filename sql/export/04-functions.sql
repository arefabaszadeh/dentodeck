-- ════════════════════════════════════════════════════════════════
--  کد کامل همه‌ی توابع و RPCها  ← مهم‌ترین فایل
--  اگر خروجی خیلی طولانی بود، با WHERE فیلتر کن و چند بار بگیر
-- ════════════════════════════════════════════════════════════════
SELECT
  p.proname AS name,
  CASE p.prosecdef WHEN true THEN 'SECURITY DEFINER' ELSE 'invoker' END AS security,
  pg_get_functiondef(p.oid) || ';' AS ddl
FROM pg_proc p
JOIN pg_namespace n ON n.oid = p.pronamespace
WHERE n.nspname = 'public'
  AND p.prokind IN ('f','p')
ORDER BY p.proname;

-- ─── اگر خروجی برید (truncate شد)، تک‌تک بگیر: ───
-- SELECT pg_get_functiondef(oid) FROM pg_proc
-- WHERE pronamespace='public'::regnamespace AND proname = 'find_match';

-- ─── فهرست ساده برای چک کردن اینکه چیزی جا نمانده: ───
-- SELECT proname, prosecdef FROM pg_proc
-- WHERE pronamespace='public'::regnamespace ORDER BY proname;
