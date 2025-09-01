<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Metered_Paywall_Admin {
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'wp_ajax_mpw_uninstall', array( $this, 'ajax_uninstall' ) );
    }

    public function add_admin_menu() {
        add_menu_page(
            __( 'Metered Paywall', 'metered-paywall' ),
            __( 'Metered Paywall', 'metered-paywall' ),
            'manage_options',
            'metered-paywall',
            array( $this, 'settings_page' ),
            'dashicons-lock',
            60
        );
    }

    public function register_settings() {
        register_setting( 'metered_paywall_settings', 'metered_paywall_settings' );
        add_settings_section( 'metered_paywall_main', __( 'Paywall Settings', 'metered-paywall' ), null, 'metered-paywall' );
        add_settings_field( 'anon_free_views', __( 'Anonymous Free Views', 'metered-paywall' ), array( $this, 'field_anon_free_views' ), 'metered-paywall', 'metered_paywall_main' );
        add_settings_field( 'logged_in_free_views', __( 'Logged-in Free Views', 'metered-paywall' ), array( $this, 'field_logged_in_free_views' ), 'metered-paywall', 'metered_paywall_main' );
        add_settings_field( 'anon_period_days', __( 'Anonymous Metering Period (days)', 'metered-paywall' ), array( $this, 'field_anon_period_days' ), 'metered-paywall', 'metered_paywall_main' );
        add_settings_field( 'logged_in_period_days', __( 'Logged-in Metering Period (days)', 'metered-paywall' ), array( $this, 'field_logged_in_period_days' ), 'metered-paywall', 'metered_paywall_main' );
        add_settings_field( 'char_limit', __( 'Character Limit After Free Views', 'metered-paywall' ), array( $this, 'field_char_limit' ), 'metered-paywall', 'metered_paywall_main' );
        add_settings_field( 'subscription_price', __( 'Subscription Price ($)', 'metered-paywall' ), array( $this, 'field_subscription_price' ), 'metered-paywall', 'metered_paywall_main' );
        add_settings_field( 'exclude_user_ids', __( 'Exclude User IDs (comma separated)', 'metered-paywall' ), array( $this, 'field_exclude_user_ids' ), 'metered-paywall', 'metered_paywall_main' );
        add_settings_field( 'exclude_page_ids', __( 'Exclude Page/Post IDs (comma separated)', 'metered-paywall' ), array( $this, 'field_exclude_page_ids' ), 'metered-paywall', 'metered_paywall_main' );
    }

    public function field_anon_free_views() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="number" name="metered_paywall_settings[anon_free_views]" value="' . esc_attr($opts['anon_free_views'] ?? 3) . '" min="0">';
    }
    public function field_logged_in_free_views() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="number" name="metered_paywall_settings[logged_in_free_views]" value="' . esc_attr($opts['logged_in_free_views'] ?? 5) . '" min="0">';
    }
    public function field_anon_period_days() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="number" name="metered_paywall_settings[anon_period_days]" value="' . esc_attr($opts['anon_period_days'] ?? 30) . '" min="1">';
    }
    public function field_logged_in_period_days() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="number" name="metered_paywall_settings[logged_in_period_days]" value="' . esc_attr($opts['logged_in_period_days'] ?? 30) . '" min="1">';
    }
    public function field_char_limit() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="number" name="metered_paywall_settings[char_limit]" value="' . esc_attr($opts['char_limit'] ?? 200) . '" min="10">';
    }
    public function field_subscription_price() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="number" name="metered_paywall_settings[subscription_price]" value="' . esc_attr($opts['subscription_price'] ?? 40) . '" min="1">';
    }
    public function field_exclude_user_ids() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="text" name="metered_paywall_settings[exclude_user_ids]" value="' . esc_attr($opts['exclude_user_ids'] ?? '') . '">';
    }
    public function field_exclude_page_ids() {
        $opts = get_option('metered_paywall_settings', array());
        echo '<input type="text" name="metered_paywall_settings[exclude_page_ids]" value="' . esc_attr($opts['exclude_page_ids'] ?? '') . '">';
    }

    public function settings_page() {
        echo '<div class="wrap"><h1>' . esc_html__( 'Metered Paywall Settings', 'metered-paywall' ) . '</h1>';
        echo '<form method="post" action="options.php">';
        settings_fields( 'metered_paywall_settings' );
        do_settings_sections( 'metered-paywall' );
        submit_button();
        echo '</form>';
        // Uninstall button
        echo '<hr><h2 style="color:red;">' . esc_html__('Danger Zone','metered-paywall') . '</h2>';
        echo '<p>' . esc_html__('Uninstalling will delete all plugin data. This action cannot be undone!','metered-paywall') . '</p>';
        echo '<button id="mpw-uninstall-btn" style="background:#d63638;color:#fff;padding:0.5em 1em;border:none;border-radius:3px;cursor:pointer;">' . esc_html__('Uninstall Plugin','metered-paywall') . '</button>';
        echo '<script>document.getElementById("mpw-uninstall-btn").onclick=function(e){e.preventDefault();if(confirm("Are you sure you want to uninstall Metered Paywall? This cannot be undone.")){jQuery.post(ajaxurl,{action:"mpw_uninstall",_wpnonce:"'+wp_create_nonce('mpw_uninstall')+'"},function(resp){alert(resp.data);location.reload();});}}</script>';
        // User history UI
        echo '<h2>' . esc_html__( 'User/View History', 'metered-paywall' ) . '</h2>';
        $filter = isset($_GET['mpw_user_filter']) ? sanitize_text_field($_GET['mpw_user_filter']) : '';
        $article_filter = isset($_GET['mpw_article_filter']) ? intval($_GET['mpw_article_filter']) : '';
        $date_from = isset($_GET['mpw_date_from']) ? sanitize_text_field($_GET['mpw_date_from']) : '';
        $date_to = isset($_GET['mpw_date_to']) ? sanitize_text_field($_GET['mpw_date_to']) : '';
        echo '<form method="get" style="margin-bottom:1em;">';
        echo '<input type="text" name="mpw_user_filter" placeholder="User ID or Device ID" value="' . esc_attr($filter) . '"> ';
        echo '<input type="number" name="mpw_article_filter" placeholder="Article ID" value="' . esc_attr($article_filter) . '" style="width:100px;"> ';
        echo '<input type="date" name="mpw_date_from" value="' . esc_attr($date_from) . '"> - ';
        echo '<input type="date" name="mpw_date_to" value="' . esc_attr($date_to) . '"> ';
        echo '<input type="submit" value="Filter">';
        echo '</form>';
        global $wpdb;
        $table = $wpdb->prefix . Metered_Paywall_DB::$views_table;
        $where = array();
        if ( $filter ) {
            if ( is_numeric($filter) ) {
                $where[] = $wpdb->prepare('user_id = %d', $filter);
            } else {
                $where[] = $wpdb->prepare('device_id = %s', $filter);
            }
        }
        if ( $article_filter ) {
            $where[] = $wpdb->prepare('article_id = %d', $article_filter);
        }
        if ( $date_from ) {
            $where[] = $wpdb->prepare('viewed_at >= %s', $date_from . ' 00:00:00');
        }
        if ( $date_to ) {
            $where[] = $wpdb->prepare('viewed_at <= %s', $date_to . ' 23:59:59');
        }
        $where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $rows = $wpdb->get_results("SELECT * FROM $table $where_sql ORDER BY viewed_at DESC LIMIT 100");
        echo '<table class="widefat striped"><thead><tr><th>User ID</th><th>Device ID</th><th>Article ID</th><th>Title</th><th>Viewed At</th><th>IP</th><th>Status</th></tr></thead><tbody>';
        if ( $rows ) {
            foreach ( $rows as $row ) {
                echo '<tr>';
                echo '<td>' . esc_html($row->user_id) . '</td>';
                echo '<td>' . esc_html($row->device_id) . '</td>';
                echo '<td>' . esc_html($row->article_id) . '</td>';
                echo '<td>' . esc_html($row->article_title) . '</td>';
                echo '<td>' . esc_html($row->viewed_at) . '</td>';
                echo '<td>' . esc_html($row->ip_address) . '</td>';
                echo '<td>' . esc_html($row->subscription_status) . '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="7">' . esc_html__('No history found.','metered-paywall') . '</td></tr>';
        }
        echo '</tbody></table>';
        echo '</div>';
    }

    public function ajax_uninstall() {
        check_ajax_referer('mpw_uninstall');
        if ( current_user_can('manage_options') ) {
            require_once dirname(__FILE__).'/class-uninstall.php';
            Metered_Paywall_Uninstall::run();
            wp_send_json_success('Metered Paywall uninstalled. Please deactivate the plugin.');
        } else {
            wp_send_json_error('Permission denied.');
        }
    }
}
