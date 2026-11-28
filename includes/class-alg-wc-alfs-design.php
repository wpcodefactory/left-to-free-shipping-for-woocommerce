<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Design.
 *
 * Storefront looks (a bar around the message) and the product page placement. With no look picked
 * (`design_preset` empty, the 2.5.7 state) nothing here touches the storefront HTML.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Design' ) ) :

class Alg_WC_Left_To_Free_Shipping_Design {

	/**
	 * Option prefix.
	 *
	 * @since 3.0.0
	 */
	const P = 'alg_wc_left_to_free_shipping_';

	/**
	 * Marker of the bar markup (used to never wrap twice).
	 *
	 * @since 3.0.0
	 */
	const MARK = 'class="alfs-bar ';

	/**
	 * Default colours (AA contrast: text on background 14.6 to 1, white on ink 18.3 to 1).
	 *
	 * @since 3.0.0
	 */
	const DEFAULT_BAR_COLOR         = '#0B4F86';
	const DEFAULT_BG_COLOR          = '#F3F6F9';
	const DEFAULT_TEXT_COLOR        = '#1D2327';
	const DEFAULT_STICKY_BG_COLOR   = '#171509';
	const DEFAULT_STICKY_TEXT_COLOR = '#FFFFFF';

	/**
	 * Messages printed by the product page hooks (dedupes the block fallback).
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	protected $product_printed = 0;

	/**
	 * Product counter values when an add to cart block started rendering.
	 *
	 * @since 3.0.0
	 *
	 * @var array
	 */
	protected $block_stack = array();

	/**
	 * How many previews were rendered before the Design fields action ran (the admin screen may print its own picker).
	 *
	 * @since 3.0.0
	 *
	 * @var int
	 */
	protected static $preview_calls = 0;

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function __construct() {
		// Admin (settings keys, Design page fields, no-JS save).
		add_filter( 'alg_wc_alfs_settings_keys', array( $this, 'settings_keys' ) );
		add_action( 'alg_wc_alfs_admin_design_fields', array( $this, 'admin_fields' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue' ) );
		add_action( 'admin_post_alfs_design_save', array( $this, 'admin_post_save' ) );
		add_filter( 'alg_wc_alfs_status_places', array( $this, 'status_places' ) );

		if ( 'yes' !== get_option( self::P . 'enabled', 'yes' ) ) {
			return;
		}

		// Looks: only when the merchant picked one. Legacy installs keep their HTML byte for byte.
		if ( '' !== self::get_preset() ) {
			add_filter( 'alg_wc_get_left_to_free_shipping', array( $this, 'filter_message' ), 5, 2 );
			add_filter( 'alg_wc_get_left_to_free_shipping', array( $this, 'filter_message_late' ), 20, 2 );
			add_filter( 'wp_kses_allowed_html', array( $this, 'kses_allow_progressbar' ), 10, 2 );
			add_filter( 'body_class', array( $this, 'body_class' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		}

		// Product page placement.
		if ( 'yes' === alg_wc_alfs_option( 'info_enabled_product', 'no' ) ) {
			$hook = ( 'after' === self::get_product_position() ? 'woocommerce_after_add_to_cart_form' : 'woocommerce_before_add_to_cart_form' );
			add_action( $hook, array( $this, 'show_on_product' ) );
			add_filter( 'pre_render_block', array( $this, 'pre_render_block_product' ), 999, 2 );
			add_filter( 'render_block', array( $this, 'render_block_product' ), 1000, 2 ); // After WooCommerce marks the block's own wrapper.
			if ( '' === self::get_preset() ) {
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_product_spacing' ), 20 );
			}
		}
	}

	/**
	 * get_presets.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Preset key => label ('' is the 2.5.7 output).
	 */
	static function get_presets() {
		return array(
			'line'    => __( 'Line', 'amount-left-free-shipping-woocommerce' ),
			'pill'    => __( 'Pill', 'amount-left-free-shipping-woocommerce' ),
			'minimal' => __( 'Minimal', 'amount-left-free-shipping-woocommerce' ),
			'text'    => __( 'Text only', 'amount-left-free-shipping-woocommerce' ),
			''        => __( 'Plain', 'amount-left-free-shipping-woocommerce' ),
		);
	}

	/**
	 * get_preset.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string '' (no look, 2.5.7 output), 'line', 'pill', 'minimal' or 'text'.
	 */
	static function get_preset() {
		$preset = (string) alg_wc_alfs_option( 'design_preset', '' );
		return ( in_array( $preset, array( 'line', 'pill', 'minimal', 'text' ), true ) ? $preset : '' );
	}

	/**
	 * get_product_position.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string 'before' or 'after'.
	 */
	static function get_product_position() {
		return ( 'after' === alg_wc_alfs_option( 'info_position_product', 'before' ) ? 'after' : 'before' );
	}

	/**
	 * get_colors.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array bar, bg, text, sticky_bg, sticky_text (hex).
	 */
	static function get_colors() {
		$colors = array(
			'bar'         => array( 'design_bar_color', self::DEFAULT_BAR_COLOR ),
			'bg'          => array( 'design_bg_color', self::DEFAULT_BG_COLOR ),
			'text'        => array( 'design_text_color', self::DEFAULT_TEXT_COLOR ),
			'sticky_bg'   => array( 'design_sticky_bg_color', self::DEFAULT_STICKY_BG_COLOR ),
			'sticky_text' => array( 'design_sticky_text_color', self::DEFAULT_STICKY_TEXT_COLOR ),
		);
		$result = array();
		foreach ( $colors as $key => $data ) {
			$value          = sanitize_hex_color( (string) alg_wc_alfs_option( $data[0], $data[1] ) );
			$result[ $key ] = ( empty( $value ) ? $data[1] : $value );
		}
		return $result;
	}

	/**
	 * settings_keys.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $keys Key (without prefix) => array( type, default, choices ).
	 *
	 * @return  array
	 */
	function settings_keys( $keys ) {
		$keys = ( is_array( $keys ) ? $keys : array() );
		$keys['design_preset']            = array( 'type' => 'select', 'default' => '', 'choices' => self::get_presets() );
		$keys['design_bar_color']         = array( 'type' => 'color', 'default' => self::DEFAULT_BAR_COLOR );
		$keys['design_bg_color']          = array( 'type' => 'color', 'default' => self::DEFAULT_BG_COLOR );
		$keys['design_text_color']        = array( 'type' => 'color', 'default' => self::DEFAULT_TEXT_COLOR );
		$keys['design_sticky_bg_color']   = array( 'type' => 'color', 'default' => self::DEFAULT_STICKY_BG_COLOR );
		$keys['design_sticky_text_color'] = array( 'type' => 'color', 'default' => self::DEFAULT_STICKY_TEXT_COLOR );
		$keys['info_enabled_product']     = array( 'type' => 'yesno', 'default' => 'no' );
		$keys['info_position_product']    = array(
			'type'    => 'select',
			'default' => 'before',
			'choices' => array(
				'before' => __( 'Above the Add to cart button', 'amount-left-free-shipping-woocommerce' ),
				'after'  => __( 'Below the Add to cart button', 'amount-left-free-shipping-woocommerce' ),
			),
		);
		return $keys;
	}

	/**
	 * status_places.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $places Status places.
	 *
	 * @return  array
	 */
	function status_places( $places ) {
		$places = ( is_array( $places ) ? $places : array() );
		$places['product'] = array(
			'label' => __( 'Product pages', 'amount-left-free-shipping-woocommerce' ),
			'on'    => ( 'yes' === alg_wc_alfs_option( 'info_enabled_product', 'no' ) ),
		);
		return $places;
	}

	/*
	 * ------------------------------------------------------------------
	 * Looks (storefront).
	 * ------------------------------------------------------------------
	 */

	/**
	 * can_style.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   mixed $result Rendered message.
	 * @param   mixed $args   Engine args.
	 *
	 * @return  bool
	 */
	protected function can_style( $result, $args ) {
		if ( ! is_string( $result ) || '' === trim( $result ) || ! is_array( $args ) ) {
			return false;
		}
		// The engine's own "is free shipping reached" check compares the plain result (hide other shipping methods).
		if ( ( isset( $args['free_delivery_text'] ) && 'free-shipping-reached' === $args['free_delivery_text'] ) || doing_filter( 'woocommerce_package_rates' ) ) {
			return false;
		}
		// Everywhere, Store API data for the blocks included (the blocks print the message HTML as it is).
		return (bool) apply_filters( 'alg_wc_alfs_design_apply', true, $args );
	}

	/**
	 * filter_message.
	 *
	 * Priority 5 of `alg_wc_get_left_to_free_shipping`: wraps the message (inside the message template) in the bar.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $result Rendered message (template applied).
	 * @param   array  $args   Engine args.
	 *
	 * @return  string
	 */
	function filter_message( $result, $args ) {
		if ( ! $this->can_style( $result, $args ) || false !== strpos( $result, self::MARK ) ) {
			return $result;
		}
		return $this->apply_look( $result, $args );
	}

	/**
	 * filter_message_late.
	 *
	 * Priority 20: the Pro live refresh (priority 10) rebuilds its element from `original_result`, which drops the bar.
	 * Puts the bar back inside that element, so a refresh swaps the whole bar and never stacks a second one.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $result Rendered message.
	 * @param   array  $args   Engine args.
	 *
	 * @return  string
	 */
	function filter_message_late( $result, $args ) {
		if ( ! $this->can_style( $result, $args ) || false !== strpos( $result, self::MARK ) ) {
			return $result;
		}
		return $this->apply_look( $result, $args );
	}

	/**
	 * apply_look.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $result Rendered message.
	 * @param   array  $args   Engine args.
	 *
	 * @return  string
	 */
	protected function apply_look( $result, $args ) {
		$state    = self::get_state( $args );
		$location = ( isset( $args['location'] ) && is_string( $args['location'] ) ? $args['location'] : '' );
		$original = ( isset( $args['original_result'] ) && is_string( $args['original_result'] ) ? $args['original_result'] : '' );
		// Inside the live refresh element, look only after its opening tag (its data attribute can hold the same text).
		$offset = 0;
		$ajax   = strpos( $result, 'class="alg_wc_left_to_free_shipping_ajax"' );
		if ( false !== $ajax && false !== ( $gt = strpos( $result, '>', $ajax ) ) ) {
			$offset = $gt + 1;
			// Wrap everything inside that element (the message plus text other modules added after it, like a next goal).
			$template = ( isset( $args['template'] ) && is_string( $args['template'] ) ? $args['template'] : '{content}' );
			$at       = strpos( $template, '{content}' );
			$close    = '</span>' . ( false !== $at ? substr( $template, $at + 9 ) : '' );
			$length   = strlen( $result ) - strlen( $close ) - $offset;
			if ( $length > 0 && substr( $result, -strlen( $close ) ) === $close ) {
				$inner = substr( $result, $offset, $length );
				if ( '' !== trim( $inner ) && ( '' === $original || false !== strpos( $inner, $original ) ) ) {
					return substr( $result, 0, $offset ) . self::get_bar_html( $inner, $state, self::get_preset(), $location ) . $close;
				}
			}
		}
		// The message as the engine built it (live refresh element) or as sanitized with the template (`wp_kses_post()`).
		$needles = ( '' === $original ? array() : array_unique( array( $original, wp_kses_post( $original ) ) ) );
		foreach ( $needles as $needle ) {
			if ( '' !== $needle && false !== ( $pos = strpos( $result, $needle, $offset ) ) ) {
				return substr_replace( $result, self::get_bar_html( $needle, $state, self::get_preset(), $location ), $pos, strlen( $needle ) );
			}
		}
		// The message could not be found as rendered (for example changed by a filter): wrap only a plain result.
		if ( false === $ajax && ( ! isset( $args['template'] ) || '{content}' === $args['template'] ) ) {
			return self::get_bar_html( $result, $state, self::get_preset(), $location );
		}
		return $result;
	}

	/**
	 * get_state.
	 *
	 * Uses `$args['state']` when the engine passes it ('progress', 'reached', 'none'), else works it out from the amounts.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $args Engine args (`current_cart_total`, `min_free_shipping_amount`, `multiply_by`, ...).
	 *
	 * @return  array state, percent (0 to 100), now, max (amounts as shown, multiplied).
	 */
	static function get_state( $args ) {
		$multiply = ( isset( $args['multiply_by'] ) && is_numeric( $args['multiply_by'] ) && (float) $args['multiply_by'] > 0 ? (float) $args['multiply_by'] : 1 );
		$min      = ( isset( $args['min_free_shipping_amount'] ) && is_numeric( $args['min_free_shipping_amount'] ) ? (float) $args['min_free_shipping_amount'] : 0 );
		$max      = $min * $multiply;
		$now      = ( isset( $args['current_cart_total'] ) && is_numeric( $args['current_cart_total'] ) ? (float) $args['current_cart_total'] : 0 );
		$left     = ( isset( $args['amount_left_for_free_shipping'] ) && is_numeric( $args['amount_left_for_free_shipping'] ) ? (float) $args['amount_left_for_free_shipping'] : $max - $now );
		$fdt      = ( isset( $args['free_delivery_text'] ) ? $args['free_delivery_text'] : false );
		$original = ( isset( $args['original_result'] ) && is_string( $args['original_result'] ) ? $args['original_result'] : '' );

		if ( ! empty( $args['state'] ) && in_array( $args['state'], array( 'progress', 'reached', 'none' ), true ) ) {
			$state = $args['state'];
		} elseif ( $max <= 0 ) {
			// No goal: the engine shows the "free delivery" text (set by the engine when reached) or the "no free shipping here" text.
			$state = ( is_string( $fdt ) && '' !== $fdt ? 'reached' : 'none' );
		} elseif ( $left <= 0.000001 ) {
			$state = 'reached';
		} elseif ( is_string( $fdt ) && '' !== $fdt && '' !== $original && wp_kses_post( $fdt ) === $original ) {
			$state = 'reached'; // Free shipping from a coupon or an available free method below the amount.
		} else {
			$state = 'progress';
		}

		$percent = ( $max > 0 ? $now / $max * 100 : 0 );
		$percent = ( 'reached' === $state ? 100 : max( 0, min( 100, $percent ) ) );
		return array(
			'state'   => $state,
			'percent' => $percent,
			'now'     => max( 0, min( $now, $max ) ),
			'max'     => max( 0, $max ),
		);
	}

	/**
	 * strip_legacy_progress_bar.
	 *
	 * The look draws its own bar, so the `%progress_bar%` markup is removed (never two bars).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $message Message HTML.
	 *
	 * @return  string
	 */
	static function strip_legacy_progress_bar( $message ) {
		if ( false === strpos( $message, 'alg-wc-alfs-progress' ) ) {
			return $message;
		}
		$stripped = preg_replace( '#<div class="alg-wc-alfs-progress">\s*<div class="alg-wc-alfs-progress-bar[^"]*"[^>]*>\s*</div>\s*</div>#', '', $message );
		return ( null === $stripped ? $message : trim( $stripped ) );
	}

	/**
	 * get_bar_html.
	 *
	 * Bar markup. Classes (all prefixed `alfs-bar`): `alfs-bar alfs-bar--{look} alfs-bar--{state}` plus
	 * `alfs-bar--sticky` (sticky bar) or `alfs-bar--inline` (inside a WooCommerce notice); children
	 * `alfs-bar__text`, `alfs-bar__track` (role progressbar) and `alfs-bar__fill`. Blocks can print the same markup.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $message  Message HTML (already sanitized).
	 * @param   array  $state    From `get_state()`.
	 * @param   string $preset   Look.
	 * @param   string $location Engine location (cart, mini_cart, store_notice, product, ...).
	 *
	 * @return  string
	 */
	static function get_bar_html( $message, $state, $preset, $location = '' ) {
		$state   = wp_parse_args( $state, array( 'state' => 'progress', 'percent' => 0, 'now' => 0, 'max' => 0 ) );
		$preset  = ( in_array( $preset, array( 'line', 'pill', 'minimal', 'text' ), true ) ? $preset : 'line' );
		$classes = array( 'alfs-bar', 'alfs-bar--' . $preset, 'alfs-bar--' . sanitize_html_class( $state['state'] ) );
		if ( 'store_notice' === $location ) {
			$classes[] = 'alfs-bar--sticky';
		} elseif ( in_array( $location, array( 'add_to_cart_notice', 'wc_notice' ), true ) ) {
			$classes[] = 'alfs-bar--inline';
		}
		$html = '<span class="' . esc_attr( implode( ' ', $classes ) ) . '"><span class="alfs-bar__text">' . self::strip_legacy_progress_bar( $message ) . '</span>';
		if ( 'text' !== $preset && 'progress' === $state['state'] ) {
			$decimals = ( function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2 );
			$html    .= '<span class="alfs-bar__track" role="progressbar"' .
				' aria-valuemin="0"' .
				' aria-valuemax="' . esc_attr( round( $state['max'], $decimals ) ) . '"' .
				' aria-valuenow="' . esc_attr( round( $state['now'], $decimals ) ) . '"' .
				' aria-valuetext="' . esc_attr( self::get_value_text( $state ) ) . '"' .
				' aria-label="' . esc_attr__( 'Progress to free shipping', 'amount-left-free-shipping-woocommerce' ) . '">' .
				'<span class="alfs-bar__fill" style="width:' . esc_attr( round( $state['percent'] ) ) . '%"></span>' .
				'</span>';
		}
		return $html . '</span>';
	}

	/**
	 * get_value_text.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $state From `get_state()`.
	 *
	 * @return  string For example "€29.00 of €49.00".
	 */
	protected static function get_value_text( $state ) {
		$price = function ( $amount ) {
			$html = ( function_exists( 'wc_price' ) ? wc_price( $amount ) : number_format_i18n( $amount, 2 ) );
			return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
		};
		/* translators: 1: Cart total. 2: Free shipping amount. */
		return sprintf( __( '%1$s of %2$s', 'amount-left-free-shipping-woocommerce' ), $price( $state['now'] ), $price( $state['max'] ) );
	}

	/**
	 * kses_allow_progressbar.
	 *
	 * Keeps the progress bar values when the message is printed through `wp_kses_post()` (cart, notices, live refresh).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array  $tags    Allowed tags.
	 * @param   string $context Context.
	 *
	 * @return  array
	 */
	function kses_allow_progressbar( $tags, $context ) {
		if ( 'post' === $context && is_array( $tags ) ) {
			$span = ( isset( $tags['span'] ) && is_array( $tags['span'] ) ? $tags['span'] : array() );
			foreach ( array( 'aria-valuemin', 'aria-valuemax', 'aria-valuenow', 'aria-valuetext', 'aria-label', 'role', 'translate' ) as $attr ) {
				$span[ $attr ] = true;
			}
			$tags['span'] = $span;
			// WooCommerce prices (`wc_price()`): keep them as WooCommerce prints them, so the sanitized message matches the
			// message the engine built (other modules find it to add text after it).
			if ( ! isset( $tags['bdi'] ) ) {
				$tags['bdi'] = array( 'class' => true, 'dir' => true, 'lang' => true, 'translate' => true );
			}
		}
		return $tags;
	}

	/**
	 * body_class.
	 *
	 * One bar per screen: the sticky bar hides where the page shows its own bar (cart, checkout, product page).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $classes Body classes.
	 *
	 * @return  array
	 */
	function body_class( $classes ) {
		if ( 'yes' !== get_option( self::P . 'info_enabled_store_notice', 'no' ) ) {
			return $classes;
		}
		$on = function ( $key ) {
			return ( 'yes' === get_option( self::P . $key, 'no' ) );
		};
		if (
			( function_exists( 'is_cart' ) && is_cart() && $on( 'info_enabled_cart' ) ) ||
			( function_exists( 'is_checkout' ) && is_checkout() && $on( 'info_enabled_checkout' ) ) ||
			( function_exists( 'is_product' ) && is_product() && $on( 'info_enabled_product' ) )
		) {
			$classes[] = 'alfs-bar-sticky-off';
		}
		return $classes;
	}

	/**
	 * get_inline_css.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $colors From `get_colors()`.
	 *
	 * @return  string
	 */
	static function get_inline_css( $colors ) {
		$sticky_fill = ( self::contrast( '#6BBFFF', $colors['sticky_bg'] ) >= 3 ? '#6BBFFF' : $colors['sticky_text'] );
		return ':root{' .
			'--alfs-bar-fill:' . $colors['bar'] . ';' .
			'--alfs-bar-bg:' . $colors['bg'] . ';' .
			'--alfs-bar-text:' . $colors['text'] . ';' .
			'--alfs-bar-sticky-bg:' . $colors['sticky_bg'] . ';' .
			'--alfs-bar-sticky-text:' . $colors['sticky_text'] . ';' .
			'--alfs-bar-sticky-fill:' . $sticky_fill . '}';
	}

	/**
	 * enqueue.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function enqueue() {
		$url = alg_wc_left_to_free_shipping()->plugin_url();
		$ver = alg_wc_left_to_free_shipping()->version . '-3';
		wp_enqueue_style( 'alfs-presets', $url . '/assets/css/alfs-presets.css', array(), $ver );
		wp_add_inline_style( 'alfs-presets', self::get_inline_css( self::get_colors() ) );
		if ( 'yes' === get_option( self::P . 'info_enabled_store_notice', 'no' ) ) {
			wp_enqueue_script( 'alfs-presets', $url . '/assets/js/alfs-presets.js', array(), $ver, true );
			wp_localize_script( 'alfs-presets', 'alfsBar', array(
				'position' => ( 'top' === get_option( self::P . 'info_position_store_notice', 'bottom' ) ? 'top' : 'bottom' ),
				'close'    => __( 'Close the free shipping bar', 'amount-left-free-shipping-woocommerce' ),
			) );
		}
	}

	/*
	 * ------------------------------------------------------------------
	 * Product page placement.
	 * ------------------------------------------------------------------
	 */

	/**
	 * get_product_html.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return string
	 */
	protected function get_product_html() {
		if ( ! function_exists( 'alg_wc_left_to_free_shipping' ) || empty( alg_wc_left_to_free_shipping()->core ) ) {
			return '';
		}
		$core   = alg_wc_left_to_free_shipping()->core;
		$result = $core->get_left_to_free_shipping( array(
			'content'  => get_option( self::P . 'info_content_cart', $core->get_default_content() ),
			'location' => 'product',
		) );
		if ( ! is_string( $result ) || '' === trim( $result ) ) {
			return '';
		}
		return '<div class="alfs-bar-product alfs-bar-product--' . esc_attr( self::get_product_position() ) . '">' . $result . '</div>';
	}

	/**
	 * show_on_product.
	 *
	 * `woocommerce_before_add_to_cart_form` / `woocommerce_after_add_to_cart_form` (classic themes, and inside the
	 * add to cart blocks, which fire the same hooks).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function show_on_product() {
		$html = $this->get_product_html();
		$this->product_printed++;
		if ( '' !== $html ) {
			echo wp_kses_post( $html );
		}
	}

	/**
	 * is_product_block.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $block Parsed block.
	 *
	 * @return  bool
	 */
	protected function is_product_block( $block ) {
		return ( is_array( $block ) && isset( $block['blockName'] ) &&
			in_array( $block['blockName'], array( 'woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options' ), true ) );
	}

	/**
	 * pre_render_block_product.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string|null $pre   Short-circuit value (kept).
	 * @param   array       $block Parsed block.
	 *
	 * @return  string|null
	 */
	function pre_render_block_product( $pre, $block ) {
		if ( null === $pre && $this->is_product_block( $block ) ) {
			$this->block_stack[] = $this->product_printed;
		}
		return $pre;
	}

	/**
	 * render_block_product.
	 *
	 * Block themes: adds the message next to the add to cart block, unless the block already printed it through the
	 * classic hooks.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $content Block HTML.
	 * @param   array  $block   Parsed block.
	 *
	 * @return  string
	 */
	function render_block_product( $content, $block ) {
		if ( ! $this->is_product_block( $block ) || empty( $this->block_stack ) ) {
			return $content;
		}
		$before = array_pop( $this->block_stack );
		if ( $this->product_printed > $before || '' === trim( (string) $content ) || ! empty( $this->block_stack ) ) {
			return $content; // Printed inside, nothing to add to, or an inner block of another add to cart block.
		}
		$html = wp_kses_post( $this->get_product_html() );
		$this->product_printed++;
		return ( 'after' === self::get_product_position() ? $content . $html : $html . $content );
	}

	/**
	 * enqueue_product_spacing.
	 *
	 * Product page message without a look: a little space above and below.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function enqueue_product_spacing() {
		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_register_style( 'alfs-product', false, array(), alg_wc_left_to_free_shipping()->version );
			wp_enqueue_style( 'alfs-product' );
			wp_add_inline_style( 'alfs-product', '.alfs-bar-product{margin:0 0 1em}' );
		}
	}

	/*
	 * ------------------------------------------------------------------
	 * Admin: Design page fields, previews, saving without JS.
	 * ------------------------------------------------------------------
	 */

	/**
	 * render_preview.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $preset Look ('' = Plain).
	 * @param   array  $args   Optional: message (HTML), percent, state ('progress', 'reached', 'none'), location.
	 *
	 * @return  string Preview HTML (needs `assets/css/alfs-presets.css`).
	 */
	static function render_preview( $preset, $args = array() ) {
		self::$preview_calls++;
		$args   = wp_parse_args( $args, array( 'message' => '', 'percent' => 59, 'state' => 'progress', 'location' => '' ) );
		$amount = ( function_exists( 'wc_price' ) ? wc_price( 20 ) : '20.00' );
		if ( '' === $args['message'] ) {
			$args['message'] = ( in_array( $preset, array( '', 'text' ), true ) ?
				/* translators: %s: Amount left for free shipping. */
				sprintf( __( '%s left for free shipping', 'amount-left-free-shipping-woocommerce' ), $amount ) :
				/* translators: %s: Amount left for free shipping. */
				sprintf( __( 'Add %s more for free shipping', 'amount-left-free-shipping-woocommerce' ), $amount ) );
		}
		$message = wp_kses_post( $args['message'] );
		if ( '' === $preset ) {
			return '<span class="alfs-design-plain">' . $message . '</span>';
		}
		$percent = max( 0, min( 100, (float) $args['percent'] ) );
		$state   = array( 'state' => $args['state'], 'percent' => $percent, 'now' => 49 * $percent / 100, 'max' => 49 );
		return self::get_bar_html( $message, $state, $preset, $args['location'] );
	}

	/**
	 * is_design_screen.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	protected function is_design_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen detection only.
		return ( isset( $_GET['page'] ) && 'alfs' === sanitize_key( wp_unslash( $_GET['page'] ) ) );
	}

	/**
	 * admin_enqueue.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function admin_enqueue() {
		if ( ! $this->is_design_screen() ) {
			return;
		}
		$url = alg_wc_left_to_free_shipping()->plugin_url();
		$ver = alg_wc_left_to_free_shipping()->version . '-3';
		wp_enqueue_style( 'alfs-presets', $url . '/assets/css/alfs-presets.css', array(), $ver );
		wp_add_inline_style( 'alfs-presets', self::get_inline_css( self::get_colors() ) );
		wp_enqueue_script( 'alfs-presets', $url . '/assets/js/alfs-presets.js', array(), $ver, true );
		wp_localize_script( 'alfs-presets', 'alfsDesign', array(
			'rest'  => esc_url_raw( rest_url( 'alfs/v1/' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'i18n'  => array(
				'saved'      => __( 'Saved', 'amount-left-free-shipping-woocommerce' ),
				'failed'     => __( 'Could not save. Reload the page and try again.', 'amount-left-free-shipping-woocommerce' ),
				'on'         => __( 'On', 'amount-left-free-shipping-woocommerce' ),
				'off'        => __( 'Off', 'amount-left-free-shipping-woocommerce' ),
				/* translators: %s: Contrast ratio, for example "4.5". */
				'ratio'      => __( '%s to 1', 'amount-left-free-shipping-woocommerce' ),
				'easy'       => __( 'easy to read', 'amount-left-free-shipping-woocommerce' ),
				'hard'       => __( 'hard to read, pick colours further apart', 'amount-left-free-shipping-woocommerce' ),
				'seen'       => __( 'easy to see', 'amount-left-free-shipping-woocommerce' ),
				'unseen'     => __( 'hard to see, pick a darker or lighter bar', 'amount-left-free-shipping-woocommerce' ),
				'invalid'    => __( 'Use a colour code like #0B4F86.', 'amount-left-free-shipping-woocommerce' ),
			),
		) );
	}

	/**
	 * contrast.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $a Hex colour.
	 * @param   string $b Hex colour.
	 *
	 * @return  float WCAG contrast ratio (1 to 21).
	 */
	static function contrast( $a, $b ) {
		$lum = function ( $hex ) {
			$hex = ltrim( (string) $hex, '#' );
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
				return 0;
			}
			$c = array();
			foreach ( array( 0, 2, 4 ) as $i ) {
				$v   = hexdec( substr( $hex, $i, 2 ) ) / 255;
				$c[] = ( $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
			}
			return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
		};
		$l1 = $lum( $a );
		$l2 = $lum( $b );
		return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
	}

	/**
	 * contrast_line.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $fg   Hex colour.
	 * @param   string $bg   Hex colour.
	 * @param   string $kind 'text' (4.5 to 1) or 'bar' (3 to 1).
	 *
	 * @return  string Plain text.
	 */
	protected static function contrast_line( $fg, $bg, $kind ) {
		$ratio = self::contrast( $fg, $bg );
		$ok    = ( 'bar' === $kind ? $ratio >= 3 : $ratio >= 4.5 );
		/* translators: %s: Contrast ratio, for example "4.5". */
		$value = sprintf( __( '%s to 1', 'amount-left-free-shipping-woocommerce' ), number_format_i18n( floor( $ratio * 10 ) / 10, 1 ) );
		if ( 'bar' === $kind ) {
			$word = ( $ok ? __( 'easy to see', 'amount-left-free-shipping-woocommerce' ) : __( 'hard to see, pick a darker or lighter bar', 'amount-left-free-shipping-woocommerce' ) );
		} else {
			$word = ( $ok ? __( 'easy to read', 'amount-left-free-shipping-woocommerce' ) : __( 'hard to read, pick colours further apart', 'amount-left-free-shipping-woocommerce' ) );
		}
		return $value . ': ' . $word;
	}

	/**
	 * card_open.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $title Card title.
	 * @param   string $class Extra class.
	 * @param   bool   $plain True for a card shown only with the Plain look, false for one shown only with the other looks,
	 *                        null for every look.
	 */
	protected function card_open( $title, $class = '', $plain = null ) {
		$only = ( null === $plain ? array() : array(
			'attrs'  => array( 'data-alfs-look-only' => ( $plain ? 'plain' : 'styled' ) ),
			'hidden' => ( $plain ? '' !== self::get_preset() : '' === self::get_preset() ),
		) );
		if ( is_callable( array( 'Alg_WC_Left_To_Free_Shipping_Admin', 'card_open' ) ) ) {
			ob_start();
			$returned = call_user_func( array( 'Alg_WC_Left_To_Free_Shipping_Admin', 'card_open' ), $title, array( 'class' => $class ) + $only );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup from the admin screen helper.
			echo ob_get_clean() . ( is_string( $returned ) ? $returned : '' );
			return;
		}
		echo '<section class="card ' . esc_attr( $class ) . '"><div class="card-head"><h2 class="card-title">' . esc_html( $title ) . '</h2></div>';
	}

	/**
	 * card_close.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	protected function card_close() {
		if ( is_callable( array( 'Alg_WC_Left_To_Free_Shipping_Admin', 'card_close' ) ) ) {
			ob_start();
			$returned = call_user_func( array( 'Alg_WC_Left_To_Free_Shipping_Admin', 'card_close' ) );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup from the admin screen helper.
			echo ob_get_clean() . ( is_string( $returned ) ? $returned : '' );
			return;
		}
		echo '</section>';
	}

	/**
	 * color_field.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $key   Option key without prefix.
	 * @param   string $value Current hex value.
	 * @param   string $label Field label.
	 * @param   string $var   CSS custom property it drives in the previews.
	 */
	protected function color_field( $key, $value, $label, $var ) {
		$id = 'alfs-design-' . str_replace( '_', '-', $key );
		?>
		<span class="color alfs-design-color">
			<input type="color" class="swatch alfs-design-swatch" value="<?php echo esc_attr( strtolower( $value ) ); ?>" tabindex="-1" aria-label="<?php esc_attr_e( 'Pick a colour', 'amount-left-free-shipping-woocommerce' ); ?>" data-alfs-swatch-for="<?php echo esc_attr( $id ); ?>">
			<input type="text" class="input alfs-design-hex" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>"
				maxlength="7" spellcheck="false" autocomplete="off" pattern="#[0-9A-Fa-f]{6}" aria-label="<?php echo esc_attr( $label ); ?>"
				data-alfs-key="<?php echo esc_attr( $key ); ?>" data-alfs-var="<?php echo esc_attr( $var ); ?>">
		</span>
		<?php
	}

	/**
	 * admin_fields.
	 *
	 * Prints into the Design page (`alg_wc_alfs_admin_design_fields`): look picker with previews, colours, product pages.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function admin_fields() {
		$preset   = self::get_preset();
		$colors   = self::get_colors();
		$product  = ( 'yes' === alg_wc_alfs_option( 'info_enabled_product', 'no' ) );
		$position = self::get_product_position();
		// The admin screen may print the look picker itself with `render_preview()`: then only the other fields here.
		$picker   = (bool) apply_filters( 'alg_wc_alfs_design_print_picker', self::$preview_calls < 2 );
		$vars     = '--alfs-bar-fill:' . $colors['bar'] . ';--alfs-bar-bg:' . $colors['bg'] . ';--alfs-bar-text:' . $colors['text'] .
			';--alfs-bar-sticky-bg:' . $colors['sticky_bg'] . ';--alfs-bar-sticky-text:' . $colors['sticky_text'];
		?>
		<form class="alfs-design" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="<?php echo esc_attr( $vars ); ?>" data-alfs-design>
			<input type="hidden" name="action" value="alfs_design_save">
			<?php wp_nonce_field( 'alfs_design_save', 'alfs_design_nonce' ); ?>
			<?php if ( $picker ) : ?>
				<?php $this->card_open( __( 'Look', 'amount-left-free-shipping-woocommerce' ), 'alfs-design-look' ); ?>
				<div class="card-body">
					<fieldset class="alfs-design-fieldset">
						<legend class="screen-reader-text"><?php esc_html_e( 'Look of the bar', 'amount-left-free-shipping-woocommerce' ); ?></legend>
						<div class="presets alfs-design-presets">
							<?php foreach ( self::get_presets() as $key => $label ) : ?>
								<label class="preset alfs-design-preset<?php echo ( $key === $preset ? ' on' : '' ); ?>">
									<input type="radio" name="design_preset" value="<?php echo esc_attr( $key ); ?>" data-alfs-key="design_preset" <?php checked( $preset, $key ); ?>>
									<b class="small"><?php echo esc_html( $label ); ?></b>
									<span class="alfs-design-preview"><?php echo wp_kses_post( self::render_preview( $key ) ); ?></span>
									<?php if ( '' === $key ) : ?>
										<span class="hint"><?php esc_html_e( 'No look from this plugin: your theme and your earlier colour settings decide.', 'amount-left-free-shipping-woocommerce' ); ?></span>
									<?php endif; ?>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
				</div>
				<?php $this->card_close(); ?>
			<?php endif; ?>

			<?php $this->card_open( __( 'Colours', 'amount-left-free-shipping-woocommerce' ), 'alfs-design-colors', false ); ?>
				<div class="setting">
					<div><label class="setting-title" for="alfs-design-design-bar-color"><?php esc_html_e( 'Bar colour', 'amount-left-free-shipping-woocommerce' ); ?></label>
						<div class="hint" data-alfs-contrast="bar" data-alfs-fg="design_bar_color" data-alfs-bg="design_bg_color"><?php echo esc_html( self::contrast_line( $colors['bar'], $colors['bg'], 'bar' ) ); ?></div></div>
					<div class="ctl"><?php $this->color_field( 'design_bar_color', $colors['bar'], __( 'Bar colour', 'amount-left-free-shipping-woocommerce' ), '--alfs-bar-fill' ); ?></div>
				</div>
				<div class="setting">
					<div><label class="setting-title" for="alfs-design-design-bg-color"><?php esc_html_e( 'Background', 'amount-left-free-shipping-woocommerce' ); ?></label></div>
					<div class="ctl"><?php $this->color_field( 'design_bg_color', $colors['bg'], __( 'Background', 'amount-left-free-shipping-woocommerce' ), '--alfs-bar-bg' ); ?></div>
				</div>
				<div class="setting">
					<div><label class="setting-title" for="alfs-design-design-text-color"><?php esc_html_e( 'Text colour', 'amount-left-free-shipping-woocommerce' ); ?></label>
						<div class="hint" data-alfs-contrast="text" data-alfs-fg="design_text_color" data-alfs-bg="design_bg_color"><?php echo esc_html( self::contrast_line( $colors['text'], $colors['bg'], 'text' ) ); ?></div></div>
					<div class="ctl"><?php $this->color_field( 'design_text_color', $colors['text'], __( 'Text colour', 'amount-left-free-shipping-woocommerce' ), '--alfs-bar-text' ); ?></div>
				</div>
				<div class="setting">
					<div><span class="setting-title" id="alfs-design-sticky-label"><?php esc_html_e( 'Sticky bar colours', 'amount-left-free-shipping-woocommerce' ); ?></span>
						<div class="hint" data-alfs-contrast="text" data-alfs-fg="design_sticky_text_color" data-alfs-bg="design_sticky_bg_color"><?php echo esc_html( self::contrast_line( $colors['sticky_text'], $colors['sticky_bg'], 'text' ) ); ?></div></div>
					<div class="ctl">
						<?php $this->color_field( 'design_sticky_bg_color', $colors['sticky_bg'], __( 'Sticky bar background', 'amount-left-free-shipping-woocommerce' ), '--alfs-bar-sticky-bg' ); ?>
						<?php $this->color_field( 'design_sticky_text_color', $colors['sticky_text'], __( 'Sticky bar text', 'amount-left-free-shipping-woocommerce' ), '--alfs-bar-sticky-text' ); ?>
					</div>
				</div>
				<div class="setting full alfs-design-sample">
					<span class="hint"><?php esc_html_e( 'Colours apply to the looks above, not to Plain.', 'amount-left-free-shipping-woocommerce' ); ?></span>
					<span class="alfs-design-sticky-sample"><?php echo wp_kses_post( self::render_preview( 'line', array( 'location' => 'store_notice' ) ) ); ?></span>
				</div>
			<?php $this->card_close(); ?>

			<?php // Product pages: switched on in Where to show (one place for every placement). ?>

			<div class="alfs-design-nojs alfs-nojs">
				<button type="submit" class="btn btn-primary"><?php esc_html_e( 'Save design', 'amount-left-free-shipping-woocommerce' ); ?></button>
			</div>
			<div class="alfs-design-toast" role="status" aria-live="polite" hidden></div>
		</form>
		<?php
	}

	/**
	 * admin_post_save.
	 *
	 * Saves the Design fields when the page is used without JavaScript.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function admin_post_save() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change these settings.', 'amount-left-free-shipping-woocommerce' ), 403 );
		}
		check_admin_referer( 'alfs_design_save', 'alfs_design_nonce' );
		foreach ( $this->settings_keys( array() ) as $key => $field ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			switch ( $field['type'] ) {
				case 'color':
					$value = sanitize_hex_color( $value );
					if ( empty( $value ) ) {
						continue 2;
					}
					break;
				case 'yesno':
					$value = ( 'yes' === $value ? 'yes' : 'no' );
					break;
				case 'select':
					if ( ! array_key_exists( $value, $field['choices'] ) ) {
						continue 2;
					}
					break;
			}
			update_option( self::P . $key, $value );
		}
		$back = wp_get_referer();
		wp_safe_redirect( add_query_arg( 'alfs-notice', 'saved', ( $back ? remove_query_arg( 'alfs-notice', $back ) : admin_url( 'admin.php?page=alfs&view=design' ) ) ) );
		exit;
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_Design();
