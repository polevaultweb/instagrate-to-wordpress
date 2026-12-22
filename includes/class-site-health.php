<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site Health checks (Tools > Site Health > Status) for what stops Intagrate
 * Lite posting, and an Intagrate Lite section in Site Health > Info.
 *
 * Status:
 * - Instagram connection, async as it calls Instagram: critical if the token
 *   has expired, has no expiry date (an old Basic Display API token) or
 *   Instagram returns an error, recommended if it isn't connected, Instagram
 *   can't be reached or the token expires within a week, good otherwise.
 * - Token refresh: critical if the daily refresh event isn't scheduled, or is
 *   more than a day overdue, which usually means WP-Cron isn't running.
 * - Intagrate Pro: recommended if it's active too.
 *
 * The access token itself is never shown, only its expiry date. The
 * site_status_tests and debug_information filters only exist from WordPress
 * 5.2, so this does nothing on older sites.
 */
class Intagrate_Lite_Site_Health {

	/** Key of the Instagram connection test in the async tests. */
	const CONNECTION_TEST = 'intagrate_lite_instagram_connection';

	/**
	 * Name Site Health posts to admin-ajax.php as "health-check-{name}". It has
	 * no underscores, as WordPress only turns the first one into a dash.
	 */
	const CONNECTION_AJAX = 'intagrate-lite-instagram-connection';

	/** Key of the Intagrate Lite section in Site Health > Info. */
	const INFO_SECTION = 'intagrate-lite';

	/** The class Intagrate Pro defines when it's active. A property so tests can change it. */
	protected static $pro_class = 'Instagrate_Pro';

	public static function load() {
		add_filter( 'site_status_tests', __CLASS__ . '::add_tests' );
		add_filter( 'debug_information', __CLASS__ . '::add_debug_information' );
		add_action( 'wp_ajax_health-check-' . self::CONNECTION_AJAX, __CLASS__ . '::ajax_instagram_connection' );
	}

	/**
	 * @param array $tests
	 *
	 * @return array
	 */
	public static function add_tests( $tests ) {
		$tests['async'][ self::CONNECTION_TEST ] = array(
			'label'             => __( 'Intagrate Lite Instagram connection', 'instagrate-to-wordpress' ),
			'test'              => self::CONNECTION_AJAX,
			// WordPress 5.6+ calls this directly for its weekly background check.
			'async_direct_test' => array( __CLASS__, 'instagram_connection_test' ),
		);

		$tests['direct']['intagrate_lite_token_refresh'] = array(
			'label' => __( 'Intagrate Lite token refresh', 'instagrate-to-wordpress' ),
			'test'  => array( __CLASS__, 'token_refresh_test' ),
		);

		$tests['direct']['intagrate_lite_pro_active'] = array(
			'label' => __( 'Intagrate Lite and Intagrate Pro', 'instagrate-to-wordpress' ),
			'test'  => array( __CLASS__, 'pro_active_test' ),
		);

		return $tests;
	}

	/**
	 * Runs the Instagram connection test for the Site Health screen.
	 */
	public static function ajax_instagram_connection() {
		check_ajax_referer( 'health-check-site-status' );

		if ( ! current_user_can( 'view_site_health_checks' ) ) {
			wp_send_json_error();
		}

		wp_send_json_success( self::instagram_connection_test() );
	}

	/**
	 * Is the site connected to Instagram, with a token that works?
	 *
	 * Reads the token without refreshing it, so the check changes nothing.
	 *
	 * @return array
	 */
	public static function instagram_connection_test() {
		$token   = get_option( 'itw_accesstoken' );
		$expires = (int) get_option( 'itw_accesstoken_expires' );
		$actions = self::settings_link( __( 'Log in to Instagram', 'instagrate-to-wordpress' ) );

		if ( empty( $token ) ) {
			return self::result(
				self::CONNECTION_TEST,
				'recommended',
				__( 'Intagrate Lite is not connected to Instagram', 'instagrate-to-wordpress' ),
				__( 'Intagrate Lite needs to be connected to an Instagram account before it can post images.', 'instagrate-to-wordpress' ),
				$actions
			);
		}

		if ( ! $expires ) {
			return self::result(
				self::CONNECTION_TEST,
				'critical',
				__( 'Intagrate Lite needs to be reconnected to Instagram', 'instagrate-to-wordpress' ),
				__( 'The Instagram connection was made with an Instagram API that has been shut down, so no new images will be posted. Log in to Instagram again to reconnect.', 'instagrate-to-wordpress' ),
				$actions
			);
		}

		if ( itw_Instagram::is_token_expired() ) {
			return self::result(
				self::CONNECTION_TEST,
				'critical',
				__( 'The Intagrate Lite connection to Instagram has expired', 'instagrate-to-wordpress' ),
				/* translators: %s: date the connection expired */
				sprintf( __( 'The connection to Instagram expired on %s, so no new images will be posted. Log in to Instagram again to reconnect.', 'instagrate-to-wordpress' ), self::format_date( $expires ) ),
				$actions
			);
		}

		try {
			$user = ( new itw_Instagram() )->get_user( $token, get_option( 'itw_userid' ) );
		} catch ( InstagramApiError $e ) {
			// Instagram's messages don't include the token, but never risk showing it.
			$message = str_replace( $token, '***', $e->getMessage() );

			return self::result(
				self::CONNECTION_TEST,
				'critical',
				__( 'Instagram returned an error to Intagrate Lite', 'instagrate-to-wordpress' ),
				/* translators: 1: error code from Instagram, 2: error message from Instagram */
				sprintf( __( 'No new images will be posted until this is fixed, which usually means logging in to Instagram again. Instagram error %1$d: %2$s', 'instagrate-to-wordpress' ), (int) $e->getCode(), $message ),
				$actions
			);
		}

		if ( empty( $user ) ) {
			return self::result(
				self::CONNECTION_TEST,
				'recommended',
				__( 'Intagrate Lite could not reach Instagram', 'instagrate-to-wordpress' ),
				__( 'The request to Instagram failed or returned nothing. If this keeps happening, check that the server can make outgoing HTTPS requests to graph.instagram.com.', 'instagrate-to-wordpress' ),
				''
			);
		}

		if ( $expires <= time() + WEEK_IN_SECONDS ) {
			return self::result(
				self::CONNECTION_TEST,
				'recommended',
				__( 'The Intagrate Lite connection to Instagram expires soon', 'instagrate-to-wordpress' ),
				/* translators: %s: date the connection expires */
				sprintf( __( 'The connection to Instagram expires on %s. Intagrate Lite renews it every day in its last week, so it should have been renewed already. Check the token refresh result here, or log in to Instagram again.', 'instagrate-to-wordpress' ), self::format_date( $expires ) ),
				$actions
			);
		}

		$username = isset( $user->username ) ? $user->username : get_option( 'itw_username' );

		return self::result(
			self::CONNECTION_TEST,
			'good',
			__( 'Intagrate Lite is connected to Instagram', 'instagrate-to-wordpress' ),
			/* translators: 1: Instagram username, 2: date the connection expires */
			sprintf( __( 'Connected to Instagram as %1$s. The connection expires on %2$s, and is renewed automatically in its last week.', 'instagrate-to-wordpress' ), $username, self::format_date( $expires ) ),
			''
		);
	}

	/**
	 * Is the daily token refresh scheduled, and is WP-Cron running it?
	 *
	 * @return array
	 */
	public static function token_refresh_test() {
		$test = 'intagrate_lite_token_refresh';
		$next = wp_next_scheduled( instagrate_to_wordpress::TOKEN_REFRESH_HOOK );

		if ( ! $next ) {
			return self::result(
				$test,
				'critical',
				__( 'The Intagrate Lite token refresh is not scheduled', 'instagrate-to-wordpress' ),
				__( 'Intagrate Lite renews the Instagram connection with a daily WP-Cron event. Without it the connection expires and no new images will be posted. Intagrate Lite schedules it again as the next page loads: if this result stays, the site may not be saving WP-Cron events.', 'instagrate-to-wordpress' ),
				''
			);
		}

		if ( $next < time() - DAY_IN_SECONDS ) {
			/* translators: %s: date and time the event was due */
			$description = sprintf( __( 'The daily Instagram token refresh was due on %s, more than a day ago. This usually means WP-Cron is not running, and without it the Instagram connection expires and no new images will be posted.', 'instagrate-to-wordpress' ), self::format_date_time( $next ) );

			if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
				$description .= ' ' . __( 'DISABLE_WP_CRON is set, so a cron job on the server needs to load wp-cron.php regularly.', 'instagrate-to-wordpress' );
			}

			return self::result(
				$test,
				'critical',
				__( 'The Intagrate Lite token refresh is overdue', 'instagrate-to-wordpress' ),
				$description,
				''
			);
		}

		return self::result(
			$test,
			'good',
			__( 'The Intagrate Lite token refresh is scheduled', 'instagrate-to-wordpress' ),
			/* translators: %s: date and time of the next run */
			sprintf( __( 'Intagrate Lite renews the Instagram connection with a daily WP-Cron event. It next runs on %s.', 'instagrate-to-wordpress' ), self::format_date_time( $next ) ),
			''
		);
	}

	/**
	 * Is Intagrate Pro active as well?
	 *
	 * @return array
	 */
	public static function pro_active_test() {
		$test = 'intagrate_lite_pro_active';

		if ( ! self::is_pro_active() ) {
			return self::result(
				$test,
				'good',
				__( 'Intagrate Pro is not active alongside Intagrate Lite', 'instagrate-to-wordpress' ),
				__( 'Only one Intagrate plugin is posting Instagram images to this site.', 'instagrate-to-wordpress' ),
				''
			);
		}

		return self::result(
			$test,
			'recommended',
			__( 'Intagrate Lite and Intagrate Pro are both active', 'instagrate-to-wordpress' ),
			__( 'Each plugin posts Instagram images on its own, so with both connected to the same Instagram account an image can be posted twice. Once Intagrate Pro is set up, deactivate Intagrate Lite.', 'instagrate-to-wordpress' ),
			sprintf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'plugins.php' ) ), esc_html__( 'Manage plugins', 'instagrate-to-wordpress' ) )
		);
	}

	/**
	 * @return bool
	 */
	public static function is_pro_active() {
		return class_exists( self::$pro_class, false );
	}

	/**
	 * Adds the Intagrate Lite section to Site Health > Info. WordPress escapes
	 * the values. The access token is never included, only its expiry date.
	 *
	 * @param array $info
	 *
	 * @return array
	 */
	public static function add_debug_information( $info ) {
		$token    = get_option( 'itw_accesstoken' );
		$expires  = (int) get_option( 'itw_accesstoken_expires' );
		$username = get_option( 'itw_username' );
		$next     = wp_next_scheduled( instagrate_to_wordpress::TOKEN_REFRESH_HOOK );
		$last_run = (int) get_option( 'itw_last_run' );

		$fields = array(
			'version'           => array(
				'label' => __( 'Version', 'instagrate-to-wordpress' ),
				'value' => ITW_PLUGIN_VERSION,
			),
			'instagram_account' => $token
				? self::field( __( 'Instagram account', 'instagrate-to-wordpress' ), $username ? $username : __( 'Connected, username unknown', 'instagrate-to-wordpress' ), $username ? $username : 'connected, username unknown' )
				: self::field( __( 'Instagram account', 'instagrate-to-wordpress' ), __( 'Not connected', 'instagrate-to-wordpress' ), 'not connected' ),
			'token_expires'     => self::token_expiry_field( $token, $expires ),
			'token_refresh'     => self::token_refresh_field( $next ),
			'pro_active'        => self::yes_no_field( __( 'Intagrate Pro active', 'instagrate-to-wordpress' ), self::is_pro_active() ),
			'last_run'          => $last_run
				? self::field( __( 'Last checked for new images', 'instagrate-to-wordpress' ), self::format_date_time( $last_run ), gmdate( 'c', $last_run ) )
				: self::field( __( 'Last checked for new images', 'instagrate-to-wordpress' ), __( 'Never', 'instagrate-to-wordpress' ), 'never' ),
			'last_image_id'     => self::option_field( __( 'Last Instagram image ID', 'instagrate-to-wordpress' ), 'itw_manuallstid' ),
			'post_type'         => self::option_field( __( 'Post type', 'instagrate-to-wordpress' ), 'itw_posttype' ),
			'post_status'       => self::option_field( __( 'Post status', 'instagrate-to-wordpress' ), 'itw_poststatus' ),
			'post_format'       => self::option_field( __( 'Post format', 'instagrate-to-wordpress' ), 'itw_postformat' ),
			'post_category'     => self::option_field( __( 'Post category ID', 'instagrate-to-wordpress' ), 'itw_postcats' ),
			'post_author'       => self::option_field( __( 'Post author ID', 'instagrate-to-wordpress' ), 'itw_postauthor' ),
			'post_date'         => self::option_field( __( 'Post date', 'instagrate-to-wordpress' ), 'itw_post_date' ),
			'image_saving'      => self::option_field( __( 'Image saving', 'instagrate-to-wordpress' ), 'itw_imagesave' ),
			'featured_image'    => self::option_field( __( 'Featured image', 'instagrate-to-wordpress' ), 'itw_imagefeat' ),
			'image_link'        => self::yes_no_field( __( 'Wrap image in link', 'instagrate-to-wordpress' ), get_option( 'itw_imagelink' ) ),
			'custom_title'      => self::yes_no_field( __( 'Custom title text set', 'instagrate-to-wordpress' ), '' !== (string) get_option( 'itw_customtitle' ) ),
			'custom_text'       => self::yes_no_field( __( 'Custom body text set', 'instagrate-to-wordpress' ), '' !== (string) get_option( 'itw_customtext' ) ),
			'is_home_bypass'    => self::yes_no_field( __( 'Bypass is_home() check', 'instagrate-to-wordpress' ), get_option( 'itw_ishome' ) ),
			'plugin_link'       => self::yes_no_field( __( 'Plugin link', 'instagrate-to-wordpress' ), get_option( 'itw_pluginlink' ) ),
			'debug_mode'        => self::yes_no_field( __( 'Debug mode', 'instagrate-to-wordpress' ), get_option( 'itw_debugmode' ) ),
		);

		$info[ self::INFO_SECTION ] = array(
			'label'  => 'Intagrate Lite',
			'fields' => $fields,
		);

		return $info;
	}

	/**
	 * @param string $token
	 * @param int    $expires
	 *
	 * @return array
	 */
	protected static function token_expiry_field( $token, $expires ) {
		$label = __( 'Instagram connection expires', 'instagrate-to-wordpress' );

		if ( empty( $token ) ) {
			return self::field( $label, __( 'Not connected', 'instagrate-to-wordpress' ), 'not connected' );
		}

		if ( ! $expires ) {
			return self::field( $label, __( 'No expiry date: needs reconnecting', 'instagrate-to-wordpress' ), 'no expiry date' );
		}

		$date = self::format_date( $expires );

		if ( itw_Instagram::is_token_expired() ) {
			/* translators: %s: date the connection expired */
			return self::field( $label, sprintf( __( 'Expired on %s', 'instagrate-to-wordpress' ), $date ), 'expired ' . gmdate( 'Y-m-d', $expires ) );
		}

		return self::field( $label, $date, gmdate( 'Y-m-d', $expires ) );
	}

	/**
	 * @param int|false $next When the refresh event next runs.
	 *
	 * @return array
	 */
	protected static function token_refresh_field( $next ) {
		$label = __( 'Next token refresh', 'instagrate-to-wordpress' );

		if ( ! $next ) {
			return self::field( $label, __( 'Not scheduled', 'instagrate-to-wordpress' ), 'not scheduled' );
		}

		$value = self::format_date_time( $next );
		$debug = gmdate( 'c', $next );

		// WP-Cron runs events on the next page load after they're due, so only flag it once the test would.
		if ( $next < time() - DAY_IN_SECONDS ) {
			$value .= ' ' . __( '(overdue)', 'instagrate-to-wordpress' );
			$debug .= ' (overdue)';
		}

		return self::field( $label, $value, $debug );
	}

	/**
	 * @param string $label
	 * @param string $value Shown on the screen, translated.
	 * @param string $debug Copied to the clipboard, untranslated.
	 *
	 * @return array
	 */
	protected static function field( $label, $value, $debug ) {
		return array(
			'label' => $label,
			'value' => $value,
			'debug' => $debug,
		);
	}

	/**
	 * @param string $label
	 * @param mixed  $value
	 *
	 * @return array
	 */
	protected static function yes_no_field( $label, $value ) {
		return $value
			? self::field( $label, __( 'Yes', 'instagrate-to-wordpress' ), 'yes' )
			: self::field( $label, __( 'No', 'instagrate-to-wordpress' ), 'no' );
	}

	/**
	 * A setting shown as it's saved.
	 *
	 * @param string $label
	 * @param string $option
	 *
	 * @return array
	 */
	protected static function option_field( $label, $option ) {
		$value = get_option( $option );

		if ( ! is_scalar( $value ) || '' === (string) $value ) {
			return self::field( $label, __( 'Not set', 'instagrate-to-wordpress' ), 'not set' );
		}

		return self::field( $label, (string) $value, (string) $value );
	}

	/**
	 * A Site Health test result. Escapes the description and expects $actions to
	 * be escaped HTML already.
	 *
	 * @param string $test
	 * @param string $status      good, recommended or critical.
	 * @param string $label
	 * @param string $description Plain text.
	 * @param string $actions     HTML.
	 *
	 * @return array
	 */
	protected static function result( $test, $status, $label, $description, $actions ) {
		return array(
			'label'       => $label,
			'status'      => $status,
			'badge'       => array(
				'label' => 'Intagrate Lite',
				'color' => 'blue',
			),
			'description' => '<p>' . esc_html( $description ) . '</p>',
			'actions'     => $actions,
			'test'        => $test,
		);
	}

	/**
	 * @param string $text
	 *
	 * @return string
	 */
	protected static function settings_link( $text ) {
		return sprintf( '<p><a href="%s">%s</a></p>', esc_url( admin_url( 'options-general.php?page=' . ITW_PLUGIN_SETTINGS ) ), esc_html( $text ) );
	}

	/**
	 * @param int $timestamp
	 *
	 * @return string
	 */
	protected static function format_date( $timestamp ) {
		return self::format_time( get_option( 'date_format' ), $timestamp );
	}

	/**
	 * @param int $timestamp
	 *
	 * @return string
	 */
	protected static function format_date_time( $timestamp ) {
		return self::format_time( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * A timestamp in the site's timezone. wp_date() arrived in WordPress 5.3:
	 * before it, date_i18n() needs the timezone offset added.
	 *
	 * @param string $format
	 * @param int    $timestamp
	 *
	 * @return string
	 */
	protected static function format_time( $format, $timestamp ) {
		if ( function_exists( 'wp_date' ) ) {
			return wp_date( $format, $timestamp );
		}

		return date_i18n( $format, $timestamp + (int) ( (float) get_option( 'gmt_offset' ) * 3600 ) );
	}
}
