<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Metered_Paywall {
    public static $instance = null;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Init hooks
        add_action( 'plugins_loaded', array( $this, 'init' ) );
        register_activation_hook( __FILE__, array( 'Metered_Paywall', 'activate' ) );
        register_deactivation_hook( __FILE__, array( 'Metered_Paywall', 'deactivate' ) );
        register_uninstall_hook( __FILE__, array( 'Metered_Paywall', 'uninstall' ) );
    }

    public function init() {
        require_once dirname( __FILE__ ) . '/includes/class-db.php';
        require_once dirname( __FILE__ ) . '/includes/class-admin.php';
        require_once dirname( __FILE__ ) . '/includes/class-metering.php';
        require_once dirname( __FILE__ ) . '/includes/class-frontend.php';
        require_once dirname( __FILE__ ) . '/includes/class-cron.php';
        require_once dirname( __FILE__ ) . '/includes/class-uninstall.php';

        if ( is_admin() ) {
            new Metered_Paywall_Admin();
        }
        new Metered_Paywall_Frontend();
        new Metered_Paywall_Metering();
        new Metered_Paywall_Cron();
    }

    public static function activate() {
        require_once dirname( __FILE__ ) . '/includes/class-db.php';
        Metered_Paywall_DB::create_tables();
    }

    public static function deactivate() {
        require_once dirname( __FILE__ ) . '/includes/class-cron.php';
        Metered_Paywall_Cron::unschedule();
    }

    public static function uninstall() {
        require_once dirname( __FILE__ ) . '/includes/class-uninstall.php';
        Metered_Paywall_Uninstall::run();
    }
}
