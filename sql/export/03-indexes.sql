-- ════════════════════════════════════════════════════════════════
--  ایندکس‌ها (به‌جز آنهایی که خودکار از constraint ساخته شده‌اند)
-- ════════════════════════════════════════════════════════════════
SELECT indexdef || ';' AS ddl
FROM pg_indexes i
WHERE i.schemaname = 'public'
  AND NOT EXISTS (
    SELECT 1 FROM pg_constraint c
    JOIN pg_class ic ON ic.oid = c.conindid
    WHERE ic.relname = i.indexname
  )
ORDER BY i.tablename, i.indexname;
