<?php
/**
 * Yabi Cancel Invoice Tab Content
 * 
 * @package yabi_wc
 * @version 4.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<!-- Crear nota de crédito -->
<div class="yabi-card">
	<div class="yabi-card-header">
		<div class="yabi-card-icon" style="background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);">
			<span class="dashicons dashicons-plus"></span>
		</div>
		<h2 class="yabi-card-title"><?php echo esc_html__('Create a credit note in yabi.co','yabi-wc'); ?></h2>
	</div>
	<div class="yabi-card-body">
		<p><?php echo esc_html__('Enter the prefix and numbering range for the credit note you want to create and click the "Create" button.','yabi-wc'); ?></p>
		
		<div class="yabi-form-row">
			<div class="yabi-form-group">
				<label class="yabi-label" for="prefix"><?php echo esc_html__('Prefix','yabi-wc'); ?></label>
				<input type="text" class="yabi-input" id="prefix" name="prefix" placeholder="CN" />
			</div>
		</div>
		
		<div class="yabi-divider"></div>
		
		<h4 style="margin: 0 0 15px 0; color: var(--yabi-gray-700);"><?php echo esc_html__('Numbering range','yabi-wc'); ?></h4>
		
		<div class="yabi-form-row">
			<div class="yabi-form-group">
				<label class="yabi-label" for="from"><?php echo esc_html__('From','yabi-wc'); ?></label>
				<input type="number" class="yabi-input yabi-input-small" id="from" name="from" placeholder="1" />
			</div>
			
			<div class="yabi-form-group">
				<label class="yabi-label" for="to"><?php echo esc_html__('To','yabi-wc'); ?></label>
				<input type="number" class="yabi-input yabi-input-small" id="to" name="to" placeholder="2000" />
			</div>
		</div>
		
		<div class="yabi-btn-group" style="align-items: center; margin-top: 15px;">
			<button type="button" id="update-dian" class="yabi-btn yabi-btn-danger">
				<span class="dashicons dashicons-plus-alt"></span>
				<?php echo esc_html__('Create','yabi-wc'); ?>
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
