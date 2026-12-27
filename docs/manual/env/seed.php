<?php
/**
 * Seeds the screenshot environment: a small bakery's shop whose WordPress sends its email through
 * Hermaily. Run inside wp-env:
 *
 *   npx @wordpress/env run cli wp eval-file wp-content/plugins/hermaily/docs/manual/env/seed.php en
 *
 * Idempotent: it overwrites the settings, empties the log and writes it again, so it can be run as
 * often as needed, in either language. Every address is on example.com/.net/.org and every key is a
 * fake one: the API itself is the mock in dfx-manual-hermaily-mock.php. Prints the log row ids the
 * screenshot script needs as JSON on the last line.
 */

if ( ! defined( 'WP_CLI' ) ) {
	exit( 'Run through WP-CLI.' );
}

$lang = isset( $args[0] ) && 'es' === $args[0] ? 'es' : 'en';
$es   = 'es' === $lang;

/* ------------------------------------------------------------- the site -- */

if ( ! is_plugin_active( 'hermaily/hermaily.php' ) ) {
	activate_plugin( 'hermaily/hermaily.php' );
}
Hermaily_Log::install();

// WordPress.org serves the plugin's translations once it is listed there; until then, the
// catalogue in the plugin is copied where WordPress looks for it.
wp_mkdir_p( WP_LANG_DIR . '/plugins' );
copy( WP_PLUGIN_DIR . '/hermaily/languages/hermaily-es_ES.mo', WP_LANG_DIR . '/plugins/hermaily-es_ES.mo' );

$site = $es ? 'Obrador del Norte' : 'Northwind Bakery';
update_option( 'blogname', $site );
update_option( 'blogdescription', $es ? 'Pan de masa madre y tartas por encargo' : 'Sourdough bread and cakes to order' );
update_option( 'timezone_string', $es ? 'Europe/Madrid' : 'Europe/London' );
update_option( 'date_format', $es ? 'j \d\e F \d\e Y' : 'F j, Y' );
update_option( 'time_format', 'H:i' );
update_option( 'admin_email', 'owner@example.com' );
update_option( 'new_admin_email', 'owner@example.com' );

// Changing the demo user's address would email the old one (through the mock, into the log).
add_filter( 'send_email_change_email', '__return_false' );

$admin = get_user_by( 'login', 'admin' );
wp_update_user(
	array(
		'ID'           => $admin->ID,
		'user_email'   => $es ? 'marta@example.com' : 'hannah@example.com',
		'first_name'   => $es ? 'Marta' : 'Hannah',
		'last_name'    => $es ? 'Ruiz' : 'Clarke',
		'display_name' => $es ? 'Marta Ruiz' : 'Hannah Clarke',
	)
);

// No dashboard welcome panel or pointers in the screenshots.
update_user_meta( $admin->ID, 'show_welcome_panel', 0 );
update_user_meta( $admin->ID, 'dismissed_wp_pointers', 'theme_editor_notice,plugin_editor_notice' );

/* --------------------------------------------------------- the settings -- */

update_option(
	'hermaily_settings',
	array(
		'api_key'    => 'hm_demo_000000000000000000000000',
		'from_email' => $es ? 'hola@example.com' : 'hello@example.com',
		'from_name'  => $site,
		'force_from' => true,
		'log_days'   => 30,
	),
	false
);
delete_option( 'hermaily_domain' );
delete_option( 'dfx_manual_scenario' );

/* -------------------------------------------------------------- the log -- */

global $wpdb;
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', Hermaily_Log::table() ) );

$now = time();

/**
 * A date for the log table (GMT) or for the API (ISO 8601).
 *
 * @param int  $time Timestamp.
 * @param bool $iso  ISO 8601 instead of MySQL.
 * @return string
 */
$at = static function ( $time, $iso = false ) {
	return gmdate( $iso ? 'Y-m-d\TH:i:s\Z' : 'Y-m-d H:i:s', $time );
};

$order = $es ? 'Tu pedido de Obrador del Norte' : 'Your Northwind Bakery order';

// Oldest first, so the newest gets the highest id and tops the list.
$rows = array(
	array(
		'key'     => 'complete',
		'ago'     => 6 * DAY_IN_SECONDS + 3 * HOUR_IN_SECONDS,
		'to'      => $es ? 'lucia.garcia@example.net' : 'olivia.brown@example.net',
		'subject' => $es ? "$order #1042 se ha completado" : "$order #1042 is now complete",
		'status'  => 'delivered',
		'id'      => '0193d1a0-11b2-7c40-8e21-3f6a90b1c201',
	),
	array(
		'key'     => 'new-order',
		'ago'     => 5 * DAY_IN_SECONDS + 7 * HOUR_IN_SECONDS,
		'to'      => 'owner@example.com',
		'subject' => $es ? "[$site] Nuevo pedido #1043" : "[$site]: New order #1043",
		'status'  => 'delivered',
		'id'      => '0193d6c4-52e9-7b1d-a7f0-0c84e3d5a302',
	),
	array(
		'key'     => 'bounced',
		'ago'     => 4 * DAY_IN_SECONDS + 2 * HOUR_IN_SECONDS,
		'to'      => $es ? 'jgomez@example.org' : 'j.smith@example.org',
		'subject' => $es ? "Hemos recibido tu pedido de $site" : "Your $site order has been received!",
		'status'  => 'bounced',
		'id'      => '0193dbe8-93a1-7f62-b5c3-6d17f2a8e403',
	),
	array(
		'key'     => 'password',
		'ago'     => 3 * DAY_IN_SECONDS + 5 * HOUR_IN_SECONDS,
		'to'      => $es ? 'pablo.martin@example.net' : 'noah.wilson@example.net',
		'subject' => $es ? "[$site] Restablecer la contraseña" : "[$site] Password Reset",
		'status'  => 'delivered',
		'id'      => '0193e10b-d457-7a08-9e64-81c5b3f7d504',
	),
	array(
		'key'     => 'spam',
		'ago'     => 2 * DAY_IN_SECONDS + 4 * HOUR_IN_SECONDS,
		'to'      => $es ? 'carmen.lopez@example.org' : 'emma.davis@example.org',
		'subject' => $es ? 'Novedades de la semana: roscón por encargo' : 'This week at the bakery: hot cross buns to order',
		'status'  => 'complained',
		'id'      => '0193e62f-1c0d-7e95-8a27-9b4f60c1e605',
	),
	array(
		'key'     => 'error',
		'ago'     => DAY_IN_SECONDS + 6 * HOUR_IN_SECONDS,
		'to'      => 'owner@example.com',
		'subject' => $es ? "[$site] Formulario de contacto: tarta de boda para junio" : "[$site] Contact form: wedding cake for June",
		'status'  => 'error',
		'id'      => null,
		'error'   => $es
			? 'Hermaily respondió 403: El remitente visitante@example.net no está en example.com, el dominio de esta clave de API.'
			: 'Hermaily answered 403: The sender visitor@example.net is not on example.com, the domain of this API key.',
	),
	array(
		'key'     => 'deferred',
		'ago'     => 2 * HOUR_IN_SECONDS,
		'to'      => $es ? 'sergio.navarro@example.net' : 'liam.taylor@example.net',
		'subject' => $es ? "$order #1047 está en camino" : "$order #1047 is on its way",
		'status'  => 'deferred',
		'id'      => '0193eb52-6db8-7c21-b3f9-2e7a84d0f706',
	),
	array(
		'key'     => 'recent',
		'ago'     => 12 * MINUTE_IN_SECONDS,
		'to'      => $es ? 'elena.sanz@example.org' : 'sophia.martin@example.org',
		'subject' => $es ? "Hemos recibido tu pedido de $site" : "Your $site order has been received!",
		'status'  => 'sent',
		'id'      => '0193f076-a8f3-7d4b-9c16-5f0b29e3a807',
	),
);

$ids      = array();
$messages = array();

foreach ( $rows as $row ) {
	$created = $now - $row['ago'];

	$wpdb->insert(
		Hermaily_Log::table(),
		array(
			'created_at' => $at( $created ),
			'updated_at' => $at( $created ),
			'message_id' => $row['id'],
			'recipients' => $row['to'],
			'subject'    => $row['subject'],
			'status'     => $row['status'],
			'error'      => $row['error'] ?? null,
		)
	);
	$ids[ $row['key'] ] = (int) $wpdb->insert_id;

	if ( ! $row['id'] ) {
		continue;
	}

	// What GET /v1/messages/{id} answers: the status and the events Hermaily recorded.
	$send   = array(
		'type'        => 'send',
		'occurred_at' => $at( $created + 1, true ),
		'recipient'   => $row['to'],
		'data'        => array(),
	);
	$events = array( $send );

	switch ( $row['status'] ) {
		case 'delivered':
		case 'complained':
			$events[] = array(
				'type'        => 'delivery',
				'occurred_at' => $at( $created + 4, true ),
				'recipient'   => $row['to'],
				'data'        => array( 'smtp_response' => '250 2.0.0 OK' ),
			);
			if ( 'password' === $row['key'] ) {
				$events[] = array(
					'type'        => 'open',
					'occurred_at' => $at( $created + 3 * MINUTE_IN_SECONDS, true ),
					'recipient'   => $row['to'],
					'data'        => array(),
				);
				$events[] = array(
					'type'        => 'click',
					'occurred_at' => $at( $created + 4 * MINUTE_IN_SECONDS, true ),
					'recipient'   => $row['to'],
					'data'        => array( 'link' => 'https://example.com/wp-login.php?action=rp' ),
				);
			}
			if ( 'complained' === $row['status'] ) {
				$events[] = array(
					'type'        => 'complaint',
					'occurred_at' => $at( $created + 2 * HOUR_IN_SECONDS, true ),
					'recipient'   => $row['to'],
					'data'        => array( 'feedback_type' => 'abuse' ),
				);
			}
			break;
		case 'bounced':
			$events[] = array(
				'type'        => 'bounce',
				'occurred_at' => $at( $created + 6, true ),
				'recipient'   => $row['to'],
				'data'        => array(
					'bounce_type' => 'permanent',
					'diagnostic'  => 'smtp; 550 5.1.1 The email account that you tried to reach does not exist',
				),
			);
			break;
		case 'deferred':
			$events[] = array(
				'type'        => 'delivery_delay',
				'occurred_at' => $at( $created + 5 * MINUTE_IN_SECONDS, true ),
				'recipient'   => $row['to'],
				'data'        => array( 'delay_type' => 'mailbox_full' ),
			);
			break;
	}

	// The most recent one has been delivered since the log last asked: opening it updates the row.
	$messages[ $row['id'] ] = array(
		'status' => 'sent' === $row['status'] ? 'delivered' : $row['status'],
		'events' => 'sent' === $row['status']
			? array(
				$send,
				array(
					'type'        => 'delivery',
					'occurred_at' => $at( $created + 3, true ),
					'recipient'   => $row['to'],
					'data'        => array( 'smtp_response' => '250 2.0.0 OK' ),
				),
			)
			: $events,
	);
}

update_option( 'dfx_manual_messages', $messages, false );

echo wp_json_encode( $ids ) . "\n";
