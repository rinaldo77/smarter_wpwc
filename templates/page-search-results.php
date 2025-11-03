<?php
/**
 * Template Name: AI Search Results
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * Use filter_input() (PHPCS-friendly) to detect a search query and verify nonce.
 */
$raw_s_check = filter_input( INPUT_GET, 's', FILTER_UNSAFE_RAW );
if ( $raw_s_check !== null ) {
    $nonce_field = filter_input( INPUT_GET, 'smarter_wp_wc_search_nonce_field', FILTER_UNSAFE_RAW );
    $nonce_field = $nonce_field ? sanitize_text_field( wp_unslash( $nonce_field ) ) : '';

    if ( ! $nonce_field || ! wp_verify_nonce( $nonce_field, 'smarter_wp_wc_search_nonce' ) ) {
        wp_die( esc_html__( 'Invalid nonce', 'smarter-wp-wc-search' ) );
    }
}

get_header();
?>

<div class="ai-search-results-page">
    <div class="container">
    <?php
    // Get the search query from URL with proper sanitization (filter_input + wp_unslash + sanitize_text_field)
    $raw_s = filter_input( INPUT_GET, 's', FILTER_UNSAFE_RAW );
    $raw_s = $raw_s === null ? '' : wp_unslash( $raw_s );
    $search_query = sanitize_text_field( trim( $raw_s ) );

    if ( ! empty( $search_query ) ) {
        echo '<h1>' . sprintf(
            /* translators: %s: search query */
            esc_html__( 'Search Results for "%s"', 'smarter-wp-wc-search' ),
            esc_html( $search_query )
        ) . '</h1>';

        // Process the search using the plugin's logic
        $public_instance = new Smarter_WP_WC_Search_Public();

        // Provide the sanitized search term to the public instance if it relies on $_GET['s']
        // (avoid direct $_GET usage elsewhere when possible)
        $_GET['s'] = $search_query;

        try {
            $results = $public_instance->process_search();

            if ( $results === false ) {
                echo '<p class="woocommerce-error">' . esc_html__( 'Search failed: ', 'smarter-wp-wc-search' ) . esc_html( $public_instance->last_error ) . '</p>';
            } elseif ( is_array( $results ) && ! empty( $results ) ) {
                echo '<ul class="products columns-3">';

                foreach ( $results as $post_object ) {
                    $product = wc_get_product( $post_object->ID );
                    if ( ! $product ) {
                        continue;
                    }

                    setup_postdata( $post_object );

                    $rating_html = wc_get_rating_html( $product->get_average_rating() );
                    ?>
                    <li class="product">
                        <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="woocommerce-LoopProduct-link woocommerce-loop-product__link">
                            <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
                            <h2 class="woocommerce-loop-product__title"><?php echo esc_html( $product->get_name() ); ?></h2>
                            <?php if ( $rating_html ) : ?>
                                <?php echo wp_kses_post( $rating_html ); ?>
                            <?php endif; ?>
                            <?php echo wp_kses_post( $product->get_price_html() ); ?>
                        </a>
                        <?php woocommerce_template_loop_add_to_cart(); ?>
                    </li>
                    <?php
                }

                echo '</ul>';
                wp_reset_postdata();
            } else {
                echo '<p class="woocommerce-info">' . esc_html__( 'No products match your search criteria.', 'smarter-wp-wc-search' ) . '</p>';
            }

        } catch ( Exception $e ) {
            echo '<p class="woocommerce-error">' . esc_html__( 'An error occurred while searching. Please try again.', 'smarter-wp-wc-search' ) . '</p>';
        }
    } else {
        echo '<p class="woocommerce-info">' . esc_html__( 'No search query provided.', 'smarter-wp-wc-search' ) . '</p>';
        // Show the search form again if no query
        echo do_shortcode( '[ai_search]' );
    }
    ?>
    </div>
</div>

<?php get_footer(); ?>