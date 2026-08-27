<?php
if (!defined('ABSPATH')) exit;

$bot_name = get_option('ai_chatbot_bot_name', 'Nova AI Assistant');
?>
<div id="ai-chat-root" class="ai-chat-root">
    
    <button id="ai-chat-trigger" class="ai-chat-launcher" aria-label="Open AI Shopping Assistant">
        <div class="ai-launcher-icon">
            <svg class="icon-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
            </svg>
            <svg class="icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </div>
        <span class="ai-launcher-text">Chat with AI</span>
        <span class="ai-launcher-pulse"></span>
        <span class="ai-badge-dot"></span>
    </button>

    <div id="ai-chat-window" class="ai-chat-window" aria-hidden="true">
        <div class="ai-chat-header">
            <div class="ai-header-info">
                <div class="ai-avatar-wrapper">
                    <div class="ai-avatar-icon">🤖</div>
                    <span class="ai-status-indicator"></span>
                </div>
                <div class="ai-title-wrap">
                    <h4 class="ai-bot-name"><?php echo esc_html($bot_name); ?></h4>
                    <span class="ai-bot-status">Powered by Google Gemini AI</span>
                </div>
            </div>
            <div class="ai-header-controls">
                <button type="button" id="ai-btn-sound" class="ai-ctrl-btn" title="Toggle Sound">
                    <svg class="sound-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>
                        <path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path>
                    </svg>
                </button>
                <button type="button" id="ai-btn-restart" class="ai-ctrl-btn" title="Restart Conversation">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"></path>
                    </svg>
                </button>
                <button type="button" id="ai-btn-close" class="ai-ctrl-btn ai-close-btn" title="Close">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>

        <div id="ai-chat-messages" class="ai-chat-messages">
        </div>

        <div id="ai-chat-suggestions" class="ai-suggestions-container">
        </div>

        <form id="ai-chat-form" class="ai-chat-input-form" onsubmit="return false;">
            <div class="ai-input-wrapper">
                <input 
                    type="text" 
                    id="ai-user-input" 
                    placeholder="Ask about products, specs, price, or comparisons..." 
                    autocomplete="off"
                    maxlength="500"
                />
                <button type="submit" id="ai-btn-send" class="ai-send-btn" aria-label="Send Message">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="22" y1="2" x2="11" y2="13"></line>
                        <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                    </svg>
                </button>
            </div>
            <div class="ai-footer-note">
                <span>⚡ Real-time Product Catalog Knowledge</span>
            </div>
        </form>
    </div>
</div>
