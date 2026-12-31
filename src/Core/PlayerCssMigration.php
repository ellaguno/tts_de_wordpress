<?php
/**
 * One-time move of the player's old custom CSS to WordPress' Additional CSS
 *
 * @package WP_TTS
 */

namespace WP_TTS\Core;

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Versions before 2.5.1 stored free-form CSS for the enhanced player in the
 * plugin settings. That setting no longer exists; what the site had there is
 * handed over to WordPress (Appearance → Customize → Additional CSS), where the
 * site owner can keep editing it. The plugin does not store or print it.
 */
class PlayerCssMigration {

	/** CSS taken out of the settings and not yet moved. */
	const OPTION_PENDING = 'wp_tts_legacy_player_css';

	/** Set after the move, until an administrator has seen the notice. */
	const OPTION_NOTICE = 'wp_tts_player_css_moved';

	/** Pause between attempts if WordPress could not save the CSS. */
	const TRANSIENT_RETRY = 'wp_tts_player_css_retry';

	/**
	 * Register hooks
	 */
	public static function register(): void {
		// After WordPress registers its post types (init, priority 0) and
		// before any settings form is processed (admin_init).
		add_action( 'init', array( __CLASS__, 'migrate' ), 20 );
		add_action( 'admin_notices', array( __CLASS__, 'renderNotice' ) );
	}

	/**
	 * Set aside the CSS found in the old settings
	 *
	 * @param mixed $css Saved CSS.
	 */
	public static function keep( $css ): void {
		$css = is_string( $css ) ? trim( wp_strip_all_tags( $css ) ) : '';
		if ( '' !== $css ) {
			update_option( self::OPTION_PENDING, $css );
		}
	}

	/**
	 * Append the pending CSS to the active theme's Additional CSS
	 */
	public static function migrate(): void {
		$css = get_option( self::OPTION_PENDING, '' );
		if ( ! is_string( $css ) || '' === $css || get_transient( self::TRANSIENT_RETRY ) ) {
			return;
		}

		$current = (string) wp_get_custom_css();
		if ( false === strpos( $current, $css ) ) {
			// The CSS was saved by an administrator and has no tags. The KSES
			// filters of the current visitor would turn ">" into "&gt;".
			$kses = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
			if ( false !== $kses ) {
				kses_remove_filters();
			}
			$result = wp_update_custom_css_post( trim( $current . "\n\n/* TTS SesoLibre: player CSS */\n" . $css ) );
			if ( false !== $kses ) {
				kses_init_filters();
			}

			if ( is_wp_error( $result ) ) {
				// Keep the CSS and try again later.
				set_transient( self::TRANSIENT_RETRY, 1, HOUR_IN_SECONDS );
				return;
			}
		}

		delete_option( self::OPTION_PENDING );
		update_option( self::OPTION_NOTICE, 1 );
	}

	/**
	 * Tell the administrator, once, where the CSS is now
	 */
	public static function renderNotice(): void {
		if ( ! get_option( self::OPTION_NOTICE ) || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		delete_option( self::OPTION_NOTICE );
		echo '<div class="notice notice-info is-dismissible"><p>'
			. esc_html__( 'TTS SesoLibre: the custom CSS of your audio player is now in the Additional CSS of WordPress (Appearance → Customize → Additional CSS). The player looks the same, and you can edit the CSS there.', 'tts-sesolibre' )
			. '</p></div>';
	}
}
