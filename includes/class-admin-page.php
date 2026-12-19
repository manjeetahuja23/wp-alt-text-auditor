<?php
/**
 * Admin page: Media -> Alt Text Auditor.
 *
 * Lists image attachments whose alt text is missing or empty, offers an
 * editable filename-based suggestion for each, and saves the reviewed
 * values in bulk. Nothing is ever written without an explicit form
 * submission by a user who can upload files, protected by a nonce.
 *
 * @package WP_Alt_Text_Auditor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders the auditor screen and handles saving.
 */
class WPATA_Admin_Page {

	const PAGE_SLUG    = 'wp-alt-text-auditor';
	const NONCE_ACTION = 'wpata_save_alt_text';
	const NONCE_NAME   = 'wpata_nonce';
	const PER_PAGE     = 50;

	/**
	 * Hook everything up.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
		add_action( 'admin_post_wpata_save_alt_text', array( $this, 'handle_save' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_saved_notice' ) );
	}

	/**
	 * Add the screen under Media.
	 */
	public function add_menu_page() {
		add_submenu_page(
			'upload.php',
			__( 'Alt Text Auditor', 'wp-alt-text-auditor' ),
			__( 'Alt Text Auditor', 'wp-alt-text-auditor' ),
			'upload_files',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Query image attachments with missing or empty alt text.
	 *
	 * @param int $paged Page number, 1-based.
	 * @return WP_Query
	 */
	private function query_missing_alt( $paged ) {
		return new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image',
				'posts_per_page' => self::PER_PAGE,
				'paged'          => max( 1, (int) $paged ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Auditing missing meta is the plugin's purpose; bounded by PER_PAGE.
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'     => '_wp_attachment_image_alt',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_wp_attachment_image_alt',
						'value'   => '',
						'compare' => '=',
					),
				),
			)
		);
	}

	/**
	 * Render the auditor screen.
	 */
	public function render_page() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wp-alt-text-auditor' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only pagination parameter.
		$paged = isset( $_GET['paged'] ) ? absint( wp_unslash( $_GET['paged'] ) ) : 1;
		$query = $this->query_missing_alt( $paged );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Alt Text Auditor', 'wp-alt-text-auditor' ); ?></h1>
			<p>
				<?php
				esc_html_e(
					'These images have no alt text. A suggestion from each filename is filled in for you — review and edit every line, untick anything you do not want to save, then save. Nothing is applied automatically.',
					'wp-alt-text-auditor'
				);
				?>
			</p>

			<?php if ( ! $query->have_posts() ) : ?>
				<div class="notice notice-success inline">
					<p><?php esc_html_e( 'Every image in the media library has alt text. Nothing to fix.', 'wp-alt-text-auditor' ); ?></p>
				</div>
			<?php else : ?>
				<p>
					<?php
					printf(
						/* translators: %s: number of images missing alt text. */
						esc_html__( '%s image(s) are missing alt text.', 'wp-alt-text-auditor' ),
						esc_html( number_format_i18n( (int) $query->found_posts ) )
					);
					?>
				</p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wpata_save_alt_text" />
					<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th scope="col" style="width:2.5em;">
									<span class="screen-reader-text"><?php esc_html_e( 'Save this image', 'wp-alt-text-auditor' ); ?></span>
								</th>
								<th scope="col" style="width:90px;"><?php esc_html_e( 'Image', 'wp-alt-text-auditor' ); ?></th>
								<th scope="col" style="width:25%;"><?php esc_html_e( 'File', 'wp-alt-text-auditor' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Alt text (editable suggestion)', 'wp-alt-text-auditor' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							while ( $query->have_posts() ) :
								$query->the_post();
								$attachment_id = get_the_ID();
								$file_path     = get_attached_file( $attachment_id );
								$filename      = $file_path ? basename( $file_path ) : '';
								$suggestion    = WPATA_Alt_Text_Suggester::suggest( $filename, get_the_title() );
								$field_id      = 'wpata-alt-' . $attachment_id;
								?>
								<tr>
									<td>
										<input
											type="checkbox"
											name="save_ids[]"
											value="<?php echo esc_attr( $attachment_id ); ?>"
											checked="checked"
											aria-label="<?php echo esc_attr( sprintf( /* translators: %s: filename. */ __( 'Save alt text for %s', 'wp-alt-text-auditor' ), $filename ) ); ?>"
										/>
									</td>
									<td>
										<?php
										echo wp_get_attachment_image(
											$attachment_id,
											array( 80, 80 ),
											true,
											array( 'style' => 'max-width:80px;height:auto;' )
										);
										?>
									</td>
									<td>
										<strong><?php echo esc_html( get_the_title() ); ?></strong><br />
										<code><?php echo esc_html( $filename ); ?></code><br />
										<a href="<?php echo esc_url( get_edit_post_link( $attachment_id ) ); ?>">
											<?php esc_html_e( 'Edit attachment', 'wp-alt-text-auditor' ); ?>
										</a>
									</td>
									<td>
										<label class="screen-reader-text" for="<?php echo esc_attr( $field_id ); ?>">
											<?php
											printf(
												/* translators: %s: filename. */
												esc_html__( 'Alt text for %s', 'wp-alt-text-auditor' ),
												esc_html( $filename )
											);
											?>
										</label>
										<input
											type="text"
											id="<?php echo esc_attr( $field_id ); ?>"
											name="alt_text[<?php echo esc_attr( $attachment_id ); ?>]"
											value="<?php echo esc_attr( $suggestion ); ?>"
											class="large-text"
											maxlength="255"
											placeholder="<?php esc_attr_e( 'Describe this image for someone who cannot see it', 'wp-alt-text-auditor' ); ?>"
										/>
									</td>
								</tr>
							<?php endwhile; ?>
						</tbody>
					</table>

					<?php
					submit_button(
						__( 'Save reviewed alt text', 'wp-alt-text-auditor' ),
						'primary',
						'submit',
						true
					);
					?>
				</form>

				<?php
				$total_pages = (int) $query->max_num_pages;
				if ( $total_pages > 1 ) {
					echo '<div class="tablenav"><div class="tablenav-pages">';
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() returns escaped pagination markup.
					echo paginate_links(
						array(
							'base'    => add_query_arg( 'paged', '%#%' ),
							'format'  => '',
							'current' => max( 1, $paged ),
							'total'   => $total_pages,
						)
					);
					echo '</div></div>';
				}
				?>
			<?php endif; ?>
		</div>
		<?php
		wp_reset_postdata();
	}

	/**
	 * Handle the bulk-save submission.
	 */
	public function handle_save() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'wp-alt-text-auditor' ) );
		}

		check_admin_referer( self::NONCE_ACTION, self::NONCE_NAME );

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised element-by-element below.
		$save_ids = isset( $_POST['save_ids'] ) && is_array( $_POST['save_ids'] )
			? array_map( 'absint', wp_unslash( $_POST['save_ids'] ) )
			: array();
		$alt_text = isset( $_POST['alt_text'] ) && is_array( $_POST['alt_text'] )
			? wp_unslash( $_POST['alt_text'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value sanitised in the loop.
			: array();
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$saved = 0;
		foreach ( $save_ids as $attachment_id ) {
			if ( ! isset( $alt_text[ $attachment_id ] ) ) {
				continue;
			}

			// Only ever touch image attachments.
			if ( 'attachment' !== get_post_type( $attachment_id ) || ! wp_attachment_is_image( $attachment_id ) ) {
				continue;
			}

			$value = sanitize_text_field( $alt_text[ $attachment_id ] );
			if ( '' === $value ) {
				// An empty field means "not reviewed yet", never "clear it".
				continue;
			}

			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $value );
			$saved++;
		}

		$redirect = add_query_arg(
			array(
				'page'          => self::PAGE_SLUG,
				'wpata_updated' => $saved,
			),
			admin_url( 'upload.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Show a confirmation after a bulk save.
	 */
	public function maybe_show_saved_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only count from our own redirect.
		if ( ! isset( $_GET['wpata_updated'] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only count from our own redirect.
		$saved = absint( wp_unslash( $_GET['wpata_updated'] ) );
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: %s: number of images updated. */
					esc_html__( 'Alt text saved for %s image(s).', 'wp-alt-text-auditor' ),
					esc_html( number_format_i18n( $saved ) )
				);
				?>
			</p>
		</div>
		<?php
	}
}
