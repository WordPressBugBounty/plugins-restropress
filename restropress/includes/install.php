<?php
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
/**
 * Install Function
 *
 * @package     RPRESS
 * @subpackage  Functions/Install
 * @copyright   Copyright (c) 2018, Magnigenie
 * @license     http://opensource.org/licenses/gpl-2.0.php GNU Public License
 * @since       1.0
*/
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;
/**
 * Install
 *
 * Runs on plugin install by setting up the post types, custom taxonomies,
 * flushing rewrite rules to initiate the new 'fooditems' slug and also
 * creates the plugin and populates the settings fields for those plugin
 * pages. After successful install, the user is redirected to the RPRESS Welcome
 * screen.
 *
 * @since 1.0
 * @global $wpdb
 * @global $rpress_options
 * @param  bool $network_side If the plugin is being network-activated
 * @return void
 */
function rpress_install( $network_wide = false ) {
	global $wpdb;
	// Decide before the install routine writes rpress_version: only a brand new
	// store gets the one-time redirect into the setup wizard.
	$is_fresh = function_exists( 'rpress_setup_wizard_is_fresh_install' )
		? rpress_setup_wizard_is_fresh_install()
		: false === get_option( 'rpress_version', false );
	if ( is_multisite() && $network_wide ) {
		$batch_size = 100;
		$offset     = 0;
		do {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => $batch_size,
					'offset' => $offset,
				)
			);
			foreach ( $site_ids as $blog_id ) {
				switch_to_blog( $blog_id );
				rpress_run_install();
				restore_current_blog();
			}
			$offset += $batch_size;
		} while ( count( $site_ids ) === $batch_size );
	} else {
		rpress_run_install();
	}
	// Fresh single-site installs only: existing stores get an admin notice instead.
	if ( $is_fresh && ! $network_wide && false === get_option( 'rpress_show_setup_wizard' ) ) {
		add_option( 'rpress_show_setup_wizard', true );
	}
}
register_activation_hook( RP_PLUGIN_FILE, 'rpress_install' );
/**
 * Run the RPRESS Install process
 *
 * @since  1.0.0
 * @return void
 */
function rpress_run_install() {
	global $wpdb, $rpress_options;
	// Setup the RestroPress Custom Post Type
	rpress_setup_rpress_post_types();
	// Setup the Taxonomies
	rpress_setup_fooditem_taxonomies();
	// Clear the permalinks
	flush_rewrite_rules( false );
	// Add Upgraded From Option
	$current_version = get_option( 'rpress_version' );
	if ( $current_version ) {
		update_option( 'rpress_version_upgraded_from', $current_version );
	}
	// Setup some default options
	$options = array();
	// Pull options from WP, not RPRESS's global
	$current_options = get_option( 'rpress_settings', array() );
	// Checks if the purchase page option exists
	$purchase_page = array_key_exists( 'purchase_page', $current_options ) ? get_post( $current_options['purchase_page'] ) : false;
	if ( empty( $purchase_page ) ) {
		// Checkout Page
		$checkout = wp_insert_post(
			array(
				'post_title'     => __( 'Checkout', 'restropress' ),
				'post_content'   => '[fooditem_checkout]',
				'post_status'    => 'publish',
				'post_author'    => 1,
				'post_type'      => 'page',
				'comment_status' => 'closed'
			)
		);
		$options['purchase_page'] = $checkout;
	}
	$checkout = isset( $checkout ) ? $checkout : $current_options['purchase_page'];
	$success_page = array_key_exists( 'success_page', $current_options ) ? get_post( $current_options['success_page'] ) : false;
	if ( empty( $success_page ) ) {
		// Purchase Confirmation (Success) Page
		$success = wp_insert_post(
			array(
				'post_title'     => __( 'Order Confirmation', 'restropress' ),
				'post_content'   => __( '[rpress_receipt]', 'restropress' ),
				'post_status'    => 'publish',
				'post_author'    => 1,
				'post_parent'    => $checkout,
				'post_type'      => 'page',
				'comment_status' => 'closed'
			)
		);
		$options['success_page'] = $success;
	}
	$failure_page = array_key_exists( 'failure_page', $current_options ) ? get_post( $current_options['failure_page'] ) : false;
	if ( empty( $failure_page ) ) {
		// Failed Purchase Page
		$failed = wp_insert_post(
			array(
				'post_title'     => __( 'Transaction Failed', 'restropress' ),
				'post_content'   => __( 'Your transaction failed, please try again or contact site support.', 'restropress' ),
				'post_status'    => 'publish',
				'post_author'    => 1,
				'post_type'      => 'page',
				'post_parent'    => $checkout,
				'comment_status' => 'closed'
			)
		);
		$options['failure_page'] = $failed;
	}
	$history_page = array_key_exists( 'order_history_page', $current_options ) ? get_post( $current_options['order_history_page'] ) : false;
	if ( empty( $history_page ) ) {
		// Order History (History) Page
		$history = wp_insert_post(
			array(
				'post_title'     => __( 'Orders', 'restropress' ),
				'post_content'   => '[rpress_order_history]',
				'post_status'    => 'publish',
				'post_author'    => 1,
				'post_type'      => 'page',
				'post_parent'    => $checkout,
				'comment_status' => 'closed'
			)
		);
		$options['order_history_page'] = $history;
	}
	$fooditems = array_key_exists( 'food_items_page', $current_options ) ? get_post( $current_options['food_items_page'] ) : false;
	if ( empty( $fooditems ) ) {
		// Food Item (Food Item) Page
		$fooditem = wp_insert_post(
			array(
				'post_title'     => __( 'Order Online', 'restropress' ),
				'post_content'   => '[fooditems]',
				'post_status'    => 'publish',
				'post_author'    => 1,
				'post_type'      => 'page',
				'comment_status' => 'closed'
			)
		);
		$options['food_items_page'] = $fooditem;
	} else {
		$options['food_items_page'] = $current_options['food_items_page'];
	}
	// Page definitions
    $pages = [
        'login' => [
            'title'   => 'Login',
            'content' => '[rpress_login]'
        ],
        'register' => [
            'title'   => 'Register',
            'content' => '[rpress_register]'
		],
		'forgot-password' => [
			'title'   => 'Forgot Password',
			'content' => '[rpress_forgot_password]'
		]
    ];

    foreach ($pages as $slug => $page) {
        // Check if page already exists by slug
        $existing = get_page_by_path($slug);
        if (!$existing) {
            wp_insert_post([
                'post_title'   => $page['title'],
                'post_name'    => $slug,
                'post_content' => $page['content'],
                'post_status'  => 'publish',
                'post_type'    => 'page'
            ]);
        }
    }
	// Populate some default values
	foreach( rpress_get_registered_settings() as $tab => $sections ) {
		foreach( $sections as $section => $settings) {
			//Check for backwards compatibility
			$tab_sections = rpress_get_settings_tab_sections( $tab );
			if( ! is_array( $tab_sections ) || ! array_key_exists( $section, $tab_sections ) ) {
				$section = 'main';
				$settings = $sections;
			}
			foreach ( $settings as $option ) {
				if( ! empty( $option['type'] ) && 'checkbox' == $option['type'] && ! empty( $option['std'] ) ) {
					$options[ $option['id'] ] = '1';
				}
			}
		}
	}
	// 3.5: one-tap reorder is on for new stores only. Existing stores keep their
	// choice (a cleared checkbox is stored the same as never set) and are offered
	// it through a Settings notice instead.
	if ( ! $current_version && ! array_key_exists( 'rp_reorder', $current_options ) ) {
		$options['rp_reorder'] = '1';
	}
	$merged_options = array_merge( $rpress_options, $options );
	$rpress_options = $merged_options;
	update_option( 'rpress_settings', $merged_options );
	update_option( 'rpress_version', RP_VERSION );
	// Create wp-content/uploads/rpress/ folder and the .htaccess file
	// Create RPRESS shop roles
	$roles = new RPRESS_Roles;
	$roles->add_roles();
	$roles->add_caps();
	// Create the customer databases
	@RPRESS()->customers->create_table();
	@RPRESS()->customer_meta->create_table();
	// Check for PHP Session support, and enable if available
	RPRESS()->session->use_php_sessions();
	// Update lisence string
	$items = get_transient( 'restropress_add_ons_feed' );
	if( is_array( $items ) && !empty( $items ) ) {
		foreach( $items as $key => $item ) {
		  $license_key        = get_option( $item->license_string );
		  $license_key_status = get_option( $item->license_string . '_status' );
			if( ! empty( $license_key ) )
		  	update_option( $item->text_domain . '_license', $license_key );
			if( ! empty( $license_key_status ) )
				update_option( $item->text_domain . '_license_status', $license_key_status );
		}
	}
	// // Add a temporary option to note that RPRESS pages have been created
	set_transient( '_rpress_installed', $merged_options, 30 );
}
/**
 * When a new Blog is created in multisite, see if RPRESS is network activated, and run the installer
 *
 * @since  1.0.0
 * @param  int    $blog_id The Blog ID created
 * @param  int    $user_id The User ID set as the admin
 * @param  string $domain  The URL
 * @param  string $path    Site Path
 * @param  int    $site_id The Site ID
 * @param  array  $meta    Blog Meta
 * @return void
 */
function rpress_new_blog_created( $blog_id, $user_id, $domain, $path, $site_id, $meta ) {
	if ( is_plugin_active_for_network( plugin_basename( RP_PLUGIN_FILE ) ) ) {
		switch_to_blog( $blog_id );
		rpress_install();
		restore_current_blog();
	}
}
add_action( 'wpmu_new_blog', 'rpress_new_blog_created', 10, 6 );
/**
 * Drop our custom tables when a mu site is deleted
 *
 * @since  1.0.0
 * @param  array $tables  The tables to drop
 * @param  int   $blog_id The Blog ID being deleted
 * @return array          The tables to drop
 */
function rpress_wpmu_drop_tables( $tables, $blog_id ) {
	switch_to_blog( $blog_id );
	$customers_db     = new RPRESS_DB_Customers();
	$customer_meta_db = new RPRESS_DB_Customer_Meta();
	if ( $customers_db->installed() ) {
		$tables[] = $customers_db->table_name;
		$tables[] = $customer_meta_db->table_name;
	}
	restore_current_blog();
	return $tables;
}
add_filter( 'wpmu_drop_tables', 'rpress_wpmu_drop_tables', 10, 2 );
/**
 * Post-installation
 *
 * Runs just after plugin installation and exposes the
 * rpress_after_install hook.
 *
 * @since  1.0.0
 * @return void
 */
function rpress_after_install() {
	if ( ! is_admin() ) {
		return;
	}
	$rpress_options     = get_transient( '_rpress_installed' );
	$rpress_table_check = get_option( '_rpress_table_check', false );
	if ( false === $rpress_table_check || current_time( 'timestamp' ) > $rpress_table_check ) {
		if ( ! @RPRESS()->customer_meta->installed() ) {
			// Create the customer meta database (this ensures it creates it on multisite instances where it is network activated)
			@RPRESS()->customer_meta->create_table();
		}
		if ( ! @RPRESS()->customers->installed() ) {
			// Create the customers database (this ensures it creates it on multisite instances where it is network activated)
			@RPRESS()->customers->create_table();
			@RPRESS()->customer_meta->create_table();
			do_action( 'rpress_after_install', $rpress_options );
		}
		update_option( '_rpress_table_check', ( current_time( 'timestamp' ) + WEEK_IN_SECONDS ) );
	}
	if ( false !== $rpress_options ) {
		// Delete the transient
		delete_transient( '_rpress_installed' );
	}
}
add_action( 'admin_init', 'rpress_after_install' );

function rpress_maybe_redirect_to_setup_wizard() {
	if ( ! is_admin() || ! get_option( 'rpress_show_setup_wizard' ) ) {
		return;
	}

	// A bulk activation or network admin never redirects; drop the flag so the
	// store gets the wizard notice instead of a surprise redirect later.
	if ( is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		delete_option( 'rpress_show_setup_wizard' );
		return;
	}

	// AJAX, cron, REST and CLI requests, or users who cannot run the wizard, wait for a normal page load.
	$can_redirect = function_exists( 'rpress_setup_wizard_can_redirect' )
		? rpress_setup_wizard_can_redirect()
		: ( ! wp_doing_ajax() && current_user_can( 'manage_shop_settings' ) );
	if ( ! $can_redirect ) {
		return;
	}

	// Redirect once.
	delete_option( 'rpress_show_setup_wizard' );
	if ( isset( $_GET['page'] ) && 'rpress-setup' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=rpress-setup' ) );
	exit;
}
add_action( 'admin_init', 'rpress_maybe_redirect_to_setup_wizard' );
/**
 * Install user roles on sub-sites of a network
 *
 * Roles do not get created when RPRESS is network activation so we need to create them during admin_init
 *
 * @since  1.0.0
 * @return void
 */
function rpress_install_roles_on_network() {
	global $wp_roles;
	if( ! is_object( $wp_roles ) ) {
		return;
	}
	if( empty( $wp_roles->roles ) || ! array_key_exists( 'shop_manager', $wp_roles->roles ) ) {
		// Create RPRESS shop roles
		$roles = new RPRESS_Roles;
		$roles->add_roles();
		$roles->add_caps();
	}
}
add_action( 'admin_init', 'rpress_install_roles_on_network' );
/**
 * Checks whether migration is needed or not
 *
 *
 * @since  2.6
 * @return bool
 */
function rpress_has_legacy_addon_data_to_migrate() {
	global $wpdb;

	$legacy_term_meta_count = (int) $wpdb->get_var(
		"SELECT COUNT(option_id) FROM {$wpdb->options} WHERE option_name LIKE 'taxonomy_term_%'"
	);

	if ( $legacy_term_meta_count > 0 ) {
		return true;
	}

	$has_legacy_fooditem_addons = (int) $wpdb->get_var(
		"SELECT p.ID
		FROM {$wpdb->posts} p
		INNER JOIN {$wpdb->term_relationships} tr ON p.ID = tr.object_id
		INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
		LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_addon_items'
		WHERE p.post_type = 'fooditem'
		AND tt.taxonomy = 'addon_category'
		AND (
			pm.meta_id IS NULL
			OR pm.meta_value = ''
			OR pm.meta_value = 'a:0:{}'
		)
		LIMIT 1"
	);

	return $has_legacy_fooditem_addons > 0;
}

function rpress_needs_migration() {
	if ( defined( 'IFRAME_REQUEST' ) ) {
		return false;
	}

	if ( get_option( 'rpress_legacy_addon_migration_completed' ) ) {
		return false;
	}

	$current_version = get_option( 'rpress_version', true  );

	// Only support legacy migration path for very old versions.
	if ( ! empty( $current_version ) && version_compare( $current_version, '2.6', '>=' ) ) {
		return false;
	}

	if ( empty( $current_version ) ) {
		return rpress_has_legacy_addon_data_to_migrate();
	}

	return rpress_has_legacy_addon_data_to_migrate();
}
/**
 * Update post meta with terms
 *
 *
 * @since  2.6
 * @return mixed
 */
function rpress_db_migration() {
	global $wpdb;
	$get_fooditems = $wpdb->get_results( "SELECT ID FROM {$wpdb->prefix}posts WHERE `post_type` = 'fooditem' ", ARRAY_A );
	if ( is_array( $get_fooditems ) && ! empty( $get_fooditems ) ) {
		foreach( $get_fooditems as $key => $get_fooditem ) {
			$fooditem_id = $get_fooditem['ID'];
			$meta_term   = array();
			//Get post terms
			$get_fooditems_terms = wp_get_post_terms( $fooditem_id, 'addon_category', array( 'fields' => 'id=>parent' ) );
			if( is_array( $get_fooditems_terms ) ) {
				foreach( $get_fooditems_terms as $term_id => $parent_id ) {
					if( $parent_id != 0 )
						continue;
					$meta_term[$term_id]['category'] = $term_id;
					$meta_term[$term_id]['items'] = array();
				}
				foreach( $get_fooditems_terms as $term_id => $parent_id ) {
					if( $parent_id == 0 )
						continue;
					if( isset( $meta_term[$parent_id]['items'] ) )
						array_push( $meta_term[$parent_id]['items'], $term_id );
				}
			}

			// Do not overwrite existing add-on configurations and pricing mappings.
			$existing_addons = get_post_meta( $fooditem_id, '_addon_items', true );
			if ( is_array( $existing_addons ) && ! empty( $existing_addons ) ) {
				continue;
			}

			if ( ! empty( $meta_term ) ) {
				update_post_meta( $fooditem_id, '_addon_items', $meta_term );
			}
		}
	}
	//Update add-ons meta if upgrading
	$addons_args = array(
		'taxonomy'  	=> 'addon_category',
		'orderby'   	=> 'name',
		'hide_empty'  	=> false
	);
	//Migrate old term data
	$addons = get_terms( $addons_args );
	foreach( $addons as $addon ) {
		$addon_meta  = get_option( 'taxonomy_term_' . $addon->term_id );
		if( empty( $addon_meta ) ) continue;
		$addon_type  = ! empty( $addon_meta['use_it_like'] ) && $addon_meta['use_it_like'] == 'checkbox' ? 'multiple' : 'single';
		$addon_price = isset( $addon_meta['price'] ) ? $addon_meta['price'] : '';
		
		if( ! empty( $addon->parent ) ) {
			$existing_price = get_term_meta( $addon->term_id, '_price', true );
			if ( '' === (string) $existing_price && '' !== (string) $addon_price ) {
				update_term_meta( $addon->term_id, '_price', $addon_price );
			}
		} else {
			$existing_type = get_term_meta( $addon->term_id, '_type', true );
			if ( empty( $existing_type ) ) {
				update_term_meta( $addon->term_id, '_type', $addon_type );
			}
		}
		
		//Clean the old term data
		delete_option( 'taxonomy_term_' . $addon->term_id );
	}

	update_option( 'rpress_legacy_addon_migration_completed', '1' );
}
function rpress_check_migartion() {
	if ( rpress_needs_migration() ) {
  	rpress_db_migration();
    update_option( 'rpress_version', RPRESS()->version );
		return;
  }

	if ( ! get_option( 'rpress_version', false ) ) {
		update_option( 'rpress_version', RPRESS()->version );
	}

	if ( ! get_option( 'rpress_legacy_addon_migration_completed', false ) && ! rpress_has_legacy_addon_data_to_migrate() ) {
		update_option( 'rpress_legacy_addon_migration_completed', '1' );
	}
}
add_action( 'admin_init', 'rpress_check_migartion' );

/**
 * Record a plugin update. WordPress updates do not run the activation
 * routine, so the stored version stayed at the first installed release.
 *
 * @since 3.5
 * @return void
 */
function rpress_maybe_record_update() {
	$stored = get_option( 'rpress_version', false );
	if ( ! $stored || ! defined( 'RP_VERSION' ) || ! version_compare( $stored, RP_VERSION, '<' ) ) {
		return;
	}
	update_option( 'rpress_version_upgraded_from', $stored );
	update_option( 'rpress_version', RP_VERSION );
	/**
	 * Fires once after RestroPress was updated to a newer version.
	 *
	 * @since 3.5
	 * @param string $from Previous version.
	 * @param string $to   Current version.
	 */
	do_action( 'rpress_updated', $stored, RP_VERSION );
}
add_action( 'admin_init', 'rpress_maybe_record_update', 5 );
