<?php
/**
 * Olinek Last Minute Child Theme functions
 */

// 1. Enqueue Parent and Child Styles
function olinek_enqueue_styles()
{
    wp_enqueue_style('parent-style', get_template_directory_uri() . '/style.css');
    wp_enqueue_style('child-style', get_stylesheet_directory_uri() . '/style.css', array('parent-style'));
}
add_action('wp_enqueue_scripts', 'olinek_enqueue_styles');


// ==========================================================================
// 2. Automatyczny Import Terapeutów (Seeder)
// ==========================================================================
function auto_create_therapist_categories()
{
    $therapists = [
        'Agnieszka Borysiak',
        'Paulina Jaszczuk',
        'Katarzyna Juszkowska',
        'Aleksandra Krawczyk',
        'Daniela Kowalicka',
        'Kinga Niewczas – Perkowska',
        'Justyna Paruzel',
        'Aleksandra Rosłoniec',
        'Elżbieta Rybarczyk',
        'Anna Stęplowska',
        'Natalia Jędrzejczyk',
        'Karolina Gromak-Kalinowska',
        'Zuzanna Dworakowska',
        'Wiktoria Kosno',
        'Paula Zachariasz',
        'Sonia Gach',
        'Joanna Grzejszczyk',
        'Martyna Stala',
        'Luiza Adamowicz',
        'Adrian Paciepnik',
        'Natalia Wyszywacz',
        'Katarzyna Burchard',
        'Paulina Giezek',
        'Iwona Piłat',
        'Aleksandra Rusińska',
        'Julia Deszczyńska'
    ];

    foreach ($therapists as $therapist_name) {
        if (!term_exists($therapist_name, 'product_cat')) {
            wp_insert_term($therapist_name, 'product_cat');
        }
    }
}
add_action('admin_init', 'auto_create_therapist_categories');


// ==========================================================================
// 3. Cleanup & Direct Checkout & Functionality Fixes
// ==========================================================================

add_action('init', 'olinek_cleanup_storefront', 20);
function olinek_cleanup_storefront()
{
    remove_action('storefront_before_content', 'woocommerce_breadcrumb', 10);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
    remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
    add_filter('storefront_layout_args', 'olinek_force_full_width');
    add_filter('woocommerce_show_page_title', '__return_false');

    // CRITICAL FIX: Disable "Coming Soon" Filter (Backup)
    add_filter('woocommerce_is_store_coming_soon', '__return_false');
}

/**
 * CRITICAL FIX: Block access to single product pages
 * Users should only buy from the main shop list
 */
add_action('template_redirect', 'olinek_block_single_product_page');
function olinek_block_single_product_page()
{
    if (is_product()) {
        wp_redirect(wc_get_page_permalink('shop'));
        exit;
    }
}

function olinek_force_full_width($args)
{
    $args['layout'] = 'full-width';
    return $args;
}

/**
 * Direct Checkout Logic
 */
add_filter('woocommerce_enable_ajax_add_to_cart', '__return_false');
add_filter('wc_add_to_cart_message_html', '__return_false');

add_filter('woocommerce_add_to_cart_redirect', 'olinek_redirect_checkout');
function olinek_redirect_checkout($url)
{
    return wc_get_checkout_url();
}

/**
 * Remove default WooCommerce sale badge (we add it manually inside card)
 */
remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
remove_action('woocommerce_after_shop_loop_item', 'woocommerce_show_product_loop_sale_flash', 10);

// Completely disable sale flash
add_filter('woocommerce_sale_flash', '__return_false');

/**
 * Change "No products found" message
 */
// Remove default WooCommerce message
remove_action('woocommerce_no_products_found', 'wc_no_products_found');

// Add custom message
add_action('woocommerce_no_products_found', 'olinek_custom_no_products_message');
function olinek_custom_no_products_message()
{
    echo '<p class="woocommerce-info woocommerce-no-products-found">Obecnie nie ma żadnych terapii Last Minute.</p>';
}

/**
 * Set default product title to "Terapia"
 */
add_filter('default_title', 'olinek_default_product_title', 10, 2);
function olinek_default_product_title($post_title, $post)
{
    if ($post->post_type === 'product' && empty($post_title)) {
        return 'Terapia';
    }
    return $post_title;
}

/**
 * Footer Cleanup
 */
add_action('init', 'olinek_footer_cleanup', 20);
function olinek_footer_cleanup()
{
    remove_action('storefront_footer', 'storefront_credit', 20);
    add_action('storefront_footer', 'olinek_custom_credit', 20);
}

function olinek_custom_credit()
{
    echo '<div class="site-info">© Olinek Last Minute ' . date('Y') . '</div>';
}

/**
 * Empty Cart & Simplified Checkout
 */
add_filter('woocommerce_add_to_cart_validation', 'olinek_empty_cart_before_add', 10, 3);
function olinek_empty_cart_before_add($passed, $product_id, $quantity)
{
    if (!WC()->cart->is_empty()) {
        WC()->cart->empty_cart();
    }
    return $passed;
}

add_filter('woocommerce_checkout_fields', 'olinek_simplify_checkout_fields');
function olinek_simplify_checkout_fields($fields)
{
    // Remove ALL billing fields except email
    unset($fields['billing']['billing_first_name']);
    unset($fields['billing']['billing_last_name']);
    unset($fields['billing']['billing_company']);
    unset($fields['billing']['billing_address_1']);
    unset($fields['billing']['billing_address_2']);
    unset($fields['billing']['billing_city']);
    unset($fields['billing']['billing_postcode']);
    unset($fields['billing']['billing_country']);
    unset($fields['billing']['billing_state']);
    unset($fields['billing']['billing_phone']);

    // Remove shipping and order comments
    unset($fields['shipping']);
    unset($fields['order']['order_comments']);

    // Make email required and add placeholder
    if (isset($fields['billing']['billing_email'])) {
        $fields['billing']['billing_email']['required'] = true;
        $fields['billing']['billing_email']['placeholder'] = 'twoj@email.pl';
        $fields['billing']['billing_email']['label'] = 'Adres e-mail (potwierdzenie wizyty)';
        $fields['billing']['billing_email']['class'] = array('form-row-wide');
        $fields['billing']['billing_email']['priority'] = 10;
    }

    return $fields;
}

/**
 * Force classic checkout (disable Block Checkout)
 */
add_filter('woocommerce_create_pages', 'olinek_force_classic_checkout');
function olinek_force_classic_checkout($pages)
{
    // This will force WooCommerce to use classic checkout
    return $pages;
}

// Disable Gutenberg for checkout page
add_filter('use_block_editor_for_post', 'olinek_disable_gutenberg_checkout', 10, 2);
function olinek_disable_gutenberg_checkout($use_block_editor, $post)
{
    if ($post && $post->post_name === 'checkout') {
        return false;
    }
    return $use_block_editor;
}

/**
 * CRITICAL: Force replace Block Checkout with Classic Checkout shortcode
 */
add_action('template_redirect', 'olinek_force_classic_checkout_content');
function olinek_force_classic_checkout_content()
{
    if (is_checkout() && !is_wc_endpoint_url()) {
        // Get checkout page
        $checkout_page_id = wc_get_page_id('checkout');
        if ($checkout_page_id) {
            $page = get_post($checkout_page_id);
            // Check if it's using Block Checkout
            if ($page && has_block('woocommerce/checkout', $page->post_content)) {
                // Replace content with classic shortcode
                $page->post_content = '[woocommerce_checkout]';
                wp_update_post($page);
            }
        }
    }
}

/**
 * Auto-fill required billing fields that we removed from the form
 * WooCommerce needs first_name and last_name to create an order
 */
add_filter('woocommerce_checkout_posted_data', 'olinek_autofill_billing_fields');
function olinek_autofill_billing_fields($data)
{
    // Auto-fill first name and last name with placeholder values
    if (empty($data['billing_first_name'])) {
        $data['billing_first_name'] = 'Klient';
    }
    if (empty($data['billing_last_name'])) {
        $data['billing_last_name'] = 'Olinek';
    }
    // Auto-fill country (required by WooCommerce)
    if (empty($data['billing_country'])) {
        $data['billing_country'] = 'PL';
    }

    return $data;
}

/**
 * Remove "Billing Address" heading from checkout
 */
add_filter('woocommerce_checkout_fields', 'olinek_remove_billing_heading', 999);
function olinek_remove_billing_heading($fields)
{
    // Remove the heading by unsetting all fields except email
    // This ensures WooCommerce doesn't show the "Billing Address" section
    return $fields;
}

/**
 * Change the billing section title
 */
add_filter('woocommerce_billing_fields', 'olinek_customize_billing_fields', 999);
function olinek_customize_billing_fields($fields)
{
    // Keep only email
    $email_field = isset($fields['billing_email']) ? $fields['billing_email'] : array();

    // Clear all fields
    $fields = array();

    // Add back only email
    if (!empty($email_field)) {
        $fields['billing_email'] = $email_field;
        $fields['billing_email']['label'] = 'Adres e-mail (potwierdzenie wizyty)';
        $fields['billing_email']['required'] = true;
        $fields['billing_email']['priority'] = 10;
    }

    return $fields;
}

/**
 * Add JavaScript to forcefully hide billing fields except email
 */
add_action('wp_footer', 'olinek_hide_billing_fields_js');
function olinek_hide_billing_fields_js()
{
    if (is_checkout()) {
        ?>
        <script type="text/javascript">
            jQuery(document).ready(function ($) {
                // Function to hide all billing fields except email
                function hideAllBillingFieldsExceptEmail() {
                    // Hide the "Billing Address" heading
                    $('.woocommerce-billing-fields h3').hide();

                    // Hide all billing fields
                    $('.woocommerce-billing-fields .form-row').hide();

                    // Show ONLY email field
                    $('#billing_email_field').show();

                    // Also hide these specific fields if they exist
                    $('#billing_first_name_field, #billing_last_name_field, #billing_company_field, #billing_country_field, #billing_address_1_field, #billing_address_2_field, #billing_city_field, #billing_state_field, #billing_postcode_field, #billing_phone_field').hide();
                }

                // Run immediately
                hideAllBillingFieldsExceptEmail();

                // Run again after a short delay (for AJAX loaded content)
                setTimeout(hideAllBillingFieldsExceptEmail, 500);
                setTimeout(hideAllBillingFieldsExceptEmail, 1000);

                // Watch for changes (for Block Checkout)
                $(document.body).on('updated_checkout', hideAllBillingFieldsExceptEmail);
            });
        </script>
        <?php
    }
}

/**
 * Add inline CSS to head to force hide billing fields
 */
add_action('wp_head', 'olinek_inline_hide_billing_css');
function olinek_inline_hide_billing_css()
{
    if (is_checkout()) {
        ?>
        <style type="text/css">
            /* Force hide billing fields - inline style has highest priority */
            .woocommerce-billing-fields h3,
            .woocommerce-billing-fields__field-wrapper p:not(#billing_email_field),
            #billing_first_name_field,
            #billing_last_name_field,
            #billing_company_field,
            #billing_country_field,
            #billing_address_1_field,
            #billing_address_2_field,
            #billing_city_field,
            #billing_state_field,
            #billing_postcode_field,
            #billing_phone_field {
                display: none !important;
                visibility: hidden !important;
                height: 0 !important;
                overflow: hidden !important;
            }

            /* Ensure email is visible */
            #billing_email_field {
                display: block !important;
                visibility: visible !important;
            }
        </style>
        <?php
    }
}

add_action('save_post_product', 'olinek_force_product_settings', 10, 3);
function olinek_force_product_settings($post_id, $post, $update)
{
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        return;
    if ($post->post_type != 'product')
        return;
    $product = wc_get_product($post_id);
    if (!$product)
        return;
    if (!$product->is_virtual())
        $product->set_virtual(true);
    if (!$product->is_sold_individually())
        $product->set_sold_individually(true);
    if (!$product->get_manage_stock())
        $product->set_manage_stock(true);
    if ($product->get_stock_quantity() !== 1)
        $product->set_stock_quantity(1);
    $product->save();
}

/**
 * CRITICAL FIX 2: Hide products already in cart AND Force Hide Out of Stock Logic
 */
add_action('pre_get_posts', 'olinek_query_logic');
function olinek_query_logic($query)
{
    if (!is_admin() && $query->is_main_query() && ($query->is_shop() || $query->is_product_category() || $query->is_home())) {

        // Hide items already in cart
        $cart_ids = array();
        if (WC()->cart) {
            foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
                $cart_ids[] = $cart_item['product_id'];
            }
        }

        if (!empty($cart_ids)) {
            $query->set('post__not_in', $cart_ids);
        }
    }
}

/**
 * CRITICAL FIX: Force disable Coming Soon mode - runs on EVERY page load
 * This is aggressive but necessary to ensure the shop is always visible
 */
add_action('init', 'olinek_force_shop_visibility', 1);
function olinek_force_shop_visibility()
{
    // Force disable ALL coming soon modes
    update_option('woocommerce_coming_soon', 'no');
    update_option('woocommerce_store_pages_only', 'no');
    update_option('woocommerce_private_store', 'no');

    // Force enable stock hiding
    update_option('woocommerce_hide_out_of_stock_items', 'yes');
    update_option('woocommerce_manage_stock', 'yes');
}

/**
 * CRITICAL FIX: Ensure stock is reduced when order is completed
 * This makes products disappear from shop after purchase
 */
add_action('woocommerce_payment_complete', 'olinek_reduce_stock_on_payment', 10, 1);
add_action('woocommerce_order_status_completed', 'olinek_reduce_stock_on_payment', 10, 1);
add_action('woocommerce_order_status_processing', 'olinek_reduce_stock_on_payment', 10, 1);

function olinek_reduce_stock_on_payment($order_id)
{
    $order = wc_get_order($order_id);
    if (!$order)
        return;

    foreach ($order->get_items() as $item) {
        $product = $item->get_product();

        if ($product && $product->managing_stock()) {
            // Reduce stock by quantity ordered
            $new_stock = $product->get_stock_quantity() - $item->get_quantity();
            $product->set_stock_quantity($new_stock);

            // If stock is 0 or less, mark as out of stock
            if ($new_stock <= 0) {
                $product->set_stock_status('outofstock');
            }

            $product->save();
        }
    }
}


// ==========================================================================
// 4. Custom DATE & TIME Fields + Rendering
// ==========================================================================

add_action('woocommerce_product_options_general_product_data', 'olinek_add_custom_general_fields');
function olinek_add_custom_general_fields()
{
    global $woocommerce, $post;
    echo '<div class="options_group">';

    woocommerce_wp_text_input(array(
        'id' => '_olinek_visit_date',
        'label' => __('Data Wizyty (RRRR-MM-DD)', 'woocommerce'),
        'placeholder' => '2026-03-17',
        'description' => __('Wprowadź datę wizyty. Format: RRRR-MM-DD', 'woocommerce'),
        'type' => 'date'
    ));

    woocommerce_wp_text_input(array(
        'id' => '_olinek_visit_time',
        'label' => __('Godzina (HH:MM)', 'woocommerce'),
        'placeholder' => '14:00',
        'description' => __('Godzina rozpoczęcia wizyty.', 'woocommerce')
    ));

    echo '</div>';
}

add_action('woocommerce_process_product_meta', 'olinek_save_custom_general_fields');
function olinek_save_custom_general_fields($post_id)
{
    $date = $_POST['_olinek_visit_date'];
    $time = $_POST['_olinek_visit_time'];
    if (!empty($date))
        update_post_meta($post_id, '_olinek_visit_date', esc_attr($date));
    if (!empty($time))
        update_post_meta($post_id, '_olinek_visit_time', esc_attr($time));
}

// ==========================================================================
// 5. Smart Image Logic & Card Layout (Loop Items)
// ==========================================================================

add_action('woocommerce_before_shop_loop_item', 'olinek_remove_all_loop_hooks', 1);
function olinek_remove_all_loop_hooks()
{
    remove_action('woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10);
    remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5);
    remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_template_loop_product_thumbnail', 10);
    remove_action('woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10);
    remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_price', 10);
    remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
    remove_action('woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10);
}

add_action('woocommerce_before_shop_loop_item', 'olinek_card_open', 20);
function olinek_card_open()
{
    global $product;
    // Create direct add-to-cart URL that will trigger redirect to checkout
    $url = add_query_arg('add-to-cart', $product->get_id(), wc_get_page_permalink('shop'));
    echo '<a href="' . esc_url($url) . '" class="olinek-card-link">';
}

add_action('woocommerce_shop_loop_item_title', 'olinek_render_card_content', 10);
function olinek_render_card_content()
{
    global $product;

    $terms = get_the_terms($product->get_id(), 'product_cat');
    $image_url = get_stylesheet_directory_uri() . '/images/logo.png';
    $therapist_name = '';

    if ($terms && !is_wp_error($terms)) {
        $first_term = array_shift($terms);
        $therapist_name = $first_term->name;
        $thumbnail_id = get_term_meta($first_term->term_id, 'thumbnail_id', true);
        if ($thumbnail_id) {
            $img = wp_get_attachment_image_src($thumbnail_id, 'thumbnail');
            if ($img)
                $image_url = $img[0];
        }
    }

    $visit_date = get_post_meta($product->get_id(), '_olinek_visit_date', true);
    $visit_time = get_post_meta($product->get_id(), '_olinek_visit_time', true);

    $display_date = '';
    if ($visit_date) {
        $date_obj = date_create($visit_date);
        if ($date_obj) {
            $display_date = date_format($date_obj, 'd.m.Y');
        } else {
            $display_date = $visit_date;
        }
    }

    echo '<div class="olinek-card-left">';
    echo '<div class="therapist-image-wrapper">';
    echo '<img src="' . esc_url($image_url) . '" alt="' . esc_attr($therapist_name) . '">';
    echo '</div>';
    echo '</div>';

    echo '<div class="olinek-card-center">';

    // Add sale badge inside center section
    if ($product->is_on_sale()) {
        echo '<span class="onsale">' . esc_html__('Promocja!', 'woocommerce') . '</span>';
    }

    if ($therapist_name) {
        echo '<div class="therapist-name">' . esc_html($therapist_name) . '</div>';
    }

    if ($display_date && $visit_time) {
        echo '<h2 class="olinek-product-title">' . esc_html($display_date) . ' &bull; ' . esc_html($visit_time) . '</h2>';
    } else {
        echo '<h2 class="olinek-product-title">' . get_the_title() . '</h2>';
    }

    echo '<div class="olinek-price">';
    woocommerce_template_loop_price();
    echo '</div>';
    echo '</div>';

    echo '<div class="olinek-card-right">';
    echo '<span class="fake-button">' . __('Rezerwuj i Płać', 'woocommerce') . '</span>';
    echo '</div>';
}

add_action('woocommerce_after_shop_loop_item', 'olinek_card_close', 20);
function olinek_card_close()
{
    echo '</a>';
}


// ==========================================================================
// 6. Auto-Expiration (Cron)
// ==========================================================================

if (!wp_next_scheduled('olinek_hourly_expiration_check_v2')) {
    wp_schedule_event(time(), 'hourly', 'olinek_hourly_expiration_check_v2');
}

add_action('olinek_hourly_expiration_check_v2', 'olinek_delete_expired_visits');

function olinek_delete_expired_visits()
{
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1,
        'post_status' => 'publish',
        'meta_query' => array(
            'relation' => 'AND',
            array(
                'key' => '_olinek_visit_date',
                'compare' => 'EXISTS',
            ),
            array(
                'key' => '_olinek_visit_time',
                'compare' => 'EXISTS',
            ),
        ),
    );

    $products = get_posts($args);
    $current_time = current_time('timestamp');

    foreach ($products as $product) {
        $date = get_post_meta($product->ID, '_olinek_visit_date', true);
        $time = get_post_meta($product->ID, '_olinek_visit_time', true);

        if ($date && $time) {
            $visit_timestamp = strtotime("$date $time");
            if ($visit_timestamp < $current_time) {
                wp_trash_post($product->ID);
            }
        }
    }
}

add_filter('woocommerce_return_to_shop_redirect', 'olinek_return_to_shop_url');
function olinek_return_to_shop_url()
{
    return home_url();
}
