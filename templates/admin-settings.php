<?php
if (!defined('ABSPATH')) exit;

$gemini_key   = yourchat_ai_get_gemini_api_key();
$gemini_model = yourchat_ai_get_gemini_model();
$bot_name     = get_option('ai_chatbot_bot_name', 'YourChat Concierge');
$welcome_msg  = get_option('ai_chatbot_welcome_message', 'Hello! ⚜️ How may I assist you with our luxury collection or answer technical specifications today?');
$theme_color  = get_option('ai_chatbot_theme_color', '#dfba73');
$suggestions  = get_option('ai_chatbot_suggestions', "What are your top laptops?\nShow me headphones with long battery life\nDo you have 4K webcams in stock?\nWhat is your return & warranty policy?");
?>
<div class="wrap ai-admin-wrap">
    <h1>⚙️ <?php _e('AI Chatbot Settings & Google Gemini Core', 'yourchat-ai-assistant'); ?></h1>
    <p class="description"><?php _e('Configure your Google Gemini AI engine credentials and customize the shopping concierge persona. This plugin runs 100% natively in WordPress with zero external Node.js server required!', 'yourchat-ai-assistant'); ?></p>

    <div class="notice notice-info" style="border-left-color: #10b981; background:#f0fdf4; margin-top:15px;">
        <p><strong>⚡ <?php _e('Pure WordPress PHP Engine Active:', 'yourchat-ai-assistant'); ?></strong> <?php _e('All AI processing and live product catalog ingestion (RAG) is handled directly inside WordPress. You can install this plugin on any WordPress theme or hosting provider (cPanel, Shared Hosting, Cloud) with 1-click!', 'yourchat-ai-assistant'); ?></p>
    </div>

    <form method="post" action="options.php" class="ai-form-card">
        <?php
        settings_fields('ai_chatbot_settings_group');
        do_settings_sections('ai_chatbot_settings_group');
        ?>

        <h2>🤖 <?php _e('Google Gemini AI Credentials', 'yourchat-ai-assistant'); ?></h2>

        <div class="ai-form-row">
            <label for="ai_chatbot_gemini_api_key"><strong><?php _e('Google Gemini API Key *', 'yourchat-ai-assistant'); ?></strong></label>
            <input type="password" id="ai_chatbot_gemini_api_key" name="ai_chatbot_gemini_api_key" value="<?php echo esc_attr($gemini_key); ?>" class="large-text" placeholder="AIzaSy..." />
            <span class="desc"><?php _e('Get a free API key instantly from', 'yourchat-ai-assistant'); ?> <a href="https://aistudio.google.com/app/apikey" target="_blank">Google AI Studio (aistudio.google.com)</a>.</span>
        </div>

        <div class="ai-form-row">
            <label for="ai_chatbot_gemini_model"><strong><?php _e('Gemini Model', 'yourchat-ai-assistant'); ?></strong></label>
            <select id="ai_chatbot_gemini_model" name="ai_chatbot_gemini_model" style="max-width:350px;">
                <option value="gemini-3.6-flash" <?php selected($gemini_model, 'gemini-3.6-flash'); ?>>Gemini 3.6 Flash (Recommended - Ultra Fast)</option>
                <option value="gemini-3.7-flash" <?php selected($gemini_model, 'gemini-3.7-flash'); ?>>Gemini 3.7 Flash</option>
                <option value="gemini-3.5-flash" <?php selected($gemini_model, 'gemini-3.5-flash'); ?>>Gemini 3.5 Flash</option>
                <option value="gemini-2.5-flash" <?php selected($gemini_model, 'gemini-2.5-flash'); ?>>Gemini 2.5 Flash</option>
                <option value="gemini-1.5-flash" <?php selected($gemini_model, 'gemini-1.5-flash'); ?>>Gemini 1.5 Flash</option>
            </select>
            <span class="desc"><?php _e('Gemini 3.6 Flash provides the fastest response time and highest reasoning quality for sales concierges.', 'yourchat-ai-assistant'); ?></span>
        </div>

        <hr style="margin: 25px 0; border: 0; border-top: 1px solid #e2e8f0;" />

        <h2>🎨 <?php _e('Concierge Persona & Presentation', 'yourchat-ai-assistant'); ?></h2>

        <div class="ai-form-grid">
            <div class="ai-form-row">
                <label for="ai_chatbot_bot_name"><strong><?php _e('AI Assistant Display Name', 'yourchat-ai-assistant'); ?></strong></label>
                <input type="text" id="ai_chatbot_bot_name" name="ai_chatbot_bot_name" value="<?php echo esc_attr($bot_name); ?>" />
            </div>

            <div class="ai-form-row">
                <label for="ai_chatbot_theme_color"><strong><?php _e('Theme Gold Accent Color', 'yourchat-ai-assistant'); ?></strong></label>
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
            <span class="desc"><?php _e('These clickable prompt chips appear above the input box to start conversations in 1 click.', 'yourchat-ai-assistant'); ?></span>
        </div>

        <div class="ai-form-submit">
            <?php submit_button(__('💾 Save All Settings & Activate Engine', 'yourchat-ai-assistant'), 'primary button-hero', 'submit', false); ?>
        </div>
    </form>
</div>
