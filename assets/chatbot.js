/**
 * YourChat AI Assistant - Frontend Controller & Audio Synthesis
 */
(function() {
    'use strict';

    const config = window.aiChatbotConfig || {
        backendUrl: 'http://localhost:5005',
        wpRestUrl: '/wp-json/yourchat-ai/v1',
        botName: 'Nova AI Assistant',
        welcomeMsg: 'Hello! 👋 How can I help you discover products or answer questions today?',
        suggestions: [
            'What are your top laptops?',
            'Show me headphones under $400',
            'Do you have 4K webcams in stock?',
            'What is your return policy?'
        ]
    };

    let isOpen = false;
    let isSoundEnabled = true;
    let isWaitingForReply = false;
    let conversationId = localStorage.getItem('ai_chat_conv_id') || ('conv_' + Date.now() + '_' + Math.random().toString(36).substr(2, 6));
    localStorage.setItem('ai_chat_conv_id', conversationId);

    let rootEl, triggerBtn, windowEl, messagesEl, suggestionsEl, formEl, inputEl, sendBtn, soundBtn, restartBtn, closeBtn;

    function playAudioChime() {
        if (!isSoundEnabled) return;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const now = ctx.currentTime;
            
            const osc1 = ctx.createOscillator();
            const gain1 = ctx.createGain();
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(587.33, now);
            osc1.frequency.exponentialRampToValueAtTime(880, now + 0.12);
            gain1.gain.setValueAtTime(0.08, now);
            gain1.gain.exponentialRampToValueAtTime(0.001, now + 0.35);

            osc1.connect(gain1);
            gain1.connect(ctx.destination);

            osc1.start(now);
            osc1.stop(now + 0.35);
        } catch (e) {}
    }

    function init() {
        rootEl = document.getElementById('ai-chat-root');
        if (!rootEl) return;

        triggerBtn = document.getElementById('ai-chat-trigger');
        windowEl = document.getElementById('ai-chat-window');
        messagesEl = document.getElementById('ai-chat-messages');
        suggestionsEl = document.getElementById('ai-chat-suggestions');
        formEl = document.getElementById('ai-chat-form');
        inputEl = document.getElementById('ai-user-input');
        sendBtn = document.getElementById('ai-btn-send');
        soundBtn = document.getElementById('ai-btn-sound');
        restartBtn = document.getElementById('ai-btn-restart');
        closeBtn = document.getElementById('ai-btn-close');

        if (triggerBtn) triggerBtn.addEventListener('click', toggleChat);
        if (closeBtn) closeBtn.addEventListener('click', closeChat);
        if (soundBtn) soundBtn.addEventListener('click', toggleSound);
        if (restartBtn) restartBtn.addEventListener('click', restartConversation);
        if (formEl) formEl.addEventListener('submit', handleFormSubmit);

        loadConversationHistory();
        renderSuggestions();

        window.askAIChatbot = function(queryText) {
            openChat();
            if (queryText) {
                setTimeout(() => sendMessage(queryText), 150);
            }
        };
    }

    function toggleChat() {
        if (isOpen) closeChat();
        else openChat();
    }

    function openChat() {
        isOpen = true;
        rootEl.classList.add('is-open');
        windowEl.setAttribute('aria-hidden', 'false');
        document.body.classList.add('ai-chat-open');
        setTimeout(() => {
            if (inputEl) inputEl.focus();
            scrollToBottom();
        }, 150);
    }

    function closeChat() {
        isOpen = false;
        rootEl.classList.remove('is-open');
        windowEl.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('ai-chat-open');
    }

    function toggleSound() {
        isSoundEnabled = !isSoundEnabled;
        soundBtn.style.opacity = isSoundEnabled ? '1' : '0.4';
    }

    function restartConversation() {
        if (confirm('Restart conversation and clear history?')) {
            conversationId = 'conv_' + Date.now() + '_' + Math.random().toString(36).substr(2, 6);
            localStorage.setItem('ai_chat_conv_id', conversationId);
            localStorage.removeItem('ai_chat_history');
            messagesEl.innerHTML = '';
            appendMessage('bot', config.welcomeMsg, [], false);
            renderSuggestions();
        }
    }

    function renderSuggestions() {
        if (!suggestionsEl || !config.suggestions || config.suggestions.length === 0) return;
        suggestionsEl.innerHTML = '';
        config.suggestions.forEach(prompt => {
            if (!prompt) return;
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'ai-chip';
            chip.textContent = prompt;
            chip.addEventListener('click', () => {
                sendMessage(prompt);
            });
            suggestionsEl.appendChild(chip);
        });
    }

    function handleFormSubmit(e) {
        if (e) e.preventDefault();
        const text = inputEl.value.trim();
        if (!text || isWaitingForReply) return;
        sendMessage(text);
        inputEl.value = '';
    }

    function formatMarkdown(text) {
        if (!text) return '';
        let escaped = text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;");

        escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        escaped = escaped.replace(/\*(.*?)\*/g, '<em>$1</em>');
        escaped = escaped.replace(/`([^`]+)`/g, '<code>$1</code>');
        escaped = escaped.replace(/(?:^|\n)[•\-\*]\s+(.+)/g, '<li>$1</li>');
        escaped = escaped.replace(/(<li>.*<\/li>)/gs, '<ul>$1</ul>');
        escaped = escaped.replace(/\n\n+/g, '</p><p>').replace(/\n/g, '<br>');

        return '<p>' + escaped + '</p>';
    }

    function appendMessage(role, text, products = [], shouldSave = true) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `ai-msg ${role}`;

        const avatarDiv = document.createElement('div');
        avatarDiv.className = 'ai-msg-avatar';
        avatarDiv.innerHTML = role === 'user' ? '👤' : '🤖';

        const bubbleDiv = document.createElement('div');
        bubbleDiv.className = 'ai-msg-bubble';
        bubbleDiv.innerHTML = formatMarkdown(text);

        if (products && Array.isArray(products) && products.length > 0) {
            const prodWrap = document.createElement('div');
            prodWrap.className = 'ai-chat-products';
            
            products.slice(0, 3).forEach(p => {
                const card = document.createElement('div');
                card.className = 'ai-chat-prod-card';
                const isWc = (p.source === 'woocommerce') || config.isWooCommerce;
                const linkUrl = p.permalink || '#';
                
                card.innerHTML = `
                    <a href="${linkUrl}" style="text-decoration:none; display:flex; flex-shrink:0;">
                        ${p.imageUrl ? `<img src="${p.imageUrl}" class="ai-chat-prod-img" alt="${p.title}" />` : '<div class="ai-chat-prod-img" style="display:flex;align-items:center;justify-content:center;font-size:20px;">📦</div>'}
                    </a>
                    <div class="ai-chat-prod-info">
                        <a href="${linkUrl}" style="text-decoration:none; color:inherit;" class="ai-chat-prod-title-link">
                            <div class="ai-chat-prod-title" title="${p.title}">${p.title}</div>
                        </a>
                        <div class="ai-chat-prod-price">${p.price || ''} ${isWc ? '<span class="ai-wc-micro-badge">WC</span>' : ''}</div>
                    </div>
                    <div class="ai-chat-prod-actions" style="display:flex;gap:5px;flex-shrink:0;">
                        <button class="ai-chat-prod-btn ai-chat-cart-btn" type="button" title="${isWc ? 'Add to WooCommerce Cart' : 'Add to Bag'}">🛒 ${isWc ? 'Cart' : 'Bag'}</button>
                        <button class="ai-chat-prod-btn ai-chat-specs-btn" type="button" title="View Specifications">Specs</button>
                    </div>
                `;

                const cartBtn = card.querySelector('.ai-chat-cart-btn');
                if (cartBtn) {
                    cartBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        if (window.yourchatHandleAddToCart) {
                            window.yourchatHandleAddToCart(p, cartBtn);
                        } else if (window.yourchatAddToCart) {
                            window.yourchatAddToCart({
                                title: p.title,
                                price: p.price,
                                image: p.imageUrl,
                                category: p.category
                            });
                        }
                    });
                }

                const specsBtn = card.querySelector('.ai-chat-specs-btn');
                if (specsBtn) {
                    specsBtn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        sendMessage(`Tell me technical specs and details for ${p.title}`);
                    });
                }

                prodWrap.appendChild(card);
            });
            bubbleDiv.appendChild(prodWrap);
        }

        const timeSpan = document.createElement('span');
        timeSpan.className = 'ai-msg-time';
        timeSpan.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        bubbleDiv.appendChild(timeSpan);

        msgDiv.appendChild(avatarDiv);
        msgDiv.appendChild(bubbleDiv);
        messagesEl.appendChild(msgDiv);

        scrollToBottom();
        if (shouldSave) {
            saveMessageHistory(role, text, products);
        }
    }

    function showToastNotification(html) {
        if (!messagesEl) return;
        const toast = document.createElement('div');
        toast.className = 'ai-chat-toast';
        toast.innerHTML = html;
        messagesEl.appendChild(toast);
        scrollToBottom();
        setTimeout(() => {
            toast.classList.add('fade-out');
            setTimeout(() => toast.remove(), 400);
        }, 5000);
    }

    window.yourchatHandleAddToCart = async function(product, btnElement) {
        const isWc = (product.source === 'woocommerce') || config.isWooCommerce;
        const prodId = product.id || product.wpId;

        if (btnElement) {
            btnElement.disabled = true;
            btnElement.dataset.origText = btnElement.innerHTML;
            btnElement.innerHTML = '⏳ ...';
        }

        if (isWc && config.ajaxUrl && prodId) {
            try {
                const formData = new FormData();
                formData.append('action', config.wcAddToCartAction || 'yourchat_ai_wc_add_to_cart');
                formData.append('product_id', prodId);
                formData.append('quantity', 1);

                const res = await fetch(config.ajaxUrl, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();

                if (data.success) {
                    if (btnElement) {
                        btnElement.innerHTML = '✅ Added!';
                        setTimeout(() => {
                            btnElement.innerHTML = '🛒 Cart';
                            btnElement.disabled = false;
                        }, 2000);
                    }

                    const cartLink = config.wcCartUrl ? `<a href="${config.wcCartUrl}" style="color:#dfba73; text-decoration:underline; font-weight:700; margin-left:6px;">View Cart ➔</a>` : '';
                    showToastNotification(`🛒 <strong>${product.title || 'Product'}</strong> added to WooCommerce cart! ${cartLink}`);

                    if (window.jQuery) {
                        const $ = window.jQuery;
                        $(document.body).trigger('added_to_cart', [data.data.fragments, data.data.cart_hash]);
                        if (data.data && data.data.fragments) {
                            $.each(data.data.fragments, function(key, value) {
                                $(key).replaceWith(value);
                            });
                            $(document.body).trigger('wc_fragments_refreshed');
                        }
                    }

                    if (window.yourchatAddToCart) {
                        try { window.yourchatAddToCart(product, false); } catch(e){}
                    }
                    return;
                } else {
                    showToastNotification(`⚠️ ${data.data?.message || 'Could not add to cart.'}`);
                    if (btnElement) {
                        btnElement.innerHTML = '❌ Retry';
                        btnElement.disabled = false;
                    }
                    return;
                }
            } catch (err) {
                console.error('WooCommerce add to cart error:', err);
            }
        }

        // Standalone CPT Fallback
        if (window.yourchatAddToCart) {
            window.yourchatAddToCart(product);
            if (btnElement) {
                btnElement.innerHTML = '✅ In Bag';
                setTimeout(() => {
                    btnElement.innerHTML = '🛒 Bag';
                    btnElement.disabled = false;
                }, 2000);
            }
        } else {
            showToastNotification(`🛒 <strong>${product.title || 'Product'}</strong> added to selection!`);
            if (btnElement) {
                btnElement.innerHTML = '✅ Added';
                setTimeout(() => {
                    btnElement.innerHTML = '🛒 Bag';
                    btnElement.disabled = false;
                }, 2000);
            }
        }
    };

    function showTypingIndicator() {
        const ind = document.createElement('div');
        ind.id = 'ai-typing-ind';
        ind.className = 'ai-msg bot';
        ind.innerHTML = `
            <div class="ai-msg-avatar">🤖</div>
            <div class="ai-msg-bubble">
                <div class="ai-typing-indicator">
                    <span class="ai-typing-dot"></span>
                    <span class="ai-typing-dot"></span>
                    <span class="ai-typing-dot"></span>
                </div>
            </div>
        `;
        messagesEl.appendChild(ind);
        scrollToBottom();
    }

    function removeTypingIndicator() {
        const ind = document.getElementById('ai-typing-ind');
        if (ind) ind.remove();
    }

    function scrollToBottom() {
        if (messagesEl) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    function saveMessageHistory(role, text, products) {
        try {
            const history = JSON.parse(localStorage.getItem('ai_chat_history') || '[]');
            history.push({ role, text, products, time: Date.now() });
            localStorage.setItem('ai_chat_history', JSON.stringify(history.slice(-20)));
        } catch (e) {}
    }

    function loadConversationHistory() {
        try {
            const history = JSON.parse(localStorage.getItem('ai_chat_history') || '[]');
            if (history.length > 0) {
                history.forEach(item => appendMessage(item.role, item.text, item.products, false));
            } else {
                appendMessage('bot', config.welcomeMsg, [], false);
            }
        } catch (e) {
            appendMessage('bot', config.welcomeMsg, [], false);
        }
    }

    async function sendMessage(messageText) {
        appendMessage('user', messageText, [], true);
        isWaitingForReply = true;
        if (sendBtn) sendBtn.disabled = true;
        showTypingIndicator();

        let history = [];
        try {
            const cached = JSON.parse(localStorage.getItem('ai_chat_history') || '[]');
            history = cached.map(c => ({ role: c.role === 'bot' ? 'assistant' : 'user', content: c.text }));
        } catch (e) {}

        const payload = {
            message: messageText,
            conversationId: conversationId,
            history: history.slice(-6),
            botName: config.botName
        };

        try {
            const wpRes = await fetch(`${config.wpRestUrl}/chat`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': config.nonce || ''
                },
                body: JSON.stringify(payload)
            });

            const data = await wpRes.json();

            removeTypingIndicator();

            if (data && data.reply) {
                appendMessage('bot', data.reply, data.products || [], true);
                playAudioChime();
            } else {
                appendMessage('bot', "I'm sorry, I could not generate a response right now. Please try asking again!", [], true);
            }
        } catch (error) {
            console.error('Chat error:', error);
            removeTypingIndicator();
            appendMessage('bot', "⚠️ Connection error. Please check your network or refresh the page.", [], true);
        } finally {
            isWaitingForReply = false;
            if (sendBtn) sendBtn.disabled = false;
            if (inputEl) inputEl.focus();
            scrollToBottom();
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
