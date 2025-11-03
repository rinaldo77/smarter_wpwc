<?php
/**
 * Template for displaying AI search results.
 *
 * @package smarter-wp-wc-search
 */
defined( 'ABSPATH' ) || exit;

get_header();

$public  = new Smarter_WP_WC_Search_Public();
$results = $public->get_results_for_page();
?>

<div class="ai-search-results-wrapper">

    <?php if ( ! empty( $results ) ) : ?>

        <h2 class="ai-search-results-title"><?php esc_html_e( 'Search Results', 'smarter-wp-wc-search' ); ?></h2>

        <ul class="products columns-3">
        <?php foreach ( $results as $post_obj ) : ?>
            <?php
            $product = wc_get_product( $post_obj->ID );
            if ( ! $product ) {
                continue;
            }
            ?>
            <li class="product">
                <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="woocommerce-loop-product__link">

                    <?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>

                    <h2 class="woocommerce-loop-product__title">
                        <?php echo esc_html( $product->get_name() ); ?>
                    </h2>

                    <?php echo wp_kses_post( wc_get_rating_html( $product->get_average_rating() ) ); ?>

                    <?php echo wp_kses_post( $product->get_price_html() ); ?>
                </a>
                <?php woocommerce_template_loop_add_to_cart(); ?>
            </li>
        <?php endforeach; ?>
        </ul>

    <?php else : ?>
        <p class="ai-search-no-results">
            <?php esc_html_e( 'No results found for your query.', 'smarter-wp-wc-search' ); ?>
        </p>
    <?php endif; ?>

</div>

<?php get_footer(); ?>