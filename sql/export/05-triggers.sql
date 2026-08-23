-- ════════════════════════════════════════════════════════════════
--  تریگرها  (بعد از توابع اجرا شود — تریگر به تابع نیاز دارد)
-- ════════════════════════════════════════════════════════════════
SELECT
  c.relname AS table_name,
  t.tgname  AS trigger_name,
  pg_get_triggerdef(t.oid) || ';' AS ddl
FROM pg_trigger t
JOIN pg_class c     ON c.oid = t.tgrelid
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE NOT t.tgisinternal
  AND n.nspname = 'public'
ORDER BY c.relname, t.tgname;

-- ⚠️ یادآوری باگ قدیمی: trg_log_coins + guard_profile_columns هر دو BEFORE UPDATE
--    بودند و باعث ثبت دوبل در coin_ledger می‌شدند.
--    راه‌حل: unique index + ON CONFLICT DO NOTHING — چک کن هنوز سر جایش باشد.
