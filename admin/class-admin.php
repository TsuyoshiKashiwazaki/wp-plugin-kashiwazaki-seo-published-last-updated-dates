<?php
if (!defined('ABSPATH')) {
    exit;
}

class KSPLUD_Admin {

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
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_filter('plugin_action_links_' . KSPLUD_PLUGIN_BASENAME, array($this, 'add_settings_link'));
    }

    public function add_admin_menu() {
        add_menu_page(
            'Kashiwazaki SEO Published & Last Updated Dates',
            'Kashiwazaki SEO Published & Last Updated Dates',
            'manage_options',
            'ksplud-settings',
            array($this, 'render_settings_page'),
            'dashicons-calendar-alt',
            81
        );
    }

    public function add_settings_link($links) {
        $settings_link = '<a href="' . esc_url($this->tab_url()) . '">' . __('設定', 'kashiwazaki-seo-published-last-updated-dates') . '</a>';
        array_unshift($links, $settings_link);
        return $links;
    }

    public function register_settings() {
        register_setting('ksplud_settings_group', 'ksplud_settings', array($this, 'sanitize_settings'));
    }

    public function enqueue_admin_assets($hook) {
        // プラグインの設定ページでのみ読み込み
        if (strpos($hook, 'ksplud-settings') === false) {
            return;
        }

        // 見本は、記事に出るものと同じ CSS で表示する
        wp_enqueue_style(
            'ksplud-public-style',
            KSPLUD_PLUGIN_URL . 'public/css/public-style.css',
            array(),
            ksplud_asset_version('public/css/public-style.css')
        );

        wp_enqueue_style(
            'ksplud-admin-style',
            KSPLUD_PLUGIN_URL . 'admin/css/admin-style.css',
            array('wp-color-picker'),
            ksplud_asset_version('admin/css/admin-style.css')
        );

        wp_enqueue_script(
            'ksplud-admin-script',
            KSPLUD_PLUGIN_URL . 'admin/js/admin-script.js',
            array('jquery', 'wp-color-picker', 'wp-date'),
            ksplud_asset_version('admin/js/admin-script.js'),
            true
        );
    }

    private function get_tabs() {
        return array(
            'display' => __('表示する場所', 'kashiwazaki-seo-published-last-updated-dates'),
            'design' => __('デザイン', 'kashiwazaki-seo-published-last-updated-dates'),
            'code' => __('ショートコード・PHP', 'kashiwazaki-seo-published-last-updated-dates'),
            'other' => __('その他', 'kashiwazaki-seo-published-last-updated-dates'),
        );
    }

    private function tab_url($tab = '') {
        $url = admin_url('admin.php?page=ksplud-settings');
        return $tab === '' ? $url : add_query_arg('tab', $tab, $url);
    }

    private function get_date_format_presets() {
        return array('Y年n月j日', 'Y年m月d日', 'Y/m/d', 'Y.m.d', 'Y-m-d', 'F j, Y');
    }

    /**
     * 設定画面に並べる投稿タイプ
     */
    private function get_selectable_post_types() {
        $post_types = get_post_types(array('public' => true), 'objects');
        unset($post_types['attachment']);
        return $post_types;
    }

    /**
     * 日付が出ている、いちばん新しい公開中の記事の URL (無ければ空)
     */
    private function get_sample_post_url() {
        $post_types = array();
        foreach (array_keys($this->get_selectable_post_types()) as $post_type) {
            if ($this->settings->is_enabled_for_post_type($post_type)
                && ($this->settings->should_show_published_for_post_type($post_type) || $this->settings->should_show_updated_for_post_type($post_type))) {
                $post_types[] = $post_type;
            }
        }

        if (!$post_types || $this->settings->get_display_position() === 'none') {
            return '';
        }

        $posts = get_posts(array('post_type' => $post_types, 'post_status' => 'publish', 'has_password' => false, 'numberposts' => 1));
        return $posts ? (string) get_permalink($posts[0]) : '';
    }

    /**
     * 項目の見出しと (i)。押すと、項目の下の説明が開く
     */
    private function row_start($id, $label, $help, $for = '') {
        ?>
        <tr id="ksplud-row-<?php echo esc_attr($id); ?>">
            <th scope="row">
                <?php if ($for !== '') : ?>
                    <label for="<?php echo esc_attr($for); ?>"><?php echo esc_html($label); ?></label>
                <?php else : ?>
                    <?php echo esc_html($label); ?>
                <?php endif; ?>
                <button type="button" class="ksplud-tip" aria-expanded="false" aria-controls="ksplud-help-<?php echo esc_attr($id); ?>" aria-label="<?php echo esc_attr($label . 'の説明'); ?>">i</button>
            </th>
            <td>
                <p class="ksplud-help" id="ksplud-help-<?php echo esc_attr($id); ?>"><?php echo esc_html($help); ?></p>
        <?php
    }

    private function row_end() {
        echo '</td></tr>';
    }

    private function render_code($code, $description) {
        ?>
        <tr>
            <td><?php echo esc_html($description); ?></td>
            <td><code><?php echo esc_html($code); ?></code></td>
            <td><button type="button" class="button button-small ksplud-copy" data-code="<?php echo esc_attr($code); ?>" aria-label="<?php echo esc_attr($description . 'をコピー'); ?>"><?php _e('コピー', 'kashiwazaki-seo-published-last-updated-dates'); ?></button></td>
        </tr>
        <?php
    }

    private function render_code_table($title, $note, $rows) {
        ?>
        <div class="ksplud-box">
            <h2><?php echo esc_html($title); ?></h2>
            <p><?php echo esc_html($note); ?></p>
            <table class="widefat ksplud-code-table">
                <thead><tr>
                    <th scope="col"><?php _e('表示するもの', 'kashiwazaki-seo-published-last-updated-dates'); ?></th>
                    <th scope="col"><?php _e('書き方', 'kashiwazaki-seo-published-last-updated-dates'); ?></th>
                    <th scope="col"><span class="screen-reader-text"><?php _e('コピー', 'kashiwazaki-seo-published-last-updated-dates'); ?></span></th>
                </tr></thead>
                <tbody>
                    <?php foreach ($rows as $row) { $this->render_code($row[0], $row[1]); } ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function render_settings_page() {
        $tabs = $this->get_tabs();
        $current_tab = isset($_GET['tab']) && is_string($_GET['tab']) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'display';
        $sample_url = $this->get_sample_post_url();
        ?>
        <div class="wrap ksplud-wrap">
            <h1>Kashiwazaki SEO Published &amp; Last Updated Dates</h1>
            <?php
            // 独自のメニューの画面では、保存の結果は自動では出ない
            settings_errors();
            ?>
            <p class="ksplud-links">
                <?php if ($sample_url !== '') : ?>
                    <a href="<?php echo esc_url($sample_url); ?>" target="_blank" rel="noopener"><?php _e('公開中の記事で表示を見る', 'kashiwazaki-seo-published-last-updated-dates'); ?><span class="screen-reader-text"><?php _e('（新しいタブで開く）', 'kashiwazaki-seo-published-last-updated-dates'); ?></span></a>
                <?php endif; ?>
                <?php if (file_exists(KSPLUD_PLUGIN_DIR . 'docs/index.html')) : ?>
                    <a href="<?php echo esc_url(KSPLUD_PLUGIN_URL . 'docs/index.html'); ?>" target="_blank" rel="noopener"><?php _e('マニュアル', 'kashiwazaki-seo-published-last-updated-dates'); ?><span class="screen-reader-text"><?php _e('（新しいタブで開く）', 'kashiwazaki-seo-published-last-updated-dates'); ?></span></a>
                <?php endif; ?>
            </p>

            <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e('設定の種類', 'kashiwazaki-seo-published-last-updated-dates'); ?>">
                <?php foreach ($tabs as $key => $label) : ?>
                    <a href="<?php echo esc_url($this->tab_url($key)); ?>" class="nav-tab<?php echo $key === $current_tab ? ' nav-tab-active' : ''; ?>" data-tab="<?php echo esc_attr($key); ?>"<?php echo $key === $current_tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </nav>

            <form method="post" action="options.php" id="ksplud-form">
                <?php
                settings_fields('ksplud_settings_group');
                // 見えていないタブの項目も同じフォームで送る (あるタブの保存で、別のタブの設定が消えないように)
                foreach (array_keys($tabs) as $key) :
                ?>
                    <div class="ksplud-panel" data-panel="<?php echo esc_attr($key); ?>"<?php echo $key === $current_tab ? '' : ' hidden'; ?>>
                        <?php call_user_func(array($this, 'render_tab_' . $key), $this->settings->get_option()); ?>
                    </div>
                <?php endforeach; ?>

                <div class="ksplud-save"<?php echo $current_tab === 'code' ? ' hidden' : ''; ?>>
                    <?php submit_button(__('設定を保存', 'kashiwazaki-seo-published-last-updated-dates'), 'primary', 'submit', false); ?>
                    <span class="ksplud-unsaved" role="status"></span>
                </div>
            </form>
        </div>
        <?php
    }

    private function render_tab_display($options) {
        ?>
        <div class="ksplud-box">
            <table class="form-table" role="presentation">
                <?php $this->row_start('position', __('表示位置', 'kashiwazaki-seo-published-last-updated-dates'), __('日付を本文のどこに自動で出すかを選びます。「自動表示しない」を選ぶと、ショートコードか PHP 関数を書いた所にだけ出ます。', 'kashiwazaki-seo-published-last-updated-dates'), 'ksplud-position'); ?>
                    <select id="ksplud-position" name="ksplud_settings[display_position]">
                        <option value="before" <?php selected($options['display_position'], 'before'); ?>><?php _e('記事の前', 'kashiwazaki-seo-published-last-updated-dates'); ?></option>
                        <option value="after" <?php selected($options['display_position'], 'after'); ?>><?php _e('記事の後', 'kashiwazaki-seo-published-last-updated-dates'); ?></option>
                        <option value="both" <?php selected($options['display_position'], 'both'); ?>><?php _e('記事の前後両方', 'kashiwazaki-seo-published-last-updated-dates'); ?></option>
                        <option value="none" <?php selected($options['display_position'], 'none'); ?>><?php _e('自動表示しない（ショートコードのみ）', 'kashiwazaki-seo-published-last-updated-dates'); ?></option>
                    </select>
                    <p id="ksplud-position-none"<?php echo $options['display_position'] === 'none' ? '' : ' hidden'; ?>>
                        <?php _e('日付は自動では出ません。', 'kashiwazaki-seo-published-last-updated-dates'); ?>
                        <a href="<?php echo esc_url($this->tab_url('code')); ?>" data-tab="code"><?php _e('ショートコードの書き方を見る', 'kashiwazaki-seo-published-last-updated-dates'); ?></a>
                    </p>
                <?php $this->row_end(); ?>

                <?php $this->row_start('modified', __('更新日の表示条件', 'kashiwazaki-seo-published-last-updated-dates'), __('公開してすぐの誤字の直しなどで更新日が出ないように、公開から24時間以内の更新は表示しません。外すと、公開後に一度でも更新した記事すべてに更新日が出ます。「更新日」だけを表示する投稿タイプでは、日付が何も出なくならないように、24時間以内でも日付を1つ出します。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <label>
                        <input type="checkbox" name="ksplud_settings[hide_if_not_modified]" value="1" <?php checked($options['hide_if_not_modified'], true); ?>>
                        <?php _e('公開から24時間以内の更新では、更新日を表示しない', 'kashiwazaki-seo-published-last-updated-dates'); ?>
                    </label>
                <?php $this->row_end(); ?>

                <?php $this->row_start('types', __('対象投稿タイプ', 'kashiwazaki-seo-published-last-updated-dates'), __('日付を出す投稿タイプにチェックを入れ、公開日・更新日のどちらを出すかを選びます。いちばん上の行のチェックで、まとめて切り替えられます。構造化データと Last-Modified ヘッダーも、ここで選んだ投稿タイプにだけ出ます。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <p id="ksplud-types-error" class="ksplud-error" role="alert" hidden><?php _e('投稿タイプを1つ以上選んでください。日付を自動で出したくないときは、上の「表示位置」で「自動表示しない」を選びます。', 'kashiwazaki-seo-published-last-updated-dates'); ?></p>
                    <table class="widefat striped ksplud-types">
                        <thead><tr>
                            <th scope="col"><label><input type="checkbox" class="ksplud-all" data-col="on"> <?php _e('投稿タイプ', 'kashiwazaki-seo-published-last-updated-dates'); ?></label></th>
                            <th scope="col"><label><input type="checkbox" class="ksplud-all" data-col="published"> <?php _e('公開日', 'kashiwazaki-seo-published-last-updated-dates'); ?></label></th>
                            <th scope="col"><label><input type="checkbox" class="ksplud-all" data-col="updated"> <?php _e('更新日', 'kashiwazaki-seo-published-last-updated-dates'); ?></label></th>
                        </tr></thead>
                        <tbody>
                        <?php
                        foreach ($this->get_selectable_post_types() as $post_type) :
                            $name = 'ksplud_settings[post_type_settings][' . $post_type->name . ']';
                            $is_enabled = $this->settings->is_enabled_for_post_type($post_type->name);
                            $columns = array(
                                // フロントの表示と同じ判定で初期値を決める (投稿タイプ別の設定が無ければ全体設定にフォールバック)
                                'published' => array(__('公開日を表示', 'kashiwazaki-seo-published-last-updated-dates'), $this->settings->should_show_published_for_post_type($post_type->name)),
                                'updated' => array(__('更新日を表示', 'kashiwazaki-seo-published-last-updated-dates'), $this->settings->should_show_updated_for_post_type($post_type->name)),
                            );
                        ?>
                            <tr class="<?php echo $is_enabled ? '' : 'ksplud-off'; ?>">
                                <td><label>
                                    <input type="checkbox" name="ksplud_settings[post_types][]" value="<?php echo esc_attr($post_type->name); ?>" data-col="on" <?php checked($is_enabled); ?>>
                                    <?php echo esc_html($post_type->label); ?> <span class="ksplud-slug"><?php echo esc_html($post_type->name); ?></span>
                                </label></td>
                                <?php foreach ($columns as $key => $column) : ?>
                                    <td>
                                        <?php // チェックを外したときも 0 が送られるようにする (両方外した状態を保存できるように) ?>
                                        <input type="hidden" name="<?php echo esc_attr($name . '[show_' . $key . ']'); ?>" value="0">
                                        <input type="checkbox" name="<?php echo esc_attr($name . '[show_' . $key . ']'); ?>" value="1" data-col="<?php echo esc_attr($key); ?>" aria-label="<?php echo esc_attr($post_type->label . ': ' . $column[0]); ?>" <?php checked($column[1], true); ?>>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php $this->row_end(); ?>
            </table>
        </div>
        <?php
    }

    private function render_preview($options) {
        $display = KSPLUD_Display::get_instance();
        $updated = time();
        $published = $updated - 90 * DAY_IN_SECONDS;
        $format = $this->settings->get_date_format();
        $text = function ($time) use ($format) {
            return function_exists('wp_date') ? wp_date($format, $time) : date_i18n($format, $time + (int) (get_option('gmt_offset') * HOUR_IN_SECONDS));
        };
        ?>
        <div class="ksplud-box ksplud-preview">
            <h2><?php _e('見本', 'kashiwazaki-seo-published-last-updated-dates'); ?></h2>
            <div class="ksplud-dates-wrapper ksplud-both-dates ksplud-pattern-<?php echo esc_attr($options['design_pattern']); ?>" id="ksplud-preview" data-style="<?php echo esc_attr($options['display_style']); ?>" style="--ksplud-date-color: <?php echo esc_attr($this->settings->get_date_color()); ?>">
                <?php
                echo $display->get_single_date_html('updated', $text($updated), $updated, true);
                echo $display->get_single_date_html('published', $text($published), $published, true);
                ?>
            </div>
            <?php foreach (array('published', 'updated') as $type) : ?>
                <template id="ksplud-icon-<?php echo esc_attr($type); ?>"><span class="ksplud-icon"><?php echo $display->get_icon($type); ?></span></template>
            <?php endforeach; ?>
        </div>
        <?php
    }

    private function render_tab_design($options) {
        $patterns = array(
            'badge' => __('バッジスタイル', 'kashiwazaki-seo-published-last-updated-dates'),
            'simple' => __('シンプルテキスト', 'kashiwazaki-seo-published-last-updated-dates'),
            'box' => __('ボックススタイル', 'kashiwazaki-seo-published-last-updated-dates'),
            'line' => __('ライン付きスタイル', 'kashiwazaki-seo-published-last-updated-dates'),
        );
        $styles = array(
            'icon_text' => __('アイコン + テキスト', 'kashiwazaki-seo-published-last-updated-dates'),
            'icon_only' => __('アイコンのみ', 'kashiwazaki-seo-published-last-updated-dates'),
            'text_only' => __('テキストのみ', 'kashiwazaki-seo-published-last-updated-dates'),
        );
        $presets = $this->get_date_format_presets();
        $is_preset = in_array($options['date_format'], $presets, true);
        $this->render_preview($options);
        ?>
        <div class="ksplud-box">
            <table class="form-table" role="presentation">
                <?php $this->row_start('pattern', __('デザインパターン', 'kashiwazaki-seo-published-last-updated-dates'), __('日付の囲み方を選びます。選ぶと、上の見本が変わります。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <fieldset>
                        <legend class="screen-reader-text"><?php _e('デザインパターン', 'kashiwazaki-seo-published-last-updated-dates'); ?></legend>
                        <?php foreach ($patterns as $key => $label) : ?>
                            <label class="ksplud-choice"><input type="radio" name="ksplud_settings[design_pattern]" value="<?php echo esc_attr($key); ?>" <?php checked($options['design_pattern'], $key); ?>> <?php echo esc_html($label); ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php $this->row_end(); ?>

                <?php $this->row_start('style', __('表示スタイル', 'kashiwazaki-seo-published-last-updated-dates'), __('アイコンとラベルのどちらを日付の前に付けるかを選びます。「アイコンのみ」でも、ラベルは読み上げソフトには伝わります。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <fieldset>
                        <legend class="screen-reader-text"><?php _e('表示スタイル', 'kashiwazaki-seo-published-last-updated-dates'); ?></legend>
                        <?php foreach ($styles as $key => $label) : ?>
                            <label class="ksplud-choice"><input type="radio" name="ksplud_settings[display_style]" value="<?php echo esc_attr($key); ?>" <?php checked($options['display_style'], $key); ?>> <?php echo esc_html($label); ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php $this->row_end(); ?>

                <?php $this->row_start('color', __('日付の色', 'kashiwazaki-seo-published-last-updated-dates'), __('アイコン・ラベル・日付の色です。公開日と更新日を両方出すときは、公開日が少し薄くなります。ショートコードの日付の色には使われません。', 'kashiwazaki-seo-published-last-updated-dates'), 'ksplud-color'); ?>
                    <input type="text" id="ksplud-color" name="ksplud_settings[date_color]" value="<?php echo esc_attr($this->settings->get_date_color()); ?>" class="color-picker" data-default-color="#0ea5e9">
                <?php $this->row_end(); ?>

                <?php $this->row_start('label', __('ラベル', 'kashiwazaki-seo-published-last-updated-dates'), __('日付の前に付ける文字です。空にすると、ラベルを付けません。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <p class="ksplud-field"><label for="ksplud-published-text"><?php _e('公開日', 'kashiwazaki-seo-published-last-updated-dates'); ?></label>
                        <input type="text" id="ksplud-published-text" name="ksplud_settings[published_text]" value="<?php echo esc_attr($options['published_text']); ?>" class="regular-text"></p>
                    <p class="ksplud-field"><label for="ksplud-updated-text"><?php _e('更新日', 'kashiwazaki-seo-published-last-updated-dates'); ?></label>
                        <input type="text" id="ksplud-updated-text" name="ksplud_settings[updated_text]" value="<?php echo esc_attr($options['updated_text']); ?>" class="regular-text"></p>
                <?php $this->row_end(); ?>

                <?php $this->row_start('format', __('日付の書式', 'kashiwazaki-seo-published-last-updated-dates'), __('一覧から選びます。一覧に無い形にしたいときは「自分で書く」を選び、PHP の日付の記号で書きます（Y=年、n=月、j=日、D=曜日）。', 'kashiwazaki-seo-published-last-updated-dates'), 'ksplud-format-preset'); ?>
                    <select id="ksplud-format-preset" hidden>
                        <?php foreach ($presets as $preset) : ?>
                            <option value="<?php echo esc_attr($preset); ?>" <?php selected($options['date_format'], $preset); ?>><?php echo esc_html(date_i18n($preset)); ?></option>
                        <?php endforeach; ?>
                        <option value="" <?php selected($is_preset, false); ?>><?php _e('自分で書く', 'kashiwazaki-seo-published-last-updated-dates'); ?></option>
                    </select>
                    <input type="text" id="ksplud-format" name="ksplud_settings[date_format]" value="<?php echo esc_attr($options['date_format']); ?>" class="regular-text" aria-label="<?php esc_attr_e('日付の書式（PHP の記号）', 'kashiwazaki-seo-published-last-updated-dates'); ?>">
                    <p><label>
                        <input type="checkbox" name="ksplud_settings[show_time]" value="1" <?php checked($options['show_time'], true); ?>>
                        <?php _e('時刻も表示する（例: 15:30）', 'kashiwazaki-seo-published-last-updated-dates'); ?>
                    </label></p>
                <?php $this->row_end(); ?>

                <?php $this->row_start('css', __('カスタムCSS', 'kashiwazaki-seo-published-last-updated-dates'), __('見た目をさらに変えたいときに、CSS を書きます。サイトの全ページに読み込まれます。上の見本には反映されないので、保存してから記事で確かめてください。', 'kashiwazaki-seo-published-last-updated-dates'), 'ksplud-css'); ?>
                    <textarea id="ksplud-css" name="ksplud_settings[custom_css]" rows="6" class="large-text code" spellcheck="false" placeholder=".ksplud-date { font-size: 15px; }"><?php echo esc_textarea($options['custom_css']); ?></textarea>
                <?php $this->row_end(); ?>
            </table>
        </div>
        <?php
    }

    private function render_tab_code() {
        $this->render_code_table(
            __('ショートコード', 'kashiwazaki-seo-published-last-updated-dates'),
            __('記事の本文やウィジェットに貼ると、その場所に日付が出ます。', 'kashiwazaki-seo-published-last-updated-dates'),
            array(
                array('[published_date]', __('公開日', 'kashiwazaki-seo-published-last-updated-dates')),
                array('[updated_date]', __('更新日', 'kashiwazaki-seo-published-last-updated-dates')),
                array('[publish_update_dates]', __('更新日と公開日の両方', 'kashiwazaki-seo-published-last-updated-dates')),
                array('[published_date format="Y/m/d" icon="false"]', __('公開日（書式を指定・アイコンなし）', 'kashiwazaki-seo-published-last-updated-dates')),
                array('[updated_date label="最終更新" class="my-date"]', __('更新日（ラベルと CSS のクラスを指定）', 'kashiwazaki-seo-published-last-updated-dates')),
                array('[updated_date hide_if_not_modified="false"]', __('更新日（公開から24時間以内の更新でも出す）', 'kashiwazaki-seo-published-last-updated-dates')),
            )
        );
        $this->render_code_table(
            __('PHP 関数', 'kashiwazaki-seo-published-last-updated-dates'),
            __('テーマのテンプレート（single.php や page.php）に書くときに使います。', 'kashiwazaki-seo-published-last-updated-dates'),
            array(
                array('<?php KSPLUD_Display::display_both_dates(); ?>', __('設定どおりの日付', 'kashiwazaki-seo-published-last-updated-dates')),
                array('<?php KSPLUD_Display::display_published_date(); ?>', __('公開日', 'kashiwazaki-seo-published-last-updated-dates')),
                array('<?php KSPLUD_Display::display_updated_date(); ?>', __('更新日', 'kashiwazaki-seo-published-last-updated-dates')),
                array('<?php KSPLUD_Display::display_published_date(123); ?>', __('ID が 123 の記事の公開日', 'kashiwazaki-seo-published-last-updated-dates')),
                array('<?php echo KSPLUD_Display::get_published_date(); ?>', __('公開日の文字だけ', 'kashiwazaki-seo-published-last-updated-dates')),
                array('<?php echo KSPLUD_Display::get_updated_date(); ?>', __('更新日の文字だけ', 'kashiwazaki-seo-published-last-updated-dates')),
                array("<?php echo KSPLUD_Display::get_published_date(null, 'Y/m/d'); ?>", __('公開日の文字だけ（書式を指定）', 'kashiwazaki-seo-published-last-updated-dates')),
            )
        );
    }

    private function render_tab_other($options) {
        ?>
        <div class="ksplud-box">
            <table class="form-table" role="presentation">
                <?php $this->row_start('schema', __('構造化データ', 'kashiwazaki-seo-published-last-updated-dates'), __('公開日と更新日を、検索エンジンが読む形（JSON-LD）でもページに入れます。テーマやほかの SEO プラグインが出す Article などとは別の種類（DigitalDocument）です。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <label>
                        <input type="checkbox" name="ksplud_settings[enable_schema]" value="1" <?php checked($options['enable_schema'], true); ?>>
                        <?php _e('日付の構造化データを出力する', 'kashiwazaki-seo-published-last-updated-dates'); ?>
                    </label>
                <?php $this->row_end(); ?>

                <?php $this->row_start('revalidate', __('記事を直したとき', 'kashiwazaki-seo-published-last-updated-dates'), __('チェックを入れると、前に記事を見た人にも、いつも新しいページが出ます（Cache-Control ヘッダーを付けます）。外すと、ブラウザに残った古いページがしばらく出ることがあります。サーバー側のページキャッシュが効かなくなり、表示が遅くなったときは外してください。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <label>
                        <input type="checkbox" name="ksplud_settings[always_revalidate]" value="1" <?php checked($options['always_revalidate'], true); ?>>
                        <?php _e('前に見た人にも、いつも新しいページを出す', 'kashiwazaki-seo-published-last-updated-dates'); ?>
                    </label>
                <?php $this->row_end(); ?>

                <?php $this->row_start('uninstall', __('削除するとき', 'kashiwazaki-seo-published-last-updated-dates'), __('チェックを入れて保存しておくと、「プラグイン」の画面でこのプラグインを削除したときに、この画面の設定もデータベースから消えます。停止しただけでは消えません。', 'kashiwazaki-seo-published-last-updated-dates')); ?>
                    <label>
                        <input type="checkbox" name="ksplud_settings[delete_on_uninstall]" value="1" <?php checked($options['delete_on_uninstall'], true); ?>>
                        <?php _e('プラグインを削除したら、設定も消す', 'kashiwazaki-seo-published-last-updated-dates'); ?>
                    </label>
                <?php $this->row_end(); ?>
            </table>
            <p class="ksplud-about">
                <?php echo esc_html(sprintf(__('バージョン %s', 'kashiwazaki-seo-published-last-updated-dates'), KSPLUD_VERSION)); ?> ／
                <?php _e('作者: 柏崎剛', 'kashiwazaki-seo-published-last-updated-dates'); ?>（<a href="https://www.tsuyoshikashiwazaki.jp/" target="_blank" rel="noopener"><?php _e('SEO対策研究室', 'kashiwazaki-seo-published-last-updated-dates'); ?></a>）
            </p>
        </div>
        <?php
    }

    /**
     * データベースが 4 バイトの文字 (絵文字など) を保存できるか
     */
    private function can_store_4byte() {
        global $wpdb;
        return $wpdb->get_col_charset($wpdb->options, 'option_value') === 'utf8mb4';
    }

    /**
     * 4 バイトの文字を $format の形に置き換える。
     * utf8mb3 のデータベースでは、そのままだと設定全体の保存が失敗する (それでも「保存しました」と出る)
     */
    private function replace_4byte($text, $format) {
        if ($this->can_store_4byte()) {
            return $text;
        }

        return (string) preg_replace_callback('/[\x{10000}-\x{10FFFF}]/u', function ($m) use ($format) {
            $b = array_values(unpack('C4', $m[0]));
            $code = (($b[0] & 7) << 18) | (($b[1] & 63) << 12) | (($b[2] & 63) << 6) | ($b[3] & 63);
            return sprintf($format, $code);
        }, $text);
    }

    private function choice($input, $key, $allowed, $default) {
        return isset($input[$key]) && in_array($input[$key], $allowed, true) ? $input[$key] : $default;
    }

    public function sanitize_settings($input) {
        $input = is_array($input) ? $input : array();
        $defaults = $this->settings->get_default_options();
        $text = function ($key) use ($input, $defaults) {
            return isset($input[$key]) && is_string($input[$key]) ? sanitize_text_field($input[$key]) : $defaults[$key];
        };
        $sanitized = array();

        $sanitized['display_position'] = $this->choice($input, 'display_position', array('before', 'after', 'both', 'none'), $defaults['display_position']);
        $sanitized['post_types'] = isset($input['post_types']) && is_array($input['post_types']) ? array_values(array_map('sanitize_text_field', $input['post_types'])) : $defaults['post_types'];
        $sanitized['display_style'] = $this->choice($input, 'display_style', array('icon_text', 'icon_only', 'text_only'), $defaults['display_style']);
        // 書式の中では文字参照が日付の記号として読まれるため、保存できない文字は取り除く
        $sanitized['date_format'] = $this->replace_4byte($text('date_format'), '');
        if ($sanitized['date_format'] === '') {
            $sanitized['date_format'] = $defaults['date_format'];
        }
        $sanitized['show_time'] = isset($input['show_time']) && $input['show_time'] == '1';
        $sanitized['enable_schema'] = isset($input['enable_schema']) && $input['enable_schema'] == '1';
        $sanitized['always_revalidate'] = isset($input['always_revalidate']) && $input['always_revalidate'] == '1';
        $sanitized['delete_on_uninstall'] = isset($input['delete_on_uninstall']) && $input['delete_on_uninstall'] == '1';

        // 投稿タイプ別設定のサニタイズ
        $sanitized['post_type_settings'] = array();
        if (isset($input['post_type_settings']) && is_array($input['post_type_settings'])) {
            foreach ($input['post_type_settings'] as $post_type => $settings) {
                if (is_array($settings)) {
                    $sanitized['post_type_settings'][sanitize_text_field($post_type)] = array(
                        'show_published' => isset($settings['show_published']) && $settings['show_published'] == '1',
                        'show_updated' => isset($settings['show_updated']) && $settings['show_updated'] == '1'
                    );
                }
            }
        }

        // いま登録されていない投稿タイプ (作っているプラグインを止めている間など) は画面に出ないので、前の設定を引き継ぐ
        $selectable = $this->get_selectable_post_types();
        foreach ($this->settings->get_enabled_post_types() as $post_type) {
            if (!isset($selectable[$post_type]) && !in_array($post_type, $sanitized['post_types'], true)) {
                $sanitized['post_types'][] = $post_type;
            }
        }
        foreach ((array) $this->settings->get_option('post_type_settings', array()) as $post_type => $settings) {
            if (!isset($selectable[$post_type]) && !isset($sanitized['post_type_settings'][$post_type])) {
                $sanitized['post_type_settings'][$post_type] = $settings;
            }
        }

        // 後方互換性のためのレガシー設定 (投稿タイプ別の設定が無い投稿タイプの既定値)。
        // 設定画面にはこの入力が無いので、送られないときは既定の「表示する」にする
        // (以前は保存のたびに false になり、後から増えた投稿タイプで日付が表示されなくなっていた)
        $sanitized['show_published'] = isset($input['show_published']) ? $input['show_published'] == '1' : true;
        $sanitized['show_updated'] = isset($input['show_updated']) ? $input['show_updated'] == '1' : true;
        $sanitized['published_text'] = $this->replace_4byte($text('published_text'), '&#x%x;');
        $sanitized['updated_text'] = $this->replace_4byte($text('updated_text'), '&#x%x;');
        $color = isset($input['date_color']) && is_string($input['date_color']) ? sanitize_hex_color(trim($input['date_color'])) : '';
        $sanitized['date_color'] = $color ? $color : $defaults['date_color'];
        $sanitized['design_pattern'] = $this->choice($input, 'design_pattern', array('badge', 'simple', 'box', 'line'), $defaults['design_pattern']);
        $sanitized['hide_if_not_modified'] = isset($input['hide_if_not_modified']) && $input['hide_if_not_modified'] == '1';
        $sanitized['modified_threshold'] = 86400;
        $sanitized['icon_style'] = 'default';
        // CSS の中では「\1f4c5 」の形で書くと、同じ文字になる
        $sanitized['custom_css'] = isset($input['custom_css']) && is_string($input['custom_css']) ? $this->replace_4byte(KSPLUD_Settings::clean_css($input['custom_css']), '\\%x ') : '';

        return $sanitized;
    }
}
