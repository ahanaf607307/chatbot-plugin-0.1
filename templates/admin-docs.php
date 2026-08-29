<?php
/**
 * Plugin Integration Documentation & Developer Guide (English)
 */

if (!defined('ABSPATH')) exit;

$site_url     = home_url('/');
$rest_api_url = rest_url('yourchat-ai/v1');
?>
<div class="wrap ai-admin-wrap">
    <div class="ai-docs-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:25px; border-bottom:1px solid #e2e8f0; padding-bottom:20px;">
        <div>
            <h1 style="font-size:26px; margin-bottom:6px;">📚 <?php _e('YourChat AI Assistant — Universal Integration Guide & Docs', 'yourchat-ai-assistant'); ?></h1>
            <p class="description" style="font-size:14px;"><?php _e('Comprehensive developer instructions for integrating this AI Concierge across WordPress themes, WooCommerce stores, external platforms, and static websites with zero database.', 'yourchat-ai-assistant'); ?></p>
        </div>
        <div style="display:flex; gap:10px;">
            <a href="<?php echo admin_url('admin.php?page=ai-chatbot-settings'); ?>" class="button button-primary button-hero" style="background:#4338ca; border-color:#3730a3;">
                ⚙️ <?php _e('AI Settings & Model', 'yourchat-ai-assistant'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=ai-chatbot-dashboard'); ?>" class="button button-secondary button-hero">
                📦 <?php _e('AI Inventory', 'yourchat-ai-assistant'); ?>
            </a>
        </div>
    </div>

    <!-- Quick Navigation Pills -->
    <div class="ai-docs-nav-bar" style="display:flex; gap:10px; margin-bottom:30px; flex-wrap:wrap;">
        <a href="#section-quickstart" class="ai-doc-nav-pill">🚀 1. Quick Start</a>
        <a href="#section-wp-themes" class="ai-doc-nav-pill">🎨 2. WordPress & Themes</a>
        <a href="#section-woocommerce" class="ai-doc-nav-pill">🛒 3. WooCommerce Store</a>
        <a href="#section-shortcodes" class="ai-doc-nav-pill">🧩 4. Shortcodes & JS API</a>
        <a href="#section-external" class="ai-doc-nav-pill">🌐 5. External & Headless</a>
        <a href="#section-static-json" class="ai-doc-nav-pill">📄 6. Static Sites (No Database)</a>
        <a href="#section-rest-api" class="ai-doc-nav-pill">⚡ 7. REST API Reference</a>
    </div>

    <!-- SECTION 1: QUICK START -->
    <div class="ai-doc-section" id="section-quickstart">
        <div class="ai-doc-card">
            <h2>🚀 1. Quick Start & Setup</h2>
            <p><strong>YourChat AI Assistant</strong> is an autonomous shopping and customer support concierge powered by Google Gemini (e.g. <code>gemini-3.6-flash</code>). It runs 100% natively in WordPress (PHP Core), requiring <strong>zero Node.js or terminal backend servers</strong>.</p>

            <h3>Three-Step Activation:</h3>
            <ol class="ai-doc-steps">
                <li>
                    <strong>Get a Free Google Gemini API Key:</strong>
                    Visit <a href="https://aistudio.google.com/app/apikey" target="_blank" style="font-weight:700; color:#2563eb;">Google AI Studio (aistudio.google.com) ↗</a> and generate an API key.
                </li>
                <li>
                    <strong>Configure Model & System Prompt:</strong>
                    Go to <strong>AI Store & Bot ➔ ⚙️ Chatbot Settings</strong>, paste your API Key, select your model (<code>Gemini 3.6 Flash</code>), customize your System Prompt, and click <em>"Save All Settings & System Prompt"</em>.
                </li>
                <li>
                    <strong>Add Products / Knowledge:</strong>
                    Go to <strong>AI Store & Bot ➔ Add Product</strong> or connect your existing <strong>WooCommerce</strong> store. The AI automatically ingests prices, specifications, and images in real-time.
                </li>
            </ol>
        </div>
    </div>

    <!-- SECTION 2: WORDPRESS THEMES INTEGRATION -->
    <div class="ai-doc-section" id="section-wp-themes">
        <div class="ai-doc-card">
            <h2>🎨 2. Integrating into ANY WordPress Theme</h2>
            <p>This plugin is <strong>100% Theme-Agnostic</strong>. It works immediately on Astra, Hello Elementor, GeneratePress, Divi, OceanWP, Kadence, and custom themes.</p>

            <div class="ai-doc-alert info">
                <strong>Automatic Widget Injection:</strong> The floating chat widget automatically renders on all public frontend pages via the standard <code>wp_footer</code> action hook. No template editing required.
            </div>

            <h3>Using with Page Builders (Elementor / Gutenberg / Divi / Bricks):</h3>
            <p>You can drag and drop a <strong>Shortcode</strong> or <strong>HTML</strong> block anywhere on your pages to render store catalogs or dedicated AI chat consoles.</p>
        </div>
    </div>

    <!-- SECTION 3: WOOCOMMERCE STORE INTEGRATION -->
    <div class="ai-doc-section" id="section-woocommerce">
        <div class="ai-doc-card">
            <h2>🛒 3. WooCommerce Store Integration</h2>
            <p><strong>YourChat AI Assistant</strong> features deep, native integration with WooCommerce with zero configuration required:</p>

            <div class="ai-doc-alert info">
                <strong>⚡ Auto-Detection:</strong> When WooCommerce is active on your site, the AI automatically switches to reading all published WooCommerce products, prices, stock statuses, currencies, and attributes.
            </div>

            <h3>Key WooCommerce Features:</h3>
            <ul class="ai-doc-steps">
                <li><strong>Real-Time RAG Grounding:</strong> The AI quotes live sale/regular prices with your store's native currency symbol (e.g. $, ৳, €, £) and knows if items are In Stock or Out of Stock.</li>
                <li><strong>1-Click AJAX Add to Cart:</strong> Customers clicking "🛒 Cart" on chat recommendation cards automatically add products to their WooCommerce cart, updating the theme's header mini-cart fragments in real-time.</li>
                <li><strong>AI Order Status Lookup:</strong> Customers can ask <em>"Where is my order #1042?"</em> or <em>"Order status for 1042"</em> and the AI will securely look up the order status (Processing, Completed, Shipped) and item summary from WooCommerce.</li>
                <li><strong>Catalog Source Switcher:</strong> In <strong>Settings ➔ WooCommerce Integration</strong>, you can configure whether to use WooCommerce products, Standalone AI Products, or merge both.</li>
            </ul>
        </div>
    </div>

    <!-- SECTION 4: SHORTCODES & JAVASCRIPT API -->
    <div class="ai-doc-section" id="section-shortcodes">
        <div class="ai-doc-card">
            <h2>🧩 4. Shortcodes & JavaScript API Reference</h2>
            <p>Use these shortcodes and JavaScript triggers anywhere across your WordPress templates and builder blocks:</p>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="35%">Shortcode</th>
                        <th>Description & Attributes</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[ai_store_products limit="12"]</code></td>
                        <td>Renders a responsive catalog grid with Add to Bag buttons, star ratings, and prices. Supports <code>limit="N"</code> and <code>category="CategoryName"</code>.</td>
                    </tr>
                    <tr>
                        <td><code>[ai_store_products category="Laptops" limit="6"]</code></td>
                        <td>Filters and shows only products belonging to the specified category.</td>
                    </tr>
                    <tr>
                        <td><code>[ai_chat_widget]</code></td>
                        <td>Embeds a standalone chat assistant container directly inside any custom page template.</td>
                    </tr>
                </tbody>
            </table>

            <h3 style="margin-top:25px;">JavaScript Trigger API:</h3>
            <p>Trigger the AI Chatbot from any custom HTML button, header link, or hero CTA banner:</p>

            <div class="ai-code-block">
                <pre><code>&lt;!-- 1. Open the Chatbot Window --&gt;
&lt;button type="button" onclick="window.askAIChatbot()"&gt;
    💬 Talk to AI Concierge
&lt;/button&gt;

&lt;!-- 2. Open the Chatbot and Automatically Ask a Specific Question --&gt;
&lt;button type="button" onclick="window.askAIChatbot('What are your best laptops under $1,500?')"&gt;
    ⚡ Inquire About Laptops
&lt;/button&gt;</code></pre>
            </div>
        </div>
    </div>

    <!-- SECTION 5: EXTERNAL & HEADLESS WEBSITES -->
    <div class="ai-doc-section" id="section-external">
        <div class="ai-doc-card">
            <h2>🌐 5. Integrating into External Websites (Headless / React / Shopify / Webflow)</h2>
            <p>You can embed this chatbot into non-WordPress websites by connecting them to your WordPress site's REST API:</p>

            <h3>Option A: 1-Line Embed Script</h3>
            <p>Add this script tag to the <code>&lt;head&gt;</code> or footer of your Shopify, Webflow, React, Next.js, or HTML site:</p>

            <div class="ai-code-block">
                <pre><code>&lt;!-- Embed YourChat AI Widget into Any Website --&gt;
&lt;link rel="stylesheet" href="<?php echo esc_url(YOURCHAT_AI_URL . 'assets/chatbot.css'); ?>" /&gt;
&lt;script src="<?php echo esc_url(YOURCHAT_AI_URL . 'assets/chatbot.js'); ?>" defer&gt;&lt;/script&gt;
&lt;script&gt;
  window.aiChatbotConfig = {
    wpRestUrl: "<?php echo esc_url($rest_api_url); ?>",
    botName: "YourChat Concierge",
    welcomeMsg: "Hello! 👋 How can I help you today?",
    themeColor: "#dfba73",
    suggestions: ["Show top products", "Check warranty policy", "What are your prices?"]
  };
&lt;/script&gt;</code></pre>
            </div>
        </div>
    </div>

    <!-- SECTION 6: STATIC SITES WITHOUT DATABASE -->
    <div class="ai-doc-section" id="section-static-json">
        <div class="ai-doc-card">
            <h2>📄 6. Integrating into Static Websites with Zero Database (JSON RAG)</h2>
            <p>For purely static websites (HTML/CSS/JS, GitHub Pages, Netlify, Vercel) that possess <strong>no SQL database</strong>, you can use <strong>Static File Grounding (Client-Side RAG)</strong>.</p>

            <h3>How Static Knowledge Ingestion Works:</h3>
            <ol class="ai-doc-steps">
                <li>Create a <code>knowledge.json</code> (or <code>knowledge.txt</code>) file in your static project directory.</li>
                <li>Store your company overview, services, prices, and FAQs inside this file.</li>
                <li>When the user asks a question, JavaScript reads the JSON file and attaches it to Google Gemini's <code>system_instruction</code>.</li>
            </ol>

            <h3>Sample <code>knowledge.json</code>:</h3>
            <div class="ai-code-block">
                <pre><code>{
  "business_name": "Apex Cloud Solutions",
  "overview": "We provide cloud hosting, DevOps automation, and web development.",
  "contact": {
    "email": "support@apexcloud.com",
    "phone": "+1 (800) 555-0199",
    "hours": "Mon-Fri 9:00 AM - 6:00 PM EST"
  },
  "services": [
    { "name": "Cloud Server Deployment", "price": "$199 setup", "details": "AWS / GCP / DigitalOcean hardened instances." },
    { "name": "DevOps CI/CD Pipeline", "price": "$450 / month", "details": "Automated Docker & Kubernetes delivery." }
  ],
  "faqs": [
    { "q": "Do you offer SLA guarantees?", "a": "Yes, 99.99% uptime guarantee across all tiers." }
  ]
}</code></pre>
            </div>

            <h3 style="margin-top:20px;">Client-Side JavaScript Implementation:</h3>
            <div class="ai-code-block">
                <pre><code>// 1. Fetch the static knowledge file
async function askStaticAI(userQuestion) {
    const res = await fetch('./knowledge.json');
    const data = await res.json();
    const apiKey = "YOUR_GEMINI_API_KEY";

    // 2. Format knowledge into system prompt
    let knowledgeText = `Business: ${data.business_name}\nOverview: ${data.overview}\n\nServices:\n`;
    data.services.forEach(s => knowledgeText += `- ${s.name}: ${s.price} (${s.details})\n`);
    data.faqs.forEach(f => knowledgeText += `Q: ${f.q}\nA: ${f.a}\n`);

    const systemPrompt = `You are the official AI Assistant. Use ONLY this verified knowledge:\n${knowledgeText}`;

    // 3. Call Google Gemini API directly
    const apiRes = await fetch(`https://generativelanguage.googleapis.com/v1beta/models/gemini-3.6-flash:generateContent?key=${apiKey}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            system_instruction: { parts: [{ text: systemPrompt }] },
            contents: [{ parts: [{ text: userQuestion }] }]
        })
    });

    const result = await apiRes.json();
    const botReply = result.candidates[0].content.parts[0].text;
    console.log("AI Answer:", botReply);
}</code></pre>
            </div>
        </div>
    </div>

    <!-- SECTION 7: REST API REFERENCE -->
    <div class="ai-doc-section" id="section-rest-api">
        <div class="ai-doc-card">
            <h2>⚡ 7. REST API Endpoints & Developer Reference</h2>
            <p>Your WordPress site exposes standard REST API endpoints accessible to any mobile app, headless frontend, or integration webhook:</p>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="15%">Method</th>
                        <th width="35%">Endpoint</th>
                        <th>Description & Payload</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="ai-badge-method post">POST</span></td>
                        <td><code>/wp-json/yourchat-ai/v1/chat</code></td>
                        <td>
                            Sends a user message to Google Gemini AI grounded with live WordPress catalog products.<br/>
                            <strong>Body:</strong> <code>{ "message": "What is the price of UltraBook Pro AI 16?", "history": [] }</code><br/>
                            <strong>Response:</strong> <code>{ "success": true, "reply": "...", "products": [...] }</code>
                        </td>
                    </tr>
                    <tr>
                        <td><span class="ai-badge-method get">GET</span></td>
                        <td><code>/wp-json/yourchat-ai/v1/products</code></td>
                        <td>
                            Returns all active products (WooCommerce or Standalone) with prices, specifications, categories, stock, and images in JSON.
                        </td>
                    </tr>
                    <tr>
                        <td><span class="ai-badge-method get">GET</span></td>
                        <td><code>/wp-json/yourchat-ai/v1/order-status?order_id=123</code></td>
                        <td>
                            Returns real-time WooCommerce order status, ordered items list, total, and shipping tracking information.
                        </td>
                    </tr>
                    <tr>
                        <td><span class="ai-badge-method get">GET</span></td>
                        <td><code>/wp-json/yourchat-ai/v1/health</code></td>
                        <td>
                            Returns system telemetry, active Gemini model name, product count, and engine health status.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.ai-doc-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 25px 30px;
    margin-bottom: 25px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.ai-doc-card h2 {
    font-size: 20px;
    margin-top: 0;
    margin-bottom: 12px;
    color: #0f172a;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 10px;
}
.ai-doc-card h3 {
    font-size: 15.5px;
    margin-top: 20px;
    margin-bottom: 8px;
    color: #1e293b;
}
.ai-doc-nav-pill {
    background: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
    padding: 8px 16px;
    border-radius: 50px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
}
.ai-doc-nav-pill:hover {
    background: #4338ca;
    border-color: #3730a3;
    color: #ffffff;
    transform: translateY(-1px);
}
.ai-doc-steps {
    margin-left: 20px;
    line-height: 1.8;
    color: #334155;
    font-size: 14px;
}
.ai-doc-alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin: 15px 0;
    font-size: 13.5px;
}
.ai-doc-alert.info {
    background: #eff6ff;
    border-left: 4px solid #3b82f6;
    color: #1e40af;
}
.ai-code-block {
    background: #0f172a;
    color: #f8fafc;
    padding: 16px 20px;
    border-radius: 8px;
    margin: 12px 0;
    overflow-x: auto;
    font-family: Consolas, Monaco, "Courier New", monospace;
    font-size: 12.5px;
    line-height: 1.6;
}
.ai-code-block pre {
    margin: 0;
    color: #e2e8f0;
}
.ai-badge-method {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
}
.ai-badge-method.post { background: #dbeafe; color: #1e40af; }
.ai-badge-method.get { background: #dcfce7; color: #166534; }
</style>
