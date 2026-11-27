<?php
/**
 * Uninstall cleanup for ForgeHub Auto TOC (Free build).
 *
 * @package ForgeHub_Auto_TOC
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_toc_settings' );
delete_option( 'wpfh_toc_pro_settings' );
delete_option( 'wpfh_toc_review_nudge' );
