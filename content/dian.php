<?php
/**
 * Yabi DIAN Tab Content
 * 
 * @package yabi_wc
 * @version 4.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<!-- Actualizar resolución -->
<div class="yabi-card">
	<div class="yabi-card-header">
		<div class="yabi-card-icon">
			<span class="dashicons dashicons-update"></span>
		</div>
		<h2 class="yabi-card-title"><?php echo esc_html__('Update resolution in yabi.co','yabi-wc'); ?></h2>
	</div>
	<div class="yabi-card-body">
		<p><?php echo esc_html__('Create the resolution in the DIAN Muisca system and assign it in the DIAN "Electronic Billing" portal to Neia / Yabi.co.','yabi-wc'); ?></p>
		
		<div class="yabi-info-box">
			<div class="yabi-info-box-icon">📋</div>
			<div class="yabi-info-box-content">
				<h3><?php echo esc_html__('Note','yabi-wc'); ?></h3>
				<p><?php echo esc_html__('After the DIAN has created the resolutions, please click on the "Update" button','yabi-wc'); ?></p>
			</div>
		</div>
		
		<div class="yabi-btn-group" style="align-items: center;">
			<button type="button" id="update-dian" class="yabi-btn yabi-btn-primary">
				<span class="dashicons dashicons-update"></span>
				<?php echo esc_html__('Update','yabi-wc'); ?>
			</button>
			<div id="thespiner" class="spinner" style="float:none;margin:0;"></div>
		</div>
		
		<div id="response1" style="margin-top: 15px;"></div>
	</div>
</div>

<!-- Verificar prefijos -->
<div class="yabi-card">
	<div class="yabi-card-header">
		<div class="yabi-card-icon" style="background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);">
			<span class="dashicons dashicons-search"></span>
		</div>
		<h2 class="yabi-card-title"><?php echo esc_html__('Checking resolution prefixes in the Yabi system','yabi-wc'); ?></h2>
	</div>
	<div class="yabi-card-body">
		<p><?php echo esc_html__('Click the "Check" button to generate a table with the latest resolutions available in Yabi','yabi-wc'); ?></p>
		
		<div class="yabi-btn-group" style="align-items: center;">
			<button type="button" id="show-dian" class="yabi-btn yabi-btn-success">
				<span class="dashicons dashicons-visibility"></span>
				<?php echo esc_html__('Check','yabi-wc'); ?>
			</button>
			<div id="thespiner2" class="spinner" style="float:none;margin:0;"></div>
		</div>
		
		<div id="response2" style="margin-top: 15px;"></div>
		
		<div id="check-prefix" style="display: none; margin-top: 20px;">
			<div class="yabi-table-wrapper">
				<table id="data-table" class="yabi-table">
					<thead>
						<tr>
							<th><?php echo esc_html__('Start Date','yabi-wc'); ?></th>
							<th><?php echo esc_html__('Resolution Number','yabi-wc'); ?></th>
							<th><?php echo esc_html__('Prefix ID','yabi-wc'); ?></th>
							<th><?php echo esc_html__('Prefix','yabi-wc'); ?></th>
							<th><?php echo esc_html__('Environment','yabi-wc'); ?></th>
							<th><?php echo esc_html__('End Date','yabi-wc'); ?></th>
							<th><?php echo esc_html__('Document Type','yabi-wc'); ?></th>
							<th><?php echo esc_html__('Business Unit Uuid','yabi-wc'); ?></th>
						</tr>
					</thead>
					<tbody>
						<!-- Filas generadas dinámicamente -->
					</tbody>
				</table>
			</div>
		</div>
	</div>
</div>

<!-- Asociar prefijo -->
<div class="yabi-card">
	<div class="yabi-card-header">
		<div class="yabi-card-icon" style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);">
			<span class="dashicons dashicons-admin-links"></span>
		</div>
		<h2 class="yabi-card-title"><?php echo esc_html__('Associates a prefix with an organizational unit on Yabi','yabi-wc'); ?></h2>
	</div>
	<div class="yabi-card-body">
		<p><?php echo esc_html__('Select the prefix you want to associate and click the "Save" button. First, click "Check" to load available prefixes.','yabi-wc'); ?></p>
		
		<div class="yabi-form-row">
			<div class="yabi-form-group">
				<label class="yabi-label" for="prefix-select"><?php echo esc_html__('Prefix','yabi-wc'); ?></label>
				<select id="prefix-select" name="prefix" class="yabi-select">
					<option value=""><?php echo esc_html__('Select a prefix','yabi-wc'); ?></option>
				</select>
			</div>
		</div>
		
		<div class="yabi-btn-group" style="align-items: center;">
			<button type="button" id="update-prefix" class="yabi-btn yabi-btn-primary">
				<span class="dashicons dashicons-saved"></span>
				<?php echo esc_html__('Save','yabi-wc'); ?>
			</button>
			<div id="thespiner3" class="spinner" style="float:none;margin:0;"></div>
		</div>
		
		<div id="response3" style="margin-top: 15px;"></div>
	</div>
</div>
