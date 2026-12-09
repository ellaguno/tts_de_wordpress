<?php
/**
 * Google service-account OAuth helper
 *
 * @package WP_TTS
 */

namespace WP_TTS\Utils;

use WP_TTS\Exceptions\ProviderException;

/**
 * Obtains an OAuth2 access token from a Google service-account JSON file
 * using the JWT bearer flow (RFC 7523), without the Google Cloud SDK.
 *
 * Tokens are cached in a transient until shortly before they expire.
 */
class GoogleAuth {

	private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
	private const SCOPE     = 'https://www.googleapis.com/auth/cloud-platform';

	/**
	 * Get a valid access token for the given credentials file.
	 *
	 * @param string $credentials_path Absolute path to the service-account JSON.
	 * @return string Access token.
	 * @throws ProviderException If the file is invalid or the token request fails.
	 */
	public static function getAccessToken( string $credentials_path ): string {
		$cache_key = 'wp_tts_gtoken_' . md5( $credentials_path . '|' . (string) @filemtime( $credentials_path ) );
		$cached    = get_transient( $cache_key );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		$json  = file_get_contents( $credentials_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		$creds = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( ! is_array( $creds ) || empty( $creds['client_email'] ) || empty( $creds['private_key'] ) ) {
			throw new ProviderException( 'Google Cloud TTS: the credentials file is not a valid service-account JSON' );
		}

		$now    = time();
		$header = [ 'alg' => 'RS256', 'typ' => 'JWT' ];
		$claims = [
			'iss'   => $creds['client_email'],
			'scope' => self::SCOPE,
			'aud'   => $creds['token_uri'] ?? self::TOKEN_URL,
			'iat'   => $now,
			'exp'   => $now + 3600,
		];

		$unsigned = self::b64url( wp_json_encode( $header ) ) . '.' . self::b64url( wp_json_encode( $claims ) );
		$signature = '';
		$key       = openssl_pkey_get_private( $creds['private_key'] );
		if ( false === $key || ! openssl_sign( $unsigned, $signature, $key, OPENSSL_ALGO_SHA256 ) ) {
			throw new ProviderException( 'Google Cloud TTS: could not sign the authentication token (invalid private key?)' );
		}
		$jwt = $unsigned . '.' . self::b64url( $signature );

		$response = wp_remote_post(
			self::TOKEN_URL,
			[
				'timeout' => 20,
				'body'    => [
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $jwt,
				],
			]
		);

		if ( is_wp_error( $response ) ) {
			throw new ProviderException( esc_html( 'Google Cloud TTS authentication failed: ' . $response->get_error_message() ) );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $response ) || empty( $data['access_token'] ) ) {
			$msg = $data['error_description'] ?? ( $data['error'] ?? 'HTTP ' . wp_remote_retrieve_response_code( $response ) );
			throw new ProviderException( esc_html( 'Google Cloud TTS authentication failed: ' . $msg ) );
		}

		$ttl = max( 60, (int) ( $data['expires_in'] ?? 3600 ) - 300 );
		set_transient( $cache_key, $data['access_token'], $ttl );

		return $data['access_token'];
	}

	/**
	 * Base64url encode without padding.
	 *
	 * @param string $data Raw data.
	 * @return string Encoded string.
	 */
	private static function b64url( string $data ): string {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- JWT encoding.
	}
}
