<?php
/**
 * Project PHP Syntax Linter & Audit Tool
 * Recursively scans PHP files to check for compilation/syntax errors using `php -l`.
 */

// Set time limit to unlimited for scanning
set_time_limit(0);

$target_dirs = [
    __DIR__ . '/application',
    __DIR__ . '/config',
    __DIR__ . '/' // Root folder (non-recursive for root to avoid scanning entire sub-folders we don't want)
];

// Folders to completely skip
$exclude_dirs = [
    'old-grazuri.uzuriapps.xyz',
    'plugins',
    'bootstrap',
    'dist',
    'bower_components',
    'pdftool',
    'PHPMailer',
    'dompdf',
    'tcpdf',
    'fpdf',
    'PHPExcel',
    'vendor'
];

echo "<h2>🔍 Project PHP Syntax Audit & Linter Running...</h2>";
echo "<p>Scanning active project files for syntax / parsing errors...</p><hr>";

$scanned_count = 0;
$error_count = 0;
$errors = [];

function lint_file($filepath, &$scanned_count, &$error_count, &$errors) {
    $scanned_count++;
    
    // Run PHP syntax check
    $command = 'c:\xampp\php\php.exe -l ' . escapeshellarg($filepath) . ' 2>&1';
    $output = [];
    $return_var = 0;
    exec($command, $output, $return_var);
    
    if ($return_var !== 0) {
        $error_count++;
        $errors[] = [
            'file' => $filepath,
            'output' => implode("<br>", $output)
        ];
    }
}

// 1. Scan active subdirectories recursively
foreach ($target_dirs as $dir) {
    if (!is_dir($dir)) continue;
    
    if ($dir === __DIR__ . '/') {
        // Non-recursive scan for the root folder itself (only scan files directly in the root)
        $files = scandir($dir);
        foreach ($files as $file) {
            $filepath = $dir . $file;
            if (is_file($filepath) && pathinfo($filepath, PATHINFO_EXTENSION) === 'php') {
                lint_file($filepath, $scanned_count, $error_count, $errors);
            }
        }
    } else {
        // Recursive scan for target directories
        $directory = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
        $iterator = new RecursiveIteratorIterator($directory);
        
        foreach ($iterator as $fileinfo) {
            if ($fileinfo->isFile() && $fileinfo->getExtension() === 'php') {
                $filepath = $fileinfo->getPathname();
                
                // Skip excluded directories
                $skip = false;
                foreach ($exclude_dirs as $exclude) {
                    if (strpos($filepath, DIRECTORY_SEPARATOR . $exclude . DIRECTORY_SEPARATOR) !== false) {
                        $skip = true;
                        break;
                    }
                }
                
                if ($skip) continue;
                
                lint_file($filepath, $scanned_count, $error_count, $errors);
            }
        }
    }
}

echo "<h3>📊 Scan Results Summary</h3>";
echo "<ul>";
echo "<li>Total PHP Files Scanned: <strong>$scanned_count</strong></li>";
echo "<li>Files with Syntax Errors: <strong style='color: " . ($error_count > 0 ? "red" : "green") . ";'>$error_count</strong></li>";
echo "</ul>";

if ($error_count > 0) {
    echo "<h3 style='color: red;'>⚠️ Syntax Errors Found:</h3>";
    foreach ($errors as $err) {
        echo "<div style='background: #fff5f5; border: 1px solid #ffc1c1; border-left: 5px solid #ff4d4d; padding: 15px; margin-bottom: 15px; border-radius: 6px;'>";
        echo "<strong>File:</strong> <code>" . htmlspecialchars($err['file']) . "</code><br><br>";
        echo "<strong>Linter Output:</strong><br><pre style='background: #1e1e1e; color: #fff; padding: 10px; border-radius: 4px; overflow-x: auto;'>" . $err['output'] . "</pre>";
        echo "</div>";
    }
} else {
    echo "<div style='background: #f6ffed; border: 1px solid #b7eb8f; border-left: 5px solid #52c41a; padding: 15px; border-radius: 6px; color: #389e0d;'>";
    echo "<strong>✔ Excellent!</strong> All scanned PHP files have 100% valid syntax. No parse or compilation errors were detected.";
    echo "</div>";
}
