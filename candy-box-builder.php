<?php
/*
Plugin Name: Candy Box Builder
Description: Lets customers build a custom WooCommerce candy box from products selected by the admin, with per-kg candy pricing.
Version: 2.1.0
Author: SweetMixCo
License: GPL2
Text Domain: candy-box-builder
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CBB_VERSION', '2.2.2' );
define( 'CBB_BOX_SKU', 'custom-candy-box' );

function cbb_is_wc_active() {
    return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' );
}

function cbb_money_format( $amount ) {
    return number_format( (float) $amount, wc_get_price_decimals(), '.', '' );
}

function cbb_get_box_product_id() {
    if ( ! cbb_is_wc_active() ) {
        return 0;
    }

    $product_id = wc_get_product_id_by_sku( CBB_BOX_SKU );

    if ( ! $product_id ) {
        $product = new WC_Product_Simple();
        $product->set_name( 'Custom Candy Box' );
        $product->set_sku( CBB_BOX_SKU );
        $product->set_status( 'publish' );
        $product->set_catalog_visibility( 'hidden' );
        $product->set_regular_price( '0' );
        $product->set_virtual( true );
        $product->set_sold_individually( false );
        $product->set_description( 'A custom candy box priced from the customer selected candy mix.' );
        $product_id = $product->save();
    } else {
        $product = wc_get_product( $product_id );
        if ( $product ) {
            $product->set_catalog_visibility( 'hidden' );
            $product->set_virtual( true );
            $product->set_sold_individually( false );
            $product->save();
        }
    }

    return (int) $product_id;
}

register_activation_hook( __FILE__, 'cbb_activate' );
function cbb_activate() {
    if ( cbb_is_wc_active() ) {
        cbb_get_box_product_id();
    }
}

add_action( 'woocommerce_product_options_general_product_data', 'cbb_add_product_fields' );
function cbb_add_product_fields() {
    echo '<div class="options_group">';
    echo '<p class="form-field"><strong>' . esc_html__( 'Candy Box Builder', 'candy-box-builder' ) . '</strong></p>';

    $include = get_post_meta( get_the_ID(), '_cbb_include_in_builder', true );

    $price_per_kg = get_post_meta( get_the_ID(), '_cbb_price_per_kg', true );
    if ( '' === $price_per_kg ) {
        $price_per_kg = get_post_meta( get_the_ID(), '_candy_price_per_kg', true );
    }

    woocommerce_wp_checkbox(
        array(
            'id'          => '_cbb_include_in_builder',
            'label'       => __( 'Show in custom candy box builder', 'candy-box-builder' ),
            'description' => __( 'Customers can allocate budget to this candy in the custom box page.', 'candy-box-builder' ),
            'value'       => $include,
        )
    );

    woocommerce_wp_text_input(
        array(
            'id'                => '_cbb_price_per_kg',
            'label'             => __( 'Candy price per 1 kg', 'candy-box-builder' ),
            'description'       => __( 'Used to convert the customer budget into grams. Leave empty to use the product regular price.', 'candy-box-builder' ),
            'type'              => 'number',
            'desc_tip'          => true,
            'value'             => $price_per_kg,
            'custom_attributes' => array(
                'min'  => '0',
                'step' => '0.01',
            ),
        )
    );

    $color = get_post_meta( get_the_ID(), '_cbb_display_color', true );
    if ( ! $color ) {
        $color = get_post_meta( get_the_ID(), '_candy_box_color', true );
    }
    if ( ! $color ) {
        $color = '#ff5e7e';
    }
    ?>
    <p class="form-field _cbb_display_color_field">
        <label for="_cbb_display_color"><?php esc_html_e( 'Jar display color', 'candy-box-builder' ); ?></label>
        <input type="color" id="_cbb_display_color" name="_cbb_display_color" value="<?php echo esc_attr( $color ); ?>" />
        <span class="description"><?php esc_html_e( 'Used for the visual layer in the candy jar.', 'candy-box-builder' ); ?></span>
    </p>
    <?php

    echo '</div>';
}

add_action( 'woocommerce_process_product_meta', 'cbb_save_product_fields' );
function cbb_save_product_fields( $post_id ) {
    update_post_meta( $post_id, '_cbb_include_in_builder', isset( $_POST['_cbb_include_in_builder'] ) ? 'yes' : 'no' );

    if ( isset( $_POST['_cbb_price_per_kg'] ) ) {
        $price = wc_format_decimal( wp_unslash( $_POST['_cbb_price_per_kg'] ) );
        update_post_meta( $post_id, '_cbb_price_per_kg', $price );
    }

    if ( isset( $_POST['_cbb_display_color'] ) ) {
        $color = sanitize_hex_color( wp_unslash( $_POST['_cbb_display_color'] ) );
        update_post_meta( $post_id, '_cbb_display_color', $color ? $color : '#ff5e7e' );
    }
}

function cbb_get_product_price_per_kg( WC_Product $product ) {
    $meta_price = get_post_meta( $product->get_id(), '_cbb_price_per_kg', true );
    if ( '' === $meta_price ) {
        $meta_price = get_post_meta( $product->get_id(), '_candy_price_per_kg', true );
    }
    $price      = '' !== $meta_price ? (float) $meta_price : (float) $product->get_regular_price();

    if ( $price <= 0 ) {
        $price = (float) $product->get_price();
    }

    return max( 0, $price );
}

function cbb_get_enabled_candies() {
    if ( ! cbb_is_wc_active() ) {
        return array();
    }

    $product_ids = wc_get_products(
        array(
            'status'  => 'publish',
            'limit'   => -1,
            'return'  => 'ids',
            'orderby' => 'title',
            'order'   => 'ASC',
        )
    );

    $candies = array();

    foreach ( $product_ids as $product_id ) {
        if ( 'yes' !== get_post_meta( $product_id, '_cbb_include_in_builder', true ) ) {
            continue;
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            continue;
        }

        $price_per_kg = cbb_get_product_price_per_kg( $product );
        if ( $price_per_kg <= 0 ) {
            continue;
        }

        $description = $product->get_short_description();
        if ( ! $description ) {
            $description = $product->get_description();
        }

        $color = get_post_meta( $product_id, '_cbb_display_color', true );
        if ( ! $color ) {
            $color = get_post_meta( $product_id, '_candy_box_color', true );
        }
        $color = sanitize_hex_color( $color );
        $image_id = $product->get_image_id();
        $image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src( 'woocommerce_thumbnail' );

        $candies[] = array(
            'id'           => (int) $product_id,
            'name'         => wp_strip_all_tags( $product->get_name() ),
            'description'  => wp_trim_words( wp_strip_all_tags( $description ), 18, '...' ),
            'color'        => $color ?: '#ff5e7e',
            'price_per_kg' => $price_per_kg,
            'image_url'    => $image_url,
        );
    }

    return $candies;
}

function cbb_get_enabled_candy_map() {
    $map = array();
    foreach ( cbb_get_enabled_candies() as $candy ) {
        $map[ (int) $candy['id'] ] = $candy;
    }
    return $map;
}

add_shortcode( 'candy_box_builder', 'cbb_shortcode_callback' );
function cbb_shortcode_callback() {
    if ( ! cbb_is_wc_active() ) {
        return '<p class="woocommerce-error">' . esc_html__( 'Please activate WooCommerce to use the Candy Box Builder.', 'candy-box-builder' ) . '</p>';
    }

    $product_id = cbb_get_box_product_id();

    wp_enqueue_style( 'candy-box-builder-css', plugin_dir_url( __FILE__ ) . 'assets/style.css', array(), CBB_VERSION );
    wp_enqueue_script( 'candy-box-builder-js', plugin_dir_url( __FILE__ ) . 'assets/app.js', array(), CBB_VERSION, true );

    $is_arabic = cbb_is_arabic_frontend();

    wp_localize_script(
        'candy-box-builder-js',
        'candyBoxData',
        array(
            'candies'  => cbb_get_enabled_candies(),
            'currency' => get_woocommerce_currency_symbol(),
            'isRTL'    => $is_arabic || is_rtl(),
            'locale'   => $is_arabic ? 'ar' : 'en',
            'strings'  => cbb_get_frontend_strings( $is_arabic ),
        )
    );

    ob_start();
    include plugin_dir_path( __FILE__ ) . 'templates/builder-form.php';
    return ob_get_clean();
}

function cbb_is_arabic_frontend() {
    $locale = determine_locale();
    return 0 === strpos( strtolower( $locale ), 'ar' ) || is_rtl();
}

function cbb_get_frontend_strings( $arabic = false ) {
    if ( $arabic ) {
        return array(
            'brand'             => 'كاندي ستور',
            'subtitle'          => 'اصنع صندوق الحلوى الخاص بك حسب الميزانية. اختر المبلغ لكل نوع وسنحسب الوزن تلقائيا.',
            'chooseTitle'       => '1. اختر أنواع الحلوى والميزانية',
            'chooseDescription' => 'أدخل المبلغ الذي تريد إنفاقه على كل نوع. يتم حساب الوزن بالجرام حسب سعر الكيلو المحدد في المنتج.',
            'goalLabel'         => 'اختر هدف الصندوق',
            'customMix'         => 'خلطة مخصصة',
            'allocated'         => 'المخصص',
            'limit'             => 'الحد',
            'jarTitle'          => '2. صندوقك المخصص',
            'emptyJar'          => 'أضف ميزانية للحلوى حتى يبدأ تكوين الصندوق.',
            'summaryTitle'      => '3. ملخص الصندوق',
            'totalPrice'        => 'إجمالي السعر',
            'totalWeight'       => 'إجمالي الوزن',
            'grams'             => 'جرام',
            'rate'              => 'السعر',
            'perKg'             => 'لكل كيلو',
            'perGram'           => 'لكل جرام',
            'addToCart'         => 'أضف الصندوق إلى السلة',
            'noCandies'         => 'لا توجد منتجات حلوى مفعلة بعد. افتح منتج WooCommerce وفعل خيار "Show in custom candy box builder".',
            'value'             => 'القيمة',
            'boxGoal'           => 'هدف الصندوق',
            'composition'       => 'مكونات الصندوق',
            'expired'           => 'انتهت صلاحية نموذج صندوق الحلوى. يرجى المحاولة مرة أخرى.',
            'emptyBudget'       => 'يرجى تخصيص ميزانية لنوع حلوى واحد على الأقل قبل الإضافة إلى السلة.',
            'addedToCart'       => 'تمت إضافة صندوق الحلوى المخصص إلى السلة.',
        );
    }

    return array(
        'brand'             => 'Candy Store',
        'subtitle'          => 'Build your custom candy box by budget. Choose the amount for each candy and we calculate the weight.',
        'chooseTitle'       => '1. Choose candies and budgets',
        'chooseDescription' => 'Enter how much you want to spend on each candy. The builder calculates grams from the product price per kg.',
        'goalLabel'         => 'Select box goal',
        'customMix'         => 'Custom Mix',
        'allocated'         => 'Allocated',
        'limit'             => 'Limit',
        'jarTitle'          => '2. Your Custom Box',
        'emptyJar'          => 'Add candy budgets to start building your box.',
        'summaryTitle'      => '3. Box Summary',
        'totalPrice'        => 'Total Price',
        'totalWeight'       => 'Total Weight',
        'grams'             => 'grams',
        'rate'              => 'Rate',
        'perKg'             => 'per kg',
        'perGram'           => 'per gram',
        'addToCart'         => 'Add Custom Box to Cart',
        'noCandies'         => 'No candy products are enabled yet. Edit a WooCommerce product and check "Show in custom candy box builder".',
        'value'             => 'value',
        'boxGoal'           => 'Box Goal',
        'composition'       => 'Composition',
        'expired'           => 'The candy box form expired. Please try again.',
        'emptyBudget'       => 'Please allocate a budget to at least one candy before adding the box to cart.',
        'addedToCart'       => 'Your custom candy box has been added to the cart.',
    );
}

add_action( 'wp_loaded', 'cbb_handle_add_to_cart' );
function cbb_handle_add_to_cart() {
    if ( ! cbb_is_wc_active() || ! isset( $_POST['cbb_action'] ) || 'add_to_cart' !== $_POST['cbb_action'] ) {
        return;
    }

    $strings = cbb_get_frontend_strings( cbb_is_arabic_frontend() );

    if ( ! isset( $_POST['cbb_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cbb_nonce'] ) ), 'cbb_add_to_cart' ) ) {
        wc_add_notice( $strings['expired'], 'error' );
        return;
    }

    $box_product_id = cbb_get_box_product_id();
    $candy_map      = cbb_get_enabled_candy_map();
    $composition    = isset( $_POST['cbb_composition'] ) ? json_decode( wp_unslash( $_POST['cbb_composition'] ), true ) : array();

    if ( ! is_array( $composition ) ) {
        $composition = array();
    }

    $meta_items   = array();
    $order_items  = array();
    $total_price  = 0;
    $total_weight = 0;

    foreach ( $composition as $posted_item ) {
        $candy_id = isset( $posted_item['product_id'] ) ? absint( $posted_item['product_id'] ) : 0;
        $budget   = isset( $posted_item['budget'] ) ? (float) wc_format_decimal( $posted_item['budget'] ) : 0;

        if ( $candy_id <= 0 || $budget <= 0 || ! isset( $candy_map[ $candy_id ] ) ) {
            continue;
        }

        $candy        = $candy_map[ $candy_id ];
        $price_per_kg = (float) $candy['price_per_kg'];
        if ( $price_per_kg <= 0 ) {
            continue;
        }

        $weight_grams  = ( $budget / $price_per_kg ) * 1000;
        $total_price  += $budget;
        $total_weight += $weight_grams;

        $meta_items[] = sprintf(
            '%s: %sg (%s %s)',
            $candy['name'],
            round( $weight_grams, 1 ),
            wp_strip_all_tags( wc_price( $budget ) ),
            $strings['value']
        );

        $order_items[] = array(
            'product_id'    => $candy_id,
            'name'          => $candy['name'],
            'budget'        => cbb_money_format( $budget ),
            'weight_grams'  => round( $weight_grams, 1 ),
            'price_per_kg'  => cbb_money_format( $price_per_kg ),
        );
    }

    if ( $total_price <= 0 || empty( $order_items ) ) {
        wc_add_notice( $strings['emptyBudget'], 'error' );
        return;
    }

    $target_budget = isset( $_POST['cbb_target_budget'] ) ? sanitize_text_field( wp_unslash( $_POST['cbb_target_budget'] ) ) : $strings['customMix'];

    $cart_item_data = array(
        'custom_candy_box' => array(
            'price'         => cbb_money_format( $total_price ),
            'weight'        => round( $total_weight, 1 ),
            'composition'   => $meta_items,
            'items'         => $order_items,
            'target_budget' => $target_budget,
            'unique_key'    => md5( wp_json_encode( $order_items ) . microtime() ),
        ),
    );

    WC()->cart->add_to_cart( $box_product_id, 1, 0, array(), $cart_item_data );
    wc_add_notice( $strings['addedToCart'], 'success' );
    wp_safe_redirect( wc_get_cart_url() );
    exit;
}

add_action( 'woocommerce_before_calculate_totals', 'cbb_apply_cart_price', 20 );
function cbb_apply_cart_price( $cart ) {
    if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
        return;
    }

    if ( ! $cart ) {
        return;
    }

    foreach ( $cart->get_cart() as $cart_item ) {
        if ( isset( $cart_item['custom_candy_box']['price'], $cart_item['data'] ) ) {
            $cart_item['data']->set_price( (float) $cart_item['custom_candy_box']['price'] );
        }
    }
}

add_filter( 'woocommerce_get_item_data', 'cbb_display_cart_item_data', 10, 2 );
function cbb_display_cart_item_data( $item_data, $cart_item ) {
    if ( empty( $cart_item['custom_candy_box'] ) ) {
        return $item_data;
    }

    $data = $cart_item['custom_candy_box'];
    $strings = cbb_get_frontend_strings( cbb_is_arabic_frontend() );

    $item_data[] = array(
        'name'  => $strings['boxGoal'],
        'value' => esc_html( $data['target_budget'] ),
    );

    $item_data[] = array(
        'name'  => $strings['totalWeight'],
        'value' => esc_html( $data['weight'] ) . 'g',
    );

    $item_data[] = array(
        'name'  => $strings['composition'],
        'value' => implode( '<br>', array_map( 'esc_html', $data['composition'] ) ),
    );

    return $item_data;
}

add_action( 'woocommerce_checkout_create_order_line_item', 'cbb_save_order_item_data', 10, 4 );
function cbb_save_order_item_data( $item, $cart_item_key, $values, $order ) {
    if ( empty( $values['custom_candy_box'] ) ) {
        return;
    }

    $data = $values['custom_candy_box'];
    $strings = cbb_get_frontend_strings( cbb_is_arabic_frontend() );

    $item->update_meta_data( $strings['boxGoal'], $data['target_budget'] );
    $item->update_meta_data( $strings['totalWeight'], $data['weight'] . 'g' );
    $item->update_meta_data( $strings['composition'], implode( "\n", $data['composition'] ) );
}
