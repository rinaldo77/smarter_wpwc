<?php
/**
 * Smarter WP & WC Search – admin back-end
 * Drop-in replacement for your previous admin class.
 * Keeps every hook/method name identical so you only
 * overwrite this file.
 *
 * PHP 7.4+ (strict types not enforced so it still works on 7.2)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Smarter_WP_WC_Search_Admin {

    /**
     * Kick-off, identical to your previous file
     */
    public function __construct() {
        add_action( 'admin_menu', [ $this, 'add_menu' ] );
        add_action( 'admin_init', [ $this, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_action( 'wp_ajax_generate_ai_prompt', [ $this, 'handle_generate_ai_prompt' ] );
    }

    /**
     * --------------------------------------------------------------------
     * Hooks
     * --------------------------------------------------------------------
     */

    public function enqueue_assets( $hook ) {
        if ( 'settings_page_smarter-wp-wc-search' !== $hook ) {
            return;
        }
        wp_enqueue_style(
            'smarter-wp-wc-search-admin',
            SMARTER_WP_WC_SEARCH_URL . 'assets/css/admin.css',
            [],
            SMARTER_WP_WC_SEARCH_VERSION
        );
        wp_enqueue_script(
            'smarter-wp-wc-search-admin',
            SMARTER_WP_WC_SEARCH_URL . 'assets/js/admin.js',
            [ 'jquery' ],
            SMARTER_WP_WC_SEARCH_VERSION,
            true
        );

        wp_localize_script(
            'smarter-wp-wc-search-admin',
            'smarterWpWcSearchAjax',
            [
                'ajaxurl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( 'smarter_wp_wc_search_nonce' ),
            ]
        );
    }

    public function add_menu() {
        add_options_page(
            __( 'Smarter WP & WC Search Settings', 'smarter-wp-wc-search' ),
            __( 'Smarter WP & WC Search', 'smarter-wp-wc-search' ),
            'manage_options',
            'smarter-wp-wc-search',
            [ $this, 'render_page' ]
        );
    }

    public function register_settings() {
        $settings = [
            'smarter_wp_wc_search_api_key',
            'smarter_wp_wc_search_llm_model',
            'smarter_wp_wc_search_prompt',
            'smarter_wp_wc_search_temperature',
            'smarter_wp_wc_search_input_width',
            'smarter_wp_wc_search_input_height',
            'smarter_wp_wc_search_search_for',
            'smarter_wp_wc_search_relevant_categories',
            'smarter_wp_wc_search_example_query',
            'smarter_wp_wc_search_example_response',
            'smarter_wp_wc_search_use_tags',
            'smarter_wp_wc_search_use_attributes',
        ];

        foreach ( $settings as $s ) {
            register_setting( 'smarter_wp_wc_search', $s, $this->sanitize_map( $s ) );
        }

        // Add default prompt / example placeholders on first run only
        if ( false === get_option( 'smarter_wp_wc_search_prompt' ) ) {
            update_option(
                'smarter_wp_wc_search_prompt',
                __( 'Please briefly describe your shop or blog. What are your visitors looking for?', 'smarter-wp-wc-search' )
            );
        }
        if ( false === get_option( 'smarter_wp_wc_search_example_query' ) ) {
            update_option( 'smarter_wp_wc_search_example_query', 'red safari shirt' );
            update_option( 'smarter_wp_wc_search_example_response', '{"category":"clothing","attributes":{"color":"red"},"name":"red safari shirt"}' );
        }

        /* ---------- Sections ---------- */
        $sections = [
            'api_config'       => __( 'API Configuration', 'smarter-wp-wc-search' ),
            'llm_config'       => __( 'LLM Settings', 'smarter-wp-wc-search' ),
            'search_config'    => __( 'Search Configuration', 'smarter-wp-wc-search' ),
            'prompt_config'    => __( 'AI Prompt Configuration', 'smarter-wp-wc-search' ),
            'display_config'   => __( 'Search Input Display', 'smarter-wp-wc-search' ),
        ];

        foreach ( $sections as $id => $title ) {
            add_settings_section( $id, $title, null, 'smarter-wp-wc-search' );
        }

        /* ---------- Fields ---------- */
        add_settings_field(
            'api_key',
            __( 'Groq API Key', 'smarter-wp-wc-search' ),
            [ $this, 'field_api_key' ],
            'smarter-wp-wc-search',
            'api_config'
        );
        add_settings_field(
            'llm_model',
            __( 'LLM Model', 'smarter-wp-wc-search' ),
            [ $this, 'field_llm_model' ],
            'smarter-wp-wc-search',
            'llm_config'
        );
        add_settings_field(
            'temperature',
            __( 'Temperature', 'smarter-wp-wc-search' ),
            [ $this, 'field_temperature' ],
            'smarter-wp-wc-search',
            'llm_config'
        );
        add_settings_field(
            'search_for',
            __( 'Search Mode', 'smarter-wp-wc-search' ),
            [ $this, 'field_search_for' ],
            'smarter-wp-wc-search',
            'search_config'
        );
        add_settings_field(
            'relevant_categories',
            __( 'Relevant Categories (slugs)', 'smarter-wp-wc-search' ),
            [ $this, 'field_relevant_categories' ],
            'smarter-wp-wc-search',
            'search_config'
        );
        add_settings_field(
            'use_tags',
            __( 'Use Tags?', 'smarter-wp-wc-search' ),
            [ $this, 'field_use_tags' ],
            'smarter-wp-wc-search',
            'search_config'
        );
        add_settings_field(
            'use_attributes',
            __( 'Use Attributes?', 'smarter-wp-wc-search' ),
            [ $this, 'field_use_attributes' ],
            'smarter-wp-wc-search',
            'search_config'
        );
        add_settings_field(
            'prompt',
            __( 'Custom AI Prompt', 'smarter-wp-wc-search' ),
            [ $this, 'field_prompt' ],
            'smarter-wp-wc-search',
            'prompt_config'
        );
        add_settings_field(
            'input_width',
            __( 'Input Width (px)', 'smarter-wp-wc-search' ),
            [ $this, 'field_input_width' ],
            'smarter-wp-wc-search',
            'display_config'
        );
        add_settings_field(
            'input_height',
            __( 'Input Height (px)', 'smarter-wp-wc-search' ),
            [ $this, 'field_input_height' ],
            'smarter-wp-wc-search',
            'display_config'
        );
    }

    /**
     * --------------------------------------------------------------------
     * Field renderers
     * --------------------------------------------------------------------
     */

    public function field_api_key() {
        $key = get_option( 'smarter_wp_wc_search_api_key' );
        printf(
            '<input type="password" name="smarter_wp_wc_search_api_key" value="%s" class="regular-text">',
            esc_attr( $key )
        );
        echo '<p class="description">';
        echo wp_kses(
            __( 'Enter your Groq API key. Get one free at <a href="https://console.groq.com/keys" target="_blank">console.groq.com/keys</a>', 'smarter-wp-wc-search' ),
            [ 'a' => [ 'href' => true, 'target' => true ] ]
        );
        echo '</p>';
    }

    public function field_llm_model() {
        $current = get_option( 'smarter_wp_wc_search_llm_model', 'llama-3.1-8b-instant' );
        $models  = [
            'llama-3.1-8b-instant'                => 'Llama 3.1 8B Instant',
            'meta-llama/llama-4-scout-17b-16e-instruct' => 'Llama 4 Scout 17B 16E Instruct',
            'openai/gpt-oss-20b'                  => 'GPT-OSS 20B',
            'meta-llama/llama-guard-4-12b'        => 'Llama Guard 4 12B',
        ];
        echo '<select name="smarter_wp_wc_search_llm_model">';
        foreach ( $models as $val => $label ) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr( $val ),
                selected( $val, $current, false ),
                esc_html( $label )
            );
        }
        echo '</select>';
        echo '<p class="description">';
        esc_html_e( 'Choose the AI model for processing search queries. Llama 3.1 8B Instant is recommended for speed and accuracy.', 'smarter-wp-wc-search' );
        echo '</p>';
    }

    public function field_temperature() {
        $temp = get_option( 'smarter_wp_wc_search_temperature', 0.7 );
        printf(
            '<input type="number" name="smarter_wp_wc_search_temperature" value="%s" min="0" max="2" step="0.1" class="regular-text">',
            esc_attr( $temp )
        );
        echo '<p class="description">';
        esc_html_e( 'Controls AI creativity. Lower values (0.1-0.3) for precise searches, higher values (0.7-1.0) for creative interpretation.', 'smarter-wp-wc-search' );
        echo '</p>';
    }

    public function field_relevant_categories() {
        $val = get_option( 'smarter_wp_wc_search_relevant_categories', '' );
        printf(
            '<input type="text" name="smarter_wp_wc_search_relevant_categories" value="%s" class="regular-text">',
            esc_attr( $val )
        );
        echo '<p class="description">';
        esc_html_e( 'Enter a comma-separated list of category slugs to use in AI prompts. Example: cape-town-tours,safari,wine-tours. If left empty, the plugin will auto-detect the top 20 categories.', 'smarter-wp-wc-search' );
        echo '</p>';
    }

    public function field_use_tags() {
        $val = get_option( 'smarter_wp_wc_search_use_tags', 'yes' );
        ?>
        <input type="checkbox" name="smarter_wp_wc_search_use_tags" value="yes" <?php checked( $val, 'yes' ); ?> />
        <label><?php esc_html_e( 'Include product tags in AI prompt and search', 'smarter-wp-wc-search' ); ?></label>
        <?php
    }

    public function field_use_attributes() {
        $val = get_option( 'smarter_wp_wc_search_use_attributes', 'yes' );
        ?>
        <input type="checkbox" name="smarter_wp_wc_search_use_attributes" value="yes" <?php checked( $val, 'yes' ); ?> />
        <label><?php esc_html_e( 'Include product attributes in AI prompt and search', 'smarter-wp-wc-search' ); ?></label>
        <?php
    }

    public function field_search_for() {
        $current = get_option( 'smarter_wp_wc_search_search_for', 'products_only' );
        $modes   = [
            'products_only'      => __( 'Products Only', 'smarter-wp-wc-search' ),
            'posts_only'         => __( 'Posts Only', 'smarter-wp-wc-search' ),
            'products_and_posts' => __( 'Products & Posts', 'smarter-wp-wc-search' ),
        ];
        echo '<select name="smarter_wp_wc_search_search_for">';
        foreach ( $modes as $val => $label ) {
            printf(
                '<option value="%s"%s>%s</option>',
                esc_attr( $val ),
                selected( $val, $current, false ),
                esc_html( $label )
            );
        }
        echo '</select>';
        echo '<p class="description">';
        esc_html_e( 'Choose what content types should be searched by default.', 'smarter-wp-wc-search' );
        echo '</p>';
    }

    public function field_input_width() {
        $w = get_option( 'smarter_wp_wc_search_input_width', 300 );
        printf(
            '<input type="number" name="smarter_wp_wc_search_input_width" value="%s" min="50" max="1000" class="regular-text">',
            esc_attr( $w )
        );
    }

    public function field_input_height() {
        $h = get_option( 'smarter_wp_wc_search_input_height', 40 );
        printf(
            '<input type="number" name="smarter_wp_wc_search_input_height" value="%s" min="20" max="200" class="regular-text">',
            esc_attr( $h )
        );
    }

    /**
     * Business description + sample query/response
     */
    public function field_prompt() {
        $biz          = get_option( 'smarter_wp_wc_search_prompt', '' );
        $ex_q         = get_option( 'smarter_wp_wc_search_example_query', '' );
        $ex_r         = get_option( 'smarter_wp_wc_search_example_response', '' );
        $placeholder  = __( 'Please briefly describe your shop or blog. What are your visitors looking for?', 'smarter-wp-wc-search' );

        // Disable button if mandatory data missing
        $disable_btn  = ( $biz && $ex_q ) ? '' : ' disabled';

        // Business context
        echo '<p><strong>' . esc_html__( 'Business Context (Required)', 'smarter-wp-wc-search' ) . '</strong></p>';
        echo '<textarea name="smarter_wp_wc_search_prompt" rows="3" class="large-text" placeholder="' .
             esc_attr( $placeholder ) . '">' . esc_textarea( $biz ) . '</textarea>';

        // Sample query
        echo '<p style="margin-top:20px"><strong>' .
             esc_html__( 'Custom Example (Highly Recommended)', 'smarter-wp-wc-search' ) . '</strong></p>';
        echo '<p><label>' . esc_html__( 'Example Customer Query:', 'smarter-wp-wc-search' ) . '</label><br>';
        printf(
            '<input type="text" name="smarter_wp_wc_search_example_query" value="%s" class="large-text" placeholder="%s">',
            esc_attr( $ex_q ),
            esc_attr__( 'Enter a typical customer search query…', 'smarter-wp-wc-search' )
        );
        echo '</p>';

        // Sample response (now editable real text, not placeholder)
        echo '<p><label>' . esc_html__( 'Expected AI Response (JSON):', 'smarter-wp-wc-search' ) . '</label><br>';
        echo '<textarea name="smarter_wp_wc_search_example_response" rows="4" class="large-text">' .
             esc_textarea( $ex_r ) . '</textarea></p>';

        // Hardwired example
        echo '<p class="description" style="margin-top:-10px;">';
        esc_html_e( 'Example format:', 'smarter-wp-wc-search' );
        echo '<br><code style="background:#f0f0f0;padding:4px;">{"category":"t-shirts","attributes":{"color":"red"},"name":"red cotton t-shirt"}</code>';
        echo '</p>';

       // Generate button
$disabled_attr = $disable_btn ? ' disabled' : '';
echo '<p><button type="button" id="generate-ai-prompt" class="button button-secondary"' .
     esc_attr( $disabled_attr ) . '>' .
     esc_html__( 'Generate AI-Optimised Prompt', 'smarter-wp-wc-search' ) . '</button></p>';
    }

    /**
     * --------------------------------------------------------------------
     * AJAX – build prompt from *saved* data
     * --------------------------------------------------------------------
     */

    public function handle_generate_ai_prompt() {
        check_ajax_referer( 'smarter_wp_wc_search_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( -1 );
        }

        $biz = trim( get_option( 'smarter_wp_wc_search_prompt', '' ) );
        $q   = trim( get_option( 'smarter_wp_wc_search_example_query', '' ) );
        $r   = trim( get_option( 'smarter_wp_wc_search_example_response', '' ) );

        if ( empty( $biz ) || empty( $q ) ) {
            wp_send_json_error( __( 'Please save a business description and a sample query first.', 'smarter-wp-wc-search' ) );
        }

        // Validate JSON response
        if ( ! empty( $r ) && json_decode( $r ) === null && json_last_error() !== JSON_ERROR_NONE ) {
            wp_send_json_error( __( 'Invalid JSON in "Expected AI Response". Please correct it.', 'smarter-wp-wc-search' ) );
        }

        $prompt = $this->build_system_prompt( $biz, $q, $r );
        wp_send_json_success( [ 'prompt' => $prompt ] );
    }

    /**
     * Build the final prompt using the REAL example supplied by user
     * Now includes product category slugs, product_tag slugs and attribute names.
     */
    private function build_system_prompt( $business, $example_query, $example_response ) {
        $shop_name   = get_bloginfo( 'name' ) ?: __( 'this website', 'smarter-wp-wc-search' );

        // Categories: allow get_category_list() to return CSV or array
        $cat_string = $this->get_category_list();
        if ( is_array( $cat_string ) ) {
            $cats = $cat_string;
        } else {
            $cats = array_filter( array_map( 'trim', explode( ',', (string) $cat_string ) ) );
        }
        $cats = array_map( 'sanitize_title', $cats );
        $cats = array_values( array_unique( $cats ) );
        $cat_list = $cats ? implode( ', ', $cats ) : 'tours, safaris, travel';

        // Attributes and tags (WooCommerce)
        $attr_list = '';
        $attrs = [];
        $tag_list = '';
        $tags = [];

        $use_tags = get_option( 'smarter_wp_wc_search_use_tags', 'yes' ) === 'yes';
        $use_attrs = get_option( 'smarter_wp_wc_search_use_attributes', 'yes' ) === 'yes';

        if ( class_exists( 'WooCommerce' ) ) {
            // Attributes
            if ( $use_attrs ) {
                $attrs = wc_get_attribute_taxonomy_names() ?: [];
                $attrs = array_map( 'sanitize_text_field', (array) $attrs );
                $attr_list = $attrs ? implode( ', ', $attrs ) : '';
            }

            // Tags
            if ( $use_tags ) {
                $term_args = [ 'taxonomy' => 'product_tag', 'number' => 20, 'hide_empty' => true ];
                $term_objs = get_terms( $term_args );
                if ( ! is_wp_error( $term_objs ) && $term_objs ) {
                    $tags = array_map( 'sanitize_title', wp_list_pluck( $term_objs, 'slug' ) );
                    $tag_list = implode( ', ', $tags );
                }
            }
        }

        // CRITICAL RULES block - extended to include attributes & tags behaviour
        $critical_rules = "CRITICAL RULES (MUST FOLLOW EXACTLY):\n"
            . "1. ALWAYS return ONLY the raw JSON object and nothing else — no text, no explanations, no markdown.\n"
            . "2. I will provide a list of relevant category slugs. When the user mentions a general product type "
            . "(e.g. \"tours\", \"safaris\"), MAP it to the single most relevant category slug from the list provided.\n"
            . "3. If a query contains both a category and specific keywords, use ONLY the \"category\" field in the JSON for filtering — do NOT use the keywords as category.\n"
            . "4. If the user query is not related to this website's posts or products, return an EMPTY JSON object: {}.\n"
            . "5. NEVER return more than one category in the same JSON object.\n"
            . "6. If the user specifies price constraints, always include them using numeric values: \"min_price\" and/or \"max_price\".\n"
            . "7. If the query matches a SKU format (exact SKU), return only {\"sku\": \"THE_SKU\"} and nothing else.\n"
            . "8. If no clear constraints exist, choose and return the most likely SPECIFIC category (do NOT return vague or generic categories).\n"
            . "9. If BOTH products and site articles/posts are relevant, OUTPUT {} (empty JSON) — BUT include product keywords in the \"name\" field so the system can run a hybrid search.\n"
            . "10. If \"post_types\" is omitted in your output, ASSUME products only.\n";

        if ( $use_tags || $use_attrs ) {
            $critical_rules .= "11. When relevant, include product tags using the \"tags\" array and product attributes using the \"attributes\" object. "
                . "Use attribute names exactly as listed and tag slugs exactly as listed when populating those fields.\n";
        }

        // Build examples list (use actual slugs/attributes if available)
        $examples = [];

        // Category-based examples from category slugs
        if ( ! empty( $cats ) ) {
            $sample_slugs = array_slice( $cats, 0, 4 );
            foreach ( $sample_slugs as $i => $slug ) {
                if ( $i === 0 ) {
                    $examples[] = "User query: \"tour in {$slug}\"\nYour response: " . json_encode( [ 'category' => $slug, 'name' => "tour {$slug}" ] );
                    // price example
                    $examples[] = "User query: \"cheap {$slug} tours\"\nYour response: " . json_encode( [ 'category' => $slug, 'min_price' => 0, 'max_price' => 200 ] );
                } else {
                    $examples[] = "User query: \"guided {$slug}\"\nYour response: " . json_encode( [ 'category' => $slug, 'name' => "guided {$slug}" ] );
                }
            }
        }

        // Attribute example (if enabled and available)
        if ( $use_attrs && ! empty( $attrs ) ) {
            $first_attr = sanitize_key( $attrs[0] );
            $examples[] = "User query: \"red {$first_attr} {$cats[0]}\"\nYour response: " . json_encode( [ 'category' => $cats[0] ?? '', 'attributes' => [ $first_attr => 'red' ], 'name' => "red {$first_attr}" ] );
        }

        // Tag example (if enabled and available)
        if ( $use_tags && ! empty( $tags ) ) {
            $first_tag = $tags[0];
            $examples[] = "User query: \"family {$first_tag} trip\"\nYour response: " . json_encode( [ 'category' => $cats[0] ?? '', 'tags' => [ $first_tag ], 'name' => "family {$first_tag}" ] );
        }

        // SKU example and hybrid-case example
        $examples[] = "User query: \"SKU12345\"\nYour response: {\"sku\":\"SKU12345\"}";
        $examples[] = "User query: \"how to travel {$cats[0]}\" (both post and product relevant)\nYour response: {}  (BUT include product keywords in 'name' when the system transforms it)";

        // Include user supplied example if valid-ish
        if ( ! empty( $example_query ) && ! empty( $example_response ) ) {
            $ex_resp = trim( $example_response ) ?: '{}';
            $examples[] = "User query: \"{$example_query}\"\nYour response: {$ex_resp}";
        }

        // Build instruction blocks for lists so model sees exact lists
        $lists_block = "Use ONLY the following product/post category slugs when mapping user queries: {$cat_list}\n";
        if ( $use_attrs && $attr_list ) {
            $lists_block .= "Available attributes (use exact names): {$attr_list}\n";
        }
        if ( $use_tags && $tag_list ) {
            $lists_block .= "Available product tag slugs: {$tag_list}\n";
        }

        // Assemble final prompt
        $context = "You are a world-class search parameter assistant for {$shop_name}. {$business}\n\n";
        $final = $context . $lists_block . "\n" . $critical_rules . "\nEXAMPLES:\n" . implode( "\n", $examples );

        return $final;
    }

    /**
     * Return category / tag lists
     */
    private function get_category_list() {
        $saved = get_option( 'smarter_wp_wc_search_relevant_categories', '' );
        if ( $saved ) {
            return implode( ', ', array_filter( array_map( 'trim', explode( ',', $saved ) ) ) );
        }
        // fallback – top 10 product_cats + post categories
        $pc = get_terms( [ 'taxonomy' => 'product_cat', 'number' => 10, 'hide_empty' => true ] );
        $cc = get_terms( [ 'taxonomy' => 'category', 'number' => 10, 'hide_empty' => true ] );
        $slugs = [];
        if ( ! is_wp_error( $pc ) ) {
            $slugs = array_merge( $slugs, wp_list_pluck( $pc, 'slug' ) );
        }
        if ( ! is_wp_error( $cc ) ) {
            $slugs = array_merge( $slugs, wp_list_pluck( $cc, 'slug' ) );
        }
        return $slugs ? implode( ', ', array_unique( $slugs ) ) : 'tours, safaris, travel';
    }

    /**
     * --------------------------------------------------------------------
     * Sanitizers
     * --------------------------------------------------------------------
     */

    private function sanitize_map( $option_name ) {
        $map = [
            'smarter_wp_wc_search_temperature' => [ $this, 'sanitize_temperature' ],
            'smarter_wp_wc_search_input_width' => [ $this, 'sanitize_width' ],
            'smarter_wp_wc_search_input_height' => [ $this, 'sanitize_height' ],
            'smarter_wp_wc_search_search_for' => [ $this, 'sanitize_search_for' ],
        ];
        return $map[ $option_name ] ?? 'sanitize_text_field';
    }

    public function sanitize_temperature( $in ) {
        $val = (float) $in;
        return max( 0, min( 2, $val ) );
    }

    public function sanitize_width( $in ) {
        $val = (int) $in;
        return max( 50, min( 1000, $val ) );
    }

    public function sanitize_height( $in ) {
        $val = (int) $in;
        return max( 20, min( 200, $val ) );
    }

    public function sanitize_search_for( $in ) {
        return in_array( $in, [ 'products_only', 'posts_only', 'products_and_posts' ], true ) ? $in : 'products_only';
    }

    /**
     * --------------------------------------------------------------------
     * Settings page
     * --------------------------------------------------------------------
     */

    public function render_page() {
        $wc_missing = ! class_exists( 'WooCommerce' );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Smarter WP & WC Search Settings', 'smarter-wp-wc-search' ); ?></h1>

            <?php settings_errors( 'smarter_wp_wc_search' ); ?>

            <?php if ( $wc_missing ) : ?>
                <div class="notice notice-warning">
                    <p><?php esc_html_e( 'WooCommerce is not active. Some features will not work.', 'smarter-wp-wc-search' ); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php
                settings_fields( 'smarter_wp_wc_search' );
                do_settings_sections( 'smarter-wp-wc-search' );
                submit_button();
                ?>
            </form>
        </div>

        <script>
jQuery( function( $ ) {
    $( '#generate-ai-prompt' ).on( 'click', function() {
        var $btn = $(this).text('<?php echo esc_js( __( 'Generating...', 'smarter-wp-wc-search' ) ); ?>').prop( 'disabled', true );

        $.post( smarterWpWcSearchAjax.ajaxurl, {
            action : 'generate_ai_prompt',
            nonce  : smarterWpWcSearchAjax.nonce
        }, function( res ) {
            if ( res.success ) {
                // Fill the prompt textarea
                $('textarea[name="smarter_wp_wc_search_prompt"]').val( res.data.prompt );

                // Show a concise popup that includes a Save reminder
                alert('<?php echo esc_js( __( 'Prompt has been generated — please click Save Changes to persist it.', 'smarter-wp-wc-search' ) ); ?>');

                // Optionally, you can also show the dismissible admin notice (uncomment if desired)
                /*
                $( '#smarter-prompt-save-reminder' ).remove();
                var $notice = $(
                    '<div id="smarter-prompt-save-reminder" class="updated notice is-dismissible" style="margin-bottom:20px;">' +
                        '<p><?php echo esc_js( __( 'AI-optimised prompt created — please click Save Changes to persist it.', 'smarter-wp-wc-search' ) ); ?></p>' +
                    '</div>'
                );
                $( 'form' ).first().before( $notice );
                $( 'html, body' ).animate( { scrollTop: $notice.offset().top - 60 }, 300 );
                */
            } else {
                alert( res.data );
            }
        }).fail( function() {
            alert( '<?php echo esc_js( __( 'Ajax failed.', 'smarter-wp-wc-search' ) ); ?>' );
        }).always( function() {
            $btn.text( '<?php echo esc_js( __( 'Generate AI-Optimised Prompt', 'smarter-wp-wc-search' ) ); ?>' ).prop( 'disabled', false );
        });
    });
});
</script>
        <?php
    }
}