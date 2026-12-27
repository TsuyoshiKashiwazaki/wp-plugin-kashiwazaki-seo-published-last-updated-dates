<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// 設定画面で「削除したら設定も消す」を選んだときだけ片付ける
$ksplud_settings = get_option('ksplud_settings');
if (is_array($ksplud_settings) && !empty($ksplud_settings['delete_on_uninstall'])) {
    delete_option('ksplud_settings');
}
