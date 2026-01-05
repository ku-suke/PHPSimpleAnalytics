<?php
/**
 * 2026 PHP Analytics Dashboard
 * Single-file admin interface.
 */
session_start();
require_once 'config.php';

// --- Authentication Logic ---
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if (password_verify($_POST['password'], ADMIN_PASSWORD_HASH)) {
        $_SESSION['logged_in'] = true;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = "Invalid Password";
    }
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    // Show Login Form
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Analytics Login</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f0f2f5; }
            .login-box { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 300px; }
            input { width: 100%; padding: 10px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
            button { width: 100%; padding: 10px; background: #3b82f6; color: white; border: none; border-radius: 4px; cursor: pointer; }
            button:hover { background: #2563eb; }
            .error { color: red; margin-bottom: 10px; font-size: 0.9rem; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2 style="margin-top:0">Login</h2>
            <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
            <form method="POST">
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Enter</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// --- API Logic (for AJAX) ---
if (isset($_GET['api'])) {
    header('Content-Type: application/json');
    $pdo = get_db_connection();
    $days = isset($_GET['days']) ? intval($_GET['days']) : 7;
    
    // Summary Stats (Last N Days)
    $sqlSummary = "
        SELECT date, sum(pageviews) as pv, sum(unique_visitors) as uv 
        FROM daily_stats 
        WHERE site_id = :site_id AND date >= DATE(NOW()) - INTERVAL :days DAY
        GROUP BY date ORDER BY date ASC
    ";
    
    // Top Pages
    $sqlPages = "
        SELECT url, max(page_title) as title, sum(pageviews) as pv, MD5(url) as u_hash 
        FROM daily_pages 
        WHERE site_id = :site_id AND date >= DATE(NOW()) - INTERVAL :days DAY
        GROUP BY url ORDER BY pv DESC LIMIT 20
    ";
    
    // Top Acquisition (Source / Medium)
    $sqlRef = "
        SELECT CONCAT(source, ' / ', medium) as name, sum(pageviews) as pv 
        FROM daily_referrers 
        WHERE site_id = :site_id AND date >= DATE(NOW()) - INTERVAL :days DAY
        GROUP BY source, medium ORDER BY pv DESC LIMIT 20
    ";
    
    // Top Events (Detailed)
    $sqlEvents = "
        SELECT 
            event_name as name, 
            event_category as category, 
            event_label as label,
            SUM(total_count) as count,
            SUM(total_value) as val
        FROM daily_events 
        WHERE site_id = :site_id AND date >= DATE(NOW()) - INTERVAL :days DAY
        GROUP BY event_name, event_category, event_label 
        ORDER BY count DESC LIMIT 50
    ";
    
    // Optional: Drill down logic for Page Sources
    $pageSources = [];
    if (isset($_GET['page_hash'])) {
        $sqlPageSrc = "
            SELECT source, medium, campaign, sum(pageviews) as pv
            FROM daily_referrers
            WHERE site_id = :site_id AND target_url_hash = :hash AND date >= DATE(NOW()) - INTERVAL :days DAY
            GROUP BY source, medium, campaign
            ORDER BY pv DESC LIMIT 50
        ";
        $stmt = $pdo->prepare($sqlPageSrc);
        $stmt->execute([':site_id' => SITE_ID, ':days' => $days, ':hash' => $_GET['page_hash']]);
        $pageSources = $stmt->fetchAll();
    }

    try {
        $stmt = $pdo->prepare($sqlSummary);
        $stmt->execute([':site_id' => SITE_ID, ':days' => $days]);
        $summary = $stmt->fetchAll();

        $stmt = $pdo->prepare($sqlPages);
        $stmt->execute([':site_id' => SITE_ID, ':days' => $days]);
        $pages = $stmt->fetchAll();

        $stmt = $pdo->prepare($sqlRef);
        $stmt->execute([':site_id' => SITE_ID, ':days' => $days]);
        $referrers = $stmt->fetchAll();
        
        $stmt = $pdo->prepare($sqlEvents);
        $stmt->execute([':site_id' => SITE_ID, ':days' => $days]);
        $events = $stmt->fetchAll();

        echo json_encode([
            'summary' => $summary, 
            'pages' => $pages, 
            'referrers' => $referrers,
            'events' => $events,
            'page_sources' => $pageSources
        ]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// --- Dashboard HTML ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Analytics Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --bg: #f9fafb; --card: #ffffff; --text: #1f2937; --border: #e5e7eb; --primary: #3b82f6; }
        body { font-family: -apple-system, system-ui, sans-serif; background: var(--bg); color: var(--text); margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        h1 { font-size: 1.5rem; margin: 0; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 8px; padding: 20px; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        @media (min-width: 768px) { .grid { grid-template-columns: 1fr 1fr; } }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        th { font-weight: 600; color: #4b5563; }
        .bar-container { background: #eff6ff; height: 6px; border-radius: 3px; overflow: hidden; margin-top: 5px; }
        .bar { background: var(--primary); height: 100%; border-radius: 3px; }
        select { padding: 5px 10px; border-radius: 4px; border: 1px solid var(--border); }
        .logout { color: #ef4444; text-decoration: none; font-size: 0.9rem; }
        .url-cell { max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1>Analytics Dashboard</h1>
                <small style="color: #6b7280;"><?php echo htmlspecialchars(SITE_ID); ?></small>
            </div>
            <div>
                <select id="daysRange" onchange="loadData()">
                    <option value="7">Last 7 Days</option>
                    <option value="30">Last 30 Days</option>
                    <option value="90">Last 90 Days</option>
                </select>
                <a href="?logout" class="logout" style="margin-left: 15px;">Logout</a>
            </div>
        </header>

        <div class="card">
            <canvas id="mainChart" height="300" style="width:100%; height:300px;"></canvas>
        </div>

        <div class="grid">
            <div class="card">
                <h3>Top Pages <small style="font-weight:normal; font-size:0.8rem;">(Click to see sources)</small></h3>
                <table id="pagesTable">
                    <thead><tr><th>Page</th><th>PV</th></tr></thead>
                    <tbody><!-- JS Populated --></tbody>
                </table>
            </div>
            <div class="card">
                <h3>Acquisition (Source / Medium)</h3>
                <table id="referrersTable">
                    <thead><tr><th>Source / Medium</th><th>PV</th></tr></thead>
                    <tbody><!-- JS Populated --></tbody>
                </table>
            </div>
        </div>
        
        <div class="card" style="margin-top:20px;">
            <h3>Top Events</h3>
            <table id="eventsTable">
                <thead><tr><th>Event Name</th><th>Category</th><th>Label</th><th>Count</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal for Page Sources -->
    <div id="sourceModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); align-items:center; justify-content:center;">
        <div class="card" style="width: 600px; max-width:90%; max-height:80vh; overflow-y:auto; position:relative;">
            <button onclick="document.getElementById('sourceModal').style.display='none'" style="position:absolute; top:10px; right:10px; background:none; border:none; font-size:1.5rem; cursor:pointer;">&times;</button>
            <h3 id="modalTitle">Page Sources</h3>
            <table id="modalTable">
                <thead><tr><th>Source</th><th>Medium</th><th>Campaign</th><th>PV</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <script>
        let chartInstance = null;

        async function loadData() {
            const days = document.getElementById('daysRange').value;
            const res = await fetch(`?api=1&days=${days}`);
            const data = await res.json();
            
            updateChart(data.summary);
            updateTable('pagesTable', data.pages, 'page');
            updateTable('referrersTable', data.referrers, 'ref');
            updateEventsTable(data.events);
        }
        
        // ... (loadPageSources function) ...
        async function loadPageSources(hash, title) {
            const days = document.getElementById('daysRange').value;
            const res = await fetch(`?api=1&days=${days}&page_hash=${hash}`);
            const data = await res.json();
            
            const tbody = document.querySelector('#modalTable tbody');
            tbody.innerHTML = '';
            document.getElementById('modalTitle').textContent = 'Sources for: ' + title;
            
            if (data.page_sources && data.page_sources.length > 0) {
                data.page_sources.forEach(row => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `<td>${row.source}</td><td>${row.medium}</td><td>${row.campaign || '-'}</td><td>${row.pv}</td>`;
                    tbody.appendChild(tr);
                });
            } else {
                 tbody.innerHTML = '<tr><td colspan="4">No specific source data</td></tr>';
            }
            
            document.getElementById('sourceModal').style.display = 'flex';
        }

        function updateChart(data) {
           // ... (existing chart code) ...
           const ctx = document.getElementById('mainChart').getContext('2d');
            const labels = data.map(d => d.date);
            const pvData = data.map(d => d.pv);
            const uvData = data.map(d => d.uv);

            if (chartInstance) chartInstance.destroy();

            chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        { label: 'Page Views', data: pvData, borderColor: '#3b82f6', tension: 0.3, fill: false },
                        { label: 'Unique Visitors', data: uvData, borderColor: '#10b981', tension: 0.3, fill: false }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'top' } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
        
        function updateEventsTable(data) {
            const tbody = document.querySelector('#eventsTable tbody');
            tbody.innerHTML = '';
            
            if (!data || data.length === 0) {
                 tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; color:#999;">No events data available</td></tr>';
                 return;
            }

            data.forEach(row => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${row.name}</td>
                    <td><small style="color:#6b7280; background:#f3f4f6; padding:2px 6px; border-radius:4px;">${row.category}</small></td>
                    <td>${row.label}</td>
                    <td><strong>${row.count}</strong></td>
                `;
                tbody.appendChild(tr);
            });
        }

        function updateTable(id, data, type) {
            // ... (existing updateTable code) ...
            const tbody = document.querySelector(`#${id} tbody`);
            tbody.innerHTML = '';
            
            // Find max pv for bar scaling
            const max = Math.max(...data.map(d => parseInt(d.pv)));

            data.forEach(row => {
                const tr = document.createElement('tr');
                let mainText = type === 'page' ? (row.title || row.url) : row.name;
                let subText = type === 'page' ? row.url : '';
                
                // Add click handler for pages
                let clickAttr = '';
                let styleAttr = '';
                if (type === 'page') {
                    clickAttr = `onclick="loadPageSources('${row.u_hash}', '${(row.title || row.url).replace(/'/g, "\\'")}')"`;
                    styleAttr = 'cursor:pointer; color:#2563eb;';
                }
                
                let html = `<td>
                    <div style="font-weight:500; ${styleAttr}" ${clickAttr}>${mainText}</div>
                    ${subText ? `<small style="color:#6b7280;" class="url-cell">${subText}</small>` : ''}
                </td>
                <td style="width: 80px;">
                    <div>${row.pv}</div>
                    <div class="bar-container"><div class="bar" style="width: ${(row.pv / max) * 100}%"></div></div>
                </td>`;
                tr.innerHTML = html;
                tbody.appendChild(tr);
            });
            
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="2" style="text-align:center; color:#999;">No data available</td></tr>';
            }
        }

        // Init
        loadData();
    </script>
</body>
</html>
