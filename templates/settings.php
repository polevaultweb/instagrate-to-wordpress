<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Markup allowed in the select lists built below
$itw_select_html = array(
	'select' => array( 'name' => true, 'class' => true ),
	'option' => array( 'value' => true, 'selected' => true ),
	'p'      => array(),
);
?>
<!-- BEGIN ipp_content_left -->
<div id="ipp_content_left" class="postbox-container">

	<!-- BEGIN metabox-holder -->
	<div class="metabox-holder">

		<!-- BEGIN meta-box-sortables ui-sortable -->
		<div class="meta-box-sortables ui-sortable">

			<form name="itw_form" method="post" autocomplete="off" action="<?php echo esc_url( str_replace( '%7E', '~', ITW_RETURN_URI ) ); ?>">
				<input type="hidden" name="itw_hidden" value="Y">

				<!-- BEGIN wordpress -->
				<div id="wordpress" class="postbox">

					<div class="handlediv" title="<?php esc_attr_e( 'Click to toggle', 'instagrate-to-wordpress' ); ?>">
						<br>
					</div>

					<h3 class='hndle'><span><?php esc_html_e( 'Settings', 'instagrate-to-wordpress' ); ?></span></h3>

					<!-- BEGIN inside -->
					<div class="inside">
						<h4><?php esc_html_e( 'Last Instagram Image', 'instagrate-to-wordpress' ); ?></h4>

						<p class="itw_info"><?php esc_html_e( 'All Images after this image will get auto posted. Select to retrospectively post images from your feed.', 'instagrate-to-wordpress' ); ?></p>

						<p><label class="textinput"><?php esc_html_e( 'Last Image:', 'instagrate-to-wordpress' ); ?></label>
							<?php

							if ( isset( $_POST['itw_manuallstid'] ) ) {
								$manuallstid = sanitize_text_field( wp_unslash( $_POST['itw_manuallstid'] ) );
							}

							foreach ( $feed->data as $item ):

								$title = ( isset( $item->caption ) ? $item->caption : "" );
								$title = instagrate_to_wordpress::strip_title( $title );
								$title = itw_truncateString( $title, 80 );
								$id    = $item->id;

								$selected = '';

								if ( $manuallstid == $id ) {
									$selected = "selected='selected'";
								}

								$options[] = "<option value='" . esc_attr( $id ) . "' $selected >" . esc_html( $title ) . "</option>";

							endforeach; ?>

							<select name="itw_manuallstid" class="img_select">
								<?php echo wp_kses( implode( "\n", $options ), $itw_select_html ); ?>
							</select>
						</p>
						<h4><?php esc_html_e( 'WordPress Post', 'instagrate-to-wordpress' ); ?></h4>

						<p class="itw_info"><?php esc_html_e( 'Default WordPress post settings', 'instagrate-to-wordpress' ); ?></p>

						<p>
							<label class="textinput"><?php esc_html_e( 'Image Size:', 'instagrate-to-wordpress' ); ?></label><input type="text" name="itw_imagesize" value="<?php echo esc_attr( $imagesize ); ?>">
						</p>

						<p>
							<label class="textinput"><?php esc_html_e( 'Image CSS Class:', 'instagrate-to-wordpress' ); ?></label><input type="text" name="itw_imageclass" value="<?php echo esc_attr( $imageclass ); ?>">
						</p>

						<p>
							<input type="checkbox" name="itw_imagelink" <?php if ( $imagelink == true ) {
								echo 'checked="checked"';
							} ?> /> <?php esc_html_e( 'Wrap Image in Link to Image', 'instagrate-to-wordpress' ); ?>
						</p>

						<p class="itw_info"><?php esc_html_e( 'Configure how the image is stored and presented', 'instagrate-to-wordpress' ); ?></p>

						<p><label class="textinput"><?php esc_html_e( 'Select Image Saving:', 'instagrate-to-wordpress' ); ?></label>
							<select name="itw_imagesave">
								<option <?php if ( $imagesave == 'link' ) {
									echo 'selected="selected"';
								} ?> value="link"><?php esc_html_e( 'Link to Instagram Image', 'instagrate-to-wordpress' ); ?>
								</option>
								<option <?php if ( $imagesave == 'save' ) {
									echo 'selected="selected"';
								} ?> value="save"><?php esc_html_e( 'Save Image to Media Library', 'instagrate-to-wordpress' ); ?>
								</option>
							</select>
						</p>

						<p><label class="textinput"><?php esc_html_e( 'Featured Image Config:', 'instagrate-to-wordpress' ); ?></label>
							<select name="itw_imagefeat">
								<option <?php if ( $imagefeat == 'nofeat' ) {
									echo 'selected="selected"';
								} ?> value="nofeat"><?php esc_html_e( 'No Featured Image', 'instagrate-to-wordpress' ); ?>
								</option>
								<option <?php if ( $imagefeat == 'featand' ) {
									echo 'selected="selected"';
								} ?> value="featand"><?php esc_html_e( 'Featured and Post Image', 'instagrate-to-wordpress' ); ?>
								</option>
								<option <?php if ( $imagefeat == 'featonly' ) {
									echo 'selected="selected"';
								} ?> value="featonly"><?php esc_html_e( 'Featured Only', 'instagrate-to-wordpress' ); ?>
								</option>
							</select>
						</p>

						<p><label class="textinput"><?php esc_html_e( 'Post Category:', 'instagrate-to-wordpress' ); ?></label>

							<?php $args = array(


								'selected'         => $postcats,
								'include_selected' => true,
								'hide_empty'       => 0,
								'orderby'          => 'name',
								'order'            => 'ASC',
								'name'             => 'itw_postcats',
							);

							wp_dropdown_categories( $args ); ?>
						</p>
						<p><label class="textinput"><?php esc_html_e( 'Post Author:', 'instagrate-to-wordpress' ); ?></label>
							<?php $args = array(


								'selected'         => $postauthor,
								'include_selected' => true,
								'name'             => 'itw_postauthor',

							);
							wp_dropdown_users( $args ); ?> </p>

						<p><label class="textinput"><?php esc_html_e( 'Post Format:', 'instagrate-to-wordpress' ); ?></label>
							<?php
							$output = '<select class="pvw-input" name="itw_postformat">';

							if ( current_theme_supports( 'post-formats' ) ) {

								$post_formats = get_theme_support( 'post-formats' );
								if ( is_array( $post_formats[0] ) ) {

									$output       .= '<option value="0">' . esc_html__( 'Standard', 'instagrate-to-wordpress' ) . '</option>';
									$select_value = $postformat;

									foreach ( $post_formats[0] as $option ) {

										$selected = '';

										if ( $select_value != '' ) {
											if ( $select_value == $option ) {
												$selected = ' selected="selected"';
											}
										} else {
											if ( isset( $value['std'] ) ) {
												if ( $value['std'] == $option ) {
													$selected = ' selected="selected"';
												}
											}
										}

										$output .= '<option' . $selected . '>';
										$output .= esc_html( $option );
										$output .= '</option>';

									}

								} else {

									$output .= '<option value="Standard">';
									$output .= esc_html__( 'Standard', 'instagrate-to-wordpress' );
									$output .= '</option>';

								}

							} else {

								$output .= '<option value="Standard">';
								$output .= esc_html__( 'Standard', 'instagrate-to-wordpress' );
								$output .= '</option>';

							}

							$output .= '</select></p>';

							echo wp_kses( $output, $itw_select_html );
							?>

						<p><label class="textinput"><?php esc_html_e( 'Post Date:', 'instagrate-to-wordpress' ); ?></label>
							<select name="itw_post_date">
								<option <?php if ( $postdate == 'now' ) {
									echo 'selected="selected"';
								} ?> value="now"><?php esc_html_e( 'Date at Posting', 'instagrate-to-wordpress' ); ?>
								</option>
								<option <?php if ( $postdate == 'instagram' ) {
									echo 'selected="selected"';
								} ?> value="instagram"><?php esc_html_e( 'Instagram Image Created Date', 'instagrate-to-wordpress' ); ?>
								</option>
							</select>
						</p>

						<p><label class="textinput"><?php esc_html_e( 'Post Status:', 'instagrate-to-wordpress' ); ?></label>
							<select name="itw_poststatus">
								<option <?php if ( $poststatus == 'publish' ) {
									echo 'selected="selected"';
								} ?> value="publish"><?php esc_html_e( 'Publish', 'instagrate-to-wordpress' ); ?>
								</option>
								<option <?php if ( $poststatus == 'draft' ) {
									echo 'selected="selected"';
								} ?> value="draft"><?php esc_html_e( 'Draft', 'instagrate-to-wordpress' ); ?>
								</option>
							</select>
						</p>

						<p><label class="textinput"><?php esc_html_e( 'Custom Post Type:', 'instagrate-to-wordpress' ); ?></label>
							<?php $output = '<select class="pvw-input"  name="itw_posttype">';

							// prepare post type filter
							$args      = array(
								'public'  => true,
								'show_ui' => true,
							);
							$posttypes = get_post_types( $args, 'objects' );

							$select_value = $posttype;

							foreach ( $posttypes as $pt ) :
								if ( esc_attr( $pt->name ) == 'attachment' ) {
									continue;
								}
								$selected = '';

								if ( $select_value != '' ) {
									if ( $select_value == esc_attr( $pt->name ) ) {
										$selected = ' selected="selected"';
									}
								}

								$output .= '<option value="' . esc_attr( $pt->name ) . '"' . $selected . '>';
								$output .= esc_html( $pt->labels->singular_name );
								$output .= '</option>';
							endforeach;

							$output .= '</select>';
							echo wp_kses( $output, $itw_select_html );
							?>

						</p>

						<p class="itw_info"><?php esc_html_e( 'Set the default post title if an Instagram image has no title. Can be overridden by the Custom Title Text.', 'instagrate-to-wordpress' ); ?></p>
						<p>
							<label class="textinput"><?php esc_html_e( 'Default Title Text:', 'instagrate-to-wordpress' ); ?></label><input type="text" class="body_title" name="itw_defaulttitle" value="<?php echo esc_html( $defaulttitle ); ?>">
							<small><?php esc_html_e( 'eg. Instagram Image', 'instagrate-to-wordpress' ); ?></small>
						</p>

						<p class="itw_info"><?php /* translators: keep %%title%% and %%image%% untranslated, they are placeholders the user types */ esc_html_e( 'If the below custom text fields are left blank, only the Instagram text and image will be used in your post. To position the Instagram data with your custom text use the syntax %%title%% and %%image%%. The %%image%% text cannot be used in the Custom Title Text, and if it doesn\'t appear in the Body Text the Image will appear at the end of the post body.', 'instagrate-to-wordpress' ); ?></p>
						<p>
							<label class="textinput"><?php esc_html_e( 'Custom Title Text:', 'instagrate-to-wordpress' ); ?></label><input type="text" class="body_title" name="itw_customtitle" value="<?php echo esc_html( $customtitle ); ?>">
							<small><?php /* translators: keep %%title%% and %%image%% untranslated, they are placeholders the user types */ esc_html_e( 'eg. %%title%% - from Instagram', 'instagrate-to-wordpress' ); ?></small>
						</p>

						<p>
							<label class="textinput"><?php esc_html_e( 'Custom Body Text:', 'instagrate-to-wordpress' ); ?></label><textarea class="body_text" rows="10" name="itw_customtext"><?php echo esc_textarea( stripslashes( $customtext ) ); ?></textarea>
							<small><?php /* translators: keep %%title%% and %%image%% untranslated, they are placeholders the user types */ esc_html_e( 'eg. Check out this new image %%image%% from Instagram', 'instagrate-to-wordpress' ); ?></small>
						</p>

						<h4><?php esc_html_e( 'Advanced Settings', 'instagrate-to-wordpress' ); ?></h4>

						<p class="itw_info"><?php esc_html_e( 'This is an advanced setting for sites using themes that do not have a separate page dedicated to posts. If in doubt do not switch on.', 'instagrate-to-wordpress' ); ?></p>
						<p>
							<input type="checkbox" name="itw_ishome" <?php if ( isset( $is_home ) && $is_home == true ) {
								echo 'checked="checked"';
							} ?> /> <?php esc_html_e( 'Check this to bypass the is_home() check when the plugin auto posts.', 'instagrate-to-wordpress' ); ?>
						</p>

						<h4><?php esc_html_e( 'Plugin Link', 'instagrate-to-wordpress' ); ?></h4>

						<p class="itw_info"><?php esc_html_e( 'This will place a small link for the plugin at the bottom of the post content, eg.', 'instagrate-to-wordpress' ); ?>
							<small><?php
								/* translators: %s: link to Intagrate Lite on wordpress.org */
								printf( esc_html__( 'Posted by %s', 'instagrate-to-wordpress' ), '<a href="http://wordpress.org/extend/plugins/instagrate-to-wordpress/">Intagrate Lite</a>' );
							?></small>
						</p>
						<p>
							<input type="checkbox" name="itw_pluginlink" <?php if ( $pluginlink == true ) {
								echo 'checked="checked"';
							} ?> /> <?php esc_html_e( 'Show plugin link', 'instagrate-to-wordpress' ); ?>
						</p>

						<h4><?php esc_html_e( 'Debug Mode', 'instagrate-to-wordpress' ); ?></h4>

						<p class="itw_info"><?php
							/* translators: %s: link to the support forum */
							printf( esc_html__( 'This is off by default and should only be turned on if you have a problem with the plugin and have contacted us via the %s. We will ask you to send us the debug.txt file it creates in the plugin folder.', 'instagrate-to-wordpress' ), '<a href="http://www.polevaultweb.com/support/forum/instagrate-to-wordpress-plugin/">' . esc_html__( 'Support Forum', 'instagrate-to-wordpress' ) . '</a>' );
						?></p>
						<p>
							<input type="checkbox" name="itw_debugmode" <?php if ( $debugmode == true ) {
								echo 'checked="checked"';
							} ?> /> <?php esc_html_e( 'Enable Debug Mode', 'instagrate-to-wordpress' ); ?>
						</p>

						<p class="submit">
							<input type="submit" class="button-primary" name="Submit" value="<?php esc_attr_e( 'Update Options', 'instagrate-to-wordpress' ) ?>" />
							<?php wp_nonce_field( 'itw-settings' ); ?>
						</p>
			</form>

			<!-- END inside -->
		</div>

		<!-- END wordpress -->
	</div>

	<!-- END meta-box-sortables ui-sortable -->
</div>

<!-- END metabox-holder -->
</div>

<!-- END ipp_content_left -->
</div>
