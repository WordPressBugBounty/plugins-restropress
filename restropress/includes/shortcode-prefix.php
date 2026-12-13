<?php
/**
 * Prefixed shortcode names (3.5.2).
 *
 * A few RestroPress shortcodes had generic names ([order_history],
 * [customer_dashboard], [custom_forgot_password], [foodsearch]) that other
 * plugins also use, and WordPress keeps only the last one registered. They now
 * have rpress_ names. The old names stay as aliases while no other plugin owns
 * them, and existing pages are rewritten to the new names once.
 *
 * @package RestroPress
 * @since   3.5.2
 */

defined( 'ABSPATH' ) || exit;

/**
 * Old shortcode name => new name.
 *
 * @return array<string,string>
 */
function rpress_legacy_shortcode_names() {
	return array(
		'order_history'          => 'rpress_order_history',
		'customer_dashboard'     => 'rpress_customer_dashboard',
		'custom_forgot_password' => 'rpress_forgot_password',
		'foodsearch'             => 'rpress_food_search',
	);
}

/**
 * Register the old names as aliases, unless another plugin already has them.
 *
 * Runs after RP_Shortcodes::init (init, 10) so the new names exist.
 */
function rpress_register_legacy_shortcodes() {
	global $shortcode_tags;
	foreach ( rpress_legacy_shortcode_names() as $old => $new ) {
		if ( shortcode_exists( $old ) || ! isset( $shortcode_tags[ $new ] ) ) {
			continue;
		}
		add_shortcode( $old, $shortcode_tags[ $new ] );
	}
}
add_action( 'init', 'rpress_register_legacy_shortcodes', 20 );

/**
 * Is the old name of a shortcode RestroPress's alias on this site? False
 * when another plugin registered it, before or after RestroPress.
 *
 * @param string $old Old shortcode name.
 * @return bool
 */
function rpress_owns_legacy_shortcode( $old ) {
	global $shortcode_tags;
	$names = rpress_legacy_shortcode_names();
	return isset( $names[ $old ], $shortcode_tags[ $old ], $shortcode_tags[ $names[ $old ] ] )
		&& $shortcode_tags[ $old ] === $shortcode_tags[ $names[ $old ] ];
}

/**
 * Does the content use a RestroPress shortcode, by its new or old name?
 *
 * The old name counts only while it is RestroPress's alias, so a page with
 * another plugin's [order_history] is not taken for ours.
 *
 * @param string $content Post content.
 * @param string $new     New (rpress_) shortcode name.
 * @return bool
 */
function rpress_content_has_shortcode( $content, $new ) {
	$content = (string) $content;
	if ( '' === $content ) {
		return false;
	}
	if ( has_shortcode( $content, $new ) ) {
		return true;
	}
	$old = array_search( $new, rpress_legacy_shortcode_names(), true );
	return $old && rpress_owns_legacy_shortcode( $old ) && has_shortcode( $content, $old );
}

/**
 * Rewrite the old names to the new ones in a piece of content.
 *
 * Only whole tags change: [order_history], [order_history attr="x"] and
 * [/order_history]; [order_history_extra] is left alone.
 *
 * @param string $content Content.
 * @param string $old     Old name.
 * @param string $new     New name.
 * @return string
 */
function rpress_replace_shortcode_name( $content, $old, $new ) {
	return (string) preg_replace( '/\[(\/?)' . preg_quote( $old, '/' ) . '(?=[\s\]\/])/', '[$1' . $new, (string) $content );
}

/**
 * Update existing content to the new names, once per site.
 *
 * When RestroPress owns the old name, every post that uses it is ours and is
 * updated. When another plugin owns it, those posts may be that plugin's, so
 * only the pages RestroPress set up itself are updated.
 */
function rpress_migrate_legacy_shortcodes() {
	if ( get_option( 'rpress_shortcode_prefix_migrated' ) ) {
		return;
	}
	global $wpdb;

	foreach ( rpress_legacy_shortcode_names() as $old => $new ) {
		$ours = rpress_owns_legacy_shortcode( $old ) || ! shortcode_exists( $old );
		if ( $ours ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-time upgrade.
			$ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT ID FROM {$wpdb->posts} WHERE post_type <> 'revision' AND post_content LIKE %s",
					'%' . $wpdb->esc_like( '[' . $old ) . '%'
				)
			);
		} else {
			$ids = array_filter( rpress_legacy_shortcode_own_pages( $old ) );
		}

		foreach ( array_map( 'absint', (array) $ids ) as $id ) {
			$content = (string) get_post_field( 'post_content', $id, 'raw' );
			$updated = rpress_replace_shortcode_name( $content, $old, $new );
			if ( $updated === $content ) {
				continue;
			}
			// Direct update: no revision, no save_post side effects.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $wpdb->posts, array( 'post_content' => $updated ), array( 'ID' => $id ) );
			clean_post_cache( $id );
		}
	}

	delete_transient( 'rpress_customer_dashboard_page' );
	update_option( 'rpress_shortcode_prefix_migrated', RP_VERSION );
}
add_action( 'init', 'rpress_migrate_legacy_shortcodes', 30 );

/**
 * Pages RestroPress created for a shortcode, used when another plugin owns its
 * old name.
 *
 * @param string $old Old shortcode name.
 * @return int[]
 */
function rpress_legacy_shortcode_own_pages( $old ) {
	switch ( $old ) {
		case 'order_history':
			return array( (int) rpress_get_option( 'order_history_page', 0 ) );
		case 'custom_forgot_password':
			$page = get_page_by_path( 'forgot-password' );
			return $page ? array( (int) $page->ID ) : array();
	}
	return array();
}
