<?php

use PHPUnit\Framework\TestCase;

/**
 * Site Health checks and info (GitHub #32): the Instagram connection, the daily
 * token refresh event and Intagrate Pro being active too, plus an Intagrate
 * Lite section in Site Health > Info.
 *
 * Instagram is replaced by a fake HTTP client that records each request and
 * returns a user, nothing, or throws InstagramApiError as the real one does.
 * The access token must never appear in any result or field.
 */
class SiteHealthTest extends TestCase {

	const TOKEN = 'IGSECRETTOKEN123';

	const SETTINGS_URL = 'https://example.test/wp-admin/options-general.php?page=instagratetowordpress';

	/** @var Site_Health_Fake_Http */
	private $http;

	/** @var ReflectionProperty itw_Instagram::$http */
	private $http_property;

	/** @var object|null */
	private $original_http;

	/** @var ReflectionProperty Intagrate_Lite_Site_Health::$pro_class */
	private $pro_class_property;

	/** @var string */
	private $original_pro_class;

	protected function setUp(): void {
		WP_Stubs::reset();
		WP_Stubs::$options = array(
			'date_format' => 'j F Y',
			'time_format' => 'H:i',
		);

		$this->http = new Site_Health_Fake_Http();

		$this->http_property = new ReflectionProperty( itw_Instagram::class, 'http' );
		$this->http_property->setAccessible( true );
		$this->original_http = $this->http_property->getValue();
		$this->http_property->setValue( null, $this->http );

		$this->pro_class_property = new ReflectionProperty( Intagrate_Lite_Site_Health::class, 'pro_class' );
		$this->pro_class_property->setAccessible( true );
		$this->original_pro_class = $this->pro_class_property->getValue();
		$this->pro_class_property->setValue( null, 'Site_Health_Pro_Not_Loaded' );
	}

	protected function tearDown(): void {
		$this->http_property->setValue( null, $this->original_http );
		$this->pro_class_property->setValue( null, $this->original_pro_class );
	}

	public function test_hooks_are_added_as_the_plugin_loads() {
		$this->assertContains( 'Intagrate_Lite_Site_Health::add_tests', WP_Stubs::$hooks['site_status_tests'] );
		$this->assertContains( 'Intagrate_Lite_Site_Health::add_debug_information', WP_Stubs::$hooks['debug_information'] );
		$this->assertContains( 'Intagrate_Lite_Site_Health::ajax_instagram_connection', WP_Stubs::$hooks['wp_ajax_health-check-intagrate-lite-instagram-connection'] );
	}

	public function test_registers_the_tests() {
		$tests = Intagrate_Lite_Site_Health::add_tests(
			array(
				'direct' => array( 'core' => array() ),
				'async'  => array(),
			)
		);

		$this->assertArrayHasKey( 'core', $tests['direct'] );

		$async = $tests['async']['intagrate_lite_instagram_connection'];
		// Site Health posts "health-check-" . test to admin-ajax.php, only turning the first underscore into a dash
		$this->assertSame( 'intagrate-lite-instagram-connection', $async['test'] );
		$this->assertTrue( is_callable( $async['async_direct_test'] ) );

		$this->assertTrue( is_callable( $tests['direct']['intagrate_lite_token_refresh']['test'] ) );
		$this->assertTrue( is_callable( $tests['direct']['intagrate_lite_pro_active']['test'] ) );
	}

	public function test_not_connected_is_recommended_without_calling_instagram() {
		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( 'recommended', $result['status'] );
		$this->assertSame( 'Intagrate Lite is not connected to Instagram', $result['label'] );
		$this->assertStringContainsString( self::SETTINGS_URL, $result['actions'] );
		$this->assertSame( array(), $this->http->requests );
	}

	public function test_token_without_expiry_is_critical() {
		WP_Stubs::$options['itw_accesstoken'] = self::TOKEN;

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( 'critical', $result['status'] );
		$this->assertSame( 'Intagrate Lite needs to be reconnected to Instagram', $result['label'] );
		$this->assertSame( array(), $this->http->requests );
	}

	public function test_expired_token_is_critical_without_calling_instagram() {
		$this->connect( gmmktime( 12, 0, 0, 3, 6, 2026 ) );

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( 'critical', $result['status'] );
		$this->assertSame( 'The Intagrate Lite connection to Instagram has expired', $result['label'] );
		$this->assertStringContainsString( 'expired on 6 March 2026', $result['description'] );
		$this->assertStringContainsString( '<a href="' . self::SETTINGS_URL . '">Log in to Instagram</a>', $result['actions'] );
		$this->assertSame( array(), $this->http->requests );
	}

	public function test_instagram_error_is_critical_with_its_code_and_message() {
		$this->connect( time() + 30 * DAY_IN_SECONDS );
		$this->http->error = new InstagramApiError( 'Error validating access token: The session has been invalidated.', 190 );

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( 'critical', $result['status'] );
		$this->assertSame( 'Instagram returned an error to Intagrate Lite', $result['label'] );
		$this->assertStringContainsString( 'Instagram error 190: Error validating access token: The session has been invalidated.</p>', $result['description'] );
		$this->assertStringContainsString( self::SETTINGS_URL, $result['actions'] );
	}

	public function test_instagram_error_message_is_escaped() {
		$this->connect( time() + 30 * DAY_IN_SECONDS );
		$this->http->error = new InstagramApiError( '<script>alert(1)</script>', 1 );

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertStringNotContainsString( '<script>', $result['description'] );
		$this->assertStringContainsString( '&lt;script&gt;', $result['description'] );
	}

	public function test_no_response_from_instagram_is_recommended() {
		$this->connect( time() + 30 * DAY_IN_SECONDS );
		$this->http->user = false;

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( 'recommended', $result['status'] );
		$this->assertSame( 'Intagrate Lite could not reach Instagram', $result['label'] );
	}

	public function test_token_expiring_within_a_week_is_recommended() {
		$this->connect( time() + 3 * DAY_IN_SECONDS );

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( 'recommended', $result['status'] );
		$this->assertSame( 'The Intagrate Lite connection to Instagram expires soon', $result['label'] );
		$this->assertStringContainsString( self::SETTINGS_URL, $result['actions'] );
	}

	public function test_working_connection_is_good() {
		$this->connect( gmmktime( 12, 0, 0, 3, 6, 2099 ) );

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( 'good', $result['status'] );
		$this->assertSame( 'Intagrate Lite is connected to Instagram', $result['label'] );
		$this->assertStringContainsString( 'Connected to Instagram as example_user.', $result['description'] );
		$this->assertStringContainsString( 'expires on 6 March 2099', $result['description'] );
		$this->assertSame( 'intagrate_lite_instagram_connection', $result['test'] );
		$this->assertSame( array( 'label' => 'Intagrate Lite', 'color' => 'blue' ), $result['badge'] );
	}

	/**
	 * The check asks Instagram with the stored token as it is, without refreshing it.
	 */
	public function test_checks_the_stored_token_without_refreshing_it() {
		$this->connect( time() + 3 * DAY_IN_SECONDS );

		Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertSame( array( array( self::TOKEN, 'me/' ) ), $this->http->requests );
		$this->assertSame( self::TOKEN, get_option( 'itw_accesstoken' ) );
	}

	public function test_username_is_escaped() {
		$this->connect( time() + 30 * DAY_IN_SECONDS );
		$this->http->user = (object) array( 'username' => '<b>user</b>' );

		$result = Intagrate_Lite_Site_Health::instagram_connection_test();

		$this->assertStringContainsString( '&lt;b&gt;user&lt;/b&gt;', $result['description'] );
	}

	/**
	 * @dataProvider connection_states
	 */
	public function test_token_is_never_in_a_result( $expires, $user, $error ) {
		$this->connect( $expires );
		$this->http->user  = $user;
		$this->http->error = $error;

		$this->assertTokenNotIn( Intagrate_Lite_Site_Health::instagram_connection_test() );
		$this->assertTokenNotIn( Intagrate_Lite_Site_Health::add_debug_information( array() ) );
	}

	public function connection_states() {
		$user = (object) array( 'username' => 'example_user' );

		return array(
			'good'             => array( time() + 30 * DAY_IN_SECONDS, $user, null ),
			'expiring soon'    => array( time() + DAY_IN_SECONDS, $user, null ),
			'expired'          => array( time() - DAY_IN_SECONDS, $user, null ),
			'no expiry'        => array( '', $user, null ),
			'Instagram error'  => array( time() + 30 * DAY_IN_SECONDS, $user, new InstagramApiError( 'Invalid OAuth access token - ' . self::TOKEN, 190 ) ),
			'no response'      => array( time() + 30 * DAY_IN_SECONDS, false, null ),
		);
	}

	public function test_ajax_runs_the_connection_test() {
		WP_Stubs::$capabilities = array( 'view_site_health_checks' );
		$this->connect( time() + 30 * DAY_IN_SECONDS );

		$response = $this->ajax();

		$this->assertSame( array( 'health-check-site-status' ), WP_Stubs::$nonces_checked );
		$this->assertTrue( $response->success );
		$this->assertSame( 'good', $response->data['status'] );
	}

	public function test_ajax_needs_the_site_health_capability() {
		$this->connect( time() + 30 * DAY_IN_SECONDS );

		$response = $this->ajax();

		$this->assertFalse( $response->success );
		$this->assertSame( array(), $this->http->requests );
	}

	public function test_missing_refresh_event_is_critical() {
		$result = Intagrate_Lite_Site_Health::token_refresh_test();

		$this->assertSame( 'critical', $result['status'] );
		$this->assertSame( 'The Intagrate Lite token refresh is not scheduled', $result['label'] );
		$this->assertSame( 'intagrate_lite_token_refresh', $result['test'] );
	}

	public function test_refresh_event_more_than_a_day_overdue_is_critical() {
		$this->schedule( gmmktime( 9, 30, 0, 3, 6, 2026 ) );

		$result = Intagrate_Lite_Site_Health::token_refresh_test();

		$this->assertSame( 'critical', $result['status'] );
		$this->assertSame( 'The Intagrate Lite token refresh is overdue', $result['label'] );
		$this->assertStringContainsString( 'was due on 6 March 2026 09:30', $result['description'] );
		$this->assertStringContainsString( 'WP-Cron is not running', $result['description'] );
	}

	/**
	 * WP-Cron runs an event on the first page load after it's due.
	 */
	public function test_refresh_event_due_a_few_hours_ago_is_good() {
		$this->schedule( time() - 3 * 3600 );

		$this->assertSame( 'good', Intagrate_Lite_Site_Health::token_refresh_test()['status'] );
	}

	public function test_scheduled_refresh_event_is_good() {
		$this->schedule( gmmktime( 9, 30, 0, 3, 6, 2099 ) );

		$result = Intagrate_Lite_Site_Health::token_refresh_test();

		$this->assertSame( 'good', $result['status'] );
		$this->assertStringContainsString( 'It next runs on 6 March 2099 09:30.', $result['description'] );
	}

	public function test_pro_not_active_is_good() {
		$result = Intagrate_Lite_Site_Health::pro_active_test();

		$this->assertSame( 'good', $result['status'] );
		$this->assertSame( 'intagrate_lite_pro_active', $result['test'] );
		$this->assertFalse( Intagrate_Lite_Site_Health::is_pro_active() );
	}

	public function test_pro_active_too_is_recommended() {
		$this->pro_class_property->setValue( null, Site_Health_Fake_Pro::class );

		$result = Intagrate_Lite_Site_Health::pro_active_test();

		$this->assertSame( 'recommended', $result['status'] );
		$this->assertSame( 'Intagrate Lite and Intagrate Pro are both active', $result['label'] );
		$this->assertStringContainsString( 'https://example.test/wp-admin/plugins.php', $result['actions'] );
	}

	public function test_checks_for_the_class_pro_defines() {
		$this->assertSame( 'Instagrate_Pro', $this->original_pro_class );
	}

	public function test_info_section_when_connected() {
		$this->connect( gmmktime( 12, 0, 0, 3, 6, 2099 ) );
		$this->schedule( gmmktime( 9, 30, 0, 3, 6, 2099 ) );
		WP_Stubs::$options += array(
			'itw_username'    => 'example_user',
			'itw_last_run'    => gmmktime( 8, 0, 0, 3, 1, 2026 ),
			'itw_manuallstid' => '17900000000000001',
			'itw_posttype'    => 'post',
			'itw_poststatus'  => 'draft',
			'itw_imagesave'   => 'save',
			'itw_imagelink'   => 'on',
			'itw_customtitle' => '%%title%%',
		);

		$info = Intagrate_Lite_Site_Health::add_debug_information( array( 'wp-core' => array() ) );

		$this->assertArrayHasKey( 'wp-core', $info );
		$this->assertSame( 'Intagrate Lite', $info['intagrate-lite']['label'] );

		$fields = $info['intagrate-lite']['fields'];
		$this->assertSame( ITW_PLUGIN_VERSION, $fields['version']['value'] );
		$this->assertSame( 'example_user', $fields['instagram_account']['value'] );
		$this->assertSame( '6 March 2099', $fields['token_expires']['value'] );
		$this->assertSame( '2099-03-06', $fields['token_expires']['debug'] );
		$this->assertSame( '6 March 2099 09:30', $fields['token_refresh']['value'] );
		$this->assertSame( '2099-03-06T09:30:00+00:00', $fields['token_refresh']['debug'] );
		$this->assertSame( 'No', $fields['pro_active']['value'] );
		$this->assertSame( '1 March 2026 08:00', $fields['last_run']['value'] );
		$this->assertSame( '17900000000000001', $fields['last_image_id']['value'] );
		$this->assertSame( 'draft', $fields['post_status']['value'] );
		$this->assertSame( 'save', $fields['image_saving']['value'] );
		$this->assertSame( 'Not set', $fields['featured_image']['value'] );
		$this->assertSame( 'yes', $fields['image_link']['debug'] );
		$this->assertSame( 'yes', $fields['custom_title']['debug'] );
		$this->assertSame( 'no', $fields['custom_text']['debug'] );
		$this->assertSame( 'no', $fields['debug_mode']['debug'] );
	}

	public function test_info_section_when_not_connected() {
		$fields = Intagrate_Lite_Site_Health::add_debug_information( array() )['intagrate-lite']['fields'];

		$this->assertSame( 'Not connected', $fields['instagram_account']['value'] );
		$this->assertSame( 'Not connected', $fields['token_expires']['value'] );
		$this->assertSame( 'Not scheduled', $fields['token_refresh']['value'] );
		$this->assertSame( 'Never', $fields['last_run']['value'] );
	}

	public function test_info_section_flags_an_expired_token_and_overdue_refresh() {
		$this->connect( gmmktime( 12, 0, 0, 3, 6, 2026 ) );
		$this->schedule( gmmktime( 9, 30, 0, 3, 6, 2026 ) );

		$fields = Intagrate_Lite_Site_Health::add_debug_information( array() )['intagrate-lite']['fields'];

		$this->assertSame( 'Expired on 6 March 2026', $fields['token_expires']['value'] );
		$this->assertSame( 'expired 2026-03-06', $fields['token_expires']['debug'] );
		$this->assertSame( '6 March 2026 09:30 (overdue)', $fields['token_refresh']['value'] );
	}

	private function connect( $expires ) {
		WP_Stubs::$options['itw_accesstoken']         = self::TOKEN;
		WP_Stubs::$options['itw_accesstoken_expires'] = $expires;
	}

	private function schedule( $timestamp ) {
		WP_Stubs::$cron_events[] = array(
			'timestamp'  => $timestamp,
			'recurrence' => 'daily',
			'hook'       => instagrate_to_wordpress::TOKEN_REFRESH_HOOK,
		);
	}

	/**
	 * @return WP_Stubs_Json_Response
	 */
	private function ajax() {
		try {
			Intagrate_Lite_Site_Health::ajax_instagram_connection();
		} catch ( WP_Stubs_Json_Response $response ) {
			return $response;
		}

		$this->fail( 'No JSON response was sent.' );
	}

	private function assertTokenNotIn( $value ) {
		$this->assertStringNotContainsString( self::TOKEN, print_r( $value, true ) );
	}
}

/**
 * Stands in for Instagrate_Lite_Http: returns $user for each request, or throws
 * $error as the real one does when Instagram returns an error.
 */
class Site_Health_Fake_Http {

	/** @var object|false What a request returns. */
	public $user;

	/** @var InstagramApiError|null Thrown by each request when set. */
	public $error;

	/** @var array The token and path of each request. */
	public $requests = array();

	public function __construct() {
		$this->user = (object) array(
			'id'       => '17841400000000000',
			'username' => 'example_user',
		);
	}

	public function do_http_request( $access, $url, $params = '', $full_url = '' ) {
		$this->requests[] = array( $access, $url );

		if ( $this->error ) {
			throw $this->error;
		}

		return $this->user;
	}
}

/**
 * Stands in for the Instagrate_Pro class Intagrate Pro defines.
 */
class Site_Health_Fake_Pro {
}
