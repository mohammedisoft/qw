jQuery(function($) {
    // --- Logic for Branch Selector Modal ---
    if (typeof dq_vars !== 'undefined' && !dq_vars.current_branch_id && !localStorage.getItem('branch_selected')) {
        $('#dq-branch-selector-modal').fadeIn();
    }
    $('#branch-selector-close').on('click', function() {
        $('#dq-branch-selector-modal').fadeOut();
    });
    $('#branch-selector-confirm').on('click', function() {
        var branchId = $('#branch-selector').val();
        if (!branchId) {
            alert('Please select a branch.');
            return;
        }
        $.post(dq_vars.ajax_url, {
            action: 'set_branch',
            branch_id: branchId
        }).done(function() {
            localStorage.setItem('branch_selected', '1');
            location.reload();
        });
    });

    // --- FINAL: Logic for Subscription Variations, Addons, and Subscribe Button ---

    // This function recalculates the total price based on selected addons
    function recalcTotalPriceWithAddons() {
        var form = $('#dq-subscription-options-form');
        if (!form.length) return;

        // Get the base price from the variation data displayed by WooCommerce
        var basePriceText = form.find('.woocommerce-variation-price .price .amount').text();
        // Fallback for simple products if the variation price isn't there
        if (!basePriceText) {
            basePriceText = form.closest('.dq-subscription-content').find('.price .amount').text();
        }

        var basePrice = parseFloat(basePriceText.replace(/[^0-9.,]/g, '').replace(',', '.'));
        if (isNaN(basePrice)) {
            basePrice = parseFloat(form.data('product_price')); // Fallback to initial price
        }
        if (isNaN(basePrice)) {
            basePrice = 0;
        }

        var additionalTotal = 0;
        // Calculate custom addons price
        form.find('.custom-addon-single option:selected').each(function() {
            var price = parseFloat($(this).data('price'));
            if (!isNaN(price)) additionalTotal += price;
        });
        form.find('.custom-addon-multiple-option input[type="number"]').each(function() {
            var price = parseFloat($(this).closest('.custom-addon-multiple-option').data('price'));
            var qty = parseInt($(this).val());
            if (!isNaN(price) && !isNaN(qty)) additionalTotal += price * qty;
        });

        var overall = basePrice + additionalTotal;

        // Format the price correctly - this part is tricky without PHP, so we do a simple replace.
        // It might not handle all currency formats perfectly but is good for most cases.
        var newPriceHtml = form.find('.woocommerce-variation-price').html();
        if (newPriceHtml) {
             // A simple regex to replace the number in the price html
            newPriceHtml = newPriceHtml.replace(/([0-9,.]+)/, overall.toFixed(2));
            form.find('.woocommerce-variation-price').html(newPriceHtml);
        }
    }

    // Listen for WooCommerce's official event for when a variation is found
    $(document).on('found_variation', '#dq-subscription-options-form', function(event, variation) {
        // When variation changes, recalculate addon prices on top of it
        // A small delay to ensure WooCommerce has updated the price display
        setTimeout(recalcTotalPriceWithAddons, 100);
    });

    // Also recalculate when a custom addon is changed
    $('body').on('change', '#dq-subscription-options-form .custom-product-addons :input', function() {
        recalcTotalPriceWithAddons();
    });

    // The main "Subscribe" button click handler
    $('body').on('click', '#dq-subscribe-now-button', function(e) {
        e.preventDefault();

        var form = $(this).closest('#dq-subscription-options-form');
        var productId = form.data('product_id');
        var variationId = form.find('input.variation_id').val();
        var selectedPlanId = form.find('input[name="dq_subscription_plan_selector"]:checked').val();

        // Validation for variable products
        if (form.find('.variations select').length > 0) {
            var allOptionsSelected = true;
            form.find('.variations select').each(function(){
                if($(this).val() === ''){
                    allOptionsSelected = false;
                }
            });

            if (!allOptionsSelected || variationId == '0') {
                alert('Please select product options.');
                return;
            }
        }
        
        if (!selectedPlanId) {
            alert('Please select a subscription plan.');
            return;
        }

        // Collect all form data (variations, addons, etc.)
        var formData = form.serialize();

        var checkoutUrl = dq_vars.ajax_url.replace('/admin-ajax.php', '/checkout/');
        
        // Construct the final URL with all data
        // WooCommerce will handle adding the correct variation and other data from the query string
        var addToCartUrl = checkoutUrl + '?clear-cart=true&' + formData;
        
        // Ensure our subscription plan ID is also in the URL
        addToCartUrl += '&dq_subscription_plan=' + selectedPlanId;
        
        window.location.href = addToCartUrl;
    });
});