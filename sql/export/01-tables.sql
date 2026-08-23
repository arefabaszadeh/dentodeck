-- ════════════════════════════════════════════════════════════════
--  استخراج CREATE TABLE همه‌ی جدول‌های public
--  خروجی: ستون ddl را کپی کن → sql/schema/01-tables.sql
-- ════════════════════════════════════════════════════════════════
SELECT
  'CREATE TABLE IF NOT EXISTS public.' || quote_ident(c.relname) || ' (' || E'\n' ||
  string_agg(
    '  ' || quote_ident(a.attname) || ' ' || format_type(a.atttypid, a.atttypmod)
    || coalesce(' DEFAULT ' || pg_get_expr(d.adbin, d.adrelid), '')
    || CASE WHEN a.attnotnull THEN ' NOT NULL' ELSE '' END,
    ',' || E'\n' ORDER BY a.attnum
  )
  || E'\n);' AS ddl
FROM pg_class c
JOIN pg_namespace n  ON n.oid = c.relnamespace
JOIN pg_attribute a  ON a.attrelid = c.oid AND a.attnum > 0 AND NOT a.attisdropped
LEFT JOIN pg_attrdef d ON d.adrelid = c.oid AND d.adnum = a.attnum
WHERE n.nspname = 'public' AND c.relkind = 'r'
GROUP BY c.relname
ORDER BY c.relname;
