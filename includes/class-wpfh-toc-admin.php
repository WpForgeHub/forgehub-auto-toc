<?php
/**
 * Admin settings page and per-post metabox for ForgeHub Auto TOC.
 *
 * @package ForgeHub_Auto_TOC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_TOC_Admin
 */
class WPFH_TOC_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
		add_action( 'save_post', array( $this, 'save_metabox' ) );
	}

	/**
	 * Register Settings > Auto TOC page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'ForgeHub Auto TOC', 'forgehub-auto-toc' ),
			__( 'Auto TOC', 'forgehub-auto-toc' ),
			'manage_options',
			'forgehub-auto-toc',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings options.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'wpfh_toc_settings_group',
			'wpfh_toc_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_and_record' ),
			)
		);

		// <wpfh-pro-only>
		if ( wpfh_toc_is_pro() ) {
			register_setting(
				'wpfh_toc_settings_group',
				'wpfh_toc_pro_settings',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( 'WPFH_TOC_Settings', 'sanitize_pro' ),
				)
			);
		}
		// </wpfh-pro-only>
	}

	/**
	 * Sanitize Free settings and record a value action for review nudge.
	 *
	 * @param array $input Raw settings input.
	 * @return array
	 */
	public function sanitize_and_record( $input ) {
		WPFH_Auto_TOC::get_instance()->record_value_action();
		return WPFH_TOC_Settings::sanitize( $input );
	}

	/**
	 * Enqueue admin CSS with filemtime() cache-busting.
	 *
	 * @param string $hook Current admin screen hook.
	 * @return void
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_forgehub-auto-toc' !== $hook ) {
			return;
		}

		$css_file = WPFH_TOC_PATH . 'assets/css/admin.css';
		wp_enqueue_style(
			'wpfh-toc-admin',
			WPFH_TOC_URL . 'assets/css/admin.css',
			array(),
			file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_TOC_VERSION
		);
	}

	/**
	 * Register per-post disable metabox.
	 *
	 * @return void
	 */
	public function register_metabox() {
		$settings   = WPFH_TOC_Settings::get();
		$post_types = WPFH_Auto_TOC::get_instance()->get_frontend()->get_enabled_post_types( $settings );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'wpfh_toc_metabox',
				__( 'ForgeHub Auto TOC', 'forgehub-auto-toc' ),
				array( $this, 'render_metabox' ),
				$post_type,
				'side',
				'low'
			);
		}
	}

	/**
	 * Render per-post disable checkbox.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render_metabox( $post ) {
		wp_nonce_field( 'wpfh_toc_metabox_save', 'wpfh_toc_metabox_nonce' );
		$disabled = (bool) get_post_meta( $post->ID, '_wpfh_toc_disable', true );
		?>
		<label for="wpfh_toc_disable">
			<input type="checkbox" id="wpfh_toc_disable" name="wpfh_toc_disable" value="1" <?php checked( $disabled ); ?> />
			<?php esc_html_e( 'Disable automatic Table of Contents on this entry', 'forgehub-auto-toc' ); ?>
		</label>
		<?php
	}

	/**
	 * Save per-post disable meta.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function save_metabox( $post_id ) {
		if ( ! isset( $_POST['wpfh_toc_metabox_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['wpfh_toc_metabox_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'wpfh_toc_metabox_save' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['wpfh_toc_disable'] ) ) {
			update_post_meta( $post_id, '_wpfh_toc_disable', '1' );
		} else {
			delete_post_meta( $post_id, '_wpfh_toc_disable' );
		}
	}

	/**
	 * Render the Settings > Auto TOC admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = WPFH_TOC_Settings::get();
		$is_pro   = wpfh_toc_is_pro();
		?>
		<div class="wrap wpfh-toc-admin-wrap">
			<div class="wpfh-toc-admin-header">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Auto TOC', 'forgehub-auto-toc' ); ?></h1>
					<p class="wpfh-toc-admin-subtitle">
						<?php esc_html_e( 'Automatic Table of Contents from H2-H4 headings with smooth scroll, WCAG 2.1 AA collapsible design, and [forgehub_toc] shortcode.', 'forgehub-auto-toc' ); ?>
					</p>
				</div>
				<span class="wpfh-toc-version-badge">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: version number, 2: edition label */
							__( 'v%1$s %2$s', 'forgehub-auto-toc' ),
							WPFH_TOC_VERSION,
							$is_pro ? __( 'Pro', 'forgehub-auto-toc' ) : __( 'Free', 'forgehub-auto-toc' )
						)
					);
					?>
				</span>
			</div>

			<form method="post" action="options.php" class="wpfh-toc-settings-form">
				<?php settings_fields( 'wpfh_toc_settings_group' ); ?>

				<div class="wpfh-toc-card">
					<h2><?php esc_html_e( 'Auto-Insert & Heading Rules', 'forgehub-auto-toc' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Enable Auto TOC', 'forgehub-auto-toc' ); ?></th>
							<td>
								<label for="wpfh_toc_enabled">
									<input type="checkbox" id="wpfh_toc_enabled" name="wpfh_toc_settings[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?> />
									<?php esc_html_e( 'Automatically generate and insert Table of Contents on selected post types', 'forgehub-auto-toc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Post Types', 'forgehub-auto-toc' ); ?></th>
							<td>
								<fieldset class="wpfh-toc-checkbox-group">
									<label>
										<input type="checkbox" name="wpfh_toc_settings[post_types][]" value="post" <?php checked( in_array( 'post', $settings['post_types'], true ) ); ?> />
										<?php esc_html_e( 'Posts', 'forgehub-auto-toc' ); ?>
									</label>
									<label>
										<input type="checkbox" name="wpfh_toc_settings[post_types][]" value="page" <?php checked( in_array( 'page', $settings['post_types'], true ) ); ?> />
										<?php esc_html_e( 'Pages', 'forgehub-auto-toc' ); ?>
									</label>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh_toc_position"><?php esc_html_e( 'Insert Position', 'forgehub-auto-toc' ); ?></label></th>
							<td>
								<select id="wpfh_toc_position" name="wpfh_toc_settings[position]">
									<option value="before_first_h2" <?php selected( $settings['position'], 'before_first_h2' ); ?>><?php esc_html_e( 'Before first H2 heading (Recommended)', 'forgehub-auto-toc' ); ?></option>
									<option value="top" <?php selected( $settings['position'], 'top' ); ?>><?php esc_html_e( 'Top of content', 'forgehub-auto-toc' ); ?></option>
									<option value="after_first_p" <?php selected( $settings['position'], 'after_first_p' ); ?>><?php esc_html_e( 'After first paragraph', 'forgehub-auto-toc' ); ?></option>
									<option value="manual" <?php selected( $settings['position'], 'manual' ); ?>><?php esc_html_e( 'Manual only ([forgehub_toc] shortcode)', 'forgehub-auto-toc' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Heading Levels', 'forgehub-auto-toc' ); ?></th>
							<td>
								<fieldset class="wpfh-toc-checkbox-group">
									<?php foreach ( array( 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4' ) as $lvl_key => $lvl_label ) : ?>
										<label>
											<input type="checkbox" name="wpfh_toc_settings[heading_levels][]" value="<?php echo esc_attr( $lvl_key ); ?>" <?php checked( in_array( $lvl_key, $settings['heading_levels'], true ) ); ?> />
											<?php echo esc_html( $lvl_label ); ?>
										</label>
									<?php endforeach; ?>
								</fieldset>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh_toc_min_headings"><?php esc_html_e( 'Minimum Headings', 'forgehub-auto-toc' ); ?></label></th>
							<td>
								<input type="number" id="wpfh_toc_min_headings" name="wpfh_toc_settings[min_headings]" value="<?php echo esc_attr( (string) $settings['min_headings'] ); ?>" min="1" max="10" class="small-text" />
								<p class="description"><?php esc_html_e( 'Display TOC only when an entry has at least this many matching headings.', 'forgehub-auto-toc' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="wpfh-toc-card">
					<h2><?php esc_html_e( 'Appearance & Accessibility', 'forgehub-auto-toc' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="wpfh_toc_title"><?php esc_html_e( 'TOC Title', 'forgehub-auto-toc' ); ?></label></th>
							<td>
								<input type="text" id="wpfh_toc_title" name="wpfh_toc_settings[title]" value="<?php echo esc_attr( $settings['title'] ); ?>" class="regular-text" />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Collapsible Panel', 'forgehub-auto-toc' ); ?></th>
							<td>
								<label for="wpfh_toc_collapsible">
									<input type="checkbox" id="wpfh_toc_collapsible" name="wpfh_toc_settings[collapsible]" value="1" <?php checked( ! empty( $settings['collapsible'] ) ); ?> />
									<?php esc_html_e( 'Allow readers to expand/collapse the Table of Contents (WCAG aria-expanded)', 'forgehub-auto-toc' ); ?>
								</label>
								<br />
								<label for="wpfh_toc_initial_collapsed" style="display:inline-block;margin-top:8px;">
									<input type="checkbox" id="wpfh_toc_initial_collapsed" name="wpfh_toc_settings[initial_collapsed]" value="1" <?php checked( ! empty( $settings['initial_collapsed'] ) ); ?> />
									<?php esc_html_e( 'Start collapsed by default', 'forgehub-auto-toc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Smooth Scroll', 'forgehub-auto-toc' ); ?></th>
							<td>
								<label for="wpfh_toc_smooth_scroll">
									<input type="checkbox" id="wpfh_toc_smooth_scroll" name="wpfh_toc_settings[smooth_scroll]" value="1" <?php checked( ! empty( $settings['smooth_scroll'] ) ); ?> />
									<?php esc_html_e( 'Enable smooth scrolling to section anchors', 'forgehub-auto-toc' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh_toc_scroll_offset"><?php esc_html_e( 'Scroll Offset (px)', 'forgehub-auto-toc' ); ?></label></th>
							<td>
								<input type="number" id="wpfh_toc_scroll_offset" name="wpfh_toc_settings[scroll_offset]" value="<?php echo esc_attr( (string) $settings['scroll_offset'] ); ?>" min="0" max="300" class="small-text" />
								<p class="description"><?php esc_html_e( 'Extra top offset in pixels for sticky navigation headers.', 'forgehub-auto-toc' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh_toc_list_style"><?php esc_html_e( 'List Style', 'forgehub-auto-toc' ); ?></label></th>
							<td>
								<select id="wpfh_toc_list_style" name="wpfh_toc_settings[list_style]">
									<option value="decimal" <?php selected( $settings['list_style'], 'decimal' ); ?>><?php esc_html_e( 'Numbered (1, 2, 3)', 'forgehub-auto-toc' ); ?></option>
									<option value="disc" <?php selected( $settings['list_style'], 'disc' ); ?>><?php esc_html_e( 'Bulleted', 'forgehub-auto-toc' ); ?></option>
									<option value="none" <?php selected( $settings['list_style'], 'none' ); ?>><?php esc_html_e( 'Minimal (No marker)', 'forgehub-auto-toc' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="wpfh_toc_accent_color"><?php esc_html_e( 'Accent Color', 'forgehub-auto-toc' ); ?></label></th>
							<td>
								<input type="color" id="wpfh_toc_accent_color" name="wpfh_toc_settings[accent_color]" value="<?php echo esc_attr( $settings['accent_color'] ); ?>" />
								<p class="description"><?php esc_html_e( 'Choose a high-contrast color (default #1d4ed8 meets WCAG 2.1 AA on white).', 'forgehub-auto-toc' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<?php
				// <wpfh-pro-only>
				if ( $is_pro ) {
					$pro_module = WPFH_Auto_TOC::get_instance()->get_pro();
					if ( $pro_module && method_exists( $pro_module, 'render_pro_settings_card' ) ) {
						$pro_module->render_pro_settings_card();
					}
				}
				// </wpfh-pro-only>
				?>

				<div class="wpfh-toc-card">
					<h2><?php esc_html_e( 'Shortcode Usage', 'forgehub-auto-toc' ); ?></h2>
					<p><?php esc_html_e( 'Place the Table of Contents anywhere inside a post or page using:', 'forgehub-auto-toc' ); ?></p>
					<p><code>[forgehub_toc]</code> &nbsp; <code>[forgehub_toc title="On This Page" levels="h2,h3" collapsed="false"]</code></p>
				</div>

				<?php submit_button( __( 'Save Settings', 'forgehub-auto-toc' ) ); ?>
			</form>

			<?php if ( ! $is_pro ) : ?>
				<p class="wpfh-toc-calm-footer">
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to Pro pricing page */
							__( 'Need sticky sidebar TOC, scroll-spy active heading highlight, reading progress bar, custom post types, or priority support? Explore %s.', 'forgehub-auto-toc' ),
							'<a href="' . esc_url( wpfh_toc_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Priority Support & Pro', 'forgehub-auto-toc' ) . '</a>'
						),
						array(
							'a' => array(
								'href'   => array(),
								'target' => array(),
								'rel'    => array(),
							),
						)
					);
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
