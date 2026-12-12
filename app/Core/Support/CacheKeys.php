<?php

namespace App\Core\Support;

/**
 * Single source of truth for cache keys and TTLs (in seconds)
 * to keep caching consistent and invalidation predictable.
 */
final class CacheKeys
{
    public const TTL_SHORT = 60;
    public const TTL_MEDIUM = 300;
    public const TTL_LONG = 3600;

    /** Active products with today's price (invalidated on any price/product change). */
    public static function activeProducts(): string
    {
        return 'catalog:products:active';
    }

    public static function dashboardStats(): string
    {
        return 'dashboard:stats:'.now()->toDateString();
    }
}
