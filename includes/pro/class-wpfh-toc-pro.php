<?php
/**
 * Pro module for ForgeHub Auto TOC:
 * Sticky/Floating Sidebar TOC, Scroll-Spy Active Heading Highlight,
 * Reading Progress Bar, Custom Post Types, and Hierarchical/Icon Themes.
 *
 * @package ForgeHub_Auto_TOC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_TOC_Pro
 */
class WPFH_TOC_Pro {

	/**
	 * Frontend module reference.
	 *
	 * @var WPFH_TOC_Frontend
	 */
	private $frontend;

	/**
	 * Constructor.
	 *
	 * @param WPFH_TOC_Frontend $frontend Frontend instance.
	 */
	public function __construct( WPFH_TOC_Frontend $frontend ) {
		$this->frontend = $frontend;

		add_filter( 'wpfh_toc_enabled_post_types', array( $this, 'filter_post_types' ), 10, 2 );
		add_filter( 'wpfh_toc_theme_style', array( $this, 'filter_theme_style' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_pro_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_pro_overlays' ), 5 );
	}

	/**
	 * Add selected Custom Post Types to enabled post types.
	 *
	 * @param array $post_types Current post types.
	 * @param array $settings   Free settings.
	 * @return array
	 */
	public function filter_post_types( $post_types, $settings ) {
		$pro = WPFH_TOC_Settings::get_pro();
		if ( ! empty( $pro['custom_post_types'] ) && is_array( $pro['custom_post_types'] ) ) {
			$post_types = array_values( array_unique( array_merge( $post_types, $pro['custom_post_types'] ) ) );
		}
		return $post_types;
	}

	/**
	 * Apply Pro theme style (minimal, hierarchical, chevron, border-accent, dark-glass).
	 *
	 * @param string $theme_style Default theme style.
	 * @param array  $settings    Free settings.
	 * @return string
	 */
	public function filter_theme_style( $theme_style, $settings ) {
		$pro = WPFH_TOC_Settings::get_pro();
		return ! empty( $pro['theme_style'] ) ? $pro['theme_style'] : $theme_style;
	}

	/**
	 * Register Pro frontend CSS & JS with filemtime().
	 *
	 * @return void
	 */
	public function register_pro_assets() {
		$css_file = WPFH_TOC_PATH . 'assets/css/pro-frontend.css';
		$js_file  = WPFH_TOC_PATH . 'assets/js/pro-frontend.js';

		wp_register_style(
			'wpfh-toc-pro-frontend',
			WPFH_TOC_URL . 'assets/css/pro-frontend.css',
			array( 'wpfh-toc-frontend' ),
			file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_TOC_VERSION
		);

		wp_register_script(
			'wpfh-toc-pro-frontend',
			WPFH_TOC_URL . 'assets/js/pro-frontend.js',
			array( 'wpfh-toc-frontend' ),
			file_exists( $js_file ) ? (string) filemtime( $js_file ) : WPFH_TOC_VERSION,
			true
		);
	}

	/**
	 * Render Sticky Sidebar TOC and Reading Progress Bar in wp_footer when TOC is active.
	 *
	 * @return void
	 */
	public function render_pro_overlays() {
		if ( ! $this->frontend->has_toc() ) {
			return;
		}

		$headings = $this->frontend->get_current_headings();
		if ( empty( $headings ) ) {
			return;
		}

		$settings = WPFH_TOC_Settings::get();
		$pro      = WPFH_TOC_Settings::get_pro();

		wp_enqueue_style( 'wpfh-toc-pro-frontend' );
		wp_enqueue_script( 'wpfh-toc-pro-frontend' );

		wp_localize_script(
			'wpfh-toc-pro-frontend',
			'wpfhTocProConfig',
			array(
				'scrollSpy'       => ! empty( $pro['scroll_spy'] ),
				'readingProgress' => ! empty( $pro['reading_progress'] ),
				'scrollOffset'    => isset( $settings['scroll_offset'] ) ? (int) $settings['scroll_offset'] : 80,
			)
		);

		if ( ! empty( $pro['reading_progress'] ) ) {
			$pos    = 'bottom' === $pro['progress_position'] ? 'bottom' : 'top';
			$height = max( 2, min( 10, (int) $pro['progress_height'] ) );
			printf(
				'<div class="wpfh-toc-progress wpfh-toc-progress--%1$s" role="progressbar" aria-label="%2$s" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="--wpfh-toc-progress-h:%3$dpx;"><div class="wpfh-toc-progress-bar"></div></div>',
				esc_attr( $pos ),
				esc_attr__( 'Reading progress', 'forgehub-auto-toc' ),
				(int) $height
			);
		}

		if ( ! empty( $pro['sticky_sidebar'] ) ) {
			$side        = 'left' === $pro['sidebar_position'] ? 'left' : 'right';
			$top_offset  = max( 16, min( 300, (int) $pro['sidebar_top_offset'] ) );
			$theme_style = ! empty( $pro['theme_style'] ) ? $pro['theme_style'] : 'hierarchical';
			$list_html   = WPFH_TOC_Parser::render_list( $headings, $settings['list_style'], $theme_style );
			$title_text  = ! empty( $settings['title'] ) ? $settings['title'] : __( 'Table of Contents', 'forgehub-auto-toc' );

			printf(
				'<aside class="wpfh-toc-sticky wpfh-toc-sticky--%1$s wpfh-toc--%2$s" aria-label="%3$s" data-wpfh-toc="sticky" style="top:%4$dpx;"><div class="wpfh-toc-sticky-header"><span class="wpfh-toc-sticky-title">%5$s</span><button type="button" class="wpfh-toc-sticky-close" aria-expanded="true" aria-label="%6$s">&times;</button></div><div class="wpfh-toc-sticky-body">%7$s</div></aside>',
				esc_attr( $side ),
				esc_attr( sanitize_html_class( $theme_style ) ),
				esc_attr( $title_text ),
				(int) $top_offset,
				esc_html( $title_text ),
				esc_attr__( 'Collapse floating Table of Contents', 'forgehub-auto-toc' ),
				wp_kses_post( $list_html )
			);
		}
	}

	/**
	 * Render Pro Settings Card inside Settings > Auto TOC.
	 *
	 * @return void
	 */
	public function render_pro_settings_card() {
		$pro         = WPFH_TOC_Settings::get_pro();
		$public_cpts = get_post_types(
			array(
				'public'   => true,
				'_builtin' => false,
			),
			'objects'
		);
		?>
		<div class="wpfh-toc-card wpfh-toc-card--pro">
			<h2><?php esc_html_e( 'Pro Features: Sticky Sidebar, Scroll-Spy & Themes', 'forgehub-auto-toc' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Sticky / Floating Sidebar TOC', 'forgehub-auto-toc' ); ?></th>
					<td>
						<label for="wpfh_toc_sticky_sidebar">
							<input type="checkbox" id="wpfh_toc_sticky_sidebar" name="wpfh_toc_pro_settings[sticky_sidebar]" value="1" <?php checked( ! empty( $pro['sticky_sidebar'] ) ); ?> />
							<?php esc_html_e( 'Display a floating sticky Table of Contents panel on desktop screens', 'forgehub-auto-toc' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpfh_toc_sidebar_position"><?php esc_html_e( 'Sidebar Side & Top Offset', 'forgehub-auto-toc' ); ?></label></th>
					<td>
						<select id="wpfh_toc_sidebar_position" name="wpfh_toc_pro_settings[sidebar_position]">
							<option value="right" <?php selected( $pro['sidebar_position'], 'right' ); ?>><?php esc_html_e( 'Right side', 'forgehub-auto-toc' ); ?></option>
							<option value="left" <?php selected( $pro['sidebar_position'], 'left' ); ?>><?php esc_html_e( 'Left side', 'forgehub-auto-toc' ); ?></option>
						</select>
						<input type="number" name="wpfh_toc_pro_settings[sidebar_top_offset]" value="<?php echo esc_attr( (string) $pro['sidebar_top_offset'] ); ?>" min="16" max="300" class="small-text" /> px
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Scroll-Spy Active Highlight', 'forgehub-auto-toc' ); ?></th>
					<td>
						<label for="wpfh_toc_scroll_spy">
							<input type="checkbox" id="wpfh_toc_scroll_spy" name="wpfh_toc_pro_settings[scroll_spy]" value="1" <?php checked( ! empty( $pro['scroll_spy'] ) ); ?> />
							<?php esc_html_e( 'Highlight the currently visible section heading as the reader scrolls', 'forgehub-auto-toc' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Reading Progress Bar', 'forgehub-auto-toc' ); ?></th>
					<td>
						<label for="wpfh_toc_reading_progress">
							<input type="checkbox" id="wpfh_toc_reading_progress" name="wpfh_toc_pro_settings[reading_progress]" value="1" <?php checked( ! empty( $pro['reading_progress'] ) ); ?> />
							<?php esc_html_e( 'Show a reading progress bar across the viewport', 'forgehub-auto-toc' ); ?>
						</label>
						<div style="margin-top:8px;">
							<select name="wpfh_toc_pro_settings[progress_position]">
								<option value="top" <?php selected( $pro['progress_position'], 'top' ); ?>><?php esc_html_e( 'Top of viewport', 'forgehub-auto-toc' ); ?></option>
								<option value="bottom" <?php selected( $pro['progress_position'], 'bottom' ); ?>><?php esc_html_e( 'Bottom of viewport', 'forgehub-auto-toc' ); ?></option>
							</select>
							<input type="number" name="wpfh_toc_pro_settings[progress_height]" value="<?php echo esc_attr( (string) $pro['progress_height'] ); ?>" min="2" max="10" class="small-text" /> px
						</div>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="wpfh_toc_theme_style"><?php esc_html_e( 'Hierarchical & Icon Theme', 'forgehub-auto-toc' ); ?></label></th>
					<td>
						<select id="wpfh_toc_theme_style" name="wpfh_toc_pro_settings[theme_style]">
							<option value="hierarchical" <?php selected( $pro['theme_style'], 'hierarchical' ); ?>><?php esc_html_e( 'Hierarchical Numbering (1, 1.1, 1.1.1)', 'forgehub-auto-toc' ); ?></option>
							<option value="chevron" <?php selected( $pro['theme_style'], 'chevron' ); ?>><?php esc_html_e( 'Chevron Icon Theme', 'forgehub-auto-toc' ); ?></option>
							<option value="border-accent" <?php selected( $pro['theme_style'], 'border-accent' ); ?>><?php esc_html_e( 'Left Accent Bar', 'forgehub-auto-toc' ); ?></option>
							<option value="dark-glass" <?php selected( $pro['theme_style'], 'dark-glass' ); ?>><?php esc_html_e( 'Dark Slate (WCAG AA)', 'forgehub-auto-toc' ); ?></option>
							<option value="minimal" <?php selected( $pro['theme_style'], 'minimal' ); ?>><?php esc_html_e( 'Minimal Clean', 'forgehub-auto-toc' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Custom Post Types', 'forgehub-auto-toc' ); ?></th>
					<td>
						<?php if ( empty( $public_cpts ) ) : ?>
							<p class="description"><?php esc_html_e( 'No public custom post types detected on this site yet.', 'forgehub-auto-toc' ); ?></p>
						<?php else : ?>
							<fieldset class="wpfh-toc-checkbox-group">
								<?php foreach ( $public_cpts as $cpt_obj ) : ?>
									<label>
										<input type="checkbox" name="wpfh_toc_pro_settings[custom_post_types][]" value="<?php echo esc_attr( $cpt_obj->name ); ?>" <?php checked( in_array( $cpt_obj->name, $pro['custom_post_types'], true ) ); ?> />
										<?php echo esc_html( $cpt_obj->labels->name ); ?> (<code><?php echo esc_html( $cpt_obj->name ); ?></code>)
									</label>
								<?php endforeach; ?>
							</fieldset>
						<?php endif; ?>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}
}
