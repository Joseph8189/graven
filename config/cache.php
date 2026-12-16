<?php
/**
 * Simple File-Based Cache System
 * Dramatically improves performance by caching database queries
 */

class SimpleCache {
    private $cacheDir;
    private $defaultTTL = 300; // 5 minutes default

    public function __construct($cacheDir = null) {
        $this->cacheDir = $cacheDir ?: __DIR__ . '/../cache/';
        
        // Create cache directory if it doesn't exist
        if (!file_exists($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Get cached data
     */
    public function get($key) {
        $filename = $this->getCacheFilename($key);
        
        if (!file_exists($filename)) {
            return null;
        }

        $data = file_get_contents($filename);
        $cache = json_decode($data, true);

        // Check if expired
        if ($cache['expiry'] < time()) {
            unlink($filename);
            return null;
        }

        return $cache['data'];
    }

    /**
     * Set cache data
     */
    public function set($key, $data, $ttl = null) {
        $ttl = $ttl ?: $this->defaultTTL;
        $filename = $this->getCacheFilename($key);

        $cache = [
            'data' => $data,
            'expiry' => time() + $ttl,
            'created' => time()
        ];

        return file_put_contents($filename, json_encode($cache)) !== false;
    }

    /**
     * Delete cached data
     */
    public function delete($key) {
        $filename = $this->getCacheFilename($key);
        
        if (file_exists($filename)) {
            return unlink($filename);
        }
        
        return true;
    }

    /**
     * Clear all cache
     */
    public function clear() {
        $files = glob($this->cacheDir . '*.cache');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        return true;
    }

    /**
     * Clear expired cache files
     */
    public function clearExpired() {
        $files = glob($this->cacheDir . '*.cache');
        $count = 0;
        
        foreach ($files as $file) {
            if (is_file($file)) {
                $data = file_get_contents($file);
                $cache = json_decode($data, true);
                
                if ($cache && $cache['expiry'] < time()) {
                    unlink($file);
                    $count++;
                }
            }
        }
        
        return $count;
    }

    /**
     * Cache a database query result
     */
    public function cacheQuery($key, $query, $link, $ttl = null) {
        // Try to get from cache first
        $cached = $this->get($key);
        if ($cached !== null) {
            return $cached;
        }

        // Execute query and cache result
        $result = mysqli_query($link, $query);
        if (!$result) {
            return false;
        }

        $data = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $data[] = $row;
        }

        $this->set($key, $data, $ttl);
        return $data;
    }

    /**
     * Get cache filename
     */
    private function getCacheFilename($key) {
        return $this->cacheDir . md5($key) . '.cache';
    }

    /**
     * Get cache statistics
     */
    public function getStats() {
        $files = glob($this->cacheDir . '*.cache');
        $totalSize = 0;
        $expired = 0;
        $active = 0;

        foreach ($files as $file) {
            if (is_file($file)) {
                $totalSize += filesize($file);
                $data = file_get_contents($file);
                $cache = json_decode($data, true);
                
                if ($cache && $cache['expiry'] < time()) {
                    $expired++;
                } else {
                    $active++;
                }
            }
        }

        return [
            'total_files' => count($files),
            'active' => $active,
            'expired' => $expired,
            'total_size' => $totalSize,
            'size_formatted' => $this->formatBytes($totalSize)
        ];
    }

    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}

// Initialize global cache instance
$cache = new SimpleCache();

/**
 * Helper function to get cached data
 */
function get_cached($key) {
    global $cache;
    return $cache->get($key);
}

/**
 * Helper function to set cached data
 */
function set_cached($key, $data, $ttl = 300) {
    global $cache;
    return $cache->set($key, $data, $ttl);
}

/**
 * Helper function to cache query
 */
function cache_query($key, $query, $link, $ttl = 300) {
    global $cache;
    return $cache->cacheQuery($key, $query, $link, $ttl);
}

/**
 * Helper function to clear cache
 */
function clear_cache($key = null) {
    global $cache;
    if ($key) {
        return $cache->delete($key);
    }
    return $cache->clear();
}
