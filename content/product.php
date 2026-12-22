<style>
	#yabi-data th
	{
		text-align: right;
	}
	
	<?php if( $person[ 'accountid' ] == 'NATURAL' ): ?>
	
		.data-commercialname, #identifier-instruction
		{
			display: none;
		}
	
	<?php endif; ?>
	
</style>
<script type="text/javascript">

function yabiCommercial()
{
	var type_person = jQuery( '#type_person' ).val();
	
	if( type_person == 'LEGAL_ENTITY' )
	{
		jQuery( '.data-commercialname' ).show( 500 );
		jQuery( '#identifier_digit' ).show();
	}
	else
	{
		jQuery( '.data-commercialname' ).hide();
		jQuery( '#identifier_digit' ).hide();
	}
}

function yabiMessage( type, message, show )
{
	jQuery( '#thespiner' ).removeClass( 'is-active' );
	jQuery( '#response' ).html( '<div class="notice notice-'+ type +' inline"><p>'+ message +'</p></div>' );
	
	if( show )
	{
		jQuery( '#button-yabi-1' ).attr( 'disabled', false );
		jQuery( '#button-yabi-2' ).attr( 'disabled', false );
	}
}

function yabiSave( option )
{
	var paymentType = jQuery( '#yabi_payment_type' ).val();
	var creditDays = jQuery( '#yabi_credit_days' ).val();
	if ( creditDays === 'other' ) {
		var customDays = document.getElementById( 'yabi_custom_credit_days' );
		if ( parseInt( option, 10 ) === 1 && paymentType === 'CREDIT' ) {
			customDays.setCustomValidity( /^[1-9][0-9]*$/.test( customDays.value ) ? '' : '<?php echo esc_js( __( 'Please enter a valid number of credit days.', 'yabi-wc' ) ); ?>' );
			var valid = customDays.reportValidity();
			customDays.setCustomValidity( '' );
			if ( ! valid ) {
				return;
			}
		}
		creditDays = customDays.value;
	}

	jQuery( '#thespiner' ).addClass( 'is-active' );
	jQuery( '#button-yabi-1' ).attr( 'disabled', true );
	jQuery( '#button-yabi-2' ).attr( 'disabled', true );
	jQuery( '#response' ).html(' ');
	
	jQuery.post( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
		action: 'yabi_save_data',
		post_id: <?php echo esc_attr( $order_id ); ?>,
		nonce: '<?php echo esc_js( wp_create_nonce( 'yabi_admin_nonce' ) ); ?>',
		address: jQuery( '#address' ).val(),
		email: jQuery( '#email' ).val(),
		name: jQuery( '#name' ).val(),
		lastname: jQuery( '#lastname' ).val(),
		note_name: jQuery( '#note_name' ).val(),
		note_value: jQuery( '#note_value' ).val(),
		identifier: jQuery( '#identifier' ).val(),
		observations: jQuery( '#observations' ).val(),
		type_document: jQuery( '#type_document' ).val(),
		telephone: jQuery( '#telephone' ).val(),
		type_person: jQuery( '#type_person' ).val(),
		commercialname: jQuery( '#commercialname' ).val(),
		second_name: jQuery( '#second_name' ).val(),
		second_last_name: jQuery( '#second_last_name' ).val(),
		identifier_digit: jQuery( '#identifier_digit' ).val(),
		city: jQuery( '#city' ).val(),
		citycode: jQuery( '#citycode' ).val()
	} )
		.done(function( data ) {			
			
			if( 'GOOD' == data )
			{
				if( parseInt( option ) == 0 )
				{
					yabiMessage( 'success', 'Saved!', true );
				}
				else
				{
					jQuery.post( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { action : 'yabi_generate_invoice', post_id : <?php echo esc_attr( $order_id ); ?>, nonce : '<?php echo esc_js( wp_create_nonce( 'yabi_admin_nonce' ) ); ?>', payment_type: paymentType, credit_days: creditDays } )
						.done(function( datainvoice ) {
							
							if( 'FAIL' == datainvoice )
							{
								yabiMessage( 'error', '<?php echo __( 'Saved data!. Unexpected error on invoice, try again later.!', 'yabi-wc' ); ?>', true );
							}
							else
							{
								var obj = JSON.parse( datainvoice );
								
								if( parseInt( obj.error ) == 1 )
								{
									yabiMessage( 'error', obj.message, true );
								}
								else if( parseInt( obj.error ) == 2 )
								{
									yabiMessage( 'warning', obj.message, true );
								}
								else
								{
									yabiMessage( 'success', obj.message, false );
								}
							}
							
						})
						.fail(function() {
							yabiMessage( 'error', '<?php echo esc_js( __( 'Unexpected error, try again later!', 'yabi-wc' ) ); ?>', true );
						});
			
				}
			}
			else
			{
				yabiMessage( 'error', '<?php echo __( 'Unexpected error, try again later.!', 'yabi-wc' ); ?>', true );
			}
			
		});
}

jQuery( document ).ready(function(){

	yabiCommercial();
	function yabiToggleCreditDays() {
		var credit = jQuery( '#yabi_payment_type' ).val() === 'CREDIT';
		jQuery( '#yabi_credit_days_row' ).toggle( credit );
		jQuery( '#yabi_custom_credit_days' ).toggle( credit && jQuery( '#yabi_credit_days' ).val() === 'other' );
	}
	jQuery( '#yabi_payment_type, #yabi_credit_days' ).on( 'change', yabiToggleCreditDays );
	yabiToggleCreditDays();
	
});

</script>
	HERE: <?php echo '<pre>'; print_r( $order->get_meta('yabi_invoice', true) ); echo '</pre><br>'; ?>
<table width="100%" border="0" cellpadding="5" cellspacing="5" id="yabi-data">

	<tr>
        <th><?php echo __( 'Type of person','yabi-wc' ); ?>*:</th>
        <td>
            <select name="type_person" id="type_person" onchange="yabiCommercial()">
                
                <?php foreach($typesperson as $id => $name): ?>
                
                    <option <?php if( $person[ 'type_person' ] == $id ): ?>selected="selected"<?php endif; ?> value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></option>
                
                <?php endforeach; ?>
                
            </select>
        </td>
    </tr>    
    
    <tr class="data-commercialname">
        <th><?php echo __( 'Commercial Name','yabi-wc' ); ?>*:</th>
        <td>
             <input class="regular-text" type="text" id="commercialname" name="commercialname" value="<?php echo esc_attr( $person[ 'commercialname' ] ); ?>"  />
        </td>
    </tr>

    <tr>
        <th><?php echo __( 'Name','yabi-wc' ); ?>*:</th>
        <td>
            <input class="regular-text" type="text" id="name" name="name" value="<?php echo esc_attr( $person[ 'name' ] ); ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Second Name','yabi-wc' ); ?>:</th>
        <td>
            <input class="regular-text" type="text" id="second_name" name="second_name" value="<?php if( !empty( $person[ 'second_name' ] ) ): echo esc_attr( $person[ 'second_name' ] ); endif; ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Last Name','yabi-wc' ); ?>*:</th>
        <td>
            <input class="regular-text" type="text" id="lastname" name="lastname" value="<?php echo esc_attr( $person[ 'lastname' ] ); ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Second Last Name','yabi-wc' ); ?>:</th>
        <td>
            <input class="regular-text" type="text" id="second_last_name" name="second_last_name" value="<?php if( !empty( $person[ 'second_last_name' ] ) ): echo esc_attr( $person[ 'second_last_name' ] ); endif; ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Type of document','yabi-wc' ); ?>*:</th>
        <td>
            <select name="type_document" id="type_document">
                
                <?php global $yabi_thetypes; foreach( $yabi_thetypes as $id => $name ): ?>
                
                    <option <?php if( $person[ 'type_document' ] == $id ): ?>selected="selected"<?php endif; ?> value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></option>
                
                <?php endforeach; ?>
                
            </select>
        </td>
    </tr>

    <tr>
        <th><?php echo __( 'Identifier','yabi-wc' ); ?>*:</th>
        <td>
            <input class="regular-text" type="text" id="identifier" name="identifier" value="<?php echo esc_attr( $person[ 'identifier' ] ); ?>"  />
            <input class="small-text" type="text" id="identifier_digit" name="identifier_digit" value="<?php echo esc_attr( $person[ 'identifier_digit' ] ); ?>"  />            
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Email','yabi-wc' ); ?>*:</th>
        <td>
            <input class="regular-text" type="text" id="email" name="email" value="<?php echo esc_attr( $person[ 'email' ] ); ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Telephone','yabi-wc' ); ?>:</th>
        <td>
            <input class="regular-text" type="text" id="telephone" name="telephone" value="<?php echo esc_attr( $person[ 'telephone' ] ); ?>"  />
        </td>
    </tr>	
    
    <tr>
        <th><?php echo __('Address','yabi-wc'); ?>:</th>
        <td>
            <input class="regular-text" type="text" id="address" name="address" value="<?php echo esc_attr( $person[ 'address' ] ); ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __('City','yabi-wc'); ?>:</th>
        <td>
        	<select name="city" id="city">
                
                <?php foreach( $diancodes as $id => $name ): ?>
                
                    <option <?php if( $person[ 'city' ] == $id ): ?>selected="selected"<?php endif; ?> value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></option>
                
                <?php endforeach; ?>
                
            </select>
        </td>
    </tr>
    
    <tr>
        <th><?php echo __('Postcode','yabi-wc'); ?>:</th>
        <td>
            <input class="regular-text" type="text" id="citycode" name="citycode" value="<?php echo esc_attr( $person[ 'citycode' ] ); ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Observations','yabi-wc' ); ?>:</th>
        <td>
        	<textarea class="regular-text" id="observations" name="observations" rows="3"><?php if( !empty( $person[ 'observations' ] ) ): echo esc_attr( $person[ 'observations' ] ); endif; ?></textarea>
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Note Name','yabi-wc' ); ?>:</th>
        <td>
            <input class="regular-text" type="text" id="note_name" name="note_name" value="<?php if( !empty( $person[ 'note_name' ] ) ): echo esc_attr( $person[ 'note_name' ] ); endif; ?>"  />
        </td>
    </tr>
    
    <tr>
        <th><?php echo __( 'Note Description','yabi-wc' ); ?>:</th>
        <td>
            <textarea class="regular-text" id="note_value" name="note_value" rows="3"><?php if( !empty( $person[ 'note_value' ] ) ): echo esc_attr( $person[ 'note_value' ] ); endif; ?></textarea>
        </td>
    </tr>
    
    <tr>
        <th><label for="yabi_payment_type"><?php echo esc_html__( 'Payment type', 'yabi-wc' ); ?>:</label></th>
        <td>
            <select id="yabi_payment_type">
                <option value="IN_CASH"><?php echo esc_html__( 'Cash payment', 'yabi-wc' ); ?></option>
                <option value="CREDIT"><?php echo esc_html__( 'Credit', 'yabi-wc' ); ?></option>
            </select>
        </td>
    </tr>
    <?php
    $yabi_payment_settings = get_option( 'yabi_settings' );
    $yabi_default_credit_days = $yabi_payment_settings['credit_days'] ?? 30;
    $yabi_credit_day_options = array( '15', '30', '60', '90' );
    $yabi_default_credit_days = (string) $yabi_default_credit_days;
    ?>
    <tr id="yabi_credit_days_row" style="display: none;">
        <th><label for="yabi_credit_days"><?php echo esc_html__( 'Credit days', 'yabi-wc' ); ?>:</label></th>
        <td>
            <select id="yabi_credit_days">
                <?php foreach ( $yabi_credit_day_options as $days ) : ?>
                    <option value="<?php echo esc_attr( $days ); ?>" <?php selected( $yabi_default_credit_days, $days ); ?>><?php echo esc_html( $days ); ?></option>
                <?php endforeach; ?>
                <option value="other" <?php selected( ! in_array( $yabi_default_credit_days, $yabi_credit_day_options, true ) ); ?>><?php echo esc_html__( 'Other', 'yabi-wc' ); ?></option>
            </select>
            <input id="yabi_custom_credit_days" class="small-text" type="text" inputmode="numeric" value="<?php echo esc_attr( $yabi_default_credit_days ); ?>" aria-label="<?php echo esc_attr__( 'Credit days', 'yabi-wc' ); ?>" style="display: none;" />
        </td>
    </tr>
    <tr>
        <th></th>
        <td>
            <input id="button-yabi-1" class="button-primary" type="button" name="submit" value="<?php echo __( 'Save','yabi-wc' ); ?>" onClick="yabiSave(0)" />
            
            <input id="button-yabi-2" class="button-primary" type="button" name="submit" value="<?php echo __( 'Save & Generate','yabi-wc' ); ?>" onClick="yabiSave(1)" />
            
            <div id="thespiner" class="spinner" style="float:none;width:auto;height:auto;padding:10px 0 10px 30px;background-position:0;"></div>
        </td>
    </tr>
    
    <?php $yabi_response = yabi_get_order_meta( $order, 'yabi_response' ); ?>
	
	<?php if( !empty( $yabi_response ) ): ?>
    
        <tr>
            <th>Last error:</th>
            <td>
            
            	<?php echo $yabi_response[ 'data' ][ 'createInvoice' ][ 'errors' ][ 0 ][ 'message' ]; ?><br/>
            	
                <small><?php echo $yabi_response[ 'data' ][ 'createInvoice' ][ 'errors' ][ 0 ][ 'helpText' ]; ?></small>
            
            </td>
            
        </tr>
    
    <?php endif; ?>

</table>

<div id="response"></div> 