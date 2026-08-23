-- ════════════════════════════════════════════════════════════════
--  فعال‌سازی RLS + همه‌ی policyها
-- ════════════════════════════════════════════════════════════════

-- بخش ۱ — فعال کردن RLS روی جدول‌ها
SELECT 'ALTER TABLE public.' || quote_ident(c.relname)
       || ' ENABLE ROW LEVEL SECURITY;' AS ddl
FROM pg_class c
JOIN pg_namespace n ON n.oid = c.relnamespace
WHERE n.nspname = 'public' AND c.relkind = 'r' AND c.relrowsecurity
ORDER BY c.relname;

-- بخش ۲ — policyها  (این را جداگانه Run بزن)
SELECT
  'DROP POLICY IF EXISTS ' || quote_ident(policyname)
  || ' ON public.' || quote_ident(tablename) || ';' || E'\n' ||
  'CREATE POLICY ' || quote_ident(policyname)
  || ' ON public.' || quote_ident(tablename)
  || ' AS ' || permissive
  || ' FOR ' || cmd
  || ' TO ' || array_to_string(roles, ', ')
  || coalesce(' USING (' || qual || ')', '')
  || coalesce(' WITH CHECK (' || with_check || ')', '')
  || ';' AS ddl
FROM pg_policies
WHERE schemaname = 'public'
ORDER BY tablename, policyname;
