<?php
if (!defined('ABSPATH')) {
    exit;
}

class KSPLUD_Schema {
    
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
        if ($this->settings->should_display_schema()) {
            add_action('wp_head', array($this, 'output_schema_markup'));
        }
    }
    
    public function output_schema_markup() {
        if (!is_singular()) {
            return;
        }
        
        $post_id = get_queried_object_id();
        $post_type = get_post_type($post_id);
        if (!$this->settings->is_enabled_for_post_type($post_type)) {
            return;
        }
        
        $schema = $this->generate_article_schema($post_id);
        
        if (!empty($schema)) {
            echo '<!-- Kashiwazaki SEO Published & Last Updated Dates - Schema.org Markup Start -->' . "\n";
            echo '<script type="application/ld+json">' . wp_json_encode($schema) . '</script>' . "\n";
            echo '<!-- Kashiwazaki SEO Published & Last Updated Dates - Schema.org Markup End -->' . "\n";
        }
    }
    
    private function generate_article_schema($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return array();
        }
        
        $url = get_permalink($post_id);
        $date_published = KSPLUD_Display::get_post_date_text($post_id, 'published', 'c');
        $date_modified = KSPLUD_Display::get_post_date_text($post_id, 'updated', 'c');
        
        $graph = array();
        
        $graph[] = array(
            '@type' => 'DigitalDocument',
            '@id' => $url . '#doc',
            'url' => $url,
            'datePublished' => $date_published,
            'dateModified' => $date_modified
        );
        
        $graph[] = array(
            '@type' => 'CreateAction',
            '@id' => $url . '#create',
            'startTime' => $date_published,
            'object' => array(
                '@id' => $url . '#doc'
            )
        );
        
        if ($date_modified !== $date_published) {
            $graph[] = array(
                '@type' => 'UpdateAction',
                '@id' => $url . '#update',
                'startTime' => $date_modified,
                'object' => array(
                    '@id' => $url . '#doc'
                )
            );
        }
        
        $schema = array(
            '@context' => 'https://schema.org',
            '@graph' => $graph
        );
        
        return $schema;
    }
}