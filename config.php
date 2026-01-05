<?php
/**
 * 2026 PHP Analytics CGI Configuration
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'php_analytics');
define('DB_USER', 'root');
define('DB_PASS', 'password');
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_ID', 'my_website'); // Identifier for this site instance
define('TIMEZONE', 'Asia/Tokyo');

// Privacy Modes
// 1: Strict (No Cookies, IP Mask + UA Hash) - GDPR/CCPA Compliant by default
// 2: Cookie (First-party Cookie, Fallback to Hash) - Balanced
// 3: High Accuracy (Cookie + Fingerprint) - More tracking power
define('PRIVACY_MODE', 1);

// Hash Salt (Change this to a random string for security!)
define('HASH_SALT', 'c4hange_th1s_t0_y0ur_0wn_s3cr3t_s4lt_!');

// Admin Dashboard Credentials
// Default password is 'admin'. Please change this hash immediately!
// Generate new hash using: password_hash('your_password', PASSWORD_DEFAULT);
define('ADMIN_PASSWORD_HASH', '$2y$10$8.uXF/x/w.g.y.z.A.B.C..DEFAULT_HASH_REPLACE_ME......');

// Data Retention Policy (Days to keep raw data)
// Aggregated data is kept indefinitely
define('RAW_DATA_RETENTION_DAYS', 7);

// Allowed Domains for CORS (Optional, leave empty to allow all or specify domains)
// if Privacy Mode is not 1, You must specify at least one domain
define('ALLOWED_DOMAINS', []); // www.example.com, example.com

// Database Connection Helper
function get_db_connection() {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (\PDOException $e) {
        // Output a generic error to avoid leaking DB info
        error_log($e->getMessage());
        http_response_code(500);
        exit('Database connection error.');
    }
}
