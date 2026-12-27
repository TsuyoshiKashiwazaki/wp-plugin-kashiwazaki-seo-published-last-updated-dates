<?php
/**
 * Plugin Name: Kashiwazaki SEO Published & Last Updated Dates
 * Plugin URI: https://www.tsuyoshikashiwazaki.jp
 * Description: 記事の公開日と更新日を表示するSEO対策プラグイン
 * Version: 1.0.4
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * Author: 柏崎剛 (Tsuyoshi Kashiwazaki)
 * Author URI: https://www.tsuyoshikashiwazaki.jp/profile/
 * License: GPL-2.0+
 * Text Domain: kashiwazaki-seo-published-last-updated-dates
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('KSPLUD_VERSION', '1.0.4');
define('KSPLUD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KSPLUD_PLUGIN_URL', plugin_dir_url(__FILE__));
define('KSPLUD_PLUGIN_BASENAME', plugin_basename(__FILE__));

require_once KSPLUD_PLUGIN_DIR . 'includes/class-settings.php';
require_once KSPLUD_PLUGIN_DIR . 'includes/class-display.php';
require_once KSPLUD_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once KSPLUD_PLUGIN_DIR . 'includes/class-schema.php';

if (is_admin()) {
    require_once KSPLUD_PLUGIN_DIR . 'admin/class-admin.php';
}

class Kashiwazaki_SEO_Published_Last_Updated_Dates {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action('init', array($this, 'load_textdomain'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));

        KSPLUD_Settings::get_instance();
        KSPLUD_Display::get_instance();
        KSPLUD_Shortcode::get_instance();
        KSPLUD_Schema::get_instance();

        if (is_admin()) {
            KSPLUD_Admin::get_instance();
        }
    }

    public function load_textdomain() {
        load_plugin_textdomain(
            'kashiwazaki-seo-published-last-updated-dates',
            false,
            dirname(KSPLUD_PLUGIN_BASENAME) . '/languages'
        );
    }

    public function enqueue_public_assets() {
        wp_enqueue_style(
            'ksplud-public-style',
            KSPLUD_PLUGIN_URL . 'public/css/public-style.css',
            array(),
            ksplud_asset_version('public/css/public-style.css')
        );
    }
}

/**
 * CSS・JS の版。ファイルを差し替えたら、ブラウザに残った古いものが使われないように更新時刻を付ける
 */
function ksplud_asset_version($file) {
    $time = @filemtime(KSPLUD_PLUGIN_DIR . $file);
    return $time ? KSPLUD_VERSION . '.' . $time : KSPLUD_VERSION;
}

function ksplud_init() {
    return Kashiwazaki_SEO_Published_Last_Updated_Dates::get_instance();
}

add_action('plugins_loaded', 'ksplud_init');

register_activation_hook(__FILE__, 'ksplud_activate');

function ksplud_activate() {
    if (!get_option('ksplud_settings')) {
        add_option('ksplud_settings', KSPLUD_Settings::get_instance()->get_default_options());
    }
}
