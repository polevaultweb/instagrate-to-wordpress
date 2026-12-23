<?php

use PHPUnit\Framework\TestCase;

/**
 * instagrate_to_wordpress::get_image_url() picks the image Lite posts for a piece of
 * Instagram media.
 *
 * #12: a video's media_url is the video file, which was posted as the image.
 * Instagram leaves media_url out for media with copyrighted audio, such as a Reel with
 * licensed music, which then has only its cover; that logged warnings and posted no image.
 */
class GetImageUrlTest extends TestCase {

	const IMAGE = 'https://cdn.example.test/photo.jpg?oe=1';

	const VIDEO = 'https://cdn.example.test/clip.mp4?oe=1';

	const COVER = 'https://cdn.example.test/clip-cover.jpg?oe=1';

	public function test_an_image_posts_its_media_url() {
		$this->assertSame( self::IMAGE, $this->url( array( 'media_type' => 'IMAGE', 'media_url' => self::IMAGE ) ) );
	}

	public function test_a_video_posts_its_cover_not_the_video_file() {
		$this->assertSame( self::COVER, $this->url( array( 'media_type' => 'VIDEO', 'media_url' => self::VIDEO, 'thumbnail_url' => self::COVER ) ) );
	}

	public function test_a_reel_without_media_url_posts_its_cover() {
		$this->assertSame( self::COVER, $this->url( array( 'media_type' => 'VIDEO', 'thumbnail_url' => self::COVER ) ) );
	}

	public function test_a_video_without_a_cover_has_nothing_to_post() {
		$this->assertSame( '', $this->url( array( 'media_type' => 'VIDEO', 'media_url' => self::VIDEO ) ) );
	}

	public function test_media_with_neither_url_has_nothing_to_post() {
		$this->assertSame( '', $this->url( array( 'media_type' => 'IMAGE' ) ) );
	}

	public function test_a_carousel_posts_its_first_image() {
		$instagram = new Image_Url_Fake_Instagram();

		$this->assertSame( self::IMAGE, $this->url( $this->carousel( self::IMAGE ), $instagram ) );
		$this->assertSame( array(), $instagram->requests, 'Looked up an item for a carousel that starts with an image.' );
	}

	public function test_a_carousel_that_starts_with_a_video_posts_the_videos_cover() {
		$instagram = new Image_Url_Fake_Instagram( (object) array( 'id' => 'child-1', 'media_type' => 'VIDEO', 'media_url' => self::VIDEO, 'thumbnail_url' => self::COVER ) );

		$this->assertSame( self::COVER, $this->url( $this->carousel( self::VIDEO ), $instagram ) );
		$this->assertSame( array( array( 'token', 'child-1', true ) ), $instagram->requests );
	}

	public function test_a_carousel_that_starts_with_a_video_keeps_its_url_when_the_lookup_fails() {
		$this->assertSame( self::VIDEO, $this->url( $this->carousel( self::VIDEO ), new Image_Url_Fake_Instagram( false ) ) );
	}

	private function carousel( $media_url ) {
		return array(
			'media_type' => 'CAROUSEL_ALBUM',
			'media_url'  => $media_url,
			'children'   => (object) array( 'data' => array( (object) array( 'id' => 'child-1' ), (object) array( 'id' => 'child-2' ) ) ),
		);
	}

	private function url( array $item, $instagram = null ) {
		return instagrate_to_wordpress::get_image_url( (object) $item, $instagram, 'token' );
	}
}

/**
 * Answers get_media() for a carousel's first item.
 */
class Image_Url_Fake_Instagram {

	/** @var array Each get_media() call's arguments. */
	public $requests = array();

	/** @var object|false */
	private $first_item;

	public function __construct( $first_item = false ) {
		$this->first_item = $first_item;
	}

	public function get_media( $access, $media_id, $is_child = false ) {
		$this->requests[] = array( $access, $media_id, $is_child );

		return $this->first_item;
	}
}
