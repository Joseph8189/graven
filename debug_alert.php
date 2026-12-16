<?php
/**
 * debug_alert.php v2 - Upload to server root, visit, then DELETE.
 */
include 'config/connect.php';
mysqli_report(MYSQLI_REPORT_OFF);
session_start();

header('Content-Type: text/html; charset=utf-8');
echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Debug v2</title>
<style>body{font-family:monospace;background:#111;color:#ccc;padding:20px;font-size:13px}
.ok{color:#2ecc71}.err{color:#e74c3c;font-weight:bold}.warn{color:#f39c12}
.hdr{color:#3498db;font-size:1.1em;margin-top:1.5em;border-bottom:1px solid #333;padding-bottom:4px}
table{border-collapse:collapse;width:100%;margin:8px 0}td,th{border:1px solid #333;padding:4px 8px}th{background:#222}
</style></head><body>";

function ok($m)   { echo "<div class='ok'>  ✓ $m</div>"; }
function err($m)  { echo "<div class='err'> ✗ $m</div>"; }
function warn($m) { echo "<div class='warn'>⚠ $m</div>"; }
function hdr($m)  { echo "<div class='hdr'>$m</div>"; }

$tid = $_SESSION['tid'] ?? null;

// ── 1. Find the actual user row ───────────────────────────────────────────────
hdr("1. Find user with tid=$tid");
$r = mysqli_query($link, "SELECT * FROM user WHERE userid='$tid' OR id='$tid' LIMIT 1");
if (!$r) { err("Query failed: " . mysqli_error($link)); }
else {
    $u = mysqli_fetch_assoc($r);
    if (!$u) {
        err("No user found with userid=$tid OR id=$tid");
        // Show all users so we can see what's there
        $r2 = mysqli_query($link, "SELECT id, userid, name, username, role FROM user LIMIT 10");
        echo "<table><tr><th>id</th><th>userid</th><th>name</th><th>username</th><th>role</th></tr>";
        while ($row = mysqli_fetch_assoc($r2)) {
            echo "<tr><td>{$row['id']}</td><td>{$row['userid']}</td><td>{$row['name']}</td><td>{$row['username']}</td><td>{$row['role']}</td></tr>";
        }
        echo "</table>";
    } else {
        ok("Found user: id={$u['id']} userid={$u['userid']} name={$u['name']} role={$u['role']}");
    }
}

// ── 2. Which files actually exist on the server ───────────────────────────────
hdr("2. Which include files exist on server");
$candidates = [
    'application/include/header.php',
    'application/include/top_bar.php',
    'application/include/side_bar.php',
    'application/include/footer.php',
    'application/include/dashboard_chart.php',
    'application/header.php',
    'application/top_bar.php',
    'application/side_bar.php',
    'application/footer.php',
];
foreach ($candidates as $f) {
    $full = __DIR__ . '/' . $f;
    if (!file_exists($full)) { warn("NOT ON SERVER: $f"); continue; }
    $src = file_get_contents($full);
    $hasAlert = strpos($src, "alert('Data Not Found!')") !== false;
    $hasOldQuery = preg_match('/WHERE\s+id\s*=\s*[\'"]?\$(?:id|session_id)[\'"]?(?!\s*OR)/', $src);
    $status = ($hasAlert ? "<span class='err'>HAS ALERT</span> " : "<span class='ok'>no alert</span> ") .
              ($hasOldQuery ? "<span class='err'>OLD QUERY (WHERE id only)</span>" : "<span class='ok'>query ok</span>");
    echo "<div>$f — $status</div>";
}

// ── 3. What does dashboard.php actually include ───────────────────────────────
hdr("3. What dashboard.php includes");
$dash = __DIR__ . '/application/dashboard.php';
if (file_exists($dash)) {
    $src = file_get_contents($dash);
    preg_match_all('/include\s*\(["\']([^"\']+)["\']\)/', $src, $m);
    foreach ($m[1] as $inc) {
        $full = __DIR__ . '/application/' . $inc;
        $exists = file_exists($full) ? "<span class='ok'>EXISTS</span>" : "<span class='err'>MISSING</span>";
        echo "<div>$inc — $exists</div>";
    }
}

// ── 4. emp_permission — seed if empty ────────────────────────────────────────
hdr("4. emp_permission for tid=$tid");
$r = mysqli_query($link, "SELECT * FROM emp_permission WHERE tid='$tid' LIMIT 5");
if (!$r) { err("Query failed: " . mysqli_error($link)); }
else {
    $rows = [];
    while ($row = mysqli_fetch_assoc($r)) $rows[] = $row;
    if (empty($rows)) {
        warn("No permissions for tid=$tid — sidebar will only show Overview+Logout");
        // Seed all permissions
        $modules = ['Dashboard','Borrower Details','Loan Details','Payments','Reports',
                    'System Settings','Internal Message','SMS','Banking','Employees'];
        $inserted = 0;
        foreach ($modules as $mod) {
            $ok = mysqli_query($link, "INSERT INTO emp_permission (tid, module_name, pcreate, pread, pupdate, pdelete)
                VALUES ('$tid', '" . mysqli_real_escape_string($link, $mod) . "', 1, 1, 1, 1)");
            if ($ok) $inserted++;
        }
        ok("Seeded $inserted permission rows for tid=$tid");
    } else {
        ok(count($rows) . " permission rows found");
        foreach ($rows as $row) {
            echo "<div>&nbsp;&nbsp;module={$row['module_name']} r={$row['pread']} c={$row['pcreate']}</div>";
        }
    }
}

// ── 5. Show side_bar.php content around the user query ───────────────────────
hdr("5. side_bar.php user query (first 50 chars of relevant line)");
foreach (['application/include/side_bar.php', 'application/side_bar.php'] as $f) {
    if (!file_exists(__DIR__.'/'.$f)) { warn("$f not on server"); continue; }
    $lines = file(__DIR__.'/'.$f);
    foreach ($lines as $i => $line) {
        if (strpos($line, 'SELECT') !== false && strpos($line, 'user') !== false) {
            echo "<div>$f line " . ($i+1) . ": " . htmlspecialchars(trim($line)) . "</div>";
        }
    }
}

echo "<br><div class='err'>*** DELETE debug_alert.php now. ***</div></body></html>";
