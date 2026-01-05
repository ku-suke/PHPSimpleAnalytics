<?php
/**
 * 2026 PHP Analytics CGI Aggregator
 * Run this via cron: php cron_aggregate.php
 */

require_once 'config.php';

if (php_sapi_name() !== 'cli' && !isset($_GET['force_run'])) {
    die('Access Denied. Run via CLI.');
}

echo "Starting Aggregation: " . date('Y-m-d H:i:s') . "\n";

$pdo = get_db_connection();

// 1. Aggregate Daily Stats
$sqlStats = "
    INSERT INTO daily_stats (date, site_id, pageviews, unique_visitors, sessions)
    SELECT 
        DATE(timestamp) as day, 
        site_id,
        COUNT(id) as pv, 
        COUNT(DISTINCT session_id) as uv,
        COUNT(DISTINCT session_id) as sess
    FROM raw_events
    WHERE event_name = 'pageview'
    GROUP BY day, site_id
    ON DUPLICATE KEY UPDATE 
        pageviews = VALUES(pageviews),
        unique_visitors = VALUES(unique_visitors),
        sessions = VALUES(sessions)
";

try {
    $stmt = $pdo->prepare($sqlStats);
    $stmt->execute();
    echo "Updated Daily Stats.\n";
} catch (Exception $e) {
    echo "Error updating Daily Stats: " . $e->getMessage() . "\n";
}

// 2. Aggregate Daily Pages
$sqlPages = "
    INSERT INTO daily_pages (date, site_id, url_hash, url, page_title, pageviews, unique_visitors)
    SELECT 
        DATE(timestamp) as day,
        site_id,
        MD5(url) as u_hash,
        url,
        MAX(page_title) as p_title,
        COUNT(id) as pv,
        COUNT(DISTINCT session_id) as uv
    FROM raw_events
    WHERE event_name = 'pageview'
    GROUP BY day, site_id, u_hash
    ON DUPLICATE KEY UPDATE
        pageviews = VALUES(pageviews),
        unique_visitors = VALUES(unique_visitors),
        page_title = VALUES(page_title)
";

try {
    $stmt = $pdo->prepare($sqlPages);
    $stmt->execute();
    echo "Updated Daily Pages.\n";
} catch (Exception $e) {
    echo "Error updating Pages: " . $e->getMessage() . "\n";
}

// 3. Aggregate Referrers (Acquisition)
$sqlReferrers = "
    INSERT INTO daily_referrers (date, site_id, target_url_hash, source, medium, campaign, pageviews)
    SELECT 
        DATE(timestamp) as day,
        site_id,
        MD5(url) as u_hash,
        IFNULL(source, 'direct') as src,
        IFNULL(medium, 'none') as med,
        IFNULL(campaign, '') as cmp,
        COUNT(id) as pv
    FROM raw_events
    WHERE event_name = 'pageview'
    GROUP BY day, site_id, u_hash, src, med, cmp
    ON DUPLICATE KEY UPDATE
        pageviews = VALUES(pageviews)
";

try {
    $stmt = $pdo->prepare($sqlReferrers);
    $stmt->execute();
    echo "Updated Daily Referrers.\n";
} catch (Exception $e) {
    echo "Error updating Referrers: " . $e->getMessage() . "\n";
}

// 4. Aggregate Custom Events (Detailed)
$sqlEvents = "
    INSERT INTO daily_events (date, site_id, target_url_hash, event_name, event_category, event_label, total_count, total_value)
    SELECT 
        DATE(timestamp) as day,
        site_id,
        MD5(url) as u_hash, -- Context of event
        event_name,
        IFNULL(event_category, '(not set)') as cat,
        IFNULL(event_label, '(not set)') as lbl,
        COUNT(id) as cnt,
        SUM(IFNULL(event_value, 0)) as val
    FROM raw_events
    WHERE event_name != 'pageview'
    GROUP BY day, site_id, u_hash, event_name, cat, lbl
    ON DUPLICATE KEY UPDATE
        total_count = VALUES(total_count),
        total_value = VALUES(total_value)
";

try {
    $stmt = $pdo->prepare($sqlEvents);
    $stmt->execute();
    echo "Updated Daily Events.\n";
} catch (Exception $e) {
    echo "Error updating Events: " . $e->getMessage() . "\n";
}

// 5. Data Cleanup
$days = RAW_DATA_RETENTION_DAYS;
$cleanupSql = "DELETE FROM raw_events WHERE timestamp < NOW() - INTERVAL :days DAY";

try {
    $stmt = $pdo->prepare($cleanupSql);
    $stmt->bindValue(':days', $days, PDO::PARAM_INT);
    $stmt->execute();
    $deleted = $stmt->rowCount();
    echo "Cleaned up $deleted old raw events.\n";
} catch (Exception $e) {
    echo "Error cleaning up: " . $e->getMessage() . "\n";
}

echo "Aggregation Completed.\n";
