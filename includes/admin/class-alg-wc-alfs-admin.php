<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin screen.
 *
 * The plugin's own screen "Free Shipping Bar" under the WPFactory menu (page slug `alfs`, views by `&view=`). It
 * replaces the WooCommerce settings tab: same option keys and stored formats, plain words, every choice saved on change
 * through REST (`alfs/v1/settings`), a plain form post when JavaScript is off.
 *
 * Contract for other modules: views through the `alg_wc_alfs_admin_views` filter; actions
 * `alg_wc_alfs_admin_header_right`, `alg_wc_alfs_admin_status_cards`, `alg_wc_alfs_admin_messages_actions`,
 * `alg_wc_alfs_admin_amounts_actions`, `alg_wc_alfs_admin_design_fields`; helpers `card_open()`, `card_close()`,
 * `button()`; `window.alfsAdmin` on the page.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-alg-wc-alfs-admin-settings.php';
require_once __DIR__ . '/class-alg-wc-alfs-admin-rest.php';

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Admin' ) ) :

class Alg_WC_Left_To_Free_Shipping_Admin {

	/**
	 * Page slug.
	 */
	const SLUG = 'alfs';

	/**
	 * The old WooCommerce settings tab id.
	 */
	const OLD_TAB = 'alg_wc_left_to_free_shipping';

	/**
	 * Capability.
	 */
	const CAP = 'manage_woocommerce';

	/**
	 * Pro page (the Pro badges and "Unlock with Pro" link here).
	 */
	const PRO_URL = 'https://wpfactory.com/item/amount-left-free-shipping-woocommerce/';

	/**
	 * Page hook suffix.
	 *
	 * @var string
	 */
	public $hook = '';

	/**
	 * Settings store.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_Admin_Settings
	 */
	public $settings;

	/**
	 * REST routes.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_Admin_Rest
	 */
	public $rest;

	/**
	 * Keys rendered on the current page.
	 *
	 * @var array
	 */
	protected $rendered = array();

	/**
	 * Instance.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_Admin|null
	 */
	protected static $instance = null;

	/**
	 * Open card tags.
	 *
	 * @var array
	 */
	protected static $cards = array();

	/**
	 * Id counter.
	 *
	 * @var int
	 */
	protected static $uid = 0;

	/**
	 * Constructor.
	 *
	 * Runs on `plugins_loaded` in admin and on the front: only adds hooks.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function __construct() {
		self::$instance = $this;
		$this->settings = new Alg_WC_Left_To_Free_Shipping_Admin_Settings();
		$this->rest     = new Alg_WC_Left_To_Free_Shipping_Admin_Rest( $this->settings );
		add_action( 'rest_api_init', array( $this->rest, 'register_routes' ) );
		if ( is_admin() ) {
			if ( class_exists( '\WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu' ) ) {
				\WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance(); // Creates the shared WPFactory menu (admin_menu, priority 9).
			}
			add_action( 'admin_menu', array( $this, 'add_menu' ), 30 );
			add_action( 'admin_init', array( $this, 'admin_init' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		}
	}

	/**
	 * instance.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return Alg_WC_Left_To_Free_Shipping_Admin|null
	 */
	public static function instance() {
		return self::$instance;
	}

	/**
	 * add_menu.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function add_menu() {
		$parent = 'woocommerce';
		if ( class_exists( '\WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu' ) ) {
			$parent = \WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance()->get_menu_slug();
		}
		$this->hook = (string) add_submenu_page(
			$parent,
			__( 'Free Shipping Bar', 'amount-left-free-shipping-woocommerce' ),
			__( 'Free Shipping Bar', 'amount-left-free-shipping-woocommerce' ),
			self::CAP,
			self::SLUG,
			array( $this, 'render' ),
			30
		);
	}

	/**
	 * admin_init.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function admin_init() {
		$this->maybe_redirect_old_screen();
		add_filter( 'woocommerce_settings_tabs_array', array( $this, 'hide_old_tab' ), 999 );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'admin_post_alfs_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_alfs_reset', array( $this, 'handle_reset' ) );
		$alfs  = alg_wc_left_to_free_shipping();
		$files = array( $alfs->get_filesystem_path() );
		if ( method_exists( $alfs, 'get_free_version_filesystem_path' ) ) {
			$files[] = $alfs->get_free_version_filesystem_path();
		}
		foreach ( array_unique( array_filter( $files ) ) as $file ) {
			add_filter( 'plugin_action_links_' . plugin_basename( $file ), array( $this, 'action_links' ), 20 );
		}
	}

	/**
	 * is_screen.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	function is_screen() {
		return ( isset( $_GET['page'] ) && self::SLUG === $_GET['page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen check only.
	}

	/**
	 * maybe_redirect_old_screen.
	 *
	 * Old links `admin.php?page=wc-settings&tab=alg_wc_left_to_free_shipping[&section=X]` open the matching view.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function maybe_redirect_old_screen() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only redirect.
		if (
			! isset( $_GET['page'], $_GET['tab'] ) || 'wc-settings' !== $_GET['page'] || self::OLD_TAB !== $_GET['tab'] ||
			( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) ) ||
			wp_doing_ajax()
		) {
			return;
		}
		$section = ( isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '' );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$map  = array(
			''                  => 'status',
			'cart'              => 'places',
			'mini_cart'         => 'places',
			'checkout'          => 'places',
			'store_notice'      => 'places',
			'add_to_cart'       => 'places',
			'manual_min_amount' => 'amounts',
			'progress_bar'      => 'design',
			'advanced'          => 'rules',
			'compatibility'     => 'rules',
		);
		$view = ( isset( $map[ $section ] ) ? $map[ $section ] : 'status' );
		wp_safe_redirect( $this->url( $view ) );
		exit;
	}

	/**
	 * hide_old_tab.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param array $tabs WooCommerce settings tabs.
	 *
	 * @return array
	 */
	function hide_old_tab( $tabs ) {
		unset( $tabs[ self::OLD_TAB ] );
		return $tabs;
	}

	/**
	 * body_class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $classes Classes.
	 *
	 * @return string
	 */
	function body_class( $classes ) {
		return ( $this->is_screen() ? $classes . ' alfs-app-screen' : $classes );
	}

	/**
	 * action_links.
	 *
	 * Points the plugin row "Settings" link to this screen (the "Go Pro" link of free stays).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param array $links Links.
	 *
	 * @return array
	 */
	function action_links( $links ) {
		$link  = '<a href="' . esc_url( $this->url() ) . '">' . esc_html__( 'Settings', 'amount-left-free-shipping-woocommerce' ) . '</a>';
		$found = false;
		foreach ( (array) $links as $i => $html ) {
			if ( is_string( $html ) && false !== strpos( $html, 'tab=' . self::OLD_TAB ) ) {
				$links[ $i ] = $link;
				$found       = true;
			}
		}
		if ( ! $found ) {
			array_unshift( $links, $link );
		}
		return $links;
	}

	/**
	 * url.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $view View id.
	 * @param array  $args Extra query args.
	 *
	 * @return string
	 */
	public function url( $view = '', $args = array() ) {
		$query = array( 'page' => self::SLUG );
		if ( '' !== $view ) {
			$query['view'] = $view;
		}
		return add_query_arg( array_merge( $query, $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * views.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array View id => array( label, render (callable or null), pro (bool) ).
	 */
	public function views() {
		$views = array(
			'status'   => array( 'label' => __( 'Status', 'amount-left-free-shipping-woocommerce' ) ),
			'places'   => array( 'label' => __( 'Where to show', 'amount-left-free-shipping-woocommerce' ) ),
			'messages' => array( 'label' => __( 'Messages', 'amount-left-free-shipping-woocommerce' ) ),
			'design'   => array( 'label' => __( 'Design', 'amount-left-free-shipping-woocommerce' ) ),
			'amounts'  => array( 'label' => __( 'Amounts', 'amount-left-free-shipping-woocommerce' ) ),
			'rules'    => array( 'label' => __( 'Rules', 'amount-left-free-shipping-woocommerce' ) ),
		);
		foreach ( $views as $id => $view ) {
			$views[ $id ] = array_merge( $view, array( 'render' => null, 'pro' => false, 'core' => true ) );
		}
		/**
		 * Extra admin views (Pro): view id => array( 'label' => ..., 'render' => callable, 'pro' => true ). The callable
		 * prints the page content (page head and cards) inside the screen.
		 *
		 * @since 3.0.0
		 */
		$extra = apply_filters( 'alg_wc_alfs_admin_views', array() );
		foreach ( (array) $extra as $id => $view ) {
			$id = sanitize_key( $id );
			if ( '' === $id || isset( $views[ $id ] ) || 'pro' === $id || ! is_array( $view ) || empty( $view['label'] ) || empty( $view['render'] ) || ! is_callable( $view['render'] ) ) {
				continue;
			}
			$views[ $id ] = array(
				'label'  => (string) $view['label'],
				'render' => $view['render'],
				'pro'    => ! empty( $view['pro'] ),
				'core'   => false,
			);
		}
		if ( ! $this->settings->is_pro() ) {
			$views['pro'] = array(
				'label'  => __( 'What Pro adds', 'amount-left-free-shipping-woocommerce' ),
				'render' => null,
				'pro'    => false,
				'core'   => true,
			);
		}
		return $views;
	}

	/**
	 * current_view.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string
	 */
	public function current_view() {
		$view = ( isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'status' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation.
		return ( array_key_exists( $view, $this->views() ) ? $view : 'status' );
	}

	/**
	 * enqueue.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $hook Hook suffix.
	 */
	function enqueue( $hook ) {
		if ( ! $this->is_screen() && ( '' === $this->hook || $hook !== $this->hook ) ) {
			return;
		}
		$alfs = alg_wc_left_to_free_shipping();
		$ver  = $alfs->version;
		$url  = $alfs->plugin_url();
		$path = $alfs->plugin_path();
		$css  = $path . '/assets/css/admin-ui.css';
		$js   = $path . '/assets/js/admin-ui.js';
		if ( function_exists( 'WC' ) && file_exists( WC()->plugin_path() . '/assets/css/select2.css' ) ) {
			wp_register_style( 'alfs-select2', WC()->plugin_url() . '/assets/css/select2.css', array(), WC()->version );
		}
		wp_enqueue_style( 'alfs-admin-ui', $url . '/assets/css/admin-ui.css', ( wp_style_is( 'alfs-select2', 'registered' ) ? array( 'alfs-select2' ) : array() ), ( file_exists( $css ) ? $ver . '.' . filemtime( $css ) : $ver ) );
		// Data for every script on the page, printed in the head.
		wp_register_script( 'alfs-admin-data', false, array(), $ver, false );
		wp_enqueue_script( 'alfs-admin-data' );
		wp_add_inline_script( 'alfs-admin-data', 'window.alfsAdmin = ' . wp_json_encode( $this->js_data() ) . ';', 'before' );
		$deps = array( 'jquery', 'alfs-admin-data' );
		if ( wp_script_is( 'selectWoo', 'registered' ) ) {
			$deps[] = 'selectWoo';
		}
		wp_enqueue_script( 'alfs-admin-ui', $url . '/assets/js/admin-ui.js', $deps, ( file_exists( $js ) ? $ver . '.' . filemtime( $js ) : $ver ), true );
	}

	/**
	 * js_data.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array
	 */
	function js_data() {
		$data = array(
			'rest'   => esc_url_raw( rest_url( 'alfs/v1/' ) ),
			'nonce'  => wp_create_nonce( 'wp_rest' ),
			'view'   => $this->current_view(),
			'url'    => $this->url(),
			'isPro'  => $this->settings->is_pro(),
			'tags'   => $this->placeholders(),
			'price'  => array(
				'symbol'   => ( function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '' ),
				'format'   => ( function_exists( 'get_woocommerce_price_format' ) ? html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ) : '%1$s%2$s' ),
				'decimals' => ( function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2 ),
				'dec'      => ( function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.' ),
				'thou'     => ( function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',' ),
			),
			'i18n'   => array(
				'saved'      => __( 'Saved', 'amount-left-free-shipping-woocommerce' ),
				'saving'     => __( 'Saving', 'amount-left-free-shipping-woocommerce' ),
				'notSaved'   => __( 'Not saved', 'amount-left-free-shipping-woocommerce' ),
				'nothing'    => __( 'Nothing to save', 'amount-left-free-shipping-woocommerce' ),
				'on'         => __( 'On', 'amount-left-free-shipping-woocommerce' ),
				'off'        => __( 'Off', 'amount-left-free-shipping-woocommerce' ),
				'copied'     => __( 'Copied', 'amount-left-free-shipping-woocommerce' ),
				'copyFailed' => __( 'Select the text and copy it', 'amount-left-free-shipping-woocommerce' ),
				'resetDone'  => __( 'Every setting is back to its default', 'amount-left-free-shipping-woocommerce' ),
				'error'      => __( 'Something went wrong. Reload the page and try again.', 'amount-left-free-shipping-woocommerce' ),
				/* translators: %s: Contrast ratio, for example 4.5. */
				'contrastOk' => __( 'Text on background %s to 1: easy to read', 'amount-left-free-shipping-woocommerce' ),
				/* translators: %s: Contrast ratio, for example 3.1. */
				'contrastLo' => __( 'Text on background %s to 1: hard to read, aim for 4.5 or more', 'amount-left-free-shipping-woocommerce' ),
				'useAbove'   => __( 'Use the amount above', 'amount-left-free-shipping-woocommerce' ),
				/* translators: %s: Customer group, for example "Customer, Euro (EUR)". */
				'amountFor'  => __( 'Amount for %s', 'amount-left-free-shipping-woocommerce' ),
				'notUsed'    => __( 'Not used now: one of its groups is not picked below', 'amount-left-free-shipping-woocommerce' ),
				'remove'     => __( 'Remove', 'amount-left-free-shipping-woocommerce' ),
				'everyone'   => __( 'Everyone', 'amount-left-free-shipping-woocommerce' ),
				// Where to show: preview of the store's own pages.
				'pvLoadingCart'     => __( 'Loading your cart page', 'amount-left-free-shipping-woocommerce' ),
				'pvLoadingCheckout' => __( 'Loading your checkout page', 'amount-left-free-shipping-woocommerce' ),
				'pvBlocked'         => __( 'The page did not load here. Use "Open full size" below to see it.', 'amount-left-free-shipping-woocommerce' ),
				'pvTags'            => __( 'Blue tags mark every place the bar can go. Click a tag to move the bar there.', 'amount-left-free-shipping-woocommerce' ),
				'pvTagsMissing'     => __( 'Blue tags mark every place the bar can go. Click a tag to move the bar there. Places your theme leaves out are marked in the list.', 'amount-left-free-shipping-woocommerce' ),
				'pvNone'            => __( 'No places found on this page: your theme or page builder builds its own page. Add the bar with the shortcode instead.', 'amount-left-free-shipping-woocommerce' ),
				'pvBlockCart'       => __( 'Your cart page uses the Cart block: the bar shows in its order summary.', 'amount-left-free-shipping-woocommerce' ),
				'pvBlockCheckout'   => __( 'Your checkout page uses the Checkout block: the bar shows in its order summary.', 'amount-left-free-shipping-woocommerce' ),
				'pvEmpty'           => __( 'Your shop has no product the preview can use. Add a product to your cart, then open this page again.', 'amount-left-free-shipping-woocommerce' ),
				'pvMissingCart'     => __( '(not on your cart page)', 'amount-left-free-shipping-woocommerce' ),
				'pvMissingCheckout' => __( '(not on your checkout page)', 'amount-left-free-shipping-woocommerce' ),
				'pvWarnCart'        => __( 'Shoppers do not see the bar now: this place is not on your cart page. Pick one of the blue tags.', 'amount-left-free-shipping-woocommerce' ),
				'pvWarnCheckout'    => __( 'Shoppers do not see the bar now: this place is not on your checkout page. Pick one of the blue tags.', 'amount-left-free-shipping-woocommerce' ),
			),
		);
		/**
		 * Data in `window.alfsAdmin` (scripts of other modules may read it).
		 *
		 * @since 3.0.0
		 */
		return apply_filters( 'alg_wc_alfs_admin_js_data', $data );
	}

	/**
	 * render.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function render() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'amount-left-free-shipping-woocommerce' ) );
		}
		$views = $this->views();
		$view  = $this->current_view();
		echo '<div class="alfs-app" id="alfs-app" data-view="' . esc_attr( $view ) . '">';
		$this->render_topbar( $views, $view );
		echo '<div class="page" id="alfs-page">';
		echo '<hr class="wp-header-end">';
		$this->render_notice();
		if ( ! empty( $views[ $view ]['core'] ) ) {
			$file = __DIR__ . '/views/view-' . $view . '.php';
			if ( file_exists( $file ) ) {
				$admin    = $this;
				$settings = $this->settings;
				include $file;
			}
		} elseif ( ! empty( $views[ $view ]['render'] ) ) {
			call_user_func( $views[ $view ]['render'] );
		}
		echo '</div>';
		echo '<div class="alfs-toast" id="alfs-toast" role="status" aria-live="polite" hidden></div>';
		echo '</div>';
	}

	/**
	 * render_topbar.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param array  $views Views.
	 * @param string $view  Current view.
	 */
	function render_topbar( $views, $view ) {
		$pro = $this->settings->is_pro();
		?>
		<header class="topbar">
			<div class="topbar-row">
				<img class="brand-mark" src="<?php echo esc_url( alg_wc_left_to_free_shipping()->plugin_url() . '/assets/img/icon.svg' ); ?>" width="40" height="40" alt="">
				<div class="brand">
					<span class="brand-name"><?php echo esc_html( $pro ? __( 'Free Shipping Bar Pro', 'amount-left-free-shipping-woocommerce' ) : __( 'Free Shipping Bar', 'amount-left-free-shipping-woocommerce' ) ); ?></span>
					<span class="brand-version">
						<?php
						/* translators: %s: Plugin version number. */
						echo esc_html( sprintf( __( 'Version %s', 'amount-left-free-shipping-woocommerce' ), alg_wc_left_to_free_shipping()->version ) );
						?>
					</span>
				</div>
				<div class="top-right">
					<?php do_action( 'alg_wc_alfs_admin_header_right' ); ?>
					<a href="https://wpfactory.com/docs/amount-left-free-shipping-woocommerce/" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'amount-left-free-shipping-woocommerce' ); ?></a>
					<a href="https://wpfactory.com/contact-us/" target="_blank" rel="noopener"><?php esc_html_e( 'Support', 'amount-left-free-shipping-woocommerce' ); ?></a>
				</div>
			</div>
			<nav class="nav" aria-label="<?php esc_attr_e( 'Free Shipping Bar sections', 'amount-left-free-shipping-woocommerce' ); ?>">
				<?php foreach ( $views as $id => $v ) : ?>
					<a href="<?php echo esc_url( $this->url( $id ) ); ?>"<?php echo ( $id === $view ? ' class="on" aria-current="page"' : '' ); ?>>
						<?php echo esc_html( $v['label'] ); ?>
						<?php if ( ! empty( $v['pro'] ) && ! $pro ) : ?>
							<?php echo self::pro_badge( false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pro_badge(). ?>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</nav>
		</header>
		<?php
	}

	/**
	 * render_notice.
	 *
	 * Result of a form post (JavaScript off).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function render_notice() {
		$notice = ( isset( $_GET['alfs-notice'] ) ? sanitize_key( wp_unslash( $_GET['alfs-notice'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- message only.
		$texts  = array(
			'saved'  => array( 'ok', __( 'Saved.', 'amount-left-free-shipping-woocommerce' ) ),
			'errors' => array( 'warn', __( 'Some values were not saved. Check the fields and try again.', 'amount-left-free-shipping-woocommerce' ) ),
			'reset'  => array( 'ok', __( 'Every setting is back to its default.', 'amount-left-free-shipping-woocommerce' ) ),
		);
		if ( isset( $texts[ $notice ] ) ) {
			echo '<div class="banner banner-' . esc_attr( $texts[ $notice ][0] ) . ' alfs-notice" role="status"><span>' . esc_html( $texts[ $notice ][1] ) . '</span></div>';
		}
	}

	/**
	 * form_open.
	 *
	 * A plain form around a view's own cards, so the page also saves with JavaScript off.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $view View id.
	 */
	public function form_open( $view ) {
		echo '<form class="alfs-form stack" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="alfs_save">';
		echo '<input type="hidden" name="view" value="' . esc_attr( $view ) . '">';
		wp_nonce_field( 'alfs_save' );
	}

	/**
	 * form_close.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	public function form_close() {
		echo '<p class="alfs-nojs"><button type="submit" class="btn btn-primary">' . esc_html__( 'Save changes', 'amount-left-free-shipping-woocommerce' ) . '</button></p>';
		echo '</form>';
	}

	/**
	 * handle_save.
	 *
	 * Form post with JavaScript off: saves only values that differ from what the store uses now.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function handle_save() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'amount-left-free-shipping-woocommerce' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'alfs_save' );
		$view   = ( isset( $_POST['view'] ) ? sanitize_key( wp_unslash( $_POST['view'] ) ) : 'status' );
		$posted = ( isset( $_POST['alfs'] ) && is_array( $_POST['alfs'] ) ? wp_unslash( $_POST['alfs'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value goes through the settings sanitizer.
		$errors = 0;
		foreach ( $posted as $key => $value ) {
			$key   = (string) $key;
			$field = $this->settings->get_field( $key );
			if ( ! $field ) {
				continue;
			}
			$pairs = array( $key => $value );
			if ( 'amounts' === $field['type'] ) {
				$pairs = array();
				foreach ( (array) $value as $sub => $v ) {
					$pairs[ $key . '[' . $sub . ']' ] = $v;
				}
			}
			foreach ( $pairs as $k => $v ) {
				$clean = $this->settings->sanitize( $k, $v );
				if ( is_wp_error( $clean ) ) {
					$errors++;
				} elseif ( ! $this->settings->is_unchanged( $k, $clean ) ) {
					$this->settings->save( $k, $v );
				}
			}
		}
		wp_safe_redirect( $this->url( $view, array( 'alfs-notice' => ( $errors ? 'errors' : 'saved' ) ) ) );
		exit;
	}

	/**
	 * handle_reset.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function handle_reset() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'amount-left-free-shipping-woocommerce' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'alfs_reset', 'alfs_reset_nonce' );
		if ( ! empty( $_POST['alfs_reset_confirm'] ) ) {
			$this->settings->reset_all();
		}
		wp_safe_redirect( $this->url( 'rules', array( 'alfs-notice' => ( ! empty( $_POST['alfs_reset_confirm'] ) ? 'reset' : 'errors' ) ) ) );
		exit;
	}

	// ------------------------------------------------------------------------------------------------------------------
	// Helpers for every module.
	// ------------------------------------------------------------------------------------------------------------------

	/**
	 * uid.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $prefix Prefix.
	 *
	 * @return string
	 */
	public static function uid( $prefix = 'alfs' ) {
		self::$uid++;
		return $prefix . '-' . self::$uid;
	}

	/**
	 * attrs.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param array $attrs Attribute name => value.
	 *
	 * @return string Escaped attributes, each with a leading space.
	 */
	public static function attrs( $attrs ) {
		$html = '';
		foreach ( (array) $attrs as $name => $value ) {
			$name = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $name ) );
			if ( '' !== $name ) {
				$html .= ' ' . $name . '="' . esc_attr( (string) $value ) . '"';
			}
		}
		return $html;
	}

	/**
	 * card_open.
	 *
	 * Prints the start of a card. Close it with card_close().
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $title Card title (plain text) or ''.
	 * @param array  $args  id, class, actions (HTML for the head's right side, escaped by the caller), tag (section|div),
	 *                      collapsed (bool: a closed details element), chip (array( text, ok|warn|bad|info|neutral )),
	 *                      attrs (array of extra attributes), hidden (bool), pro (bool: a section that is all Pro, in free:
	 *                      tinted, with a Pro badge and an "Unlock with Pro" button).
	 */
	public static function card_open( $title = '', $args = array() ) {
		$args = wp_parse_args( $args, array(
			'id'        => '',
			'class'     => '',
			'actions'   => '',
			'tag'       => 'section',
			'collapsed' => false,
			'chip'      => array(),
			'attrs'     => array(),
			'hidden'    => false,
			'pro'       => false,
		) );
		if ( $args['pro'] ) {
			$args['class']  .= ' is-pro';
			$args['actions'] = self::get_button( __( 'Unlock with Pro', 'amount-left-free-shipping-woocommerce' ), array(
				'kind'  => 'secondary',
				'size'  => 'sm',
				'href'  => self::PRO_URL,
				'attrs' => array(
					'target' => '_blank',
					'rel'    => 'noopener',
				),
			) ) . $args['actions'];
		}
		$extra = self::attrs( $args['attrs'] ) . ( $args['hidden'] ? ' hidden' : '' );
		$tag  = ( in_array( $args['tag'], array( 'section', 'div' ), true ) ? $args['tag'] : 'section' );
		$id   = ( '' !== $args['id'] ? $args['id'] : self::uid( 'alfs-card' ) );
		if ( $args['collapsed'] ) {
			self::$cards[] = 'details';
			echo '<details class="card card-more ' . esc_attr( $args['class'] ) . '" id="' . esc_attr( $id ) . '"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in attrs().
			echo '<summary class="card-head"><h2 class="card-title">' . esc_html( $title ) . '</h2><span class="more-icon" aria-hidden="true"></span></summary>';
			return;
		}
		self::$cards[] = $tag;
		echo '<' . esc_attr( $tag ) . ' class="card ' . esc_attr( $args['class'] ) . '" id="' . esc_attr( $id ) . '"' . ( '' !== $title ? ' aria-labelledby="' . esc_attr( $id ) . '-title"' : '' ) . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in attrs().
		if ( '' !== $title || '' !== $args['actions'] || ! empty( $args['chip'] ) ) {
			echo '<div class="card-head">';
			if ( '' !== $title ) {
				echo '<h2 class="card-title" id="' . esc_attr( $id ) . '-title">' . esc_html( $title ) . ( $args['pro'] ? self::pro_badge( false ) : '' ) . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pro_badge().
			}
			if ( ! empty( $args['chip'] ) ) {
				echo self::chip( $args['chip'][0], ( isset( $args['chip'][1] ) ? $args['chip'][1] : 'neutral' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in chip().
			}
			if ( '' !== $args['actions'] ) {
				echo '<div class="card-actions">' . $args['actions'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- caller escapes.
			}
			echo '</div>';
		}
	}

	/**
	 * card_close.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $footer Footer HTML (escaped by the caller) or ''.
	 */
	public static function card_close( $footer = '' ) {
		if ( '' !== $footer ) {
			echo '<div class="card-foot">' . $footer . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- caller escapes.
		}
		$tag = array_pop( self::$cards );
		echo '</' . esc_attr( $tag ? $tag : 'section' ) . '>';
	}

	/**
	 * button.
	 *
	 * Prints a button (or a link styled as one). Pass 'echo' => false to get the HTML instead.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $label Label (plain text).
	 * @param array  $args  kind (primary|secondary|text|danger), size (''|sm), href, type (button|submit), id, class,
	 *                      icon (''|ai), attrs (array of attributes), echo (bool, default true).
	 *
	 * @return string HTML when 'echo' is false, else ''.
	 */
	public static function button( $label, $args = array() ) {
		$html = self::get_button( $label, $args );
		if ( isset( $args['echo'] ) && false === $args['echo'] ) {
			return $html;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in get_button().
		return '';
	}

	/**
	 * get_button.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $label Label.
	 * @param array  $args  See button().
	 *
	 * @return string
	 */
	public static function get_button( $label, $args = array() ) {
		$args    = wp_parse_args( $args, array(
			'kind'  => 'secondary',
			'size'  => '',
			'href'  => '',
			'type'  => 'button',
			'id'    => '',
			'class' => '',
			'icon'  => '',
			'attrs' => array(),
		) );
		$kind    = ( in_array( $args['kind'], array( 'primary', 'secondary', 'text', 'danger' ), true ) ? $args['kind'] : 'secondary' );
		$classes = array( 'btn', 'btn-' . $kind );
		if ( 'sm' === $args['size'] ) {
			$classes[] = 'btn-sm';
		}
		if ( 'ai' === $args['icon'] ) {
			$classes[] = 'ai';
		}
		if ( '' !== $args['class'] ) {
			$classes[] = $args['class'];
		}
		$attrs = '';
		if ( '' !== $args['id'] ) {
			$attrs .= ' id="' . esc_attr( $args['id'] ) . '"';
		}
		foreach ( (array) $args['attrs'] as $name => $value ) {
			$attrs .= ' ' . esc_attr( $name ) . '="' . esc_attr( $value ) . '"';
		}
		$icon = ( 'ai' === $args['icon'] ? '<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2l2.2 6.3L20 10l-5.8 1.7L12 18l-2.2-6.3L4 10l5.8-1.7z"/></svg>' : '' );
		if ( '' !== $args['href'] ) {
			return '<a class="' . esc_attr( implode( ' ', $classes ) ) . '" href="' . esc_url( $args['href'] ) . '"' . $attrs . '>' . $icon . esc_html( $label ) . '</a>';
		}
		return '<button type="' . esc_attr( 'submit' === $args['type'] ? 'submit' : 'button' ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $attrs . '>' . $icon . esc_html( $label ) . '</button>';
	}

	/**
	 * chip.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $text Text.
	 * @param string $kind ok|warn|bad|info|neutral.
	 *
	 * @return string
	 */
	public static function chip( $text, $kind = 'neutral' ) {
		$kind = ( in_array( $kind, array( 'ok', 'warn', 'bad', 'info', 'neutral' ), true ) ? $kind : 'neutral' );
		return '<span class="chip chip-' . esc_attr( $kind ) . '">' . esc_html( $text ) . '</span>';
	}

	/**
	 * page_head.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $eyebrow Small text above the title.
	 * @param string $title   Title.
	 * @param string $lead    Lead text or ''.
	 * @param string $actions Action name to fire on the right side, or ''.
	 * @param string $buttons Buttons HTML (escaped by the caller) or ''.
	 */
	public function page_head( $eyebrow, $title, $lead = '', $actions = '', $buttons = '' ) {
		echo '<div class="page-head"><div>';
		echo '<div class="eyebrow">' . esc_html( $eyebrow ) . '</div>';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		if ( '' !== $lead ) {
			echo '<p class="lead">' . esc_html( $lead ) . '</p>';
		}
		echo '</div>';
		if ( '' !== $actions || '' !== $buttons ) {
			echo '<div class="head-actions">';
			echo $buttons; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- caller escapes.
			if ( '' !== $actions ) {
				do_action( $actions ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- contract names.
			}
			echo '</div>';
		}
		echo '</div>';
	}

	// ------------------------------------------------------------------------------------------------------------------
	// Fields.
	// ------------------------------------------------------------------------------------------------------------------

	/**
	 * field_id.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Key.
	 *
	 * @return string
	 */
	public function field_id( $key ) {
		return 'alfs-f-' . substr( md5( $key ), 0, 6 ) . '-' . sanitize_html_class( preg_replace( '/[^A-Za-z0-9_]+/', '-', $key ) );
	}

	/**
	 * field_name.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Key.
	 *
	 * @return string
	 */
	public function field_name( $key ) {
		list( $base, $sub ) = $this->settings->parse_key( $key );
		return 'alfs[' . $base . ']' . ( null !== $sub ? '[' . $sub . ']' : '' );
	}

	/**
	 * rendered.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Keys rendered so far on this page.
	 */
	public function rendered() {
		return array_keys( $this->rendered );
	}

	/**
	 * has.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Key.
	 *
	 * @return bool True when the key can be saved here.
	 */
	public function has( $key ) {
		return null !== $this->settings->get_field( $key );
	}

	/**
	 * control.
	 *
	 * The input for one setting, wired for save on change (`data-alfs-key`).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key  Key without the prefix.
	 * @param array  $args control (switch|select|text|textarea|number|color|checks|multiselect|seg), choices, id,
	 *                     labelledby, describedby, aria_label, placeholder, rows, min, step, width, class, value,
	 *                     custom_label, inputmode.
	 *
	 * @return string HTML.
	 */
	public function control( $key, $args = array() ) {
		$field = $this->settings->get_field( $key );
		if ( ! $field ) {
			return '';
		}
		$args = wp_parse_args( $args, array(
			'control'      => '',
			'choices'      => null,
			'id'           => '',
			'labelledby'   => '',
			'describedby'  => '',
			'aria_label'   => '',
			'placeholder'  => '',
			'rows'         => 3,
			'min'          => null,
			'step'         => null,
			'width'        => '',
			'class'        => '',
			'value'        => null,
			'custom_label' => __( 'Custom place (kept from your old settings)', 'amount-left-free-shipping-woocommerce' ),
			'inputmode'    => '',
		) );
		list( $base ) = $this->settings->parse_key( $key );
		$this->rendered[ $base ] = true;
		$value   = ( null !== $args['value'] ? $args['value'] : $this->settings->get( $key ) );
		$id      = ( '' !== $args['id'] ? $args['id'] : $this->field_id( $key ) );
		$name    = $this->field_name( $key );
		$choices = ( is_array( $args['choices'] ) ? $args['choices'] : $field['choices'] );
		$control = $args['control'];
		if ( '' === $control ) {
			$defaults = array(
				'yesno'       => 'switch',
				'select'      => 'select',
				'multiselect' => ( count( $choices ) <= 10 ? 'checks' : 'multiselect' ),
				'color'       => 'color',
				'number'      => 'number',
				'amounts'     => 'number',
				'html'        => ( $field['textarea'] ? 'textarea' : 'text' ),
				'text'        => ( $field['textarea'] ? 'textarea' : 'text' ),
			);
			$control  = ( isset( $defaults[ $field['type'] ] ) ? $defaults[ $field['type'] ] : 'text' );
		}
		$aria = '';
		if ( '' !== $args['labelledby'] ) {
			$aria .= ' aria-labelledby="' . esc_attr( $args['labelledby'] ) . '"';
		}
		if ( '' !== $args['aria_label'] ) {
			$aria .= ' aria-label="' . esc_attr( $args['aria_label'] ) . '"';
		}
		if ( '' !== $args['describedby'] ) {
			$aria .= ' aria-describedby="' . esc_attr( $args['describedby'] ) . '"';
		}
		$data  = ' data-alfs-key="' . esc_attr( $key ) . '"';
		$style = ( '' !== $args['width'] ? ' style="max-width:' . esc_attr( $args['width'] ) . '"' : '' );
		switch ( $control ) {

			case 'switch':
				$on = ( 'yes' === $value );
				return '<input type="hidden" name="' . esc_attr( $name ) . '" value="no">' .
					'<label class="toggle"><input type="checkbox" class="toggle-input" role="switch" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="yes"' . checked( $on, true, false ) . $data . $aria . '>' .
					'<span class="switch" aria-hidden="true"></span><span class="state" aria-hidden="true">' . esc_html( $on ? __( 'On', 'amount-left-free-shipping-woocommerce' ) : __( 'Off', 'amount-left-free-shipping-woocommerce' ) ) . '</span></label>';

			case 'select':
				$html   = '<select class="select ' . esc_attr( $args['class'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $data . $aria . $style . '>';
				$found  = false;
				$option = function ( $k, $label ) use ( $value, &$found ) {
					$sel = ( (string) $k === (string) $value );
					if ( $sel ) {
						$found = true;
					}
					return '<option value="' . esc_attr( $k ) . '"' . selected( $sel, true, false ) . '>' . esc_html( wp_strip_all_tags( (string) $label ) ) . '</option>';
				};
				foreach ( $choices as $k => $label ) {
					if ( is_array( $label ) ) { // A group: label => choices.
						$html .= '<optgroup label="' . esc_attr( $k ) . '">';
						foreach ( $label as $k2 => $label2 ) {
							$html .= $option( $k2, $label2 );
						}
						$html .= '</optgroup>';
					} else {
						$html .= $option( $k, $label );
					}
				}
				if ( ! $found && is_scalar( $value ) && '' !== (string) $value ) {
					$html .= '<option value="' . esc_attr( $value ) . '" selected>' . esc_html( $args['custom_label'] ) . '</option>';
				}
				return $html . '</select>';

			case 'seg':
				$html = '<fieldset class="seg" id="' . esc_attr( $id ) . '"' . $data . ' data-alfs-radio' . $aria . '>';
				foreach ( $choices as $k => $label ) {
					$html .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( (string) $k, (string) $value, false ) . '><span>' . esc_html( $label ) . '</span></label>';
				}
				return $html . '</fieldset>';

			case 'checks':
				$value = array_map( 'strval', (array) $value );
				$html  = '<fieldset class="checks" id="' . esc_attr( $id ) . '"' . $data . ' data-alfs-multi' . $aria . '>';
				$html .= '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
				foreach ( $choices as $k => $label ) {
					$html .= '<label class="check-item"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $k ) . '"' . checked( in_array( (string) $k, $value, true ), true, false ) . '><span>' . esc_html( wp_strip_all_tags( (string) $label ) ) . '</span></label>';
				}
				if ( empty( $choices ) ) {
					$html .= '<span class="hint">' . esc_html__( 'Nothing to pick yet.', 'amount-left-free-shipping-woocommerce' ) . '</span>';
				}
				return $html . '</fieldset>';

			case 'multiselect':
				$value = array_map( 'strval', (array) $value );
				$html  = '<input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
				$html .= '<select multiple class="select multi" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[]"' . $data . $aria . ' data-alfs-enhance data-placeholder="' . esc_attr( $args['placeholder'] ) . '">';
				foreach ( $choices as $k => $label ) {
					$html .= '<option value="' . esc_attr( $k ) . '"' . selected( in_array( (string) $k, $value, true ), true, false ) . '>' . esc_html( wp_strip_all_tags( (string) $label ) ) . '</option>';
				}
				return $html . '</select>';

			case 'color':
				$value  = ( is_scalar( $value ) ? (string) $value : '' );
				$swatch = $value;
				if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $swatch, $m ) ) {
					$swatch = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
				}
				if ( ! preg_match( '/^#[0-9a-f]{6}$/i', $swatch ) ) {
					$swatch = '#000000';
				}
				return '<span class="color"><input type="color" class="swatch" value="' . esc_attr( strtolower( $swatch ) ) . '" data-alfs-swatch="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'Pick a colour', 'amount-left-free-shipping-woocommerce' ) . '" tabindex="-1">' .
					'<input type="text" class="input" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" maxlength="7" spellcheck="false" autocomplete="off"' . $data . $aria . '></span>';

			case 'number':
				$min  = ( null !== $args['min'] ? $args['min'] : $field['min'] );
				$step = ( null !== $args['step'] ? $args['step'] : 'any' );
				return '<input type="number" class="input ' . esc_attr( $args['class'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( is_scalar( $value ) ? $value : '' ) . '"' .
					( null !== $min && '' !== $min ? ' min="' . esc_attr( $min ) . '"' : '' ) . ' step="' . esc_attr( $step ) . '"' .
					( '' !== $args['placeholder'] ? ' placeholder="' . esc_attr( $args['placeholder'] ) . '"' : '' ) . $data . $aria . $style . '>';

			case 'textarea':
				return '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . esc_attr( $args['rows'] ) . '"' .
					( '' !== $args['placeholder'] ? ' placeholder="' . esc_attr( $args['placeholder'] ) . '"' : '' ) . $data . $aria . '>' . esc_textarea( is_scalar( $value ) ? $value : '' ) . '</textarea>';

			default:
				return '<input type="text" class="input ' . esc_attr( $args['class'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( is_scalar( $value ) ? $value : '' ) . '"' .
					( '' !== $args['placeholder'] ? ' placeholder="' . esc_attr( $args['placeholder'] ) . '"' : '' ) .
					( '' !== $args['inputmode'] ? ' inputmode="' . esc_attr( $args['inputmode'] ) . '"' : '' ) . ' autocomplete="off"' . $data . $aria . $style . '>';
		}
	}

	/**
	 * field.
	 *
	 * One setting row: title and hint on the left, the control on the right (or below with 'full').
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key  Key without the prefix.
	 * @param array  $args label, hint, full (bool), chips (bool, placeholder buttons for message texts), row_attrs
	 *                     (array of extra attributes on the row), hidden (bool), plus control() args.
	 */
	public function field( $key, $args = array() ) {
		$field = $this->settings->get_field( $key );
		if ( ! $field ) {
			return;
		}
		$args    = wp_parse_args( $args, array(
			'label' => $field['title'],
			'hint'  => '',
			'full'  => false,
			'chips'     => false,
			'extra'     => '',
			'row_attrs' => array(),
			'hidden'    => false,
		) );
		$id      = $this->field_id( $key );
		$args['id'] = $id;
		$control = ( isset( $args['control'] ) ? (string) $args['control'] : '' );
		$type    = $field['type'];
		$is_switch = ( 'switch' === $control || ( '' === $control && 'yesno' === $type ) );
		$is_group  = ( in_array( $control, array( 'checks', 'seg' ), true ) || ( '' === $control && 'multiselect' === $type && count( isset( $args['choices'] ) && is_array( $args['choices'] ) ? $args['choices'] : $field['choices'] ) <= 10 ) );
		if ( $is_switch || $is_group ) {
			$args['labelledby'] = $id . '-t';
		}
		if ( '' !== $args['hint'] ) {
			$args['describedby'] = $id . '-h';
		}
		$title = ( $is_switch || $is_group ?
			'<span class="setting-title" id="' . esc_attr( $id ) . '-t">' . esc_html( $args['label'] ) . '</span>' :
			'<label class="setting-title" for="' . esc_attr( $id ) . '" id="' . esc_attr( $id ) . '-t">' . esc_html( $args['label'] ) . '</label>' );
		$hint  = ( '' !== $args['hint'] ? '<div class="hint" id="' . esc_attr( $id ) . '-h">' . esc_html( $args['hint'] ) . '</div>' : '' );
		$html  = $this->control( $key, $args );
		echo '<div class="setting' . ( $args['full'] ? ' full' : '' ) . '" data-alfs-row="' . esc_attr( $key ) . '"' . self::attrs( $args['row_attrs'] ) . ( $args['hidden'] ? ' hidden' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in attrs().
		if ( $args['full'] ) {
			echo $title . $hint . $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			if ( $args['chips'] ) {
				$this->chips( $id );
			}
			echo $args['extra']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- caller escapes.
		} else {
			echo '<div>' . $title . $hint . '</div><div class="ctl">' . $html . $args['extra'] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
		}
		echo '</div>';
	}

	/**
	 * row.
	 *
	 * A setting row with several controls (built with control()).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $title    Title.
	 * @param string $hint     Hint or ''.
	 * @param string $controls Controls HTML (escaped).
	 * @param string $title_id Id for the title (controls can point to it with labelledby).
	 */
	public function row( $title, $hint, $controls, $title_id = '' ) {
		$title_id = ( '' !== $title_id ? $title_id : self::uid( 'alfs-row' ) );
		echo '<div class="setting"><div><span class="setting-title" id="' . esc_attr( $title_id ) . '">' . esc_html( $title ) . '</span>';
		if ( '' !== $hint ) {
			echo '<div class="hint" id="' . esc_attr( $title_id ) . '-h">' . esc_html( $hint ) . '</div>';
		}
		echo '</div><div class="ctl">' . $controls . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	/**
	 * pro_badge.
	 *
	 * @version 3.0.4
	 * @since   3.0.4
	 *
	 * @param bool $link True for a link to the Pro page (on an option), false for a plain badge (in a title or a tab).
	 *
	 * @return string The "Pro" badge (escaped).
	 */
	public static function pro_badge( $link = true ) {
		$label = __( 'Available in Free Shipping Bar Pro', 'amount-left-free-shipping-woocommerce' );
		if ( ! $link ) {
			return '<span class="pro-badge" title="' . esc_attr( $label ) . '">' . esc_html__( 'Pro', 'amount-left-free-shipping-woocommerce' ) . '</span>';
		}
		return '<a class="pro-badge" href="' . esc_url( self::PRO_URL ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '">' .
			esc_html__( 'Pro', 'amount-left-free-shipping-woocommerce' ) . '</a>';
	}

	/**
	 * pro_note.
	 *
	 * @version 3.0.3
	 * @since   3.0.3
	 *
	 * @return string The linked "You will need Pro" note (escaped).
	 */
	public static function pro_note() {
		return '<span class="pro-note">' . sprintf(
			/* translators: %s: Pro plugin name, linked. */
			esc_html__( 'You will need %s.', 'amount-left-free-shipping-woocommerce' ),
			'<a href="' . esc_url( 'https://wpfactory.com/item/amount-left-free-shipping-woocommerce/' ) . '" target="_blank" rel="noopener">' .
				esc_html__( 'Amount Left for Free Shipping Pro', 'amount-left-free-shipping-woocommerce' ) . '</a>'
		) . '</span>';
	}

	/**
	 * pro_field.
	 *
	 * Free only: a Pro setting shown as a disabled control with the "You will need Pro" note. The control has no name
	 * and no save key, so free never reads or saves it. Prints nothing when Pro runs (Pro shows the real field).
	 *
	 * @version 3.0.3
	 * @since   3.0.3
	 *
	 * @param string $label   Title.
	 * @param string $hint    Hint or ''.
	 * @param string $control switch|select|checks.
	 * @param array  $choices Choices for select and checks.
	 */
	public function pro_field( $label, $hint = '', $control = 'switch', $choices = array() ) {
		if ( $this->settings->is_pro() ) {
			return;
		}
		$id = self::uid( 'alfs-pro' );
		switch ( $control ) {
			case 'select':
				$html = '<select class="select" id="' . esc_attr( $id ) . '" disabled aria-labelledby="' . esc_attr( $id ) . '-t">';
				foreach ( $choices as $label_choice ) {
					$html .= '<option>' . esc_html( $label_choice ) . '</option>';
				}
				$html .= '</select>';
				break;
			case 'checks':
				$html = '<fieldset class="checks" id="' . esc_attr( $id ) . '" disabled aria-labelledby="' . esc_attr( $id ) . '-t">';
				foreach ( $choices as $label_choice ) {
					$html .= '<label class="check-item"><input type="checkbox" disabled><span>' . esc_html( $label_choice ) . '</span></label>';
				}
				$html .= '</fieldset>';
				break;
			default:
				$html = '<label class="toggle"><input type="checkbox" class="toggle-input" role="switch" id="' . esc_attr( $id ) . '" disabled aria-labelledby="' . esc_attr( $id ) . '-t">' .
					'<span class="switch" aria-hidden="true"></span><span class="state" aria-hidden="true">' . esc_html__( 'Off', 'amount-left-free-shipping-woocommerce' ) . '</span></label>';
		}
		echo '<div class="setting is-pro' . ( in_array( $control, array( 'select', 'checks' ), true ) ? '' : ' is-switch' ) . '"><div><span class="setting-title" id="' . esc_attr( $id ) . '-t">' . esc_html( $label ) . self::pro_badge() . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pro_badge().
		if ( '' !== $hint ) {
			echo '<div class="hint">' . esc_html( $hint ) . '</div>';
		}
		echo '</div><div class="ctl">' . $html . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}

	/**
	 * placeholders.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param bool $all True to add the number-only versions.
	 *
	 * @return array Placeholder => plain name (message boxes show the name as a tag).
	 */
	public function placeholders( $all = true ) {
		$list = array(
			'%amount_left_for_free_shipping%' => __( 'amount left', 'amount-left-free-shipping-woocommerce' ),
			'%free_shipping_min_amount%'      => __( 'free shipping from', 'amount-left-free-shipping-woocommerce' ),
			'%current_cart_total%'            => __( 'cart total', 'amount-left-free-shipping-woocommerce' ),
			'%progress_bar%'                  => __( 'progress bar', 'amount-left-free-shipping-woocommerce' ),
		);
		if ( $all ) {
			$list['%amount_left_for_free_shipping_raw%'] = __( 'amount left, number only', 'amount-left-free-shipping-woocommerce' );
			$list['%free_shipping_min_amount_raw%']      = __( 'free shipping from, number only', 'amount-left-free-shipping-woocommerce' );
			$list['%current_cart_total_raw%']            = __( 'cart total, number only', 'amount-left-free-shipping-woocommerce' );
		}
		return $list;
	}

	/**
	 * chips.
	 *
	 * Buttons that insert a placeholder into a message text.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $target Textarea id.
	 */
	public function chips( $target ) {
		$chips = $this->placeholders( false );
		echo '<div class="phs" role="group" aria-label="' . esc_attr__( 'Add to the text', 'amount-left-free-shipping-woocommerce' ) . '">';
		foreach ( $chips as $tag => $label ) {
			echo '<button type="button" class="ph" data-alfs-insert="' . esc_attr( $tag ) . '" data-alfs-target="' . esc_attr( $target ) . '" title="' . esc_attr( $tag ) . '">' .
				'<span aria-hidden="true">+ </span>' . esc_html( $label ) . '</button>';
		}
		echo '</div>';
	}

	// ------------------------------------------------------------------------------------------------------------------
	// Plain names.
	// ------------------------------------------------------------------------------------------------------------------

	/**
	 * position_choices.
	 *
	 * The 2.5.7 places of each location, in merchant words (same stored values).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $place cart, mini_cart, checkout, add_to_cart, store_notice.
	 *
	 * @return array
	 */
	public function position_choices( $place ) {
		switch ( $place ) {
			case 'cart':
				return array(
					'woocommerce_after_cart_totals'              => __( 'Below the totals', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_cart_totals'             => __( 'Above the totals', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_proceed_to_checkout'            => __( 'Next to the checkout button', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_totals_before_shipping'    => __( 'In the totals, above shipping', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_totals_after_shipping'     => __( 'In the totals, below shipping', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_totals_before_order_total' => __( 'In the totals, above the order total', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_totals_after_order_total'  => __( 'In the totals, below the order total', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_cart'                    => __( 'Top of the cart page', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_cart_table'              => __( 'Above the cart items', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_cart_contents'           => __( 'In the item list, at the top', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_contents'                  => __( 'In the item list, after the items', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_after_cart_contents'            => __( 'In the item list, at the end', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_coupon'                    => __( 'Next to the coupon field', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_actions'                   => __( 'Next to the "Update cart" button', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_after_cart_table'               => __( 'Below the cart items', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_collaterals'               => __( 'Next to the totals box', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_after_cart'                     => __( 'Bottom of the cart page', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_shipping_calculator'     => __( 'Above the shipping calculator', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_after_shipping_calculator'      => __( 'Below the shipping calculator', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_cart_is_empty'                  => __( 'Only when the cart is empty', 'amount-left-free-shipping-woocommerce' ),
				);
			case 'mini_cart':
				return array(
					'woocommerce_after_mini_cart'                     => __( 'Bottom of the mini cart', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_widget_shopping_cart_before_buttons' => __( 'Above the buttons', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_widget_shopping_cart_buttons'        => __( 'Next to the buttons', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_widget_shopping_cart_after_buttons'  => __( 'Below the buttons', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_widget_shopping_cart_total'          => __( 'Next to the subtotal', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_mini_cart'                    => __( 'Top of the mini cart', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_mini_cart_contents'           => __( 'Above the items', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_mini_cart_contents'                  => __( 'Below the items', 'amount-left-free-shipping-woocommerce' ),
				);
			case 'checkout':
				return array(
					'woocommerce_checkout_after_order_review'      => __( 'Below the order summary', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_checkout_before_order_review'     => __( 'Above the order summary', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_review_order_before_shipping'     => __( 'In the order summary, above shipping', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_review_order_after_shipping'      => __( 'In the order summary, below shipping', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_checkout_order_review'            => __( 'Inside the order summary', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_review_order_before_submit'       => __( 'Above the "Place order" button', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_review_order_after_submit'        => __( 'Below the "Place order" button', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_before_checkout_form'             => __( 'Top of the checkout page', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_checkout_before_customer_details' => __( 'Above the address fields', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_checkout_billing'                 => __( 'With the billing address', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_checkout_shipping'                => __( 'With the shipping address', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_checkout_after_customer_details'  => __( 'Below the address fields', 'amount-left-free-shipping-woocommerce' ),
					'woocommerce_after_checkout_form'              => __( 'Bottom of the checkout page', 'amount-left-free-shipping-woocommerce' ),
				);
			case 'add_to_cart':
				return array(
					'after'  => __( 'After WooCommerce\'s message', 'amount-left-free-shipping-woocommerce' ),
					'before' => __( 'Before WooCommerce\'s message', 'amount-left-free-shipping-woocommerce' ),
				);
			case 'store_notice':
				return array(
					'top'    => __( 'Top', 'amount-left-free-shipping-woocommerce' ),
					'bottom' => __( 'Bottom', 'amount-left-free-shipping-woocommerce' ),
				);
		}
		return array();
	}

	/**
	 * position_choice_groups.
	 *
	 * The same places, the ones most stores use first and the rest in a "More places" group.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $place cart, mini_cart or checkout.
	 *
	 * @return array Value => label, plus group label => array( value => label ).
	 */
	public function position_choice_groups( $place ) {
		$all    = $this->position_choices( $place );
		$common = array(
			'cart'      => array( 'woocommerce_after_cart_totals', 'woocommerce_before_cart_totals', 'woocommerce_proceed_to_checkout', 'woocommerce_before_cart', 'woocommerce_before_cart_table' ),
			'mini_cart' => array( 'woocommerce_widget_shopping_cart_before_buttons', 'woocommerce_widget_shopping_cart_total', 'woocommerce_before_mini_cart', 'woocommerce_after_mini_cart' ),
			'checkout'  => array( 'woocommerce_checkout_after_order_review', 'woocommerce_checkout_before_order_review', 'woocommerce_review_order_before_submit', 'woocommerce_before_checkout_form', 'woocommerce_checkout_before_customer_details' ),
		);
		if ( ! isset( $common[ $place ] ) ) {
			return $all;
		}
		$groups = array();
		foreach ( $common[ $place ] as $hook ) {
			if ( isset( $all[ $hook ] ) ) {
				$groups[ $hook ] = $all[ $hook ];
				unset( $all[ $hook ] );
			}
		}
		if ( ! empty( $all ) ) {
			$groups[ __( 'More places', 'amount-left-free-shipping-woocommerce' ) ] = $all;
		}
		return $groups;
	}

	/**
	 * uses_block.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $place cart, mini_cart or checkout.
	 *
	 * @return bool True when the store shows that place with a WooCommerce block (the bar then has a fixed spot in it).
	 */
	public function uses_block( $place ) {
		if ( 'mini_cart' === $place ) {
			return ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ); // Same rule as the blocks module.
		}
		if ( in_array( $place, array( 'cart', 'checkout' ), true ) && function_exists( 'wc_get_page_id' ) ) {
			$id = wc_get_page_id( $place );
			return ( $id > 0 && has_block( 'woocommerce/' . $place, $id ) );
		}
		return false;
	}

	/**
	 * method_choices.
	 *
	 * Shipping method names that tell twins apart (WooCommerce has two "Local pickup" methods).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param array $choices Method id => title.
	 *
	 * @return array
	 */
	public function method_choices( $choices ) {
		$counts = array_count_values( array_map( 'strval', $choices ) );
		foreach ( $choices as $id => $title ) {
			if ( isset( $counts[ (string) $title ] ) && $counts[ (string) $title ] > 1 ) {
				if ( 'pickup_location' === $id ) {
					$choices[ $id ] = $title . ' ' . __( '(Checkout block)', 'amount-left-free-shipping-woocommerce' );
				} elseif ( 'local_pickup' === $id ) {
					$choices[ $id ] = $title . ' ' . __( '(classic checkout)', 'amount-left-free-shipping-woocommerce' );
				} else {
					$choices[ $id ] = $title . ' (' . $id . ')';
				}
			}
		}
		return $choices;
	}

	/**
	 * position_label.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $place Place.
	 *
	 * @return string Plain name of the saved place, or ''.
	 */
	public function position_label( $place ) {
		$keys = array(
			'cart'         => 'info_position_cart',
			'mini_cart'    => 'info_position_mini_cart',
			'checkout'     => 'info_position_checkout',
			'add_to_cart'  => 'info_position_add_to_cart',
			'store_notice' => 'info_position_store_notice',
		);
		if ( ! isset( $keys[ $place ] ) || ! $this->has( $keys[ $place ] ) ) {
			return '';
		}
		$value   = (string) $this->settings->get( $keys[ $place ] );
		$choices = $this->position_choices( $place );
		if ( isset( $choices[ $value ] ) ) {
			return ( 'store_notice' === $place ?
				/* translators: %s: Top or Bottom. */
				sprintf( __( '%s of every page', 'amount-left-free-shipping-woocommerce' ), $choices[ $value ] ) :
				$choices[ $value ] );
		}
		return __( 'Custom place', 'amount-left-free-shipping-woocommerce' );
	}

	// ------------------------------------------------------------------------------------------------------------------
	// Previews.
	// ------------------------------------------------------------------------------------------------------------------

	/**
	 * sample_goal.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return float Free shipping amount used in previews (first zone with an amount, else your own amount, else 50).
	 */
	public function sample_goal() {
		$status = alg_wc_left_to_free_shipping()->get_module( 'status' );
		if ( $status && method_exists( $status, 'zones' ) ) {
			foreach ( (array) $status->zones() as $zone ) {
				if ( ! empty( $zone['shows'] ) && (float) $zone['amount'] > 0 ) {
					return (float) $zone['amount'];
				}
			}
		}
		$manual = (float) $this->settings->get( 'manual_min_amount' );
		return ( $manual > 0 ? $manual : 50.0 );
	}

	/**
	 * render_message.
	 *
	 * A message as shoppers would read it for a sample cart (placeholders filled in, HTML kept safe).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $text  Message text with placeholders.
	 * @param float  $total Sample cart total.
	 * @param float  $goal  Free shipping amount.
	 *
	 * @return string HTML.
	 */
	public function render_message( $text, $total, $goal ) {
		$left = max( 0, $goal - $total );
		$bar  = '';
		if ( 'yes' === $this->settings->get( 'progressbar_enabled' ) && $goal > 0 && $left > 0 ) {
			$bar = '<div class="alg-wc-alfs-progress"><div class="alg-wc-alfs-progress-bar" style="width:' . (int) ( $total / $goal * 100 ) . '%"></div></div>';
		}
		$price = function ( $amount ) {
			return ( function_exists( 'wc_price' ) ? wc_price( $amount ) : number_format_i18n( $amount, 2 ) );
		};
		$placeholders = array(
			'%amount_left_for_free_shipping%'     => $price( $left ),
			'%free_shipping_min_amount%'          => $price( $goal ),
			'%current_cart_total%'                => $price( $total ),
			'%amount_left_for_free_shipping_raw%' => $left,
			'%free_shipping_min_amount_raw%'      => $goal,
			'%current_cart_total_raw%'            => $total,
			'%progress_bar%'                      => $bar,
		);
		$html = str_replace( array_keys( $placeholders ), array_values( $placeholders ), wp_kses_post( (string) $text ) );
		return wp_kses_post( do_shortcode( $html ) );
	}

	/**
	 * preview_bar_style.
	 *
	 * Inline style for the legacy progress bar colours in previews.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string CSS custom properties.
	 */
	public function preview_bar_style() {
		return '--alfs-pb-bg:' . $this->settings->get( 'progressbar_background_color' ) . ';--alfs-pb-fg:' . $this->settings->get( 'progressbar_foreground_color' ) . ';--alfs-pb-h:' . (int) $this->settings->get( 'progressbar_height' ) . 'px';
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_Admin();
