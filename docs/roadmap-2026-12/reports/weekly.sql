-- T-005: weekly report queries (MySQL 8). Same logic as app/Services/Analytics/FunnelReportService.php.
-- Run: docker exec -i lg-php php artisan db:... or any MySQL client. Set the week first:
SET @from = '2026-11-24 00:00:00';          -- Monday 00:00, Asia/Ho_Chi_Minh (DB stores app-timezone timestamps)
SET @to   = DATE_ADD(@from, INTERVAL 7 DAY);

-- Test data: e-mails at yopmail.com, *.invalid, example.* are excluded everywhere.

-- 1. Sign-ups by week and verification rate (last 12 weeks)
SELECT YEARWEEK(created_at, 3) AS iso_week, COUNT(*) AS signups, SUM(is_verified = 1) AS verified,
       ROUND(SUM(is_verified = 1) / COUNT(*), 3) AS verify_rate
FROM customers
WHERE created_at >= DATE_SUB(@to, INTERVAL 12 WEEK)
  AND NOT (email LIKE '%@yopmail.com' OR email LIKE '%.invalid' OR email LIKE '%@example.%')
GROUP BY iso_week ORDER BY iso_week;

-- 2. Orders by status and revenue per day (paid = processing/completed), in the base currency (USD, T-103)
SELECT DATE(created_at) AS day, status, base_currency_code AS currency, COUNT(*) AS orders, SUM(base_grand_total) AS amount
FROM orders
WHERE created_at >= @from AND created_at < @to
  AND NOT (customer_email LIKE '%@yopmail.com' OR customer_email LIKE '%.invalid' OR customer_email LIKE '%@example.%')
GROUP BY day, status, currency ORDER BY day, status;

-- 3. AI runs by tool and status, users and cost
SELECT tool_type, status, COUNT(*) AS runs, COUNT(DISTINCT customer_id) AS users, ROUND(SUM(COALESCE(cost_usd, 0)), 4) AS cost_usd
FROM ai_tool_histories
WHERE created_at >= @from AND created_at < @to
GROUP BY tool_type, status ORDER BY runs DESC;

-- 4. Subscriptions by plan and status (paid plans have price > 0); MRR = sum of active paid plan prices
SELECT p.slug AS plan, p.price, us.status, COUNT(*) AS subs
FROM user_subscriptions us JOIN subscription_plans p ON p.id = us.plan_id
GROUP BY p.slug, p.price, us.status ORDER BY p.price DESC, us.status;

SELECT COUNT(*) AS active_paid, SUM(p.price) AS mrr_usd
FROM user_subscriptions us JOIN subscription_plans p ON p.id = us.plan_id
WHERE p.price > 0 AND us.status = 'active' AND us.starts_at < @to AND (us.ends_at IS NULL OR us.ends_at >= @to);

-- 5. Funnel steps (server-side, bots excluded): events and unique visitors
SELECT name, COUNT(*) AS events,
       COUNT(DISTINCT COALESCE(visitor, CONCAT('c', customer_id), CONCAT('e', id))) AS visitors
FROM funnel_events
WHERE created_at >= @from AND created_at < @to
GROUP BY name ORDER BY FIELD(name, 'view_item', 'add_to_cart', 'begin_checkout', 'ai_workspace_view',
    'ai_quota_reached', 'paywall_view', 'subscribe_click', 'subscribe_success');

-- 6. Most viewed source games
SELECT item_id AS slug, COUNT(DISTINCT visitor) AS visitors
FROM funnel_events
WHERE name = 'view_item' AND created_at >= @from AND created_at < @to
GROUP BY item_id ORDER BY visitors DESC LIMIT 10;

-- 7. AI users who hit the quota, and whether they clicked subscribe within 7 days
SELECT q.customer_id, MIN(q.created_at) AS first_quota_hit,
       MAX(s.created_at IS NOT NULL) AS clicked_subscribe
FROM funnel_events q
LEFT JOIN funnel_events s ON s.name = 'subscribe_click' AND s.customer_id = q.customer_id
     AND s.created_at BETWEEN q.created_at AND DATE_ADD(q.created_at, INTERVAL 7 DAY)
WHERE q.name = 'ai_quota_reached' AND q.created_at >= @from AND q.created_at < @to AND q.customer_id IS NOT NULL
GROUP BY q.customer_id;
