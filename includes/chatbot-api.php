<?php
/**
 * REST API & AJAX Endpoints for Native WordPress AI Chatbot
 */

if (!defined('ABSPATH')) exit;

/**
 * Register REST API Routes for Chatbot & Products
 */
function yourchat_ai_register_rest_routes() {
    // 1. Get all store products
    register_rest_route('yourchat-ai/v1', '/products', array(
        'methods'             => 'GET',
        'callback'            => 'yourchat_ai_rest_get_products',
        'permission_callback' => '__return_true'
    ));

    // 2. Main Chat endpoint (Native PHP Gemini AI)
    register_rest_route('yourchat-ai/v1', '/chat', array(
        'methods'             => array('POST', 'GET'),
        'callback'            => 'yourchat_ai_rest_handle_chat',
        'permission_callback' => '__return_true'
    ));

    // 3. Health & Status endpoint
    register_rest_route('yourchat-ai/v1', '/health', array(
        'methods'             => 'GET',
        'callback'            => 'yourchat_ai_rest_health',
        'permission_callback' => '__return_true'
    ));
}
add_action('rest_api_init', 'yourchat_ai_register_rest_routes');

/**
 * REST Callback: Get All Store Products
 */
function yourchat_ai_rest_get_products() {
    $posts = get_posts(array(
        'post_type'      => 'ai_product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC'
    ));

    $products = array();
    foreach ($posts as $post) {
        $img = get_post_meta($post->ID, '_ai_product_image', true);
        if (empty($img) && has_post_thumbnail($post->ID)) {
            $img = get_the_post_thumbnail_url($post->ID, 'large');
        }

        $products[] = array(
            'wpId'        => $post->ID,
            'id'          => $post->ID,
            'title'       => $post->post_title,
            'description' => $post->post_content,
            'price'       => get_post_meta($post->ID, '_ai_product_price', true) ?: '$0.00',
            'category'    => get_post_meta($post->ID, '_ai_product_category', true) ?: 'General',
            'specs'       => get_post_meta($post->ID, '_ai_product_specs', true) ?: '',
            'features'    => get_post_meta($post->ID, '_ai_product_features', true) ?: '',
            'imageUrl'    => $img ?: '',
            'image'       => $img ?: '',
            'inStock'     => get_post_meta($post->ID, '_ai_product_stock', true) !== '0',
            'rating'      => get_post_meta($post->ID, '_ai_product_rating', true) ?: '5.0',
            'permalink'   => get_permalink($post->ID)
        );
    }

    return rest_ensure_response($products);
}

/**
 * REST Callback: Handle Chat Message via Native PHP Gemini Engine
 */
function yourchat_ai_rest_handle_chat($request) {
    $params = $request->get_json_params();
    if (empty($params)) {
        $params = $request->get_params();
    }

    $message = isset($params['message']) ? sanitize_text_field($params['message']) : '';
    if (empty($message)) {
        return new WP_Error('empty_message', 'Message cannot be empty', array('status' => 400));
    }

    $history = isset($params['history']) && is_array($params['history']) ? $params['history'] : array();
    $custom_key = isset($params['apiKey']) ? sanitize_text_field($params['apiKey']) : null;

    $result = yourchat_ai_generate_gemini_reply($message, $history, $custom_key);

    return rest_ensure_response($result);
}

/**
 * REST Callback: System Health & Diagnostics
 */
function yourchat_ai_rest_health() {
    $api_key = yourchat_ai_get_gemini_api_key();
    $model = yourchat_ai_get_gemini_model();
    $products = yourchat_ai_rest_get_products()->get_data();

    return rest_ensure_response(array(
        'status'         => 'online',
        'engine'         => 'Native WordPress PHP AI Core',
        'hasApiKey'      => !empty($api_key),
        'geminiModel'    => $model,
        'productsCount'  => count($products),
        'serverTime'     => current_time('mysql'),
        'phpVersion'     => PHP_VERSION,
        'themeAgnostic'  => true
    ));
}

/**
 * AJAX Handler for Chat (Admin-Ajax fallback)
 */
function yourchat_ai_ajax_chat() {
    $message = sanitize_text_field($_POST['message'] ?? '');
    $history = isset($_POST['history']) ? json_decode(stripslashes($_POST['history']), true) : array();

    if (empty($message)) {
        wp_send_json_error(array('message' => 'Message is required'));
    }

    $result = yourchat_ai_generate_gemini_reply($message, $history);
    wp_send_json_success($result);
}
add_action('wp_ajax_yourchat_ai_chat', 'yourchat_ai_ajax_chat');
add_action('wp_ajax_nopriv_yourchat_ai_chat', 'yourchat_ai_ajax_chat');

/**
 * Intelligent Local Fallback Response (when API Key is not yet configured)
 */
function yourchat_ai_generate_local_fallback($message, $bot_name = 'YourChat Concierge') {
    $products = yourchat_ai_rest_get_products()->get_data();
    $q = strtolower(trim($message));
    $matched = array();

    $greetings = array('hi', 'hello', 'hey', 'salam', 'assalamu alaikum', 'kemon achen', 'hola');
    foreach ($greetings as $g) {
        if ($q === $g || strpos($q, $g . ' ') === 0) {
            return array(
                'success'        => true,
                'conversationId' => 'local-' . time(),
                'reply'          => "Hello! ⚜️ Welcome to our luxury collection. I am your **" . esc_html($bot_name) . "**.\n\nI can compare technical specifications, quote prices, check inventory, and help you select the ideal hardware. How may I assist you today?",
                'products'       => array_slice($products, 0, 2),
                'isSimulated'    => false
            );
        }
    }

    // Catalog query
    if (strpos($q, 'how many') !== false || strpos($q, 'count') !== false || strpos($q, 'koyta') !== false || strpos($q, 'product') !== false || strpos($q, 'list') !== false || strpos($q, 'all') !== false) {
        $list = "Here are the currently available pieces in our curated collection:\n\n";
        foreach ($products as $idx => $p) {
            $list .= ($idx + 1) . ". **" . esc_html($p['title']) . "** — **" . esc_html($p['price']) . "** (" . ($p['inStock'] ? "✅ In Stock" : "❌ Out of Stock") . ")\n";
        }
        $list .= "\nFeel free to ask me for complete technical specs or comparisons on any model!";
        return array(
            'success'        => true,
            'conversationId' => 'local-' . time(),
            'reply'          => $list,
            'products'       => array_slice($products, 0, 3),
            'isSimulated'    => false
        );
    }

    // Match product keyword
    foreach ($products as $p) {
        if (strpos($q, strtolower($p['title'])) !== false ||
            (!empty($p['category']) && strpos($q, strtolower($p['category'])) !== false) ||
            (!empty($p['specs']) && strpos(strtolower($p['specs']), $q) !== false)) {
            $matched[] = $p;
        }
    }

    if (!empty($matched)) {
        $p = $matched[0];
        $reply = "Here are the verified specifications for **" . esc_html($p['title']) . "**:\n\n" .
                 "💰 **Price**: " . esc_html($p['price']) . "\n" .
                 "📦 **Status**: " . ($p['inStock'] ? "✅ In Stock & Ready to Ship" : "❌ Out of Stock") . "\n" .
                 "⚙️ **Technical Specs**: " . esc_html($p['specs']) . "\n" .
                 (!empty($p['features']) ? "✨ **Highlights**: " . esc_html($p['features']) . "\n" : "") . "\n" .
                 "Would you like to add this piece to your luxury bag or compare it with another model?";
        return array(
            'success'        => true,
            'conversationId' => 'local-' . time(),
            'reply'          => $reply,
            'products'       => array($p),
            'isSimulated'    => false
        );
    }

    return array(
        'success'        => true,
        'conversationId' => 'local-' . time(),
        'reply'          => "I can answer inquiries regarding our catalog products, prices, and hardware architectures. Would you like a breakdown of our current collection?",
        'products'       => array_slice($products, 0, 2),
        'isSimulated'    => false
    );
}
