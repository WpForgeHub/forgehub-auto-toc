<?php
/**
 * Settings helper for ForgeHub Auto TOC.
 *
 * @package ForgeHub_Auto_TOC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_TOC_Settings
 */
class WPFH_TOC_Settings {

	/**
	 * Return default Free settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'enabled'            => 1,
			'post_types'         => array( 'post' ),
			'position'           => 'before_first_h2',
			'heading_levels'     => array( 'h2', 'h3', 'h4' ),
			'min_headings'       => 2,
			'title'              => __( 'Table of Contents', 'forgehub-auto-toc' ),
			'collapsible'        => 1,
			'initial_collapsed'  => 0,
			'smooth_scroll'      => 1,
			'scroll_offset'      => 80,
			'list_style'         => 'decimal',
			'accent_color'       => '#1d4ed8',
			'show_toggle_labels' => 1,
		);
	}

	/**
	 * Return merged Free settings.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( 'wpfh_toc_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Sanitize Free settings.
	 *
	 * @param array $input Raw form input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$defaults = self::get_defaults();

		$allowed_positions = array( 'before_first_h2', 'top', 'after_first_p', 'manual' );
		$position          = isset( $input['position'] ) ? sanitize_key( $input['position'] ) : $defaults['position'];
		if ( ! in_array( $position, $allowed_positions, true ) ) {
			$position = 'before_first_h2';
		}

		$allowed_levels = array( 'h2', 'h3', 'h4' );
		$levels         = array();
		if ( ! empty( $input['heading_levels'] ) && is_array( $input['heading_levels'] ) ) {
			foreach ( $input['heading_levels'] as $lvl ) {
				$lvl = sanitize_key( $lvl );
				if ( in_array( $lvl, $allowed_levels, true ) ) {
					$levels[] = $lvl;
				}
			}
		}
		if ( empty( $levels ) ) {
			$levels = array( 'h2', 'h3', 'h4' );
		}

		$allowed_post_types = array( 'post', 'page' );
		$post_types         = array();
		if ( ! empty( $input['post_types'] ) && is_array( $input['post_types'] ) ) {
			foreach ( $input['post_types'] as $pt ) {
				$pt = sanitize_key( $pt );
				if ( in_array( $pt, $allowed_post_types, true ) ) {
					$post_types[] = $pt;
				}
			}
		}

		$allowed_list_styles = array( 'decimal', 'disc', 'none' );
		$list_style          = isset( $input['list_style'] ) ? sanitize_key( $input['list_style'] ) : $defaults['list_style'];
		if ( ! in_array( $list_style, $allowed_list_styles, true ) ) {
			$list_style = 'decimal';
		}

		$min_headings = isset( $input['min_headings'] ) ? absint( $input['min_headings'] ) : $defaults['min_headings'];
		if ( $min_headings < 1 ) {
			$min_headings = 1;
		} elseif ( $min_headings > 10 ) {
			$min_headings = 10;
		}

		$scroll_offset = isset( $input['scroll_offset'] ) ? absint( $input['scroll_offset'] ) : $defaults['scroll_offset'];
		if ( $scroll_offset > 300 ) {
			$scroll_offset = 300;
		}

		$accent = isset( $input['accent_color'] ) ? sanitize_hex_color( $input['accent_color'] ) : '';
		if ( empty( $accent ) ) {
			$accent = $defaults['accent_color'];
		}

		$title = isset( $input['title'] ) ? sanitize_text_field( wp_unslash( $input['title'] ) ) : $defaults['title'];
		if ( '' === trim( $title ) ) {
			$title = $defaults['title'];
		}

		return array(
			'enabled'            => ! empty( $input['enabled'] ) ? 1 : 0,
			'post_types'         => $post_types,
			'position'           => $position,
			'heading_levels'     => array_values( array_unique( $levels ) ),
			'min_headings'       => $min_headings,
			'title'              => $title,
			'collapsible'        => ! empty( $input['collapsible'] ) ? 1 : 0,
			'initial_collapsed'  => ! empty( $input['initial_collapsed'] ) ? 1 : 0,
			'smooth_scroll'      => ! empty( $input['smooth_scroll'] ) ? 1 : 0,
			'scroll_offset'      => $scroll_offset,
			'list_style'         => $list_style,
			'accent_color'       => $accent,
			'show_toggle_labels' => ! empty( $input['show_toggle_labels'] ) ? 1 : 0,
		);
	}

	/**
	 * Return default Pro settings.
	 *
	 * @return array
	 */
	public static function get_pro_defaults() {
		return array(
			'sticky_sidebar'       => 1,
			'floating_mobile_toc'  => 1,
			'sidebar_position'     => 'right',
			'sidebar_top_offset'   => 96,
			'scroll_spy'           => 1,
			'reading_time'         => 1,
			'reading_wpm'          => 200,
			'reading_progress'     => 1,
			'progress_position'    => 'top',
			'progress_height'      => 4,
			'custom_post_types'    => array(),
			'theme_style'          => 'hierarchical',
		);
	}

	/**
	 * Return merged Pro settings.
	 *
	 * @return array
	 */
	public static function get_pro() {
		$saved = get_option( 'wpfh_toc_pro_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_pro_defaults() );
	}

	/**
	 * Sanitize Pro settings.
	 *
	 * @param array $input Raw form input.
	 * @return array
	 */
	public static function sanitize_pro( $input ) {
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		$defaults = self::get_pro_defaults();

		$sidebar_pos = isset( $input['sidebar_position'] ) ? sanitize_key( $input['sidebar_position'] ) : $defaults['sidebar_position'];
		if ( ! in_array( $sidebar_pos, array( 'left', 'right' ), true ) ) {
			$sidebar_pos = 'right';
		}

		$progress_pos = isset( $input['progress_position'] ) ? sanitize_key( $input['progress_position'] ) : $defaults['progress_position'];
		if ( ! in_array( $progress_pos, array( 'top', 'bottom' ), true ) ) {
			$progress_pos = 'top';
		}

		$progress_height = isset( $input['progress_height'] ) ? absint( $input['progress_height'] ) : $defaults['progress_height'];
		if ( $progress_height < 2 ) {
			$progress_height = 2;
		} elseif ( $progress_height > 10 ) {
			$progress_height = 10;
		}

		$top_offset = isset( $input['sidebar_top_offset'] ) ? absint( $input['sidebar_top_offset'] ) : $defaults['sidebar_top_offset'];
		if ( $top_offset > 300 ) {
			$top_offset = 300;
		}

		$allowed_themes = array( 'minimal', 'hierarchical', 'chevron', 'border-accent', 'dark-glass' );
		$theme_style    = isset( $input['theme_style'] ) ? sanitize_key( $input['theme_style'] ) : $defaults['theme_style'];
		if ( ! in_array( $theme_style, $allowed_themes, true ) ) {
			$theme_style = 'hierarchical';
		}

		$public_cpts = get_post_types(
			array(
				'public'   => true,
				'_builtin' => false,
			),
			'names'
		);
		$cpts        = array();
		if ( ! empty( $input['custom_post_types'] ) && is_array( $input['custom_post_types'] ) ) {
			foreach ( $input['custom_post_types'] as $cpt ) {
				$cpt = sanitize_key( $cpt );
				if ( in_array( $cpt, $public_cpts, true ) ) {
					$cpts[] = $cpt;
				}
			}
		}

		$reading_wpm = isset( $input['reading_wpm'] ) ? absint( $input['reading_wpm'] ) : $defaults['reading_wpm'];
		if ( $reading_wpm < 100 ) {
			$reading_wpm = 100;
		} elseif ( $reading_wpm > 400 ) {
			$reading_wpm = 400;
		}

		return array(
			'sticky_sidebar'      => ! empty( $input['sticky_sidebar'] ) ? 1 : 0,
			'floating_mobile_toc' => ! empty( $input['floating_mobile_toc'] ) ? 1 : 0,
			'sidebar_position'    => $sidebar_pos,
			'sidebar_top_offset'  => $top_offset,
			'scroll_spy'          => ! empty( $input['scroll_spy'] ) ? 1 : 0,
			'reading_time'        => ! empty( $input['reading_time'] ) ? 1 : 0,
			'reading_wpm'         => $reading_wpm,
			'reading_progress'    => ! empty( $input['reading_progress'] ) ? 1 : 0,
			'progress_position'   => $progress_pos,
			'progress_height'     => $progress_height,
			'custom_post_types'   => array_values( array_unique( $cpts ) ),
			'theme_style'         => $theme_style,
		);
	}
}
