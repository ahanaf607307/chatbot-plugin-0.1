# 🤖 YourChat AI Assistant & Product Knowledge (WordPress Plugin)

**YourChat AI Assistant** is a standalone, enterprise-grade WordPress AI Shopping & Customer Support Concierge powered directly by **Google Gemini AI (Gemini 3.6 Flash / 3.7 Flash)** with real-time product knowledge ingestion (RAG - Retrieval-Augmented Generation).

Developed by **Ahanaf Mubasshir**.

---

## ✨ Key Highlights

- **⚡ 100% Pure WordPress PHP Core**: Runs natively inside WordPress with `wp_remote_post`. **Zero Node.js, Python, Docker, or external terminal backend required!**
- **🛒 Deep WooCommerce Integration**: Auto-detects WooCommerce stores, synchronizes live products, regular/sale prices, stock statuses, attributes, and currencies.
- **🛍️ 1-Click Native AJAX Add to Cart**: Customers can add items to WooCommerce cart directly from chat bubbles with instant mini-cart fragment updates.
- **📦 AI WooCommerce Order Tracking**: Real-time order status, items list, and delivery lookup directly inside the chat interface.
- **🧠 Google Gemini 3.6 Flash & 3.7 Flash**: Sub-second latency, high precision, and conversational reasoning.
- **📦 Real-Time Grounding (RAG)**: Automatically ingests live products, prices, stock statuses, and technical specifications so the AI quotes 100% accurate, non-hallucinated data.
- **🎨 Theme-Agnostic**: Works out of the box on Astra, Elementor, Divi, GeneratePress, Kadence, and custom themes.
- **🌐 Multilingual Fluency**: Seamlessly understands and responds in natural Bengali (বাংলা), English, and all other major languages.
- **📱 100dvh Mobile Native Feel**: Full-screen responsive chat window with touch safe-area support on iOS & Android.

---

## 🚀 Quick Start Installation

1. Clone or download this repository into your WordPress plugins folder:
   ```bash
   wp-content/plugins/yourchat-ai-assistant/
   ```
2. In your WordPress Admin Dashboard, navigate to **Plugins ➔ Installed Plugins** and click **Activate** on **YourChat AI Assistant**.
3. Go to **AI Store & Bot ➔ 🔗 Connect AI Model**:
   - Paste your free **Google Gemini API Key** (get one instantly at [Google AI Studio](https://aistudio.google.com/app/apikey)).
   - Select your preferred model (e.g. `⚡ Gemini 3.6 Flash`).
   - Click **🧪 Test Connection Now** to verify, then **💾 Save & Connect Model**.

---

## 🧩 Shortcodes & Theme Triggers

### Available Shortcodes:
- **`[ai_store_products limit="12"]`**: Renders a luxury product grid with category pills, prices, and bag triggers.
- **`[ai_store_products category="Laptops" limit="6"]`**: Filters and displays products by category.
- **`[ai_chat_widget]`**: Embeds a dedicated chat console anywhere inside custom templates or page builders.

### JavaScript API Triggers:
You can trigger the AI Chatbot from any custom theme button:

```html
<!-- Open Chatbot -->
<button onclick="window.askAIChatbot()">💬 Talk with AI</button>

<!-- Open Chatbot with Pre-filled Question -->
<button onclick="window.askAIChatbot('Compare your top laptops and prices')">
  ⚡ Inquire About Laptops
</button>
```

---

## 📄 Non-WordPress & Static Website Integration (No Database)

You can use this AI assistant on static HTML/React/Next.js/Shopify sites:

### 1. 1-Line Embed Script:
```html
<link rel="stylesheet" href="https://your-wp-domain.com/wp-content/plugins/yourchat-ai-assistant/assets/chatbot.css" />
<script src="https://your-wp-domain.com/wp-content/plugins/yourchat-ai-assistant/assets/chatbot.js" defer></script>
<script>
  window.aiChatbotConfig = {
    wpRestUrl: "https://your-wp-domain.com/wp-json/yourchat-ai/v1",
    botName: "YourChat Concierge"
  };
</script>
```

### 2. Static Knowledge File (JSON RAG):
For websites with zero database, host a `knowledge.json` file in your static project and pass its contents in Google Gemini's `system_instruction`.

---

## ⚡ REST API Reference

- `POST /wp-json/yourchat-ai/v1/chat` — Core chat message endpoint.
- `GET /wp-json/yourchat-ai/v1/products` — Retrieve all active products in JSON.
- `GET /wp-json/yourchat-ai/v1/health` — System status and model diagnostics.

---

## 👨‍💻 Author

**Ahanaf Mubasshir**  
GitHub: [@ahanaf607307](https://github.com/ahanaf607307)  
Project Repository: [chatbot-plugin-0.1](https://github.com/ahanaf607307/chatbot-plugin-0.1.git)

---

## 📜 License

GPLv2 or later. Feel free to use, modify, and distribute for personal or commercial projects.
