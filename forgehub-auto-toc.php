<?php
/**
 * Plugin Name:       ForgeHub Auto TOC
 * Plugin URI:        https://wpforgehub.com/product/auto-toc/
 * Description:       Automatic Table of Contents from H2-H4 headings with [forgehub_toc] shortcode, smooth scroll, WCAG 2.1 AA collapsible UI, and optional Pro sticky sidebar.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            WPForgeHub
 * Author URI:        https://wpforgehub.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forgehub-auto-toc
 * Domain Path:       /languages
 *
 * @package ForgeHub_Auto_TOC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFH_TOC_VERSION', '1.0.0' );
define( 'WPFH_TOC_FILE', __FILE__ );
define( 'WPFH_TOC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFH_TOC_URL', plugin_dir_url( __FILE__ ) );

// <wpfh-pro-only>
/**
 * Freemius SDK helper wrapper (included only in the Pro build).
 *
 * @return object
 */
if ( ! function_exists( 'wpfh_toc_fs' ) ) {
	function wpfh_toc_fs() {
		global $wpfh_toc_fs;

		if ( ! isset( $wpfh_toc_fs ) ) {
			$fs_config = apply_filters(
				'wpfh_toc_fs_config',
				array(
					'id'         => get_option( 'wpfh_toc_fs_id', '' ),
					'public_key' => get_option( 'wpfh_toc_fs_public_key', '' ),
				)
			);
			$force_pro = defined( 'WPFH_TOC_FORCE_PRO' ) && WPFH_TOC_FORCE_PRO;
			$fs_path   = WPFH_TOC_PATH . 'freemius/start.php';

			if ( ! $force_pro && ! empty( $fs_config['id'] ) && ! empty( $fs_config['public_key'] ) && file_exists( $fs_path ) ) {
				require_once $fs_path;
				$wpfh_toc_fs = fs_dynamic_init(
					array(
						'id'             => (string) $fs_config['id'],
						'slug'           => 'forgehub-auto-toc',
						'type'           => 'plugin',
						'public_key'     => (string) $fs_config['public_key'],
						'is_premium'     => false,
						'has_addons'     => false,
						'has_paid_plans' => true,
						'menu'           => array(
							'slug'       => 'forgehub-auto-toc',
							'first-path' => 'options-general.php?page=forgehub-auto-toc',
							'parent'     => array(
								'slug' => 'options-general.php',
							),
						),
					)
				);
				$wpfh_toc_fs->add_action( 'after_uninstall', 'wpfh_toc_uninstall_cleanup' );
			} else {
				$wpfh_toc_fs = new class( $force_pro ) {
					private $force_pro;

					public function __construct( $force_pro = false ) {
						$this->force_pro = (bool) $force_pro;
					}

					public function can_use_premium_code() {
						if ( $this->force_pro ) {
							return true;
						}
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_can_use_premium_code__forgehub-auto-toc', false );
					}

					public function is__premium_only() {
						return $this->can_use_premium_code();
					}

					public function is_plan( $plan ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_is_plan__forgehub-auto-toc', false, $plan );
					}

					public function get_upgrade_url() {
						return 'https://wpforgehub.com/product/auto-toc/#pricing';
					}
				};
			}
		}

		return $wpfh_toc_fs;
	}

	wpfh_toc_fs();
}

/**
 * Cleanup plugin data on uninstall (Pro build via after_uninstall hook).
 *
 * @return void
 */
function wpfh_toc_uninstall_cleanup() {
	delete_option( 'wpfh_toc_settings' );
	delete_option( 'wpfh_toc_pro_settings' );
	delete_option( 'wpfh_toc_review_nudge' );
}
// </wpfh-pro-only>

/**
 * Return the canonical upgrade URL.
 *
 * @return string
 */
function wpfh_toc_get_upgrade_url() {
	$url = 'https://wpforgehub.com/product/auto-toc/#pricing';
	// <wpfh-pro-only>
	if ( function_exists( 'wpfh_toc_fs' ) ) {
		$url = wpfh_toc_fs()->get_upgrade_url();
	}
	// </wpfh-pro-only>
	return $url;
}

/**
 * Check whether Pro features are available and licensed.
 *
 * @return bool
 */
function wpfh_toc_is_pro() {
	$is_pro = false;
	// <wpfh-pro-only>
	$is_pro = file_exists( WPFH_TOC_PATH . 'includes/pro/class-wpfh-toc-pro.php' )
		&& function_exists( 'wpfh_toc_fs' )
		&& wpfh_toc_fs()->can_use_premium_code();
	// </wpfh-pro-only>
	return $is_pro;
}

require_once WPFH_TOC_PATH . 'includes/class-wpfh-toc-settings.php';
require_once WPFH_TOC_PATH . 'includes/class-wpfh-toc-parser.php';
require_once WPFH_TOC_PATH . 'includes/class-wpfh-toc-frontend.php';
require_once WPFH_TOC_PATH . 'includes/class-wpfh-toc-admin.php';

if ( file_exists( WPFH_TOC_PATH . 'includes/class-wpfh-review-nudge.php' ) ) {
	require_once WPFH_TOC_PATH . 'includes/class-wpfh-review-nudge.php';
}

/**
 * Activation callback: seed default settings.
 *
 * @return void
 */
function wpfh_toc_activate() {
	if ( false === get_option( 'wpfh_toc_settings', false ) ) {
		add_option( 'wpfh_toc_settings', WPFH_TOC_Settings::get_defaults() );
	}
}
register_activation_hook( __FILE__, 'wpfh_toc_activate' );

/**
 * Main Plugin Bootstrap Class.
 */
final class WPFH_Auto_TOC {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_Auto_TOC|null
	 */
	private static $instance = null;

	/**
	 * Review nudge instance.
	 *
	 * @var WPFH_Review_Nudge|null
	 */
	private $review_nudge = null;

	/**
	 * Frontend module instance.
	 *
	 * @var WPFH_TOC_Frontend|null
	 */
	private $frontend = null;

	/**
	 * Pro module instance.
	 *
	 * @var object|null
	 */
	private $pro = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_Auto_TOC
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFH_TOC_FILE ), array( $this, 'add_action_links' ) );
	}

	/**
	 * Initialize plugin components.
	 *
	 * @return void
	 */
	public function init() {
		$this->frontend = new WPFH_TOC_Frontend();
		new WPFH_TOC_Admin();

		if ( class_exists( 'WPFH_Review_Nudge' ) ) {
			$this->review_nudge = new WPFH_Review_Nudge(
				array(
					'plugin_slug'   => 'forgehub-auto-toc',
					'plugin_name'   => 'ForgeHub Auto TOC',
					'option_prefix' => 'wpfh_toc',
					'github_url'    => 'https://github.com/WpForgeHub/forgehub-auto-toc',
					'min_actions'   => 5,
					'min_days'      => 7,
					'trigger_mode'  => 'or',
					'screens'       => array( 'settings_page_forgehub-auto-toc' ),
				)
			);
			$this->review_nudge->register();
		}

		// <wpfh-pro-only>
		if ( wpfh_toc_is_pro() && file_exists( WPFH_TOC_PATH . 'includes/pro/class-wpfh-toc-pro.php' ) ) {
			require_once WPFH_TOC_PATH . 'includes/pro/class-wpfh-toc-pro.php';
			$this->pro = new WPFH_TOC_Pro( $this->frontend );
		}
		// </wpfh-pro-only>
	}

	/**
	 * Record a successful value action for the Value-Moment review nudge.
	 *
	 * @return void
	 */
	public function record_value_action() {
		if ( $this->review_nudge && method_exists( $this->review_nudge, 'record_action' ) ) {
			$this->review_nudge->record_action();
		}
	}

	/**
	 * Get frontend instance.
	 *
	 * @return WPFH_TOC_Frontend|null
	 */
	public function get_frontend() {
		return $this->frontend;
	}

	/**
	 * Get Pro module instance if loaded.
	 *
	 * @return object|null
	 */
	public function get_pro() {
		return $this->pro;
	}

	/**
	 * Add Settings and calm Priority Support & Pro links on the Plugins list.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=forgehub-auto-toc' );
		$custom       = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'forgehub-auto-toc' ) . '</a>',
		);

		if ( ! wpfh_toc_is_pro() ) {
			$custom[] = '<a href="' . esc_url( wpfh_toc_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Priority Support & Pro', 'forgehub-auto-toc' ) . '</a>';
		}

		return array_merge( $custom, $links );
	}
}

WPFH_Auto_TOC::get_instance();
