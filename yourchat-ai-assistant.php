<?php
/**
 * Plugin Name: YourChat AI Assistant & Product Knowledge
 * Plugin URI: https://github.com/ahanaf607307/chatbot-plugin-0.1
 * Description: Standalone Native WordPress AI Shopping & Customer Support Concierge powered by Google Gemini AI (Gemini 3.6 Flash / 3.7 Flash) with real-time product knowledge (RAG). Zero external Node.js backend required.
 * Version: 2.4.0
 * Author: Ahanaf Mubasshir
 * Author URI: https://github.com/ahanaf607307
 * Text Domain: yourchat-ai-assistant
 * License: GPL-2.0+
 * Update URI: false
 */

if (!defined('ABSPATH')) {
    exit;
}

define('YOURCHAT_AI_VERSION', '2.4.0');
define('YOURCHAT_AI_DIR', plugin_dir_path(__FILE__));
define('YOURCHAT_AI_URL', plugin_dir_url(__FILE__));

// Include submodules
require_once YOURCHAT_AI_DIR . 'includes/cpt-products.php';
require_once YOURCHAT_AI_DIR . 'includes/admin-products.php';
require_once YOURCHAT_AI_DIR . 'includes/woocommerce-integration.php';
require_once YOURCHAT_AI_DIR . 'includes/chatbot-api.php';
require_once YOURCHAT_AI_DIR . 'includes/gemini-service.php';

class YourChatAIPlugin {
    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate'));

        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_footer', array($this, 'render_chat_widget'));

        add_shortcode('ai_chat_widget', array($this, 'shortcode_chat_widget'));
        add_shortcode('ai_store_products', array($this, 'shortcode_store_products'));

        add_action('admin_menu', array($this, 'register_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    public function activate() {
        yourchat_ai_register_cpt();
        flush_rewrite_rules();
        yourchat_ai_seed_sample_products();
    }

    public function enqueue_assets() {
        wp_enqueue_style('yourchat-ai-fonts', 'https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap', array(), null);
        wp_enqueue_style('yourchat-ai-style', YOURCHAT_AI_URL . 'assets/chatbot.css', array(), YOURCHAT_AI_VERSION);
        wp_enqueue_script('yourchat-ai-script', YOURCHAT_AI_URL . 'assets/chatbot.js', array('jquery'), YOURCHAT_AI_VERSION, true);

        $backend_url = get_option('ai_chatbot_backend_url', 'http://localhost:5005');
        $bot_name = get_option('ai_chatbot_bot_name', 'Nova AI Assistant');
        $welcome_msg = get_option('ai_chatbot_welcome_message', 'Hello! 👋 How can I help you discover products or answer questions today?');
        $theme_color = get_option('ai_chatbot_theme_color', '#6366f1');
        $suggestions = get_option('ai_chatbot_suggestions', "What are your top laptops?\nShow me headphones under $400\nDo you have 4K webcams in stock?\nWhat is your return policy?");

        $suggestion_array = array_filter(array_map('trim', explode("\n", $suggestions)));

        $wc_active = yourchat_ai_is_wc_active();
        $cart_url     = $wc_active ? wc_get_cart_url() : '';
        $checkout_url = $wc_active ? wc_get_checkout_url() : '';

        wp_localize_script('yourchat-ai-script', 'aiChatbotConfig', array(
            'backendUrl'    => esc_url_raw($backend_url),
            'wpRestUrl'     => esc_url_raw(rest_url('yourchat-ai/v1')),
            'ajaxUrl'       => esc_url_raw(admin_url('admin-ajax.php')),
            'nonce'         => wp_create_nonce('wp_rest'),
            'botName'       => esc_html($bot_name),
            'welcomeMsg'    => esc_html($welcome_msg),
            'themeColor'    => esc_attr($theme_color),
            'suggestions'   => array_values($suggestion_array),
            'isWooCommerce' => $wc_active,
            'wcCartUrl'     => esc_url_raw($cart_url),
            'wcCheckoutUrl' => esc_url_raw($checkout_url),
            'wcAddToCartAction' => 'yourchat_ai_wc_add_to_cart',
            'productSource' => yourchat_ai_get_product_source_setting()
        ));
    }

    public function render_chat_widget() {
        if (is_admin()) return;
        include YOURCHAT_AI_DIR . 'templates/chat-widget.php';
    }

    public function shortcode_chat_widget($atts) {
        ob_start();
        include YOURCHAT_AI_DIR . 'templates/chat-widget.php';
        return ob_get_clean();
    }

    public function shortcode_store_products($atts) {
        $atts = shortcode_atts(array(
            'limit' => 6,
            'category' => ''
        ), $atts);

        $limit = intval($atts['limit']);
        $products = yourchat_ai_get_unified_catalog($limit);

        if (!empty($atts['category'])) {
            $cat_filter = strtolower(trim($atts['category']));
            $products = array_filter($products, function($p) use ($cat_filter) {
                return strpos(strtolower($p['category'] ?? ''), $cat_filter) !== false;
            });
        }

        ob_start();

        if (!empty($products)) {
            echo '<div class="ai-products-grid">';
            foreach ($products as $p) {
                $pid        = $p['id'] ?? $p['wpId'];
                $price      = $p['price'] ?? '$0.00';
                $category   = $p['category'] ?? 'General';
                $specs      = $p['specs'] ?? '';
                $stock      = !empty($p['inStock']);
                $image_url  = $p['imageUrl'] ?? $p['image'] ?? '';
                $permalink  = $p['permalink'] ?? '#';
                $title      = $p['title'] ?? 'Product';
                $desc       = $p['description'] ?? '';
                $rating     = $p['rating'] ?? '5.0';
                $reviews_cnt= $p['reviewsCount'] ?? 0;
                $is_wc      = ($p['source'] ?? '') === 'woocommerce';
                ?>
                <div class="ai-product-card" data-product-id="<?php echo esc_attr($pid); ?>" data-source="<?php echo esc_attr($p['source'] ?? 'ai_product'); ?>">
                    <div class="ai-product-img-wrap">
                        <a href="<?php echo esc_url($permalink); ?>">
                            <?php if (!empty($image_url)): ?>
                                <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($title); ?>">
                            <?php else: ?>
                                <div class="ai-product-placeholder">📦</div>
                            <?php endif; ?>
                        </a>
                        <span class="ai-product-stock-badge <?php echo $stock ? 'in-stock' : 'out-of-stock'; ?>">
                            <?php echo $stock ? 'In Stock' : 'Out of Stock'; ?>
                        </span>
                        <?php if ($is_wc): ?>
                            <span class="ai-wc-badge" title="WooCommerce Product">🛒 WC</span>
                        <?php endif; ?>
                    </div>
                    <div class="ai-product-content">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span class="ai-product-category"><?php echo esc_html($category ?: 'Gadget'); ?></span>
                            <span class="card-star-badge">
                                ★ <?php echo esc_html($rating); ?> <span style="opacity:0.6; font-size:10px;">(<?php echo esc_html($reviews_cnt); ?>)</span>
                            </span>
                        </div>
                        <h3 class="ai-product-title">
                            <a href="<?php echo esc_url($permalink); ?>" style="color:inherit; text-decoration:none;">
                                <?php echo esc_html($title); ?>
                            </a>
                        </h3>
                        <p class="ai-product-desc"><?php echo esc_html(wp_trim_words($desc, 15)); ?></p>
                        <?php if (!empty($specs)): ?>
                            <div class="ai-product-specs-chip"><?php echo esc_html(wp_trim_words($specs, 8)); ?></div>
                        <?php endif; ?>
                        <div class="ai-product-footer">
                            <span class="ai-product-price"><?php echo esc_html($price); ?></span>
                            <div class="ai-card-actions">
                                <button type="button" class="ai-add-cart-btn" data-product-id="<?php echo esc_attr($pid); ?>" data-source="<?php echo esc_attr($p['source'] ?? 'ai_product'); ?>" onclick="if(window.yourchatHandleAddToCart) { window.yourchatHandleAddToCart({ id: <?php echo esc_js($pid); ?>, title: '<?php echo esc_js($title); ?>', price: '<?php echo esc_js($price); ?>', image: '<?php echo esc_js($image_url); ?>', category: '<?php echo esc_js($category); ?>', source: '<?php echo esc_js($p['source'] ?? 'ai_product'); ?>' }); } else if(window.yourchatAddToCart) { window.yourchatAddToCart({ title: '<?php echo esc_js($title); ?>', price: '<?php echo esc_js($price); ?>', image: '<?php echo esc_js($image_url); ?>', category: '<?php echo esc_js($category); ?>' }); }">
                                    🛒 Add to Bag
                                </button>
                                <a href="<?php echo esc_url($permalink); ?>" class="ai-ask-btn" style="text-decoration:none;">
                                    Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            }
            echo '</div>';
        } else {
            echo '<p class="ai-no-products">No products found. Add products in WooCommerce or under AI Products!</p>';
        }

        return ob_get_clean();
    }

    public function register_admin_menu() {
        add_menu_page(
            __('AI Store & Bot', 'yourchat-ai-assistant'),
            __('AI Store & Bot', 'yourchat-ai-assistant'),
            'manage_options',
            'ai-chatbot-dashboard',
            'yourchat_ai_render_admin_dashboard',
            'dashicons-format-chat',
            30
        );

        add_submenu_page(
            'ai-chatbot-dashboard',
            __('Manage Products (AI Knowledge)', 'yourchat-ai-assistant'),
            __('Manage Products', 'yourchat-ai-assistant'),
            'manage_options',
            'ai-chatbot-dashboard',
            'yourchat_ai_render_admin_dashboard'
        );

        add_submenu_page(
            'ai-chatbot-dashboard',
            __('Add New Product', 'yourchat-ai-assistant'),
            __('Add Product', 'yourchat-ai-assistant'),
            'manage_options',
            'ai-chatbot-add-product',
            'yourchat_ai_render_add_product_page'
        );

        add_submenu_page(
            'ai-chatbot-dashboard',
            __('Chatbot Settings', 'yourchat-ai-assistant'),
            __('⚙️ Chatbot Settings', 'yourchat-ai-assistant'),
            'manage_options',
            'ai-chatbot-settings',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'ai-chatbot-dashboard',
            __('Documentation & Integration Guide', 'yourchat-ai-assistant'),
            __('📚 Integration Docs', 'yourchat-ai-assistant'),
            'manage_options',
            'ai-chatbot-docs',
            array($this, 'render_docs_page')
        );
    }

    public function register_settings() {
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_gemini_api_key');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_gemini_key');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_gemini_model');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_system_prompt');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_bot_name');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_welcome_message');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_theme_color');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_suggestions');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_product_source');
        register_setting('ai_chatbot_settings_group', 'ai_chatbot_enable_wc_orders');
    }

    public function render_settings_page() {
        include YOURCHAT_AI_DIR . 'templates/admin-settings.php';
    }

    public function render_docs_page() {
        include YOURCHAT_AI_DIR . 'templates/admin-docs.php';
    }
}

// Initialize Plugin
add_action('plugins_loaded', array('YourChatAIPlugin', 'get_instance'));
