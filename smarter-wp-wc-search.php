<?php
/**
 * Plugin Name: Smarter WP & WC Search
 * Plugin URI:  https://ai-assist.co.za/smarter-wp-wc-search
 * Description: AI-powered smarter search for WordPress and WooCommerce. Converts user queries into structured JSON to improve product and content searches.
 * Version:     1.0.0
 * Author:      Reinhard Stompe
 * Author URI:  https://ai-assist.co.za
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smarter-wp-wc-search
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 5.6
 * Tested up to: 6.8
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* ---------- Plugin Constants ---------- */
define( 'SMARTER_WP_WC_SEARCH_VERSION', '1.0.0' );
define( 'SMARTER_WP_WC_SEARCH_URL', plugin_dir_url( __FILE__ ) );
define( 'SMARTER_WP_WC_SEARCH_PATH', plugin_dir_path( __FILE__ ) );

/* ---------- WooCommerce Check ---------- */
function smarter_wp_wc_search_check_woocommerce() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="error"><p>' . esc_html__( 'Smarter WP & WC Search requires WooCommerce to be installed and activated.', 'smarter-wp-wc-search' ) . '</p></div>';
        } );
        return false;
    }
    return true;
}

/* ---------- Bootstrap ---------- */
function smarter_wp_wc_search_init() {
    // Admin always loads
    require_once SMARTER_WP_WC_SEARCH_PATH . 'admin/class-smarter-wp-wc-search-admin.php';
    new Smarter_WP_WC_Search_Admin();

    // Front-end only if WooCommerce active
    if ( smarter_wp_wc_search_check_woocommerce() ) {
        require_once SMARTER_WP_WC_SEARCH_PATH . 'public/class-smarter-wp-wc-search-public.php';
        new Smarter_WP_WC_Search_Public();
    }
}
add_action( 'plugins_loaded', 'smarter_wp_wc_search_init' );

/* ---------- Network-Safe Activation/Deactivation ---------- */
register_activation_hook( __FILE__, 'smarter_wp_wc_search_activate' );
register_deactivation_hook( __FILE__, 'smarter_wp_wc_search_deactivate' );

function smarter_wp_wc_search_activate( $network_wide ) {
    if ( is_multisite() && $network_wide ) {
        foreach ( get_sites( [ 'fields' => 'ids' ] ) as $blog_id ) {
            switch_to_blog( $blog_id );
            smarter_wp_wc_search_do_activate();
            restore_current_blog();
        }
    } else {
        smarter_wp_wc_search_do_activate();
    }
}

function smarter_wp_wc_search_deactivate( $network_wide ) {
    if ( is_multisite() && $network_wide ) {
        foreach ( get_sites( [ 'fields' => 'ids' ] ) as $blog_id ) {
            switch_to_blog( $blog_id );
            smarter_wp_wc_search_do_deactivate();
            restore_current_blog();
        }
    } else {
        smarter_wp_wc_search_do_deactivate();
    }
}

/* ---------- Per-Site Activate/Deactivate ---------- */
function smarter_wp_wc_search_do_activate() {
    // Default options
    add_option( 'smarter_wp_wc_search_api_key', '' );
    add_option( 'smarter_wp_wc_search_llm_model', 'llama3-8b-8192' );
    add_option( 'smarter_wp_wc_search_prompt', 'Extract search parameters from query. Return JSON with: name, category, min_price, max_price' );
    add_option( 'smarter_wp_wc_search_temperature', 0.7 );
    add_option( 'smarter_wp_wc_search_input_width', '300' );
    add_option( 'smarter_wp_wc_search_input_height', '40' );
    add_option( 'smarter_wp_wc_search_products_only', 'yes' );

    // Flush rewrite rules on next init
    add_option( 'smarter_wp_wc_search_flush_required', 1 );
}

function smarter_wp_wc_search_do_deactivate() {
    add_option( 'smarter_wp_wc_search_flush_required', 1 );
}

/* ---------- Flush Once After Init (Multisite-Safe) ---------- */
add_action( 'init', 'smarter_wp_wc_search_maybe_flush', 999 );

function smarter_wp_wc_search_maybe_flush() {
    if ( is_multisite() ) {
        foreach ( get_sites( [ 'fields' => 'ids' ] ) as $blog_id ) {
            switch_to_blog( $blog_id );
            if ( get_option( 'smarter_wp_wc_search_flush_required' ) ) {
                flush_rewrite_rules( false );
                delete_option( 'smarter_wp_wc_search_flush_required' );
            }
            restore_current_blog();
        }
    } else {
        if ( get_option( 'smarter_wp_wc_search_flush_required' ) ) {
            flush_rewrite_rules( false );
            delete_option( 'smarter_wp_wc_search_flush_required' );
        }
    }
}
