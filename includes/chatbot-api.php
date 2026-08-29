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

    // 4. WooCommerce Order Status lookup endpoint
    register_rest_route('yourchat-ai/v1', '/order-status', array(
        'methods'             => array('GET', 'POST'),
        'callback'            => 'yourchat_ai_rest_order_status',
        'permission_callback' => '__return_true'
    ));
}
add_action('rest_api_init', 'yourchat_ai_register_rest_routes');

/**
 * REST Callback: Get All Store Products (Unified Catalog)
 */
function yourchat_ai_rest_get_products() {
    $products = yourchat_ai_get_unified_catalog();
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
 * REST Callback: WooCommerce Order Status Check
 */
function yourchat_ai_rest_order_status($request) {
    $order_id = $request->get_param('order_id');
    if (empty($order_id)) {
        return new WP_Error('missing_order_id', 'Order ID is required', array('status' => 400));
    }

    $status_data = yourchat_ai_get_wc_order_status($order_id);
    if (!$status_data) {
        return new WP_Error('order_not_found', 'No order found with that ID or WooCommerce is not active.', array('status' => 404));
    }

    return rest_ensure_response($status_data);
}

/**
 * REST Callback: System Health & Diagnostics
 */
function yourchat_ai_rest_health() {
    $api_key       = yourchat_ai_get_gemini_api_key();
    $model         = yourchat_ai_get_gemini_model();
    $products      = yourchat_ai_rest_get_products()->get_data();
    $wc_active     = yourchat_ai_is_wc_active();
    $source        = yourchat_ai_get_product_source_setting();

    return rest_ensure_response(array(
        'status'              => 'online',
        'engine'              => 'Native WordPress PHP AI Core',
        'hasApiKey'           => !empty($api_key),
        'geminiModel'         => $model,
        'productsCount'       => count($products),
        'productSource'       => $source,
        'isWooCommerceActive' => $wc_active,
        'serverTime'          => current_time('mysql'),
        'phpVersion'          => PHP_VERSION,
        'themeAgnostic'       => true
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

    // Order status tracking query
    if (preg_match('/(?:order|tracking|status|parcel|package|shipped|delivery)\s*(?:#|no\.?|id|number)?\s*([0-9]{1,8})/i', $message, $matches) ||
        preg_match('/#([0-9]{1,8})/', $message, $matches)) {
        $order_id = $matches[1];
        $order_data = yourchat_ai_get_wc_order_status($order_id);
        if ($order_data) {
            $items_list = implode(', ', $order_data['items']);
            $reply = "📦 **Order #{$order_data['order_number']} Status Details**:\n\n" .
                     "• **Status**: `{$order_data['status']}`\n" .
                     "• **Date Placed**: {$order_data['date']}\n" .
                     "• **Items**: {$items_list}\n" .
                     "• **Total**: {$order_data['total']}\n" .
                     "• **Payment**: {$order_data['payment_method']}\n" .
                     "• **Shipping**: {$order_data['shipping_method']}\n\n" .
                     "If you need further assistance with your shipment, please let us know!";
            return array(
                'success'        => true,
                'conversationId' => 'local-' . time(),
                'reply'          => $reply,
                'products'       => array(),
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
