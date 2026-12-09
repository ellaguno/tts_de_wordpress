<?php

namespace WP_TTS\Providers;

use WP_TTS\Interfaces\TTSProviderInterface;
use WP_TTS\Interfaces\AudioResult;
use WP_TTS\Exceptions\ProviderException;
use WP_TTS\Utils\Logger;
use WP_TTS\Utils\TextChunker;
use WP_TTS\Utils\GoogleCredentialsResolver;
use WP_TTS\Utils\GoogleAuth;

/**
 * Google Cloud TTS Provider
 *
 * Provides text-to-speech functionality using Google Cloud TTS service.
 *
 * @package WP_TTS\Providers
 * @since 1.0.0
 */
class GoogleCloudTTSProvider implements TTSProviderInterface {

	/**
	 * Provider name
	 *
	 * @var string
	 */
	private $name = 'google';

	/**
	 * Provider configuration
	 *
	 * @var array
	 */
	private $config;

	/**
	 * Logger instance
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor
	 *
	 * @param array  $config Provider configuration.
	 * @param Logger $logger Logger instance.
	 */
	public function __construct( array $config, Logger $logger ) {
		$this->config = $config;
		$this->logger = $logger;
	}

	/**
	 * Convert text to audio (interface method)
	 *
	 * @param string $text Text to convert to speech.
	 * @param array  $options Voice and synthesis options.
	 * @return AudioResult Audio generation result.
	 * @throws ProviderException If synthesis fails.
	 */
	public function synthesize( string $text, array $options = [] ): AudioResult {
		$result = $this->generateSpeech( $text, $options );
		
		if ( ! $result['success'] || empty( $result['audio_data'] ) ) {
			throw new ProviderException( 'Google Cloud TTS synthesis failed' );
		}

		return new AudioResult(
			$result['audio_data'],
			$result['format'],
			$result['duration'],
			[
				'provider' => $this->name,
				'voice' => $result['voice'],
				'character_count' => strlen( $text ),
			]
		);
	}

	/**
	 * Generate speech from text
	 *
	 * @param string $text Text to convert.
	 * @param array  $options TTS options.
	 * @return array Audio data with URL and metadata.
	 * @throws ProviderException If generation fails.
	 */
	public function generateSpeech( string $text, array $options = [] ): array {
		if ( ! $this->isConfigured() ) {
			$this->logger->error( 'Google Cloud TTS provider is not configured. Credentials path is invalid or file missing.' );
			throw new ProviderException( 'Google Cloud TTS provider is not properly configured (credentials missing or invalid)' );
		}

		$credentials_path = GoogleCredentialsResolver::resolve( $this->config['credentials_path'] ?? '' );
		if ( null === $credentials_path ) {
			throw new ProviderException( 'Google Cloud TTS: credentials file not found' );
		}

		$voice_id = ( ! empty( $options['voice'] ) ) ? $options['voice'] : ( $this->config['default_voice'] ?? 'es-ES-Standard-A' );

		// Note: we deliberately do NOT reject the voice against getAvailableVoices()
		// here. That list only contains the built-in Standard voices, so validating
		// against it silently replaced perfectly valid Wavenet/Neural2 voices the
		// user selected. Google's API returns a clear error for a genuinely invalid
		// voice, which is preferable to substituting a different one without notice.
		if ( empty( $voice_id ) ) {
			$voice_id = 'es-ES-Standard-A';
		}

		// Google voice names are like 'es-ES-Standard-A'. We need language code and name separately.
		$language_code     = substr( $voice_id, 0, 5 ); // e.g., es-ES
		$voice_name        = $voice_id;
		$output_format_ext = 'mp3';

		$speaking_rate = $options['speaking_rate'] ?? $this->config['speaking_rate'] ?? 1.0;
		$pitch         = $options['pitch'] ?? $this->config['pitch'] ?? 0.0;

		$this->logger->info( 'Starting Google Cloud TTS generation', [
			'text_length'   => strlen( $text ),
			'voice_name'    => $voice_name,
			'language_code' => $language_code,
			'speaking_rate' => $speaking_rate,
			'pitch'         => $pitch,
		] );

		try {
			// Google rejects requests over 5000 bytes: chunk long text and
			// concatenate the audio (same pattern as Azure/Polly providers).
			$chunks       = TextChunker::chunkText( $text, 'google' );
			$audio_chunks = [];

			foreach ( $chunks as $index => $chunk ) {
				$response = $this->apiRequest( 'POST', 'text:synthesize', [
					'input'       => [ 'text' => $chunk ],
					'voice'       => [
						'languageCode' => $language_code,
						'name'         => $voice_name,
					],
					'audioConfig' => [
						'audioEncoding' => 'MP3',
						'speakingRate'  => (float) $speaking_rate,
						'pitch'         => (float) $pitch,
					],
				], $credentials_path );

				$chunk_audio = ! empty( $response['audioContent'] ) ? base64_decode( $response['audioContent'] ) : ''; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- API returns base64 audio.

				if ( empty( $chunk_audio ) ) {
					throw new ProviderException( esc_html( 'Google Cloud TTS: empty audio for chunk ' . ( $index + 1 ) . '/' . count( $chunks ) ) );
				}

				$audio_chunks[] = $chunk_audio;
			}

			$audio_data = implode( '', $audio_chunks );

			$this->logger->info( 'Google Cloud TTS generation completed', [
				'audio_data_size'  => strlen( $audio_data ),
				'chunks_processed' => count( $chunks ),
				'voice_id'         => $voice_id,
			] );

			// Return raw audio data instead of saving to file
			// The TTSService will handle storage using the configured storage provider
			return [
				'success'    => true,
				'audio_data' => $audio_data,
				'provider'   => $this->name,
				'voice'      => $voice_id,
				'format'     => $output_format_ext,
				'duration'   => $this->estimateAudioDuration( $text ),
				'metadata'   => [
					'characters'       => strlen( $text ),
					'chunks_processed' => count( $chunks ),
					'data_size'        => strlen( $audio_data ),
				],
			];

		} catch ( \Exception $e ) {
			$this->logger->error( 'Google Cloud TTS generation failed', [
				'error' => $e->getMessage(),
			] );
			throw new ProviderException( esc_html( 'Google Cloud TTS generation failed: ' . $e->getMessage() ) );
		}
	}

	/**
	 * Call the Google Cloud Text-to-Speech REST API.
	 *
	 * @param string      $method           HTTP method.
	 * @param string      $path             Path relative to /v1/ (may include query string).
	 * @param array|null  $body             JSON body.
	 * @param string|null $credentials_path Resolved credentials path.
	 * @return array Decoded JSON response.
	 * @throws ProviderException On HTTP or API error.
	 */
	private function apiRequest( string $method, string $path, ?array $body = null, ?string $credentials_path = null ): array {
		$credentials_path = $credentials_path ?? GoogleCredentialsResolver::resolve( $this->config['credentials_path'] ?? '' );
		if ( null === $credentials_path ) {
			throw new ProviderException( 'Google Cloud TTS: credentials file not found or not readable' );
		}

		$args = [
			'method'  => $method,
			'timeout' => 60,
			'headers' => [
				'Authorization' => 'Bearer ' . GoogleAuth::getAccessToken( $credentials_path ),
				'Content-Type'  => 'application/json; charset=utf-8',
			],
		];
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( 'https://texttospeech.googleapis.com/v1/' . $path, $args );
		if ( is_wp_error( $response ) ) {
			throw new ProviderException( esc_html( $response->get_error_message() ) );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 ) {
			$msg = is_array( $data ) && isset( $data['error']['message'] ) ? $data['error']['message'] : 'HTTP ' . $code;
			throw new ProviderException( esc_html( $msg ) );
		}

		return is_array( $data ) ? $data : [];
	}

	/**
	 * Get available voices
	 *
	 * Tries the Google Cloud TTS API first (full, up-to-date catalog including
	 * Wavenet/Neural2/Studio voices); falls back to a static list on failure.
	 *
	 * @param string $language Language code (optional).
	 * @return array Available voices.
	 */
	public function getAvailableVoices( string $language = 'es-MX' ): array {
		$api_voices = $this->fetchVoicesFromAPI( $language );
		if ( ! empty( $api_voices ) ) {
			return $api_voices;
		}

		return $this->getStaticVoiceList( $language );
	}

	/**
	 * Test the connection with a real (free) listVoices call.
	 *
	 * @return bool True if the API answered with voices.
	 * @throws ProviderException With the API error if the call fails.
	 */
	public function testConnection(): bool {
		try {
			$response = $this->apiRequest( 'GET', 'voices?languageCode=es' );
		} catch ( \Throwable $e ) {
			throw new ProviderException( esc_html( 'Google Cloud TTS connection failed: ' . $e->getMessage() ) );
		}

		return ! empty( $response['voices'] );
	}

	/**
	 * Fetch voices from the Google Cloud TTS API
	 *
	 * @param string $language Language filter.
	 * @return array Voices or empty array on failure.
	 */
	private function fetchVoicesFromAPI( string $language = '' ): array {
		if ( ! $this->isConfigured() ) {
			return [];
		}

		try {
			$response = $this->apiRequest( 'GET', 'voices' );

			$voices = [];
			foreach ( $response['voices'] ?? [] as $voice ) {
				$voice_name     = $voice['name'] ?? '';
				$language_codes = $voice['languageCodes'] ?? [];
				$ssml_gender    = $voice['ssmlGender'] ?? '';

				// Map gender enum to string
				$gender_map = [
					'MALE'    => 'Male',
					'FEMALE'  => 'Female',
					'NEUTRAL' => 'Neutral',
				];
				$gender = $gender_map[ $ssml_gender ] ?? 'Unknown';

				// Determine voice type from name
				$type = 'Standard';
				if ( strpos( $voice_name, 'Neural2' ) !== false ) {
					$type = 'Neural2';
				} elseif ( strpos( $voice_name, 'Wavenet' ) !== false ) {
					$type = 'Wavenet';
				} elseif ( strpos( $voice_name, 'Studio' ) !== false ) {
					$type = 'Studio';
				} elseif ( strpos( $voice_name, 'Polyglot' ) !== false ) {
					$type = 'Polyglot';
				} elseif ( strpos( $voice_name, 'Journey' ) !== false ) {
					$type = 'Journey';
				}

				// Get first language code
				$lang_code = ! empty( $language_codes ) ? $language_codes[0] : 'unknown';

				// Filter by language if specified
				if ( ! empty( $language ) && $lang_code !== $language ) {
					// Check if we want Spanish voices (es-*)
					if ( strpos( $language, 'es-' ) === 0 && strpos( $lang_code, 'es-' ) !== 0 ) {
						continue;
					}
				}

				// Create display name
				$display_name = $voice_name;
				if ( preg_match( '/([A-Z][a-z0-9]+)[-]?([A-Z])?$/', $voice_name, $matches ) ) {
					$display_name = $matches[1] . ( isset( $matches[2] ) ? ' ' . $matches[2] : '' ) . " ({$gender})";
				}

				$voices[] = [
					'id' => $voice_name,
					'name' => $display_name,
					'gender' => $gender,
					'type' => $type,
					'language' => $lang_code,
				];
			}

			$this->logger->info( 'Successfully fetched voices from Google Cloud TTS API', [ 'count' => count( $voices ) ] );
			return $voices;

		} catch ( \Throwable $e ) {
			$this->logger->warning( 'Failed to fetch voices from Google Cloud TTS API', [ 'error' => $e->getMessage() ] );
			return [];
		}
	}

	/**
	 * Get static voice list as fallback
	 *
	 * @param string $language Language code (optional).
	 * @return array Available voices.
	 */
	private function getStaticVoiceList( string $language = 'es-MX' ): array {
		// Standard voices (free tier) for common languages
		$voices = [
			// Spanish (Spain) - Standard voices available
			'es-ES' => [
				[ 'id' => 'es-ES-Standard-A', 'name' => 'Standard A (Spanish Female)', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-B', 'name' => 'Standard B (Spanish Male)', 'gender' => 'Male', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-C', 'name' => 'Standard C (Spanish Female)', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-D', 'name' => 'Standard D (Spanish Female)', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-E', 'name' => 'Standard E (Spanish Male)', 'gender' => 'Male', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-F', 'name' => 'Standard F (Spanish Female)', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-G', 'name' => 'Standard G (Spanish Male)', 'gender' => 'Male', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-H', 'name' => 'Standard H (Spanish Female)', 'gender' => 'Female', 'type' => 'Standard' ],
			],
			// Spanish (Mexico) - Note: No Standard voices available for es-MX, using es-ES as fallback
			'es-MX' => [
				[ 'id' => 'es-ES-Standard-A', 'name' => 'Standard A (Spanish Female) - Fallback', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-B', 'name' => 'Standard B (Spanish Male) - Fallback', 'gender' => 'Male', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-C', 'name' => 'Standard C (Spanish Female) - Fallback', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'es-ES-Standard-E', 'name' => 'Standard E (Spanish Male) - Fallback', 'gender' => 'Male', 'type' => 'Standard' ],
			],
			// English (US) - Standard voices available
			'en-US' => [
				[ 'id' => 'en-US-Standard-A', 'name' => 'Standard A (English US Female)', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'en-US-Standard-B', 'name' => 'Standard B (English US Male)', 'gender' => 'Male', 'type' => 'Standard' ],
				[ 'id' => 'en-US-Standard-C', 'name' => 'Standard C (English US Female)', 'gender' => 'Female', 'type' => 'Standard' ],
				[ 'id' => 'en-US-Standard-D', 'name' => 'Standard D (English US Male)', 'gender' => 'Male', 'type' => 'Standard' ],
			],
		];

		if ( ! empty( $language ) && isset( $voices[ $language ] ) ) {
			return $voices[ $language ];
		}

		// Return all voices if no language specified
		$all_voices = [];
		foreach ( $voices as $lang => $lang_voices ) {
			foreach ( $lang_voices as $voice ) {
				$voice['language'] = $lang;
				$all_voices[] = $voice;
			}
		}

		return $all_voices;
	}

	/**
	 * Validate API credentials
	 *
	 * @param array $credentials Optional credentials to validate.
	 * @return bool True if credentials are valid.
	 */
	public function validateCredentials( array $credentials = [] ): bool {
		$config = ! empty( $credentials ) ? $credentials : $this->config;

		return null !== GoogleCredentialsResolver::resolve( $config['credentials_path'] ?? '' );
	}

	/**
	 * Get remaining quota for this provider
	 *
	 * @return int|null Remaining characters/requests, null if unlimited.
	 */
	public function getRemainingQuota(): ?int {
		// Google Cloud TTS doesn't provide quota information via API
		return null;
	}

	/**
	 * Get provider-specific configuration schema
	 *
	 * @return array Configuration schema for admin interface.
	 */
	public function getConfigSchema(): array {
		return [
			'credentials_path' => [
				'type' => 'text',
				'label' => 'Service Account JSON Path',
				'required' => true,
				'description' => 'Path to Google Cloud service account JSON file',
			],
			'default_voice' => [
				'type' => 'select', // Should be populated via API or a more comprehensive static list
				'label' => 'Default Voice',
				'required' => true,
				'options' => $this->getSimplifiedVoiceList(),
				'default' => 'es-ES-Standard-A',
				'description' => 'Default Google Cloud TTS voice.',
			],
			'speaking_rate' => [
				'type' => 'number',
				'label' => 'Default Speaking Rate (0.25 - 4.0)',
				'required' => false,
				'default' => 1.0,
				'min' => 0.25,
				'max' => 4.0,
				'step' => 0.05,
				'description' => 'Adjusts the speed of speech. 1.0 is normal.',
			],
			'pitch' => [
				'type' => 'number',
				'label' => 'Default Pitch (-20.0 - 20.0)',
				'required' => false,
				'default' => 0.0,
				'min' => -20.0,
				'max' => 20.0,
				'step' => 0.5,
				'description' => 'Adjusts the pitch of speech. 0.0 is normal.',
			],
		];
	}

	private function getSimplifiedVoiceList(): array {
		$voices = $this->getAvailableVoices(''); // Get all voices
		$list = [];
		foreach ($voices as $voice) {
			$list[$voice['id']] = $voice['name'] . " ({$voice['language']})";
		}
		return $list;
	}
	
	/**
	 * Get provider name
	 *
	 * @return string Provider name.
	 */
	public function getName(): string {
		return $this->name;
	}

	/**
	 * Get provider display name
	 *
	 * @return string Human-readable provider name.
	 */
	public function getDisplayName(): string {
		return 'Google Cloud TTS';
	}

	/**
	 * Check if provider supports SSML
	 *
	 * @return bool True if SSML is supported.
	 */
	public function supportsSSML(): bool {
		return true;
	}

	/**
	 * Get supported audio formats
	 *
	 * @return array Array of supported formats.
	 */
	public function getSupportedFormats(): array {
		return [ 'mp3', 'wav', 'ogg' ];
	}

	/**
	 * Get cost per character for this provider
	 *
	 * @return float Cost per character in USD.
	 */
	public function getCostPerCharacter(): float {
		// Google Cloud TTS pricing: $4.00 per 1 million characters for Wavenet voices
		return 0.000004;
	}

	/**
	 * Preview voice with sample text
	 *
	 * @param string $voice_id Voice identifier.
	 * @param string $sample_text Sample text to synthesize.
	 * @param array  $options Additional options.
	 * @return AudioResult Preview audio result.
	 */
	public function previewVoice( string $voice_id, string $sample_text = '', array $options = [] ): AudioResult {
		if ( empty( $sample_text ) ) {
			$sample_text = 'Hola, esta es una muestra de voz de Google Cloud TTS.';
		}

		$options['voice'] = $voice_id;
		return $this->synthesize( $sample_text, $options );
	}

	/**
	 * Get voice details
	 *
	 * @param string $voice_id Voice identifier.
	 * @return array Voice details.
	 */
	public function getVoiceDetails( string $voice_id ): array {
		$voices = $this->getAvailableVoices();
		
		foreach ( $voices as $voice ) {
			if ( $voice['id'] === $voice_id ) {
				return $voice;
			}
		}

		return [
			'id' => $voice_id,
			'name' => $voice_id,
			'gender' => 'Unknown',
			'language' => 'es-MX',
			'type' => 'Wavenet',
		];
	}

	/**
	 * Check provider health/availability
	 *
	 * @return bool True if provider is available.
	 */
	public function isHealthy(): bool {
		return $this->isConfigured();
	}

	/**
	 * Get provider-specific error messages
	 *
	 * @param string $error_code Error code from provider.
	 * @return string Human-readable error message.
	 */
	public function getErrorMessage( string $error_code ): string {
		$error_messages = [
			'400' => 'Bad request - invalid parameters',
			'401' => 'Authentication failed - check credentials',
			'403' => 'Access forbidden - check permissions',
			'429' => 'Rate limit exceeded - too many requests',
			'500' => 'Google Cloud TTS service error',
		];

		return $error_messages[ $error_code ] ?? 'Unknown Google Cloud TTS error: ' . $error_code;
	}

	/**
	 * Check if provider is configured
	 *
	 * @return bool True if configured.
	 */
	public function isConfigured(): bool {
		return null !== GoogleCredentialsResolver::resolve( $this->config['credentials_path'] ?? '' );
	}

	/**
	 * Estimate audio duration based on text length
	 *
	 * @param string $text Text content.
	 * @return int Estimated duration in seconds.
	 */
	private function estimateAudioDuration( string $text ): int {
		// Rough estimation: 150 words per minute, average 5 characters per word
		$words = strlen( $text ) / 5;
		$minutes = $words / 150;
		return max( 1, round( $minutes * 60 ) );
	}
}