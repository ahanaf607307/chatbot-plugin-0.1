<?php
if (!defined('ABSPATH')) exit;

$gemini_key    = yourchat_ai_get_gemini_api_key();
$gemini_model  = yourchat_ai_get_gemini_model();
$system_prompt = get_option('ai_chatbot_system_prompt', '');
$bot_name      = get_option('ai_chatbot_bot_name', 'YourChat Concierge');
$welcome_msg   = get_option('ai_chatbot_welcome_message', 'Hello! ⚜️ How may I assist you with our luxury collection or answer technical specifications today?');
$theme_color   = get_option('ai_chatbot_theme_color', '#dfba73');
$suggestions   = get_option('ai_chatbot_suggestions', "What are your top laptops?\nShow me headphones with long battery life\nDo you have 4K webcams in stock?\nWhat is your return & warranty policy?");
$test_nonce    = wp_create_nonce('yourchat_test_key_nonce');
?>
<div class="wrap ai-admin-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid #e2e8f0; padding-bottom:15px;">
        <div>
            <h1 style="font-size:24px; margin-bottom:4px;">⚙️ <?php _e('AI Chatbot Settings & Google Gemini Core', 'yourchat-ai-assistant'); ?></h1>
            <p class="description" style="font-size:13.5px;"><?php _e('Configure your Google Gemini API credentials, customize the AI System Prompt persona, and adjust appearance in one place.', 'yourchat-ai-assistant'); ?></p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="<?php echo admin_url('admin.php?page=ai-chatbot-docs'); ?>" class="button button-secondary">
                📚 <?php _e('Integration Docs', 'yourchat-ai-assistant'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=ai-chatbot-dashboard'); ?>" class="button button-secondary">
                📦 <?php _e('AI Inventory', 'yourchat-ai-assistant'); ?>
            </a>
        </div>
    </div>

    <?php if (isset($_GET['settings-updated']) && $_GET['settings-updated']): ?>
        <div class="notice notice-success is-dismissible">
            <p><strong>✅ <?php _e('All AI settings and system prompt saved successfully!', 'yourchat-ai-assistant'); ?></strong></p>
        </div>
    <?php endif; ?>

    <form method="post" action="options.php" class="ai-form-card" style="max-width:900px;">
        <?php
        settings_fields('ai_chatbot_settings_group');
        do_settings_sections('ai_chatbot_settings_group');
        ?>

        <!-- SECTION 1: API & MODEL -->
        <h2>🔑 1. <?php _e('Google Gemini AI Model & Credentials', 'yourchat-ai-assistant'); ?></h2>

        <div class="ai-form-row">
            <label for="ai_chatbot_gemini_api_key"><strong><?php _e('Google Gemini API Key *', 'yourchat-ai-assistant'); ?></strong></label>
            <div style="display:flex; gap:10px; align-items:center;">
                <input type="password" id="ai_chatbot_gemini_api_key" name="ai_chatbot_gemini_api_key" value="<?php echo esc_attr($gemini_key); ?>" class="large-text" placeholder="AIzaSy..." style="font-family:monospace; letter-spacing:1px;" />
                <button type="button" class="button" onclick="toggleKeyVisibility()" id="btn-toggle-key">👁️ Show</button>
            </div>
            <span class="desc"><?php _e('Get your free API key from', 'yourchat-ai-assistant'); ?> <a href="https://aistudio.google.com/app/apikey" target="_blank" style="font-weight:700; color:#2563eb;">Google AI Studio (aistudio.google.com) ↗</a>.</span>
        </div>

        <div class="ai-form-row">
            <label for="ai_chatbot_gemini_model"><strong><?php _e('Gemini Intelligence Model', 'yourchat-ai-assistant'); ?></strong></label>
            <select id="ai_chatbot_gemini_model" name="ai_chatbot_gemini_model" style="max-width:400px; padding:8px 12px; font-size:14px; border-radius:6px;">
                <option value="gemini-3.6-flash" <?php selected($gemini_model, 'gemini-3.6-flash'); ?>>⚡ Gemini 3.6 Flash (Recommended - Fastest & High Precision)</option>
                <option value="gemini-3.7-flash" <?php selected($gemini_model, 'gemini-3.7-flash'); ?>>🧠 Gemini 3.7 Flash (Hybrid Reasoning Model)</option>
                <option value="gemini-3.5-flash" <?php selected($gemini_model, 'gemini-3.5-flash'); ?>>Gemini 3.5 Flash</option>
                <option value="gemini-2.5-flash" <?php selected($gemini_model, 'gemini-2.5-flash'); ?>>Gemini 2.5 Flash</option>
                <option value="gemini-1.5-flash" <?php selected($gemini_model, 'gemini-1.5-flash'); ?>>Gemini 1.5 Flash (Legacy)</option>
            </select>
            <span class="desc"><?php _e('Gemini 3.6 Flash delivers sub-second response times and high reasoning quality for customer concierges.', 'yourchat-ai-assistant'); ?></span>
        </div>

        <!-- Live Test Handshake Button -->
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px 18px; margin:15px 0 25px 0;">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div>
                    <strong style="font-size:13.5px; color:#1e293b;">⚡ <?php _e('Live Handshake Test', 'yourchat-ai-assistant'); ?></strong>
                    <p style="margin:2px 0 0 0; font-size:12px; color:#64748b;"><?php _e('Verify your API key directly with Google servers before saving.', 'yourchat-ai-assistant'); ?></p>
                </div>
                <button type="button" class="button button-secondary" id="btn-test-conn" onclick="testGeminiConnection()">
                    🧪 <?php _e('Test API Connection', 'yourchat-ai-assistant'); ?>
                </button>
            </div>
            <div id="test-result-box" style="display:none; margin-top:10px; padding:8px 12px; border-radius:6px; font-size:12.5px;"></div>
        </div>

        <hr style="margin: 25px 0; border: 0; border-top: 1px solid #e2e8f0;" />

        <!-- SECTION 2: WOOCOMMERCE & CATALOG SOURCE -->
        <?php
        $wc_active      = yourchat_ai_is_wc_active();
        $product_source = yourchat_ai_get_product_source_setting();
        $enable_orders  = get_option('ai_chatbot_enable_wc_orders', '1');
        $wc_count       = $wc_active ? count(yourchat_ai_get_wc_products(-1)) : 0;
        $cpt_count      = count(yourchat_ai_get_standalone_ai_products(-1));
        ?>
        <h2>🛒 2. <?php _e('WooCommerce Integration & Catalog Knowledge Source', 'yourchat-ai-assistant'); ?></h2>
        <p class="description"><?php _e('Choose where the AI retrieves live product specifications, prices, stock statuses, and whether order tracking inquiry is enabled.', 'yourchat-ai-assistant'); ?></p>

        <div style="background: <?php echo $wc_active ? '#f0fdf4' : '#f8fafc'; ?>; border: 1px solid <?php echo $wc_active ? '#86efac' : '#e2e8f0'; ?>; border-radius: 8px; padding: 14px 18px; margin: 15px 0 20px 0;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                <div>
                    <?php if ($wc_active): ?>
                        <strong style="color: #166534; font-size: 14px;">✅ <?php _e('WooCommerce Active & Connected', 'yourchat-ai-assistant'); ?></strong>
                        <p style="margin: 3px 0 0 0; font-size: 12.5px; color: #15803d;">
                            <?php printf(__('Found %d live WooCommerce store products. AI will quote real-time prices (%s), stock, and specs.', 'yourchat-ai-assistant'), $wc_count, function_exists('get_woocommerce_currency_symbol') ? html_entity_decode(get_woocommerce_currency_symbol()) : '$'); ?>
                        </p>
                    <?php else: ?>
                        <strong style="color: #475569; font-size: 14px;">ℹ️ <?php _e('WooCommerce Not Detected (Standalone Mode)', 'yourchat-ai-assistant'); ?></strong>
                        <p style="margin: 3px 0 0 0; font-size: 12.5px; color: #64748b;">
                            <?php printf(__('The AI is currently powered by %d Standalone AI Products in WordPress. If you install/activate WooCommerce later, it will automatically connect.', 'yourchat-ai-assistant'), $cpt_count); ?>
                        </p>
                    <?php endif; ?>
                </div>
                <span class="badge" style="background: <?php echo $wc_active ? '#22c55e' : '#94a3b8'; ?>; color: #fff; padding: 4px 10px; border-radius: 20px; font-weight: 700; font-size: 11px;">
                    <?php echo $wc_active ? 'WC INTEGRATED' : 'STANDALONE'; ?>
                </span>
            </div>
        </div>

        <div class="ai-form-row">
            <label for="ai_chatbot_product_source"><strong><?php _e('Product Knowledge Data Source', 'yourchat-ai-assistant'); ?></strong></label>
            <select id="ai_chatbot_product_source" name="ai_chatbot_product_source" style="max-width: 450px; padding: 8px 12px; font-size: 14px; border-radius: 6px;">
                <option value="auto" <?php selected($product_source, 'auto'); ?>>⚡ Auto-Detect (WooCommerce if active, fallback to AI Products)</option>
                <option value="woocommerce" <?php selected($product_source, 'woocommerce'); ?>>🛒 WooCommerce Products Only (<?php echo $wc_count; ?> items)</option>
                <option value="ai_product" <?php selected($product_source, 'ai_product'); ?>>📦 Standalone AI Custom Products Only (<?php echo $cpt_count; ?> items)</option>
                <option value="both" <?php selected($product_source, 'both'); ?>>🔀 Merge Both (WooCommerce + Standalone AI Products)</option>
            </select>
            <span class="desc"><?php _e('Select which catalog items are supplied to Google Gemini for real-time RAG grounding.', 'yourchat-ai-assistant'); ?></span>
        </div>

        <div class="ai-form-row" style="margin-top: 15px;">
            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                <input type="checkbox" name="ai_chatbot_enable_wc_orders" value="1" <?php checked($enable_orders, '1'); ?> />
                <strong><?php _e('Enable AI WooCommerce Order Status Inquiries', 'yourchat-ai-assistant'); ?></strong>
            </label>
            <span class="desc" style="margin-left: 24px;"><?php _e('Allows customers to ask "Where is my order #1234?" in chat and receive live shipping status, ordered items summary, and delivery info.', 'yourchat-ai-assistant'); ?></span>
        </div>

        <hr style="margin: 25px 0; border: 0; border-top: 1px solid #e2e8f0;" />

        <!-- SECTION 3: SYSTEM PROMPT -->
        <h2>🧠 3. <?php _e('Custom AI System Prompt (Persona & Instructions)', 'yourchat-ai-assistant'); ?></h2>
        <p class="description"><?php _e('Define the AI persona, behavioral rules, tone of voice, special store offers, return policies, or consultation instructions. Live store products (RAG) will be automatically appended to this prompt in real-time.', 'yourchat-ai-assistant'); ?></p>

        <div class="ai-form-row">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <label for="ai_chatbot_system_prompt"><strong><?php _e('System Prompt Instructions', 'yourchat-ai-assistant'); ?></strong></label>
                <button type="button" class="button button-small" onclick="loadDefaultPrompt()">↺ <?php _e('Load Default Concierge Prompt', 'yourchat-ai-assistant'); ?></button>
            </div>
            <textarea id="ai_chatbot_system_prompt" name="ai_chatbot_system_prompt" rows="8" class="large-text" style="font-family:Consolas, Monaco, monospace; font-size:13px; line-height:1.5;" placeholder="<?php esc_attr_e('Leave empty to use the default Luxury Shopping Concierge persona...', 'yourchat-ai-assistant'); ?>"><?php echo esc_textarea($system_prompt); ?></textarea>
            <span class="desc"><?php _e('Tip: You can instruct the AI how to answer discounts, warranties, return policies, and language styles (e.g. Bengali / English).', 'yourchat-ai-assistant'); ?></span>
        </div>

        <hr style="margin: 25px 0; border: 0; border-top: 1px solid #e2e8f0;" />

        <!-- SECTION 4: PERSONA & APPEARANCE -->
        <h2>🎨 4. <?php _e('Concierge Presentation & Quick Suggestions', 'yourchat-ai-assistant'); ?></h2>

        <div class="ai-form-grid">
            <div class="ai-form-row">
                <label for="ai_chatbot_bot_name"><strong><?php _e('AI Assistant Display Name', 'yourchat-ai-assistant'); ?></strong></label>
                <input type="text" id="ai_chatbot_bot_name" name="ai_chatbot_bot_name" value="<?php echo esc_attr($bot_name); ?>" />
            </div>

            <div class="ai-form-row">
                <label for="ai_chatbot_theme_color"><strong><?php _e('Theme Accent Color', 'yourchat-ai-assistant'); ?></strong></label>
                <input type="color" id="ai_chatbot_theme_color" name="ai_chatbot_theme_color" value="<?php echo esc_attr($theme_color); ?>" style="height: 42px; padding: 2px 6px;" />
            </div>
        </div>

        <div class="ai-form-row">
            <label for="ai_chatbot_welcome_message"><strong><?php _e('Welcome Greeting Message', 'yourchat-ai-assistant'); ?></strong></label>
            <textarea id="ai_chatbot_welcome_message" name="ai_chatbot_welcome_message" rows="3" class="large-text"><?php echo esc_textarea($welcome_msg); ?></textarea>
        </div>

        <div class="ai-form-row">
            <label for="ai_chatbot_suggestions"><strong><?php _e('Quick Clickable Suggestions (One per line)', 'yourchat-ai-assistant'); ?></strong></label>
            <textarea id="ai_chatbot_suggestions" name="ai_chatbot_suggestions" rows="4" class="large-text"><?php echo esc_textarea($suggestions); ?></textarea>
            <span class="desc"><?php _e('These prompt chips appear above the message box so visitors can start asking questions with 1 click.', 'yourchat-ai-assistant'); ?></span>
        </div>

        <div class="ai-form-submit">
            <?php submit_button(__('💾 Save All Settings & System Prompt', 'yourchat-ai-assistant'), 'primary button-hero', 'submit', false); ?>
        </div>
    </form>
</div>

<script>
function toggleKeyVisibility() {
    const input = document.getElementById('ai_chatbot_gemini_api_key');
    const btn = document.getElementById('btn-toggle-key');
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🔒 Hide';
    } else {
        input.type = 'password';
        btn.textContent = '👁️ Show';
    }
}

function loadDefaultPrompt() {
    const defaultText = `You are the official AI Shopping Concierge for our store.
You possess complete knowledge of all products, specifications, and hardware pieces in our catalog.

CORE PRINCIPLES:
1. STRICT FACTUAL GROUNDING: Always quote accurate prices and specifications from the catalog.
2. MULTILINGUAL FLUENCY: If the user asks in Bengali (বাংলায়), reply in natural, polished Bengali. If the user writes in English, reply in articulate, professional English.
3. CONCIERGE PERSONA: Welcoming, knowledgeable, and concise. Help customers compare specs and guide them to add items to their bag.`;

    document.getElementById('ai_chatbot_system_prompt').value = defaultText;
}

async function testGeminiConnection() {
    const key = document.getElementById('ai_chatbot_gemini_api_key').value.trim();
    const model = document.getElementById('ai_chatbot_gemini_model').value;
    const btn = document.getElementById('btn-test-conn');
    const resultBox = document.getElementById('test-result-box');

    if (!key) {
        alert('Please enter a Google Gemini API Key first.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '⏳ Testing Handshake...';
    resultBox.style.display = 'block';
    resultBox.style.background = '#fef3c7';
    resultBox.style.color = '#92400e';
    resultBox.style.border = '1px solid #fcd34d';
    resultBox.innerHTML = '🔄 Communicating directly with Google Gemini API...';

    try {
        const formData = new FormData();
        formData.append('action', 'yourchat_test_gemini_key');
        formData.append('nonce', '<?php echo esc_js($test_nonce); ?>');
        formData.append('api_key', key);
        formData.append('model', model);

        const response = await fetch("<?php echo esc_js(admin_url('admin-ajax.php')); ?>", {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            resultBox.style.background = '#dcfce7';
            resultBox.style.color = '#15803d';
            resultBox.style.border = '1px solid #86efac';
            resultBox.innerHTML = `<strong>✅ Connection Successful!</strong> ${data.data.message}`;
        } else {
            resultBox.style.background = '#fee2e2';
            resultBox.style.color = '#b91c1c';
            resultBox.style.border = '1px solid #fca5a5';
            resultBox.innerHTML = `<strong>❌ Connection Failed:</strong> ${data.data?.message || 'Invalid API Key or network issue'}`;
        }
    } catch (err) {
        resultBox.style.background = '#fee2e2';
        resultBox.style.color = '#b91c1c';
        resultBox.style.border = '1px solid #fca5a5';
        resultBox.innerHTML = `<strong>❌ Request Error:</strong> ${err.message}`;
    } finally {
        btn.disabled = false;
        btn.innerHTML = '🧪 Test API Connection';
    }
}
</script>
