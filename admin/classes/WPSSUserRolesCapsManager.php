<?php
/**
 * Plugin bootstrap: registers the admin menu, assets, and the AJAX security nonce.
 *
 * @package wpss-ultimate-user-management
 */

namespace WpssUserManager\Admin;

/** Prevent direct access */
if ( ! defined( 'ABSPATH' ) ) {
	header( 'HTTP/1.0 403 Forbidden' );
	exit;
}

/**
 * Class WPSSUserRolesCapsManager
 *
 * @since 1.0.0
 */
class WPSSUserRolesCapsManager {

	/**
	 * Instance of this class.
	 *
	 * @var object|null
	 * @since 1.0.0
	 */
	protected static ?object $instance = null;

	/**
	 * Define plugin prefix
	 *
	 * @var string
	 * @since 1.0.0
	 */
	public static string $plugin_prefix = 'wpss-ultimate-user-management';

	/**
	 * Prefix plugin
	 *
	 * @since 1.0.0
	 * @var array
	 */
	private array $global_params = [];

	/**
	 * Secure nonce for ajax calls
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private static string $nonce = 'wpss-ajax-security-nonce';

	/**
	 * Define plugin assets version
	 *
	 * @since 1.0.0
	 * @var string
	 */
	private static string $plugin_file_version = '20261408';

	/**
	 * Initialize the plugin
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		/** Setup plugin admin menu page */
		add_action( 'admin_menu', [ $this, 'wpss_user_admin_menu' ] );
		/** Load plugin text domain */
		add_action( 'plugins_loaded', [ $this, 'wpss_load_plugin_text_domain' ] );
		/** Load plugin admin scripts */
		add_action( 'admin_enqueue_scripts', [ $this, 'wpss_scripts_styles' ] );
		/** Hide admin bar */
		add_action( 'after_setup_theme', [ $this, 'wpss_hide_admin_bar' ] );
		/** Load plugin deps */
		add_action( 'init', [ WPSSAdminPages::class, 'instance' ] );
		add_action( 'init', [ WPSSCaps::class, 'instance' ] );
		add_action( 'init', [ WPSSUsers::class, 'instance' ] );
		add_action( 'init', [ WPSSRoles::class, 'instance' ] );
		add_action( 'init', [ WPSSPluginSettings::class, 'instance' ] );
		add_action( 'init', [ WPSSWidgets::class, 'instance' ] );
		add_action( 'init', [ WPSSContentAccess::class, 'instance' ] );
		add_action( 'init', [ WPSSUserListPageColumns::class, 'instance' ] );
	}

	/**
	 * Get class instance
	 *
	 * @return object
	 * @since 1.0.0
	 */
	public static function instance(): object {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Validate ajax calls
	 *
	 * @since 1.0.0
	 */
	public static function wpss_ajax_check_referer(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			header( 'HTTP/1.0 403 Forbidden' );
			exit;
		}
		check_ajax_referer( self::$nonce, 'nonce' );
	}

	/**
	 * Get nonce
	 *
	 * @return string
	 * @since 1.2.0
	 */
	public static function nonce(): string {
		return self::$nonce;
	}

	/**
	 * Hide admin bar to specific roles
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function wpss_hide_admin_bar(): void {
		$roles_to_hide = WPSSPluginHelper::get_option( 'wpss_hide_admin_bar' );
		if ( ! empty( $roles_to_hide ) ) {
			$roles_to_hide = json_decode( $roles_to_hide, true );
			$roles_to_hide = is_array( $roles_to_hide ) ? $roles_to_hide : [];
			foreach ( $roles_to_hide as $hide ) {
				if ( current_user_can( $hide ) ) {
					show_admin_bar( false );
				}
			}
		}
	}

	/**
	 * Setup plugin admin page
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function wpss_user_admin_menu(): void {
		add_menu_page(
			__( 'User Management', 'wpss-ultimate-user-management' ),
			__( 'User Management', 'wpss-ultimate-user-management' ),
			'manage_options',
			self::$plugin_prefix . '-admin-menu',
			[ WPSSAdminFrontend::class, 'admin_main_content' ],
			'dashicons-privacy',
			5
		);
	}

	/**
	 * Load the plugin text domain for translation.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function wpss_load_plugin_text_domain(): void {
		load_plugin_textdomain( 'wpss-ultimate-user-management', false, 'wpss-ultimate-user-management/lang' );
	}

	/**
	 * Load admin styles and scripts
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function wpss_scripts_styles(): void {
		global $pagenow;
		if ( self::is_plugin_menu_page() || 'users.php' === $pagenow ) {
			if ( empty( $this->global_params ) && is_admin() ) {
				$this->global_params = [
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( self::$nonce ),
					'i18n'     => [
						'no_changes_made' => __( 'No changes made', 'wpss-ultimate-user-management' ),
						'select2'         => self::select2_messages(),
					],
				];
			}
			wp_enqueue_style( self::$plugin_prefix . '-css', WPSS_URCM_PLUGIN_URI . 'assets/css/main.min.css', [], self::$plugin_file_version );
			wp_enqueue_script( self::$plugin_prefix . '-js', WPSS_URCM_PLUGIN_URI . 'assets/js/js.min.js', [ 'jquery' ], self::$plugin_file_version, true );
			wp_localize_script( self::$plugin_prefix . '-js', 'wpss_user_management_object', $this->global_params );
		}
	}

	/**
	 * Translated messages for the bundled Select2 library.
	 *
	 * Placeholders (%d) are replaced by the script, since Select2 builds these messages in JavaScript.
	 *
	 * @return array<string, string>
	 * @since 1.3.1
	 */
	private static function select2_messages(): array {
		return [
			'errorLoading'        => __( 'The results could not be loaded.', 'wpss-ultimate-user-management' ),
			/* translators: %d: number of characters to delete (singular). */
			'inputTooLongOne'     => __( 'Please delete %d character', 'wpss-ultimate-user-management' ),
			/* translators: %d: number of characters to delete (plural). */
			'inputTooLongMany'    => __( 'Please delete %d characters', 'wpss-ultimate-user-management' ),
			/* translators: %d: number of characters still required. */
			'inputTooShort'       => __( 'Please enter %d or more characters', 'wpss-ultimate-user-management' ),
			'loadingMore'         => __( 'Loading more results…', 'wpss-ultimate-user-management' ),
			/* translators: %d: maximum number of items that can be selected (singular). */
			'maximumSelectedOne'  => __( 'You can only select %d item', 'wpss-ultimate-user-management' ),
			/* translators: %d: maximum number of items that can be selected (plural). */
			'maximumSelectedMany' => __( 'You can only select %d items', 'wpss-ultimate-user-management' ),
			'noResults'           => __( 'No results found', 'wpss-ultimate-user-management' ),
			'searching'           => __( 'Searching…', 'wpss-ultimate-user-management' ),
			'removeAllItems'      => __( 'Remove all items', 'wpss-ultimate-user-management' ),
			'removeItem'          => __( 'Remove item', 'wpss-ultimate-user-management' ),
			'search'              => __( 'Search', 'wpss-ultimate-user-management' ),
		];
	}

	/**
	 * Verify if is plugin menu page
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public static function is_plugin_menu_page(): bool {
		$nonce     = wp_create_nonce( self::nonce() );
		$wpss_menu = RoleCraftRequest::get( 'page', $nonce );
		if ( ! empty( $wpss_menu ) && $wpss_menu === self::$plugin_prefix . '-admin-menu' ) {
			return true;
		}
		return false;
	}

	/**
	 * Retrieve the current plugin version
	 *
	 * @return string|null
	 * @sincc 1.2.4
	 */
	public static function plugin_version(): ?string {
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( defined( 'WPSS_URCM_PLUGIN_FILE' ) ) {
			$plugin_data = get_plugin_data( WPSS_URCM_PLUGIN_FILE );
			return $plugin_data['Version'];
		}

		return null;
	}
}
