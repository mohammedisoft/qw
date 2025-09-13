<?php
// File: dashboard-qahwtea/includes/blocks/subscription-list.php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register Subscription List Block for Gutenberg.
 */
function dq_register_subscription_list_block() {

    $script_file = plugin_dir_path( __FILE__ ) . 'subscription-list.js';
    if ( file_exists( $script_file ) ) {
        wp_register_script(
            'dq-subscription-list-block',
            plugin_dir_url( __FILE__ ) . 'subscription-list.js',
            array( 'wp-blocks', 'wp-element', 'wp-editor', 'wp-block-editor', 'wp-components' ),
            filemtime( $script_file ),
            true
        );
    }

    register_block_type( 'dashboard-qahwtea/subscription-list', array(
        'editor_script'   => 'dq-subscription-list-block',
        'render_callback' => 'dq_render_subscription_list_block',
        'attributes'      => array(
            // General block attributes
            'title' => array(
                'type'    => 'string',
                'default' => 'Choose Your Subscription'
            ),
            'productsPerRowDesktop' => array(
                'type'    => 'number',
                'default' => 4,
            ),
            'productsPerRowMobile' => array(
                'type'    => 'number',
                'default' => 2,
            ),
            // Title styling attributes
            'titleAlignment' => array(
                'type'    => 'string',
                'default' => 'center'
            ),
            'titleFontSize' => array(
                'type'    => 'number',
                'default' => 24,
            ),
            'titleTextColor' => array(
                'type'    => 'string',
                'default' => '#000000',
            ),
            'titleBackgroundColor' => array(
                'type'    => 'string',
                'default' => 'transparent'
            ),
            'titleMargin' => array(
                'type'    => 'string',
                'default' => '10px 0'
            ),
            'titlePadding' => array(
                'type'    => 'string',
                'default' => '5px'
            ),
            'titleBorderWidth' => array(
                'type'    => 'number',
                'default' => 0
            ),
            'titleBorderStyle' => array(
                'type'    => 'string',
                'default' => 'none'
            ),
            'titleBorderColor' => array(
                'type'    => 'string',
                'default' => '#000000'
            ),
            'titleBorderRadius' => array(
                'type'    => 'number',
                'default' => 0
            ),
            // Content styling attributes
            'contentAlignment' => array(
                'type'    => 'string',
                'default' => 'left'
            ),
            'contentFontSize' => array(
                'type'    => 'number',
                'default' => 16
            ),
            'contentTextColor' => array(
                'type'    => 'string',
                'default' => '#000000'
            ),
            'contentBackgroundColor' => array(
                'type'    => 'string',
                'default' => 'transparent'
            ),
            'contentMargin' => array(
                'type'    => 'string',
                'default' => '10px 0'
            ),
            'contentPadding' => array(
                'type'    => 'string',
                'default' => '5px'
            ),
            'contentBorderWidth' => array(
                'type'    => 'number',
                'default' => 0
            ),
            'contentBorderStyle' => array(
                'type'    => 'string',
                'default' => 'none'
            ),
            'contentBorderColor' => array(
                'type'    => 'string',
                'default' => '#000000'
            ),
            'contentBorderRadius' => array(
                'type'    => 'number',
                'default' => 0
            ),
        ),
    ) );
}
add_action( 'init', 'dq_register_subscription_list_block' );

/**
 * Render Subscription List Block (Frontend) with styling from attributes.
 */
function dq_render_subscription_list_block( $attributes ) {
    ob_start();

    // Fetch Subscription Categories
    $categories = get_terms( array(
        'taxonomy'   => 'subscription_category',
        'hide_empty' => false,
    ) );

     // Handle background colors safely
     $title_bg = !empty($attributes['titleBackgroundColor']) ? $attributes['titleBackgroundColor'] : 'transparent';
     $content_bg = !empty($attributes['contentBackgroundColor']) ? $attributes['contentBackgroundColor'] : 'transparent';



    // Build inline styles for the title.
    $title_style = sprintf(
        "text-align: %s; font-size: %dpx; color: %s; background-color: %s; margin: %s; padding: %s; border: %dpx %s %s; border-radius: %dpx;",
        esc_attr( $attributes['titleAlignment'] ),
        intval( $attributes['titleFontSize'] ),
        esc_attr( $attributes['titleTextColor'] ),
        esc_attr( $title_bg ),
        esc_attr( $attributes['titleMargin'] ),
        esc_attr( $attributes['titlePadding'] ),
        intval( $attributes['titleBorderWidth'] ),
        esc_attr( $attributes['titleBorderStyle'] ),
        esc_attr( $attributes['titleBorderColor'] ),
        intval( $attributes['titleBorderRadius'] )
    );

    // Build inline styles for the content area.
    $content_style = sprintf(
        "text-align: %s; font-size: %dpx; color: %s; background-color: %s; margin: %s; padding: %s; border: %dpx %s %s; border-radius: %dpx;",
        esc_attr( $attributes['contentAlignment'] ),
        intval( $attributes['contentFontSize'] ),
        esc_attr( $attributes['contentTextColor'] ),
        esc_attr( $content_bg ),
        esc_attr( $attributes['contentMargin'] ),
        esc_attr( $attributes['contentPadding'] ),
        intval( $attributes['contentBorderWidth'] ),
        esc_attr( $attributes['contentBorderStyle'] ),
        esc_attr( $attributes['contentBorderColor'] ),
        intval( $attributes['contentBorderRadius'] )
    );
    ?>
    <!-- Block Styles -->
    <style>
        .dq-subscriptions-container { max-width: 800px; margin: auto; text-align: center; }
        .dq-subscription-categories { display: flex; justify-content: center; margin-bottom: 20px; }
        .dq-subscription-categories button { padding: 10px 15px; margin: 5px; background: #ddd; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; }
        .dq-subscription-categories button.active { background: #0073aa; color: #fff; }
        .dq-products-grid, .dq-subscription-options { display: none; }
        .dq-products-grid { display: grid; grid-template-columns: repeat(<?php echo esc_attr( $attributes['productsPerRowDesktop'] ); ?>, 1fr); gap: 15px; }
        @media (max-width: 768px) {
            .dq-products-grid { grid-template-columns: repeat(<?php echo esc_attr( $attributes['productsPerRowMobile'] ); ?>, 1fr); }
        }
        .dq-product-item { padding: 10px; border: 1px solid #ccc; border-radius: 8px; text-align: center; background: #fff; cursor: pointer; }
        .dq-product-item img { width: 100%; border-radius: 8px; }
        /* Style for the AJAX-loaded content so it inherits parent's styling */
        .dq-subscription-container .dq-subscription-content {
            background-color: inherit;
            color: inherit;
            text-align: inherit;
            font-size: inherit;
            margin: 0;
            padding: 0;
            border: none;
        }
        .dq-subscription-options { margin-top: 20px; border-radius: 8px; }
    </style>
    <div class="dq-subscriptions-container">
        <!-- Title with inline styles -->
        <h3 style="<?php echo esc_attr( $title_style ); ?>"><?php echo esc_html( $attributes['title'] ); ?></h3>
        
        <!-- Display Subscription Categories -->
        <div class="dq-subscription-categories">
            <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                <?php foreach ( $categories as $category ) : ?>
                    <button class="dq-category-btn" data-category="<?php echo esc_attr( $category->slug ); ?>">
                        <?php echo esc_html( $category->name ); ?>
                    </button>
                <?php endforeach; ?>
            <?php else : ?>
                <p>No categories found.</p>
            <?php endif; ?>
        </div>
        
        <!-- Placeholder for Products -->
        <div id="dq-products-container" class="dq-products-grid"></div>
        
        <!-- Subscription Options container with inline content style -->
        <div id="dq-subscription-container" class="dq-subscription-options" style="<?php echo esc_attr( $content_style ); ?>"></div>
    </div>
    
    <!-- JavaScript for AJAX functionality -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const categoryButtons = document.querySelectorAll(".dq-category-btn");
            categoryButtons.forEach(button => {
                button.addEventListener("click", function() {
                    let categorySlug = this.getAttribute("data-category");
                    fetchProducts(categorySlug);
                    document.getElementById("dq-products-container").style.display = "grid";
                    document.getElementById("dq-subscription-container").style.display = "none";
                });
            });
        });

        function fetchProducts(categorySlug) {
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "<?php echo admin_url('admin-ajax.php'); ?>", true);
            xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
            xhr.onload = function() {
                if (this.status === 200) {
                    document.getElementById("dq-products-container").innerHTML = this.responseText;
                }
            };
            xhr.send("action=dq_get_products&category=" + encodeURIComponent(categorySlug));
        }

        function fetchSubscriptions(productId) {
            let xhr = new XMLHttpRequest();
            xhr.open("POST", "<?php echo admin_url('admin-ajax.php'); ?>", true);
            xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
            xhr.onload = function() {
                if (this.status === 200) {
                    document.getElementById("dq-subscription-container").innerHTML = this.responseText;
                    document.getElementById("dq-subscription-container").style.display = "block";
                }
            };
            xhr.send("action=dq_get_subscriptions&product_id=" + encodeURIComponent(productId));
        }
    </script>
    <?php

    return ob_get_clean();
}
