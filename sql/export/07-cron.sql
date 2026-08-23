-- ════════════════════════════════════════════════════════════════
--  jobهای pg_cron  (اعلان‌های خودکار)
--  ⚠️ زمان‌ها UTC هستند. تهران = UTC + 3:30
--     ساعت ۹ صبح تهران  →  '30 5 * * *'
--     ساعت ۹ شب تهران   →  '30 17 * * *'
-- ════════════════════════════════════════════════════════════════
SELECT jobid, jobname, schedule, command, nodename, active
FROM cron.job
ORDER BY jobid;

-- ─── تولید دستور بازسازی: ───
SELECT 'SELECT cron.schedule(' || quote_literal(jobname) || ', '
       || quote_literal(schedule) || ', ' || quote_literal(command) || ');' AS ddl
FROM cron.job WHERE active
ORDER BY jobid;

-- ─── تاریخچه‌ی اجرا (برای دیباگ اینکه cron کار کرده یا نه): ───
-- SELECT * FROM cron.job_run_details ORDER BY start_time DESC LIMIT 30;
