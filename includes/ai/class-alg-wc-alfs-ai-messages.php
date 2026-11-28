<?php
/**
 * Amount Left for Free Shipping for WooCommerce - AI: write the bar's messages (A2).
 *
 * One AI call per language. The answer is checked: every placeholder the text needs must stay exactly as it is, and no
 * placeholder may be invented; otherwise the answer is not used and its credits are given back. The drafts go into the
 * Messages fields in the browser and are saved only when the merchant saves.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_AI_Messages' ) ) :

class Alg_WC_Left_To_Free_Shipping_AI_Messages {

	/**
	 * Model, output tokens at most per language, task name in usage.
	 */
	const MODEL      = 'claude-haiku-5-5';
	const MAX_TOKENS = 700;
	const TASK       = 'message-writer';

	/**
	 * Languages per click at most.
	 */
	const MAX_LANGUAGES = 10;

	/**
	 * The AI module.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_AI
	 */
	protected $ai;

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   Alg_WC_Left_To_Free_Shipping_AI $ai The AI module.
	 */
	function __construct( $ai ) {
		$this->ai = $ai;
	}

	/**
	 * placeholders.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array Placeholder (with % signs) => what it shows.
	 */
	function placeholders() {
		return array(
			'%amount_left_for_free_shipping%'     => 'the amount still missing for free shipping, as a price',
			'%free_shipping_min_amount%'          => 'the free shipping amount, as a price',
			'%current_cart_total%'                => 'the cart total, as a price',
			'%amount_left_for_free_shipping_raw%' => 'the amount still missing, as a plain number',
			'%free_shipping_min_amount_raw%'      => 'the free shipping amount, as a plain number',
			'%current_cart_total_raw%'            => 'the cart total, as a plain number',
			'%progress_bar%'                      => 'a progress bar drawing',
		);
	}

	/**
	 * states.
	 *
	 * The keys are option keys without the `alg_wc_left_to_free_shipping_` prefix; the first key gives the current
	 * text. The browser fills every field of the listed keys it finds on the Messages page.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array state => label, about (for the AI), keys, allowed (placeholders), required (when the current
	 *                text has none).
	 */
	function states() {
		$all = array_keys( $this->placeholders() );
		return array(
			'below'   => array(
				'label'    => __( 'Below the goal', 'amount-left-free-shipping-woocommerce' ),
				'about'    => 'The cart is below the free shipping amount. Say how much more is needed.',
				'keys'     => $this->below_keys(),
				'allowed'  => $all,
				'required' => array( '%amount_left_for_free_shipping%' ),
			),
			'almost'  => array(
				'label'    => __( 'Almost there', 'amount-left-free-shipping-woocommerce' ),
				'about'    => 'The cart is close to the free shipping amount (within 20%). Encourage one more small item.',
				'keys'     => array( 'info_content_almost' ),
				'allowed'  => $all,
				'required' => array( '%amount_left_for_free_shipping%' ),
			),
			'reached' => array(
				'label'    => __( 'Free shipping reached', 'amount-left-free-shipping-woocommerce' ),
				'about'    => 'The cart has reached free shipping. Celebrate briefly.',
				'keys'     => array( 'info_content_reached' ),
				'allowed'  => array( '%free_shipping_min_amount%', '%current_cart_total%', '%free_shipping_min_amount_raw%', '%current_cart_total_raw%' ),
				'required' => array(),
			),
			'empty'   => array(
				'label'    => __( 'Empty cart', 'amount-left-free-shipping-woocommerce' ),
				'about'    => 'The cart is empty. Say from which order value shipping is free.',
				'keys'     => array( 'info_content_empty_cart' ),
				'allowed'  => array( '%free_shipping_min_amount%', '%free_shipping_min_amount_raw%' ),
				'required' => array( '%free_shipping_min_amount%' ),
			),
			'none'    => array(
				'label'    => __( 'No free shipping to the shopper\'s country', 'amount-left-free-shipping-woocommerce' ),
				'about'    => 'The store offers no free shipping to the shopper\'s country. Say it kindly, without promising anything.',
				'keys'     => array( 'info_content_no_free_shipping' ),
				'allowed'  => array(),
				'required' => array(),
			),
		);
	}

	/**
	 * below_keys.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array The "below the goal" text keys of the places that are switched on (the cart always first), so
	 *                texts of places the store does not use stay as they are.
	 */
	function below_keys() {
		$keys   = array(
			'cart'         => 'info_content_cart',
			'mini_cart'    => 'info_content_mini_cart',
			'checkout'     => 'info_content_checkout',
			'store_notice' => 'info_content_store_notice',
			'add_to_cart'  => 'info_content_add_to_cart',
			'wc_notice'    => 'default_notice_content',
		);
		$out    = array( 'info_content_cart' );
		$status = alg_wc_left_to_free_shipping()->get_module( 'status' );
		if ( $status && method_exists( $status, 'places' ) ) {
			foreach ( (array) $status->places() as $place => $p ) {
				if ( ! empty( $p['on'] ) && isset( $keys[ $place ] ) ) {
					$out[] = $keys[ $place ];
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * current_text.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $state State.
	 *
	 * @return  string The text the store uses now for this state.
	 */
	function current_text( $state ) {
		$states = $this->states();
		$key    = $states[ $state ]['keys'][0];
		$def    = '';
		if ( 'below' === $state && isset( alg_wc_left_to_free_shipping()->core ) && method_exists( alg_wc_left_to_free_shipping()->core, 'get_default_content' ) ) {
			$def = alg_wc_left_to_free_shipping()->core->get_default_content();
		} elseif ( 'reached' === $state ) {
			$def = __( 'You have free delivery!', 'amount-left-free-shipping-woocommerce' );
		}
		return trim( (string) alg_wc_alfs_option( $key, $def ) );
	}

	/**
	 * found_placeholders.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $text Text.
	 *
	 * @return  array Placeholders in the text (unique).
	 */
	function found_placeholders( $text ) {
		preg_match_all( '/%[A-Za-z0-9_]+%/', (string) $text, $m );
		return array_values( array_unique( $m[0] ) );
	}

	/**
	 * rules.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array state => array( allowed, required ): the placeholders the current texts use are kept.
	 */
	function rules() {
		$known = array_keys( $this->placeholders() );
		$rules = array();
		foreach ( $this->states() as $state => $s ) {
			$used     = array_values( array_intersect( $this->found_placeholders( $this->current_text( $state ) ), $known ) );
			$required = ( empty( $used ) ? $s['required'] : $used );
			$rules[ $state ] = array(
				'allowed'  => array_values( array_unique( array_merge( $s['allowed'], $used ) ) ),
				'required' => array_values( array_unique( $required ) ),
			);
		}
		return $rules;
	}

	/**
	 * languages.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array Rows: code, name (English), native, default (bool). WPML or Polylang: every active language.
	 */
	function languages() {
		$out = array();
		if ( function_exists( 'pll_languages_list' ) && function_exists( 'pll_default_language' ) ) {
			$default = (string) pll_default_language();
			foreach ( (array) pll_languages_list( array( 'fields' => '' ) ) as $lang ) {
				if ( is_object( $lang ) && ! empty( $lang->slug ) ) {
					$out[] = array(
						'code'    => (string) $lang->slug,
						'name'    => $this->english_name( isset( $lang->locale ) ? $lang->locale : $lang->slug, $lang->name ),
						'native'  => (string) $lang->name,
						'default' => ( $lang->slug === $default ),
					);
				}
			}
		} elseif ( has_filter( 'wpml_active_languages' ) ) {
			$default = (string) apply_filters( 'wpml_default_language', '' );
			foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $code => $lang ) {
				$out[] = array(
					'code'    => (string) $code,
					'name'    => $this->english_name( isset( $lang['default_locale'] ) ? $lang['default_locale'] : $code, isset( $lang['translated_name'] ) ? $lang['translated_name'] : $code ),
					'native'  => ( isset( $lang['native_name'] ) ? (string) $lang['native_name'] : (string) $code ),
					'default' => ( $code === $default ),
				);
			}
		}
		if ( empty( $out ) ) {
			$locale = get_locale();
			$name   = $this->english_name( $locale, $locale );
			$out[]  = array(
				'code'    => $locale,
				'name'    => $name,
				'native'  => $this->native_name( $locale, $name ),
				'default' => true,
			);
		}
		return $out;
	}

	/**
	 * english_name.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $locale   Locale or language code.
	 * @param   string $fallback Name to use when unknown.
	 *
	 * @return  string English name of the language, for the AI.
	 */
	function english_name( $locale, $fallback ) {
		if ( function_exists( 'locale_get_display_name' ) ) {
			$name = locale_get_display_name( $locale, 'en' );
			if ( $name && $name !== $locale ) {
				return $name;
			}
		}
		if ( 0 === strpos( (string) $locale, 'en' ) ) {
			return 'English';
		}
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		$all = wp_get_available_translations();
		return ( isset( $all[ $locale ]['english_name'] ) ? $all[ $locale ]['english_name'] : (string) $fallback );
	}

	/**
	 * native_name.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  string Name of the language in itself, for the screen.
	 */
	function native_name( $locale, $fallback ) {
		if ( 0 === strpos( (string) $locale, 'en' ) ) {
			return $fallback;
		}
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		$all = wp_get_available_translations();
		return ( isset( $all[ $locale ]['native_name'] ) ? $all[ $locale ]['native_name'] : (string) $fallback );
	}

	/**
	 * tones.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array tone => array( label, words for the AI ).
	 */
	function tones() {
		return array(
			'friendly' => array( __( 'Friendly', 'amount-left-free-shipping-woocommerce' ), 'friendly and warm' ),
			'short'    => array( __( 'Short', 'amount-left-free-shipping-woocommerce' ), 'as short as possible, a few words each' ),
			'premium'  => array( __( 'Premium', 'amount-left-free-shipping-woocommerce' ), 'calm, polished and premium, no exclamation marks' ),
			'playful'  => array( __( 'Playful', 'amount-left-free-shipping-woocommerce' ), 'playful and light, at most one exclamation mark per text' ),
		);
	}

	/**
	 * system_prompt.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $tone     Tone key.
	 * @param   string $language English name of the language.
	 *
	 * @return  string
	 */
	function system_prompt( $tone, $language ) {
		$tones = $this->tones();
		$store = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		return 'You write the short texts of a free shipping progress bar for the online store "' . $store . '". ' .
			'Write every text in ' . $language . '. Tone: ' . $tones[ $tone ][1] . '. ' .
			'Rules: keep every placeholder written between percent signs exactly as given, character for character, never translated; use only the placeholders listed for each text and every one marked as required. ' .
			'Make no promises the store did not make: no delivery times, no prices, no discounts, no gifts. Each text under 90 characters. Plain text: no HTML, no markdown, no emoji, no dashes. ' .
			'Answer with JSON only, no other text: {"below":"...","almost":"...","reached":"...","empty":"...","none":"..."}.';
	}

	/**
	 * prompt.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $rules Placeholder rules per state.
	 *
	 * @return  string
	 */
	function prompt( $rules ) {
		$meaning = $this->placeholders();
		$data    = array(
			'store_country' => WC()->countries->get_base_country(),
			'currency'      => get_woocommerce_currency(),
			'texts'         => array(),
		);
		foreach ( $this->states() as $state => $s ) {
			$allowed = array();
			foreach ( $rules[ $state ]['allowed'] as $ph ) {
				$allowed[ $ph ] = ( isset( $meaning[ $ph ] ) ? $meaning[ $ph ] : 'keep as is' );
			}
			$data['texts'][ $state ] = array(
				'when'                  => $s['about'],
				'placeholders_allowed'  => ( empty( $allowed ) ? 'none' : $allowed ),
				'placeholders_required' => $rules[ $state ]['required'],
				'current_text'          => wp_strip_all_tags( $this->current_text( $state ) ),
			);
		}
		return "Write the five texts of the bar.\n" . wp_json_encode( $data );
	}

	/**
	 * check.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $text  The AI answer.
	 * @param   array  $rules Placeholder rules per state.
	 *
	 * @return  array|WP_Error state => text, or an error saying which text lost or invented a placeholder.
	 */
	function check( $text, $rules ) {
		$json = $this->ai->decode_json( $text );
		if ( ! is_array( $json ) ) {
			return new WP_Error( 'alfs_ai_bad_answer', 'not json' );
		}
		$states = $this->states();
		$out    = array();
		foreach ( $states as $state => $s ) {
			$draft = ( isset( $json[ $state ] ) && is_string( $json[ $state ] ) ? $this->ai->clean_text( $json[ $state ] ) : '' );
			if ( '' === $draft || mb_strlen( $draft ) > 300 ) {
				return new WP_Error( 'alfs_ai_bad_answer', 'missing ' . $state );
			}
			$found = $this->found_placeholders( $draft );
			$lost  = array_diff( $rules[ $state ]['required'], $found );
			$extra = array_diff( $found, $rules[ $state ]['allowed'] );
			if ( ! empty( $lost ) || ! empty( $extra ) ) {
				return new WP_Error( 'alfs_ai_placeholder', sprintf(
					/* translators: %s: Name of a message, for example "Almost there". */
					__( 'The AI lost or changed an amount tag in "%s", so these texts were not used.', 'amount-left-free-shipping-woocommerce' ),
					$s['label']
				) );
			}
			$out[ $state ] = $draft;
		}
		return $out;
	}

	/**
	 * write.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $tone  Tone key.
	 * @param   array  $codes Language codes.
	 *
	 * @return  array|WP_Error languages (code, name, native, default, drafts or error, refunded), states (label, keys),
	 *                credits, balance, pill. A WP_Error when nothing could be written.
	 */
	function write( $tone, $codes ) {
		$tones = $this->tones();
		$tone  = ( isset( $tones[ $tone ] ) ? $tone : 'friendly' );
		$langs = array();
		foreach ( $this->languages() as $lang ) {
			if ( in_array( $lang['code'], (array) $codes, true ) ) {
				$langs[] = $lang;
			}
		}
		if ( empty( $langs ) ) {
			foreach ( $this->languages() as $lang ) {
				if ( $lang['default'] ) {
					$langs[] = $lang;
				}
			}
		}
		$langs  = array_slice( $langs, 0, self::MAX_LANGUAGES );
		$rules  = $this->rules();
		$prompt = $this->prompt( $rules );
		$out    = array();
		$last   = null;
		$ok     = 0;
		foreach ( $langs as $lang ) {
			$r = $this->ai->complete( $this->system_prompt( $tone, $lang['name'] ), $prompt, self::TASK, self::MODEL, self::MAX_TOKENS );
			if ( is_wp_error( $r ) ) {
				if ( 0 === $ok && in_array( $r->get_error_code(), array( 'alfs_ai_not_connected', 'alfs_ai_low_credits', 'alfs_ai_missing' ), true ) ) {
					return $r; // Nothing can work: say so at once.
				}
				$lang['error'] = $r->get_error_message();
				$out[]         = $lang;
				continue;
			}
			$drafts = $this->check( $r['text'], $rules );
			if ( is_wp_error( $drafts ) ) {
				$err           = $this->ai->reject( $r, $drafts );
				$lang['error'] = $err->get_error_message();
				$out[]         = $lang;
				continue;
			}
			$lang['drafts'] = $drafts;
			$out[]          = $lang;
			$last           = $r;
			$ok++;
		}
		if ( 0 === $ok ) {
			$first = ( isset( $out[0]['error'] ) ? $out[0]['error'] : __( 'The AI could not write the texts. Please try again.', 'amount-left-free-shipping-woocommerce' ) );
			return new WP_Error( 'alfs_ai_no_drafts', $first, array( 'status' => 502 ) );
		}
		$states = array();
		foreach ( $this->states() as $state => $s ) {
			$states[ $state ] = array(
				'label' => $s['label'],
				'keys'  => $s['keys'],
			);
		}
		return array_merge( array(
			'languages' => $out,
			'states'    => $states,
		), $this->ai->charge_info( $last ) );
	}

}

endif;
