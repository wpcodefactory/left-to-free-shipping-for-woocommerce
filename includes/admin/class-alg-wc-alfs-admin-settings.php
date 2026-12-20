<?php
/**
 * Amount Left for Free Shipping for WooCommerce - Admin settings store.
 *
 * The whitelist of options the admin screen may read and write. It is built from the settings arrays the plugin has
 * always had (`includes/settings/`), so every option key, stored format and default stays the same, plus new keys
 * registered with the `alg_wc_alfs_settings_keys` filter. One sanitizer per type.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_Admin_Settings' ) ) :

class Alg_WC_Left_To_Free_Shipping_Admin_Settings {

	/**
	 * Option prefix.
	 */
	const PREFIX = 'alg_wc_left_to_free_shipping_';

	/**
	 * Fields cache.
	 *
	 * @var array|null
	 */
	protected $fields = null;

	/**
	 * Settings section objects cache.
	 *
	 * @var array|null
	 */
	protected $sections = null;

	/**
	 * Option keys that only Pro reads and saves (free shows them only as disabled previews, see pro_field()).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array
	 */
	function pro_only_keys() {
		return array( 'mma_shipping_methods', 'mma_shipping_classes', 'multiple_shipping_priority', 'mma_compatibility_woocs' );
	}

	/**
	 * is_pro_only.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Option key without the prefix.
	 *
	 * @return bool
	 */
	function is_pro_only( $key ) {
		return ( in_array( $key, $this->pro_only_keys(), true ) || false !== strpos( $key, 'pwwcefs' ) );
	}

	/**
	 * is_pro.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return bool
	 */
	function is_pro() {
		return ( function_exists( 'alg_wc_alfs_is_pro' ) && alg_wc_alfs_is_pro() );
	}

	/**
	 * get_sections.
	 *
	 * The settings section objects of `includes/settings/` (the arrays the WooCommerce settings tab used).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Section id => object with get_settings().
	 */
	function get_sections() {
		if ( null !== $this->sections ) {
			return $this->sections;
		}
		$this->sections = array();
		$dir            = dirname( __DIR__ ) . '/settings/';
		if ( ! file_exists( $dir . 'class-alg-wc-alfs-settings-section.php' ) ) {
			return $this->sections;
		}
		require_once $dir . 'class-alg-wc-alfs-settings-section.php';
		$classes = array();
		foreach ( (array) glob( $dir . 'class-alg-wc-alfs-settings-*.php' ) as $file ) {
			if ( 'class-alg-wc-alfs-settings-section.php' === basename( $file ) ) {
				continue;
			}
			$section = require_once $file;
			if ( is_object( $section ) && method_exists( $section, 'get_settings' ) ) {
				$this->sections[ (string) $section->id ] = $section;
				$classes[]                              = get_class( $section );
			}
		}
		// Files the WooCommerce settings tab included earlier in this request returned `true`: make their objects here.
		foreach ( get_declared_classes() as $class ) {
			if ( is_subclass_of( $class, 'Alg_WC_Left_To_Free_Shipping_Settings_Section' ) && ! in_array( $class, $classes, true ) ) {
				$section = new $class();
				if ( method_exists( $section, 'get_settings' ) && ! isset( $this->sections[ (string) $section->id ] ) ) {
					$this->sections[ (string) $section->id ] = $section;
				}
			}
		}
		return $this->sections;
	}

	/**
	 * key_from_option.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $option Full option name.
	 *
	 * @return string Key without the prefix (options outside the prefix keep their full name).
	 */
	function key_from_option( $option ) {
		return ( 0 === strpos( $option, self::PREFIX ) ? substr( $option, strlen( self::PREFIX ) ) : $option );
	}

	/**
	 * option_name.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Key without the prefix.
	 *
	 * @return string
	 */
	function option_name( $key ) {
		$fields = $this->get_fields();
		if ( isset( $fields[ $key ]['option'] ) ) {
			return $fields[ $key ]['option'];
		}
		return ( 0 === strpos( $key, 'alg_wc_left_to_free' ) ? $key : self::PREFIX . $key );
	}

	/**
	 * get_fields.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return array Key => array( option, type, default, choices, title, desc, section, min, textarea ).
	 */
	function get_fields() {
		if ( null !== $this->fields ) {
			return $this->fields;
		}
		$this->fields = array(); // Guards against recursion while the sections build their arrays.
		$fields       = array();
		foreach ( $this->get_sections() as $section_id => $section ) {
			foreach ( (array) $section->get_settings() as $s ) {
				if ( empty( $s['id'] ) || empty( $s['type'] ) || in_array( $s['type'], array( 'title', 'sectionend' ), true ) ) {
					continue;
				}
				$id = (string) $s['id'];
				$p  = strpos( $id, '[' );
				if ( false !== $p ) {
					// Array option, e.g. `..._mma_roles_val[customer|currencies:EUR]`: one key for the whole array.
					$key = $this->key_from_option( substr( $id, 0, $p ) );
					if ( ! isset( $fields[ $key ] ) ) {
						$fields[ $key ] = array(
							'option'  => substr( $id, 0, $p ),
							'type'    => 'amounts',
							'default' => array(),
							'choices' => array(),
							'title'   => '',
							'desc'    => '',
							'section' => (string) $section_id,
							'min'     => ( isset( $s['custom_attributes']['min'] ) ? $s['custom_attributes']['min'] : null ),
						);
					}
					continue;
				}
				$key   = $this->key_from_option( $id );
				$raw   = ! empty( $s['alg_wc_alfs_raw'] );
				$types = array(
					'checkbox'    => 'yesno',
					'textarea'    => ( $raw ? 'html' : 'text' ),
					'text'        => ( $raw ? 'html' : 'text' ),
					'number'      => 'number',
					'select'      => 'select',
					'radio'       => 'select',
					'multiselect' => 'multiselect',
					'color'       => 'color',
				);
				$title = ( isset( $s['title'] ) && '' !== $s['title'] ? $s['title'] : ( isset( $s['desc'] ) ? $s['desc'] : $key ) );
				$fields[ $key ] = array(
					'option'   => $id,
					'type'     => ( isset( $types[ $s['type'] ] ) ? $types[ $s['type'] ] : 'text' ),
					'default'  => ( isset( $s['default'] ) ? $s['default'] : '' ),
					'choices'  => ( isset( $s['options'] ) && is_array( $s['options'] ) ? $s['options'] : array() ),
					'title'    => wp_strip_all_tags( (string) $title ),
					'desc'     => wp_strip_all_tags( isset( $s['desc'] ) && $title !== $s['desc'] ? (string) $s['desc'] : '' ),
					'section'  => (string) $section_id,
					'min'      => ( isset( $s['custom_attributes']['min'] ) ? $s['custom_attributes']['min'] : null ),
					'textarea' => ( 'textarea' === $s['type'] ),
				);
			}
		}
		// The amounts per group are listed by the old arrays only while a group is picked; rows stay savable and removable.
		if ( ! isset( $fields['mma_roles_val'] ) && isset( $fields['mma_enabled'] ) ) {
			$fields['mma_roles_val'] = array(
				'option'  => self::PREFIX . 'mma_roles_val',
				'type'    => 'amounts',
				'default' => array(),
				'section' => 'manual_min_amount',
				'min'     => -1,
			);
		}
		// The Pro-only "several shipping classes" choice is listed by the old arrays only once classes are picked.
		if ( ! isset( $fields['multiple_shipping_priority'] ) ) {
			$fields['multiple_shipping_priority'] = array(
				'type'    => 'select',
				'default' => 'highest',
				'choices' => array(
					'highest' => __( 'Use the highest amount', 'amount-left-free-shipping-woocommerce' ),
					'lowest'  => __( 'Use the lowest amount', 'amount-left-free-shipping-woocommerce' ),
				),
				'section' => 'manual_min_amount',
			);
		}
		// Texts the engine reads since 3.0.0 (shown on the Messages page).
		$fields += array(
			'info_content_almost'           => array( 'type' => 'html', 'default' => '', 'textarea' => true, 'section' => 'messages' ),
			'almost_percent'                => array( 'type' => 'number', 'default' => 20, 'min' => 1, 'section' => 'messages' ),
			'info_content_no_free_shipping' => array( 'type' => 'html', 'default' => '', 'textarea' => true, 'section' => 'messages' ),
			'info_content_coupon_needed'    => array( 'type' => 'html', 'default' => __( 'Add your free shipping coupon to get free delivery.', 'amount-left-free-shipping-woocommerce' ), 'textarea' => true, 'section' => 'messages' ),
		);
		// The engine reads -1 as "do nothing" until this is saved, whatever the old settings array claims.
		if ( isset( $fields['sv_minusone'] ) ) {
			$fields['sv_minusone']['default'] = 'disable';
		}
		/**
		 * New option keys the admin screen may save: key (without prefix) => array( 'type' => 'yesno' | 'text' | 'html' |
		 * 'number' | 'select' | 'multiselect' | 'color', 'default' => ..., 'choices' => array() ).
		 *
		 * @since 3.0.0
		 */
		$fields = (array) apply_filters( 'alg_wc_alfs_settings_keys', $fields );
		foreach ( $fields as $key => $f ) {
			$f = wp_parse_args( (array) $f, array(
				'type'     => 'text',
				'default'  => '',
				'choices'  => array(),
				'title'    => '',
				'desc'     => '',
				'section'  => 'other',
				'min'      => null,
				'textarea' => false,
			) );
			if ( empty( $f['option'] ) ) {
				$f['option'] = ( 0 === strpos( $key, 'alg_wc_left_to_free' ) ? $key : self::PREFIX . $key );
			}
			if ( ! is_array( $f['choices'] ) ) {
				$f['choices'] = array();
			}
			if ( '' === $f['title'] ) {
				$f['title'] = ucfirst( str_replace( '_', ' ', $key ) );
			}
			if ( 'number' === $f['type'] && null === $f['min'] && preg_match( '/height|font_size|font_weight|_hide$|_amount$/', $key ) ) {
				$f['min'] = 0; // Sizes and amounts are never negative.
			}
			$fields[ $key ] = $f;
			if ( ! $this->is_pro() && $this->is_pro_only( $key ) ) {
				unset( $fields[ $key ] );
			}
		}
		$this->fields = $fields;
		return $this->fields;
	}

	/**
	 * get_field.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Key (an array key like `mma_roles_val[x]` returns its array field).
	 *
	 * @return array|null
	 */
	function get_field( $key ) {
		list( $base ) = $this->parse_key( $key );
		$fields       = $this->get_fields();
		return ( isset( $fields[ $base ] ) ? $fields[ $base ] : null );
	}

	/**
	 * parse_key.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Key, maybe with a sub key in brackets.
	 *
	 * @return array( base, sub or null )
	 */
	function parse_key( $key ) {
		$key = (string) $key;
		if ( preg_match( '/^([A-Za-z0-9_]+)\[([^\[\]]*)\]$/', $key, $m ) ) {
			return array( $m[1], $m[2] );
		}
		return array( $key, null );
	}

	/**
	 * get.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key Key without the prefix.
	 *
	 * @return mixed Stored value, or the code default.
	 */
	function get( $key ) {
		list( $base, $sub ) = $this->parse_key( $key );
		$field              = $this->get_field( $base );
		$option             = $this->option_name( $base );
		if ( null !== $sub ) {
			$all = get_option( $option, array() );
			return ( is_array( $all ) && isset( $all[ $sub ] ) ? $all[ $sub ] : '' );
		}
		return get_option( $option, ( $field ? $field['default'] : '' ) );
	}

	/**
	 * valid_sub_key.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $sub Sub key, e.g. `customer|currencies:EUR|zones:z1`.
	 *
	 * @return bool
	 */
	function valid_sub_key( $sub ) {
		return ( is_string( $sub ) && '' !== $sub && strlen( $sub ) <= 500 && sanitize_text_field( $sub ) === $sub && ! preg_match( '/[\[\]<>"\']/', $sub ) );
	}

	/**
	 * sanitize.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key   Key without the prefix.
	 * @param mixed  $value Raw value.
	 *
	 * @return mixed|WP_Error
	 */
	function sanitize( $key, $value ) {
		list( $base, $sub ) = $this->parse_key( $key );
		$field              = $this->get_field( $base );
		if ( ! $field ) {
			return new WP_Error( 'alfs_unknown_key', __( 'This setting cannot be changed here.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 400 ) );
		}
		if ( 'amounts' === $field['type'] ) {
			if ( null === $sub || ! $this->valid_sub_key( $sub ) ) {
				return new WP_Error( 'alfs_bad_key', __( 'This amount cannot be saved.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 400 ) );
			}
			if ( null === $value ) {
				return null; // Remove the row.
			}
			return $this->sanitize_number( $value, ( null !== $field['min'] ? $field['min'] : -1 ) );
		}
		if ( null !== $sub ) {
			return new WP_Error( 'alfs_bad_key', __( 'This setting cannot be changed here.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 400 ) );
		}
		switch ( $field['type'] ) {
			case 'yesno':
				return ( in_array( $value, array( true, 1, '1', 'yes', 'on', 'true' ), true ) ? 'yes' : 'no' );
			case 'html':
				$value = ( is_scalar( $value ) ? (string) $value : '' );
				return ( current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value ) );
			case 'number':
				$allow_empty = in_array( $base, array( 'manual_min_amount', 'min_cart_amount' ), true );
				$number      = $this->sanitize_number( $value, $field['min'] );
				if ( '' === $number && ! $allow_empty ) {
					return (string) $field['default'];
				}
				return $number;
			case 'select':
				$value = ( is_scalar( $value ) ? (string) $value : '' );
				if ( in_array( $value, array_map( 'strval', array_keys( $field['choices'] ) ), true ) || ( '' !== $value && (string) $this->get( $base ) === $value ) ) {
					return $value;
				}
				return new WP_Error( 'alfs_bad_choice', __( 'Pick one of the listed choices.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 400 ) );
			case 'multiselect':
				$values = array();
				$keys   = array_map( 'strval', array_keys( $field['choices'] ) );
				foreach ( (array) $value as $v ) {
					if ( ! is_scalar( $v ) || '' === (string) $v ) {
						continue;
					}
					$v = sanitize_text_field( (string) $v );
					if ( empty( $keys ) || in_array( $v, $keys, true ) ) {
						$values[] = $v;
					}
				}
				return array_values( array_unique( $values ) );
			case 'color':
				$value = ( is_scalar( $value ) ? trim( (string) $value ) : '' );
				if ( '' === $value ) {
					return (string) $field['default'];
				}
				$color = sanitize_hex_color( $value );
				if ( empty( $color ) ) {
					return new WP_Error( 'alfs_bad_color', __( 'Use a colour like #1F7A43.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 400 ) );
				}
				return $color;
			default:
				return sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
		}
	}

	/**
	 * sanitize_number.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param mixed $value Raw value.
	 * @param mixed $min   Lowest allowed value or null.
	 *
	 * @return string|WP_Error Empty string for an empty field (the caller decides what empty means).
	 */
	function sanitize_number( $value, $min = null ) {
		$value = ( is_scalar( $value ) ? trim( (string) $value ) : '' );
		if ( '' === $value ) {
			return '';
		}
		if ( false !== strpos( $value, ',' ) && false === strpos( $value, '.' ) ) {
			$value = str_replace( ',', '.', $value );
		}
		if ( ! is_numeric( $value ) ) {
			return new WP_Error( 'alfs_bad_number', __( 'Enter a number.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 400 ) );
		}
		if ( null !== $min && '' !== $min && (float) $value < (float) $min ) {
			/* translators: %s: Lowest allowed number. */
			return new WP_Error( 'alfs_low_number', sprintf( __( 'Enter %s or more.', 'amount-left-free-shipping-woocommerce' ), $min ), array( 'status' => 400 ) );
		}
		return $value;
	}

	/**
	 * save.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key   Key without the prefix.
	 * @param mixed  $value Raw value.
	 *
	 * @return mixed|WP_Error The stored value.
	 */
	function save( $key, $value ) {
		$clean = $this->sanitize( $key, $value );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		list( $base, $sub ) = $this->parse_key( $key );
		$option             = $this->option_name( $base );
		if ( null !== $sub ) {
			$all = get_option( $option, array() );
			$all = ( is_array( $all ) ? $all : array() );
			if ( null === $clean ) {
				unset( $all[ $sub ] );
			} else {
				$all[ $sub ] = $clean;
			}
			update_option( $option, $all );
			return $clean;
		}
		update_option( $option, $clean );
		/**
		 * Fires after the admin screen saved one setting.
		 *
		 * @since 3.0.0
		 */
		do_action( 'alg_wc_alfs_admin_setting_saved', $key, $clean );
		return $clean;
	}

	/**
	 * is_unchanged.
	 *
	 * True when a sanitized value equals what the store uses now (stored value or code default).
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param string $key   Key.
	 * @param mixed  $clean Sanitized value.
	 *
	 * @return bool
	 */
	function is_unchanged( $key, $clean ) {
		$now   = $this->get( $key );
		$field = $this->get_field( $key );
		if ( $field && in_array( $field['type'], array( 'number', 'amounts' ), true ) && is_scalar( $clean ) && is_scalar( $now ) &&
			( '' === (string) $clean || is_numeric( $clean ) ) && ( '' === (string) $now || is_numeric( $now ) ) ) {
			return ( (float) $clean === (float) $now );
		}
		if ( is_array( $clean ) || is_array( $now ) ) {
			$a = array_map( 'strval', (array) $clean );
			$b = array_map( 'strval', array_filter( (array) $now, 'is_scalar' ) );
			sort( $a );
			sort( $b );
			return $a === $b;
		}
		return str_replace( "\r\n", "\n", (string) $clean ) === str_replace( "\r\n", "\n", (string) $now );
	}

	/**
	 * reset_all.
	 *
	 * Deletes every option the screen manages, so the code defaults apply again (same as the old "Reset section
	 * settings" box, for all sections at once). Shipping zones and orders are not touched.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return int Number of options deleted.
	 */
	function reset_all() {
		$done = 0;
		foreach ( $this->get_fields() as $key => $field ) {
			if ( delete_option( $field['option'] ) ) {
				$done++;
			}
		}
		/**
		 * Fires after the admin screen put every setting back to its default.
		 *
		 * @since 3.0.0
		 */
		do_action( 'alg_wc_alfs_admin_settings_reset', $done );
		return $done;
	}

}

endif;
