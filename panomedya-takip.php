<?php
/**
 * Plugin Name: PANO MEDYA İş Takip
 * Description: PANO MEDYA için iş, çekim, ekip, takvim ve tahsilat yönetimi.
 * Version: 1.4.3
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Text Domain: panomedya
 */
defined('ABSPATH') || exit;

define('PANO_MEDYA_VERSION', '1.4.3');
define('PANO_MEDYA_FILE', __FILE__);
define('PANO_MEDYA_PATH', plugin_dir_path(__FILE__));
define('PANO_MEDYA_URL', plugin_dir_url(__FILE__));

require_once PANO_MEDYA_PATH . 'includes/class-installer.php';
require_once PANO_MEDYA_PATH . 'includes/class-rest.php';
require_once PANO_MEDYA_PATH . 'includes/class-admin.php';
require_once PANO_MEDYA_PATH . 'includes/class-portal.php';
require_once PANO_MEDYA_PATH . 'includes/class-businesses.php';
require_once PANO_MEDYA_PATH . 'includes/class-crews.php';

register_activation_hook(__FILE__, ['PanoMedya_Installer', 'activate']);
register_deactivation_hook(__FILE__, ['PanoMedya_Portal', 'deactivate']);

add_action('plugins_loaded', static function (): void {
    if (get_option('pano_medya_db_version') !== PANO_MEDYA_VERSION) {
        PanoMedya_Installer::activate();
    }
    PanoMedya_Admin::init();
    PanoMedya_REST::init();
    PanoMedya_Portal::init();
    PanoMedya_Businesses::init();
    PanoMedya_Crews::init();
});
