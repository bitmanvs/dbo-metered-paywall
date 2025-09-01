<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Metered_Paywall_Uninstall {
    public static function run() {
        require_once dirname( __FILE__ ) . '/class-db.php';
        Metered_Paywall_DB::drop_tables();
        // Delete plugin options if any
        delete_option( 'metered_paywall_settings' );
    }
}
