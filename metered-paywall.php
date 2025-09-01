<?php
/**
 * Main PHP file used to for initial calls to DBO Metered Paywall classes and functions.
 *
 * @package DBO Metered Paywall
 * @since 1.0.0
 */

/*
Plugin Name: DBO Metered Paywall
Description: A robust metered paywall plugin for Daily Brief Online, providing flexible free and premium subscription options with fully customizable access periods and pricing to optimize reader engagement and revenue.
Author: DBO Dev Team
Version: 1.0.0
Tags: paywall, metered, subscription, news, membership
Stable tag: 1.0.0
License: GPLv2
*/

// Define Global Macros
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! defined( 'DBO_STORE_URL' ) ) {
    define( 'DBO_STORE_URL', 'https://dbo-staging.courthousenews.com' );
}
define( 'METERED_PAYWALL_NAME', 'DBO Metered Paywall for WordPress' );
define( 'METERED_PAYWALL_SLUG', 'metered-paywall' );
define( 'METERED_PAYWALL_VERSION', '1.0.0' );
define( 'METERED_PAYWALL_DB_VERSION', '1.0.0' );
define( 'METERED_PAYWALL_URL', plugin_dir_url( __FILE__ ) );
define( 'METERED_PAYWALL_PATH', plugin_dir_path( __FILE__ ) );
define( 'METERED_PAYWALL_BASENAME', plugin_basename( __FILE__ ) );
define( 'METERED_PAYWALL_REL_DIR', dirname( METERED_PAYWALL_BASENAME ) );

// Example payment gateway constants (customize as needed)
if ( ! defined( 'METERED_PAYWALL_PAYPAL_LIVE_URL' ) ) {
    define( 'METERED_PAYWALL_PAYPAL_LIVE_URL', 'https://www.paypal.com/' );
}
if ( ! defined( 'METERED_PAYWALL_PAYPAL_SANDBOX_URL' ) ) {
    define( 'METERED_PAYWALL_PAYPAL_SANDBOX_URL', 'https://www.sandbox.paypal.com/' );
}

require_once dirname( __FILE__ ) . '/class.php';

Metered_Paywall::instance();
