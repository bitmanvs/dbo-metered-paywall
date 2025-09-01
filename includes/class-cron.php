<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Metered_Paywall_Cron {
    public function __construct() {
        add_action( 'metered_paywall_cron_reset', array( $this, 'reset_counts' ) );
        if ( ! wp_next_scheduled( 'metered_paywall_cron_reset' ) ) {
            wp_schedule_event( time(), 'daily', 'metered_paywall_cron_reset' );
        }
    }

    public function reset_counts() {
        // Reset metering counts and log results
    }

    public static function unschedule() {
        $timestamp = wp_next_scheduled( 'metered_paywall_cron_reset' );
        if ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'metered_paywall_cron_reset' );
        }
    }
}
