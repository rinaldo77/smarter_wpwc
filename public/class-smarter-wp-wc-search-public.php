<?php
if (!defined('ABSPATH')) exit;

class Smarter_WP_WC_Search_Public {
    public $last_error = '';
    private $nonce_action = 'smarter_wp_wc_search_nonce';
    private $nonce_name   = 'smarter_wp_wc_search_nonce_field';

    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_head', [$this, 'add_custom_css']);
        add_shortcode('ai_search', [$this, 'render_form']);
        
        add_action('template_redirect', [$this, 'handle_ai_search_redirect']);
        add_action('init', [$this, 'add_sku_search_filters']);
        
        add_filter('template_include', [$this, 'override_search_template'], 99);
        
        // ADD THIS - crucial for category filtering without title search
        add_action('pre_get_posts', [$this, 'modify_search_query']);
        
        }

    public function enqueue_scripts() {
        wp_enqueue_style(
            'smarter-wp-wc-style',
            SMARTER_WP_WC_SEARCH_URL . 'assets/css/search-style.css',
            [],
            defined('SMARTER_WP_WC_SEARCH_VERSION') ? SMARTER_WP_WC_SEARCH_VERSION : '1.0.0'
        );

        if (is_search() && class_exists('WooCommerce')) {
            wp_enqueue_style('woocommerce-general');
            wp_enqueue_style('woocommerce-layout');
            wp_enqueue_style('woocommerce-smallscreen');
        }
    }

    /**
     * Inline CSS with dynamic spinner sizing
     */
    public function add_custom_css() {
        $width  = intval(get_option('smarter_wp_wc_search_input_width', 300));
        $height = intval(get_option('smarter_wp_wc_search_input_height', 40));

        // Safe ranges
        $width  = max(100, min(1200, $width));
        $height = max(20,  min(200,  $height));

        $icon_size = intval($height * 0.75);

        echo '<style>
        .ai-search-container { 
            margin-bottom:20px; 
            text-align:center; 
        }
        .ai-search-container input[type="text"] {
            width:' . esc_attr($width) . 'px;
            height:' . esc_attr($height) . 'px;
            padding:10px;
            border:2px solid #ddd;
            border-radius:4px;
            font-size:16px;
            transition:all .3s ease;
            box-sizing:border-box;
        }
        .ai-search-container button {
            background: transparent !important;
            border: none !important;
            padding: 0 !important;
            margin-left: 8px !important;
            width: auto !important;
            height: auto !important;
            line-height: 1 !important;
            font-size:' . esc_attr($icon_size) . 'px !important;
            color: #333 !important;
            box-shadow: none !important;
            vertical-align: middle !important;
            cursor: pointer;
        }
        .ai-search-container button:hover,
        .ai-search-container button:focus {
            color: #0073aa !important;
            outline: none !important;
        }
        .ai-search-container button img,
        .ai-search-container button:before,
        .ai-search-container button:after {
            border: none !important;
            box-shadow: none !important;
            background: none !important;
        }

        /* Spinner matches icon size dynamically */
        .ai-search-spinner {
            display:inline-block;
            width:' . esc_attr($icon_size) . 'px;
            height:' . esc_attr($icon_size) . 'px;
            border: 2px solid #ccc;
            border-top: 2px solid #0073aa;
            border-radius: 50%;
            animation: ai-spin 0.6s linear infinite;
            vertical-align: middle;
        }

        @keyframes ai-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .ai-search-mixed-results {
            margin-left:40px;
            margin-right:20px;
            display:flex;flex-wrap:wrap;gap:20px;
        }
        .page-header { margin-left:40px; }

        .ai-search-mixed-results .search-result-product {
            flex:0 0 calc(33.333% - 14px);
            list-style:none;border:1px solid #ddd;border-radius:4px;
        }
        .ai-search-mixed-results .search-result-post {
            flex:0 0 100%;
            border-bottom:1px solid #eee;padding-bottom:20px;margin-bottom:20px;
        }
        @media(max-width:768px){.ai-search-mixed-results .search-result-product{flex:0 0 calc(50% - 10px);}}
        @media(max-width:480px){.ai-search-mixed-results .search-result-product{flex:0 0 100%;}}
        </style>';
    }

    /**
     * Form with spinner that replaces magnifying glass
     */
    public function render_form($atts) {
        if (!class_exists('WooCommerce')) {
            return '<div class="woocommerce-error">' . esc_html__('AI Search requires WooCommerce', 'smarter-wp-wc-search') . '</div>';
        }

        $atts = shortcode_atts([
            'placeholder' => '',
        ], $atts, 'ai_search');

        $search_for = get_option('smarter_wp_wc_search_search_for', 'products_only');
        $default_placeholder = ($search_for === 'products_only')
            ? __('Search products…', 'smarter-wp-wc-search')
            : __('Search…', 'smarter-wp-wc-search');

        $placeholder = !empty($atts['placeholder'])
            ? sanitize_text_field($atts['placeholder'])
            : $default_placeholder;

        $nonce = wp_create_nonce($this->nonce_action);

        ob_start(); ?>
        <div class="ai-search-container">
            <form id="ai-search-form" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                <input type="text" name="s" placeholder="<?php echo esc_attr($placeholder); ?>" required maxlength="200">
                <input type="hidden" name="ai_search" value="1">
                <input type="hidden" name="<?php echo esc_attr($this->nonce_name); ?>" value="<?php echo esc_attr($nonce); ?>">

                <!-- Button with BOTH icons (spinner hidden by default) -->
                <button type="submit" aria-label="<?php esc_attr_e('Search', 'smarter-wp-wc-search'); ?>">
                    <span class="ai-search-icon">🔍</span>
                    <span class="ai-search-spinner" style="display:none"></span>
                </button>
            </form>
        </div>
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            const form = document.getElementById("ai-search-form");
            if(form){
                form.addEventListener("submit", function(){
                    const btn = form.querySelector("button[type='submit']");
                    const icon = btn.querySelector(".ai-search-icon");
                    const spinner = btn.querySelector(".ai-search-spinner");
                    if(icon){ icon.style.display = "none"; }
                    if(spinner){ spinner.style.display = "inline-block"; }
                    btn.disabled = true;
                });
            }
        });
        </script>
        <?php
        return ob_get_clean();
    }

   public function override_search_template($template) {
    if (is_search() && !is_admin()) {
        global $wp_query;
        $post_types = array_unique(array_map(function($post) {
            return $post->post_type;
        }, $wp_query->posts));

        // Products only - use the better-looking product template
        if (count($post_types) === 1 && $post_types[0] === 'product') {
            $product_template = dirname(__FILE__) . '/../templates/search-results-product.php';
            if (file_exists($product_template)) {
                return $product_template;
            }
        } 
        // Everything else (posts-only or mixed) - use mixed template
        else {
            $mixed_template = dirname(__FILE__) . '/../templates/search-results-mixed.php';
            if (file_exists($mixed_template)) {
                return $mixed_template;
            }
        }
    }
    return $template;
}

    /** SKU search filters */
    public function add_sku_search_filters() {
        add_filter('posts_join', [$this, 'join_postmeta_for_sku_search'], 10, 2);
        add_filter('posts_where', [$this, 'where_sku_search'], 10, 2);
        add_filter('posts_distinct', [$this, 'distinct_sku_search'], 10, 2);
    }

    private function is_product_search($query) {
        if (!$query->is_search()) return false;
        $post_type = $query->get('post_type');
        return $post_type === 'product' || (is_array($post_type) && in_array('product', $post_type, true));
    }

    public function join_postmeta_for_sku_search($join, $query) {
        if (is_admin() || !$this->is_product_search($query)) return $join;
        global $wpdb;
        if (strpos($join, 'ai_sku_pm') === false) {
            $join .= " LEFT JOIN {$wpdb->postmeta} AS ai_sku_pm ON ({$wpdb->posts}.ID = ai_sku_pm.post_id) ";
        }
        return $join;
    }

    // ✅ EMERGENCY FIX: Correct filter return type for posts_where
    public function where_sku_search($where, $query) {
        // ✅ CRITICAL: Return $where (string), NOT $query (WP_Query object)
        if (is_admin() || !$this->is_product_search($query)) return $where;
        
        global $wpdb;
        $s = sanitize_text_field( wp_unslash( $query->get( 's' ) ) );
        if ( empty( $s ) ) {
            return $where;
        }
        
        $like = '%' . $wpdb->esc_like( $s ) . '%';
        $where .= $wpdb->prepare(
            " OR ( ai_sku_pm.meta_key = %s AND ai_sku_pm.meta_value LIKE %s ) ",
            '_sku',
            $like
        );
        return $where;
    }

    public function distinct_sku_search($distinct, $query) {
        if (is_admin() || !$this->is_product_search($query)) return $distinct;
        return "DISTINCT";
    }

    /**
 /**
 * Handle AI redirect with security - COMPLETE FIX
 */
public function handle_ai_search_redirect() {
    // ✅ Use filter_input() to avoid PHPCS "non-sanitized input" warning
    $nonce_value = filter_input( INPUT_GET, $this->nonce_name, FILTER_UNSAFE_RAW );
    $nonce_value = $nonce_value ? sanitize_text_field( wp_unslash( $nonce_value ) ) : '';

    if ( empty( $nonce_value ) || ! wp_verify_nonce( $nonce_value, $this->nonce_action ) ) {
        return;
    }

    $is_ai_search = filter_input( INPUT_GET, 'ai_search', FILTER_VALIDATE_INT );
    if ( $is_ai_search !== 1 ) {
        return;
    }

    if ( ! is_search() ) {
        return;
    }

    // ✅ Sanitize search query using filter_input + wp_unslash + sanitize_text_field
    $raw_s = filter_input( INPUT_GET, 's', FILTER_UNSAFE_RAW );
    $raw_s = $raw_s === null ? '' : wp_unslash( $raw_s );
    $search_query = sanitize_text_field( trim( $raw_s ) );

    if ( empty( $search_query ) || strlen( $search_query ) > 200 ) {
        return;
    }

    $search_for = get_option('smarter_wp_wc_search_search_for', 'products_only');

    // Quick SKU check only for product-related searches
    if ($search_for !== 'posts_only' && $this->is_exact_sku($search_query)) {
        $this->redirect_to_sku_search($search_query);
        return;
    }

    // ✅ FIXED: Always process AI search when ai_search=1 is present
    $this->process_ai_search_and_redirect($search_query);
}

    private function is_exact_sku($query) {
        if (!class_exists('WooCommerce')) return false;
        $product_id = wc_get_product_id_by_sku(sanitize_text_field($query));
        return $product_id > 0;
    }

    private function redirect_to_sku_search($sku) {
        $product_id = wc_get_product_id_by_sku(sanitize_text_field($sku));
        if ($product_id > 0) {
            wp_safe_redirect(get_permalink($product_id));
            exit;
        }
        wp_safe_redirect(add_query_arg(['s' => sanitize_text_field($sku), 'post_type' => 'product'], home_url('/')));
        exit;
    }

    /**
     * Enhanced fallback with proper post type handling
     */
    private function redirect_to_normal_search($query, $post_types = null) {
        $args = ['s' => sanitize_text_field($query)];
        
        if ($post_types && is_array($post_types)) {
            $args['post_type'] = $post_types;
        } elseif ($post_types) {
            $args['post_type'] = $post_types;
        }
        
        wp_safe_redirect( add_query_arg($args, home_url('/')) );
        exit;
    }

    /**
     * Complete AI API flow with proper security and type handling
     */
    private function process_ai_search_and_redirect($query) {
        $api_key     = sanitize_text_field( get_option('smarter_wp_wc_search_api_key') );
        $model       = sanitize_text_field( get_option('smarter_wp_wc_search_llm_model', 'llama-3.1-8b-instant') );
        $temperature = floatval( get_option('smarter_wp_wc_search_temperature', 0.7) );
        $temperature = max(0, min(2, $temperature));
        $search_for = get_option('smarter_wp_wc_search_search_for', 'products_only');

        $base_prompt = get_option('smarter_wp_wc_search_prompt', '');
        if (empty($base_prompt)) {
            if (!class_exists('Smarter_WP_WC_Search_Admin')) {
                require_once plugin_dir_path(__FILE__) . '../admin/class-smarter-wp-wc-search-admin.php';
            }
            $admin = new Smarter_WP_WC_Search_Admin();
            $base_prompt = $admin->generate_shop_specific_prompt();
        }

        $critical_rules = "\n\nCRITICAL RULES (ALWAYS FOLLOW):\n1. Response MUST be ONLY raw JSON (no text or markdown).\n2. For WooCommerce products: taxonomy=\"product_cat\" and use one of these slugs.\n3. For blog/articles (posts): taxonomy=\"category\" with one of the WP category slugs.\n4. You may specify multiple post_types if both are relevant, e.g. [\"product\",\"post\"]\n5. If irrelevant query → return {}.\n6. NEVER return HTML or tags (<span>, etc.).";

        $final_prompt = $base_prompt . $critical_rules;

        if (empty($api_key)) {
            $fallback_types = ($search_for === 'products_only') ? 'product' : ['product', 'post', 'page'];
            $this->redirect_to_normal_search($query, $fallback_types);
            return;
        }

        $response = wp_remote_post('https://api.groq.com/openai/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode([
                'model'       => $model,
                'messages'    => [
                    ['role' => 'system', 'content' => $final_prompt],
                    ['role' => 'user',   'content' => sanitize_text_field( wp_strip_all_tags($query) )],
                ],
                'temperature' => $temperature,
                'max_tokens'  => 500,
            ]),
            'timeout'   => 20,
            'sslverify' => true,
        ]);

        if (is_wp_error($response)) {
            $fallback_types = ($search_for === 'products_only') ? 'product' : ['product', 'post', 'page'];
            $this->redirect_to_normal_search($query, $fallback_types);
            return;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE || empty($data['choices'][0]['message']['content'])) {
            $fallback_types = ($search_for === 'products_only') ? 'product' : ['product', 'post', 'page'];
            $this->redirect_to_normal_search($query, $fallback_types);
            return;
        }

        $ai_content = $data['choices'][0]['message']['content'];
        
        $ai_content = wp_strip_all_tags($ai_content);
        $ai_content = trim($ai_content);
        
        
        // ✅ TEMPORARY DEBUG: Store in transient for display
        set_transient('ai_search_debug_' . md5($query), [
            'query' => $query,
            'ai_response' => $ai_content,
            'timestamp' => time()
        ], 300); // 5 minutes
        
        if (!preg_match('/\{.*\}/s', $ai_content, $matches)) {
            $fallback_types = ($search_for === 'products_only') ? 'product' : ['product', 'post', 'page'];
            $this->redirect_to_normal_search($query, $fallback_types);
            return;
        }

        $json_string = wp_strip_all_tags($matches[0]);
        $params = json_decode($json_string, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $fallback_types = ($search_for === 'products_only') ? 'product' : ['product', 'post', 'page'];
            $this->redirect_to_normal_search($query, $fallback_types);
            return;
        }


        if (!empty($params['sku'])) {
            $this->redirect_to_sku_search( sanitize_text_field( wp_strip_all_tags($params['sku']) ) );
            return;
        }

        // THE FIX: Always keep the search term, but filter by category when available
        $redirect_args = [
            's' => sanitize_text_field( wp_strip_all_tags($query) ) // ALWAYS include search term
        ];

        // Handle categories from simplified AI response format
        if (!empty($params['category'])) {
            $category_slug = sanitize_title($params['category']);
            
            // Check if this category exists as a product category
            $product_term = term_exists($category_slug, 'product_cat');
            
            // Check if this category exists as a post category  
            $post_term = term_exists($category_slug, 'category');
            
            // If it exists as both, we'll handle it in modify_search_query
            if ($product_term || $post_term) {
                // Use product_cat parameter for now - modify_search_query will handle mixed cases
                $redirect_args['product_cat'] = $category_slug;
            }
        }

        // Handle search term replacement from AI (optional enhancement)
        if (!empty($params['name'])) {
            $redirect_args['s'] = sanitize_text_field( wp_strip_all_tags($params['name']) );
        }

        // Handle post types - AI decisions take priority over search mode
        if (!empty($params['post_types']) && is_array($params['post_types'])) {
            $redirect_args['post_type'] = array_map('sanitize_text_field', $params['post_types']);
        } elseif ($search_for === 'products_only') {
            $redirect_args['post_type'] = 'product';
        } elseif (!empty($params['taxonomy']) && $params['taxonomy'] === 'product_cat') {
            $redirect_args['post_type'] = 'product';
        } elseif (!empty($params['taxonomy']) && $params['taxonomy'] === 'category') {
            $redirect_args['post_type'] = ['post', 'page'];
        } else {
            $redirect_args['post_type'] = ['product', 'post', 'page'];
        }

        if (!empty($params['min_price']) && is_numeric($params['min_price'])) {
            $redirect_args['min_price'] = max(0, floatval($params['min_price']));
            if (empty($params['post_types'])) {
                $redirect_args['post_type'] = 'product';
            }
        }

        if (!empty($params['max_price']) && is_numeric($params['max_price'])) {
            $redirect_args['max_price'] = max(0, floatval($params['max_price']));
            if (empty($params['post_types'])) {
                $redirect_args['post_type'] = 'product';
            }
        }


        $redirect_args['smarter_wp_wc_search_nonce_field'] = wp_create_nonce('smarter_wp_wc_search_nonce');
        wp_safe_redirect( add_query_arg($redirect_args, home_url('/')) );
        exit;
    }

    /**
     * Modify the main search query to handle mixed post types with proper category filtering
     */
    public function modify_search_query($query) {
        if (!is_admin() && $query->is_main_query() && $query->is_search()) {
            // Save the original post_type before any modifications
            $original_post_type = $query->get('post_type');
            
            // Handle WooCommerce product categories
            if ($query->get('product_cat')) {
                $product_cat = sanitize_text_field($query->get('product_cat'));
                if (term_exists($product_cat, 'product_cat')) {
                    // Remove the product_cat from regular query vars to avoid conflicts
                    $query->set('product_cat', null);
                    
                    // Add proper tax_query for product categories
                    $tax_query = $query->get('tax_query') ?: array();
                    
                    // Check if we have mixed post types
                    $is_mixed = is_array($original_post_type) && count($original_post_type) > 1;
                    
                    if ($is_mixed) {
                        // For mixed searches, create OR condition for both taxonomies
                        $tax_query[] = array(
                            'relation' => 'OR',
                            array(
                                'taxonomy' => 'product_cat',
                                'field'    => 'slug',
                                'terms'    => $product_cat,
                                'operator' => 'IN'
                            ),
                            array(
                                'taxonomy' => 'category',
                                'field'    => 'slug',
                                'terms'    => $product_cat,
                                'operator' => 'IN'
                            )
                        );
                    } else {
                        // Single post type - use appropriate taxonomy
                        if (is_array($original_post_type)) {
                            if (in_array('product', $original_post_type)) {
                                $tax_query[] = array(
                                    'taxonomy' => 'product_cat',
                                    'field'    => 'slug',
                                    'terms'    => $product_cat,
                                    'operator' => 'IN'
                                );
                            } elseif (in_array('post', $original_post_type)) {
                                $tax_query[] = array(
                                    'taxonomy' => 'category',
                                    'field'    => 'slug',
                                    'terms'    => $product_cat,
                                    'operator' => 'IN'
                                );
                            }
                        } else {
                            // Default to product category
                            $tax_query[] = array(
                                'taxonomy' => 'product_cat',
                                'field'    => 'slug',
                                'terms'    => $product_cat,
                                'operator' => 'IN'
                            );
                        }
                    }
                    
                    $query->set('tax_query', $tax_query);
                    
                    // ONLY set post_type if it wasn't already set to an array
                    if (!is_array($original_post_type)) {
                        $query->set('post_type', 'product');
                    }
                    // If it's already an array, leave it unchanged
                }
            }
            
            // Handle regular WordPress categories
            if ($query->get('category_name')) {
                $category_name = sanitize_text_field($query->get('category_name'));
                if (term_exists($category_name, 'category')) {
                    // WordPress handles category_name automatically, but ensure post types
                    if (!is_array($original_post_type) || empty($original_post_type)) {
                        $query->set('post_type', array('post', 'page'));
                    }
                    // If it's already an array, leave it unchanged
                }
            }
        }
    }
}