<?php
/**
 * Optimized Database Connection with Performance Enhancements
 */

// Database credentials
$db_host = 'localhost';
$db_user = 'root';
$db_pass = 'password';
$db_name = 'xygbfpsg_loans';

// Create connection with error handling
$link = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

// Check connection
if (!$link) {
    die('Database Connection Failed: ' . mysqli_connect_error());
}

// Set charset to UTF-8 for proper character handling
mysqli_set_charset($link, 'utf8mb4');

// Performance optimizations
mysqli_query($link, "SET SESSION query_cache_type = ON");
mysqli_query($link, "SET SESSION query_cache_size = 1048576"); // 1MB cache

// Base URL configuration
$baseURL = "http://localhost/grazuri.uzuriapps.xyz/";

// Include cache system
require_once __DIR__ . '/cache.php';

/**
 * Optimized query function with automatic caching
 */
function optimized_query($query, $cache_key = null, $ttl = 300) {
    global $link, $cache;
    
    // If cache key provided, try to get from cache
    if ($cache_key) {
        $cached = $cache->get($cache_key);
        if ($cached !== null) {
            return $cached;
        }
    }
    
    // Execute query
    $result = mysqli_query($link, $query);
    
    if (!$result) {
        error_log("Query Error: " . mysqli_error($link));
        return false;
    }
    
    // For SELECT queries, fetch all results
    if (stripos($query, 'SELECT') === 0) {
        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }
        
        // Cache if key provided
        if ($cache_key) {
            $cache->set($cache_key, $data, $ttl);
        }
        
        return $data;
    }
    
    return $result;
}

/**
 * Get single row from database with caching
 */
function get_row($query, $cache_key = null, $ttl = 300) {
    $result = optimized_query($query, $cache_key, $ttl);
    return is_array($result) && count($result) > 0 ? $result[0] : null;
}

/**
 * Get single value from database with caching
 */
function get_var($query, $cache_key = null, $ttl = 300) {
    $row = get_row($query, $cache_key, $ttl);
    return $row ? reset($row) : null;
}

/**
 * Prepared statement helper for security
 */
function prepared_query($query, $types, ...$params) {
    global $link;
    
    $stmt = mysqli_prepare($link, $query);
    if (!$stmt) {
        error_log("Prepare Error: " . mysqli_error($link));
        return false;
    }
    
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
    
    return $result;
}

/**
 * Transaction helper
 */
function db_transaction($callback) {
    global $link;
    
    mysqli_begin_transaction($link);
    
    try {
        $result = $callback($link);
        mysqli_commit($link);
        return $result;
    } catch (Exception $e) {
        mysqli_rollback($link);
        error_log("Transaction Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Clear cache when data changes
 */
function invalidate_cache($patterns = []) {
    global $cache;
    
    if (empty($patterns)) {
        return $cache->clear();
    }
    
    foreach ($patterns as $pattern) {
        $cache->delete($pattern);
    }
    
    return true;
}
