<?php
/**
 * Yabi Settings Tab Content
 * 
 * @package yabi_wc
 * @version 4.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$yabi_settings = get_option( 'yabi_settings' ); 
$invoice_number = get_option( 'yabi_invoice_number' ); 
$credit_note_number = get_option( 'yabi_credit_note_number' );

if( empty( $yabi_settings ) ) {
	$yabi_settings = array(
		'payment_type'		=> 'IN_CASH',
		'credit_days'		=> 30,
		'modified_checkout'	=> 'No',
		'invoice_type'		=> 'Manual',
		'invoice_name'		=> '',
		'owner'				=> 'person',
		'businessunituuid'	=> '',
		'token'				=> '',
		'url_client'		=> 'https://api.yabi.co/co/einvoices/v2/',
		'credit_prefix'		=> '',
	);
}
?>

<form name="thesettings" method="post" class="yabi-ajax-form">
	
	<!-- Configuración de Pagos -->
	<div class="yabi-card">
		<div class="yabi-card-header">
			<div class="yabi-card-icon">
				<span class="dashicons dashicons-money-alt"></span>
			</div>
			<h2 class="yabi-card-title"><?php echo esc_html__('Payment Settings','yabi-wc'); ?></h2>
		</div>
		<div class="yabi-card-body">
			<div class="yabi-form-row">
				<div class="yabi-form-group">
					<label class="yabi-label" for="payment_type"><?php echo esc_html__('Payment type','yabi-wc'); ?></label>
					<select id="payment_type" name="payment_type" class="yabi-select">
						<option value="IN_CASH" <?php selected( $yabi_settings['payment_type'], 'IN_CASH' ); ?>><?php echo esc_html__('In cash','yabi-wc'); ?></option>
						<option value="CREDIT" <?php selected( $yabi_settings['payment_type'], 'CREDIT' ); ?>><?php echo esc_html__('Credit','yabi-wc'); ?></option>
					</select>
				</div>
				
				<div class="yabi-form-group" id="option_credit" <?php echo $yabi_settings['payment_type'] !== 'CREDIT' ? 'style="display: none;"' : ''; ?>>
					<label class="yabi-label" for="credit_days"><?php echo esc_html__('Credit days','yabi-wc'); ?></label>
					<input type="number" class="yabi-input yabi-input-small" id="credit_days" name="credit_days" value="<?php echo esc_attr( $yabi_settings['credit_days'] ); ?>" />
					<span class="yabi-input-help"><?php echo esc_html__('Default: 30 days','yabi-wc'); ?></span>
				</div>
			</div>
			
			<div class="yabi-form-row">
				<div class="yabi-form-group">
					<label class="yabi-label" for="modified_checkout"><?php echo esc_html__('I agree to modify the checkout','yabi-wc'); ?></label>
					<select id="modified_checkout" name="modified_checkout" class="yabi-select">
						<option value="No" <?php selected( $yabi_settings['modified_checkout'], 'No' ); ?>><?php echo esc_html__('No','yabi-wc'); ?></option>
						<option value="Yes" <?php selected( $yabi_settings['modified_checkout'], 'Yes' ); ?>><?php echo esc_html__('Yes','yabi-wc'); ?></option>
					</select>
				</div>
				
				<div class="yabi-form-group" id="automatic_option" style="display: none;">
					<label class="yabi-label" for="invoice_type"><?php echo esc_html__('Invoice type','yabi-wc'); ?></label>
					<select id="invoice_type" name="invoice_type" class="yabi-select">
						<option value="Manual" <?php selected( $yabi_settings['invoice_type'], 'Manual' ); ?>><?php echo esc_html__('Manual','yabi-wc'); ?></option>
						<option value="Automatic" <?php selected( $yabi_settings['invoice_type'], 'Automatic' ); ?>><?php echo esc_html__('Automatic','yabi-wc'); ?></option>
					</select>
				</div>
			</div>
		</div>
	</div>
	
	<!-- Configuración de Factura -->
	<div class="yabi-card">
		<div class="yabi-card-header">
			<div class="yabi-card-icon" style="background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);">
				<span class="dashicons dashicons-media-text"></span>
			</div>
			<h2 class="yabi-card-title"><?php echo esc_html__('Invoice','yabi-wc'); ?></h2>
		</div>
		<div class="yabi-card-body">
			<div class="yabi-form-row">
				<div class="yabi-form-group">
					<label class="yabi-label" for="invoice_name"><?php echo esc_html__('Invoice Name','yabi-wc'); ?></label>
					<select id="invoice_name" name="invoice_name" class="yabi-select" data-current="<?php echo esc_attr( $yabi_settings['invoice_name'] ); ?>">
						<option value=""><?php echo esc_html__('Loading...','yabi-wc'); ?></option>
					</select>
				</div>
				
				<div class="yabi-form-group">
					<label class="yabi-label" for="invoice_number"><?php echo esc_html__('Invoice Number','yabi-wc'); ?></label>
					<div style="display: flex; align-items: center; gap: 10px;">
						<input type="number" class="yabi-input yabi-input-small" id="invoice_number" name="invoice_number" value="<?php echo esc_attr( $invoice_number ); ?>" />
						<button type="button" id="btn_last_invoice" class="yabi-btn yabi-btn-secondary yabi-btn-sm">
							<span class="dashicons dashicons-visibility"></span>
							<?php echo esc_html__('View Last','yabi-wc'); ?>
						</button>
					</div>
					<span id="last_invoice_result" class="yabi-input-help" style="font-weight: 600;"></span>
				</div>
			</div>
			<div class="yabi-form-group">
				<label class="yabi-label" for="copy_email"><?php echo esc_html__('Email','yabi-wc'); ?></label>
				<input type="email" class="yabi-input" id="copy_email" name="copy_email" value="<?php echo esc_attr( $yabi_settings['copy_email'] ?? '' ); ?>" />
				<span class="yabi-input-help"><?php echo esc_html__('Email address to receive a copy of every generated invoice. Leave blank to disable.','yabi-wc'); ?></span>
			</div>
		</div>
	</div>
	
	<!-- Configuración de Nota de Crédito -->
	<div class="yabi-card">
		<div class="yabi-card-header">
			<div class="yabi-card-icon" style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);">
				<span class="dashicons dashicons-money-alt"></span>
			</div>
			<h2 class="yabi-card-title"><?php echo esc_html__('Credit Note','yabi-wc'); ?></h2>
		</div>
		<div class="yabi-card-body">
			<div class="yabi-form-row">
				<div class="yabi-form-group">
					<label class="yabi-label" for="credit_prefix"><?php echo esc_html__('Credit Note Prefix','yabi-wc'); ?></label>
					<select id="credit_prefix" name="credit_prefix" class="yabi-select" data-current="<?php echo esc_attr( $yabi_settings['credit_prefix'] ?? '' ); ?>">
						<option value=""><?php echo esc_html__('Loading...','yabi-wc'); ?></option>
					</select>
				</div>
				
				<div class="yabi-form-group">
					<label class="yabi-label" for="credit_note_number"><?php echo esc_html__('Credit Note Number','yabi-wc'); ?></label>
					<div style="display: flex; align-items: center; gap: 10px;">
						<input type="number" class="yabi-input yabi-input-small" id="credit_note_number" name="credit_note_number" value="<?php echo esc_attr( $credit_note_number ); ?>" />
						<button type="button" id="btn_last_credit" class="yabi-btn yabi-btn-secondary yabi-btn-sm">
							<span class="dashicons dashicons-visibility"></span>
							<?php echo esc_html__('View Last','yabi-wc'); ?>
						</button>
					</div>
					<span id="last_credit_result" class="yabi-input-help" style="font-weight: 600;"></span>
				</div>
			</div>
		</div>
	</div>
	
	<!-- Configuración del Cliente -->
	<div class="yabi-card">
		<div class="yabi-card-header">
			<div class="yabi-card-icon" style="background: linear-gradient(135deg, #2196f3 0%, #1565c0 100%);">
				<span class="dashicons dashicons-businesswoman"></span>
			</div>
			<h2 class="yabi-card-title"><?php echo esc_html__('Client','yabi-wc'); ?></h2>
		</div>
		<div class="yabi-card-body">
			<div class="yabi-form-row">
				<div class="yabi-form-group">
					<label class="yabi-label" for="owner"><?php echo esc_html__('Type of Owner','yabi-wc'); ?></label>
					<select id="owner" name="owner" class="yabi-select">
						<option value="company" <?php selected( $yabi_settings['owner'], 'company' ); ?>><?php echo esc_html__('Company','yabi-wc'); ?></option>
						<option value="person" <?php selected( $yabi_settings['owner'], 'person' ); ?>><?php echo esc_html__('Person','yabi-wc'); ?></option>
					</select>
				</div>
			</div>
			
			<div class="yabi-form-group">
				<label class="yabi-label" for="businessunituuid"><?php echo esc_html__('Business Unit Uuid','yabi-wc'); ?></label>
				<input type="text" class="yabi-input" id="businessunituuid" name="businessunituuid" value="<?php echo esc_attr( $yabi_settings['businessunituuid'] ); ?>" />
				<span class="yabi-input-help">xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx</span>
			</div>
			
			<div class="yabi-form-group">
				<label class="yabi-label" for="token"><?php echo esc_html__('Token','yabi-wc'); ?></label>
				<input type="text" class="yabi-input" id="token" name="token" value="<?php echo esc_attr( $yabi_settings['token'] ); ?>" />
				<span class="yabi-input-help">xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx</span>
			</div>
			
			<div class="yabi-form-group">
				<label class="yabi-label" for="url_client"><?php echo esc_html__('URL client','yabi-wc'); ?></label>
				<input type="text" class="yabi-input" id="url_client" name="url_client" value="<?php echo esc_attr( $yabi_settings['url_client'] ); ?>" />
				<span class="yabi-input-help">https://api.yabi.co/co/einvoices/v2/</span>
			</div>
		</div>
	</div>
	
	<!-- Botón Guardar -->
	<div class="yabi-btn-group">
		<button type="submit" class="yabi-btn yabi-btn-primary yabi-btn-lg">
			<span class="dashicons dashicons-saved"></span>
			<?php echo esc_html__('Save Settings','yabi-wc'); ?>
		</button>
	</div>
	
</form>
