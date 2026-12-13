<?php
// phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
/**
 * Payment Functions
 *
 * @package     RPRESS
 * @subpackage  Payments
 * @copyright   Copyright (c) 2018, Magnigenie
 * @license     http://opensource.org/licenses/gpl-2.0.php GNU Public License
 * @since       1.0
 */
// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) exit;

add_action( 'rpress_insert_payment', 'rpress_maybe_schedule_order_auto_accept', 20, 2 );
add_action( 'rpress_order_auto_accept_scheduled', 'rpress_run_order_auto_accept', 10, 1 );
add_action( 'rpress_update_payment_status', 'rpress_maybe_schedule_order_auto_accept_on_status_change', 20, 3 );
/**
 * Retrieves an instance of RPRESS_Payment for a specified ID.
 *
 * @since 1.0
 *
 * @param mixed int|RPRESS_Payment|WP_Post $payment Payment ID, RPRESS_Payment object or WP_Post object.
 * @param bool                          $by_txn  Is the ID supplied as the first parameter
 * @return RPRESS_Payment|false false|object RPRESS_Payment if a valid payment ID, false otherwise.
 */
function rpress_get_payment( $payment_or_txn_id = null, $by_txn = false ) {
	global $wpdb;
	if ( $payment_or_txn_id instanceof WP_Post || $payment_or_txn_id instanceof RPRESS_Payment ) {
		$payment_id = $payment_or_txn_id->ID;
	} elseif ( $by_txn ) {
		if ( empty( $payment_or_txn_id ) ) {
			return false;
		}
		$query      = $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_rpress_payment_transaction_id' AND meta_value = '%s'", $payment_or_txn_id );
		$payment_id = $wpdb->get_var( $query );
		if ( empty( $payment_id ) ) {
			return false;
		}
	} else {
		$payment_id = $payment_or_txn_id;
	}
	if ( empty( $payment_id ) ) {
		return false;
	}
	$cache_key = md5( 'rpress_payment' . $payment_id );
	$payment   = wp_cache_get( $cache_key, 'payments' );
	if ( false === $payment ) {
		$payment = new RPRESS_Payment( $payment_id );
		if ( empty( $payment->ID ) || ( ! $by_txn && (int) $payment->ID !== (int) $payment_id ) ) {
			return false;
		} else {
			wp_cache_set( $cache_key, $payment, 'payments' );
		}
	}
	return $payment;
}
/**
 * Get Payments
 *
 * Retrieve payments from the database.
 *
 * Since 1.2, this function takes an array of arguments, instead of individual
 * parameters. All of the original parameters remain, but can be passed in any
 * order via the array.
 *
 * $offset = 0, $number = 20, $mode = 'live', $orderby = 'ID', $order = 'DESC',
 * $user = null, $status = 'any', $meta_key = null
 *
 * As of RPRESS 1.8 this simply wraps RPRESS_Payments_Query
 *
 * @since 1.0
 * @param array $args Arguments passed to get payments
 * @return RPRESS_Payment[] $payments Payments retrieved from the database
 */
function rpress_get_payments( $args = array() ) {
	// Fallback to post objects to ensure backwards compatibility
	if( ! isset( $args['output'] ) ) {
		$args['output'] = 'posts';
	}
	$args     = apply_filters( 'rpress_get_payments_args', $args );
	$payments = new RPRESS_Payments_Query( $args );
	return $payments->get_payments();
}
/**
 * Retrieve payment by a given field
 *
 * @since       2.0
 * @param       string $field The field to retrieve the payment with
 * @param       mixed $value The value for $field
 * @return      mixed
 */
function rpress_get_payment_by( $field = '', $value = '' ) {
	$payment = false;
	if( ! empty( $field ) && ! empty( $value ) ) {
		switch( strtolower( $field ) ) {
			case 'id':
				$payment = rpress_get_payment( $value );
				if( ! $payment->ID > 0 ) {
					$payment = false;
				}
				break;
			case 'key':
			case 'payment_number':
				global $wpdb;
				$meta_key   = ( 'key' == $field ) ? '_rpress_payment_purchase_key' : '_rpress_payment_number';
				$payment_id = $wpdb->get_var( $wpdb->prepare(
					"SELECT post_ID FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value=%s",
					$meta_key, $value
				) );
				if ( $payment_id ) {
					$payment = rpress_get_payment( $payment_id );
					if( ! $payment->ID > 0 ) {
						$payment = false;
					}
				}
				break;
		}
	}
	return $payment;
}
/**
 * Insert Payment
 *
 * @since 1.0
 * @param array $payment_data Payment data to process
 * @return int|bool Payment ID if payment is inserted, false otherwise
 */
function rpress_insert_payment( $payment_data = array() ) {
	if ( empty( $payment_data ) ) {
		return false;
	}
	$resume_payment   = false;
	$resume_claim     = '';
	$existing_payment = absint( RPRESS()->session->get( 'rpress_resume_payment' ) );
	if ( ! empty( $existing_payment ) ) {
		$payment = new RPRESS_Payment( $existing_payment );
		if ( ! empty( $payment->ID ) && $payment->is_recoverable() ) {
			// Lock the payment before deciding: two requests of one buyer
			// session (a card payment in flight and a cash on delivery post)
			// must never both rewrite it. See includes/payments/resume-claim.php.
			$resume_claim = RPRESS_RESUME_CLAIM_OWNER . '-' . wp_generate_password( 10, false );
			if ( rpress_claim_payment( $payment->ID, $resume_claim, MINUTE_IN_SECONDS ) ) {
				// Re-read from the database: a gateway may have written to it
				// between our first read and the claim.
				clean_post_cache( $payment->ID );
				wp_cache_delete( md5( 'rpress_payment' . $payment->ID ), 'payments' );
				$payment        = new RPRESS_Payment( $payment->ID );
				$resume_payment = rpress_is_payment_resumable( $payment, $payment_data, 'insert', $resume_claim );
				if ( ! $resume_payment ) {
					rpress_release_payment_claim( $payment->ID, $resume_claim );
				}
			}
		}
		if ( $resume_payment ) {
			/**
			 * Fires once core has claimed a pending payment and decided to
			 * resume it, right before it rewrites the payment's cart, fees,
			 * total, gateway and key. Same request as the
			 * `rpress_can_resume_payment` filter. Core holds the claim until
			 * the rewrite is saved, so rpress_claim_payment() from another
			 * request is refused meanwhile.
			 *
			 * @since 3.5.1
			 * @param int            $payment_id   Payment about to be rewritten.
			 * @param array          $payment_data Data it is rewritten with.
			 * @param RPRESS_Payment $payment      The payment, as just re-read from the database.
			 */
			do_action( 'rpress_before_resume_payment', $payment->ID, $payment_data, $payment );
		} elseif ( ! empty( $payment->ID ) && $payment->is_recoverable() ) {
			/**
			 * Fires when checkout did not resume the session's pending payment
			 * because a claim or a `rpress_can_resume_payment` callback refused.
			 * Checkout creates a new payment instead; the refused payment is
			 * left untouched.
			 *
			 * @since 3.5.1
			 * @param int   $payment_id   The payment that was left untouched.
			 * @param array $payment_data Data of the new payment.
			 */
			do_action( 'rpress_resume_payment_refused', $payment->ID, $payment_data );
			// process-purchase may have reused the refused payment's key; two
			// payments must never share one. Give the new payment its own key
			// and point the purchase session at it.
			if ( ! empty( $payment->key ) && isset( $payment_data['purchase_key'] ) && $payment->key === $payment_data['purchase_key'] ) {
				$payment_data['purchase_key'] = strtolower( md5( $payment_data['purchase_key'] . uniqid( 'rpress', true ) ) );
				$session = rpress_get_purchase_session();
				if ( is_array( $session ) ) {
					$session['purchase_key'] = $payment_data['purchase_key'];
					rpress_set_purchase_session( $session );
				}
			}
		}
	}
	$has_cart_items   = is_array( $payment_data['cart_details'] ?? null ) && ! empty( $payment_data['cart_details'] );
	$require_items    = $has_cart_items
		|| did_action( 'rpress_pre_process_purchase' )
		|| ( isset( $payment_data['gateway'] ) && false !== stripos( (string) $payment_data['gateway'], 'stripe' ) );

	// Verify replacement items exist before wiping a resumed payment's stored cart.
	$has_valid_item = false;
	if ( $has_cart_items ) {
		foreach ( $payment_data['cart_details'] as $item ) {
			$item_id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( $item_id > 0 && 'fooditem' === get_post_type( $item_id ) ) {
				$has_valid_item = true;
				break;
			}
		}
	}

	if ( $resume_payment && ! $has_valid_item ) {
		rpress_release_payment_claim( $payment->ID, $resume_claim );
		return false;
	}

	if ( $require_items && ! $has_valid_item ) {
		return false;
	}

	if ( $resume_payment ) {
		$payment->date = current_time( 'mysql' );
		$payment->add_note( __( 'Payment recovery processed', 'restropress' ) );
		// Since things could have been added/removed since we first crated this...rebuild the cart details.
		foreach ( $payment->fees as $fee_index => $fee ) {
			$payment->remove_fee_by( 'index', $fee_index, true );
		}
		foreach ( $payment->fooditems as $cart_index => $fooditem ) {
			$item_args = array(
				'quantity'   => isset( $fooditem['quantity'] ) ? $fooditem['quantity'] : 1,
				'cart_index' => $cart_index,
			);
			$payment->remove_fooditem( $fooditem['id'], $item_args );
		}
		if ( strtolower( $payment->email ) !== strtolower( $payment_data['user_info']['email'] ) ) {
			// Remove the payment from the previous customer.
			$previous_customer = new RPRESS_Customer( $payment->customer_id );
			$previous_customer->remove_payment( $payment->ID, false );
			// Redefine the email frst and last names.
			$payment->email                 = $payment_data['user_info']['email'];
			$payment->first_name            = $payment_data['user_info']['first_name'];
			$payment->last_name             = $payment_data['user_info']['last_name'];
		}
		// Remove any remainders of possible fees from items.
		$payment->save();
	} else {
		$payment = new RPRESS_Payment();
	}
	$added_items = 0;
	if( is_array( $payment_data['cart_details'] ) && ! empty( $payment_data['cart_details'] ) ) {
		foreach ( $payment_data['cart_details'] as $item ) {
			$args = array(
				'quantity'   => $item['quantity'],
				'instruction'=> isset($item['item_number']['instruction']) ? $item['item_number']['instruction'] : null,
				'price_id'   => isset( $item['item_number']['price_id'] ) ? $item['item_number']['price_id'] : null,
				'tax'        => $item['tax'],
				'item_price' => isset( $item['item_price'] ) ? $item['item_price'] : $item['price'],
				'fees'       => isset( $item['fees'] ) ? $item['fees'] : array(),
				'discount'   => isset( $item['discount'] ) ? $item['discount'] : 0,
			);
			$options = isset( $item['item_number']['addon_items'] ) ? $item['item_number']['addon_items'] : array();
			if ( $payment->add_fooditem( $item['id'], $args, $options ) ) {
				$added_items++;
			}
		}
	}
	if ( $require_items && 0 === $added_items ) {
		if ( $resume_payment ) {
			rpress_release_payment_claim( $payment->ID, $resume_claim );
		}
		return false;
	}
	$gateway = ! empty( $payment_data['gateway'] ) ? $payment_data['gateway'] : '';
	$gateway = empty( $gateway ) && isset( $_POST['rpress-gateway'] ) ? sanitize_text_field( $_POST['rpress-gateway'] ) : $gateway;
	$country = ! empty( $payment_data['user_info']['address']['country'] ) ? $payment_data['user_info']['address']['country'] : false;
	$state   = ! empty( $payment_data['user_info']['address']['state'] )   ? $payment_data['user_info']['address']['state']   : false;
	$zip     = ! empty( $payment_data['user_info']['address']['zip'] )     ? $payment_data['user_info']['address']['zip']     : false;
	$payment->status         = ! empty( $payment_data['status'] ) ? $payment_data['status'] : 'pending';
	$payment->currency       = ! empty( $payment_data['currency'] ) ? $payment_data['currency'] : rpress_get_currency();
	$payment->user_info      = $payment_data['user_info'];
	$payment->gateway        = $gateway;
	$payment->user_id        = $payment_data['user_info']['id'];
	$payment->first_name     = $payment_data['user_info']['first_name'];
	$payment->last_name      = $payment_data['user_info']['last_name'];
	$payment->email          = $payment_data['user_info']['email'];
	$payment->ip             = rpress_get_ip();
	$payment->key            = $payment_data['purchase_key'];
	$payment->mode           = rpress_is_test_mode() ? 'test' : 'live';
	$payment->parent_payment = ! empty( $payment_data['parent'] ) ? absint( $payment_data['parent'] ) : '';
	$payment->discounts      = ! empty( $payment_data['user_info']['discount'] ) ? $payment_data['user_info']['discount'] : array();
	$payment->tax_rate       = rpress_get_cart_tax_rate( $country, $state, $zip );
	$payment->delivery_type      = isset($_COOKIE['service_type']) ? sanitize_text_field( $_COOKIE['service_type'] ) : ''  ;
	$payment->delivery_time      = isset($_COOKIE['service_time']) ? sanitize_text_field( $_COOKIE['service_time'] ) : ''  ;
	$payment->delivery_date     = isset($_COOKIE['delivery_date']) ? sanitize_text_field( $_COOKIE['delivery_date'] ) : ''  ;
	if ( isset( $payment_data['post_date'] ) ) {
		$payment->date = $payment_data['post_date'];
	}
	// Clear the user's purchased cache
	delete_transient( 'rpress_user_' . $payment_data['user_info']['id'] . '_purchases' );
	$payment->total = isset($payment_data['price']) ? $payment_data['price'] : '';
	$payment->save();
	if ( rpress_get_option( 'show_agree_to_terms', false ) && ! empty( $_POST['rpress_agree_to_terms'] ) ) {
		$payment_data['agree_to_terms_time'] = current_time( 'timestamp' );
	}
	if ( rpress_get_option( 'show_agree_to_privacy_policy', false ) && ! empty( $_POST['rpress_agree_to_privacy_policy'] ) ) {
		$payment_data['agree_to_privacy_time'] = current_time( 'timestamp' );
	}
	do_action( 'rpress_insert_payment', $payment->ID, $payment_data );
	rpress_update_order_status( $payment->ID, 'pending' );
	if ( $resume_payment ) {
		// Rewrite saved: let gateways claim the payment again.
		rpress_release_payment_claim( $payment->ID, $resume_claim );
	}
	if ( ! empty( $payment->ID ) ) {
		return $payment->ID;
	}
	// Return false if no payment was inserted
	return false;
}

/**
 * Schedule automatic order acceptance for newly inserted orders.
 *
 * @since 3.2.8.6
 *
 * @param int   $payment_id   Payment ID.
 * @param array $payment_data Payment data.
 * @return void
 */
function rpress_maybe_schedule_order_auto_accept( $payment_id = 0, $payment_data = array() ) {
	$payment_id = absint( $payment_id );
	if ( empty( $payment_id ) ) {
		return;
	}

	if ( ! rpress_get_option( 'order_auto_accepted', false ) ) {
		return;
	}

	$payment_status = ! empty( $payment_data['status'] ) ? sanitize_key( $payment_data['status'] ) : rpress_get_payment_status( $payment_id );
	$gateway        = ! empty( $payment_data['gateway'] ) ? $payment_data['gateway'] : rpress_get_payment_gateway( $payment_id );
	$is_offline     = function_exists( 'rpress_is_offline_gateway' ) ? rpress_is_offline_gateway( $gateway ) : in_array( $gateway, array( 'manual', 'cash_on_delivery', 'cod' ), true );

	// Online/third-party payment gateways (Stripe, PayPal, Razorpay, etc.) must be completed/published before auto-accepting.
	if ( ! $is_offline && ! in_array( $payment_status, array( 'publish', 'complete' ), true ) ) {
		return;
	}

	$disallowed_statuses = array( 'failed', 'abandoned', 'refunded', 'revoked', 'trash' );
	if ( in_array( $payment_status, $disallowed_statuses, true ) ) {
		return;
	}

	$next_scheduled = wp_next_scheduled( 'rpress_order_auto_accept_scheduled', array( $payment_id ) );
	if ( false !== $next_scheduled ) {
		return;
	}

	$delay = (int) apply_filters( 'rpress_order_auto_accept_delay', 2, $payment_id, $payment_data );
	$delay = max( 0, $delay );

	wp_schedule_single_event( time() + $delay, 'rpress_order_auto_accept_scheduled', array( $payment_id ) );
}

/**
 * Trigger auto-accept scheduling when payment status is updated to publish (e.g. online payment confirmed).
 *
 * @since 3.4.8
 *
 * @param int    $payment_id Payment ID.
 * @param string $new_status New payment status.
 * @param string $old_status Old payment status.
 * @return void
 */
function rpress_maybe_schedule_order_auto_accept_on_status_change( $payment_id, $new_status, $old_status ) {
	if ( in_array( sanitize_key( $new_status ), array( 'publish', 'complete' ), true ) ) {
		rpress_maybe_schedule_order_auto_accept( $payment_id, array( 'status' => $new_status ) );
	}
}

/**
 * Auto-accept a pending order when the scheduled event fires.
 *
 * @since 3.2.8.6
 *
 * @param int $payment_id Payment ID.
 * @return void
 */
function rpress_run_order_auto_accept( $payment_id = 0 ) {
	// Runs from cron with an ID; ignore request arrays from the rpress_action dispatcher.
	if ( ! is_scalar( $payment_id ) ) {
		return;
	}
	$payment_id = absint( $payment_id );
	if ( empty( $payment_id ) ) {
		return;
	}

	if ( ! rpress_get_option( 'order_auto_accepted', false ) ) {
		return;
	}

	$current_status = rpress_get_order_status( $payment_id );
	if ( 'pending' !== sanitize_key( $current_status ) ) {
		return;
	}

	$payment = rpress_get_payment( $payment_id );
	if ( empty( $payment->ID ) ) {
		return;
	}

	$payment_status = sanitize_key( $payment->status );
	$is_offline     = function_exists( 'rpress_is_offline_gateway' ) ? rpress_is_offline_gateway( $payment->gateway ) : in_array( $payment->gateway, array( 'manual', 'cash_on_delivery', 'cod' ), true );

	// Online/third-party payment gateways (Stripe, PayPal, etc.) must be completed/published before auto-accepting.
	if ( ! $is_offline && ! in_array( $payment_status, array( 'publish', 'complete' ), true ) ) {
		return;
	}
	$disallowed_statuses = array( 'failed', 'abandoned', 'refunded', 'revoked', 'trash' );
	if ( in_array( $payment_status, $disallowed_statuses, true ) ) {
		return;
	}

	rpress_update_order_status( $payment_id, 'accepted' );
}
/**
 * Updates a payment status.
 *
 * @since  1.0
 * @param  int    $payment_id Payment ID
 * @param  string $new_status New Payment Status (default: publish)
 * @return bool               If the payment was successfully updated
 */
function rpress_update_payment_status( $payment_id = 0, $new_status = 'publish' ) {
	$updated = false;
	$payment = new RPRESS_Payment( $payment_id );
	if( $payment && $payment->ID > 0 ) {
		$payment->status = $new_status;
		$updated = $payment->save();
	}
	return $updated;
}
/**
 * Deletes a Purchase
 *
 * @since 1.0
 * @global $rpress_logs
 *
 * @uses RPRESS_Logging::delete_logs()
 *
 * @param int $payment_id Payment ID (default: 0)
 * @param bool $update_customer If we should update the customer stats (default:true)
 * @param bool $delete_fooditem_logs If we should remove all file fooditem logs associated with the payment (default:false)
 *
 * @return void
 */
function rpress_delete_purchase( $payment_id = 0, $update_customer = true, $delete_fooditem_logs = false ) {
	global $rpress_logs;
	$payment   = new RPRESS_Payment( $payment_id );
	// Update sale counts and earnings for all purchased products
	rpress_undo_purchase( false, $payment_id );
	$amount      = rpress_get_payment_amount( $payment_id );
	$status      = $payment->post_status;
	$customer_id = rpress_get_payment_customer_id( $payment_id );
	$customer = new RPRESS_Customer( $customer_id );
	if( $status == 'revoked' || $status == 'publish' ) {
		// Only decrease earnings if they haven't already been decreased (or were never increased for this payment)
		rpress_decrease_total_earnings( $amount );
		// Clear the This Month earnings (this_monththis_month is NOT a typo)
		delete_transient( md5( 'rpress_earnings_this_monththis_month' ) );
		if( $customer->id && $update_customer ) {
			// Decrement the stats for the customer
			$customer->decrease_purchase_count();
			$customer->decrease_value( $amount );
		}
	}
	do_action( 'rpress_payment_delete', $payment_id );
	if( $customer->id && $update_customer ) {
		// Remove the payment ID from the customer
		$customer->remove_payment( $payment_id );
	}
	// Explicitly delete order status and related metadata before post deletion.
	delete_post_meta( $payment_id, '_order_status' );
	delete_post_meta( $payment_id, '_rpress_order_status_updated_at' );
	delete_post_meta( $payment_id, '_pre_trash_status' );

	// Remove the payment
	wp_delete_post( $payment_id, true );
	// Remove related sale log entries
	$rpress_logs->delete_logs(
		null,
		'sale',
		array(
			array(
				'key'   => '_rpress_log_payment_id',
				'value' => $payment_id
			)
		)
	);
	if ( $delete_fooditem_logs ) {
		$rpress_logs->delete_logs(
			null,
			'file_fooditem',
			array(
				array(
					'key'   => '_rpress_log_payment_id',
					'value' => $payment_id
				)
			)
		);
	}
	do_action( 'rpress_payment_deleted', $payment_id );
}
/**
 * Undos a purchase, including the decrease of sale and earning stats. Used for
 * when refunding or deleting a purchase
 *
 * @since 1.0.0.1
 * @param int $fooditem_id (Post) ID
 * @param int $payment_id Payment ID
 * @return void
 */
function rpress_undo_purchase( $fooditem_id = false, $payment_id = null ) {
	/**
	 * In 2.5.7, a bug was found that $fooditem_id was an incorrect usage. Passing it in
	 * now does nothing, but we're holding it in place for legacy support of the argument order.
	 */
	if ( ! empty( $fooditem_id ) ) {
		$fooditem_id = false;
		_rpress_deprected_argument( 'fooditem_id', 'rpress_undo_purchase', '2.5.7' );
	}
	$payment = new RPRESS_Payment( $payment_id );
	$cart_details = $payment->cart_details;
	$user_info    = $payment->user_info;
	if ( is_array( $cart_details ) ) {
		foreach ( $cart_details as $item ) {
			// get the item's price
			$amount = isset( $item['price'] ) ? $item['price'] : false;
			// Decrease earnings/sales and fire action once per quantity number
			for( $i = 0; $i < $item['quantity']; $i++ ) {
				// variable priced fooditems
				if ( false === $amount && rpress_has_variable_prices( $item['id'] ) ) {
					$price_id = isset( $item['item_number']['options']['price_id'] ) ? $item['item_number']['options']['price_id'] : null;
					$amount   = ! isset( $item['price'] ) && 0 !== $item['price'] ? rpress_get_price_option_amount( $item['id'], $price_id ) : $item['price'];
				}
				if ( ! $amount ) {
					// This function is only used on payments with near 1.0 cart data structure
					$amount = rpress_get_fooditem_final_price( $item['id'], $user_info, $amount );
				}
			}
			if ( ! empty( $item['fees'] ) ) {
				foreach ( $item['fees'] as $fee ) {
					// Only let negative fees affect the earnings
					if ( $fee['amount'] > 0 ) {
						continue;
					}
					$amount += $fee['amount'];
				}
			}
			$maybe_decrease_earnings = apply_filters( 'rpress_decrease_earnings_on_undo', true, $payment, $item['id'] );
			if ( true === $maybe_decrease_earnings ) {
				// decrease earnings
				rpress_decrease_earnings( $item['id'], $amount );
			}
			$maybe_decrease_sales = apply_filters( 'rpress_decrease_sales_on_undo', true, $payment, $item['id'] );
			if ( true === $maybe_decrease_sales ) {
				// decrease purchase count
				rpress_decrease_purchase_count( $item['id'], $item['quantity'] );
			}
		}
	}
}
/**
 * Parse an admin payment date filter into a normalized Y-m-d date.
 *
 * The Orders screen displays dates using the site's WordPress date format,
 * but older RestroPress filters used m/d/Y. Keep both working so old links
 * and merchant-specific date formats are supported.
 *
 * @since 3.3
 *
 * @param string $date Date string from an admin filter.
 * @return string Normalized Y-m-d date, or empty string when invalid.
 */
function rpress_parse_payment_filter_date( $date ) {
	$date = trim( wp_strip_all_tags( (string) $date ) );
	if ( '' === $date ) {
		return '';
	}

	$formats = array_unique(
		array_filter(
			array(
				get_option( 'date_format' ),
				'm/d/Y',
				'n/j/Y',
				'Y-m-d',
				'd/m/Y',
				'j/n/Y',
				'd-m-Y',
				'j-n-Y',
			)
		)
	);

	foreach ( $formats as $format ) {
		$parsed = DateTime::createFromFormat( '!' . $format, $date, wp_timezone() );
		if ( $parsed instanceof DateTime ) {
			$errors = DateTime::getLastErrors();
			if ( empty( $errors['warning_count'] ) && empty( $errors['error_count'] ) ) {
				return $parsed->format( 'Y-m-d' );
			}
		}
	}

	$timestamp = strtotime( $date );
	if ( false !== $timestamp ) {
		return date_i18n( 'Y-m-d', $timestamp );
	}

	return '';
}

/**
 * Count Payments
 *
 * Returns the total number of payments recorded.
 *
 * @since 1.0
 * @param array $args List of arguments to base the payments count on
 * @return array $count Number of payments sorted by payment status
 */
function rpress_count_payments( $args = array() ) {
	global $wpdb;
	$defaults = array(
		'user'       => null,
		'customer'   => null,
		's'          => null,
		'start-date' => null,
		'end-date'   => null,
		'fooditem'   => null,
		'gateway'    => null,
		'service-type' => null,
		'service_type' => null,
		'service-date' => null,
		'service_date' => null,
		'order_status' => null,
		'status'       => null,
	);
	$args = wp_parse_args( $args, $defaults );
	$select = "SELECT p.post_status,count( * ) AS num_posts";
	$join = '';
	$where = "WHERE p.post_type = 'rpress_payment'";
	// Count payments for a specific user
	if( ! empty( $args['user'] ) ) {
		if( is_email( $args['user'] ) )
			$field = 'email';
		elseif( is_numeric( $args['user'] ) )
			$field = 'id';
		else
			$field = '';
		$join = "LEFT JOIN $wpdb->postmeta m ON (p.ID = m.post_id)";
		if ( ! empty( $field ) ) {
			$where .= $wpdb->prepare( "
				AND m.meta_key = %s
				AND m.meta_value = %s", '_rpress_payment_user_' . $field, $args['user'] );
		}
	} elseif ( ! empty( $args['customer'] ) ) {
		$join = "LEFT JOIN $wpdb->postmeta m ON (p.ID = m.post_id)";
		$where .= $wpdb->prepare( "
			AND m.meta_key = '_rpress_payment_customer_id'
			AND m.meta_value = %s", $args['customer'] );
	// Count payments for a search
	} elseif( ! empty( $args['s'] ) ) {
		if ( is_email( $args['s'] ) || strlen( $args['s'] ) == 32 ) {
			if( is_email( $args['s'] ) )
				$field = '_rpress_payment_user_email';
			else
				$field = '_rpress_payment_purchase_key';
			$join = "LEFT JOIN $wpdb->postmeta m ON (p.ID = m.post_id)";
			$where .= $wpdb->prepare( "
				AND m.meta_key = %s
				AND m.meta_value = %s",
				$field,
				$args['s']
			);
		} elseif ( '#' == substr( $args['s'], 0, 1 ) ) {
			$search = str_replace( '#:', '', $args['s'] );
			$search = str_replace( '#', '', $search );
			$select = "SELECT p2.post_status,count( * ) AS num_posts ";
			$join   = "LEFT JOIN $wpdb->postmeta m ON m.meta_key = '_rpress_log_payment_id' AND m.post_id = p.ID ";
			$join  .= "INNER JOIN $wpdb->posts p2 ON m.meta_value = p2.ID ";
			$where  = "WHERE p.post_type = 'rpress_log' ";
			$where .= $wpdb->prepare( "AND p.post_parent = %d ", $search );
		} elseif ( is_numeric( $args['s'] ) ) {
			$join = "LEFT JOIN $wpdb->postmeta m ON (p.ID = m.post_id)";
			$where .= $wpdb->prepare( "
				AND m.meta_key = '_rpress_payment_user_id'
				AND m.meta_value = %d",
				$args['s']
			);
		} elseif ( 0 === strpos( $args['s'], 'discount:' ) ) {
			$search = str_replace( 'discount:', '', $args['s'] );
			$search = 'discount.*' . $search;
			$join   = "LEFT JOIN $wpdb->postmeta m ON (p.ID = m.post_id)";
			$where .= $wpdb->prepare( "
				AND m.meta_key = '_rpress_payment_meta'
				AND m.meta_value REGEXP %s",
				$search
			);
		} else {
			$search = $wpdb->esc_like( $args['s'] );
			$search = '%' . $search . '%';
			$where .= $wpdb->prepare( "AND ((p.post_title LIKE %s) OR (p.post_content LIKE %s))", $search, $search );
		}
	}
	if ( ! empty( $args['fooditem'] ) && is_numeric( $args['fooditem'] ) ) {
		$where .= $wpdb->prepare( " AND p.post_parent = %d", $args['fooditem'] );
	}
	// Limit payments count by gateway
	if ( ! empty( $args['gateway'] ) ) {
		$join .= " LEFT JOIN $wpdb->postmeta g ON (p.ID = g.post_id)";
		$where .= $wpdb->prepare( "
			AND g.meta_key = '_rpress_payment_gateway'
			AND g.meta_value = %s",
			$args['gateway']
		);
	}

	$service_type = ! empty( $args['service-type'] ) ? $args['service-type'] : $args['service_type'];
	if ( ! empty( $service_type ) ) {
		$join .= " LEFT JOIN $wpdb->postmeta st ON (p.ID = st.post_id)";
		$where .= $wpdb->prepare(
			" AND st.meta_key = %s AND st.meta_value = %s",
			'_rpress_delivery_type',
			$service_type
		);
	}

	$order_status = isset( $args['order_status'] ) ? sanitize_text_field( $args['order_status'] ) : '';
	if ( ! empty( $order_status ) && 'all' !== $order_status ) {
		$join .= " LEFT JOIN $wpdb->postmeta os ON (p.ID = os.post_id)";
		$where .= $wpdb->prepare(
			" AND os.meta_key = %s AND os.meta_value = %s",
			'_order_status',
			$order_status
		);
	}

	$service_date = ! empty( $args['service-date'] ) ? $args['service-date'] : $args['service_date'];
	if ( ! empty( $service_date ) ) {
		// Use main's timezone-correct conversion, keep 3.3's empty-date guard.
		$service_timestamp = rpress_get_wp_timestamp( $service_date );
		$service_date      = false !== $service_timestamp ? wp_date( 'Y-m-d', $service_timestamp, rpress_get_wp_timezone() ) : sanitize_text_field( $service_date );
		if ( '' !== $service_date ) {
			$join             .= " LEFT JOIN $wpdb->postmeta sd ON (p.ID = sd.post_id)";
			$where            .= $wpdb->prepare(
				" AND sd.meta_key = %s AND sd.meta_value = %s",
				'_rpress_delivery_date',
				$service_date
			);
		}
	}
	
	// Limit payments count by date
	if ( ! empty( $args['start-date'] ) ) {
		$date = rpress_parse_payment_filter_date( $args['start-date'] );
		if ( '' !== $date ) {
			$where .= $wpdb->prepare( " AND p.post_date >= '%s'", $date );
		}
		// Fixes an issue with the payments list table counts when no end date is specified (partly with stats class)
		if ( empty( $args['end-date'] ) ) {
			$args['end-date'] = $args['start-date'];
		}
	}
	if ( ! empty ( $args['end-date'] ) ) {
		$date = rpress_parse_payment_filter_date( $args['end-date'] );
		if ( '' !== $date ) {
			$date = gmdate( 'Y-m-d', strtotime( '+1 day', strtotime( $date ) ) );
			$where .= $wpdb->prepare( " AND p.post_date < '%s'", $date );
		}
	}

	if ( ! empty( $args['status'] ) ) {
		$statuses = $args['status'];
		if ( ! is_array( $statuses ) ) {
			$statuses = array( $statuses );
		}

		$sanitized_statuses = array();
		foreach ( $statuses as $status ) {
			$status = sanitize_key( $status );
			$status = ( 'paid' === $status ) ? 'publish' : $status;

			if ( '' === $status || 'all' === $status || 'any' === $status ) {
				continue;
			}

			$sanitized_statuses[] = $status;
		}

		$statuses = array_values( array_unique( $sanitized_statuses ) );

		if ( ! empty( $statuses ) ) {
			if ( 1 === count( $statuses ) ) {
				$where .= $wpdb->prepare( " AND p.post_status = %s", $statuses[0] );
			} else {
				$status_placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
				$status_query        = array_merge( array( " AND p.post_status IN ($status_placeholders)" ), $statuses );
				$where              .= call_user_func_array( array( $wpdb, 'prepare' ), $status_query );
			}
		}
	}
	$where = apply_filters( 'rpress_count_payments_where', $where );
	$join  = apply_filters( 'rpress_count_payments_join', $join );
	$query = "$select
		FROM $wpdb->posts p
		$join
		$where
		GROUP BY p.post_status
	";
	$cache_key = md5( $query );
	$count = wp_cache_get( $cache_key, 'counts');
	if ( false !== $count ) {
		return $count;
	}
	// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- Query fragments are sanitized/prepared while being built above.
	$count = $wpdb->get_results( $query, ARRAY_A );
	$stats    = array();
	$statuses = get_post_stati();
	if( isset( $statuses['private'] ) && empty( $args['s'] ) ) {
		unset( $statuses['private'] );
	}
	foreach ( $statuses as $state ) {
		$stats[$state] = 0;
	}
	foreach ( (array) $count as $row ) {
		if( 'private' == $row['post_status'] && empty( $args['s'] ) ) {
			continue;
		}
		$stats[$row['post_status']] = $row['num_posts'];
	}
	$stats = (object) $stats;
	wp_cache_set( $cache_key, $stats, 'counts' );
	return $stats;
}

/**
 * Clear payment count and KPI caches when an order is created, updated, trashed, or deleted.
 *
 * @since 3.3.1
 * @param int $payment_id Optional Payment ID.
 * @return void
 */
function rpress_clear_payment_counts_cache( $payment_id = 0 ) {
	if ( function_exists( 'wp_cache_flush_group' ) ) {
		wp_cache_flush_group( 'counts' );
		wp_cache_flush_group( 'rpress' );
		wp_cache_flush_group( 'payments' );
	}
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}
	delete_transient( 'rpress_earnings_total' );
	delete_transient( md5( 'rpress_earnings_this_monththis_month' ) );
}
add_action( 'rpress_insert_payment', 'rpress_clear_payment_counts_cache', 10, 1 );
add_action( 'rpress_update_order_status', 'rpress_clear_payment_counts_cache', 10, 1 );
add_action( 'rpress_payment_delete', 'rpress_clear_payment_counts_cache', 10, 1 );
add_action( 'rpress_payment_deleted', 'rpress_clear_payment_counts_cache', 10, 1 );
add_action( 'rpress_post_refund_order', 'rpress_clear_payment_counts_cache', 10, 1 );
add_action( 'trashed_post', function( $post_id ) {
	if ( 'rpress_payment' === get_post_type( $post_id ) ) {
		rpress_clear_payment_counts_cache( $post_id );
	}
} );
add_action( 'untrashed_post', function( $post_id ) {
	if ( 'rpress_payment' === get_post_type( $post_id ) ) {
		rpress_clear_payment_counts_cache( $post_id );
	}
} );
add_action( 'before_delete_post', function( $post_id ) {
	if ( 'rpress_payment' === get_post_type( $post_id ) ) {
		rpress_clear_payment_counts_cache( $post_id );
	}
} );
add_action( 'transition_post_status', function( $new_status, $old_status, $post ) {
	if ( $post && 'rpress_payment' === $post->post_type && $new_status !== $old_status ) {
		rpress_clear_payment_counts_cache( $post->ID );
	}
}, 10, 3 );

/**
 * Check For Existing Payment
 *
 * @since 1.0
 * @param int $payment_id Payment ID
 * @return bool true if payment exists, false otherwise
 */
function rpress_check_for_existing_payment( $payment_id ) {
	$exists  = false;
	$payment = new RPRESS_Payment( $payment_id );
	if ( $payment_id === $payment->ID && 'publish' === $payment->status ) {
		$exists = true;
	}
	return $exists;
}
/**
 * Get Payment Status
 *
 * @since 1.0
 *
 * @param mixed  WP_Post|RPRESS_Payment|Payment ID $payment Payment post object, RPRESS_Payment object, or payment/post ID
 * @param bool   $return_label Whether to return the payment status or not
 *
 * @return bool|mixed if payment status exists, false otherwise
 */
function rpress_get_payment_status( $payment, $return_label = false ) {
	if( is_numeric( $payment ) ) {
		$payment = new RPRESS_Payment( $payment );
		if( ! $payment->ID > 0 ) {
			return false;
		}
	}
	if ( ! is_object( $payment ) || ! isset( $payment->post_status ) ) {
		return false;
	}
	if ( true === $return_label ) {
		return rpress_get_payment_status_label( $payment->post_status );
	} else {
		$statuses = rpress_get_payment_statuses();
		// Account that our 'publish' status is labeled 'Paid'
		$post_status = 'publish' == $payment->status ? 'Paid' : $payment->post_status;
		// Make sure we're matching cases, since they matter
		return array_search( strtolower( $payment->post_status ), array_map( 'strtolower', $statuses ) );
	}
	return ! empty( $status ) ? $status : false;
}
/**
 * Given a payment status string, return the label for that string.
 *
 * @since 2.9.2
 * @param string $status
 *
 * @return bool|mixed
 */
function rpress_get_payment_status_label( $status = '' ) {
	$statuses = rpress_get_payment_statuses();
	if ( ! is_array( $statuses ) || empty( $statuses ) ) {
		return false;
	}
	if ( array_key_exists( $status, $statuses ) ) {
		return $statuses[ $status ];
	}
	return false;
}
/**
 * Retrieves all available statuses for payments.
 *
 * @since 1.0.0.1
 * @return array $payment_status All the available payment statuses
 */
function rpress_get_payment_statuses() {
	$payment_statuses = array(
		'pending' 		=> __( 'Pending', 'restropress' ),
		'publish' 		=> __( 'Paid', 'restropress' ),
		'refunded' 		=> __( 'Refunded', 'restropress' ),
		'failed' 		=> __( 'Failed', 'restropress' ),
    	'processing'	=> __( 'Processing', 'restropress' ),
		'abandoned'		=> __( 'Abandoned', 'restropress' ),
	);
	return apply_filters( 'rpress_payment_statuses', $payment_statuses );
}
/**
 * Retrieves all available payments status colors.
 *
 * @since 1.0.0.1
 * @return array $payment_status_colors Status Colors
 */
function rpress_get_payment_status_colors() {
	$payment_status_colors = array(
		'pending' 			=> '#fcbdbd',
		'pending_text' 		=> '#333333',
		'publish' 			=> '#e0f0d7',
		'publish_text' 		=> '#3a773a',
		'refunded' 			=> '#e5e5e5',
		'refunded_text' 	=> '#777777',
		'failed' 			=> '#e76450',
		'failed_text' 		=> '#ffffff',
    	'processing'		=> '#f7ae18',
    	'processing_text'	=> '#ffffff',
	);
	return apply_filters( 'rpress_payment_status_colors', $payment_status_colors );
}
/**
 * Given a order status string, return the label for that string.
 *
 * @since 2.7
 * @param string $status
 *
 * @return bool|mixed
 */
function rpress_get_order_status_label( $status = '' ) {
	$statuses = rpress_get_order_statuses();
	if ( ! is_array( $statuses ) || empty( $statuses ) ) {
		return false;
	}
	// Legacy alias: the orphaned out_for_delivery collapses onto transit.
	if ( 'out_for_delivery' === $status ) {
		$status = 'transit';
	}
	if ( array_key_exists( $status, $statuses ) ) {
		return $statuses[ $status ];
	}
	return false;
}

/**
 * Canonical order-status model — the single source of truth for status
 * sequencing, the customer-facing phase and which service types use a status.
 *
 * Every consumer (admin dropdown, flow buttons, the customer tracker) derives
 * from this so the maps stop drifting apart. Phases feed the tracking page;
 * `services` scopes the admin dropdown; `order` is the canonical sequence.
 *
 * @since 3.4
 * @return array status_key => array( phase, services, order )
 */
function rpress_order_status_model() {
	$model = array(
		'pending'    => array( 'phase' => 'pending',   'services' => array( 'delivery', 'pickup' ), 'order' => 0 ),
		'accepted'   => array( 'phase' => 'accepted',  'services' => array( 'delivery', 'pickup' ), 'order' => 1 ),
		'processing' => array( 'phase' => 'preparing', 'services' => array( 'delivery', 'pickup' ), 'order' => 2 ),
		'ready'      => array( 'phase' => 'ready',      'services' => array( 'delivery', 'pickup' ), 'order' => 3 ),
		'transit'    => array( 'phase' => 'transit',   'services' => array( 'delivery' ),            'order' => 4 ),
		'completed'  => array( 'phase' => 'delivered', 'services' => array( 'delivery', 'pickup' ), 'order' => 5 ),
		'cancelled'  => array( 'phase' => 'cancelled', 'services' => array( 'delivery', 'pickup' ), 'order' => 99 ),
	);
	// Back-compat: the orphaned out_for_delivery and dead payment states fold in.
	$model['out_for_delivery'] = $model['transit'];
	$model['failed']           = $model['cancelled'];
	$model['refunded']         = $model['cancelled'];

	return apply_filters( 'rpress_order_status_model', $model );
}

/**
 * The customer-facing tracker steps for a service type (ordered).
 *
 * Delivery gets a distinct "Ready" step so "Mark ready" moves the customer's
 * tracker; pickup ends at "Picked up".
 *
 * @since 3.4
 * @param string $service_type 'delivery' | 'pickup'.
 * @return array List of array( status, label ).
 */
function rpress_order_tracker_steps( $service_type = 'delivery' ) {
	if ( 'pickup' === $service_type ) {
		$steps = array(
			array( 'status' => 'pending',    'label' => __( 'Placed', 'restropress' ) ),
			array( 'status' => 'accepted',   'label' => __( 'Confirmed', 'restropress' ) ),
			array( 'status' => 'processing', 'label' => __( 'Preparing', 'restropress' ) ),
			array( 'status' => 'ready',      'label' => __( 'Ready', 'restropress' ) ),
			array( 'status' => 'completed',  'label' => __( 'Picked up', 'restropress' ) ),
		);
	} else {
		$steps = array(
			array( 'status' => 'pending',    'label' => __( 'Placed', 'restropress' ) ),
			array( 'status' => 'accepted',   'label' => __( 'Confirmed', 'restropress' ) ),
			array( 'status' => 'processing', 'label' => __( 'Preparing', 'restropress' ) ),
			array( 'status' => 'ready',      'label' => __( 'Ready', 'restropress' ) ),
			array( 'status' => 'transit',    'label' => __( 'Out for delivery', 'restropress' ) ),
			array( 'status' => 'completed',  'label' => __( 'Delivered', 'restropress' ) ),
		);
	}

	return apply_filters( 'rpress_order_tracker_steps', $steps, $service_type );
}

/**
 * The tracker step index a status maps to for a given service type.
 *
 * Statuses that aren't themselves a step (a delivery-only status on a pickup
 * order, or the out_for_delivery alias) resolve to the furthest step whose
 * canonical order does not exceed the status's order.
 *
 * @since 3.4
 * @return int
 */
function rpress_order_status_step_index( $status, $service_type = 'delivery' ) {
	$steps  = rpress_order_tracker_steps( $service_type );
	$model  = rpress_order_status_model();
	$target = isset( $model[ $status ]['order'] ) ? $model[ $status ]['order'] : 0;
	$idx    = 0;
	foreach ( $steps as $i => $step ) {
		$s_order = isset( $model[ $step['status'] ]['order'] ) ? $model[ $step['status'] ]['order'] : $i;
		if ( $s_order <= $target ) {
			$idx = $i;
		}
	}
	return $idx;
}

/**
 * The status an order moves to on its next fulfilment step.
 *
 * Walks the service's tracker steps, so delivery goes ready -> transit ->
 * completed and pickup / dine-in go ready -> completed. Never returns
 * cancelled: that is not a forward step. Returns '' when there is no next step
 * (completed, cancelled or an unknown status).
 *
 * @since 3.5.1
 * @param string $status       Current order status.
 * @param string $service_type 'delivery', 'pickup', 'dinein' and so on.
 * @return string Next status key, or ''.
 */
function rpress_get_next_order_status( $status, $service_type = 'delivery' ) {
	$status = (string) $status;
	if ( 'out_for_delivery' === $status ) {
		$status = 'transit';
	}
	if ( in_array( $status, array( 'completed', 'cancelled', 'failed', 'refunded', '' ), true ) ) {
		return '';
	}
	$model = rpress_order_status_model();
	if ( ! isset( $model[ $status ] ) ) {
		return '';
	}

	// Only delivery has the transit step; every other service ends like pickup.
	$flow  = 'delivery' === strtolower( (string) $service_type ) ? 'delivery' : 'pickup';
	$steps = array_values( wp_list_pluck( rpress_order_tracker_steps( $flow ), 'status' ) );
	$index = array_search( $status, $steps, true );
	if ( false === $index ) {
		$index = rpress_order_status_step_index( $status, $flow );
	}
	$next = isset( $steps[ $index + 1 ] ) ? $steps[ $index + 1 ] : '';
	if ( 'cancelled' === $next ) {
		$next = '';
	}

	return apply_filters( 'rpress_next_order_status', $next, $status, $service_type );
}

/**
 * The order statuses valid to set for a given service type — used to scope the
 * admin status dropdown so delivery-only statuses aren't offered on pickup
 * orders (and vice-versa).
 *
 * @since 3.4
 * @param string $service_type 'delivery' | 'pickup' | '' (all).
 * @return array status_key => label
 */
function rpress_get_order_statuses_for_service( $service_type = '' ) {
	$all = rpress_get_order_statuses();
	if ( empty( $service_type ) ) {
		return $all;
	}
	$model = rpress_order_status_model();
	$out   = array();
	foreach ( $all as $key => $label ) {
		$services = isset( $model[ $key ]['services'] ) ? $model[ $key ]['services'] : array( 'delivery', 'pickup' );
		if ( in_array( $service_type, $services, true ) ) {
			$out[ $key ] = $label;
		}
	}
	return $out;
}
/**
  * Retrieves all available statuses for Orders.
  *
  * @since 2.2
  * @return array $order_status All the available order statuses
  */
  function rpress_get_order_statuses() {
    $order_statuses = array(
      'pending'     => __( 'Pending', 'restropress' ),
      'accepted'    => __( 'Accepted', 'restropress' ),
      'processing'  => __( 'Processing', 'restropress' ),
      'ready' 		=> __( 'Ready', 'restropress' ),
      'transit' 	=> __( 'Out for delivery', 'restropress' ),
      'cancelled'   => __( 'Cancelled', 'restropress' ),
      'completed'   => __( 'Completed', 'restropress' ),
    );
    return apply_filters( 'rpress_order_statuses', $order_statuses );
  }
  /**
  * Retrieves all available colors for Order Statuses
  *
  * @since 2.2
  * @return array $order_status_colors Colors for available statuses
  */
  function rpress_get_order_status_colors() {
    $order_status_colors = array(
      'pending'     	=> '#fcbdbd',
      'pending_text' 	=> '#333333',
      'accepted'    	=> '#ffcd85',
      'accepted_text' 	=> '#92531b',
      'processing'  	=> '#f7ae18',
      'processing_text' => '#ffffff',
      'ready' 			=> '#75A84C',
      'ready_text' 		=> '#ffffff',
      'transit' 		=> '#f5a623',
      'transit_text' 	=> '#ffffff',
      'out_for_delivery' => '#f5a623',
      'out_for_delivery_text' => '#ffffff',
      'cancelled'   	=> '#eba3a3',
      'cancelled_text' 	=> '#761919',
      'completed' 		=> '#e0f0d7',
      'completed_text'	=> '#3a773a',
    );
    return apply_filters( 'rpress_order_status_colors', $order_status_colors );
  }
/**
 * Retrieves keys for all available statuses for payments
 *
 * @since 1.0
 * @return array $payment_status All the available payment statuses
 */
function rpress_get_payment_status_keys() {
	$statuses = array_keys( rpress_get_payment_statuses() );
	asort( $statuses );
	return array_values( $statuses );
}
/**
 * Checks whether a payment has been marked as complete.
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID to check against
 * @return bool true if complete, false otherwise
 */
function rpress_is_payment_complete( $payment_id = 0 ) {
	$payment = new RPRESS_Payment( $payment_id );
	$ret = false;
	if( $payment->ID > 0 ) {
		if ( (int) $payment_id === (int) $payment->ID && 'publish' == $payment->status ) {
			$ret = true;
		}
	}
	return apply_filters( 'rpress_is_payment_complete', $ret, $payment_id, $payment->post_status );
}
/**
 * Get Total Sales
 *
 * @since  1.0.0
 * @return int $count Total sales
 */
function rpress_get_total_sales() {
	$payments = rpress_count_payments();
	return $payments->revoked + $payments->publish;
}
/**
 * Get Total Earnings
 *
 * @since 1.0.0
 * @return float $total Total earnings
 */
function rpress_get_total_earnings() {
	$total = get_option( 'rpress_earnings_total', false );
	// If no total stored in DB, use old method of calculating total earnings
	if( false === $total ) {
		global $wpdb;
		$total = get_transient( 'rpress_earnings_total' );
		if( false === $total ) {
			$total = (float) 0;
			$args = apply_filters( 'rpress_get_total_earnings_args', array(
				'offset' => 0,
				'number' => -1,
				'status' => array( 'publish', 'revoked' ),
				'fields' => 'ids'
			) );
			$payments = rpress_get_payments( $args );
			if ( $payments ) {
				/*
				 * If performing a purchase, we need to skip the very last payment in the database, since it calls
				 * rpress_increase_total_earnings() on completion, which results in duplicated earnings for the very
				 * first purchase
				 */
				if( did_action( 'rpress_update_payment_status' ) ) {
					array_pop( $payments );
				}
				if( ! empty( $payments ) ) {
					$payments     = array_filter( array_map( 'absint', (array) $payments ) );
					$placeholders = implode( ',', array_fill( 0, count( $payments ), '%d' ) );
					$total       += (float) $wpdb->get_var(
						$wpdb->prepare(
							"SELECT SUM(meta_value) FROM {$wpdb->postmeta} WHERE meta_key = '_rpress_payment_total' AND post_id IN($placeholders)",
							$payments
						)
					);
				}
			}
			// Cache results for 1 day. This cache is cleared automatically when a payment is made
			set_transient( 'rpress_earnings_total', $total, 86400 );
			// Store the total for the first time
			update_option( 'rpress_earnings_total', $total );
		}
	}
	if( $total < 0 ) {
		$total = 0; // Don't ever show negative earnings
	}
	return apply_filters( 'rpress_total_earnings', round( $total, rpress_currency_decimal_filter() ) );
}
/**
 * Increase the Total Earnings
 *
 * @since 1.0
 * @param $amount int The amount you would like to increase the total earnings by.
 * @return float $total Total earnings
 */
function rpress_increase_total_earnings( $amount = 0 ) {
	$total = floatval( rpress_get_total_earnings() );
	$total += floatval( $amount );
	update_option( 'rpress_earnings_total', $total );
	return $total;
}
/**
 * Decrease the Total Earnings
 *
 * @since 1.0
 * @param $amount int The amount you would like to decrease the total earnings by.
 * @return float $total Total earnings
 */
function rpress_decrease_total_earnings( $amount = 0 ) {
	$total = rpress_get_total_earnings();
	$total -= $amount;
	if( $total < 0 ) {
		$total = 0;
	}
	update_option( 'rpress_earnings_total', $total );
	return $total;
}
/**
 * Get Payment Meta for a specific Payment
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @param string $meta_key The meta key to pull
 * @param bool $single Pull single meta entry or as an object
 * @return mixed $meta Payment Meta
 */
function rpress_get_payment_meta( $payment_id = 0, $meta_key = '_rpress_payment_meta', $single = true ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->get_meta( $meta_key, $single );
}
/**
 * Update the meta for a payment
 * @param  integer $payment_id Payment ID
 * @param  string  $meta_key   Meta key to update
 * @param  string  $meta_value Value to update to
 * @param  string  $prev_value Previous value
 * @return mixed               Meta ID if successful, false if unsuccessful
 */
function rpress_update_payment_meta( $payment_id = 0, $meta_key = '', $meta_value = '', $prev_value = '' ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->update_meta( $meta_key, $meta_value, $prev_value );
}
/**
 * Get the user_info Key from Payment Meta
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @return array $user_info User Info Meta Values
 */
function rpress_get_payment_meta_user_info( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->user_info;
}
/**
 * Get the fooditems Key from Payment Meta
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @return array $fooditems RestroPress Meta Values
 */
function rpress_get_payment_meta_fooditems( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->fooditems;
}
/**
 * Get the cart_details Key from Payment Meta
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @param bool $include_bundle_files Whether to retrieve product IDs associated with a bundled product and return them in the array
 * @return array $cart_details Cart Details Meta Values
 */
function rpress_get_payment_meta_cart_details( $payment_id, $include_bundle_files = false ) {
	$payment      = new RPRESS_Payment( $payment_id );
	$cart_details = $payment->cart_details;
	$payment_currency = $payment->currency;
	if ( ! empty( $cart_details ) && is_array( $cart_details ) ) {
		foreach ( $cart_details as $key => $cart_item ) {
			$cart_details[ $key ]['currency'] = $payment_currency;
			// Ensure subtotal is set, for pre-1.9 orders
			if ( ! isset( $cart_item['subtotal'] ) ) {
				$cart_details[ $key ]['subtotal'] = $cart_item['price'];
			}
			if ( $include_bundle_files ) {
				if( 'bundle' != rpress_get_fooditem_type( $cart_item['id'] ) )
					continue;
				$price_id = rpress_get_cart_item_price_id( $cart_item );
				$products = rpress_get_bundled_products( $cart_item['id'], $price_id );
				if ( empty( $products ) )
					continue;
				foreach ( $products as $product_id ) {
					$cart_details[]   = array(
						'id'          => $product_id,
						'name'        => get_the_title( $product_id ),
						'item_number' => array(
							'id'      => $product_id,
							'options' => array(),
						),
						'price'       => 0,
						'subtotal'    => 0,
						'quantity'    => 1,
						'tax'         => 0,
						'in_bundle'   => 1,
						'parent'      => array(
							'id'      => $cart_item['id'],
							'options' => isset( $cart_item['item_number']['options'] ) ? $cart_item['item_number']['options'] : array()
						)
					);
				}
			}
		}
	}
	return apply_filters( 'rpress_payment_meta_cart_details', $cart_details, $payment_id );
}
/**
 * Get the user email associated with a payment
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @return string $email User Email
 */
function rpress_get_payment_user_email( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->email;
}
/**
 * Is the payment provided associated with a user account
 *
 * @since  1.0.0
 * @param  int $payment_id The payment ID
 * @return bool            If the payment is associated with a user (false) or not (true)
 */
function rpress_is_guest_payment( $payment_id ) {
	$payment_user_id  = rpress_get_payment_user_id( $payment_id );
	$is_guest_payment = ! empty( $payment_user_id ) && $payment_user_id > 0 ? false : true;
	return (bool) apply_filters( 'rpress_is_guest_payment', $is_guest_payment, $payment_id );
}
/**
 * Get the user ID associated with a payment
 *
 * @since 1.0.1
 * @param int $payment_id Payment ID
 * @return string $user_id User ID
 */
function rpress_get_payment_user_id( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->user_id;
}
/**
 * Get the customer ID associated with a payment
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return string $customer_id Customer ID
 */
function rpress_get_payment_customer_id( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->customer_id;
}
/**
 * Get the status of the unlimited fooditems flag
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return bool $unlimited
 */
function rpress_payment_has_unlimited_fooditems( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->has_unlimited_fooditems;
}
/**
 * Get the IP address used to make a purchase
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return string $ip User IP
 */
function rpress_get_payment_user_ip( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->ip;
}
/**
 * Get the date a payment was completed
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return string $date The date the payment was completed
 */
function rpress_get_payment_completed_date( $payment_id = 0 ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->completed_date;
}
/**
 * Get the gateway associated with a payment
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @return string $gateway Gateway
 */
function rpress_get_payment_gateway( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->gateway;
}
/**
 * Get the currency code a payment was made in
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return string $currency The currency code
 */
function rpress_get_payment_currency_code( $payment_id = 0 ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->currency;
}
/**
 * Get the currency name a payment was made in
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return string $currency The currency name
 */
function rpress_get_payment_currency( $payment_id = 0 ) {
	$currency = rpress_get_payment_currency_code( $payment_id );
	return apply_filters( 'rpress_payment_currency', rpress_get_currency_name( $currency ), $payment_id );
}
/**
 * Get the purchase key for a purchase
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @return string $key Purchase key
 */
function rpress_get_payment_key( $payment_id = 0 ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->key;
}
/**
 * Get the payment order number
 *
 * This will return the payment ID if sequential order numbers are not enabled or the order number does not exist
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return string $number Payment order number
 */
function rpress_get_payment_number( $payment_id = 0 ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->number;
}
/**
 * Formats the payment number with the prefix and postfix
 *
 * @since 1.0
 * @param  int $number The payment number to format
 * @return string      The formatted payment number
 */
function rpress_format_payment_number( $number ) {
	
	if( ! rpress_get_option( 'enable_sequential' ) ) {
		return $number;
	}
	if ( ! is_numeric( $number ) ) {
		return $number;
	}
	$prefix  = rpress_get_option( 'sequential_prefix' );
	$number  = absint( $number );
	$postfix = rpress_get_option( 'sequential_postfix' );
	$formatted_number = $prefix . $number . $postfix;
	return apply_filters( 'rpress_format_payment_number', $formatted_number, $prefix, $number, $postfix );
}
/**
 * Gets the next available order number
 *
 * This is used when inserting a new payment
 *
 * @since  1.0.0
 * @return string $number The next available payment number
 */
function rpress_get_next_payment_number() {
	if( ! rpress_get_option( 'enable_sequential' ) ) {
		return false;
	}
	$number           = get_option( 'rpress_last_payment_number' );
	$start            = rpress_get_option( 'enable_sequential' );
   
	$increment_number = true;
	 if ( false !== $number ) {
		if ( empty( $number ) ) {
			$number = $start;
			$increment_number = false;
		}
	} else {
		// This case handles the first addition of the new option, as well as if it get's deleted for any reason
		$payments     = new RPRESS_Payments_Query( array( 'number' => 1, 'order' => 'DESC', 'orderby' => 'ID', 'output' => 'posts', 'fields' => 'ids' ) );
		$last_payment = $payments->get_payments();
		if ( ! empty( $last_payment ) ) {
			$number = rpress_get_payment_number( $last_payment[0] );
		}
		if( ! empty( $number ) && $number !== (int) $last_payment[0] ) {
			$number = rpress_remove_payment_prefix_postfix( $number );
		} else {
			$number = $start;
			$increment_number = false;
		}
	}
	
	$increment_number = apply_filters( 'rpress_increment_payment_number', $increment_number, $number );
	if ( $increment_number ) {
		$number++;
	}
	
	return apply_filters( 'rpress_get_next_payment_number', $number );
}
/**
 * Given a given a number, remove the pre/postfix
 *
 * @since 1.0
 * @param  string $number  The formatted Current Number to increment
 * @return string          The new Payment number without prefix and postfix
 */
function rpress_remove_payment_prefix_postfix( $number ) {
	$prefix  = rpress_get_option( 'sequential_prefix' );
	$postfix = rpress_get_option( 'sequential_postfix' );
	// Remove prefix
	$number = preg_replace( '/' . $prefix . '/', '', $number, 1 );
	// Remove the postfix
	$length      = strlen( $number );
	$postfix_pos = strrpos( $number, $postfix );
	if ( false !== $postfix_pos ) {
		$number      = substr_replace( $number, '', $postfix_pos, $length );
	}
	// Ensure it's a whole number
	$number = intval( $number );
	return apply_filters( 'rpress_remove_payment_prefix_postfix', $number, $prefix, $postfix );
}
/**
 * Get the fully formatted payment amount. The payment amount is retrieved using
 * rpress_get_payment_amount() and is then sent through rpress_currency_filter() and
 * rpress_format_amount() to format the amount correctly.
 *
 * @since  1.0.0
 * @param int $payment_id Payment ID
 * @return string $amount Fully formatted payment amount
 */
function rpress_payment_amount( $payment_id = 0 ) {
	$amount = rpress_get_payment_amount( $payment_id );
	return rpress_currency_filter( rpress_format_amount( $amount ), rpress_get_payment_currency_code( $payment_id ) );
}
/**
 * Get the amount associated with a payment
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @return float Payment amount
 */
function rpress_get_payment_amount( $payment_id ) {
	$payment = new RPRESS_Payment( $payment_id );
	return apply_filters( 'rpress_payment_amount', floatval( $payment->total ), $payment_id );
}
/**
 * Retrieves subtotal for payment (this is the amount before taxes) and then
 * returns a full formatted amount. This function essentially calls
 * rpress_get_payment_subtotal()
 *
 * @since 1.0.0
 *
 * @param int $payment_id Payment ID
 *
 * @see rpress_get_payment_subtotal()
 *
 * @return array Fully formatted payment subtotal
 */
function rpress_payment_subtotal( $payment_id = 0 ) {
	$subtotal = rpress_get_payment_subtotal( $payment_id );
	return rpress_currency_filter( rpress_format_amount( $subtotal ), rpress_get_payment_currency_code( $payment_id ) );
}
/**
 * Retrieves subtotal for payment (this is the amount before taxes) and then
 * returns a non formatted amount.
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @return float $subtotal Subtotal for payment (non formatted)
 */
function rpress_get_payment_subtotal( $payment_id = 0 ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->subtotal;
}
/**
 * Retrieves taxed amount for payment and then returns a full formatted amount
 * This function essentially calls rpress_get_payment_tax()
 *
 * @since 1.0.0
 * @see rpress_get_payment_tax()
 * @param int $payment_id Payment ID
 * @param bool $payment_meta Payment Meta provided? (default: false)
 * @return string $subtotal Fully formatted payment subtotal
 */
function rpress_payment_tax( $payment_id = 0, $payment_meta = false ) {
	$tax = rpress_get_payment_tax( $payment_id, $payment_meta );
	return rpress_currency_filter( rpress_format_amount( $tax ), rpress_get_payment_currency_code( $payment_id ) );
}
/**
 * Retrieves taxed amount for payment and then returns a non formatted amount
 *
 * @since 1.0.0
 * @param int $payment_id Payment ID
 * @param bool $payment_meta Get payment meta?
 * @return float $tax Tax for payment (non formatted)
 */
function rpress_get_payment_tax( $payment_id = 0, $payment_meta = false ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->tax;
}
/**
 * Retrieve the tax for a cart item by the cart key
 *
 * @since  1.0.0
 * @param  integer $payment_id The Payment ID
 * @param  int     $cart_key   The cart key
 * @return float               The item tax amount
 */
function rpress_get_payment_item_tax( $payment_id = 0, $cart_key = false ) {
	$payment = new RPRESS_Payment( $payment_id );
	$item_tax = 0;
	$cart_details = $payment->cart_details;
	if ( false !== $cart_key && ! empty( $cart_details ) && array_key_exists( $cart_key, $cart_details ) ) {
		$item_tax = ! empty( $cart_details[ $cart_key ]['tax'] ) ? $cart_details[ $cart_key ]['tax'] : 0;
	}
	return $item_tax;
}
/**
 * Retrieves arbitrary fees for the payment
 *
 * @since 1.0
 * @param int $payment_id Payment ID
 * @param string $type Fee type
 * @return mixed array if payment fees found, false otherwise
 */
function rpress_get_payment_fees( $payment_id = 0, $type = 'all' ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->get_fees( $type );
}
/**
 * Retrieves the transaction ID for the given payment
 *
 * @since  2.1
 * @param int $payment_id Payment ID
 * @return string The Transaction ID
 */
function rpress_get_payment_transaction_id( $payment_id = 0 ) {
	$payment = new RPRESS_Payment( $payment_id );
	return $payment->transaction_id;
}
/**
 * Sets a Transaction ID in post meta for the given Payment ID
 *
 * @since  2.1
 * @param int $payment_id Payment ID
 * @param string $transaction_id The transaction ID from the gateway
 * @return mixed Meta ID if successful, false if unsuccessful
 */
function rpress_set_payment_transaction_id( $payment_id = 0, $transaction_id = '' ) {
	if ( empty( $payment_id ) || empty( $transaction_id ) ) {
		return false;
	}
	$transaction_id = apply_filters( 'rpress_set_payment_transaction_id', $transaction_id, $payment_id );
	return rpress_update_payment_meta( $payment_id, '_rpress_payment_transaction_id', $transaction_id );
}
/**
 * Retrieve the purchase ID based on the purchase key
 *
 * @since 1.0
 * @global object $wpdb Used to query the database using the WordPress
 *   Database API
 * @param string $key the purchase key to search for
 * @return int $purchase Purchase ID
 */
function rpress_get_purchase_id_by_key( $key ) {
	global $wpdb;
	// Per-request cache keyed by purchase key. It used to be a single global,
	// so every lookup after the first returned the first payment's ID.
	static $cache = array();
	$key = (string) $key;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ];
	}
	$purchase = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_rpress_payment_purchase_key' AND meta_value = %s LIMIT 1", $key ) );
	if ( $purchase != NULL ) {
		$cache[ $key ] = $purchase;
		return $purchase;
	}
	return 0;
}
/**
 * Retrieve the purchase ID based on the transaction ID
 *
 * @since 2.4
 * @global object $wpdb Used to query the database using the WordPress
 *   Database API
 * @param string $key the transaction ID to search for
 * @return int $purchase Purchase ID
 */
function rpress_get_purchase_id_by_transaction_id( $key ) {
	global $wpdb;
	$purchase = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM $wpdb->postmeta WHERE meta_key = '_rpress_payment_transaction_id' AND meta_value = %s LIMIT 1", $key ) );
	if ( $purchase != NULL )
		return $purchase;
	return 0;
}
/**
 * Retrieve all notes attached to a purchase
 *
 * @since  1.0.0
 * @param int $payment_id The payment ID to retrieve notes for
 * @param string $search Search for notes that contain a search term
 * @return array $notes Payment Notes
 */
function rpress_get_payment_notes( $payment_id = 0, $search = '' ) {
	if ( empty( $payment_id ) && empty( $search ) ) {
		return false;
	}
	remove_action( 'pre_get_comments', 'rpress_hide_payment_notes', 10 );
	remove_filter( 'comments_clauses', 'rpress_hide_payment_notes_pre_41', 10 );
	$notes = get_comments( array( 'post_id' => $payment_id, 'order' => 'ASC', 'search' => $search ) );
	add_action( 'pre_get_comments', 'rpress_hide_payment_notes', 10 );
	add_filter( 'comments_clauses', 'rpress_hide_payment_notes_pre_41', 10, 2 );
	return $notes;
}
/**
 * Add a note to a payment
 *
 * @since  1.0.0
 * @param int $payment_id The payment ID to store a note for
 * @param string $note The note to store
 * @return int The new note ID
 */
function rpress_insert_payment_note( $payment_id = 0, $note = '' ) {
	if ( empty( $payment_id ) )
		return false;
	do_action( 'rpress_pre_insert_payment_note', $payment_id, $note );
	$note_id = wp_insert_comment( wp_filter_comment( array(
		'comment_post_ID'      => $payment_id,
		'comment_content'      => $note,
		'user_id'              => is_admin() ? get_current_user_id() : 0,
		'comment_date'         => current_time( 'mysql' ),
		'comment_date_gmt'     => current_time( 'mysql', 1 ),
		'comment_approved'     => 1,
		'comment_parent'       => 0,
		'comment_author'       => '',
		'comment_author_IP'    => '',
		'comment_author_url'   => '',
		'comment_author_email' => '',
		'comment_type'         => 'rpress_payment_note'
	) ) );
	do_action( 'rpress_insert_payment_note', $note_id, $payment_id, $note );
	return $note_id;
}
/**
 * Deletes a payment note
 *
 * @since  1.0.0
 * @param int $comment_id The comment ID to delete
 * @param int $payment_id The payment ID the note is connected to
 * @return bool True on success, false otherwise
 */
function rpress_delete_payment_note( $comment_id = 0, $payment_id = 0 ) {
	if( empty( $comment_id ) )
		return false;
	do_action( 'rpress_pre_delete_payment_note', $comment_id, $payment_id );
	$ret = wp_delete_comment( $comment_id, true );
	do_action( 'rpress_post_delete_payment_note', $comment_id, $payment_id );
	return $ret;
}
/**
 * Gets the payment note HTML
 *
 * @since  1.0.0
 * @param object|int $note The comment object or ID
 * @param int $payment_id The payment ID the note is connected to
 * @return string
 */
function rpress_get_payment_note_html( $note, $payment_id = 0 ) {
	if( is_numeric( $note ) ) {
		$note = get_comment( $note );
	}
	if ( ! empty( $note->user_id ) ) {
		$user = get_userdata( $note->user_id );
		$user = $user->display_name;
	} else {
		$user = __( 'RPRESS Bot', 'restropress' );
	}
	$date_format = get_option( 'date_format' ) . ', ' . get_option( 'time_format' );
	$delete_note_url = wp_nonce_url( add_query_arg( array(
		'rpress-action' => 'delete_payment_note',
		'note_id'    => $note->comment_ID,
		'payment_id' => $payment_id
	) ), 'rpress_delete_payment_note_' . $note->comment_ID );
	$note_html = '<div class="rpress-payment-note" id="rpress-payment-note-' . $note->comment_ID . '">';
		$note_html .='<p>';
			$note_html .= '<strong>' . $user . '</strong>&nbsp;&ndash;&nbsp;' . date_i18n( $date_format, strtotime( $note->comment_date ) ) . '<br/>';
			$note_html .= make_clickable( wp_kses_post( $note->comment_content ) );
			$note_html .= '&nbsp;&ndash;&nbsp;<a href="' . esc_url( $delete_note_url ) . '" class="rpress-delete-payment-note" data-note-id="' . absint( $note->comment_ID ) . '" data-payment-id="' . absint( $payment_id ) . '">' . __( 'Delete', 'restropress' ) . '</a>';
		$note_html .= '</p>';
	$note_html .= '</div>';
	return $note_html;
}
/**
 * Exclude notes (comments) on rpress_payment post type from showing in Recent
 * Comments widgets
 *
 * @since 1.0
 * @param obj $query WordPress Comment Query Object
 * @return void
 */
function rpress_hide_payment_notes( $query ) {
	global $wp_version;
	if( version_compare( floatval( $wp_version ), '4.1', '>=' ) ) {
		$types = isset( $query->query_vars['type__not_in'] ) ? $query->query_vars['type__not_in'] : array();
		if( ! is_array( $types ) ) {
			$types = array( $types );
		}
		$types[] = 'rpress_payment_note';
		$query->query_vars['type__not_in'] = $types;
	}
}
add_action( 'pre_get_comments', 'rpress_hide_payment_notes', 10 );
/**
 * Exclude notes (comments) on rpress_payment post type from showing in Recent
 * Comments widgets
 *
 * @since  1.0.0
 * @param array $clauses Comment clauses for comment query
 * @param obj $wp_comment_query WordPress Comment Query Object
 * @return array $clauses Updated comment clauses
 */
function rpress_hide_payment_notes_pre_41( $clauses, $wp_comment_query ) {
	global $wpdb, $wp_version;
	if( version_compare( floatval( $wp_version ), '4.1', '<' ) ) {
		$clauses['where'] .= ' AND comment_type != "rpress_payment_note"';
	}
	return $clauses;
}
add_filter( 'comments_clauses', 'rpress_hide_payment_notes_pre_41', 10, 2 );
/**
 * Exclude notes (comments) on rpress_payment post type from showing in comment feeds
 *
 * @since 1.0.1
 * @param array $where
 * @param obj $wp_comment_query WordPress Comment Query Object
 * @return array $where
 */
function rpress_hide_payment_notes_from_feeds( $where, $wp_comment_query ) {
    global $wpdb;
	$where .= $wpdb->prepare( " AND comment_type != %s", 'rpress_payment_note' );
	return $where;
}
add_filter( 'comment_feed_where', 'rpress_hide_payment_notes_from_feeds', 10, 2 );
/**
 * Remove RPRESS Comments from the wp_count_comments function
 *
 * @since 1.0
 * @param array $stats (empty from core filter)
 * @param int $post_id Post ID
 * @return array Array of comment counts
*/
function rpress_remove_payment_notes_in_comment_counts( $stats, $post_id ) {
	global $wpdb, $pagenow;
	$array_excluded_pages = array( 'index.php', 'edit-comments.php' );
	if( ! in_array( $pagenow, $array_excluded_pages )  ) {
		return $stats;
	}
	$post_id = (int) $post_id;
	if ( apply_filters( 'rpress_count_payment_notes_in_comments', false ) )
		return $stats;
	$stats = wp_cache_get( "comments-{$post_id}", 'counts' );
	if ( false !== $stats )
		return $stats;
	$stats_arr = array();
	$where = 'WHERE comment_type != "rpress_payment_note"';
	if ( $post_id > 0 )
		$where .= $wpdb->prepare( " AND comment_post_ID = %d", $post_id );
	$count = $wpdb->get_results( "SELECT comment_approved, COUNT( * ) AS num_comments FROM {$wpdb->comments} {$where} GROUP BY comment_approved", ARRAY_A );
	$total = 0;
	$approved = array( '0' => 'moderated', '1' => 'approved', 'spam' => 'spam', 'trash' => 'trash', 'post-trashed' => 'post-trashed' );
	foreach ( (array) $count as $row ) {
		// Don't count post-trashed toward totals
		if ( 'post-trashed' != $row['comment_approved'] && 'trash' != $row['comment_approved'] )
			$total += $row['num_comments'];
		if ( isset( $approved[$row['comment_approved']] ) ) {
			$temp = $approved[$row['comment_approved']];
			$stats_arr[$temp] = $row['num_comments'];
		}
	}
	$stats_arr['total_comments'] = $total;
	foreach ( $approved as $key ) {
		if ( empty($stats_arr[$key]) )
			$stats_arr[$key] = 0;
	}
	$stats_arr = (object) $stats_arr;
	wp_cache_set( "comments-{$post_id}", $stats_arr, 'counts' );
	return $stats_arr;
}
add_filter( 'wp_count_comments', 'rpress_remove_payment_notes_in_comment_counts', 10, 2 );
/**
 * Filter where older than one week
 *
 * @since  1.0.0
 * @param string $where Where clause
 * @return string $where Modified where clause
*/
function rpress_filter_where_older_than_week( $where = '' ) {
	// Payments older than one week
	$start = gmdate( 'Y-m-d', strtotime( '-7 days' ) );
	$where .= " AND post_date <= '{$start}'";
	return $where;
}
/**
 * get discount by payment_id
 *
 * @since  2.5.6
 * @param int $payment_id
 * @return string discount value
*/
function rpress_get_discount_price_by_payment_id( $payment_id = 0 ) {
    if( empty( $payment_id ) )
        return false;
    $cart_contents  = rpress_get_payment_meta_cart_details( $payment_id, true );
    $user_info  	= rpress_get_payment_meta_user_info( $payment_id, true );
    $discount_code = isset( $user_info['discount'] ) ? $user_info['discount'] : '';
    $discount = 0;
    $discount_data  = rpress_get_discount_by_code( $discount_code );
    if( !$discount_data ) return false;
    $discount_type 	= rpress_get_discount_type( $discount_data->ID );
    if( $discount_type == 'flat' ){
	    if ( is_array( $cart_contents ) && !empty( $cart_contents ) ) {
            $discount =$discount_data->get_amount();
	    }
    }
    if($discount_type == 'percent' ){
	    if ( is_array( $cart_contents ) && !empty( $cart_contents ) ) {
            foreach( $cart_contents as $key => $cart_content ) {
	            $discount += isset( $cart_content['discount'] ) ? floatval($cart_content['discount']) : 0;
	        }
	    }
    }
    $discount_value = apply_filters( 'rpress_discount_price_by_payment', $discount );
    return rpress_currency_filter( rpress_format_amount( $discount_value ) );
}

/**
 * Retrieve the GMT UNIX timestamp for a payment or post.
 * Guaranteed to be timezone-agnostic across all timezones.
 *
 * @since 3.3.1
 * @param int|WP_Post|RPRESS_Payment $payment Payment ID, WP_Post, or RPRESS_Payment object.
 * @return int GMT timestamp
 */
function rpress_get_payment_gmt_timestamp( $payment ) {
	$payment_id = 0;
	if ( is_numeric( $payment ) ) {
		$payment_id = absint( $payment );
	} elseif ( $payment instanceof RPRESS_Payment ) {
		$payment_id = $payment->ID;
	} elseif ( $payment instanceof WP_Post ) {
		$payment_id = $payment->ID;
	}

	if ( ! $payment_id ) {
		return time();
	}

	$gmt_date = get_post_field( 'post_date_gmt', $payment_id );
	if ( $gmt_date && '0000-00-00 00:00:00' !== $gmt_date ) {
		$ts = strtotime( $gmt_date . ' UTC' );
		if ( $ts ) {
			return (int) $ts;
		}
	}

	$ts = get_post_time( 'U', true, $payment_id );
	if ( $ts ) {
		return (int) $ts;
	}

	$local_date = get_post_field( 'post_date', $payment_id );
	if ( $local_date && '0000-00-00 00:00:00' !== $local_date ) {
		$ts = strtotime( get_gmt_from_date( $local_date ) . ' UTC' );
		if ( $ts ) {
			return (int) $ts;
		}
	}

	return time();
}

/**
 * Validate and clean up order statuses when orders are deleted or orphaned.
 *
 * Removes status postmeta (_order_status, _rpress_order_status_updated_at,
 * _pre_trash_status) left behind by orders that were permanently deleted. Runs on order deletion hooks and on the Refresh Count action.
 *
 * @since 3.4.10
 * @return int Number of deleted orphaned/invalid status rows.
 */
function rpress_validate_and_cleanup_order_statuses() {
	global $wpdb;

	// Only remove status meta whose order post no longer exists. Trashed orders
	// keep their status so a restore brings them back as they were, and other
	// post types are left alone since the meta keys are generic.
	return (int) $wpdb->query(
		"DELETE pm FROM {$wpdb->postmeta} pm
		LEFT JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		WHERE pm.meta_key IN ('_order_status', '_rpress_order_status_updated_at', '_pre_trash_status')
		  AND p.ID IS NULL"
	);
}

/**
 * Delete order status and related meta when an order post is deleted.
 *
 * @since 3.4.10
 * @param int      $post_id Post ID.
 * @param \WP_Post $post    Post object.
 * @return void
 */
function rpress_clean_order_status_on_post_delete( $post_id, $post = null ) {
	if ( ! $post ) {
		$post = get_post( $post_id );
	}
	if ( $post && 'rpress_payment' === $post->post_type ) {
		delete_post_meta( $post_id, '_order_status' );
		delete_post_meta( $post_id, '_rpress_order_status_updated_at' );
		delete_post_meta( $post_id, '_pre_trash_status' );
	}
}
add_action( 'before_delete_post', 'rpress_clean_order_status_on_post_delete', 10, 2 );
add_action( 'delete_post', 'rpress_clean_order_status_on_post_delete', 10, 2 );

/**
 * Recalculate pending order count and clear cached count transients/options.
 *
 * @since 3.4.4
 * @return int Fresh pending orders count.
 */
function rpress_recount_pending_orders_count() {
	global $wpdb;

	// 0. Validate and clean up any orphaned or deleted order statuses.
	rpress_validate_and_cleanup_order_statuses();

	// 1. Bump the pending menu version to invalidate all versioned cache keys.
	$version = (int) get_option( 'rpress_menu_pending_version', 1 ) + 1;
	update_option( 'rpress_menu_pending_version', $version, false );

	// 2. Clear known transient keys.
	delete_transient( 'rpress_menu_pending_' . ( $version - 1 ) );
	delete_transient( 'rpress_menu_pending_' . $version );

	// 3. Clear object cache keys for needs_attention buckets.
	$needs_attention_cache_key = 'rpress_orders_needs_attention_' . md5( '|range' );
	wp_cache_delete( $needs_attention_cache_key, 'rpress' );
	wp_cache_delete( 'rpress_orders_needs_attention_' . md5( '||range' ), 'rpress' );
	wp_cache_delete( 'rpress_orders_needs_attention_' . md5( '||all' ), 'rpress' );

	// 4. Ensure RPRESS_Payment_History_Table class is loaded if available.
	$plugin_dir = defined( 'RP_PLUGIN_DIR' ) ? RP_PLUGIN_DIR : ( defined( 'RPRESS_PLUGIN_DIR' ) ? RPRESS_PLUGIN_DIR : ( defined( 'RP_PLUGIN_FILE' ) ? plugin_dir_path( RP_PLUGIN_FILE ) : '' ) );
	if ( ! class_exists( 'WP_List_Table' ) && file_exists( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' ) ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
	}
	if ( ! class_exists( 'RPRESS_Payment_History_Table' ) && ! empty( $plugin_dir ) && file_exists( $plugin_dir . 'includes/admin/payments/class-payments-table.php' ) ) {
		require_once $plugin_dir . 'includes/admin/payments/class-payments-table.php';
	}

	// 5. Recalculate pending order count synchronized with Orders list table needs-attention operational window.
	if ( class_exists( 'RPRESS_Payment_History_Table' ) && method_exists( 'RPRESS_Payment_History_Table', 'get_needs_attention_ids' ) ) {
		$needs_attention_ids = RPRESS_Payment_History_Table::get_needs_attention_ids( null, null, false );
		$count               = count( $needs_attention_ids );
	} else {
		$count = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT COUNT(DISTINCT pm.post_id)
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			WHERE pm.meta_key = %s
			  AND pm.meta_value = %s
			  AND p.post_type = %s
			  AND p.post_status NOT IN (%s, %s, %s, %s, %s, %s)",
			'_order_status',
			'pending',
			'rpress_payment',
			'trash',
			'cancelled',
			'refunded',
			'failed',
			'abandoned',
			'completed'
		) );
	}

	// 6. Store fresh transient.
	set_transient( 'rpress_menu_pending_' . $version, $count, 2 * MINUTE_IN_SECONDS );

	// 7. Invalidate object cache groups for order queries and needs-attention buckets.
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}

	return $count;
}


