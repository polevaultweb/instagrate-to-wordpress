<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="ipp_sidebar" class="postbox-container">

	<div class="metabox-holder">

		<div class="meta-box-sortables ui-sortable">

			<div id="images" class="postbox">

				<h3 class='hndle'><span><?php esc_html_e( 'Upgrade', 'instagrate-to-wordpress' ); ?></span>
				</h3>

				<div class="igp-sidebar">

					<a class="igp-banner" href="https://intagrate.io/?utm_source=insideplugin&amp;utm_medium=web&amp;utm_content=sidebar&amp;utm_campaign=intagrate-lite-plugin">
						<img src="<?php echo esc_url( instagrate_to_wordpress::image('pro-banner.png' ) ); ?>" alt="<?php esc_attr_e( 'Upgrade to Intagrate', 'instagrate-to-wordpress' ); ?>">
					</a>

					<div class="inside">
						<div class="igp-upgrade-details">

							<ul>
								<li><?php esc_html_e( 'Videos and Reels, with a video player', 'instagrate-to-wordpress' ); ?></li>
								<li><?php esc_html_e( 'Carousels, with every photo and video', 'instagrate-to-wordpress' ); ?></li>
								<li><?php esc_html_e( 'Your full Instagram history, not just recent posts', 'instagrate-to-wordpress' ); ?></li>
								<li><?php esc_html_e( 'Multiple Instagram accounts', 'instagrate-to-wordpress' ); ?></li>
								<li><?php esc_html_e( 'Moderation, hashtag filters and scheduled posting', 'instagrate-to-wordpress' ); ?></li>
								<li><?php esc_html_e( 'Priority email support', 'instagrate-to-wordpress' ); ?></li>
							</ul>

							<p>
								<a href="https://intagrate.io/features/?utm_source=insideplugin&amp;utm_medium=web&amp;utm_content=sidebar&amp;utm_campaign=intagrate-lite-plugin"><?php esc_html_e( 'See all features', 'instagrate-to-wordpress' ); ?></a> |
								<a href="https://intagrate.io/pricing/?utm_source=insideplugin&amp;utm_medium=web&amp;utm_content=sidebar&amp;utm_campaign=intagrate-lite-plugin"><?php esc_html_e( 'Pricing', 'instagrate-to-wordpress' ); ?></a>
							</p>

						</div>

						<form method="post" action="<?php echo esc_url( Intagrate_Lite_Optin_Notice::SUBSCRIBE_URL ); ?>" target="_blank" class="subscribe block">

							<h2><?php /* translators: %d: the coupon's discount, a percentage */ printf( esc_html__( 'Get %d%% Off!', 'instagrate-to-wordpress' ), 20 ); ?></h2>

							<p class="intro">
								<?php /* translators: %d: the coupon's discount, a percentage */ printf( esc_html__( 'Submit your name and email and we’ll send you a coupon for %d%% off your upgrade.', 'instagrate-to-wordpress' ), 20 ); ?> </p>

							<div class="field">
								<input type="email" name="email" value="" placeholder="<?php esc_attr_e( 'Your Email', 'instagrate-to-wordpress' ); ?>">
							</div>

							<div class="field">
								<input type="text" name="name" value="" placeholder="<?php esc_attr_e( 'First Name', 'instagrate-to-wordpress' ); ?>">
							</div>

							<div class="field">
								<input type="text" name="LastName" value="" placeholder="<?php esc_attr_e( 'Last Name', 'instagrate-to-wordpress' ); ?>">
							</div>

							<input type="hidden" name="list" value="<?php echo esc_attr( Intagrate_Lite_Optin_Notice::SUBSCRIBE_LIST ); ?>"/>
							<input type="hidden" name="subform" value="yes"/>
							<?php // Sendy custom field "Source" on the coupon list: which form the subscriber used ?>
							<input type="hidden" name="Source" value="sidebar"/>

							<div class="field submit-button">
								<input type="submit" class="button" value="<?php esc_attr_e( 'Send me the coupon', 'instagrate-to-wordpress' ); ?>">
							</div>

							<p class="promise">
								<?php esc_html_e( "We don't do spam and you can unsubscribe with 1-click anytime.", 'instagrate-to-wordpress' ); ?> </p>
						</form>
					</div>
				</div>

			</div>

		</div>

	</div>

</div>