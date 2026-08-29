<?php
/**
 * WooCommerce Integration Module for YourChat AI Assistant
 * Provides seamless RAG Product Knowledge sync, 1-Click AJAX Cart additions,
 * Order Status inquiries, and hybrid catalog management.
 */

if (!defined('ABSPATH')) exit;

/**
 * Check if WooCommerce is installed and active
 */
function yourchat_ai_is_wc_active() {
    return class_exists('WooCommerce') && function_exists('WC');
}

/**
 * Get configured product data source setting
 * Options: 'auto' | 'woocommerce' | 'ai_product' | 'both'
 */
function yourchat_ai_get_product_source_setting() {
    return get_option('ai_chatbot_product_source', 'auto');
}

/**
 * Extract live WooCommerce products formatted for AI Knowledge & Chatbot Cards
 */
function yourchat_ai_get_wc_products($limit = -1, $category = '') {
    if (!yourchat_ai_is_wc_active()) {
        return array();
    }

    $args = array(
        'status'  => 'publish',
        'limit'   => $limit,
        'orderby' => 'date',
        'order'   => 'DESC'
    );

    if (!empty($category)) {
        $args['category'] = array(sanitize_text_field($category));
    }

    $wc_products = wc_get_products($args);
    $products = array();

    $currency_symbol = html_entity_decode(get_woocommerce_currency_symbol());
    $currency_code   = get_woocommerce_currency();

    foreach ($wc_products as $p) {
        if (!is_a($p, 'WC_Product')) continue;

        $id = $p->get_id();

        // Format price
        $price_html = $p->get_price_html();
        $formatted_price = !empty($price_html) ? html_entity_decode(strip_tags($price_html)) : ($currency_symbol . $p->get_price());

        // Extract categories
        $cats = wp_get_post_terms($id, 'product_cat', array('fields' => 'names'));
        $cat_string = !empty($cats) && !is_wp_error($cats) ? implode(', ', $cats) : 'General';

        // Extract technical specifications from attributes
        $specs_arr = array();
        $attributes = $p->get_attributes();
        if (!empty($attributes)) {
            foreach ($attributes as $attr_name => $attr) {
                if (is_a($attr, 'WC_Product_Attribute')) {
                    $label = wc_attribute_label($attr->get_name());
                    if ($attr->is_taxonomy()) {
                        $terms = wc_get_product_terms($id, $attr->get_name(), array('fields' => 'names'));
                        if (!empty($terms) && !is_wp_error($terms)) {
                            $specs_arr[] = $label . ': ' . implode(', ', $terms);
                        }
                    } else {
                        $values = $attr->get_options();
                        if (!empty($values)) {
                            $specs_arr[] = $label . ': ' . implode(', ', $values);
                        }
                    }
                }
            }
        }

        if ($p->get_sku()) {
            $specs_arr[] = 'SKU: ' . $p->get_sku();
        }
        if ($p->has_weight()) {
            $specs_arr[] = 'Weight: ' . $p->get_weight() . ' ' . get_option('woocommerce_weight_unit');
        }
        if ($p->has_dimensions()) {
            $specs_arr[] = 'Dimensions: ' . $p->get_dimensions(false);
        }

        $specs_text = implode(' | ', $specs_arr);

        // Product image
        $image_id  = $p->get_image_id();
        $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'large') : (function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src('large') : '');

        // Short description or excerpt
        $short_desc = $p->get_short_description();
        $full_desc  = $p->get_description();
        $desc = !empty($short_desc) ? wp_strip_all_tags($short_desc) : wp_strip_all_tags($full_desc);

        $stock_status = $p->get_stock_status();
        $is_in_stock  = $p->is_in_stock();
        $stock_qty    = $p->get_stock_quantity();

        $products[] = array(
            'wpId'          => $id,
            'id'            => $id,
            'title'         => $p->get_name(),
            'description'   => $desc,
            'price'         => $formatted_price,
            'rawPrice'      => (float) $p->get_price(),
            'regularPrice'  => $p->get_regular_price(),
            'salePrice'     => $p->get_sale_price(),
            'onSale'        => $p->is_on_sale(),
            'currency'      => $currency_code,
            'currencySymbol'=> $currency_symbol,
            'category'      => $cat_string,
            'specs'         => $specs_text,
            'features'      => !empty($short_desc) ? wp_strip_all_tags($short_desc) : '',
            'imageUrl'      => $image_url,
            'image'         => $image_url,
            'inStock'       => $is_in_stock,
            'stockStatus'   => $stock_status,
            'stockQuantity' => $stock_qty !== null ? $stock_qty : ($is_in_stock ? 'In Stock' : '0'),
            'rating'        => $p->get_average_rating() ?: '5.0',
            'reviewsCount'  => $p->get_review_count() ?: 0,
            'permalink'     => $p->get_permalink(),
            'type'          => $p->get_type(),
            'addToCartUrl'  => $p->add_to_cart_url(),
            'source'        => 'woocommerce'
        );
    }

    return $products;
}

/**
 * Extract Standalone AI Products (CPT: ai_product)
 */
function yourchat_ai_get_standalone_ai_products($limit = -1) {
    $posts = get_posts(array(
        'post_type'      => 'ai_product',
        'posts_per_page' => $limit,
        'post_status'    => 'publish',
        'orderby'        => 'date',
        'order'          => 'DESC'
    ));

    $products = array();
    foreach ($posts as $post) {
        $img = get_post_meta($post->ID, '_ai_product_image', true);
        if (empty($img) && has_post_thumbnail($post->ID)) {
            $img = get_the_post_thumbnail_url($post->ID, 'large');
        }

        $price = get_post_meta($post->ID, '_ai_product_price', true) ?: '$0.00';

        $products[] = array(
            'wpId'          => $post->ID,
            'id'            => $post->ID,
            'title'         => $post->post_title,
            'description'   => wp_strip_all_tags($post->post_content),
            'price'         => $price,
            'rawPrice'      => (float) preg_replace('/[^0-9.]/', '', $price),
            'category'      => get_post_meta($post->ID, '_ai_product_category', true) ?: 'General',
            'specs'         => get_post_meta($post->ID, '_ai_product_specs', true) ?: '',
            'features'      => get_post_meta($post->ID, '_ai_product_features', true) ?: '',
            'imageUrl'      => $img ?: '',
            'image'         => $img ?: '',
            'inStock'       => get_post_meta($post->ID, '_ai_product_stock', true) !== '0',
            'stockStatus'   => get_post_meta($post->ID, '_ai_product_stock', true) !== '0' ? 'instock' : 'outofstock',
            'rating'        => get_post_meta($post->ID, '_ai_product_rating', true) ?: '5.0',
            'reviewsCount'  => get_post_meta($post->ID, '_ai_product_reviews_count', true) ?: 0,
            'permalink'     => get_permalink($post->ID),
            'source'        => 'ai_product'
        );
    }

    return $products;
}

/**
 * Unified Catalog Retriever supporting Auto, WooCommerce, AI Products, or Both
 */
function yourchat_ai_get_unified_catalog($limit = -1) {
    $source = yourchat_ai_get_product_source_setting();
    $wc_active = yourchat_ai_is_wc_active();

    if ($source === 'woocommerce') {
        return yourchat_ai_get_wc_products($limit);
    } elseif ($source === 'ai_product') {
        return yourchat_ai_get_standalone_ai_products($limit);
    } elseif ($source === 'both') {
        $wc_prods = yourchat_ai_get_wc_products($limit);
        $ai_prods = yourchat_ai_get_standalone_ai_products($limit);
        return array_merge($wc_prods, $ai_prods);
    } else {
        // 'auto': If WooCommerce is active and has products, use WooCommerce. Otherwise fallback to AI Products.
        if ($wc_active) {
            $wc_prods = yourchat_ai_get_wc_products($limit);
            if (!empty($wc_prods)) {
                return $wc_prods;
            }
        }
        return yourchat_ai_get_standalone_ai_products($limit);
    }
}

/**
 * AJAX Handler for 1-Click WooCommerce Add to Cart from AI Chat Widget
 */
function yourchat_ai_ajax_wc_add_to_cart() {
    if (!yourchat_ai_is_wc_active()) {
        wp_send_json_error(array('message' => 'WooCommerce is not active.'));
    }

    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    $quantity   = isset($_POST['quantity']) ? wc_stock_amount($_POST['quantity']) : 1;

    if (!$product_id) {
        wp_send_json_error(array('message' => 'Invalid product ID.'));
    }

    $product = wc_get_product($product_id);
    if (!$product) {
        wp_send_json_error(array('message' => 'Product not found.'));
    }

    // Handle variable products if needed (default to parent or direct add if simple)
    $variation_id = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;
    $variations   = isset($_POST['variations']) && is_array($_POST['variations']) ? $_POST['variations'] : array();

    $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variations);

    if ($passed_validation) {
        $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variations);

        if ($cart_item_key) {
            do_action('woocommerce_ajax_added_to_cart', $product_id);

            // Get refreshed mini-cart fragments and cart counts
            $data = array(
                'success'      => true,
                'cart_item_key'=> $cart_item_key,
                'product_title'=> $product->get_name(),
                'cart_url'     => wc_get_cart_url(),
                'checkout_url' => wc_get_checkout_url(),
                'cart_count'   => WC()->cart->get_cart_contents_count(),
                'cart_total'   => WC()->cart->get_cart_total(),
                'message'      => sprintf(__('Added "%s" to your cart!', 'yourchat-ai-assistant'), $product->get_name())
            );

            // Return fragments if WC_AJAX available
            if (class_exists('WC_AJAX')) {
                ob_start();
                woocommerce_mini_cart();
                $mini_cart = ob_get_clean();

                $data['fragments'] = apply_filters('woocommerce_add_to_cart_fragments', array(
                    'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini_cart . '</div>'
                ));
                $data['cart_hash'] = WC()->cart->get_cart_hash();
            }

            wp_send_json_success($data);
        }
    }

    wp_send_json_error(array(
        'message' => __('Unable to add this item to cart. It may be out of stock or requires option selection.', 'yourchat-ai-assistant'),
        'product_url' => $product->get_permalink()
    ));
}
add_action('wp_ajax_yourchat_ai_wc_add_to_cart', 'yourchat_ai_ajax_wc_add_to_cart');
add_action('wp_ajax_nopriv_yourchat_ai_wc_add_to_cart', 'yourchat_ai_ajax_wc_add_to_cart');

/**
 * Lookup WooCommerce Order Status for AI Customer Support Inquiry
 */
function yourchat_ai_get_wc_order_status($order_id_or_number) {
    if (!yourchat_ai_is_wc_active()) {
        return null;
    }

    if (get_option('ai_chatbot_enable_wc_orders', '1') !== '1') {
        return null;
    }

    $clean_id = absint(preg_replace('/[^0-9]/', '', $order_id_or_number));
    if (!$clean_id) {
        return null;
    }

    $order = wc_get_order($clean_id);
    if (!$order || !is_a($order, 'WC_Order')) {
        return null;
    }

    $status = wc_get_order_status_name($order->get_status());
    $date_created = $order->get_date_created() ? $order->get_date_created()->date_i18n(get_option('date_format')) : 'N/A';
    $total = $order->get_formatted_order_total();
    $items = array();

    foreach ($order->get_items() as $item_id => $item) {
        $items[] = $item->get_name() . ' (Qty: ' . $item->get_quantity() . ')';
    }

    return array(
        'order_id'       => $order->get_id(),
        'order_number'   => $order->get_order_number(),
        'status'         => $status,
        'status_slug'    => $order->get_status(),
        'date'           => $date_created,
        'total'          => strip_tags($total),
        'item_count'     => $order->get_item_count(),
        'items'          => $items,
        'payment_method' => $order->get_payment_method_title(),
        'shipping_method'=> $order->get_shipping_method() ?: 'Standard Shipping',
        'is_paid'        => $order->is_paid(),
        'customer_name'  => $order->get_billing_first_name() ? $order->get_billing_first_name() : 'Customer'
    );
}
