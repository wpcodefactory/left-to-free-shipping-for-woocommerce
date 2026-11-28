<?php
/**
 * Amount Left for Free Shipping for WooCommerce - AI.
 *
 * AI on WPFactory AI credits, through the bundled wpfactory/wpfactory-ai library (one site connection and one wallet
 * for every WPFactory plugin): "Suggest an amount with AI" per shipping zone (A1) with its free local order numbers,
 * and "Write with AI" for the bar's messages (A2). Free and Pro alike. Nothing is sent to WPFactory until an
 * administrator connects the site on the AI Credits screen, and nothing is sent until someone clicks an AI button.
 *
 * Filter `alfs_ai_complete` ( $result, $system, $prompt, $task ): return a string (the answer) or a WP_Error to skip
 * the WPFactory AI call, for tests or for another AI service.
 *
 * @version 3.0.0
 * @since   3.0.0
 * @author  WPFactory
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Alg_WC_Left_To_Free_Shipping_AI' ) ) :

class Alg_WC_Left_To_Free_Shipping_AI {

	/**
	 * Product id on the WPFactory AI server.
	 */
	const PRODUCT = 'free-shipping-bar';

	/**
	 * REST namespace.
	 */
	const NS = 'alfs/v1';

	/**
	 * Local order numbers.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_AI_Stats
	 */
	public $stats;

	/**
	 * A1: suggested amounts.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_AI_Threshold
	 */
	public $threshold;

	/**
	 * A2: messages.
	 *
	 * @var Alg_WC_Left_To_Free_Shipping_AI_Messages
	 */
	public $messages;

	/**
	 * Constructor.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function __construct() {
		$this->stats     = require_once __DIR__ . '/class-alg-wc-alfs-ai-stats.php';
		require_once __DIR__ . '/class-alg-wc-alfs-ai-threshold.php';
		require_once __DIR__ . '/class-alg-wc-alfs-ai-messages.php';
		$this->threshold = new Alg_WC_Left_To_Free_Shipping_AI_Threshold( $this );
		$this->messages  = new Alg_WC_Left_To_Free_Shipping_AI_Messages( $this );

		add_action( 'init', array( $this, 'register_product' ), 5 );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ), 20 );
		add_action( 'alg_wc_alfs_admin_header_right', array( $this, 'header_pill' ) );
		add_action( 'alg_wc_alfs_admin_status_cards', array( $this, 'status_card' ) );
		add_action( 'alg_wc_alfs_admin_amounts_actions', array( $this, 'amounts_actions' ) );
		add_action( 'alg_wc_alfs_admin_messages_actions', array( $this, 'messages_actions' ) );
	}

	/**
	 * library.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  \WPFactory\AI\Client|null The WPFactory AI library, when bundled.
	 */
	function library() {
		return ( function_exists( 'wpfactory_ai' ) ? wpfactory_ai() : null );
	}

	/**
	 * register_product.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function register_product() {
		if ( $this->library() ) {
			$this->library()->register_product( self::PRODUCT, array( 'name' => __( 'Free Shipping Bar', 'amount-left-free-shipping-woocommerce' ) ) );
		}
	}

	/**
	 * handled_elsewhere.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  bool True when something answers AI requests through the `alfs_ai_complete` filter (tests, or another
	 *               AI service in Pro).
	 */
	function handled_elsewhere() {
		return (bool) has_filter( 'alfs_ai_complete' );
	}

	/**
	 * ready.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  bool True when an AI button can ask the AI now.
	 */
	function ready() {
		return ( $this->handled_elsewhere() || ( $this->library() && $this->library()->is_connected() ) );
	}

	/**
	 * can_connect.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  bool True when the current user may open the AI Credits screen.
	 */
	function can_connect() {
		return current_user_can( (string) apply_filters( 'wpfactory_ai_capability', 'manage_options' ) ); // phpcs:ignore WordPress.WP.Capabilities.Undetermined
	}

	/**
	 * screen_url.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  string The AI Credits screen (connect, credits, buy).
	 */
	function screen_url() {
		return ( $this->library() ? $this->library()->admin_url() : admin_url() );
	}

	/**
	 * user_language.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  string English name of the current user's language, for AI answers shown to them.
	 */
	function user_language() {
		$locale = ( function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale() );
		return $this->messages->english_name( $locale, 'English' );
	}

	/**
	 * not_connected.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  WP_Error With the "Turn on AI" link for people who may connect.
	 */
	function not_connected() {
		$can = $this->can_connect();
		return new WP_Error( 'alfs_ai_not_connected',
			( $can ?
				__( 'AI is not turned on yet. Connect this site to WPFactory AI first; nothing is sent before that.', 'amount-left-free-shipping-woocommerce' ) :
				__( 'AI is not turned on yet. Ask a site administrator to connect this site to WPFactory AI.', 'amount-left-free-shipping-woocommerce' ) ),
			array(
				'status' => 409,
				'link'   => ( $can ? $this->screen_url() : '' ),
				'label'  => ( $can ? __( 'Turn on AI', 'amount-left-free-shipping-woocommerce' ) : '' ),
			)
		);
	}

	/**
	 * request_body.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $system     System prompt.
	 * @param   string $prompt     User prompt.
	 * @param   string $model      Model.
	 * @param   int    $max_tokens Output tokens at most.
	 *
	 * @return  array Anthropic Messages API body. Short answers: low effort and no thinking, so the small token
	 *                limit goes to the answer.
	 */
	function request_body( $system, $prompt, $model, $max_tokens ) {
		$body = array(
			'model'         => $model,
			'max_tokens'    => (int) $max_tokens,
			'system'        => $system,
			'messages'      => array(
				array(
					'role'    => 'user',
					'content' => $prompt,
				),
			),
			'output_config' => array( 'effort' => 'low' ),
			'thinking'      => array( 'type' => ( 0 === strpos( $model, 'claude-sonnet-5-5' ) ? 'between_tools' : 'disabled' ) ),
		);
		/**
		 * The AI request body.
		 *
		 * @param array  $body  Anthropic Messages API body.
		 * @param string $model Model.
		 */
		return (array) apply_filters( 'alfs_ai_request_body', $body, $model );
	}

	/**
	 * complete.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $system     System prompt.
	 * @param   string $prompt     User prompt.
	 * @param   string $task       Task name in usage.
	 * @param   string $model      Model.
	 * @param   int    $max_tokens Output tokens at most.
	 *
	 * @return  array|WP_Error text, request_id ('' when answered elsewhere), credits, balance. Errors are plain,
	 *                ready to show; nothing is charged on errors.
	 */
	function complete( $system, $prompt, $task, $model, $max_tokens ) {
		/**
		 * Answers an AI request without WPFactory AI (tests, another AI service): a string or a WP_Error.
		 *
		 * @param null|string|WP_Error $result Null to ask WPFactory AI.
		 * @param string               $system System prompt.
		 * @param string               $prompt User prompt.
		 * @param string               $task   Task: threshold-advisor or message-writer.
		 */
		$result = apply_filters( 'alfs_ai_complete', null, $system, $prompt, $task );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( is_string( $result ) ) {
			return array(
				'text'       => $result,
				'request_id' => '',
				'credits'    => null,
				'balance'    => null,
			);
		}
		$ai = $this->library();
		if ( ! $ai ) {
			return new WP_Error( 'alfs_ai_missing', __( 'AI is not available in this copy of the plugin.', 'amount-left-free-shipping-woocommerce' ), array( 'status' => 500 ) );
		}
		if ( ! $ai->is_connected() ) {
			return $this->not_connected();
		}
		$r = $ai->call( self::PRODUCT, $this->request_body( $system, $prompt, $model, $max_tokens ), array( 'task' => $task ) );
		if ( is_wp_error( $r ) ) {
			$data = (array) $r->get_error_data();
			if ( 'wpfactory_ai_insufficient_credits' === $r->get_error_code() ) {
				$needed = (int) ( isset( $data['estimate'] ) ? $data['estimate'] : 0 );
				$left   = (int) ( isset( $data['balance'] ) ? $data['balance'] : 0 );
				return new WP_Error( 'alfs_ai_low_credits',
					sprintf(
						/* translators: 1: Credits needed, 2: Credits left. */
						__( 'Not enough AI credits: this needs about %1$s and %2$s are left. Nothing was charged.', 'amount-left-free-shipping-woocommerce' ),
						number_format_i18n( $needed ), number_format_i18n( $left )
					),
					array(
						'status' => 402,
						'link'   => ( $this->can_connect() ? $ai->buy_url() : '' ),
						'label'  => ( $this->can_connect() ? __( 'Buy credits', 'amount-left-free-shipping-woocommerce' ) : '' ),
						'needed' => $needed,
						'left'   => $left,
					)
				);
			}
			if ( 'wpfactory_ai_not_connected' === $r->get_error_code() ) {
				return $this->not_connected();
			}
			return new WP_Error( 'alfs_ai_failed', $r->get_error_message(), array( 'status' => 502 ) );
		}
		$text = '';
		foreach ( (array) ( isset( $r['message']['content'] ) ? $r['message']['content'] : array() ) as $block ) {
			if ( is_array( $block ) && isset( $block['text'] ) && ( ! isset( $block['type'] ) || 'text' === $block['type'] ) ) {
				$text .= $block['text'];
			}
		}
		$out = array(
			'text'       => trim( $text ),
			'request_id' => (string) $r['request_id'],
			'credits'    => (int) $r['credits'],
			'balance'    => (int) $r['balance'],
		);
		if ( '' === $out['text'] ) {
			return $this->reject( $out, new WP_Error( 'alfs_ai_empty', 'empty' ) );
		}
		return $out;
	}

	/**
	 * refund.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $request_id Request id from complete().
	 *
	 * @return  bool True when the credits came back.
	 */
	function refund( $request_id ) {
		if ( '' === (string) $request_id || ! $this->library() ) {
			return false;
		}
		return ! is_wp_error( $this->library()->refund( $request_id ) );
	}

	/**
	 * reject.
	 *
	 * An answer that cannot be used: give its credits back and say so.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array    $r   Result of complete().
	 * @param   WP_Error $why Why (a plain message for alfs_ai_placeholder, else a technical note).
	 *
	 * @return  WP_Error
	 */
	function reject( $r, $why ) {
		$refunded = $this->refund( isset( $r['request_id'] ) ? $r['request_id'] : '' );
		$message  = ( 'alfs_ai_placeholder' === $why->get_error_code() ?
			$why->get_error_message() :
			__( 'The AI answer could not be used. Please try again.', 'amount-left-free-shipping-woocommerce' ) );
		if ( $refunded ) {
			$message .= ' ' . __( 'Your credits were given back.', 'amount-left-free-shipping-woocommerce' );
		}
		/**
		 * An AI answer was rejected.
		 *
		 * @param WP_Error $why      Why.
		 * @param bool     $refunded Credits given back.
		 * @param array    $r        Result of complete().
		 */
		do_action( 'alfs_ai_rejected', $why, $refunded, $r );
		return new WP_Error( 'alfs_ai_bad_answer', $message, array(
			'status'   => 502,
			'refunded' => $refunded,
		) );
	}

	/**
	 * charge_info.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array|null $r Result of complete().
	 *
	 * @return  array credits, credits_text, balance, balance_text.
	 */
	function charge_info( $r ) {
		$balance = ( is_array( $r ) && null !== $r['balance'] ? (int) $r['balance'] : null );
		$credits = ( is_array( $r ) ? $r['credits'] : null );
		return array(
			'credits'      => $credits,
			/* translators: %s: Number of credits. */
			'credits_text' => ( null === $credits ? '' : sprintf( _n( 'Used %s credit.', 'Used %s credits.', (int) $credits, 'amount-left-free-shipping-woocommerce' ), number_format_i18n( (float) $credits ) ) ),
			'balance'      => $balance,
			/* translators: %s: Number of credits. */
			'balance_text' => ( null === $balance ? '' : sprintf( _n( '%s credit', '%s credits', $balance, 'amount-left-free-shipping-woocommerce' ), number_format_i18n( $balance ) ) ),
		);
	}

	/**
	 * decode_json.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $text AI answer, maybe in a code fence.
	 *
	 * @return  array|null
	 */
	function decode_json( $text ) {
		$text  = (string) $text;
		$start = strpos( $text, '{' );
		$end   = strrpos( $text, '}' );
		if ( false === $start || false === $end || $end < $start ) {
			return null;
		}
		$json = json_decode( substr( $text, $start, $end - $start + 1 ), true );
		return ( is_array( $json ) ? $json : null );
	}

	/**
	 * clean_text.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   mixed $text AI text.
	 *
	 * @return  string Plain text on one line, without long dashes.
	 */
	function clean_text( $text ) {
		$text = wp_strip_all_tags( (string) ( is_scalar( $text ) ? $text : '' ) );
		$text = str_replace( array( " \u{2014} ", " \u{2013} ", "\u{2014}", "\u{2013}" ), array( ', ', ', ', ', ', '-' ), $text );
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * register_routes.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function register_routes() {
		$can = array( $this, 'rest_can' );
		register_rest_route( self::NS, '/ai/stats', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'rest_stats' ),
			'permission_callback' => $can,
			'args'                => array( 'fresh' => array( 'type' => 'boolean', 'default' => false ) ),
		) );
		register_rest_route( self::NS, '/ai/threshold', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_threshold' ),
			'permission_callback' => $can,
		) );
		register_rest_route( self::NS, '/ai/threshold/apply', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_apply' ),
			'permission_callback' => $can,
			'args'                => array(
				'zone_id' => array( 'type' => 'integer', 'required' => true, 'minimum' => 0 ),
				'amount'  => array( 'type' => 'number', 'required' => true ),
			),
		) );
		register_rest_route( self::NS, '/ai/threshold/undo', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_undo' ),
			'permission_callback' => $can,
			'args'                => array( 'id' => array( 'type' => 'string', 'required' => true, 'sanitize_callback' => 'sanitize_key' ) ),
		) );
		register_rest_route( self::NS, '/ai/messages', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'rest_messages' ),
			'permission_callback' => $can,
			'args'                => array(
				'tone'      => array( 'type' => 'string', 'default' => 'friendly', 'sanitize_callback' => 'sanitize_key' ),
				'languages' => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'string' ) ),
			),
		) );
	}

	/**
	 * rest_can.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   WP_REST_Request $request Request.
	 *
	 * @return  bool Shop managers and administrators, with the REST nonce of the admin screen.
	 */
	function rest_can( $request ) {
		return ( current_user_can( 'manage_woocommerce' ) && false !== wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' ) );
	}

	/**
	 * rest_error.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   WP_Error $error Error.
	 *
	 * @return  WP_REST_Response code, message, link, label.
	 */
	function rest_error( $error ) {
		$data = (array) $error->get_error_data();
		return new WP_REST_Response( array(
			'code'    => $error->get_error_code(),
			'message' => $error->get_error_message(),
			'link'    => ( isset( $data['link'] ) ? esc_url_raw( $data['link'] ) : '' ),
			'label'   => ( isset( $data['label'] ) ? (string) $data['label'] : '' ),
		), ( isset( $data['status'] ) ? (int) $data['status'] : 400 ) );
	}

	/**
	 * rest_stats.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   WP_REST_Request $request Request.
	 *
	 * @return  WP_REST_Response stats, html (the card body).
	 */
	function rest_stats( $request ) {
		$stats = $this->stats->get( (bool) $request->get_param( 'fresh' ) );
		return new WP_REST_Response( array(
			'stats' => $stats,
			'html'  => $this->stats_html( $stats ),
		) );
	}

	/**
	 * rest_threshold.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  WP_REST_Response
	 */
	function rest_threshold() {
		if ( ! $this->ready() ) {
			return $this->rest_error( $this->not_connected() );
		}
		$result = $this->threshold->suggest();
		return ( is_wp_error( $result ) ? $this->rest_error( $result ) : new WP_REST_Response( $result ) );
	}

	/**
	 * rest_apply.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   WP_REST_Request $request Request.
	 *
	 * @return  WP_REST_Response
	 */
	function rest_apply( $request ) {
		$result = $this->threshold->apply( (int) $request->get_param( 'zone_id' ), (float) $request->get_param( 'amount' ) );
		return ( is_wp_error( $result ) ? $this->rest_error( $result ) : new WP_REST_Response( $result ) );
	}

	/**
	 * rest_undo.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   WP_REST_Request $request Request.
	 *
	 * @return  WP_REST_Response
	 */
	function rest_undo( $request ) {
		$result = $this->threshold->undo( (string) $request->get_param( 'id' ) );
		return ( is_wp_error( $result ) ? $this->rest_error( $result ) : new WP_REST_Response( $result ) );
	}

	/**
	 * rest_messages.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   WP_REST_Request $request Request.
	 *
	 * @return  WP_REST_Response
	 */
	function rest_messages( $request ) {
		if ( ! $this->ready() ) {
			return $this->rest_error( $this->not_connected() );
		}
		$codes  = array_map( 'sanitize_text_field', (array) $request->get_param( 'languages' ) );
		$result = $this->messages->write( (string) $request->get_param( 'tone' ), $codes );
		return ( is_wp_error( $result ) ? $this->rest_error( $result ) : new WP_REST_Response( $result ) );
	}

	/**
	 * is_screen.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  bool True on the plugin's admin screen.
	 */
	function is_screen() {
		return ( isset( $_GET['page'] ) && 'alfs' === sanitize_key( wp_unslash( $_GET['page'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen check only.
	}

	/**
	 * enqueue.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function enqueue() {
		if ( ! $this->is_screen() || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$main = alg_wc_left_to_free_shipping();
		$url  = $main->plugin_url();
		$path = $main->plugin_path();
		$ver  = $main->version . '.' . (int) @filemtime( $path . '/assets/js/alfs-ai.js' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- version string only.
		wp_enqueue_style( 'alfs-ai', $url . '/assets/css/alfs-ai.css', array(), $ver );
		wp_enqueue_script( 'alfs-ai', $url . '/assets/js/alfs-ai.js', array(), $ver, true );
		$last = $this->threshold->last();
		$off  = $this->not_connected();
		$data = (array) $off->get_error_data();
		wp_localize_script( 'alfs-ai', 'alfsAI', array(
			'rest'     => esc_url_raw( rest_url( self::NS . '/' ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'ready'    => ( $this->ready() ? 1 : 0 ),
			'notReady' => array(
				'message' => $off->get_error_message(),
				'link'    => esc_url_raw( $data['link'] ),
				'label'   => $data['label'],
			),
			'last'     => $last,
			'i18n'   => array(
				'asking'       => __( 'Asking the AI...', 'amount-left-free-shipping-woocommerce' ),
				'counting'     => __( 'Counting your orders...', 'amount-left-free-shipping-woocommerce' ),
				'writing'      => __( 'Writing drafts...', 'amount-left-free-shipping-woocommerce' ),
				'error'        => __( 'Something went wrong. Please try again.', 'amount-left-free-shipping-woocommerce' ),
				'now'          => __( 'Now', 'amount-left-free-shipping-woocommerce' ),
				'suggested'    => __( 'Suggested', 'amount-left-free-shipping-woocommerce' ),
				'use'          => __( 'Use this amount', 'amount-left-free-shipping-woocommerce' ),
				'keep'         => __( 'Keep mine', 'amount-left-free-shipping-woocommerce' ),
				'kept'         => __( 'Kept your amount.', 'amount-left-free-shipping-woocommerce' ),
				'same'         => __( 'Your current amount looks right.', 'amount-left-free-shipping-woocommerce' ),
				'undo'         => __( 'Undo', 'amount-left-free-shipping-woocommerce' ),
				/* translators: 1: Shipping zone name, 2: Current amount, 3: Suggested amount. */
				'confirm'      => __( 'Change the free shipping amount in %1$s from %2$s to %3$s? Shoppers in this zone get free shipping from the new amount at once. You can undo this for 30 days.', 'amount-left-free-shipping-woocommerce' ),
				'confirmUndo'  => __( 'Put the old amount back?', 'amount-left-free-shipping-woocommerce' ),
				'noAI'         => __( 'No AI request was needed: no zone has enough orders yet, so nothing was charged.', 'amount-left-free-shipping-woocommerce' ),
				'draftNote'    => __( 'AI draft. Check it, then save.', 'amount-left-free-shipping-woocommerce' ),
				'filled'       => __( 'The drafts are in the fields marked in blue. Nothing is saved until you click Save messages.', 'amount-left-free-shipping-woocommerce' ),
				'noFields'     => __( 'The drafts are below. Copy the ones you like into your messages.', 'amount-left-free-shipping-woocommerce' ),
				'copy'         => __( 'Copy', 'amount-left-free-shipping-woocommerce' ),
				'copied'       => __( 'Copied', 'amount-left-free-shipping-woocommerce' ),
				'pickLanguage' => __( 'Pick at least one language.', 'amount-left-free-shipping-woocommerce' ),
			),
		) );
	}

	/**
	 * sparkle.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  string Sparkle icon (SVG), decorative.
	 */
	function sparkle() {
		return '<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2l2.2 6.3L20 10l-5.8 1.7L12 18l-2.2-6.3L4 10l5.8-1.7z"/></svg>';
	}

	/**
	 * kses.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  array Allowed HTML for the AI markup (buttons, SVG, inputs).
	 */
	function kses() {
		$common = array(
			'class'  => true,
			'id'     => true,
			'hidden' => true,
			'role'   => true,
			'title'  => true,
		);
		$data   = array(
			'data-alfs-ai'         => true,
			'data-alfs-ai-scope'   => true,
			'data-alfs-ai-out'     => true,
			'data-alfs-ai-note'    => true,
			'data-alfs-ai-stats'   => true,
			'data-alfs-ai-load'    => true,
			'data-alfs-ai-recount' => true,
			'data-alfs-ai-panel'   => true,
			'data-alfs-ai-run'     => true,
			'data-alfs-ai-close'   => true,
			'data-alfs-ai-undo'    => true,
			'data-alfs-ai-recent'  => true,
			'data-alfs-ai-ready'   => true,
			'data-alfs-ai-move'    => true,
			'data-alfs-ai-has-recent' => true,
		);
		$attrs  = $common + $data + array(
			'aria-live'     => true,
			'aria-hidden'   => true,
			'aria-label'    => true,
			'aria-expanded' => true,
			'aria-controls' => true,
			'aria-busy'     => true,
		);
		return array(
			'section'  => $attrs,
			'div'      => $attrs,
			'span'     => $attrs,
			'p'        => $attrs,
			'b'        => $attrs,
			'h2'       => $attrs,
			'h3'       => $attrs,
			'ul'       => $attrs,
			'li'       => $attrs,
			'bdi'      => $attrs,
			'a'        => $attrs + array( 'href' => true ),
			'button'   => $attrs + array( 'type' => true, 'disabled' => true ),
			'fieldset' => $attrs,
			'legend'   => $attrs,
			'label'    => $attrs + array( 'for' => true ),
			'input'    => $attrs + array( 'type' => true, 'name' => true, 'value' => true, 'checked' => true ),
			'svg'      => array( 'width' => true, 'height' => true, 'viewbox' => true, 'aria-hidden' => true, 'focusable' => true, 'class' => true ),
			'path'     => array( 'fill' => true, 'd' => true ),
		);
	}

	/**
	 * header_pill.
	 *
	 * Credits link in the plugin's top bar, for people who may open the AI Credits screen.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function header_pill() {
		if ( ! $this->library() || ! $this->can_connect() ) {
			return;
		}
		echo '<span class="alfs-ai-pill" data-alfs-ai-pill>' . wp_kses( $this->library()->pill( self::PRODUCT ), array( 'a' => array( 'class' => true, 'href' => true ) ) ) . '</span>';
	}

	/**
	 * pct.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   float|null $share 0 to 1.
	 *
	 * @return  string For example "31%".
	 */
	function pct( $share ) {
		/* translators: %s: Percent number. */
		return ( null === $share ? '' : sprintf( __( '%s%%', 'amount-left-free-shipping-woocommerce' ), number_format_i18n( round( $share * 100 ) ) ) );
	}

	/**
	 * tile.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  string Tile HTML.
	 */
	function tile( $label, $value, $hint = '' ) {
		return '<div class="tile"><span class="eyebrow">' . esc_html( $label ) . '</span><b>' . esc_html( $value ) . '</b>' .
			( '' !== $hint ? '<span class="hint">' . esc_html( $hint ) . '</span>' : '' ) . '</div>';
	}

	/**
	 * stats_html.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   array $stats Local numbers.
	 *
	 * @return  string The numbers card body.
	 */
	function stats_html( $stats ) {
		$money = array( 'Alg_WC_Left_To_Free_Shipping_AI_Threshold', 'money' );
		$html  = '';
		foreach ( $stats['zones'] as $z ) {
			if ( 0 === $z['orders'] && null === $z['amount'] ) {
				continue;
			}
			$html .= '<div class="alfs-ai-zone" data-zone="' . esc_attr( $z['zone_id'] ) . '">';
			$html .= '<div class="alfs-ai-zone-head"><h3>' . esc_html( $z['name'] ) . '</h3><span class="hint">' . esc_html( null === $z['amount'] ?
				__( 'No free shipping amount', 'amount-left-free-shipping-woocommerce' ) :
				/* translators: %s: Amount. */
				sprintf( __( 'Free from %s', 'amount-left-free-shipping-woocommerce' ), call_user_func( $money, $z['amount'] ) ) ) . '</span></div>';
			if ( 0 === $z['orders'] ) {
				/* translators: %s: Number of days. */
				$html .= '<p class="hint">' . esc_html( sprintf( __( 'No orders in the last %s days.', 'amount-left-free-shipping-woocommerce' ), number_format_i18n( $stats['days'] ) ) ) . '</p></div>';
				continue;
			}
			$html .= '<div class="tiles">';
			$html .= $this->tile( __( 'Orders', 'amount-left-free-shipping-woocommerce' ), number_format_i18n( $z['orders'] ) );
			$html .= $this->tile( __( 'Typical order', 'amount-left-free-shipping-woocommerce' ), call_user_func( $money, $z['median'] ) );
			if ( null !== $z['amount'] ) {
				$html .= $this->tile( __( 'Already free', 'amount-left-free-shipping-woocommerce' ), $this->pct( $z['share_free'] ) );
				$html .= $this->tile( __( 'Almost there', 'amount-left-free-shipping-woocommerce' ), $this->pct( $z['share_almost'] ),
					/* translators: 1: Amount, 2: Free shipping amount. */
					sprintf( __( 'within %1$s of %2$s', 'amount-left-free-shipping-woocommerce' ), call_user_func( $money, $z['amount'] - $z['almost_from'] ), call_user_func( $money, $z['amount'] ) ) );
			}
			$html .= '</div>';
			$html .= '<p class="hint alfs-ai-spread">' . esc_html( sprintf(
				/* translators: 1: Amount, 2: Amount, 3: Amount, 4: Amount. */
				__( 'Half of the orders are between %1$s and %2$s; 1 in 10 is above %3$s. Average shipping charged: %4$s.', 'amount-left-free-shipping-woocommerce' ),
				call_user_func( $money, $z['p25'] ), call_user_func( $money, $z['p75'] ), call_user_func( $money, $z['p90'] ), call_user_func( $money, $z['avg_shipping'] )
			) ) . '</p>';
			if ( ! $z['enough'] ) {
				/* translators: %s: Minimum number of orders. */
				$html .= '<p class="hint">' . esc_html( sprintf( __( 'A suggestion needs at least %s orders in this zone.', 'amount-left-free-shipping-woocommerce' ), number_format_i18n( Alg_WC_Left_To_Free_Shipping_AI_Stats::MIN_ORDERS ) ) ) . '</p>';
			}
			$html .= '</div>';
		}
		if ( '' === $html ) {
			/* translators: %s: Number of days. */
			$html = '<p class="hint">' . esc_html( sprintf( __( 'No orders with shipping in the last %s days yet. The numbers show here once orders come in.', 'amount-left-free-shipping-woocommerce' ), number_format_i18n( $stats['days'] ) ) ) . '</p>';
		}
		$note = sprintf(
			/* translators: %s: Time, for example "5 mins". */
			__( 'Counted %s ago.', 'amount-left-free-shipping-woocommerce' ),
			human_time_diff( (int) $stats['computed_at'], time() )
		);
		if ( ! empty( $stats['partial'] ) ) {
			$note .= ' ' . __( 'Only the newest orders were counted, to keep this page fast.', 'amount-left-free-shipping-woocommerce' );
		}
		$html .= '<p class="hint alfs-ai-counted">' . esc_html( $note ) . ' <button type="button" class="btn btn-text btn-sm" data-alfs-ai-recount>' . esc_html__( 'Count again', 'amount-left-free-shipping-woocommerce' ) . '</button></p>';
		return $html;
	}

	/**
	 * recent_html.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @return  string Changes from AI suggestions that can still be undone.
	 */
	function recent_html() {
		$recent = $this->threshold->recent();
		$html   = '<div class="alfs-ai-recent" data-alfs-ai-recent' . ( empty( $recent ) ? ' hidden' : '' ) . '><h3 class="label">' . esc_html__( 'Changed with AI suggestions', 'amount-left-free-shipping-woocommerce' ) . '</h3><ul>';
		foreach ( $recent as $entry ) {
			$html .= '<li><span>' . esc_html( $entry['text'] ) . '</span><button type="button" class="btn btn-text btn-sm" data-alfs-ai-undo="' . esc_attr( $entry['id'] ) . '">' . esc_html__( 'Undo', 'amount-left-free-shipping-woocommerce' ) . '</button></li>';
		}
		return $html . '</ul></div>';
	}

	/**
	 * turn_on_html.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $class Button classes.
	 *
	 * @return  string "Turn on AI" link, or a note for people who may not connect.
	 */
	function turn_on_html( $class = 'btn btn-primary btn-sm' ) {
		return ( $this->can_connect() ?
			'<a class="' . esc_attr( $class ) . ' alfs-ai-btn" href="' . esc_url( $this->screen_url() ) . '">' . $this->sparkle() . esc_html__( 'Turn on AI', 'amount-left-free-shipping-woocommerce' ) . '</a>' :
			'<span class="hint">' . esc_html__( 'Ask a site administrator to turn on AI.', 'amount-left-free-shipping-woocommerce' ) . '</span>' );
	}

	/**
	 * threshold_button.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 *
	 * @param   string $class Button classes.
	 *
	 * @return  string
	 */
	function threshold_button( $class ) {
		return '<button type="button" class="' . esc_attr( $class ) . ' alfs-ai-btn" data-alfs-ai="threshold">' . $this->sparkle() . esc_html__( 'Suggest an amount with AI', 'amount-left-free-shipping-woocommerce' ) . '</button>';
	}

	/**
	 * status_card.
	 *
	 * The local numbers (always, free) and the AI suggestion button, on the Status page.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function status_card() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! class_exists( 'WC_Shipping_Zones' ) ) {
			return;
		}
		$now  = $this->stats->can_count_now();
		$html = '<section class="card alfs-ai-card" data-alfs-ai-scope="threshold">';
		$html .= '<div class="card-head"><h2 class="card-title">' . esc_html__( 'Is your free shipping amount right?', 'amount-left-free-shipping-woocommerce' ) . '</h2><span class="chip chip-info">' .
			/* translators: %s: Number of days. */
			esc_html( sprintf( __( 'Last %s days', 'amount-left-free-shipping-woocommerce' ), number_format_i18n( Alg_WC_Left_To_Free_Shipping_AI_Stats::DAYS ) ) ) . '</span></div>';
		$html .= '<div class="card-body" data-alfs-ai-stats' . ( $now ? '' : ' data-alfs-ai-load="1"' ) . '>' .
			( $now ? $this->stats_html( $this->stats->get() ) : '<p class="hint">' . esc_html__( 'Counting your orders...', 'amount-left-free-shipping-woocommerce' ) . '</p>' ) . '</div>';
		$html .= '<div class="alfs-ai-out" data-alfs-ai-out hidden></div>';
		$html .= '<div class="alfs-ai-note" data-alfs-ai-note role="status" aria-live="polite"></div>';
		$html .= $this->recent_html();
		$html .= '<div class="card-foot"><span class="hint">';
		if ( $this->library() && ! $this->ready() ) {
			$html .= esc_html__( 'Get a suggested amount per zone with AI. Free monthly credits included.', 'amount-left-free-shipping-woocommerce' ) . '</span>' . $this->turn_on_html();
		} else {
			$html .= esc_html__( 'Numbers come from your own orders and stay on your site.', 'amount-left-free-shipping-woocommerce' ) . '</span>' .
				( $this->library() || $this->handled_elsewhere() ? $this->threshold_button( 'btn btn-primary btn-sm' ) : '' );
		}
		$html .= '</div></section>';
		echo wp_kses( $html, $this->kses() );
	}

	/**
	 * amounts_actions.
	 *
	 * "Suggest an amount with AI" in the Amounts page head; the results card moves below the head.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function amounts_actions() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ( ! $this->library() && ! $this->handled_elsewhere() ) ) {
			return;
		}
		$recent = $this->threshold->recent();
		$html   = $this->threshold_button( 'btn btn-secondary' );
		$html  .= '<section class="card alfs-ai-card alfs-ai-moved" data-alfs-ai-scope="threshold" data-alfs-ai-move="1"' . ( empty( $recent ) ? '' : ' data-alfs-ai-has-recent="1"' ) . ' hidden>';
		$html  .= '<div class="card-head"><h2 class="card-title">' . esc_html__( 'Suggested amounts', 'amount-left-free-shipping-woocommerce' ) . '</h2></div>';
		$html  .= '<div class="alfs-ai-note" data-alfs-ai-note role="status" aria-live="polite"></div>';
		$html  .= '<div class="alfs-ai-out" data-alfs-ai-out hidden></div>';
		$html  .= $this->recent_html();
		$html  .= '</section>';
		echo wp_kses( $html, $this->kses() );
	}

	/**
	 * messages_actions.
	 *
	 * "Write with AI" in the Messages page head, with its panel (tone and languages) that moves below the head.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	function messages_actions() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ( ! $this->library() && ! $this->handled_elsewhere() ) ) {
			return;
		}
		$html  = '<button type="button" class="btn btn-secondary alfs-ai-btn" data-alfs-ai="messages" aria-expanded="false" aria-controls="alfs-ai-messages">' . $this->sparkle() . esc_html__( 'Write with AI', 'amount-left-free-shipping-woocommerce' ) . '</button>';
		$html .= '<section class="card alfs-ai-card alfs-ai-panel alfs-ai-moved" id="alfs-ai-messages" data-alfs-ai-scope="messages" data-alfs-ai-panel="messages" data-alfs-ai-move="1" hidden>';
		$html .= '<div class="card-head"><h2 class="card-title">' . esc_html__( 'Write the messages with AI', 'amount-left-free-shipping-woocommerce' ) . '</h2><button type="button" class="btn btn-text btn-sm" data-alfs-ai-close>' . esc_html__( 'Close', 'amount-left-free-shipping-woocommerce' ) . '</button></div>';
		$html .= '<div class="card-body alfs-ai-form">';
		if ( ! $this->ready() ) {
			$html .= '<div class="banner banner-warn"><span>' . esc_html( $this->not_connected()->get_error_message() ) . '</span>' . $this->turn_on_html( 'btn btn-secondary btn-sm' ) . '</div>';
		}
		$html .= '<fieldset class="alfs-ai-field"><legend class="label">' . esc_html__( 'Tone', 'amount-left-free-shipping-woocommerce' ) . '</legend><div class="alfs-ai-choices">';
		foreach ( $this->messages->tones() as $tone => $t ) {
			$html .= '<label class="alfs-ai-choice"><input type="radio" name="alfs_ai_tone" value="' . esc_attr( $tone ) . '"' . ( 'friendly' === $tone ? ' checked' : '' ) . '><span>' . esc_html( $t[0] ) . '</span></label>';
		}
		$html .= '</div></fieldset>';
		$langs = $this->messages->languages();
		$html .= '<fieldset class="alfs-ai-field"><legend class="label">' . esc_html( _n( 'Language', 'Languages', count( $langs ), 'amount-left-free-shipping-woocommerce' ) ) . '</legend><div class="alfs-ai-choices">';
		foreach ( $langs as $lang ) {
			$html .= '<label class="alfs-ai-choice"><input type="checkbox" name="alfs_ai_lang" value="' . esc_attr( $lang['code'] ) . '"' . ( $lang['default'] ? ' checked' : '' ) . '><span>' . esc_html( $lang['native'] ) . '</span></label>';
		}
		$html .= '</div></fieldset>';
		$html .= '<p class="hint">' . esc_html__( 'Writes the texts for below the goal, almost there, reached, empty cart and no free shipping here. Your amount tags stay as they are. Each language is one AI request; drafts are saved only when you save.', 'amount-left-free-shipping-woocommerce' ) . '</p>';
		$html .= '<div class="alfs-ai-note" data-alfs-ai-note role="status" aria-live="polite"></div>';
		$html .= '<div class="alfs-ai-out" data-alfs-ai-out hidden></div>';
		$html .= '</div><div class="card-foot"><span class="hint">' . esc_html__( 'Store name, country and your current texts are sent; no customer data.', 'amount-left-free-shipping-woocommerce' ) . '</span>';
		$html .= ( $this->ready() ? '<button type="button" class="btn btn-primary btn-sm alfs-ai-btn" data-alfs-ai-run="messages">' . $this->sparkle() . esc_html__( 'Write drafts', 'amount-left-free-shipping-woocommerce' ) . '</button>' : '' );
		$html .= '</div></section>';
		echo wp_kses( $html, $this->kses() );
	}

}

endif;

return new Alg_WC_Left_To_Free_Shipping_AI();
