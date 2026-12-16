/* Get RestroPress Cookie */
function rp_getCookie(cname) {
  var name = cname + "=";
  var ca = document.cookie.split(';');
  for (var i = 0; i < ca.length; i++) {
    var c = ca[i];
    while (c.charAt(0) == ' ') c = c.substring(1);
    if (c.indexOf(name) != -1) {
      var value = c.substring(name.length, c.length);
      try {
        return decodeURIComponent(value.replace(/\+/g, '%20'));
      } catch (error) {
        return value;
      }
    }
  }
  return "";
}
function remove_show_service_options() {
  jQuery('#rpressModal')
    .removeClass('show-service-options');
}
/* Set default addons */
function rp_checked_default_subaddon() {
  // Apply defaults only to add-on groups with nothing chosen, so a size change
  // never overrides the customer's own pick. Covers the add and edit popups.
  jQuery('#fooditem-details, #fooditem-update-details')
    .find('.rp-addons-data-wrapper .addons-wrapper')
    .each(function () {
      var $active = jQuery(this).find('.food-item-list.active');
      if ($active.find('input:checked').length) {
        return;
      }
      $active.find('input.checked').prop('checked', true);
    });
}
/* Set RestroPress Cookie */
function rp_setCookie(cname, cvalue, ex_time) {
  var d = new Date();
  d.setTime(d.getTime() + (ex_time * 60 * 1000));
  var expires = "expires=" + d.toUTCString();
  document.cookie = cname + "=" + cvalue + "; " + expires + ";path=/";
}
function rp_clearCookie(cname) {
  document.cookie = cname + "=; expires=Thu, 01 Jan 1970 00:00:00 UTC;path=/";
}
function rp_is_old_ui_ux_enabled() {
  return (typeof rp_scripts !== 'undefined') && String(rp_scripts.old_ui_ux || '') === '1';
}
function rp_format_currency_value(value) {
  var numeric = parseFloat(value);
  if (isNaN(numeric)) {
    numeric = 0;
  }

  var decimalPlaces = parseInt(rp_scripts.currency_decimals, 10);
  if (isNaN(decimalPlaces)) {
    decimalPlaces = 2;
  }

  if (String(rp_scripts.currency_value_type || 'float') === 'round') {
    decimalPlaces = 0;
    numeric = Math.round(numeric);
  }

  var amount = numeric.toFixed(decimalPlaces);
  var decimalSeparator = rp_scripts.decimal_separator || '.';
  var thousandsSeparator = rp_scripts.thousands_separator || ',';

  if (decimalSeparator !== '.') {
    amount = amount.split('.').join(decimalSeparator);
  }

  var amountParts = amount.split(decimalSeparator);
  amountParts[0] = amountParts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandsSeparator);
  amount = amountParts.join(decimalSeparator);

  if (rp_scripts.currency_pos === 'before') {
    return rp_scripts.currency_sign + amount;
  }

  return amount + rp_scripts.currency_sign;
}
function rp_clear_service_selection_cookies(includeAddressContext) {
  var cookieKeys = [
    'service_type',
    'service_time',
    'service_time_text',
    'service_date',
    'delivery_date',
    'service_date_manual'
  ];

  if (includeAddressContext) {
    cookieKeys = cookieKeys.concat([
      'delivery_zip',
      'delivery_location',
      'delivery_address',
      'branch',
      'branch_name'
    ]);
  }

  for (var i = 0; i < cookieKeys.length; i++) {
    rp_clearCookie(cookieKeys[i]);
  }
}
function rp_clear_old_ui_service_cookies() {
  rp_clear_service_selection_cookies(true);
}
/* Get RestroPress Storage Data */
function rp_get_storage_data() {
  var oldUiUxEnabled = rp_is_old_ui_ux_enabled();
  var $ = (typeof jQuery !== 'undefined') ? jQuery : null;
  if (oldUiUxEnabled && $) {
    var cartQty = parseInt((typeof rp_scripts !== 'undefined' ? rp_scripts.cart_quantity : 0) || 0, 10);
    var hasCartItemElements = $('ul.rpress-cart > li.rpress-cart-item').length > 0;
    if (cartQty === 0 && !hasCartItemElements && !window.rpJustSelectedService) {
      return false;
    }
  }

  var serviceType = (rp_getCookie('service_type') || '')
    .toString()
    .trim()
    .toLowerCase();
  if (!serviceType || (serviceType !== 'delivery' && serviceType !== 'pickup')) {
    return false;
  }

  if (!oldUiUxEnabled) {
    return true;
  }

  var $ = (typeof jQuery !== 'undefined') ? jQuery : null;
  var serviceTime = (rp_getCookie('service_time') || '')
    .toString()
    .trim();
  var serviceDate = (rp_getCookie('service_date') || rp_getCookie('delivery_date') || '')
    .toString()
    .trim();
  var deliveryZip = (rp_getCookie('delivery_zip') || '')
    .toString()
    .trim();
  var deliveryLocation = (rp_getCookie('delivery_location') || '')
    .toString()
    .trim();
  var deliveryAddress = (rp_getCookie('delivery_address') || '')
    .toString()
    .trim();
  var branchId = (rp_getCookie('branch') || '')
    .toString()
    .trim();
  var branchName = (rp_getCookie('branch_name') || '')
    .toString()
    .trim();

  var hasDateSelect = false;
  var hasTimeSelect = false;
  var hasBranchSelector = false;
  var hasLocationField = false;
  var hasZipField = false;
  var hasAddressField = false;

  if ($) {
    var $servicePanel = $('.delivery-settings-wrapper#nav-' + serviceType);
    if (!$servicePanel.length) {
      $servicePanel = $('.delivery-settings-wrapper.active, .delivery-settings-wrapper.show').first();
    }
    if (!$servicePanel.length) {
      $servicePanel = $(document);
    }

    hasDateSelect = $servicePanel.find('.rpress_get_delivery_dates').length > 0;
    hasTimeSelect = $servicePanel.find('.rpress_get_delivery_hours, .rpress-pickup-hours, #rpress-' + serviceType + '-hours, .rpress-allowed-delivery-hrs').length > 0;
    hasBranchSelector = $('select[name="branch"], #rp-location, #rpress_location').length > 0;
    hasLocationField = $('input#rp_delivery_location, input[name="rp_delivery_location"]').length > 0;
    hasZipField = $('input#rp_delivery_zone, input[name="rp_delivery_zone"]').length > 0;
    hasAddressField = $('input#rp_delivery_address, input[name="rp_delivery_address"], input#rp_street_address').length > 0;
  }

  var isServiceTimeDisabled = false;
  if (window.rp_otil_vars) {
    isServiceTimeDisabled =
      (serviceType === 'pickup' && window.rp_otil_vars.disable_pickup_time === '1') ||
      (serviceType === 'delivery' && window.rp_otil_vars.disable_delivery_time === '1');
  }

  if (hasDateSelect && !serviceDate) {
    return false;
  }

  if (hasTimeSelect && !isServiceTimeDisabled && !serviceTime) {
    return false;
  }

  if (hasBranchSelector && !branchId && !branchName) {
    return false;
  }

  if (serviceType === 'delivery') {
    if (hasLocationField && !deliveryLocation) {
      return false;
    }

    if (hasZipField && !deliveryZip) {
      return false;
    }

    if (hasAddressField && !deliveryAddress && !branchName) {
      return false;
    }
  }

  return true;
}
/* Display Dynamic Addon Price Based on Selected Variation */
function show_dymanic_pricing(container, ele) {
  var price_key = ele.val();
  if (price_key !== 'undefined') {
    var $wrapper = jQuery('#' + container + ' .rp-addons-data-wrapper');
    var $lists = $wrapper.find('.food-item-list');
    var $next = $lists.filter('.list_' + price_key);
    // Each add-on is rendered once per size and only the active copy is shown.
    // Carry the chosen add-ons (by add-on id) over to the new size's copies;
    // radio copies share one name, so the hidden copy otherwise keeps the pick.
    if (!$next.hasClass('active')) {
      var chosen = {};
      $lists.filter('.active').find('input:checked').each(function () {
        chosen[String(this.value || '').split('|')[0]] = true;
      });
      $lists.removeClass('active');
      $next.addClass('active');
      if (!jQuery.isEmptyObject(chosen)) {
        $next.find('input').each(function () {
          this.checked = !!chosen[String(this.value || '').split('|')[0]];
        });
      }
    }
    // remove border from the last active only
    $wrapper.find('.food-item-list.active').last().css('border-bottom', '0');
  }
}
/* Calculate Live Price On Click */
function update_modal_live_price(fooditem_container) {
  //Add changes code
  var single_price = parseFloat(jQuery('#rpressModal .cart-item-price')
    .attr('data-price'));
  var quantity = parseInt(jQuery('input[name=quantity]')
    .val());
  /* Act on the variations */
  jQuery('#' + fooditem_container + ' .rp-variable-price-wrapper .food-item-list')
    .each(function () {
      var element = jQuery(this)
        .find('input');
      if (element.is(':checked')) {
        // Dynamic addon Price
        show_dymanic_pricing(fooditem_container, element);
        var attrs = element.attr('data-value');
        var attrs_arr = attrs.split('|');
        var price = attrs_arr[2];
        single_price = parseFloat(price);
      }
    });
  /* Act on the addons */
  jQuery('#' + fooditem_container + ' .rp-addons-data-wrapper .food-item-list.active')
    .each(function () {
      var element = jQuery(this)
        .find('input');
      if (element.is(':checked')) {
        var attrs = element.val();
        var attrs_arr = attrs.split('|');
        var price = attrs_arr[2];
        if (price != '') {
          single_price = parseFloat(single_price) + parseFloat(price);
        }
      }
    });
  /* Updating as per current quantity */
  total_price = single_price * quantity;
  /* Update the price in Submit Button */
  total_price_v = rp_format_currency_value(total_price);
  jQuery('#rpressModal .cart-item-price')
    .html(total_price_v);

  jQuery('#rpressModal .cart-item-price')
    .attr('data-current', single_price.toFixed(2));
}
function isStoreOpen() {
  if (typeof rp_scripts === 'undefined') return true; // fail-safe

  if (rp_scripts.always_open === '1') return true;

  if (rp_scripts.open_hours === '' || rp_scripts.close_hours === '') return false; // no hours set, assume close

  var open = rp_scripts.open_hours;
  var close = rp_scripts.close_hours;

  function parseTime(t) {
    if (typeof t !== 'string') return null;

    var d = new Date();
    var time = t.toLowerCase().replace(/\s/g, '');
    var match12 = time.match(/^(\d{1,2}):(\d{2})(am|pm)$/);
    var match24 = time.match(/^(\d{1,2}):(\d{2})$/);
    var hours;
    var minutes;

    if (match12) {
      hours = parseInt(match12[1], 10);
      minutes = parseInt(match12[2], 10);
      if (match12[3] === 'pm' && hours < 12) hours += 12;
      if (match12[3] === 'am' && hours === 12) hours = 0;
    } else if (match24) {
      hours = parseInt(match24[1], 10);
      minutes = parseInt(match24[2], 10);
    } else {
      return null;
    }

    if (hours > 23 || minutes > 59) return null;

    d.setHours(hours, minutes, 0, 0);
    return d;
  }

  var now = new Date();
  var openTime = parseTime(open);
  var closeTime = parseTime(close);

  if (!openTime || !closeTime) return false;

  if (closeTime.getTime() === openTime.getTime()) return false;

  // Handle overnight windows (for example 18:00 to 02:00).
  if (closeTime < openTime) {
    return (now >= openTime || now <= closeTime);
  }

  return (now >= openTime && now <= closeTime);
}
/*
 * After the cart changes: a short bump on the cart count and total (the View
 * cart bar on phones, the cart icon and sidebar total on desktop) instead of
 * an "added to cart" message.
 */
function rp_bump_cart_totals() {
  var targets = document.querySelectorAll('.rp-mo-cartbar-count, .rp-mo-cartbar-total, .rpress-cart-number-of-items, .rp-mb-quantity, .rpress-cart-quantity');
  Array.prototype.forEach.call(targets, function (node) {
    if (!node.offsetParent) {
      return;
    }
    node.classList.remove('rp-cart-bump');
    // Reflow so the animation restarts on quick repeat adds.
    void node.offsetWidth;
    node.classList.add('rp-cart-bump');
  });
}
/*
 * Order settings popup errors (3.5.1): shown inside the open popup (service,
 * date, time, address), next to the field when there is one, instead of a
 * toast. With no popup open the message bar is used.
 */
function rp_service_popup() {
  var $ = jQuery;
  var $popup = $('#rpressDateTime.is-open, #rpressModal.show-service-options.is-open').filter(':visible').first();
  return $popup.length ? $popup : null;
}
function rp_clear_popup_errors($scope) {
  var $ = jQuery;
  $scope = $scope || $(document);
  $scope.find('.rpress-popup-error').remove();
  $scope.find('[aria-invalid="true"].rp-popup-invalid').removeAttr('aria-invalid').removeClass('rp-popup-invalid');
}
function rp_popup_error(message, field) {
  var $ = jQuery;
  message = $.trim(String(message || ''));
  var $popup = rp_service_popup();
  if (!$popup) {
    if (typeof window.rpress_notify === 'function') {
      window.rpress_notify(message, { type: 'error' });
    }
    return;
  }
  if (!message) {
    message = (window.rpress_notify_vars && window.rpress_notify_vars.generic_error) || 'Something went wrong. Please try again.';
  }
  rp_clear_popup_errors($popup);
  var $error = $('<p class="rpress-popup-error" role="alert"></p>').text(message);
  var $field = field ? (field.jquery ? field : $popup.find(field)).first() : $();
  if ($field.length && !$field.is(':visible') && !$field.next('.chosen-container').length) {
    $field = $();
  }
  if ($field.length) {
    $field.attr('aria-invalid', 'true').addClass('rp-popup-invalid');
    var $wrap = $field.closest('.chosen-container').length ? $field.closest('.chosen-container') : $field;
    $wrap.after($error);
  } else {
    var $actions = $popup.find('.rpress-delivery-opt-update, .rpress-editaddress-submit-btn').filter(':visible').last();
    var $row = $actions.parent();
    if ($row.length) {
      $row.before($error);
    } else {
      $popup.find('.modal__content, .modal-body').first().append($error);
    }
  }
  var el = $error[0];
  if (el && el.scrollIntoView) {
    el.scrollIntoView({ block: 'nearest' });
  }
}
// An error found before the popup opens (the popup is opened, or reloaded,
// so the customer can fix it): show it once the popup content is in place.
function rp_popup_error_when_open(message, field) {
  var done = false;
  var tries = 0;
  function show() {
    if (done) {
      return;
    }
    done = true;
    jQuery(document.body).off('opened_service_options.rpPopupError');
    window.setTimeout(function () { rp_popup_error(message, field); }, 50);
  }
  jQuery(document.body).one('opened_service_options.rpPopupError', show);
  // The date/time popup opens without loading content, so no event: wait a
  // moment for it to be visible (or give up and use the message bar).
  var timer = window.setInterval(function () {
    tries++;
    if (done) {
      window.clearInterval(timer);
    } else if ((tries >= 8 && rp_service_popup()) || tries > 40) {
      window.clearInterval(timer);
      show();
    }
  }, 100);
}
// Changing anything in the popup clears its error.
jQuery(document).on('change input click', '#rpressDateTime .modal__content, #rpressModal.show-service-options .modal-body', function (e) {
  if (jQuery(e.target).closest('.rpress-delivery-opt-update, .rpress-editaddress-submit-btn').length) {
    return;
  }
  rp_clear_popup_errors(jQuery(this));
});
// Links that act as buttons (role="button", for example the storefront Add
// buttons) also activate on Space, like a real button. The cart edit trigger
// has its own Enter/Space handler.
jQuery(document).on('keydown', 'a[role="button"]:not(.rpress-edit-from-cart)', function (e) {
  if (e.which === 32) {
    e.preventDefault();
    this.click();
  }
});
/* RestroPress Frontend Functions */
jQuery(function ($) {
  if (rp_is_old_ui_ux_enabled()) {
    $('body').addClass('rp-old-ui-ux-enabled');
  } else {
    $('body').removeClass('rp-old-ui-ux-enabled');
  }

  // The delivery zip / postcode field (from the Delivery Fee extension) is a
  // plain text input, so the browser paints its address-autofill control (the
  // stray "..." box) inside the schedule popup. Turn autofill off on those
  // fields so the input stays clean. Re-run on focus in case the field is
  // injected after load.
  function rpDisableZipAutofill(scope) {
    $(scope || document)
      .find('input#rp_delivery_zone, input[name="rp_delivery_zone"], #rpress-postcode, #rpress_postcode, input[name="rpress_postcode"]')
      .attr({ autocomplete: 'off', 'data-lpignore': 'true', 'data-1p-ignore': 'true' });
  }
  rpDisableZipAutofill();
  $(document).on('focusin', 'input#rp_delivery_zone, input[name="rp_delivery_zone"]', function () {
    $(this).attr({ autocomplete: 'off', 'data-lpignore': 'true', 'data-1p-ignore': 'true' });
  });

  function rp_has_rpress_interactive_ui() {
    return $('#rpressDateTime, #rpressModal, #rpress_checkout_wrap, .rpress-section').length > 0;
  }

  function rp_has_visible_open_modal($modals) {
    var hasVisible = false;
    $modals.each(function () {
      var $modal = $(this);
      var isOpen = $modal.hasClass('is-open') || $modal.attr('aria-hidden') === 'false';
      if (!isOpen) {
        return;
      }
      if ($modal.find('.modal__container:visible').length > 0 || $modal.is(':visible')) {
        hasVisible = true;
      }
    });
    return hasVisible;
  }

  function rp_reset_stuck_modal_state() {
    if (!rp_has_rpress_interactive_ui()) {
      return;
    }

    var $serviceModal = $('#rpressDateTime');
    var $itemModal = $('#rpressModal');
    var $modals = $serviceModal.add($itemModal);
    var $overlays = $('.modal__overlay, .micromodal-overlay, .modal-overlay');
    var modalVisible = rp_has_visible_open_modal($modals);
    var hasStaleOpenState = $modals.filter(function () {
      var $modal = $(this);
      return (
        $modal.hasClass('is-open') ||
        $modal.attr('aria-hidden') === 'false' ||
        $modal.hasClass('show-service-options') ||
        $modal.hasClass('show-order-details')
      );
    }).length > 0;
    var bodyLocked = $('body').hasClass('modal-open') || $('body').css('overflow') === 'hidden' || $('html').css('overflow') === 'hidden';

    // If no modal is actually visible, force-clear stale overlays/locks.
    if (!modalVisible && (hasStaleOpenState || $overlays.length > 0 || bodyLocked)) {
      $modals
        .removeClass('is-open loading show-service-options show-order-details rpress-order-details-context')
        .attr('aria-hidden', 'true');

      $('html, body')
        .removeClass('modal-open')
        .css('overflow', '');
    }
  }

  rp_reset_stuck_modal_state();
  setTimeout(rp_reset_stuck_modal_state, 200);
  setTimeout(rp_reset_stuck_modal_state, 600);

  $(document).on('rpress_checked_slots rp-checkout-update-service-option', function () {
    setTimeout(rp_reset_stuck_modal_state, 100);
  });

  function rp_fix_footer_click_intercept() {
    var footer = document.getElementById('site-footer');
    if (!footer) {
      return;
    }

    var selectors = [
      '#editDateTime',
      '.rpress-category-link',
      '.rpress-checkout-cart',
      '.rpress_go_to_checkout',
      '.rpress-cart .rpress_checkout a',
      '#rpress_purchase_form input[type="text"]',
      '#rpress_checkout_wrap'
    ];

    var candidate = null;
    for (var i = 0; i < selectors.length; i++) {
      var node = document.querySelector(selectors[i]);
      if (!node) {
        continue;
      }
      var rect = node.getBoundingClientRect();
      if (rect.width > 0 && rect.height > 0) {
        candidate = node;
        break;
      }
    }

    if (!candidate) {
      return;
    }

    var r = candidate.getBoundingClientRect();
    var hit = document.elementFromPoint(r.left + (r.width / 2), r.top + (r.height / 2));
    if (hit && (hit === footer || footer.contains(hit))) {
      var main = document.querySelector('main, #content, .site-main');
      if (main) {
        main.style.position = 'relative';
        main.style.zIndex = '3';
      }
      footer.style.position = 'relative';
      footer.style.zIndex = '1';
    }
  }

  rp_fix_footer_click_intercept();
  setTimeout(rp_fix_footer_click_intercept, 120);
  $(window).on('resize.rpFooterFix load.rpFooterFix', rp_fix_footer_click_intercept);
  $(document).ajaxComplete(function () {
    setTimeout(rp_fix_footer_click_intercept, 60);
  });

  // Takes a cart AJAX response (3.5.1: the bar shows the food subtotal and the
  // number of dishes), or the older ( total, quantity ) pair.
  function rp_update_mobile_cart_summary(total, quantity) {
    if (total && typeof total === 'object') {
      var r = total;
      total = r.subtotal || r.total;
      quantity = (typeof r.item_count !== 'undefined') ? r.item_count : r.cart_quantity;
    }
    var parsedQty = parseInt(quantity, 10);
    if (isNaN(parsedQty) || parsedQty < 0) {
      parsedQty = 0;
    }

    var formattedTotal = (typeof total === 'string' && total.length)
      ? total
      : rp_format_currency_value(0);

    $('.rp-mb-price').text(formattedTotal);
    $('.rp-mb-quantity').text(parsedQty);
    if (typeof rp_scripts !== 'undefined' && rp_scripts.item_added_to_cart) {
      $('.rp-mb-quantity-label').text(parsedQty === 1 ? rp_scripts.item_added_to_cart : rp_scripts.items_added_to_cart);
    }
    $('span.rpress-cart-quantity').text(parsedQty);
    if (typeof rp_scripts !== 'undefined' && rp_scripts.cart_item_one) {
      $('.rpress-cart-quantity-label').text(parsedQty === 1 ? rp_scripts.cart_item_one : rp_scripts.cart_item_many);
    }

    var hasItems = parsedQty > 0;
    if (hasItems) {
      $('.rpress-mobile-cart-icons').css('display', 'flex');
      $('.rpress.item-order').show();
    } else {
      $('.rpress-mobile-cart-icons').hide();
    }

    $('.container-actionmenu').toggleClass('cart-has-items', hasItems);
  }

  function rp_refresh_sidebar_cart_summary(summaryHtml) {
    var $summaryTarget = $('.rpress-cart-summary-area').first();
    if ($summaryTarget.length) {
      $summaryTarget.html((typeof summaryHtml === 'string') ? summaryHtml : '');
      return;
    }

    var $cart = $('ul.rpress-cart');
    if (!$cart.length) {
      return;
    }

    $cart.find('div.rpress-cart-total-wrap, li.cart_item.rpress_checkout, li.cart_item.rpress_subtotal, li.cart_item.rpress_cart_tax, li.cart_item.rpress_user_discount, li.cart_item.rpress_cart_fee, li.cart_item.rpress_total, li.rpress-delivery-fee')
      .remove();

    if (typeof summaryHtml === 'string' && summaryHtml.length) {
      $cart.append(summaryHtml);
    }
  }

  function rp_get_first_field_value($scope, selectors) {
    var $root = ($scope && $scope.length) ? $scope : $(document);
    var value = '';
    var $fields = $root.find(selectors);

    $fields.filter(':visible').each(function () {
      value = ($(this).val() || '').toString().trim();
      return !value;
    });

    if (value) {
      return value;
    }

    $fields.each(function () {
      value = ($(this).val() || '').toString().trim();
      return !value;
    });

    if (!value && $root[0] !== document) {
      $fields = $(selectors);

      $fields.filter(':visible').each(function () {
        value = ($(this).val() || '').toString().trim();
        return !value;
      });

      if (value) {
        return value;
      }

      $fields.each(function () {
        value = ($(this).val() || '').toString().trim();
        return !value;
      });
    }

    return value;
  }

  function rp_encode_cookie_value(value) {
    if (!value) {
      return '';
    }

    try {
      return encodeURIComponent(decodeURIComponent(String(value).replace(/\+/g, '%20')));
    } catch (error) {
      return encodeURIComponent(String(value));
    }
  }

  function rp_persist_delivery_context_for_update($scope, response, serviceType) {
    if (String(serviceType || '').toLowerCase() !== 'delivery') {
      return;
    }

    response = response || {};
    var expireTime = rp_scripts.expire_cookie_time;
    var deliveryZip = response.delivery_zip || rp_get_first_field_value(
      $scope,
      'input[id="rp_delivery_zone"], input[name="rp_delivery_zone"], #rpress-postcode, #rpress_postcode, input[name="rpress_postcode"]'
    );
    var deliveryLocation = response.delivery_location || response.delivery_address || rp_get_first_field_value(
      $scope,
      'input[id="rp_delivery_location"], input[name="rp_delivery_location"], #rpress-delivery-address, input[name="rpress_delivery_address"]'
    );
    var deliveryLatLng = response.delivery_latlng || rp_get_first_field_value(
      $scope,
      'input[id="rp_delivery_latllng"], input[name="rp_delivery_latllng"]'
    );
    var branchId = response.branch || response.branch_id || rp_get_first_field_value(
      $scope,
      'select[name="branch"], #rp-location, #rpress_location, input[name="rpress_location"]:checked, input[name="rpress_location_pickup"]:checked'
    );

    if (deliveryZip) {
      rp_setCookie('delivery_zip', deliveryZip, expireTime);
    }

    if (deliveryLocation) {
      var encodedLocation = rp_encode_cookie_value(deliveryLocation);
      rp_setCookie('delivery_location', encodedLocation, expireTime);
      rp_setCookie('delivery_address', encodedLocation, expireTime);
    }

    if (deliveryLatLng) {
      rp_setCookie('delivery_latlng', deliveryLatLng, expireTime);
    }

    if (branchId) {
      rp_setCookie('branch', branchId, expireTime);
      rp_setCookie('rpress_chosen_location_id', branchId, expireTime);
    }
  }

  function rp_decode_cookie_value(value) {
    if (!value) {
      return '';
    }

    try {
      return decodeURIComponent(String(value).replace(/\+/g, '%20')).trim();
    } catch (error) {
      return String(value).trim();
    }
  }

  function rp_is_delivery_fee_extension_active() {
    return typeof window.DeliveryFeeVars !== 'undefined' && window.DeliveryFeeVars !== null;
  }

  function rp_is_old_ui_delivery_context_invalid(serviceType, $scope) {
    if (!rp_is_old_ui_ux_enabled()) {
      return false;
    }

    if (String(serviceType || '').toLowerCase() !== 'delivery') {
      return false;
    }

    if (!rp_is_delivery_fee_extension_active()) {
      return false;
    }

    if (!rp_has_valid_delivery_fee_context(serviceType, $scope)) {
      return true;
    }

    return String(window.rpDeliveryFeeValidationState || '') === 'invalid';
  }

  function rp_has_valid_delivery_fee_context(serviceType, $scope) {
    if (String(serviceType || '').toLowerCase() !== 'delivery') {
      return true;
    }

    if (!rp_is_delivery_fee_extension_active()) {
      return true;
    }

    var method = String((window.DeliveryFeeVars.delivery_fee_method || 'zip_based')).toLowerCase();
    var $context = ($scope && $scope.length) ? $scope : $(document);

    var deliveryZip = rp_get_first_field_value(
      $context,
      'input[id="rp_delivery_zone"], input[name="rp_delivery_zone"], #rpress-postcode, #rpress_postcode, input[name="rpress_postcode"]'
    ) || rp_decode_cookie_value(rp_getCookie('delivery_zip'));

    var deliveryLocation = rp_get_first_field_value(
      $context,
      'input[id="rp_delivery_location"], input[name="rp_delivery_location"], #rpress-delivery-address, input[name="rpress_delivery_address"]'
    ) || rp_decode_cookie_value(rp_getCookie('delivery_location')) || rp_decode_cookie_value(rp_getCookie('delivery_address'));

    if (method === 'location_based') {
      return !!deliveryLocation;
    }

    return !!deliveryZip;
  }

  function rp_get_delivery_fee_context_error(serviceType) {
    if (String(serviceType || '').toLowerCase() !== 'delivery') {
      return '';
    }

    var method = String((window.DeliveryFeeVars && window.DeliveryFeeVars.delivery_fee_method) || 'zip_based').toLowerCase();
    if (method === 'location_based') {
      return (window.DeliveryFeeVars && (window.DeliveryFeeVars.error_empty_address || window.DeliveryFeeVars.error_invalid_location)) || (window.rp_scripts && window.rp_scripts.enter_your_location) || 'Please enter your location';
    }

    return (window.DeliveryFeeVars && window.DeliveryFeeVars.error_empty_zip) || (window.rp_scripts && window.rp_scripts.enter_your_zip) || 'Please enter your zip/postal code';
  }

  function rp_open_legacy_service_options_modal(fooditemId) {
    if (!$('#rpressModal').length || !rp_scripts || !rp_scripts.ajaxurl || !rp_scripts.service_type_nonce) {
      return false;
    }

    $('#rpressModal')
      .addClass('show-service-options')
      .removeClass('rpress-delivery-options rpress-food-options checkout-error');

    $.ajax({
      type: "POST",
      data: {
        action: 'rpress_show_delivery_options',
        fooditem_id: fooditemId || '',
        security: rp_scripts.service_type_nonce
      },
      dataType: "json",
      url: rp_scripts.ajaxurl,
      success: function (response) {
        if (!response || !response.data) {
          return;
        }

        var $modal = $('#rpressModal');
        if (fooditemId) {
          $modal.attr('data-pending-fooditem-id', fooditemId);
          $modal.attr('data-service-modal-context', 'add-to-cart');
        }
        $modal.find('.modal-title').html(response.data.html_title || '');
        $modal.find('.modal-body').html(response.data.html || '');
        if (typeof window.rp_prepare_old_ui_modal_selection === 'function') {
          window.rp_prepare_old_ui_modal_selection($modal.find('.modal-body'));
        }
        MicroModal.show('rpressModal', {
          disableScroll: true
        });
        $(document.body).trigger('opened_service_options', [response.data]);
      }
    });

    return true;
  }

  function rp_get_delivery_change_helper_html() {
    if (!rp_is_old_ui_ux_enabled()) {
      return '';
    }

    var helpLabel = (typeof rp_scripts !== 'undefined' && rp_scripts.delivery_address_help) ? rp_scripts.delivery_address_help : 'Delivery address help';
    var helpTooltip = (typeof rp_scripts !== 'undefined' && rp_scripts.change_service_tooltip) ? rp_scripts.change_service_tooltip : 'Change service type, date and time';
    return '' +
      '<span class="rp-delivery-change-helper">' +
      '<span class="rp-delivery-change-tooltip-icon" tabindex="0" aria-label="' + helpLabel + '">?</span>' +
      '<span class="rp-delivery-change-tooltip-text">' + helpTooltip + '</span>' +
      '</span>';
  }

  function rp_ensure_order_details_modal() {
    var $modal = $('#rpressModal').first();
    if ($modal.length) {
      return $modal;
    }

    var modalHtml = [
      '<div class="modal micromodal-slide" id="rpressModal" aria-hidden="true">',
      '  <div class="modal__overlay" tabindex="-1" data-micromodal-close>',
      '    <div class="modal__container modal-content" role="dialog" aria-modal="true" aria-labelledby="rpressModal-title">',
      '      <header class="modal__header modal-header">',
      '        <h2 id="rpressModal-title" class="modal__title modal-title"></h2>',
      '        <button class="modal__close" aria-label="' + ((typeof rp_scripts !== 'undefined' && rp_scripts.close_modal) ? rp_scripts.close_modal : 'Close modal') + '" data-micromodal-close></button>',
      '      </header>',
      '      <main class="modal__content modal-body"></main>',
      '    </div>',
      '  </div>',
      '</div>'
    ].join('');

    $('body').append(modalHtml);
    return $('#rpressModal').first();
  }

  // Show order details on popup
  $(document)
    .on('click', '.rpress-view-order-btn', function (e) {
      e.preventDefault();
      var self = $(this);
      var $modal = rp_ensure_order_details_modal();
      if (!$modal.length) {
        return;
      }
      var isDashboardOrHistory = self.closest('.user-dashboard-wrapper, #rpress_user_history').length > 0;
      var action = 'rpress_show_order_details';
      var order_id = self.attr('data-order-id');
      var data = {
        action: action,
        order_id: order_id,
        security: rp_scripts.order_details_nonce
      };
      $modal
        .addClass('show-order-details');
      if (isDashboardOrHistory) {
        $modal.addClass('rpress-order-details-context');
      } else {
        $modal.removeClass('rpress-order-details-context');
      }
      $.ajax({
        type: "POST",
        data: data,
        dataType: "json",
        url: rp_scripts.ajaxurl,
        beforeSend: (jqXHR, object) => {
          self.addClass('rp-loading');
          self.find('.rp-ajax-toggle-text')
            .addClass('rp-text-visibility');
        },
        complete: (jqXHR, object) => {
          self.removeClass('rp-loading');
          self.find('.rp-ajax-toggle-text')
            .removeClass('rp-text-visibility');
        },
        success: function (response) {
          if (!response || response.success !== true || !response.data || typeof response.data.html !== 'string') {
            return;
          }
          $modal.find('.modal__container')
            .html(response.data.html);
          if (typeof MicroModal !== 'undefined' && typeof MicroModal.show === 'function') {
            MicroModal.show('rpressModal', {
              disableScroll: true
            });
          } else {
            $modal
              .addClass('is-open')
              .attr('aria-hidden', 'false');
            $('html, body')
              .addClass('modal-open')
              .css('overflow', 'hidden');
          }
        },
        error: function () {
          $modal.removeClass('show-order-details rpress-order-details-context');
        }
      })
    });
  $(document).on('click', '#rpressModal.show-order-details .modal__close', function (e) {
    e.preventDefault();
    if (typeof MicroModal !== 'undefined' && typeof MicroModal.close === 'function') {
      MicroModal.close('rpressModal');
    } else {
      $('#rpressModal')
        .removeClass('is-open show-order-details rpress-order-details-context')
        .attr('aria-hidden', 'true');
      $('html, body')
        .removeClass('modal-open')
        .css('overflow', '');
    }
  });
  // Sticky category menu on mobile
  $(window)
    .resize(function () {
      if ($(window)
        .width() > 769) {
        $('.sticky-sidebar.cat-lists')
          .removeClass('rp-mobile-cat');
      } else {
        $('.sticky-sidebar.cat-lists')
          .addClass('rp-mobile-cat');
      }
    })
    .resize();
  // Hide Mneu on Click Float Cart
  $(document)
    .on('click', '.rpress-category-item', function () {
      $('.rp-mb-cat-ft-btn')
        .click();
    });
  // Hide Mneu on Click Items
  $(document)
    .on('click', '.rpress-mobile-cart-icons', function () {
      $('.rp-cat-overlay')
        .click();
    });
  // RP Hide overlay
  $(document)
    .on('click', '.rp-cat-overlay', function () {
      $('.rp-mb-cat-ft-btn')
        .click();
    });
  // Toggel mobile category menu
  $('.rp-mb-cat-ft-btn')
    .on('click', function () {
      $('.rp-mb-cat-ft-btn')
        .toggleClass('rp-close-menu');
      $('.sticky-sidebar.cat-lists')
        .toggleClass('rp-hide');
      $('body')
        .toggleClass('rp-cat-no-scroll');
      if ($('.sticky-sidebar.cat-lists')
        .hasClass('rp-hide'))
        $('body')
          .append('<div class="rp-cat-overlay"></div>');
      else
        $('.rp-cat-overlay')
          .remove();
    });
  $('.rp-mb-cat-ft-btn')
    .click(function () {
      $('.rp-mobile-cat')
        .toggle('fast');
      if ($(this)
        .hasClass('rp-close-menu')) {
        $('.rp-mb-cat-txt')
          .html(`<i class="fa fa-cutlery" aria-hidden="true"></i> ${rpress_scripts.close}`);
      } else {
        $('.rp-mb-cat-txt')
          .html(`<i class="fa fa-cutlery" aria-hidden="true"></i> ${rpress_scripts.menu}`);
      }
    });
  //Remove loading from modal
  $('#rpressModal')
    .removeClass('loading');
  //Remove service options from modal
  $('#rpressModal')
    .removeClass('show-service-options');
  $('#rpressModal')
    .removeClass('minimum-order-notice');
  $('#rpressModal')
    .on('hidden.bs.modal', function () {
      $('#rpressModal')
        .removeClass('show-service-options');
      $('#rpressModal')
        .removeClass('minimum-order-notice');
    });
  var ServiceType = rp_scripts.service_options;
  if (ServiceType == 'delivery_and_pickup') {
    ServiceType = 'delivery';
  }
  function rp_get_active_service_time_select($scope, preferredServiceType) {
    var $root = ($scope && $scope.length) ? $scope : $(document);
    var serviceType = (preferredServiceType || '')
      .toLowerCase();
    var $select = $();

    if (serviceType) {
      $select = $root.find('.delivery-settings-wrapper#nav-' + serviceType + ' .rpress-hrs')
        .first();
      if ($select.length) {
        return $select;
      }

      // Service pane exists but does not render a time selector (for example closed service).
      // Do not fall back to another service selector in this case.
      if ($root.find('.delivery-settings-wrapper#nav-' + serviceType).length) {
        return $select;
      }
    }

    $select = $root.find('.delivery-settings-wrapper.active .rpress-hrs')
      .first();
    if ($select.length) {
      return $select;
    }

    $select = $root.find('.delivery-settings-wrapper.show .rpress-hrs')
      .first();
    if ($select.length) {
      return $select;
    }

    $select = $root.find('.delivery-settings-wrapper:visible .rpress-hrs')
      .first();
    if ($select.length) {
      return $select;
    }

    return $root.find('#rpress-delivery-hours, .rpress-hrs')
      .first();
  }
  function rp_restore_service_time_select($select, serviceTime, allowFallbackSelection) {
    if (!$select || !$select.length) {
      return '';
    }

    var requestedTime = (serviceTime || '')
      .trim();
    var selectedValue = '';
    var shouldFallback = (allowFallbackSelection !== false);

    if (requestedTime && $select.find('option[value="' + requestedTime + '"]').length) {
      selectedValue = requestedTime;
    } else if (requestedTime) {
      var $matchingOption = $select.find('option')
        .filter(function () {
          return $(this)
            .text()
            .trim() === requestedTime;
        })
        .first();
      if ($matchingOption.length) {
        selectedValue = $matchingOption.val();
      }
    }

    if (!selectedValue) {
      var currentSelectedTime = ($select.val() || '')
        .toString()
        .trim();
      if (currentSelectedTime && $select.find('option[value="' + currentSelectedTime + '"]').length) {
        selectedValue = currentSelectedTime;
      }
    }

    if (!selectedValue && shouldFallback) {
      var $firstSelectableOption = $select.find('option')
        .filter(function () {
          var optionValue = ($(this)
            .val() || '')
            .toString()
            .trim();
          return optionValue !== '' && !$(this)
            .prop('disabled');
        })
        .first();

      if (!$firstSelectableOption.length) {
        $firstSelectableOption = $select.find('option')
          .first();
      }

      selectedValue = $firstSelectableOption.val() || '';
    }

    $select.val(selectedValue || '');

    return selectedValue;
  }
  function rp_restore_service_date_select($select, serviceDate, allowFallbackSelection) {
    if (!$select || !$select.length) {
      return '';
    }

    var requestedDate = (serviceDate || '')
      .toString()
      .trim();
    var selectedValue = '';
    var shouldFallback = (allowFallbackSelection !== false);

    if (requestedDate && $select.find('option[value="' + requestedDate + '"]').length) {
      selectedValue = requestedDate;
    } else if (requestedDate) {
      var $matchingOption = $select.find('option')
        .filter(function () {
          return ($(this)
            .text() || '')
            .toString()
            .trim() === requestedDate;
        })
        .first();
      if ($matchingOption.length) {
        selectedValue = $matchingOption.val();
      }
    }

    if (!selectedValue) {
      var currentSelectedDate = ($select.val() || '')
        .toString()
        .trim();
      if (currentSelectedDate && $select.find('option[value="' + currentSelectedDate + '"]').length) {
        selectedValue = currentSelectedDate;
      }
    }

    if (!selectedValue && shouldFallback) {
      var $firstSelectableOption = $select.find('option')
        .filter(function () {
          var optionValue = ($(this)
            .val() || '')
            .toString()
            .trim();
          return optionValue !== '' && !$(this)
            .prop('disabled');
        })
        .first();

      if (!$firstSelectableOption.length) {
        $firstSelectableOption = $select.find('option')
          .first();
      }

      selectedValue = ($firstSelectableOption.val() || '')
        .toString()
        .trim();
    }

    $select.val(selectedValue || '');

    // Core's own date select: if the restored date isn't the one the time list
    // was loaded for (the customer changed it, then cancelled), reload the times.
    if ($select.hasClass('rpress-service-date-select')) {
      var $timesFor = $select.closest('.delivery-settings-wrapper').find('.rpress-hrs[data-times-date]').first();
      if ($timesFor.length && String($timesFor.attr('data-times-date')) !== String(selectedValue || '')) {
        $select.trigger('change');
      }
    }

    return selectedValue;
  }
  function rp_remove_select_placeholder($select) {
    if (!$select || !$select.length) {
      return;
    }
    $select.find('option[data-rp-placeholder="1"]').remove();
  }
  function rp_prepare_old_ui_modal_selection($scope, preferredServiceType) {
    if (!rp_is_old_ui_ux_enabled()) {
      return;
    }

    var $root = ($scope && $scope.length) ? $scope : $(document);
    var selectedServiceType = (preferredServiceType || rp_getCookie('service_type') || '')
      .toString()
      .trim()
      .toLowerCase();
    var selectedServiceDate = (rp_getCookie('service_date') || rp_getCookie('delivery_date') || '')
      .toString()
      .trim();
    var selectedServiceTime = (rp_getCookie('service_time') || rp_getCookie('service_time_text') || '')
      .toString()
      .trim();
    var requiresServiceChoice = $root.find('#rpressdeliveryTab .single-service-selected').length > 1;

    if (!selectedServiceType && requiresServiceChoice) {
      selectedServiceType = rp_get_active_service_type(
        $root,
        (rp_scripts && rp_scripts.default_service) ? rp_scripts.default_service : 'delivery'
      );

      if (!selectedServiceType) {
        var $firstServiceTab = $root.find('#rpressdeliveryTab .single-service-selected')
          .first();
        if ($firstServiceTab.length) {
          selectedServiceType = String($firstServiceTab.data('service-type') || '')
            .toLowerCase();
        }
      }
    }

    if (selectedServiceType) {
      rp_sync_service_ui_state($root, selectedServiceType, false);
    }

    $root.find('.rpress_get_delivery_dates').each(function () {
      var $dateSelect = $(this);
      rp_remove_select_placeholder($dateSelect);
      rp_restore_service_date_select($dateSelect, selectedServiceDate, true);
    });

    $root.find('.delivery-settings-wrapper').each(function () {
      var $pane = $(this);
      var paneServiceType = String($pane.attr('id') || '')
        .replace(/^nav-/, '')
        .toLowerCase();

      $pane.find('.rpress-hrs').each(function () {
        var $timeSelect = $(this);
        if (rp_is_service_time_hidden(paneServiceType)) {
          return;
        }
        rp_remove_select_placeholder($timeSelect);
        rp_restore_service_time_select($timeSelect, selectedServiceTime, true);
      });
    });
  }
  function rp_is_service_time_hidden(serviceType) {
    var normalizedServiceType = String(serviceType || '')
      .toLowerCase();
    if (!window.rp_otil_vars) {
      return false;
    }

    return (
      (normalizedServiceType === 'pickup' && window.rp_otil_vars.disable_pickup_time === '1') ||
      (normalizedServiceType === 'delivery' && window.rp_otil_vars.disable_delivery_time === '1')
    );
  }
  function rp_get_asap_fallback_time(serviceType) {
    var normalizedServiceType = String(serviceType || '')
      .toLowerCase();
    var fallbackTime = 'ASAP';

    if (normalizedServiceType === 'pickup' && window.rp_otil_vars && window.rp_otil_vars.pickup_asap_text) {
      fallbackTime += ' ' + window.rp_otil_vars.pickup_asap_text;
    } else if (normalizedServiceType === 'delivery' && window.rp_otil_vars && window.rp_otil_vars.delivery_asap_text) {
      fallbackTime += ' ' + window.rp_otil_vars.delivery_asap_text;
    }

    return fallbackTime;
  }

  function rp_is_date_like_text(value) {
    return /^\d{1,4}([./-])\d{1,2}\1\d{1,4}$/.test(
      (value || '')
        .toString()
        .trim()
    );
  }

  function rp_get_active_service_closed_message($scope, serviceType) {
    var normalizedServiceType = String(serviceType || '')
      .toLowerCase();
    var $root = ($scope && $scope.length) ? $scope : $(document);
    var selectors = [];

    if (normalizedServiceType) {
      selectors = selectors.concat([
        '.delivery-settings-wrapper#nav-' + normalizedServiceType + '.active.show .rpress-service-closed-message .rpress-closed-message-text',
        '.delivery-settings-wrapper#nav-' + normalizedServiceType + '.active.show .rpress-service-closed-message',
        '.delivery-settings-wrapper#nav-' + normalizedServiceType + ' .rpress-service-closed-message .rpress-closed-message-text',
        '.delivery-settings-wrapper#nav-' + normalizedServiceType + ' .rpress-service-closed-message',
        '.rpress-service-closed-message[data-service-type="' + normalizedServiceType + '"] .rpress-closed-message-text',
        '.rpress-service-closed-message[data-service-type="' + normalizedServiceType + '"]'
      ]);
    }

    selectors = selectors.concat([
      '.delivery-settings-wrapper.active.show .rpress-service-closed-message .rpress-closed-message-text',
      '.delivery-settings-wrapper.active.show .rpress-service-closed-message'
    ]);

    for (var i = 0; i < selectors.length; i++) {
      var message = $root.find(selectors[i])
        .first()
        .text()
        .trim();
      if (!message && !$root.is(document)) {
        message = $(document)
          .find(selectors[i])
          .first()
          .text()
          .trim();
      }
      if (message && !rp_is_date_like_text(message)) {
        return message;
      }
    }

    return '';
  }

  function rp_update_inline_service_display(selection, oldUiUxEnabled) {
    if (!selection) {
      return;
    }

    var $deliveryDate = $('#deliveryDate');
    var $deliveryTime = $('#deliveryTime');
    var $summaryWrap = $deliveryDate.closest('.rpress_order-address-wrap');

    if (selection.serviceClosedMessage) {
      $summaryWrap.addClass('rpress-store-closed-inline');
      $deliveryDate
        .addClass('rp-store-timing-notice rpress-closed-summary-text')
        .text(selection.serviceClosedMessage);
      $deliveryTime.text('');
      return;
    }

    $summaryWrap.removeClass('rpress-store-closed-inline');
    $deliveryDate.removeClass('rp-store-timing-notice rpress-closed-summary-text');

    if (selection.serviceDateText && (!oldUiUxEnabled || rp_getCookie('service_date') || rp_getCookie('delivery_date'))) {
      $deliveryDate.text(selection.serviceDateText);
    }
    if (selection.serviceTimeText && (!oldUiUxEnabled || rp_getCookie('service_time') || rp_getCookie('service_time_text'))) {
      $deliveryTime.text(selection.serviceTimeText);
    }
  }

  function rp_apply_service_defaults($scope, preferredServiceType, persistCookies, requireExplicitSelection, preferCurrentSelection) {
    var shouldPersistCookies = (persistCookies !== false);
    var enforceManualSelection = (requireExplicitSelection === true);
    var shouldPreferCurrentSelection = (preferCurrentSelection === true);
    var $root = ($scope && $scope.length) ? $scope : $(document);
    var serviceType = rp_get_active_service_type($root, preferredServiceType);
    serviceType = rp_sync_service_ui_state($root, serviceType, shouldPersistCookies) || serviceType;

    var requestedServiceDate = (rp_getCookie('service_date') || rp_getCookie('delivery_date') || '')
      .toString()
      .trim();
    var requestedServiceDateText = (rp_getCookie('delivery_date') || '')
      .toString()
      .trim();
    if (requestedServiceDateText && !/\d/.test(requestedServiceDateText)) {
      requestedServiceDateText = '';
    }
    var $activeDateSelect = rp_get_active_service_date_select($root, serviceType);
    var serviceDate = '';
    var serviceDateText = '';
    var serviceClosedMessage = rp_get_active_service_closed_message($root, serviceType);

    if (shouldPreferCurrentSelection && $activeDateSelect.length) {
      requestedServiceDate = ($activeDateSelect.val() || '')
        .toString()
        .trim();
    }

    if ($activeDateSelect.length) {
      serviceDate = rp_restore_service_date_select(
        $activeDateSelect,
        requestedServiceDate,
        !enforceManualSelection
      );
      serviceDateText = ($activeDateSelect.find('option:selected')
        .text() || '')
        .toString()
        .trim();
    } else if (!serviceClosedMessage) {
      serviceDate = requestedServiceDate;
      serviceDateText = requestedServiceDateText || requestedServiceDate;
    }

    if (!$activeDateSelect.length && !serviceDateText && !serviceClosedMessage) {
      var fallbackDateText = ($('#deliveryDate').first().text() || '')
        .toString()
        .trim()
        .replace(/,\s*$/, '');
      if (fallbackDateText) {
        serviceDateText = fallbackDateText;
      }
    }

    if (serviceDate && shouldPersistCookies) {
      rp_setCookie('service_date', serviceDate, rp_scripts.expire_cookie_time);
      if (!serviceClosedMessage) {
        rp_setCookie('delivery_date', serviceDateText || serviceDate, rp_scripts.expire_cookie_time);
      }
    }

    var requestedServiceTime = (rp_getCookie('service_time') || rp_getCookie('service_time_text') || '')
      .toString()
      .trim();
    var $activeTimeSelect = rp_get_active_service_time_select($root, serviceType);
    var serviceTime = '';
    var serviceTimeText = '';
    var isServiceTimeHidden = rp_is_service_time_hidden(serviceType);

    if (shouldPreferCurrentSelection && $activeTimeSelect.length) {
      requestedServiceTime = ($activeTimeSelect.val() || '')
        .toString()
        .trim();
    }

    if (isServiceTimeHidden) {
      if (!serviceClosedMessage || $activeDateSelect.length) {
        serviceTime = rp_get_asap_fallback_time(serviceType);
        serviceTimeText = serviceTime;
      }
    } else if ($activeTimeSelect.length) {
      serviceTime = rp_restore_service_time_select(
        $activeTimeSelect,
        requestedServiceTime,
        !enforceManualSelection
      );
      serviceTimeText = ($activeTimeSelect.find('option:selected')
        .text() || '')
        .toString()
        .trim();
    } else if (!serviceClosedMessage) {
      serviceTime = requestedServiceTime;
      serviceTimeText = requestedServiceTime;
    }

    if (!$activeTimeSelect.length && !serviceClosedMessage) {
      var fallbackTimeText = ($('#deliveryTime').first().text() || '')
        .toString()
        .trim();
      if (fallbackTimeText) {
        serviceTimeText = fallbackTimeText;
      }
    }

    if (serviceTime && shouldPersistCookies) {
      rp_setCookie('service_time', serviceTime, rp_scripts.expire_cookie_time);
      rp_setCookie('service_time_text', serviceTimeText || serviceTime, rp_scripts.expire_cookie_time);
    }

    return {
      serviceType: serviceType,
      serviceDate: serviceDate,
      serviceDateText: serviceClosedMessage || serviceDateText,
      serviceClosedMessage: serviceClosedMessage,
      serviceTime: serviceTime,
      serviceTimeText: serviceTimeText
    };
  }
  function rp_get_active_service_type($scope, fallbackServiceType) {
    var $root = ($scope && $scope.length) ? $scope : $(document);
    var serviceType = '';
    var $activeServiceTab = $root.find('#rpressdeliveryTab .single-service-selected[aria-selected="true"]')
      .first();

    if (!$activeServiceTab.length) {
      $activeServiceTab = $root.find('#rpressdeliveryTab .nav-item.active .single-service-selected')
        .first();
    }

    if (!$activeServiceTab.length) {
      $activeServiceTab = $root.find('#rpressdeliveryTab .single-service-selected.active')
        .first();
    }

    if ($activeServiceTab.length) {
      serviceType = String($activeServiceTab.data('service-type') || '')
        .toLowerCase();
    }

    if (!serviceType) {
      var $activeServicePane = $root.find('.delivery-settings-wrapper.active[id^="nav-"], .delivery-settings-wrapper.show[id^="nav-"]')
        .first();
      if ($activeServicePane.length) {
        serviceType = String($activeServicePane.attr('id') || '')
          .replace(/^nav-/, '')
          .toLowerCase();
      }
    }

    if (!serviceType) {
      var $serviceTabsWrapper = $root.find('.rpress-tabs-wrapper.service-option-delivery, .rpress-tabs-wrapper.service-option-pickup')
        .first();
      if ($serviceTabsWrapper.length) {
        if ($serviceTabsWrapper.hasClass('service-option-delivery')) {
          serviceType = 'delivery';
        } else if ($serviceTabsWrapper.hasClass('service-option-pickup')) {
          serviceType = 'pickup';
        }
      }
    }

    if (!serviceType) {
      serviceType = String(
        fallbackServiceType || rp_getCookie('service_type') || rp_scripts.default_service || 'delivery'
      )
        .toLowerCase();
    }

    if (serviceType !== 'delivery' && serviceType !== 'pickup') {
      serviceType = 'delivery';
    }

    return serviceType;
  }
  function rp_sync_service_ui_state($scope, serviceType, persistCookie) {
    var normalizedServiceType = String(serviceType || '')
      .toLowerCase();

    if (normalizedServiceType !== 'delivery' && normalizedServiceType !== 'pickup') {
      return '';
    }

    var $root = ($scope && $scope.length) ? $scope : $(document);
    var $wrappers = $root.find('.rpress-tabs-wrapper');

    if (!$wrappers.length && $root.hasClass('rpress-tabs-wrapper')) {
      $wrappers = $root;
    }

    $wrappers.each(function () {
      var $wrapper = $(this);
      var $serviceTab = $wrapper.find('#rpressdeliveryTab .single-service-selected[data-service-type="' + normalizedServiceType + '"]')
        .first();

      $wrapper.removeClass('service-option-delivery service-option-pickup')
        .addClass('service-option-' + normalizedServiceType);

      if ($serviceTab.length) {
        $wrapper.find('#rpressdeliveryTab .nav-item').removeClass('active');
        $wrapper.find('#rpressdeliveryTab .single-service-selected')
          .removeClass('active')
          .attr('aria-selected', 'false');

        $serviceTab
          .addClass('active')
          .attr('aria-selected', 'true');
        $serviceTab.closest('.nav-item').addClass('active');

        var targetPane = $serviceTab.attr('href');
        if (targetPane && targetPane.charAt(0) === '#') {
          $wrapper.find('.delivery-settings-wrapper').removeClass('active show');
          $wrapper.find(targetPane).addClass('active show');
        }

        if ($wrapper.closest('#rpressModal').length) {
          var $activePane = $wrapper.find('.delivery-settings-wrapper#nav-' + normalizedServiceType).first();
          var $updateBtn = $wrapper.find('.rpress-delivery-opt-update');
          if ($activePane.length && $updateBtn.length) {
            var paneHasClosedMsg = $activePane.find('.rpress-service-closed-message').length > 0;
            var paneHasTimeSelect = $activePane.find('.rpress-hrs').length > 0;
            var paneHasDateSelect = $activePane.find('.rpress_get_delivery_dates').length > 0;
            var isPaneClosed = paneHasClosedMsg && !paneHasTimeSelect && (!paneHasDateSelect || !rp_is_service_time_hidden(normalizedServiceType));
            $updateBtn.prop('hidden', isPaneClosed).toggle(!isPaneClosed);
          }
        }

        var serviceHeadingLabel = ($serviceTab.find('.rpress-service-tab-label').first().text() || $serviceTab.text() || '')
          .toString()
          .trim();
        var $serviceHeading = $wrapper.find('.rpress-checkout-service-heading').first();
        if ($serviceHeading.length) {
          $serviceHeading
            .removeClass('is-service-delivery is-service-pickup')
            .addClass('is-service-' + normalizedServiceType);
          if (serviceHeadingLabel) {
            $serviceHeading.find('.rpress-checkout-service-heading-text')
              .text(serviceHeadingLabel);
          }
        }
      }
    });

    if (persistCookie !== false) {
      rp_setCookie('service_type', normalizedServiceType, rp_scripts.expire_cookie_time);
    }

    return normalizedServiceType;
  }
  function rp_sync_service_selection_cookies($scope, preferredServiceType) {
    var defaults = rp_apply_service_defaults($scope, preferredServiceType);
    if (!defaults.serviceTimeText) {
      defaults.serviceTimeText = ($('#deliveryTime')
        .first()
        .text() || '')
        .toString()
        .trim();
      if (defaults.serviceTimeText) {
        rp_setCookie('service_time_text', defaults.serviceTimeText, rp_scripts.expire_cookie_time);
      }
    }

    return defaults;
  }
  function rp_get_active_service_date_select($scope, preferredServiceType) {
    var $root = ($scope && $scope.length) ? $scope : $(document);
    var serviceType = (preferredServiceType || '')
      .toLowerCase();
    var $select = $();

    if (serviceType) {
      $select = $root.find('.delivery-settings-wrapper#nav-' + serviceType + ' .rpress_get_delivery_dates')
        .first();
      if ($select.length) {
        return $select;
      }
    }

    $select = $root.find('.delivery-settings-wrapper.active .rpress_get_delivery_dates')
      .first();
    if ($select.length) {
      return $select;
    }

    $select = $root.find('.delivery-settings-wrapper.show .rpress_get_delivery_dates')
      .first();
    if ($select.length) {
      return $select;
    }

    $select = $root.find('.delivery-settings-wrapper:visible .rpress_get_delivery_dates')
      .first();
    if ($select.length) {
      return $select;
    }

    return $root.find('.rpress_get_delivery_dates')
      .first();
  }
  // Expose helpers for other frontend blocks that execute in separate jQuery scopes.
  window.rp_get_active_service_type = rp_get_active_service_type;
  window.rp_sync_service_ui_state = rp_sync_service_ui_state;
  window.rp_sync_service_selection_cookies = rp_sync_service_selection_cookies;
  window.rp_get_active_service_time_select = rp_get_active_service_time_select;
  window.rp_restore_service_time_select = rp_restore_service_time_select;
  window.rp_restore_service_date_select = rp_restore_service_date_select;
  window.rp_apply_service_defaults = rp_apply_service_defaults;
  window.rp_update_inline_service_display = rp_update_inline_service_display;
  window.rp_is_service_time_hidden = rp_is_service_time_hidden;
  window.rp_is_old_ui_ux_enabled = rp_is_old_ui_ux_enabled;
  window.rp_clear_service_selection_cookies = rp_clear_service_selection_cookies;
  window.rp_clear_old_ui_service_cookies = rp_clear_old_ui_service_cookies;
  window.rp_prepare_old_ui_modal_selection = rp_prepare_old_ui_modal_selection;

  // When add button is hidden or in grid view, clicking a food card should behave like clicking add button.
  $(document).on('click', 'body.rpress-add-button-hidden .rpress-section .rpress_fooditem, .rpress_fooditems_grid .rpress_fooditem, .rpress-grid.rpress_fooditem', function (e) {
    var $target = $(e.target);
    if ($target.closest('a, button, input, select, textarea, label, .rpress_fooditem_buy_button, .rpress_purchase_submit_wrapper, .rpress_fooditem_quantity_wrapper, .rpress-thumbnail-popup').length) {
      return;
    }

    var $card = $(this);
    if ($card.hasClass('product_not_available')) {
      return;
    }

    var $addButton = $card.find('.rpress-add-to-cart')
      .first();

    if (!$addButton.length || $addButton.hasClass('rp-loading') || $addButton.prop('disabled')) {
      return;
    }

    e.preventDefault();
    $addButton.trigger('click');
  });

  // Add to Cart (delegated to support AJAX category filtering & dynamic grid rendering)
  $(document).on('click', '.rpress-add-to-cart', function (e) {
      e.preventDefault();
      var _self = $(this);
      var fooditem_id = _self.attr('data-fooditem-id');
      var oldUiUxEnabled = rp_is_old_ui_ux_enabled();
      var hasRequiredServiceContext = rp_get_storage_data();
      if (window.rpJustSelectedService) {
        window.rpJustSelectedService = false;
        hasRequiredServiceContext = true;
      }
      var $serviceTypeScope = $('.rpress-delivery-wrap .rpress-tabs-wrapper:visible').first();
      var activeServiceTypeForValidation = oldUiUxEnabled
        ? (rp_getCookie('service_type') || rp_scripts.default_service || 'delivery').toString().toLowerCase()
        : rp_get_active_service_type(
            $serviceTypeScope.length ? $serviceTypeScope : $(document),
            rp_getCookie('service_type') || rp_scripts.default_service || 'delivery'
          );
      if (!oldUiUxEnabled) {
        activeServiceTypeForValidation = rp_sync_service_ui_state($(document), activeServiceTypeForValidation) || activeServiceTypeForValidation;
      }
      var forceOldUiServiceModal = rp_is_old_ui_delivery_context_invalid(activeServiceTypeForValidation, $(document));

      if (oldUiUxEnabled && (!hasRequiredServiceContext || forceOldUiServiceModal)) {
        if (forceOldUiServiceModal) {
          rp_popup_error_when_open(rp_get_delivery_fee_context_error(activeServiceTypeForValidation), '#rp_delivery_zone, #rp_delivery_location');
        }
        rp_open_legacy_service_options_modal(fooditem_id);
        return;
      }

      if (activeServiceTypeForValidation === 'delivery') {
        var delivery_zip = rp_getCookie('delivery_zip');
        var delivery_location = rp_getCookie('delivery_location');
        var delivery_address = rp_getCookie('delivery_address');

        if (!delivery_zip) {
          var $rp_delivery_zone = $('input#rp_delivery_zone'); // adjust selector if needed
          // Check if the delivery zone input exists and has a value
          if ($rp_delivery_zone.length > 0 && !$rp_delivery_zone.val().trim()) {
            // Show error
            rp_popup_error_when_open((typeof rp_scripts !== 'undefined' && rp_scripts.enter_zip_code) ? rp_scripts.enter_zip_code : 'Please enter ZIP code', '#rp_delivery_zone');

            // Trigger Edit button click after 1 second
            setTimeout(function () {
              $('#editDateTime').trigger('click');
            }, 500);

            return; // stop further execution
          }
        }

        if (!delivery_location) {
          var $rp_delivery_location = $('input#rp_delivery_location'); // adjust selector if needed
          if (!delivery_address) {
            // Check if the delivery zone input exists and has a value
            if ($rp_delivery_location.length > 0 && !$rp_delivery_location.val().trim()) {
              // Show error
              rp_popup_error_when_open((typeof rp_scripts !== 'undefined' && rp_scripts.enter_location) ? rp_scripts.enter_location : 'Please enter location', '#rp_delivery_location');

              // Trigger Edit button click after 1 second
              setTimeout(function () {
                $('#editDateTime').trigger('click');
              }, 500);

              return; // stop further execution
            }
          }
        }
      }

      var serviceType = '';
      var serviceDate = '';
      var serviceTime = '';

      if (oldUiUxEnabled) {
        serviceType = activeServiceTypeForValidation;
        serviceDate = (rp_getCookie('service_date') || rp_getCookie('delivery_date') || '')
          .toString()
          .trim();
        serviceTime = (rp_getCookie('service_time') || '')
          .toString()
          .trim();
      } else {
        var $serviceScope = $('.rpress-delivery-wrap .rpress-tabs-wrapper:visible')
          .first();
        var syncedSelection = rp_sync_service_selection_cookies(
          $serviceScope.length ? $serviceScope : $(document)
        );
        serviceType = syncedSelection.serviceType;

        var $serviceControlsScope = $('#rpressDateTime-content');
        if (!$serviceControlsScope.length) {
          $serviceControlsScope = $('#rpressDateTime');
        }
        if (!$serviceControlsScope.length) {
          $serviceControlsScope = $(document);
        }

        var normalizedSelection = rp_apply_service_defaults($serviceControlsScope, serviceType);
        serviceType = normalizedSelection.serviceType || serviceType;
        serviceDate = (normalizedSelection.serviceDate || '')
          .toString()
          .trim();
        serviceTime = (normalizedSelection.serviceTime || '')
          .toString()
          .trim();

        var getClosedMessage = function () {
          var selectors = [
            '.delivery-settings-wrapper#nav-' + serviceType + '.active.show .rpress-service-closed-message .rpress-closed-message-text:visible',
            '.delivery-settings-wrapper#nav-' + serviceType + '.active.show .rpress-service-closed-message:visible',
            '.delivery-settings-wrapper#nav-' + serviceType + ' .rpress-service-closed-message .rpress-closed-message-text:visible',
            '.delivery-settings-wrapper#nav-' + serviceType + ' .rpress-service-closed-message:visible',
            '#rpressDateTime .delivery-settings-wrapper.active.show .rpress-service-closed-message .rpress-closed-message-text:visible',
            '#rpressDateTime .delivery-settings-wrapper.active.show .rpress-service-closed-message:visible',
            '.delivery-settings-wrapper#nav-' + serviceType + '.active.show .rpress-service-closed-message .rpress-closed-message-text',
            '.delivery-settings-wrapper#nav-' + serviceType + '.active.show .rpress-service-closed-message',
            '#rpressDateTime .delivery-settings-wrapper.active.show .rpress-service-closed-message .rpress-closed-message-text',
            '#rpressDateTime .delivery-settings-wrapper.active.show .rpress-service-closed-message'
          ];
          for (var i = 0; i < selectors.length; i++) {
            var message = $(selectors[i])
              .first()
              .text()
              .trim();
            if (message && !/^\d{1,4}([./-])\d{1,2}\1\d{1,4}$/.test(message)) {
              return message;
            }
          }
          return '';
        };

        var serviceClosedMessage = getClosedMessage();
        if (serviceClosedMessage) {
          rpress_notify(serviceClosedMessage, { type: 'error' });
          return;
        }

        var isServiceTimeDisabled = rp_is_service_time_hidden(serviceType);

        if (!isServiceTimeDisabled && !serviceTime) {
          var closedMessage = serviceClosedMessage || getClosedMessage();
          if (closedMessage) {
            rpress_notify(closedMessage, { type: 'error' });
          } else {
            $('#editDateTime').trigger('click');
            var $serviceDateModal = $('#rpressDateTime');
            var isDateTimeModalVisible = $serviceDateModal.length &&
              ($serviceDateModal.hasClass('is-open') || $serviceDateModal.attr('aria-hidden') === 'false') &&
              $serviceDateModal.find('.modal__container:visible').length > 0;

            if (!isDateTimeModalVisible) {
              var $legacyServiceChange = $('.delivery-change:visible').first();
              if (!$legacyServiceChange.length) {
                $legacyServiceChange = $('.delivery-change').first();
              }
              if ($legacyServiceChange.length) {
                $legacyServiceChange.trigger('click');
              }
            }
          }
          return;
        }
      }
      var rp_get_delivery_data = hasRequiredServiceContext;
      $('#rpressModal')
        .removeClass('rpress-delivery-options rpress-food-options checkout-error');
      $('#rpressModal .qty')
        .val('1');
      $('#rpressModal')
        .find('.cart-action-text')
        .html(rp_scripts.add_to_cart);
      if (!rp_get_delivery_data) {
        var action = 'rpress_show_delivery_options';
        var security = rp_scripts.service_type_nonce;
        $('#rpressModal')
          .addClass('show-service-options');
      } else {
        $('#rpressModal')
          .removeClass('show-service-options');
        var action = 'rpress_show_products';
        var security = rp_scripts.show_products_nonce;
      }
      var foodItemName = _self.attr('data-title');
      var price = _self.attr('data-price');
      var variable_price = _self.attr('data-variable-price');
      var data = {
        action: action,
        fooditem_id: fooditem_id,
        security: security,
        service_type: serviceType,
        selected_date: serviceDate,
        selected_time: serviceTime
      };
      $.ajax({
        type: "POST",
        data: data,
        dataType: "json",
        url: rp_scripts.ajaxurl,
        beforeSend: (jqXHR, status) => {
          _self.addClass('rp-loading');
          _self.find('.add-icon').addClass('icon-loading-toggle');
          _self.find('.rp-ajax-toggle-text')
            .addClass('rp-text-visibility');
        },
        xhrFields: {
          withCredentials: true
        },
        complete: (jqXHR, object) => {
          _self.removeClass('rp-loading');
          _self.find('.add-icon').removeClass('icon-loading-toggle');
          _self.find('.rp-ajax-toggle-text')
            .removeClass('rp-text-visibility');

        },
        success: function (response) {
          if (response?.success === false && response?.data?.status === 'error') {
            rpress_notify(response?.data?.error_msg, { type: 'error' });
            return;
          }
          MicroModal.show('rpressModal', {
            disableScroll: true
          });
          $('#rpressModal').removeClass('loading');

          $('#rpressModal .modal-title')
            .html(response.data.html_title);
          $('#rpressModal .modal-body')
            .html(response.data.html);
          $('#rpressModal .cart-item-price')
            .html(response.data.price);
          $('#rpressModal .item-description')
            .html(response.data.description);

          // Set the image only when one exists. An empty src makes the browser
          // re-request the page URL and render a broken image, so remove the
          // attribute and hide the element when the item has no photo.
          var $itemImage = $('#rpressModal .item-image');
          if (response.data.image_url) {
            $itemImage.attr('src', response.data.image_url).prop('hidden', false);
          } else {
            $itemImage.removeAttr('src').prop('hidden', true);
          }
          $('#rpressModal .cart-item-price')
            .attr('data-price', response.data.price_raw);
          // Trigger event so themes can refresh other areas.
          $(document.body)
            .trigger('opened_service_options', [response.data]);
          $('#rpressModal')
            .find('.submit-fooditem-button')
            .attr('data-cart-action', 'add-cart');
          $('#rpressModal')
            .find('.cart-action-text')
            .html(rp_scripts.add_to_cart);
          if (fooditem_id !== '' && price !== '') {
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-item-id', fooditem_id);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-title', foodItemName);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-item-price', price);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-item-qty', 1);
          }
          update_modal_live_price('fooditem-details');
          rp_checked_default_subaddon();
        }
      });
    });
  // Update Cart
  // The whole cart item body is a role="button" edit trigger; Enter/Space fire it.
  $('.rpress-sidebar-cart')
    .on('keydown', '.rpress-edit-from-cart', function (e) {
      if (e.which === 13 || e.which === 32) {
        e.preventDefault();
        $(this).trigger('click');
      }
    })
    .on('click', '.rpress-edit-from-cart', function (e) {
      e.preventDefault();
      var _self = $(this);
      _self.parents('.rpress-cart-item')
        .addClass('edited');
      var CartItemId = _self.attr('data-remove-item');
      if (typeof CartItemId === 'undefined' || CartItemId === '{edit_food_item}' || CartItemId === '') {
        CartItemId = _self.attr('data-cart-item') || _self.parents('.rpress-cart-item').attr('data-cart-key') || '0';
      }
      var FoodItemId = _self.attr('data-item-id');
      var FoodItemName = _self.attr('data-item-name');
      var FoodQuantity = _self.parents('.rpress-cart-item')
        .find('.rpress-cart-item-qty')
        .text();
      var action = 'rpress_edit_cart_fooditem';
      var security = rp_scripts.edit_cart_fooditem_nonce;
      var data = {
        action: action,
        cartitem_id: CartItemId,
        fooditem_id: FoodItemId,
        fooditem_name: FoodItemName,
        security: security,
      };
      if (CartItemId !== '') {
        $.ajax({
          type: "POST",
          data: data,
          dataType: "json",
          url: rp_scripts.ajaxurl,
          beforeSend: (jqXHR, status) => {
            _self.addClass('rp-loading');
            _self.find('.rp-ajax-toggle-text')
              .addClass('rp-text-visibility');
          },
          complete: (jqXHR, object) => {
            _self.removeClass('rp-loading');
            _self.find('.rp-ajax-toggle-text')
              .removeClass('rp-text-visibility');
          },
          xhrFields: {
            withCredentials: true
          },
          success: function (response) {
            // The phone/tablet cart drawer sits above every modal: close it while
            // editing and bring it back (with the new values) when the popup closes.
            var reopenCart = $('body').hasClass('rp-mobile-cart-open');
            if (reopenCart) {
              rp_close_mobile_cart_drawer();
            }
            MicroModal.show('rpressModal', {
              disableScroll: true,
              onClose: function () {
                if (reopenCart) {
                  reopenCart = false;
                  setTimeout(rp_open_mobile_cart_drawer, 250);
                }
              }
            });
            $('#rpressModal')
              .removeClass('checkout-error');
            $('#rpressModal')
              .removeClass('show-service-options');
            $('#rpressModal')
              .removeClass('loading');
            $('#rpressModal .modal-title')
              .html(response.data.html_title);
            $('#rpressModal')
              .find(".qty")
              .val(FoodQuantity);
            $('#rpressModal .item-description').html(response.data.description);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-item-id', FoodItemId);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-title', FoodItemName);
            // Set the image only when one exists (empty src re-requests the page
            // URL and shows a broken image); hide the element otherwise.
            var $editItemImage = $('#rpressModal .item-image');
            if (response.data.image_url) {
              $editItemImage.attr('src', response.data.image_url).prop('hidden', false);
            } else {
              $editItemImage.removeAttr('src').prop('hidden', true);
            }
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-cart-key', CartItemId);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-cart-action', 'update-cart');
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .find('.cart-action-text')
              .html(rp_scripts.update_cart);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .find('.cart-item-price')
              .html(response.data.price);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .find('.cart-item-price')
              .attr('data-price', response.data.price_raw);
            $('#rpressModal')
              .find('.submit-fooditem-button')
              .attr('data-item-qty', FoodQuantity);
            $('#rpressModal .modal-body')
              .html(response.data.html);

            // Auto-check addons that were already selected.
            if (response.data.addon_items) {
              $.each(response.data.addon_items, function (i, addon) {
                var addonId = addon.addon_id;
                var qty = addon.quantity;

                // Radio copies (one per size) share a name, so only one can be
                // checked: pick the copy shown for the line's size.
                var $radios = $('#rpressModal .modal-body input[type="radio"][value^="' + addonId + '|"]');
                if ($radios.length) {
                  var $activeRadio = $radios.filter(function () {
                    return $(this).closest('.food-item-list').hasClass('active');
                  }).first();
                  ($activeRadio.length ? $activeRadio : $radios.last()).prop('checked', true);
                }

                // Find all checkboxes that belong to this addon_id (multiple clones may exist)
                var $checkboxes = $('#rpressModal .modal-body input[type="checkbox"][value^="' + addonId + '|"]');

                if ($checkboxes.length) {
                  $checkboxes.each(function (index, checkbox) {
                    var $cb = $(checkbox);
                    $cb.prop('checked', true);

                    // Go to its quantity input inside .food-item-list
                    var $qtyInput = $cb.closest('.food-item-list').find('.addon_qty');

                    if ($qtyInput.length) {
                      $qtyInput.val(qty);   // set correct quantity

                      // Ã°Å¸â€Â¥ Optional: also mark its parent .food-item-list as "active" if your UI needs it
                      $cb.closest('.food-item-list').addClass('active');
                    }
                  });
                }
              });
            }
            update_modal_live_price('fooditem-update-details');
          }
        });
      }
    });
  function rp_show_addon_group_error($group, customValidation, is_required, checked, min_addons, max_addons) {
    var vars = (typeof rp_scripts !== 'undefined') ? rp_scripts : {};
    var message = vars.addon_required_text || 'Please choose an option.';
    var min = parseInt(min_addons, 10) || 0;
    var max = parseInt(max_addons, 10) || 0;
    if (max && checked > max) {
      message = (vars.addon_max_text || 'Please choose no more than %d.').replace('%d', max);
    } else if (min > 1 && checked < min) {
      message = (vars.addon_min_text || 'Please choose at least %d.').replace('%d', min);
    } else if (!customValidation.isValid && customValidation.message) {
      message = customValidation.message;
    }
    $group.addClass('rp-addon-group-error');
    $group.find('.rp-addon-error-msg').remove();
    var $msg = $('<p class="rp-addon-error-msg" role="alert"></p>').text(message);
    var $heading = $group.children('.rpress-addon-category').first();
    if ($heading.length) {
      $heading.after($msg);
    } else {
      $group.prepend($msg);
    }
    $group[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
  // Picking an option clears that group's error.
  $(document).on('change', '#rpressModal .addons-wrapper input', function () {
    var $group = $(this).closest('.addons-wrapper');
    $group.removeClass('rp-addon-group-error');
    $group.find('.rp-addon-error-msg').remove();
    $group.find('.rp-addon-error').removeClass('rp-addon-error');
  });
  // Add to Cart / Update Cart Button From Popup
  $(document).on('click', '.submit-fooditem-button', function (e) {
    e.preventDefault();
    var self = $(this);
    var cartAction = self.attr('data-cart-action');
    var text = self.find('span.cart-action-text').text();
    var validation = '';
    // Clear the visible errors from the last try.
    jQuery('#rpressModal .addons-wrapper.rp-addon-group-error').removeClass('rp-addon-group-error');
    jQuery('#rpressModal .rp-addon-error-msg').remove();
    // Checking the Required & Max addon settings for Addons
    if (jQuery('.addons-wrapper').length > 0) {
      jQuery('.addons-wrapper').each(function (index, el) {
        var _self = jQuery(this);
        var addon = _self.attr('data-id');
        var is_required = _self.children('input.addon_is_required').val();
        var max_addons = _self.children('input.addon_max_limit').val();
        var min_addons = _self.children('input.addon_min_limit').val();
        var checked = _self.find('.food-item-list.active input:checked').length;

        var customValidation = {
          isValid: true,
          message: '',
          element: _self,
          minAddons: min_addons,
          maxAddons: max_addons,
          checkedAddons: checked
        };

        // Trigger custom validation hook
        $(document).trigger('rpress_addon_validation', customValidation);
        _self.find('.rp-addon-error')
          .removeClass('rp-addon-error');
        if (is_required == 'yes' && checked == 0) {
          _self.find('.rp-addon-required').addClass('rp-addon-error');
          validation = 1;
        } else if (max_addons != 0 && checked > max_addons) {
          _self.find('.rp-addon-required').addClass('rp-addon-error');
          _self.find('.rp-max-addon').addClass('rp-addon-error');
          _self.find(".rpress-addon-category").addClass('rp-addon-error');

          validation = 1;
        } else if (min_addons != 0 && checked < min_addons) {
          _self.find('.rp-addon-required').addClass('rp-addon-error');
          _self.find('.rp-min-addon').addClass('rp-addon-error');
          _self.find(".rpress-addon-category").addClass('rp-addon-error');

          validation = 1;
        } else if (!customValidation.isValid) {
          _self.find('.rp-addon-required').addClass('rp-addon-error');
          _self.find('.rp-min-addon').addClass('rp-addon-error');
          _self.find(".rpress-addon-category").addClass('rp-addon-error');
          validation = 1;
        }

        if (validation === 1) {
          // The old "1 Required (min. 1)" text that gets .rp-addon-error is
          // hidden in 3.5 (replaced by the Required/Optional label), so mark
          // the whole group and say what is missing, then bring it into view.
          rp_show_addon_group_error(_self, customValidation, is_required, checked, min_addons, max_addons);
        }

        if (validation != '') {
          self.removeClass('disable_click');
          self.find('.cart-action-text')
            .text(text);
          return false;
        }
      });
    }
    if (cartAction == 'add-cart' && validation == '') {
      self.addClass('disable_click');
      var this_form = self.parents('.modal')
        .find('form#fooditem-details .food-item-list.active input');
      var itemId = self.attr('data-item-id');
      var itemName = self.attr('data-title');
      var itemQty = self.attr('data-item-qty');
      var FormData = this_form.serializeArray();
      var SpecialInstruction = self.parents('.modal')
        .find('textarea.special-instructions')
        .val();
      var action = 'rpress_add_to_cart';
      var data = {
        action: action,
        fooditem_id: itemId,
        fooditem_qty: itemQty,
        special_instruction: SpecialInstruction,
        post_data: FormData,
        security: rp_scripts.add_to_cart_nonce
      };
      const float_menu = $(".container-actionmenu");

      if (itemId !== '') {
        $.ajax({
          type: "POST",
          data: data,
          dataType: "json",
          url: rp_scripts.ajaxurl,
          xhrFields: {
            withCredentials: true
          },
          beforeSend: (jqXHR, object) => {
            self.addClass('rp-loading');
            self.find('.rp-ajax-toggle-text')
              .addClass('rp-text-visibility')
            if (float_menu.length > 0) {
              float_menu.removeClass("cart-has-items");
            }
          },
          complete: (jqXHR, object) => {
            self.removeClass('rp-loading');
            self.find('.rp-ajax-toggle-text')
              .removeClass('rp-text-visibility')
          },
          success: function (response) {
            if (response) {
              $('.rpress-mobile-cart-icons')
                .css({
                  display: 'flex'
                });
              self.removeClass('disable_click');
              self.find('.cart-action-text')
                .text(text);
              rp_insert_cart_line(response);
              $(document.body)
                .trigger('rpress_added_to_cart', [response]);
              MicroModal.close('rpressModal');
              // No toast: the dish stepper and the cart bar show the result (3.5.1).
              rp_bump_cart_totals();
            }
          }
        })
      }
    }
    if (cartAction == 'update-cart' && validation == '') {

      self.addClass('disable_click');
      var this_form = self.parents('.modal')
        .find('form#fooditem-update-details .food-item-list.active input');
      var itemId = self.attr('data-item-id');
      var itemPrice = self.attr('data-item-price');
      var cartKey = self.attr('data-cart-key');
      var itemQty = self.attr('data-item-qty');
      var FormData = this_form.serializeArray();
      var SpecialInstruction = self.parents('.modal')
        .find('textarea.special-instructions')
        .val();
      var action = 'rpress_update_cart_items';
      var data = {
        action: action,
        fooditem_id: itemId,
        fooditem_qty: itemQty,
        fooditem_cartkey: cartKey,
        special_instruction: SpecialInstruction,
        post_data: FormData,
        security: rp_scripts.update_cart_item_nonce
      };

      if (itemId !== '') {
        $.ajax({
          type: "POST",
          data: data,
          dataType: "json",
          url: rp_scripts.ajaxurl,
          xhrFields: {
            withCredentials: true
          },
          success: function (response) {
            self.removeClass('disable_click');
            self.find('.cart-action-text')
              .text(text);
            if (response) {
              html = response.cart_item;
              $('ul.rpress-cart')
                .find('li.cart_item.empty')
                .remove();
              $('.rpress-cart >li.rpress-cart-item')
                .each(function (index, item) {
                  $(this)
                    .find("[data-cart-item]")
                    .attr('data-cart-item', index);
                  $(this)
                    .attr('data-cart-key', index);
                  $(this)
                    .attr('data-remove-item', index);
                });
              $('ul.rpress-cart')
                .find('li.edited')
                .replaceWith(function () {
                  let obj = $(html);
                  obj.attr('data-cart-key', response.cart_key);
                  obj.find(".rpress-edit-from-cart")
                    .attr("data-cart-item", response.cart_key);
                  obj.find(".rpress-edit-from-cart")
                    .attr("data-remove-item", response.cart_key);
                  obj.find("a.rpress_remove_from_cart")
                    .attr("data-cart-item", response.cart_key);
                  obj.find("a.rpress_remove_from_cart")
                    .attr("data-remove-item", response.cart_key);
                  return obj;
                });
              $('ul.rpress-cart')
                .find('.cart-total')
                .html(response.total);
              $('ul.rpress-cart')
                .find('.cart-subtotal')
                .html(response.subtotal);
              $('ul.rpress-cart')
                .find('.cart-tax')
                .html(response.tax);
              rp_update_mobile_cart_summary(response);
              if (typeof response.cart_summary === 'string') {
                rp_refresh_sidebar_cart_summary(response.cart_summary);
              }
              $(document.body)
                .trigger('rpress_items_updated', [response]);
              MicroModal.close('rpressModal');
            }
          }
        });
      }
    }
  });

  // --- Sidebar cart quantity stepper -------------------------------------
  // The − / value / + control on each sidebar cart line. +/− hit the
  // rpress_cart_item_quantity AJAX (keyed by cart_key, preserves add-ons); at
  // qty 1 the − morphs into a trash and reuses the existing remove flow.
  function rpSetStepperState($stepper) {
    var q = parseInt($stepper.find('.rp-qty-val').text(), 10) || 1;
    $stepper.toggleClass('is-one', q <= 1);
  }
  function rpSyncSteppers(scope) {
    $(scope || document).find('.rpress-qty-stepper').each(function () {
      rpSetStepperState($(this));
    });
  }
  function rpApplyCartItemResponse(response) {
    if (!response || typeof response.cart_item !== 'string' || response.cart_item === '') {
      return;
    }
    var $new = $(response.cart_item);
    $new.attr('data-cart-key', response.cart_key);
    var $old = $('ul.rpress-cart > li.rpress-cart-item[data-cart-key="' + response.cart_key + '"]').first();
    if ($old.length) {
      $old.replaceWith($new);
    }
    rpSyncSteppers($new);
    if (typeof response.cart_summary === 'string') {
      rp_refresh_sidebar_cart_summary(response.cart_summary);
    }
    rp_update_mobile_cart_summary(response);
    $(document.body).trigger('rpress_items_updated', [response]);
  }
  function rpChangeCartQty($stepper, newQty) {
    if ($stepper.hasClass('rp-qty-busy')) { return; }
    $stepper.addClass('rp-qty-busy');
    $.ajax({
      type: 'POST',
      url: rp_scripts.ajaxurl,
      dataType: 'json',
      xhrFields: { withCredentials: true },
      data: {
        action: 'rpress_cart_item_quantity',
        cart_key: $stepper.attr('data-cart-key'),
        quantity: newQty,
        security: rp_scripts.update_cart_item_nonce
      },
      success: function (response) {
        $stepper.removeClass('rp-qty-busy');
        rpApplyCartItemResponse(response);
      },
      error: function () {
        $stepper.removeClass('rp-qty-busy');
      }
    });
  }
  $('body').on('click', '.rpress-qty-stepper .rp-qty-inc', function (e) {
    e.preventDefault();
    var $stepper = $(this).closest('.rpress-qty-stepper');
    var q = parseInt($stepper.find('.rp-qty-val').text(), 10) || 1;
    rpChangeCartQty($stepper, q + 1);
  });
  $('body').on('click', '.rpress-qty-stepper .rp-qty-dec', function (e) {
    e.preventDefault();
    var $stepper = $(this).closest('.rpress-qty-stepper');
    var q = parseInt($stepper.find('.rp-qty-val').text(), 10) || 1;
    if (q <= 1) {
      $stepper.closest('.rpress-cart-item').find('.rpress-remove-from-cart').trigger('click');
      return;
    }
    rpChangeCartQty($stepper, q - 1);
  });
  $(function () { rpSyncSteppers(document); });
  $(document.body).on('rpress_items_updated rpress_cart_item_removed rpress_cart_item_added', function () {
    rpSyncSteppers(document);
  });
  // -----------------------------------------------------------------------

  function rp_validate_service_update_selection($updateScope, serviceType, serviceDate, serviceTime, oldUiUxEnabled) {
    if (!oldUiUxEnabled) {
      return true;
    }

    var $validationRoot = ($updateScope && $updateScope.length) ? $updateScope : $(document);
    var $activeDateSelect = rp_get_active_service_date_select($validationRoot, serviceType);
    var $activeTimeSelect = rp_get_active_service_time_select($validationRoot, serviceType);
    var hasServiceDateSelect = $activeDateSelect.length > 0;
    var hasServiceTimeSelect = $activeTimeSelect.length > 0;
    // Closed with nothing to schedule: say so instead of closing the popup silently.
    var activeClosedMessage = rp_get_active_service_closed_message($validationRoot, serviceType);
    var $closedNotice = $validationRoot.find('.delivery-settings-wrapper#nav-' + serviceType + ' .rpress-service-closed-message:visible, .rpress-service-closed-message[data-service-type="' + serviceType + '"]:visible').first();
    if (!$closedNotice.length) {
      $closedNotice = $validationRoot.find('.rpress-service-closed-message:visible').first();
    }
    if (($closedNotice.length || activeClosedMessage) && !hasServiceTimeSelect && !serviceTime) {
      rp_popup_error($.trim($closedNotice.text()) || activeClosedMessage || rp_scripts.closed_message);
      return false;
    }
    if (hasServiceDateSelect && !serviceDate) {
      rp_popup_error((typeof rp_scripts !== 'undefined' && rp_scripts.select_date) ? rp_scripts.select_date : 'Please select a date', $activeDateSelect);
      return false;
    }
    if (hasServiceTimeSelect && !rp_is_service_time_hidden(serviceType) && !serviceTime) {
      var $onlyTimeOption = ($activeTimeSelect.find('option').length === 1) ? $activeTimeSelect.find('option:first') : $();
      var emptyOptionMessage = ($onlyTimeOption.length && !String($onlyTimeOption.val() || '').trim()) ? $.trim($onlyTimeOption.text()) : '';
      rp_popup_error(emptyOptionMessage || ((typeof rp_scripts !== 'undefined' && rp_scripts.select_time) ? rp_scripts.select_time : 'Please select a time'), $activeTimeSelect);
      return false;
    }

    return true;
  }

  // Add Service Date and Time
  $('body')
    .on('click', '.rpress-delivery-opt-update', function (e) {
      e.preventDefault();
      var _self = $(this);
      var foodItemId = (_self.attr('data-food-id') || '')
        .toString()
        .trim();
      if (!foodItemId) {
        foodItemId = ($('#rpressModal').attr('data-pending-fooditem-id') || '')
          .toString()
          .trim();
      }
      var $updateScope = _self.parents('.rpress-tabs-wrapper')
        .first();
      if (!$updateScope.length) {
        $updateScope = $('#rpressDateTime .rpress-tabs-wrapper')
          .first();
      }

      var serviceType = '';
      var serviceLabel = '';
      var $activeServiceTab = $updateScope.find('.nav-item.active a, .single-service-selected.active')
        .first();
      if (!$activeServiceTab.length) {
        $activeServiceTab = $('.rpress-tabs-wrapper')
          .find('.nav-item.active a, .single-service-selected.active')
          .first();
      }
      if ($activeServiceTab.length) {
        serviceType = ($activeServiceTab.attr('data-service-type') || '')
          .toString()
          .toLowerCase();
        serviceLabel = ($activeServiceTab.text() || '')
          .toString()
          .trim();
        window.localStorage.setItem('serviceLabel', serviceLabel);
      }

      var oldUiUxEnabled = rp_is_old_ui_ux_enabled();
      var hasMultipleServiceTabs = $updateScope.find('#rpressdeliveryTab .single-service-selected').length > 1;
      if (oldUiUxEnabled && hasMultipleServiceTabs && !serviceType) {
        rp_popup_error((typeof rp_scripts !== 'undefined' && rp_scripts.select_service_type) ? rp_scripts.select_service_type : 'Please select a service type');
        return false;
      }

      var normalizedSelection = rp_apply_service_defaults(
        $updateScope.length ? $updateScope : $(document),
        serviceType,
        true,
        oldUiUxEnabled,
        true
      );

      serviceType = normalizedSelection.serviceType || serviceType || rp_getCookie('service_type') || rp_scripts.default_service || 'delivery';
      if (oldUiUxEnabled) {
        var isDeliveryFeeContextValid = rp_has_valid_delivery_fee_context(serviceType, $updateScope);
        if (!isDeliveryFeeContextValid) {
          rp_popup_error_when_open(rp_get_delivery_fee_context_error(serviceType), '#rp_delivery_zone, #rp_delivery_location');
          rp_open_legacy_service_options_modal(foodItemId);
          return false;
        }
      }
      var serviceTime = normalizedSelection.serviceTime;
      var serviceTimeText = normalizedSelection.serviceTimeText || serviceTime;
      var serviceDate = normalizedSelection.serviceDate;
      if (!rp_validate_service_update_selection($updateScope, serviceType, serviceDate, serviceTime, oldUiUxEnabled)) {
        return false;
      }
      var sDate = serviceDate || rp_getCookie('service_date') || '';
      var action = 'rpress_check_service_slot';
      var data = {
        action: action,
        serviceType: serviceType,
        serviceTime: serviceTime,
        service_date: sDate,
        security: rp_scripts.service_type_nonce,
      };
      $.ajax({
        type: "POST",
        data: data,
        dataType: "json",
        url: rpress_scripts.ajaxurl,
        xhrFields: {
          withCredentials: true
        },
        beforeSend: (jqXHR, status) => {
          _self.addClass('rp-loading');
          _self.find('.rp-ajax-toggle-text')
            .addClass('rp-text-visibility');
        },
        complete: (jqXHR, oject) => {
          _self.removeClass('rp-loading');
          _self.find('.rp-ajax-toggle-text')
            .removeClass('rp-text-visibility');
        },
        success: function (response) {
          _self.removeClass('rp-loading');
          _self.find('.rp-ajax-toggle-text')
            .removeClass('rp-text-visibility');
          if (response.status == 'error') {
            _self.text(rpress_scripts.update);
            if (oldUiUxEnabled) {
              window.rpDeliveryFeeValidationState = 'invalid';
            }
            rp_popup_error(response.error_msg || response.msg || rp_scripts.closed_message);
            return false;
          } else {
            if (oldUiUxEnabled) {
              window.rpDeliveryFeeValidationState = 'valid';
            }
            rp_setCookie('service_type', serviceType, rp_scripts.expire_cookie_time);
            if (serviceDate) {
              rp_setCookie('service_date', serviceDate, rp_scripts.expire_cookie_time);
              rp_setCookie('delivery_date', normalizedSelection.serviceDateText || serviceDate, rp_scripts.expire_cookie_time);
              rp_setCookie('service_date_manual', serviceDate, rp_scripts.expire_cookie_time);
            }
            if (serviceTime) {
              rp_setCookie('service_time', serviceTime, rp_scripts.expire_cookie_time);
              rp_setCookie('service_time_text', serviceTimeText, rp_scripts.expire_cookie_time);
            } else {
              rp_setCookie('service_time', '', rp_scripts.expire_cookie_time);
              rp_setCookie('service_time_text', '', rp_scripts.expire_cookie_time);
            }
            if (oldUiUxEnabled) {
              rp_persist_delivery_context_for_update($updateScope, response, serviceType);
              if (!rp_has_valid_delivery_fee_context(serviceType, $updateScope)) {
                rp_popup_error_when_open(rp_get_delivery_fee_context_error(serviceType), '#rp_delivery_zone, #rp_delivery_location');
                rp_open_legacy_service_options_modal(foodItemId);
                return false;
              }
            }
            var $modal = $('#rpressModal');
            $modal.removeClass('show-service-options loading');
            if (foodItemId) {
              window.rpJustSelectedService = true;
              $modal.removeAttr('data-pending-fooditem-id data-service-modal-context');
              if (typeof MicroModal !== 'undefined') {
                MicroModal.close('rpressModal');
              }
              $modal.find('.modal-title').empty();
              $modal.find('.modal-body').empty();
              setTimeout(function () {
                var $targetBtn = $('#rpress_fooditem_' + foodItemId).find('.rpress-add-to-cart').first();
                if (!$targetBtn.length) {
                  $targetBtn = $('.rpress-add-to-cart[data-fooditem-id="' + foodItemId + '"]').first();
                }
                if ($targetBtn.length) {
                  $targetBtn.trigger('click');
                }
              }, 150);
            } else {
              $modal.removeAttr('data-pending-fooditem-id data-service-modal-context');
              if (typeof MicroModal !== 'undefined') {
                MicroModal.close('rpressModal');
              }
              $modal.find('.modal-title').empty();
              $modal.find('.modal-body').empty();
              var selectedDateLabel = normalizedSelection.serviceDateText || rp_getCookie('delivery_date') || serviceDate || '';
              if (serviceType && serviceTime) {
                $('.delivery-wrap .delivery-opts')
                  .html('<span class="delMethod">' + serviceLabel + ',</span> <span class="delTime"> ' + selectedDateLabel + ', ' + serviceTimeText + '</span>');
              } else if (serviceType) {
                $('.delivery-items-options')
                  .find('.delivery-opts')
                  .html('<span class="delMethod">' + serviceLabel + ',</span> <span class="delTime"> ' + selectedDateLabel + '</span>');
              }
            }
            //Trigger checked slot event so that it can be used by theme/plugins
            if (typeof response.total !== 'undefined') {
              rp_update_mobile_cart_summary(response);
            }
            if (typeof response.cart_summary === 'string') {
              rp_refresh_sidebar_cart_summary(response.cart_summary);
            }
            $(document.body)
              .trigger('rpress_checked_slots', [response]);
            // Refresh checkout fragments without forcing a full page reload loop.
            if (rpress_scripts.is_checkout == '1') {
              $(document.body).trigger('rp-refresh-checkout-service');
            }
          }
        }
      });
    });
  $('body')
    .on('click', '.rpress-editaddress-submit-btn', function (e) {
      e.preventDefault();
      var _self = $(this);
      var foodItemId = _self.attr('data-food-id');
      var $updateScope = _self.parents('.rpress-tabs-wrapper')
        .first();
      if (!$updateScope.length) {
        $updateScope = $('#rpressDateTime .rpress-tabs-wrapper')
          .first();
      }
      var serviceType = '';
      var serviceLabel = '';
      var $activeServiceTab = $updateScope.find('.nav-item.active a, .single-service-selected.active')
        .first();
      if (!$activeServiceTab.length) {
        $activeServiceTab = $('.rpress-tabs-wrapper')
          .find('.nav-item.active a, .single-service-selected.active')
          .first();
      }
      if ($activeServiceTab.length) {
        serviceType = ($activeServiceTab.attr('data-service-type') || '')
          .toString()
          .toLowerCase();
        serviceLabel = ($activeServiceTab.text() || '')
          .toString()
          .trim();
        window.localStorage.setItem('serviceLabel', serviceLabel);
      }

      var oldUiUxEnabled = rp_is_old_ui_ux_enabled();
      var hasMultipleServiceTabs = $updateScope.find('#rpressdeliveryTab .single-service-selected').length > 1;
      if (oldUiUxEnabled && hasMultipleServiceTabs && !serviceType) {
        rp_popup_error((typeof rp_scripts !== 'undefined' && rp_scripts.select_service_type) ? rp_scripts.select_service_type : 'Please select a service type');
        return false;
      }

      var normalizedSelection = rp_apply_service_defaults(
        $updateScope.length ? $updateScope : $(document),
        serviceType,
        true,
        oldUiUxEnabled,
        true
      );

      serviceType = normalizedSelection.serviceType || serviceType || rp_getCookie('service_type') || rp_scripts.default_service || 'delivery';
      var serviceTime = normalizedSelection.serviceTime;
      var serviceTimeText = normalizedSelection.serviceTimeText || serviceTime;
      var serviceDate = normalizedSelection.serviceDate;
      if (!rp_validate_service_update_selection($updateScope, serviceType, serviceDate, serviceTime, oldUiUxEnabled)) {
        return false;
      }
      var sDate = serviceDate || rp_getCookie('service_date') || '';
      var action = 'rpress_check_service_slot';
      var data = {
        action: action,
        serviceType: serviceType,
        serviceTime: serviceTime,
        service_date: sDate,
        security: rp_scripts.service_type_nonce,
      };
      $.ajax({
        type: "POST",
        data: data,
        dataType: "json",
        url: rpress_scripts.ajaxurl,
        xhrFields: {
          withCredentials: true
        },
        beforeSend: (jqXHR, status) => {
          _self.addClass('rp-loading');
          _self.find('.rp-ajax-toggle-text')
            .addClass('rp-text-visibility');
        },
        complete: (jqXHR, oject) => {
          _self.removeClass('rp-loading');
          _self.find('.rp-ajax-toggle-text')
            .removeClass('rp-text-visibility');
        },
        success: function (response) {
          _self.removeClass('rp-loading');
          _self.find('.rp-ajax-toggle-text')
            .removeClass('rp-text-visibility');
          if (response.status == 'error') {
            _self.text(rpress_scripts.update);
            if (oldUiUxEnabled) {
              window.rpDeliveryFeeValidationState = 'invalid';
            }
            rp_popup_error(response.error_msg || response.msg || rp_scripts.closed_message);
            return false;
          } else {
            if (oldUiUxEnabled) {
              window.rpDeliveryFeeValidationState = 'valid';
            }
            rp_setCookie('service_type', serviceType, rp_scripts.expire_cookie_time);
            if (serviceDate) {
              rp_setCookie('service_date', serviceDate, rp_scripts.expire_cookie_time);
              rp_setCookie('delivery_date', normalizedSelection.serviceDateText || serviceDate, rp_scripts.expire_cookie_time);
              rp_setCookie('service_date_manual', serviceDate, rp_scripts.expire_cookie_time);
            }
            if (serviceTime) {
              rp_setCookie('service_time', serviceTime, rp_scripts.expire_cookie_time);
              rp_setCookie('service_time_text', serviceTimeText || serviceTime, rp_scripts.expire_cookie_time);
            } else {
              rp_setCookie('service_time', '', rp_scripts.expire_cookie_time);
              rp_setCookie('service_time_text', '', rp_scripts.expire_cookie_time);
            }
            if (oldUiUxEnabled) {
              rp_persist_delivery_context_for_update($updateScope, response, serviceType);
            }
            $('#rpressModal')
              .removeClass('show-service-options');
            if (foodItemId) {
              $('#rpressModal')
                .addClass('loading');
              $('#rpress_fooditem_' + foodItemId)
                .find('.rpress-add-to-cart')
                .trigger('click');
              MicroModal.close('rpressModal');
            } else {
              MicroModal.close('rpressModal');
              var selectedDateLabel = normalizedSelection.serviceDateText || rp_getCookie('delivery_date') || serviceDate || '';
              if (serviceType && serviceTime) {
                $('.delivery-wrap .delivery-opts')
                  .html('<span class="delMethod">' + serviceLabel + ',</span> <span class="delTime"> ' + selectedDateLabel + ', ' + serviceTimeText + '</span>');
              } else if (serviceType) {
                $('.delivery-items-options')
                  .find('.delivery-opts')
                  .html('<span class="delMethod">' + serviceLabel + ',</span> <span class="delTime"> ' + selectedDateLabel + '</span>');
              }
            }

            //Trigger checked slot event so that it can be used by theme/plugins
            if (typeof response.total !== 'undefined') {
              rp_update_mobile_cart_summary(response);
            }
            if (typeof response.cart_summary === 'string') {
              rp_refresh_sidebar_cart_summary(response.cart_summary);
            }
            $(document.body)
              .trigger('rpress_checked_slots', [response]);
            // Refresh checkout fragments without forcing a full page reload loop.
            if (rpress_scripts.is_checkout == '1') {
              $(document.body).trigger('rp-refresh-checkout-service');
            }
          }

          // Close the modal
          MicroModal.close('rpressDateTime');
        }
      });
    });
  // Open modal when button is clicked
  $(document).on('click', '#editDateTime', function (e) {
    e.preventDefault();
    var self = $(this);

    var openLegacyServiceOptionsModal = function () {
      var $serviceChange = $('.delivery-change:visible').first();
      if (!$serviceChange.length) {
        $serviceChange = $('.delivery-change').first();
      }

      if ($serviceChange.length) {
        $serviceChange.trigger('click');
        return true;
      }

      if (!$('#rpressModal').length || !rp_scripts || !rp_scripts.ajaxurl || !rp_scripts.service_type_nonce) {
        return false;
      }

      $('#rpressModal').addClass('show-service-options');
      $.ajax({
        type: "POST",
        data: {
          action: 'rpress_show_delivery_options',
          security: rp_scripts.service_type_nonce
        },
        dataType: "json",
        url: rp_scripts.ajaxurl,
        success: function (response) {
          if (!response || !response.data) {
            return;
          }
          $('#rpressModal .modal-title').html(response.data.html_title || '');
          $('#rpressModal .modal-body').html(response.data.html || '');
          if (typeof window.rp_prepare_old_ui_modal_selection === 'function') {
            window.rp_prepare_old_ui_modal_selection($('#rpressModal .modal-body'));
          }
          MicroModal.show('rpressModal', {
            disableScroll: true
          });
          $(document.body).trigger('opened_service_options', [response.data]);
        }
      });

      return true;
    };

    // Old UI/UX uses the legacy popup flow.
    if (rp_is_old_ui_ux_enabled()) {
      if (openLegacyServiceOptionsModal()) {
        return;
      }
    }

    var $dateTimeModal = $('#rpressDateTime');
    var hasDateTimeMarkup = $dateTimeModal.length &&
      $dateTimeModal.find('.modal__overlay').length > 0 &&
      $dateTimeModal.find('.modal__container').length > 0;

    if (!hasDateTimeMarkup) {
      if (openLegacyServiceOptionsModal()) {
        return;
      }
    }

    var serviceType = rp_getCookie('service_type') || rp_scripts.default_service || 'delivery';
    var shouldPersistDefaults = !rp_is_old_ui_ux_enabled();
    if (shouldPersistDefaults) {
      rp_setCookie('service_type', serviceType, rp_scripts.expire_cookie_time);
    }
    rp_apply_service_defaults(
      $('#rpressDateTime-content'),
      serviceType,
      shouldPersistDefaults,
      rp_is_old_ui_ux_enabled()
    );
    if (typeof window.rp_prepare_old_ui_modal_selection === 'function') {
      window.rp_prepare_old_ui_modal_selection($('#rpressDateTime-content'));
    }

    $('.rpress-mobile-cart-icons').hide();

    MicroModal.show('rpressDateTime', {
      disableScroll: true
    });

  });
  $('body').on('click', '.rpress-editaddress-submit-btn', function (e) {
    e.preventDefault();

    var $modal = $('#rpressDateTime-content');
    if (!$modal.length) {
      $modal = $('#rpressDateTime');
    }
    var activeServiceType = rp_getCookie('service_type') || rp_scripts.default_service || 'delivery';
    var selection = rp_apply_service_defaults($modal.length ? $modal : $(document), activeServiceType, true, false, true);
    var selectedDateText = (selection.serviceDateText || rp_getCookie('delivery_date') || '')
      .toString()
      .trim();
    var selectedTimeText = (selection.serviceTimeText || selection.serviceTime || rp_getCookie('service_time_text') || '')
      .toString()
      .trim();

    if (selectedDateText) {
      $('#deliveryDate').text(selectedDateText);
    }

    if (selectedTimeText) {
      $('#deliveryTime').text(selectedTimeText);
    }

    $('.rpress-mobile-cart-icons').show();
  });
  // Update Service Date and Time
  $(document).on('click', '.delivery-change', function (e) {
    e.preventDefault();
    var self = $(this);
    var action = 'rpress_show_delivery_options';
    var ServiceType = rp_getCookie('service_type');
    var ServiceTime = rp_getCookie('service_time');
    var text = self.text();
    var data = {
      action: action,
      security: rp_scripts.service_type_nonce
    }
    $('#rpressModal').addClass('show-service-options');
    $.ajax({
      type: "POST",
      data: data,
      dataType: "json",
      url: rp_scripts.ajaxurl,
      beforeSend: (jqXHR, obj) => {
        self.addClass('rp-loading');
        self.find('.rp-ajax-toggle-text')
          .addClass('rp-text-visibility')
      },
      complete: (jqXHR, obj) => {
        self.removeClass('rp-loading');
        self.find('.rp-ajax-toggle-text')
          .removeClass('rp-text-visibility')
      },
      success: function (response) {
        // self.text(text);
        $('#rpressModal .modal-title')
          .html(response.data.html_title);
        $('#rpressModal .modal-body')
          .html(response.data.html);
        if (typeof window.rp_prepare_old_ui_modal_selection === 'function') {
          window.rp_prepare_old_ui_modal_selection($('#rpressModal .modal-body'));
        }
        // The phone cart drawer sits above every modal, so close it first.
        if ($('body').hasClass('rp-mobile-cart-open')) {
          rp_close_mobile_cart_drawer();
        }
        MicroModal.show('rpressModal', {
          disableScroll: true
        });
        var $legacyBody = $('#rpressModal .modal-body');
        if ($legacyBody.find('.rpress-tabs-wrapper').length && ServiceType) {
          if (ServiceTime) {
            $legacyBody.find('.rpress-delivery-wrap')
              .find('select#rpress-' + ServiceType + '-hours')
              .val(ServiceTime);
          }
          $legacyBody.find('.rpress-delivery-wrap')
            .find('a#nav-' + ServiceType + '-tab')
            .trigger('click');
        }
        // Trigger event so themes can refresh other areas.
        $(document.body).trigger('opened_service_options', [response.data]);
      }
    })
  });
  // Put a line the server just added into the sidebar cart and update the
  // totals, delivery summary and cart bar (add to cart, and Undo after a
  // remove).
  function rp_insert_cart_line(response) {
    var float_menu = $(".container-actionmenu");
    var serviceType = rp_getCookie('service_type');
    var serviceTime = rp_getCookie('service_time');
    var serviceTimeText = rp_getCookie('service_time_text');
    var serviceDate = rp_getCookie('delivery_date');
    $('ul.rpress-cart')
      .find('li.cart_item.empty')
      .remove();
    $('ul.rpress-cart')
      .find('li.cart_item.rpress_subtotal')
      .remove();
    $('ul.rpress-cart')
      .find('li.cart_item.cart-sub-total')
      .remove();
    $('ul.rpress-cart')
      .find('li.cart_item.rpress_cart_tax')
      .remove();
    $('ul.rpress-cart')
      .find('li.cart_item.rpress-cart-meta.rpress-delivery-fee')
      .remove();
    $('ul.rpress-cart')
      .find('li.cart_item.rpress-cart-meta.rpress_subtotal')
      .remove();
    var $mergedLine = response.merged
      ? $('ul.rpress-cart > li.rpress-cart-item[data-cart-key="' + response.cart_key + '"]').first()
      : $();
    if ($mergedLine.length) {
      // Same item and options already in the cart: its quantity went up.
      $mergedLine.replaceWith($(response.cart_item).attr('data-cart-key', response.cart_key));
    } else {
      $('ul.rpress-cart').append(response.cart_item);
    }
    if (float_menu.length > 0) {
      float_menu.addClass("cart-has-items");
    }

    rp_update_mobile_cart_summary(response);
    if (serviceType !== undefined) {
      serviceLabel = window.localStorage.getItem('serviceLabel');
      var orderInfo = '<span class="delMethod">' + serviceLabel + ', ' + serviceDate + '</span>';
      if (serviceTime !== undefined) {
        // Check if the string contains 'ASAP'
        if (serviceTime.includes('ASAP')) {
          // Remove 'ASAP' from the string
          serviceTimeText = serviceTime.replace('ASAP', '');
          serviceTimeText = rp_scripts.asap_txt + ' ' + serviceTimeText;
        }
        orderInfo += '<span class="delTime">, ' + serviceTimeText + '</span>';
      }
      $('.delivery-items-options')
        .find('.delivery-opts')
        .html(orderInfo);
      if ($('.delivery-wrap .delivery-change')
        .length == 0) {
        var changeText = rp_is_old_ui_ux_enabled() ? ((typeof rp_scripts !== 'undefined' && rp_scripts.change_old_txt) ? rp_scripts.change_old_txt : 'Change') : ((typeof rp_scripts !== 'undefined' && rp_scripts.change_txt) ? rp_scripts.change_txt : 'Change?');
        var helperHtml = rp_is_old_ui_ux_enabled() ? rp_get_delivery_change_helper_html() : '';
        $("<a href='#' class='delivery-change'><span class='rp-ajax-toggle-text'>" + changeText + "</span></a>" + helperHtml)
          .insertAfter(".delivery-opts");
      }
    }
    $('.delivery-items-options')
      .css('display', 'block');
    // Always reveal the cart summary/checkout once an item is added.
    // The ".rpress.item-order" header is now always present in the
    // template, so the removeClass below must not be gated by it or
    // the checkout button stays hidden until a page refresh.
    $('div.rpress-sidebar-main-wrap div.rpress-sidebar-cart-wrap').removeClass('empty-cart');
    if ($('div.rpress.item-order').length == 0) {
      // Same header as templates/cart/cart.php (string arrives escaped).
      var cartTitle = (typeof rp_scripts !== 'undefined' && rp_scripts.cart_title) ? rp_scripts.cart_title : 'Your Order';
      var orderitems = $('<div class="rpress item-order"><h4>' + cartTitle + '</h4></div>');
      $('div.rpress-sidebar-main-wrap div.rpress-sidebar-cart-wrap').prepend(orderitems);
    }
    if ($('li.rpress-cart-item')
      .length > 0) {
      $('a.rpress-clear-cart')
        .show();
    } else {
      $('a.rpress-clear-cart')
        .hide();
    }
    if (typeof response.cart_summary === 'string') {
      rp_refresh_sidebar_cart_summary(response.cart_summary);
    }
  }

  // "Removed Chicken Biryani · Undo" after a cart line is removed (3.5.1).
  function rp_offer_undo_remove(name) {
    if (typeof window.rpress_notify !== 'function') {
      return;
    }
    var nv = window.rpress_notify_vars || {};
    var message = name ? (nv.removed_item || 'Removed %s').replace('%s', name) : (nv.removed || 'Item removed');
    window.rpress_notify(message, {
      type: 'info',
      action: {
        label: nv.undo || 'Undo',
        onClick: function () {
          $.ajax({
            type: 'POST',
            url: rp_scripts.ajaxurl,
            dataType: 'json',
            xhrFields: { withCredentials: true },
            data: {
              action: 'rpress_undo_remove_from_cart',
              security: rp_scripts.edit_cart_fooditem_nonce
            },
            success: function (response) {
              if (!response || response.success === false || typeof response.cart_item !== 'string') {
                window.rpress_notify(response && response.data && response.data.message, { type: 'error' });
                return;
              }
              $('.rpress-mobile-cart-icons').css({ display: 'flex' });
              rp_insert_cart_line(response);
              $(document.body)
                .trigger('rpress_added_to_cart', [response])
                .trigger('rpress_cart_item_added', [response]);
              rp_bump_cart_totals();
            },
            error: function () {
              window.rpress_notify('', { type: 'error' });
            }
          });
        }
      }
    });
  }

  // Remove Item from Cart
  $(document)
    .on('click', '.rpress-remove-from-cart', function (event) {
      if ($('.rpress-remove-from-cart')
        .length == 1 && !confirm(rp_scripts.confirm_empty_cart)) {
        return false;
      }
      var $this = $(this),
        removedName = $.trim($this.closest('.rpress-cart-item, .rpress_cart_item').find('.rpress-cart-item-title').first().text()),
        item = $this.data('cart-item'),
        action = $this.data('action'),
        id = $this.data('fooditem-id'),
        security = rp_scripts.edit_cart_fooditem_nonce,
        data = {
          action: action,
          cart_item: item,
          security: security
        };
      $.ajax({
        type: "POST",
        data: data,
        dataType: "json",
        url: rpress_scripts.ajaxurl,
        xhrFields: {
          withCredentials: true
        },
        success: function (response) {
          if (response.removed) {
            // Remove the $this cart item
            $("[data-cart-item='" + item + "']")
              .closest('.rpress-cart-item, .rpress_cart_item')
              .remove();
            // Check to see if the purchase form(s) for this fooditem is present on this page
            if ($('[id^=rpress_purchase_' + id + ']')
              .length) {
              $('[id^=rpress_purchase_' + id + '] .rpress_go_to_checkout')
                .hide();
              $('[id^=rpress_purchase_' + id + '] a.rpress-add-to-cart')
                .show()
                .removeAttr('data-rpress-loading');
              if (rpress_scripts.quantities_enabled == '1') {
                $('[id^=rpress_purchase_' + id + '] .rpress_fooditem_quantity_wrapper')
                  .show();
              }
            }
            rp_update_mobile_cart_summary(response);
            $(document.body)
              .trigger('rpress_quantity_updated', [response.cart_quantity]);
            if (rpress_scripts.taxes_enabled) {
              $('.cart_item.rpress_subtotal span')
                .html(response.subtotal);
              $('.cart_item.rpress_cart_tax span')
                .html(response.tax);
            }
            $('.cart_item.rpress_total span.rpress-cart-quantity')
              .html(typeof response.item_count !== 'undefined' ? response.item_count : response.cart_quantity);
            $('.cart_item.rpress_total span.cart-total')
              .html(response.total);
            if (typeof response.cart_summary === 'string') {
              rp_refresh_sidebar_cart_summary(response.cart_summary);
            }
            if (response.cart_quantity == 0) {
              rp_clear_service_selection_cookies(false);
              $('#deliveryDate').text('');
              $('#deliveryTime').text('');
              $('.delivery-items-options').hide();
              $('li.rpress-cart-meta, .cart_item.rpress_subtotal, .rpress-cart-number-of-items, .cart_item.rpress_checkout, .cart_item.rpress_cart_tax, .cart_item.rpress_total')
                .hide();
              $('.rpress-cart')
                .each(function () {
                  var cart_wrapper = $(this)
                    .parent();
                  if (cart_wrapper) {
                    cart_wrapper.addClass('cart-empty')
                    cart_wrapper.removeClass('cart-not-empty');
                  }
                  if ($(this).is('ul')) {
                    $(this)
                      .append('<li class="cart_item empty">' + rpress_scripts.empty_cart_message + '</li>');
                  }
                });
            }
            $(document.body)
              .trigger('rpress_cart_item_removed', [response]);
            // Emptying the cart was confirmed in a dialog; any other removal
            // can be undone from the message.
            if (parseInt(response.cart_quantity, 10) > 0) {
              rp_offer_undo_remove(removedName);
            }
            $('ul.rpress-cart > li.rpress-cart-item')
              .each(function (index, item) {
                $(this)
                  .find("[data-cart-item]")
                  .attr('data-cart-item', index);
                $(this)
                  .find("[data-remove-item]")
                  .attr('data-remove-item', index);
                $(this)
                  .attr('data-cart-key', index);
              });
            // check if no item in cart left
            if ($('li.rpress-cart-item')
              .length == 0) {
              $('div.rpress.item-order').hide();
              $('li.rpress-cart-meta')
                .hide();
              $('li.delivery-items-options')
                .hide();
              $('a.rpress-clear-cart')
                .hide();
            }
          }
        }
      });
      return false;
    });
  // Clear All Fooditems from Cart
  $(document)
    .on('click', 'a.rpress-clear-cart', function (e) {
      e.preventDefault();
      if (confirm(rp_scripts.confirm_empty_cart)) {
        var self = $(this);
        var old_text = self.html();
        var action = 'rpress_clear_cart';
        var data = {
          security: rp_scripts.clear_cart_nonce,
          action: action
        }
        $.ajax({
          type: "POST",
          data: data,
          dataType: "json",
          url: rp_scripts.ajaxurl,
          xhrFields: {
            withCredentials: true
          },
          beforeSend: (jqXHR, object) => {
            self.addClass('rp-loading')
            self.find('.rp-ajax-toggle-text')
              .addClass('rp-text-visibility')
          },
          complete: (jqXHR, object) => {
            self.removeClass('rp-loading')
            self.find('.rp-ajax-toggle-text')
              .removeClass('rp-text-visibility')
          },
          success: function (response) {
            if (response.status == 'success') {
              rp_clear_service_selection_cookies(false);
              $('#deliveryDate').text('');
              $('#deliveryTime').text('');
              rp_update_mobile_cart_summary(rp_format_currency_value(0), 0);
              $(document.body)
                .trigger('rpress_quantity_updated', [0]);
              $(".rpress-sidebar-main-wrap")
                .css("left", "100%")
                .removeClass('rp-cart-drawer-open');
              $('body').removeClass('rp-mobile-cart-open');
              $('ul.rpress-cart')
                .find('li.cart_item.rpress_total')
                .css('display', 'none');
              $('ul.rpress-cart')
                .find('li.cart_item.rpress_checkout')
                .css('display', 'none');
              $('ul.rpress-cart')
                .find('li.rpress-cart-item')
                .remove();
              $('ul.rpress-cart')
                .find('li.cart_item.empty')
                .remove();
              $('ul.rpress-cart')
                .find('li.rpress_subtotal')
                .remove();
              $('ul.rpress-cart')
                .find('li.rpress_cart_tax')
                .remove();
              $('ul.rpress-cart')
                .find('li.rpress-delivery-fee')
                .remove();
              rp_refresh_sidebar_cart_summary('');
              $('ul.rpress-cart')
                .append(response.response);
              $('.rpress-cart-number-of-items')
                .css('display', 'none');
              $('.delivery-items-options')
                .css('display', 'none');
              self.hide();
              // No toast: the emptied cart shows the result (3.5.1).
            }
          }
        });
      }
    });
  // Proceed to Checkout
  $(document)
    .on('click', '.cart_item.rpress_checkout a', function (e) {
      e.preventDefault();
      rp_sync_service_selection_cookies($('.rpress-delivery-wrap .rpress-tabs-wrapper:visible').first());
      var checkoutServiceType = (
        rp_getCookie('service_type') ||
        rp_get_active_service_type($('.rpress-delivery-wrap .rpress-tabs-wrapper:visible').first(), rp_scripts.default_service || 'delivery') ||
        rp_scripts.default_service ||
        'delivery'
      ).toString().toLowerCase();
      if (rp_is_old_ui_ux_enabled()) {
        if (rp_is_old_ui_delivery_context_invalid(checkoutServiceType, $('#rpress_checkout_wrap').length ? $('#rpress_checkout_wrap') : $(document))) {
          rp_popup_error_when_open(rp_get_delivery_fee_context_error(checkoutServiceType), '#rp_delivery_zone, #rp_delivery_location');
          rp_open_legacy_service_options_modal('');
          return false;
        }
        if (!rp_has_valid_delivery_fee_context(checkoutServiceType, $('#rpress_checkout_wrap').length ? $('#rpress_checkout_wrap') : $(document))) {
          rp_popup_error_when_open(rp_get_delivery_fee_context_error(checkoutServiceType), '#rp_delivery_zone, #rp_delivery_location');
          rp_open_legacy_service_options_modal('');
          return false;
        }
      }
      var CheckoutUrl = rp_scripts.checkout_page;
      var _self = $(this);
      var OrderText = _self.text();
      var action = 'rpress_proceed_checkout';
      var data = {
        action: action,
        security: rp_scripts.proceed_checkout_nonce,
      }

      $.ajax({
        type: "POST",
        data: data,
        dataType: "json",
        url: rp_scripts.ajaxurl,
        beforeSend: function () {
          _self.addClass('rp-loading');
          _self.children('.rp-ajax-toggle-text')
            .addClass('rp-text-visibility');
        },
        success: function (response) {
          if (response.status == 'error') {
            if (response.error_msg) {
              errorString = response.error_msg;
            }
            rpress_notify(errorString, { type: 'error' });
            _self.removeClass('rp-loading');
            _self.children('.rp-ajax-toggle-text')
              .removeClass('rp-text-visibility');
            if (response && response.error_type === "service_time_not_set") {
              $("#editDateTime").trigger('click');
              return;
            }
          } else {
            window.location.replace(rp_scripts.checkout_page)
            return;
          }
        }
      })
    });
  $(document)
    .on('click', 'span.special-instructions-link', function (e) {
      e.preventDefault();
      $(this)
        .parent('div')
        .find('.special-instructions')
        .toggleClass('hide');
    });
  $('body')
    .on('click', '.rpress-filter-toggle', function () {
      $('div.rpress-filter-wrapper')
        .toggleClass('active');
    });
  function rp_get_mobile_cart_quantity_value() {
    var quantityText = $('.rp-mb-quantity').first().text();
    var quantity = parseInt(quantityText, 10);

    if (isNaN(quantity) || quantity < 0) {
      quantity = 0;
    }

    return quantity;
  }

  function rp_open_mobile_cart_drawer() {
    // A lingering message would cover the drawer's close button.
    if (typeof window.rpress_notify === 'function') {
      window.rpress_notify.dismiss();
    }
    $(".rpress-sidebar-main-wrap")
      .css("left", "0%")
      .addClass('rp-cart-drawer-open');
    $('body').addClass('rp-mobile-cart-open');
    $('.rpress-mobile-cart-icons').hide();
  }

  function rp_close_mobile_cart_drawer() {
    $(".rpress-sidebar-main-wrap")
      .css("left", "100%")
      .removeClass('rp-cart-drawer-open');
    $('body').removeClass('rp-mobile-cart-open');

    if (rp_get_mobile_cart_quantity_value() > 0) {
      $('.rpress-mobile-cart-icons').css('display', 'flex');
    } else {
      $('.rpress-mobile-cart-icons').hide();
    }
  }

  $(".rp-cart-left-wrap")
    .click(function () {
      rp_open_mobile_cart_drawer();
    });
  //Triggering cart
  $(".rp-cart-right-wrap")
    .click(function () {
      $(".cart_item.rpress_checkout a")
        .trigger('click');
    });
  $(".close-cart-ic")
    .click(function () {
      rp_close_mobile_cart_drawer();
    });
  // Show Image on Modal
  if ($.fn.fancybox) {
    $(".rpress-thumbnail-popup")
      .fancybox({
        openEffect: 'elastic',
        closeEffect: 'elastic',
        helpers: {
          title: {
            type: 'inside'
          }
        }
      });
  }
  if ($(window)
    .width() > 991) {
    var totalHeight = $('header:eq(0)')
      .length > 0 ? $('header:eq(0)')
        .height() + 30 : 120;
    if ($(".sticky-sidebar")
      .length != '') {
      $('.sticky-sidebar')
        .rpressStickySidebar({
          additionalMarginTop: totalHeight,
          minWidth: 992
        });
    }
  } else {
    var totalHeight = $('header:eq(0)')
      .length > 0 ? $('header:eq(0)')
        .height() + 30 : 70;
  }
});
/* Make Addons and Variables clickable for Live Price */
jQuery(document)
  .ajaxComplete(function () {
    jQuery('#fooditem-details .food-item-list input')
      .on('click', function (event) {
        update_modal_live_price('fooditem-details');
      });
    jQuery('#fooditem-update-details .food-item-list input')
      .on('click', function (event) {
        update_modal_live_price('fooditem-update-details');
      });
  });
/* RestroPress Sticky Sidebar - Imported from rp-sticky-sidebar.js */
function rp_get_dynamic_scroll_offset() {
  var isOrderOnlineView = jQuery('body').hasClass('order-online') || jQuery('.order-online .rpress-section').length > 0;
  var overlayBottom = 0;
  var selectors = ['#wpadminbar'];
  var basePadding = 12;
  var viewportWidth = window.innerWidth || jQuery(window).width() || 1024;
  var offsetCap = viewportWidth <= 1024 ? 96 : 180;

  if (!isOrderOnlineView) {
    selectors.push('header:eq(0)');
  }

  selectors = selectors.concat([
    '.order-online .rpress-section .make-me-sticky:visible',
    '.desktop-scroll-menu .make-me-sticky:visible',
    '.mobile-scroll-menu .make-me-sticky:visible',
    '.rpress-mobile-menu-wrap .make-me-sticky:visible'
  ]);

  selectors.forEach(function (selector) {
    jQuery(selector).each(function () {
      var $element = jQuery(this);
      if (!$element.is(':visible')) {
        return;
      }

      var position = ($element.css('position') || '').toLowerCase();
      if (position !== 'fixed' && position !== 'sticky') {
        return;
      }

      var rect = this.getBoundingClientRect ? this.getBoundingClientRect() : null;
      if (!rect || rect.height <= 0 || rect.bottom <= 0) {
        return;
      }

      // Count only bars occupying the top viewport band.
      if (rect.top > 140) {
        return;
      }

      overlayBottom = Math.max(overlayBottom, rect.bottom);
    });
  });

  return Math.max(0, Math.min(offsetCap, Math.round(overlayBottom + basePadding)));
}

function rp_resolve_category_target($trigger, preferredSelector) {
  var selector = '';
  var $scope = jQuery();

  if ($trigger && $trigger.length) {
    var dataId = parseInt($trigger.data('id'), 10);
    if (!isNaN(dataId) && dataId > 0) {
      selector = '#menu-category-' + dataId;
    } else if (typeof preferredSelector === 'string' && preferredSelector.length > 0) {
      selector = preferredSelector;
    } else {
      selector = $trigger.attr('href') || '';
    }
    $scope = $trigger.closest('.rpress-section');
  } else if (typeof preferredSelector === 'string' && preferredSelector.length > 0) {
    selector = preferredSelector;
  }

  if (!selector) {
    return jQuery();
  }

  if (selector.charAt(0) !== '#') {
    selector = '#' + selector;
  }

  var $target = jQuery();

  if ($scope.length) {
    $target = $scope.find(selector + '.rpress-element-title').first();
    if (!$target.length) {
      $target = $scope.find(selector).first();
    }
  }

  if (!$target.length) {
    $target = jQuery(selector + '.rpress-element-title:visible').first();
  }
  if (!$target.length) {
    $target = jQuery(selector + '.rpress-element-title').first();
  }
  if (!$target.length) {
    $target = jQuery(selector + ':visible').first();
  }
  if (!$target.length) {
    $target = jQuery(selector).first();
  }

  // Fallback for theme overrides that still use slug anchors like "#beer" or "#milkshakes".
  if (!$target.length && selector.charAt(0) === '#') {
    var slug = selector.substring(1);
    if (slug) {
      var $byId = jQuery('#' + slug).first();
      if ($byId.length) {
        $target = $byId.closest('.rpress-element-title').length ? $byId.closest('.rpress-element-title') : $byId;
      }

      if (!$target.length && slug.indexOf('menu-category-') !== 0) {
        if ($scope.length) {
          $target = $scope.find('.menu-category-wrap[data-cat-id="' + slug + '"]').first().closest('.rpress-element-title');
          if (!$target.length) {
            $target = $scope.find('.menu-category-wrap[data-cat-id="' + slug + '"]').first();
          }
        }
        if (!$target.length) {
          $target = jQuery('.menu-category-wrap[data-cat-id="' + slug + '"]:visible').first().closest('.rpress-element-title');
        }
        if (!$target.length) {
          $target = jQuery('.menu-category-wrap[data-cat-id="' + slug + '"]').first().closest('.rpress-element-title');
        }
        if (!$target.length) {
          $target = jQuery('.menu-category-wrap[data-cat-id="' + slug + '"]').first();
        }
        if (!$target.length) {
          var $matchedLink = jQuery('.rpress-category-link[href="#' + slug + '"]').first();
          if ($matchedLink.length) {
            var catTermId = $matchedLink.data('id');
            if (catTermId) {
              $target = jQuery('#menu-category-' + catTermId).first();
            }
          }
        }
      }
    }
  }

  var normalizeCategoryLabel = function (text) {
    return (text || '')
      .replace(/\(\s*\d+\s*\)/g, '')
      .replace(/\s+\d+\s*$/, '')
      .replace(/\s+/g, ' ')
      .trim()
      .toLowerCase();
  };

  var getLinkLabel = function () {
    if (!$trigger || !$trigger.length) {
      return '';
    }
    var $clone = $trigger.clone();
    $clone.find('span').remove();
    return normalizeCategoryLabel($clone.text());
  };

  var getHeadingLabel = function ($heading) {
    if (!$heading || !$heading.length) {
      return '';
    }
    var $title = $heading.find('h5.rpress-cat').first();
    return normalizeCategoryLabel($title.length ? $title.text() : $heading.text());
  };

  // Guard against mismatched link->href mappings by validating label vs heading.
  if ($target.length && $trigger && $trigger.length) {
    var linkLabel = getLinkLabel();
    var targetLabel = getHeadingLabel($target);
    var mismatch = (
      linkLabel &&
      targetLabel &&
      targetLabel.indexOf(linkLabel) === -1 &&
      linkLabel.indexOf(targetLabel) === -1
    );

    if (mismatch) {
      var $candidateHeadings = $scope.length
        ? $scope.find('.rpress-element-title')
        : jQuery('.rpress-element-title');

      var $matchingByLabel = $candidateHeadings.filter(function () {
        var label = getHeadingLabel(jQuery(this));
        return label === linkLabel || label.indexOf(linkLabel) !== -1 || linkLabel.indexOf(label) !== -1;
      }).first();

      if ($matchingByLabel.length) {
        $target = $matchingByLabel;
      } else {
        var $siblings = $trigger.closest('ul').find('a');
        var linkIndex = $siblings.index($trigger);
        if (linkIndex >= 0 && linkIndex < $candidateHeadings.length) {
          $target = $candidateHeadings.eq(linkIndex);
        }
      }
    }
  }

  return $target;
}

function rp_scroll_to_category_target($target) {
  if (!$target || !$target.length) {
    return;
  }

  var $page = jQuery('html, body');
  var initialOffset = rp_get_dynamic_scroll_offset();
  var initialDestination = Math.max(0, $target.offset().top - initialOffset);

  $page.stop(true).animate({
    scrollTop: initialDestination
  }, 420, function () {
    var raf = window.requestAnimationFrame || function (cb) {
      window.setTimeout(cb, 16);
    };

    raf(function () {
      if (!$target.length) {
        return;
      }

      var liveOffset = rp_get_dynamic_scroll_offset();
      var rect = $target[0].getBoundingClientRect();
      var delta = rect.top - liveOffset;

      if (Math.abs(delta) > 3) {
        var correctedDestination = Math.max(0, jQuery(window).scrollTop() + delta);
        $page.stop(true).animate({
          scrollTop: correctedDestination
        }, 160);
      }
    });
  });
}

function rp_close_action_menu_if_open() {
  var container = document.querySelector('.container-actionmenu');
  var burger = document.getElementById('actionburger');
  var menu = document.querySelector('.actionmenu');

  if (!container || !burger || !menu) {
    return;
  }

  if (!burger.classList.contains('is-expanded')) {
    return;
  }

  burger.classList.remove('is-expanded');
  menu.classList.remove('slides-up');
  menu.classList.add('slides-down');

  var icon = burger.querySelector('i');
  var textNode = burger.querySelector('.menu-text');
  var menuText = burger.getAttribute('data-text-menu') || 'Menu';
  var menuIcon = burger.getAttribute('data-icon-menu') || 'fa fa-cutlery';

  if (icon) {
    icon.className = menuIcon;
  }
  if (textNode) {
    textNode.textContent = menuText;
  }
}

jQuery(function ($) {
  // The sidebar cart follows the scroll with CSS sticky (rpress-menu.css).
  // A theme wrapper with overflow set stops sticky from working; then the
  // body class hands the cart back to the sticky-sidebar script.
  var cartCol = document.querySelector('.rpress-menu-v2 > .rpress-sidebar-cart');
  if (cartCol) {
    // Stop below <body>: its overflow is applied to the viewport and does
    // not stop sticky (and it is locked while a sheet is open). clip does
    // not make a scroll box either.
    for (var el = cartCol.parentElement; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
      var cs = window.getComputedStyle(el);
      if (/(auto|scroll|hidden)/.test(cs.overflowX + ' ' + cs.overflowY)) {
        document.body.classList.add('rp-cart-script-sticky');
        break;
      }
    }
  }
  if ($(window).width() > 991) {
    if ($(".sticky-sidebar").length > 0) {
      $('.sticky-sidebar').rpressStickySidebar({
        additionalMarginTop: rp_get_dynamic_scroll_offset(),
        minWidth: 992
      });
    }
  }
  // Category Navigation
  $('body')
    .on('click', '.rpress-category-link', function (e) {
      e.preventDefault();
      var $target = rp_resolve_category_target($(this));
      if (!$target.length) {
        return;
      }
      rp_scroll_to_category_target($target);
    });
  $('.rpress-category-item')
    .on('click', function () {
      $('.rpress-category-item')
        .removeClass('current');
      $(this)
        .addClass('current');
    });
});
jQuery(function ($) {
  // Dedicated handler for bottom mobile action-menu category links.
  // This ensures the action-menu path always scrolls via controlled offset logic.
  $('body')
    .off('click.rpActionMenuCategory', '.container-actionmenu .actionmenu a[href^="#menu-category-"]')
    .on('click.rpActionMenuCategory', '.container-actionmenu .actionmenu a[href^="#menu-category-"]', function (e) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();

      var $link = $(this);
      var $target = rp_resolve_category_target($link, $link.attr('href') || '');
      var selectedHref = $link.attr('href') || '';
      var selectedTermId = selectedHref.replace('#menu-category-', '');

      // Keep all category nav UIs in sync immediately on click.
      $('.container-actionmenu .actionmenu .cd-dropdown-content a').removeClass('mnuactive');
      $link.addClass('mnuactive');

      if (selectedTermId) {
        $('.pn-ProductNav_Link').removeAttr('aria-selected');
        $('.pn-ProductNav_Link[href="#menu-category-' + selectedTermId + '"]')
          .attr('aria-selected', 'true')
          .addClass('mnuactive');

        $('.rpress-category-lists .rpress-category-link').removeClass('active');
        $('.rpress-category-lists .rpress-category-link').parent().removeClass('current');
        var $listMatch = $('.rpress-category-lists .rpress-category-link[data-id="' + selectedTermId + '"]').first();
        if ($listMatch.length) {
          $listMatch.addClass('active');
          $listMatch.parent().addClass('current');
        }
      }

      rp_close_action_menu_if_open();

      if ($target.length) {
        setTimeout(function () {
          rp_scroll_to_category_target($target);
        }, 60);
      }

      return false;
    });

  // Smooth scroll for category dropdown and horizontal nav
  $('body').on('click', '.cd-dropdown-content a, .pn-ProductNav_Link', function (e) {
    e.preventDefault();
    e.stopPropagation();

    const $link = $(this);
    const targetSelector = $link.attr('href') || '';
    const $target = rp_resolve_category_target($link, targetSelector);
    const isActionMenuLink = $link.closest('.container-actionmenu').length > 0;
    const isCdDropdownLink = $link.closest('.cd-dropdown').length > 0;
    const selectedTermId = targetSelector.replace('#menu-category-', '');

    if (isActionMenuLink) {
      rp_close_action_menu_if_open();
    }

    if (isCdDropdownLink) {
      $('.cd-dropdown').removeClass('dropdown-is-active');
      $('.cd-dropdown-trigger').removeClass('dropdown-is-active');
      $('body').removeClass('cd-overlay-open');
      $('.rpress-cat-overlay').remove();
      $('.rpress-mobile-cart-icons').show();
    }

    if ($target.length) {
      setTimeout(function () {
        rp_scroll_to_category_target($target);
      }, (isActionMenuLink || isCdDropdownLink) ? 80 : 0);
    }

    if (selectedTermId) {
      $('.rpress-category-lists .rpress-category-link').removeClass('active');
      $('.rpress-category-lists .rpress-category-link').parent().removeClass('current');
      var $listLink = $('.rpress-category-lists .rpress-category-link[data-id="' + selectedTermId + '"]').first();
      if ($listLink.length) {
        $listLink.addClass('active');
        $listLink.parent().addClass('current');
      }
    }

    // Set aria-selected on horizontal nav
    if ($link.hasClass('pn-ProductNav_Link')) {
      $('.pn-ProductNav_Link').removeAttr('aria-selected');
      $link.attr('aria-selected', 'true');
    }

    // Highlight dropdown item
    if ($link.closest('.cd-dropdown-content').length) {
      $('.cd-dropdown-content li a').removeClass('mnuactive');
      $link.addClass('mnuactive');
    }
  });

  // Automatically scroll to and activate category section when opening URL with a hash (e.g. #milkshakes)
  function rp_scroll_to_hash_category(hash) {
    try {
      rp_scroll_to_hash_category_target(hash);
    } catch (e) {
      // The hash is not a category (e.g. #gid=0) and is not a valid selector.
    }
  }

  function rp_scroll_to_hash_category_target(hash) {
    if (!hash || typeof hash !== 'string') {
      return;
    }
    var cleanHash = hash.replace(/^#/, '').trim();
    if (!cleanHash) {
      return;
    }

    var $target = rp_resolve_category_target(null, '#' + cleanHash);
    if (!$target.length) {
      var $byId = $('#' + cleanHash);
      if ($byId.length) {
        $target = $byId.closest('.rpress-element-title').length ? $byId.closest('.rpress-element-title') : $byId;
      }
    }
    if (!$target.length) {
      var $link = $('.rpress-category-link[href="#' + cleanHash + '"], .rpress-category-link[href="#' + cleanHash.toLowerCase() + '"]').first();
      if ($link.length) {
        $target = rp_resolve_category_target($link);
      }
    }
    if (!$target.length) {
      var lowerSlug = cleanHash.toLowerCase();
      $('.menu-category-wrap').each(function () {
        var catId = ($(this).attr('data-cat-id') || '').toLowerCase();
        if (catId === lowerSlug) {
          $target = $(this).closest('.rpress-element-title').length ? $(this).closest('.rpress-element-title') : $(this);
          return false;
        }
      });
    }

    if ($target && $target.length) {
      var termId = $target.attr('data-term-id') || $target.find('.menu-category-wrap').first().data('cat-id') || cleanHash;
      if (termId) {
        $('.rpress-category-lists .rpress-category-link').removeClass('active');
        $('.rpress-category-lists .rpress-category-link').parent().removeClass('current');
        var $activeLink = $('.rpress-category-lists .rpress-category-link[href="#' + cleanHash + '"], .rpress-category-lists .rpress-category-link[data-id="' + termId + '"]').first();
        if ($activeLink.length) {
          $activeLink.addClass('active');
          $activeLink.parent().addClass('current');
        }

        $('.pn-ProductNav_Link').removeAttr('aria-selected').removeClass('mnuactive');
        $('.pn-ProductNav_Link[href="#menu-category-' + termId + '"], .pn-ProductNav_Link[href="#' + cleanHash + '"]')
          .attr('aria-selected', 'true').addClass('mnuactive');
        $('.cd-dropdown-content a').removeClass('mnuactive');
        $('.cd-dropdown-content a[href="#menu-category-' + termId + '"], .cd-dropdown-content a[href="#' + cleanHash + '"]').addClass('mnuactive');
      }

      rp_scroll_to_category_target($target);
    }
  }

  if (window.location.hash) {
    setTimeout(function () {
      rp_scroll_to_hash_category(window.location.hash);
    }, 150);
  }

  $(window).on('load', function () {
    if (window.location.hash) {
      setTimeout(function () {
        rp_scroll_to_hash_category(window.location.hash);
      }, 200);
    }
  });

  $(window).on('hashchange', function () {
    if (window.location.hash) {
      rp_scroll_to_hash_category(window.location.hash);
    }
  });

});

/* Cart Quantity Changer - Imported from cart-quantity-changer.js */
jQuery(function ($) {
  //quantity Minus
  var liveQtyVal;
  jQuery(document)
    .on('click', '.qtyminus', function (e) {
      // Stop acting like a button
      e.preventDefault();
      // Get the field name
      fieldName = 'quantity';
      // Get its current value
      var currentVal = parseInt(jQuery('input[name=' + fieldName + ']')
        .val());
      // If it isn't undefined or its greater than 0
      if (!isNaN(currentVal) && currentVal > 1) {
        // Decrement one only if value is > 1
        jQuery('input[name=' + fieldName + ']')
          .val(currentVal - 1);
        jQuery('.qtyplus')
          .removeAttr('style');
        liveQtyVal = currentVal - 1;
      } else {
        // Otherwise put a 0 there
        jQuery('input[name=' + fieldName + ']')
          .val(1);
        jQuery('.qtyminus')
          .css('cursor', 'not-allowed');
        liveQtyVal = 1;
      }
      console.log(liveQtyVal);

      jQuery(this)
        .parents('footer.modal-footer')
        .find('a.submit-fooditem-button')
        .attr('data-item-qty', liveQtyVal);
      jQuery(this)
        .parents('footer.modal__footer')
        .find('a.submit-fooditem-button')
        .attr('data-item-qty', liveQtyVal);
      // Updating live price as per quantity
      var total_price = parseFloat(jQuery('#rpressModal .cart-item-price')
        .attr('data-current'));
      var new_price = parseFloat(total_price * liveQtyVal);
      new_price_v = rp_format_currency_value(new_price);
      jQuery('#rpressModal .cart-item-price')
        .html(new_price_v);
    });
  jQuery(document)
    .on('click', '.qtyplus', function (e) {
      // Stop acting like a button
      e.preventDefault();
      // Get the field name
      fieldName = 'quantity';
      // Get its current value
      var currentVal = parseInt(jQuery('input[name=' + fieldName + ']').val());
      // If is not undefined
      if (!isNaN(currentVal)) {
        jQuery('input[name=' + fieldName + ']')
          .val(currentVal + 1);
        jQuery('.qtyminus')
          .removeAttr('style');
        liveQtyVal = currentVal + 1;
      } else {
        // Otherwise put a 0 there
        jQuery('input[name=' + fieldName + ']')
          .val(1);
        liveQtyVal = 1;
      }
      jQuery(this)
        .parents('footer.modal__footer')
        .find('a.submit-fooditem-button')
        .attr('data-item-qty', liveQtyVal);
      jQuery(this)
        .parents('footer.modal__footer')
        .find('a.submit-fooditem-button')
        .attr('data-item-qty', liveQtyVal);
      // Updating live price as per quantity
      var total_price = parseFloat(jQuery('#rpressModal .cart-item-price')
        .attr('data-current'));
      var new_price = parseFloat(total_price * liveQtyVal);
      new_price_v = rp_format_currency_value(new_price);
      jQuery('#rpressModal .cart-item-price')
        .html(new_price_v);
    });
  jQuery(document)
    .on("input", ".qty", function () {
      this.value = this.value.replace(/\D/g, '');
    });
  jQuery(document)
    .on('keyup', '.qty', function (e) {
      // Updating live price as per quantity
      liveQtyVal = jQuery(this)
        .val();
      var total_price = parseFloat(jQuery('#rpressModal .cart-item-price')
        .attr('data-current'));
      var new_price = parseFloat(total_price * liveQtyVal);
      new_price_v = rp_format_currency_value(new_price);
      jQuery('#rpressModal .cart-item-price')
        .html(new_price_v);
    });
});
jQuery(function ($) {
  var $searchInput = $('#rpress-food-search');
  if (!$searchInput.length) {
    return;
  }

  var $searchClearBtn = $('.rpress-search-clear');
  var searchDebounceTimer = null;

  // Unicode diacritics stripping and string normalization
  function rpNormalizeSearchText(str) {
    if (!str) return '';
    return String(str)
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^\w\s]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  // Pre-index or retrieve food item title data
  function getFoodItemTitleData($item) {
    var data = $item.data('rpSearchData');
    if (!data) {
      var termId = String($item.attr('data-term-id') || $item.data('term-id') || '');
      var $titleNode = $item.find('.food-title, .rpress_fooditem_title, .rpress-title-holder h3').first();
      var title = $titleNode.text().trim();
      var normalizedTitle = rpNormalizeSearchText(title);

      data = {
        termId: termId,
        title: title,
        normalized: normalizedTitle
      };
      $item.data('rpSearchData', data);
    }
    return data;
  }

  // Ensure "No search results" placeholder card exists in view containers
  // Strings arrive already escaped (esc_html__) from rp_scripts.
  function rpSearchText(key, fallback) {
    return (typeof rp_scripts !== 'undefined' && rp_scripts[key]) ? rp_scripts[key] : fallback;
  }

  function ensureNoResultsPlaceholder($container) {
    var $emptyState = $container.find('.rpress-no-search-results');
    if (!$emptyState.length) {
      $emptyState = $(
        '<div class="rpress-no-search-results" style="display:none;">' +
          '<div class="rpress-no-search-results-icon">&#128269;</div>' +
          '<h4 class="rpress-no-search-results-title">' + rpSearchText('search_no_results_title', 'No menu items found') + '</h4>' +
          '<p class="rpress-no-search-results-desc">' + rpSearchText('search_no_results_desc', 'No items matched your search query.') + '</p>' +
          '<button type="button" class="rpress-no-search-results-reset">' + rpSearchText('search_view_full_menu', 'View Full Menu') + '</button>' +
        '</div>'
      );
      var $firstItem = $container.find('.rpress-element-title, .rpress_fooditem, .rpress-grid-main-wrap').first();
      if ($firstItem.length) {
        $emptyState.insertBefore($firstItem);
      } else {
        $container.append($emptyState);
      }
    }
    return $emptyState;
  }

  // Reset entire menu back to normal state
  function resetMenuSearchState() {
    $searchClearBtn.hide();

    // Reset items
    $('.rpress_fooditem')
      .removeClass('rp-search-hidden rp-search-match');

    // Reset category headings
    $('.rpress-element-title')
      .removeClass('rp-search-hidden rp-search-match not-matched matched');

    // Reset grid wrappers
    $('.rpress-grid-main-wrap')
      .removeClass('rp-search-hidden rp-search-match');

    // Hide empty state cards
    $('.rpress-no-search-results').hide();

    // Reset all navigation links
    $('.rpress-category-lists .rpress-category-item, .rpress-category-lists li').show();
    $('.cd-dropdown-content li').show();
    $('.pn-ProductNav_Contents .pn-ProductNav_Link, #pnProductNavContentsMobile .pn-ProductNav_Link').show();
  }

  // Perform the food title search
  function performFoodSearch() {
    var rawQuery = $.trim($searchInput.val() || '');

    if (rawQuery === '') {
      resetMenuSearchState();
      return;
    }

    $searchClearBtn.show();

    var normQuery = rpNormalizeSearchText(rawQuery);
    var tokens = normQuery.split(/\s+/).filter(Boolean);

    if (tokens.length === 0) {
      resetMenuSearchState();
      return;
    }

    var $containers = $('.rpress_fooditems_list, .rpress_fooditems_grid');
    if (!$containers.length) {
      $containers = $('.rpress-section');
    }

    var visibleTermIds = {};
    var totalMatches = 0;

    // Filter each container
    $containers.each(function () {
      var $container = $(this);
      ensureNoResultsPlaceholder($container);

      // Check all food items in container
      $container.find('.rpress_fooditem').each(function () {
        var $item = $(this);
        var itemData = getFoodItemTitleData($item);

        // Strict title match against all tokens (AND logic)
        var isMatch = true;
        for (var i = 0; i < tokens.length; i++) {
          if (itemData.normalized.indexOf(tokens[i]) === -1) {
            isMatch = false;
            break;
          }
        }

        if (isMatch) {
          totalMatches++;
          $item.removeClass('rp-search-hidden').addClass('rp-search-match');
          if (itemData.termId) {
            visibleTermIds[itemData.termId] = true;
          }
        } else {
          $item.addClass('rp-search-hidden').removeClass('rp-search-match');
        }
      });

      // Filter category titles in list view
      $container.find('.rpress-element-title').each(function () {
        var $title = $(this);
        var catId = String($title.data('term-id') || $title.attr('data-term-id') || ($title.attr('id') || '').replace('menu-category-', ''));
        if (visibleTermIds[catId]) {
          $title
            .removeClass('rp-search-hidden not-matched')
            .addClass('rp-search-match matched');
        } else {
          $title
            .addClass('rp-search-hidden not-matched')
            .removeClass('rp-search-match matched');
        }
      });

      // Filter grid wrappers in grid view
      $container.find('.rpress-grid-main-wrap').each(function () {
        var $wrap = $(this);
        var hasVisibleItems = $wrap.find('.rpress_fooditem.rp-search-match').length > 0;
        if (hasVisibleItems) {
          $wrap.removeClass('rp-search-hidden').addClass('rp-search-match');
          $wrap.find('.rpress-element-title').removeClass('rp-search-hidden not-matched').addClass('rp-search-match matched');
        } else {
          $wrap.addClass('rp-search-hidden').removeClass('rp-search-match');
          $wrap.find('.rpress-element-title').addClass('rp-search-hidden not-matched').removeClass('rp-search-match matched');
        }
      });

      // Show or hide empty state
      var $emptyState = ensureNoResultsPlaceholder($container);
      if (totalMatches === 0) {
        var escapedQuery = $('<div>').text(rawQuery).html();
        $emptyState.find('.rpress-no-search-results-desc').html(
          rpSearchText('search_no_results_query', 'No menu items matched "%s". Try checking for spelling or searching for another term.')
            .replace('%s', '<strong>' + escapedQuery + '</strong>')
        );
        $emptyState.show();
      } else {
        $emptyState.hide();
      }
    });

    // Update Category Navigation Links
    // 1. Sidebar category list
    $('.rpress-category-lists .rpress-category-link').each(function () {
      var catId = String($(this).data('id') || $(this).attr('data-id') || '');
      var $parentLi = $(this).closest('li, .rpress-category-item');
      if (visibleTermIds[catId]) {
        $parentLi.show();
      } else {
        $parentLi.hide();
      }
    });

    // 2. Mobile dropdown menu
    $('.cd-dropdown-content a[href*="#menu-category-"]').each(function () {
      var href = $(this).attr('href') || '';
      var catId = href.replace(/.*#menu-category-/, '');
      if (visibleTermIds[catId]) {
        $(this).closest('li').show();
      } else {
        $(this).closest('li').hide();
      }
    });

    // 3. Horizontal navigation tabs (desktop & mobile)
    $('.pn-ProductNav_Contents .pn-ProductNav_Link, #pnProductNavContentsMobile .pn-ProductNav_Link').each(function () {
      var href = $(this).attr('href') || '';
      var catId = href.replace(/.*#menu-category-/, '').replace(/.*#/, '');
      if (visibleTermIds[catId]) {
        $(this).show();
      } else {
        $(this).hide();
      }
    });
  }

  // Clear search and reset UI
  function clearSearch() {
    $searchInput.val('');
    resetMenuSearchState();
    $searchInput.focus();
  }

  // Event handlers
  $searchInput.on('input keyup paste search change', function (e) {
    if (e.which === 27) { // Escape key
      clearSearch();
      return;
    }

    var val = $(this).val();
    if (!val) {
      clearTimeout(searchDebounceTimer);
      resetMenuSearchState();
      return;
    }

    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(function () {
      performFoodSearch();
    }, 120);
  });

  // Clear button click
  $(document).on('click', '.rpress-search-clear', function (e) {
    e.preventDefault();
    clearSearch();
  });

  // Empty state "View full menu" button click
  $(document).on('click', '.rpress-no-search-results-reset', function (e) {
    e.preventDefault();
    clearSearch();
  });

  // If page loaded with value already in search input
  if ($searchInput.val()) {
    performFoodSearch();
  }
});

/* RestroPress active category highlighter */
jQuery(function ($) {
  const rp_category_links = $('.rpress-category-lists .rpress-category-link');
  const rp_category_links_grid = $('#pnProductNavContents .pn-ProductNav_Link, #pnProductNavContentsMobile .pn-ProductNav_Link');
  if (rp_category_links.length > 0) {
    function rp_apply_list_active_term(termId) {
      if (typeof termId === 'undefined' || termId === null || termId === '') {
        return;
      }
      var normalizedId = String(termId);
      var $matchedLink = rp_category_links.filter(function () {
        return String($(this).data('id') || '') === normalizedId;
      }).first();

      if (!$matchedLink.length) {
        return;
      }

      rp_category_links.removeClass('active');
      $matchedLink.addClass('active');

      rp_category_links.parent().removeClass('current');
      $matchedLink.parent().addClass('current');
    }

    function rp_detect_active_term_from_scroll() {
      var anchorLine = rp_get_dynamic_scroll_offset() + 2;
      var activeTermId = '';
      var firstVisibleTermId = '';

      $('.rpress-element-title[id^="menu-category-"]:visible').each(function () {
        var $heading = $(this);
        var termId = String($heading.data('term-id') || '').trim();
        if (!termId) {
          var fallbackId = String($heading.attr('id') || '').replace('menu-category-', '');
          termId = fallbackId.trim();
        }
        if (!termId) {
          return;
        }

        var top = this.getBoundingClientRect().top;
        if (!firstVisibleTermId && top > -120) {
          firstVisibleTermId = termId;
        }
        if (top <= anchorLine) {
          activeTermId = termId;
        }
      });

      return activeTermId || firstVisibleTermId || '';
    }

    var rp_update_list_active_on_scroll = function () {
      rp_apply_list_active_term(rp_detect_active_term_from_scroll());
    };

    // Immediate visual selection for clicked list categories.
    $('body')
      .off('click.rpListActive', '.rpress-category-lists .rpress-category-link')
      .on('click.rpListActive', '.rpress-category-lists .rpress-category-link', function () {
        rp_apply_list_active_term($(this).data('id'));
      });

    rp_update_list_active_on_scroll();
    window.addEventListener('scroll', rp_update_list_active_on_scroll, { passive: true });
    window.addEventListener('resize', rp_update_list_active_on_scroll);
  }

  if (rp_category_links_grid.length > 0) {
    const header_height = $('header:eq(0)').height();
    // Drive BOTH the desktop and mobile category navs (identical markup, different
    // IDs). Previously only the desktop nav was wired, so on mobile the active
    // category never highlighted or moved its indicator on scroll.
    const navGroups = [
      { $nav: $('#pnProductNav'),       $contents: $('#pnProductNavContents'),       $indicator: $('#pnIndicator') },
      { $nav: $('#pnProductNavMobile'), $contents: $('#pnProductNavContentsMobile'), $indicator: $('#pnIndicatorMobile') }
    ].filter(function (g) { return g.$contents.length; });
    let current_category = rp_category_links_grid.eq(0).attr('href').substr(1);

    navGroups.forEach(function (g) {
      if (g.$contents.css('position') === 'static') {
        g.$contents.css('position', 'relative');
      }
    });

    function rpNavGroupVisible(g) {
      return g.$contents.length && g.$contents.is(':visible') && g.$contents[0].getBoundingClientRect().width > 0;
    }

    // ---- helper: position one group's indicator under its active link ----
    function moveIndicatorInGroup(g, $link) {
      if (!$link || !$link.length || !g.$indicator.length) return;
      const linkRect = $link[0].getBoundingClientRect();
      const contentsRect = g.$contents[0].getBoundingClientRect();
      const left = Math.round(linkRect.left - contentsRect.left + (g.$contents.scrollLeft() || 0));
      const width = Math.round(linkRect.width);
      g.$indicator.css({ width: width + 'px', transform: 'translateX(' + left + 'px)' });
      scrollActiveIntoView(g, $link);
    }

    // ---- move the indicator under the active category in every VISIBLE nav ----
    function moveIndicatorTo(category) {
      navGroups.forEach(function (g) {
        if (!rpNavGroupVisible(g)) return; // skip the hidden nav (e.g. mobile on desktop)
        const $link = g.$contents.find('.pn-ProductNav_Link').filter('[href="#' + category + '"]');
        if ($link.length) moveIndicatorInGroup(g, $link);
      });
    }

    // ---- helper: scroll a group's scroller so the link is visible/centered ----
    function scrollActiveIntoView(g, $link) {
      if (!$link || !$link.length) return;

      // Choose real scroller (outer nav) - fallback to contents if outer missing
      const $scroller = g.$nav.length ? g.$nav : g.$contents;
      if (!$scroller.length) return;

      const scrollerEl = $scroller[0];
      const maxScroll = scrollerEl.scrollWidth - scrollerEl.clientWidth;

      const linkRect = $link[0].getBoundingClientRect();
      const scrollerRect = scrollerEl.getBoundingClientRect();

      // Current scrollLeft
      const currentScroll = $scroller.scrollLeft();

      // left of link relative to scrollable content coordinates:
      // (element left on screen - scroller left on screen) + currentScroll
      let leftRelativeToScroller = linkRect.left - scrollerRect.left + currentScroll;

      // center the link
      let desired = leftRelativeToScroller - (scrollerEl.clientWidth / 2) + ($link.outerWidth() / 2);

      // clamp
      desired = Math.max(0, Math.min(desired, maxScroll));

      // If the inner contents currently has a transform (arrow animation in progress),
      // animated scrollLeft may behave unexpectedly. In that case use scrollIntoView fallback:
      const contentsTransform = getComputedStyle(g.$contents[0]).transform;
      if (contentsTransform && contentsTransform !== 'none') {
        // fallback - ask the browser to scroll the nearest scrollable ancestor
        try {
          $link[0].scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
          return;
        } catch (e) {
          // if not supported, continue to jQuery animate fallback
        }
      }

      // animate scrollLeft (smooth)
      $scroller.stop().animate({ scrollLeft: desired }, 350);
    }

    // ---- main scanning function (updates current_category + classes) ----
    function RpScrollingCategoriesgrid() {
      // determine current category based on section positions
      rp_category_links_grid.each(function () {
        const section_id = $(this).attr('href').substr(1);
        const section = document.getElementById(section_id);
        if (section && section.getBoundingClientRect().top < header_height + 40) {
          current_category = section_id;
        }
      });

      // Update active link classes/aria
      const $activeLink = rp_category_links_grid
        .removeAttr('aria-selected').removeClass('mnuactive')
        .filter(`[href="#${current_category}"]`)
        .attr('aria-selected', 'true').addClass('mnuactive');

      // Move indicator + ensure visible (in every visible nav)
      if ($activeLink.length) {
        moveIndicatorTo(current_category);
      }

      // Sync the dropdown menu
      $(".cd-dropdown-content a")
        .removeClass("mnuactive")
        .filter(`[href="#${current_category}"]`)
        .addClass("mnuactive");
    }

    // Run once on load
    RpScrollingCategoriesgrid();

    // Update on page scroll / resize (throttle-friendly native listeners)
    window.addEventListener('scroll', RpScrollingCategoriesgrid, { passive: true });
    window.addEventListener('resize', RpScrollingCategoriesgrid);

    // Utility to get current section in view (used elsewhere)
    function getCurrentCategoryInView() {
      let scrollTop = $(window).scrollTop();
      let current = null;

      $(".rpress-category-lists .rpress-category-wrap").each(function () {
        if ($(this).offset().top <= scrollTop + 100) {
          current = $(this).attr("id");
        }
      });

      return current;
    }

    // On window scroll (content scroll, not nav scroll) Ã¢â‚¬â€ keep dropdown and indicator in sync
    $(window).on("scroll", function () {
      let current = getCurrentCategoryInView();
      if (!current) return;

      const $active = rp_category_links_grid.filter(`[href="#${current}"]`);
      if ($active.length) {
        moveIndicatorTo(current);

        // Sync dropdown
        const activeHref = $active.attr("href");
        $(".cd-dropdown-content a").removeClass("mnuactive");
        $(`.cd-dropdown-content a[href="${activeHref}"]`).addClass("mnuactive");
      }
    });

    // Nav link click instant feedback
    $(document).on("click", ".pn-ProductNav_Link", function (e) {
      const $this = $(this);
      // Move indicator & scroll into view immediately (in every visible nav)
      moveIndicatorTo($this.attr("href").substr(1));

      // Sync dropdown
      const activeHref = $this.attr("href");
      $(".cd-dropdown-content a").removeClass("mnuactive");
      $(`.cd-dropdown-content a[href="${activeHref}"]`).addClass("mnuactive");
    });

  }

  $(document)
    .ready(function () {
      var getActiveServiceTimeSelect = (typeof window.rp_get_active_service_time_select === 'function')
        ? window.rp_get_active_service_time_select
        : function ($scope, preferredServiceType) {
          var $root = ($scope && $scope.length) ? $scope : $(document);
          var serviceType = (preferredServiceType || '').toLowerCase();
          var $select = $();

          if (serviceType) {
            $select = $root.find('.delivery-settings-wrapper#nav-' + serviceType + ' .rpress-hrs').first();
            if ($select.length) {
              return $select;
            }
          }

          $select = $root.find('.delivery-settings-wrapper.active .rpress-hrs').first();
          if ($select.length) {
            return $select;
          }

          return $root.find('#rpress-delivery-hours, .rpress-hrs').first();
        };

      var restoreServiceTimeSelect = (typeof window.rp_restore_service_time_select === 'function')
        ? window.rp_restore_service_time_select
        : function ($select, serviceTime) {
          if (!$select || !$select.length) {
            return '';
          }

          var requestedTime = (serviceTime || '').trim();
          var selectedValue = '';

          if (requestedTime && $select.find('option[value="' + requestedTime + '"]').length) {
            selectedValue = requestedTime;
          } else if (requestedTime) {
            var $matchingOption = $select.find('option').filter(function () {
              return $(this).text().trim() === requestedTime;
            }).first();
            if ($matchingOption.length) {
              selectedValue = $matchingOption.val();
            }
          }

          if (!selectedValue) {
            var $firstSelectableOption = $select.find('option').filter(function () {
              var optionValue = ($(this).val() || '').toString().trim();
              return optionValue !== '' && !$(this).prop('disabled');
            }).first();
            if (!$firstSelectableOption.length) {
              $firstSelectableOption = $select.find('option').first();
            }
            selectedValue = $firstSelectableOption.val() || '';
          }

          if (selectedValue) {
            $select.val(selectedValue);
          }

          return selectedValue;
        };
      var applyServiceDefaults = (typeof window.rp_apply_service_defaults === 'function')
        ? window.rp_apply_service_defaults
        : null;

      var checkoutUpdateInFlight = false;
      var lastCheckoutServiceType = '';
      var checkoutServiceTabSelector = '#rpress_checkout_wrap .single-service-selected, .rp-checkout-service-option .single-service-selected, #rpress_checkout_order_details .rpress-delivery-options .single-service-selected, .rpress-delivery-options .single-service-selected, #rpressdeliveryTab .single-service-selected';
      var checkoutServiceTimeSelector = '#rpress_checkout_wrap .rpress-hrs, .rp-checkout-service-option .rpress-hrs, #rpress_checkout_order_details .rpress-delivery-options .rpress-hrs, .rpress-hrs';
      var getCheckoutServiceScope = function () {
        var $scope = $('.rp-checkout-service-option').first();
        if ($scope.length) {
          return $scope;
        }

        $scope = $('#rpress_checkout_order_details .rpress-delivery-options .rpress-tabs-wrapper').first();
        if ($scope.length) {
          return $scope;
        }

        $scope = $('#rpress_checkout_order_details .rpress-tabs-wrapper').first();
        if ($scope.length) {
          return $scope;
        }

        $scope = $('#rpress_checkout_wrap .rpress-delivery-options .rpress-tabs-wrapper').first();
        if ($scope.length) {
          return $scope;
        }

        $scope = $('.rpress-delivery-wrap .rpress-tabs-wrapper').first();
        if ($scope.length) {
          return $scope;
        }

        return $('#rpress_checkout_wrap').first();
      };
      var findCheckoutServiceTab = function (serviceType) {
        serviceType = (serviceType || '').toLowerCase();
        if (!serviceType) {
          return $();
        }

        var $scope = getCheckoutServiceScope();
        if (!$scope.length) {
          return $();
        }

        return $scope.find('#rpressdeliveryTab .single-service-selected[data-service-type="' + serviceType + '"]')
          .first();
      };
      var syncCheckoutServiceTabs = function (serviceType) {
        serviceType = (serviceType || '').toLowerCase();
        if (!serviceType) {
          return;
        }

        var $activeServiceTab = findCheckoutServiceTab(serviceType);
        if (!$activeServiceTab.length) {
          return;
        }

        var $wrapper = $activeServiceTab.closest('.rpress-tabs-wrapper');
        $wrapper.find('#rpressdeliveryTab .nav-item').removeClass('active');
        $wrapper.find('#rpressdeliveryTab .single-service-selected')
          .removeClass('active')
          .attr('aria-selected', 'false');

        $activeServiceTab
          .addClass('active')
          .attr('aria-selected', 'true');
        $activeServiceTab.closest('.nav-item').addClass('active');

        var targetTab = $activeServiceTab.attr('href');
        if (targetTab && targetTab.charAt(0) === '#') {
          $wrapper.find('.delivery-settings-wrapper').removeClass('active show');
          $wrapper.find(targetTab).addClass('active show');
        }

        var checkoutServiceLabel = ($activeServiceTab.find('.rpress-service-tab-label').first().text() || $activeServiceTab.text() || '')
          .toString()
          .trim();
        var $checkoutServiceHeading = $wrapper.find('.rpress-checkout-service-heading').first();
        if ($checkoutServiceHeading.length) {
          $checkoutServiceHeading
            .removeClass('is-service-delivery is-service-pickup')
            .addClass('is-service-' + serviceType);
          if (checkoutServiceLabel) {
            $checkoutServiceHeading.find('.rpress-checkout-service-heading-text')
              .text(checkoutServiceLabel);
          }
        }
      };

      var refreshCheckoutServiceOption = async function () {
        if ($('#rpress_checkout_order_details').length === 0) {
          return;
        }

        if (!rp_scripts.update_service_nonce) {
          return;
        }

        if (checkoutUpdateInFlight) {
          return;
        }

        checkoutUpdateInFlight = true;
        $('#rpress_checkout_order_details')
          .addClass('rp-loading');

        try {
          const requestBody = new URLSearchParams();
          requestBody.set('action', 'rpress_checkout_update_service_option');
          requestBody.set('security', rp_scripts.update_service_nonce);

          const promiseData = await fetch(rp_scripts.ajaxurl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: requestBody.toString()
          });
          if (!promiseData.ok) {
            throw new Error('Checkout refresh request failed');
          }

          const html = await promiseData.json();
          if (!html || !html.success || !html.data) {
            throw new Error('Invalid checkout refresh payload');
          }

          $('#rpress_checkout_order_details')
            .replaceWith(html.data['order_html']);
          $('#rpress_checkout_cart_wrap')
            .html(html.data['cart_html']);
          $('.rpress_cart_amount')
            .replaceWith(html.data['total_amount']);
          var restoredServiceType = rp_getCookie('service_type') || lastCheckoutServiceType;
          syncCheckoutServiceTabs(restoredServiceType);
          var $checkoutScope = getCheckoutServiceScope();
          if (applyServiceDefaults) {
            applyServiceDefaults($checkoutScope.length ? $checkoutScope : $(document), restoredServiceType);
          } else {
            var $activeTimeSelect = getActiveServiceTimeSelect($checkoutScope, restoredServiceType);
            restoreServiceTimeSelect($activeTimeSelect, rp_getCookie('service_time'));
          }
          $(document.body)
            .trigger('rp-checkout-update-service-option', [html]);
        } catch (e) {
          // Skip transient checkout refresh failures.
        } finally {
          checkoutUpdateInFlight = false;
          $('#rpress_checkout_order_details')
            .removeClass('rp-loading');
        }
      };

      //Select service type on checkout page 
      let chkServiceType = (rp_getCookie('service_type') || '')
        .toLowerCase();
      if (!chkServiceType) {
        var $initialCheckoutScope = getCheckoutServiceScope();
        chkServiceType = ($initialCheckoutScope.find('#rpressdeliveryTab .single-service-selected.active')
          .first()
          .data('service-type') || '')
          .toLowerCase();
        if (chkServiceType) {
          rp_setCookie('service_type', chkServiceType, rp_scripts.expire_cookie_time);
        }
      }
      if (chkServiceType) {
        syncCheckoutServiceTabs(chkServiceType);
        const $serviceTab = findCheckoutServiceTab(chkServiceType);
        lastCheckoutServiceType = chkServiceType;
        if ($serviceTab.length) {
          var $checkoutScope = getCheckoutServiceScope();
          if (applyServiceDefaults) {
            applyServiceDefaults($checkoutScope.length ? $checkoutScope : $(document), chkServiceType);
          } else {
            var $activeTimeSelect = getActiveServiceTimeSelect($checkoutScope, chkServiceType);
            restoreServiceTimeSelect($activeTimeSelect, rp_getCookie('service_time'));
          }
        }
      }
      $(document)
        .off('click.rpressCheckoutService', checkoutServiceTabSelector)
        .on('click.rpressCheckoutService', checkoutServiceTabSelector, async function (event) {
          const $clickedTab = $(this);
          if (!$clickedTab.closest('#rpress_checkout_wrap, .rp-checkout-service-option, #rpress_checkout_order_details, .rpress-delivery-wrap, .rpress-tabs-wrapper, .rpress-delivery-options, #rpressdeliveryTab, #rpressDateTime').length) {
            return;
          }

          // The legacy order settings modal has its own Update button; do not
          // persist cookies or trigger checkout updates when switching tabs there.
          if ($clickedTab.closest('#rpressModal').length) {
            return;
          }

          event.preventDefault();
          const serviceType_ = String($clickedTab
            .data('service-type') || '')
            .toLowerCase();

          if (!serviceType_) {
            return;
          }

          if (serviceType_ === lastCheckoutServiceType && $('#rpress_checkout_order_details').length > 0) {
            return;
          }

          lastCheckoutServiceType = serviceType_;
          syncCheckoutServiceTabs(serviceType_);
          rp_setCookie('service_type', serviceType_, rp_scripts.expire_cookie_time);
          var $checkoutScope = getCheckoutServiceScope();
          if (applyServiceDefaults) {
            applyServiceDefaults($checkoutScope.length ? $checkoutScope : $(document), serviceType_);
          } else {
            var $activeTimeSelect = getActiveServiceTimeSelect($checkoutScope, serviceType_);
            if ($activeTimeSelect.length) {
              var selectedTime = $activeTimeSelect.val() || '';
              var selectedTimeText = $activeTimeSelect.find('option:selected')
                .text()
                .trim();
              if (selectedTime) {
                rp_setCookie('service_time', selectedTime, rp_scripts.expire_cookie_time);
              }
              if (selectedTimeText) {
                rp_setCookie('service_time_text', selectedTimeText, rp_scripts.expire_cookie_time);
              }
            }
          }
          await refreshCheckoutServiceOption();
        });
      //set cookies on checkout page onchange service type
      $(document)
        .off('change.rpressCheckoutServiceTime', checkoutServiceTimeSelector)
        .on('change.rpressCheckoutServiceTime', checkoutServiceTimeSelector, function (event) {
          if (!$(this).closest('#rpress_checkout_wrap, .rp-checkout-service-option, #rpress_checkout_order_details, .rpress-delivery-wrap, .rpress-tabs-wrapper, .rpress-delivery-options, #rpressdeliveryTab, #rpressDateTime').length) {
            return;
          }
          // The legacy order settings popup has its own Update button. Saving
          // as soon as a time is picked submitted it before the delivery
          // address was filled in, so the popup reloaded with an error and
          // customers had to pick the time again.
          if ($(this).closest('#rpressModal').length) {
            return;
          }

          if (!event.originalEvent) {
            return;
          }
          var $checkoutScope = getCheckoutServiceScope();
          $checkoutScope.find('.rpress-delivery-opt-update')
            .first()
            .trigger('click');
        });
      $(document.body)
        .off('rp-refresh-checkout-service.rpress')
        .on('rp-refresh-checkout-service.rpress', function () {
          refreshCheckoutServiceOption();
        });
      $(document.body)
        .off('rpress_checkout_error.rpressScroll')
        .on('rpress_checkout_error.rpressScroll', function () {
          setTimeout(function () {
            var $errors = $('.rpress_errors:visible, .rpress-errors-wrap:visible, .rpress-alert-error:visible, .rpress-error:visible').first();
            if ($errors.length) {
              var targetTop = Math.max(0, $errors.offset().top - 120);
              $('html, body').stop().animate({ scrollTop: targetTop }, 400);
            }
          }, 50);
        });
      //Remove the additional service date dropdown
      if (typeof rp_st_vars !== 'undefined' && rp_st_vars.enabled_sevice_type == 'delivery_and_pickup') {
        $('.delivery-settings-wrapper#nav-pickup .delivery-time-wrapper:eq(0)')
          .remove();
      }
      var selectedServiceType = chkServiceType || rp_getCookie('service_type');
      var $checkoutScope = getCheckoutServiceScope();
      if (applyServiceDefaults) {
        applyServiceDefaults($checkoutScope.length ? $checkoutScope : $(document), selectedServiceType);
      } else {
        var serviceTime = rp_getCookie('service_time');
        if (serviceTime) {
          var $activeTimeSelect = getActiveServiceTimeSelect($checkoutScope, selectedServiceType);
          restoreServiceTimeSelect($activeTimeSelect, serviceTime);
        }
      }
    })

  var rpressClearingFees = false;
  $(document).on('click', 'a.rpress_cart_remove_item_btn', function (e) {
    var btnCount = $('.rpress_cart_remove_item_btn').length;

    // Check if there's only one element
    if (btnCount === 1 && !rpressClearingFees) {
      e.preventDefault();
      e.stopImmediatePropagation();
      var $btn = $(this);
      rpressClearingFees = true;

      var postData = {
        action: 'rpress_remove_fees_after_empty_cart',
        security: rp_scripts.clear_cart_nonce,
        gateway: rpress_gateway
      };

      $.ajax({
        type: "POST",
        data: postData,
        dataType: "json",
        url: rpress_global_vars.ajaxurl,
        success: function (response) {
          // Trigger a click event on the same button
          $btn.click();
        }
      }).fail(function (data) {
        rpressClearingFees = false;
      });
    }
  });
  // 
});
// Refresh page after coming from prev page
if (performance.navigation.type == 2) {
  var navReloadKey = 'rpress_nav_reloaded';
  if (!window.sessionStorage.getItem(navReloadKey)) {
    window.sessionStorage.setItem(navReloadKey, '1');
    location.reload(true);
  }
} else {
  window.sessionStorage.removeItem('rpress_nav_reloaded');
}
jQuery('.rpress_fooditems_list').find('.rpress_fooditem_inner').each(function (index, item) {
  if (0 === jQuery(this).find('.rpress-thumbnail-holder').length) {
    jQuery(this).addClass('no-thumbnail-img');
  }
});
jQuery(document).ready(function ($) {
  // Core's own date dropdown in the order popup: reload the time list for the
  // chosen date. Extension date pickers (other classes) refresh themselves.
  $(document).on('change.rpServiceDate', 'select.rpress-service-date-select', function () {
    var $date = $(this);
    var $pane = $date.closest('.delivery-settings-wrapper');
    var serviceType = String($pane.attr('id') || '').replace(/^nav-/, '');
    var $hours = $pane.find('.rpress-hrs').first();
    if (!serviceType || !$hours.length || typeof rp_scripts === 'undefined') {
      return;
    }
    var previous = String($hours.val() || '');
    var requestedDate = String($date.val() || '');
    $hours.prop('disabled', true);
    $.post(rp_scripts.ajaxurl, {
      action: 'rpress_service_time_options',
      security: rp_scripts.service_type_nonce,
      service_type: serviceType,
      service_date: $date.val()
    }).done(function (response) {
      if (!response || !response.success) {
        return;
      }
      var options = response.data.options || [];
      if (String($date.val() || '') !== requestedDate) {
        return; // A newer date was picked while this one loaded.
      }
      $hours.empty();
      $hours.attr('data-times-date', requestedDate);
      var $closedAlert = $pane.find('.rpress-service-closed-message');
      if (!options.length) {
        if ($closedAlert.length) {
          var $closedText = $closedAlert.find('.rpress-closed-message-text');
          if ($closedText.length) {
            $closedText.text(response.data.closed_message || '');
          } else {
            $closedAlert.text(response.data.closed_message || '');
          }
          $closedAlert.show();
        }
        $hours.append($('<option>').val('').text(response.data.closed_message || ''));
      } else if ($closedAlert.length) {
        $closedAlert.hide();
      }
      $.each(options, function (i, option) {
        $hours.append($('<option>').val(option.value).text(option.label));
      });
      if (previous && $hours.find('option').filter(function () { return this.value === previous; }).length) {
        $hours.val(previous);
      }
      $hours.trigger('change');
      $(document.body).trigger('rpress_service_times_updated', [serviceType, $date.val(), options]);
    }).always(function () {
      $hours.prop('disabled', false);
    });
  });

  $(document).on('change', '.rp-variable-price-option', function () {
    rp_checked_default_subaddon();
  });
});

jQuery(document).ready(function ($) {
  function rp_get_mobile_cart_quantity_from_dom() {
    var selectors = [
      '.rp-mb-quantity',
      '.rpress-cart-head-count .rpress-cart-quantity',
      'span.rpress-cart-quantity'
    ];

    for (var i = 0; i < selectors.length; i++) {
      var rawValue = $(selectors[i]).first().text();
      if (!rawValue) {
        continue;
      }

      var parsedValue = parseInt(String(rawValue).replace(/[^0-9-]/g, ''), 10);
      if (!isNaN(parsedValue) && parsedValue >= 0) {
        return parsedValue;
      }
    }

    var cartItemCount = $('ul.rpress-cart > li.rpress-cart-item').length;
    return cartItemCount > 0 ? cartItemCount : 0;
  }

  function rp_sync_mobile_cart_bar_state() {
    var $mobileCartBar = $('.rpress-mobile-cart-icons');
    var $actionMenuContainer = $('.container-actionmenu');
    var $mobileCartDrawer = $('.rpress-sidebar-main-wrap');

    if (!$mobileCartBar.length && !$actionMenuContainer.length) {
      return;
    }

    var quantity = rp_get_mobile_cart_quantity_from_dom();
    var hasItems = quantity > 0;
    var isTransientlyHidden = $('body').hasClass('rp-mobile-cart-open') ||
      $('body').hasClass('cd-overlay-open') ||
      $('.cd-dropdown').hasClass('dropdown-is-active') ||
      $('#rpressDateTime.is-open, #rpressModal.is-open, #rpressDateTime[aria-hidden="false"], #rpressModal[aria-hidden="false"]').length > 0;

    if ($mobileCartBar.length) {
      if (!hasItems) {
        $mobileCartDrawer
          .css('left', '100%')
          .removeClass('rp-cart-drawer-open');
        $('body').removeClass('rp-mobile-cart-open');
        $mobileCartBar.hide();
      } else if (!isTransientlyHidden) {
        $mobileCartBar.css('display', 'flex');
      }
    }

    $actionMenuContainer.toggleClass('cart-has-items', hasItems);
  }

  rp_sync_mobile_cart_bar_state();
  setTimeout(rp_sync_mobile_cart_bar_state, 120);
  $(window).on('load pageshow resize', rp_sync_mobile_cart_bar_state);
  $(document.body).on('rpress_items_updated rpress_quantity_updated rpress_cart_item_removed rpress_checked_slots', function () {
    setTimeout(rp_sync_mobile_cart_bar_state, 20);
  });

  $(document.body).on('rpress_cart_item_removed', function (event, response) {
    var isCheckout = false;
    if (typeof rp_scripts !== 'undefined' && rp_scripts.is_checkout === '1') {
      isCheckout = true;
    } else if (typeof rpress_scripts !== 'undefined' && rpress_scripts.is_checkout === '1') {
      isCheckout = true;
    }

    if (isCheckout) {
      if (response && response.cart_quantity == 0) {
        var pleaseWaitText = (typeof rp_scripts !== 'undefined' && rp_scripts.please_wait) ? rp_scripts.please_wait : 'Please Wait...';
        $('#rpress_checkout_wrap').html('<div class="rpress-empty-cart-loading" style="text-align:center; padding: 50px 0;"><div class="rpress-loading-spinner" style="border: 4px solid rgba(0,0,0,.1); width: 36px; height: 36px; border-radius: 50%; border-left-color: #ED5575; animation: spin 1s linear infinite; margin: 0 auto 15px auto;"></div><p>' + pleaseWaitText + '</p></div>');
        if (!$('#rpress-spinner-style').length) {
          $('head').append('<style id="rpress-spinner-style">@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }</style>');
        }
        window.location.reload();
      } else {
        $(document.body).trigger('rp-refresh-checkout-service.rpress');
      }
    }
  });

  // Handle tab switching and cookie update on service tab click
  $(document)
    .off('click.rpressServiceTabs', '.rpress-tabs-wrapper .nav-link')
    .on('click.rpressServiceTabs', '.rpress-tabs-wrapper .nav-link', function (e) {
      var $this = $(this);
      var $wrapper = $this.closest('.rpress-tabs-wrapper');

      // Checkout has a dedicated service-switch flow; skip the generic tab updater here.
      if ($wrapper.closest('.rp-checkout-service-option, #rpress_checkout_order_details').length) {
        return;
      }

      e.preventDefault();

      // Remove active class from all nav-items and nav-links
      $wrapper.find('.nav-item').removeClass('active');
      $wrapper.find('.nav-link').removeClass('active');

      // Add active class to clicked tab
      $this.addClass('active');
      $this.closest('.nav-item').addClass('active');

      // Show the tab content if needed
      var targetTab = $this.attr('href');
      if (targetTab) {
        var $targetPane = $wrapper.closest('.rpress-time-preference-wrap, .rpress-delivery-wrap, .rp-checkout-service-option, #rpress_checkout_order_details')
          .find(targetTab)
          .first();

        if (!$targetPane.length) {
          $targetPane = $(targetTab).first();
        }

        if ($targetPane.length) {
          var $tabContent = $targetPane.closest('.tab-content');
          if ($tabContent.length) {
            $tabContent.find('.tab-pane').removeClass('active show');
          } else {
            $wrapper.find('.tab-pane').removeClass('active show');
          }
          $targetPane.addClass('active show');
        }
      }

      // Update cookies for service type and label
      var serviceType = String($this.data('service-type') || '')
        .toLowerCase();
      var serviceLabel = $this.text().trim();
      var oldUiUxEnabled = (typeof window.rp_is_old_ui_ux_enabled === 'function') && window.rp_is_old_ui_ux_enabled();
      var isLegacyModalTab = $this.closest('#rpressModal').length > 0;
      if (isLegacyModalTab) {
        if (serviceType && typeof window.rp_sync_service_ui_state === 'function') {
          window.rp_sync_service_ui_state($wrapper.length ? $wrapper : $(document), serviceType, false);
        }
        return;
      }
      if (serviceType) {
        rp_setCookie('service_type', serviceType, rp_scripts.expire_cookie_time);
        var $dateTimeModal = $('#rpressDateTime');
        var isDateTimeModalOpen = $dateTimeModal.length &&
          ($dateTimeModal.hasClass('is-open') || $dateTimeModal.attr('aria-hidden') === 'false');

        updataModalOnServiceTypeChange(serviceType);
        if (oldUiUxEnabled) {
          if (typeof window.rp_prepare_old_ui_modal_selection === 'function') {
            window.rp_prepare_old_ui_modal_selection($wrapper.length ? $wrapper : $(document), serviceType);
          }
        } else if (typeof window.rp_apply_service_defaults === 'function') {
          window.rp_apply_service_defaults($wrapper.length ? $wrapper : $(document), serviceType);
        }
      }
      if (typeof Cookies !== 'undefined') {
        Cookies.set('service_label', serviceLabel, { expires: 1 });
      }

      // Optionally update UI somewhere else if needed
      $('.delivery-opts').html('<span class="delMethod">' + serviceLabel + '</span>');
    });

  /**
 * Fire a ajax call to update the modal 
 * on change of service type
 * @author RestroPress
 * @param {string} service_type
 */
  var rpModalSwitchRequestSeq = 0;
  const updataModalOnServiceTypeChange = function (service_type) {
    var requestedServiceType = String(service_type || '')
      .toLowerCase();
    var requestSeq = ++rpModalSwitchRequestSeq;

    $.get(`${rp_scripts.ajaxurl}?action=rpress_update_modal_on_service_switch&service_type=${service_type}&security=${rp_scripts.service_type_nonce}`, function (res) {
      // Ignore stale out-of-order responses from earlier service switches.
      if (requestSeq !== rpModalSwitchRequestSeq) {
        return;
      }

      if (res && res.success && res.data.modal_html && res.data.time_option_html) {
        rp_setCookie('service_type', requestedServiceType, rp_scripts.expire_cookie_time);

        var $existingDateTimeModal = $("#rpressDateTime");
        var wasDateTimeModalOpen = $existingDateTimeModal.length &&
          ($existingDateTimeModal.hasClass('is-open') || $existingDateTimeModal.attr('aria-hidden') === 'false');

        if (wasDateTimeModalOpen) {
          var $newModal = $(res.data.modal_html);
          var $newContainer = $newModal.find('.modal__container');
          if ($newContainer.length) {
            $("#rpressDateTime .modal__container").html($newContainer.html());
          }
        } else {
          $("#rpressDateTime").replaceWith(res.data.modal_html);
        }

        $(".rpress-option-col.rpress-edit-address-wrap").html(
          `<span class="left-brdr"></span>${res.data.time_option_html}`
        );

        if (typeof window.rp_prepare_old_ui_modal_selection === 'function') {
          window.rp_prepare_old_ui_modal_selection($('#rpressDateTime-content'));
        }
        if (typeof window.rp_apply_service_defaults === 'function') {
          var oldUiUxEnabled = (typeof window.rp_is_old_ui_ux_enabled === 'function') && window.rp_is_old_ui_ux_enabled();
          var selection = window.rp_apply_service_defaults(
            $('#rpressDateTime-content'),
            requestedServiceType,
            !oldUiUxEnabled,
            oldUiUxEnabled
          );
          if (selection && selection.serviceDateText) {
            $("#deliveryDate").text(selection.serviceDateText);
          }
          if (selection && selection.serviceTimeText) {
            $("#deliveryTime").text(selection.serviceTimeText);
          }
        }

      }
    });
  };
});

/* Global cross-page order status watcher for browser notifications */
(function (window) {
  "use strict";

  if (typeof window.rp_scripts === "undefined" || !window.fetch || !window.URLSearchParams) {
    return;
  }

  var STORAGE_KEY = "rpress_live_order_tracker_v1";
  var TERMINAL_STATUSES = {
    completed: true,
    cancelled: true,
    failed: true
  };

  var pollTimer = null;
  var pusherClient = null;
  var pollRequestInFlight = false;

  function parseJson(value) {
    if (!value) {
      return null;
    }

    try {
      return JSON.parse(value);
    } catch (e) {
      return null;
    }
  }

  function readTracker() {
    if (!window.localStorage) {
      return null;
    }

    return parseJson(window.localStorage.getItem(STORAGE_KEY));
  }

  function writeTracker(tracker) {
    if (!window.localStorage || !tracker) {
      return;
    }

    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(tracker));
    } catch (e) {
      // Ignore storage failures.
    }
  }

  function clearTracker() {
    if (!window.localStorage) {
      return;
    }

    try {
      window.localStorage.removeItem(STORAGE_KEY);
    } catch (e) {
      // Ignore storage failures.
    }
  }

  function isValidTracker(tracker) {
    if (!tracker || !tracker.payment_id || !tracker.payment_key || !tracker.security) {
      return false;
    }

    if (tracker.expires_at && Date.now() > parseInt(tracker.expires_at, 10)) {
      return false;
    }

    return true;
  }

  function getNotifiedStorageKey(paymentId) {
    return "rpress_live_order_notified_" + String(paymentId);
  }

  function markNotified(paymentId, statusKey) {
    if (!window.localStorage || !paymentId || !statusKey) {
      return;
    }

    try {
      window.localStorage.setItem(getNotifiedStorageKey(paymentId), String(statusKey));
    } catch (e) {
      // Ignore storage failures.
    }
  }

  function shouldNotify(paymentId, statusKey) {
    if (!window.localStorage || !paymentId || !statusKey) {
      return true;
    }

    var storageKey = getNotifiedStorageKey(paymentId);
    var lastStatus = null;

    try {
      lastStatus = window.localStorage.getItem(storageKey);
      if (lastStatus === String(statusKey)) {
        return false;
      }
      window.localStorage.setItem(storageKey, String(statusKey));
      return true;
    } catch (e) {
      return true;
    }
  }

  function showBrowserNotification(orderNumber, statusLabel) {
    if (!("Notification" in window) || Notification.permission !== "granted") {
      return;
    }

    var title = "Order update #" + orderNumber;
    var body = "Status: " + statusLabel;

    if ("serviceWorker" in navigator) {
      navigator.serviceWorker.getRegistration().then(function (registration) {
        if (registration && typeof registration.showNotification === "function") {
          registration.showNotification(title, {
            body: body,
            tag: "rpress-order-" + orderNumber
          });
          return;
        }

        try {
          new Notification(title, { body: body });
        } catch (e) {
          // Ignore browser-level notification errors.
        }
      }).catch(function () {
        try {
          new Notification(title, { body: body });
        } catch (e) {
          // Ignore browser-level notification errors.
        }
      });
      return;
    }

    try {
      new Notification(title, { body: body });
    } catch (e) {
      // Ignore browser-level notification errors.
    }
  }

  function handleIncomingStatus(data, notifyOnChange) {
    if (!data || !data.payment_id || !data.status) {
      return;
    }

    var tracker = readTracker();
    if (!isValidTracker(tracker) || parseInt(tracker.payment_id, 10) !== parseInt(data.payment_id, 10)) {
      return;
    }

    var previousStatus = tracker.status || "";
    tracker.status = data.status;
    tracker.status_label = data.status_label || data.status;
    tracker.order_number = data.order_number || tracker.order_number;
    tracker.updated_at_unix = data.updated_at_unix || tracker.updated_at_unix || 0;
    var statusChanged = previousStatus !== tracker.status;

    if (notifyOnChange && statusChanged && shouldNotify(tracker.payment_id, tracker.status)) {
      showBrowserNotification(tracker.order_number || tracker.payment_id, tracker.status_label);
    }

    if (TERMINAL_STATUSES[tracker.status]) {
      clearTracker();
      stopWatchers();
      return;
    }

    if (!tracker.expires_at || Date.now() > parseInt(tracker.expires_at, 10)) {
      tracker.expires_at = Date.now() + (6 * 60 * 60 * 1000);
    }

    writeTracker(tracker);
  }

  function fetchLatestStatus() {
    if (pollRequestInFlight) {
      return;
    }

    var tracker = readTracker();
    if (!isValidTracker(tracker)) {
      stopWatchers();
      clearTracker();
      return;
    }

    var body = new URLSearchParams();
    body.set("action", "rpress_receipt_order_status");
    body.set("payment_id", String(tracker.payment_id));
    body.set("payment_key", String(tracker.payment_key));
    body.set("security", String(tracker.security));

    pollRequestInFlight = true;
    fetch(window.rp_scripts.ajaxurl, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8"
      },
      body: body.toString()
    })
      .then(function (response) {
        return response.json();
      })
      .then(function (result) {
        if (!result || !result.success || !result.data) {
          return;
        }

        handleIncomingStatus(result.data, true);
      })
      .catch(function () {
        // Ignore transient errors.
      })
      .then(function () {
        pollRequestInFlight = false;
      });
  }

  function startPolling() {
    if (pollTimer) {
      return;
    }

    fetchLatestStatus();
    pollTimer = window.setInterval(fetchLatestStatus, 10000);
  }

  function stopPolling() {
    if (pollTimer) {
      window.clearInterval(pollTimer);
      pollTimer = null;
    }
  }

  function stopWatchers() {
    stopPolling();

    if (pusherClient && typeof pusherClient.disconnect === "function") {
      pusherClient.disconnect();
      pusherClient = null;
    }
  }

  function connectPusher(tracker) {
    var realtime = tracker.realtime || {};
    if (!realtime.enabled || !realtime.key || !realtime.channel || !realtime.event || typeof window.Pusher === "undefined") {
      return false;
    }

    var options = {
      forceTLS: !!realtime.forceTLS
    };

    if (realtime.cluster) {
      options.cluster = realtime.cluster;
    }

    if (realtime.wsHost) {
      options.wsHost = realtime.wsHost;
    }

    if (realtime.wsPort) {
      options.wsPort = parseInt(realtime.wsPort, 10);
    }

    if (realtime.wssPort) {
      options.wssPort = parseInt(realtime.wssPort, 10);
    }

    try {
      pusherClient = new window.Pusher(realtime.key, options);
    } catch (e) {
      return false;
    }

    var channel = pusherClient.subscribe(realtime.channel);

    channel.bind(realtime.event, function (payload) {
      handleIncomingStatus(payload || {}, true);
    });

    channel.bind("pusher:subscription_error", function () {
      startPolling();
    });

    if (pusherClient.connection && typeof pusherClient.connection.bind === "function") {
      pusherClient.connection.bind("error", function () {
        startPolling();
      });
    }

    return true;
  }

  function loadScript(url, callback) {
    if (!url) {
      callback(false);
      return;
    }

    var scripts = document.getElementsByTagName("script");
    for (var i = 0; i < scripts.length; i++) {
      if (scripts[i].src === url) {
        callback(true);
        return;
      }
    }

    var script = document.createElement("script");
    script.src = url;
    script.async = true;
    script.onload = function () {
      callback(true);
    };
    script.onerror = function () {
      callback(false);
    };
    document.head.appendChild(script);
  }

  function startWatcher() {
    var tracker = readTracker();
    if (!isValidTracker(tracker)) {
      clearTracker();
      return;
    }

    if (tracker.status && TERMINAL_STATUSES[tracker.status]) {
      clearTracker();
      return;
    }

    if (tracker.status) {
      markNotified(tracker.payment_id, tracker.status);
    }

    var realtime = tracker.realtime || {};
    if (!realtime.enabled) {
      startPolling();
      return;
    }

    if (typeof window.Pusher !== "undefined") {
      if (connectPusher(tracker)) {
        window.setTimeout(fetchLatestStatus, 1200);
      } else {
        startPolling();
      }
      return;
    }

    loadScript(realtime.script_url, function (loaded) {
      if (!loaded) {
        startPolling();
        return;
      }

      if (connectPusher(tracker)) {
        window.setTimeout(fetchLatestStatus, 1200);
      } else {
        startPolling();
      }
    });
  }

  startWatcher();
  window.addEventListener("beforeunload", stopWatchers);
})(window);



/*---foodmenutab---*/
var SETTINGS = {
  navBarTravelling: false,
  navBarTravelDirection: "",
  navBarTravelDistance: 150
};

var colours = {
  0: "#867100",
  1: "#7F4200",
  2: "#99813D",
  3: "#40FEFF",
  4: "#14CC99",
  5: "#00BAFF",
  6: "#0082B2",
  7: "#B25D7A",
  8: "#00FF17",
  9: "#006B49",
  10: "#00B27A",
  11: "#996B3D",
  12: "#CC7014",
  13: "#40FF8C",
  14: "#FF3400",
  15: "#ECBB5E",
  16: "#ECBB0C",
  17: "#B9D912",
  18: "#253A93",
  19: "#125FB9"
};

document.documentElement.classList.remove("no-js");
document.documentElement.classList.add("js");

function initProductNav(config) {
  const nav = document.getElementById(config.nav);
  const contents = document.getElementById(config.contents);
  const indicator = document.getElementById(config.indicator);
  const leftBtn = document.getElementById(config.leftBtn);
  const rightBtn = document.getElementById(config.rightBtn);

  if (!nav || !contents || !indicator || !leftBtn || !rightBtn) return;

  nav.setAttribute("data-overflowing", determineOverflow(contents, nav));
  moveIndicator(nav.querySelector('[aria-selected="true"]'), indicator, colours[0], contents);

  let ticking = false;
  nav.addEventListener("scroll", function () {
    if (!ticking) {
      window.requestAnimationFrame(function () {
        nav.setAttribute("data-overflowing", determineOverflow(contents, nav));
        ticking = false;
      });
    }
    ticking = true;
  });

  leftBtn.addEventListener("click", function () {
    if (SETTINGS.navBarTravelling) return;
    const overflow = determineOverflow(contents, nav);
    if (overflow === "left" || overflow === "both") {
      const availableScrollLeft = nav.scrollLeft;
      const distance = availableScrollLeft < SETTINGS.navBarTravelDistance * 2
        ? availableScrollLeft
        : SETTINGS.navBarTravelDistance;

      contents.style.transform = `translateX(${distance}px)`;
      contents.classList.remove("pn-ProductNav_Contents-no-transition");
      SETTINGS.navBarTravelDirection = "left";
      SETTINGS.navBarTravelling = true;
    }
    nav.setAttribute("data-overflowing", determineOverflow(contents, nav));
  });

  rightBtn.addEventListener("click", function () {
    if (SETTINGS.navBarTravelling) return;
    const overflow = determineOverflow(contents, nav);
    if (overflow === "right" || overflow === "both") {
      const navBarRightEdge = contents.getBoundingClientRect().right;
      const scrollerRightEdge = nav.getBoundingClientRect().right;
      const availableScrollRight = Math.floor(navBarRightEdge - scrollerRightEdge);
      const distance = availableScrollRight < SETTINGS.navBarTravelDistance * 2
        ? availableScrollRight
        : SETTINGS.navBarTravelDistance;

      contents.style.transform = `translateX(-${distance}px)`;
      contents.classList.remove("pn-ProductNav_Contents-no-transition");
      SETTINGS.navBarTravelDirection = "right";
      SETTINGS.navBarTravelling = true;
    }
    nav.setAttribute("data-overflowing", determineOverflow(contents, nav));
  });

  contents.addEventListener("transitionend", function () {
    const tr = getComputedStyle(contents).transform;
    const amount = Math.abs(parseInt(tr.split(",")[4]) || 0);
    contents.style.transform = "none";
    contents.classList.add("pn-ProductNav_Contents-no-transition");
    if (SETTINGS.navBarTravelDirection === "left") {
      nav.scrollLeft -= amount;
    } else {
      nav.scrollLeft += amount;
    }
    SETTINGS.navBarTravelling = false;
  });

  contents.addEventListener("click", function (e) {
    if (!e.target.classList.contains('pn-ProductNav_Link')) return;
    const links = Array.from(contents.querySelectorAll(".pn-ProductNav_Link"));
    links.forEach(link => link.setAttribute("aria-selected", "false"));
    e.target.setAttribute("aria-selected", "true");
    moveIndicator(e.target, indicator, colours[links.indexOf(e.target)], contents);
  });

  window.addEventListener("resize", function () {
    const selected = nav.querySelector('[aria-selected="true"]');
    if (selected) moveIndicator(selected, indicator, null, contents);
  });
}

function moveIndicator(item, indicator, color, container) {
  if (!item || !indicator) return;
  const textPosition = item.getBoundingClientRect();
  const containerLeft = container.getBoundingClientRect().left;
  const distance = textPosition.left - containerLeft;
  const scroll = container.scrollLeft;
  indicator.style.transform = `translateX(${distance + scroll}px) scaleX(${textPosition.width * 0.01})`;
  if (color) indicator.style.backgroundColor = color;
}

function determineOverflow(content, container) {
  const containerRect = container.getBoundingClientRect();
  const contentRect = content.getBoundingClientRect();
  if (
    containerRect.left > contentRect.left &&
    containerRect.right < contentRect.right
  ) {
    return "both";
  } else if (contentRect.left < containerRect.left) {
    return "left";
  } else if (contentRect.right > containerRect.right) {
    return "right";
  } else {
    return "none";
  }
}

// Initialize both desktop and mobile tab navigations
initProductNav({
  nav: 'pnProductNav',
  contents: 'pnProductNavContents',
  indicator: 'pnIndicator',
  leftBtn: 'pnAdvancerLeft',
  rightBtn: 'pnAdvancerRight'
});

initProductNav({
  nav: 'pnProductNavMobile',
  contents: 'pnProductNavContentsMobile',
  indicator: 'pnIndicatorMobile',
  leftBtn: 'pnAdvancerLeftMobile',
  rightBtn: 'pnAdvancerRightMobile'
});

jQuery(function ($) {
  if (window.location.pathname === '/order-online/') {
    $('body').addClass('order-online');
  }
  $('.rpress-category-lists .rpress-category-link:first').addClass('current');
  $('.rpress-category-lists li:first').addClass('current');

  $('.cd-dropdown-trigger').on('click', function () {
    $('body').toggleClass('cd-overlay-open');

    if ($('body').hasClass('cd-overlay-open')) {
      // Add overlay if opening
      if ($('.rpress-cat-overlay').length === 0) {
        var cdDropdown = $('.cd-dropdown-wrapper .cd-dropdown');
        $('<div class="rpress-cat-overlay"></div>').insertAfter(cdDropdown);
      }
    } else {
      // Remove overlay if closing
      $('.rpress-cat-overlay').remove();
    }
  });
  $('.cd-close').on('click', function () {
    $('body').removeClass('cd-overlay-open');
    $('.rpress-cat-overlay').remove();
  });
  $(document).on('click', '.rpress-editaddress-cancel-btn', function (e) {
    if (e) {
      e.preventDefault();
    }
    $('.rpress-mobile-cart-icons').show();
    if (typeof MicroModal !== 'undefined') {
      try {
        MicroModal.close('rpressDateTime');
      } catch (err) {}
    }
    var $modal = $('#rpressDateTime');
    if ($modal.length) {
      $modal.removeClass('is-open').attr('aria-hidden', 'true');
    }
  });
  $('.cd-dropdown-trigger').on('click', function (event) {
    event.preventDefault();
    $('.rpress-mobile-cart-icons').hide();
    toggleNav();
  });

  $('.cd-dropdown .cd-close').on('click', function (event) {
    event.preventDefault();
    $('.rpress-mobile-cart-icons').show();
    toggleNav();
  });

  function toggleNav() {
    var navIsVisible = (!$('.cd-dropdown').hasClass('dropdown-is-active'));
    $('.cd-dropdown').toggleClass('dropdown-is-active', navIsVisible);
    $('.cd-dropdown-trigger').toggleClass('dropdown-is-active', navIsVisible);

    if (!navIsVisible) {
      $('.cd-dropdown').one('transitionend webkitTransitionEnd oTransitionEnd MSTransitionEnd', function () {
        $('.has-children ul').addClass('is-hidden');
        $('.move-out').removeClass('move-out');
        $('.is-active').removeClass('is-active');
      });
    }
  }

  function rp_sync_checkout_service_heading($scope, serviceType) {
    var $root = ($scope && $scope.length) ? $scope : $(document);
    var $wrapper = $root.closest('.rpress-tabs-wrapper');
    if (!$wrapper.length) {
      $wrapper = $root.find('.rpress-tabs-wrapper').first();
    }
    if (!$wrapper.length) {
      return;
    }

    var normalizedServiceType = String(serviceType || '')
      .toLowerCase();
    if (normalizedServiceType !== 'delivery' && normalizedServiceType !== 'pickup') {
      normalizedServiceType = window.rp_get_active_service_type($wrapper, 'delivery');
    }

    var $heading = $wrapper.find('.rpress-checkout-service-heading').first();
    if (!$heading.length) {
      return;
    }

    var $activeTab = $wrapper.find('#rpressdeliveryTab .single-service-selected[data-service-type="' + normalizedServiceType + '"]').first();
    var label = $activeTab.find('.rpress-service-tab-label').first().text().trim();
    if (!label) {
      label = normalizedServiceType.charAt(0).toUpperCase() + normalizedServiceType.slice(1);
    }

    $heading.find('.rpress-checkout-service-heading-text').text(label);
    $heading.removeClass('is-service-delivery is-service-pickup').addClass('is-service-' + normalizedServiceType);
  }

  var oldUiUxEnabled = rp_is_old_ui_ux_enabled();

  var serviceType = rp_getCookie('service_type');
  if (serviceType) {
    var capitalized = serviceType.charAt(0).toUpperCase() + serviceType.slice(1);
    $('.rpress-service-label').text(capitalized);
  }
  var $initialOrderServiceScope = $('.rpress-delivery-wrap .rpress-tabs-wrapper:visible')
    .first();
  var initialServiceType = window.rp_get_active_service_type(
    $initialOrderServiceScope.length ? $initialOrderServiceScope : $(document),
    serviceType || rp_scripts.default_service || 'delivery'
  );
  window.rp_sync_service_ui_state(
    $initialOrderServiceScope.length ? $initialOrderServiceScope : $(document),
    initialServiceType,
    !oldUiUxEnabled
  );
  rp_sync_checkout_service_heading(
    $initialOrderServiceScope.length ? $initialOrderServiceScope : $(document),
    initialServiceType
  );
  $(document).on('rp_delivery_fee_validation', function (event, response) {
    if (!rp_is_old_ui_ux_enabled()) {
      return;
    }
    response = response || {};
    if (response.status === 'error' || parseInt(response.delivery_fee_error || 0, 10) === 1) {
      window.rpDeliveryFeeValidationState = 'invalid';
      return;
    }

    if (response.status === 'success') {
      window.rpDeliveryFeeValidationState = 'valid';
    }
  });
  $(document).on('input change', '#rp_delivery_zone, #rp_delivery_location, #rpress-delivery-address, #rpress-postcode, #rpress_postcode', function () {
    if (!rp_is_old_ui_ux_enabled()) {
      return;
    }
    window.rpDeliveryFeeValidationState = 'unknown';
  });
  if (!oldUiUxEnabled) {
    window.rp_sync_service_selection_cookies(
      $initialOrderServiceScope.length ? $initialOrderServiceScope : $(document),
      initialServiceType
    );
  }
  $(document).on('click', '#rpressdeliveryTab .single-service-selected, .single-service-selected', function (e) {
    var $serviceTab = $(this);
    var selectedServiceType = String($serviceTab.data('service-type') || '')
      .toLowerCase();

    if (selectedServiceType) {
      var capitalized = selectedServiceType.charAt(0).toUpperCase() + selectedServiceType.slice(1);
      $('.rpress-service-label').text(capitalized);
    }

    setTimeout(function () {
      var $serviceScope = $serviceTab.closest('.rpress-tabs-wrapper');
      window.rp_sync_service_ui_state(
        $serviceScope.length ? $serviceScope : $(document),
        selectedServiceType,
        !oldUiUxEnabled
      );
      rp_sync_checkout_service_heading(
        $serviceScope.length ? $serviceScope : $(document),
        selectedServiceType
      );
      if (!oldUiUxEnabled) {
        var selectedServiceDefaults = window.rp_sync_service_selection_cookies(
          $serviceScope.length ? $serviceScope : $(document),
          selectedServiceType
        );
        if (typeof window.rp_update_inline_service_display === 'function') {
          window.rp_update_inline_service_display(selectedServiceDefaults, oldUiUxEnabled);
        }
      }
    }, 0);
  });

  setTimeout(function () {
    // Do not force change events on checkout; this can retrigger slot checks.
    if (String(rpress_scripts.is_checkout) === '1') {
      return;
    }

    var $hours = $("#rpressDateTime #rpress-delivery-hours, #rpressModal #rpress-delivery-hours").first();
    if (!$hours.length) {
      return;
    }

    var selectedVal = $hours.find("option:selected").val();
    if (!selectedVal) {
      selectedVal = $hours.find("option:first").val();
    }

    if (selectedVal) {
      $hours.val(selectedVal);
    }
  }, 1000);

  $(document).on('click', '.rp-variable-price-wrapper .radio-container', function () {
    var $radio = $(this).find('input[type="radio"]');

    if ($radio.length) {
      var name = $radio.attr('name');

      // Uncheck all radios in this group
      $('input[name="' + name + '"]').prop('checked', false);

      // Check the clicked one
      $radio.prop('checked', true).trigger('change');

      // Optional: manage "checked" class on container
      $('.radio-container').removeClass('checked');
      $(this).addClass('checked');
    }
  });
});
jQuery(document).ready(function ($) {
  $('.menu-category-wrap').first().addClass('first-menu-category-wrap');


  var $nav = $('#pnProductNav');

  function checkOverflow() {
    if ($nav.attr('data-overflowing') !== 'right') {
      $nav.parent('.pn-ProductNav_Wrapper').addClass('background-hidden');
    } else {
      $nav.parent('.pn-ProductNav_Wrapper').removeClass('background-hidden');
    }
  }

  // Run once on page load
  checkOverflow();

  function updateTooManyAdds($span) {
    var textOnly = $span.text().trim();
    var $parent = $span.closest('.rpress-price-holder');

    if ($parent.length) {
      if (textOnly.length > 3) {
        $parent.addClass('too-many-adds');
      } else {
        $parent.removeClass('too-many-adds');
      }
    }
  }

  // Initial check on page load
  $('span.rpress-add-to-cart-label.rp-ajax-toggle-text').each(function () {
    updateTooManyAdds($(this));
  });

  // Observe only the spans
  $('span.rpress-add-to-cart-label.rp-ajax-toggle-text').each(function () {
    var targetNode = this;

    var observer = new MutationObserver(function () {
      updateTooManyAdds($(targetNode));
    });

    observer.observe(targetNode, {
      characterData: true,
      subtree: true,
      childList: true
    });
  });
});

jQuery(document).ready(function ($) {

  var oldUiUxEnabled = rp_is_old_ui_ux_enabled();

  if (oldUiUxEnabled) {
    var cartQty = parseInt((typeof rp_scripts !== 'undefined' ? rp_scripts.cart_quantity : 0) || 0, 10);
    var hasCartItemElements = $('ul.rpress-cart > li.rpress-cart-item').length > 0;
    var isCartEmpty = (cartQty === 0) && !hasCartItemElements;

    var isSuccessPage = (typeof rp_scripts !== 'undefined' && String(rp_scripts.is_success_page || '') === '1') ||
      ($('#rpress_receipt_history, .rpress_purchase_receipt, .rp-order-confirmation-wrap, .rpress-receipt-wrap, .rpress_checkout_receipt').length > 0) ||
      (window.location.href.indexOf('payment-confirmation') !== -1) ||
      (window.location.href.indexOf('payment-id') !== -1) ||
      (window.location.href.indexOf('order-confirmation') !== -1);

    if (isSuccessPage || isCartEmpty) {
      rp_clear_service_selection_cookies(false);
    }
  }
  var $selectionScope = $('#rpressDateTime-content');
  if (!$selectionScope.length) {
    $selectionScope = $('#rpressDateTime');
  }
  if (!$selectionScope.length) {
    $selectionScope = $('.rpress-delivery-wrap .rpress-tabs-wrapper:visible').first();
  }

  var selection = null;
  if (oldUiUxEnabled) {
    if (typeof window.rp_prepare_old_ui_modal_selection === 'function') {
      window.rp_prepare_old_ui_modal_selection($selectionScope.length ? $selectionScope : $(document));
    }

    var oldUiServiceType = (rp_getCookie('service_type') || rp_scripts.default_service || 'delivery')
      .toString()
      .toLowerCase();
    selection = (typeof window.rp_apply_service_defaults === 'function')
      ? window.rp_apply_service_defaults(
        $selectionScope.length ? $selectionScope : $(document),
        oldUiServiceType,
        false
      )
      : null;
  } else {
    var serviceType = rp_getCookie('service_type') || rp_scripts.default_service || 'delivery';
    rp_setCookie('service_type', serviceType, rp_scripts.expire_cookie_time);
    selection = (typeof window.rp_apply_service_defaults === 'function')
      ? window.rp_apply_service_defaults(
        $selectionScope.length ? $selectionScope : $(document),
        serviceType,
        true
      )
      : null;
  }

  if (typeof window.rp_update_inline_service_display === 'function') {
    window.rp_update_inline_service_display(selection, oldUiUxEnabled);
  }

  function initStickyMenu() {
    var $menu = $('.desktop-scroll-menu .make-me-sticky');
    var $sidebar = $('.sticky-sidebar');

    if ($(window).width() > 991 && $menu.length > 0) {
      // Fixed offset from top — clear the WP admin bar when it's fixed (logged
      // in), else the fixed nav sits behind it. Absolute admin bar (≤600px) or
      // logged out reports 0.
      var $adminBar = $('#wpadminbar');
      var stickyTop = ($adminBar.length && $adminBar.css('position') === 'fixed') ? ($adminBar.outerHeight() || 0) : 0;

      var menuOffset = $menu.offset().top;

      $(window).off('.stickyMenu'); // Remove previous events

      $(window).on('scroll.stickyMenu', function () {
        var scrollTop = $(window).scrollTop();

        if (scrollTop + stickyTop >= menuOffset) {
          $menu.css({
            'position': 'fixed',
            'top': stickyTop + 'px',
            'left': $menu.offset().left + 'px',
            'width': $menu.outerWidth(),
            'z-index': 999
          });
        } else {
          $menu.css({
            'position': 'static',
            'width': '',
            'top': '',
            'left': '',
            'z-index': ''
          });
        }
      });

      // Recalculate left & width on resize. Reset the menu to its natural size -
      // never force the horizontal category nav to the sidebar's height (that left
      // a large empty band around the nav after resizing).
      $(window).on('resize.stickyMenu', function () {
        $menu.css({
          'position': 'static',
          'width': '',
          'top': '',
          'left': '',
          'height': ''
        });
        menuOffset = $menu.offset().top;
      });

    } else {
      // Reset sticky behavior on mobile
      $menu.css({
        'position': 'static',
        'height': 'auto'
      });
    }
  }

  initStickyMenu();
  $(window).on('resize', initStickyMenu);
  /**
   * Action Menu Toggle for Mobile
   */
  var actionContainer = document.querySelector(".container-actionmenu");
  var burger = document.getElementById("actionburger");
  var menu = document.querySelector(".actionmenu");

  if (actionContainer && burger && menu) {
    var toggleActionMenu = function () {
      burger.classList.toggle("is-expanded");

      // Get the icon and text elements
      var icon = burger.querySelector('i');
      var textNode = burger.querySelector('.menu-text');
      var isExpanded = burger.classList.contains('is-expanded');

      // Get texts and icons from data attributes
      var menuText = burger.getAttribute('data-text-menu');
      var closeText = burger.getAttribute('data-text-close');
      var menuIcon = burger.getAttribute('data-icon-menu');
      var closeIcon = burger.getAttribute('data-icon-close');

      if (isExpanded) {
        menu.classList.replace("slides-down", "slides-up");
        if (icon) {
          icon.className = closeIcon;
        }
        if (textNode) {
          textNode.textContent = closeText;
        }
      } else {
        menu.classList.replace("slides-up", "slides-down");
        if (icon) {
          icon.className = menuIcon;
        }
        if (textNode) {
          textNode.textContent = menuText;
        }
      }
    };

    // Toggle only when the menu button itself is clicked.
    burger.addEventListener("click", function (event) {
      event.preventDefault();
      event.stopPropagation();
      toggleActionMenu();
    });

  }
});
