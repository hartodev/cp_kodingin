<?php

namespace App\Support;

/**
 * Mengubah url web notifikasi menjadi deep link untuk aplikasi mobile.
 *
 *   /dashboard/checkout/12                -> order/12
 *   /dashboard/verification/12/status     -> order/12
 *   /dashboard/cart                       -> cart
 *   /dashboard/wishlist                   -> wishlist
 *   /dashboard/orders                     -> orders
 *   /dashboard/my-courses                 -> my-courses
 *   /dashboard/learn/{course}             -> learn/{course}
 *   /dashboard/certificates               -> certificates
 *   /dashboard/notifications              -> notifications
 *   /courses/{slug}                       -> course/{slug}
 *   /blog/{slug}                          -> blog/{slug}
 *   /dashboard                            -> dashboard
 *
 * Url yang tidak dikenal menghasilkan null (aplikasi cukup membuka daftar notifikasi).
 */
final class NotificationLink
{
    public static function deepLink(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $path = parse_url(trim($url), PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        $path = '/' . trim($path, '/');

        $rules = [
            '#^/(?:dashboard/)?checkout/(\d+)$#'            => 'order/%s',
            '#^/dashboard/verification/(\d+)(?:/status)?$#' => 'order/%s',
            '#^/dashboard/cart$#'                           => 'cart',
            '#^/dashboard/wishlist$#'                       => 'wishlist',
            '#^/dashboard/orders$#'                         => 'orders',
            '#^/dashboard/my-courses$#'                     => 'my-courses',
            '#^/dashboard/learn/([A-Za-z0-9\-_]+)#'         => 'learn/%s',
            '#^/dashboard/certificates$#'                   => 'certificates',
            '#^/dashboard/notifications$#'                  => 'notifications',
            '#^/courses/([A-Za-z0-9\-_]+)$#'                => 'course/%s',
            '#^/blog/([A-Za-z0-9\-_]+)$#'                   => 'blog/%s',
            '#^/dashboard$#'                                => 'dashboard',
        ];

        foreach ($rules as $pattern => $target) {
            if (preg_match($pattern, $path, $match) === 1) {
                return isset($match[1]) ? sprintf($target, $match[1]) : $target;
            }
        }

        return null;
    }
}