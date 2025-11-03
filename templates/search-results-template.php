<?php
/**
 * The template for displaying AI search results.
 */

if (!defined('ABSPATH')) exit;

if (isset($_GET['product_s']) || isset($_GET['product_cat']) || isset($_GET['min_price']) || isset($_GET['max_price'])) {
    if ( ! isset( $_GET['smarter_wp_wc_search_nonce_field'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['smarter_wp_wc_search_nonce_field'] ) ), 'smarter_wp_wc_search_nonce' ) ) {
        wp_die( 'Invalid nonce' );
    }
}

get_header();
?>

<div id="primary" class="content-area">
    <main id="main" class="site-main" role="main">

        <header class="woocommerce-products-header">
            <h1 class="woocommerce-products-header__title page-title">
                <?php echo esc_html__('Search Results for:', 'smarter-wp-wc-search'); ?> 
                <span>"<?php echo esc_html( get_query_var('s') ); ?>"</span>
            </h1>
        </header>

        <?php
        // SECTION 1: PRODUCT RESULTS
        // Use the AI-processed search term if available, otherwise fall back to the original query.
        $product_s = isset($_GET['product_s']) 
            ? sanitize_text_field( wp_unslash( $_GET['product_s'] ) ) 
            : get_query_var('s');

        $product_args = [
            'post_type'      => 'product',
            'posts_per_page' => 12,
            'post_status'    => 'publish',
            's'              => $product_s,
        ];

        // Add taxonomy and meta queries from URL parameters if they exist
        if (isset($_GET['product_cat'])) {
            $product_args['tax_query'] = [[
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => sanitize_text_field( wp_unslash( $_GET['product_cat'] ) ),
            ]];
        }

        if ( isset($_GET['min_price']) || isset($_GET['max_price']) ) {
            $min_price = isset($_GET['min_price']) ? floatval( wp_unslash($_GET['min_price']) ) : 0;
            $max_price = isset($_GET['max_price']) ? floatval( wp_unslash($_GET['max_price']) ) : PHP_INT_MAX;

            $product_args['meta_query'] = [[
                'key'     => '_price',
                'value'   => [$min_price, $max_price],
                'compare' => 'BETWEEN',
                'type'    => 'DECIMAL'
            ]];
        }

        $product_query = new WP_Query($product_args);

        if ($product_query->have_posts()) :
            echo '<h2>' . esc_html__('Products', 'smarter-wp-wc-search') . '</h2>';

            woocommerce_product_loop_start();

            while ($product_query->have_posts()) {
                $product_query->the_post();
                wc_get_template_part('content', 'product');
            }

            woocommerce_product_loop_end();
            wp_reset_postdata();
        else :
            echo '<p class="woocommerce-info">' . esc_html__('No products were found matching your selection.', 'smarter-wp-wc-search') . '</p>';
        endif;

        // SECTION 2: PAGE RESULTS
        $page_args = [
            'post_type'      => 'page',
            'posts_per_page' => 10,
            'post_status'    => 'publish',
            's'              => get_query_var('s'),
            'search_columns' => ['post_title'],
        ];

        $page_query = new WP_Query($page_args);

        if ($page_query->have_posts()) :
            echo '<div class="page-results-container">';
            echo '<h2>' . esc_html__('Related Pages', 'smarter-wp-wc-search') . '</h2>';
            echo '<ul>';
            while ($page_query->have_posts()) {
                $page_query->the_post();
                echo '<li><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></li>';
            }
            echo '</ul>';
            echo '</div>';
            wp_reset_postdata();
        endif;
        ?>

    </main><!-- #main -->
</div><!-- #primary -->

<?php
get_footer();