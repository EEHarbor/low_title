<?php

namespace Low\Title\FluxCapacitor\Conduit;

class StaticCache
{
    public static $cache_array = array();

    /**
     * Read a cached value without treating false-like values as missing.
     *
     * @param string|array $key Logical cache key.
     * @param bool $key_processed Whether the key is already processed.
     * @return mixed Value or false for a cache miss.
     */
    public static function get($key, $key_processed = false)
    {
        $key = self::createKey($key, $key_processed);

        return array_key_exists($key, self::$cache_array) ? self::$cache_array[$key] : false;
    }

    /**
     * DEPRECATED - Alias of `put`.
     * @param  string|array  $key            Either a string or array of items
     * @param  array|object  $value          The array or object to store in the cache.
     * @param  boolean       $key_processed  If true, bypasses `create_key`. Used when key has already be SHA1'd.
     * @return boolean                       Indicates whether the data was able to be saved
     */
    public static function set($key, $value, $key_processed = false)
    {
        self::put($key, $value, $key_processed);
    }

    /**
     * Set the data to be stored in the cache.
     * @param  string|array  $key            Either a string or array of items
     * @param  array|object  $value          The array or object to store in the cache.
     * @param  boolean       $key_processed  If true, bypasses `create_key`. Used when key has already be SHA1'd.
     * @return boolean                       Indicates whether the data was able to be saved
     */
    public static function put($key, $value, $key_processed = false)
    {
        self::$cache_array[ self::createKey($key, $key_processed) ] = $value;
    }

    /**
     * Delete a specific key from the static cache.
     * @param  string|array  $key            Either a string or an array if items
     * @param  boolean       $key_processed  If true, bypasses `create_key`. Used when key has already be SHA1'd.
     * @return boolean                       Whether the function succeeded.
     */
    public static function delete($key, $key_processed = false)
    {
        unset(self::$cache_array[ self::createKey($key, $key_processed) ]);

        return isset(self::$cache_array[ self::createKey($key, $key_processed) ]);
    }

    /**
     * Check whether the cache contains an entry for the requested key.
     *
     * @param string|array $key Logical or processed key.
     * @param bool $key_processed Whether the key is already processed.
     * @return bool Whether the entry exists.
     */
    public static function has($key, $key_processed = false)
    {
        return array_key_exists(self::createKey($key, $key_processed), self::$cache_array);
    }

    /**
     * Return all of the cached items
     * @return array  An array of all the cached items
     */
    public static function all()
    {
        return self::$cache_array;
    }

    /**
     * Clear the entire cache.
     * @return boolean  True, always True.
     */
    public static function clear()
    {
        self::$cache_array = array();

        return true;
    }

    /**
     * Hash legacy key parts while retaining meaningful zero components.
     *
     * @param string|array $key Logical cache key.
     * @param bool $key_processed Whether to retain an existing processed key.
     * @return string Processed cache key.
     */
    private static function createKey($key, $key_processed = false)
    {
        if ($key_processed !== false) {
            return $key;
        }

        if (!is_array($key)) {
            $key = array($key);
        }

        return sha1(implode(':', array_filter($key, static function ($part) { return $part === 0 || $part === '0' || (bool) $part; })));
    }
}
