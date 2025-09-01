<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Metered_Paywall_Metering {
    private $db;
    private $settings;

    public function __construct() {
        $this->db = new Metered_Paywall_DB();
        $this->settings = get_option('metered_paywall_settings', array());
        add_action('template_redirect', array($this, 'maybe_log_view'));
    }

    /**
     * Identify the current user or device.
     * @return array [ 'user_id' => int|null, 'device_id' => string|null ]
     */
    public function get_user_or_device() {
        if ( is_user_logged_in() ) {
            return array('user_id' => get_current_user_id(), 'device_id' => null);
        } else {
            if ( isset($_COOKIE['metered_paywall_device_id']) ) {
                $device_id = sanitize_text_field($_COOKIE['metered_paywall_device_id']);
            } else {
                $device_id = wp_generate_password(32, false, false);
                setcookie('metered_paywall_device_id', $device_id, time() + 365*24*60*60, COOKIEPATH, COOKIE_DOMAIN);
                $_COOKIE['metered_paywall_device_id'] = $device_id;
            }
            return array('user_id' => null, 'device_id' => $device_id);
        }
    }

    /**
     * Log a view if not excluded and not already counted in the current window.
     */
    public function maybe_log_view() {
        if ( ! is_singular('post') ) return;
        global $post;
        $ids = $this->get_user_or_device();
        // Exclude by user or device
        if ( $this->is_excluded($ids['user_id'], $ids['device_id']) ) return;
        // Exclude by page/post ID from settings
        $settings = get_option('metered_paywall_settings', array());
        if ( !empty($settings['exclude_page_ids']) ) {
            $exclude_ids = array_map('trim', explode(',', $settings['exclude_page_ids']));
            if ( in_array($post->ID, $exclude_ids) ) return;
        }
        $period_days = $this->get_metering_period_days($ids['user_id']);
        $period_start = $this->get_period_start($ids['user_id'], $ids['device_id'], $period_days);
        $already_viewed = $this->has_viewed_article($ids['user_id'], $ids['device_id'], $post->ID, $period_start, $period_days);
        if ( ! $already_viewed ) {
            $this->log_view($ids['user_id'], $ids['device_id'], $post->ID, $post->post_title, $period_start, $period_days);
        }
    }

    /**
     * Log a view in the DB.
     */
    public function log_view($user_id, $device_id, $article_id, $article_title, $period_start, $period_days) {
        global $wpdb;
        $table = $wpdb->prefix . Metered_Paywall_DB::$views_table;
        $wpdb->insert($table, array(
            'user_id' => $user_id,
            'device_id' => $device_id,
            'article_id' => $article_id,
            'article_title' => $article_title,
            'viewed_at' => current_time('mysql'),
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'metering_period_start' => $period_start,
            'metering_period_days' => $period_days,
            'subscription_status' => $this->get_subscription_status($user_id)
        ));
    }

    /**
     * Check if the user/device has already viewed this article in the current window.
     */
    public function has_viewed_article($user_id, $device_id, $article_id, $period_start, $period_days) {
        global $wpdb;
        $table = $wpdb->prefix . Metered_Paywall_DB::$views_table;
        $where = $user_id ? $wpdb->prepare('user_id = %d', $user_id) : $wpdb->prepare('device_id = %s', $device_id);
        $sql = $wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE $where AND article_id = %d AND viewed_at >= %s AND viewed_at < %s",
            $article_id, $period_start, $this->get_period_end($period_start, $period_days)
        );
        return $wpdb->get_var($sql) > 0;
    }

    /**
     * Get the start of the current metering period for this user/device.
     */
    public function get_period_start($user_id, $device_id, $period_days) {
        global $wpdb;
        $table = $wpdb->prefix . Metered_Paywall_DB::$views_table;
        $where = $user_id ? $wpdb->prepare('user_id = %d', $user_id) : $wpdb->prepare('device_id = %s', $device_id);
        $sql = $wpdb->prepare(
            "SELECT MIN(viewed_at) FROM $table WHERE $where AND viewed_at >= %s",
            gmdate('Y-m-d H:i:s', strtotime('-' . $period_days . ' days'))
        );
        $first = $wpdb->get_var($sql);
        return $first ? $first : current_time('mysql');
    }

    public function get_period_end($period_start, $period_days) {
        return date('Y-m-d H:i:s', strtotime($period_start . ' + ' . $period_days . ' days'));
    }

    /**
     * Get the number of unique articles viewed in the current window.
     */
    public function get_views_count($user_id, $device_id, $period_start, $period_days) {
        global $wpdb;
        $table = $wpdb->prefix . Metered_Paywall_DB::$views_table;
        $where = $user_id ? $wpdb->prepare('user_id = %d', $user_id) : $wpdb->prepare('device_id = %s', $device_id);
        $sql = $wpdb->prepare(
            "SELECT COUNT(DISTINCT article_id) FROM $table WHERE $where AND viewed_at >= %s AND viewed_at < %s",
            $period_start, $this->get_period_end($period_start, $period_days)
        );
        return (int) $wpdb->get_var($sql);
    }

    /**
     * Check if the user/device is excluded (admin, bot, or on exclusion list).
     */
    public function is_excluded($user_id, $device_id) {
        // Exclude admins
        if ( $user_id && user_can($user_id, 'manage_options') ) return true;
        // Exclude bots
        if ( $this->is_bot() ) return true;
        // Exclusion list in DB
        global $wpdb;
        $table = $wpdb->prefix . Metered_Paywall_DB::$exclusions_table;
        if ( $user_id ) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE user_id = %d", $user_id));
            if ( $exists ) return true;
        }
        if ( $device_id ) {
            $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE device_id = %s", $device_id));
            if ( $exists ) return true;
        }
        // Exclusion list from settings
        $settings = get_option('metered_paywall_settings', array());
        if ( $user_id && !empty($settings['exclude_user_ids']) ) {
            $ids = array_map('trim', explode(',', $settings['exclude_user_ids']));
            if ( in_array($user_id, $ids) ) return true;
        }
        return false;
    }

    /**
     * Simple bot detection.
     */
    public function is_bot() {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower($_SERVER['HTTP_USER_AGENT']) : '';
        $bots = array('bot','crawl','slurp','spider','mediapartners','google','bing','yandex','baidu','duckduck','sogou','exabot','facebot','ia_archiver');
        foreach ( $bots as $bot ) {
            if ( strpos($ua, $bot) !== false ) return true;
        }
        return false;
    }

    /**
     * Get metering period days for user type.
     */
    public function get_metering_period_days($user_id) {
        // Example: fallback to 30 days if not set
        if ( $user_id ) {
            return isset($this->settings['logged_in_period_days']) ? intval($this->settings['logged_in_period_days']) : 30;
        } else {
            return isset($this->settings['anon_period_days']) ? intval($this->settings['anon_period_days']) : 30;
        }
    }

    /**
     * Get subscription status for user (stub for now).
     */
    public function get_subscription_status($user_id) {
        // TODO: Integrate with payment/subscription system
        return $user_id ? 'unpaid' : 'anonymous';
    }

    /**
     * Check if user/device is over the free view limit.
     */
    public function is_over_limit($user_id, $device_id) {
        $period_days = $this->get_metering_period_days($user_id);
        $period_start = $this->get_period_start($user_id, $device_id, $period_days);
        $count = $this->get_views_count($user_id, $device_id, $period_start, $period_days);
        $limit = $user_id ? intval($this->settings['logged_in_free_views']) : intval($this->settings['anon_free_views']);
        return $count >= $limit;
    }
}
