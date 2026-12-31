<?php
/**
 * Plugin Name: Create2be – Divi Dynamic Content
 * Author: Create2be
 * Author URI: https://create2.be
 * Description: Champs dynamiques pour les boucles Divi 5, The Events Calendar et filtrage des projets par catégorie parente.
 * Version: 1.4.0
 * Requires PHP: 7.4
 * Requires at least: 5.7
 * Tested up to: 7.2
 * Update URI: https://github.com/Create2be/create2be-divi-dynamic-content
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
defined('ABSPATH') || exit;

// Before version 1.4.0, the plugin was installed in another folder, which makes it a separate
// plugin for WordPress. Activating this one replaces it, without interruption.
register_activation_hook(__FILE__, static function () {
    deactivate_plugins('c2b-divi-projects/c2b-divi-projects.php');
});
if (function_exists('c2b_521_matches')) {
    return; // The former copy is still running for this request.
}

require_once __DIR__ . '/updates.php';
require_once __DIR__ . '/projects.php';
require_once __DIR__ . '/fields.php';
