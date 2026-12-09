<?php

namespace WP_TTS\Core;

use WP_TTS\Admin\AdminInterface;
use WP_TTS\Services\TTSService;
use WP_TTS\Services\CacheService;
use WP_TTS\Services\RoundRobinManager;
use WP_TTS\Utils\SecurityManager;
use WP_TTS\Utils\Logger;

/**
 * Main Plugin Class
 *
 * This class serves as the main entry point for the WordPress TTS Plugin.
 * It handles initialization, dependency injection, and coordinates all plugin components.
 */
class Plugin {

	/**
	 * Plugin instance
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Service container
	 *
	 * @var ServiceContainer
	 */
	private $container;

	/**
	 * Configuration manager
	 *
	 * @var ConfigurationManager
	 */
	private $config;

	/**
	 * Plugin version
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Plugin constructor
	 */
	private function __construct() {
		$this->version = WP_TTS_PLUGIN_VERSION;
		$this->initializeContainer();
		$this->loadConfiguration();
	}

	/**
	 * Get plugin instance (Singleton pattern)
	 *
	 * @return Plugin
	 */
	public static function getInstance(): Plugin {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the service container
	 */
	private function initializeContainer(): void {
		$this->container = new ServiceContainer();
		$this->registerServices();
	}

	/**
	 * Load plugin configuration
	 */
	private function loadConfiguration(): void {
		$this->config = new ConfigurationManager();
		$this->container->set( 'config', $this->config );
	}

	/**
	 * Register all services in the container
	 */
	private function registerServices(): void {
		// Core services
		$this->container->set(
			'logger',
			function() {
				return new Logger();
			}
		);

		$this->container->set(
			'security',
			function() {
				return new SecurityManager();
			}
		);

		$this->container->set(
			'cache',
			function() {
				return new CacheService();
			}
		);

		$this->container->set(
			'round_robin',
			function() {
				return new RoundRobinManager( $this->container->get( 'config' ) );
			}
		);

		$this->container->set(
			'tts_service',
			function() {
				return new TTSService(
					$this->container->get( 'round_robin' ),
					$this->container->get( 'cache' ),
					$this->container->get( 'logger' )
				);
			}
		);

		// Admin interface
		$this->container->set(
			'admin',
			function() {
				return new AdminInterface(
					$this->container->get( 'config' ),
					$this->container->get( 'tts_service' ),
					$this->container->get( 'security' )
				);
			}
		);
	}

	/**
	 * Run the plugin
	 */
	public function run(): void {
		// Load text domain for internationalization
		add_action( 'init', array( $this, 'loadTextDomain' ) );

		// Initialize admin interface
		if ( is_admin() ) {
			$this->container->get( 'admin' )->init();
		}

		// Initialize frontend functionality
		add_action( 'init', array( $this, 'initFrontend' ) );

		// Register WordPress hooks
		$this->registerHooks();

		// Schedule cron jobs
		$this->scheduleCronJobs();
	}

	/**
	 * Load plugin text domain for internationalization
	 *
	 * Only a generic Spanish translation (es_ES) ships with the plugin; any
	 * other Spanish locale (es_MX, es_AR, es_CO…) falls back to it when there
	 * is no locale-specific file.
	 */
	public function loadTextDomain(): void {
		load_plugin_textdomain(
			'tts-sesolibre',
			false,
			dirname( WP_TTS_PLUGIN_BASENAME ) . '/languages'
		);

		$locale = determine_locale();
		if ( ! is_textdomain_loaded( 'tts-sesolibre' ) && 0 === strpos( $locale, 'es_' ) && 'es_ES' !== $locale ) {
			load_textdomain( 'tts-sesolibre', WP_TTS_PLUGIN_DIR . 'languages/tts-sesolibre-es_ES.mo' );
		}
	}

	/**
	 * Translated strings for the front-end player scripts.
	 *
	 * @return array
	 */
	private function getPlayerScriptStrings(): array {
		return [
			'play'              => __( 'Play', 'tts-sesolibre' ),
			'pause'             => __( 'Pause', 'tts-sesolibre' ),
			'noMainAudio'       => __( 'No main audio available', 'tts-sesolibre' ),
			'playError'         => __( 'Could not play the audio', 'tts-sesolibre' ),
			'playMainError'     => __( 'Could not play the main audio', 'tts-sesolibre' ),
			'loadAborted'       => __( 'Audio loading cancelled', 'tts-sesolibre' ),
			'networkError'      => __( 'Network error while loading the audio', 'tts-sesolibre' ),
			'decodeError'       => __( 'The audio could not be decoded', 'tts-sesolibre' ),
			'unsupportedFormat' => __( 'Unsupported audio format', 'tts-sesolibre' ),
			'unknownLoadError'  => __( 'Unknown error while loading the audio', 'tts-sesolibre' ),
			'metadataError'     => __( 'Could not load the audio metadata', 'tts-sesolibre' ),
			'loadErrorDownload' => __( 'Error loading audio. Please try downloading the file.', 'tts-sesolibre' ),
			'phaseIntro'        => __( 'Intro', 'tts-sesolibre' ),
			'phaseMain'         => __( 'Main audio', 'tts-sesolibre' ),
			'phaseOutro'        => __( 'Outro', 'tts-sesolibre' ),
		];
	}

	/**
	 * Data and translated strings for assets/js/tts-text-editor.js.
	 *
	 * @return array
	 */
	private function getTextEditorScriptData(): array {
		$config = get_option( 'wp_tts_config', [] );

		return [
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'nonce'           => wp_create_nonce( 'wp_tts_admin' ),
			'locale'          => determine_locale(),
			'minLength'       => \WP_TTS\Utils\TextProcessor::MIN_TTS_LENGTH,
			'maxLength'       => \WP_TTS\Utils\TextProcessor::MAX_TTS_LENGTH,
			'defaultProvider' => $config['defaults']['default_provider'] ?? ( $config['default_provider'] ?? 'openai' ),
			// Approximate USD per character (mirrors each provider's getCostPerCharacter()).
			'costPerChar'     => [
				'openai'       => 0.000015,
				'elevenlabs'   => 0.00003,
				'cartesia'     => 0.00004,
				'google'       => 0.000004,
				'azure_tts'    => 0.000004,
				'amazon_polly' => 0.000004,
			],
			'i18n'            => [
				'title'                 => __( 'Edit Text for TTS Generation', 'tts-sesolibre' ),
				'close'                 => __( 'Close', 'tts-sesolibre' ),
				'post'                  => __( 'Post:', 'tts-sesolibre' ),
				'sourceOriginal'        => __( 'Text extracted from the post content.', 'tts-sesolibre' ),
				'sourceEdited'          => __( 'Edited text (used instead of the post content).', 'tts-sesolibre' ),
				/* translators: %s: date and time the text was last saved */
				'sourceEditedAt'        => __( 'Edited text saved on %s (used instead of the post content).', 'tts-sesolibre' ),
				'language'              => __( 'Text language:', 'tts-sesolibre' ),
				'spanish'               => __( 'Spanish', 'tts-sesolibre' ),
				'english'               => __( 'English', 'tts-sesolibre' ),
				'cleanText'             => __( 'Clean text for speech', 'tts-sesolibre' ),
				'cleanHelp'             => __( 'Removes links and formatting marks, expands abbreviations and symbols for the selected language (Dr., etc., %, &…) and ends headings and list items with a period so they are read with a pause. Paragraph breaks are kept.', 'tts-sesolibre' ),
				/* translators: %d: number of changes made */
				'cleanApplied'          => __( 'Text cleaned: %d changes.', 'tts-sesolibre' ),
				'cleanNoChanges'        => __( 'Nothing to clean: the text is already ready for speech.', 'tts-sesolibre' ),
				'cleanUndone'           => __( 'Cleaning undone.', 'tts-sesolibre' ),
				'undo'                  => __( 'Undo', 'tts-sesolibre' ),
				'resetOriginal'         => __( 'Reset to original', 'tts-sesolibre' ),
				'confirmReset'          => __( 'Replace the current text with the text extracted from the post? Unsaved changes will be lost.', 'tts-sesolibre' ),
				'resetDone'             => __( 'Original text restored. Save to keep it.', 'tts-sesolibre' ),
				'alreadyOriginal'       => __( 'The text is already the original post content.', 'tts-sesolibre' ),
				'usePostContent'        => __( 'Use post content instead', 'tts-sesolibre' ),
				'confirmUsePostContent' => __( 'Delete the edited text and generate the audio from the post content again?', 'tts-sesolibre' ),
				'textLabel'             => __( 'Text to convert to speech', 'tts-sesolibre' ),
				'characters'            => __( 'characters', 'tts-sesolibre' ),
				'words'                 => __( 'words', 'tts-sesolibre' ),
				'minutes'               => __( 'min of audio', 'tts-sesolibre' ),
				'approxCost'            => __( 'approx. cost', 'tts-sesolibre' ),
				'unsaved'               => __( 'Unsaved changes', 'tts-sesolibre' ),
				'textEmpty'             => __( 'The text is empty.', 'tts-sesolibre' ),
				/* translators: %d: minimum number of characters */
				'textTooShort'          => sprintf( __( 'The text is too short (minimum %d characters).', 'tts-sesolibre' ), \WP_TTS\Utils\TextProcessor::MIN_TTS_LENGTH ),
				/* translators: %s: maximum number of characters, already formatted */
				'textTooLong'           => sprintf( __( 'The text is too long (maximum %s characters).', 'tts-sesolibre' ), number_format_i18n( \WP_TTS\Utils\TextProcessor::MAX_TTS_LENGTH ) ),
				'textReady'             => __( 'The text is ready for TTS.', 'tts-sesolibre' ),
				'saveAndGenerate'       => __( 'Save & Generate Audio', 'tts-sesolibre' ),
				'saveOnly'              => __( 'Save Only', 'tts-sesolibre' ),
				'cancel'                => __( 'Cancel', 'tts-sesolibre' ),
				'saving'                => __( 'Saving…', 'tts-sesolibre' ),
				'generating'            => __( 'Generating…', 'tts-sesolibre' ),
				'generatingLong'        => __( 'Saving the text and generating the audio. Long texts can take a minute or more; do not close this window.', 'tts-sesolibre' ),
				'generated'             => __( 'Audio generated. Reloading the page…', 'tts-sesolibre' ),
				'confirmDiscardChanges' => __( 'You have unsaved changes. Close the editor and discard them?', 'tts-sesolibre' ),
				'savePostFirst'         => __( 'Please save the post first.', 'tts-sesolibre' ),
				'connectionError'       => __( 'Could not connect to the server.', 'tts-sesolibre' ),
				'unknownError'          => __( 'Unexpected error.', 'tts-sesolibre' ),
			],
		];
	}

	/**
	 * Initialize frontend functionality
	 */
	public function initFrontend(): void {
		// Register shortcodes
		add_shortcode( 'wp_tts_player', array( $this, 'renderAudioPlayerShortcode' ) );

		// Enqueue frontend scripts and styles
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueueFrontendAssets' ) );

		// Add audio player to content if enabled
		add_filter( 'the_content', array( $this, 'maybeAddAudioPlayer' ) );
	}

	/**
	 * Register WordPress hooks
	 */
	private function registerHooks(): void {
		// Post meta box
		add_action( 'add_meta_boxes', array( $this, 'addTTSMetaBox' ) );
		add_action( 'save_post', array( $this, 'saveTTSSettings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueueMetaboxAssets' ) );

		// AJAX handlers
		add_action( 'wp_ajax_tts_generate_audio', array( $this, 'handleGenerateAudio' ) );
		add_action( 'wp_ajax_tts_validate_provider', array( $this, 'handleValidateProvider' ) );
		add_action( 'wp_ajax_tts_delete_audio', array( $this, 'handleDeleteAudio' ) );
		
		// Register meta-box specific AJAX handler with different action name to avoid conflicts
		add_action( 'wp_ajax_tts_get_voices_metabox', array( $this, 'handleGetVoicesForMetaBox' ) );
		
		// Auto-save handlers for meta box
		add_action( 'wp_ajax_tts_auto_save_enabled', array( $this, 'handleAutoSaveEnabled' ) );
		add_action( 'wp_ajax_tts_auto_save_provider', array( $this, 'handleAutoSaveProvider' ) );
		add_action( 'wp_ajax_tts_auto_save_voice', array( $this, 'handleAutoSaveVoice' ) );
		add_action( 'wp_ajax_tts_load_default_assets', array( $this, 'handleLoadDefaultAssets' ) );

		// Background (cron) audio (re)generation scheduled by scheduleAudioGeneration()
		add_action( 'wp_tts_generate_audio_background', array( $this, 'handleBackgroundAudioGeneration' ) );

		// Auto-generation for posts published in configured categories
		add_action( 'transition_post_status', array( $this, 'handlePostStatusTransition' ), 10, 3 );
		add_action( 'wp_tts_auto_generate_audio', array( $this, 'handleAutoGenerateAudio' ) );

		// Custom hooks for extensibility
		do_action( 'wp_tts_plugin_loaded', $this );
	}

	/**
	 * Schedule cron jobs
	 */
	private function scheduleCronJobs(): void {
		// Cache cleanup
		if ( ! wp_next_scheduled( 'wp_tts_cache_cleanup' ) ) {
			wp_schedule_event( time(), 'hourly', 'wp_tts_cache_cleanup' );
		}

		// Usage analytics
		if ( ! wp_next_scheduled( 'wp_tts_analytics_update' ) ) {
			wp_schedule_event( time(), 'daily', 'wp_tts_analytics_update' );
		}

		// Register cron handlers
		add_action( 'wp_tts_cache_cleanup', array( $this->container->get( 'cache' ), 'cleanExpiredCache' ) );
	}

	/**
	 * Add TTS meta box to posts and pages
	 */
	public function addTTSMetaBox(): void {
		$post_types = apply_filters( 'wp_tts_supported_post_types', array( 'post', 'page' ) );

		foreach ( $post_types as $post_type ) {
			add_meta_box(
				'wp-tts-settings',
				__( 'Text to Speech', 'tts-sesolibre' ),
				array( $this, 'renderTTSMetaBox' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render TTS meta box
	 *
	 * @param \WP_Post $post
	 */
	public function renderTTSMetaBox( $post ): void {
		// Security nonce
		wp_nonce_field( 'wp_tts_meta_box', 'wp_tts_meta_nonce' );

		// Get current settings with fallback
		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
			// Use unified system
			$tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData( $post->ID );
			
			$enabled     = (bool) $tts_data['enabled']; // Ensure boolean
			$provider    = $tts_data['voice']['provider'];
			$voice_id    = $tts_data['voice']['voice_id'];
			$custom_text = $tts_data['content']['custom_text'];
			$audio_url   = $tts_data['audio']['url'];
			$status      = $tts_data['audio']['status'];
			
			\WP_TTS\Utils\Logger::debugLog("[Plugin] renderTTSMetaBox for post {$post->ID}: enabled=" . ($enabled ? 'true' : 'false'));
		} else {
			// Fallback to old system
			$enabled     = (bool) get_post_meta( $post->ID, '_tts_enabled', true );
			$provider    = get_post_meta( $post->ID, '_tts_voice_provider', true );
			$voice_id    = get_post_meta( $post->ID, '_tts_voice_id', true );
			$custom_text = get_post_meta( $post->ID, '_tts_custom_text', true );
			$audio_url   = get_post_meta( $post->ID, '_tts_audio_url', true );
			$status      = get_post_meta( $post->ID, '_tts_generation_status', true );
		}

		// Apply defaults if no specific provider/voice is set
		$config = new ConfigurationManager();
		$defaults = $config->getDefaults();
		
		// If no provider is set, use default provider
		if ( empty( $provider ) && ! empty( $defaults['default_provider'] ) ) {
			$provider = $defaults['default_provider'];
			\WP_TTS\Utils\Logger::debugLog("[Plugin] Using default provider: {$provider}");
		}
		
		// If no voice is set and we have a provider, use the provider's default voice
		if ( empty( $voice_id ) && ! empty( $provider ) ) {
			$provider_config = $config->getProviderConfig( $provider );
			if ( ! empty( $provider_config['default_voice'] ) ) {
				$voice_id = $provider_config['default_voice'];
				\WP_TTS\Utils\Logger::debugLog("[Plugin] Using default voice for {$provider}: {$voice_id}");
			}
		}

		// Include meta box template
		include WP_TTS_PLUGIN_DIR . 'templates/admin/meta-box.php';
	}

	/**
	 * Save TTS settings
	 *
	 * @param int $post_id
	 */
	public function saveTTSSettings( $post_id ): void {
		// Verify nonce
		if ( ! isset( $_POST['wp_tts_meta_nonce'] ) ||
			! wp_verify_nonce( $_POST['wp_tts_meta_nonce'], 'wp_tts_meta_box' ) ) {
			return;
		}

		// Check permissions
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Skip autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		$security = $this->container->get( 'security' );

		// Save TTS settings with fallback
		$enabled = isset( $_POST['tts_enabled'] ) ? true : false;
		
		// Debug: Log what we're receiving from the form
		\WP_TTS\Utils\Logger::debugLog("[Plugin] Saving TTS settings for post $post_id");
		\WP_TTS\Utils\Logger::debugLog("[Plugin] tts_enabled: " . ($enabled ? 'true' : 'false'));
		\WP_TTS\Utils\Logger::debugLog("[Plugin] tts_voice_provider: " . ($_POST['tts_voice_provider'] ?? 'NOT SET'));
		\WP_TTS\Utils\Logger::debugLog("[Plugin] tts_voice_id: " . ($_POST['tts_voice_id'] ?? 'NOT SET'));
		\WP_TTS\Utils\Logger::debugLog("[Plugin] POST data: " . wp_json_encode( $_POST ));
		
		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
			// Use unified system
			\WP_TTS\Utils\Logger::debugLog("[Plugin] Setting TTS enabled to: " . ($enabled ? 'true' : 'false'));
			$enabled_result = \WP_TTS\Utils\TTSMetaManager::setTTSEnabled( $post_id, $enabled );
			\WP_TTS\Utils\Logger::debugLog("[Plugin] setTTSEnabled result: " . ($enabled_result ? 'SUCCESS' : 'FAILED'));

			if ( isset( $_POST['tts_voice_provider'] ) ) {
				$provider = $security->sanitizeInput( $_POST['tts_voice_provider'] );
				$voice_id = '';
				if ( isset( $_POST['tts_voice_id'] ) ) {
					$voice_id = $security->sanitizeInput( $_POST['tts_voice_id'] );
				}
				\WP_TTS\Utils\Logger::debugLog("[Plugin] Saving voice config - provider: '$provider', voice_id: '$voice_id'");
				$voice_result = \WP_TTS\Utils\TTSMetaManager::setVoiceConfig( $post_id, $provider, $voice_id );
				\WP_TTS\Utils\Logger::debugLog("[Plugin] setVoiceConfig result: " . ($voice_result ? 'SUCCESS' : 'FAILED'));
				
				// Immediately verify what was saved
				$verify_config = \WP_TTS\Utils\TTSMetaManager::getVoiceConfig( $post_id );
				\WP_TTS\Utils\Logger::debugLog("[Plugin] Verification - saved voice config: " . wp_json_encode( $verify_config ));
			} else {
				\WP_TTS\Utils\Logger::debugLog("[Plugin] tts_voice_provider not set in POST data");
			}

			if ( isset( $_POST['tts_custom_text'] ) ) {
				$custom_text = $security->sanitizeTextForTTS( $_POST['tts_custom_text'] );
				$use_custom = !empty( $custom_text );
				\WP_TTS\Utils\TTSMetaManager::setCustomText( $post_id, $custom_text, $use_custom );
			}

			// Process custom audio field
			if ( isset( $_POST['tts_custom_audio'] ) ) {
				$custom_audio_id = intval( $_POST['tts_custom_audio'] );
				$current_data = \WP_TTS\Utils\TTSMetaManager::getTTSData( $post_id );
				$current_data['audio_assets']['custom_audio'] = $custom_audio_id;
				\WP_TTS\Utils\TTSMetaManager::saveTTSData( $post_id, $current_data );
			}
		} else {
			// Fallback to old system
			update_post_meta( $post_id, '_tts_enabled', $enabled );

			if ( isset( $_POST['tts_voice_provider'] ) ) {
				$provider = $security->sanitizeInput( $_POST['tts_voice_provider'] );
				update_post_meta( $post_id, '_tts_voice_provider', $provider );
				
				if ( isset( $_POST['tts_voice_id'] ) ) {
					$voice_id = $security->sanitizeInput( $_POST['tts_voice_id'] );
					update_post_meta( $post_id, '_tts_voice_id', $voice_id );
				}
			}

			if ( isset( $_POST['tts_custom_text'] ) ) {
				$custom_text = $security->sanitizeTextForTTS( $_POST['tts_custom_text'] );
				update_post_meta( $post_id, '_tts_custom_text', $custom_text );
			}

			// Process custom audio field (fallback)
			if ( isset( $_POST['tts_custom_audio'] ) ) {
				$custom_audio_id = intval( $_POST['tts_custom_audio'] );
				update_post_meta( $post_id, '_tts_custom_audio', $custom_audio_id );
			}
		}

		// Trigger audio generation if enabled and settings changed
		if ( $enabled && $this->shouldRegenerateAudio( $post_id ) ) {
			$this->scheduleAudioGeneration( $post_id );
		}

		do_action( 'wp_tts_settings_saved', $post_id, $_POST );
	}

	/**
	 * Handle AJAX audio generation request
	 */
	public function handleGenerateAudio(): void {
		// Verify nonce and permissions
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_generate_audio' ) ||
			! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [
				'message' => __( 'Falló la verificación de seguridad', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$post_id = intval( $_POST['post_id'] );

		if ( ! $post_id ) {
			wp_send_json_error( [
				'message' => __( 'ID de entrada inválido', 'tts-sesolibre' )
			] );
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [
				'message' => __( 'No tienes permiso para editar esta entrada', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$this->container->get( 'logger' )->info( 'Starting audio generation from AJAX', [
			'post_id' => $post_id
		] );

		try {
			$tts_service = $this->container->get( 'tts_service' );
			$result      = $tts_service->generateAudioForPost( $post_id );

			if ( $result && isset( $result->url ) && ! empty( $result->url ) ) {
				$this->container->get( 'logger' )->info( 'Audio generation successful via AJAX', [
					'post_id' => $post_id,
					'audio_url' => $result->url
				] );

				wp_send_json_success( [
					'audio_url' => $result->url,
					'duration'  => $result->duration ?? 0,
					'provider'  => $result->provider ?? '',
					'message'   => __( 'Audio generado exitosamente', 'tts-sesolibre' ),
				] );
			} else {
				$this->container->get( 'logger' )->error( 'Audio generation returned invalid result', [
					'post_id' => $post_id,
					'result' => $result
				] );

				wp_send_json_error( [
					'message' => __( 'Falló la generación de audio: Resultado inválido devuelto', 'tts-sesolibre' ),
				] );
			}
		} catch ( \Exception $e ) {
			$this->container->get( 'logger' )->error( 'Audio generation failed with exception', [
				'post_id' => $post_id,
				'error'   => $e->getMessage(),
				'trace'   => $e->getTraceAsString()
			] );

			wp_send_json_error( [
				'message' => __( 'Falló la generación de audio', 'tts-sesolibre' ),
				'error'   => $e->getMessage(),
			] );
		}
	}



	/**
	 * Handle AJAX provider validation request
	 */
	public function handleValidateProvider(): void {
		// Verify nonce and permissions. The JS (admin.js) sends wpTtsAdmin.nonce,
		// which is created for the 'wp_tts_admin' action.
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_admin' ) ||
			! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Falló la verificación de seguridad', 'tts-sesolibre' ) );
		}

		$provider = sanitize_key( wp_unslash( $_POST['provider'] ?? '' ) );
		if ( ! in_array( $provider, array( 'google', 'openai', 'elevenlabs', 'cartesia', 'azure_tts', 'amazon_polly' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Proveedor desconocido.', 'tts-sesolibre' ) ), 400 );
		}

		try {
			// Real connection test with the saved credentials (no synthesis).
			$tts_service = $this->container->get( 'tts_service' );
			$result      = $tts_service->testProvider( $provider );

			wp_send_json_success(
				array(
					'valid'      => $result['success'],
					'message'    => $result['message'],
					'latency_ms' => $result['latency_ms'],
				)
			);
		} catch ( \Exception $e ) {
			wp_send_json_error(
				array(
					'message' => __( 'Falló la validación del proveedor', 'tts-sesolibre' ),
					'error'   => $e->getMessage(),
				)
			);
		}
	}

	/**
	 * Handle get voices AJAX request for meta box
	 */
	public function handleGetVoicesForMetaBox(): void {
		// Verify nonce and permissions
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_admin' ) ||
			! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [
				'message' => __( 'Falló la verificación de seguridad', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$provider = sanitize_text_field( wp_unslash( $_POST['provider'] ?? ''  ));

		try {
			$tts_service = $this->container->get( 'tts_service' );
			$voices = $tts_service->getAvailableVoices( $provider );

			wp_send_json_success( [
				'provider' => $provider,
				'voices' => $voices,
				'count' => count($voices)
			] );

		} catch ( \Exception $e ) {
			$this->container->get( 'logger' )->error( 'Failed to get voices for meta box', [
				'provider' => $provider,
				'error' => $e->getMessage()
			] );

			wp_send_json_error( [
				'message' => 'Failed to load voices: ' . $e->getMessage(),
				'provider' => $provider
			] );
		}
	}

	/**
	 * Handle AJAX delete audio request
	 */
	public function handleDeleteAudio(): void {
		// Verify nonce and permissions
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_delete_audio' ) ||
			! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Falló la verificación de seguridad', 'tts-sesolibre' ) );
		}

		$post_id = intval( $_POST['post_id'] );

		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'No tienes permiso para editar esta entrada', 'tts-sesolibre' ) );
		}

		try {
			// Get audio URL and file path with fallback
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				$audio_url = \WP_TTS\Utils\TTSMetaManager::getAudioUrl( $post_id );
			} else {
				$audio_url = get_post_meta( $post_id, '_tts_audio_url', true );
			}
			
			if ( $audio_url ) {
				// Parse file path from URL
				$upload_dir = wp_upload_dir();
				$file_path = str_replace( $upload_dir['baseurl'], $upload_dir['basedir'], $audio_url );

				// Delete physical file only if it resolves inside the uploads
				// directory: the URL comes from stored meta, and a manipulated
				// value must not be able to delete arbitrary server files.
				$real_file = realpath( $file_path );
				$real_base = realpath( $upload_dir['basedir'] );
				if ( $real_file && $real_base && strpos( $real_file, $real_base . DIRECTORY_SEPARATOR ) === 0 ) {
					wp_delete_file( $real_file );
					$this->container->get( 'logger' )->info( 'Audio file deleted', [
						'post_id' => $post_id,
						'file_path' => $real_file
					] );
				}
			}

			// Reset audio data with fallback
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				\WP_TTS\Utils\TTSMetaManager::updateTTSSection( $post_id, 'audio', [
					'url' => '',
					'generated_at' => null,
					'status' => 'pending',
					'duration' => 0,
					'file_size' => 0
				] );
			} else {
				// Fallback to old system
				delete_post_meta( $post_id, '_tts_audio_url' );
				delete_post_meta( $post_id, '_tts_generated_at' );
				update_post_meta( $post_id, '_tts_generation_status', 'pending' );
			}

			// Invalidate cached audio so a subsequent "Generate" with the same text
			// does not serve the URL of the file we just deleted (which would 404).
			try {
				$cache = $this->container->get( 'cache' );
				if ( $cache && method_exists( $cache, 'clearAllCache' ) ) {
					$cache->clearAllCache();
				}
			} catch ( \Throwable $e ) {
				// Non-fatal: cache invalidation is best-effort.
			}

			$this->container->get( 'logger' )->info( 'Audio deleted for post', [
				'post_id' => $post_id
			] );

			wp_send_json_success(
				array(
					'message' => __( 'Audio eliminado exitosamente', 'tts-sesolibre' ),
				)
			);
		} catch ( \Exception $e ) {
			$this->container->get( 'logger' )->error(
				'Audio deletion failed',
				array(
					'post_id' => $post_id,
					'error'   => $e->getMessage(),
				)
			);

			wp_send_json_error(
				array(
					'message' => __( 'Falló la eliminación del audio', 'tts-sesolibre' ),
					'error'   => $e->getMessage(),
				)
			);
		}
	}

	/**
	 * Enqueue frontend assets
	 */
	public function enqueueFrontendAssets(): void {
		wp_enqueue_style(
			'wp-tts-frontend',
			WP_TTS_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			$this->version
		);

		// Enqueue player styles only when needed
		if ( is_single() || is_page() ) {
			$post_id = get_the_ID();
			
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				$enabled = \WP_TTS\Utils\TTSMetaManager::isTTSEnabled( $post_id );
				$audio_url = \WP_TTS\Utils\TTSMetaManager::getAudioUrl( $post_id );
			} else {
				$enabled = get_post_meta( $post_id, '_tts_enabled', true );
				$audio_url = get_post_meta( $post_id, '_tts_audio_url', true );
			}
			
			if ( $enabled && $audio_url ) {
				// Get current player style
				$player_style = $this->config->get('player.style', 'classic');
				$this->enqueuePlayerStyleAssets( $player_style );
			}
		}

		wp_enqueue_script(
			'wp-tts-frontend',
			WP_TTS_PLUGIN_URL . 'assets/js/audio-player.js',
			array( 'jquery' ),
			$this->version,
			true
		);
		wp_localize_script( 'wp-tts-frontend', 'wpTtsPlayerI18n', $this->getPlayerScriptStrings() );
	}

	/**
	 * Enqueue the CSS/JS a given player style needs
	 *
	 * Called from enqueueFrontendAssets() (global style) AND from the
	 * shortcode renderer: a per-shortcode style override must load its own
	 * assets or the player markup renders dead (ReferenceError in the
	 * template's inline init script).
	 *
	 * @param string $style Player style.
	 */
	private function enqueuePlayerStyleAssets( string $style ): void {
		// Common player styles
		wp_enqueue_style(
			'wp-tts-player',
			WP_TTS_PLUGIN_URL . 'assets/css/frontend-player.css',
			array(),
			$this->version
		);

		// Shared engine all custom player variants extend (classic uses the
		// native <audio> enhancement in audio-player.js instead).
		wp_register_script(
			'wp-tts-player-core',
			WP_TTS_PLUGIN_URL . 'assets/js/tts-player-core.js',
			array(),
			$this->version,
			true
		);
		wp_localize_script( 'wp-tts-player-core', 'wpTtsPlayerI18n', $this->getPlayerScriptStrings() );

		switch ( $style ) {
			case 'sesolibre':
				wp_enqueue_style(
					'wp-tts-sesolibre-player',
					WP_TTS_PLUGIN_URL . 'assets/css/tts-player.css',
					array(),
					$this->version
				);
				wp_enqueue_script(
					'wp-tts-sesolibre-player',
					WP_TTS_PLUGIN_URL . 'assets/js/tts-player.js',
					array( 'wp-tts-player-core' ),
					$this->version,
					true
				);
				break;

			case 'minimal':
				wp_enqueue_style(
					'wp-tts-minimal-player',
					WP_TTS_PLUGIN_URL . 'assets/css/minimal-player.css',
					array(),
					$this->version
				);
				wp_enqueue_script(
					'wp-tts-minimal-player',
					WP_TTS_PLUGIN_URL . 'assets/js/minimal-player.js',
					array( 'wp-tts-player-core' ),
					$this->version,
					true
				);
				break;

			case 'enhanced_sesolibre':
				wp_enqueue_style(
					'wp-tts-enhanced-sesolibre-player',
					WP_TTS_PLUGIN_URL . 'assets/css/enhanced-sesolibre-player.css',
					array(),
					$this->version
				);
				wp_enqueue_script(
					'wp-tts-enhanced-sesolibre-player',
					WP_TTS_PLUGIN_URL . 'assets/js/enhanced-sesolibre-player.js',
					array( 'wp-tts-player-core' ),
					$this->version, // plugin version, NOT time(): time() defeated browser caching on every page view
					true
				);
				break;

			case 'classic':
			default:
				// Classic player uses the common styles already loaded
				break;
		}
	}

	/**
	 * Enqueue metabox assets
	 */
	public function enqueueMetaboxAssets( $hook ): void {
		// Only load on post edit screens
		if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ] ) ) {
			return;
		}
		
		// Check if this post type supports TTS
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, [ 'post', 'page' ] ) ) {
			return;
		}
		
		// Enqueue WordPress media library
		wp_enqueue_media();
		
		// Enqueue admin styles
		wp_enqueue_style(
			'wp-tts-admin',
			WP_TTS_PLUGIN_URL . 'assets/css/admin.css',
			[],
			$this->version
		);
		
		// Enqueue admin scripts
		wp_enqueue_script(
			'wp-tts-admin',
			WP_TTS_PLUGIN_URL . 'assets/js/admin.js',
			[ 'jquery', 'media-upload', 'media-views' ],
			$this->version,
			true
		);
		
		// Enqueue TTS Player assets for preview
		wp_enqueue_style(
			'wp-tts-player',
			WP_TTS_PLUGIN_URL . 'assets/css/tts-player.css',
			[],
			$this->version
		);
		
		wp_register_script(
			'wp-tts-player-core',
			WP_TTS_PLUGIN_URL . 'assets/js/tts-player-core.js',
			[],
			$this->version,
			true
		);
		wp_localize_script( 'wp-tts-player-core', 'wpTtsPlayerI18n', $this->getPlayerScriptStrings() );

		wp_enqueue_script(
			'wp-tts-player-admin',
			WP_TTS_PLUGIN_URL . 'assets/js/tts-player.js',
			[ 'wp-tts-player-core' ],
			$this->version,
			true
		);
		
		// "Edit Text for TTS Generation" modal.
		wp_enqueue_style(
			'wp-tts-text-editor',
			WP_TTS_PLUGIN_URL . 'assets/css/tts-text-editor.css',
			[],
			$this->version
		);
		wp_enqueue_script(
			'wp-tts-text-editor',
			WP_TTS_PLUGIN_URL . 'assets/js/tts-text-editor.js',
			[ 'jquery' ],
			$this->version,
			true
		);
		wp_localize_script( 'wp-tts-text-editor', 'wpTtsTextEditor', $this->getTextEditorScriptData() );

		// Localize script for AJAX calls
		wp_localize_script( 'wp-tts-admin', 'wpTtsMetabox', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'wp_tts_auto_save' ),
			'adminNonce' => wp_create_nonce( 'wp_tts_admin' ),
			'generateNonce' => wp_create_nonce( 'wp_tts_generate_audio' ),
			'deleteNonce' => wp_create_nonce( 'wp_tts_delete_audio' ),
			'mediaTitle' => __( 'Seleccionar Archivo de Audio', 'tts-sesolibre' ),
			'mediaButton' => __( 'Usar este audio', 'tts-sesolibre' ),
		] );
		
	}

	/**
	 * Render audio player shortcode
	 *
	 * @param array $atts
	 * @return string
	 */
	public function renderAudioPlayerShortcode( $atts ): string {
		// Get configured player style
		$config = new \WP_TTS\Core\ConfigurationManager();
		$default_style = $config->get('player.style', 'classic');
		
		$atts = shortcode_atts(
			array(
				'post_id' => get_the_ID(),
				'style'   => $default_style, // Use configured player style
			),
			$atts
		);

		$post_id = intval( $atts['post_id'] );
		$style   = $atts['style'];

		// Get main audio URL
		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
			$main_audio_url = \WP_TTS\Utils\TTSMetaManager::getAudioUrl( $post_id );
			$tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData( $post_id );
		} else {
			$main_audio_url = get_post_meta( $post_id, '_tts_audio_url', true );
			$tts_data = [];
		}

		if ( ! $main_audio_url ) {
			// Anonymous visitors see nothing, but editors get a hint instead of
			// silently-empty output that looks like a broken shortcode.
			if ( $post_id && current_user_can( 'edit_post', $post_id ) ) {
				return '<div class="wp-tts-editor-notice" style="padding:8px 12px;border-left:4px solid #dba617;background:#fcf9e8;font-size:13px;">'
					. sprintf(
						/* translators: %s: edit post URL */
						__( 'TTS: aún no hay audio generado para esta entrada. <a href="%s">Generar audio</a> (este aviso solo lo ven los editores).', 'tts-sesolibre' ),
						esc_url( get_edit_post_link( $post_id ) )
					)
					. '</div>';
			}
			return '';
		}

		// A per-shortcode style override must enqueue its own assets: the
		// global enqueue only loaded the configured default style.
		$this->enqueuePlayerStyleAssets( $style );
		
		// Player configuration from global settings
		$player_config = [
			'show_voice_volume' => $config->get('player.show_voice_volume', true),
			'show_background_volume' => $config->get('player.show_background_volume', true),
			'show_tts_service' => $config->get('player.show_tts_service', true),
			'show_voice_name' => $config->get('player.show_voice_name', true),
			'show_download_link' => $config->get('player.show_download_link', true),
			'show_article_title' => $config->get('player.show_article_title', true),
			'show_featured_image' => $config->get('player.show_featured_image', true),
			'show_speed_control' => $config->get('player.show_speed_control', true)
		];

		// Choose template based on style
		switch ($style) {
			case 'sesolibre':
				$template_file = 'templates/frontend/tts-player.php';
				break;
			case 'minimal':
				$template_file = 'templates/frontend/minimal-player.php';
				break;
			case 'enhanced_sesolibre':
				$template_file = 'templates/frontend/enhanced-sesolibre-player.php';
				break;
			case 'classic':
			default:
				$template_file = 'templates/frontend/audio-player.php';
				break;
		}

		// Make variables available to the template
		ob_start();
		include WP_TTS_PLUGIN_DIR . $template_file;
		return ob_get_clean();
	}

	/**
	 * Maybe add audio player to content
	 *
	 * @param string $content
	 * @return string
	 */
	public function maybeAddAudioPlayer( $content ): string {
		// Debug: Check if we're on the right page type
		if ( ! is_single() && ! is_page() ) {
			return $content;
		}

		// Reload configuration to ensure we have the latest settings
		$this->config = new ConfigurationManager();
		
		// Debug: Check if auto-insert is enabled globally
		$auto_insert = $this->config->get('player.auto_insert', false);
		
		// Debug for troubleshooting - restricted to administrators to avoid leaking config
		if ( isset($_GET['tts_debug']) && current_user_can('manage_options') ) {
			$all_player_config = $this->config->get('player', []);
			$wp_option_data = get_option('wp_tts_config', 'NOT_FOUND');
			$debug_info = "<!-- TTS DEBUG: auto_insert=" . ($auto_insert ? 'true' : 'false') . 
			             ", full_player_config=" . wp_json_encode( $all_player_config ) . 
			             ", wp_option_data=" . wp_json_encode( $wp_option_data ) . " -->";
			$content = $debug_info . $content;
		}
		
		if ( ! $auto_insert ) {
			return $content;
		}

		$post_id = get_the_ID();
		
		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
			$enabled   = \WP_TTS\Utils\TTSMetaManager::isTTSEnabled( $post_id );
			$audio_url = \WP_TTS\Utils\TTSMetaManager::getAudioUrl( $post_id );
		} else {
			$enabled   = get_post_meta( $post_id, '_tts_enabled', true );
			$audio_url = get_post_meta( $post_id, '_tts_audio_url', true );
		}

		// More debug info
		if ( isset($_GET['tts_debug']) && current_user_can('manage_options') ) {
			$debug_info2 = "<!-- TTS DEBUG: post_id=$post_id, enabled=" . ($enabled ? 'true' : 'false') . ", audio_url=" . ($audio_url ? 'exists' : 'empty') . " -->";
			$content = $debug_info2 . $content;
		}

		if ( $enabled && $audio_url ) {
			// Get configured player style and position
			$player_style = $this->config->get('player.style', 'classic');
			$player_position = $this->config->get('player.position', 'before_content');
			
			// Don't auto-insert if position is set to manual
			if ( $player_position === 'manual' ) {
				return $content;
			}
			
			$player = $this->renderAudioPlayerShortcode( array( 
				'post_id' => $post_id,
				'style'   => $player_style
			) );
			
			// Debug the player output (admins only — never for anonymous visitors)
			if ( isset($_GET['tts_debug']) && current_user_can('manage_options') ) {
				$debug_info3 = "<!-- TTS DEBUG: player_style=" . esc_html( $player_style ) . ", player_position=" . esc_html( $player_position ) . ", player_length=" . strlen($player) . " -->";
				$content = $debug_info3 . $content;
			}
			
			// Insert player based on configured position
			if ( $player_position === 'after_content' ) {
				$content = $content . $player;
			} else {
				// Default: before_content
				$content = $player . $content;
			}
		}

		return $content;
	}

	/**
	 * Check if audio should be regenerated
	 *
	 * @param int $post_id
	 * @return bool
	 */
	private function shouldRegenerateAudio( $post_id ): bool {
		$last_modified = get_post_modified_time( 'U', false, $post_id );
		
		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
			$tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData( $post_id );
			$last_generated = $tts_data['generation']['last_attempt'];
		} else {
			$last_generated = get_post_meta( $post_id, '_tts_generated_at', true );
		}

		if ( ! $last_generated ) {
			return true;
		}

		$last_generated_timestamp = strtotime( $last_generated );
		return $last_modified > $last_generated_timestamp;
	}

	/**
	 * Schedule audio generation for background processing
	 *
	 * @param int $post_id
	 */
	private function scheduleAudioGeneration( $post_id ): void {
		wp_schedule_single_event( time() + 60, 'wp_tts_generate_audio_background', array( $post_id ) );
	}

	/**
	 * Cron callback that (re)generates audio for a post in the background.
	 *
	 * Registered on the 'wp_tts_generate_audio_background' hook scheduled by
	 * scheduleAudioGeneration(). Without this callback the scheduled event fired
	 * with no listener and audio was never regenerated.
	 *
	 * @param int $post_id
	 */
	public function handleBackgroundAudioGeneration( $post_id ): void {
		$post_id = intval( $post_id );

		if ( ! $post_id || ! get_post( $post_id ) ) {
			return;
		}

		try {
			$tts_service = $this->container->get( 'tts_service' );
			$tts_service->generateAudioForPost( $post_id );
		} catch ( \Throwable $e ) {
			$this->container->get( 'logger' )->error( 'Background audio generation failed', [
				'post_id' => $post_id,
				'error'   => $e->getMessage(),
			] );
		}
	}

	/**
	 * Handle post status transition for auto-generation
	 *
	 * When a post in one of the configured categories transitions to
	 * 'publish', schedules background audio generation for it.
	 *
	 * @param string   $new_status New post status
	 * @param string   $old_status Old post status
	 * @param \WP_Post $post       Post object
	 */
	public function handlePostStatusTransition( $new_status, $old_status, $post ): void {
		$logger = $this->container->get( 'logger' );

		// Only proceed if transitioning to 'publish'
		if ( $new_status !== 'publish' ) {
			return;
		}

		// Check if auto-generation is configured for this post (enabled + category match)
		if ( ! $this->config->shouldAutoGenerateForPost( $post->ID ) ) {
			return;
		}

		$auto_settings = $this->config->getAutoGenerateSettings();

		// If on_publish_only is true, only generate when post is first published
		if ( ! empty( $auto_settings['on_publish_only'] ) && $old_status === 'publish' ) {
			$logger->info( 'Auto-generate skipped - post already published', [
				'post_id' => $post->ID
			] );
			return;
		}

		// If already has audio and on_publish_only is true, skip
		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) && ! empty( $auto_settings['on_publish_only'] ) ) {
			$tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData( $post->ID );
			if ( ! empty( $tts_data['audio']['url'] ) ) {
				$logger->info( 'Auto-generate skipped - post already has audio', [
					'post_id' => $post->ID
				] );
				return;
			}
		}

		$logger->info( 'Triggering auto-generation for post', [
			'post_id'    => $post->ID,
			'post_title' => $post->post_title,
			'old_status' => $old_status,
			'new_status' => $new_status
		] );

		// Transient lock to prevent duplicate scheduling for the same post
		$transient_key = 'wp_tts_auto_gen_' . $post->ID;
		if ( get_transient( $transient_key ) ) {
			$logger->info( 'Auto-generation already scheduled', [ 'post_id' => $post->ID ] );
			return;
		}
		set_transient( $transient_key, true, 300 ); // 5 minutes lock

		// Method 1: Try Action Scheduler first (more reliable for background tasks)
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time(), 'wp_tts_auto_generate_audio', [ $post->ID ], 'tts-sesolibre' );
			return;
		}

		// Method 2: Use shutdown hook for immediate execution after the response
		$post_id = $post->ID;
		add_action( 'shutdown', function() use ( $post_id ) {
			if ( connection_aborted() ) {
				return;
			}

			// Set extended execution time for audio generation
			if ( function_exists( 'set_time_limit' ) ) {
				// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Needed for long audio generation process
				@set_time_limit( 300 ); // 5 minutes
			}

			$this->handleAutoGenerateAudio( $post_id );

			// Cancel the wp_cron backup since shutdown executed successfully
			$timestamp = wp_next_scheduled( 'wp_tts_auto_generate_audio', [ $post_id ] );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, 'wp_tts_auto_generate_audio', [ $post_id ] );
			}
		}, 100 ); // Priority 100 to run late

		// Method 3: Schedule wp_cron as backup (only runs if shutdown fails;
		// it checks whether audio already exists before generating)
		if ( ! wp_next_scheduled( 'wp_tts_auto_generate_audio', [ $post->ID ] ) ) {
			wp_schedule_single_event( time() + 120, 'wp_tts_auto_generate_audio', [ $post->ID ] );
		}
	}

	/**
	 * Handle auto-generate audio for posts in configured categories
	 *
	 * @param int $post_id Post ID
	 */
	public function handleAutoGenerateAudio( $post_id ): void {
		$post_id = intval( $post_id );
		$logger  = $this->container->get( 'logger' );

		if ( ! $post_id || ! get_post( $post_id ) ) {
			return;
		}

		$logger->info( 'Starting auto-generate audio', [ 'post_id' => $post_id ] );

		// Check if audio already exists for this post (prevents duplicate
		// generation and duplicate uploads to Buzzsprout)
		$existing_audio_url = '';
		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
			$existing_audio_url = \WP_TTS\Utils\TTSMetaManager::getAudioUrl( $post_id );
		} else {
			$existing_audio_url = get_post_meta( $post_id, '_tts_audio_url', true );
		}

		if ( ! empty( $existing_audio_url ) ) {
			$logger->info( 'Auto-generate skipped - audio already exists', [
				'post_id'            => $post_id,
				'existing_audio_url' => $existing_audio_url
			] );
			delete_transient( 'wp_tts_auto_gen_' . $post_id );
			return;
		}

		// Processing lock to prevent concurrent generation attempts
		$processing_key = 'wp_tts_processing_' . $post_id;
		if ( get_transient( $processing_key ) ) {
			$logger->info( 'Auto-generate skipped - already being processed', [
				'post_id' => $post_id
			] );
			return;
		}
		set_transient( $processing_key, true, 600 ); // 10 minutes

		try {
			// First, enable TTS for this post and set default configuration
			$this->setupPostForAutoGeneration( $post_id );

			// Then generate the audio (true = auto-generation, bypasses rate limiting)
			$tts_service = $this->container->get( 'tts_service' );
			$result = $tts_service->generateAudioForPost( $post_id, true );

			if ( $result && isset( $result->url ) ) {
				$logger->info( 'Auto-generate audio completed', [
					'post_id'   => $post_id,
					'audio_url' => $result->url,
					'provider'  => $result->provider ?? 'unknown'
				] );
			} else {
				$logger->error( 'Auto-generate audio failed - no result', [
					'post_id' => $post_id
				] );
			}
		} catch ( \Throwable $e ) {
			$logger->error( 'Auto-generate audio failed with exception', [
				'post_id' => $post_id,
				'error'   => $e->getMessage()
			] );
		} finally {
			delete_transient( $processing_key );
			delete_transient( 'wp_tts_auto_gen_' . $post_id );
		}
	}

	/**
	 * Setup a post for auto-generation with default configuration
	 *
	 * Enables TTS on the post and copies the default provider, its default
	 * voice and the default audio assets into the post meta, so generation
	 * behaves exactly as if the user had configured the meta box manually.
	 *
	 * @param int $post_id Post ID
	 */
	private function setupPostForAutoGeneration( int $post_id ): void {
		$default_provider = $this->config->get( 'defaults.default_provider', 'google' );

		// Default voice comes from the provider's own configuration
		$provider_config = $this->config->getProviderConfig( $default_provider );
		$default_voice   = $provider_config['default_voice'] ?? '';

		// Default audio assets (intro/outro/background)
		$audio_assets       = $this->config->getAudioLibrary();
		$default_intro      = $audio_assets['default_intro'] ?? '';
		$default_outro      = $audio_assets['default_outro'] ?? '';
		$default_background = $audio_assets['default_background'] ?? '';

		if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
			\WP_TTS\Utils\TTSMetaManager::setTTSEnabled( $post_id, true );
			\WP_TTS\Utils\TTSMetaManager::setVoiceConfig( $post_id, $default_provider, $default_voice, 'es-MX' );

			if ( $default_intro || $default_outro || $default_background ) {
				\WP_TTS\Utils\TTSMetaManager::updateTTSSection( $post_id, 'audio_assets', [
					'intro_audio'       => $default_intro,
					'outro_audio'       => $default_outro,
					'background_audio'  => $default_background,
					'background_volume' => 0.3
				] );
			}
		} else {
			// Fallback to old meta system
			update_post_meta( $post_id, '_tts_enabled', true );
			update_post_meta( $post_id, '_tts_voice_provider', $default_provider );
			update_post_meta( $post_id, '_tts_voice_id', $default_voice );
		}

		$this->container->get( 'logger' )->info( 'Post setup for auto-generation', [
			'post_id'  => $post_id,
			'provider' => $default_provider,
			'voice'    => $default_voice
		] );
	}

	/**
	 * Get service container
	 *
	 * @return ServiceContainer
	 */
	public function getContainer(): ServiceContainer {
		return $this->container;
	}

	/**
	 * Get plugin version
	 *
	 * @return string
	 */
	public function getVersion(): string {
		return $this->version;
	}

	/**
	 * Handle auto-save for TTS enabled state
	 */
	public function handleAutoSaveEnabled(): void {
		// Verify nonce and permissions
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_auto_save' ) ||
			! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [
				'message' => __( 'Falló la verificación de seguridad', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$post_id = intval( $_POST['post_id'] );
		$enabled = $_POST['enabled'] === '1';

		if ( ! $post_id ) {
			wp_send_json_error( [
				'message' => __( 'ID de entrada inválido', 'tts-sesolibre' )
			] );
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [
				'message' => __( 'No tienes permiso para editar esta entrada', 'tts-sesolibre' )
			], 403 );
			return;
		}

		try {
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				// Check if this is the first time enabling TTS. Note: audio_assets is
				// always populated with defaults (e.g. background_volume), so
				// empty($tts_data['audio_assets']) is never true — we must instead
				// look at whether any actual intro/outro/background clip is set.
				$tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData( $post_id );
				$assets = $tts_data['audio_assets'] ?? [];
				$has_assets = ! empty( $assets['intro_audio'] )
					|| ! empty( $assets['outro_audio'] )
					|| ! empty( $assets['background_audio'] );
				$is_first_time = $enabled && ! $has_assets;
				
				$result = \WP_TTS\Utils\TTSMetaManager::setTTSEnabled( $post_id, $enabled );
				
				if ( $result ) {
					wp_send_json_success( [
						'message' => __( 'Estado de TTS habilitado guardado', 'tts-sesolibre' ),
						'enabled' => $enabled,
						'load_defaults' => $is_first_time
					] );
				} else {
					wp_send_json_error( [
						'message' => __( 'Falló al guardar el estado de TTS habilitado', 'tts-sesolibre' )
					] );
				}
			} else {
				wp_send_json_error( [
					'message' => __( 'TTSMetaManager no disponible', 'tts-sesolibre' )
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Error al guardar el estado de TTS habilitado', 'tts-sesolibre' ),
				'error' => $e->getMessage()
			] );
		}
	}

	/**
	 * Handle auto-save for TTS provider
	 */
	public function handleAutoSaveProvider(): void {
		// Verify nonce and permissions
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_auto_save' ) ||
			! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [
				'message' => __( 'Falló la verificación de seguridad', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$post_id = intval( $_POST['post_id'] );
		$provider = sanitize_text_field( wp_unslash( $_POST['provider'] ?? ''  ));

		if ( ! $post_id ) {
			wp_send_json_error( [
				'message' => __( 'ID de entrada inválido', 'tts-sesolibre' )
			] );
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [
				'message' => __( 'No tienes permiso para editar esta entrada', 'tts-sesolibre' )
			], 403 );
			return;
		}

		try {
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				// Get current voice config and update only provider
				$current_config = \WP_TTS\Utils\TTSMetaManager::getVoiceConfig( $post_id );
				$result = \WP_TTS\Utils\TTSMetaManager::setVoiceConfig( 
					$post_id, 
					$provider, 
					$current_config['voice_id'] ?? '',
					$current_config['language'] ?? 'es-MX'
				);
				
				if ( $result ) {
					wp_send_json_success( [
						'message' => __( 'Proveedor de TTS guardado', 'tts-sesolibre' ),
						'provider' => $provider
					] );
				} else {
					wp_send_json_error( [
						'message' => __( 'Falló al guardar el proveedor de TTS', 'tts-sesolibre' )
					] );
				}
			} else {
				wp_send_json_error( [
					'message' => __( 'TTSMetaManager no disponible', 'tts-sesolibre' )
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Error al guardar el proveedor de TTS', 'tts-sesolibre' ),
				'error' => $e->getMessage()
			] );
		}
	}

	/**
	 * Handle auto-save for TTS voice
	 */
	public function handleAutoSaveVoice(): void {
		// Verify nonce and permissions
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_auto_save' ) ||
			! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [
				'message' => __( 'Falló la verificación de seguridad', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$post_id = intval( $_POST['post_id'] );
		$provider = sanitize_text_field( wp_unslash( $_POST['provider'] ?? ''  ));
		$voice_id = sanitize_text_field( wp_unslash( $_POST['voice_id'] ?? ''  ));

		if ( ! $post_id ) {
			wp_send_json_error( [
				'message' => __( 'ID de entrada inválido', 'tts-sesolibre' )
			] );
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [
				'message' => __( 'No tienes permiso para editar esta entrada', 'tts-sesolibre' )
			], 403 );
			return;
		}

		try {
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				$result = \WP_TTS\Utils\TTSMetaManager::setVoiceConfig( 
					$post_id, 
					$provider, 
					$voice_id, 
					'es-MX'
				);
				
				if ( $result ) {
					wp_send_json_success( [
						'message' => __( 'Voz de TTS guardada', 'tts-sesolibre' ),
						'provider' => $provider,
						'voice_id' => $voice_id
					] );
				} else {
					wp_send_json_error( [
						'message' => __( 'Falló al guardar la voz de TTS', 'tts-sesolibre' )
					] );
				}
			} else {
				wp_send_json_error( [
					'message' => __( 'TTSMetaManager no disponible', 'tts-sesolibre' )
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Error al guardar la voz de TTS', 'tts-sesolibre' ),
				'error' => $e->getMessage()
			] );
		}
	}

	/**
	 * Handle AJAX request to load default audio assets
	 */
	public function handleLoadDefaultAssets(): void {
		// Verify nonce and permissions
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_auto_save' ) ||
			! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( [
				'message' => __( 'Falló la verificación de seguridad', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$post_id = intval( $_POST['post_id'] );

		if ( ! $post_id ) {
			wp_send_json_error( [
				'message' => __( 'ID de entrada inválido', 'tts-sesolibre' )
			] );
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [
				'message' => __( 'No tienes permiso para editar esta entrada', 'tts-sesolibre' )
			], 403 );
			return;
		}

		try {
			// Get default audio assets from configuration
			$config = get_option( 'wp_tts_config', [] );
			$default_intro = $config['audio_assets']['default_intro'] ?? '';
			$default_outro = $config['audio_assets']['default_outro'] ?? '';
			$default_background = $config['audio_assets']['default_background'] ?? '';

			// Only load defaults if they exist
			if ( $default_intro || $default_outro || $default_background ) {
				if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
					$audio_assets = [
						'intro_audio' => $default_intro,
						'outro_audio' => $default_outro,
						'background_audio' => $default_background,
						'background_volume' => 0.3
					];

					$result = \WP_TTS\Utils\TTSMetaManager::updateTTSSection( $post_id, 'audio_assets', $audio_assets );
					
					if ( $result ) {
						wp_send_json_success( [
							'message' => __( 'Recursos de audio por defecto cargados', 'tts-sesolibre' ),
							'assets' => $audio_assets
						] );
					} else {
						wp_send_json_error( [
							'message' => __( 'Falló al cargar recursos de audio por defecto', 'tts-sesolibre' )
						] );
					}
				} else {
					wp_send_json_error( [
						'message' => __( 'TTSMetaManager no disponible', 'tts-sesolibre' )
					] );
				}
			} else {
				wp_send_json_success( [
					'message' => __( 'No hay recursos de audio por defecto configurados', 'tts-sesolibre' )
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Error al cargar recursos de audio por defecto', 'tts-sesolibre' ),
				'error' => $e->getMessage()
			] );
		}
	}
}
