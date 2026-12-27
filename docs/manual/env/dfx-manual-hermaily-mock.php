<?php
/**
 * Screenshot environment only: a fake Hermaily API, so the manual's screenshots show every state
 * (verified domain, unverified, bad key, accepted and refused messages...) without a real key and
 * without a single request leaving the container.
 *
 * Every request to api.hermaily.com is answered here, through pre_http_request, the same way the
 * plugin's PHPUnit tests fake it. What it answers is the scenario: the "dfx_manual" cookie that
 * capture.js sets for each screenshot (JSON), or the "dfx_manual_scenario" option when there is no
 * cookie. Keys:
 *
 *   domain    verified (default), unverified, pending, paused, broadcast, unauthorized, missing
 *   send      ok (default), forbidden
 *   settings  values that replace the saved hermaily_settings (api_key, from_email...)
 *   constant  true to act as if wp-config.php defined HERMAILY_API_KEY
 *
 * Message statuses and events for GET /v1/messages/{id} come from the "dfx_manual_messages" option,
 * written by seed.php.
 *
 * Never ship this file: it lives in docs/manual/env/, outside the plugin package.
 */

defined( 'ABSPATH' ) || exit;

/**
 * The current scenario.
 *
 * @return array
 */
function dfx_manual_scenario() {
	static $scenario = null;

	if ( null === $scenario ) {
		$scenario = array();
		if ( isset( $_COOKIE['dfx_manual'] ) ) { // phpcs:ignore
			$decoded  = json_decode( rawurldecode( wp_unslash( $_COOKIE['dfx_manual'] ) ), true ); // phpcs:ignore
			$scenario = is_array( $decoded ) ? $decoded : array();
		} else {
			$option   = get_option( 'dfx_manual_scenario', array() );
			$scenario = is_array( $option ) ? $option : array();
		}
	}

	return $scenario;
}

/** The demo domain of every fake key. */
const DFX_MANUAL_DOMAIN = 'example.com';

// The key in wp-config.php, for the screenshot that shows the locked field.
if ( ! empty( dfx_manual_scenario()['constant'] ) && ! defined( 'HERMAILY_API_KEY' ) ) {
	define( 'HERMAILY_API_KEY', 'hm_demo_000000000000000000000000' );
}

// Settings for this screenshot, over the saved ones.
add_filter(
	'option_hermaily_settings',
	static function ( $value ) {
		$override = dfx_manual_scenario()['settings'] ?? null;

		return is_array( $override ) ? array_merge( is_array( $value ) ? $value : array(), $override ) : $value;
	}
);

// Ask the fake API about the domain on every page view: each screenshot may use another scenario.
add_filter( 'option_hermaily_domain', '__return_false' );

/**
 * A fake HTTP answer.
 *
 * @param int   $status HTTP status.
 * @param array $body   JSON body.
 * @return array
 */
function dfx_manual_answer( $status, array $body ) {
	return array(
		'headers'  => array( 'content-type' => 'application/json' ),
		'body'     => wp_json_encode( $body ),
		'response' => array(
			'code'    => $status,
			'message' => get_status_header_desc( $status ),
		),
		'cookies'  => array(),
		'filename' => null,
	);
}

/**
 * An API error, in the language the plugin asked for (Accept-Language), as Hermaily answers.
 *
 * @param int    $status HTTP status.
 * @param string $code   Error code.
 * @param string $en     English message.
 * @param string $es     Spanish message.
 * @param array  $args   Request arguments.
 * @return array
 */
function dfx_manual_error( $status, $code, $en, $es, $args ) {
	$spanish = 'es' === ( $args['headers']['Accept-Language'] ?? '' );

	return dfx_manual_answer(
		$status,
		array(
			'error' => array(
				'code'    => $code,
				'message' => $spanish ? $es : $en,
			),
		)
	);
}

add_filter(
	'pre_http_request',
	static function ( $preempt, $args, $url ) {
		if ( 'api.hermaily.com' !== wp_parse_url( $url, PHP_URL_HOST ) ) {
			return $preempt;
		}

		$scenario = dfx_manual_scenario();
		$path     = (string) wp_parse_url( $url, PHP_URL_PATH );

		if ( '/v1/domain' === $path ) {
			$state = $scenario['domain'] ?? 'verified';

			if ( 'unauthorized' === $state ) {
				return dfx_manual_error( 401, 'unauthorized', 'Invalid API key.', 'Clave de API no válida.', $args );
			}
			if ( 'missing' === $state ) {
				return dfx_manual_error( 404, 'not_found', 'Not found.', 'No encontrado.', $args );
			}

			return dfx_manual_answer(
				200,
				array(
					'domain'         => DFX_MANUAL_DOMAIN,
					'verified'       => 'unverified' !== $state,
					'stream'         => 'broadcast' === $state ? 'broadcast' : null,
					'account_status' => in_array( $state, array( 'pending', 'paused' ), true ) ? $state : 'active',
					'can_send'       => in_array( $state, array( 'verified', 'broadcast' ), true ),
				)
			);
		}

		if ( '/v1/send' === $path ) {
			$payload = json_decode( (string) $args['body'], true );
			$from    = (string) ( $payload['from'] ?? '' );

			if ( 'forbidden' === ( $scenario['send'] ?? 'ok' ) ) {
				$address = preg_match( '/<([^>]+)>/', $from, $m ) ? $m[1] : $from;
				return dfx_manual_error(
					403,
					'forbidden',
					sprintf( 'The sender %s is not on %s, the domain of this API key.', $address, DFX_MANUAL_DOMAIN ),
					sprintf( 'El remitente %s no está en %s, el dominio de esta clave de API.', $address, DFX_MANUAL_DOMAIN ),
					$args
				);
			}

			return dfx_manual_answer(
				202,
				array(
					'id'           => '0193f4c2-7d1e-7a35-9c1b-5e2f8a6d4b10',
					'to'           => $payload['to'] ?? array(),
					'submitted_at' => gmdate( 'c' ),
					'status'       => 'queued',
				)
			);
		}

		if ( preg_match( '#^/v1/messages/([A-Za-z0-9-]+)$#', $path, $match ) ) {
			$messages = get_option( 'dfx_manual_messages', array() );
			if ( ! isset( $messages[ $match[1] ] ) ) {
				return dfx_manual_error( 404, 'not_found', 'Message not found.', 'Mensaje no encontrado.', $args );
			}

			return dfx_manual_answer( 200, array_merge( array( 'id' => $match[1] ), $messages[ $match[1] ] ) );
		}

		return dfx_manual_error( 404, 'not_found', 'Not found.', 'No encontrado.', $args );
	},
	10,
	3
);
