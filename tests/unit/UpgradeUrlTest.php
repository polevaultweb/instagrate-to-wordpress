<?php

use PHPUnit\Framework\TestCase;

/**
 * Links to Intagrate Pro carry the placement's discount code and UTM tags.
 */
class UpgradeUrlTest extends TestCase {

	public function test_sidebar_link_has_its_code_and_utm_tags() {
		$url = instagrate_to_wordpress::upgrade_url( 'sidebar' );

		$this->assertStringStartsWith( 'https://intagrate.io/pricing/?', $url );
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $query );
		$this->assertSame( 'LITESIDEBAR', $query['pc'] );
		$this->assertSame( 'sidebar', $query['utm_content'] );
		$this->assertSame( 'insideplugin', $query['utm_source'] );
		$this->assertSame( 'intagrate-lite-plugin', $query['utm_campaign'] );
	}

	public function test_feed_link_has_its_own_code() {
		parse_str( (string) parse_url( instagrate_to_wordpress::upgrade_url( 'feed' ), PHP_URL_QUERY ), $query );

		$this->assertSame( 'LITEFEED', $query['pc'] );
		$this->assertSame( 'feed', $query['utm_content'] );
	}

	public function test_unknown_placement_has_no_code() {
		parse_str( (string) parse_url( instagrate_to_wordpress::upgrade_url( 'elsewhere' ), PHP_URL_QUERY ), $query );

		$this->assertArrayNotHasKey( 'pc', $query );
		$this->assertSame( 'elsewhere', $query['utm_content'] );
	}
}
