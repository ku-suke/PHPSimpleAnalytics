    <?php
/**
 * 2026 PHP Analytics Installer
 * Set up Database and Admin Password.
 * WARNING: Delete this file after use!
 */
require_once 'config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['admin_password'] ?? '';
    
    if (empty($password)) {
        $error = "Password cannot be empty.";
    } else {
        try {
            // 1. Database Setup
            $pdo = get_db_connection();
            
            // Look for schema in current or parent directory
            $schemaFile = __DIR__ . '/db_schema.sql';
            if (!file_exists($schemaFile)) {
                $schemaFile = __DIR__ . '/../db_schema.sql';
            }
            
            if (!file_exists($schemaFile)) {
                throw new Exception("db_schema.sql not found!");
            }
            
            $sql = file_get_contents($schemaFile);
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            foreach ($statements as $stmt) {
                if (!empty($stmt)) {
                    $pdo->exec($stmt);
                }
            }
            
            // 2. Update Config with Password Hash
            $configFile = __DIR__ . '/../config.php';
            if (!file_exists($configFile)) {
                 $configFile = 'config.php'; // Fallback check
            }

            if (is_writable($configFile)) {
                $configContent = file_get_contents($configFile);
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                
                // Regex to replace the define line safely
                // Matches: define('ADMIN_PASSWORD_HASH', '...');
                $pattern = "/define\(\s*'ADMIN_PASSWORD_HASH'\s*,\s*'[^']+'\s*\);/";
                $replacement = "define('ADMIN_PASSWORD_HASH', '$newHash');";
                
                if (preg_match($pattern, $configContent)) {
                    $newConfigContent = preg_replace($pattern, $replacement, $configContent);
                    if (file_put_contents($configFile, $newConfigContent) !== false) {
                        $message = "Installation Successful!<br>Database tables created and Admin Password updated.<br><strong>Please delete this file (install.php) immediately.</strong>";
                    } else {
                        $error = "Failed to write to config.php.";
                    }
                } else {
                    $message = "Database setup complete, but could not auto-update config.php (pattern match failed). Please set password manually.";
                }
            } else {
                $message = "Database setup complete, but config.php is not writable. Please update ADMIN_PASSWORD_HASH manually.";
            }
            
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Installer</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; max-width: 600px; margin: 40px auto; padding: 20px; line-height: 1.6; background-color: #f9f9f9; }
        .container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        h1 { margin-top: 0; color: #1f2937; }
        label { display: block; margin-bottom: 8px; font-weight: 600; color: #374151; }
        input[type="password"] { width: 100%; padding: 10px; margin-bottom: 20px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box; font-size: 1rem; }
        .btn { background: #2563eb; color: white; border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-size: 1rem; width: 100%; font-weight: 500; }
        .btn:hover { background: #1d4ed8; }
        .error { color: #dc2626; background: #fee2e2; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #fecaca; }
        .success { color: #047857; background: #d1fae5; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #a7f3d0; }
        p.note { font-size: 0.9rem; color: #6b7280; margin-bottom: 20px; }
        a { color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Analytics Installer</h1>
        
        <?php if ($message): ?>
            <div class="success"><?php echo $message; ?></div>
            <p style="text-align: center;"><a href="../dashboard.php">Go to Dashboard</a></p>
        <?php elseif ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($message)): ?>
            <p class="note">This script will set up the database schema and configure your admin password.</p>
            
            <form method="POST">
                <label for="admin_password">Set Admin Password</label>
                <input type="password" id="admin_password" name="admin_password" placeholder="Enter a strong password" required minlength="8">
                
                <button type="submit" class="btn">Install & Set Password</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
