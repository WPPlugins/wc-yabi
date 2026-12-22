<?php
/** 
 *
 * @since             1.0.0
 * @package           yabi_wc
 *
 * @wordpress-plugin
 * Plugin Name:       Yabi einvoice for WooCommerce
 * Plugin URI:        https://mireunion.com/yabi
 * Description:       Create your electronic invoices of purchases made in woocommerce with Yabi
 * Version:           4.1.6
 * Author:            Mex Avila
 * Author URI:        https://datakun.com/
 * License:           GPL-3.0
 * License URI:       http://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain:       yabi-wc
 * Domain Path:       /languages
 * Network:			  true
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Invalid request.' );
}

global $yabi_thetypes;

$yabi_thetypes = array( 
	'CC' 	=> 'Cédula de ciudadanía',
	'NIT' 	=> 'NIT',
	'TI' 	=> 'Tarjeta de identidad',
	'TE' 	=> 'Tarjeta de extranjería',
	'CE' 	=> 'Cédula de extranjería',
	'P' 	=> 'Pasaporte',
	'RC'	=> 'Registro Civil',
	'DIE' 	=> 'Documento de identificación extranjero',
	'NITE'	=> 'Número de Identificación Tributaria Extranjera',
	'NUIP' 	=> 'Número Único de Identificación Personal'
);

define( 'YABI_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'YABI_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'YABI_VERSION', '4.1.6' );

load_plugin_textdomain(
	'yabi-wc', 
	false, 
	basename( dirname( __FILE__ ) ) . '/languages' 
);

require_once( YABI_PLUGIN_PATH . 'includes/ajax.php' );
require_once( YABI_PLUGIN_PATH . 'includes/dian.php' );
require_once( YABI_PLUGIN_PATH . 'includes/logging.php' );
require_once( YABI_PLUGIN_PATH . 'includes/transaction.php' );
require_once( YABI_PLUGIN_PATH . 'includes/woo.php' );

register_activation_hook( __FILE__, 'yabi_ensure_logs_table' );
register_deactivation_hook( __FILE__, 'yabi_unschedule_log_cleanup' );

function yabi_declare_hpos_compatibility()
{
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'yabi_declare_hpos_compatibility' );

function yabi_admin()
{
 	add_submenu_page( 'woocommerce', 'Yabi', 'Yabi', 'manage_options', 'yabi', 'yabi_page' );
}
add_action( 'admin_menu', 'yabi_admin' );

/**
 * Encolar scripts y estilos para la página de administración
 */
function yabi_admin_enqueue_scripts( $hook )
{
	// Solo cargar en la página del plugin
	if ( 'woocommerce_page_yabi' !== $hook ) {
		return;
	}
	
	// Estilos de administración
	wp_enqueue_style( 
		'yabi-admin-css', 
		YABI_PLUGIN_URL . 'scripts/admin.css', 
		array(), 
		YABI_VERSION 
	);
	
	// Dashicons de WordPress
	wp_enqueue_style( 'dashicons' );
	
	// Scripts de administración
	wp_enqueue_script( 
		'yabi-admin-js', 
		YABI_PLUGIN_URL . 'scripts/admin.js', 
		array( 'jquery' ), 
		YABI_VERSION, 
		true 
	);
	
	// Localización de scripts
	wp_localize_script( 'yabi-admin-js', 'yabiAdmin', array(
		'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'yabi_admin_nonce' ),
		'i18n'    => array(
			'loading'              => __( 'Loading...', 'yabi-wc' ),
			'selectPrefix'         => __( 'Select prefix', 'yabi-wc' ),
			'noActivePrefixes'     => __( 'No active prefixes', 'yabi-wc' ),
			'errorLoadingPrefixes' => __( 'Error loading prefixes', 'yabi-wc' ),
			'noInvoiceFound'       => __( 'No invoice found', 'yabi-wc' ),
			'errorLoadingInvoice'  => __( 'Error loading invoice', 'yabi-wc' ),
			'noCreditFound'        => __( 'No credit note found', 'yabi-wc' ),
			'errorLoadingCredit'   => __( 'Error loading credit note', 'yabi-wc' ),
			'settingsSaved'        => __( 'Settings saved successfully!', 'yabi-wc' ),
			'errorSaving'          => __( 'Error saving settings', 'yabi-wc' ),
			'unexpectedError'      => __( 'Unexpected error, try again later!', 'yabi-wc' ),
			'connectionError'      => __( 'Connection error', 'yabi-wc' ),
			'success'              => __( 'Success', 'yabi-wc' ),
			'selectPrefixRequired' => __( 'Please select a prefix', 'yabi-wc' ),
		)
	));
}
add_action( 'admin_enqueue_scripts', 'yabi_admin_enqueue_scripts' );

function yabi_page()
{
	$default_tab = null;
	$tab = isset( $_GET[ 'tab' ] ) ? sanitize_key( $_GET[ 'tab' ] ) : $default_tab;
	$ok = false;
	$settings_error = '';

	if( isset( $_POST[ 'invoice_name' ] ) )
	{
		$ok = yabi_settings();
		if ( ! $ok ) {
			$settings_error = __( 'Please provide a valid email address.', 'yabi-wc' );
		}
	}
	
	require_once( YABI_PLUGIN_PATH . 'content/admin.php' );
}

function yabi_register_order_metabox()
{
	$screen = 'shop_order';

	if (
		function_exists( 'wc_get_container' )
		&& function_exists( 'wc_get_page_screen_id' )
		&& class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' )
	) {
		$controller = wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class );
		if ( $controller->custom_orders_table_usage_is_enabled() ) {
			$screen = wc_get_page_screen_id( 'shop-order' );
		}
	}

	add_meta_box( 'yabi-product', __( 'Yabi - Invoice Data','yabi-wc' ), 'yabi_product_data', $screen, 'normal' );
}
add_action( 'add_meta_boxes', 'yabi_register_order_metabox' );

function yabi_product_data( $post_or_order_object = null )
{
	if ( is_object( $post_or_order_object ) && is_a( $post_or_order_object, 'WC_Order' ) ) {
		$order = $post_or_order_object;
	} else {
		global $post;
		$post_or_order_object = is_object( $post_or_order_object ) ? $post_or_order_object : $post;
		$order = isset( $post_or_order_object->ID ) ? wc_get_order( $post_or_order_object->ID ) : false;
	}

	if ( ! $order || 'completed' !== $order->get_status() ) {
		return;
	}

	$order_id = $order->get_id();
	$yabi_invoice = yabi_get_order_meta( $order, 'yabi_invoice' );
	
	$typesperson = array(
		'LEGAL_ENTITY' 		=> 'Persona Jurídica',
		'NATURAL_PERSON' 	=> 'Persona Natural'
	);
	$diancodes = yabi_generate_Codes();
	$person = yabi_get_order_meta( $order, 'yabi_order_meta' );
	
	if( empty( $yabi_invoice ) )
	{			
		if( empty( $person ) )
		{
			$note_name = '';
			$note_value = '';
			$name = $order->get_billing_first_name();
			$lastname = $order->get_billing_last_name();
			$address_1 = $order->get_billing_address_1();
			$address_2 = $order->get_billing_address_2();
			$address = $address_1 .' '. $address_2;
			$email = $order->get_billing_email();
			$citycode = $order->get_billing_postcode();
			$telephone = $order->get_billing_phone();
			$city = $order->get_billing_city();
			
			$identifier = '';
			$type_document = 'CC';
			$type_person = 'NATURAL_PERSON';
			$commercialname = '';
			
			$person = array(
				'citycode' 			=> $citycode, 
				'address' 			=> $address, 
				'email' 			=> $email, 
				'name' 				=> $name, 
				'lastname' 			=> $lastname, 
				'note_name' 		=> $note_name, 
				'note_value' 		=> $note_value, 
				'identifier' 		=> $identifier,
				'type_document' 	=> $type_document,
				'telephone' 		=> $telephone,
				'type_person' 		=> $type_person,
				'commercialname'	=> $commercialname,
				'city'				=> $city,
			);
		}
		
		require_once( YABI_PLUGIN_PATH . 'content/product.php' );
	}
	elseif( !empty( $person ) )
	{
		require_once( YABI_PLUGIN_PATH . 'content/product-invoice.php' );
	}
	else
	{
		$person = yabi_get_order_meta( $order, 'yabi_person' );
		
		if( !empty( $person ) )
		{
			require_once( YABI_PLUGIN_PATH . 'content/product-invoice-old.php' );
		}
	}
}

function yabi_settings()
{
	$invoice_name = sanitize_text_field( $_POST[ 'invoice_name' ] );
	$invoice_number = sanitize_text_field( $_POST[ 'invoice_number' ] );
	$owner = sanitize_key( $_POST[ 'owner' ] );
	$businessunituuid = sanitize_key( $_POST[ 'businessunituuid' ] );
	$token = sanitize_key( $_POST[ 'token' ] );
	$url_client = esc_url_raw( $_POST[ 'url_client' ] );
	$payment_type = sanitize_text_field( $_POST[ 'payment_type' ] );
	$invoice_type = sanitize_text_field( $_POST[ 'invoice_type' ] );
	$credit_days = sanitize_key( $_POST[ 'credit_days' ] );
	$modified_checkout = sanitize_text_field( $_POST[ 'modified_checkout' ] );
	$credit_prefix = sanitize_text_field( $_POST[ 'credit_prefix' ] );
	$credit_note_number = sanitize_text_field( $_POST[ 'credit_note_number' ] );
	$existing_settings = get_option( 'yabi_settings' );
	$copy_email = isset( $_POST['copy_email'] )
		? sanitize_email( wp_unslash( $_POST['copy_email'] ) )
		: ( is_array( $existing_settings ) ? ( $existing_settings['copy_email'] ?? '' ) : '' );

	if ( '' !== $copy_email && ! is_email( $copy_email ) ) {
		return false;
	}
	
	$yabi_settings = array(
		'invoice_name' 			=> $invoice_name,
		'owner' 				=> $owner,
		'businessunituuid' 		=> $businessunituuid,
		'token' 				=> $token,
		'url_client' 			=> $url_client,
		'payment_type' 			=> $payment_type,
		'invoice_type' 			=> $invoice_type,
		'credit_days'			=> $credit_days,
		'modified_checkout'		=> $modified_checkout,
		'credit_prefix'			=> $credit_prefix,
		'copy_email'				=> $copy_email,
	);
	
	update_option( 'yabi_settings', $yabi_settings, 'yes' );	
	update_option( 'yabi_invoice_number', $invoice_number, 'no' );
	update_option( 'yabi_credit_note_number', $credit_note_number, 'no' );
	return true;
}

function yabi_settings_link( $links ) 
{
	$url = esc_url( get_admin_url() . 'admin.php?page=yabi&tab=settings' );	
	$settings_link = "<a href='$url'>" . __( 'Settings' ) . '</a>';
	
	array_push(
		$links,
		$settings_link
	);
	
	return $links;
}
add_filter( 'plugin_action_links_yabi/yabi.php', 'yabi_settings_link' );

function yabi_settings_notice()
{
	if( false === get_option( 'yabi_settings' ) )
	{
		$url = esc_url( get_admin_url() . 'admin.php?page=yabi&tab=settings' );	
		$settings_link = " <a href='$url'>" . __( 'Settings' ) . '</a>';
		
		echo '<div class="notice notice-warning is-dismissible"><p>';
		echo esc_html__( 'Please enter the Yabi plugin configuration, as you need to enter new data for it to work correctly','yabi-wc' ) . wp_kses_post( $settings_link );
		echo '</p></div>';
	}
}
add_action( 'admin_notices', 'yabi_settings_notice' );
