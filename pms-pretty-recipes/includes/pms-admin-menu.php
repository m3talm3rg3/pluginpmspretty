<?php

if (!defined('ABSPATH')) exit;

if (!function_exists('pms_admin_menu_text')) {
    function pms_admin_menu_text(string $source): string {
        $copy = array(
            'Overview' => array('Overview','Przegląd','Vue d’ensemble','Übersicht','Resumen','Översikt'),
            'You are not allowed to access PMS administration.' => array('You are not allowed to access PMS administration.','Nie masz uprawnień do panelu PMS.','Vous n’avez pas accès à l’administration PMS.','Kein Zugriff auf PMS-Verwaltung.','No tienes acceso a la administración PMS.','Du saknar behörighet till PMS-administrationen.'),
            'Manage the PMS products installed on this WordPress site.' => array('Manage the PMS products installed on this WordPress site.','Zarządzaj produktami PMS zainstalowanymi na tej stronie WordPress.','Gérez les produits PMS installés sur ce site WordPress.','Verwalte die auf dieser WordPress-Website installierten PMS-Produkte.','Gestiona los productos PMS instalados en este sitio WordPress.','Hantera PMS-produkter installerade på denna WordPress-webbplats.'),
            'Open' => array('Open','Otwórz','Ouvrir','Öffnen','Abrir','Öppna'),
            'No PMS administration pages are available for this account.' => array('No PMS administration pages are available for this account.','To konto nie ma dostępu do stron administracyjnych PMS.','Aucune page d’administration PMS disponible pour ce compte.','Keine PMS-Verwaltungsseiten für dieses Konto verfügbar.','No hay páginas de administración PMS para esta cuenta.','Inga PMS-administrationssidor är tillgängliga för kontot.'),
            'Consent, privacy controls and managed integrations.' => array('Consent, privacy controls and managed integrations.','Zgody, ustawienia prywatności i zarządzane integracje.','Consentement, confidentialité et intégrations gérées.','Einwilligung, Datenschutz und verwaltete Integrationen.','Consentimiento, privacidad e integraciones gestionadas.','Samtycke, integritetskontroller och hanterade integrationer.'),
            'Activate and refresh licences for installed PMS products.' => array('Activate and refresh licences for installed PMS products.','Aktywuj i odświeżaj licencje zainstalowanych produktów PMS.','Activez et actualisez les licences des produits PMS installés.','Lizenzen installierter PMS-Produkte aktivieren und erneuern.','Activa y actualiza licencias de productos PMS instalados.','Aktivera och förnya licenser för installerade PMS-produkter.'),
        );
        // The menu follows the language of the signed-in user, not the language of the site or of a plugin.
        $language = substr(strtolower(function_exists('get_user_locale') ? get_user_locale() : get_locale()), 0, 2);
        $index = array_search($language, array('en','pl','fr','de','es','sv'), true);
        return $copy[$source][$index === false ? 0 : $index] ?? $source;
    }
}

if (!function_exists('pms_admin_menu_redirect_after_activation')) {
    function pms_admin_menu_redirect_after_activation(string $file, string $page, string $capability): void
    {
        add_action('activated_plugin', static function ($plugin, $networkWide) use ($file, $page, $capability): void {
            if ($networkWide || !is_admin() || is_network_admin() || wp_doing_ajax()
                || (defined('WP_CLI') && WP_CLI) || !current_user_can('activate_plugins')
                || !current_user_can($capability) || ($GLOBALS['pagenow'] ?? '') !== 'plugins.php'
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check; WordPress core verified the activation nonce before activated_plugin runs.
                || (isset($_GET['action']) && is_string($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '') !== 'activate' || isset($_GET['from'])
                || $plugin !== plugin_basename($file)) {
                return;
            }
            add_filter('wp_redirect', static function ($location) use ($page) {
                $path = wp_parse_url($location, PHP_URL_PATH);
                $query = wp_parse_url($location, PHP_URL_QUERY);
                if (!is_string($path) || basename($path) !== 'plugins.php' || !is_string($query)) {
                    return $location;
                }
                parse_str($query, $args);
                return ($args['activate'] ?? '') === 'true'
                    ? admin_url('admin.php?page=' . rawurlencode($page))
                    : $location;
            }, 20);
        }, 10, 2);
    }
}

if (!function_exists('pms_admin_menu_register_product')) {
    if (!defined('PMS_ADMIN_MENU_SLUG')) define('PMS_ADMIN_MENU_SLUG', 'pm-scripts');
    if (!defined('PMS_ADMIN_MENU_CAPABILITY')) define('PMS_ADMIN_MENU_CAPABILITY', 'pms_manage_scripts');

    function pms_admin_menu_register_product(string $slug, string $label, string $capability, string $description = ''): void
    {
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/D', $slug)) return;
        if (!isset($GLOBALS['pms_admin_menu_products']) || !is_array($GLOBALS['pms_admin_menu_products'])) {
            $GLOBALS['pms_admin_menu_products'] = array();
        }
        $GLOBALS['pms_admin_menu_products'][$slug] = array(
            'label' => $label,
            'capability' => $capability,
            'description' => $description,
        );
    }

    function pms_admin_menu_ensure_capability(): void
    {
        $roles = wp_roles();
        foreach (array_keys((array) $roles->roles) as $roleName) {
            $role = get_role($roleName);
            if (!$role) continue;
            if ($role->has_cap('manage_options') || $role->has_cap('manage_woocommerce') || $role->has_cap('pms_wa_view_dashboard')) {
                $role->add_cap(PMS_ADMIN_MENU_CAPABILITY);
            }
        }
    }

    function pms_admin_menu_register_parent(): void
    {
        add_menu_page(
            'PM Scripts',
            'PM Scripts',
            PMS_ADMIN_MENU_CAPABILITY,
            PMS_ADMIN_MENU_SLUG,
            'pms_admin_menu_render_overview',
            'dashicons-admin-plugins',
            56
        );
        add_submenu_page(
            PMS_ADMIN_MENU_SLUG,
            'PM Scripts',
            pms_admin_menu_text('Overview'),
            PMS_ADMIN_MENU_CAPABILITY,
            PMS_ADMIN_MENU_SLUG,
            'pms_admin_menu_render_overview'
        );
    }

    function pms_admin_menu_render_overview(): void
    {
        if (!current_user_can(PMS_ADMIN_MENU_CAPABILITY)) {
            wp_die(esc_html(pms_admin_menu_text('You are not allowed to access PMS administration.')), '', array('response' => 403));
        }
        $products = isset($GLOBALS['pms_admin_menu_products']) && is_array($GLOBALS['pms_admin_menu_products'])
            ? $GLOBALS['pms_admin_menu_products']
            : array();
        echo '<div class="wrap"><h1>PM Scripts</h1><p>' . esc_html(pms_admin_menu_text('Manage the PMS products installed on this WordPress site.')) . '</p>';
        echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;max-width:1100px;margin-top:24px">';
        $visible = 0;
        foreach ($products as $slug => $product) {
            if (!current_user_can((string) $product['capability'])) continue;
            $visible++;
            echo '<section style="padding:22px;border:1px solid #dcdcde;border-radius:12px;background:#fff">';
            echo '<h2 style="margin:0 0 8px">' . esc_html((string) $product['label']) . '</h2>';
            if ((string) $product['description'] !== '') echo '<p style="margin:0 0 16px;min-height:42px;color:#50575e">' . esc_html(pms_admin_menu_text((string) $product['description'])) . '</p>';
            echo '<a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=' . rawurlencode((string) $slug))) . '">' . esc_html(pms_admin_menu_text('Open')) . '</a></section>';
        }
        if ($visible === 0) echo '<p>' . esc_html(pms_admin_menu_text('No PMS administration pages are available for this account.')) . '</p>';
        echo '</div></div>';
    }

    add_action('admin_init', 'pms_admin_menu_ensure_capability', 99);
    add_action('admin_menu', 'pms_admin_menu_register_parent', 5);
}

if (!function_exists('pms_admin_menu_icon')) {
    function pms_admin_menu_icon(): string
    {
        // Painted in the icon colour of the user's admin colour scheme, so the icon does not show black until WordPress recolours it.
        global $_wp_admin_css_colors;
        $scheme = function_exists('get_user_option') ? (string) get_user_option('admin_color') : '';
        $colors = is_array($_wp_admin_css_colors ?? null) ? $_wp_admin_css_colors : array();
        $base = $colors[$scheme]->icon_colors['base'] ?? ($colors['fresh']->icon_colors['base'] ?? '#a7aaad');
        $fill = is_string($base) && preg_match('/^#[0-9a-f]{3,8}$/i', $base) ? $base : '#a7aaad';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-12 -12 224 224"><path fill="' . $fill . '" fill-rule="evenodd" d="M0 36H184A16 16 0 0 1 200 52V60A16 16 0 0 1 184 76H26V92H0ZM26 52H174V62H26ZM0 110H38L49 132L60 110H200V164H74V132L58 164H42L24 132V164H0Z"/></svg>';
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    add_action('admin_menu', static function (): void {
        global $menu;
        if (!is_array($menu)) return;
        foreach ($menu as $i => $item) {
            if (($item[2] ?? '') === 'pm-scripts') $menu[$i][6] = pms_admin_menu_icon();
        }
    }, 9999);
}
// Update window hint (8.12.2026): some ad and cookie blockers in the browser block the WordPress update window when a
// PMS plugin file name is in its address. WordPress then shows an empty page; this note says what to do. Printed once.
if (!function_exists('pms_admin_menu_update_hint')) {
    function pms_admin_menu_update_hint() {
        static $done = false;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only compares the name of the current screen.
        $action = isset($_GET['action']) && is_string($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        if ($done || !current_user_can('update_plugins') || $action !== 'do-plugin-upgrade') return;
        $done = true;
        $texts = array(
            'pl' => 'Rozszerzenie przeglądarki (np. bloker reklam lub cookies) zablokowało okno aktualizacji. Zaktualizuj na stronie Wtyczki albo dodaj tę stronę do wyjątków w rozszerzeniu.',
            'es' => 'Una extensión del navegador (por ejemplo, un bloqueador de anuncios o de cookies) ha bloqueado la ventana de actualización. Actualiza desde la página Plugins o permite este sitio en la extensión.',
            'fr' => 'Une extension du navigateur (par exemple un bloqueur de publicités ou de cookies) a bloqué la fenêtre de mise à jour. Mettez à jour depuis la page Extensions ou autorisez ce site dans l’extension.',
            'de' => 'Eine Browser-Erweiterung (zum Beispiel ein Werbe- oder Cookie-Blocker) hat das Update-Fenster blockiert. Aktualisiere auf der Seite Plugins oder erlaube diese Website in der Erweiterung.',
            'sv' => 'Ett webbläsartillägg (till exempel en annons- eller cookieblockerare) blockerade uppdateringsfönstret. Uppdatera på sidan Tillägg eller tillåt den här webbplatsen i tillägget.',
        );
        $links = array('pl' => 'Przejdź do Wtyczek', 'es' => 'Ir a Plugins', 'fr' => 'Aller aux Extensions', 'de' => 'Zu den Plugins', 'sv' => 'Gå till Tillägg');
        $lang = substr((string) get_user_locale(), 0, 2);
        $text = $texts[$lang] ?? 'A browser extension (for example an ad or cookie blocker) blocked the update window. Update on the Plugins page or allow this site in the extension.';
        $link = $links[$lang] ?? 'Go to Plugins';
        $html = '<div class="notice pms-notice notice-warning"><p>' . esc_html($text) . ' <a href="' . esc_url(self_admin_url('plugins.php?plugin_status=upgrade')) . '">' . esc_html($link) . '</a></p></div>';
        $js = '(function(){var h=' . wp_json_encode($html) . ',s=0;function c(){if(s)return;var f=document.querySelector(\'iframe[src*="update.php"]\');if(!f)return;var d=null;try{d=f.contentDocument}catch(e){d=1}var r=f.getBoundingClientRect();if(r.width&&r.height&&d)return;s=1;f.insertAdjacentHTML("beforebegin",h)}setTimeout(c,6000);document.addEventListener("DOMContentLoaded",function(){var f=document.querySelector(\'iframe[src*="update.php"]\');if(f)f.addEventListener("error",c)})})();';
        if (function_exists('wp_print_inline_script_tag')) wp_print_inline_script_tag($js);
    }
    add_action('admin_footer-update-core.php', 'pms_admin_menu_update_hint');
}
