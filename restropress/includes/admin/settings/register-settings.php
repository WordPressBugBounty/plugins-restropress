<?php
/**
 * Register Settings
 *
 * @package     RPRESS
 * @subpackage  Admin/Settings
 * @copyright   Copyright (c) 2018, Magnigenie
 * @license     http://opensource.org/licenses/gpl-2.0.php GNU Public License
 * @since       1.0
 */
// Exit if accessed directly
if (!defined('ABSPATH'))
	exit;
/**
 * Get an option
 *
 * Looks to see if the specified setting exists, returns default if not
 *
 * @since 1.0
 * @global $rpress_options Array of all the RPRESS Options
 * @return mixed
 */
function rpress_get_option($key = '', $default = false)
{
	global $rpress_options;
	$value = !empty($rpress_options[$key]) ? $rpress_options[$key] : $default;
	$value = apply_filters('rpress_get_option', $value, $key, $default);
	return apply_filters('rpress_get_option_' . $key, $value, $key, $default);
}
/**
 * Update an option
 *
 * Updates an rpress setting value in both the db and the global variable.
 * Warning: Passing in an empty, false or null string value will remove
 *          the key from the rpress_options array.
 *
 * @since 1.0
 * @param string $key The Key to update
 * @param string|bool|int $value The value to set the key to
 * @global $rpress_options Array of all the RPRESS Options
 * @return boolean True if updated, false if not.
 */
function rpress_update_option($key = '', $value = false)
{
	// If no key, exit
	if (empty($key)) {
		return false;
	}
	if (empty($value)) {
		$remove_option = rpress_delete_option($key);
		return $remove_option;
	}
	// First let's grab the current settings
	$options = get_option('rpress_settings');
	// Let's let devs alter that value coming in
	$value = apply_filters('rpress_update_option', $value, $key);
	// Next let's try to update the value
	$options[$key] = $value;
	$did_update = update_option('rpress_settings', $options);
	// If it updated, let's update the global variable
	if ($did_update) {
		global $rpress_options;
		$rpress_options[$key] = $value;
	}
	return $did_update;
}
/**
 * Remove an option
 *
 * Removes an rpress setting value in both the db and the global variable.
 *
 * @since 1.0
 * @param string $key The Key to delete
 * @global $rpress_options Array of all the RPRESS Options
 * @return boolean True if removed, false if not.
 */
function rpress_delete_option($key = '')
{
	global $rpress_options;
	// If no key, exit
	if (empty($key)) {
		return false;
	}
	// First let's grab the current settings
	$options = get_option('rpress_settings');
	// Next let's try to update the value
	if (isset($options[$key])) {
		unset($options[$key]);
	}
	// Remove this option from the global RPRESS settings to the array_merge in rpress_settings_sanitize() doesn't re-add it.
	if (isset($rpress_options[$key])) {
		unset($rpress_options[$key]);
	}
	$did_update = update_option('rpress_settings', $options);
	// If it updated, let's update the global variable
	if ($did_update) {
		global $rpress_options;
		$rpress_options = $options;
	}
	return $did_update;
}
/**
 * Get Settings
 *
 * Retrieves all plugin settings
 *
 * @since 1.0
 * @return array RPRESS settings
 */
function rpress_get_settings()
{
	$settings = get_option('rpress_settings');
	if (empty($settings)) {
		// Update old settings with new single option
		$general_settings = is_array(get_option('rpress_settings_general')) ? get_option('rpress_settings_general') : array();
		$gateway_settings = is_array(get_option('rpress_settings_gateways')) ? get_option('rpress_settings_gateways') : array();
		$email_settings = is_array(get_option('rpress_settings_emails')) ? get_option('rpress_settings_emails') : array();
		$style_settings = is_array(get_option('rpress_settings_styles')) ? get_option('rpress_settings_styles') : array();
		$tax_settings = is_array(get_option('rpress_settings_taxes')) ? get_option('rpress_settings_taxes') : array();
		$misc_settings = is_array(get_option('rpress_settings_misc')) ? get_option('rpress_settings_misc') : array();
		$settings = array_merge($general_settings, $gateway_settings, $email_settings, $style_settings, $tax_settings, $misc_settings);
		update_option('rpress_settings', $settings);
	}
	return apply_filters('rpress_get_settings', $settings);
}
/**
 * Add all settings sections and fields
 *
 * @since 1.0
 * @return void
 */
function rpress_register_settings()
{
	if (defined('DOING_AJAX') && DOING_AJAX) {
		return;
	}
	if (false == get_option('rpress_settings')) {
		add_option('rpress_settings');
	}
	$registered_settings = rpress_get_registered_settings();
	if (is_array($registered_settings) && !empty($registered_settings)) {
		foreach ($registered_settings as $tab => $sections) {
			foreach ($sections as $section => $settings) {
				// Check for backwards compatibility
				$section_tabs = rpress_get_settings_tab_sections($tab);
				if (!is_array($section_tabs) || !array_key_exists($section, $section_tabs)) {
					$section = 'main';
					$settings = $sections;
				}
				add_settings_section(
					'rpress_settings_' . $tab . '_' . $section,
					__return_null(),
					'__return_false',
					'rpress_settings_' . $tab . '_' . $section
				);
				foreach ($settings as $option) {
					// For backwards compatibility
					if (empty($option['id'])) {
						continue;
					}
					$args = wp_parse_args($option, array(
						'section' => $section,
						'id' => null,
						'desc' => '',
						'name' => '',
						'size' => null,
						'options' => '',
						'std' => '',
						'min' => null,
						'max' => null,
						'step' => null,
						'chosen' => null,
						'multiple' => null,
						'placeholder' => null,
						'allow_blank' => true,
						'readonly' => false,
						'faux' => false,
						'tooltip_title' => false,
						'tooltip_desc' => false,
						'field_class' => '',
					));
					add_settings_field(
						'rpress_settings[' . $args['id'] . ']',
						$args['name'],
						function_exists('rpress_' . $args['type'] . '_callback') ? 'rpress_' . $args['type'] . '_callback' : 'rpress_missing_callback',
						'rpress_settings_' . $tab . '_' . $section,
						'rpress_settings_' . $tab . '_' . $section,
						$args
					);
				}
			}
		}
	}
	// Creates our settings in the options table
	register_setting('rpress_settings', 'rpress_settings', 'rpress_settings_sanitize');
}
add_action('admin_init', 'rpress_register_settings');
/**
 * Retrieve the array of plugin settings
 *
 * @since 1.0
 * @return array
 */
/**
 * One-line upgrade nudge shown under a free-tier setting when the related
 * paid extension is not active. Links to the extension's page (defaulting
 * to the in-plugin Extensions listing). Never call this when the extension
 * is active: paying customers should not see ads.
 *
 * @since 3.4
 * @param string $message What the paid extension adds.
 * @param string $url     Where "View extension" should link. Defaults to the
 *                        in-plugin Extensions page.
 * @return string
 */
function rpress_settings_upsell_nudge($message, $url = '')
{
	if (empty($url)) {
		$url = admin_url('admin.php?page=rpress-extensions');
	}
	return '<span class="rpress-upsell-nudge">'
		. esc_html($message) . ' '
		. '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">'
		. esc_html__('View extension', 'restropress') . ' &rarr;</a></span>';
}

/**
 * Weekly store hours grid (free tier): one open/close pair plus a Closed
 * toggle per day of the week. Stored as store_hours[1..7][open|close|closed].
 *
 * @since 3.4
 * @param array $args Field arguments.
 * @return void
 */
/**
 * A saved time ("23:30", "11:30pm", "9:00 AM") shown in the Store Time Format.
 * Unparseable values are returned unchanged.
 *
 * @since 3.5
 * @param string $value Saved time.
 * @return string
 */
function rpress_settings_display_time($value)
{
	$value = trim((string) $value);
	if ('' === $value) {
		return $value;
	}
	$ts = strtotime('2000-01-01 ' . $value . ' UTC');
	if (false === $ts) {
		return $value;
	}
	return gmdate('24hrs' === rpress_get_option('store_time_format', '12hrs') ? 'H:i' : 'g:ia', $ts);
}

function rpress_store_hours_callback($args)
{
	$value        = rpress_get_option('store_hours', array());
	$legacy_open  = !empty(rpress_get_option('open_time')) ? rpress_get_option('open_time') : '9:00am';
	$legacy_close = !empty(rpress_get_option('close_time')) ? rpress_get_option('close_time') : '10:00pm';
	$days         = array(
		1 => __('Monday', 'restropress'),
		2 => __('Tuesday', 'restropress'),
		3 => __('Wednesday', 'restropress'),
		4 => __('Thursday', 'restropress'),
		5 => __('Friday', 'restropress'),
		6 => __('Saturday', 'restropress'),
		7 => __('Sunday', 'restropress'),
	);

	// Div-based grid on purpose: table markup here would inherit the settings
	// screen's generic .form-table th/td styling (240px header cells).
	$html = '<div class="rpress-store-hours-grid">';
	$html .= '<div class="rpress-hours-head">'
		. '<span>' . esc_html__('Day', 'restropress') . '</span>'
		. '<span>' . esc_html__('Open', 'restropress') . '</span>'
		. '<span>' . esc_html__('Close', 'restropress') . '</span>'
		. '<span>' . esc_html__('Closed', 'restropress') . '</span>'
		. '<span></span>'
		. '</div>';
	$first = true;
	foreach ($days as $day_number => $day_label) {
		$day    = isset($value[$day_number]) && is_array($value[$day_number]) ? $value[$day_number] : array();
		$open   = !empty($day['open']) ? $day['open'] : $legacy_open;
		$close  = !empty($day['close']) ? $day['close'] : $legacy_close;
		$closed = !empty($day['closed']);
		$base   = 'rpress_settings[store_hours][' . $day_number . ']';
		$html .= '<div class="rpress-hours-row' . ($closed ? ' is-closed' : '') . '">';
		$html .= '<span class="rpress-hours-day">' . esc_html($day_label) . '</span>';
		$html .= '<span><input type="text" class="rpress_timings rpress-hours-time" name="' . esc_attr($base) . '[open]" value="' . esc_attr(rpress_settings_display_time($open)) . '" autocomplete="off"/></span>';
		$html .= '<span><input type="text" class="rpress_timings rpress-hours-time" name="' . esc_attr($base) . '[close]" value="' . esc_attr(rpress_settings_display_time($close)) . '" autocomplete="off"/></span>';
		$html .= '<span class="rpress-hours-closed-cell"><input type="checkbox" class="rpress-hours-closed" name="' . esc_attr($base) . '[closed]" value="1"' . checked($closed, true, false) . '/></span>';
		$html .= '<span>' . ($first ? '<button type="button" class="rpress-hours-copy-all">' . esc_html__('Copy to all days', 'restropress') . '</button>' : '') . '</span>';
		$html .= '</div>';
		$first = false;
	}
	$html .= '</div>';
	$html .= '<p class="description">' . wp_kses_post($args['desc']) . '</p>';

	echo wp_kses($html, array(
		'div' => array('class' => true),
		'span' => array('class' => true),
		'p' => array('class' => true),
		'a' => array('href' => true),
		'button' => array('type' => true, 'class' => true),
		'input' => array('type' => true, 'class' => true, 'name' => true, 'value' => true, 'checked' => true, 'autocomplete' => true),
	));
}

/**
 * Sanitize the weekly hours grid.
 *
 * @since 3.4
 * @param mixed $value Raw submitted value.
 * @return array
 */
function rpress_settings_sanitize_store_hours_type($value)
{
	if (!is_array($value)) {
		return array();
	}
	$clean = array();
	foreach ($value as $day_number => $day) {
		$day_number = (int) $day_number;
		if ($day_number < 1 || $day_number > 7 || !is_array($day)) {
			continue;
		}
		$clean[$day_number] = array(
			'open'  => isset($day['open']) ? sanitize_text_field($day['open']) : '',
			'close' => isset($day['close']) ? sanitize_text_field($day['close']) : '',
		);
		if (!empty($day['closed'])) {
			$clean[$day_number]['closed'] = '1';
		}
	}
	return $clean;
}
add_filter('rpress_settings_sanitize_store_hours', 'rpress_settings_sanitize_store_hours_type');

/**
 * Holiday dates field (free tier): up to five dates when the store is
 * closed all day. Stored as basic_holidays[] of Y-m-d strings.
 *
 * @since 3.4
 * @param array $args Field arguments.
 * @return void
 */
function rpress_holiday_dates_callback($args)
{
	$value = rpress_get_option('basic_holidays', array());
	if (!is_array($value)) {
		$value = array();
	}
	$value = array_slice(array_values(array_filter($value)), 0, 5);

	$html = '<div class="rpress-holidays" data-max="5">';
	$html .= '<div class="rpress-holiday-chips">';
	foreach ($value as $date) {
		$timestamp = rpress_get_wp_timestamp($date);
		$label     = false !== $timestamp ? wp_date(get_option('date_format'), $timestamp, rpress_get_wp_timezone()) : $date;
		$html .= '<span class="rpress-holiday-chip">' . esc_html($label)
			. '<button type="button" class="rpress-holiday-remove" aria-label="' . esc_attr__('Remove holiday', 'restropress') . '">&times;</button>'
			. '<input type="hidden" name="rpress_settings[basic_holidays][]" value="' . esc_attr($date) . '"/></span>';
	}
	$html .= '</div>';
	$html .= '<div class="rpress-holiday-adder">';
	$html .= '<input type="date" class="rpress-holiday-new"/> ';
	$html .= '<button type="button" class="button rpress-holiday-add">' . esc_html__('Add holiday', 'restropress') . '</button> ';
	$html .= '<span class="rpress-holiday-count description"></span>';
	$html .= '</div>';
	$html .= '<p class="description">' . wp_kses_post($args['desc']) . '</p>';
	$html .= '</div>';

	echo wp_kses($html, array(
		'div' => array('class' => true, 'data-max' => true),
		'span' => array('class' => true),
		'button' => array('type' => true, 'class' => true, 'aria-label' => true),
		'input' => array('type' => true, 'class' => true, 'name' => true, 'value' => true),
		'p' => array('class' => true),
		'a' => array('href' => true),
	));
}

/**
 * Sanitize the holiday dates list: valid Y-m-d only, five at most.
 *
 * @since 3.4
 * @param mixed $value Raw submitted value.
 * @return array
 */
function rpress_settings_sanitize_holiday_dates_type($value)
{
	if (!is_array($value)) {
		return array();
	}
	$clean = array();
	foreach ($value as $date) {
		$date = sanitize_text_field($date);
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
			$clean[] = $date;
		}
		if (count($clean) >= 5) {
			break;
		}
	}
	return array_values(array_unique($clean));
}
add_filter('rpress_settings_sanitize_holiday_dates', 'rpress_settings_sanitize_holiday_dates_type');

function rpress_get_registered_settings()
{
	/**
	 * 'Whitelisted' RPRESS settings, filters are provided for each settings
	 * section to allow extensions and other plugins to add their own settings
	 */
	$shop_states = rpress_get_states(rpress_get_shop_country());
	$rpress_settings = array(
		/** General Settings */
		'general' => apply_filters(
			'rpress_settings_general',
			array(
				'main' => array(
					'order_settings' => array(
						'id' => 'order_settings',
						'name' => '<h3>' . esc_html__('General Settings', 'restropress') . '</h3>',
						'desc' => '',
						'type' => 'header',
						'tooltip_title' => esc_html__('Minimum Order Settings', 'restropress'),
						'tooltip_desc' => esc_html__('This would be the minimum order to be placed on the site to get checkout page', 'restropress'),
					),
					'allow_minimum_order' => array(
						'id' => 'allow_minimum_order',
						'name' => esc_html__('Enable minimum order', 'restropress'),
						'desc' => sprintf(
							esc_html__('Enable this if you want to restrict users to order for a minimum amount.', 'restropress')
						),
						'type' => 'checkbox',
					),
					'minimum_order_price' => array(
						'id' => 'minimum_order_price',
						'size' => 'small',
						'name' => esc_html__('Minimum order amount for delivery', 'restropress'),
						'desc' => sprintf(
							esc_html__('The minimum order amount in order to place the order for delivery service.', 'restropress')
						),
						'std' => '100',
						'type' => 'number',
					),
					'minimum_order_price_pickup' => array(
						'id' => 'minimum_order_price_pickup',
						'size' => 'small',
						'name' => esc_html__('Minimum order amount for pickup', 'restropress'),
						'desc' => sprintf(
							esc_html__('The minimum order amount in order to place the order for pickup service.', 'restropress')
						),
						'std' => '100',
						'type' => 'number',
					),
					'minimum_order_error' => array(
						'id' => 'minimum_order_error',
						'name' => esc_html__('Minimum order error message for delivery', 'restropress'),
						'desc' => sprintf(
							esc_html__('This would be the error message when someone tries to place an order with less than the minimum order amount for delivery service, You can use {min_order_price} variable in the message.', 'restropress')
						),
						'std' => 'We accept order for at least {min_order_price} ',
						'type' => 'textarea',
					),
					'minimum_order_error_pickup' => array(
						'id' => 'minimum_order_error_pickup',
						'name' => esc_html__('Minimum order error message for pickup', 'restropress'),
						'desc' => sprintf(
							esc_html__('This would be the error message when someone tries to place an order with less than the minimum order amount for pickup service, You can use {min_order_price} variable in the message.', 'restropress')
						),
						'std' => 'We accept order for at least {min_order_price} for pickup',
						'type' => 'textarea',
					),
					'page_settings' => array(
						'id' => 'page_settings',
						'name' => '<h3>' . esc_html__('Pages', 'restropress') . '</h3>',
						'desc' => '',
						'type' => 'header',
						'tooltip_title' => esc_html__('Page Settings', 'restropress'),
						'tooltip_desc' => esc_html__('RestroPress uses the pages below for handling the display of checkout, purchase confirmation, order history, and order failures. If pages are deleted or removed in some way, they can be recreated manually from the Pages menu. When re-creating the pages, enter the shortcode shown in the page content area.', 'restropress'),
					),
					'food_items_page' => array(
						'id' => 'food_items_page',
						'name' => esc_html__('Menu Items Page', 'restropress'),
						'desc' => esc_html__('This is the menu page where buyers can browse and select items to place an order.. The [fooditems] shortcode must be on this page.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_pages(),
						'chosen' => true,
						'placeholder' => esc_html__('Select a page', 'restropress'),
					),
					'purchase_page' => array(
						'id' => 'purchase_page',
						'name' => esc_html__('Checkout Page', 'restropress'),
						'desc' => esc_html__('This is the checkout page where buyers will complete their purchases. The [fooditem_checkout] shortcode must be on this page.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_pages(),
						'chosen' => true,
						'placeholder' => esc_html__('Select a page', 'restropress'),
					),
					'success_page' => array(
						'id' => 'success_page',
						'name' => esc_html__('Success Page', 'restropress'),
						'desc' => esc_html__('This is the page buyers are sent to after completing their purchases. The [rpress_receipt] shortcode should be on this page.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_pages(),
						'chosen' => true,
						'placeholder' => esc_html__('Select a page', 'restropress'),
					),
					'failure_page' => array(
						'id' => 'failure_page',
						'name' => esc_html__('Failed Transaction Page', 'restropress'),
						'desc' => esc_html__('This is the page buyers are sent to if their transaction is cancelled or fails.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_pages(),
						'chosen' => true,
						'placeholder' => esc_html__('Select a page', 'restropress'),
					),
					'order_history_page' => array(
						'id' => 'order_history_page',
						'name' => esc_html__('Order History Page', 'restropress'),
						'desc' => esc_html__('This page shows a complete order history for the current user, including fooditem links. The [rpress_order_history] shortcode should be on this page.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_pages(),
						'chosen' => true,
						'placeholder' => esc_html__('Select a page', 'restropress'),
					),
					'login_redirect_page' => array(
						'id' => 'login_redirect_page',
						'name' => esc_html__('Login Redirect Page', 'restropress'),
						'desc' => sprintf(
							/* translators: %s for Home URL */
							esc_html__('If a customer logs in using the [rpress_login] shortcode, this is the page they will be redirected to. Note, this can be overridden using the redirect attribute in the shortcode like this: [rpress_login redirect="%s"].', 'restropress'),
							trailingslashit(home_url())
						),
						'type' => 'select',
						'options' => rpress_get_pages(),
						'chosen' => true,
						'placeholder' => esc_html__('Select a page', 'restropress'),
					),
					'locale_settings' => array(
						'id' => 'locale_settings',
						'name' => '<h3>' . esc_html__('Store Location', 'restropress') . '</h3>',
						'desc' => '',
						'type' => 'header',
						'tooltip_title' => esc_html__('Store Location Settings', 'restropress'),
						'tooltip_desc' => esc_html__('RestroPress will use the following Country and State to pre-fill fields at checkout. This will also pre-calculate any taxes defined if the location below has taxes enabled.', 'restropress'),
					),
					'base_country' => array(
						'id' => 'base_country',
						'name' => esc_html__('Base Country', 'restropress'),
						'desc' => esc_html__('Where does your store operate from?', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_country_list(),
						'chosen' => true,
						'placeholder' => esc_html__('Select a country', 'restropress'),
					),
					'base_state' => array(
						'id' => 'base_state',
						'name' => esc_html__('Base State / Province', 'restropress'),
						'desc' => esc_html__('What state / province does your store operate from?', 'restropress'),
						'type' => 'shop_states',
						'chosen' => true,
						'placeholder' => esc_html__('Select a state', 'restropress'),
						'class' => (empty($shop_states)) ? 'hidden' : '',
					),
					'store_address' => array(
						'id' => 'store_address',
						'type' => 'textarea',
						'name' => esc_html__('Store Address', 'restropress'),
						'desc' => esc_html__('Enter your complete Store Address', 'restropress'),
					),
					'store_city' => array(
						'id' => 'store_city',
						'name' => esc_html__('City', 'restropress'),
						'desc' => esc_html__('Used for delivery zones, tax and receipts.', 'restropress'),
						'type' => 'text',
						'size' => 'regular',
					),
					'store_postcode' => array(
						'id' => 'store_postcode',
						'name' => esc_html__('Postcode / ZIP', 'restropress'),
						'desc' => esc_html__('Used for delivery zones, tax and receipts.', 'restropress'),
						'type' => 'text',
						'size' => 'regular',
					),
					'store_phone' => array(
						'id' => 'store_phone',
						'name' => esc_html__('Restaurant Phone', 'restropress'),
						'desc' => esc_html__('Public contact number shown on receipts and used for customer callbacks.', 'restropress'),
						'type' => 'text',
						'size' => 'regular',
					),
					'enable_food_type' => array(
						'id' => 'enable_food_type',
						'name' => esc_html__('Show Veg / Non-veg marks', 'restropress'),
						'desc' => esc_html__('Display the green/red Veg & Non-veg marker on menu items. Common in India and similar markets; off by default. Dietary labels stay available worldwide regardless.', 'restropress'),
						'type' => 'checkbox',
					),
				),
				//API settings
				'api' => array(
					'api_settings' => array(
						'id' => 'api_settings',
						'name' => '<h3>' . esc_html__('Developer API', 'restropress') . '</h3>',
						'desc' => '',
						'type' => 'header',
						'tooltip_title' => esc_html__('Developer API', 'restropress'),
						'tooltip_desc' => esc_html__('REST API access for custom apps, integrations, and developer workflows.', 'restropress'),
					),
					'api_overview' => array(
						'id' => 'api_overview',
						'name' => esc_html__('What is available', 'restropress'),
						'desc' => sprintf(
							'<p>%1$s</p><p>%2$s</p><p>%3$s</p>',
							esc_html__('The Developer API is for custom apps, mobile apps, POS/KDS integrations, reporting tools, and other systems that need to work with RestroPress data through the WordPress REST API.', 'restropress'),
							sprintf(
								/* translators: 1: REST API namespace URL. */
								esc_html__('RestroPress REST endpoints are registered under %1$s and protected endpoints require an authenticated WordPress user with the right permissions.', 'restropress'),
								'<strong>' . esc_html(rest_url('rp/v1')) . '</strong>'
							),
							esc_html__('This page does not create an app, generate credentials automatically, or make order/customer data public by itself.', 'restropress')
						),
						'type' => 'descriptive_text',
					),
					'activate_api' => array(
						'id' => 'activate_api',
						'name' => esc_html__('Enable Token Endpoint', 'restropress'),
						'desc' => sprintf(
							/* translators: 1: REST API auth endpoint URL. */
							esc_html__('Allow logged-in, authorized users to request a RestroPress token from %1$s. This does not control the normal WordPress REST API routes.', 'restropress'),
							esc_html(rest_url('rp/v1/auth'))
						),
						'type' => 'checkbox',
					),
					'api_next_steps' => array(
						'id' => 'api_next_steps',
						'name' => esc_html__('Recommended connection flow', 'restropress'),
						'desc' => sprintf(
							'<p><strong>%1$s</strong><br>%2$s</p><p><strong>%3$s</strong><br>%4$s<br>%5$s</p><p><strong>%6$s</strong><br>%7$s</p><p><a href="%8$s">%9$s</a> &nbsp; <a href="%10$s" target="_blank" rel="noopener noreferrer">%11$s</a></p>',
							esc_html__('1. Choose the WordPress user the integration should act as.', 'restropress'),
							esc_html__('Use the least-privileged user that still has permission to access the data or actions the integration needs.', 'restropress'),
							esc_html__('2. Create a WordPress Application Password.', 'restropress'),
							sprintf(
								/* translators: 1: User profile URL. */
								esc_html__('Open %1$s, find Application Passwords, add a name for the integration, and copy the generated password immediately.', 'restropress'),
								'<a href="' . esc_url(get_edit_user_link(get_current_user_id())) . '">' . esc_html__('your WordPress user profile', 'restropress') . '</a>'
							),
							esc_html__('External apps can then authenticate with the WordPress username and Application Password using HTTP Basic Authentication.', 'restropress'),
							esc_html__('3. Call the RestroPress REST endpoints.', 'restropress'),
							esc_html__('The current API includes food items, orders, cart, customers, reports, services/status/tax helpers, categories, and add-ons under the rp/v1 namespace.', 'restropress'),
							esc_url(get_edit_user_link(get_current_user_id())),
							esc_html__('Open User Profile', 'restropress'),
							esc_url('https://documenter.getpostman.com/view/14761886/2s9YsFCYrf'),
							esc_html__('View REST API Postman documentation', 'restropress')
						),
						'type' => 'descriptive_text',
					),
					'api_token_endpoint' => array(
						'id' => 'api_token_endpoint',
						'name' => esc_html__('About the token endpoint', 'restropress'),
						'desc' => sprintf(
							'<p>%1$s</p><p>%2$s</p>',
							sprintf(
								/* translators: 1: REST API auth endpoint URL. */
								esc_html__('The token endpoint is %1$s.', 'restropress'),
								'<strong>' . esc_html(rest_url('rp/v1/auth')) . '</strong>'
							),
							esc_html__('Current protected REST controllers check the authenticated WordPress user and their capabilities. For most server-to-server integrations, WordPress Application Passwords are the clearest and most reliable authentication path.', 'restropress')
						),
						'type' => 'descriptive_text',
					),
				),
				//Currency Settings Here
				'currency' => array(
					'currency' => array(
						'id' => 'currency',
						'name' => esc_html__('Currency', 'restropress'),
						'desc' => esc_html__('Choose your currency. Note that some payment gateways have currency restrictions.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_currencies(),
						'chosen' => true,
					),
					'currency_position' => array(
						'id' => 'currency_position',
						'name' => esc_html__('Currency Position', 'restropress'),
						'desc' => esc_html__('Choose the location of the currency sign.', 'restropress'),
						'type' => 'select',
						'options' => array(
							'before' => esc_html__('Before - $10', 'restropress'),
							'after' => esc_html__('After - 10$', 'restropress'),
						),
					),
					'currency_value_type' => array(
						'id' => 'currency_value_type',
						'name' => esc_html__('Currency Value Type', 'restropress'),
						'desc' => esc_html__('Choose whether currency values display as decimal amounts or rounded whole amounts.', 'restropress'),
						'type' => 'select',
						'options' => array(
							'float' => esc_html__('Float', 'restropress'),
							'round' => esc_html__('Round', 'restropress'),
						),
						'std' => 'float',
					),
					'thousands_separator' => array(
						'id' => 'thousands_separator',
						'name' => esc_html__('Thousands Separator', 'restropress'),
						'desc' => esc_html__('The symbol (usually , or .) to separate thousands.', 'restropress'),
						'type' => 'text',
						'size' => 'small',
						'std' => ',',
					),
					'decimal_separator' => array(
						'id' => 'decimal_separator',
						'name' => esc_html__('Decimal Separator', 'restropress'),
						'desc' => esc_html__('The symbol (usually , or .) to separate decimal points.', 'restropress'),
						'type' => 'text',
						'size' => 'small',
						'std' => '.',
					),
				),
				//Accounting setting here
				'accounting' => array(
					'enable_skus' => array(
						'id' => 'enable_skus',
						'name' => esc_html__('Enable SKU Entry', 'restropress'),
						'desc' => esc_html__('Check this box to allow entry of product SKUs. SKUs will be shown on purchase receipt and exported purchase histories.', 'restropress'),
						'type' => 'checkbox',
					),
					'enable_sequential' => array(
						'id' => 'enable_sequential',
						'name' => esc_html__('Sequential Order Numbers', 'restropress'),
						'desc' => esc_html__('Enter your preferred starting number for the sequence (e.g., 100, 1000, etc.). ', 'restropress'),
						'type' => 'text',
					),
					'sequential_prefix' => array(
						'id' => 'sequential_prefix',
						'name' => esc_html__('Sequential Number Prefix', 'restropress'),
						'desc' => esc_html__('A prefix to prepend to all sequential order numbers.', 'restropress'),
						'type' => 'text',
					),
					'sequential_postfix' => array(
						'id' => 'sequential_postfix',
						'name' => esc_html__('Sequential Number Postfix', 'restropress'),
						'desc' => esc_html__('A postfix to append to all sequential order numbers.', 'restropress'),
						'type' => 'text',
					),
				),
				//Order Notification Settings Here
				'order_notification' => array(
					'enable_order_notification' => array(
						'id' => 'enable_order_notification',
						'name' => esc_html__('New-order popup and sound on admin screens', 'restropress'),
						'desc' => esc_html__('Show a popup listing new orders, with a sound, on every admin screen (Live Orders has its own alerts). Staff can open or acknowledge each order. Mute the sound with the speaker button in the popup or on Live Orders.', 'restropress'),
						'type' => 'checkbox',
					),
					'notification_title' => array(
						'id' => 'notification_title',
						'name' => esc_html__('Title', 'restropress'),
						'desc' => esc_html__('Enter notification title', 'restropress'),
						'type' => 'text',
					),
					'notification_body' => array(
						'id' => 'notification_body',
						'name' => esc_html__('Description', 'restropress'),
						'desc' => esc_html__('Enter notification desc. Available place holder {order_id} - Order Id, {service_type} - Service Type, {payment_status} - Payment Status, {service_date} - Service Date', 'restropress'),
						'type' => 'textarea',
					),
					'notification_sound' => array(
						'id' => 'notification_sound',
						'name' => esc_html__('Notification sound', 'restropress'),
						'desc' => esc_html__('Select mp3 file for the notification sound.', 'restropress'),
						'type' => 'upload',
					),
					'notification_sound_loop' => array(
						'id' => 'notification_sound_loop',
						'name' => esc_html__('Play notification sound in loop', 'restropress'),
						'desc' => esc_html__('Enable this if you want the notificaiton sound to not stop until the notification duration.', 'restropress'),
						'type' => 'checkbox',
						'std' => '1'
					),
					'notification_icon' => array(
						'id' => 'notification_icon',
						'name' => esc_html__('Notification Icon', 'restropress'),
						'desc' => esc_html__('Select an image to use as the notification icon.', 'restropress'),
						'type' => 'upload',
					),
					'notification_duration' => array(
						'id' => 'notification_duration',
						'name' => esc_html__('Notification Length', 'restropress'),
						'desc' => esc_html__('Time in seconds, "0" = Default notification length', 'restropress'),
						'type' => 'number',
					),
					'live_orders_poll_interval' => array(
						'id'   => 'live_orders_poll_interval',
						'name' => esc_html__('Live Orders refresh interval', 'restropress'),
						'desc' => esc_html__('How often the Live Orders kanban polls for new orders, in seconds. Lower = more responsive, higher = lighter on the server. Allowed range: 10–300.', 'restropress'),
						'type' => 'number',
						'min'  => 10,
						'max'  => 300,
						'std'  => 30,
					),
					'live_orders_default_view' => array(
						'id'   => 'live_orders_default_view',
						'name' => esc_html__('Open Live Orders by default', 'restropress'),
						'desc' => esc_html__('When checked, the Orders menu link goes straight to the Live Orders kanban instead of the historical list. Useful for kitchen / counter staff.', 'restropress'),
						'type' => 'checkbox',
					),
					'orders_show_phone' => array(
						'id'      => 'orders_show_phone',
						'name'    => esc_html__('Show customer phone in orders list', 'restropress'),
						'desc'    => esc_html__('Controls how the customer phone number appears in the Order column of the orders list. Defaults to the full number so staff can quickly contact customers; choose a masked or hidden option for shared screens.', 'restropress'),
						'type'    => 'radio',
						'options' => array(
							'full'   => esc_html__('Show full number', 'restropress'),
							'last4'  => esc_html__('Last 4 digits only', 'restropress'),
							'hidden' => esc_html__('Hide phone', 'restropress'),
						),
						'std'     => 'full',
					),
				),
				//Delivery Settings Starts Here
				'service_options' => array(
					'enable_service' => array(
						'id' => 'enable_service',
						'name' => esc_html__('Choose Services', 'restropress'),
						'type' => 'radio',
						'options' => apply_filters("rpress_available_services", array(
							'delivery_and_pickup' => esc_html__('Both Delivery and Pickup', 'restropress'),
							'delivery' => esc_html__('Delivery Only', 'restropress'),
							'pickup' => esc_html__('Pickup Only', 'restropress'),
						)),
						'std' => 'delivery_and_pickup',
					),
					'default_service' => array(
						'id' => 'default_service',
						'name' => esc_html__('Default Services', 'restropress'),
						'type' => 'radio',
						'options' => array(
							'delivery' => esc_html__('Delivery', 'restropress'),
							'pickup' => esc_html__('Pickup', 'restropress'),
						),
						'std' => 'delivery',
					),
					'store_time_format' => array(
						'id' => 'store_time_format',
						'name' => esc_html__('Store Time Format', 'restropress'),
						'desc' => esc_html__('Select restaurant time format', 'restropress'),
						'type' => 'radio',
						'options' => array(
							'12hrs' => esc_html__('12 Hrs Format', 'restropress'),
							'24hrs' => esc_html__('24 Hrs Format', 'restropress'),
						),
						'std' => '12hrs',
					),
					'wordpress_time' => array(
						'id' => 'wordpress_time',
						'name' => esc_html__('Wordpress Time Zone', 'restropress'),
						'desc' => wp_kses(
							sprintf(
								/* translators: %s for WordPress time zone URL */
								__('Set Coordinated Universal Time <a href="%s" target="_blank">Time Zone</a> <br><br><i><b>Important Notice: You need to setup WordPress time zone as per your required country first.</b></i>', 'restropress'),
								esc_url(admin_url('options-general.php#timezone_string'))
							),
							array(
								'a' => array(
									'href' => true,
									'target' => true,
								),
								'br' => array(),
								'i' => array(),
								'b' => array(),
							)
						),
						'type' => 'descriptive_text',
					),
					'enable_asap_option' => array(
						'id' => 'enable_asap_option',
						'name' => esc_html__('Enable ASAP Option', 'restropress'),
						'desc' => esc_html__('Check this box if you want to add ASAP option on your time slot', 'restropress'),
						'type' => 'checkbox',

					),
					'delivery_asap_text' => array(
						'id' => 'delivery_asap_text',
						'name' => esc_html__('Delivery ASAP Time Limit', 'restropress'),
						'desc' => esc_html__('Mention your specific time limit for ASAP, e:g ( Within 10 - 20  Minutes )', 'restropress'),
						'type' => 'text',
						'std' => '( Within 5 - 10 Minutes )',
					),
					'pickup_asap_text' => array(
						'id' => 'pickup_asap_text',
						'name' => esc_html__('Pickup ASAP Time Limit', 'restropress'),
						'desc' => esc_html__('Mention your specific time limit for ASAP, e:g ( Within 10 - 20 Minutes )', 'restropress'),
						'type' => 'text',
						'std' => '( Within 5 - 10 Minutes )',
					),
					'enable_asap_option_only' => array(
						'id' => 'enable_asap_option_only',
						'name' => esc_html__('Enable ASAP Option Only', 'restropress'),
						'desc' => esc_html__('Check this box if you want to add ASAP as only option on your time slot', 'restropress'),
						'type' => 'checkbox',
					),
					'enable_always_open' => array(
						'id' => 'enable_always_open',
						'name' => esc_html__('Enable Always Order Option', 'restropress'),
						'desc' => esc_html__('Check this box if you want your customers to always order on your store', 'restropress'),
						'type' => 'checkbox',
					),
					'open_time' => array(
						'id' => 'open_time',
						'name' => esc_html__('Open Time', 'restropress'),
						'desc' => esc_html__('Select restaurant open time', 'restropress'),
						'type' => 'text',
						'std' => '9:00am',
						'field_class' => 'rpress_timings',
						'allow_blank' => false,
					),
					'close_time' => array(
						'id' => 'close_time',
						'name' => esc_html__('Close Time', 'restropress'),
						'desc' => esc_html__('Select restaurant close time', 'restropress'),
						'type' => 'text',
						'std' => '10:00pm',
						'field_class' => 'rpress_timings',
						'allow_blank' => false,
					),
					'prep_time' => array(
						'id' => 'prep_time',
						'name' => esc_html__('Cooking Time/Prep Time(minutes)', 'restropress'),
						'desc' => esc_html__('Enter the time required for food preparation, it would be used for displaying the time slots intelligibly', 'restropress'),
						'type' => 'number',
						'std' => '30',
						'allow_blank' => false,
					),
					// expire_service_cookie retired from the UI in 3.4: the service
					// choice cookies expire after a saved value if one exists, else
					// 90 minutes (see class-rpress-frontend-scripts.php).
					'store_closed_msg' => array(
						'id' => 'store_closed_msg',
						'name' => esc_html__('Store closed message', 'restropress'),
						'desc' => esc_html__('Message that would display when ordering is not possible.', 'restropress'),
						'type' => 'textarea',
						'std' => esc_html__('Sorry, we are closed for ordering now.', 'restropress'),
						'allow_blank' => false,
					),
					'rp_reorder' => array(
						'id' => 'rp_reorder',
						'name' => esc_html__('Enable reorder', 'restropress'),
						'desc' => esc_html__('Enable this option to reorder.', 'restropress'),
						'type' => 'checkbox',
					),
					'order_auto_accepted' => array(
						'id'            => 'order_auto_accepted',
						'name'          => esc_html__( 'Order Auto Accepted', 'restropress' ),
						'desc'          => esc_html__( 'Automatically update new orders to Accepted after 2 seconds. For third-party online payment gateways (Stripe, PayPal, etc.), orders are only auto-accepted once payment is successfully completed.', 'restropress' ),
						'type'          => 'checkbox',
						'tooltip_title' => esc_html__( 'Order Auto Accepted', 'restropress' ),
						'tooltip_desc'  => esc_html__( 'When enabled, offline orders (Cash on Delivery) are accepted automatically, while online/third-party gateway orders require verified successful payment before auto-accepting.', 'restropress' ),
					),
				),
				// Basic flat delivery fee (free tier). The Delivery Fee extension
				// owns this section entirely when it is active.
				'delivery_fee' => rpress_flat_delivery_fee_active() ? array(
					'flat_delivery_fee_header' => array(
						'id' => 'flat_delivery_fee_header',
						'name' => '<h3>' . esc_html__('Delivery Fee', 'restropress') . '</h3>',
						'desc' => '',
						'type' => 'header',
					),
					'flat_delivery_fee' => array(
						'id' => 'flat_delivery_fee',
						'name' => esc_html__('Flat delivery fee', 'restropress'),
						'desc' => esc_html__('Charged on every delivery order. Leave empty or 0 to not charge a delivery fee.', 'restropress'),
						'type' => 'number',
						'size' => 'small',
						'step' => '0.01',
						'min' => 0,
						'std' => '',
					),
					'flat_delivery_fee_upsell' => array(
						'id' => 'flat_delivery_fee_upsell',
						'name' => '',
						'desc' => rpress_settings_upsell_nudge(__('Need postcode zones, distance-based pricing, or free delivery above a minimum order? The Delivery Fee extension adds all of that.', 'restropress'), 'https://www.restropress.com/downloads/delivery-fees/'),
						'type' => 'descriptive_text',
					),
				) : array(),
				//Checkout Options
				'checkout_options' => array(
					'login_method' => array(
						'id' => 'login_method',
						'name' => esc_html__('Login/Register Option', 'restropress'),
						'desc' => esc_html__('This option affects how login/register options are offered on checkout page.', 'restropress'),
						'type' => 'select',
						'std' => 'no',
						'options' => array(
							'login_guest' => esc_html__('Login/Register with guest checkout', 'restropress'),
							'login_only' => esc_html__('Login/Register only', 'restropress'),
							'guest_only' => esc_html__('Guest checkout only', 'restropress'),
						)
					),
					'enforce_ssl' => array(
						'id' => 'enforce_ssl',
						'name' => esc_html__('Enforce SSL on Checkout', 'restropress'),
						'desc' => esc_html__('Check this to force users to be redirected to the secure checkout page. You must have an SSL certificate installed to use this option.', 'restropress'),
						'type' => 'checkbox',
					),
					'enable_cart_saving' => array(
						'id' => 'enable_cart_saving',
						'name' => esc_html__('Enable Cart Saving', 'restropress'),
						'desc' => esc_html__('Check this to enable cart saving on the checkout.', 'restropress'),
						'type' => 'checkbox',
						'tooltip_title' => esc_html__('Cart Saving', 'restropress'),
						'tooltip_desc' => esc_html__('Cart saving allows shoppers to create a temporary link to their current shopping cart so they can come back to it later, or share it with someone.', 'restropress'),
					),
				),
				//Print Receipt Settings
				'print_receipts' => array(
					'print_receipts' => array(
						'id' => 'print_receipts',
						'type' => 'header',
						'name' => '<h3>' . esc_html__('Print Receipt Settings', 'restropress') . '</h3>',
					),

					'enable_printing' => array(
						'id' => 'enable_printing',
						'name' => esc_html__('Enable Printing Option', 'restropress'),
						'desc' => esc_html__('Check this option to enable printing of invoice', 'restropress'),
						'type' => 'checkbox',
						'std' => '1',
					),

					'store_logo' => array(
						'id' => 'store_logo',
						'name' => esc_html__('Store Logo', 'restropress'),
						'desc' => esc_html__('Select an image to use as the logo in the invoice. Recommended size 280x75.', 'restropress'),
						'type' => 'upload',
					),

					'order_print_status' => array(
						'id' => 'order_print_status',
						'name' => esc_html__('Select Order Statuses', 'restropress'),
						'desc' => esc_html__('Select the order statuses for which the print will work.', 'restropress'),
						'type' => 'multicheck',
						'options' => rpress_get_order_statuses()
					),

					'order_printing_font' => array(
						'id' => 'order_printing_font',
						'name' => esc_html__('Printing Font', 'restropress'),
						'desc' => esc_html__('Choose the text font for printing.', 'restropress'),
						'type' => 'select',
						'options' => array(
							'"Times New Roman", Times, serif' => esc_html__('Times New', 'restropress'),
							'Georgia, serif' => esc_html__('Georgia', 'restropress'),
							'"Palatino Linotype", "Book Antiqua", Palatino, serif' => esc_html__('Palatino', 'restropress'),
							'Arial, Helvetica, sans-serif' => esc_html__('Arial', 'restropress'),
							'"Comic Sans MS", cursive, sans-serif' => esc_html__('Comic Sans', 'restropress'),
							'"Lucida Sans Unicode", "Lucida Grande", sans-serif' => esc_html__('Lucida Sans', 'restropress'),
							'Tahoma, Geneva, sans-serif' => esc_html__('Tahoma', 'restropress'),
							'"Trebuchet MS", Helvetica, sans-serif' => esc_html__('Trebuchet MS', 'restropress'),
							'"Courier New", Courier, monospace' => esc_html__('Courier New', 'restropress'),
							'"Lucida Console", Monaco, monospace' => esc_html__('Lucida Console', 'restropress'),
						),
					),

					'paper_size' => array(
						'id' => 'paper_size',
						'name' => esc_html__('Select Paper Size', 'restropress'),
						'desc' => esc_html__('Select the paper size that you want to print', 'restropress'),
						'type' => 'select',
						'options' => RPRESS_Print_Receipts::paper_sizes(),
						'placeholder' => esc_html__('Select page size', 'restropress'),
					),

					'footer_area_content' => array(
						'id' => 'footer_area_content',
						'name' => esc_html__('Footer Text', 'restropress'),
						'desc' => esc_html__('Enter the details you want to show on invoice below the items listing and total price.You can add image and align the content using the editor.', 'restropress'),
						'type' => 'rich_editor',
					),

					'complementary_close' => array(
						'id' => 'complementary_close',
						'name' => esc_html__('Complementary Close', 'restropress'),
						'desc' => esc_html__('Enter the details you want to show on invoice at the end of receipt.', 'restropress'),
						'type' => 'rich_editor',
					),
				)
			)
		),
		/** Payment Gateways Settings */
		'gateways' => apply_filters(
			'rpress_settings_gateways',
			array(
				'main' => array(
					'test_mode' => array(
						'id' => 'test_mode',
						'name' => esc_html__('Test Mode', 'restropress'),
						'desc' => esc_html__('While in test mode no live transactions are processed. To fully use test mode, you must have a sandbox (test) account for the payment gateway you are testing.', 'restropress'),
						'type' => 'checkbox',
					),
					'gateways' => array(
						'id' => 'gateways',
						'name' => esc_html__('Payment Gateways', 'restropress'),
						'desc' => esc_html__('Choose the payment gateways you want to enable.', 'restropress'),
						'type' => 'gateways',
						'options' => rpress_get_payment_gateways(),
					),
					'default_gateway' => array(
						'id' => 'default_gateway',
						'name' => esc_html__('Default Gateway', 'restropress'),
						'desc' => esc_html__('This gateway will be loaded automatically with the checkout page.', 'restropress'),
						'type' => 'gateway_select',
						'options' => rpress_get_payment_gateways(),
					),
					'accepted_cards' => array(
						'id' => 'accepted_cards',
						'name' => esc_html__('Accepted Payment Method Icons', 'restropress'),
						'desc' => esc_html__('Display icons for the selected payment methods.', 'restropress') . '<br/>' . esc_html__('You will also need to configure your gateway settings if you are accepting credit cards.', 'restropress'),
						'type' => 'payment_icons',
						'options' => apply_filters(
							'rpress_accepted_payment_icons',
							array(
								'mastercard' => 'Mastercard',
								'visa' => 'Visa',
								'americanexpress' => 'American Express',
								'discover' => 'Discover',
								'paypal' => 'PayPal',
							)
						),
					),
				),
			)
		),
		/** Emails Settings */
		'emails' => apply_filters(
			'rpress_settings_emails',
			array(
				'main' => array(
					'email_template' => array(
						'id' => 'email_template',
						'name' => esc_html__('Email Template', 'restropress'),
						'desc' => esc_html__('Choose a template. Click "Save Changes" then "Preview Purchase Receipt" to see the new template.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_email_templates(),
					),
					'email_logo' => array(
						'id' => 'email_logo',
						'name' => esc_html__('Logo', 'restropress'),
						'desc' => esc_html__('Upload or choose a logo to be displayed at the top of the purchase receipt emails. Displayed on HTML emails only.', 'restropress'),
						'type' => 'upload',
					),
					'from_name' => array(
						'id' => 'from_name',
						'name' => esc_html__('From Name', 'restropress'),
						'desc' => esc_html__('The name purchase receipts are said to come from. This should probably be your site or shop name.', 'restropress'),
						'type' => 'text',
						'std' => get_bloginfo('name'),
					),
					'from_email' => array(
						'id' => 'from_email',
						'name' => esc_html__('From Email', 'restropress'),
						'desc' => esc_html__('Email to send purchase receipts from. This will act as the "from" and "reply-to" address.', 'restropress'),
						'type' => 'email',
						'std' => get_bloginfo('admin_email'),
					),
					'email_settings' => array(
						'id' => 'email_settings',
						'name' => '',
						'desc' => '',
						'type' => 'hook',
					),
				),
				'order_notifications' => array(
					'order_notification_settings' => array(
						'class' => 'order_notification_settings',
						'id' => 'order_notification_settings',
						'desc' => esc_html__('Email notifications sent from RestroPress are listed below. Click on an email to configure it.', 'restropress'),
						'type' => 'order_notification_settings',
					),
				),
			)
		),
		/** Styles Settings */
		'styles' => apply_filters(
			'rpress_settings_styles',
			array(
				'main' => array(
					/* The template pack selector and Menu Layout are prepended by
					   RPRESS_Template_Packs::register_settings(), so this array
					   starts inside the Template section. Field order here is the
					   order merchants read the page in. */
					'primary_color' => array(
						'id' => 'primary_color',
						'name' => esc_html__('Theme Color', 'restropress'),
						'desc' => esc_html__('Main accent color used across the storefront for buttons, links, and active highlights.', 'restropress'),
						'type' => 'color',
						'std' => '#ED5575',
					),
					'store_cover_image' => array(
						'id' => 'store_cover_image',
						'name' => esc_html__('Store Cover Image', 'restropress'),
						'desc' => esc_html__('Wide photo behind the store name at the top of the menu, for packs and layouts with a cover header. Leave empty for a plain band.', 'restropress'),
						'type' => 'upload',
					),
					'menu_display_header' => array(
						'id' => 'menu_display_header',
						'name' => '<strong>' . esc_html__('Menu Display', 'restropress') . '</strong>',
						'desc' => esc_html__('How items and categories appear on the food menu.', 'restropress'),
						'type' => 'header',
					),
					'enable_tags_display' => array(
						'id' => 'enable_tags_display',
						'name' => esc_html__('Show Tags', 'restropress'),
						'desc' => esc_html__('Show each item\'s tags (e.g. Spicy, New, Bestseller) as badges on the menu.', 'restropress'),
						'type' => 'checkbox',
					),
					'enable_image_placeholder' => array(
						'id' => 'enable_image_placeholder',
						'name' => esc_html__('Image Placeholder', 'restropress'),
						'desc' => esc_html__('Show a placeholder image when an item has no photo.', 'restropress'),
						'type' => 'checkbox',
					),
					'enable_food_image_popup' => array(
						'id' => 'enable_food_image_popup',
						'name' => esc_html__('Food Image Popup', 'restropress'),
						'desc' => esc_html__('Let customers click a food item photo to open it full-size in a lightbox.', 'restropress'),
						'type' => 'checkbox',
					),
					'disable_category_menu' => array(
						'id' => 'disable_category_menu',
						'name' => esc_html__('Category Menu', 'restropress'),
						'desc' => esc_html__('Hide the category navigation bar that appears above the food menu.', 'restropress'),
						'type' => 'checkbox',
					),
					"mobile_menu_display_enable" => [
						'id' => "mobile_menu_display_enable",
						'name' => esc_html__('Category Button (Mobile)', 'restropress'),
						'desc' => esc_html__('Show a floating button that opens the category list on small screens. It only appears when the Category Menu bar is hidden, since that bar already lists the categories.', 'restropress'),
						'type' => 'checkbox',
					],
					'button_header' => array(
						'id' => 'button_header',
						'name' => '<strong>' . esc_html__('Buttons', 'restropress') . '</strong>',
						'desc' => esc_html__('Shape and colors of the storefront buttons.', 'restropress'),
						'type' => 'header',
					),
					'button_style' => array(
						'id' => 'button_style',
						'name' => esc_html__('Button Shape', 'restropress'),
						'desc' => esc_html__('Shape of the general storefront buttons (Checkout, Update Cart, and similar).', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_button_styles(),
					),
					'add_button_visibility' => array(
						'id' => 'add_button_visibility',
						'name' => esc_html__('Add Button', 'restropress'),
						'desc' => esc_html__('Show or hide the Add button on menu items. The style and color options below only apply while it is shown.', 'restropress'),
						'type' => 'select',
						'options' => array(
							'show' => esc_html__('Show', 'restropress'),
							'hide' => esc_html__('Hide', 'restropress'),
						),
						'std' => 'show',
					),
					'add_button_style' => array(
						'id' => 'add_button_style',
						'name' => esc_html__('Add Button Style', 'restropress'),
						'desc' => esc_html__('Shape of the Add button shown on each food item in the menu.', 'restropress'),
						'type' => 'select',
						'options' => rpress_get_add_button_styles(),
					),
					'add_button_background_color' => array(
						'id' => 'add_button_background_color',
						'name' => esc_html__('Add Button Background Color', 'restropress'),
						'desc' => esc_html__('Fill color of the Add button on each food item.', 'restropress'),
						'type' => 'color',
						'std' => '#FEE2E8',
					),
					'add_button_text_color' => array(
						'id' => 'add_button_text_color',
						'name' => esc_html__('Add Button Text Color', 'restropress'),
						'desc' => esc_html__('Label (text and icon) color of the Add button on each food item.', 'restropress'),
						'type' => 'color',
						'std' => '#000000',
					),
					'advanced_header' => array(
						'id' => 'advanced_header',
						'name' => '<strong>' . esc_html__('Advanced', 'restropress') . '</strong>',
						'desc' => esc_html__('For custom-built themes and older setups. Most stores should leave these off.', 'restropress'),
						'type' => 'header',
					),
					'disable_styles' => array(
						'id' => 'disable_styles',
						'name' => esc_html__('Disable RestroPress Styles', 'restropress'),
						'desc' => esc_html__('Remove all RestroPress styling so your theme\'s CSS takes over. Template packs stop applying.', 'restropress'),
						'type' => 'checkbox',
						'tooltip_title' => esc_html__('Disabling Styles', 'restropress'),
						'tooltip_desc' => esc_html__("If your theme has a complete custom CSS file for RestroPress, you may wish to disable our default styles. This is not recommended unless you're sure your theme has a complete custom CSS.", 'restropress'),
					),
					'old_ui_ux' => array(
						'id' => 'old_ui_ux',
						'name' => esc_html__('Legacy Ordering Flow', 'restropress'),
						'desc' => esc_html__('Use the older flow: customers pick delivery/pickup and a time in a popup before adding items to the cart. Leave off for the current inline flow.', 'restropress'),
						'type' => 'checkbox',
					),
					'template' => array(
						'id' => 'template',
						'name' => __('Menu Layout', 'restropress'),
						'desc' => __('List or grid layout for the food menu. Works with any template pack.', 'restropress'),
						'type' => 'radio_image',
						'options' => array(
							'list' => array(
								'label' => __('List', 'restropress'),
								'img' => plugin_dir_url(RP_PLUGIN_FILE) . 'assets/images/list.png',
							),
							'grid' => array(
								'label' => __('Grid', 'restropress'),
								'img' => plugin_dir_url(RP_PLUGIN_FILE) . 'assets/images/grid.png',
							),
						),
						'std' => 'list',
					),
				),
			)
		),
		/** Taxes Settings */
		'taxes' => apply_filters(
			'rpress_settings_taxes',
			array(
				'main' => array(
					'enable_taxes' => array(
						'id' => 'enable_taxes',
						'name' => esc_html__('Enable Taxes', 'restropress'),
						'desc' => esc_html__('Check this to enable taxes on purchases.', 'restropress'),
						'type' => 'checkbox',
						'tooltip_title' => esc_html__('Enabling Taxes', 'restropress'),
						'tooltip_desc' => esc_html__('With taxes enabled, RestroPress will use the rules below to charge tax to customers. With taxes enabled, customers are required to input their address on checkout so that taxes can be properly calculated.', 'restropress'),
					),
					'tax_name' => array(
						'id' => 'tax_name',
						'name' => '<strong>' . esc_html__('Tax Name', 'restropress') . '</strong>',
						'desc' => esc_html__('Global tax name that would be use through out the site', 'restropress'),
						'type' => 'text',
					),
					'tax_rate' => array(
						'id' => 'tax_rate',
						'name' => esc_html__('Tax rate', 'restropress'),
						'desc' => esc_html__('When tax rate is enabled this tax rate will be charged to the customers. Enter a percentage, such as 6.5 for 6.5%. ', 'restropress'),
						'type' => 'text',
						'size' => 'medium',
						'tooltip_title' => esc_html__('Tax rate', 'restropress'),
						'tooltip_desc' => esc_html__('This would be the default tax rate for the customers who will purchase in your store', 'restropress'),
					),
					'tax_item' => array(
						'id' => 'tax_item',
						'name' => esc_html__('Display fooditems in shop', 'restropress'),
						'desc' => esc_html__('When tax_item is enabled this tax_item will be charged to the customers. Select tax type, such as Including/Excluding tax. ', 'restropress'),
						'type' => 'select',
						'std' => 'exc_tax',
						'options' => array(
							'inc_tax' => esc_html__('Including tax', 'restropress'),
							'exc_tax' => esc_html__('Excluding tax', 'restropress'),
						),
						'size' => 'medium',
						'tooltip_title' => esc_html__('tax_item', 'restropress'),
						'tooltip_desc' => esc_html__('This would be the default tax_item for the restaurant who will set product Including/Excluding Tax', 'restropress'),
					),
					'prices_include_tax' => array(
						'id' => 'prices_include_tax',
						'name' => esc_html__('Prices entered with tax', 'restropress'),
						'desc' => esc_html__('This option affects how you enter prices.', 'restropress'),
						'type' => 'radio',
						'std' => 'no',
						'options' => array(
							'yes' => esc_html__('Yes, I will enter prices inclusive of tax', 'restropress'),
							'no' => esc_html__('No, I will enter prices exclusive of tax', 'restropress'),
						),
						'tooltip_title' => esc_html__('Prices Inclusive of Tax', 'restropress'),
						'tooltip_desc' => esc_html__('When using prices inclusive of tax, you will be entering your prices as the total amount you want a customer to pay for the fooditem, including tax. RestroPress will calculate the proper amount to tax the customer for the defined total price.', 'restropress'),
					),
					'enable_billing_fields' => array(
						'id' => 'enable_billing_fields',
						'name' => esc_html__('Enable Billing Fields', 'restropress'),
						'desc' => esc_html__('Check this to enable billing fields in the checkout page.', 'restropress'),
						'type' => 'checkbox',
						'std' => 'no',
					),
				),
			)
		),
		/** Misc Settings */
		'misc' => apply_filters(
			'rpress_settings_misc',
			array(
				'main' => array(
					'debug_mode' => array(
						'id' => 'debug_mode',
						'name' => esc_html__('Debug Mode', 'restropress'),
						'desc' => esc_html__('Check this box to enable debug mode. When enabled, debug messages will be logged and shown in RestroPress &rarr; Tools &rarr; Debug Log.', 'restropress'),
						'type' => 'checkbox',
					),
					'uninstall_on_delete' => array(
						'id' => 'uninstall_on_delete',
						'name' => esc_html__('Remove Data on Uninstall?', 'restropress'),
						'desc' => esc_html__('Check this box if you would like RestroPress to completely remove all of its data when deactivated!', 'restropress'),
						'type' => 'checkbox',
					),
				),
				'site_terms' => array(
					'show_agree_to_terms' => array(
						'id' => 'show_agree_to_terms',
						'name' => esc_html__('Agree to Terms', 'restropress'),
						'desc' => wp_kses(
							__('Check this to show an <b><i>Agree to Terms</i></b> on checkout that users must check before creating orders.', 'restropress'),
							array(
								'b' => array(),
								'i' => array(),
								'strong' => array()
							)
						),
						'type' => 'checkbox',
					),
					'agree_label' => array(
						'id' => 'agree_label',
						'name' => esc_html__('Agree to Terms Label', 'restropress'),
						'desc' => wp_kses(
							__('Label shown next to <b><i>Agree to Terms</i></b> checkbox.', 'restropress'),
							array(
								'b' => array(),
								'i' => array()
							)
						),
						'type' => 'text',
						'size' => 'regular',
					),
					'agree_text' => array(
						'id' => 'agree_text',
						'name' => esc_html__('Agreement Text', 'restropress'),
						'desc' => wp_kses(
							__('If <b><i>Agree to Terms</i></b> is checked, enter the agreement terms here.', 'restropress'),
							array(
								'b' => array(),
								'i' => array()
							)
						),
						'type' => 'rich_editor',
					),
				),
				'realtime_updates' => array(
					'realtime_updates_intro' => array(
						'id'   => 'realtime_updates_intro',
						'name' => esc_html__( 'Realtime Setup Guide', 'restropress' ),
						'type' => 'descriptive_text',
						'desc' => esc_html__( 'Enable realtime updates, enter your websocket provider credentials, then save settings. For Pusher Cloud, App ID, Key, Secret, Cluster and TLS are usually enough.', 'restropress' ),
					),
					'realtime_enabled' => array(
						'id'      => 'realtime_enabled',
						'name'    => esc_html__( 'Enable Realtime Updates', 'restropress' ),
						'desc'    => esc_html__( 'Turn on live order status updates and frontend push notifications.', 'restropress' ),
						'type'    => 'select',
						'std'     => 'yes',
						'options' => array(
							'no'  => esc_html__( 'No', 'restropress' ),
							'yes' => esc_html__( 'Yes', 'restropress' ),
						),
					),
					'realtime_provider' => array(
						'id'      => 'realtime_provider',
						'name'    => esc_html__( 'Realtime Provider', 'restropress' ),
						'desc'    => esc_html__( 'Select your websocket provider. Pusher-compatible providers are supported.', 'restropress' ),
						'type'    => 'select',
						'std'     => 'pusher',
						'options' => array(
							'pusher' => esc_html__( 'Pusher-Compatible', 'restropress' ),
						),
					),
					'realtime_app_id' => array(
						'id'          => 'realtime_app_id',
						'name'        => esc_html__( 'App ID', 'restropress' ),
						'desc'        => esc_html__( 'Provider App ID used for server-side event publishing.', 'restropress' ),
						'type'        => 'text',
						'size'        => 'regular',
						'allow_blank' => true,
					),
					'realtime_key' => array(
						'id'          => 'realtime_key',
						'name'        => esc_html__( 'App Key', 'restropress' ),
						'desc'        => esc_html__( 'Public key used by frontend to subscribe to order channels.', 'restropress' ),
						'type'        => 'text',
						'size'        => 'regular',
						'allow_blank' => true,
					),
					'realtime_secret' => array(
						'id'          => 'realtime_secret',
						'name'        => esc_html__( 'App Secret', 'restropress' ),
						'desc'        => esc_html__( 'Private secret used for secure server-side request signing.', 'restropress' ),
						'type'        => 'password',
						'size'        => 'regular',
						'allow_blank' => true,
					),
					'realtime_cluster' => array(
						'id'          => 'realtime_cluster',
						'name'        => esc_html__( 'Cluster', 'restropress' ),
						'desc'        => esc_html__( 'Use your provider cluster (example: mt1, ap2, eu).', 'restropress' ),
						'type'        => 'text',
						'std'         => 'mt1',
						'size'        => 'regular',
						'allow_blank' => true,
					),
					'realtime_use_tls' => array(
						'id'      => 'realtime_use_tls',
						'name'    => esc_html__( 'Use TLS', 'restropress' ),
						'desc'    => esc_html__( 'Use secure websocket/HTTPS connections. Keep this enabled in production.', 'restropress' ),
						'type'    => 'select',
						'std'     => 'yes',
						'options' => array(
							'yes' => esc_html__( 'Yes', 'restropress' ),
							'no'  => esc_html__( 'No', 'restropress' ),
						),
					),
					'realtime_host' => array(
						'id'          => 'realtime_host',
						'name'        => esc_html__( 'API Host', 'restropress' ),
						'desc'        => esc_html__( 'Optional. Leave blank to auto-generate Pusher host from cluster.', 'restropress' ),
						'type'        => 'text',
						'size'        => 'regular',
						'allow_blank' => true,
					),
					'realtime_port' => array(
						'id'          => 'realtime_port',
						'name'        => esc_html__( 'API Port', 'restropress' ),
						'desc'        => esc_html__( 'Publish API port. Use 443 for HTTPS and 80 for HTTP.', 'restropress' ),
						'type'        => 'number',
						'std'         => 443,
						'min'         => 1,
						'max'         => 65535,
						'step'        => 1,
						'allow_blank' => true,
					),
					'realtime_scheme' => array(
						'id'      => 'realtime_scheme',
						'name'    => esc_html__( 'API Scheme', 'restropress' ),
						'desc'    => esc_html__( 'Publishing request protocol.', 'restropress' ),
						'type'    => 'select',
						'std'     => 'https',
						'options' => array(
							'https' => esc_html__( 'HTTPS', 'restropress' ),
							'http'  => esc_html__( 'HTTP', 'restropress' ),
						),
					),
					'realtime_client_script_url' => array(
						'id'          => 'realtime_client_script_url',
						'name'        => esc_html__( 'Client Script URL', 'restropress' ),
						'desc'        => esc_html__( 'Frontend websocket client library URL.', 'restropress' ),
						'type'        => 'text',
						'std'         => 'https://js.pusher.com/8.4.0/pusher.min.js',
						'size'        => 'regular',
						'allow_blank' => true,
					),
					'realtime_client_ws_host' => array(
						'id'          => 'realtime_client_ws_host',
						'name'        => esc_html__( 'Client WS Host', 'restropress' ),
						'desc'        => esc_html__( 'Optional. Required only for self-hosted websocket setup.', 'restropress' ),
						'type'        => 'text',
						'size'        => 'regular',
						'allow_blank' => true,
					),
					'realtime_client_ws_port' => array(
						'id'          => 'realtime_client_ws_port',
						'name'        => esc_html__( 'Client WS Port', 'restropress' ),
						'desc'        => esc_html__( 'Optional non-TLS websocket port (example: 6001).', 'restropress' ),
						'type'        => 'number',
						'min'         => 1,
						'max'         => 65535,
						'step'        => 1,
						'allow_blank' => true,
					),
					'realtime_client_wss_port' => array(
						'id'          => 'realtime_client_wss_port',
						'name'        => esc_html__( 'Client WSS Port', 'restropress' ),
						'desc'        => esc_html__( 'Optional TLS websocket port (example: 443).', 'restropress' ),
						'type'        => 'number',
						'min'         => 1,
						'max'         => 65535,
						'step'        => 1,
						'allow_blank' => true,
					),
					'realtime_updates_note' => array(
						'id'   => 'realtime_updates_note',
						'name' => esc_html__( 'Note', 'restropress' ),
						'type' => 'descriptive_text',
						'desc' => esc_html__( 'Saved settings are used first. If a value is empty, RestroPress will still use corresponding RPRESS_REALTIME_* constants when available.', 'restropress' ),
					),
				),
			)
		),
		'sms_notification' => apply_filters('rpress_settings_sms_notification', array()),
	);
	$payment_statuses = rpress_get_payment_statuses();
	$rpress_settings['privacy']['export_erase'][] = array(
		'id' => 'payment_privacy_status_action_header',
		'name' => '<h3>' . esc_html__('Payment Status Actions', 'restropress') . '</h3>',
		'type' => 'descriptive_text',
		'desc' => esc_html__('When a user requests to be anonymized or removed from a site, these are the actions that will be taken on payments associated with their customer, by status.', 'restropress'),
		'tooltip_title' => esc_html__('What settings should I use?', 'restropress'),
		'tooltip_desc' => esc_html__('By default, RestroPress sets suggested actions based on the Payment Status. These are purely recommendations, and you may need to change them to suit your store\'s needs. If you are unsure, you can safely leave these settings as is.', 'restropress'),
	);
	$rpress_settings['privacy']['export_erase'][] = array(
		'id' => 'payment_privacy_status_descriptive_text',
		'name' => '',
		'type' => 'descriptive_text',
	);
	$select_options = array(
		'none' => esc_html__('No Action', 'restropress'),
		'anonymize' => esc_html__('Anonymize', 'restropress'),
		'delete' => esc_html__('Delete', 'restropress'),
	);
	foreach ($payment_statuses as $status => $label) {
		switch ($status) {
			case 'publish':
			case 'refunded':
			case 'revoked':
				$action = 'anonymize';
				break;
			case 'failed':
			case 'abandoned':
				$action = 'delete';
				break;
			case 'pending':
			case 'processing':
			default:
				$action = 'none';
				break;
		}
		$rpress_settings['privacy']['export_erase'][] = array(
			'id' => 'payment_privacy_status_action_' . $status,
			'name' => sprintf(
				/* translators: %s for Payment status label */
				_x('%s Payments', 'payment status labels for the privacy export & erase settings: Pending Payments', 'restropress'),
				$label
			),
			'desc' => '',
			'type' => 'select',
			'options' => $select_options,
			'std' => $action,
		);
	}
	if (!rpress_shop_supports_buy_now()) {
		$rpress_settings['misc']['button_text']['buy_now_text']['disabled'] = true;
		$rpress_settings['misc']['button_text']['buy_now_text']['tooltip_title'] = esc_html__('Buy Now Disabled', 'restropress');
		$rpress_settings['misc']['button_text']['buy_now_text']['tooltip_desc'] = esc_html__('Buy Now buttons are only available for stores that have a single supported gateway active and that do not use taxes.', 'restropress');
	}
	// Free-tier basics (3.4). Each block registers only while the related
	// paid extension is inactive; the extension owns the area when active.
	if (function_exists('rpress_basic_store_hours_active') && rpress_basic_store_hours_active()) {
		// The weekly grid replaces the single global open/close pair in the UI;
		// the legacy pair stays stored as the fallback for unconfigured days.
		unset($rpress_settings['general']['service_options']['open_time']);
		unset($rpress_settings['general']['service_options']['close_time']);
		$rpress_settings['general']['service_options']['store_hours'] = array(
			'id'   => 'store_hours',
			'name' => esc_html__('Weekly store hours', 'restropress'),
			'desc' => esc_html__('Set open and close times per day, or mark a day closed. Ordering outside these hours is blocked.', 'restropress'),
			'type' => 'store_hours',
		);
		$rpress_settings['general']['service_options']['basic_holidays'] = array(
			'id'   => 'basic_holidays',
			'name' => esc_html__('Holidays', 'restropress'),
			'desc' => esc_html__('Up to 5 dates when the store is closed all day.', 'restropress'),
			'type' => 'holiday_dates',
		);
		$rpress_settings['general']['service_options']['store_hours_upsell'] = array(
			'id'   => 'store_hours_upsell',
			'name' => '',
			'desc' => rpress_settings_upsell_nudge(__('Need separate delivery and pickup schedules, order cutoffs, break times, pre-orders, or unlimited holidays? The Store Timing & Delivery Cutoff extension adds all of that.', 'restropress'), 'https://www.restropress.com/downloads/store-timings-delivery-cutoff/'),
			'type' => 'descriptive_text',
		);
	}
	if (!class_exists('RP_Order_Time_intervals_Limit_Functions')) {
		$rpress_settings['general']['service_options']['order_slot_interval'] = array(
			'id'   => 'order_slot_interval',
			'name' => esc_html__('Order time slot interval (minutes)', 'restropress'),
			'desc' => esc_html__('Customers pick an order time from slots this many minutes apart.', 'restropress'),
			'type' => 'number',
			'size' => 'small',
			'min'  => 5,
			'step' => 5,
			'std'  => '30',
		);
		$rpress_settings['general']['service_options']['order_slot_interval_upsell'] = array(
			'id'   => 'order_slot_interval_upsell',
			'name' => '',
			'desc' => rpress_settings_upsell_nudge(__('Need different intervals for delivery and pickup, a cap on orders per slot, or item limits per order? The Order Time, Intervals & Limits extension adds all of that.', 'restropress')),
			'type' => 'descriptive_text',
		);
	}
	$rpress_settings['general'] = rpress_reorganize_general_settings($rpress_settings['general']);
	return apply_filters('rpress_registered_settings', $rpress_settings);
}

/**
 * Reorganize General settings into restaurant-operation sections.
 *
 * Existing option IDs and callbacks stay unchanged; only the section grouping changes.
 *
 * @since 3.3
 *
 * @param array $settings General settings.
 * @return array
 */
function rpress_reorganize_general_settings($settings)
{
	$move = function (&$source, $ids) {
		$items = array();
		foreach ($ids as $id) {
			foreach ($source as $section => $fields) {
				if (isset($fields[$id])) {
					$items[$id] = $fields[$id];
					unset($source[$section][$id]);
					break;
				}
			}
		}
		return $items;
	};

	$original = $settings;
	$reorganized = array(
		'store_setup' => $move($settings, array(
			'page_settings',
			'food_items_page',
			'purchase_page',
			'success_page',
			'failure_page',
			'order_history_page',
			'login_redirect_page',
			'locale_settings',
			'base_country',
			'base_state',
			'store_address',
		)),
		'ordering_rules' => $move($settings, array(
			'order_settings',
			'allow_minimum_order',
			'minimum_order_price',
			'minimum_order_price_pickup',
			'minimum_order_error',
			'minimum_order_error_pickup',
			'rp_reorder',
		)),
		'service_hours' => $move($settings, array(
			'enable_service',
			'default_service',
			'store_time_format',
			'wordpress_time',
			'enable_asap_option',
			'delivery_asap_text',
			'pickup_asap_text',
			'enable_asap_option_only',
			'enable_always_open',
			'open_time',
			'close_time',
			'store_hours',
			'basic_holidays',
			'store_hours_upsell',
			'order_slot_interval',
			'order_slot_interval_upsell',
			'prep_time',
			'store_closed_msg',
		)),
		'live_orders' => $move($settings, array(
			'enable_order_notification',
			'notification_title',
			'notification_body',
			'notification_sound',
			'notification_sound_loop',
			'notification_icon',
			'notification_duration',
			'live_orders_poll_interval',
			'live_orders_default_view',
			'orders_show_phone',
			'order_auto_accepted',
		)),
		'checkout' => $move($settings, array(
			'login_method',
			'enforce_ssl',
			'enable_cart_saving',
		)),
		'money_order_numbers' => $move($settings, array(
			'currency',
			'currency_position',
			'currency_value_type',
			'thousands_separator',
			'decimal_separator',
			'enable_skus',
			'enable_sequential',
			'sequential_prefix',
			'sequential_postfix',
		)),
		'printing' => $move($settings, array(
			'print_receipts',
			'enable_printing',
			'store_logo',
			'order_print_status',
			'order_printing_font',
			'paper_size',
			'footer_area_content',
			'complementary_close',
		)),
		'developer_api' => $move($settings, array(
			'api_settings',
			'api_overview',
			'activate_api',
			'api_next_steps',
			'api_token_endpoint',
		)),
	);

	$legacy_section_map = array(
		'main'               => 'store_setup',
		'api'                => 'developer_api',
		'currency'           => 'money_order_numbers',
		'accounting'         => 'money_order_numbers',
		'order_notification' => 'live_orders',
		'service_options'    => 'service_hours',
		'checkout_options'   => 'checkout',
		'print_receipts'     => 'printing',
	);

	foreach ($settings as $section => $fields) {
		if (!empty($fields)) {
			if (isset($legacy_section_map[$section])) {
				$reorganized[$legacy_section_map[$section]] = array_merge($reorganized[$legacy_section_map[$section]], $fields);
			} else {
				$reorganized[$section] = $fields;
			}
		}
	}

	return !empty(array_filter($reorganized)) ? $reorganized : $original;
}
/**
 * Map old settings section slugs to the reorganized General sections.
 *
 * Used both when rendering the settings page and when sanitizing a save,
 * so a form posted from a legacy URL still resolves to the section its
 * fields are registered under.
 *
 * @since 3.3
 *
 * @param string $tab     Active settings tab.
 * @param string $section Requested settings section.
 * @return string
 */
function rpress_map_legacy_settings_section( $tab, $section ) {
	if ( 'general' !== $tab || empty( $section ) ) {
		return $section;
	}

	$legacy_sections = array(
		'main'               => 'store_setup',
		'api'                => 'developer_api',
		'currency'           => 'money_order_numbers',
		'accounting'         => 'money_order_numbers',
		'order_notification' => 'live_orders',
		'service_options'    => 'service_hours',
		'checkout_options'   => 'checkout',
		'print_receipts'     => 'printing',
	);

	return isset( $legacy_sections[ $section ] ) ? $legacy_sections[ $section ] : $section;
}
/**
 * Settings Sanitization
 *
 * Adds a settings error (for the updated message)
 * At some point this will validate input
 *
 * @since 1.0
 *
 * @param array $input The value inputted in the field
 * @global array $rpress_options Array of all the RPRESS Options
 *
 * @return string $input Sanitized value
 */
function rpress_settings_sanitize($input = array())
{
	global $rpress_options;
	$doing_section = false;
	if (!empty($_POST['_wp_http_referer'])) {
		$doing_section = true;
	}
	$setting_types = rpress_get_registered_settings_types();
	$input = $input ? $input : array();
	if ($doing_section) {
		// Pull out the tab and section
		parse_str(sanitize_text_field(wp_unslash($_POST['_wp_http_referer'])), $referrer);
		$tab = isset($referrer['tab']) ? $referrer['tab'] : 'general';
		$section = isset($referrer['section']) ? $referrer['section'] : 'main';
		if (!empty($_POST['rpress_section_override'])) {
			$section = sanitize_text_field(wp_unslash($_POST['rpress_section_override']));
		}
		$section = rpress_map_legacy_settings_section($tab, $section);
		$setting_types = rpress_get_registered_settings_types($tab, $section);
		if (empty($setting_types)) {
			// The referrer named a section that is not registered (stale link or
			// missing query args). Type-aware cleanup must still run for the posted
			// keys, but only for them - a tab-wide whitelist would drop settings
			// from sections that were not part of this form.
			$setting_types = array_intersect_key(rpress_get_registered_settings_types($tab), $input);
		}
		// Run a general sanitization for the tab for special fields (like taxes)
		$input = apply_filters('rpress_settings_' . $tab . '_sanitize', $input);
		// Run a general sanitization for the section so custom tabs with sub-sections can save special data
		$input = apply_filters('rpress_settings_' . $tab . '-' . $section . '_sanitize', $input);
	}
	// Merge our new settings with the existing
	$output = array_merge($rpress_options, $input);
	foreach ($setting_types as $key => $type) {
		if (empty($type)) {
			continue;
		}
		// Some setting types are not actually settings, just keep moving along here
		$non_setting_types = apply_filters('rpress_non_setting_types', array(
			'header',
			'descriptive_text',
			'hook',
		));
		if (in_array($type, $non_setting_types)) {
			continue;
		}
		if (array_key_exists($key, $output)) {
			$output[$key] = apply_filters('rpress_settings_sanitize_' . $type, $output[$key], $key);
			$output[$key] = apply_filters('rpress_settings_sanitize', $output[$key], $key);
		}
		if ($doing_section) {
			switch ($type) {
				case 'checkbox':
				case 'gateways':
				case 'multicheck':
				case 'payment_icons':
					// '-1' is the unchecked marker from the hidden input, never a real
					// value - also scrub stale '-1's saved before section mapping existed,
					// since they read as truthy.
					if (isset($output[$key]) && $output[$key] === '-1') {
						unset($output[$key]);
					}
					break;
				case 'text':
					if (array_key_exists($key, $input) && empty($input[$key])) {
						unset($output[$key]);
					}
					break;
				default:
					if (array_key_exists($key, $input) && empty($input[$key]) || (array_key_exists($key, $output) && !array_key_exists($key, $input))) {
						unset($output[$key]);
					}
					break;
			}
		} else {
			if (empty($input[$key])) {
				unset($output[$key]);
			}
		}
	}
	if ($doing_section) {
		add_settings_error('rpress-notices', '', esc_html__('Settings updated.', 'restropress'), 'updated');
	}
	return $output;
}
/**
 * Flattens the set of registered settings and their type so we can easily sanitize all the settings
 * in a much cleaner set of logic in rpress_settings_sanitize
 *
 * @since  1.0.0.5
 * @since 1.0.0 - Added the ability to filter setting types by tab and section
 *
 * @param $filtered_tab bool|string     A tab to filter setting types by.
 * @param $filtered_section bool|string A section to filter setting types by.
 * @return array Key is the setting ID, value is the type of setting it is registered as
 */
function rpress_get_registered_settings_types($filtered_tab = false, $filtered_section = false)
{
	$settings = rpress_get_registered_settings();
	$setting_types = array();
	foreach ($settings as $tab_id => $tab) {
		if (false !== $filtered_tab && $filtered_tab !== $tab_id) {
			continue;
		}
		foreach ($tab as $section_id => $section_or_setting) {
			// See if we have a setting registered at the tab level for backwards compatibility
			if (false !== $filtered_section && is_array($section_or_setting) && array_key_exists('type', $section_or_setting)) {
				$setting_types[$section_or_setting['id']] = $section_or_setting['type'];
				continue;
			}
			if (false !== $filtered_section && $filtered_section !== $section_id) {
				continue;
			}
			foreach ($section_or_setting as $section => $section_settings) {
				if (!empty($section_settings['type'])) {
					$setting_types[$section_settings['id']] = $section_settings['type'];
				}
			}
		}
	}
	return $setting_types;
}
/**
 * Misc Accounting Settings Sanitization
 *
 * @since 1.0.0
 * @param array $input The value inputted in the field
 * @return array $input Sanitized value
 */
function rpress_settings_sanitize_misc_accounting($input)
{
	if (!current_user_can('manage_shop_settings')) {
		return $input;
	}
	if (!empty($input['enable_sequential']) && !rpress_get_option('enable_sequential')) {
		// Shows an admin notice about upgrading previous order numbers
		update_option('rpress_upgrade_sequential', time());
	}
	return $input;
}
add_filter('rpress_settings_gateways-accounting_sanitize', 'rpress_settings_sanitize_misc_accounting');
/**
 * Taxes Settings Sanitization
 *
 * Adds a settings error (for the updated message)
 * This also saves the tax rates table
 *
 * @since  1.0.0
 * @param array $input The value inputted in the field
 * @return string $input Sanitized value
 */
function rpress_settings_sanitize_taxes($input)
{
	if (!current_user_can('manage_shop_settings')) {
		return $input;
	}
	if (!isset($_POST['tax_rates'])) {
		return $input;
	}
	$new_rates = !empty($_POST['tax_rates']) ? array_values(rpress_sanitize_array($_POST['tax_rates'])) : array();
	update_option('rpress_tax_rates', $new_rates);
	return $input;
}
add_filter('rpress_settings_taxes_sanitize', 'rpress_settings_sanitize_taxes');
/**
 * Payment Gateways Settings Sanitization
 *
 * Adds a settings error (for the updated message)
 *
 * @since 1.0
 * @param array $input The value inputted in the field
 * @return string $input Sanitized value
 */
function rpress_settings_sanitize_gateways($input)
{
	if (!current_user_can('manage_shop_settings') || empty($input['default_gateway'])) {
		return $input;
	}
	if (empty($input['gateways']) || '-1' == $input['gateways']) {
		add_settings_error('rpress-notices', '', esc_html__('Error setting default gateway. No gateways are enabled.', 'restropress'));
		unset($input['default_gateway']);
	} else if (!array_key_exists($input['default_gateway'], $input['gateways'])) {
		$enabled_gateways = $input['gateways'];
		$all_gateways = rpress_get_payment_gateways();
		$selected_default = $all_gateways[$input['default_gateway']];
		reset($enabled_gateways);
		$first_gateway = key($enabled_gateways);
		if ($first_gateway) {
			add_settings_error('rpress-notices', '', sprintf(
				/* translators: %s for admin label */
				esc_html__('%s could not be set as the default gateway. It must first be enabled.', 'restropress'),
				$selected_default['admin_label']
			), 'error');
			$input['default_gateway'] = $first_gateway;
		}
	}
	return $input;
}
add_filter('rpress_settings_gateways_sanitize', 'rpress_settings_sanitize_gateways');
/**
 * Realtime Settings Sanitization
 *
 * @since 3.2.6
 * @param array $input The value inputted in the field.
 * @return array
 */
function rpress_settings_sanitize_misc_realtime_updates($input)
{
	if (!current_user_can('manage_shop_settings')) {
		return $input;
	}

	$yes_no_keys = array(
		'realtime_enabled',
		'realtime_use_tls',
	);

	foreach ($yes_no_keys as $key) {
		if (isset($input[$key])) {
			$input[$key] = ('yes' === $input[$key]) ? 'yes' : 'no';
		}
	}

	if (isset($input['realtime_provider'])) {
		$provider = sanitize_key($input['realtime_provider']);
		$input['realtime_provider'] = ('pusher' === $provider) ? $provider : 'pusher';
	}

	$text_keys = array(
		'realtime_app_id',
		'realtime_key',
		'realtime_secret',
		'realtime_host',
		'realtime_client_ws_host',
	);

	foreach ($text_keys as $key) {
		if (isset($input[$key])) {
			$input[$key] = sanitize_text_field($input[$key]);
		}
	}

	if (isset($input['realtime_cluster'])) {
		$input['realtime_cluster'] = sanitize_key($input['realtime_cluster']);
	}

	if (isset($input['realtime_scheme'])) {
		$scheme = sanitize_key($input['realtime_scheme']);
		$input['realtime_scheme'] = in_array($scheme, array('http', 'https'), true) ? $scheme : 'https';
	}

	if (isset($input['realtime_client_script_url'])) {
		$input['realtime_client_script_url'] = esc_url_raw($input['realtime_client_script_url']);
	}

	$port_keys = array(
		'realtime_port',
		'realtime_client_ws_port',
		'realtime_client_wss_port',
	);

	foreach ($port_keys as $key) {
		if (!isset($input[$key])) {
			continue;
		}

		$port = absint($input[$key]);
		if (empty($port) || $port > 65535) {
			unset($input[$key]);
			continue;
		}

		$input[$key] = $port;
	}

	return $input;
}
add_filter('rpress_settings_misc-realtime_updates_sanitize', 'rpress_settings_sanitize_misc_realtime_updates');
/**
 * Sanitize text fields
 *
 * @since 1.0
 * @param array $input The field value
 * @return string $input Sanitized value
 */
function rpress_sanitize_text_field($input)
{
	$tags = array(
		'p' => array(
			'class' => array(),
			'id' => array(),
		),
		'span' => array(
			'class' => array(),
			'id' => array(),
		),
		'a' => array(
			'href' => array(),
			'target' => array(),
			'title' => array(),
			'class' => array(),
			'id' => array(),
		),
		'strong' => array(),
		'em' => array(),
		'br' => array(),
		'img' => array(
			'src' => array(),
			'title' => array(),
			'alt' => array(),
			'id' => array(),
		),
		'div' => array(
			'class' => array(),
			'id' => array(),
		),
		'ul' => array(
			'class' => array(),
			'id' => array(),
		),
		'li' => array(
			'class' => array(),
			'id' => array(),
		)
	);
	$allowed_tags = apply_filters('rpress_allowed_html_tags', $tags);
	return trim(wp_kses($input, $allowed_tags));
}
add_filter('rpress_settings_sanitize_text', 'rpress_sanitize_text_field');
/**
 * Sanitize HTML Class Names
 *
 * @since 1.0.0.11
 * @param  string|array $class HTML Class Name(s)
 * @return string $class
 */
function rpress_sanitize_html_class($class = '')
{
	if (is_string($class)) {
		$class = sanitize_html_class($class);
	} else if (is_array($class)) {
		$class = array_values(array_map('sanitize_html_class', $class));
		$class = implode(' ', array_unique($class));
	}
	return $class;
}
/**
 * Retrieve settings tabs
 *
 * @since 1.0
 * @return array $tabs
 */
function rpress_get_settings_tabs()
{
	$settings = rpress_get_registered_settings();
	$tabs = array();
	$tabs['general'] = esc_html__('General', 'restropress');
	$tabs['gateways'] = esc_html__('Payment Gateways', 'restropress');
	$tabs['emails'] = esc_html__('Emails', 'restropress');
	$tabs['styles'] = esc_html__('Styles', 'restropress');
	$tabs['taxes'] = esc_html__('Taxes', 'restropress');
	$tabs['privacy'] = esc_html__('Privacy', 'restropress');
	if (!empty($settings['extensions'])) {
		$tabs['extensions'] = esc_html__('Extensions', 'restropress');
	}
	if (!empty($settings['licenses'])) {
		$tabs['licenses'] = esc_html__('Licenses', 'restropress');
	}
	$tabs['misc'] = esc_html__('Misc', 'restropress');
	return apply_filters('rpress_settings_tabs', $tabs);
}
/**
 * Retrieve settings tabs
 *
 * @since  1.0.0
 * @return array $section
 */
function rpress_get_settings_tab_sections($tab = false)
{
	$tabs = array();
	$sections = rpress_get_registered_settings_sections();
	if ($tab && !empty($sections[$tab])) {
		$tabs = $sections[$tab];
	} else if ($tab) {
		$tabs = array();
	}
	return $tabs;
}
/**
 * Get the settings sections for each tab
 * Uses a static to avoid running the filters on every request to this function
 *
 * @since  1.0.0
 * @return array Array of tabs and sections
 */
function rpress_get_registered_settings_sections()
{
	static $sections = false;
	if (false !== $sections) {
		return $sections;
	}
	$sections = array(
		'general' => apply_filters('rpress_settings_sections_general', array_filter(array(
			'store_setup' => esc_html__('Store Setup', 'restropress'),
			'ordering_rules' => esc_html__('Ordering Rules', 'restropress'),
			'service_hours' => esc_html__('Service & Hours', 'restropress'),
			'delivery_fee' => rpress_flat_delivery_fee_active() ? esc_html__('Delivery Fee', 'restropress') : null,
			'live_orders' => esc_html__('Live Orders', 'restropress'),
			'checkout' => esc_html__('Checkout', 'restropress'),
			'money_order_numbers' => esc_html__('Money & Order Numbers', 'restropress'),
			'printing' => esc_html__('Printing', 'restropress'),
			'developer_api' => esc_html__('Developer API', 'restropress'),
		))),
		'gateways' => apply_filters('rpress_settings_sections_gateways', array(
			'main' => esc_html__('General', 'restropress'),
			'paypal' => esc_html__('PayPal Standard', 'restropress'),
		)),
		'emails' => apply_filters('rpress_settings_sections_emails', array(
			'main' => esc_html__('General', 'restropress'),
			'order_notifications' => esc_html__('Order Notifications', 'restropress'),
		)),
		'styles' => apply_filters('rpress_settings_sections_styles', array(
			'main' => esc_html__('General', 'restropress'),
		)),
		'taxes' => apply_filters('rpress_settings_sections_taxes', array(
			'main' => esc_html__('General', 'restropress'),
		)),
		'extensions' => apply_filters('rpress_settings_sections_extensions', array(
			'main' => esc_html__('Main', 'restropress')
		)),
		'licenses' => apply_filters('rpress_settings_sections_licenses', array()),
		'misc' => apply_filters('rpress_settings_sections_misc', array(
			'main' => esc_html__('Miscellaneous', 'restropress'),
			'site_terms' => esc_html__('Terms of Agreement', 'restropress'),
			'realtime_updates' => esc_html__('Realtime Updates', 'restropress'),
		)),
		'privacy' => apply_filters('rpress_settings_section_privacy', array(
			'export_erase' => esc_html__('Export & Erase', 'restropress'),
		)),
		'sms_notification' => apply_filters('rpress_settings_section_sms_notification', array()),
	);
	$sections = apply_filters('rpress_settings_sections', $sections);
	return $sections;
}
/**
 * Retrieve a list of all published pages
 *
 * On large sites this can be expensive, so only load if on the settings page or $force is set to true
 *
 * @since  1.0.0
 * @param bool $force Force the pages to be loaded even if not on settings
 * @return array $pages_options An array of the pages
 */
function rpress_get_pages($force = false)
{
	$pages_options = array('' => ''); // Blank option
	if ((!isset($_GET['page']) || 'rpress-settings' != $_GET['page']) && !$force) {
		return $pages_options;
	}
	$pages = get_pages();
	if ($pages) {
		foreach ($pages as $page) {
			$pages_options[$page->ID] = $page->post_title;
		}
	}
	return $pages_options;
}
/**
 * Header Callback
 *
 * Renders the header.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 * @return void
 */
function rpress_header_callback($args)
{
	echo wp_kses_post( apply_filters( 'rpress_after_setting_output', '', $args ) );
}
/**
 * Checkbox Callback
 *
 * Renders checkboxes.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_checkbox_callback($args)
{
	$rpress_option = rpress_get_option($args['id'], $args['std']);

	if (isset($args['faux']) && true === $args['faux']) {
		$name = '';
	} else {
		$name = 'name="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"';
	}

	$class = rpress_sanitize_html_class($args['field_class']);
	$checked = !empty($rpress_option) ? checked(1, $rpress_option, false) : '';

	$html = '<input type="hidden" ' . $name . ' value="-1" />';
	$html .= '<input type="checkbox" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" ' . $name . ' value="1" ' . $checked . ' class="' . esc_attr($class) . '"/>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';

	// Let all filters modify first
	$html = apply_filters('rpress_after_setting_output', $html, $args);

	// ✅ Now sanitize final HTML
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'name' => true,
			'id' => true,
			'value' => true,
			'class' => true,
			'checked' => true,
		),
		'label' => array(
			'for' => true,
		),
		'span' => array(
			'alt' => true,
			'class' => true,
			'title' => true,
		),
		'br' => array(),
		'strong' => array(),
	);

	echo wp_kses($html, $allowed_html);
}
/**
 * Multicheck Callback
 *
 * Renders multiple checkboxes.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_multicheck_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	$class = rpress_sanitize_html_class($args['field_class']);
	$html = '';
	if (!empty($args['options'])) {
		$html .= '<input type="hidden" name="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" value="-1" />';
		foreach ($args['options'] as $key => $option):
			if (isset($rpress_option[$key])) {
				$enabled = $option;
			} else {
				$enabled = NULL;
			}
			$html .= '<input name="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']" id="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']" class="' . $class . '" type="checkbox" value="' . esc_attr($option) . '" ' . checked($option, $enabled, false) . '/>&nbsp;';
			$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']">' . wp_kses_post($option) . '</label><br/>';
		endforeach;
		$html .= '<p class="description">' . $args['desc'] . '</p>';
	}
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'name' => true,
			'id' => true,
			'class' => true,
			'value' => true,
			'checked' => true,
		),
		'label' => array(
			'for' => true,
		),
		'br' => array(),
		'p' => array(
			'class' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Payment method icons callback
 *
 * @since  1.0.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_payment_icons_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	$class = rpress_sanitize_html_class($args['field_class']);
	$html = '<input type="hidden" name="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" value="-1" />';
	if (!empty($args['options'])) {
		foreach ($args['options'] as $key => $option) {
			if (isset($rpress_option[$key])) {
				$enabled = $option;
			} else {
				$enabled = NULL;
			}
			$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']" class="rpress-settings-payment-icon-wrapper">';
			$html .= '<input name="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']" id="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']" class="' . $class . '" type="checkbox" value="' . esc_attr($option) . '" ' . checked($option, $enabled, false) . '/>&nbsp;';
			if (rpress_string_is_image_url($key)) {
				$html .= '<img class="payment-icon" src="' . esc_url($key) . '" style="width:32px;height:24px;position:relative;top:6px;margin-right:5px;"/>';
			} else {
				$card = strtolower(str_replace(' ', '', $option));
				if (has_filter('rpress_accepted_payment_' . $card . '_image')) {
					$image = apply_filters('rpress_accepted_payment_' . $card . '_image', '');
				} else {
					$image = rpress_locate_template('images' . DIRECTORY_SEPARATOR . 'icons' . DIRECTORY_SEPARATOR . $card . '.png', false);
					$content_dir = WP_CONTENT_DIR;
					if (function_exists('wp_normalize_path')) {
						// Replaces backslashes with forward slashes for Windows systems
						$image = wp_normalize_path($image);
						$content_dir = wp_normalize_path($content_dir);
					}
					$image = str_replace($content_dir, content_url(), $image);
				}
				$html .= '<img class="payment-icon" src="' . esc_url($image) . '" style="width:32px;height:24px;position:relative;top:6px;margin-right:5px;"/>';
			}
			$html .= $option . '</label>';
		}
		$html .= '<p class="description" style="margin-top:16px;">' . wp_kses_post($args['desc']) . '</p>';
	}
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'name' => true,
			'id' => true,
			'class' => true,
			'value' => true,
			'checked' => true,
		),
		'label' => array(
			'for' => true,
			'class' => true,
		),
		'img' => array(
			'src' => true,
			'class' => true,
			'style' => true,
		),
		'br' => array(),
		'p' => array(
			'class' => true,
			'style' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Radio Callback
 *
 * Renders radio boxes.
 *
 * @since 1.0.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_radio_callback($args)
{
	$rpress_options = rpress_get_option($args['id']);
	$html = '';
	$class = rpress_sanitize_html_class($args['field_class']);
	foreach ($args['options'] as $key => $option):
		$checked = false;
		if ($rpress_options && $rpress_options == $key)
			$checked = true;
		elseif (isset($args['std']) && $args['std'] == $key && !$rpress_options)
			$checked = true;
		$html .= '<input name="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" id="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']" class="' . $class . '" type="radio" value="' . rpress_sanitize_key($key) . '" ' . checked(true, $checked, false) . '/>&nbsp;';
		$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']">' . esc_html($option) . '</label><br/>';
	endforeach;
	$html .= '<p class="description">' . wp_kses_post($args['desc']) . '</p>';
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'name' => true,
			'id' => true,
			'class' => true,
			'value' => true,
			'checked' => true,
		),
		'label' => array(
			'for' => true,
		),
		'br' => array(),
		'p' => array(
			'class' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Gateways Callback
 *
 * Renders gateways fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_gateways_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	$class = rpress_sanitize_html_class($args['field_class']);
	$html = '<input type="hidden" name="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" value="-1" />';
	foreach ($args['options'] as $key => $option):
		if (isset($rpress_option[$key]))
			$enabled = '1';
		else
			$enabled = null;
		$html .= '<input name="rpress_settings[' . esc_attr($args['id']) . '][' . rpress_sanitize_key($key) . ']" id="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']" class="' . $class . '" type="checkbox" value="1" ' . checked('1', $enabled, false) . '/>&nbsp;';
		$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . '][' . rpress_sanitize_key($key) . ']">' . esc_html($option['admin_label']) . '</label><br/>';
	endforeach;
	$url_args = array(
		'utm_source' => 'settings',
		'utm_medium' => 'gateways',
		'utm_campaign' => 'admin',
	);
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'name' => true,
			'id' => true,
			'class' => true,
			'value' => true,
			'checked' => true,
		),
		'label' => array(
			'for' => true,
		),
		'br' => array(),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Gateways Callback (drop down)
 *
 * Renders gateways select menu
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_gateway_select_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	//echo rpress_sanitize_key( $args['id'] );

	$class = rpress_sanitize_html_class($args['field_class']);
	$html = '';
	$html .= '<select name="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" class="' . $class . '">';
	foreach ($args['options'] as $key => $option):
		$selected = isset($rpress_option) ? selected($key, $rpress_option, false) : '';
		$html .= '<option value="' . rpress_sanitize_key($key) . '"' . $selected . '>' . esc_html($option['admin_label']) . '</option>';
	endforeach;
	$html .= '</select>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$allowed_html = array(
		'select' => array(
			'name' => true,
			'id' => true,
			'class' => true,
		),
		'option' => array(
			'value' => true,
			'selected' => true,
		),
		'label' => array(
			'for' => true,
		),
	);
	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Text Callback
 *
 * Renders text fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_text_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} elseif (!empty($args['allow_blank']) && empty($rpress_option)) {
		$value = '';
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	if (isset($args['faux']) && true === $args['faux']) {
		$args['readonly'] = true;
		$value = isset($args['std']) ? $args['std'] : '';
		$name = '';
	} else {
		$name = 'name="rpress_settings[' . esc_attr($args['id']) . ']"';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$disabled = !empty($args['disabled']) ? ' disabled="disabled"' : '';
	$readonly = $args['readonly'] === true ? ' readonly="readonly"' : '';
	$size = (isset($args['size']) && !is_null($args['size'])) ? $args['size'] : 'regular';
	$html = '<input type="text" class="' . $class . ' ' . sanitize_html_class($size) . '-text" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" ' . $name . ' value="' . esc_attr(stripslashes($value)) . '"' . $readonly . $disabled . ' placeholder="' . esc_attr($args['placeholder']) . '"/>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'class' => true,
			'id' => true,
			'name' => true,
			'value' => true,
			'readonly' => true,
			'disabled' => true,
			'placeholder' => true,
		),
		'label' => array(
			'for' => true,
		),
		"button" => array(
			'type' => true,
			'class' => true,
			'id' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Email Callback
 *
 * Renders email fields.
 *
 * @since 1.0.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_email_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} elseif (!empty($args['allow_blank']) && empty($rpress_option)) {
		$value = '';
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	if (isset($args['faux']) && true === $args['faux']) {
		$args['readonly'] = true;
		$value = isset($args['std']) ? $args['std'] : '';
		$name = '';
	} else {
		$name = 'name="rpress_settings[' . esc_attr($args['id']) . ']"';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$disabled = !empty($args['disabled']) ? ' disabled="disabled"' : '';
	$readonly = $args['readonly'] === true ? ' readonly="readonly"' : '';
	$size = (isset($args['size']) && !is_null($args['size'])) ? $args['size'] : 'regular';
	$html = '<input type="email" class="' . $class . ' ' . sanitize_html_class($size) . '-text" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" ' . $name . ' value="' . esc_attr(stripslashes($value)) . '"' . $readonly . $disabled . ' placeholder="' . esc_attr($args['placeholder']) . '"/>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'class' => true,
			'id' => true,
			'name' => true,
			'value' => true,
			'readonly' => true,
			'disabled' => true,
			'placeholder' => true,
		),
		'label' => array(
			'for' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Number Callback
 *
 * Renders number fields.
 *
 * @since  1.0.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_number_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	if (isset($args['faux']) && true === $args['faux']) {
		$args['readonly'] = true;
		$value = isset($args['std']) ? $args['std'] : '';
		$name = '';
	} else {
		$name = 'name="rpress_settings[' . esc_attr($args['id']) . ']"';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$max = isset($args['max']) ? $args['max'] : 999999;
	$min = isset($args['min']) ? $args['min'] : 0;
	$step = isset($args['step']) ? $args['step'] : 1;
	$size = (isset($args['size']) && !is_null($args['size'])) ? $args['size'] : 'regular';
	$html = '<input type="number" step="' . esc_attr($step) . '" max="' . esc_attr($max) . '" min="' . esc_attr($min) . '" class="' . $class . ' ' . sanitize_html_class($size) . '-text" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" ' . $name . ' value="' . esc_attr(stripslashes($value)) . '"/>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'class' => true,
			'id' => true,
			'name' => true,
			'value' => true,
			'step' => true,
			'min' => true,
			'max' => true,
		),
		'label' => array(
			'for' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Textarea Callback
 *
 * Renders textarea fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_textarea_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$html = '<textarea class="' . $class . ' large-text" cols="50" rows="5" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" name="rpress_settings[' . esc_attr($args['id']) . ']">' . esc_textarea(stripslashes($value)) . '</textarea>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$allowed_html = array(
		'textarea' => array(
			'class' => true,
			'id' => true,
			'name' => true,
			'cols' => true,
			'rows' => true,
		),
		'label' => array(
			'for' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Password Callback
 *
 * Renders password fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_password_callback($args)
{
	$rpress_options = rpress_get_option($args['id']);
	if ($rpress_options) {
		$value = $rpress_options;
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$size = (isset($args['size']) && !is_null($args['size'])) ? $args['size'] : 'regular';
	$html = '<input type="password" class="' . $class . ' ' . sanitize_html_class($size) . '-text" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" name="rpress_settings[' . esc_attr($args['id']) . ']" value="' . esc_attr($value) . '"/>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$allowed_html = array(
		'input' => array(
			'type' => true,
			'class' => true,
			'id' => true,
			'name' => true,
			'value' => true,
		),
		'label' => array(
			'for' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Missing Callback
 *
 * If a function is missing for settings callbacks alert the user.
 *
 * @since  1.0.0
 * @param array $args Arguments passed by the setting
 * @return void
 */
function rpress_missing_callback($args)
{
	printf(
		/* translators: %s for id */
		esc_html__('The callback function used for the %s setting is missing.', 'restropress'),
		'<strong>' . esc_html($args['id']) . '</strong>'
	);
}
/**
 * Select Callback
 *
 * Renders select fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_select_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} else {
		// Properly set default fallback if the Select Field allows Multiple values
		if (empty($args['multiple'])) {
			$value = isset($args['std']) ? $args['std'] : '';
		} else {
			$value = !empty($args['std']) ? $args['std'] : array();
		}
	}
	if (isset($args['placeholder'])) {
		$placeholder = $args['placeholder'];
	} else {
		$placeholder = '';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	if (isset($args['chosen'])) {
		$class .= ' rpress-select-chosen';
	}
	// If the Select Field allows Multiple values, save as an Array
	$name_attr = 'rpress_settings[' . esc_attr($args['id']) . ']';
	$name_attr = ($args['multiple']) ? $name_attr . '[]' : $name_attr;
	$html = '<select id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" name="' . $name_attr . '" class="' . $class . '" data-placeholder="' . esc_html($placeholder) . '" ' . (($args['multiple']) ? 'multiple="true"' : '') . '>';
	foreach ($args['options'] as $option => $name) {
		if (!$args['multiple']) {
			$selected = selected($option, $value, false);
			$html .= '<option value="' . esc_attr($option) . '" ' . $selected . '>' . esc_html($name) . '</option>';
		} else {
			// Do an in_array() check to output selected attribute for Multiple
			$html .= '<option value="' . esc_attr($option) . '" ' . ((in_array($option, $value)) ? 'selected="true"' : '') . '>' . esc_html($name) . '</option>';
		}
	}
	$html .= '</select>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$allowed_html = array(
		'select' => array(
			'id' => true,
			'class' => true,
			'name' => true,
			'data-placeholder' => true,
			'multiple' => true,
		),
		'option' => array(
			'value' => true,
			'selected' => true,
		),
		'label' => array(
			'for' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Color select Callback
 *
 * Renders color select fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_color_select_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$html = '<select id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" class="' . $class . '" name="rpress_settings[' . esc_attr($args['id']) . ']"/>';
	foreach ($args['options'] as $option => $color) {
		$selected = selected($option, $value, false);
		$html .= '<option value="' . esc_attr($option) . '" ' . $selected . '>' . esc_html($color['label']) . '</option>';
	}
	$html .= '</select>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	// Define allowed HTML for safe output
	$allowed_html = array(
		'select' => array(
			'id' => true,
			'class' => true,
			'name' => true,
		),
		'option' => array(
			'value' => true,
			'selected' => true,
		),
		'label' => array(
			'for' => true,
		),
	);

	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		$allowed_html
	);
}
/**
 * Rich Editor Callback
 *
 * Renders rich editor fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 */
function rpress_rich_editor_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} else {
		if (!empty($args['allow_blank']) && empty($rpress_option)) {
			$value = '';
		} else {
			$value = isset($args['std']) ? $args['std'] : '';
		}
	}
	$rows = isset($args['size']) ? $args['size'] : 20;
	$class = rpress_sanitize_html_class($args['field_class']);
	ob_start();
	wp_editor(stripslashes($value), 'rpress_settings_' . esc_attr($args['id']), array('textarea_name' => 'rpress_settings[' . esc_attr($args['id']) . ']', 'textarea_rows' => absint($rows), 'editor_class' => $class));
	// wp_editor() emits the scripts/attributes TinyMCE needs, which the wp_kses()
	// pass below would strip (leaving a broken, editor-less box). Keep it out of
	// that pass: mark its place with a token, sanitise the rest, then splice the
	// trusted WP-core-generated editor markup back in.
	$editor_html  = ob_get_clean();
	$editor_token = '{{RPRESS_RICH_EDITOR}}';
	$html  = $editor_token;
	$html .= '<br/><label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	$sanitized = wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		array(
			'div' => array(
				'id' => array(),
				'class' => array(),
			),
			'textarea' => array(
				'name' => array(),
				'class' => array(),
				'rows' => array(),
				'id' => array(),
			),
			'label' => array(
				'for' => array(),
			),
			'br' => array(),
			'p' => array(),
			'strong' => array(),
			'em' => array(),
			'span' => array(
				'class' => array(),
			),
		)
	);
	echo str_replace($editor_token, $editor_html, $sanitized); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup already sanitised; editor markup is WP-core-generated.
}
/**
 * Upload Callback
 *
 * Renders upload fields.
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_upload_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$size = (isset($args['size']) && !is_null($args['size'])) ? $args['size'] : 'regular';
	$html = '<input type="text" class="' . sanitize_html_class($size) . '-text ' . esc_attr($class) . ' rp-input" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" name="rpress_settings[' . esc_attr($args['id']) . ']" value="' . esc_attr(stripslashes($value)) . '"/>';
	$html .= '<span>&nbsp;<input type="button" class="rpress_settings_upload_button button button-secondary rp-btn rp-btn-secondary" value="' . esc_html__('Upload File', 'restropress') . '"/></span>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		array(
			'input' => array(
				'type' => array(),
				'class' => array(),
				'id' => array(),
				'name' => array(),
				'value' => array(),
			),
			'span' => array(),
			'label' => array(
				'for' => array(),
			),
		)
	);
}
/**
 * Color picker Callback
 *
 * Renders color picker fields.
 *
 * @since  1.0.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_color_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if ($rpress_option) {
		$value = $rpress_option;
	} else {
		$value = isset($args['std']) ? $args['std'] : '';
	}
	$default = isset($args['std']) ? $args['std'] : '';
	$class = rpress_sanitize_html_class($args['field_class']);
	$html = '<input type="text" class="' . $class . ' rpress-color-picker" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" name="rpress_settings[' . esc_attr($args['id']) . ']" value="' . esc_attr($value) . '" data-default-color="' . esc_attr($default) . '" />';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		array(
			'input' => array(
				'type' => array(),
				'class' => array(),
				'id' => array(),
				'name' => array(),
				'value' => array(),
				'data-default-color' => array(),
			),
			'label' => array(
				'for' => array(),
			),
		)
	);
}
/**
 * Shop States Callback
 *
 * Renders states drop down based on the currently selected country
 *
 * @since  1.0.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
function rpress_shop_states_callback($args)
{
	$rpress_option = rpress_get_option($args['id']);
	if (isset($args['placeholder'])) {
		$placeholder = $args['placeholder'];
	} else {
		$placeholder = '';
	}
	$class = rpress_sanitize_html_class($args['field_class']);
	$states = rpress_get_states();
	if ($args['chosen']) {
		$class .= ' rpress-chosen';
	}
	if (empty($states)) {
		$class .= ' rpress-no-states';
	}
	$html = '<select id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" name="rpress_settings[' . esc_attr($args['id']) . ']"' . $class . 'data-placeholder="' . esc_html($placeholder) . '"/>';
	foreach ($states as $option => $name) {
		$selected = isset($rpress_option) ? selected($option, $rpress_option, false) : '';
		$html .= '<option value="' . esc_attr($option) . '" ' . $selected . '>' . esc_html($name) . '</option>';
	}
	$html .= '</select>';
	$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		array(
			'select' => array(
				'id' => array(),
				'name' => array(),
				'class' => array(),
				'data-placeholder' => array(),
			),
			'option' => array(
				'value' => array(),
				'selected' => array(),
			),
			'label' => array(
				'for' => array(),
			),
		)
	);
}
/**
 * Extra customer emails listed under Settings > Emails > Order Notifications.
 *
 * Features add an entry keyed by its option name (the settings are saved as
 * rpress_settings[<key>][enable_notification|subject|heading|content]):
 *   'label' (string), 'recipient' (string), 'enabled' (bool, current state),
 *   'subject', 'heading', 'content' (default copy shown when nothing is saved).
 *
 * @since 3.5
 * @return array
 */
function rpress_get_extra_order_notification_emails()
{
	$emails = apply_filters('rpress_order_notification_extra_emails', array());
	$clean = array();
	foreach ((array) $emails as $key => $email) {
		$key = sanitize_key($key);
		if ('' === $key || !is_array($email) || array_key_exists($key, rpress_get_order_statuses()) || 'admin_notification' === $key) {
			continue;
		}
		$clean[$key] = wp_parse_args($email, array(
			'label' => $key,
			'recipient' => __('Customer', 'restropress'),
			'enabled' => false,
			'subject' => '',
			'heading' => '',
			'content' => '',
		));
	}
	return $clean;
}
function rpress_order_notification_settings_callback($args)
{
	// wp_editor() output (below) is captured here and re-injected AFTER the
	// section is run through wp_kses(), which would otherwise strip the editor's
	// <script> init + rich markup and break TinyMCE. Placeholder -> raw editor.
	$rpress_email_editors = array();
	ob_start(); ?>
	<p class="order_notification_desc"><?php echo wp_kses_post($args['desc']); ?></p>
	<table class="rpress_emails widefat" cellspacing="0">
		<thead>
			<tr>
				<?php
				$columns = apply_filters(
					'rpress_email_setting_columns',
					array(
						'status' => '',
						'name' => esc_html__('Email', 'restropress'),
						'recipient' => esc_html__('Recipient(s)', 'restropress'),
						'actions' => '',
					)
				);
				foreach ($columns as $key => $column) {
					echo '<th class="rpress-email-settings-table-' . esc_attr($key) . '">' . esc_html($column) . '</th>';
				}
				?>
			</tr>
		</thead>
		<tbody>
			<?php
			//Admin Order Notification
			echo '<tr>';
			echo '<td class="rpress-email-settings-table-status">';
			$admin_notification = rpress_get_option('admin_notification', array());
			if (!empty($admin_notification['enable_notification'])):
				echo '<span class="status-enabled" data-tip="' . esc_attr__('Enabled', 'restropress') . '"></span>';
			else:
				echo '<span class="status-disabled" data-tip="' . esc_attr__('Disabled', 'restropress') . '"></span>';
			endif;
			echo '</td>';
			echo '<td>';
			esc_html_e('Admin Order Notification', 'restropress');
			echo '</td>';
			echo '<td>';
			// Show who actually receives it, including the site admin email fallback.
			echo esc_html( implode( ', ', array_filter( (array) rpress_get_admin_notice_emails() ) ) );
			echo '</td>';
			echo '<td class="rpress-email-settings-table">
                    <a class="button alignright" href="' . esc_url(admin_url('admin.php?page=rpress-settings&tab=emails&section=order_notifications&rpress_order_status=' . strtolower('admin_notification'))) . '">' . esc_html__('Manage', 'restropress') . '</a>
                </td>';
			echo '</tr>';
			$order_statuses = rpress_get_order_statuses();
			if (is_array($order_statuses) && !empty($order_statuses)) {
				foreach ($order_statuses as $order_key => $order_status) {
					if ($order_key == 'pending') {
						$order_status = esc_html__('New Order', 'restropress');
					} else {
						$order_status = sprintf(
							/* translators: %s for order status */
							esc_html__('%s Order', 'restropress'),
							$order_status
						);
					}
					echo '<tr>';
					foreach ($columns as $key => $column) {
						switch ($key) {
							case 'status':
								$order_notification_settings = rpress_get_option($order_key);
								echo '<td class="rpress-email-settings-table-' . esc_attr($key) . '">';
								if (isset($order_notification_settings['enable_notification'])):
									echo '<span class="status-enabled" data-tip="' . esc_attr__('Enabled', 'restropress') . '"></span>';
								else:
									echo '<span class="status-disabled" data-tip="' . esc_attr__('Disabled', 'restropress') . '"></span>';
								endif;
								echo '</td>';
								break;
							case 'name':
								echo '<td class="rpress-email-settings-table-' . esc_attr($key) . '">';
								echo esc_html($order_status);
								echo '</td>';
								break;
							case 'recipient':
								echo '<td class="rpress-email-settings-table-' . esc_attr($key) . '">';
								esc_html_e('Customer', 'restropress');
								echo '</td>';
								break;
							case 'actions':
								echo '<td class="rpress-email-settings-table-' . esc_attr($key) . '">
                                        <a class="button alignright" href="' . esc_url(admin_url('admin.php?page=rpress-settings&tab=emails&section=order_notifications&rpress_order_status=' . strtolower($order_key))) . '">' . esc_html__('Manage', 'restropress') . '</a>
                                    </td>';
								break;
						}
					}
					echo '</tr>';
				}
			}
			// Extra customer emails registered by features (3.5+), see rpress_get_extra_order_notification_emails().
			foreach (rpress_get_extra_order_notification_emails() as $extra_key => $extra_email) {
				echo '<tr>';
				foreach ($columns as $key => $column) {
					echo '<td class="rpress-email-settings-table-' . esc_attr($key) . '">';
					switch ($key) {
						case 'status':
							if (!empty($extra_email['enabled'])) {
								echo '<span class="status-enabled" data-tip="' . esc_attr__('Enabled', 'restropress') . '"></span>';
							} else {
								echo '<span class="status-disabled" data-tip="' . esc_attr__('Disabled', 'restropress') . '"></span>';
							}
							break;
						case 'name':
							echo esc_html($extra_email['label']);
							break;
						case 'recipient':
							echo esc_html($extra_email['recipient']);
							break;
						case 'actions':
							echo '<a class="button alignright" href="' . esc_url(admin_url('admin.php?page=rpress-settings&tab=emails&section=order_notifications&rpress_order_status=' . $extra_key)) . '">' . esc_html__('Manage', 'restropress') . '</a>';
							break;
					}
					echo '</td>';
				}
				echo '</tr>';
			}
			?>
		</tbody>
	</table>
	<?php
	$extra_emails = rpress_get_extra_order_notification_emails();
	$order_status = !empty($_GET['rpress_order_status']) ? strtolower(sanitize_text_field(wp_unslash($_GET['rpress_order_status']))) : '';
	$order_statuses = rpress_get_order_statuses();
	$order_status_names = array();
	if (is_array($order_statuses) && !empty($order_statuses)) {
		foreach ($order_statuses as $key => $status) {
			array_push($order_status_names, $key);
		}
	}
	//Cross check whether the status is a valid one
	$extra_email = isset($extra_emails[$order_status]) ? $extra_emails[$order_status] : null;
	if (in_array($order_status, $order_status_names) || $order_status == 'admin_notification' || $extra_email) {
		if ($extra_email) {
			$status = $extra_email['label'];
		} elseif ($order_status == 'pending') {
			$status = esc_html__('New Order', 'restropress');
		} elseif ($order_status == 'admin_notification') {
			$status = esc_html__('Admin Order Notification', 'restropress');
		} else {
			$status = sprintf(
				/* translators: %s for admin label */
				esc_html__('%s Order', 'restropress'),
				ucfirst($order_status)
			);
		}
		//Order Settings
		if (
			$order_status == 'pending'
			|| $order_status == 'admin_notification'
		) {
			$order_settings = rpress_get_option($order_status, true);
		} else {
			$order_settings = rpress_get_option($order_status);
		}
		//Enable Notification
		$enable_notification = isset($order_settings['enable_notification']) ? 'checked' : '';
		if (
			$order_status == 'admin_notification'
			&& empty($order_settings)
		) {
			$enable_notification = 'checked';
		}
		//Email receipients
		$email_recipients = isset($order_settings['admin_recipients']) ? $order_settings['admin_recipients'] : rpress_get_option('admin_notice_emails');
		$email_recipients = $email_recipients ? stripslashes($email_recipients) : '';
		$email_recipients = trim($email_recipients);
		//Email Subject
		$email_subject = isset($order_settings['subject']) ? $order_settings['subject'] : '';
		if ($order_status == 'pending' && empty($email_subject)) {
			$email_subject = rpress_get_option('purchase_subject');
		} else if ($order_status == 'admin_notification' && empty($email_subject)) {
			$email_subject = rpress_get_option('order_notification_subject');
		}
		//Email Heading
		$email_heading = isset($order_settings['heading']) ? $order_settings['heading'] : '';
		if ($order_status == 'pending' && empty($email_heading)) {
			$email_heading = rpress_get_option('purchase_heading');
		} else if ($order_status == 'admin_notification' && empty($email_heading)) {
			$email_heading = rpress_get_option('order_notification_heading');
		}
		//Email Content
		$email_content = isset($order_settings['content']) ? $order_settings['content'] : '';
		if ($order_status == 'pending' && empty($email_content)) {
			$email_content = rpress_get_option('purchase_receipt');
		} else if ($order_status == 'admin_notification' && empty($email_content)) {
			$email_content = rpress_get_option('order_notification');
		}
		if ($extra_email) {
			// Features decide their own on/off default and default copy.
			$enable_notification = !empty($extra_email['enabled']) ? 'checked' : '';
			$email_subject = '' !== $email_subject ? $email_subject : $extra_email['subject'];
			$email_heading = '' !== $email_heading ? $email_heading : $extra_email['heading'];
			$email_content = '' !== $email_content ? $email_content : $extra_email['content'];
		}
		$email_content = $email_content ? stripslashes($email_content) : '';
		$email_content = wpautop($email_content);
		?>
		<div class="rpress_email_field_settings_wrapper">
			<h2><?php echo esc_html($status); ?>
				<small class="rpress-admin-breadcrumb">
					<a
						href="<?php echo esc_url(admin_url('admin.php?page=rpress-settings&tab=emails&section=order_notifications')); ?>">⤴</a>
				</small>
			</h2>
			<table>
				<tr>
					<td>
						<label for="enable_disable">
							<?php esc_html_e('Enable/Disable', 'restropress'); ?>
						</label>
					</td>
					<td>
						<label for="enable_disable">
							<input id="enable_disable" <?php echo esc_attr($enable_notification); ?> value="yes"
								type="checkbox"
								name="<?php echo esc_attr('rpress_settings[' . $order_status . '][enable_notification]'); ?>">
							<?php esc_html_e('Enable this email notification', 'restropress'); ?>
						</label>
					</td>
				</tr>
				<?php
				/**
				 * Extra rows on an order email Manage screen (a feature's own fields).
				 * Output passes through the wp_kses() list at the end of this callback.
				 *
				 * @since 3.5
				 * @param string $order_status   Email key being managed.
				 * @param array  $order_settings Saved settings for that email.
				 */
				do_action('rpress_order_notification_manage_fields', $order_status, is_array($order_settings) ? $order_settings : array());
				?>
				<?php if ($order_status == 'admin_notification'): ?>
					<tr>
						<td>
							<label for="admin_recipients">
								<?php esc_html_e('Recipient(s)', 'restropress'); ?>
							</label>
						</td>
						<td>
							<textarea class="large-text" rows="5" cols="50" id="admin_recipients"
								name="<?php echo esc_attr('rpress_settings[' . $order_status . '][admin_recipients]'); ?>"><?php echo esc_html($email_recipients); ?></textarea>
							<span
								class="help-text"><?php esc_html_e('Enter the email address(es) that should receive a notification anytime a order is placed, one per line.', 'restropress'); ?></span>
						</td>
					</tr>
				<?php endif; ?>
				<tr>
					<td>
						<label for="subject">
							<?php esc_html_e('Subject', 'restropress'); ?>
						</label>
					</td>
					<td>
						<input id="subject" type="text"
							name="<?php echo esc_attr('rpress_settings[' . $order_status . '][subject]'); ?>"
							value="<?php echo esc_attr($email_subject); ?>">
					</td>
				</tr>
				<tr>
					<td>
						<label for="email_heading">
							<?php esc_html_e('Email heading', 'restropress'); ?>
						</label>
					</td>
					<td>
						<input id="email_heading" type="text"
							name="<?php echo esc_attr('rpress_settings[' . $order_status . '][heading]'); ?>"
							value="<?php echo esc_attr($email_heading); ?>">
					</td>
				</tr>
				<tr>
					<td class="email_content">
						<label for="email_content">
							<?php esc_html_e('Email Content', 'restropress'); ?>
						</label>
					</td>
					<td class="email_message_contents">
						<?php
						// Capture the editor so it bypasses the wp_kses() pass below
						// (which strips its scripts/markup and breaks TinyMCE); a
						// placeholder marks where to splice the raw editor back in.
						$rpress_editor_id = 'rpress_settings_' . esc_attr($order_status);
						ob_start();
						wp_editor(stripslashes($email_content), $rpress_editor_id, array('textarea_name' => 'rpress_settings[' . $order_status . '][content]', 'textarea_rows' => absint(20), 'editor_class' => 'rpress'));
						$rpress_email_editors[$rpress_editor_id] = ob_get_clean();
						echo '{{RPRESS_EMAIL_EDITOR:' . $rpress_editor_id . '}}';
						?>
						<label for="email_content">
							<?php esc_html_e('Enter the text that is sent as order notification email. HTML is accepted. Available template tags:', 'restropress'); ?>
							<p><?php echo wp_kses_post(rpress_get_emails_tags_list()); ?></p>
						</label>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}
	$rpress_notification_html = wp_kses(
		ob_get_clean(),
		array(
			'div' => array('class' => array(), 'id' => array()),
			'p' => array('class' => array()),
			'table' => array('class' => array(), 'cellspacing' => array()),
			'thead' => array(),
			'tbody' => array(),
			'tr' => array(),
			'th' => array('class' => array()),
			'td' => array('class' => array(), 'colspan' => array(), 'rowspan' => array()),
			'span' => array('class' => array(), 'data-tip' => array()),
			'a' => array('href' => array(), 'class' => array(), 'title' => array(), 'target' => array(), 'rel' => array()),
			'h2' => array(),
			'small' => array('class' => array()),
			'label' => array('for' => array(), 'class' => array()),
			'input' => array('id' => array(), 'type' => array(), 'name' => array(), 'value' => array(), 'checked' => array(), 'class' => array(), 'min' => array(), 'max' => array(), 'step' => array()),
			'textarea' => array('id' => array(), 'name' => array(), 'rows' => array(), 'cols' => array(), 'class' => array()),
			'select' => array('name' => array(), 'id' => array(), 'class' => array()),
			'option' => array('value' => array(), 'selected' => array()),
			'strong' => array(),
			'em' => array(),
			'br' => array(),
			'ul' => array(),
			'ol' => array(),
			'li' => array(),
			'h3' => array(),
		)
	);
	// Splice the captured (trusted, WP-core-generated) editor markup back in
	// where its placeholder sits, so TinyMCE gets an intact container.
	foreach ($rpress_email_editors as $rpress_editor_id => $rpress_editor_html) {
		$rpress_notification_html = str_replace('{{RPRESS_EMAIL_EDITOR:' . $rpress_editor_id . '}}', $rpress_editor_html, $rpress_notification_html);
	}
	echo $rpress_notification_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup already sanitised above; editor markup is WP-core-generated.
}
/**
 * Descriptive text callback.
 *
 * Renders descriptive text onto the settings field.
 *
 * @since 1.0.0
 * @param array $args Arguments passed by the setting
 * @return void
 */
function rpress_descriptive_text_callback($args)
{
	$html = wp_kses_post($args['desc']);
	echo wp_kses(
		apply_filters('rpress_after_setting_output', $html, $args),
		array(
			'a' => array(
				'href' => true,
				'target' => true,
				'rel' => true,
			),
			'br' => array(),
			'p' => array(),
			'strong' => array(),
			'span' => array(
				'alt' => true,
				'class' => true,
				'title' => true,
			),
			'i' => array(
				'class' => true,
			),
		)
	);
}
/**
 * Registers the license field callback for Software Licensing
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 *
 * @return void
 */
if (!function_exists('rpress_license_key_callback')) {
	function rpress_license_key_callback($args)
	{
		$rpress_option = rpress_get_option($args['id']);
		$messages = array();
		$license = get_option($args['options']['is_valid_license_option']);
		if ($rpress_option) {
			$value = $rpress_option;
		} else {
			$value = isset($args['std']) ? $args['std'] : '';
		}
		if (!empty($license) && is_object($license)) {
			// activate_license 'invalid' on anything other than valid, so if there was an error capture it
			if (false === $license->success) {
				switch ($license->error) {
					case 'expired':
						$class = 'expired';
						$messages[] = sprintf(
							/* translators: 1: License key expired date, 2: Lisence renew url */
							__('Your license key expired on %1$s. Please <a href="%2$s" target="_blank">renew your license key</a>.', 'restropress'),
							date_i18n(get_option('date_format'), strtotime($license->expires, current_time('timestamp'))),
							'https://restropress.com/checkout/?rpress_license_key=' . $value . '&utm_campaign=admin&utm_source=licenses&utm_medium=expired'
						);
						$license_status = 'license-' . $class . '-notice';
						break;
					case 'revoked':
						$class = 'error';
						$messages[] = sprintf(
							/* translators: %s for license key revoke information url */
							esc_html__('Your license key has been disabled. Please <a href="%s" target="_blank">contact support</a> for more information.', 'restropress'),
							'https://restropress.com/support?utm_campaign=admin&utm_source=licenses&utm_medium=revoked'
						);
						$license_status = 'license-' . $class . '-notice';
						break;
					case 'missing':
						$class = 'error';
						$messages[] = sprintf(
							/* translators: %s for profile url */
							esc_html__('Invalid license. Please <a href="%s" target="_blank">visit your account page</a> and verify it.', 'restropress'),
							'https://restropress.com/your-account?utm_campaign=admin&utm_source=licenses&utm_medium=missing'
						);
						$license_status = 'license-' . $class . '-notice';
						break;
					case 'invalid':
					case 'site_inactive':
						$class = 'error';
						$messages[] = sprintf(
							/* translators: 1: site inactive, 2: Lisence invalid url */
							esc_html__('Your %1$s is not active for this URL. Please <a href="%2$s" target="_blank">visit your account page</a> to manage your license key URLs.', 'restropress'),
							$args['name'],
							'https://restropress.com/your-account?utm_campaign=admin&utm_source=licenses&utm_medium=invalid'
						);
						$license_status = 'license-' . $class . '-notice';
						break;
					case 'item_name_mismatch':
						$class = 'error';
						$messages[] = sprintf(
							/* translators: 1: %s for name*/
							esc_html__('This appears to be an invalid license key for %s.', 'restropress'),
							$args['name']
						);
						$license_status = 'license-' . $class . '-notice';
						break;
					case 'no_activations_left':
						$class = 'error';
						$messages[] = sprintf(
							/* translators: 1: %s for profile url */
							esc_html__('Your license key has reached its activation limit. <a href="%s">View possible upgrades</a> now.', 'restropress'),
							'https://restropress.com/your-account/'
						);
						$license_status = 'license-' . $class . '-notice';
						break;
					case 'license_not_activable':
						$class = 'error';
						$messages[] = esc_html__('The key you entered belongs to a bundle, please use the product specific license key.', 'restropress');
						$license_status = 'license-' . $class . '-notice';
						break;
					default:
						$class = 'error';
						$error = !empty($license->error) ? $license->error : esc_html__('unknown_error', 'restropress');
						$messages[] = sprintf(
							/* translators: 1: error, 2: magnigenie site url */
							esc_html__('There was an error with this license key: %1$s. Please <a href="%2$s">contact our support team</a>.', 'restropress'),
							$error,
							'https://magnigenie.com'
						);
						$license_status = 'license-' . $class . '-notice';
						break;
				}
			} else {
				switch ($license->license) {
					case 'valid':
					default:
						$class = 'valid';
						$now = current_time('timestamp');
						$expiration = strtotime($license->expires, current_time('timestamp'));
						if ('lifetime' === $license->expires) {
							$messages[] = esc_html__('License key never expires.', 'restropress');
							$license_status = 'license-lifetime-notice';
						} elseif ($expiration > $now && $expiration - $now < (DAY_IN_SECONDS * 30)) {
							$messages[] = sprintf(
								/* translators: 1: expire date, 2: magnigenie site url */
								esc_html__('Your license key expires soon! It expires on %1$s. <a href="%2$s" target="_blank">Renew your license key</a>.', 'restropress'),
								date_i18n(get_option('date_format'), strtotime($license->expires, current_time('timestamp'))),
								'https://magnigenie.com'
							);
							$license_status = 'license-expires-soon-notice';
						} else {
							$messages[] = sprintf(
								/* translators: 1: site inactive */
								esc_html__('Your license key expires on %s.', 'restropress'),
								date_i18n(get_option('date_format'), strtotime($license->expires, current_time('timestamp')))
							);
							$license_status = 'license-expiration-date-notice';
						}
						break;
				}
			}
		} else {
			$class = 'empty';
			$messages[] = sprintf(
				/* translators: 1: name */
				esc_html__('To receive updates, please enter your valid %s license key.', 'restropress'),
				$args['name']
			);
			$license_status = null;
		}
		$class .= ' ' . rpress_sanitize_html_class($args['field_class']);
		$size = (isset($args['size']) && !is_null($args['size'])) ? $args['size'] : 'regular';
		$html = '<input type="text" class="' . sanitize_html_class($size) . '-text" id="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" name="rpress_settings[' . rpress_sanitize_key($args['id']) . ']" value="' . esc_attr($value) . '"/>';
		if ((is_object($license) && 'valid' == $license->license) || 'valid' == $license) {
			$html .= '<input type="submit" class="button-secondary" name="' . $args['id'] . '_deactivate" value="' . esc_html__('Deactivate License', 'restropress') . '"/>';
		}
		$html .= '<label for="rpress_settings[' . rpress_sanitize_key($args['id']) . ']"> ' . wp_kses_post($args['desc']) . '</label>';
		if (!empty($messages)) {
			foreach ($messages as $message) {
				$html .= '<div class="rpress-license-data rpress-license-' . $class . ' ' . $license_status . '">';
				$html .= '<p>' . $message . '</p>';
				$html .= '</div>';
			}
		}
		wp_nonce_field(rpress_sanitize_key($args['id']) . '-nonce', rpress_sanitize_key($args['id']) . '-nonce');
		echo wp_kses_post($html);
	}
}
/**
 * Hook Callback
 *
 * Adds a do_action() hook in place of the field
 *
 * @since 1.0
 * @param array $args Arguments passed by the setting
 * @return void
 */
function rpress_hook_callback($args)
{
	do_action('rpress_' . $args['id'], $args);
}
/**
 * Set manage_shop_settings as the cap required to save RPRESS settings pages
 *
 * @since  1.0.0
 * @return string capability required
 */
function rpress_set_settings_cap()
{
	return 'manage_shop_settings';
}
add_filter('option_page_capability_rpress_settings', 'rpress_set_settings_cap');
function rpress_add_setting_tooltip($html, $args)
{
	if (!empty($args['tooltip_title']) && !empty($args['tooltip_desc'])) {
		// Combine tooltip title + description safely for the title attribute
		$title_text = sprintf(
			'%s - %s',
			wp_strip_all_tags($args['tooltip_title']),
			wp_strip_all_tags($args['tooltip_desc'])
		);

		$tooltip = sprintf(
			'<span alt="f223" class="rpress-help-tip dashicons dashicons-editor-help" title="%s"></span>',
			esc_attr($title_text)
		);

		$html .= $tooltip;
	}
	return $html;
}
add_filter('rpress_after_setting_output', 'rpress_add_setting_tooltip', 10, 2);
