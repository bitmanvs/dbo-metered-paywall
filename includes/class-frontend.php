<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Metered_Paywall_Frontend {
    private $metering;
    private $settings;

    public function __construct() {
        $this->metering = new Metered_Paywall_Metering();
        $this->settings = get_option('metered_paywall_settings', array());
        add_filter( 'the_content', array( $this, 'filter_content' ) );
        add_action( 'wp_footer', array( $this, 'paywall_modal' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
    }

    public function filter_content( $content ) {
        if ( ! is_singular('post') ) return $content;
        $ids = $this->metering->get_user_or_device();
        if ( $this->metering->is_excluded($ids['user_id'], $ids['device_id']) ) return $content;
        if ( $this->metering->is_over_limit($ids['user_id'], $ids['device_id']) ) {
            $char_limit = isset($this->settings['char_limit']) ? intval($this->settings['char_limit']) : 200;
            $truncated = mb_substr( wp_strip_all_tags($content), 0, $char_limit ) . '...';
            $paywall = $this->show_paywall_ui();
            return '<div class="metered-paywall-restricted">' . esc_html($truncated) . $paywall . '</div>';
        }
        return $content;
    }

    public function show_paywall_ui() {
        $price = isset($this->settings['subscription_price']) ? esc_html($this->settings['subscription_price']) : '40';
        $days = isset($this->settings['period_days']) ? esc_html($this->settings['period_days']) : '30';
        $btn = '<button class="metered-paywall-subscribe-btn" onclick="document.getElementById(\'metered-paywall-modal\').style.display=\'block\'">'.__('Subscribe to read full article','metered-paywall').'</button>';
        return '<div class="metered-paywall-paywall">' . $btn . '</div>';
    }

    public function paywall_modal() {
        echo '<div id="metered-paywall-modal" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.7);z-index:9999;">';
        echo '<div style="background:#fff;max-width:400px;margin:10vh auto;padding:2em;position:relative;">';
        echo '<h2>' . esc_html__('Subscribe','metered-paywall') . '</h2>';
        echo '<p>' . esc_html__('Subscribe for full access.','metered-paywall') . '</p>';
        echo '<button onclick="mpwMockPay()">Pay with PayPal</button> ';
        echo '<button onclick="mpwMockPay()">Pay with Credit Card</button> ';
        echo '<button onclick="document.getElementById(\'metered-paywall-modal\').style.display=\'none\'" style="position:absolute;top:10px;right:10px;">&times;</button>';
        echo '<script>function mpwMockPay(){alert(\'Mock payment successful!\');location.reload();}</script>';
        echo '</div></div>';
    }

    public function enqueue_scripts() {
        // Add custom styles if needed
        wp_add_inline_style( 'wp-block-library', '.metered-paywall-restricted{background:#f9f9f9;padding:1em;border:1px solid #eee;}.metered-paywall-paywall{text-align:center;margin-top:1em;}.metered-paywall-subscribe-btn{background:#0073aa;color:#fff;padding:0.5em 1em;border:none;border-radius:3px;cursor:pointer;}' );
    }
}
