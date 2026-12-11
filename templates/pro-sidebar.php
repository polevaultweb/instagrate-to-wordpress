<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="ipp_sidebar" class="postbox-container">

	<div class="metabox-holder">

		<div class="meta-box-sortables ui-sortable">

			<div id="itw-upgrade" class="postbox itw-upgrade">

				<h3 class='hndle'><span><?php esc_html_e( 'Intagrate Pro', 'instagrate-to-wordpress' ); ?></span></h3>

				<div class="inside">

					<p class="itw-upgrade-headline"><?php esc_html_e( 'Post your videos, carousels and full Instagram history', 'instagrate-to-wordpress' ); ?></p>

					<ul class="itw-upgrade-list">
						<li><?php esc_html_e( 'Videos and Reels, with a video player', 'instagrate-to-wordpress' ); ?></li>
						<li><?php esc_html_e( 'Every photo and video in a carousel', 'instagrate-to-wordpress' ); ?></li>
						<li><?php esc_html_e( 'Your full Instagram history, not just recent posts', 'instagrate-to-wordpress' ); ?></li>
						<li><?php esc_html_e( 'Multiple accounts, moderation and scheduling', 'instagrate-to-wordpress' ); ?></li>
					</ul>

					<p class="itw-upgrade-cta">
						<a class="button button-primary itw-upgrade-button" href="<?php echo esc_url( instagrate_to_wordpress::upgrade_url( 'sidebar' ) ); ?>" target="_blank"><?php
							/* translators: %d: the discount, a percentage */
							printf( esc_html__( 'Get Pro with %d%% off', 'instagrate-to-wordpress' ), 20 );
						?></a>
					</p>

					<p class="itw-upgrade-small"><?php
						/* translators: %s: the lowest yearly price of Intagrate Pro, such as $55 */
						printf( esc_html__( 'From %s a year. 14-day money-back guarantee.', 'instagrate-to-wordpress' ), esc_html( instagrate_to_wordpress::PRO_PRICE_FROM ) );
					?><br>
						<a href="https://intagrate.io/features/?utm_source=insideplugin&amp;utm_medium=web&amp;utm_content=sidebar&amp;utm_campaign=intagrate-lite-plugin" target="_blank"><?php esc_html_e( 'See all features', 'instagrate-to-wordpress' ); ?></a>
					</p>

					<blockquote class="itw-upgrade-quote">
						<p><?php esc_html_e( '“Really easy to install and configure”', 'instagrate-to-wordpress' ); ?></p>
						<cite>Keith Devon, Highrise Digital</cite>
					</blockquote>

					<details class="itw-upgrade-email">
						<summary><?php esc_html_e( 'Not ready yet? Email me the code', 'instagrate-to-wordpress' ); ?></summary>

						<form method="post" action="<?php echo esc_url( Intagrate_Lite_Optin_Notice::SUBSCRIBE_URL ); ?>" target="_blank" class="subscribe">

							<p class="field">
								<label class="screen-reader-text" for="itw-sidebar-email"><?php esc_html_e( 'Your Email', 'instagrate-to-wordpress' ); ?></label>
								<input type="email" id="itw-sidebar-email" name="email" value="" placeholder="<?php esc_attr_e( 'Your Email', 'instagrate-to-wordpress' ); ?>" required>
							</p>

							<p class="field">
								<label class="screen-reader-text" for="itw-sidebar-name"><?php esc_html_e( 'First Name', 'instagrate-to-wordpress' ); ?></label>
								<input type="text" id="itw-sidebar-name" name="name" value="" placeholder="<?php esc_attr_e( 'First Name', 'instagrate-to-wordpress' ); ?>">
							</p>

							<input type="hidden" name="list" value="<?php echo esc_attr( Intagrate_Lite_Optin_Notice::SUBSCRIBE_LIST ); ?>"/>
							<input type="hidden" name="subform" value="yes"/>
							<?php // Sendy custom field "Source" on the coupon list: which form the subscriber used ?>
							<input type="hidden" name="Source" value="sidebar"/>

							<p class="field">
								<input type="submit" class="button" value="<?php esc_attr_e( 'Send me the coupon', 'instagrate-to-wordpress' ); ?>">
							</p>

							<p class="description"><?php esc_html_e( "We don't do spam and you can unsubscribe with 1-click anytime.", 'instagrate-to-wordpress' ); ?></p>
						</form>
					</details>

				</div>

			</div>

		</div>

	</div>

</div>
