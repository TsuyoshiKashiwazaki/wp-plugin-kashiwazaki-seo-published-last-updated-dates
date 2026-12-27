<?php
if (!defined('ABSPATH')) {
    exit;
}

class KSPLUD_Display {

    private static $instance = null;
    private $settings;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->settings = KSPLUD_Settings::get_instance();
        $this->init_hooks();
    }

    private function init_hooks() {
        add_filter('the_content', array($this, 'add_dates_to_content'), 10);
        add_action('wp_head', array($this, 'output_custom_css'));
        add_action('template_redirect', array($this, 'add_last_modified_header'));
    }

    public function add_dates_to_content($content) {
        // 管理画面やREST APIでは実行しない
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return $content;
        }

        // フィードでは実行しない
        if (is_feed()) {
            return $content;
        }

        // is_singular()がtrueかつループ内の場合のみ処理
        if (!is_singular() || !in_the_loop()) {
            return $content;
        }

        // 本文から抜粋を作るときは付けない (抜粋や meta description に日付の文字が混ざる)
        if (doing_filter('get_the_excerpt')) {
            return $content;
        }

        $post_id = get_the_ID();
        $post_type = get_post_type($post_id);

        // ページの中に並べた別の記事 (関連記事の一覧など) の本文には付けない
        if ($post_id !== get_queried_object_id()) {
            return $content;
        }

        // 記事が見つからない、または有効な投稿タイプでない場合
        if (!$post_id || !$post_type || !$this->settings->is_enabled_for_post_type($post_type)) {
            return $content;
        }

        $dates_html = $this->get_dates_html($post_id);
        $position = $this->settings->get_display_position();

        switch ($position) {
            case 'before':
                return $dates_html . $content;
            case 'after':
                return $content . $dates_html;
            case 'both':
                return $dates_html . $content . $dates_html;
            default:
                return $content;
        }
    }

    /**
     * 投稿の公開・更新の本物の Unix 時刻 (UTC) を返す
     *
     * get_the_date('U') / get_the_modified_date('U') はサイトのタイムゾーン分を足した値を返すため使わない。
     *
     * 予約投稿は、公開されても最終更新日時が「最後に保存した時刻」のまま残り、公開日時より前になる。
     * そのときの更新日時は、公開日時と同じとみなす。
     */
    public static function get_post_unix_time($post_id, $type) {
        $published = get_post_time('U', true, $post_id);
        if ($type !== 'updated') {
            return $published === false ? false : (int) $published;
        }

        $modified = get_post_modified_time('U', true, $post_id);
        return $modified === false ? false : max((int) $modified, (int) $published);
    }

    /**
     * 公開日・更新日を、指定した書式の文字にする (get_post_unix_time() と同じ日時になる)
     */
    public static function get_post_date_text($post_id, $type, $format) {
        if ($type === 'updated'
            && (int) get_post_modified_time('U', true, $post_id) >= (int) get_post_time('U', true, $post_id)) {
            return get_the_modified_date($format, $post_id);
        }

        return get_the_date($format, $post_id);
    }

    /**
     * 本物の Unix 時刻をサイトのタイムゾーンの ISO 8601 (datetime 属性用) にする
     */
    public static function format_iso8601($timestamp) {
        if (function_exists('wp_date')) {
            return wp_date('c', $timestamp);
        }

        return gmdate('c', $timestamp);
    }

    public function get_dates_html($post_id = null) {
        if (null === $post_id) {
            $post_id = get_the_ID();
        }

        $published_date = self::get_post_date_text($post_id, 'published', $this->settings->get_date_format());
        $modified_date = self::get_post_date_text($post_id, 'updated', $this->settings->get_date_format());

        $published_time = self::get_post_unix_time($post_id, 'published');
        $modified_time = self::get_post_unix_time($post_id, 'updated');

        $current_post_type = get_post_type($post_id);
        $show_published = $this->settings->should_show_published_for_post_type($current_post_type);
        $show_updated = $this->settings->should_show_updated_for_post_type($current_post_type);
        $hide_if_not_modified = $this->settings->get_option('hide_if_not_modified', true);
        $threshold = $this->settings->get_option('modified_threshold', 86400);

        // 更新日の表示条件を判定 (表示用の文字列ではなく実際の時刻で比べる)
        $should_show_updated = $show_updated && $modified_time > $published_time;
        if ($hide_if_not_modified && ($modified_time - $published_time) < $threshold) {
            $should_show_updated = false;
        }

        // 表示する日付が無いとき
        if (!$show_published && !$should_show_updated) {
            // 公開日も更新日も表示しない設定なら何も出さない
            if (!$show_updated) {
                return '';
            }
            // 更新日だけを表示する設定で、更新日が表示条件で隠れたときは、従来どおり日付を 1 つ出す。
            // 出すのは実際の最終更新日時 (未更新の投稿では公開日時と同じ) で、ラベルと dateModified に合う値にする
            $should_show_updated = true;
        }

        $design_pattern = $this->settings->get_option('design_pattern', 'badge');

        // 両方の日付が表示されるかチェック
        $both_dates_visible = $show_published && $should_show_updated;
        $both_dates_class = $both_dates_visible ? ' ksplud-both-dates' : '';

        // 日付情報のコンテナ（Article全体ではなく日付部分のみ）
        $html = '<div class="ksplud-dates-wrapper ksplud-pattern-' . esc_attr($design_pattern) . esc_attr($both_dates_class) . '">';

        // 更新日の表示（優先表示）
        if ($should_show_updated) {
            $html .= $this->get_single_date_html('updated', $modified_date, $modified_time, $both_dates_visible);
        }

        // 公開日の表示
        if ($show_published) {
            $html .= $this->get_single_date_html('published', $published_date, $published_time, $both_dates_visible);
        }

        $html .= '</div>';

        return $html;
    }

    public function get_single_date_html($type, $date, $timestamp, $both_dates_visible = false) {
        $style = $this->settings->get_option('display_style', 'icon_text');
        $text = $type === 'published'
            ? $this->settings->get_option('published_text', '公開日')
            : $this->settings->get_option('updated_text', '更新日');

        $icon = $this->get_icon($type);
        // $timestamp は本物の Unix 時刻 (get_post_unix_time の値)
        $datetime = self::format_iso8601($timestamp);

        // カスタム要素のタグ名を決定
        $custom_tag = $type === 'published' ? 'published-date' : 'updated-date';
        // 構造化データは JSON-LD (KSPLUD_Schema) で出力するため、ここでは microdata の属性を付けない

        // 色・太さは CSS 側 (public-style.css と output_custom_css) で決める。
        // ここに style 属性で書くと「カスタムCSS」で変えられなくなる。
        // クラス名は、以前 JavaScript が置き換えていた要素のもの。カスタムCSS で使われているため残す
        $date_html = '<' . $custom_tag . ' class="ksplud-' . $custom_tag . '-fallback" role="time" datetime="' . esc_attr($datetime) . '">' . esc_html($date) . '</' . $custom_tag . '>';

        $html = '<div class="ksplud-date ksplud-date-' . esc_attr($type) . '">';

        if ($style !== 'text_only') {
            $html .= '<span class="ksplud-icon"' . ($style === 'icon_only' ? ' title="' . esc_attr($text) . '"' : '') . '>' . $icon . '</span>';
        }

        // ラベルを空にしたときは「:」だけが残らないように、ラベルごと出さない
        if ($text !== '') {
            // アイコンだけの表示でも、どちらの日付かを読み上げソフトに伝える
            $label_class = $style === 'icon_only' ? 'ksplud-label ksplud-sr-only' : 'ksplud-label';
            $html .= '<span class="' . $label_class . '">' . esc_html($text) . ':</span>';
        }

        $html .= $date_html . '</div>';

        return $html;
    }

    public function get_icon($type) {
        $icon_style = $this->settings->get_option('icon_style', 'default');

        if ($icon_style === 'none') {
            return '';
        }

        if ($type === 'published') {
            return '<svg class="ksplud-icon-svg" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"></path><path d="M16 2v4"></path><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M3 10h18"></path><path d="M10 16l2 2 4-4"></path></svg>';
        } else {
            return '<svg class="ksplud-icon-svg" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4Z"></path></svg>';
        }
    }

    public function output_custom_css() {
        $custom_css = $this->settings->get_option('custom_css', '');

        echo '<style type="text/css">' . "\n";
        // 色はこの変数だけで渡す (使う側は public-style.css)
        echo ':root { --ksplud-date-color: ' . esc_attr($this->settings->get_date_color()) . '; }' . "\n";

        // カスタムCSS
        if (!empty($custom_css)) {
            echo '/* Custom CSS */' . "\n";
            // <style> の中は HTML の実体参照が解釈されないため esc_html は使わない (> や引用符が壊れる)。
            // タグだけを取り除き、</style> で抜け出せないようにする
            echo KSPLUD_Settings::clean_css($custom_css) . "\n";
        }

        echo '</style>' . "\n";
    }

    public function add_last_modified_header() {
        if (!is_singular()) {
            return;
        }

        $post_id = get_queried_object_id();
        $post_type = get_post_type($post_id);
        if (!$this->settings->is_enabled_for_post_type($post_type)) {
            return;
        }

        // HTTP の日付は GMT で表すため、本物の Unix 時刻 (UTC) を使う
        $modified_time = self::get_post_unix_time($post_id, 'updated');

        if ($modified_time) {
            $last_modified = gmdate('D, d M Y H:i:s', $modified_time) . ' GMT';
            header('Last-Modified: ' . $last_modified);
            $this->add_cache_control_header();
        }
    }

    /**
     * Last-Modified だけを付けると、ブラウザが「しばらく変わらない」と見なし、
     * 記事を直しても、前に見た人に保存済みの古いページを出すことがある。毎回サーバーに確かめさせる。
     * ほかで Cache-Control が決まっているときは触らない。
     */
    private function add_cache_control_header() {
        if (!$this->settings->get_option('always_revalidate', true)) {
            return;
        }

        foreach (headers_list() as $header) {
            if (preg_match('/^(?:Cache-Control|Expires):/i', $header)) {
                return;
            }
        }

        header('Cache-Control: no-cache');
    }

    public static function get_published_date($post_id = null, $format = null) {
        if (null === $post_id) {
            $post_id = get_the_ID();
        }

        if (null === $format) {
            $instance = self::get_instance();
            $format = $instance->settings->get_date_format();
        }

        return get_the_date($format, $post_id);
    }

    public static function get_updated_date($post_id = null, $format = null) {
        if (null === $post_id) {
            $post_id = get_the_ID();
        }

        if (null === $format) {
            $instance = self::get_instance();
            $format = $instance->settings->get_date_format();
        }

        return self::get_post_date_text($post_id, 'updated', $format);
    }

    public static function display_published_date($post_id = null, $echo = true) {
        if (null === $post_id) {
            $post_id = get_the_ID();
        }

        $instance = self::get_instance();
        $published_date = get_the_date($instance->settings->get_date_format(), $post_id);
        $published_time = self::get_post_unix_time($post_id, 'published');

        $html = $instance->get_single_date_html('published', $published_date, $published_time, false);

        if ($echo) {
            echo $html;
        } else {
            return $html;
        }
    }

    public static function display_updated_date($post_id = null, $echo = true) {
        if (null === $post_id) {
            $post_id = get_the_ID();
        }

        $instance = self::get_instance();
        $modified_date = self::get_post_date_text($post_id, 'updated', $instance->settings->get_date_format());
        $modified_time = self::get_post_unix_time($post_id, 'updated');

        $current_post_type = get_post_type($post_id);
        $show_updated = $instance->settings->should_show_updated_for_post_type($current_post_type);
        $hide_if_not_modified = $instance->settings->get_option('hide_if_not_modified', true);
        $threshold = $instance->settings->get_option('modified_threshold', 86400);

        if ($hide_if_not_modified) {
            $published_time = self::get_post_unix_time($post_id, 'published');
            if (($modified_time - $published_time) < $threshold) {
                if ($echo) {
                    return;
                } else {
                    return '';
                }
            }
        }

        if (!$show_updated) {
            if ($echo) {
                return;
            } else {
                return '';
            }
        }

        $html = $instance->get_single_date_html('updated', $modified_date, $modified_time, false);

        if ($echo) {
            echo $html;
        } else {
            return $html;
        }
    }

    public static function display_both_dates($post_id = null, $echo = true) {
        if (null === $post_id) {
            $post_id = get_the_ID();
        }

        $instance = self::get_instance();
        $html = $instance->get_dates_html($post_id);

        if ($echo) {
            echo $html;
        } else {
            return $html;
        }
    }
}
