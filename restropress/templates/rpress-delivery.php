<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Delivery tab – time selection
 * Context-driven (no cookies, no recomputation)
 */

$active_context = rpress_get_service_context();
$context        = rpress_get_service_context( 'delivery' );

[
    'service_type'   => $service_type,
    'store_timings'  => $store_timings,
    'selected_time'  => $selected_time,
    'is_store_open'  => $is_store_open,
    'service_date_raw' => $service_date_raw,
] = $context;

$current_service = $active_context['service_type'];
$delivery_date_value = ! empty( $service_date_raw ) ? $service_date_raw : rpress_get_wp_now()->format( 'Y-m-d' );
$delivery_date_label = rpress_format_service_date( $delivery_date_value );
$delivery_date_options = function_exists( 'rpress_get_service_date_options' )
    ? rpress_get_service_date_options( 'delivery', $delivery_date_value )
    : array( $delivery_date_value => $delivery_date_label );
$has_future_dates = function_exists( 'rpress_is_preorder_enabled' ) && rpress_is_preorder_enabled( 'delivery' ) && ! empty( $delivery_date_options );
?>

<?php $delivery_pane_classes = 'tab-pane fade delivery-settings-wrapper'; ?>
<?php if ( 'delivery' === $current_service ) : ?>
    <?php $delivery_pane_classes .= ' active show'; ?>
<?php endif; ?>

<div class="<?php echo esc_attr( $delivery_pane_classes ); ?>"
     id="nav-delivery"
     role="tabpanel"
     aria-labelledby="nav-delivery-tab">

    <div class="rpress-delivery-time-wrap rpress-time-wrap">
        <?php if ( ( empty( $store_timings ) || ! $is_store_open ) && ! $has_future_dates ) : ?>
            <div class="alert alert-warning rpress-service-closed-message" data-service-type="delivery">
                <?php echo esc_html( rpress_store_closed_message( 'delivery' ) ); ?>
            </div>
        <?php elseif (rpress_is_service_enabled('delivery')) : ?>
            <?php if ( empty( $store_timings ) || ! $is_store_open ) : ?>
                <div class="alert alert-warning rpress-service-closed-message" data-service-type="delivery">
                    <?php echo esc_html( rpress_store_closed_message( 'delivery' ) ); ?>
                </div>
            <?php endif; ?>
            <?php
            ob_start();
            do_action( 'rpress_before_service_time', 'delivery' );
            $service_time_preface_markup = trim( ob_get_clean() );
            $has_date_selector = false !== strpos( $service_time_preface_markup, 'rpress_get_delivery_dates' )
                || false !== strpos( $service_time_preface_markup, 'rpress_get_pickup_dates' );

            if ( '' !== $service_time_preface_markup ) {
                if ( $has_date_selector ) {
                    echo '<div class="rpress-service-date-row rpress-service-date-row-extension">';
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo $service_time_preface_markup;
                    echo '</div>';
                } else {
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    echo $service_time_preface_markup;
                }
            }

            if ( ! $has_date_selector ) :
            ?>
                <div class="rpress-service-date-row">
                    <div class="delivery-time-text rpress-service-date-label">
                        <?php esc_html_e( 'Delivery date', 'restropress' ); ?>
                    </div>
                    <select
                        class="rpress-select rp-form-control rpress_get_delivery_dates rpress-service-date-select"
                        id="rpress_get_delivery_dates"
                        name="rpress_service_date"
                        aria-label="<?php esc_attr_e( 'Delivery date', 'restropress' ); ?>">
                        <?php foreach ( $delivery_date_options as $date_option_value => $date_option_label ) : ?>
                            <option value="<?php echo esc_attr( $date_option_value ); ?>" <?php selected( $date_option_value, $delivery_date_value ); ?>>
                                <?php echo esc_html( $date_option_label ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="rpress-service-hours-row rpress-service-time-row">
                <div class="delivery-time-text">
                    <?php
                    echo esc_html(
                        apply_filters(
                            'rpress_delivery_time_string',
                            __('Delivery time', 'restropress')
                        )
                    );
                    ?>
                </div>

            <?php
            $asap_option        = rpress_get_option('enable_asap_option', '');
            $asap_option_only   = rpress_get_option('enable_asap_option_only', '');
            $delivery_asap_text = rpress_get_option('delivery_asap_text', '');

            // ASAP-only mode: keep only first slot
            // ASAP (today only) is its own option ahead of the times.
            $list_asap = $asap_option && ! class_exists('RPRESS_SlotLimit') && rpress_service_asap_allowed($delivery_date_value, 'delivery') && ! empty($store_timings);
            if ($asap_option_only == 1 && $list_asap && is_array($store_timings)) {
                $store_timings = array();
            }
           
            ?>

                <select
                    class="rpress-delivery rpress-allowed-delivery-hrs rpress-hrs rp-form-control"
                    id="rpress-delivery-hours"
                    name="rpress_allowed_hours"
                    data-times-date="<?php echo esc_attr( $delivery_date_value ); ?>"
                    aria-label="<?php esc_attr_e('Delivery time', 'restropress'); ?>">

                <?php if ($list_asap) : ?>
                    <option value="<?php echo esc_attr('ASAP' . $delivery_asap_text); ?>" <?php selected(0 === stripos((string) $selected_time, 'asap')); ?>>
                        <?php echo esc_html(trim(__('ASAP', 'restropress') . ' ' . $delivery_asap_text)); ?>
                    </option>
                <?php endif; ?>
                <?php if (is_array($store_timings)) : ?>
                    <?php foreach ($store_timings as $key => $time) : ?>

                        <?php
                        // Allow dynamic slot removal
                        $filtered_time = apply_filters(
                            'rpress_store_delivery_timings_slot_remaining',
                            $time
                        );

                        if (empty($filtered_time)) {
                            continue;
                        }

                        $is_asap = false; // ASAP is printed above the loop.
                        ?>

                        <?php if (class_exists('RPRESS_SlotLimit')) : ?>

                            <option
                                value="<?php echo esc_attr($filtered_time); ?>"
                                <?php selected($selected_time, $filtered_time); ?>
                            >
                                <?php echo esc_html(rpress_service_time_label($filtered_time, $service_type, $delivery_date_value)); ?>
                            </option>

                        <?php else : ?>

                            <option
                                value="<?php echo esc_attr(
                                    $is_asap
                                        ? 'ASAP' . $delivery_asap_text
                                        : $filtered_time
                                ); ?>"
                                <?php selected($selected_time, $filtered_time); ?>
                            >
                                <?php echo esc_html(
                                    $is_asap
                                        ? __('ASAP', 'restropress') . ' ' . $delivery_asap_text
                                        : rpress_service_time_label($filtered_time, $service_type, $delivery_date_value)
                                ); ?>
                            </option>

                        <?php endif; ?>

                    <?php endforeach; ?>
                <?php endif; ?>

                </select>
            </div>

            <?php do_action('rpress_after_service_time', 'delivery'); ?>
        <?php endif; ?>
    </div>
</div>
