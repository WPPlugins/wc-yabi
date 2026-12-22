<?php
/**
 * Yabi AJAX Handlers
 * 
 * @package yabi_wc
 * @version 4.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Registrar acciones AJAX
add_action( 'wp_ajax_yabi_generate_invoice', 'yabi_generate_invoice' );
add_action( 'wp_ajax_yabi_save_data', 'yabi_save_data' );
add_action( 'wp_ajax_yabi_save_prefix', 'yabi_save_prefix' );
add_action( 'wp_ajax_yabi_send_invoice', 'yabi_send_invoice' );
add_action( 'wp_ajax_yabi_update_resolution', 'yabi_update_resolution' );
add_action( 'wp_ajax_yabi_show_resolution', 'yabi_show_resolution' );
add_action( 'wp_ajax_yabi_create_prefix', 'yabi_create_prefix' );
add_action( 'wp_ajax_yabi_get_active_prefixes', 'yabi_get_active_prefixes' );
add_action( 'wp_ajax_yabi_get_last_invoice', 'yabi_get_last_invoice' );
add_action( 'wp_ajax_yabi_get_last_credit', 'yabi_get_last_credit' );
add_action( 'wp_ajax_yabi_cancel_invoice', 'yabi_cancel_invoice' );
add_action( 'wp_ajax_yabi_load_tab', 'yabi_load_tab' );
add_action( 'wp_ajax_yabi_save_settings', 'yabi_save_settings_ajax' );
add_action( 'wp_ajax_yabi_save_log_retention', 'yabi_save_log_retention' );

/**
 * Cargar contenido de tab via AJAX
 */
function yabi_load_tab()
{
	// Verificar nonce
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	
	// Verificar permisos
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}
	
	$tab = isset( $_POST['tab'] ) ? sanitize_text_field( $_POST['tab'] ) : 'information';
	$allowed_tabs = array( 'information', 'settings', 'dian', 'cancel_invoice', 'logs' );
	
	if ( ! in_array( $tab, $allowed_tabs ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid tab', 'yabi-wc' ) ) );
	}
	
	// Verificar que DIAN y cancel_invoice solo estén disponibles si hay configuración
	if ( in_array( $tab, array( 'dian', 'cancel_invoice' ) ) && false === get_option( 'yabi_settings' ) ) {
		wp_send_json_error( array( 'message' => __( 'Please configure settings first', 'yabi-wc' ) ) );
	}
	
	// Obtener contenido del tab
	ob_start();
	
	switch( $tab ) {
		case 'settings':
			require_once( YABI_PLUGIN_PATH . 'content/settings.php' );
			break;
		case 'dian':
			require_once( YABI_PLUGIN_PATH . 'content/dian.php' );
			break;
		case 'cancel_invoice':
			require_once( YABI_PLUGIN_PATH . 'content/cancel-invoice.php' );
			break;
		case 'logs':
			$page = max( 1, absint( $_POST['page'] ?? 1 ) );
			$log_retention_days = yabi_get_log_retention_days();
			$logs_page = yabi_get_logs_page( $page, 50 );
			require YABI_PLUGIN_PATH . 'content/logs.php';
			break;
		case 'information':
		default:
			require_once( YABI_PLUGIN_PATH . 'content/information.php' );
			break;
	}
	
	$content = ob_get_clean();
	
	wp_send_json_success( array( 'content' => $content, 'tab' => $tab ) );
}

/**
 * Guardar configuración via AJAX
 */
function yabi_save_settings_ajax()
{
	// Verificar nonce
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	
	// Verificar permisos
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}
	
	// Guardar configuración
	if ( isset( $_POST['invoice_name'] ) ) {
		if ( ! yabi_settings() ) {
			yabi_log_event( 'settings.save', array(
				'outcome' => 'failed',
				'summary' => 'Settings were not saved.',
			) );
			wp_send_json_error( array( 'message' => __( 'Please provide a valid email address.', 'yabi-wc' ) ) );
		}
		yabi_log_event( 'settings.save', array(
			'outcome' => 'success',
			'summary' => 'Settings saved.',
		) );
		wp_send_json_success( array( 'message' => __( 'Settings saved successfully!', 'yabi-wc' ) ) );
	}
	
	wp_send_json_error( array( 'message' => __( 'No data to save', 'yabi-wc' ) ) );
}

function yabi_save_log_retention()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$selection = isset( $_POST['retention'] ) && is_string( $_POST['retention'] )
		? sanitize_text_field( wp_unslash( $_POST['retention'] ) )
		: '';
	if ( in_array( $selection, array( '15', '30', '90' ), true ) ) {
		$days = (int) $selection;
	} elseif ( 'never' === $selection ) {
		$days = 0;
	} elseif ( 'custom' === $selection ) {
		$custom_days = isset( $_POST['custom_days'] ) && is_string( $_POST['custom_days'] )
			? wp_unslash( $_POST['custom_days'] )
			: '';
		$days = yabi_validate_log_retention_days( $custom_days );
		if ( false === $days ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid number of log retention days.', 'yabi-wc' ) ) );
		}
	} else {
		wp_send_json_error( array( 'message' => __( 'Please select a valid log retention period.', 'yabi-wc' ) ) );
	}

	update_option( 'yabi_log_retention_days', $days, false );
	wp_send_json_success( array( 'message' => __( 'Log retention settings saved.', 'yabi-wc' ) ) );
}

function yabi_cancel_invoice()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = 'FAIL';
	
	if( isset( $_POST[ 'post_id' ] ) && isset( $_POST[ 'razon' ] ) )
	{
		$post_id = sanitize_key( $_POST[ 'post_id' ] );
		$razon = sanitize_text_field( $_POST[ 'razon' ] );
		
		if( empty( $razon ) )
		{
			echo json_encode( array( 'error' => 1, 'message' => __( 'The reason is required', 'yabi-wc' ) ) );
			wp_die();
		}
		
		$order = wc_get_order( $post_id );
		if ( ! $order ) {
			echo json_encode( array( 'error' => 1, 'message' => __( 'Invoice not found', 'yabi-wc' ) ) );
			wp_die();
		}

		$yabi_invoice = yabi_get_order_meta( $order, 'yabi_invoice' );
		
		if( empty( $yabi_invoice ) || !isset( $yabi_invoice[ 'number' ] ) )
		{
			echo json_encode( array( 'error' => 1, 'message' => __( 'Invoice not found', 'yabi-wc' ) ) );
			wp_die();
		}
		
		$response = yabi_cancel_invoice_create(  $post_id, $yabi_invoice, $razon );
	}
	
	echo $response;
	
	wp_die();
}

function yabi_create_prefix()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = 'FAIL';
	
	$prefix = sanitize_text_field( $_POST[ 'prefix' ] ?? '' );
	$from = sanitize_text_field( $_POST[ 'from' ] ?? '' );
	$to = sanitize_text_field( $_POST[ 'to' ] ?? '' );
	
	$response = yabi_dian_create_prefix( $prefix, $from, $to );
	
	echo $response;
	
	wp_die();
}

function yabi_generate_invoice()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = 'FAIL';
	
	if( isset( $_POST[ 'post_id' ] ) )
	{
		$post_id = sanitize_key( $_POST[ 'post_id' ] );
		$payment_options = null;
		if ( isset( $_POST['payment_type'] ) ) {
			$payment_type = $_POST['payment_type'];
			if ( ! is_string( $payment_type ) || ! in_array( $payment_type, array( 'IN_CASH', 'CREDIT' ), true ) ) {
				echo json_encode( array( 'error' => 1, 'message' => __( 'Invalid payment type.', 'yabi-wc' ) ) );
				wp_die();
			}

			$payment_options = array( 'payment_type' => $payment_type );
			if ( 'CREDIT' === $payment_type ) {
				$days = $_POST['credit_days'] ?? '';
				$credit_days = is_string( $days ) && preg_match( '/^[1-9][0-9]*$/D', $days )
					? filter_var( $days, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => 365 * ( 9999 - (int) date( 'Y' ) ) ) ) )
					: false;
				if ( false === $credit_days ) {
					echo json_encode( array( 'error' => 1, 'message' => __( 'Please enter a valid number of credit days.', 'yabi-wc' ) ) );
					wp_die();
				}
				$payment_options['credit_days'] = $credit_days;
			}
		}

		$response = yabi_create_invoice( $post_id, $payment_options );
	}
	
	echo $response;
	
	wp_die();
}

function yabi_save_data()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		echo 'FAIL';
		wp_die();
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		echo 'FAIL';
		wp_die();
	}

	if( isset( $_POST[ 'name' ] ) && isset( $_POST[ 'identifier' ] ) )
	{
		$post_id = sanitize_key( $_POST[ 'post_id' ] );
		$order = wc_get_order( $post_id );
		if ( ! $order ) {
			echo 'FAIL';
			wp_die();
		}

		$address = sanitize_text_field( $_POST[ 'address' ] );
		$email = sanitize_email( $_POST[ 'email' ] );
		$name = sanitize_text_field( $_POST[ 'name' ] );
		$lastname = sanitize_text_field( $_POST[ 'lastname' ] );
		$note_name = sanitize_text_field( $_POST[ 'note_name' ] );
		$note_value = sanitize_text_field( $_POST[ 'note_value' ] );
		$identifier = sanitize_text_field( $_POST[ 'identifier' ] );
		$observations = sanitize_text_field( $_POST[ 'observations' ] );
		$type_document = sanitize_text_field( $_POST[ 'type_document' ] );
		$telephone = sanitize_text_field( $_POST[ 'telephone' ] );
		$type_person = sanitize_text_field( $_POST[ 'type_person' ] );
		$commercialname = sanitize_text_field( $_POST[ 'commercialname' ] );
		$second_name = sanitize_text_field( $_POST[ 'second_name' ] );
		$second_last_name = sanitize_text_field( $_POST[ 'second_last_name' ] );
		$identifier_digit = sanitize_text_field( $_POST[ 'identifier_digit' ] );
		$city = sanitize_text_field( $_POST[ 'city' ] );
		$citycode = sanitize_text_field( $_POST[ 'citycode' ] );
		
		$person = array(
			'type_person' 		=> $type_person,			
			'address' 			=> $address, 
			'commercialname' 	=> $commercialname,
			'email' 			=> $email, 
			'identifier' 		=> $identifier,
			'lastname' 			=> $lastname, 
			'name' 				=> $name,
			'note_name'			=> $note_name,	
			'note_value' 		=> $note_value, 
			'observations' 		=> $observations,
			'telephone' 		=> $telephone,
			'type_document' 	=> $type_document,
			'second_name' 		=> $second_name,
			'second_last_name' 	=> $second_last_name,
			'identifier_digit' 	=> $identifier_digit,	
			'citycode'			=> $citycode,
			'city'				=> $city,		
		);
		
		$saved = yabi_update_order_meta( $order, 'yabi_order_meta', $person );
		yabi_log_event( 'invoice_data.save', array(
			'outcome' => $saved ? 'success' : 'failed',
			'summary' => $saved ? 'Invoice data saved.' : 'Invoice data was not saved.',
		) );
		
		echo 'GOOD';
	}	
	else
	{
		echo 'FAIL';
	}
	
	wp_die();
}

function yabi_save_prefix()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = 'FAIL';
	
	if( isset( $_POST[ 'prefix' ] ) )
	{
		$prefix = sanitize_text_field( $_POST[ 'prefix' ] );
		
		$response = yabi_dian_save_prefix( $prefix );
	}
	
	echo $response;
	
	wp_die();
}

function yabi_send_invoice()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = 'FAIL';
	
	if( isset( $_POST[ 'post_id' ] ) && isset( $_POST[ 'nombre' ] ) && isset( $_POST[ 'email' ] ) )
	{
		$post_id = sanitize_key( $_POST[ 'post_id' ] );
		$nombre = sanitize_text_field( $_POST[ 'nombre' ] );
		$email = sanitize_email( $_POST[ 'email' ] );
		$to_registered_recipient = isset( $_POST['copy_to_registered'] )
			&& '1' === sanitize_text_field( wp_unslash( $_POST['copy_to_registered'] ) );
		
		$response = yabi_send_email( $post_id, $email, $nombre, $to_registered_recipient );
	}
	
	echo $response;
	
	wp_die();
}

function yabi_show_resolution()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$cancel = false;
	$response = 'FAIL';
	
	if( isset( $_POST[ 'cancel' ] ) && 'true' === $_POST[ 'cancel' ] )
	{
		$cancel = true;
	}

	$response = yabi_dian_show_prefixes( $cancel );
	
	echo $response;
	
	wp_die();
}

function yabi_update_resolution()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json_error( array( 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = yabi_dian_update_resolution();
	
	echo $response;
	
	wp_die();
}

function yabi_get_active_prefixes()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json( array( 'error' => 1, 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json( array( 'error' => 1, 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = array( 'error' => 1, 'message' => 'FAIL' );
	
	if( isset( $_POST[ 'type' ] ) && in_array( $_POST[ 'type' ], array( 'invoice', 'credit' ) ) )
	{
		$is_credit = ( 'credit' === $_POST[ 'type' ] );
		$raw_response = yabi_dian_show_prefixes( $is_credit );
		
		$data = json_decode( $raw_response, true );
		
		if( isset( $data[ 'error' ] ) && 2 === $data[ 'error' ] && isset( $data[ 'message' ] ) )
		{
			$nodes = $data[ 'message' ];
			$active_prefixes = array();
			$current_date = current_time( 'Y-m-d' );
			
			foreach( $nodes as $item )
			{
				if( isset( $item[ 'node' ] ) )
				{
					$node = $item[ 'node' ];
					$start_date = isset( $node[ 'startDate' ] ) ? substr( $node[ 'startDate' ], 0, 10 ) : '';
					$end_date = isset( $node[ 'endDate' ] ) ? substr( $node[ 'endDate' ], 0, 10 ) : '';
					
					if( !empty( $start_date ) && !empty( $end_date ) )
					{
						if( $current_date >= $start_date && $current_date <= $end_date )
						{
							$active_prefixes[] = array(
								'prefix' => isset( $node[ 'prefix' ] ) ? $node[ 'prefix' ] : '',
								'startDate' => $start_date,
								'endDate' => $end_date
							);
						}
					}
				}
			}
			
			$response = array( 'error' => 0, 'data' => $active_prefixes );
		}
	}
	
	wp_send_json( $response );
}

function yabi_get_last_invoice()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json( array( 'error' => 1, 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json( array( 'error' => 1, 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = array( 'error' => 1, 'message' => 'FAIL' );
	
	$raw_response = yabi_last_invoice();
	
	if( isset( $raw_response[ 'data' ] ) && isset( $raw_response[ 'data' ][ 'invoices' ] ) && isset( $raw_response[ 'data' ][ 'invoices' ][ 'edges' ] ) )
	{
		$edges = $raw_response[ 'data' ][ 'invoices' ][ 'edges' ];
		
		if( !empty( $edges ) && isset( $edges[ 0 ][ 'node' ] ) )
		{
			$node = $edges[ 0 ][ 'node' ];
			
			if( isset( $node[ 'documentType' ] ) && 'SALES_INVOICE' === $node[ 'documentType' ] )
			{
				$response = array(
					'error' => 0,
					'invoice_id' => isset( $node[ 'id' ] ) ? $node[ 'id' ] : '',
					'uid' => isset( $node[ 'uid' ] ) ? $node[ 'uid' ] : '',
					'documentUid' => isset( $node[ 'documentUid' ] ) ? $node[ 'documentUid' ] : ''
				);
			}
			else
			{
				$response = array( 'error' => 1, 'message' => __( 'Document type is not SALES_INVOICE', 'yabi-wc' ) );
			}
		}
		else
		{
			$response = array( 'error' => 1, 'message' => __( 'No invoices found', 'yabi-wc' ) );
		}
	}
	
	wp_send_json( $response );
}

function yabi_get_last_credit()
{
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'yabi_admin_nonce' ) ) {
		wp_send_json( array( 'error' => 1, 'message' => __( 'Security check failed', 'yabi-wc' ) ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json( array( 'error' => 1, 'message' => __( 'Permission denied', 'yabi-wc' ) ) );
	}

	$response = array( 'error' => 1, 'message' => 'FAIL' );
	
	$raw_response = yabi_last_credit();
	
	if( isset( $raw_response[ 'data' ] ) && isset( $raw_response[ 'data' ][ 'creditNotes' ] ) && isset( $raw_response[ 'data' ][ 'creditNotes' ][ 'edges' ] ) )
	{
		$edges = $raw_response[ 'data' ][ 'creditNotes' ][ 'edges' ];
		
		if( !empty( $edges ) && isset( $edges[ 0 ][ 'node' ] ) )
		{
			$node = $edges[ 0 ][ 'node' ];
			
			if( isset( $node[ 'documentType' ] ) && 'CREDIT_NOTE' === $node[ 'documentType' ] )
			{
				$response = array(
					'error' => 0,
					'credit_id' => isset( $node[ 'id' ] ) ? $node[ 'id' ] : '',
					'uid' => isset( $node[ 'uid' ] ) ? $node[ 'uid' ] : '',
					'documentUid' => isset( $node[ 'documentUid' ] ) ? $node[ 'documentUid' ] : ''
				);
			}
			else
			{
				$response = array( 'error' => 1, 'message' => __( 'Document type is not CREDIT_NOTE', 'yabi-wc' ) );
			}
		}
		else
		{
			$response = array( 'error' => 1, 'message' => __( 'No credit notes found', 'yabi-wc' ) );
		}
	}
	
	wp_send_json( $response );
}


