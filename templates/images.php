<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Lite posts one image per Instagram post: a video goes in as an image tag, and a
// carousel as its first photo. Count them, so the feed can show what Pro would post.
$itw_pro_media = 0;
foreach ( $feed->data as $item ) {
	if ( isset( $item->media_type ) && in_array( $item->media_type, array( 'VIDEO', 'CAROUSEL_ALBUM' ), true ) ) {
		$itw_pro_media++;
	}
}
?>
<div id="ipp_content_right" class="postbox-container">
	<div class="metabox-holder">
		<div class="meta-box-sortables ui-sortable">
			<div id="images" class="postbox">
				<h3 class='hndle'><span><?php esc_html_e( 'Instagram Feed', 'instagrate-to-wordpress' ); ?> -<small> <?php esc_html_e( 'Most recent at top', 'instagrate-to-wordpress' ); ?></small></span>
				</h3>
				<div class="inside">
					<?php if ( $itw_pro_media > 0 ) : ?>
						<div class="itw-feed-upgrade">
							<p>
								<strong><?php
									/* translators: %d: number of videos and carousels in the recent posts shown */
									printf( esc_html( _n( '%d of your recent posts is a video or carousel.', '%d of your recent posts are videos or carousels.', $itw_pro_media, 'instagrate-to-wordpress' ) ), (int) $itw_pro_media );
								?></strong>
								<?php esc_html_e( "Lite can't post videos, and only posts the first photo of a carousel. Intagrate Pro posts them in full.", 'instagrate-to-wordpress' ); ?>
							</p>
							<a class="button button-primary" href="<?php echo esc_url( instagrate_to_wordpress::upgrade_url( 'feed' ) ); ?>" target="_blank"><?php
								/* translators: %d: the discount, a percentage */
								printf( esc_html__( 'Get Pro with %d%% off', 'instagrate-to-wordpress' ), 20 );
							?></a>
						</div>
					<?php endif; ?>

					<?php foreach ( $feed->data as $item ): ?>
						<?php
						$title = ( isset( $item->caption ) ? $item->caption : "" );
						$title       = instagrate_to_wordpress::strip_title( $title );
						$title       = itw_truncateString( $title, 80 );
						$media_type  = isset( $item->media_type ) ? $item->media_type : '';

						?>

						<div class="image_left">
							<a class="feed_image" href="#">
														<span class="overlay">
															<span class="caption">
																<?php echo esc_html( $title); ?><br />

															</span>
														</span>
								<img src="<?php echo esc_url( $item->media_url ); ?>" alt="<?php echo esc_html( $title ); ?>" /><br />
								<?php if ( 'VIDEO' === $media_type ) : ?>
									<span class="itw-media-badge"><?php esc_html_e( 'Video: Pro only', 'instagrate-to-wordpress' ); ?></span>
								<?php elseif ( 'CAROUSEL_ALBUM' === $media_type ) : ?>
									<span class="itw-media-badge"><?php esc_html_e( 'Carousel: Pro posts all', 'instagrate-to-wordpress' ); ?></span>
								<?php endif; ?>
							</a>
						</div>

					<?php endforeach; ?>
					<div class="clear"></div>
				</div>
			</div>
		</div>
	</div>
</div>
