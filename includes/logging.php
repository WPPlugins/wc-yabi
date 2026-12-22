<?php
/**
 * Yabi diagnostic logging.
 *
 * @package yabi_wc
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'YABI_LOG_SCHEMA_VERSION', '1' );
define( 'YABI_LOG_RETENTION_DAYS', 15 );
define( 'YABI_LOG_MAX_RETENTION_DAYS', 365000 );

add_action( 'init', 'yabi_ensure_logs_table' );
add_action( 'yabi_cleanup_logs', 'yabi_clean_expired_logs' );

function yabi_validate_log_retention_days( $value )
{
	if ( ! is_string( $value ) || ! preg_match( '/^[1-9][0-9]*$/D', $value ) ) {
		return false;
	}

	return filter_var(
		$value,
		FILTER_VALIDATE_INT,
		array( 'options' => array( 'min_range' => 1, 'max_range' => YABI_LOG_MAX_RETENTION_DAYS ) )
	);
}

function yabi_get_log_retention_days()
{
	$days = get_option( 'yabi_log_retention_days', YABI_LOG_RETENTION_DAYS );
	if ( 0 === $days || '0' === $days ) {
		return 0;
	}

	$validated_days = is_int( $days ) && 0 < $days && YABI_LOG_MAX_RETENTION_DAYS >= $days
		? $days
		: yabi_validate_log_retention_days( $days );

	return false === $validated_days ? YABI_LOG_RETENTION_DAYS : $validated_days;
}

function yabi_get_log_retention_cutoff( $days = null )
{
	$days = null === $days ? yabi_get_log_retention_days() : $days;
	if ( 0 === $days ) {
		return null;
	}

	return gmdate(
		'Y-m-d H:i:s',
		current_time( 'timestamp', true ) - ( $days * DAY_IN_SECONDS )
	);
}

function yabi_ensure_logs_table()
{
	global $wpdb;

	if ( YABI_LOG_SCHEMA_VERSION !== get_option( 'yabi_logs_schema_version' ) ) {
		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$table = $wpdb->prefix . 'yabi_logs';
		$charset_collate = $wpdb->get_charset_collate();
		$sql = "CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL,
			level varchar(10) NOT NULL,
			event varchar(100) NOT NULL,
			outcome varchar(30) NOT NULL,
			operation varchar(100) NOT NULL DEFAULT '',
			order_id bigint(20) unsigned NULL,
			invoice_number varchar(100) NULL,
			elapsed_ms bigint(20) unsigned NULL,
			http_status smallint(5) unsigned NULL,
			api_error_code varchar(80) NULL,
			api_error_type varchar(80) NULL,
			summary varchar(300) NOT NULL DEFAULT '',
			recipient varchar(191) NULL,
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY event_created_at (event, created_at)
		) $charset_collate;";

		dbDelta( $sql );

		if ( empty( $wpdb->last_error ) ) {
			update_option( 'yabi_logs_schema_version', YABI_LOG_SCHEMA_VERSION, false );
		}
	}

	if ( false === wp_next_scheduled( 'yabi_cleanup_logs' ) ) {
		wp_schedule_event( time(), 'daily', 'yabi_cleanup_logs' );
	}
}

function yabi_unschedule_log_cleanup()
{
	wp_clear_scheduled_hook( 'yabi_cleanup_logs' );
}

function yabi_log_event( $event, $context = array() )
{
	global $wpdb;

	if ( ! is_string( $event ) || '' === trim( $event ) || ! is_array( $context ) ) {
		return false;
	}

	yabi_ensure_logs_table();
	yabi_clean_expired_logs();

	$allowed_keys = array(
		'level',
		'outcome',
		'operation',
		'order_id',
		'invoice_number',
		'elapsed_ms',
		'http_status',
		'api_error_code',
		'api_error_type',
		'summary',
		'recipient',
	);
	$context = array_intersect_key( $context, array_flip( $allowed_keys ) );
	$levels = array( 'info', 'warning', 'error' );
	$level = isset( $context['level'] ) && in_array( $context['level'], $levels, true )
		? $context['level']
		: 'info';

	$data = array(
		'created_at' => current_time( 'mysql', true ),
		'level' => $level,
		'event' => yabi_sanitize_log_identifier( $event, 100 ),
		'outcome' => yabi_sanitize_log_identifier( $context['outcome'] ?? 'info', 30 ),
		'operation' => yabi_sanitize_log_identifier( $context['operation'] ?? '', 100 ),
		'order_id' => isset( $context['order_id'] ) && is_numeric( $context['order_id'] )
			? max( 0, (int) $context['order_id'] )
			: null,
		'invoice_number' => isset( $context['invoice_number'] )
			? yabi_sanitize_log_text( $context['invoice_number'], 100 )
			: null,
		'elapsed_ms' => isset( $context['elapsed_ms'] ) && is_numeric( $context['elapsed_ms'] )
			? max( 0, (int) $context['elapsed_ms'] )
			: null,
		'http_status' => isset( $context['http_status'] ) && is_numeric( $context['http_status'] )
			? min( 599, max( 100, (int) $context['http_status'] ) )
			: null,
		'api_error_code' => isset( $context['api_error_code'] )
			? yabi_sanitize_log_identifier( $context['api_error_code'], 80 )
			: null,
		'api_error_type' => isset( $context['api_error_type'] )
			? yabi_sanitize_log_identifier( $context['api_error_type'], 80 )
			: null,
		'summary' => isset( $context['summary'] )
			? yabi_sanitize_log_summary( $context['summary'] )
			: '',
		'recipient' => isset( $context['recipient'] )
			? yabi_mask_log_recipient( $context['recipient'] )
			: null,
	);

	if ( '' === $data['event'] ) {
		return false;
	}

	if ( false === $wpdb->insert( $wpdb->prefix . 'yabi_logs', $data ) ) {
		error_log( 'Yabi diagnostic log write failed.' );
		return false;
	}

	return true;
}

function yabi_clean_expired_logs()
{
	global $wpdb;

	$cutoff = yabi_get_log_retention_cutoff();
	if ( null === $cutoff ) {
		return 0;
	}

	$table = $wpdb->prefix . 'yabi_logs';
	$query = $wpdb->prepare( "DELETE FROM $table WHERE created_at < %s", $cutoff );
	$deleted = $wpdb->query( $query );

	if ( false === $deleted ) {
		error_log( 'Yabi diagnostic log cleanup failed.' );
		return 0;
	}

	return (int) $deleted;
}

function yabi_get_logs_page( $page, $per_page = 50 )
{
	global $wpdb;

	yabi_clean_expired_logs();

	$page = max( 1, (int) $page );
	$per_page = min( 100, max( 1, (int) $per_page ) );
	$offset = ( $page - 1 ) * $per_page;
	$table = $wpdb->prefix . 'yabi_logs';
	$cutoff = yabi_get_log_retention_cutoff();
	$where = null === $cutoff ? '' : 'WHERE created_at >= %s';
	$select_query = "SELECT id, created_at, level, event, outcome, operation, order_id, invoice_number, elapsed_ms, http_status, api_error_code, api_error_type, summary, recipient
		FROM $table
		$where
		ORDER BY created_at DESC, id DESC
		LIMIT %d OFFSET %d";
	$select = null === $cutoff
		? $wpdb->prepare( $select_query, $per_page, $offset )
		: $wpdb->prepare( $select_query, $cutoff, $per_page, $offset );
	$count_query = "SELECT COUNT(*) FROM $table $where";
	$count = null === $cutoff
		? $count_query
		: $wpdb->prepare( $count_query, $cutoff );
	$items = $wpdb->get_results( $select, ARRAY_A );
	$total = $wpdb->get_var( $count );

	if ( null === $items || false === $items || null === $total || false === $total ) {
		error_log( 'Yabi diagnostic log read failed.' );
		return array(
			'items' => array(),
			'total' => 0,
			'error' => true,
		);
	}

	return array(
		'items' => is_array( $items ) ? $items : array(),
		'total' => (int) $total,
		'error' => false,
	);
}

function yabi_sanitize_log_summary( $text )
{
	if ( ! is_string( $text ) ) {
		return '';
	}

	$patterns = array(
		'/\bBearer\s+[A-Za-z0-9._~+\/=-]+/i' => 'Bearer [redacted]',
		'/\b(authorization|api[_-]?key|token|password|secret|client[_-]?secret)\b\s*[:=]\s*["\']?[^,;\s"\']+/i' => '$1=[redacted]',
		'/\b[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}\b/i' => '[email]',
		'/\bhttps?:\/\/\S+/i' => '[url]',
		'/(?<![A-Za-z0-9])\+?\d[\d\s().-]{6,}\d(?![A-Za-z0-9])/' => '[number]',
		'/\b\d{7,}\b/' => '[number]',
		'/\b[A-Za-z0-9_-]{32,}\b/' => '[redacted]',
	);

	$text = strip_tags( $text );
	$text = preg_replace( array_keys( $patterns ), array_values( $patterns ), $text );
	$text = preg_replace( '/\s+/', ' ', trim( $text ) );

	if ( ! is_string( $text ) ) {
		return 'Yabi returned an error.';
	}

	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 300 ) : substr( $text, 0, 300 );
}

function yabi_sanitize_log_text( $value, $max_length )
{
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	$value = trim( strip_tags( (string) $value ) );
	$value = preg_replace( '/[\r\n\t]+/', ' ', $value );
	$value = preg_replace( '/\s+/', ' ', $value );

	return function_exists( 'mb_substr' )
		? mb_substr( $value, 0, $max_length )
		: substr( $value, 0, $max_length );
}

function yabi_sanitize_log_identifier( $value, $max_length )
{
	$value = strtolower( yabi_sanitize_log_text( $value, $max_length ) );
	return preg_replace( '/[^a-z0-9_.-]/', '', $value );
}

function yabi_mask_log_recipient( $recipient )
{
	if ( ! is_string( $recipient ) || ! filter_var( $recipient, FILTER_VALIDATE_EMAIL ) ) {
		return null;
	}

	list( $local_part, $domain ) = explode( '@', $recipient, 2 );
	$first_character = function_exists( 'mb_substr' )
		? mb_substr( $local_part, 0, 1 )
		: substr( $local_part, 0, 1 );

	return $first_character . '***@' . $domain;
}
