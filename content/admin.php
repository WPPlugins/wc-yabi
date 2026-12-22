<?php
/**
 * Yabi Admin Page Template
 * Plantilla moderna con tabs AJAX
 * 
 * @package yabi_wc
 * @version 4.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$has_settings = false !== get_option( 'yabi_settings' );
$current_tab = isset( $tab ) ? $tab : 'information';
?>

<div class="yabi-admin-wrap">
	
	<!-- Header -->
	<div class="yabi-header">
		<div class="yabi-header-icon">
			<span class="dashicons dashicons-media-spreadsheet"></span>
		</div>
		<div class="yabi-header-content">
			<h1><?php echo esc_html__('Yabi for WooCommerce','yabi-wc'); ?></h1>
			<p><?php echo esc_html__('Electronic invoicing integration for Colombia','yabi-wc'); ?></p>
		</div>
	</div>
	
	<!-- Container Principal -->
	<div class="yabi-container">
		
		<!-- Navegación de Tabs -->
		<nav class="yabi-tabs-nav">
			<div class="yabi-tab-item">
				<a href="#information" 
				   class="yabi-tab-link <?php echo $current_tab === 'information' || empty($current_tab) ? 'active' : ''; ?>" 
				   data-tab="information">
					<span class="dashicons dashicons-info"></span>
					<?php echo esc_html__('Information','yabi-wc'); ?>
				</a>
			</div>
			
			<div class="yabi-tab-item">
				<a href="#settings" 
				   class="yabi-tab-link <?php echo $current_tab === 'settings' ? 'active' : ''; ?>" 
				   data-tab="settings">
					<span class="dashicons dashicons-admin-settings"></span>
					<?php echo esc_html__('Settings','yabi-wc'); ?>
				</a>
			</div>
			
			<div class="yabi-tab-item">
				<a href="#logs"
				   class="yabi-tab-link <?php echo $current_tab === 'logs' ? 'active' : ''; ?>"
				   data-tab="logs">
					<span class="dashicons dashicons-list-view"></span>
					<?php echo esc_html__('Logs','yabi-wc'); ?>
				</a>
			</div>

			<?php if( $has_settings ): ?>
			<div class="yabi-tab-item">
				<a href="#dian" 
				   class="yabi-tab-link <?php echo $current_tab === 'dian' ? 'active' : ''; ?>" 
				   data-tab="dian">
					<span class="dashicons dashicons-database"></span>
					<?php echo esc_html__('DIAN','yabi-wc'); ?>
				</a>
			</div>
			
			<div class="yabi-tab-item">
				<a href="#cancel_invoice" 
				   class="yabi-tab-link <?php echo $current_tab === 'cancel_invoice' ? 'active' : ''; ?>" 
				   data-tab="cancel_invoice">
					<span class="dashicons dashicons-dismiss"></span>
					<?php echo esc_html__('Cancel Invoice','yabi-wc'); ?>
				</a>
			</div>
			<?php endif; ?>
		</nav>
		
		<!-- Contenido de Tabs -->
		<div class="yabi-tab-content" id="yabi-tab-content">
			<div class="yabi-loader">
				<div class="yabi-spinner"></div>
				<span class="yabi-loader-text"><?php echo esc_html__('Loading...','yabi-wc'); ?></span>
			</div>
		</div>
		
	</div>

	<!-- Notificaciones -->
	<div id="yabi-notifications">
		<?php if( $ok ): ?>
		<div class="yabi-notice yabi-notice-success auto-dismiss">
			<span class="yabi-notice-icon">✓</span>
			<span class="yabi-notice-content"><?php echo esc_html__('Settings saved successfully!','yabi-wc'); ?></span>
			<button type="button" class="yabi-notice-dismiss">×</button>
		</div>
		<?php endif; ?>
		<?php if( ! empty( $settings_error ) ): ?>
		<div class="yabi-notice yabi-notice-error">
			<span class="yabi-notice-content"><?php echo esc_html( $settings_error ); ?></span>
		</div>
		<?php endif; ?>
	</div>
	
</div>