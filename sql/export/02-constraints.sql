-- ════════════════════════════════════════════════════════════════
--  کلیدهای اصلی، خارجی، unique و check
--  بعد از 01-tables اجرا شود
-- ════════════════════════════════════════════════════════════════
SELECT
  'ALTER TABLE public.' || quote_ident(rel.relname)
  || ' ADD CONSTRAINT ' || quote_ident(con.conname) || ' '
  || pg_get_constraintdef(con.oid) || ';' AS ddl
FROM pg_constraint con
JOIN pg_class rel     ON rel.oid = con.conrelid
JOIN pg_namespace n   ON n.oid = rel.relnamespace
WHERE n.nspname = 'public'
ORDER BY
  CASE con.contype WHEN 'p' THEN 1 WHEN 'u' THEN 2 WHEN 'c' THEN 3 WHEN 'f' THEN 4 ELSE 5 END,
  rel.relname, con.conname;
