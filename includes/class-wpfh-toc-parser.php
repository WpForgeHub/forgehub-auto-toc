<?php
/**
 * Heading parser and anchor ID injector for ForgeHub Auto TOC.
 *
 * @package ForgeHub_Auto_TOC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_TOC_Parser
 */
class WPFH_TOC_Parser {

	/**
	 * Parse headings from HTML content, ensure each matched heading has a unique id attribute,
	 * and return both the updated content and structured heading items.
	 *
	 * @param string $content        Post HTML content.
	 * @param array  $heading_levels Allowed heading tags (e.g. array( 'h2', 'h3', 'h4' )).
	 * @return array{content: string, headings: array<int, array{id: string, level: int, text: string}>}
	 */
	public static function parse( $content, $heading_levels = array( 'h2', 'h3', 'h4' ) ) {
		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			return array(
				'content'  => (string) $content,
				'headings' => array(),
			);
		}

		$allowed_nums = array();
		foreach ( (array) $heading_levels as $tag ) {
			$tag = strtolower( trim( (string) $tag ) );
			if ( in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ) {
				$allowed_nums[] = substr( $tag, 1 );
			}
		}
		if ( empty( $allowed_nums ) ) {
			$allowed_nums = array( '2', '3', '4' );
		}

		$pattern  = '/<h([' . implode( '', array_unique( $allowed_nums ) ) . '])([^>]*)>(.*?)<\/h\1>/is';
		$headings = array();
		$used_ids = array();

		$updated = preg_replace_callback(
			$pattern,
			function ( $matches ) use ( &$headings, &$used_ids ) {
				$level      = (int) $matches[1];
				$attrs      = $matches[2];
				$inner_html = $matches[3];
				$plain_text = trim( html_entity_decode( wp_strip_all_tags( $inner_html ), ENT_QUOTES, 'UTF-8' ) );

				if ( '' === $plain_text ) {
					return $matches[0];
				}

				$existing_id = '';
				if ( preg_match( '/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $id_match ) ) {
					$existing_id = trim( $id_match[1] );
				}

				if ( '' !== $existing_id ) {
					$anchor_id = $existing_id;
					$used_ids[ $anchor_id ] = true;
				} else {
					$base_slug = sanitize_title( $plain_text );
					if ( '' === $base_slug ) {
						$base_slug = 'section-' . ( count( $headings ) + 1 );
					}
					$anchor_id = $base_slug;
					$counter   = 2;
					while ( isset( $used_ids[ $anchor_id ] ) ) {
						$anchor_id = $base_slug . '-' . $counter;
						++$counter;
					}
					$used_ids[ $anchor_id ] = true;
					$attrs                  = ' id="' . esc_attr( $anchor_id ) . '"' . $attrs;
				}

				$headings[] = array(
					'id'    => $anchor_id,
					'level' => $level,
					'text'  => $plain_text,
				);

				return '<h' . $level . $attrs . '>' . $inner_html . '</h' . $level . '>';
			},
			$content
		);

		return array(
			'content'  => is_string( $updated ) ? $updated : $content,
			'headings' => $headings,
		);
	}

	/**
	 * Build a nested HTML list from a flat array of headings.
	 *
	 * @param array  $headings    Parsed heading items.
	 * @param string $list_style  List style: decimal, disc, none.
	 * @param string $theme_style Optional theme style (e.g. minimal, hierarchical, chevron).
	 * @return string
	 */
	public static function render_list( $headings, $list_style = 'decimal', $theme_style = 'minimal' ) {
		if ( empty( $headings ) ) {
			return '';
		}

		$tag       = ( 'decimal' === $list_style || 'hierarchical' === $theme_style ) ? 'ol' : 'ul';
		$min_level = min( array_column( $headings, 'level' ) );
		$counters  = array();
		$html      = '<' . $tag . ' class="wpfh-toc-list wpfh-toc-list--' . esc_attr( $list_style ) . '">';

		foreach ( $headings as $item ) {
			$depth = max( 0, (int) $item['level'] - $min_level );

			// Maintain hierarchical numbering (1, 1.1, 1.1.1) for hierarchical theme.
			if ( ! isset( $counters[ $depth ] ) ) {
				$counters[ $depth ] = 0;
			}
			++$counters[ $depth ];
			foreach ( array_keys( $counters ) as $k ) {
				if ( $k > $depth ) {
					unset( $counters[ $k ] );
				}
			}

			$number_parts = array();
			for ( $i = 0; $i <= $depth; $i++ ) {
				$number_parts[] = isset( $counters[ $i ] ) ? $counters[ $i ] : 1;
			}
			$hier_number = implode( '.', $number_parts );

			$prefix_html = '';
			if ( 'hierarchical' === $theme_style ) {
				$prefix_html = '<span class="wpfh-toc-num" aria-hidden="true">' . esc_html( $hier_number ) . '</span> ';
			} elseif ( 'chevron' === $theme_style ) {
				$prefix_html = '<span class="wpfh-toc-icon" aria-hidden="true">&#8250;</span> ';
			}

			$html .= sprintf(
				'<li class="wpfh-toc-item wpfh-toc-depth-%1$d"><a class="wpfh-toc-link" href="#%2$s" data-wpfh-toc-target="%2$s">%3$s<span class="wpfh-toc-text">%4$s</span></a></li>',
				(int) $depth,
				esc_attr( $item['id'] ),
				$prefix_html,
				esc_html( $item['text'] )
			);
		}

		$html .= '</' . $tag . '>';

		return $html;
	}
}
