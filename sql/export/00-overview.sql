-- ════════════════════════════════════════════════════════════════
--  نمای کلی — اول این را بزن تا ببینی چه داری
-- ════════════════════════════════════════════════════════════════

-- جدول‌ها + تعداد ستون + وضعیت RLS + تعداد تقریبی ردیف
SELECT
  c.relname                                   AS جدول,
  (SELECT count(*) FROM pg_attribute a
    WHERE a.attrelid=c.oid AND a.attnum>0 AND NOT a.attisdropped) AS ستون,
  c.relrowsecurity                            AS rls,
  (SELECT count(*) FROM pg_policies p
    WHERE p.schemaname='public' AND p.tablename=c.relname)        AS policy_ها,
  c.reltuples::bigint                         AS ردیف_تقریبی
FROM pg_class c
JOIN pg_namespace n ON n.oid=c.relnamespace
WHERE n.nspname='public' AND c.relkind='r'
ORDER BY c.relname;

-- توابع
-- SELECT proname, prosecdef AS security_definer FROM pg_proc
-- WHERE pronamespace='public'::regnamespace ORDER BY proname;

-- extensionهای فعال
-- SELECT extname, extversion FROM pg_extension ORDER BY extname;
