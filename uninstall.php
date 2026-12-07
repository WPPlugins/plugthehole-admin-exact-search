<?php
/**
 * Remove PlugTheHole Admin Exact Search settings on uninstall.
 *
 * @package PlugTheHole_Admin_Exact_Search
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Old plugin installations own their previous saved settings.
delete_option('plugthehole_admin_exact_search_settings');
