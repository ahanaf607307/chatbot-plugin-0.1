<?php
if (!defined('ABSPATH')) exit;

// Handle Save Action if posted directly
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

$gemini_key   = yourchat_ai_get_gemini_api_key();
$gemini_model = yourchat_ai_get_gemini_model();
$has_key      = !empty($gemini_key);
$test_nonce   = wp_create_nonce('yourchat_test_key_nonce');
?>
<div class="wrap ai-admin-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <div>
            <h1>🔗 <?php _e('Connect AI Model (Google Gemini Integration)', 'yourchat-ai-assistant'); ?></h1>
            <p class="description"><?php _e('Connect and verify your Google Gemini AI API key to empower your 24/7 AI Sales & Support Concierge.', 'yourchat-ai-assistant'); ?></p>
        </div>
        <div>
            <a href="<?php echo admin_url('admin.php?page=ai-chatbot-dashboard'); ?>" class="button button-secondary">
                ← <?php _e('Back to AI Inventory', 'yourchat-ai-assistant'); ?>
            </a>
        </div>
    </div>

    <?php if (isset($_GET['message']) && $_GET['message'] === 'saved'): ?>
        <div class="notice notice-success is-dismissible">
            <p><strong>✅ <?php _e('Google Gemini API Key and Model configuration saved successfully!', 'yourchat-ai-assistant'); ?></strong></p>
        </div>
    <?php endif; ?>

    <!-- Connection Status Banner -->
    <div class="ai-status-card <?php echo $has_key ? 'connected' : 'error'; ?>" id="ai-conn-status-banner">
        <div class="status-indicator">
            <span class="status-dot <?php echo $has_key ? 'dot-online' : 'dot-offline'; ?>" id="conn-status-dot"></span>
            <span class="status-label" id="conn-status-text">
                <?php if ($has_key): ?>
                    <strong>✅ <?php _e('AI Model Connected & Active', 'yourchat-ai-assistant'); ?></strong> (Model: <code><?php echo esc_html($gemini_model); ?></code>)
                <?php else: ?>
                    <strong>⚠️ <?php _e('No API Key Detected', 'yourchat-ai-assistant'); ?></strong> — <?php _e('Please enter your Gemini API Key below.', 'yourchat-ai-assistant'); ?>
                <?php endif; ?>
            </span>
        </div>
        <div class="status-meta">
            <span>Engine: <strong>Pure WordPress Core (Zero Node required)</strong></span>
        </div>
    </div>

    <!-- Main Setup Form -->
    <div class="ai-form-card" style="max-width:850px;">
        <form method="POST" action="">
            <?php wp_nonce_field('yourchat_connect_model_action', 'yourchat_connect_model_nonce'); ?>

            <h2 style="font-size:18px; margin-top:0; border-bottom:1px solid #f1f5f9; padding-bottom:12px;">
                🔑 <?php _e('Google Gemini API Credentials', 'yourchat-ai-assistant'); ?>
            </h2>

            <div class="ai-form-row">
                <label for="ai_chatbot_gemini_api_key">
                    <strong><?php _e('Google Gemini API Key *', 'yourchat-ai-assistant'); ?></strong>
                </label>
                <div style="display:flex; gap:10px; align-items:center;">
                    <input type="password" id="ai_chatbot_gemini_api_key" name="ai_chatbot_gemini_api_key" value="<?php echo esc_attr($gemini_key); ?>" required class="large-text" placeholder="AIzaSy..." style="font-family:monospace; letter-spacing:1px;" />
                    <button type="button" class="button" onclick="toggleKeyVisibility()" id="btn-toggle-key" title="Show/Hide Key">👁️ Show</button>
                </div>
                <span class="desc" style="margin-top:6px;">
                    <?php _e('Don\'t have an API key? You can generate one for free in 10 seconds at', 'yourchat-ai-assistant'); ?> 
                    <a href="https://aistudio.google.com/app/apikey" target="_blank" style="font-weight:700; color:#2563eb;">Google AI Studio (aistudio.google.com) ↗</a>
                </span>
            </div>

            <div class="ai-form-row">
                <label for="ai_chatbot_gemini_model">
                    <strong><?php _e('Select Gemini Intelligence Model', 'yourchat-ai-assistant'); ?></strong>
                </label>
                <select id="ai_chatbot_gemini_model" name="ai_chatbot_gemini_model" style="width:100%; max-width:400px; padding:8px 12px; font-size:14px; border-radius:6px;">
                    <option value="gemini-3.6-flash" <?php selected($gemini_model, 'gemini-3.6-flash'); ?>>⚡ Gemini 3.6 Flash (Recommended - Fastest & High Precision)</option>
                    <option value="gemini-3.7-flash" <?php selected($gemini_model, 'gemini-3.7-flash'); ?>>🧠 Gemini 3.7 Flash (Hybrid Reasoning Model)</option>
                    <option value="gemini-3.5-flash" <?php selected($gemini_model, 'gemini-3.5-flash'); ?>>Gemini 3.5 Flash</option>
                    <option value="gemini-2.5-flash" <?php selected($gemini_model, 'gemini-2.5-flash'); ?>>Gemini 2.5 Flash</option>
                    <option value="gemini-1.5-flash" <?php selected($gemini_model, 'gemini-1.5-flash'); ?>>Gemini 1.5 Flash (Legacy)</option>
                </select>
                <span class="desc"><?php _e('Gemini 3.6 Flash is specifically optimized for sub-second e-commerce customer interactions and multilingual understanding.', 'yourchat-ai-assistant'); ?></span>
            </div>

            <!-- Live Test Connection Area -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px 20px; margin:20px 0;">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <div>
                        <strong style="font-size:14px; color:#1e293b;">⚡ <?php _e('Test API Connection Live', 'yourchat-ai-assistant'); ?></strong>
                        <p style="margin:4px 0 0 0; font-size:12.5px; color:#64748b;"><?php _e('Send a lightweight handshake prompt directly to Google to verify your key and model.', 'yourchat-ai-assistant'); ?></p>
                    </div>
                    <button type="button" class="button button-secondary" id="btn-test-conn" onclick="testGeminiConnection()">
                        🧪 <?php _e('Test Connection Now', 'yourchat-ai-assistant'); ?>
                    </button>
                </div>
                <div id="test-result-box" style="display:none; margin-top:14px; padding:10px 14px; border-radius:6px; font-size:13px;"></div>
            </div>

            <div class="ai-form-submit" style="display:flex; gap:12px; align-items:center;">
                <input type="submit" name="yourchat_save_ai_model" class="button button-primary button-hero" value="💾 <?php esc_attr_e('Save & Connect Model', 'yourchat-ai-assistant'); ?>" />
                <a href="<?php echo admin_url('admin.php?page=ai-chatbot-dashboard'); ?>" class="button button-secondary button-hero"><?php _e('Cancel', 'yourchat-ai-assistant'); ?></a>
            </div>
        </form>
    </div>

    <!-- Step by Step Guide Card -->
    <div class="ai-card" style="max-width:850px; margin-top:25px;">
        <h3 style="margin-top:0; font-size:16px;">📖 <?php _e('How to Get Your Free Google Gemini API Key:', 'yourchat-ai-assistant'); ?></h3>
        <ol style="margin-left:20px; line-height:1.8; color:#334155; font-size:13.5px;">
            <li>Visit <a href="https://aistudio.google.com/app/apikey" target="_blank" style="font-weight:600; color:#2563eb;">Google AI Studio (aistudio.google.com)</a> and sign in with your Google account.</li>
            <li>Click on the blue <strong>"Create API Key"</strong> (or <em>"Get API Key"</em>) button.</li>
            <li>Select or create a Google Cloud project, then copy your generated key string.</li>
            <li>Paste the key into the input field above, click <strong>"🧪 Test Connection Now"</strong> to verify, and click <strong>"💾 Save & Connect Model"</strong>.</li>
        </ol>
    </div>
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

            const dot = document.getElementById('conn-status-dot');
            const label = document.getElementById('conn-status-text');
            if (dot) dot.className = 'status-dot dot-online';
            if (label) label.innerHTML = `<strong>✅ AI Model Verified & Active</strong> (Model: <code>${model}</code>)`;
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
        btn.innerHTML = '🧪 Test Connection Now';
    }
}
</script>
