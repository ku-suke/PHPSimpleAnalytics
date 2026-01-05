<?php
/**
 * 2026 PHP Analytics CGI Tracker
 * Handles incoming tracking requests and stores raw events.
 */

// Include Configuration
require_once 'config.php';

// disable caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// --- CORS Handling ---
// Allow cross-origin requests since the tracker is often on a different subdomain/domain.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = parse_url($origin, PHP_URL_HOST);
$allowed_domains = defined('ALLOWED_DOMAINS') ? ALLOWED_DOMAINS : [];

// If ALLOWED_DOMAINS is empty, allow all (public tracker behavior).
// Otherwise, only allow specified origins.
if (empty($allowed_domains)) {
    header('Access-Control-Allow-Origin: *'); 
} elseif (in_array($host, $allowed_domains)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true'); // Allow cookies if specific origin match
}

// Handle Preflight Options
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Max-Age: 86400');
    exit;
}
// ---------------------

// 1x1 Transparent GIF Data
$gifData = base64_decode('R0lGODlhAQABAGAAACH5BAEAAAAALAAAAAABAAEAAAIOAEAAOw==');

// Helper: Response with GIF or 204
function send_response($format = 'gif') {
    global $gifData;
    if ($format === 'json' || $_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(204);
    } else {
        header('Content-Type: image/gif');
        header('Content-Length: ' . strlen($gifData));
        echo $gifData;
    }
    exit;
}

// 1. Bot Detection
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
if (empty($userAgent) || preg_match('/bot|crawl|spider|slurp|facebookexternalhit/i', $userAgent)) {
    send_response();
}

// 2. Parse Request Data
$data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle Beacon API / POST JSON
    $json = file_get_contents('php://input');
    $data = json_decode($json, true) ?? [];
} else {
    // Handle GET Parameters
    $data = $_GET;
}

// Basic Fields
$url        = $data['url'] ?? '';
$referrer   = $data['ref'] ?? '';
$pageTitle  = $data['title'] ?? '';
$eventName  = $data['type'] ?? 'pageview';
$eventCategory = $data['category'] ?? null;
$eventLabel    = $data['label'] ?? null;
$eventValue    = isset($data['value']) ? floatval($data['value']) : null;

$screenWidth = isset($data['w']) ? intval($data['w']) : null;
$language   = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
$meta       = [];

// --- Source / Medium / Campaign Parsing ---
$source   = 'direct';
$medium   = 'none';
$campaign = '';

// Parse Query String from Target URL
$query = parse_url($url, PHP_URL_QUERY);
parse_str($query ?? '', $queryParams);

// 1. Check Ad Parameters (gclid, etc) -> Auto-detect CPC
// Common Click IDs: gclid (Google), fbclid (Facebook), yclid (Yahoo), msclkid (Bing), ttclid (TikTok)
if (isset($queryParams['gclid'])) {
    $source = 'google'; 
    $medium = 'cpc';
} elseif (isset($queryParams['fbclid'])) {
    $source = 'facebook'; 
    $medium = 'cpc';
} elseif (isset($queryParams['yclid'])) {
    $source = 'yahoo'; 
    $medium = 'cpc';
} elseif (isset($queryParams['msclkid'])) {
    $source = 'bing'; 
    $medium = 'cpc';
} elseif (isset($queryParams['twclid'])) {
    $source = 'twitter'; 
    $medium = 'cpc';
} elseif (isset($queryParams['ttclid'])) {
    $source = 'tiktok'; 
    $medium = 'cpc';
}

// 2. UTM Parameters (Override Ad detection if present, or fill gaps)
if (isset($queryParams['utm_source']))   $source   = $queryParams['utm_source'];
if (isset($queryParams['utm_medium']))   $medium   = $queryParams['utm_medium'];
if (isset($queryParams['utm_campaign'])) $campaign = $queryParams['utm_campaign'];

// 3. Referrer Fallback (If logic is still direct/none)
if ($source === 'direct' && !empty($referrer)) {
    $host = parse_url($referrer, PHP_URL_HOST);
    
    // Check if own domain (internal traffic) - Skip or mark as internal? 
    // Usually analytics ignores internal referrers for Session start, but here we log every hit.
    // Let's just log external referrers as referral.
    
    if ($host) {
        $source = $host;
        $medium = 'referral';

        // Simple Search Engine Detection (Very basic)
        if (preg_match('/(google|yahoo|bing|duckduckgo|baidu)\./i', $host)) {
            $medium = 'organic';
            // Clean up source name e.g. www.google.com -> google
            if (preg_match('/(google|yahoo|bing)/i', $host, $m)) {
                $source = strtolower($m[1]);
            }
        }
        
        // Social Media
        if (preg_match('/(facebook|twitter|t\.co|instagram|pinterest|linkedin|youtube)\./i', $host)) {
            $medium = 'social';
        }
    }
}

// Truncate to DB limits
$source   = substr($source, 0, 100);
$medium   = substr($medium, 0, 50);
$campaign = substr($campaign, 0, 100);

// Extract specific GTM/Custom params if available
foreach ($data as $key => $val) {
    if (strpos($key, 'meta_') === 0) {
        $meta[substr($key, 5)] = $val;
    }
}
$metaJson = json_encode($meta);

// Validate URL (Essential)
if (empty($url)) {
    send_response();
}

// 3. Privacy & Identity Handling

// Helper to get Client IP behind/proxies
function get_client_ip() {
    // Cloudflare
    if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    // Standard Proxy Header
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // X-Forwarded-For can be a comma separated list. The first one is the original client.
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    // Fallback
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

$ipAddress = get_client_ip();

// --- Simple APCu Throttling ---
// Limit requests from same IP to mitigate DB load (e.g. DoS or heavy scanning)
// If APCu is not available, this block is skipped.
if (function_exists('apcu_fetch')) {
    $throttleKey = 'tracker_limit_' . $ipAddress;
    $limit = 60; // Max requests
    $window = 60; // per 60 seconds

    $currentRequests = apcu_fetch($throttleKey);
    
    if ($currentRequests === false) {
        // First hit: set to 1 with TTL
        apcu_store($throttleKey, 1, $window);
    } elseif ($currentRequests >= $limit) {
        // Limit exceeded: Return early (Do not record to DB)
        send_response();
    } else {
        // Increment count
        apcu_inc($throttleKey);
    }
}

// Mask IP (Last octet for IPv4, last 80 bits for IPv6)
if (strpos($ipAddress, '.') !== false) {
    $parts = explode('.', $ipAddress);
    array_pop($parts);
    $parts[] = '0';
    $ipMasked = implode('.', $parts);
} else {
    // Simple IPv6 masking (keeping first 3 blocks roughly)
    $ipMasked = substr($ipAddress, 0, strrpos($ipAddress, ':')) . ':0000';
}

$sessionId = '';

// Session ID Generation based on Privacy Mode
switch (PRIVACY_MODE) {
    case 2: // Cookie Mode
        if (isset($_COOKIE['_tuid'])) {
            $sessionId = $_COOKIE['_tuid'];
        } else {
            // Generate new ID
            $sessionId = hash('sha256', uniqid(mt_rand(), true) . HASH_SALT);
            // Set Cookie (30 days, SameSite=Lax)
            setcookie('_tuid', $sessionId, [
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'domain' => '', // Current domain
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }
        break;
    
    case 3: // High Accuracy (Cookie + Fingerprint)
        // Similar to mode 2 but could use fingerprint as backup
        // For now, implementation matches Mode 2 logic + IP fallback
        if (isset($_COOKIE['_tuid'])) {
            $sessionId = $_COOKIE['_tuid'];
        } else {
            // Include screen width, language etc in hash for better fingerprinting
            $fingerprint = $ipMasked . $userAgent . $screenWidth . $language . HASH_SALT;
            $sessionId = hash('sha256', $fingerprint);
            // set cookie as well
             setcookie('_tuid', $sessionId, [
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }
        break;

    case 1: // Strict Mode (Default)
    default:
        // Daily hash of IP + UA + Salt. Rotates every day.
        // Cannot link users across days, strictly for daily UV count.
        $dailyKey = date('Y-m-d');
        $signature = $ipMasked . $userAgent . $dailyKey . HASH_SALT;
        $sessionId = hash('sha256', $signature);
        break;
}

// 4. Store Data
try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("INSERT INTO raw_events 
        (site_id, session_id, url, referrer, page_title, event_name, event_category, event_label, event_value, user_agent, ip_partial, screen_width, language, meta_json, source, medium, campaign) 
        VALUES 
        (:site_id, :session_id, :url, :referrer, :page_title, :event_name, :event_category, :event_label, :event_value, :user_agent, :ip_partial, :screen_width, :language, :meta_json, :source, :medium, :campaign)");
    
    $stmt->execute([
        ':site_id'      => SITE_ID,
        ':session_id'   => $sessionId,
        ':url'          => $url,
        ':referrer'     => $referrer,
        ':page_title'   => $pageTitle,
        ':event_name'   => $eventName,
        ':event_category' => $eventCategory,
        ':event_label'    => $eventLabel,
        ':event_value'    => $eventValue,
        ':user_agent'   => $userAgent,
        ':ip_partial'   => $ipMasked,
        ':screen_width' => $screenWidth,
        ':language'     => substr($language, 0, 10),
        ':meta_json'    => $metaJson,
        ':source'       => $source,
        ':medium'       => $medium,
        ':campaign'     => $campaign
    ]);
} catch (Exception $e) {
    // Silently fail on DB error to not break the page
    // error_log($e->getMessage());
}

// 5. Send Response
send_response();
