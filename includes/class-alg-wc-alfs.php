<?php
/**
 * Amount Left for Free Shipping for WooCommerce.
 *
 * @version 2.5.6
 * @since   2.3.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
} // Exit if accessed directly

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping' ) ) :

	/**
	 * Main Alg_WC_Left_To_Free_Shipping Class
	 *
	 * @class   Alg_WC_Left_To_Free_Shipping
	 * @version 2.3.9
	 * @since   1.0.0
	 */
	final class Alg_WC_Left_To_Free_Shipping {

		/**
		 * Plugin version.
		 *
		 * @var   string
		 * @since 1.0.0
		 */
		public $version = '3.0.0';

		/**
		 * @var   Alg_WC_Left_To_Free_Shipping The single instance of the class
		 * @since 1.0.0
		 */
		protected static $_instance = null;

		/**
		 * $file_system_path.
		 *
		 * @since 2.3.0
		 */
		protected $file_system_path;

		/**
		 * $free_version_file_system_path.
		 *
		 * @since 2.3.0
		 */
		protected $free_version_file_system_path;

		/**
		 * $core.
		 *
		 * @since 2.3.3
		 *
		 * @var Alg_WC_Left_To_Free_Shipping_Core
		 */
		public $core;

		/**
		 * $modules.
		 *
		 * @since 3.0.0
		 *
		 * @var array
		 */
		public $modules = array();

		/**
		 * $extras.
		 *
		 * @since 3.0.0
		 *
		 * @var Alg_WC_Left_To_Free_Shipping_Extras
		 */
		public $extras;

		/**
		 * Main Alg_WC_Left_To_Free_Shipping Instance
		 *
		 * Ensures only one instance of Alg_WC_Left_To_Free_Shipping is loaded or can be loaded.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 * @static
		 * @return  Alg_WC_Left_To_Free_Shipping - Main instance
		 */
		public static function instance() {
			if ( is_null( self::$_instance ) ) {
				self::$_instance = new self();
			}
			return self::$_instance;
		}

		/**
		 * add_cross_selling_library.
		 *
		 * @version 2.4.4
		 * @since   2.4.4
		 *
		 * @return void
		 */
		function add_cross_selling_library(){
			if ( ! is_admin() ) {
				return;
			}
			// Cross-selling library.
			$cross_selling = new \WPFactory\WPFactory_Cross_Selling\WPFactory_Cross_Selling();
			$cross_selling->setup( array( 'plugin_file_path'   => $this->get_filesystem_path() ) );
			$cross_selling->init();
		}

		/**
		 * move_wc_settings_tab_to_wpfactory_submenu.
		 *
		 * @version 2.4.8
		 * @since   2.4.4
		 *
		 * @return void
		 */
		function move_wc_settings_tab_to_wpfactory_menu() {
			if ( ! is_admin() || null !== $this->get_module( 'admin' ) ) {
				return; // The plugin's own screen (admin module) adds the WPFactory menu item.
			}
			// WC Settings tab as WPFactory submenu item.
			$wpf_admin_menu = \WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();
			$wpf_admin_menu->move_wc_settings_tab_to_wpfactory_menu( array(
				'wc_settings_tab_id' => 'alg_wc_left_to_free_shipping',
				'menu_title'         => __( 'Left for Free Shipping', 'amount-left-free-shipping-woocommerce' ),
				'page_title'         => __( 'Free Shipping Bar: Amount Left for Free Shipping for WooCommerce', 'amount-left-free-shipping-woocommerce' ),
				'plugin_icon'        => array(
					'get_url_method'    => 'wporg_plugins_api',
					'wporg_plugin_slug' => 'amount-left-free-shipping-woocommerce',
					'style'             => 'margin-left:-4px',
				)
			) );
		}

		/**
		 * Initializer.
		 *
		 * @version 2.5.6
		 * @since   1.0.0
		 * @access  public
		 */
		function init() {

			// Adds cross-selling library.
			add_action( 'init', array( $this, 'add_cross_selling_library' ) );

			// Move WC Settings tab to WPFactory menu.
			add_action( 'init', array( $this, 'move_wc_settings_tab_to_wpfactory_menu' ) );

			// Mini cart, checkout, notices, sticky bar, live refresh, hide rules: free since 3.0.0 (were Pro). Loaded
			// before the Pro class and the core so hooks keep the 2.5.7 order.
			$this->extras = require_once( 'class-alg-wc-alfs-extras.php' );

			// Pro
			if ( 'left-to-free-shipping-for-woocommerce-pro.php' === basename( $this->get_filesystem_path() ) ) {
				require_once( 'pro/class-alg-wc-alfs-pro.php' );
			}

			// Adds compatibility with HPOS.
			add_action( 'before_woocommerce_init', function () {
				$this->declare_compatibility_with_hpos( $this->get_filesystem_path() );
				if ( ! empty( $this->get_free_version_filesystem_path() ) ) {
					$this->declare_compatibility_with_hpos( $this->get_free_version_filesystem_path() );
				}
			} );

			// Include required files
			$this->includes();

			// Admin
			if ( is_admin() ) {
				$this->admin();
			}
		}

		/**
		 * Include required core files used in admin and on the frontend.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 */
		function includes() {
			// Functions
			require_once( 'alg-wc-alfs-functions.php' );
			// Widget
			require_once( 'class-alg-wc-widget-alfs.php' );
			// Core
			$this->core = require_once( 'class-alg-wc-alfs-core.php' );
			// Modules (each file returns its instance and adds its own hooks).
			foreach ( array(
				'status' => 'class-alg-wc-alfs-status.php',
				'blocks' => 'class-alg-wc-alfs-blocks.php',
				'design' => 'class-alg-wc-alfs-design.php',
				'ai'     => 'ai/class-alg-wc-alfs-ai.php',
				'admin'  => 'admin/class-alg-wc-alfs-admin.php',
				'places' => 'class-alg-wc-alfs-places-preview.php',
			) as $module => $file ) {
				if ( file_exists( __DIR__ . '/' . $file ) ) {
					$this->modules[ $module ] = require_once( __DIR__ . '/' . $file );
				}
			}
		}

		/**
		 * get_module.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param   string $module Module key: status, blocks, design, ai, admin.
		 *
		 * @return  object|null
		 */
		function get_module( $module ) {
			return ( isset( $this->modules[ $module ] ) && is_object( $this->modules[ $module ] ) ? $this->modules[ $module ] : null );
		}

		/**
		 * admin.
		 *
		 * @version 2.3.0
		 * @since   1.3.0
		 */
		function admin() {
			// Action links
			add_filter( 'plugin_action_links_' . plugin_basename( $this->get_filesystem_path() ), array( $this, 'action_links' ) );
			// Settings
			add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_woocommerce_settings_tab' ) );
			// Version update
			if ( get_option( 'alg_wc_left_to_free_shipping_version', '' ) !== $this->version ) {
				add_action( 'admin_init', array( $this, 'version_updated' ) );
			}
		}

		/**
		 * Show action links on the plugin screen.
		 *
		 * @version 1.4.7
		 * @since   1.0.0
		 * @param   mixed $links
		 * @return  array
		 */
		function action_links( $links ) {
			$custom_links = array();
			$custom_links[] = '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=alg_wc_left_to_free_shipping' ) . '">' . __( 'Settings', 'amount-left-free-shipping-woocommerce' ) . '</a>';
			if ( 'left-to-free-shipping-for-woocommerce.php' === basename( $this->get_filesystem_path() ) ) {
				$custom_links[] = '<a target="_blank" style="font-weight: bold; color: green;" href="https://wpfactory.com/item/amount-left-free-shipping-woocommerce/">' .
				                  __( 'Go Pro', 'amount-left-free-shipping-woocommerce' ) . '</a>';
			}
			return array_merge( $custom_links, $links );
		}

		/**
		 * Add Amount Left for Free Shipping settings tab to WooCommerce settings.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 */
		function add_woocommerce_settings_tab( $settings ) {
			$settings[] = require_once( 'settings/class-alg-wc-settings-alfs.php' );
			return $settings;
		}

		/**
		 * version_updated.
		 *
		 * @version 1.3.0
		 * @since   1.2.0
		 */
		function version_updated() {
			if ( '' === (string) get_option( 'alg_wc_left_to_free_shipping_version', '' ) ) {
				$this->maybe_set_first_run_defaults();
			}
			// Update version
			update_option( 'alg_wc_left_to_free_shipping_version', $this->version );
		}

		/**
		 * maybe_set_first_run_defaults.
		 *
		 * Fresh installs only (no version stored and no saved setting): the bar starts in the cart and the mini cart
		 * with the "Line" look, so the merchant sees a result without settings. Existing stores never get here
		 * (2.5.7 and older store the version on the first admin page load), so their output stays the same.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		function maybe_set_first_run_defaults() {
			global $wpdb;
			$saved = (int) $wpdb->get_var( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- runs once, on the first admin page load of a fresh install.
				"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND option_name <> %s",
				$wpdb->esc_like( 'alg_wc_left_to_free_shipping_' ) . '%',
				'alg_wc_left_to_free_shipping_version'
			) );
			if ( $saved > 0 ) {
				return;
			}
			/* translators: %s: Amount left placeholder, keep it as is. */
			$text = sprintf( __( 'Add %s more for free shipping', 'amount-left-free-shipping-woocommerce' ), '%amount_left_for_free_shipping%' );
			$defaults = array(
				'info_enabled_cart'      => 'yes',
				'info_content_cart'      => $text,
				'info_enabled_mini_cart' => 'yes',
				'info_content_mini_cart' => $text,
				'design_preset'          => 'line',
				'first_run'              => 'yes',
			);
			foreach ( $defaults as $key => $value ) {
				add_option( 'alg_wc_left_to_free_shipping_' . $key, $value );
			}
		}

		/**
		 * Get the plugin url.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 * @return  string
		 */
		function plugin_url() {
			return untrailingslashit( plugin_dir_url( $this->get_filesystem_path() ) );
		}

		/**
		 * Get the plugin path.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 * @return  string
		 */
		function plugin_path() {
			return untrailingslashit( plugin_dir_path( $this->get_filesystem_path() ) );
		}

		/**
		 * get_filesystem_path.
		 *
		 * @version 3.0.3
		 * @since   2.4.3
		 *
		 * @return string
		 */
		function get_filesystem_path() {
			return $this->file_system_path;
		}

		/**
		 * set_filesystem_path.
		 *
		 * @version 3.0.3
		 * @since   3.0.3
		 *
		 * @param   mixed  $file_system_path
		 */
		public function set_filesystem_path( $file_system_path ) {
			$this->file_system_path = $file_system_path;
		}

		/**
		 * get_free_version_filesystem_path.
		 *
		 * @version 3.0.3
		 * @since   3.0.3
		 *
		 * @return mixed
		 */
		public function get_free_version_filesystem_path() {
			return $this->free_version_file_system_path;
		}

		/**
		 * set_free_version_filesystem_path.
		 *
		 * @version 3.0.3
		 * @since   3.0.3
		 *
		 * @param   mixed  $free_version_file_system_path
		 */
		public function set_free_version_filesystem_path( $free_version_file_system_path ) {
			$this->free_version_file_system_path = $free_version_file_system_path;
		}

		/**
		 * Declare compatibility with custom order tables for WooCommerce.
		 *
		 * @version 2.3.0
		 * @since   2.3.0
		 *
		 * @param $filesystem_path
		 *
		 * @return void
		 * @link    https://github.com/woocommerce/woocommerce/wiki/High-Performance-Order-Storage-Upgrade-Recipe-Book#declaring-extension-incompatibility
		 *
		 */
		function declare_compatibility_with_hpos( $filesystem_path ) {
			if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', $filesystem_path, true );
			}
		}

	}

endif;
