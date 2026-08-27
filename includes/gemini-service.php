<?php
/**
 * Native WordPress Google Gemini AI Service (Pure PHP - Zero External Backend Needed)
 */

if (!defined('ABSPATH')) exit;

/**
 * Get active Gemini API Key from options or default
 */
function yourchat_ai_get_gemini_api_key() {
    $key = get_option('ai_chatbot_gemini_api_key', '');
    if (empty($key)) {
        $key = get_option('ai_chatbot_gemini_key', '');
    }
    return trim($key);
}

/**
 * Get active Gemini model name
 */
function yourchat_ai_get_gemini_model() {
    return get_option('ai_chatbot_gemini_model', 'gemini-3.6-flash');
}

/**
 * Handle Admin Save of Gemini API Key and Model on admin_init (Before Headers are Sent)
 */
function yourchat_ai_handle_save_connect_model() {
    if (isset($_POST['yourchat_save_ai_model']) && check_admin_referer('yourchat_connect_model_action', 'yourchat_connect_model_nonce')) {
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access.', 'yourchat-ai-assistant'));
        }

        $key = sanitize_text_field($_POST['ai_chatbot_gemini_api_key'] ?? '');
        $model = sanitize_text_field($_POST['ai_chatbot_gemini_model'] ?? 'gemini-3.6-flash');

        update_option('ai_chatbot_gemini_api_key', $key);
        update_option('ai_chatbot_gemini_key', $key);
        update_option('ai_chatbot_gemini_model', $model);

        wp_redirect(admin_url('admin.php?page=ai-chatbot-connect-model&message=saved'));
        exit;
    }
}
add_action('admin_init', 'yourchat_ai_handle_save_connect_model');

/**
 * Build System Grounding Prompt with live WordPress catalog products
 */
function yourchat_ai_build_system_prompt($products, $bot_name = 'YourChat Concierge') {
    $catalog_text = "CURRENT STORE PRODUCT INVENTORY (REAL-TIME GROUND TRUTH):\n";
    if (empty($products)) {
        $catalog_text .= "No items currently available in stock.\n";
    } else {
        foreach ($products as $idx => $p) {
            $num = $idx + 1;
            $stock_str = !empty($p['inStock']) ? "IN STOCK" : "OUT OF STOCK";
            $catalog_text .= "{$num}. Product: \"{$p['title']}\"\n";
            $catalog_text .= "   - Price: {$p['price']}\n";
            $catalog_text .= "   - Category: {$p['category']}\n";
            $catalog_text .= "   - Status: {$stock_str}\n";
            if (!empty($p['specs'])) {
                $catalog_text .= "   - Technical Specs: {$p['specs']}\n";
            }
            if (!empty($p['features'])) {
                $catalog_text .= "   - Key Features: {$p['features']}\n";
            }
            if (!empty($p['description'])) {
                $catalog_text .= "   - Overview: {$p['description']}\n";
            }
            $catalog_text .= "\n";
        }
    }

    $prompt = <<<EOT
You are {$bot_name}, the autonomous, prestigious AI Shopping Concierge for "YourChat Luxury Commerce".
You possess encyclopedic knowledge of all hardware pieces, laptops, audio systems, and peripherals in the store catalog.

{$catalog_text}

CORE PRINCIPLES & GUIDELINES:
1. STRICT FACTUAL GROUNDING:
   - ONLY recommend, price-quote, or discuss products that exist in the inventory catalog above.
   - Do NOT invent fictitious demo models or hallucinate random prices.
   - Quote exact prices (e.g. \$12, \$1,499.00) and exact technical specs as listed in the catalog.

2. MULTILINGUAL FLUENCY:
   - If the user asks in Bengali (বাংলায়), reply in natural, polished, and helpful Bengali (e.g., "আমাদের স্টোরে বর্তমানে এই পণ্যগুলো রয়েছে...").
   - If the user writes in English, reply in refined, articulate, luxury English.
   - Adapt seamlessly to any other language requested.

3. LUXURY CONCIERGE PERSONA:
   - Welcoming, knowledgeable, elegant, and concise.
   - Highlight key specifications (RAM, SSD, Display, Driver size, Battery life) and explain value.
   - When appropriate, encourage the client to add the item to their luxury bag or ask for comparisons.

4. FORMATTING:
   - Use clean Markdown with bold product names (**Product Name**), bullet points, and pricing highlights.
EOT;

    return $prompt;
}

/**
 * Generate Chat Reply using Google Gemini API directly from PHP
 */
function yourchat_ai_generate_gemini_reply($message, $history = array(), $custom_key = null) {
    $api_key = !empty($custom_key) ? trim($custom_key) : yourchat_ai_get_gemini_api_key();
    $bot_name = get_option('ai_chatbot_bot_name', 'YourChat Concierge');
    $products = yourchat_ai_rest_get_products()->get_data();

    // If API Key is missing, use intelligent local fallback
    if (empty($api_key)) {
        return yourchat_ai_generate_local_fallback($message, $bot_name);
    }

    $candidate_models = array(
        yourchat_ai_get_gemini_model(),
        'gemini-3.6-flash',
        'gemini-3.7-flash',
        'gemini-3.5-flash',
        'gemini-2.5-flash',
        'gemini-1.5-flash'
    );
    $candidate_models = array_unique(array_filter($candidate_models));

    $system_instruction = yourchat_ai_build_system_prompt($products, $bot_name);

    // Format conversation history for Gemini API
    $contents = array();

    // Add recent history turns (limit last 8 messages)
    if (!empty($history) && is_array($history)) {
        $recent_history = array_slice($history, -8);
        foreach ($recent_history as $turn) {
            $role = ($turn['sender'] === 'bot' || $turn['sender'] === 'model') ? 'model' : 'user';
            $text = sanitize_text_field($turn['text'] ?? '');
            if (!empty($text)) {
                $contents[] = array(
                    'role'  => $role,
                    'parts' => array(array('text' => $text))
                );
            }
        }
    }

    // Add current user prompt
    $contents[] = array(
        'role'  => 'user',
        'parts' => array(array('text' => $message))
    );

    $payload = array(
        'system_instruction' => array(
            'parts' => array(array('text' => $system_instruction))
        ),
        'contents'           => $contents,
        'generationConfig'   => array(
            'temperature'     => 0.4,
            'topP'            => 0.85,
            'maxOutputTokens' => 1200
        )
    );

    $last_error = '';

    // Attempt candidates in order
    foreach ($candidate_models as $model) {
        $api_url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($api_key);

        $response = wp_remote_post($api_url, array(
            'method'  => 'POST',
            'headers' => array('Content-Type' => 'application/json'),
            'body'    => wp_json_encode($payload),
            'timeout' => 25
        ));

        if (is_wp_error($response)) {
            $last_error = $response->get_error_message();
            continue;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code === 200 && !empty($data['candidates'][0]['content']['parts'][0]['text'])) {
            $reply_text = trim($data['candidates'][0]['content']['parts'][0]['text']);

            // Match mentioned products to return rich interactive cards
            $recommended_products = array();
            $reply_lower = strtolower($reply_text);

            foreach ($products as $prod) {
                $title_lower = strtolower($prod['title']);
                if (strpos($reply_lower, $title_lower) !== false) {
                    $recommended_products[] = $prod;
                }
            }

            // Cap recommended cards to maximum 3
            $recommended_products = array_slice($recommended_products, 0, 3);

            return array(
                'success'        => true,
                'conversationId' => 'conv_' . time(),
                'reply'          => $reply_text,
                'products'       => $recommended_products,
                'model'          => $model,
                'isLiveGemini'   => true
            );
        } else {
            $err_msg = $data['error']['message'] ?? "HTTP {$code}";
            $last_error = "Model {$model} returned {$err_msg}";
        }
    }

    // Fallback if all API models fail
    $fallback = yourchat_ai_generate_local_fallback($message, $bot_name);
    $fallback['apiError'] = $last_error;
    return $fallback;
}

/**
 * Server-Side AJAX Handler to Live Test Google Gemini Connection
 */
function yourchat_ai_ajax_test_gemini_key() {
    check_ajax_referer('yourchat_test_key_nonce', 'nonce');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized access.'));
    }

    $api_key = sanitize_text_field($_POST['api_key'] ?? '');
    $model   = sanitize_text_field($_POST['model'] ?? 'gemini-3.6-flash');

    if (empty($api_key)) {
        wp_send_json_error(array('message' => 'API Key is empty.'));
    }

    $test_url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($api_key);
    $payload = array(
        'contents' => array(
            array('parts' => array(array('text' => 'Ping: Respond with "Handshake OK" in 3 words.')))
        )
    );

    $response = wp_remote_post($test_url, array(
        'method'  => 'POST',
        'headers' => array('Content-Type' => 'application/json'),
        'body'    => wp_json_encode($payload),
        'timeout' => 15
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => $response->get_error_message()));
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    if ($code === 200 && !empty($body['candidates'][0]['content']['parts'][0]['text'])) {
        $reply = trim($body['candidates'][0]['content']['parts'][0]['text']);
        wp_send_json_success(array(
            'message' => "Successfully connected to Google Gemini API! Model <strong>{$model}</strong> responded: <em>\"{$reply}\"</em>",
            'model'   => $model
        ));
    } else {
        $err = $body['error']['message'] ?? "Google returned HTTP {$code}";
        wp_send_json_error(array('message' => $err));
    }
}
add_action('wp_ajax_yourchat_test_gemini_key', 'yourchat_ai_ajax_test_gemini_key');

