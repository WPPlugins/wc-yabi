<?php
/**
 * Yabi Information Tab Content
 * 
 * @package yabi_wc
 * @version 4.0.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="yabi-grid yabi-grid-2" style="grid-template-columns: 1fr 300px;">
	
	<!-- Contenido Principal -->
	<div class="yabi-main-content">
		
		<!-- Instrucciones de configuración -->
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon">
					<span class="dashicons dashicons-admin-settings"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('Instructions for settings','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<p><?php echo esc_html__('Invoices can be defined in Cash or In Credit','yabi-wc'); ?></p>
				
				<ul class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">1</span>
						<span class="yabi-list-content"><strong><?php echo esc_html__('Cash','yabi-wc'); ?>:</strong> <?php echo esc_html__('The payment is made immediately.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">2</span>
						<span class="yabi-list-content"><strong><?php echo esc_html__('In Credit','yabi-wc'); ?>:</strong> <?php echo esc_html__('The payment is credited and you can select the number of days of the credit, generally it is 30 days','yabi-wc'); ?></span>
					</li>
				</ul>
				
				<div class="yabi-divider"></div>
				
				<h3><?php echo esc_html__('I agree to modify the checkout','yabi-wc'); ?></h3>
				<p><?php echo esc_html__('This option allows you to modify the default Woocommerce form to allow the custom fields that Yabi uses, such as IDs or NIT. It also displays the departments and municipalities of Colombia with their respective DIAN codes. It also generates a link so that people can generate the address as necessary for the DIAN.','yabi-wc'); ?></p>
				
				<div class="yabi-divider"></div>
				
				<h3><?php echo esc_html__('Invoice type','yabi-wc'); ?></h3>
				<ul class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">A</span>
						<span class="yabi-list-content"><strong><?php echo esc_html__('Automatic','yabi-wc'); ?>:</strong> <?php echo esc_html__('Generates automatic invoices, this depends on whether the data has been filled out correctly.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">M</span>
						<span class="yabi-list-content"><strong><?php echo esc_html__('Manual','yabi-wc'); ?>:</strong> <?php echo esc_html__('Generate invoices manually in order administration','yabi-wc'); ?></span>
					</li>
				</ul>
			</div>
		</div>
		
		<!-- Instrucciones para factura -->
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon">
					<span class="dashicons dashicons-media-text"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('Instructions for invoice','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<p><?php echo esc_html__('The fields of the invoice are the name and the consecutive number of the invoice, before the DIAN the requirement for the numbering had to be passed. Please fill in the corresponding data. Example: SETT-26.','yabi-wc'); ?></p>
				
				<ol class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">1</span>
						<span class="yabi-list-content"><?php echo esc_html__('Go to','yabi-wc'); ?> <a href="#settings" data-tab="settings"><?php echo esc_html__('settings page','yabi-wc'); ?></a></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">2</span>
						<span class="yabi-list-content"><?php echo esc_html__('Select "Invoice Name" with the invoice name. Example: "SETT-", "SE"','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">3</span>
						<span class="yabi-list-content"><?php echo esc_html__('Fill the text field with the consecutive invoice. Example: if the consecutive number is 25, please fill the text field with 26.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">4</span>
						<span class="yabi-list-content"><?php echo esc_html__('You can check the numbering by clicking the "View Last Invoice" button','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">5</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click in button "Save".','yabi-wc'); ?></span>
					</li>
				</ol>
			</div>
		</div>
		
		<!-- Instrucciones para nota crédito -->
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon">
					<span class="dashicons dashicons-money-alt"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('Instructions for credit note','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<p><?php echo esc_html__('The fields of the invoice are the name and the consecutive number of the invoice, before the DIAN the requirement for the numbering had to be passed. Please fill in the corresponding data. Example: SETT-26.','yabi-wc'); ?></p>
				
				<ol class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">1</span>
						<span class="yabi-list-content"><?php echo esc_html__('Go to','yabi-wc'); ?> <a href="#settings" data-tab="settings"><?php echo esc_html__('settings page','yabi-wc'); ?></a></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">2</span>
						<span class="yabi-list-content"><?php echo esc_html__('Select "Credit Note Prefix" with the credit note name. Example: "CNS-", "CN"','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">3</span>
						<span class="yabi-list-content"><?php echo esc_html__('Fill the text field with the consecutive invoice. Example: if the consecutive number is 25, please fill the text field with 26.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">4</span>
						<span class="yabi-list-content"><?php echo esc_html__('You can check the numbering by clicking the "View Last Credit Note" button','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">5</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click in button "Save".','yabi-wc'); ?></span>
					</li>
				</ol>
			</div>
		</div>
		
		<!-- Instrucciones para cliente -->
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon">
					<span class="dashicons dashicons-businesswoman"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('Instructions for client','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<ol class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">1</span>
						<span class="yabi-list-content"><?php echo esc_html__('To get started, contact Yabi to send you the personalized Token of your account by email.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">2</span>
						<span class="yabi-list-content"><?php echo esc_html__('Enter the Yabi system','yabi-wc'); ?> <a href="https://einvoices.yabi.co/public/login" target="_blank" rel="noopener noreferrer">https://einvoices.yabi.co/public/login</a> <?php echo esc_html__('with your username and password.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">3</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click on "Business Units".','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">4</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click on a business unit, this displays the information of the business unit.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">5</span>
						<span class="yabi-list-content"><?php echo esc_html__('Copy the code of the business unit.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">6</span>
						<span class="yabi-list-content"><?php echo esc_html__('Go to','yabi-wc'); ?> <a href="#settings" data-tab="settings"><?php echo esc_html__('settings page','yabi-wc'); ?></a></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">7</span>
						<span class="yabi-list-content"><?php echo esc_html__('Paste the previously copied code in the text field "Business Unit Uuid".','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">8</span>
						<span class="yabi-list-content"><?php echo esc_html__('Copy and paste the personalized Token in the text field "Token".','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">9</span>
						<span class="yabi-list-content"><?php echo esc_html__('Copy the example URL client in the text field "URL client".','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">10</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click in button "Save".','yabi-wc'); ?></span>
					</li>
				</ol>
			</div>
		</div>
		
		<!-- Cómo generar factura -->
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon">
					<span class="dashicons dashicons-printer"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('How to generate an invoice?','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<p><?php echo esc_html__('The process to generate an invoice.','yabi-wc'); ?></p>
				
				<div class="yabi-info-box">
					<div class="yabi-info-box-icon">💡</div>
					<div class="yabi-info-box-content">
						<h3><?php echo esc_html__('Important','yabi-wc'); ?></h3>
						<p><?php echo esc_html__('The WooCommerce purchase must be in a completed state, in order to generate the electronic invoice. (Automatic or Manual)','yabi-wc'); ?></p>
					</div>
				</div>
				
				<ol class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">1</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click on WooCommerce orders','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">2</span>
						<span class="yabi-list-content"><?php echo esc_html__('Find the order in the completed state for which you want to generate an invoice','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">3</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click on the order to open the details','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">4</span>
						<span class="yabi-list-content"><?php echo esc_html__('When displaying the order information, the Yabi module will be displayed at the bottom','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">5</span>
						<span class="yabi-list-content"><?php echo esc_html__('You must select the type of person','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">6</span>
						<span class="yabi-list-content"><?php echo esc_html__('Depending on the type of person, you must complete the additional information','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">7</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click on the "Save" button to save the information of the fields','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">8</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click on the button "Save and generate" for when you are sure to generate the invoice, after the invoice is generated you will not be able to edit the fields again.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">9</span>
						<span class="yabi-list-content"><?php echo esc_html__('To download the invoice you have to enter the Yabi platform','yabi-wc'); ?></span>
					</li>
				</ol>
			</div>
		</div>
		
		<!-- Actualizar resolución -->
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon">
					<span class="dashicons dashicons-database"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('Update resolution in yabi.co','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<ol class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">1</span>
						<span class="yabi-list-content"><?php echo esc_html__('Go to','yabi-wc'); ?> <a href="#dian" data-tab="dian"><?php echo esc_html__('DIAN','yabi-wc'); ?></a></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">2</span>
						<span class="yabi-list-content"><?php echo esc_html__('Create the resolution in the DIAN Muisca system and assign it in the DIAN "Electronic Billing" portal to Neia / Yabi.co.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">3</span>
						<span class="yabi-list-content"><?php echo esc_html__('After the DIAN has created the resolutions, please click on the "Update" button','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">4</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click the "Check" button to generate a table with the latest resolutions available in Yabi','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">5</span>
						<span class="yabi-list-content"><?php echo esc_html__('Select the prefix you want to associate and click the "Save" button.','yabi-wc'); ?></span>
					</li>
				</ol>
			</div>
		</div>
		
		<!-- Cancelar factura -->
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon">
					<span class="dashicons dashicons-dismiss"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('Cancel Invoice','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<ol class="yabi-list">
					<li class="yabi-list-item">
						<span class="yabi-list-number">1</span>
						<span class="yabi-list-content"><?php echo esc_html__('Go to','yabi-wc'); ?> <a href="#cancel_invoice" data-tab="cancel_invoice"><?php echo esc_html__('Cancel Invoice','yabi-wc'); ?></a></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">2</span>
						<span class="yabi-list-content"><?php echo esc_html__('Enter the prefix and numbering range for the credit note you want to create and click the "Create" button.','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">3</span>
						<span class="yabi-list-content"><?php echo esc_html__('Click the "Check" button to generate a table with the latest resolutions available in Yabi','yabi-wc'); ?></span>
					</li>
					<li class="yabi-list-item">
						<span class="yabi-list-number">4</span>
						<span class="yabi-list-content"><?php echo esc_html__('Select the prefix you want to associate and click the "Save" button.','yabi-wc'); ?></span>
					</li>
				</ol>
			</div>
		</div>
		
	</div>
	
	<!-- Sidebar -->
	<div class="yabi-sidebar-content">
		<div class="yabi-card">
			<div class="yabi-card-header">
				<div class="yabi-card-icon" style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);">
					<span class="dashicons dashicons-heart"></span>
				</div>
				<h2 class="yabi-card-title"><?php echo esc_html__('About the plugin','yabi-wc'); ?></h2>
			</div>
			<div class="yabi-card-body">
				<p><?php echo esc_html__('Support this plugin','yabi-wc'); ?></p>
				
				<form action="https://www.paypal.com/donate" method="post" target="_top" style="margin: 15px 0;">
					<input type="hidden" name="hosted_button_id" value="NY5NTM46C5PS4" />
					<input type="image" src="https://www.paypalobjects.com/en_US/i/btn/btn_donateCC_LG.gif" border="0" name="submit" title="PayPal - The safer, easier way to pay online!" alt="Donate with PayPal button" style="display: block; margin: 0 auto;" />
				</form>
				
				<div class="yabi-divider"></div>
				
				<p style="text-align: center; margin-bottom: 15px;"><?php echo esc_html__('Code QR','yabi-wc'); ?></p>
				<img src="<?php echo esc_url( YABI_PLUGIN_URL ); ?>images/CodigoQR.png" width="128" height="128" alt="QR Code" style="display: block; margin: 0 auto; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);" />
			</div>
		</div>
		
		<div class="yabi-card" style="background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); border-color: #4caf50;">
			<div class="yabi-card-body" style="text-align: center;">
				<span class="dashicons dashicons-yes-alt" style="font-size: 48px; color: #4caf50; margin-bottom: 10px; height: 48px; width: 48px;"></span>
				<h3 style="margin: 0 0 5px 0; color: #2e7d32;">Yabi v4.0.0</h3>
				<p style="margin: 0; color: #388e3c; font-size: 13px;"><?php echo esc_html__('Electronic invoicing for Colombia','yabi-wc'); ?></p>
			</div>
		</div>
	</div>
	
</div>
