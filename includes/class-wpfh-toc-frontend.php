<?php
/**
 * Frontend rendering, auto-insertion, and [forgehub_toc] shortcode.
 *
 * @package ForgeHub_Auto_TOC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_TOC_Frontend
 */
class WPFH_TOC_Frontend {

	/**
	 * Parsed headings for the current singular post.
	 *
	 * @var array
	 */
	private $current_headings = array();

	/**
	 * Whether TOC assets should be enqueued for the current request.
	 *
	 * @var bool
	 */
	private $has_toc = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'the_content', array( $this, 'filter_content' ), 9 );
		add_shortcode( 'forgehub_toc', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Return headings parsed for the current singular request.
	 *
	 * @return array
	 */
	public function get_current_headings() {
		return $this->current_headings;
	}

	/**
	 * Check whether the current singular post has an active TOC.
	 *
	 * @return bool
	 */
	public function has_toc() {
		return $this->has_toc;
	}

	/**
	 * Return allowed post types (Free built-in + Pro CPTs via filter).
	 *
	 * @param array $settings Free settings.
	 * @return array
	 */
	public function get_enabled_post_types( $settings ) {
		$post_types = isset( $settings['post_types'] ) && is_array( $settings['post_types'] ) ? $settings['post_types'] : array( 'post' );
		return apply_filters( 'wpfh_toc_enabled_post_types', $post_types, $settings );
	}

	/**
	 * Register frontend CSS/JS with filemtime() cache-busting.
	 *
	 * @return void
	 */
	public function register_assets() {
		$css_file = WPFH_TOC_PATH . 'assets/css/frontend.css';
		$js_file  = WPFH_TOC_PATH . 'assets/js/frontend.js';

		wp_register_style(
			'wpfh-toc-frontend',
			WPFH_TOC_URL . 'assets/css/frontend.css',
			array(),
			file_exists( $css_file ) ? (string) filemtime( $css_file ) : WPFH_TOC_VERSION
		);

		wp_register_script(
			'wpfh-toc-frontend',
			WPFH_TOC_URL . 'assets/js/frontend.js',
			array(),
			file_exists( $js_file ) ? (string) filemtime( $js_file ) : WPFH_TOC_VERSION,
			true
		);
	}

	/**
	 * Enqueue frontend assets on demand when a TOC is rendered.
	 *
	 * @param array $settings Current settings.
	 * @return void
	 */
	private function enqueue_assets( $settings ) {
		wp_enqueue_style( 'wpfh-toc-frontend' );
		wp_enqueue_script( 'wpfh-toc-frontend' );

		$accent = ! empty( $settings['accent_color'] ) ? sanitize_hex_color( $settings['accent_color'] ) : '#1d4ed8';
		if ( empty( $accent ) ) {
			$accent = '#1d4ed8';
		}

		wp_add_inline_style(
			'wpfh-toc-frontend',
			':root { --wpfh-toc-accent: ' . $accent . '; }'
		);

		wp_localize_script(
			'wpfh-toc-frontend',
			'wpfhTocConfig',
			array(
				'smoothScroll' => ! empty( $settings['smooth_scroll'] ),
				'scrollOffset' => isset( $settings['scroll_offset'] ) ? (int) $settings['scroll_offset'] : 80,
				'showLabel'    => __( 'Show', 'forgehub-auto-toc' ),
				'hideLabel'    => __( 'Hide', 'forgehub-auto-toc' ),
			)
		);
	}

	/**
	 * Filter post content to inject heading anchor IDs and auto-insert the TOC.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function filter_content( $content ) {
		if ( is_admin() || is_feed() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( ! $post_id ) {
			return $content;
		}

		$disabled = (bool) get_post_meta( $post_id, '_wpfh_toc_disable', true );
		$settings = WPFH_TOC_Settings::get();

		$has_shortcode = has_shortcode( $content, 'forgehub_toc' );
		$post_type     = get_post_type( $post_id );
		$enabled_types = $this->get_enabled_post_types( $settings );

		$should_auto = ! $disabled
			&& ! empty( $settings['enabled'] )
			&& 'manual' !== $settings['position']
			&& in_array( $post_type, $enabled_types, true );

		if ( ! $should_auto && ! $has_shortcode ) {
			return $content;
		}

		$parsed                 = WPFH_TOC_Parser::parse( $content, $settings['heading_levels'] );
		$content                = $parsed['content'];
		$this->current_headings = $parsed['headings'];

		if ( count( $this->current_headings ) < (int) $settings['min_headings'] && ! $has_shortcode ) {
			return $content;
		}

		$this->has_toc = true;
		$this->enqueue_assets( $settings );

		if ( $has_shortcode || ! $should_auto ) {
			return $content;
		}

		$toc_html = $this->build_toc_markup( $this->current_headings, $settings );
		if ( '' === $toc_html ) {
			return $content;
		}

		return $this->insert_toc( $content, $toc_html, $settings['position'] );
	}

	/**
	 * Shortcode handler for [forgehub_toc].
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$settings = WPFH_TOC_Settings::get();

		$atts = shortcode_atts(
			array(
				'title'        => $settings['title'],
				'levels'       => implode( ',', $settings['heading_levels'] ),
				'collapsed'    => ! empty( $settings['initial_collapsed'] ) ? 'true' : 'false',
				'min_headings' => (string) $settings['min_headings'],
			),
			$atts,
			'forgehub_toc'
		);

		$headings = $this->current_headings;
		if ( empty( $headings ) ) {
			$post = get_post();
			if ( $post && ! empty( $post->post_content ) ) {
				$levels   = array_map( 'trim', explode( ',', (string) $atts['levels'] ) );
				$parsed   = WPFH_TOC_Parser::parse( $post->post_content, $levels );
				$headings = $parsed['headings'];
			}
		}

		$min_headings = max( 1, absint( $atts['min_headings'] ) );
		if ( count( $headings ) < $min_headings ) {
			return '';
		}

		$override_settings                      = $settings;
		$override_settings['title']             = sanitize_text_field( (string) $atts['title'] );
		$override_settings['initial_collapsed'] = in_array( strtolower( (string) $atts['collapsed'] ), array( '1', 'true', 'yes' ), true ) ? 1 : 0;

		$this->has_toc = true;
		$this->enqueue_assets( $override_settings );

		return $this->build_toc_markup( $headings, $override_settings );
	}

	/**
	 * Build WCAG 2.1 AA semantic TOC HTML.
	 *
	 * @param array $headings Parsed headings.
	 * @param array $settings Effective settings.
	 * @return string
	 */
	public function build_toc_markup( $headings, $settings ) {
		if ( empty( $headings ) ) {
			return '';
		}

		static $instance_num = 0;
		++$instance_num;

		$list_id       = 'wpfh-toc-list-' . $instance_num;
		$collapsible   = ! empty( $settings['collapsible'] );
		$is_collapsed  = $collapsible && ! empty( $settings['initial_collapsed'] );
		$theme_style   = apply_filters( 'wpfh_toc_theme_style', 'minimal', $settings );
		$extra_classes = apply_filters( 'wpfh_toc_container_classes', array( 'wpfh-toc', 'wpfh-toc--' . sanitize_html_class( $theme_style ) ), $settings );

		if ( $is_collapsed ) {
			$extra_classes[] = 'is-collapsed';
		}

		$list_html = WPFH_TOC_Parser::render_list( $headings, $settings['list_style'], $theme_style );

		$title_text  = ! empty( $settings['title'] ) ? $settings['title'] : __( 'Table of Contents', 'forgehub-auto-toc' );
		$toggle_html = '';

		if ( $collapsible ) {
			$toggle_label = $is_collapsed ? __( 'Show', 'forgehub-auto-toc' ) : __( 'Hide', 'forgehub-auto-toc' );
			$toggle_html  = sprintf(
				'<button type="button" class="wpfh-toc-toggle" aria-expanded="%1$s" aria-controls="%2$s" aria-label="%3$s"><span class="wpfh-toc-toggle-text">%4$s</span><span class="wpfh-toc-toggle-chevron" aria-hidden="true"></span></button>',
				$is_collapsed ? 'false' : 'true',
				esc_attr( $list_id ),
				esc_attr__( 'Toggle Table of Contents', 'forgehub-auto-toc' ),
				esc_html( $toggle_label )
			);
		}

		$body_hidden = $is_collapsed ? ' hidden' : '';
		$header_meta = apply_filters( 'wpfh_toc_header_meta', '', $settings );

		return sprintf(
			'<nav class="%1$s" aria-label="%2$s" data-wpfh-toc="inline"><div class="wpfh-toc-header"><span class="wpfh-toc-title">%3$s</span>%4$s%5$s</div><div id="%6$s" class="wpfh-toc-body"%7$s>%8$s</div></nav>',
			esc_attr( implode( ' ', array_unique( $extra_classes ) ) ),
			esc_attr( $title_text ),
			esc_html( $title_text ),
			wp_kses_post( $header_meta ),
			$toggle_html,
			esc_attr( $list_id ),
			$body_hidden,
			$list_html
		);
	}

	/**
	 * Insert TOC HTML at the configured position in post content.
	 *
	 * @param string $content  Post content.
	 * @param string $toc_html Rendered TOC markup.
	 * @param string $position Position key: before_first_h2, top, after_first_p.
	 * @return string
	 */
	private function insert_toc( $content, $toc_html, $position ) {
		if ( 'top' === $position ) {
			return $toc_html . "\n" . $content;
		}

		if ( 'after_first_p' === $position ) {
			$pos = stripos( $content, '</p>' );
			if ( false !== $pos ) {
				return substr_replace( $content, '</p>' . "\n" . $toc_html, $pos, 4 );
			}
			return $toc_html . "\n" . $content;
		}

		// Default: before_first_h2.
		if ( preg_match( '/<h2\b[^>]*>/i', $content, $match, PREG_OFFSET_CAPTURE ) ) {
			$offset = $match[0][1];
			return substr_replace( $content, $toc_html . "\n", $offset, 0 );
		}

		return $toc_html . "\n" . $content;
	}
}
