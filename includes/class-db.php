<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Metered_Paywall_DB {
    public static $views_table = 'metered_paywall_views';
    public static $exclusions_table = 'metered_paywall_exclusions';

    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $views = $wpdb->prefix . self::$views_table;
        $exclusions = $wpdb->prefix . self::$exclusions_table;

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( "CREATE TABLE $views (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NULL,
            device_id VARCHAR(64) NULL,
            article_id BIGINT UNSIGNED NOT NULL,
            article_title TEXT NOT NULL,
            viewed_at DATETIME NOT NULL,
            ip_address VARCHAR(45) NULL,
            metering_period_start DATETIME NOT NULL,
            metering_period_days INT NOT NULL,
            subscription_status VARCHAR(32) NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY device_id (device_id),
            KEY article_id (article_id),
            KEY viewed_at (viewed_at)
        ) $charset_collate;" );

        dbDelta( "CREATE TABLE $exclusions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NULL,
            device_id VARCHAR(64) NULL,
            type ENUM('user','device') NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY device_id (device_id)
        ) $charset_collate;" );
    }

    public static function drop_tables() {
        global $wpdb;
        $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}" . self::$views_table );
        $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}" . self::$exclusions_table );
    }

    // Add more methods for logging/fetching views, exclusions, etc.
}
