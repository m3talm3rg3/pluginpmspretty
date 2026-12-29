<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;

// Recipes, the ingredient library and their classification are site content: they are never deleted here.
$pmsrp_settings = get_option('pmsrp_settings', array());
if (!is_array($pmsrp_settings) || empty($pmsrp_settings['delete_on_uninstall'])) return;

// pmsrp_original_routes (addresses of converted recipes) and pmsrp_import_batches (undo list) belong to those recipes and stay.
foreach (array('pmsrp_settings', 'pmsrp_flush_rewrite', 'pmsrp_rewrite_signature', 'pmsrp_onboarding_hidden') as $pmsrp_option) {
    delete_option($pmsrp_option);
}
delete_site_transient('pmsrp_update_manifest_v1');
delete_site_option('pmsrp_update_checked_v1');
