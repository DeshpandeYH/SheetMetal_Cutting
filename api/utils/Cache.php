<?php

/**
 * Simple Cache Utility
 * 
 * Provides basic in-memory caching with TTL (time-to-live) support.
 * Useful for caching frequently accessed data like active sheets and kerf configurations.
 */
class Cache {
    private static $cache = [];
    private static $ttl = [];
    
    /**
     * Store a value in cache with optional TTL
     * 
     * @param string $key Cache key
     * @param mixed $value Value to cache
     * @param int $ttlSeconds Time-to-live in seconds (default: 300 = 5 minutes)
     */
    public static function set($key, $value, $ttlSeconds = 300) {
        self::$cache[$key] = $value;
        self::$ttl[$key] = time() + $ttlSeconds;
    }
    
    /**
     * Retrieve a value from cache
     * 
     * @param string $key Cache key
     * @return mixed|null Cached value or null if not found or expired
     */
    public static function get($key) {
        // Check if key exists
        if (!isset(self::$cache[$key])) {
            return null;
        }
        
        // Check if expired
        if (isset(self::$ttl[$key]) && time() > self::$ttl[$key]) {
            self::delete($key);
            return null;
        }
        
        return self::$cache[$key];
    }
    
    /**
     * Check if a key exists in cache and is not expired
     * 
     * @param string $key Cache key
     * @return bool True if exists and not expired
     */
    public static function has($key) {
        return self::get($key) !== null;
    }
    
    /**
     * Delete a value from cache
     * 
     * @param string $key Cache key
     */
    public static function delete($key) {
        unset(self::$cache[$key]);
        unset(self::$ttl[$key]);
    }
    
    /**
     * Clear all cached values
     */
    public static function clear() {
        self::$cache = [];
        self::$ttl = [];
    }
    
    /**
     * Invalidate cache entries matching a pattern
     * 
     * @param string $pattern Pattern to match (e.g., 'sheets_*')
     */
    public static function invalidatePattern($pattern) {
        $pattern = str_replace('*', '.*', $pattern);
        $pattern = '/^' . $pattern . '$/';
        
        foreach (array_keys(self::$cache) as $key) {
            if (preg_match($pattern, $key)) {
                self::delete($key);
            }
        }
    }
}
