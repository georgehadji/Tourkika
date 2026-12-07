<?php
namespace Linchpin\UI;

defined('ABSPATH') || exit;

/**
 * Linchpin minimal admin UI
 */
final class AdminUI {
    public static function register(): void {
        add_action('admin_menu', [self::class, 'addMenuPage']);
    }

    public static function addMenuPage(): void {
        // Enforce capability check (never role names) as per Handbook Section 3.1
        add_menu_page(
            __('Linchpin Security', 'linchpin'),
            __('Linchpin', 'linchpin'),
            'manage_options', // High-assurance control page requires administrative privilege
            'linchpin-security',
            [self::class, 'renderControlPanel'],
            'dashicons-shield',
            2
        );
    }

    public static function renderControlPanel(): void {
        // Enforce access check again prior to rendering to satisfy Gate 1 (Section 3.2 of handbook)
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'linchpin'));
        }

        echo '<div class="wrap"><h1>' . esc_html__('Linchpin Security Control Panel', 'linchpin') . '</h1></div>';
    }
}
