<?php

namespace WP_TTS\Providers;

use WP_TTS\Interfaces\TTSProviderInterface;
use WP_TTS\Interfaces\AudioResult;
use WP_TTS\Exceptions\ProviderException;
use WP_TTS\Utils\Logger;
use WP_TTS\Utils\TextChunker;

/**
 * Cartesia TTS Provider
 *
 * Text-to-speech through the Cartesia Sonic REST API (POST /tts/bytes),
 * which returns the complete MP3 file in the response body.
 *
 * @package WP_TTS\Providers
 * @since 2.1.0
 */
class CartesiaProvider implements TTSProviderInterface {

	/**
	 * API base URL.
	 */
	const API_BASE = 'https://api.cartesia.ai';

	/**
	 * API version sent in the required Cartesia-Version header.
	 */
	const API_VERSION = '2026-08-14';

	/**
	 * Default model. sonic-3.6 tracks the latest stable snapshot and supports Spanish.
	 */
	const DEFAULT_MODEL = 'sonic-3.6';

	/**
	 * Transient used to cache the voice list (the API is paginated, 100 per page).
	 */
	const VOICES_TRANSIENT = 'wp_tts_cartesia_voices';

	/**
	 * Provider name
	 *
	 * @var string
	 */
	private $name = 'cartesia';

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
	 * Models selectable in the admin.
	 *
	 * @return array model_id => label.
	 */
	public static function getModels(): array {
		return [
			'sonic-3.6'    => 'Sonic 3.6 (recomendado)',
			'sonic-3.5'    => 'Sonic 3.5',
			'sonic-3'      => 'Sonic 3',
			'sonic-latest' => 'Sonic latest',
		];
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

		return new AudioResult(
			$result['audio_data'],
			$result['format'],
			$result['duration'],
			[
				'provider'        => $this->name,
				'voice'           => $result['voice'],
				'character_count' => mb_strlen( $text ),
			]
		);
	}

	/**
	 * Generate speech from text
	 *
	 * @param string $text Text to convert.
	 * @param array  $options TTS options (voice, model_id, language, speed).
	 * @return array Raw audio data and metadata.
	 * @throws ProviderException If generation fails.
	 */
	public function generateSpeech( string $text, array $options = [] ): array {
		if ( ! $this->isConfigured() ) {
			$this->logger->error( 'Cartesia provider is not configured. API key is missing.' );
			throw new ProviderException( 'Cartesia provider is not properly configured (API key missing)' );
		}

		$voice_id = ! empty( $options['voice'] ) ? $options['voice'] : ( $this->config['default_voice'] ?? '' );
		if ( empty( $voice_id ) ) {
			// Cartesia has no implicit default voice: pick the first Spanish
			// voice available to the account rather than failing outright.
			$voices   = $this->fetchVoicesFromAPI();
			$voice_id = $voices[0]['id'] ?? '';
		}
		if ( empty( $voice_id ) ) {
			throw new ProviderException( 'Cartesia: no voice configured. Select a default voice in the provider settings.' );
		}

		$model_id = ! empty( $options['model_id'] ) ? $options['model_id'] : ( $this->config['model'] ?? self::DEFAULT_MODEL );
		if ( ! isset( self::getModels()[ $model_id ] ) ) {
			$model_id = self::DEFAULT_MODEL;
		}
		$language = ! empty( $options['language'] ) ? $options['language'] : ( $this->config['language'] ?? 'es' );
		$speed    = (float) ( $options['speed'] ?? $this->config['speed'] ?? 1.0 );
		// API range for generation_config.speed is 0.6 – 1.5.
		$speed = max( 0.6, min( 1.5, $speed ?: 1.0 ) );

		$this->logger->info( 'Starting Cartesia TTS generation', [
			'text_length' => mb_strlen( $text ),
			'voice_id'    => $voice_id,
			'model_id'    => $model_id,
			'language'    => $language,
			'speed'       => $speed,
		] );

		try {
			$chunks       = TextChunker::chunkText( $text, 'cartesia' );
			$audio_chunks = [];
			$total        = count( $chunks );

			foreach ( $chunks as $index => $chunk ) {
				$audio_chunks[] = $this->requestSpeech( $chunk, $voice_id, $model_id, $language, $speed, $index + 1, $total );
			}

			$audio_data = implode( '', $audio_chunks );

			$this->logger->info( 'Cartesia TTS generation completed', [
				'audio_data_size'  => strlen( $audio_data ),
				'chunks_processed' => $total,
			] );

			return [
				'success'    => true,
				'audio_data' => $audio_data,
				'provider'   => $this->name,
				'voice'      => $voice_id,
				'format'     => 'mp3',
				'duration'   => $this->estimateAudioDuration( $text, $speed ),
				'metadata'   => [
					'model_id'         => $model_id,
					'language'         => $language,
					'characters'       => mb_strlen( $text ),
					'chunks_processed' => $total,
					'data_size'        => strlen( $audio_data ),
				],
			];
		} catch ( ProviderException $e ) {
			throw $e;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Cartesia TTS generation failed', [ 'error' => $e->getMessage() ] );
			throw new ProviderException( esc_html( 'Cartesia TTS generation failed: ' . $e->getMessage() ) );
		}
	}

	/**
	 * Single /tts/bytes request.
	 *
	 * @param string $text Text chunk.
	 * @param string $voice_id Voice ID.
	 * @param string $model_id Model ID.
	 * @param string $language Language code (e.g. es, es-MX).
	 * @param float  $speed Speech speed (0.6 – 1.5).
	 * @param int    $chunk_number Chunk number (for logging).
	 * @param int    $total_chunks Total chunks (for logging).
	 * @return string MP3 bytes.
	 * @throws ProviderException If the request fails.
	 */
	private function requestSpeech( string $text, string $voice_id, string $model_id, string $language, float $speed, int $chunk_number = 1, int $total_chunks = 1 ): string {
		$body = [
			'model_id'      => $model_id,
			'transcript'    => $text,
			'voice'         => [ 'id' => $voice_id ],
			'language'      => $language,
			'output_format' => [
				'container'   => 'mp3',
				'sample_rate' => 44100,
				'bit_rate'    => 128000,
			],
		];

		// generation_config is only accepted by sonic-3 and newer (all models
		// offered here); send it only when it changes something.
		if ( abs( $speed - 1.0 ) > 0.001 ) {
			$body['generation_config'] = [ 'speed' => round( $speed, 2 ) ];
		}

		$response = wp_remote_post( self::API_BASE . '/tts/bytes', [
			'headers' => $this->getHeaders( [ 'Content-Type' => 'application/json' ] ),
			'body'    => wp_json_encode( $body ),
			'timeout' => 90,
		] );

		if ( is_wp_error( $response ) ) {
			$this->logger->error( 'Cartesia API request failed (wp_error)', [ 'error_message' => $response->get_error_message() ] );
			throw new ProviderException( esc_html( 'Cartesia API request failed: ' . $response->get_error_message() ) );
		}

		$code          = (int) wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		if ( 200 !== $code || '' === $response_body ) {
			$error_message = $this->extractErrorMessage( $response_body ) ?: $this->getErrorMessage( (string) $code );
			$this->logger->error( 'Cartesia API returned an error', [
				'response_code' => $code,
				'error_message' => $error_message,
				'chunk'         => "{$chunk_number}/{$total_chunks}",
			] );
			throw new ProviderException( esc_html( "Cartesia API error ({$code}) on chunk {$chunk_number}/{$total_chunks}: {$error_message}" ) );
		}

		// Errors come back as JSON; make sure we never store a JSON error as an .mp3.
		$content_type = (string) wp_remote_retrieve_header( $response, 'content-type' );
		if ( false !== stripos( $content_type, 'json' ) ) {
			$error_message = $this->extractErrorMessage( $response_body ) ?: 'Unexpected JSON response';
			throw new ProviderException( esc_html( "Cartesia API returned no audio on chunk {$chunk_number}/{$total_chunks}: {$error_message}" ) );
		}

		return $response_body;
	}

	/**
	 * Pull a readable message out of an error body.
	 *
	 * @param string $body Response body.
	 * @return string Message or empty string.
	 */
	private function extractErrorMessage( string $body ): string {
		$data = json_decode( $body, true );
		if ( is_array( $data ) ) {
			foreach ( [ 'message', 'error', 'detail', 'title' ] as $key ) {
				if ( ! empty( $data[ $key ] ) ) {
					return is_string( $data[ $key ] ) ? $data[ $key ] : (string) wp_json_encode( $data[ $key ] );
				}
			}
		}
		return mb_substr( wp_strip_all_tags( $body ), 0, 300 );
	}

	/**
	 * Common request headers.
	 *
	 * @param array $extra Additional headers.
	 * @return array Headers.
	 */
	private function getHeaders( array $extra = [] ): array {
		return array_merge( [
			'Authorization'    => 'Bearer ' . $this->config['api_key'],
			'Cartesia-Version' => self::API_VERSION,
		], $extra );
	}

	/**
	 * Get available voices
	 *
	 * @param string $language Language code (optional; only the base language is used).
	 * @return array Available voices.
	 */
	public function getAvailableVoices( string $language = 'es-MX' ): array {
		return $this->fetchVoicesFromAPI();
	}

	/**
	 * Fetch Spanish voices (public + the account's own) from the API.
	 *
	 * Cached for 12 hours; the cache is keyed on the API key so changing it
	 * refreshes the list.
	 *
	 * @return array Voices or empty array on failure.
	 */
	private function fetchVoicesFromAPI(): array {
		if ( ! $this->isConfigured() ) {
			return [];
		}

		$language  = substr( (string) ( $this->config['language'] ?? 'es' ), 0, 2 ) ?: 'es';
		$cache_key = self::VOICES_TRANSIENT . '_' . md5( $this->config['api_key'] . '|' . $language );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached ) ) {
			return $cached;
		}

		$voices         = [];
		$starting_after = '';

		// At most 5 pages (500 voices) to keep the admin request bounded.
		for ( $page = 0; $page < 5; $page++ ) {
			$args = [
				'limit'    => 100,
				'language' => $language,
			];
			if ( $starting_after ) {
				$args['starting_after'] = $starting_after;
			}

			$response = wp_remote_get( add_query_arg( $args, self::API_BASE . '/voices' ), [
				'headers' => $this->getHeaders( [ 'Accept' => 'application/json' ] ),
				'timeout' => 15,
			] );

			if ( is_wp_error( $response ) ) {
				$this->logger->warning( 'Failed to fetch voices from Cartesia API', [ 'error' => $response->get_error_message() ] );
				break;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				$this->logger->warning( 'Cartesia voices API returned non-200 status', [ 'status' => $code ] );
				break;
			}

			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $data ) || ! isset( $data['data'] ) || ! is_array( $data['data'] ) ) {
				$this->logger->warning( 'Invalid voices response from Cartesia API' );
				break;
			}

			foreach ( $data['data'] as $voice ) {
				if ( empty( $voice['id'] ) || empty( $voice['name'] ) ) {
					continue;
				}
				if ( isset( $voice['status'] ) && 'active' !== $voice['status'] ) {
					continue;
				}
				$voices[] = [
					'id'          => $voice['id'],
					'name'        => $voice['name'],
					'language'    => $this->getVoiceLocale( $voice ),
					'gender'      => $this->mapGender( $voice['gender'] ?? '' ),
					'description' => $voice['tagline'] ?? '',
					'is_owner'    => ! empty( $voice['is_owner'] ),
				];
			}

			if ( empty( $data['has_more'] ) || empty( $data['next_page'] ) ) {
				break;
			}
			$starting_after = (string) $data['next_page'];
		}

		if ( ! empty( $voices ) ) {
			// Account-owned (cloned) voices first, then by name.
			usort( $voices, function ( $a, $b ) {
				if ( $a['is_owner'] !== $b['is_owner'] ) {
					return $a['is_owner'] ? -1 : 1;
				}
				return strcasecmp( $a['name'], $b['name'] );
			} );
			set_transient( $cache_key, $voices, 12 * HOUR_IN_SECONDS );
			$this->logger->info( 'Fetched voices from Cartesia API', [ 'count' => count( $voices ) ] );
		}

		return $voices;
	}

	/**
	 * Best locale label for a voice (native accent first).
	 *
	 * @param array $voice Voice object from the API.
	 * @return string Locale such as es-MX.
	 */
	private function getVoiceLocale( array $voice ): string {
		if ( ! empty( $voice['accents'] ) && is_array( $voice['accents'] ) ) {
			foreach ( $voice['accents'] as $accent ) {
				if ( ! empty( $accent['is_native'] ) && ! empty( $accent['locale'] ) ) {
					return $accent['locale'];
				}
			}
		}
		return (string) ( $voice['language'] ?? '' );
	}

	/**
	 * Map Cartesia gender values to the plugin's labels.
	 *
	 * @param string $gender API gender.
	 * @return string Gender label.
	 */
	private function mapGender( string $gender ): string {
		switch ( $gender ) {
			case 'feminine':
				return 'Female';
			case 'masculine':
				return 'Male';
			case 'gender_neutral':
				return 'Neutral';
			default:
				return 'Unknown';
		}
	}

	/**
	 * Validate API credentials
	 *
	 * @param array $credentials Optional credentials to validate.
	 * @return bool True if credentials are present.
	 */
	public function validateCredentials( array $credentials = [] ): bool {
		$config = ! empty( $credentials ) ? $credentials : $this->config;
		return ! empty( $config['api_key'] );
	}

	/**
	 * Get remaining quota for this provider
	 *
	 * @return int|null Null: the API exposes no quota endpoint.
	 */
	public function getRemainingQuota(): ?int {
		return null;
	}

	/**
	 * Get provider-specific configuration schema
	 *
	 * @return array Configuration schema.
	 */
	public function getConfigSchema(): array {
		return [
			'api_key'       => [
				'type'        => 'password',
				'label'       => 'Cartesia API Key',
				'required'    => true,
				'description' => 'API key from play.cartesia.ai (sk_car_...)',
			],
			'default_voice' => [
				'type'        => 'text',
				'label'       => 'Default Voice ID',
				'required'    => false,
				'description' => 'Cartesia voice ID (UUID).',
			],
			'model'         => [
				'type'    => 'select',
				'label'   => 'Model',
				'options' => self::getModels(),
				'default' => self::DEFAULT_MODEL,
			],
			'language'      => [
				'type'    => 'text',
				'label'   => 'Language',
				'default' => 'es',
			],
			'speed'         => [
				'type'    => 'number',
				'label'   => 'Speed (0.6 – 1.5)',
				'default' => 1.0,
				'min'     => 0.6,
				'max'     => 1.5,
				'step'    => 0.05,
			],
		];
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
		return 'Cartesia';
	}

	/**
	 * Check if provider supports SSML
	 *
	 * @return bool False: Cartesia uses its own inline tags, not SSML.
	 */
	public function supportsSSML(): bool {
		return false;
	}

	/**
	 * Get supported audio formats
	 *
	 * @return array Supported formats.
	 */
	public function getSupportedFormats(): array {
		return [ 'mp3', 'wav' ];
	}

	/**
	 * Get cost per character for this provider
	 *
	 * @return float Approximate cost per character in USD (varies by plan).
	 */
	public function getCostPerCharacter(): float {
		return 0.00004;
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
			$sample_text = 'Hola, esta es una muestra de voz de Cartesia.';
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
		foreach ( $this->getAvailableVoices() as $voice ) {
			if ( $voice['id'] === $voice_id ) {
				return $voice;
			}
		}

		return [
			'id'     => $voice_id,
			'name'   => $voice_id,
			'gender' => 'Unknown',
		];
	}

	/**
	 * Check provider health/availability
	 *
	 * @return bool True if provider is configured.
	 */
	public function isHealthy(): bool {
		return $this->isConfigured();
	}

	/**
	 * Get provider-specific error messages
	 *
	 * @param string $error_code HTTP status code.
	 * @return string Human-readable error message.
	 */
	public function getErrorMessage( string $error_code ): string {
		$messages = [
			'400' => 'Bad request - invalid parameters (check voice ID, model and language)',
			'401' => 'Authentication failed - check API key',
			'402' => 'Payment required - out of credits',
			'403' => 'Access forbidden - check permissions',
			'404' => 'Voice not found',
			'422' => 'Validation error - check input parameters',
			'429' => 'Rate limit exceeded - too many requests',
			'500' => 'Cartesia service error',
		];

		return $messages[ $error_code ] ?? 'Unknown Cartesia error: ' . $error_code;
	}

	/**
	 * Check if provider is configured
	 *
	 * @return bool True if configured.
	 */
	public function isConfigured(): bool {
		return ! empty( $this->config['api_key'] );
	}

	/**
	 * Estimate audio duration based on text length
	 *
	 * @param string $text Text content.
	 * @param float  $speed Speech speed.
	 * @return int Estimated duration in seconds.
	 */
	private function estimateAudioDuration( string $text, float $speed = 1.0 ): int {
		// ~150 words per minute, ~5 characters per word.
		$minutes = ( mb_strlen( $text ) / 5 ) / 150;
		return (int) max( 1, round( $minutes * 60 / max( 0.1, $speed ) ) );
	}
}
