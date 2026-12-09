<?php
/**
 * Admin Interface class
 *
 * @package WP_TTS
 */

namespace WP_TTS\Admin;

use WP_TTS\Core\ConfigurationManager;
use WP_TTS\Services\TTSService;
use WP_TTS\Utils\SecurityManager;

/**
 * Handles WordPress admin interface
 */
class AdminInterface {
	
	/**
	 * Configuration manager
	 *
	 * @var ConfigurationManager
	 */
	private $config;
	
	/**
	 * TTS service
	 *
	 * @var TTSService
	 */
	private $tts_service;
	
	/**
	 * Security manager
	 *
	 * @var SecurityManager
	 */
	private $security;
	
	/**
	 * Constructor
	 *
	 * @param ConfigurationManager $config      Configuration manager.
	 * @param TTSService           $tts_service TTS service.
	 * @param SecurityManager      $security    Security manager.
	 */
	public function __construct( ConfigurationManager $config, TTSService $tts_service, SecurityManager $security ) {
		$this->config = $config;
		$this->tts_service = $tts_service;
		$this->security = $security;
	}
	
	/**
	 * Initialize admin interface
	 */
	public function init(): void {
		add_action( 'admin_menu', [ $this, 'addAdminMenu' ] );
		add_action( 'admin_init', [ $this, 'registerSettings' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueueAdminAssets' ] );
		add_action( 'wp_ajax_wp_tts_test_provider', [ $this, 'handleTestProvider' ] );
		add_action( 'wp_ajax_tts_get_voices', [ $this, 'handleGetVoices' ] );
		add_action( 'wp_ajax_tts_preview_voice', [ $this, 'handlePreviewVoice' ] );
		add_action( 'wp_ajax_tts_generate_custom', [ $this, 'handleGenerateCustom' ] );
		add_action( 'wp_ajax_tts_auto_save_audio_asset', [ $this, 'handleAutoSaveAudioAsset' ] );
		add_action( 'wp_ajax_tts_auto_save_background_volume', [ $this, 'handleAutoSaveBackgroundVolume' ] );
		add_action( 'wp_ajax_tts_save_player_config', [ $this, 'handleSavePlayerConfig' ] );
		add_action( 'wp_ajax_tts_extract_post_content', [ $this, 'handleExtractPostContent' ] );
		add_action( 'wp_ajax_tts_save_edited_text', [ $this, 'handleSaveEditedText' ] );
		add_action( 'wp_ajax_tts_generate_from_edited', [ $this, 'handleGenerateFromEdited' ] );
		add_action( 'wp_ajax_tts_discard_edited_text', [ $this, 'handleDiscardEditedText' ] );
	}
	
	/**
	 * Add admin menu pages
	 */
	public function addAdminMenu(): void {
		add_options_page(
			__( 'TTS Settings', 'tts-sesolibre' ),
			__( 'TTS Settings', 'tts-sesolibre' ),
			'manage_options',
			'wp-tts-settings',
			[ $this, 'renderSettingsPage' ]
		);
		
		add_management_page(
			__( 'TTS Tools', 'tts-sesolibre' ),
			__( 'TTS Tools', 'tts-sesolibre' ),
			'manage_options',
			'wp-tts-tools',
			[ $this, 'renderToolsPage' ]
		);
	}
	
	/**
	 * Register settings
	 */
	public function registerSettings(): void {
		register_setting( 'wp_tts_settings', 'wp_tts_config', [
			'sanitize_callback' => [ $this, 'sanitizeSettings' ]
		] );
		
		// TTS Providers section
		add_settings_section(
			'wp_tts_providers',
			__( 'TTS Providers', 'tts-sesolibre' ),
			[ $this, 'renderProvidersSection' ],
			'wp-tts-settings'
		);
		
		// Provider fields
		add_settings_field(
			'openai_api_key',
			__( 'OpenAI API Key', 'tts-sesolibre' ),
			[ $this, 'renderOpenAIKeyField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'elevenlabs_api_key',
			__( 'ElevenLabs API Key', 'tts-sesolibre' ),
			[ $this, 'renderElevenLabsKeyField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'google_credentials',
			__( 'Google Cloud Credentials', 'tts-sesolibre' ),
			[ $this, 'renderGoogleCredentialsField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		// Google default voice field
		add_settings_field(
			'google_default_voice',
			__( 'Google Default Voice', 'tts-sesolibre' ),
			[ $this, 'renderGoogleDefaultVoiceField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		// OpenAI default voice field
		add_settings_field(
			'openai_default_voice',
			__( 'OpenAI Default Voice', 'tts-sesolibre' ),
			[ $this, 'renderOpenAIDefaultVoiceField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		// ElevenLabs default voice field
		add_settings_field(
			'elevenlabs_default_voice',
			__( 'ElevenLabs Default Voice', 'tts-sesolibre' ),
			[ $this, 'renderElevenLabsDefaultVoiceField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		// Amazon Polly fields
		add_settings_field(
			'amazon_polly_access_key',
			__( 'Amazon Polly Access Key', 'tts-sesolibre' ),
			[ $this, 'renderAmazonPollyAccessKeyField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'amazon_polly_secret_key',
			__( 'Amazon Polly Secret Key', 'tts-sesolibre' ),
			[ $this, 'renderAmazonPollySecretKeyField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'amazon_polly_region',
			__( 'Amazon Polly Region', 'tts-sesolibre' ),
			[ $this, 'renderAmazonPollyRegionField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'amazon_polly_voice',
			__( 'Amazon Polly Default Voice', 'tts-sesolibre' ),
			[ $this, 'renderAmazonPollyVoiceField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'default_provider',
			__( 'Default Provider', 'tts-sesolibre' ),
			[ $this, 'renderDefaultProviderField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		// Storage section
		add_settings_section(
			'wp_tts_storage',
			__( 'Storage Settings', 'tts-sesolibre' ),
			[ $this, 'renderStorageSection' ],
			'wp-tts-settings'
		);
		
		// Storage fields
		add_settings_field(
			'storage_provider',
			__( 'Storage Provider', 'tts-sesolibre' ),
			[ $this, 'renderStorageProviderField' ],
			'wp-tts-settings',
			'wp_tts_storage'
		);
		
		add_settings_field(
			'cache_duration',
			__( 'Cache Duration (hours)', 'tts-sesolibre' ),
			[ $this, 'renderCacheDurationField' ],
			'wp-tts-settings',
			'wp_tts_storage'
		);
		
		add_settings_field(
			'max_cache_size',
			__( 'Maximum Cache Size (MB)', 'tts-sesolibre' ),
			[ $this, 'renderMaxCacheSizeField' ],
			'wp-tts-settings',
			'wp_tts_storage'
		);
		
		// Buzzsprout storage fields
		add_settings_field(
			'buzzsprout_api_token',
			__( 'Buzzsprout API Token', 'tts-sesolibre' ),
			[ $this, 'renderBuzzsproutApiTokenField' ],
			'wp-tts-settings',
			'wp_tts_storage'
		);
		
		add_settings_field(
			'buzzsprout_podcast_id',
			__( 'Buzzsprout Podcast ID', 'tts-sesolibre' ),
			[ $this, 'renderBuzzsproutPodcastIdField' ],
			'wp-tts-settings',
			'wp_tts_storage'
		);
		
		// Azure TTS fields
		add_settings_field(
			'azure_tts_subscription_key',
			__( 'Azure TTS Subscription Key', 'tts-sesolibre' ),
			[ $this, 'renderAzureTTSSubscriptionKeyField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'azure_tts_region',
			__( 'Azure TTS Region', 'tts-sesolibre' ),
			[ $this, 'renderAzureTTSRegionField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		add_settings_field(
			'azure_tts_default_voice',
			__( 'Azure TTS Default Voice', 'tts-sesolibre' ),
			[ $this, 'renderAzureTTSVoiceField' ],
			'wp-tts-settings',
			'wp_tts_providers'
		);
		
		// Audio Assets section
		add_settings_section(
			'wp_tts_audio_assets',
			__( 'Audio Assets', 'tts-sesolibre' ),
			[ $this, 'renderAudioAssetsSection' ],
			'wp-tts-settings'
		);
		
		add_settings_field(
			'default_intro_audio',
			__( 'Default Intro Audio', 'tts-sesolibre' ),
			[ $this, 'renderDefaultIntroField' ],
			'wp-tts-settings',
			'wp_tts_audio_assets'
		);
		
		add_settings_field(
			'default_outro_audio',
			__( 'Default Outro Audio', 'tts-sesolibre' ),
			[ $this, 'renderDefaultOutroField' ],
			'wp-tts-settings',
			'wp_tts_audio_assets'
		);
	}
	
	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueueAdminAssets( string $hook ): void {
		if ( ! in_array( $hook, [ 'settings_page_wp-tts-settings', 'tools_page_wp-tts-tools' ], true ) ) {
			return;
		}
		
		// Enqueue WordPress media library for audio asset management
		wp_enqueue_media();
		
		wp_enqueue_style(
			'wp-tts-admin',
			WP_TTS_PLUGIN_URL . 'assets/css/admin.css',
			[],
			WP_TTS_PLUGIN_VERSION
		);
		
		wp_enqueue_script(
			'wp-tts-admin',
			WP_TTS_PLUGIN_URL . 'assets/js/admin.js',
			[ 'jquery', 'media-upload', 'media-views' ],
			WP_TTS_PLUGIN_VERSION,
			true
		);
		
		// Enqueue TTS Player assets for preview in admin
		wp_enqueue_style(
			'wp-tts-player',
			WP_TTS_PLUGIN_URL . 'assets/css/tts-player.css',
			[],
			WP_TTS_PLUGIN_VERSION
		);
		
		wp_register_script(
			'wp-tts-player-core',
			WP_TTS_PLUGIN_URL . 'assets/js/tts-player-core.js',
			[],
			WP_TTS_PLUGIN_VERSION,
			true
		);

		wp_enqueue_script(
			'wp-tts-player',
			WP_TTS_PLUGIN_URL . 'assets/js/tts-player.js',
			[ 'wp-tts-player-core' ],
			WP_TTS_PLUGIN_VERSION,
			true
		);
		
		wp_localize_script( 'wp-tts-admin', 'wpTtsAdmin', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'wp_tts_admin' ),
			// Strings used by assets/js/admin.js.
			'i18n' => [
				/* translators: %d: post ID */
				'audioGeneratedForPost'     => __( 'TTS audio generated for post #%d', 'tts-sesolibre' ),
				'completed'                 => __( 'Completed', 'tts-sesolibre' ),
				'connectingProvider'        => __( 'Connecting to the provider…', 'tts-sesolibre' ),
				'connectionError'           => __( 'Connection error', 'tts-sesolibre' ),
				'connectionErrorExtracting' => __( 'Connection error while extracting content', 'tts-sesolibre' ),
				'connectionErrorGenerating' => __( 'Connection error while generating audio', 'tts-sesolibre' ),
				'connectionErrorSaving'     => __( 'Connection error while saving text', 'tts-sesolibre' ),
				'details'                   => __( 'Details:', 'tts-sesolibre' ),
				'enterTestText'             => __( 'Please enter some text to generate audio.', 'tts-sesolibre' ),
				'enterTextToGenerate'       => __( 'Please enter some text to generate', 'tts-sesolibre' ),
				'enterValidPostId'          => __( 'Please enter a valid post ID', 'tts-sesolibre' ),
				'errorExtracting'           => __( 'Error extracting content', 'tts-sesolibre' ),
				'errorGeneratingAudio'      => __( 'Error generating audio', 'tts-sesolibre' ),
				'errorLoadingVoices'        => __( 'Error loading voices', 'tts-sesolibre' ),
				'errorPrefix'               => __( 'Error:', 'tts-sesolibre' ),
				'errorSavingText'           => __( 'Error saving text', 'tts-sesolibre' ),
				'extractContent'            => __( 'Extract Content', 'tts-sesolibre' ),
				'extracting'                => __( 'Extracting…', 'tts-sesolibre' ),
				'fillAllFields'             => __( 'Please fill in all fields', 'tts-sesolibre' ),
				'generateAudio'             => __( 'Generate Audio', 'tts-sesolibre' ),
				'generateFromEdited'        => __( 'Generate Audio from Edited Text', 'tts-sesolibre' ),
				'generatePreview'           => __( 'Generate Preview', 'tts-sesolibre' ),
				'generateTestAudio'         => __( 'Generate Test Audio', 'tts-sesolibre' ),
				'generating'                => __( 'Generating…', 'tts-sesolibre' ),
				'loadingVoices'             => __( 'Loading voices...', 'tts-sesolibre' ),
				'noVoices'                  => __( 'No voices available', 'tts-sesolibre' ),
				'postIdAndTextRequired'     => __( 'Post ID and text are required', 'tts-sesolibre' ),
				'previewFailed'             => __( 'Preview failed', 'tts-sesolibre' ),
				'processing'                => __( 'Processing…', 'tts-sesolibre' ),
				'providerUsed'              => __( 'Provider used:', 'tts-sesolibre' ),
				'saveEditedText'            => __( 'Save Edited Text', 'tts-sesolibre' ),
				'saving'                    => __( 'Saving…', 'tts-sesolibre' ),
				'selectProviderFirst'       => __( 'Select a provider first', 'tts-sesolibre' ),
				'selectVoice'               => __( 'Select Voice', 'tts-sesolibre' ),
				'sendingRequest'            => __( 'Sending request…', 'tts-sesolibre' ),
				'settingsSaveError'         => __( 'Error saving settings:', 'tts-sesolibre' ),
				'testAudioOk'               => __( 'Test audio generated successfully:', 'tts-sesolibre' ),
				'testFailed'                => __( 'Could not test the connection.', 'tts-sesolibre' ),
				'testing'                   => __( 'Testing…', 'tts-sesolibre' ),
				'textSaved'                 => __( 'Text saved successfully', 'tts-sesolibre' ),
				'unknownError'              => __( 'Unexpected error.', 'tts-sesolibre' ),
				'useDefaultVoice'           => __( 'Use default voice', 'tts-sesolibre' ),
				'wpCommError'               => __( 'Could not reach WordPress', 'tts-sesolibre' ),
			],
			'mediaTitle' => __( 'Select Audio File', 'tts-sesolibre' ),
			'mediaButton' => __( 'Use this audio', 'tts-sesolibre' ),
		] );
	}
	
	/**
	 * Render settings page
	 */
	public function renderSettingsPage(): void {
		if ( ! $this->security->canUser( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'tts-sesolibre' ) );
		}
		
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab selection, no state change
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'defaults';
		// Use ConfigurationManager to get current settings
		$config = [
			'providers' => $this->config->get('providers', []),
			'defaults' => $this->config->get('defaults', []),
			'storage' => $this->config->get('storage', []),
			'audio_assets' => $this->config->get('audio_library', []),
			'player' => $this->config->get('player', []),
			'auto_generate' => $this->config->getAutoGenerateSettings()
		];
		
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'TTS SesoLibre Settings', 'tts-sesolibre' ) . '</h1>';
		
		// Render tabs navigation
		$this->renderTabsNavigation( $active_tab );
		
		echo '<form method="post" action="options.php">';
		settings_fields( 'wp_tts_settings' );
		
		// Include hidden fields for all tabs except the active one to preserve data
		$this->renderHiddenFieldsForOtherTabs( $config, $active_tab );
		
		// Render active tab content
		switch ( $active_tab ) {
			case 'defaults':
				$this->renderDefaultsTab( $config );
				break;
			case 'providers':
				$this->renderProvidersTab( $config );
				break;
			case 'storage':
				$this->renderStorageTab( $config );
				break;
			case 'audio_assets':
				$this->renderAudioAssetsTab( $config );
				break;
			case 'player':
				$this->renderPlayerTab( $config );
				break;
			case 'auto_generate':
				$this->renderAutoGenerateTab( $config );
				break;
			default:
				$this->renderDefaultsTab( $config );
		}
		
		submit_button();
		echo '</form>';
		echo '</div>';
		
		// Add CSS and JavaScript for tabs
		$this->renderTabsAssets();
	}

	/**
	 * Render tabs navigation
	 */
	private function renderTabsNavigation( string $active_tab ): void {
		$tabs = [
			'defaults' => __( 'Defaults', 'tts-sesolibre' ),
			'providers' => __( 'TTS Providers', 'tts-sesolibre' ),
			'storage' => __( 'Storage', 'tts-sesolibre' ),
			'audio_assets' => __( 'Audio Assets', 'tts-sesolibre' ),
			'player' => __( 'Player', 'tts-sesolibre' ),
			'auto_generate' => __( 'Auto-Generation', 'tts-sesolibre' )
		];

		echo '<div class="nav-tab-wrapper">';
		foreach ( $tabs as $tab => $name ) {
			$class = ( $tab === $active_tab ) ? 'nav-tab nav-tab-active' : 'nav-tab';
			echo '<a href="?page=wp-tts-settings&tab=' . esc_attr( $tab ) . '" class="' . esc_attr( $class ) . '">';
			echo esc_html( $name );
			echo '</a>';
		}
		echo '</div>';
	}

	/**
	 * Render Defaults tab
	 */
	private function renderDefaultsTab( array $config ): void {
		echo '<div class="tts-tab-content">';
		echo '<h2>' . esc_html__( 'Default Settings', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Set the default TTS provider and general settings.', 'tts-sesolibre' ) . '</p>';
		
		echo '<table class="form-table">';
		
		// Default Provider
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default TTS Provider', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderDefaultProviderField();
		echo '<p class="description">' . esc_html__( 'Select the TTS provider to use when no specific provider is chosen for a post.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Cache Settings
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Cache Duration', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderCacheDurationField();
		echo '<p class="description">' . esc_html__( 'How long to keep generated audio files in the cache (in hours).', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Maximum Cache Size', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderMaxCacheSizeField();
		echo '<p class="description">' . esc_html__( 'Maximum cache size in megabytes.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		// Excluded CSS selectors
		$excluded_selectors = $config['defaults']['excluded_css_selectors'] ?? '.aicg-references';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Elements excluded from reading', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		echo '<input type="text" class="regular-text" name="wp_tts_config[defaults][excluded_css_selectors]" value="' . esc_attr( $excluded_selectors ) . '" placeholder=".aicg-references, #referencias" />';
		echo '<p class="description">' . esc_html__( 'Comma-separated CSS selectors (.class or #id). Matching elements are removed from the text before generating the audio (e.g. numbered reference blocks). Elements with aria-hidden="true" are always excluded.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		// Number format used when reading Spanish text
		$number_format = $config['defaults']['number_format'] ?? 'point';
		$number_formats = [
			'point' => __( 'Decimal point: 4.7 and 1,000 (Mexico, Central America, Caribbean)', 'tts-sesolibre' ),
			'comma' => __( 'Decimal comma: 4,7 and 1.000 (Spain, Argentina, Chile, Colombia…)', 'tts-sesolibre' ),
			'off'   => __( 'Do not change numbers', 'tts-sesolibre' ),
		];
		echo '<tr>';
		echo '<th scope="row"><label for="wp_tts_number_format">' . esc_html__( 'Number format', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<select id="wp_tts_number_format" name="wp_tts_config[defaults][number_format]">';
		foreach ( $number_formats as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $number_format, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'How numbers are written in your Spanish posts. Decimals are read with the separator word ("4.7 millones" → "cuatro punto siete millones") and thousands separators are dropped ("1,000" → "mil"). English text is not changed.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		echo '</table>';
		echo '</div>';
	}

	/**
	 * Render TTS Providers tab
	 */
	private function renderProvidersTab( array $config ): void {
		echo '<div class="tts-tab-content">';
		echo '<h2>' . esc_html__( 'TTS Provider Settings', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Configure your TTS providers with API keys and default voices.', 'tts-sesolibre' ) . '</p>';
		
		// Provider cards container
		echo '<div class="tts-providers-grid">';
		
		$this->renderProviderCard( 'google', __( 'Google Cloud TTS', 'tts-sesolibre' ), $config );
		$this->renderProviderCard( 'openai', __( 'OpenAI TTS', 'tts-sesolibre' ), $config );
		$this->renderProviderCard( 'elevenlabs', __( 'ElevenLabs', 'tts-sesolibre' ), $config );
		$this->renderProviderCard( 'cartesia', __( 'Cartesia', 'tts-sesolibre' ), $config );
		$this->renderProviderCard( 'azure_tts', __( 'Microsoft Azure TTS', 'tts-sesolibre' ), $config );
		$this->renderProviderCard( 'amazon_polly', __( 'Amazon Polly', 'tts-sesolibre' ), $config );
		
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render Storage tab
	 */
	private function renderStorageTab( array $config ): void {
		echo '<div class="tts-tab-content">';
		echo '<h2>' . esc_html__( 'Storage Settings', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Configure where and how audio files are stored.', 'tts-sesolibre' ) . '</p>';
		
		echo '<div class="tts-storage-section">';
		echo '<h3>' . esc_html__( 'Storage Provider', 'tts-sesolibre' ) . '</h3>';
		echo '<table class="form-table">';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Storage Provider', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderStorageProviderField();
		echo '<p class="description">' . esc_html__( 'Choose where to store generated audio files.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
		
		// Buzzsprout configuration
		echo '<div class="tts-storage-provider-config" id="buzzsprout-config" style="display: none;">';
		echo '<h3>' . esc_html__( 'Buzzsprout Settings', 'tts-sesolibre' ) . '</h3>';
		echo '<table class="form-table">';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Enable Buzzsprout', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderBuzzsproutEnabledField();
		echo '<p class="description">' . esc_html__( 'Enables storage on Buzzsprout.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'API Token', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderBuzzsproutApiTokenField();
		echo '<p class="description">' . esc_html__( 'Your Buzzsprout API token for uploading audio files.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Podcast ID', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderBuzzsproutPodcastIdField();
		echo '<p class="description">' . esc_html__( 'Your Buzzsprout podcast ID.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Auto-publish episodes', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderBuzzsproutAutoPublishField();
		echo '<p class="description">' . esc_html__( 'Automatically publish episodes on Buzzsprout.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Keep episodes private', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderBuzzsproutPrivateField();
		echo '<p class="description">' . esc_html__( 'Episodes will be kept private instead of public.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default tags', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderBuzzsproutTagsField();
		echo '<p class="description">' . esc_html__( 'Tags added to every episode (comma-separated).', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Include link to the post', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderBuzzsproutIncludeLinkField();
		echo '<p class="description">' . esc_html__( 'Includes a link to the original post in the episode description.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
		
		// Amazon S3 configuration
		echo '<div class="tts-storage-provider-config" id="s3-config" style="display: none;">';
		echo '<h3>' . esc_html__( 'Amazon S3 Settings', 'tts-sesolibre' ) . '</h3>';
		echo '<table class="form-table">';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Enable Amazon S3', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderS3EnabledField();
		echo '<p class="description">' . esc_html__( 'Enables storage on Amazon S3.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Access Key', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderS3AccessKeyField();
		echo '<p class="description">' . esc_html__( 'Your AWS Access Key ID.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Secret Key', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderS3SecretKeyField();
		echo '<p class="description">' . esc_html__( 'Your AWS Secret Access Key.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Bucket', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderS3BucketField();
		echo '<p class="description">' . esc_html__( 'S3 bucket name.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Region', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderS3RegionField();
		echo '<p class="description">' . esc_html__( 'AWS region (e.g. us-east-1).', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
		
		// Google Cloud Storage configuration
		echo '<div class="tts-storage-provider-config" id="gcs-config" style="display: none;">';
		echo '<h3>' . esc_html__( 'Google Cloud Storage Settings', 'tts-sesolibre' ) . '</h3>';
		echo '<table class="form-table">';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Enable Google Cloud Storage', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		echo '<p class="description" style="color: #d63638;">' . esc_html__( 'Google Cloud Storage is not implemented yet. Use local storage or Buzzsprout.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render individual provider card
	 */
	private function renderProviderCard( string $provider, string $title, array $config ): void {
		$provider_config = $config['providers'][$provider] ?? [];
		$is_configured = $this->isProviderConfigured( $provider, $provider_config );
		
		echo '<div class="tts-provider-card ' . ( $is_configured ? 'configured' : 'not-configured' ) . '">';
		echo '<div class="card-header">';
		echo '<h3>' . esc_html( $title ) . '</h3>';
		echo '<span class="status-indicator">' . ( $is_configured ? '✅' : '❌' ) . '</span>';
		echo '</div>';
		
		echo '<div class="card-content">';

		switch ( $provider ) {
			case 'google':
				$this->renderGoogleTTSFields();
				break;
			case 'openai':
				$this->renderOpenAITTSFields();
				break;
			case 'elevenlabs':
				$this->renderElevenLabsFields();
				break;
			case 'cartesia':
				$this->renderCartesiaFields();
				break;
			case 'azure_tts':
				$this->renderAzureTTSFields();
				break;
			case 'amazon_polly':
				$this->renderAmazonPollyFields();
				break;
		}

		echo '<p class="tts-test-connection">';
		echo '<button type="button" class="button test-provider-connection" data-provider="' . esc_attr( $provider ) . '"' . ( $is_configured ? '' : ' disabled' ) . '>' . esc_html__( 'Test connection', 'tts-sesolibre' ) . '</button>';
		echo '<span id="test-result-' . esc_attr( $provider ) . '" class="test-provider-result" role="status" aria-live="polite">';
		if ( ! $is_configured ) {
			esc_html_e( 'Save the credentials to be able to test the connection.', 'tts-sesolibre' );
		}
		echo '</span>';
		echo '</p>';

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Check if provider is configured
	 */
	private function isProviderConfigured( string $provider, array $provider_config ): bool {
		switch ( $provider ) {
			case 'google':
				return ! empty( $provider_config['credentials_path'] );
			case 'openai':
				return ! empty( $provider_config['api_key'] );
			case 'elevenlabs':
			case 'cartesia':
				return ! empty( $provider_config['api_key'] );
			case 'azure_tts':
				return ! empty( $provider_config['subscription_key'] ) && ! empty( $provider_config['region'] );
			case 'amazon_polly':
				return ! empty( $provider_config['access_key'] ) && ! empty( $provider_config['secret_key'] );
			default:
				return false;
		}
	}

	/**
	 * Render tabs CSS and JavaScript
	 */
	private function renderTabsAssets(): void {
		?>
		<style>
		.tts-tab-content {
			background: #fff;
			border: 1px solid #c3c4c7;
			border-top: none;
			padding: 20px;
			margin-bottom: 20px;
		}
		
		.tts-providers-grid {
			display: grid;
			grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
			gap: 20px;
			margin-top: 20px;
		}
		
		.tts-provider-card {
			border: 1px solid #c3c4c7;
			border-radius: 4px;
			background: #fff;
			overflow: hidden;
		}
		
		.tts-provider-card.configured {
			border-color: #00a32a;
		}
		
		.tts-provider-card.not-configured {
			border-color: #d63638;
		}
		
		.card-header {
			background: #f6f7f7;
			padding: 15px 20px;
			border-bottom: 1px solid #c3c4c7;
			display: flex;
			justify-content: space-between;
			align-items: center;
		}
		
		.card-header h3 {
			margin: 0;
			font-size: 16px;
		}
		
		.status-indicator {
			font-size: 18px;
		}
		
		.card-content {
			padding: 20px;
		}
		
		.card-content .form-table {
			margin: 0;
		}
		
		.card-content .form-table th {
			width: 140px;
			padding: 10px 0;
		}
		
		.card-content .form-table td {
			padding: 10px 0;
		}
		
		.tts-storage-section {
			margin-bottom: 30px;
		}
		
		.tts-storage-provider-config {
			border: 1px solid #c3c4c7;
			border-radius: 4px;
			padding: 20px;
			background: #f9f9f9;
		}
		
		.tts-audio-assets-section {
			margin-bottom: 30px;
		}
		
		.tts-media-selector {
			border: 1px solid #c3c4c7;
			border-radius: 4px;
			padding: 15px;
			background: #f9f9f9;
			max-width: 500px;
		}
		
		.tts-media-preview {
			margin-bottom: 15px;
		}
		
		.tts-media-preview audio {
			width: 100%;
			margin-bottom: 10px;
		}
		
		.tts-media-title {
			font-weight: 500;
			margin: 0;
			color: #555;
		}
		
		.tts-media-buttons {
			display: flex;
			gap: 10px;
		}
		
		.tts-media-buttons .button {
			margin: 0;
		}
		
		@media (max-width: 768px) {
			.tts-providers-grid {
				grid-template-columns: 1fr;
			}
			
			.tts-media-selector {
				max-width: 100%;
			}
			
			.tts-media-buttons {
				flex-direction: column;
			}
		}
		</style>
		
		<script>
		jQuery(document).ready(function($) {
			// Show/hide storage provider configs based on selection
			function toggleStorageConfig() {
				var provider = $('select[name="wp_tts_config[defaults][default_storage]"]').val();
				$('.tts-storage-provider-config').hide();
				if (provider === 'buzzsprout') {
					$('#buzzsprout-config').show();
				} else if (provider === 's3') {
					$('#s3-config').show();
				} else if (provider === 'gcs') {
					$('#gcs-config').show();
				}
				// Local storage doesn't need additional config
			}
			
			$('select[name="wp_tts_config[defaults][default_storage]"]').on('change', toggleStorageConfig);
			toggleStorageConfig(); // Initial state
			
			// Media Library Integration for Audio Assets
			var mediaFrame;
			
			$(document).on('click', '.tts-select-media', function(e) {
				e.preventDefault();
				
				var $button = $(this);
				var $container = $button.closest('.tts-media-selector');
				var type = $container.data('type');
				
				// Create media frame
				mediaFrame = wp.media({
					title: wpTtsAdmin.mediaTitle,
					button: {
						text: wpTtsAdmin.mediaButton
					},
					library: {
						type: 'audio'
					},
					multiple: false
				});
				
				// Handle media selection
				mediaFrame.on('select', function() {
					var attachment = mediaFrame.state().get('selection').first().toJSON();
					
					// Update hidden input
					$container.find('.tts-media-id').val(attachment.id);
					
					// Update preview
					var $preview = $container.find('.tts-media-preview');
					var audioHtml = '<audio controls style="width: 100%; margin-bottom: 10px;">' +
						'<source src="' + attachment.url + '" type="' + attachment.mime + '">' +
						'Your browser does not support the audio element.' +
						'</audio>';
					
					$preview.find('audio').remove();
					$preview.prepend(audioHtml);
					$preview.find('.tts-media-title').text(attachment.title);
					$preview.show();
					
					// Show remove button
					$container.find('.tts-remove-media').show();
				});
				
				// Open media frame
				mediaFrame.open();
			});
			
			// Remove media
			$(document).on('click', '.tts-remove-media', function(e) {
				e.preventDefault();
				
				var $button = $(this);
				var $container = $button.closest('.tts-media-selector');
				
				// Clear hidden input
				$container.find('.tts-media-id').val('');
				
				// Hide preview
				$container.find('.tts-media-preview').hide();
				
				// Hide remove button
				$button.hide();
			});
		});
		</script>
		<?php
	}

	/**
	 * Render Google TTS fields
	 */
	private function renderGoogleTTSFields(): void {
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Credentials Path', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderGoogleCredentialsField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Voice', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderGoogleDefaultVoiceField();
		echo '</td>';
		echo '</tr>';
		echo '</table>';
	}

	/**
	 * Render OpenAI TTS fields
	 */
	private function renderOpenAITTSFields(): void {
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'API Key', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderOpenAIKeyField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Voice', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderOpenAIDefaultVoiceField();
		echo '</td>';
		echo '</tr>';
		echo '</table>';
	}

	/**
	 * Render ElevenLabs fields
	 */
	private function renderElevenLabsFields(): void {
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'API Key', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderElevenLabsKeyField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Voice', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderElevenLabsDefaultVoiceField();
		echo '</td>';
		echo '</tr>';
		echo '</table>';
	}

	/**
	 * Render Azure TTS fields
	 */
	private function renderAzureTTSFields(): void {
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Subscription Key', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAzureTTSSubscriptionKeyField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Region', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAzureTTSRegionField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Voice', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAzureTTSVoiceField();
		echo '</td>';
		echo '</tr>';
		echo '</table>';
	}

	/**
	 * Render Amazon Polly fields
	 */
	private function renderAmazonPollyFields(): void {
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Access Key', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAmazonPollyAccessKeyField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Secret Key', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAmazonPollySecretKeyField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Region', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAmazonPollyRegionField();
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Voice', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAmazonPollyVoiceField();
		echo '</td>';
		echo '</tr>';
		echo '</table>';
	}
	
	/**
	 * Render tools page
	 */
	public function renderToolsPage(): void {
		if ( ! $this->security->canUser( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'tts-sesolibre' ) );
		}
		
		$stats = $this->tts_service->getStats();
		$config = get_option( 'wp_tts_config', [] );
		
		// Only show providers that are actually configured and active
		$all_providers = ['google', 'openai', 'elevenlabs', 'cartesia', 'azure_tts', 'amazon_polly'];
		$enabled_providers = [];
		
		foreach ($all_providers as $provider) {
			$is_valid = $this->tts_service->validateProvider($provider);
			\WP_TTS\Utils\Logger::debugLog("[TTS Tools] Provider validation - $provider: " . ($is_valid ? 'VALID' : 'INVALID'));
			
			// Only show providers that are actually configured and working
			if ($is_valid) {
				$enabled_providers[] = $provider;
			}
		}
		
		
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'TTS Tools', 'tts-sesolibre' ) . '</h1>';
		
		// Show debug info if no providers are enabled
		if (empty($enabled_providers)) {
			echo '<div class="notice notice-warning"><p>';
			echo '<strong>' . esc_html__( 'Warning:', 'tts-sesolibre' ) . '</strong> ';
			echo esc_html__( 'No TTS providers are configured and enabled. Go to TTS Settings to configure at least one provider.', 'tts-sesolibre' );
			echo '</p></div>';
		}
		
		// Voice Preview Tool
		echo '<div class="card">';
		echo '<h2>' . esc_html__( 'Voice Preview', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Try different voices and providers before using them in your posts.', 'tts-sesolibre' ) . '</p>';
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row"><label for="preview_provider">' . esc_html__( 'Provider', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<select id="preview_provider" class="regular-text">';
		echo '<option value="">' . esc_html__( 'Select a provider', 'tts-sesolibre' ) . '</option>';
		foreach ($enabled_providers as $provider) {
			echo '<option value="' . esc_attr($provider) . '">' . esc_html(ucfirst($provider)) . '</option>';
		}
		echo '</select>';
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row"><label for="preview_voice">' . esc_html__( 'Voice', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<select id="preview_voice" class="regular-text" disabled>';
		echo '<option value="">' . esc_html__( 'Select a provider first', 'tts-sesolibre' ) . '</option>';
		echo '</select>';
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row"><label for="preview_text">' . esc_html__( 'Sample Text', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<textarea id="preview_text" rows="3" class="large-text" placeholder="' . esc_attr__( 'Enter text to preview…', 'tts-sesolibre' ) . '">' . esc_textarea('Hola, esta es una muestra de voz para probar el sistema de texto a voz.') . '</textarea>';
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row"></th>';
		echo '<td>';
		echo '<button type="button" class="button button-primary" id="generate_preview" disabled>';
		echo '<span class="dashicons dashicons-controls-play"></span> ' . esc_html__( 'Generate Preview', 'tts-sesolibre' );
		echo '</button>';
		echo '<div id="preview_result" style="margin-top: 15px; display: none;">';
		echo '<audio controls style="width: 100%;">';
		echo '<source id="preview_audio_source" src="" type="audio/mpeg">';
		echo esc_html__( 'Your browser does not support the audio element.', 'tts-sesolibre' );
		echo '</audio>';
		echo '</div>';
		echo '</td>';
		echo '</tr>';
		echo '</table>';
		echo '</div>';
		
		// Custom Text Generator
		echo '<div class="card">';
		echo '<h2>' . esc_html__( 'Custom Text Generator', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Generate audio from custom text with detailed settings.', 'tts-sesolibre' ) . '</p>';
		echo '<table class="form-table">';
		echo '<tr>';
		echo '<th scope="row"><label for="custom_provider">' . esc_html__( 'Provider', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<select id="custom_provider" class="regular-text">';
		echo '<option value="">' . esc_html__( 'Use default provider', 'tts-sesolibre' ) . '</option>';
		foreach ($enabled_providers as $provider) {
			echo '<option value="' . esc_attr($provider) . '">' . esc_html(ucfirst($provider)) . '</option>';
		}
		echo '</select>';
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row"><label for="custom_voice">' . esc_html__( 'Voice', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<select id="custom_voice" class="regular-text">';
		echo '<option value="">' . esc_html__( 'Use default voice', 'tts-sesolibre' ) . '</option>';
		echo '</select>';
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row"><label for="custom_text">' . esc_html__( 'Custom Text', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<textarea id="custom_text" rows="8" class="large-text" placeholder="' . esc_attr__( 'Enter your custom text here…', 'tts-sesolibre' ) . '"></textarea>';
		echo '<div class="wp-tts-text-stats" style="margin-top: 5px; font-size: 12px; color: #666;">';
		echo '<span id="custom_character_count">0</span> ' . esc_html__( 'characters', 'tts-sesolibre' );
		echo '<span style="margin: 0 10px;">|</span>';
		echo '<span id="custom_estimated_cost">$0.00</span> ' . esc_html__( 'estimated cost', 'tts-sesolibre' );
		echo '</div>';
		echo '</td>';
		echo '</tr>';
		echo '<tr>';
		echo '<th scope="row"></th>';
		echo '<td>';
		echo '<button type="button" class="button button-primary" id="generate_custom">';
		echo '<span class="dashicons dashicons-controls-play"></span> ' . esc_html__( 'Generate Audio', 'tts-sesolibre' );
		echo '</button>';
		echo '<div id="custom_generation_progress" style="display: none; margin-top: 15px;">';
		echo '<div style="width: 100%; height: 20px; background-color: #f0f0f0; border-radius: 10px; overflow: hidden;">';
		echo '<div id="custom_progress_fill" style="height: 100%; background-color: #0073aa; width: 0%; transition: width 0.3s ease;"></div>';
		echo '</div>';
		echo '<p style="margin: 5px 0 0 0; font-size: 12px; color: #666;" id="custom_progress_text">' . esc_html__( 'Preparing…', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		echo '<div id="custom_result" style="margin-top: 15px; display: none;">';
		echo '<audio controls style="width: 100%;">';
		echo '<source id="custom_audio_source" src="" type="audio/mpeg">';
		echo esc_html__( 'Your browser does not support the audio element.', 'tts-sesolibre' );
		echo '</audio>';
		echo '<p style="margin-top: 10px;">';
		echo '<a id="custom_download_link" href="#" download class="button button-secondary">' . esc_html__( 'Download Audio', 'tts-sesolibre' ) . '</a>';
		echo '</p>';
		echo '</div>';
		echo '</td>';
		echo '</tr>';
		echo '</table>';
		echo '</div>';
		
		// Text Editor for TTS
		echo '<div class="card">';
		echo '<h2>' . esc_html__( 'TTS Text Editor', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Extract and edit a post\'s content before generating its TTS audio. This lets you clean up the text, remove unwanted elements and make adjustments to improve the audio quality.', 'tts-sesolibre' ) . '</p>';
		
		echo '<table class="form-table">';
		
		// Post Selection
		echo '<tr>';
		echo '<th scope="row"><label for="editor_post_id">' . esc_html__( 'Select Post', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<input type="number" id="editor_post_id" min="1" placeholder="' . esc_attr__( 'Post ID', 'tts-sesolibre' ) . '" class="regular-text" />';
		echo '<button type="button" class="button" id="extract_content" style="margin-left: 10px;">';
		echo '<span class="dashicons dashicons-download"></span> ' . esc_html__( 'Extract Content', 'tts-sesolibre' );
		echo '</button>';
		echo '<p class="description">' . esc_html__( 'Enter the ID of the post whose content you want to extract and edit for TTS.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Text Editor
		echo '<tr id="editor_text_row" style="display: none;">';
		echo '<th scope="row"><label for="editor_text">' . esc_html__( 'Text to Edit', 'tts-sesolibre' ) . '</label></th>';
		echo '<td>';
		echo '<div class="wp-tts-editor-container">';
		echo '<div class="wp-tts-editor-toolbar">';
		echo '<button type="button" class="button button-small" id="editor_clean_text">';
		echo '<span class="dashicons dashicons-admin-tools"></span> ' . esc_html__( 'Clean Text', 'tts-sesolibre' );
		echo '</button>';
		echo '<button type="button" class="button button-small" id="editor_reset_text" style="margin-left: 5px;">';
		echo '<span class="dashicons dashicons-undo"></span> ' . esc_html__( 'Restore Original', 'tts-sesolibre' );
		echo '</button>';
		echo '<span class="wp-tts-editor-info" style="margin-left: 15px; font-size: 12px; color: #666;">';
		echo '<span id="editor_post_title"></span>';
		echo '</span>';
		echo '</div>';
		echo '<textarea id="editor_text" rows="15" class="large-text code" placeholder="' . esc_attr__( 'The content extracted from the post will appear here for editing…', 'tts-sesolibre' ) . '"></textarea>';
		echo '<div class="wp-tts-text-stats" style="margin-top: 5px; font-size: 12px; color: #666;">';
		echo '<span id="editor_character_count">0</span> ' . esc_html__( 'characters', 'tts-sesolibre' );
		echo '<span style="margin: 0 10px;">|</span>';
		echo '<span id="editor_word_count">0</span> ' . esc_html__( 'words', 'tts-sesolibre' );
		echo '<span style="margin: 0 10px;">|</span>';
		echo '<span id="editor_estimated_cost">$0.00</span> ' . esc_html__( 'estimated cost', 'tts-sesolibre' );
		echo '</div>';
		echo '<div id="editor_validation_message" class="notice" style="margin-top: 10px; display: none;"></div>';
		echo '</div>';
		echo '</td>';
		echo '</tr>';
		
		// Save and Generate Controls
		echo '<tr id="editor_controls_row" style="display: none;">';
		echo '<th scope="row">' . esc_html__( 'Actions', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		echo '<div class="wp-tts-editor-actions">';
		echo '<button type="button" class="button button-secondary" id="save_edited_text">';
		echo '<span class="dashicons dashicons-saved"></span> ' . esc_html__( 'Save Edited Text', 'tts-sesolibre' );
		echo '</button>';
		
		// Provider and Voice Selection for Editor
		echo '<div class="wp-tts-editor-generation" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd;">';
		echo '<h4>' . esc_html__( 'Generate Audio from Edited Text', 'tts-sesolibre' ) . '</h4>';
		echo '<div class="wp-tts-inline-controls" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">';
		
		// Provider select
		echo '<select id="editor_provider" class="regular-text">';
		echo '<option value="">' . esc_html__( 'Select Provider', 'tts-sesolibre' ) . '</option>';
		foreach ($enabled_providers as $provider) {
			echo '<option value="' . esc_attr($provider) . '">' . esc_html(ucfirst($provider)) . '</option>';
		}
		echo '</select>';
		
		// Voice select
		echo '<select id="editor_voice" class="regular-text">';
		echo '<option value="">' . esc_html__( 'Select Voice', 'tts-sesolibre' ) . '</option>';
		echo '</select>';
		
		// Generate button
		echo '<button type="button" class="button button-primary" id="generate_from_edited">';
		echo '<span class="dashicons dashicons-controls-play"></span> ' . esc_html__( 'Generate Audio', 'tts-sesolibre' );
		echo '</button>';
		
		echo '</div>';
		echo '</div>';
		
		echo '</div>';
		echo '</td>';
		echo '</tr>';
		
		// Audio Result
		echo '<tr id="editor_result_row" style="display: none;">';
		echo '<th scope="row">' . esc_html__( 'Generated Audio', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		echo '<div id="editor_result" class="wp-tts-audio-result">';
		echo '<audio controls style="width: 100%; margin-bottom: 10px;">';
		echo '<source id="editor_audio_source" src="" type="audio/mpeg">';
		echo esc_html__( 'Your browser does not support the audio element.', 'tts-sesolibre' );
		echo '</audio>';
		echo '<p><a id="editor_download_link" href="#" download class="button button-secondary">';
		echo '<span class="dashicons dashicons-download"></span> ' . esc_html__( 'Download Audio', 'tts-sesolibre' );
		echo '</a></p>';
		echo '</div>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
		
		// Service Statistics
		echo '<div class="card">';
		echo '<h2>' . esc_html__( 'Service Statistics', 'tts-sesolibre' ) . '</h2>';

		echo '<table class="wp-tts-stats-table" style="width: 100%; border-collapse: collapse;">';

		// Default Provider
		echo '<tr>';
		echo '<td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: 600; width: 40%;">' . esc_html__( 'Default Provider', 'tts-sesolibre' ) . '</td>';
		echo '<td style="padding: 8px; border-bottom: 1px solid #eee;">' . esc_html( ucfirst( str_replace( '_', ' ', $stats['default_provider'] ?? 'N/A' ) ) ) . '</td>';
		echo '</tr>';

		// Configured Providers
		echo '<tr>';
		echo '<td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: 600;">' . esc_html__( 'Configured Providers', 'tts-sesolibre' ) . '</td>';
		echo '<td style="padding: 8px; border-bottom: 1px solid #eee;">';
		if ( ! empty( $stats['configured_providers'] ) ) {
			$provider_names = array_map( function( $p ) {
				return '<span class="wp-tts-provider-badge" style="display: inline-block; background: #0073aa; color: #fff; padding: 2px 8px; border-radius: 3px; margin: 2px; font-size: 12px;">' . esc_html( ucfirst( str_replace( '_', ' ', $p ) ) ) . '</span>';
			}, $stats['configured_providers'] );
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content escaped in array_map above
			echo implode( ' ', $provider_names );
		} else {
			echo '<em>' . esc_html__( 'None configured', 'tts-sesolibre' ) . '</em>';
		}
		echo '</td>';
		echo '</tr>';

		// Cache Statistics
		if ( ! empty( $stats['cache_stats'] ) ) {
			$cache = $stats['cache_stats'];
			echo '<tr>';
			echo '<td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: 600;">' . esc_html__( 'Cached Files', 'tts-sesolibre' ) . '</td>';
			echo '<td style="padding: 8px; border-bottom: 1px solid #eee;">' . esc_html( $cache['total_files'] ?? 0 ) . '</td>';
			echo '</tr>';

			echo '<tr>';
			echo '<td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: 600;">' . esc_html__( 'Cache Size', 'tts-sesolibre' ) . '</td>';
			$cache_size = $cache['total_size'] ?? 0;
			if ( $cache_size > 1048576 ) {
				$size_display = number_format( $cache_size / 1048576, 2 ) . ' MB';
			} elseif ( $cache_size > 1024 ) {
				$size_display = number_format( $cache_size / 1024, 2 ) . ' KB';
			} else {
				$size_display = $cache_size . ' bytes';
			}
			echo '<td style="padding: 8px; border-bottom: 1px solid #eee;">' . esc_html( $size_display ) . '</td>';
			echo '</tr>';
		}

		// Posts with TTS Audio
		$posts_with_audio = get_posts( [
			'post_type' => 'any',
			'posts_per_page' => -1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to count posts with TTS audio
			'meta_query' => [
				[
					'key' => '_tts_audio_url',
					'compare' => 'EXISTS'
				]
			],
			'fields' => 'ids'
		] );

		echo '<tr>';
		echo '<td style="padding: 8px; border-bottom: 1px solid #eee; font-weight: 600;">' . esc_html__( 'Posts with TTS Audio', 'tts-sesolibre' ) . '</td>';
		echo '<td style="padding: 8px; border-bottom: 1px solid #eee;">' . count( $posts_with_audio ) . '</td>';
		echo '</tr>';

		// Round Robin Status
		echo '<tr>';
		echo '<td style="padding: 8px; font-weight: 600;">' . esc_html__( 'Round Robin', 'tts-sesolibre' ) . '</td>';
		$rr_status = ( $stats['round_robin_disabled'] ?? true )
			? '<span style="color: #666;">' . esc_html__( 'Disabled', 'tts-sesolibre' ) . '</span>'
			: '<span style="color: #46b450;">' . esc_html__( 'Enabled', 'tts-sesolibre' ) . '</span>';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content escaped above
		echo '<td style="padding: 8px;">' . $rr_status . '</td>';
		echo '</tr>';

		echo '</table>';
		echo '</div>';
		
		echo '</div>';
		
		// Add JavaScript for tools functionality
		echo '<script>';
		// Signal to admin.js that this page ships its own complete inline handlers
		// for the Tools controls, so admin.js must NOT bind duplicates (which caused
		// double AJAX generation and spurious error alerts). Set before parse so it
		// is defined ahead of admin.js's footer-loaded ready() callback.
		echo 'window.wpTtsToolsInline = true;';
		echo 'var ajaxurl = "' . esc_js( admin_url('admin-ajax.php') ) . '";';
		echo 'jQuery(document).ready(function($) {';
		
		// Preview functionality
		echo '$(\'#preview_provider\').on(\'change\', function() {';
		echo 'const provider = $(this).val();';
		echo 'const $voiceSelect = $(\'#preview_voice\');';
		echo 'if (!provider) {';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Select a provider first', 'tts-sesolibre' ) ) . '</option>\').prop(\'disabled\', true);';
		echo '$(\'#generate_preview\').prop(\'disabled\', true);';
		echo 'return;';
		echo '}';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Loading voices...', 'tts-sesolibre' ) ) . '</option>\');';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',' ;
		echo 'data: { action: \'tts_get_voices\', provider: provider, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'beforeSend: function() {';
		echo '},';
		echo 'success: function(response) {';
		echo 'if (response.success && response.data && response.data.voices) {';
		echo 'let options = \'<option value="">' . esc_js( __( 'Use default voice', 'tts-sesolibre' ) ) . '</option>\';';
		echo 'if (response.data.voices.length > 0) {';
		echo 'response.data.voices.forEach(function(voice) {';
		// Built via jQuery so voice names returned by provider APIs (which
		// may be user-defined, e.g. cloned voices) are escaped.
		echo 'options += $(\'<option>\').val(voice.id).text(voice.name + (voice.language ? \' (\' + voice.language + \')\' : \'\')).prop(\'outerHTML\');';
		echo '});';
		echo '} else {';
		echo 'options += \'<option value="">' . esc_js( __( 'No voices available', 'tts-sesolibre' ) ) . '</option>\';';
		echo '}';
		echo '$voiceSelect.html(options).prop(\'disabled\', false);';
		echo '$(\'#generate_preview\').prop(\'disabled\', false);';
		echo '} else {';
		echo 'console.error("[TTS Preview] AJAX Error - Invalid response structure:", response);';
		echo 'if (response.data && response.data.message) {';
		echo 'console.error("[TTS Preview] Error message:", response.data.message);';
		echo '}';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Error loading voices', 'tts-sesolibre' ) ) . '</option>\');';
		echo '$(\'#generate_preview\').prop(\'disabled\', true);';
		echo '}';
		echo '},';
		echo 'error: function(xhr, status, error) {';
		echo 'console.error("[TTS Preview] AJAX Call Failed:", {xhr: xhr, status: status, error: error});';
		echo 'console.error("[TTS Preview] Response text:", xhr.responseText);';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Connection error', 'tts-sesolibre' ) ) . '</option>\');';
		echo '$(\'#generate_preview\').prop(\'disabled\', true);';
		echo '}';
		echo '});';
		echo '});';
		
		// Generate preview
		echo '$(\'#generate_preview\').on(\'click\', function() {';
		echo 'const provider = $(\'#preview_provider\').val();';
		echo 'const voice = $(\'#preview_voice\').val();';
		echo 'const text = $(\'#preview_text\').val();';
		echo 'if (!text.trim()) {';
		echo 'alert(\''. esc_js( __( 'Please enter some text to preview', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'const $button = $(this);';
		echo 'const originalText = $button.html();';
		echo '$button.prop(\'disabled\', true).html(\'<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> '. esc_js( __( 'Generating…', 'tts-sesolibre' ) ) .'\');';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',' ;
		echo 'data: { action: \'tts_preview_voice\', provider: provider, voice: voice, text: text, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'success: function(response) {';
		echo 'if (response.success) {';
		echo '$(\'#preview_audio_source\').attr(\'src\', response.data.audio_url);';
		echo '$(\'#preview_result\').show();';
		echo '$(\'#preview_result audio\')[0].load();';
		echo '} else {';
		echo 'alert(response.data.message || \''. esc_js( __( 'Preview failed', 'tts-sesolibre' ) ) .'\');';
		echo '}';
		echo '},';
		echo 'error: function() { alert(\''. esc_js( __( 'Preview failed', 'tts-sesolibre' ) ) .'\'); },';
		echo 'complete: function() { $button.prop(\'disabled\', false).html(originalText); }';
		echo '});';
		echo '});';
		
		// Custom text functionality
		echo '$(\'#custom_provider\').on(\'change\', function() {';
		echo 'const provider = $(this).val();';
		echo 'const $voiceSelect = $(\'#custom_voice\');';
		echo 'if (!provider) {';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Use default voice', 'tts-sesolibre' ) ) . '</option>\');';
		echo 'return;';
		echo '}';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Loading voices...', 'tts-sesolibre' ) ) . '</option>\');';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',' ;
		echo 'data: { action: \'tts_get_voices\', provider: provider, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'beforeSend: function() {';
		echo '},';
		echo 'success: function(response) {';
		echo 'if (response.success && response.data && response.data.voices) {';
		echo 'let options = \'<option value="">' . esc_js( __( 'Use default voice', 'tts-sesolibre' ) ) . '</option>\';';
		echo 'if (response.data.voices.length > 0) {';
		echo 'response.data.voices.forEach(function(voice) {';
		// Built via jQuery so voice names returned by provider APIs (which
		// may be user-defined, e.g. cloned voices) are escaped.
		echo 'options += $(\'<option>\').val(voice.id).text(voice.name + (voice.language ? \' (\' + voice.language + \')\' : \'\')).prop(\'outerHTML\');';
		echo '});';
		echo '} else {';
		echo 'options += \'<option value="">' . esc_js( __( 'No voices available', 'tts-sesolibre' ) ) . '</option>\';';
		echo '}';
		echo '$voiceSelect.html(options).prop(\'disabled\', false);';
		echo '} else {';
		echo 'console.error("[TTS Custom] AJAX Error - Invalid response structure:", response);';
		echo 'if (response.data && response.data.message) {';
		echo 'console.error("[TTS Custom] Error message:", response.data.message);';
		echo '}';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Error loading voices', 'tts-sesolibre' ) ) . '</option>\');';
		echo '}';
		echo '},';
		echo 'error: function(xhr, status, error) {';
		echo 'console.error("[TTS Custom] AJAX Call Failed:", {xhr: xhr, status: status, error: error});';
		echo 'console.error("[TTS Custom] Response text:", xhr.responseText);';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Connection error', 'tts-sesolibre' ) ) . '</option>\');';
		echo '}';
		echo '});';
		echo '});';
		
		// Character count and cost estimation
		echo '$(\'#custom_text\').on(\'input\', function() {';
		echo 'const text = $(this).val();';
		echo 'const charCount = text.length;';
		echo 'const estimatedCost = (charCount / 1000000 * 15).toFixed(4);';
		echo '$(\'#custom_character_count\').text(charCount.toLocaleString());';
		echo '$(\'#custom_estimated_cost\').text(\'$\' + estimatedCost);';
		echo '});';
		
		// Generate custom audio
		echo '$(\'#generate_custom\').on(\'click\', function() {';
		echo 'const provider = $(\'#custom_provider\').val();';
		echo 'const voice = $(\'#custom_voice\').val();';
		echo 'const text = $(\'#custom_text\').val();';
		echo 'if (!text.trim()) {';
		echo 'alert(\''. esc_js( __( 'Please enter some text to generate', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'const $button = $(this);';
		echo 'const originalText = $button.html();';
		echo '$button.prop(\'disabled\', true);';
		echo '$(\'#custom_generation_progress\').show();';
		echo 'let progress = 0;';
		echo 'const progressInterval = setInterval(function() {';
		echo 'progress += Math.random() * 20;';
		echo 'if (progress > 90) progress = 90;';
		echo '$(\'#custom_progress_fill\').css(\'width\', progress + \'%\');';
		echo '}, 500);';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',' ;
		echo 'data: { action: \'tts_generate_custom\', provider: provider, voice: voice, text: text, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'beforeSend: function() {';
		echo '},';
		echo 'success: function(response) {';
		echo 'clearInterval(progressInterval);';
		echo '$(\'#custom_progress_fill\').css(\'width\', \'100%\');';
		echo 'if (response.success) {';
		echo 'setTimeout(function() {';
		echo '$(\'#custom_audio_source\').attr(\'src\', response.data.audio_url);';
		echo '$(\'#custom_download_link\').attr(\'href\', response.data.audio_url);';
		echo '$(\'#custom_result\').show();';
		echo '$(\'#custom_result audio\')[0].load();';
		echo '$(\'#custom_generation_progress\').hide();';
		echo '}, 1000);';
		echo '} else {';
		echo 'console.error("[TTS Custom Generate] Generation failed:", response);';
		echo 'const errorMsg = response.data ? response.data.message : \''. esc_js( __( 'Generation failed', 'tts-sesolibre' ) ) .'\';';
		echo 'alert(errorMsg);';
		echo '$(\'#custom_generation_progress\').hide();';
		echo '}';
		echo '},';
		echo 'error: function(xhr, status, error) {';
		echo 'console.error("[TTS Custom Generate] AJAX Error:", {xhr: xhr, status: status, error: error});';
		echo 'console.error("[TTS Custom Generate] Response text:", xhr.responseText);';
		echo 'clearInterval(progressInterval);';
		echo 'alert(\''. esc_js( __( 'Generation failed', 'tts-sesolibre' ) ) .'\');';
		echo '$(\'#custom_generation_progress\').hide();';
		echo '},';
		echo 'complete: function() { $button.prop(\'disabled\', false).html(originalText); }';
		echo '});';
		echo '});';
		
		// Text Editor functionality
		echo '// Text Editor Functionality';
		echo 'let originalExtractedText = "";';
		echo 'let currentPostId = 0;';
		
		// Extract content functionality
		echo '$(\'#extract_content\').on(\'click\', function() {';
		echo 'const postId = parseInt($(\'#editor_post_id\').val());';
		echo 'if (!postId || postId < 1) {';
		echo 'alert(\''. esc_js( __( 'Please enter a valid post ID', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'currentPostId = postId;';
		echo 'const $button = $(this);';
		echo 'const originalText = $button.html();';
		echo '$button.prop(\'disabled\', true).html(\'<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> '. esc_js( __( 'Extracting…', 'tts-sesolibre' ) ) .'\');';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',';
		echo 'data: { action: \'tts_extract_post_content\', post_id: postId, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'success: function(response) {';
		echo 'if (response.success) {';
		echo 'originalExtractedText = response.data.text;';
		echo '$(\'#editor_text\').val(response.data.text);';
		echo '$(\'#editor_post_title\').text(\'Post: \' + response.data.post_title);';
		echo 'updateEditorStats();';
		echo 'showValidationMessage(response.data.validation);';
		echo '$(\'#editor_text_row, #editor_controls_row\').show();';
		echo '} else {';
		echo 'alert(response.data.message || \''. esc_js( __( 'Error extracting content', 'tts-sesolibre' ) ) .'\');';
		echo '}';
		echo '},';
		echo 'error: function() {';
		echo 'alert(\''. esc_js( __( 'Connection error while extracting content', 'tts-sesolibre' ) ) .'\');';
		echo '},';
		echo 'complete: function() {';
		echo '$button.prop(\'disabled\', false).html(originalText);';
		echo '}';
		echo '});';
		echo '});';
		
		// Text editing functionality
		echo '$(\'#editor_text\').on(\'input\', function() {';
		echo 'updateEditorStats();';
		echo '});';
		
		// Clean text functionality
		echo '$("#editor_clean_text").on("click", function() {';
		echo 'let text = $("#editor_text").val();';
		echo 'text = text.replace(/\\s+/g, " ");'; // Multiple spaces
		echo 'text = text.replace(/\\[\\s*\\]/g, "");'; // Empty brackets
		echo 'text = text.replace(/\\(\\s*\\)/g, "");'; // Empty parentheses
		echo 'text = text.trim();';
		echo '$("#editor_text").val(text);';
		echo 'updateEditorStats();';
		echo '});';
		
		// Reset text functionality
		echo '$(\'#editor_reset_text\').on(\'click\', function() {';
		echo 'if (originalExtractedText && confirm(\''. esc_js( __( 'Are you sure you want to restore the original text? All edits will be lost.', 'tts-sesolibre' ) ) .'\')) {';
		echo '$(\'#editor_text\').val(originalExtractedText);';
		echo 'updateEditorStats();';
		echo '}';
		echo '});';
		
		// Provider change for editor
		echo '$(\'#editor_provider\').on(\'change\', function() {';
		echo 'const provider = $(this).val();';
		echo 'const $voiceSelect = $(\'#editor_voice\');';
		echo 'if (!provider) {';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Select Voice', 'tts-sesolibre' ) ) . '</option>\');';
		echo 'return;';
		echo '}';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Loading voices...', 'tts-sesolibre' ) ) . '</option>\');';
		echo 'loadVoicesForProvider(provider, $voiceSelect);';
		echo '});';
		
		// Save edited text
		echo '$(\'#save_edited_text\').on(\'click\', function() {';
		echo 'if (!currentPostId) {';
		echo 'alert(\''. esc_js( __( 'Please extract a post\'s content first', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'const text = $(\'#editor_text\').val().trim();';
		echo 'if (!text) {';
		echo 'alert(\''. esc_js( __( 'The text cannot be empty', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'const $button = $(this);';
		echo 'const originalText = $button.html();';
		echo '$button.prop(\'disabled\', true).html(\'<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> '. esc_js( __( 'Saving…', 'tts-sesolibre' ) ) .'\');';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',';
		echo 'data: { action: \'tts_save_edited_text\', post_id: currentPostId, text: text, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'success: function(response) {';
		echo 'if (response.success) {';
		echo 'alert(response.data.message);';
		echo '} else {';
		echo 'alert(response.data.message || \''. esc_js( __( 'Error saving text', 'tts-sesolibre' ) ) .'\');';
		echo '}';
		echo '},';
		echo 'error: function() {';
		echo 'alert(\''. esc_js( __( 'Connection error while saving text', 'tts-sesolibre' ) ) .'\');';
		echo '},';
		echo 'complete: function() {';
		echo '$button.prop(\'disabled\', false).html(originalText);';
		echo '}';
		echo '});';
		echo '});';
		
		// Generate from edited text
		echo '$(\'#generate_from_edited\').on(\'click\', function() {';
		echo 'if (!currentPostId) {';
		echo 'alert(\''. esc_js( __( 'Please extract a post\'s content first', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'const provider = $(\'#editor_provider\').val();';
		echo 'const voice = $(\'#editor_voice\').val();';
		echo 'const text = $(\'#editor_text\').val().trim();';
		echo 'if (!text) {';
		echo 'alert(\''. esc_js( __( 'The text cannot be empty', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'if (!provider) {';
		echo 'alert(\''. esc_js( __( 'Please select a provider', 'tts-sesolibre' ) ) .'\');';
		echo 'return;';
		echo '}';
		echo 'const $button = $(this);';
		echo 'const originalText = $button.html();';
		echo '$button.prop(\'disabled\', true).html(\'<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> '. esc_js( __( 'Generating…', 'tts-sesolibre' ) ) .'\');';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',';
		echo 'data: { action: \'tts_generate_from_edited\', post_id: currentPostId, provider: provider, voice: voice, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'success: function(response) {';
		echo 'if (response.success) {';
		echo '$(\'#editor_audio_source\').attr(\'src\', response.data.audio_url);';
		echo '$(\'#editor_download_link\').attr(\'href\', response.data.audio_url);';
		echo '$(\'#editor_result_row\').show();';
		echo '$(\'#editor_result audio\')[0].load();';
		echo 'alert(response.data.message);';
		echo '} else {';
		echo 'alert(response.data.message || \''. esc_js( __( 'Error generating audio', 'tts-sesolibre' ) ) .'\');';
		echo '}';
		echo '},';
		echo 'error: function() {';
		echo 'alert(\''. esc_js( __( 'Connection error while generating audio', 'tts-sesolibre' ) ) .'\');';
		echo '},';
		echo 'complete: function() {';
		echo '$button.prop(\'disabled\', false).html(originalText);';
		echo '}';
		echo '});';
		echo '});';
		
		// Helper functions for editor
		echo 'function updateEditorStats() {';
		echo 'const text = $(\'#editor_text\').val();';
		echo 'const charCount = text.length;';
		echo 'const wordCount = text.trim() ? text.trim().split(/\\s+/).length : 0;';
		echo 'const estimatedCost = (charCount / 1000000 * 15).toFixed(4);';
		echo '$(\'#editor_character_count\').text(charCount.toLocaleString());';
		echo '$(\'#editor_word_count\').text(wordCount.toLocaleString());';
		echo '$(\'#editor_estimated_cost\').text(\'$\' + estimatedCost);';
		echo '}';
		
		echo 'function showValidationMessage(validation) {';
		echo 'const $message = $(\'#editor_validation_message\');';
		echo 'if (validation.valid) {';
		echo '$message.removeClass(\'notice-error\').addClass(\'notice-success\').html(\'<p>✓ \' + validation.message + \'</p>\').show();';
		echo '} else {';
		echo '$message.removeClass(\'notice-success\').addClass(\'notice-error\').html(\'<p>⚠ \' + validation.message + \'</p>\').show();';
		echo '}';
		echo '}';
		
		echo 'function loadVoicesForProvider(provider, $voiceSelect) {';
		echo '$.ajax({';
		echo 'url: ajaxurl,';
		echo 'type: \'POST\',';
		echo 'data: { action: \'tts_get_voices\', provider: provider, nonce: \''. esc_js( wp_create_nonce('wp_tts_admin') ) .'\' },';
		echo 'success: function(response) {';
		echo 'if (response.success && response.data && response.data.voices) {';
		echo 'let options = \'<option value="">' . esc_js( __( 'Use default voice', 'tts-sesolibre' ) ) . '</option>\';';
		echo 'if (response.data.voices.length > 0) {';
		echo 'response.data.voices.forEach(function(voice) {';
		// Built via jQuery so voice names returned by provider APIs (which
		// may be user-defined, e.g. cloned voices) are escaped.
		echo 'options += $(\'<option>\').val(voice.id).text(voice.name + (voice.language ? \' (\' + voice.language + \')\' : \'\')).prop(\'outerHTML\');';
		echo '});';
		echo '} else {';
		echo 'options += \'<option value="">' . esc_js( __( 'No voices available', 'tts-sesolibre' ) ) . '</option>\';';
		echo '}';
		echo '$voiceSelect.html(options).prop(\'disabled\', false);';
		echo '} else {';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Error loading voices', 'tts-sesolibre' ) ) . '</option>\');';
		echo '}';
		echo '},';
		echo 'error: function() {';
		echo '$voiceSelect.html(\'<option value="">' . esc_js( __( 'Connection error', 'tts-sesolibre' ) ) . '</option>\');';
		echo '}';
		echo '});';
		echo '}';
		
		echo '});';
		echo '</script>';
		
		// Add CSS
		echo '<style>';
		echo '@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }';
		echo '.wp-tts-text-stats { margin-top: 5px; font-size: 12px; color: #666; }';
		echo '.wp-tts-editor-container { max-width: 100%; }';
		echo '.wp-tts-editor-toolbar { margin-bottom: 10px; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; }';
		echo '.wp-tts-editor-toolbar .button { margin-right: 5px; }';
		echo '.wp-tts-editor-info { color: #666; font-style: italic; }';
		echo '.wp-tts-editor-actions { padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; }';
		echo '.wp-tts-editor-generation { margin-top: 15px; padding-top: 15px; border-top: 1px solid #ddd; }';
		echo '.wp-tts-inline-controls { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }';
		echo '.wp-tts-inline-controls select, .wp-tts-inline-controls button { margin: 5px 0; }';
		echo '.wp-tts-audio-result { padding: 15px; background: #f0f8ff; border: 1px solid #cce7ff; border-radius: 4px; }';
		echo '#editor_text { font-family: Monaco, Menlo, "Ubuntu Mono", monospace; line-height: 1.6; }';
		echo '.notice-success { border-left-color: #46b450; background-color: #ecf7ed; }';
		echo '.notice-error { border-left-color: #dc3232; background-color: #fef7f7; }';
		echo '.notice p { margin: 10px; }';
		echo '</style>';
	}
	
	/**
	 * Render providers section
	 */
	public function renderProvidersSection(): void {
		echo '<p>' . esc_html__( 'Configure your TTS providers below.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render storage section
	 */
	public function renderStorageSection(): void {
		echo '<p>' . esc_html__( 'Configure audio storage.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render OpenAI API Key field
	 */
	public function renderOpenAIKeyField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['providers']['openai']['api_key'] ?? '';
		$enabled = $config['providers']['openai']['enabled'] ?? false;
		
		echo '<div class="tts-provider-field">';
		echo '<input type="hidden" name="wp_tts_config[providers][openai][enabled]" value="0" />';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[providers][openai][enabled]" value="1" ' . checked( $enabled, true, false ) . ' class="tts-provider-toggle" data-provider="openai" />';
		echo ' ' . esc_html__( 'Enable OpenAI TTS', 'tts-sesolibre' );
		echo '</label>';
		echo '<div class="tts-provider-config" style="margin-top: 10px; ' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<input type="password" name="wp_tts_config[providers][openai][api_key]" value="' . esc_attr( $value ) . '" class="regular-text" ' . ( $enabled ? '' : 'disabled' ) . ' />';
		echo '<p class="description">' . esc_html__( 'Enter your OpenAI API key for TTS.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		echo '</div>';
	}
	
	/**
	 * Render Cartesia fields
	 */
	private function renderCartesiaFields(): void {
		$config   = get_option( 'wp_tts_config', [] );
		$cartesia = $config['providers']['cartesia'] ?? [];
		$enabled  = ! empty( $cartesia['enabled'] );
		$disabled = $enabled ? '' : ' disabled';
		$opacity  = $enabled ? '' : 'opacity: 0.5;';

		echo '<table class="form-table">';

		// API key + enable toggle.
		echo '<tr><th scope="row">' . esc_html__( 'API Key', 'tts-sesolibre' ) . '</th><td>';
		echo '<div class="tts-provider-field">';
		echo '<input type="hidden" name="wp_tts_config[providers][cartesia][enabled]" value="0" />';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[providers][cartesia][enabled]" value="1" ' . checked( $enabled, true, false ) . ' class="tts-provider-toggle" data-provider="cartesia" />';
		echo ' ' . esc_html__( 'Enable Cartesia TTS', 'tts-sesolibre' );
		echo '</label>';
		echo '<div class="tts-provider-config" style="margin-top: 10px; ' . esc_attr( $opacity ) . '">';
		echo '<input type="password" name="wp_tts_config[providers][cartesia][api_key]" value="' . esc_attr( $cartesia['api_key'] ?? '' ) . '" class="regular-text" autocomplete="off"' . $disabled . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant attribute.
		echo '<p class="description">' . wp_kses(
			sprintf(
				/* translators: %s: Cartesia dashboard URL */
				__( 'Cartesia API key (starts with <code>sk_car_</code>). Get it at <a href="%s" target="_blank" rel="noopener noreferrer">play.cartesia.ai</a>.', 'tts-sesolibre' ),
				'https://play.cartesia.ai/keys'
			),
			[ 'code' => [], 'a' => [ 'href' => [], 'target' => [], 'rel' => [] ] ]
		) . '</p>';
		echo '</div></div>';
		echo '</td></tr>';

		// Default voice: list from the API when a key is saved, free-text ID otherwise.
		echo '<tr><th scope="row">' . esc_html__( 'Default Voice', 'tts-sesolibre' ) . '</th><td>';
		echo '<div class="tts-provider-config" style="' . esc_attr( $opacity ) . '">';
		$current = $cartesia['default_voice'] ?? '';
		$voices  = [];
		if ( ! empty( $cartesia['api_key'] ) ) {
			$voices = $this->tts_service->getAvailableVoices( 'cartesia' );
		}
		if ( ! empty( $voices ) ) {
			echo '<select name="wp_tts_config[providers][cartesia][default_voice]"' . $disabled . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant attribute.
			echo '<option value="">' . esc_html__( '— First available voice —', 'tts-sesolibre' ) . '</option>';
			$found = false;
			foreach ( $voices as $voice ) {
				$found = $found || $voice['id'] === $current;
				$label = $voice['name'] . ( ! empty( $voice['language'] ) ? ' (' . $voice['language'] . ')' : '' ) . ( ! empty( $voice['is_owner'] ) ? ' ★' : '' );
				echo '<option value="' . esc_attr( $voice['id'] ) . '"' . selected( $current, $voice['id'], false ) . '>' . esc_html( $label ) . '</option>';
			}
			if ( $current && ! $found ) {
				echo '<option value="' . esc_attr( $current ) . '" selected>' . esc_html( $current ) . '</option>';
			}
			echo '</select>';
			echo '<p class="description">' . esc_html__( 'Voices in the configured language. ★ = your account\'s own (cloned) voices. The list is refreshed every 12 hours.', 'tts-sesolibre' ) . '</p>';
		} else {
			echo '<input type="text" name="wp_tts_config[providers][cartesia][default_voice]" value="' . esc_attr( $current ) . '" class="regular-text" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"' . $disabled . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant attribute.
			echo '<p class="description">' . esc_html__( 'Cartesia voice ID. Save the API key first to choose from the voice list.', 'tts-sesolibre' ) . '</p>';
		}
		echo '</div>';
		echo '</td></tr>';

		// Model.
		$model = $cartesia['model'] ?? \WP_TTS\Providers\CartesiaProvider::DEFAULT_MODEL;
		echo '<tr><th scope="row">' . esc_html__( 'Model', 'tts-sesolibre' ) . '</th><td>';
		echo '<div class="tts-provider-config" style="' . esc_attr( $opacity ) . '">';
		echo '<select name="wp_tts_config[providers][cartesia][model]"' . $disabled . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant attribute.
		foreach ( \WP_TTS\Providers\CartesiaProvider::getModels() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $model, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '</div>';
		echo '</td></tr>';

		// Language.
		$language  = $cartesia['language'] ?? 'es';
		$languages = [
			'es'    => __( 'Spanish (auto)', 'tts-sesolibre' ),
			'es-MX' => __( 'Spanish (Mexico)', 'tts-sesolibre' ),
			'es-ES' => __( 'Spanish (Spain)', 'tts-sesolibre' ),
			'es-US' => __( 'Spanish (US)', 'tts-sesolibre' ),
			'en'    => __( 'English', 'tts-sesolibre' ),
		];
		echo '<tr><th scope="row">' . esc_html__( 'Language', 'tts-sesolibre' ) . '</th><td>';
		echo '<div class="tts-provider-config" style="' . esc_attr( $opacity ) . '">';
		echo '<select name="wp_tts_config[providers][cartesia][language]"' . $disabled . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant attribute.
		foreach ( $languages as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $language, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '</div>';
		echo '</td></tr>';

		// Speed.
		$speed = $cartesia['speed'] ?? '1.0';
		echo '<tr><th scope="row">' . esc_html__( 'Speed', 'tts-sesolibre' ) . '</th><td>';
		echo '<div class="tts-provider-config" style="' . esc_attr( $opacity ) . '">';
		echo '<input type="number" name="wp_tts_config[providers][cartesia][speed]" value="' . esc_attr( $speed ) . '" min="0.6" max="1.5" step="0.05" class="small-text"' . $disabled . ' />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant attribute.
		echo '<p class="description">' . esc_html__( 'Between 0.6 and 1.5 (1.0 = normal).', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		echo '</td></tr>';

		echo '</table>';
	}

	/**
	 * Render ElevenLabs API Key field
	 */
	public function renderElevenLabsKeyField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['providers']['elevenlabs']['api_key'] ?? '';
		$enabled = $config['providers']['elevenlabs']['enabled'] ?? false;
		
		echo '<div class="tts-provider-field">';
		echo '<input type="hidden" name="wp_tts_config[providers][elevenlabs][enabled]" value="0" />';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[providers][elevenlabs][enabled]" value="1" ' . checked( $enabled, true, false ) . ' class="tts-provider-toggle" data-provider="elevenlabs" />';
		echo ' ' . esc_html__( 'Enable ElevenLabs TTS', 'tts-sesolibre' );
		echo '</label>';
		echo '<div class="tts-provider-config" style="margin-top: 10px; ' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<input type="password" name="wp_tts_config[providers][elevenlabs][api_key]" value="' . esc_attr( $value ) . '" class="regular-text" ' . ( $enabled ? '' : 'disabled' ) . ' />';
		echo '<p class="description">' . esc_html__( 'Enter your ElevenLabs API key for TTS.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		echo '</div>';
	}
	
	/**
	 * Render Google Credentials field
	 */
	public function renderGoogleCredentialsField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['providers']['google']['credentials_path'] ?? '';
		$enabled = $config['providers']['google']['enabled'] ?? false;
		
		echo '<div class="tts-provider-field">';
		echo '<input type="hidden" name="wp_tts_config[providers][google][enabled]" value="0" />';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[providers][google][enabled]" value="1" ' . checked( $enabled, true, false ) . ' class="tts-provider-toggle" data-provider="google" />';
		echo ' ' . esc_html__( 'Enable Google Cloud TTS', 'tts-sesolibre' );
		echo '</label>';
		echo '<div class="tts-provider-config" style="margin-top: 10px; ' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<input type="text" name="wp_tts_config[providers][google][credentials_path]" value="' . esc_attr( $value ) . '" class="regular-text" ' . ( $enabled ? '' : 'disabled' ) . ' />';
		echo '<p class="description">' . esc_html__( 'Path to the Google Cloud service-account JSON file.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		echo '</div>';
	}
/**
	 * Render Amazon Polly Access Key field
	 */
	public function renderAmazonPollyAccessKeyField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['providers']['amazon_polly']['access_key'] ?? '';
		$enabled = $config['providers']['amazon_polly']['enabled'] ?? false;
		
		echo '<div class="tts-provider-field">';
		echo '<input type="hidden" name="wp_tts_config[providers][amazon_polly][enabled]" value="0" />';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[providers][amazon_polly][enabled]" value="1" ' . checked( $enabled, true, false ) . ' class="tts-provider-toggle" data-provider="amazon_polly" />';
		echo ' ' . esc_html__( 'Enable Amazon Polly TTS', 'tts-sesolibre' );
		echo '</label>';
		echo '<div class="tts-provider-config" style="margin-top: 10px; ' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<label>' . esc_html__( 'AWS Access Key ID:', 'tts-sesolibre' ) . '</label><br>';
		echo '<input type="password" name="wp_tts_config[providers][amazon_polly][access_key]" value="' . esc_attr( $value ) . '" class="regular-text" ' . ( $enabled ? '' : 'disabled' ) . ' />';
		echo '<p class="description">' . esc_html__( 'Enter your AWS Access Key ID for Amazon Polly.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		echo '</div>';
	}
	
	/**
	 * Render Amazon Polly Secret Key field
	 */
	public function renderAmazonPollySecretKeyField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['providers']['amazon_polly']['secret_key'] ?? '';
		$enabled = $config['providers']['amazon_polly']['enabled'] ?? false;
		
		echo '<div class="tts-provider-config" style="' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<label>' . esc_html__( 'AWS Secret Access Key:', 'tts-sesolibre' ) . '</label><br>';
		echo '<input type="password" name="wp_tts_config[providers][amazon_polly][secret_key]" value="' . esc_attr( $value ) . '" class="regular-text" ' . ( $enabled ? '' : 'disabled' ) . ' />';
		echo '<p class="description">' . esc_html__( 'Enter your AWS Secret Access Key for Amazon Polly.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
	}
	
	/**
	 * Render Amazon Polly Region field
	 */
	public function renderAmazonPollyRegionField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['providers']['amazon_polly']['region'] ?? 'us-east-1';
		$enabled = $config['providers']['amazon_polly']['enabled'] ?? false;
		$regions = [
			'us-east-1' => 'US East (N. Virginia)',
			'us-west-2' => 'US West (Oregon)',
			'eu-west-1' => 'Europe (Ireland)',
			'ap-southeast-2' => 'Asia Pacific (Sydney)',
			'ap-northeast-1' => 'Asia Pacific (Tokyo)',
		];
		
		echo '<div class="tts-provider-config" style="' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<label>' . esc_html__( 'AWS Region:', 'tts-sesolibre' ) . '</label><br>';
		echo '<select name="wp_tts_config[providers][amazon_polly][region]" ' . ( $enabled ? '' : 'disabled' ) . '>';
		foreach ( $regions as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the AWS region for Amazon Polly.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
	}
	
	/**
	 * Render Amazon Polly Voice field
	 */
	public function renderAmazonPollyVoiceField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['providers']['amazon_polly']['voice'] ?? 'Joanna';
		$voices = [
			'Joanna' => 'Joanna (Female, US English)',
			'Matthew' => 'Matthew (Male, US English)',
			'Ivy' => 'Ivy (Female Child, US English)',
			'Justin' => 'Justin (Male Child, US English)',
			'Kendra' => 'Kendra (Female, US English)',
			'Kimberly' => 'Kimberly (Female, US English)',
			'Salli' => 'Salli (Female, US English)',
			'Joey' => 'Joey (Male, US English)',
			'Conchita' => 'Conchita (Female, Spanish)',
			'Enrique' => 'Enrique (Male, Spanish)',
			'Lucia' => 'Lucia (Female, Spanish)',
			'Mia' => 'Mia (Female, Mexican Spanish)',
		];
		
		echo '<select name="wp_tts_config[providers][amazon_polly][voice]">';
		foreach ( $voices as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the default voice for Amazon Polly.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render Default Provider field
	 */
	public function renderDefaultProviderField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['default_provider'] ?? 'openai';
		$providers = [
			'openai' => 'OpenAI',
			'elevenlabs' => 'ElevenLabs',
			'cartesia' => 'Cartesia',
			'google' => 'Google Cloud',
			'amazon_polly' => 'Amazon Polly',
			'azure_tts' => 'Microsoft Azure TTS'
		];
		
		echo '<select name="wp_tts_config[default_provider]">';
		foreach ( $providers as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the default TTS provider to use.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render Storage Provider field
	 */
	public function renderStorageProviderField(): void {
		$current = $this->config->get( 'defaults.default_storage', 'local' );
		$providers = [
			'local' => 'Local Storage',
			's3' => 'Amazon S3',
			'gcs' => 'Google Cloud Storage',
			'buzzsprout' => 'Buzzsprout'
		];
		
		echo '<select name="wp_tts_config[defaults][default_storage]">';
		foreach ( $providers as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select where to store generated audio files.', 'tts-sesolibre' ) . '</p>';
	}

	/**
	 * Render Buzzsprout Enabled field
	 */
	public function renderBuzzsproutEnabledField(): void {
		$enabled = $this->config->get( 'storage.buzzsprout.enabled', false );
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[storage][buzzsprout][enabled]" value="1" ' . checked( $enabled, true, false ) . ' />';
		echo ' ' . esc_html__( 'Enable Buzzsprout storage', 'tts-sesolibre' );
		echo '</label>';
	}

	/**
	 * Render Buzzsprout API Token field
	 */
	public function renderBuzzsproutApiTokenField(): void {
		$value = $this->config->get( 'storage.buzzsprout.api_token', '' );
		echo '<input type="password" name="wp_tts_config[storage][buzzsprout][api_token]" value="' . esc_attr( $value ) . '" class="regular-text" />';
		echo '<p class="description">' . esc_html__( 'Enter your Buzzsprout API token for audio storage.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render Buzzsprout Podcast ID field
	 */
	public function renderBuzzsproutPodcastIdField(): void {
		$value = $this->config->get( 'storage.buzzsprout.podcast_id', '' );
		echo '<input type="text" name="wp_tts_config[storage][buzzsprout][podcast_id]" value="' . esc_attr( $value ) . '" class="regular-text" />';
		echo '<p class="description">' . esc_html__( 'Enter the Buzzsprout podcast ID where audio files will be stored.', 'tts-sesolibre' ) . '</p>';
	}

	/**
	 * Render Buzzsprout Auto Publish field
	 */
	public function renderBuzzsproutAutoPublishField(): void {
		$enabled = $this->config->get( 'storage.buzzsprout.auto_publish', false );
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[storage][buzzsprout][auto_publish]" value="1" ' . checked( $enabled, true, false ) . ' />';
		echo ' ' . esc_html__( 'Publish episodes automatically', 'tts-sesolibre' );
		echo '</label>';
	}

	/**
	 * Render Buzzsprout Private field
	 */
	public function renderBuzzsproutPrivateField(): void {
		$enabled = $this->config->get( 'storage.buzzsprout.make_private', false );
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[storage][buzzsprout][make_private]" value="1" ' . checked( $enabled, true, false ) . ' />';
		echo ' ' . esc_html__( 'Keep episodes as private', 'tts-sesolibre' );
		echo '</label>';
	}

	/**
	 * Render Buzzsprout Tags field
	 */
	public function renderBuzzsproutTagsField(): void {
		$value = $this->config->get( 'storage.buzzsprout.default_tags', 'tts,generated' );
		echo '<input type="text" name="wp_tts_config[storage][buzzsprout][default_tags]" value="' . esc_attr( $value ) . '" class="regular-text" />';
	}

	/**
	 * Render Buzzsprout Include Link field
	 */
	public function renderBuzzsproutIncludeLinkField(): void {
		$enabled = $this->config->get( 'storage.buzzsprout.include_link', true );
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[storage][buzzsprout][include_link]" value="1" ' . checked( $enabled, true, false ) . ' />';
		echo ' ' . esc_html__( 'Include a link to the post in the description', 'tts-sesolibre' );
		echo '</label>';
	}

	/**
	 * Render S3 Enabled field
	 */
	public function renderS3EnabledField(): void {
		$enabled = $this->config->get( 'storage.s3.enabled', false );
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[storage][s3][enabled]" value="1" ' . checked( $enabled, true, false ) . ' />';
		echo ' ' . esc_html__( 'Enable Amazon S3 storage', 'tts-sesolibre' );
		echo '</label>';
	}

	/**
	 * Render S3 Access Key field
	 */
	public function renderS3AccessKeyField(): void {
		$value = $this->config->get( 'storage.s3.access_key', '' );
		echo '<input type="text" name="wp_tts_config[storage][s3][access_key]" value="' . esc_attr( $value ) . '" class="regular-text" />';
	}

	/**
	 * Render S3 Secret Key field
	 */
	public function renderS3SecretKeyField(): void {
		$value = $this->config->get( 'storage.s3.secret_key', '' );
		echo '<input type="password" name="wp_tts_config[storage][s3][secret_key]" value="' . esc_attr( $value ) . '" class="regular-text" />';
	}

	/**
	 * Render S3 Bucket field
	 */
	public function renderS3BucketField(): void {
		$value = $this->config->get( 'storage.s3.bucket', '' );
		echo '<input type="text" name="wp_tts_config[storage][s3][bucket]" value="' . esc_attr( $value ) . '" class="regular-text" />';
	}

	/**
	 * Render S3 Region field
	 */
	public function renderS3RegionField(): void {
		$value = $this->config->get( 'storage.s3.region', 'us-east-1' );
		$regions = [
			'us-east-1' => 'US East (N. Virginia)',
			'us-east-2' => 'US East (Ohio)',
			'us-west-1' => 'US West (N. California)',
			'us-west-2' => 'US West (Oregon)',
			'eu-west-1' => 'Europe (Ireland)',
			'eu-central-1' => 'Europe (Frankfurt)',
			'ap-southeast-1' => 'Asia Pacific (Singapore)',
		];
		
		echo '<select name="wp_tts_config[storage][s3][region]">';
		foreach ( $regions as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $value, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}
	
	/**
	 * Render Azure TTS Subscription Key field
	 */
	public function renderAzureTTSSubscriptionKeyField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['providers']['azure_tts']['subscription_key'] ?? '';
		$enabled = $config['providers']['azure_tts']['enabled'] ?? false;
		
		echo '<div class="tts-provider-field">';
		echo '<input type="hidden" name="wp_tts_config[providers][azure_tts][enabled]" value="0" />';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[providers][azure_tts][enabled]" value="1" ' . checked( $enabled, true, false ) . ' class="tts-provider-toggle" data-provider="azure_tts" />';
		echo ' ' . esc_html__( 'Enable Azure TTS', 'tts-sesolibre' );
		echo '</label>';
		echo '<div class="tts-provider-config" style="margin-top: 10px; ' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<label>' . esc_html__( 'Subscription Key:', 'tts-sesolibre' ) . '</label><br>';
		echo '<input type="password" name="wp_tts_config[providers][azure_tts][subscription_key]" value="' . esc_attr( $value ) . '" class="regular-text" ' . ( $enabled ? '' : 'disabled' ) . ' />';
		echo '<p class="description">' . esc_html__( 'Enter your Azure Cognitive Services subscription key for TTS.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		echo '</div>';
	}
	
	/**
	 * Render Azure TTS Region field
	 */
	public function renderAzureTTSRegionField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['providers']['azure_tts']['region'] ?? 'eastus';
		$enabled = $config['providers']['azure_tts']['enabled'] ?? false;
		$regions = [
			'eastus' => 'East US',
			'eastus2' => 'East US 2',
			'westus' => 'West US',
			'westus2' => 'West US 2',
			'centralus' => 'Central US',
			'northcentralus' => 'North Central US',
			'southcentralus' => 'South Central US',
			'westcentralus' => 'West Central US',
			'canadacentral' => 'Canada Central',
			'brazilsouth' => 'Brazil South',
			'northeurope' => 'North Europe',
			'westeurope' => 'West Europe',
			'uksouth' => 'UK South',
			'ukwest' => 'UK West',
			'francecentral' => 'France Central',
			'germanywestcentral' => 'Germany West Central',
			'switzerlandnorth' => 'Switzerland North',
			'norwayeast' => 'Norway East',
			'southeastasia' => 'Southeast Asia',
			'eastasia' => 'East Asia',
			'australiaeast' => 'Australia East',
			'japaneast' => 'Japan East',
			'japanwest' => 'Japan West',
			'koreacentral' => 'Korea Central',
			'southafricanorth' => 'South Africa North',
			'centralindia' => 'Central India',
			'southindia' => 'South India',
			'westindia' => 'West India',
		];
		
		echo '<div class="tts-provider-config" style="' . ( $enabled ? '' : 'opacity: 0.5;' ) . '">';
		echo '<label>' . esc_html__( 'Azure Region:', 'tts-sesolibre' ) . '</label><br>';
		echo '<select name="wp_tts_config[providers][azure_tts][region]" ' . ( $enabled ? '' : 'disabled' ) . '>';
		foreach ( $regions as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the Azure region for TTS.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
	}
	
	/**
	 * Render Azure TTS Voice field
	 */
	public function renderAzureTTSVoiceField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['providers']['azure_tts']['default_voice'] ?? 'es-MX-DaliaNeural';
		$voices = [
			'es-MX-DaliaNeural' => 'Dalia (Mexican Spanish Female)',
			'es-MX-JorgeNeural' => 'Jorge (Mexican Spanish Male)',
			'es-MX-BeatrizNeural' => 'Beatriz (Mexican Spanish Female)',
			'es-MX-CandelaNeural' => 'Candela (Mexican Spanish Female)',
			'es-MX-CecilioNeural' => 'Cecilio (Mexican Spanish Male)',
			'es-ES-ElviraNeural' => 'Elvira (Spanish Female)',
			'es-ES-AlvaroNeural' => 'Alvaro (Spanish Male)',
			'es-ES-AbrilNeural' => 'Abril (Spanish Female)',
			'es-ES-ArnauNeural' => 'Arnau (Spanish Male)',
			'en-US-AriaNeural' => 'Aria (English US Female)',
			'en-US-DavisNeural' => 'Davis (English US Male)',
			'en-US-AmberNeural' => 'Amber (English US Female)',
			'en-US-AnaNeural' => 'Ana (English US Female)',
			'en-US-BrandonNeural' => 'Brandon (English US Male)',
			'en-GB-SoniaNeural' => 'Sonia (English UK Female)',
			'en-GB-RyanNeural' => 'Ryan (English UK Male)',
			'en-GB-LibbyNeural' => 'Libby (English UK Female)',
		];
		
		echo '<select name="wp_tts_config[providers][azure_tts][default_voice]">';
		foreach ( $voices as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the default voice for Azure TTS.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render Google Default Voice field
	 */
	public function renderGoogleDefaultVoiceField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['providers']['google']['default_voice'] ?? 'es-MX-Wavenet-A';
		$voices = [
			'es-MX-Wavenet-A' => 'Wavenet A (Mexican Spanish Female)',
			'es-MX-Wavenet-B' => 'Wavenet B (Mexican Spanish Male)',
			'es-ES-Wavenet-A' => 'Wavenet A (Spanish Female)',
			'es-ES-Wavenet-B' => 'Wavenet B (Spanish Male)',
			'es-ES-Wavenet-C' => 'Wavenet C (Spanish Female)',
			'es-ES-Wavenet-D' => 'Wavenet D (Spanish Female)',
			'en-US-Wavenet-A' => 'Wavenet A (English US Female)',
			'en-US-Wavenet-B' => 'Wavenet B (English US Male)',
			'en-US-Wavenet-C' => 'Wavenet C (English US Female)',
			'en-US-Wavenet-D' => 'Wavenet D (English US Male)',
		];
		
		echo '<select name="wp_tts_config[providers][google][default_voice]">';
		foreach ( $voices as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the default voice for Google Cloud TTS.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render OpenAI Default Voice field
	 */
	public function renderOpenAIDefaultVoiceField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['providers']['openai']['default_voice'] ?? 'alloy';
		$voices = [
			'alloy' => 'Alloy (Neutral)',
			'echo' => 'Echo (Male)',
			'fable' => 'Fable (British Male)',
			'onyx' => 'Onyx (Male)',
			'nova' => 'Nova (Female)',
			'shimmer' => 'Shimmer (Female)',
		];
		
		echo '<select name="wp_tts_config[providers][openai][default_voice]">';
		foreach ( $voices as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the default voice for OpenAI TTS.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render ElevenLabs Default Voice field
	 */
	public function renderElevenLabsDefaultVoiceField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$current = $config['providers']['elevenlabs']['default_voice'] ?? 'EXAVITQu4vr4xnSDxMaL';
		$voices = [
			'EXAVITQu4vr4xnSDxMaL' => 'Bella (Spanish Female)',
			'pNInz6obpgDQGcFmaJgB' => 'Adam (Spanish Male)',
			'TxGEqnHWrfWFTfGW9XjX' => 'Josh (Spanish Male)',
			'VR6AewLTigWG4xSOukaG' => 'Arnold (Spanish Male)',
			'MF3mGyEYCl7XYWbV9V6O' => 'Elli (Spanish Female)',
			'XrExE9yKIg1WjnnlVkGX' => 'Matilda (Spanish Female)',
			'ErXwobaYiN019PkySvjV' => 'Antoni (Spanish Male)',
			'21m00Tcm4TlvDq8ikWAM' => 'Rachel (English Female)',
		];
		
		echo '<select name="wp_tts_config[providers][elevenlabs][default_voice]">';
		foreach ( $voices as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $current, $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Select the default voice for ElevenLabs TTS.', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render Cache Duration field
	 */
	public function renderCacheDurationField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['cache']['duration'] ?? 24;
		echo '<input type="number" name="wp_tts_config[cache][duration]" value="' . esc_attr( $value ) . '" min="1" max="8760" class="small-text" />';
		echo '<p class="description">' . esc_html__( 'How long to keep audio files in the cache (1-8760 hours).', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Render Max Cache Size field
	 */
	public function renderMaxCacheSizeField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$value = $config['cache']['max_size'] ?? 100;
		echo '<input type="number" name="wp_tts_config[cache][max_size]" value="' . esc_attr( $value ) . '" min="10" max="10000" class="small-text" />';
		echo '<p class="description">' . esc_html__( 'Maximum cache size in megabytes (10-10000 MB).', 'tts-sesolibre' ) . '</p>';
	}
	
	/**
	 * Handle AJAX request from TTS Tools page to generate test audio.
	 * This is different from validating a provider's connection.
	 */
	public function handleTestProvider(): void {
		// Check nonce (wpTtsAdmin.nonce is 'wp_tts_admin')
		if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wp_tts_admin' ) ) {
			wp_send_json_error( [
				'message' => __( 'Security check failed (nonce).', 'tts-sesolibre' ),
				'debug_info' => [
					'nonce_received' => isset($_POST['nonce']) ? 'yes' : 'no',
					'expected_action' => 'wp_tts_admin'
				]
			], 403 );
			return;
		}

		// Check permissions
		if ( ! $this->security->canUser( 'manage_options' ) ) {
			wp_send_json_error( [
				'message' => __( 'Insufficient permissions.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		$text_to_generate = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';
		
		if ( empty( $text_to_generate ) ) {
			wp_send_json_error( [
				'message' => __( 'No text was provided for TTS generation.', 'tts-sesolibre' ),
				'error_details' => 'Text input was empty.'
			] );
			return;
		}

		$this->config->getLogger()->info('[AdminInterface::handleTestProvider] Received request to generate test audio.', ['text_length' => strlen($text_to_generate)]);

		try {
			// For a general test from TTS Tools, we don't specify a provider or voice in $options.
			// TTSService::generateAudio will use its internal logic (e.g., round-robin or a global default).
			$options = [
				'source' => 'tts_tools_test_button' // For logging/tracking
			];
			$result = $this->tts_service->generateAudio( $text_to_generate, $options );

			if ( $result && isset($result['success']) && $result['success'] && ! empty( $result['audio_url'] ) ) {
				$this->config->getLogger()->info('[AdminInterface::handleTestProvider] Test audio generated successfully.', ['audio_url' => $result['audio_url'], 'provider' => $result['provider'] ?? 'N/A']);
				wp_send_json_success( [
					'message'   => __( 'Test audio generated successfully.', 'tts-sesolibre' ),
					'audio_url' => $result['audio_url'],
					'provider'  => $result['provider'] ?? 'N/A',
				] );
			} else {
				$error_message = isset($result['message']) && !empty($result['message']) ? $result['message'] : __( 'Test audio generation failed. TTSService returned no success or audio URL.', 'tts-sesolibre' );
				$this->config->getLogger()->error('[AdminInterface::handleTestProvider] TTS generation failed or returned invalid result.', ['result_from_service' => $result]);
				
				$error_details = '';
				if ( isset($result['error_code']) && $result['error_code'] === 'NO_PROVIDERS_CONFIGURED' ) {
					$error_details = __( 'No TTS providers are configured. Go to Settings > TTS Settings to configure at least one provider (OpenAI, Google Cloud, ElevenLabs, Cartesia, Amazon Polly or Azure TTS).', 'tts-sesolibre' );
				} else {
					$error_details = 'Provider attempted: ' . ($result['provider'] ?? 'Unknown') . '. Check plugin logs for more details from TTSService.';
				}
				
				wp_send_json_error( [
					'message' => $error_message,
					'error_details' => $error_details,
					'error_code' => $result['error_code'] ?? 'UNKNOWN_ERROR',
					'available_providers' => $result['available_providers'] ?? null
				] );
			}
		} catch ( \Exception $e ) {
			$this->config->getLogger()->error( '[AdminInterface::handleTestProvider] Exception during test audio generation.', [ 'error' => $e->getMessage(), 'trace' => $e->getTraceAsString() ] );
			wp_send_json_error( [
				'message' => __( 'An exception occurred while generating the test audio.', 'tts-sesolibre' ),
				'error_details' => $e->getMessage(),
			] );
		}
	}
	
	/**
	 * Handle get voices AJAX request
	 */
	public function handleGetVoices(): void {
		if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wp_tts_admin' ) ) {
			wp_send_json_error( [
				'message' => __( 'Security check failed.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		// Check permissions
		if ( ! $this->security->canUser( 'manage_options' ) ) {
			wp_send_json_error( [
				'message' => __( 'Insufficient permissions.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		$provider = isset($_POST['provider']) ? $this->security->sanitizeText( sanitize_text_field(wp_unslash($_POST['provider'])) ) : '';
		
		// Add comprehensive debugging
		
		// Validate provider name
		$valid_providers = ['google', 'openai', 'elevenlabs', 'cartesia', 'azure_tts', 'amazon_polly'];
		if ( !in_array($provider, $valid_providers) ) {
			wp_send_json_error( [
				'message' => 'Invalid provider: ' . $provider,
				'provider' => $provider,
				'valid_providers' => $valid_providers,
				'debug' => 'Invalid provider in AdminInterface::handleGetVoices'
			] );
			return;
		}
		
		try {
			$voices = $this->tts_service->getAvailableVoices( $provider );
			
			
			wp_send_json_success( [
				'provider' => $provider,
				'voices' => $voices,
				'count' => count($voices),
				'debug' => 'Success from AdminInterface::handleGetVoices',
				'timestamp' => current_time('mysql')
			] );
			
		} catch ( \Exception $e ) {
			// Server paths / line numbers stay in the log, not in the response.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				\WP_TTS\Utils\Logger::debugLog( '[WP_TTS] Failed to load voices for ' . $provider . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() );
			}

			wp_send_json_error( [
				'message' => 'Failed to load voices: ' . $e->getMessage(),
				'provider' => $provider,
			] );
		}
	}
	
	/**
	 * Handle voice preview AJAX request
	 */
	public function handlePreviewVoice(): void {
		if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wp_tts_admin' ) ) {
			wp_send_json_error( [
				'message' => __( 'Security check failed.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		// Check permissions
		if ( ! $this->security->canUser( 'manage_options' ) ) {
			wp_send_json_error( [
				'message' => __( 'Insufficient permissions.', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$provider = isset($_POST['provider']) ? $this->security->sanitizeText( sanitize_text_field(wp_unslash($_POST['provider'])) ) : '';
		$voice = isset($_POST['voice']) ? $this->security->sanitizeText( sanitize_text_field(wp_unslash($_POST['voice'])) ) : '';
		$text = isset($_POST['text']) ? $this->security->sanitizeTextForTTS( sanitize_textarea_field(wp_unslash($_POST['text'])) ) : '';

		if ( empty( $text ) ) {
			$text = __( 'This is a voice preview sample.', 'tts-sesolibre' );
		}

		try {
			$result = $this->tts_service->generatePreview( $text, $provider, $voice );

			if ( $result && isset($result->url) && ! empty($result->url) ) {
				wp_send_json_success( [
					'audio_url' => $result->url,
					'provider' => $provider,
					'duration' => $result->duration ?? 0,
					'message' => __( 'Preview generated successfully', 'tts-sesolibre' ),
				] );
			} else {
				wp_send_json_error( [
					'message' => __( 'Preview generation failed - no audio URL was returned', 'tts-sesolibre' ),
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Preview generation failed', 'tts-sesolibre' ),
				'error' => $e->getMessage(),
			] );
		}
	}

	/**
	 * Handle custom audio generation
	 */
	public function handleGenerateCustom(): void {
		if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wp_tts_admin' ) ) {
			wp_send_json_error( [
				'message' => __( 'Security check failed.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		// Check permissions
		if ( ! $this->security->canUser( 'manage_options' ) ) {
			wp_send_json_error( [
				'message' => __( 'Insufficient permissions.', 'tts-sesolibre' )
			], 403 );
			return;
		}

		$provider = isset($_POST['provider']) ? $this->security->sanitizeText( sanitize_text_field(wp_unslash($_POST['provider'])) ) : '';
		$voice = isset($_POST['voice']) ? $this->security->sanitizeText( sanitize_text_field(wp_unslash($_POST['voice'])) ) : '';
		$text = isset($_POST['text']) ? $this->security->sanitizeTextForTTS( sanitize_textarea_field(wp_unslash($_POST['text'])) ) : '';

		if ( empty( $text ) ) {
			wp_send_json_error( [
				'message' => __( 'Text is required', 'tts-sesolibre' ),
			] );
			return;
		}

		try {
			$options = [
				'provider' => $provider,
				'voice' => $voice,
				'custom' => true,
			];

			$result = $this->tts_service->generateAudio( $text, $options );

			if ( $result && $result['success'] ) {
				wp_send_json_success( [
					'audio_url' => $result['audio_url'],
					'provider' => $result['provider'] ?? $provider,
					'message' => __( 'Audio generated successfully', 'tts-sesolibre' ),
				] );
			} else {
				wp_send_json_error( [
					'message' => $result['message'] ?? __( 'Generation failed', 'tts-sesolibre' ),
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Generation failed', 'tts-sesolibre' ),
				'error' => $e->getMessage(),
			] );
		}
	}

	/**
	 * Render Audio Assets tab
	 */
	private function renderAudioAssetsTab( array $config ): void {
		echo '<div class="tts-tab-content">';
		echo '<h2>' . esc_html__( 'Audio Asset Settings', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Set default intro and outro audio files for TTS recordings. They are added before and after the main content.', 'tts-sesolibre' ) . '</p>';
		
		echo '<div class="tts-audio-assets-section">';
		echo '<h3>' . esc_html__( 'Default Audio Assets', 'tts-sesolibre' ) . '</h3>';
		echo '<table class="form-table">';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Intro Audio', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderDefaultIntroField();
		echo '<p class="description">' . esc_html__( 'Select the default intro audio file added at the beginning of TTS recordings.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Background Music', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderDefaultBackgroundField();
		echo '<p class="description">' . esc_html__( 'Select the default background music played during TTS recordings.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Default Outro Audio', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderDefaultOutroField();
		echo '<p class="description">' . esc_html__( 'Select the default outro audio file added at the end of TTS recordings.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render audio assets section description
	 */
	public function renderAudioAssetsSection(): void {
		echo '<p>' . esc_html__( 'Set intro and outro audio files for your TTS recordings.', 'tts-sesolibre' ) . '</p>';
	}

	/**
	 * Render Default Intro field
	 */
	public function renderDefaultIntroField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$intro_id = $config['audio_assets']['default_intro'] ?? '';
		$intro_url = '';
		$intro_title = '';
		
		if ( $intro_id ) {
			$intro_url = wp_get_attachment_url( $intro_id );
			$intro_title = get_the_title( $intro_id );
		}
		
		echo '<div class="tts-media-selector" data-type="intro">';
		echo '<input type="hidden" name="wp_tts_config[audio_assets][default_intro]" value="' . esc_attr( $intro_id ) . '" class="tts-media-id" />';
		
		echo '<div class="tts-media-preview" style="' . ( $intro_id ? '' : 'display: none;' ) . '">';
		if ( $intro_url ) {
			echo '<audio controls style="width: 100%; margin-bottom: 10px;">';
			echo '<source src="' . esc_url( $intro_url ) . '" type="audio/mpeg">';
			echo esc_html__( 'Your browser does not support the audio element.', 'tts-sesolibre' );
			echo '</audio>';
		}
		echo '<p class="tts-media-title">' . esc_html( $intro_title ) . '</p>';
		echo '</div>';
		
		echo '<div class="tts-media-buttons">';
		echo '<button type="button" class="button tts-select-media">' . esc_html__( 'Select Intro Audio', 'tts-sesolibre' ) . '</button>';
		echo '<button type="button" class="button tts-remove-media" style="' . ( $intro_id ? '' : 'display: none;' ) . '">' . esc_html__( 'Remove', 'tts-sesolibre' ) . '</button>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render Default Background field
	 */
	public function renderDefaultBackgroundField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$background_id = $config['audio_assets']['default_background'] ?? '';
		$background_volume = $config['audio_assets']['background_volume'] ?? 0.3;
		$background_url = '';
		$background_title = '';
		
		if ( $background_id ) {
			$background_url = wp_get_attachment_url( $background_id );
			$background_title = get_the_title( $background_id );
		}
		
		echo '<div class="tts-media-selector" data-type="background">';
		echo '<input type="hidden" name="wp_tts_config[audio_assets][default_background]" value="' . esc_attr( $background_id ) . '" class="tts-media-id" />';
		
		echo '<div class="tts-media-preview" style="' . ( $background_id ? '' : 'display: none;' ) . '">';
		if ( $background_url ) {
			echo '<audio controls style="width: 100%; margin-bottom: 10px;">';
			echo '<source src="' . esc_url( $background_url ) . '" type="audio/mpeg">';
			echo esc_html__( 'Your browser does not support the audio element.', 'tts-sesolibre' );
			echo '</audio>';
		}
		echo '<p class="tts-media-title">' . esc_html( $background_title ) . '</p>';
		echo '</div>';
		
		echo '<div class="tts-media-buttons">';
		echo '<button type="button" class="button tts-select-media">' . esc_html__( 'Select Background Music', 'tts-sesolibre' ) . '</button>';
		echo '<button type="button" class="button tts-remove-media" style="' . ( $background_id ? '' : 'display: none;' ) . '">' . esc_html__( 'Remove', 'tts-sesolibre' ) . '</button>';
		echo '</div>';
		
		// Background Volume Control
		echo '<div style="margin-top: 15px;">';
		echo '<label>' . esc_html__( 'Default Volume:', 'tts-sesolibre' ) . '</label>';
		echo '<input type="range" name="wp_tts_config[audio_assets][background_volume]" ';
		echo 'value="' . esc_attr( $background_volume ) . '" ';
		echo 'min="0" max="1" step="0.1" style="width: 150px; margin-left: 10px;">';
		echo '<span class="volume-display">' . esc_html( $background_volume ) . '</span>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Render Default Outro field
	 */
	public function renderDefaultOutroField(): void {
		$config = get_option( 'wp_tts_config', [] );
		$outro_id = $config['audio_assets']['default_outro'] ?? '';
		$outro_url = '';
		$outro_title = '';
		
		if ( $outro_id ) {
			$outro_url = wp_get_attachment_url( $outro_id );
			$outro_title = get_the_title( $outro_id );
		}
		
		echo '<div class="tts-media-selector" data-type="outro">';
		echo '<input type="hidden" name="wp_tts_config[audio_assets][default_outro]" value="' . esc_attr( $outro_id ) . '" class="tts-media-id" />';
		
		echo '<div class="tts-media-preview" style="' . ( $outro_id ? '' : 'display: none;' ) . '">';
		if ( $outro_url ) {
			echo '<audio controls style="width: 100%; margin-bottom: 10px;">';
			echo '<source src="' . esc_url( $outro_url ) . '" type="audio/mpeg">';
			echo esc_html__( 'Your browser does not support the audio element.', 'tts-sesolibre' );
			echo '</audio>';
		}
		echo '<p class="tts-media-title">' . esc_html( $outro_title ) . '</p>';
		echo '</div>';
		
		echo '<div class="tts-media-buttons">';
		echo '<button type="button" class="button tts-select-media">' . esc_html__( 'Select Outro Audio', 'tts-sesolibre' ) . '</button>';
		echo '<button type="button" class="button tts-remove-media" style="' . ( $outro_id ? '' : 'display: none;' ) . '">' . esc_html__( 'Remove', 'tts-sesolibre' ) . '</button>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Handle auto-save for audio assets (intro/outro)
	 */
	public function handleAutoSaveAudioAsset(): void {
		if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wp_tts_auto_save' ) ) {
			wp_send_json_error( [
				'message' => __( 'Security check failed.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
		$asset_type = isset($_POST['asset_type']) ? sanitize_text_field(wp_unslash($_POST['asset_type'])) : '';
		$attachment_id = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : 0;
		
		if ( ! $post_id || ! in_array($asset_type, ['intro_audio', 'outro_audio', 'background_audio', 'custom_audio']) ) {
			wp_send_json_error( [
				'message' => __( 'Invalid parameters.', 'tts-sesolibre' )
			] );
			return;
		}
		
		// Check permissions
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [
				'message' => __( 'Insufficient permissions.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		try {
			// Get existing TTS data
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				$tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData($post_id);
				
				// Update audio assets
				if ( ! isset($tts_data['audio_assets']) ) {
					$tts_data['audio_assets'] = [];
				}
				
				$tts_data['audio_assets'][$asset_type] = $attachment_id ?: '';
				$tts_data['updated_at'] = current_time('mysql');
				
				// Save updated data
				\WP_TTS\Utils\TTSMetaManager::saveTTSData($post_id, $tts_data);
				
				wp_send_json_success( [
					'message' => sprintf(
						/* translators: %s: audio asset type (intro, outro, background) */
						__( '%s audio updated successfully.', 'tts-sesolibre' ),
						ucfirst($asset_type)
					),
					'asset_type' => $asset_type,
					'attachment_id' => $attachment_id
				] );
			} else {
				wp_send_json_error( [
					'message' => __( 'TTS meta manager not available.', 'tts-sesolibre' )
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Could not save the audio asset.', 'tts-sesolibre' ),
				'error' => $e->getMessage()
			] );
		}
	}

	/**
	 * Render Auto-Generate tab
	 */
	private function renderAutoGenerateTab( array $config ): void {
		echo '<div class="tts-tab-content">';
		echo '<h2>' . esc_html__( 'Automatic Audio Generation', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Configure automatic audio generation when new posts are published in specific categories.', 'tts-sesolibre' ) . '</p>';

		$auto_generate = $config['auto_generate'] ?? [];
		$enabled = $auto_generate['enabled'] ?? false;
		$categories = array_map( 'intval', (array) ( $auto_generate['categories'] ?? [] ) );
		$post_types = $auto_generate['post_types'] ?? ['post'];
		$on_publish_only = $auto_generate['on_publish_only'] ?? true;

		// Marker so sanitizeSettings() processes this section even when every
		// checkbox is unchecked (otherwise disabling the last option is impossible)
		echo '<input type="hidden" name="wp_tts_config[auto_generate][_submitted]" value="1" />';

		echo '<table class="form-table">';

		// Enable Auto-Generation
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Enable Auto-Generation', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[auto_generate][enabled]" value="1" ' . checked( $enabled, true, false ) . ' />';
		echo ' ' . esc_html__( 'Automatically generate audio when posts are published in the selected categories', 'tts-sesolibre' );
		echo '</label>';
		echo '<p class="description">' . esc_html__( 'When enabled, the plugin generates the audio automatically using the default settings.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		// Categories Selection
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Auto-Generation Categories', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderCategoriesCheckboxes( $categories );
		echo '<p class="description">' . esc_html__( 'Select the categories that trigger automatic audio generation. Posts in these categories get their audio generated when published.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		// Post Types Selection
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Post Types', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPostTypesCheckboxes( $post_types );
		echo '<p class="description">' . esc_html__( 'Select the post types that support auto-generation.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		// Only on Publish (not on update)
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Only on Publish', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[auto_generate][on_publish_only]" value="1" ' . checked( $on_publish_only, true, false ) . ' />';
		echo ' ' . esc_html__( 'Only generate audio when the post is first published (not on update)', 'tts-sesolibre' );
		echo '</label>';
		echo '<p class="description">' . esc_html__( 'If disabled, the audio is regenerated every time the post is updated.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';

		echo '</table>';

		// Information box
		echo '<div style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px;">';
		echo '<strong>' . esc_html__( 'Important:', 'tts-sesolibre' ) . '</strong><br>';
		echo esc_html__( 'Automatic generation will use:', 'tts-sesolibre' ) . '<br>';
		echo '• ' . esc_html__( 'The default TTS provider set in the Defaults tab', 'tts-sesolibre' ) . '<br>';
		echo '• ' . esc_html__( 'The default voice of the selected provider', 'tts-sesolibre' ) . '<br>';
		echo '• ' . esc_html__( 'The default audio assets (intro/outro/background)', 'tts-sesolibre' ) . '<br>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * Render categories checkboxes for auto-generation
	 */
	private function renderCategoriesCheckboxes( array $selected_categories ): void {
		$categories = get_categories( [
			'hide_empty' => false,
			'orderby' => 'name',
			'order' => 'ASC'
		] );

		if ( empty( $categories ) ) {
			echo '<p>' . esc_html__( 'No categories available.', 'tts-sesolibre' ) . '</p>';
			return;
		}

		echo '<div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #fff;">';

		foreach ( $categories as $category ) {
			$checked = in_array( (int) $category->term_id, $selected_categories, true ) ? 'checked' : '';
			echo '<label style="display: block; margin-bottom: 5px;">';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $checked is hardcoded 'checked' or empty string
			echo '<input type="checkbox" name="wp_tts_config[auto_generate][categories][]" value="' . esc_attr( $category->term_id ) . '" ' . $checked . ' />';
			echo ' ' . esc_html( $category->name );
			echo ' <span style="color: #666;">(' . esc_html( $category->count ) . ' ' . esc_html__( 'posts', 'tts-sesolibre' ) . ')</span>';
			echo '</label>';
		}

		echo '</div>';
	}

	/**
	 * Render post types checkboxes for auto-generation
	 */
	private function renderPostTypesCheckboxes( array $selected_types ): void {
		$post_types = get_post_types( [ 'public' => true ], 'objects' );

		// Exclude media/attachments
		unset( $post_types['attachment'] );

		echo '<div style="display: flex; flex-wrap: wrap; gap: 15px;">';

		foreach ( $post_types as $post_type ) {
			$checked = in_array( $post_type->name, $selected_types, true ) ? 'checked' : '';
			echo '<label style="display: inline-flex; align-items: center;">';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $checked is hardcoded 'checked' or empty string
			echo '<input type="checkbox" name="wp_tts_config[auto_generate][post_types][]" value="' . esc_attr( $post_type->name ) . '" ' . $checked . ' />';
			echo ' ' . esc_html( $post_type->labels->singular_name );
			echo '</label>';
		}

		echo '</div>';
	}

	/**
	 * Render hidden fields for other tabs to preserve their data
	 *
	 * @param array  $config Current configuration
	 * @param string $active_tab Currently active tab
	 */
	private function renderHiddenFieldsForOtherTabs( array $config, string $active_tab ): void {
		// Preserve data from all tabs except the active one
		$tabs_to_preserve = [];
		
		$all_tabs = ['defaults', 'providers', 'storage', 'audio_assets', 'player', 'auto_generate'];
		$tabs_to_preserve = array_diff( $all_tabs, [ $active_tab ] );
		
		foreach ( $tabs_to_preserve as $tab ) {
			$this->renderHiddenFieldsForTab( $config, $tab );
		}
	}

	/**
	 * Render hidden fields for a specific tab
	 *
	 * @param array  $config Current configuration
	 * @param string $tab Tab name
	 */
	private function renderHiddenFieldsForTab( array $config, string $tab ): void {
		switch ( $tab ) {
			case 'defaults':
				$this->renderHiddenDefaultsFields( $config );
				break;
			case 'providers':
				$this->renderHiddenProvidersFields( $config );
				break;
			case 'storage':
				$this->renderHiddenStorageFields( $config );
				break;
			case 'audio_assets':
				$this->renderHiddenAudioAssetsFields( $config );
				break;
			case 'auto_generate':
				$this->renderHiddenAutoGenerateFields( $config );
				break;
		}
	}

	/**
	 * Render hidden fields for auto-generate tab
	 *
	 * Reproduces the current auto-generate state so saving any other tab
	 * does not wipe these settings. Unchecked booleans are simply omitted:
	 * sanitizeSettings() only processes the section when the '_submitted'
	 * marker is present, so omitting everything leaves the saved values.
	 */
	private function renderHiddenAutoGenerateFields( array $config ): void {
		$auto_generate = $config['auto_generate'] ?? [];

		echo '<input type="hidden" name="wp_tts_config[auto_generate][_submitted]" value="1" />';

		if ( ! empty( $auto_generate['enabled'] ) ) {
			echo '<input type="hidden" name="wp_tts_config[auto_generate][enabled]" value="1" />';
		}
		if ( ! empty( $auto_generate['on_publish_only'] ) ) {
			echo '<input type="hidden" name="wp_tts_config[auto_generate][on_publish_only]" value="1" />';
		}

		foreach ( (array) ( $auto_generate['categories'] ?? [] ) as $category_id ) {
			echo '<input type="hidden" name="wp_tts_config[auto_generate][categories][]" value="' . esc_attr( $category_id ) . '" />';
		}

		foreach ( (array) ( $auto_generate['post_types'] ?? [ 'post' ] ) as $post_type ) {
			echo '<input type="hidden" name="wp_tts_config[auto_generate][post_types][]" value="' . esc_attr( $post_type ) . '" />';
		}
	}

	/**
	 * Render hidden fields for defaults tab
	 */
	private function renderHiddenDefaultsFields( array $config ): void {
		$defaults = $config['defaults'] ?? [];
		
		$fields = [
			'default_provider', 'default_storage', 'auto_generate', 'voice_speed',
			'voice_pitch', 'audio_format', 'audio_quality', 'enable_ssml',
			'add_pauses', 'background_processing', 'excluded_css_selectors', 'number_format'
		];
		
		foreach ( $fields as $field ) {
			if ( isset( $defaults[$field] ) ) {
				$value = is_bool( $defaults[$field] ) ? ($defaults[$field] ? '1' : '0') : $defaults[$field];
				echo '<input type="hidden" name="wp_tts_config[defaults][' . esc_attr( $field ) . ']" value="' . esc_attr( $value ) . '" />';
			}
		}

		// The "Default Provider" and cache fields are rendered top-level
		// (wp_tts_config[default_provider], wp_tts_config[cache][...]) on the
		// Defaults tab only. Preserve them here too, otherwise saving any other
		// tab dropped them from the option and the default provider silently
		// reverted to the hard-coded fallback.
		$raw = get_option( 'wp_tts_config', [] );
		if ( isset( $raw['default_provider'] ) ) {
			echo '<input type="hidden" name="wp_tts_config[default_provider]" value="' . esc_attr( $raw['default_provider'] ) . '" />';
		}
		if ( isset( $raw['cache'] ) && is_array( $raw['cache'] ) ) {
			foreach ( $raw['cache'] as $key => $value ) {
				if ( is_scalar( $value ) ) {
					echo '<input type="hidden" name="wp_tts_config[cache][' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" />';
				}
			}
		}
	}

	/**
	 * Render hidden fields for providers tab
	 */
	private function renderHiddenProvidersFields( array $config ): void {
		$providers = $config['providers'] ?? [];
		
		foreach ( $providers as $provider => $provider_config ) {
			if ( is_array( $provider_config ) ) {
				foreach ( $provider_config as $key => $value ) {
					if ( is_scalar( $value ) ) {
						echo '<input type="hidden" name="wp_tts_config[providers][' . esc_attr( $provider ) . '][' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" />';
					}
				}
			}
		}
	}

	/**
	 * Render hidden fields for storage tab
	 */
	private function renderHiddenStorageFields( array $config ): void {
		$storage = $config['storage'] ?? [];
		
		// Ensure storage is an array
		if ( ! is_array( $storage ) ) {
			$storage = [];
		}
		
		foreach ( $storage as $storage_provider => $storage_config ) {
			if ( is_array( $storage_config ) ) {
				foreach ( $storage_config as $key => $value ) {
					if ( is_scalar( $value ) ) {
						echo '<input type="hidden" name="wp_tts_config[storage][' . esc_attr( $storage_provider ) . '][' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" />';
					}
				}
			}
		}
	}

	/**
	 * Render hidden fields for audio assets tab
	 */
	private function renderHiddenAudioAssetsFields( array $config ): void {
		$audio_assets = $config['audio_assets'] ?? [];
		
		$fields = [
			'default_intro', 'default_background', 'default_outro',
			'intro_volume', 'background_volume', 'outro_volume'
		];
		
		foreach ( $fields as $field ) {
			if ( isset( $audio_assets[$field] ) ) {
				echo '<input type="hidden" name="wp_tts_config[audio_assets][' . esc_attr( $field ) . ']" value="' . esc_attr( $audio_assets[$field] ) . '" />';
			}
		}
		
		// Handle arrays for files
		$array_fields = ['intro_files', 'background_music', 'outro_files'];
		foreach ( $array_fields as $array_field ) {
			if ( isset( $audio_assets[$array_field] ) && is_array( $audio_assets[$array_field] ) ) {
				foreach ( $audio_assets[$array_field] as $key => $value ) {
					echo '<input type="hidden" name="wp_tts_config[audio_assets][' . esc_attr( $array_field ) . '][' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" />';
				}
			}
		}
	}

	/**
	 * Handle auto save background volume AJAX request
	 */
	public function handleAutoSaveBackgroundVolume(): void {
		// Security check with nonce verification
		if ( ! isset($_POST['nonce']) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'wp_tts_auto_save' ) ) {
			wp_send_json_error( [
				'message' => __( 'Security check failed.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		// Get parameters
		$post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
		$volume = isset($_POST['volume']) ? floatval($_POST['volume']) : 0.3;
		
		if ( ! $post_id ) {
			wp_send_json_error( [
				'message' => __( 'Invalid post ID.', 'tts-sesolibre' )
			] );
			return;
		}
		
		// Permission check
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [
				'message' => __( 'Insufficient permissions.', 'tts-sesolibre' )
			], 403 );
			return;
		}
		
		// Validate volume range
		$volume = max(0, min(1, $volume));
		
		try {
			// Get existing TTS data
			if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
				$tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData($post_id);
				
				// Initialize audio_assets if not exists
				if ( ! isset($tts_data['audio_assets']) ) {
					$tts_data['audio_assets'] = [];
				}
				
				// Save the background volume
				$tts_data['audio_assets']['background_volume'] = $volume;
				$tts_data['updated_at'] = current_time('mysql');
				
				// Save updated data
				\WP_TTS\Utils\TTSMetaManager::saveTTSData($post_id, $tts_data);
				
				wp_send_json_success( [
					'message' => __( 'Background volume updated successfully.', 'tts-sesolibre' ),
					'volume' => $volume
				] );
			} else {
				wp_send_json_error( [
					'message' => __( 'TTS meta manager not available.', 'tts-sesolibre' )
				] );
			}
		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Could not save the background volume.', 'tts-sesolibre' ),
				'error' => $e->getMessage()
			] );
		}
	}

	/**
	 * Render Player tab
	 */
	private function renderPlayerTab( array $config ): void {
		echo '<div class="tts-tab-content">';
		echo '<h2>' . esc_html__( 'Player Settings', 'tts-sesolibre' ) . '</h2>';
		echo '<p>' . esc_html__( 'Choose a player style and configure how the player behaves.', 'tts-sesolibre' ) . '</p>';
		
		echo '<table class="form-table">';
		
		// Player Style Selection
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Player Style', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerStyleField( $config );
		echo '<p class="description">' . esc_html__( 'Choose the player style used to show TTS audio on your site.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Auto-insertion Settings
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Insert Player Automatically', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderAutoInsertField( $config );
		echo '<p class="description">' . esc_html__( 'Automatically insert the TTS player in posts and pages.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Player Position
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Player Position', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerPositionField( $config );
		echo '<p class="description">' . esc_html__( 'Where to show the player when it is inserted automatically.', 'tts-sesolibre' ) . '<br>' . 
		     esc_html__( 'The manual option lets you use the shortcode:', 'tts-sesolibre' ) . ' <code>[wp_tts_player]</code><br>' .
		     esc_html__( 'Optional parameters:', 'tts-sesolibre' ) . ' <code>[wp_tts_player post_id="123" style="sesolibre"]</code>' . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Volume Controls Section
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Volume Controls', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderVolumeControlsField( $config );
		echo '<p class="description">' . esc_html__( 'Choose which volume controls the SesoLibre player shows.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Player Information Section
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Player Information', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerInfoField( $config );
		echo '<p class="description">' . esc_html__( 'Choose which information the SesoLibre player shows below the progress bar.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
	}

	/**
	 * Render player style field
	 */
	private function renderPlayerStyleField( array $config ): void {
		$player_style = $config['player']['style'] ?? 'classic';
		
		echo '<select name="wp_tts_config[player][style]" id="player_style" class="tts-player-setting" data-setting="style">';
		echo '<option value="classic"' . selected( $player_style, 'classic', false ) . '>' . esc_html__( 'Classic Player', 'tts-sesolibre' ) . '</option>';
		echo '<option value="sesolibre"' . selected( $player_style, 'sesolibre', false ) . '>' . esc_html__( 'SesoLibre Player (with Audio Mixing)', 'tts-sesolibre' ) . '</option>';
		echo '<option value="minimal"' . selected( $player_style, 'minimal', false ) . '>' . esc_html__( 'Minimal Player', 'tts-sesolibre' ) . '</option>';
		echo '<option value="enhanced_sesolibre"' . selected( $player_style, 'enhanced_sesolibre', false ) . '>' . esc_html__( 'Enhanced SesoLibre Player (with Featured Image)', 'tts-sesolibre' ) . '</option>';
		echo '</select>';
	}

	/**
	 * Render auto-insert field
	 */
	private function renderAutoInsertField( array $config ): void {
		$auto_insert = $config['player']['auto_insert'] ?? false;
		
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][auto_insert]" value="1" class="tts-player-setting" data-setting="auto_insert" ' . checked( $auto_insert, true, false ) . ' />';
		echo ' ' . esc_html__( 'Automatically insert the TTS player in posts', 'tts-sesolibre' );
		echo '</label>';
	}

	/**
	 * Render player position field
	 */
	private function renderPlayerPositionField( array $config ): void {
		$position = $config['player']['position'] ?? 'before_content';
		
		echo '<select name="wp_tts_config[player][position]" id="player_position">';
		echo '<option value="before_content"' . selected( $position, 'before_content', false ) . '>' . esc_html__( 'Before Content', 'tts-sesolibre' ) . '</option>';
		echo '<option value="after_content"' . selected( $position, 'after_content', false ) . '>' . esc_html__( 'After Content', 'tts-sesolibre' ) . '</option>';
		echo '<option value="manual"' . selected( $position, 'manual', false ) . '>' . esc_html__( 'Manual (Shortcode)', 'tts-sesolibre' ) . '</option>';
		echo '</select>';
	}

	/**
	 * Render volume controls field
	 */
	private function renderVolumeControlsField( array $config ): void {
		$show_voice_volume = $config['player']['show_voice_volume'] ?? true;
		$show_background_volume = $config['player']['show_background_volume'] ?? true;
		
		echo '<div style="margin-bottom: 10px;">';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_voice_volume]" value="1" class="tts-player-setting" data-setting="show_voice_volume" ' . checked( $show_voice_volume, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show Voice Volume Control', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
		
		echo '<div>';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_background_volume]" value="1" class="tts-player-setting" data-setting="show_background_volume" ' . checked( $show_background_volume, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show Background Music Volume Control', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
	}

	/**
	 * Render player information field
	 */
	private function renderPlayerInfoField( array $config ): void {
		$show_tts_service = $config['player']['show_tts_service'] ?? true;
		$show_voice_name = $config['player']['show_voice_name'] ?? true;
		$show_download_link = $config['player']['show_download_link'] ?? true;
		$show_article_title = $config['player']['show_article_title'] ?? true;
		
		echo '<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">';
		
		// First column
		echo '<div>';
		echo '<div style="margin-bottom: 10px;">';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_tts_service]" value="1" class="tts-player-setting" data-setting="show_tts_service" ' . checked( $show_tts_service, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show TTS Service', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
		
		echo '<div style="margin-bottom: 10px;">';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_voice_name]" value="1" class="tts-player-setting" data-setting="show_voice_name" ' . checked( $show_voice_name, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show Voice Name', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
		echo '</div>';
		
		// Second column
		echo '<div>';
		echo '<div style="margin-bottom: 10px;">';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_download_link]" value="1" class="tts-player-setting" data-setting="show_download_link" ' . checked( $show_download_link, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show Download Link', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
		
		echo '<div style="margin-bottom: 10px;">';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_article_title]" value="1" class="tts-player-setting" data-setting="show_article_title" ' . checked( $show_article_title, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show Post Title', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
		
		$show_featured_image = $config['player']['show_featured_image'] ?? true;
		echo '<div style="margin-bottom: 10px;">';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_featured_image]" value="1" class="tts-player-setting" data-setting="show_featured_image" ' . checked( $show_featured_image, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show Featured Image', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
		
		$show_speed_control = $config['player']['show_speed_control'] ?? true;
		echo '<div style="margin-bottom: 10px;">';
		echo '<label>';
		echo '<input type="checkbox" name="wp_tts_config[player][show_speed_control]" value="1" class="tts-player-setting" data-setting="show_speed_control" ' . checked( $show_speed_control, true, false ) . ' />';
		echo ' ' . esc_html__( 'Show Speed Control', 'tts-sesolibre' );
		echo '</label>';
		echo '</div>';
		echo '</div>';
		
		echo '</table>';
		
		// CSS Customization section
		echo '<div style="margin-top: 30px;">';
		echo '<h3>' . esc_html__( 'Enhanced Player CSS Customization', 'tts-sesolibre' ) . '</h3>';
		echo '<p>' . esc_html__( 'Customize the colors and styles of the enhanced SesoLibre player.', 'tts-sesolibre' ) . '</p>';
		echo '<table class="form-table">';
		
		// Play icon color
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Play Icon Color', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerColorField( $config, 'play_icon_color', '#007cba' );
		echo '<p class="description">' . esc_html__( 'Color of the play icon in the enhanced player.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Pause icon color
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Pause Icon Color', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerColorField( $config, 'pause_icon_color', '#007cba' );
		echo '<p class="description">' . esc_html__( 'Color of the pause icon in the enhanced player.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Progress color
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Progress Bar Color', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerColorField( $config, 'progress_color', '#007cba' );
		echo '<p class="description">' . esc_html__( 'Color of the progress bar and active elements.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Background color
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Player Background Color', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerColorField( $config, 'player_background_color', '#f8f9fa' );
		echo '<p class="description">' . esc_html__( 'Main background color of the player.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Text color
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Text Color', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerColorField( $config, 'player_text_color', '#333333' );
		echo '<p class="description">' . esc_html__( 'Main text color in the player.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		// Custom CSS
		echo '<tr>';
		echo '<th scope="row">' . esc_html__( 'Custom CSS', 'tts-sesolibre' ) . '</th>';
		echo '<td>';
		$this->renderPlayerCustomCSSField( $config );
		echo '<p class="description">' . esc_html__( 'Custom CSS for the enhanced player. Use selectors such as .tts-enhanced-sesolibre-player to customize specific styles.', 'tts-sesolibre' ) . '</p>';
		echo '</td>';
		echo '</tr>';
		
		echo '</table>';
		echo '</div>';
		
		// Shortcode documentation section
		echo '<div style="margin-top: 30px; padding: 20px; background: #f9f9f9; border: 1px solid #e5e5e5; border-radius: 6px;">';
		echo '<h3 style="margin-top: 0;">' . esc_html__( 'Shortcode Documentation', 'tts-sesolibre' ) . '</h3>';
		echo '<p>' . esc_html__( 'With the Manual position you can place the TTS player anywhere in your content using the shortcode:', 'tts-sesolibre' ) . '</p>';
		
		echo '<table class="widefat" style="margin: 15px 0;">';
		echo '<thead><tr><th>' . esc_html__( 'Shortcode', 'tts-sesolibre' ) . '</th><th>' . esc_html__( 'Description', 'tts-sesolibre' ) . '</th></tr></thead>';
		echo '<tbody>';
		echo '<tr><td><code>[wp_tts_player]</code></td><td>' . esc_html__( 'Basic player for the current post', 'tts-sesolibre' ) . '</td></tr>';
		echo '<tr><td><code>[wp_tts_player style="classic"]</code></td><td>' . esc_html__( 'Force the classic player style', 'tts-sesolibre' ) . '</td></tr>';
		echo '<tr><td><code>[wp_tts_player style="sesolibre"]</code></td><td>' . esc_html__( 'Force the SesoLibre player with audio mixing', 'tts-sesolibre' ) . '</td></tr>';
		echo '<tr><td><code>[wp_tts_player style="minimal"]</code></td><td>' . esc_html__( 'Force the minimal player with waveform display', 'tts-sesolibre' ) . '</td></tr>';
		echo '<tr><td><code>[wp_tts_player style="enhanced_sesolibre"]</code></td><td>' . esc_html__( 'Force the enhanced SesoLibre player with featured image', 'tts-sesolibre' ) . '</td></tr>';
		echo '<tr><td><code>[wp_tts_player post_id="123"]</code></td><td>' . esc_html__( 'Player for a specific post ID', 'tts-sesolibre' ) . '</td></tr>';
		echo '</tbody>';
		echo '</table>';
		
		echo '<p><strong>' . esc_html__( 'Note:', 'tts-sesolibre' ) . '</strong> ' . 
		     esc_html__( 'The shortcode only shows a player if TTS is enabled for that post and its audio has been generated.', 'tts-sesolibre' ) . '</p>';
		echo '</div>';
		
		echo '</div>';
	}

	/**
	 * Sanitize and save settings
	 */
	public function sanitizeSettings( $input ): array {
		// Re-entrancy guard: ConfigurationManager::save() (called by the
		// set()/updateDefaults() helpers below) writes wp_tts_config, and
		// WordPress runs this sanitize callback on every write of that
		// option — without the guard that recurses.
		static $sanitizing = false;
		if ( $sanitizing ) {
			return is_array( $input ) ? $input : [];
		}
		$sanitizing = true;

		// Get current configuration
		$config = $this->config;
		
		// Process providers settings
		if ( isset( $input['providers'] ) ) {
			foreach ( $input['providers'] as $provider => $settings ) {
				if ( ! is_array( $settings ) ) {
					continue;
				}
				// Sanitize provider settings
				$sanitized = [];
				foreach ( $settings as $key => $value ) {
					if ( in_array( $key, ['enabled'] ) ) {
						$sanitized[$key] = (bool) $value;
					} elseif ( in_array( $key, ['quota_limit', 'priority'] ) ) {
						$sanitized[$key] = (int) $value;
					} else {
						$sanitized[$key] = sanitize_text_field( $value );
					}
				}
				// Merge over the stored values: fields of a disabled provider
				// are not submitted (disabled inputs), and replacing the whole
				// array would wipe its saved credentials.
				if ( 'cartesia' === $provider && isset( $sanitized['speed'] ) ) {
					$sanitized['speed'] = (string) max( 0.6, min( 1.5, (float) $sanitized['speed'] ?: 1.0 ) );
				}
				$provider = sanitize_key( $provider );
				$current_provider = $config->getProviderConfig( $provider );
				$config->setProviderConfig( $provider, array_merge( is_array( $current_provider ) ? $current_provider : [], $sanitized ) );
			}
		}
		
		// Process player settings
		if ( isset( $input['player'] ) ) {
			$player_settings = [];
			$player_settings['style'] = sanitize_text_field( $input['player']['style'] ?? 'classic' );
			$player_settings['auto_insert'] = isset( $input['player']['auto_insert'] ) ? true : false;
			$player_settings['position'] = sanitize_text_field( $input['player']['position'] ?? 'before_content' );
			$player_settings['show_voice_volume'] = isset( $input['player']['show_voice_volume'] ) ? true : false;
			$player_settings['show_background_volume'] = isset( $input['player']['show_background_volume'] ) ? true : false;
			$player_settings['show_tts_service'] = isset( $input['player']['show_tts_service'] ) ? true : false;
			$player_settings['show_voice_name'] = isset( $input['player']['show_voice_name'] ) ? true : false;
			$player_settings['show_download_link'] = isset( $input['player']['show_download_link'] ) ? true : false;
			$player_settings['show_article_title'] = isset( $input['player']['show_article_title'] ) ? true : false;
			$player_settings['show_featured_image'] = isset( $input['player']['show_featured_image'] ) ? true : false;
			$player_settings['show_speed_control'] = isset( $input['player']['show_speed_control'] ) ? true : false;
			
			// CSS customization settings for enhanced player
			$player_settings['play_icon_color'] = sanitize_hex_color( $input['player']['play_icon_color'] ?? '#007cba' );
			$player_settings['pause_icon_color'] = sanitize_hex_color( $input['player']['pause_icon_color'] ?? '#007cba' );
			$player_settings['progress_color'] = sanitize_hex_color( $input['player']['progress_color'] ?? '#007cba' );
			$player_settings['player_background_color'] = sanitize_hex_color( $input['player']['player_background_color'] ?? '#f8f9fa' );
			$player_settings['player_text_color'] = sanitize_hex_color( $input['player']['player_text_color'] ?? '#333333' );
			$player_settings['enhanced_player_css'] = wp_strip_all_tags( $input['player']['enhanced_player_css'] ?? '', true );
			
			// Debug: Log what we're saving
			
			// Save player settings directly to ConfigurationManager
			$config->set( 'player', $player_settings );
			
			// Debug: Verify what was saved
			$saved_settings = $config->get( 'player' );
		}
		
		// Process storage settings
		if ( isset( $input['storage'] ) && is_array( $input['storage'] ) ) {
			foreach ( $input['storage'] as $storage_provider => $settings ) {
				// Skip if settings is not an array (defensive programming)
				if ( ! is_array( $settings ) ) {
					continue;
				}
				
				
				// Sanitize storage provider settings
				$sanitized = [];
				
				// Handle checkbox fields - ensure they're set to false if not present
				$checkbox_fields = ['enabled', 'auto_publish', 'make_private', 'include_link'];
				foreach ( $checkbox_fields as $checkbox_field ) {
					$sanitized[$checkbox_field] = isset( $settings[$checkbox_field] ) ? (bool) $settings[$checkbox_field] : false;
				}
				
				// Handle other fields
				foreach ( $settings as $key => $value ) {
					if ( in_array( $key, $checkbox_fields ) ) {
						// Already handled above
						continue;
					} elseif ( in_array( $key, ['max_file_size'] ) ) {
						$sanitized[$key] = (int) $value;
					} else {
						$sanitized[$key] = sanitize_text_field( $value );
					}
				}
				
				
				// Update storage configuration
				$current_storage = $config->getStorageConfig( $storage_provider );
				$updated_storage = array_merge( $current_storage, $sanitized );
				$config->set( "storage.{$storage_provider}", $updated_storage, false );
				
			}
		}
		
		// Process audio assets settings
		if ( isset( $input['audio_assets'] ) ) {
			$audio_assets = [];
			foreach ( $input['audio_assets'] as $key => $value ) {
				if ( in_array( $key, ['default_intro', 'default_background', 'default_outro'] ) ) {
					$audio_assets[$key] = (int) $value;
				} elseif ( $key === 'background_volume' ) {
					$audio_assets[$key] = (float) $value;
				} else {
					$audio_assets[$key] = sanitize_text_field( $value );
				}
			}
			$config->set( 'audio_library', array_merge( $config->get('audio_library', []), $audio_assets ) );
		}
		
		// Process default settings
		if ( isset( $input['defaults'] ) ) {
			$defaults = [];
			foreach ( $input['defaults'] as $key => $value ) {
				if ( in_array( $key, ['auto_generate', 'enable_ssml', 'add_pauses', 'background_processing'] ) ) {
					$defaults[$key] = (bool) $value;
				} elseif ( in_array( $key, ['voice_speed'] ) ) {
					$defaults[$key] = (float) $value;
				} elseif ( in_array( $key, ['voice_pitch'] ) ) {
					$defaults[$key] = (int) $value;
				} elseif ( 'number_format' === $key ) {
					$defaults[$key] = in_array( $value, \WP_TTS\Utils\TextProcessor::NUMBER_FORMATS, true ) ? $value : 'point';
				} else {
					$defaults[$key] = sanitize_text_field( $value );
				}
			}
			$config->updateDefaults( $defaults );
		}

		// Process auto-generate settings (only when the section was actually
		// submitted — the '_submitted' marker distinguishes "all checkboxes
		// unchecked" from "tab not present in this request")
		if ( isset( $input['auto_generate'] ) && is_array( $input['auto_generate'] )
			&& ! empty( $input['auto_generate']['_submitted'] ) ) {
			$auto_generate_settings = [];
			$auto_generate_settings['enabled'] = isset( $input['auto_generate']['enabled'] );
			$auto_generate_settings['on_publish_only'] = isset( $input['auto_generate']['on_publish_only'] );
			$auto_generate_settings['use_default_config'] = true;

			// Categories (array of term IDs)
			$auto_generate_settings['categories'] = [];
			if ( isset( $input['auto_generate']['categories'] ) && is_array( $input['auto_generate']['categories'] ) ) {
				$auto_generate_settings['categories'] = array_map( 'intval', $input['auto_generate']['categories'] );
			}

			// Post types (array of post type names)
			$auto_generate_settings['post_types'] = [ 'post' ];
			if ( isset( $input['auto_generate']['post_types'] ) && is_array( $input['auto_generate']['post_types'] ) ) {
				$auto_generate_settings['post_types'] = array_map( 'sanitize_text_field', $input['auto_generate']['post_types'] );
			}

			$config->updateAutoGenerateSettings( $auto_generate_settings );
		}

		// Top-level default provider selector
		if ( isset( $input['default_provider'] ) ) {
			$config->set( 'defaults.default_provider', sanitize_text_field( $input['default_provider'] ), false );
		}

		// Cache settings
		if ( isset( $input['cache'] ) && is_array( $input['cache'] ) ) {
			$cache = $config->get( 'cache', [] );
			foreach ( $input['cache'] as $key => $value ) {
				if ( 'enable_cache' === $key ) {
					$cache[ $key ] = (bool) $value;
				} else {
					$cache[ $key ] = (int) $value;
				}
			}
			$config->set( 'cache', $cache, false );
		}

		// Return the manager's canonical array: WordPress writes the sanitize
		// callback's return value to wp_tts_config, so this makes the option
		// and the ConfigurationManager identical by construction (previously
		// the raw form input was stored and the two stores drifted).
		$sanitizing = false;
		return $config->toOptionArray();
	}

	/**
	 * Handle save player config AJAX request
	 */
	public function handleSavePlayerConfig(): void {
		try {
			// Verify nonce
			if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ?? '' ) ), 'wp_tts_admin' ) ) {
				wp_send_json_error( [
					'message' => __( 'Security check failed.', 'tts-sesolibre' )
				] );
				return;
			}

			// Check permissions
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [
					'message' => __( 'Insufficient permissions.', 'tts-sesolibre' )
				] );
				return;
			}

			// Merge onto the existing player config. The auto-save JS only sends the
			// fields that changed (and only those tagged .tts-player-setting), so we
			// must NOT reset absent keys to defaults — doing so wiped the user's
			// custom colors, CSS and position whenever any checkbox was toggled.
			$player_settings = $this->config->get( 'player', [] );
			if ( ! is_array( $player_settings ) ) {
				$player_settings = [];
			}

			$text_fields = [ 'style', 'position' ];
			foreach ( $text_fields as $field ) {
				if ( isset( $_POST[ $field ] ) ) {
					$player_settings[ $field ] = sanitize_text_field( wp_unslash( $_POST[ $field ]  ));
				}
			}

			$bool_fields = [
				'auto_insert', 'show_voice_volume', 'show_background_volume',
				'show_tts_service', 'show_voice_name', 'show_download_link',
				'show_article_title', 'show_featured_image', 'show_speed_control',
			];
			foreach ( $bool_fields as $field ) {
				if ( isset( $_POST[ $field ] ) ) {
					$player_settings[ $field ] = '1' === sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
				}
			}

			$color_fields = [
				'play_icon_color', 'pause_icon_color', 'progress_color',
				'player_background_color', 'player_text_color',
			];
			foreach ( $color_fields as $field ) {
				if ( isset( $_POST[ $field ] ) ) {
					$player_settings[ $field ] = sanitize_hex_color( wp_unslash( $_POST[ $field ]  ));
				}
			}

			if ( isset( $_POST['enhanced_player_css'] ) ) {
				$player_settings['enhanced_player_css'] = wp_strip_all_tags( wp_unslash( $_POST['enhanced_player_css'] ), true ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- custom CSS; tags stripped
			}

			// Save directly to ConfigurationManager
			$this->config->set( 'player', $player_settings );
			
			wp_send_json_success( [
				'message' => __( 'Player settings saved successfully.', 'tts-sesolibre' ),
				'settings' => $player_settings
			] );

		} catch ( \Exception $e ) {
			wp_send_json_error( [
				'message' => __( 'Could not save the player settings.', 'tts-sesolibre' ),
				'error' => $e->getMessage()
			] );
		}
	}
	
	/**
	 * Common checks for the text-editor AJAX endpoints.
	 *
	 * Verifies the nonce and that the user can edit the requested post.
	 * Sends a JSON error and exits on failure.
	 *
	 * @return int Post ID.
	 */
	private function verifyEditorRequest(): int {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wp_tts_admin' ) ) {
			wp_send_json_error( [ 'message' => __( 'Security check failed. Reload the page and try again.', 'tts-sesolibre' ) ], 403 );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( ! $post_id || ! get_post( $post_id ) ) {
			wp_send_json_error( [ 'message' => __( 'Post not found. Save the post and try again.', 'tts-sesolibre' ) ], 400 );
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( [ 'message' => __( 'You are not allowed to edit this post.', 'tts-sesolibre' ) ], 403 );
		}

		return $post_id;
	}

	/**
	 * Normalize a language code coming from the editor.
	 *
	 * @param string $language Raw value.
	 * @return string 'es' or 'en' ('' if not valid).
	 */
	private function sanitizeEditorLanguage( string $language ): string {
		$language = strtolower( substr( $language, 0, 2 ) );
		return in_array( $language, [ 'es', 'en' ], true ) ? $language : '';
	}

	/**
	 * Text statistics returned to the editor.
	 *
	 * @param string $text Text.
	 * @return array{character_count: int, word_count: int}
	 */
	private function getEditorTextStats( string $text ): array {
		return [
			'character_count' => mb_strlen( $text ),
			'word_count'      => \WP_TTS\Utils\TextProcessor::countWords( $text ),
		];
	}

	/**
	 * Handle extract post content AJAX request (text editor).
	 *
	 * Returns the text to edit (the saved edited text if there is one) plus
	 * the text extracted from the current post content, so the editor can
	 * offer "Reset to original" even when it opens an edited version.
	 */
	public function handleExtractPostContent(): void {
		$post_id = $this->verifyEditorRequest();

		try {
			$original_text = \WP_TTS\Utils\TextProcessor::extractPostContent( $post_id );

			$edited_text      = (string) get_post_meta( $post_id, '_tts_edited_text', true );
			$use_edited       = (bool) get_post_meta( $post_id, '_tts_use_edited_text', true );
			$edited_timestamp = (string) get_post_meta( $post_id, '_tts_edited_timestamp', true );
			$is_edited        = '' !== $edited_text && $use_edited;

			$text     = $is_edited ? $edited_text : $original_text;
			$language = $this->sanitizeEditorLanguage( (string) get_post_meta( $post_id, '_tts_text_language', true ) );
			if ( '' === $language ) {
				$language = \WP_TTS\Utils\TextProcessor::detectLanguage( $text );
			}

			$edited_label = '';
			if ( $is_edited && $edited_timestamp ) {
				$edited_label = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $edited_timestamp );
			}

			wp_send_json_success( array_merge(
				[
					'text'          => $text,
					'original_text' => $original_text,
					'source'        => $is_edited ? 'edited' : 'original',
					'edited_at'     => $edited_label,
					'language'      => $language,
					'validation'    => \WP_TTS\Utils\TextProcessor::validateTextForTTS( $text ),
					'post_title'    => wp_strip_all_tags( get_the_title( $post_id ) ),
				],
				$this->getEditorTextStats( $text )
			) );
		} catch ( \Throwable $e ) {
			\WP_TTS\Utils\Logger::debugLog( '[WP_TTS] Text extraction failed for post ' . $post_id . ': ' . $e->getMessage() );
			wp_send_json_error( [ 'message' => __( 'Could not extract the post content.', 'tts-sesolibre' ) ] );
		}
	}

	/**
	 * Handle save edited text AJAX request.
	 */
	public function handleSaveEditedText(): void {
		$post_id = $this->verifyEditorRequest();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce verified in verifyEditorRequest().

		$edited_text = isset( $_POST['text'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) ) : '';
		$language    = isset( $_POST['language'] ) ? $this->sanitizeEditorLanguage( sanitize_text_field( wp_unslash( $_POST['language'] ) ) ) : '';

		$validation = \WP_TTS\Utils\TextProcessor::validateTextForTTS( $edited_text );
		// Only length problems block saving; "too many special characters"
		// is a warning the user may knowingly accept.
		$length = mb_strlen( $edited_text );
		if ( $length < \WP_TTS\Utils\TextProcessor::MIN_TTS_LENGTH || $length > \WP_TTS\Utils\TextProcessor::MAX_TTS_LENGTH ) {
			wp_send_json_error( [ 'message' => $validation['message'] ] );
		}

		update_post_meta( $post_id, '_tts_edited_text', $edited_text );
		update_post_meta( $post_id, '_tts_use_edited_text', '1' );
		update_post_meta( $post_id, '_tts_edited_timestamp', current_time( 'mysql' ) );
		if ( $language ) {
			update_post_meta( $post_id, '_tts_text_language', $language );
		}

		wp_send_json_success( array_merge(
			[
				'message'    => __( 'Text saved. It will be used for this post\'s audio instead of the post content.', 'tts-sesolibre' ),
				'validation' => $validation,
				'edited_at'  => date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
			],
			$this->getEditorTextStats( $edited_text )
		) );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Handle discard edited text AJAX request: go back to the post content.
	 */
	public function handleDiscardEditedText(): void {
		$post_id = $this->verifyEditorRequest();

		delete_post_meta( $post_id, '_tts_edited_text' );
		delete_post_meta( $post_id, '_tts_use_edited_text' );
		delete_post_meta( $post_id, '_tts_edited_timestamp' );

		$original_text = \WP_TTS\Utils\TextProcessor::extractPostContent( $post_id );

		wp_send_json_success( array_merge(
			[
				'message'       => __( 'Edited text discarded. The audio will be generated from the post content.', 'tts-sesolibre' ),
				'original_text' => $original_text,
				'validation'    => \WP_TTS\Utils\TextProcessor::validateTextForTTS( $original_text ),
			],
			$this->getEditorTextStats( $original_text )
		) );
	}

	/**
	 * Handle generate audio from the saved edited text AJAX request.
	 */
	public function handleGenerateFromEdited(): void {
		$post_id  = $this->verifyEditorRequest();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce verified in verifyEditorRequest().
		$provider = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : '';
		$voice    = isset( $_POST['voice'] ) ? sanitize_text_field( wp_unslash( $_POST['voice'] ) ) : '';

		$edited_text = (string) get_post_meta( $post_id, '_tts_edited_text', true );
		if ( '' === $edited_text ) {
			wp_send_json_error( [ 'message' => __( 'No edited text found. Save the text first.', 'tts-sesolibre' ) ] );
		}

		try {
			$result = $this->tts_service->generateAudio( $edited_text, [
				'provider'    => $provider,
				'voice'       => $voice,
				'post_id'     => $post_id,
				'from_editor' => true,
			] );

			if ( $result && ! empty( $result['success'] ) ) {
				wp_send_json_success( [
					'audio_url'       => $result['audio_url'],
					'provider'        => $result['provider'] ?? $provider,
					'voice'           => $result['voice'] ?? $voice,
					'message'         => __( 'Audio generated from the edited text.', 'tts-sesolibre' ),
					'character_count' => mb_strlen( $edited_text ),
				] );
			}

			wp_send_json_error( [
				'message' => ! empty( $result['message'] ) ? $result['message'] : __( 'Audio generation failed.', 'tts-sesolibre' ),
			] );
		} catch ( \Throwable $e ) {
			wp_send_json_error( [
				/* translators: %s: error message */
				'message' => sprintf( __( 'Audio generation failed: %s', 'tts-sesolibre' ), $e->getMessage() ),
			] );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}

	/**
	 * Render player color field
	 */
	private function renderPlayerColorField( array $config, string $field_name, string $default_value ): void {
		$value = $config['player'][$field_name] ?? $default_value;
		
		echo '<div class="tts-color-picker-container">';
		echo '<input type="color" name="wp_tts_config[player][' . esc_attr($field_name) . ']" ';
		echo 'value="' . esc_attr($value) . '" ';
		echo 'class="tts-player-color-setting" data-setting="' . esc_attr($field_name) . '" />';
		echo '<input type="text" name="wp_tts_config[player][' . esc_attr($field_name) . '_text]" ';
		echo 'value="' . esc_attr($value) . '" ';
		echo 'class="tts-color-text-input" style="margin-left: 10px; width: 100px; font-family: monospace;" ';
		echo 'placeholder="' . esc_attr($default_value) . '" />';
		echo '</div>';
		
		echo '<script>
		document.addEventListener("DOMContentLoaded", function() {
			const colorInput = document.querySelector(\'input[name="wp_tts_config[player][' . esc_js($field_name) . ']"]\');
			const textInput = document.querySelector(\'input[name="wp_tts_config[player][' . esc_js($field_name) . '_text]"]\');
			
			if (colorInput && textInput) {
				colorInput.addEventListener("input", function() {
					textInput.value = this.value;
				});
				
				textInput.addEventListener("input", function() {
					if (/^#[0-9A-F]{6}$/i.test(this.value)) {
						colorInput.value = this.value;
					}
				});
			}
		});
		</script>';
	}

	/**
	 * Render player custom CSS field
	 */
	private function renderPlayerCustomCSSField( array $config ): void {
		$custom_css = $config['player']['enhanced_player_css'] ?? '';
		
		echo '<textarea name="wp_tts_config[player][enhanced_player_css]" ';
		echo 'rows="10" cols="50" ';
		echo 'class="tts-custom-css-textarea" ';
		echo 'style="width: 100%; font-family: monospace;" ';
		echo 'placeholder="/* Custom CSS example:\n.tts-enhanced-sesolibre-player {\n    border-radius: 20px;\n}\n\n.tts-enhanced-sesolibre-player .tts-play-pause {\n    background: linear-gradient(45deg, #007cba, #17a2b8);\n}\n\n.tts-enhanced-sesolibre-player .tts-article-title-above {\n    color: #2c3e50;\n    font-weight: bold;\n}\n\n/* Customize the information bar */\n.tts-enhanced-sesolibre-player .tts-compact-info-bar {\n    background: #f0f8ff;\n    border-top: 2px solid #007cba;\n}\n\n.tts-enhanced-sesolibre-player .tts-info-compact {\n    color: #1e3a8a;\n    font-weight: 600;\n}\n*/">';
		echo esc_textarea($custom_css);
		echo '</textarea>';
		
		echo '<div style="margin-top: 10px; padding: 10px; background: #e7f3ff; border: 1px solid #b8daff; border-radius: 4px;">';
		echo '<strong>' . esc_html__('Useful CSS selectors:', 'tts-sesolibre') . '</strong>';
		$css_selectors = [
			'.tts-enhanced-sesolibre-player' => __( 'Main container', 'tts-sesolibre' ),
			'.tts-play-pause'                => __( 'Play/pause button', 'tts-sesolibre' ),
			'.tts-progress-bar'              => __( 'Progress bar', 'tts-sesolibre' ),
			'.tts-featured-image-compact'    => __( 'Featured image', 'tts-sesolibre' ),
			'.tts-article-title-above'       => __( 'Post title', 'tts-sesolibre' ),
			'.tts-compact-info-bar'          => __( 'Information bar (background)', 'tts-sesolibre' ),
			'.tts-info-compact'              => __( 'Information items (text)', 'tts-sesolibre' ),
			'.tts-info-separator'            => __( 'Separators between items (•)', 'tts-sesolibre' ),
			'.tts-download-compact'          => __( 'Download link', 'tts-sesolibre' ),
			'.tts-volume-slider-compact'     => __( 'Volume controls', 'tts-sesolibre' ),
			'.tts-speed-btn'                 => __( 'Speed button', 'tts-sesolibre' ),
			'.tts-headphones'                => __( 'Headphones icon', 'tts-sesolibre' ),
		];
		echo '<ul style="margin: 5px 0 0 20px; font-size: 12px;">';
		foreach ( $css_selectors as $selector => $description ) {
			echo '<li><code>' . esc_html( $selector ) . '</code> - ' . esc_html( $description ) . '</li>';
		}
		echo '</ul>';
		echo '<p style="margin-top: 10px; font-size: 11px; color: #666;"><strong>' . esc_html__( 'CSS variables:', 'tts-sesolibre' ) . '</strong> --play-icon-color, --pause-icon-color, --progress-color, --background-color, --text-color</p>';
		echo '</div>';
	}
}