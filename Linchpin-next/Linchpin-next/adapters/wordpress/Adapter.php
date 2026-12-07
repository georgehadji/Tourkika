<?php
namespace Linchpin\Adapters\WordPress;

defined('ABSPATH') || exit;

final class Adapter {
    public static function bootstrap(): void {
        // Hook minimal, authority-free integration points.
        add_action('plugins_loaded', [self::class, 'init']);
    }

    public static function init(): void {
        // Safeguard to ensure bootstrap is only called in WP context
        if (!function_exists('add_action')) {
            exit;
        }
    }
}
