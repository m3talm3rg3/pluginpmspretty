<?php
if (!defined('ABSPATH')) exit;

(static function ($file) {
    $owner = basename(dirname(dirname($file)));
    $routes = array(
        'pm-cookie-banner' => array('pm-cookie-banner'),
        'pm-cookie-banner-pro' => array('pm-cookie-banner'),
        'pm-license-manager' => array('pm-licenses'),
        'pms-performance-lite' => array('pms-performance-lite', 'pms-performance-lite-unused-media', 'pms-performance-guard', 'pms-performance-workbench'),
        'pms-performance-license-server' => array('pmspfls-licenses', 'pmspfls-software', 'pmspfls-quotes', 'pmspfls-releases'),
        'pms-checkout' => array('pms-checkout'),
        'pms-subscriptions' => array('pms-subscriptions-settings'),
        'pms-commerce-ledger' => array('pms-commerce-ledger'),
        'pms-commerce-ledger-pro' => array('pms-commerce-ledger-pro'),
        'pms-woocommerce-licenses' => array('pms-commerce', 'pms-currency', 'pms-agency-licenses', 'pms-account-security', 'pms-store-management', 'pms-licence-management'),
        'pms-site' => array('pms-site-tools'),
        'pms-gmail-mailer' => array('pms-gmail-mailer'),
        'pms-chat-ai' => array('pms-chat-ai'),
        'pms-chat-ai-pro' => array('pms-chat-ai'),
        'pms-partners' => array('pms-partners'),
        'pms-redeem' => array('pms-redeem'),
        'pms-pretty-recipes' => array('pms-pretty-recipes'),
        'pms-pretty-recipes-pro' => array('pms-pretty-recipes'),
        'pms-easy-meetings' => array('pms-easy-meetings', 'pms-easy-meetings-settings'),
    );
    $handle = 'pms-admin-theme-' . $owner;
    $isPmsScreen = static function () use ($owner, $routes) {
        $route = isset($GLOBALS['plugin_page']) && is_string($GLOBALS['plugin_page']) ? $GLOBALS['plugin_page'] : '';
        $pages = $routes[$owner] ?? array();
        $pages[] = 'pm-scripts';
        if (in_array($route, $pages, true)) return true;
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        return $screen && 'pms-subscriptions' === $owner && in_array($screen->post_type, array('pms_subscription', 'pms_withdrawal'), true);
    };
    add_action('admin_enqueue_scripts', static function () use ($file, $handle, $isPmsScreen) {
        if (!$isPmsScreen() || wp_style_is($handle, 'enqueued')) return;
        wp_enqueue_style($handle, plugins_url('assets/pms-admin-theme.css', dirname(dirname($file)) . '/index.php'), array(), '2026.12.19.4');
    }, 100);
    // PMS notices on other admin screens (for example the Dashboard): background only, no side stripe.
    add_action('admin_head', static function () use ($isPmsScreen) {
        // Printed once per page: copies in other PMS plugins check the same style handle (older copies use the shared flag).
        if ($isPmsScreen() || !empty($GLOBALS['pms_notice_style_printed']) || wp_style_is('pms-notice-style', 'done')) return;
        wp_register_style('pms-notice-style', false, array(), '2026.12.19.4');
        wp_add_inline_style('pms-notice-style', '.notice.pms-notice{border:0;border-radius:12px;background:#f3eefa;box-shadow:none;padding:14px 18px;margin:16px 0}.notice-success.pms-notice{background:#ecfdf3}.notice-warning.pms-notice{background:#fdf6e7}.notice-error.pms-notice{background:#fdf0f0}.notice.pms-notice.is-dismissible{padding-right:46px}.notice.pms-notice p{margin:0 0 8px;padding:0;line-height:1.55}.notice.pms-notice p:last-of-type{margin-bottom:0}.notice.pms-notice :is(ul,ol){margin:0 0 8px 20px}.notice.pms-notice p:has(>.button){display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px}.notice.pms-notice p>.button{margin:0}.notice.pms-notice .notice-dismiss{top:5px;right:6px}');
        wp_print_styles('pms-notice-style');
    });
    add_filter('admin_body_class', static function ($classes) use ($isPmsScreen) {
        if (!$isPmsScreen() || in_array('pms-ui', preg_split('/\s+/', trim($classes)), true)) return $classes;
        // Spaces on both sides: some plugins append their class without a leading space.
        return $classes . ' pms-ui ';
    });
})(__FILE__);
