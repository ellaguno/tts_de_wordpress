<?php

namespace WP_TTS\Core;

/**
 * Plugin Deactivator
 *
 * Handles plugin deactivation tasks including cleanup,
 * cron job removal, and temporary file cleanup.
 */
class Deactivator {

	/**
	 * Deactivate the plugin
	 */
	public static function deactivate(): void {
		// Clear scheduled cron jobs
		self::clearCronJobs();

		// Clean up temporary files
		self::cleanupTemporaryFiles();

		// Clear transients and cache
		self::clearCache();

		// Log deactivation
		self::logDeactivation();

		// Set deactivation flag
		update_option( 'wp_tts_plugin_deactivated', true );
		update_option( 'wp_tts_plugin_deactivation_time', current_time( 'mysql' ) );

		// Flush rewrite rules
		flush_rewrite_rules();

		\WP_TTS\Utils\Logger::debugLog( 'WP TTS Plugin deactivated successfully' );
	}

	/**
	 * Clear all scheduled cron jobs
	 */
	private static function clearCronJobs(): void {
		$cron_jobs = array(
			'wp_tts_cache_cleanup',
			'wp_tts_analytics_update',
			'wp_tts_quota_reset',
			'wp_tts_health_check',
			'wp_tts_generate_audio_background',
		);

		foreach ( $cron_jobs as $job ) {
			$timestamp = wp_next_scheduled( $job );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $job );
			}

			// Clear all instances of the job
			wp_clear_scheduled_hook( $job );
		}
	}

	/**
	 * Clean up temporary files
	 */
	private static function cleanupTemporaryFiles(): void {
		$upload_dir = wp_upload_dir();
		$temp_dir   = $upload_dir['basedir'] . '/tts-audio/temp';

		if ( is_dir( $temp_dir ) ) {
			self::deleteDirectoryContents( $temp_dir );
		}

		// Clean up any orphaned files older than 24 hours
		$cache_dir = $upload_dir['basedir'] . '/tts-audio/cache';
		if ( is_dir( $cache_dir ) ) {
			self::cleanupOldFiles( $cache_dir, 86400 ); // 24 hours
		}
	}

	/**
	 * Clear all plugin-related cache and transients
	 */
	private static function clearCache(): void {
		global $wpdb;

		// Clear plugin transients
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- transient cleanup on deactivation
		$wpdb->query(
			"DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '_transient_wp_tts_%' 
             OR option_name LIKE '_transient_timeout_wp_tts_%'"
		);

		// Clear object cache if available
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'wp_tts' );
		}

		// Clear any cached provider data
		delete_option( 'wp_tts_provider_cache' );
		delete_option( 'wp_tts_voice_cache' );
	}

	/**
	 * Delete contents of a directory
	 *
	 * @param string $dir Directory path
	 */
	private static function deleteDirectoryContents( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		$files = glob( $dir . '/*' );
		foreach ( $files as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			} elseif ( is_dir( $file ) ) {
				self::deleteDirectoryContents( $file );
				self::removeDirectory( $file );
			}
		}
	}

	/**
	 * Remove an (empty) directory via WP_Filesystem
	 *
	 * @param string $dir Directory path
	 */
	private static function removeDirectory( string $dir ): void {
		global $wp_filesystem;

		if ( ! $wp_filesystem ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		if ( $wp_filesystem ) {
			$wp_filesystem->rmdir( $dir );
		}
	}

	/**
	 * Clean up old files in a directory
	 *
	 * @param string $dir Directory path
	 * @param int    $max_age Maximum age in seconds
	 */
	private static function cleanupOldFiles( string $dir, int $max_age ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		$files       = glob( $dir . '/*' );
		$cutoff_time = time() - $max_age;

		foreach ( $files as $file ) {
			if ( is_file( $file ) && filemtime( $file ) < $cutoff_time ) {
				wp_delete_file( $file );
			}
		}
	}

	/**
	 * Log deactivation details
	 */
	private static function logDeactivation(): void {
		$log_data = array(
			'plugin_version'    => WP_TTS_PLUGIN_VERSION,
			'deactivation_time' => current_time( 'mysql' ),
			'user_id'           => get_current_user_id(),
			'site_url'          => get_site_url(),
			'reason'            => self::getDeactivationReason(),
		);

		// Store deactivation log
		update_option( 'wp_tts_deactivation_log', $log_data );

		// Log to file if debug is enabled
		if ( WP_DEBUG_LOG ) {
			\WP_TTS\Utils\Logger::debugLog( 'WP TTS Plugin Deactivation: ' . json_encode( $log_data ) );
		}
	}

	/**
	 * Get deactivation reason (if available)
	 *
	 * @return string Deactivation reason
	 */
	private static function getDeactivationReason(): string {
		// This could be enhanced to capture user feedback
		// For now, just return a generic reason
		return 'Plugin deactivated by user';
	}

}
