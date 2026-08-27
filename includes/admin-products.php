<?php
/**
 * Admin Product Management & AI Grounding Dashboard (Pure WordPress PHP)
 */

if (!defined('ABSPATH')) exit;

/**
 * Handle Admin Product Submission (Create, Update & Delete)
 */
function yourchat_ai_handle_admin_product_save() {
    // 1. Handle Delete Product
    if (isset($_GET['action']) && $_GET['action'] === 'delete_ai_product' && isset($_GET['post_id'])) {
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access.', 'yourchat-ai-assistant'));
        }
        $post_id = intval($_GET['post_id']);
        check_admin_referer('ai_delete_product_' . $post_id);

        wp_delete_post($post_id, true);

        wp_redirect(admin_url('admin.php?page=ai-chatbot-dashboard&message=product_deleted'));
        exit;
    }

    // 2. Handle Create / Update Product Form Submission
    if (isset($_POST['ai_submit_product']) && check_admin_referer('ai_add_product_action', 'ai_add_product_nonce')) {
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access.', 'yourchat-ai-assistant'));
        }

        $edit_id     = isset($_POST['edit_post_id']) ? intval($_POST['edit_post_id']) : 0;
        $title       = sanitize_text_field($_POST['prod_title'] ?? '');
        $description = sanitize_textarea_field($_POST['prod_description'] ?? '');
        $price       = sanitize_text_field($_POST['prod_price'] ?? '$0.00');
        $category    = sanitize_text_field($_POST['prod_category'] ?? 'General');
        $specs       = sanitize_textarea_field($_POST['prod_specs'] ?? '');
        $features    = sanitize_textarea_field($_POST['prod_features'] ?? '');
        $image       = esc_url_raw($_POST['prod_image'] ?? '');
        $stock       = isset($_POST['prod_stock']) && $_POST['prod_stock'] === '1' ? '1' : '0';

        if (!empty($title)) {
            if ($edit_id > 0) {
                // Update Existing Product
                $post_id = wp_update_post(array(
                    'ID'           => $edit_id,
                    'post_title'   => $title,
                    'post_content' => $description,
                    'post_status'  => 'publish'
                ));
                $msg = 'product_updated';
            } else {
                // Create New Product
                $post_id = wp_insert_post(array(
                    'post_title'   => $title,
                    'post_content' => $description,
                    'post_status'  => 'publish',
                    'post_type'    => 'ai_product'
                ));
                $msg = 'product_added';
            }

            if ($post_id && !is_wp_error($post_id)) {
                update_post_meta($post_id, '_ai_product_price', $price);
                update_post_meta($post_id, '_ai_product_category', $category);
                update_post_meta($post_id, '_ai_product_specs', $specs);
                update_post_meta($post_id, '_ai_product_features', $features);
                update_post_meta($post_id, '_ai_product_stock', $stock);
                update_post_meta($post_id, '_ai_product_image', $image);

                wp_redirect(admin_url('admin.php?page=ai-chatbot-dashboard&message=' . $msg));
                exit;
            }
        }
    }
}
add_action('admin_init', 'yourchat_ai_handle_admin_product_save');

/**
 * Render Admin Dashboard
 */
function yourchat_ai_render_admin_dashboard() {
    $gemini_model = yourchat_ai_get_gemini_model();
    $has_api_key  = !empty(yourchat_ai_get_gemini_api_key());

    $products = get_posts(array(
        'post_type'      => 'ai_product',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC'
    ));
    ?>
    <div class="wrap ai-admin-wrap">
        <div class="ai-admin-header">
            <div>
                <h1>🤖 <?php _e('AI Store Products & Chatbot Knowledge', 'yourchat-ai-assistant'); ?></h1>
                <p class="description"><?php _e('Products added or edited here are immediately provided as live ground truth for Google Gemini AI in pure WordPress PHP.', 'yourchat-ai-assistant'); ?></p>
            </div>
            <div class="ai-admin-actions">
                <a href="<?php echo admin_url('admin.php?page=ai-chatbot-connect-model'); ?>" class="button button-primary button-hero" style="background:#4338ca; border-color:#3730a3;">
                    🔗 <?php _e('Connect AI Model', 'yourchat-ai-assistant'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=ai-chatbot-add-product'); ?>" class="button button-primary button-hero">
                    ➕ <?php _e('Add Product', 'yourchat-ai-assistant'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=ai-chatbot-docs'); ?>" class="button button-secondary button-hero">
                    📚 <?php _e('Integration Docs', 'yourchat-ai-assistant'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=ai-chatbot-settings'); ?>" class="button button-secondary button-hero">
                    ⚙️ <?php _e('Settings', 'yourchat-ai-assistant'); ?>
                </a>
            </div>
        </div>

        <?php if (isset($_GET['message'])): ?>
            <?php if ($_GET['message'] === 'product_added'): ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong>✅ <?php _e('Product successfully created! Gemini AI has immediately ingested its specifications.', 'yourchat-ai-assistant'); ?></strong></p>
                </div>
            <?php elseif ($_GET['message'] === 'product_updated'): ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong>✨ <?php _e('Product successfully updated! New price & specs synced to AI Chatbot.', 'yourchat-ai-assistant'); ?></strong></p>
                </div>
            <?php elseif ($_GET['message'] === 'product_deleted'): ?>
                <div class="notice notice-warning is-dismissible">
                    <p><strong>🗑️ <?php _e('Product deleted from store catalog and AI memory.', 'yourchat-ai-assistant'); ?></strong></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Pure WordPress AI Engine Status Card -->
        <div class="ai-status-card connected">
            <div class="status-indicator">
                <span class="status-dot dot-online"></span>
                <span class="status-label">
                    <strong>⚡ <?php _e('Native WordPress AI Engine Active', 'yourchat-ai-assistant'); ?></strong> 
                    (Model: <code><?php echo esc_html($gemini_model); ?></code> | <?php echo $has_api_key ? '✅ Gemini API Connected' : '⚠️ Enter API Key in Settings'; ?>)
                </span>
            </div>
            <div class="status-meta">
                <span>Theme Agnostic: <strong>100% Standalone</strong></span>
            </div>
        </div>

        <div class="ai-card">
            <h2>📦 <?php _e('Active Store Products (AI Catalog)', 'yourchat-ai-assistant'); ?> (<?php echo count($products); ?>)</h2>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th width="70"><?php _e('Image', 'yourchat-ai-assistant'); ?></th>
                        <th><?php _e('Product Name', 'yourchat-ai-assistant'); ?></th>
                        <th><?php _e('Category', 'yourchat-ai-assistant'); ?></th>
                        <th><?php _e('Price', 'yourchat-ai-assistant'); ?></th>
                        <th><?php _e('Stock Status', 'yourchat-ai-assistant'); ?></th>
                        <th><?php _e('Key Specs (AI Knowledge)', 'yourchat-ai-assistant'); ?></th>
                        <th width="190"><?php _e('Actions', 'yourchat-ai-assistant'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 30px;">
                                <p><?php _e('No products found. Add your first product to give AI product knowledge!', 'yourchat-ai-assistant'); ?></p>
                                <a href="<?php echo admin_url('admin.php?page=ai-chatbot-add-product'); ?>" class="button button-primary">
                                    ➕ <?php _e('Add First Product', 'yourchat-ai-assistant'); ?>
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $p): 
                            $price = get_post_meta($p->ID, '_ai_product_price', true);
                            $cat = get_post_meta($p->ID, '_ai_product_category', true);
                            $specs = get_post_meta($p->ID, '_ai_product_specs', true);
                            $stock = get_post_meta($p->ID, '_ai_product_stock', true) !== '0';
                            $img = get_post_meta($p->ID, '_ai_product_image', true);
                            $edit_url = admin_url('admin.php?page=ai-chatbot-add-product&edit_id=' . $p->ID);
                            $delete_url = wp_nonce_url(admin_url('admin.php?page=ai-chatbot-dashboard&action=delete_ai_product&post_id=' . $p->ID), 'ai_delete_product_' . $p->ID);
                        ?>
                            <tr>
                                <td>
                                    <?php if (!empty($img)): ?>
                                        <img src="<?php echo esc_url($img); ?>" style="width: 48px; height: 48px; object-fit: cover; border-radius: 6px;" />
                                    <?php else: ?>
                                        <div style="width:48px; height:48px; background:#f1f5f9; display:flex; align-items:center; justify-content:center; border-radius:6px; font-size:20px;">📦</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><a href="<?php echo esc_url($edit_url); ?>"><?php echo esc_html($p->post_title); ?></a></strong>
                                    <div class="row-actions">
                                        <span class="edit"><a href="<?php echo esc_url($edit_url); ?>">✏️ Edit Specs</a> | </span>
                                        <span class="view"><a href="<?php echo get_permalink($p->ID); ?>" target="_blank">View Live</a> | </span>
                                        <span class="trash"><a href="<?php echo esc_url($delete_url); ?>" onclick="return confirm('Are you sure you want to delete this product?');" style="color:#ef4444;">Delete</a></span>
                                    </div>
                                </td>
                                <td><span class="ai-badge cat"><?php echo esc_html($cat ?: 'General'); ?></span></td>
                                <td><strong style="color: #059669; font-size: 14px;"><?php echo esc_html($price ?: '$0.00'); ?></strong></td>
                                <td>
                                    <span class="ai-badge <?php echo $stock ? 'in-stock' : 'out-of-stock'; ?>">
                                        <?php echo $stock ? '✅ In Stock' : '❌ Out of Stock'; ?>
                                    </span>
                                </td>
                                <td><small style="color: #64748b;"><?php echo esc_html(wp_trim_words($specs, 10)); ?></small></td>
                                <td>
                                    <div style="display:flex; gap:6px; align-items:center;">
                                        <a href="<?php echo esc_url($edit_url); ?>" class="button button-small button-primary">
                                            ✏️ Edit
                                        </a>
                                        <button type="button" class="button button-small" onclick="testProductInChat('<?php echo esc_js($p->post_title); ?>')">
                                            💬 Test AI
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <style>
        .ai-admin-wrap { max-width: 1200px; margin-top: 20px; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .ai-admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .ai-status-card { background: #ffffff; border-left: 4px solid #10b981; padding: 15px 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .status-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 8px; }
        .dot-online { background: #10b981; }
        .ai-card { background: #ffffff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .ai-badge { display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600; }
        .ai-badge.in-stock { background: #dcfce7; color: #15803d; }
        .ai-badge.out-of-stock { background: #fee2e2; color: #b91c1c; }
        .ai-badge.cat { background: #e0e7ff; color: #4338ca; }
    </style>

    <script>
        function testProductInChat(productTitle) {
            if (window.askAIChatbot) {
                window.askAIChatbot(`What is the price, specs, and stock for "${productTitle}"?`);
            } else {
                window.open("<?php echo esc_js(home_url('/products/')); ?>", "_blank");
            }
        }
    </script>
    <?php
}

/**
 * Render Add / Edit Product Page (Admin Form)
 */
function yourchat_ai_render_add_product_page() {
    $edit_id = isset($_GET['edit_id']) ? intval($_GET['edit_id']) : 0;
    $is_edit = false;
    $post_data = null;

    $title = '';
    $desc = '';
    $price = '';
    $category = '';
    $stock = '1';
    $image = '';
    $specs = '';
    $features = '';

    if ($edit_id > 0) {
        $post_data = get_post($edit_id);
        if ($post_data && $post_data->post_type === 'ai_product') {
            $is_edit = true;
            $title = $post_data->post_title;
            $desc = $post_data->post_content;
            $price = get_post_meta($edit_id, '_ai_product_price', true);
            $category = get_post_meta($edit_id, '_ai_product_category', true);
            $stock = get_post_meta($edit_id, '_ai_product_stock', true) !== '0' ? '1' : '0';
            $image = get_post_meta($edit_id, '_ai_product_image', true);
            $specs = get_post_meta($edit_id, '_ai_product_specs', true);
            $features = get_post_meta($edit_id, '_ai_product_features', true);
        }
    }
    ?>
    <div class="wrap ai-admin-wrap">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <div>
                <h1><?php echo $is_edit ? '✏️ ' . sprintf(__('Edit Product: %s', 'yourchat-ai-assistant'), esc_html($title)) : '➕ ' . __('Add New Product to Store & AI Knowledge', 'yourchat-ai-assistant'); ?></h1>
                <p class="description"><?php _e('Changes made here immediately update the store catalog and Google Gemini AI Assistant knowledge in real-time.', 'yourchat-ai-assistant'); ?></p>
            </div>
            <a href="<?php echo admin_url('admin.php?page=ai-chatbot-dashboard'); ?>" class="button button-secondary">
                ← <?php _e('Back to Product Inventory', 'yourchat-ai-assistant'); ?>
            </a>
        </div>

        <form method="POST" action="" class="ai-form-card">
            <?php wp_nonce_field('ai_add_product_action', 'ai_add_product_nonce'); ?>

            <?php if ($is_edit): ?>
                <input type="hidden" name="edit_post_id" value="<?php echo esc_attr($edit_id); ?>" />
            <?php endif; ?>

            <div class="ai-form-row">
                <label for="prod_title"><strong><?php _e('Product Name / Title *', 'yourchat-ai-assistant'); ?></strong></label>
                <input type="text" id="prod_title" name="prod_title" value="<?php echo esc_attr($title); ?>" required class="large-text" placeholder="e.g. UltraBook Pro AI 16, SonicShield Wireless Headphones..." />
            </div>

            <div class="ai-form-grid">
                <div class="ai-form-row">
                    <label for="prod_price"><strong><?php _e('Price *', 'yourchat-ai-assistant'); ?></strong></label>
                    <input type="text" id="prod_price" name="prod_price" value="<?php echo esc_attr($price); ?>" required placeholder="e.g. $1,499.00 or $349.00" />
                    <span class="desc">The exact price the AI quotes to visitors and calculates in cart totals.</span>
                </div>

                <div class="ai-form-row">
                    <label for="prod_category"><strong><?php _e('Category', 'yourchat-ai-assistant'); ?></strong></label>
                    <input type="text" id="prod_category" name="prod_category" value="<?php echo esc_attr($category); ?>" placeholder="e.g. Laptops, Audio, Accessories" />
                </div>

                <div class="ai-form-row">
                    <label for="prod_stock"><strong><?php _e('Stock Status', 'yourchat-ai-assistant'); ?></strong></label>
                    <select id="prod_stock" name="prod_stock">
                        <option value="1" <?php selected($stock, '1'); ?>>✅ In Stock (Available for purchase)</option>
                        <option value="0" <?php selected($stock, '0'); ?>>❌ Out of Stock</option>
                    </select>
                </div>

                <div class="ai-form-row">
                    <label for="prod_image"><strong><?php _e('Product Image URL', 'yourchat-ai-assistant'); ?></strong></label>
                    <input type="url" id="prod_image" name="prod_image" value="<?php echo esc_url($image); ?>" placeholder="https://images.unsplash.com/photo-..." />
                    <span class="desc">Image shown in storefront, single product gallery & AI chat cards.</span>
                </div>
            </div>

            <div class="ai-form-row">
                <label for="prod_specs"><strong><?php _e('Technical Specifications (For AI Comparison & Queries)', 'yourchat-ai-assistant'); ?></strong></label>
                <textarea id="prod_specs" name="prod_specs" rows="3" class="large-text" placeholder="e.g. 32GB RAM | 1TB NVMe SSD | 16-inch 3.2K OLED 120Hz | Intel Core Ultra 9"><?php echo esc_textarea($specs); ?></textarea>
                <span class="desc">The AI chatbot uses this when visitors ask technical questions like "How much RAM?" or "What processor does it have?".</span>
            </div>

            <div class="ai-form-row">
                <label for="prod_features"><strong><?php _e('Key Features & Selling Points', 'yourchat-ai-assistant'); ?></strong></label>
                <textarea id="prod_features" name="prod_features" rows="3" class="large-text" placeholder="e.g. 18-hour battery life, Dual Thunderbolt 4, Studio mic with AI noise reduction, Glass trackpad"><?php echo esc_textarea($features); ?></textarea>
                <span class="desc">Key highlights the AI uses to explain why the user should buy this item.</span>
            </div>

            <div class="ai-form-row">
                <label for="prod_description"><strong><?php _e('Full Description / Overview', 'yourchat-ai-assistant'); ?></strong></label>
                <textarea id="prod_description" name="prod_description" rows="5" class="large-text" placeholder="Comprehensive product overview for storefront and assistant context..."><?php echo esc_textarea($desc); ?></textarea>
            </div>

            <div class="ai-form-submit">
                <input type="submit" name="ai_submit_product" class="button button-primary button-hero" value="<?php echo $is_edit ? '💾 ' . esc_attr__('Save & Update AI Knowledge', 'yourchat-ai-assistant') : '🚀 ' . esc_attr__('Save Product & Update AI Knowledge', 'yourchat-ai-assistant'); ?>" />
                <a href="<?php echo admin_url('admin.php?page=ai-chatbot-dashboard'); ?>" class="button button-secondary button-hero" style="margin-left: 10px;">Cancel</a>
            </div>
        </form>
    </div>

    <style>
        .ai-form-card { background: #ffffff; padding: 25px 30px; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.06); max-width: 850px; margin-top: 20px; }
        .ai-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .ai-form-row { margin-bottom: 20px; }
        .ai-form-row label { display: block; margin-bottom: 6px; font-size: 14px; color: #1e293b; }
        .ai-form-row input[type="text"], .ai-form-row input[type="url"], .ai-form-row select, .ai-form-row textarea {
            width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; box-sizing: border-box;
        }
        .ai-form-row input:focus, .ai-form-row textarea:focus {
            border-color: #6366f1; outline: none; box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.2);
        }
        .ai-form-row .desc { font-size: 12px; color: #64748b; margin-top: 4px; display: block; }
        .ai-form-submit { margin-top: 25px; padding-top: 20px; border-top: 1px solid #f1f5f9; }
    </style>
    <?php
}
