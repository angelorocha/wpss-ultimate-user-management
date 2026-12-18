<?php
/**
 * Sanitizes and reads $_POST/$_GET request values used by the plugin's AJAX handlers.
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
 * Reads and sanitizes $_POST/$_GET request values.
 *
 * These helpers only read and sanitize input; they do NOT verify a nonce. Callers that change
 * state must authenticate the request first: AJAX handlers through
 * WPSSUserRolesCapsManager::wpss_ajax_check_referer(), and form saves through their own nonce.
 *
 * @since 1.0.0
 */
class RoleCraftRequest {

	/**
	 * Read and sanitize a $_POST value.
	 *
	 * @param string $post Name of the $_POST key to read.
	 * @param bool   $is_array Default is false, check if value is an array.
	 * @return string|null Sanitized value, or null when the key is not set.
	 * @since 1.0.0
	 */
	public static function post( string $post, bool $is_array = false ): string|null {
		$output = null;
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Read-only helper; callers verify the nonce before acting on the value (see class docblock).
		if ( isset( $_POST[ $post ] ) ) {
			if ( ! $is_array ) {
				$output = wp_strip_all_tags( wp_unslash( $_POST[ $post ] ) );
			} elseif ( is_array( $_POST[ $post ] ) ) {
				$output = array_map( 'sanitize_text_field', wp_unslash( $_POST[ $post ] ) );
				$output = wp_json_encode( $output );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return $output;
	}

	/**
	 * Read and sanitize a $_GET value.
	 *
	 * @param string $get Name of the $_GET key to read.
	 * @return string Sanitized value, or an empty string when the key is not set.
	 * @since 1.0.0
	 */
	public static function get( string $get ): string {
		$output = '';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only navigation/filter parameters; no state is changed from these values.
		if ( isset( $_GET[ $get ] ) ) {
			$output = wp_strip_all_tags( wp_unslash( $_GET[ $get ] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return $output;
	}
}
