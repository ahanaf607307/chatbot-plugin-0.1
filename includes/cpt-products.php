<?php
if (!defined('ABSPATH')) exit;

/**
 * Register Custom Post Type: ai_product
 */
function yourchat_ai_register_cpt() {
    $labels = array(
        'name'                  => _x('AI Products', 'Post Type General Name', 'yourchat-ai-assistant'),
        'singular_name'         => _x('AI Product', 'Post Type Singular Name', 'yourchat-ai-assistant'),
        'menu_name'             => __('AI Products', 'yourchat-ai-assistant'),
        'all_items'             => __('All Products', 'yourchat-ai-assistant'),
        'add_new_item'          => __('Add New AI Product', 'yourchat-ai-assistant'),
        'add_new'               => __('Add New', 'yourchat-ai-assistant'),
        'new_item'              => __('New Product', 'yourchat-ai-assistant'),
        'edit_item'             => __('Edit Product', 'yourchat-ai-assistant'),
        'update_item'           => __('Update Product', 'yourchat-ai-assistant'),
        'view_item'             => __('View Product', 'yourchat-ai-assistant'),
        'search_items'          => __('Search AI Products', 'yourchat-ai-assistant'),
    );

    $args = array(
        'label'                 => __('AI Product', 'yourchat-ai-assistant'),
        'description'           => __('Products with AI Knowledge integration', 'yourchat-ai-assistant'),
        'labels'                => $labels,
        'supports'              => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'),
        'taxonomies'            => array('ai_product_cat'),
        'hierarchical'          => false,
        'public'                => true,
        'show_ui'               => true,
        'show_in_menu'          => 'ai-chatbot-dashboard',
        'show_in_nav_menus'     => true,
        'show_in_admin_bar'     => true,
        'menu_position'         => 5,
        'can_export'            => true,
        'has_archive'           => true,
        'exclude_from_search'   => false,
        'publicly_queryable'    => true,
        'capability_type'       => 'post',
        'show_in_rest'          => true,
    );

    register_post_type('ai_product', $args);

    $cat_labels = array(
        'name'              => _x('Product Categories', 'taxonomy general name', 'yourchat-ai-assistant'),
        'singular_name'     => _x('Product Category', 'taxonomy singular name', 'yourchat-ai-assistant'),
        'search_items'      => __('Search Categories', 'yourchat-ai-assistant'),
        'all_items'         => __('All Categories', 'yourchat-ai-assistant'),
        'edit_item'         => __('Edit Category', 'yourchat-ai-assistant'),
        'update_item'       => __('Update Category', 'yourchat-ai-assistant'),
        'add_new_item'      => __('Add New Category', 'yourchat-ai-assistant'),
        'new_item_name'     => __('New Category Name', 'yourchat-ai-assistant'),
        'menu_name'         => __('Categories', 'yourchat-ai-assistant'),
    );

    register_taxonomy('ai_product_cat', array('ai_product'), array(
        'hierarchical'      => true,
        'labels'            => $cat_labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'show_in_rest'      => true,
        'rewrite'           => array('slug' => 'ai-category'),
    ));
}
add_action('init', 'yourchat_ai_register_cpt', 0);

function yourchat_ai_add_meta_boxes() {
    add_meta_box(
        'ai_product_meta_box',
        __('AI Knowledge & Product Specifications', 'yourchat-ai-assistant'),
        'yourchat_ai_render_meta_box',
        'ai_product',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'yourchat_ai_add_meta_boxes');

function yourchat_ai_render_meta_box($post) {
    wp_nonce_field('ai_product_meta_save', 'ai_product_meta_nonce');

    $price     = get_post_meta($post->ID, '_ai_product_price', true);
    $category  = get_post_meta($post->ID, '_ai_product_category', true);
    $specs     = get_post_meta($post->ID, '_ai_product_specs', true);
    $features  = get_post_meta($post->ID, '_ai_product_features', true);
    $stock     = get_post_meta($post->ID, '_ai_product_stock', true);
    $image     = get_post_meta($post->ID, '_ai_product_image', true);

    if ($stock === '') $stock = '1';
    ?>
    <style>
        .ai-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .ai-meta-field { margin-bottom: 15px; }
        .ai-meta-field label { display: block; font-weight: 600; margin-bottom: 5px; color: #1e293b; }
        .ai-meta-field input[type="text"], .ai-meta-field textarea, .ai-meta-field select {
            width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5e1;
        }
        .ai-meta-desc { font-size: 12px; color: #64748b; margin-top: 4px; }
    </style>

    <div class="ai-meta-grid">
        <div class="ai-meta-field">
            <label for="ai_product_price"><?php _e('Price (e.g. $1,299.00 or ৳45,000)', 'yourchat-ai-assistant'); ?></label>
            <input type="text" id="ai_product_price" name="ai_product_price" value="<?php echo esc_attr($price); ?>" placeholder="$999.00" />
            <span class="ai-meta-desc">The exact price the AI chatbot will quote to customers.</span>
        </div>

        <div class="ai-meta-field">
            <label for="ai_product_stock"><?php _e('Stock Status', 'yourchat-ai-assistant'); ?></label>
            <select id="ai_product_stock" name="ai_product_stock">
                <option value="1" <?php selected($stock, '1'); ?>>✅ In Stock</option>
                <option value="0" <?php selected($stock, '0'); ?>>❌ Out of Stock</option>
            </select>
        </div>
    </div>

    <div class="ai-meta-field">
        <label for="ai_product_category"><?php _e('Primary Category / Subcategory', 'yourchat-ai-assistant'); ?></label>
        <input type="text" id="ai_product_category" name="ai_product_category" value="<?php echo esc_attr($category); ?>" placeholder="e.g. Laptops, Audio, Smart Home" />
    </div>

    <div class="ai-meta-field">
        <label for="ai_product_image"><?php _e('Product Image URL', 'yourchat-ai-assistant'); ?></label>
        <input type="text" id="ai_product_image" name="ai_product_image" value="<?php echo esc_attr($image); ?>" placeholder="https://example.com/image.jpg" />
        <span class="ai-meta-desc">Used when AI previews product cards inside chat bubbles.</span>
    </div>

    <div class="ai-meta-field">
        <label for="ai_product_specs"><?php _e('Technical Specifications (For AI Comparison)', 'yourchat-ai-assistant'); ?></label>
        <textarea id="ai_product_specs" name="ai_product_specs" rows="3" placeholder="32GB RAM | 1TB NVMe SSD | Intel Core Ultra 9 | 16-inch 3.2K OLED 120Hz"><?php echo esc_textarea($specs); ?></textarea>
        <span class="ai-meta-desc">The AI reads these specs when users ask technical comparison questions.</span>
    </div>

    <div class="ai-meta-field">
        <label for="ai_product_features"><?php _e('Key Features & Benefits', 'yourchat-ai-assistant'); ?></label>
        <textarea id="ai_product_features" name="ai_product_features" rows="3" placeholder="18-hour battery life, Dual thunderbolt 4 ports, Studio microphones, AI noise cancellation"><?php echo esc_textarea($features); ?></textarea>
        <span class="ai-meta-desc">Key highlights the AI will use to pitch and sell this product.</span>
    </div>
    <?php
}

function yourchat_ai_save_meta_box($post_id) {
    if (!isset($_POST['ai_product_meta_nonce']) || !wp_verify_nonce($_POST['ai_product_meta_nonce'], 'ai_product_meta_save')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;

    $fields = array(
        '_ai_product_price'    => 'ai_product_price',
        '_ai_product_category' => 'ai_product_category',
        '_ai_product_specs'    => 'ai_product_specs',
        '_ai_product_features' => 'ai_product_features',
        '_ai_product_stock'    => 'ai_product_stock',
        '_ai_product_image'    => 'ai_product_image'
    );

    foreach ($fields as $meta_key => $post_key) {
        if (isset($_POST[$post_key])) {
            update_post_meta($post_id, $meta_key, sanitize_text_field($_POST[$post_key]));
        }
    }

    yourchat_ai_sync_single_product_to_backend($post_id);
}
add_action('save_post_ai_product', 'yourchat_ai_save_meta_box');

function yourchat_ai_sync_single_product_to_backend($post_id) {
    $backend_url = get_option('ai_chatbot_backend_url', 'http://localhost:5005');
    if (empty($backend_url)) return;

    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish') return;

    $product_data = array(
        'wpId'        => $post_id,
        'title'       => $post->post_title,
        'description' => $post->post_content,
        'price'       => get_post_meta($post_id, '_ai_product_price', true) ?: '$0.00',
        'category'    => get_post_meta($post_id, '_ai_product_category', true) ?: 'General',
        'specs'       => get_post_meta($post_id, '_ai_product_specs', true) ?: '',
        'features'    => get_post_meta($post_id, '_ai_product_features', true) ?: '',
        'imageUrl'    => get_post_meta($post_id, '_ai_product_image', true) ?: '',
        'inStock'     => get_post_meta($post_id, '_ai_product_stock', true) !== '0'
    );

    wp_remote_post(trailingslashit($backend_url) . 'api/products', array(
        'method'      => 'POST',
        'headers'     => array('Content-Type' => 'application/json'),
        'body'        => wp_json_encode($product_data),
        'timeout'     => 5,
        'blocking'    => false
    ));
}

function yourchat_ai_seed_sample_products() {
    $existing = get_posts(array('post_type' => 'ai_product', 'posts_per_page' => 1));
    if (!empty($existing)) return;

    $samples = array(
        array(
            'title'       => 'UltraBook Pro AI 16',
            'content'     => 'Designed for creators and developers, the UltraBook Pro AI features high-speed neural acceleration, vibrant 120Hz display, and aluminum unibody.',
            'price'       => '$1,499.00',
            'category'    => 'Laptops',
            'specs'       => '32GB RAM | 1TB NVMe SSD | Intel Core Ultra 9 / M3 Pro | 16-inch 3.2K OLED 120Hz',
            'features'    => '18-hour battery life, Dual Thunderbolt 4, Studio mic with AI noise reduction, Glass trackpad',
            'image'       => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=600&auto=format&fit=crop&q=80',
            'stock'       => '1'
        ),
        array(
            'title'       => 'AirPulse Noise-Cancelling Headphones Max',
            'content'     => 'Experience pure acoustic fidelity with AirPulse Max. Featuring custom high-excursion drivers and intelligent hybrid active noise cancellation.',
            'price'       => '$349.00',
            'category'    => 'Audio',
            'specs'       => '40mm Custom Drivers | Bluetooth 5.4 | Dual ANC Chips | USB-C Fast Charging',
            'features'    => '45-hour battery life, Multipoint bluetooth pairing, Spatial Audio with dynamic head tracking, Memory foam earcups',
            'image'       => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=600&auto=format&fit=crop&q=80',
            'stock'       => '1'
        ),
        array(
            'title'       => 'CyberVision 4K Smart Webcam',
            'content'     => 'Upgrade your video calls and streams with 4K clarity, HDR lighting correction, and dual beamforming noise-cancelling microphones.',
            'price'       => '$129.00',
            'category'    => 'Accessories',
            'specs'       => '4K UHD @ 60FPS | Sony STARVIS Sensor | HDR Support | 90° Wide Angle FOV',
            'features'    => 'AI Auto-framing & Eye Contact correction, Magnetic privacy cover, Plug & Play USB-C',
            'image'       => 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=600&auto=format&fit=crop&q=80',
            'stock'       => '1'
        )
    );

    foreach ($samples as $item) {
        $post_id = wp_insert_post(array(
            'post_title'   => $item['title'],
            'post_content' => $item['content'],
            'post_status'  => 'publish',
            'post_type'    => 'ai_product'
        ));

        if ($post_id && !is_wp_error($post_id)) {
            update_post_meta($post_id, '_ai_product_price', $item['price']);
            update_post_meta($post_id, '_ai_product_category', $item['category']);
            update_post_meta($post_id, '_ai_product_specs', $item['specs']);
            update_post_meta($post_id, '_ai_product_features', $item['features']);
            update_post_meta($post_id, '_ai_product_stock', $item['stock']);
            update_post_meta($post_id, '_ai_product_image', $item['image']);
        }
    }
}
