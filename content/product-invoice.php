<?php
    $yabi_settings = get_option( 'yabi_settings' );
	$credit_note_number = get_option( 'yabi_credit_note_number' );
	$credit_prefix = $yabi_settings[ 'credit_prefix' ];
?>
<style>
	#yabi-data th
	{
		text-align: right;
	}
	.reenviar
	{
		display: none;
	}
</style>

<table width="100%" border="0" cellpadding="5" cellspacing="5" id="yabi-data">

	<?php if( 'LEGAL_ENTITY' == $person[ 'type_person' ] ): ?>
    
    	<tr>
            <th><?php echo __( 'Commercial Name','yabi-wc' ); ?></th>
            <td>
                <?php echo esc_attr( $person[ 'commercialname' ] ); ?>
            </td>
        </tr>
    
    <?php endif; ?>

	<tr>
        <th><?php echo __('Name','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'name' ] ); ?>
        </td>
    </tr>

	<?php if( !empty( $person[ 'second_name' ] ) ): ?>

        <tr>
            <th><?php echo __( 'Second Name','yabi-wc' ); ?></th>
            <td>
                <?php echo esc_attr( $person[ 'second_name' ] ); ?>
            </td>
        </tr>
    
    <?php endif; ?>
    
    <tr>
        <th><?php echo __('Last Name','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'lastname' ] ); ?>
        </td>
    </tr>
    
    <?php if( !empty( $person[ 'second_last_name' ] ) ): ?>
    
        <tr>
            <th><?php echo __( 'Second Last Name','yabi-wc' ); ?></th>
            <td>
                <?php echo esc_attr( $person[ 'second_last_name' ] ); ?>
            </td>
        </tr>
    
    <?php endif; ?>
    
    <tr>
        <th><?php echo __( 'Type of document','yabi-wc' ); ?></th>
        <td><?php echo esc_attr( $person[ 'type_document' ] ); ?></td>
    </tr>

    <tr>
        <th><?php echo __( 'Identifier','yabi-wc' ); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'identifier' ] ); ?><?php if( 'LEGAL_ENTITY' == $person[ 'type_person' ] ): ?>-<?php echo esc_attr( $person[ 'identifier_digit' ] ); ?><?php endif; ?>
        </td>
    </tr>
    
    <tr>
        <th><?php echo __('Email','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'email' ] ); ?>
        </td>
    </tr>	
    
    <tr>
        <th><?php echo __('Telephone','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'telephone' ] ); ?>
        </td>
    </tr>
    
    <tr>
        <th><?php echo __('Address','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'address' ] ); ?>, <?php echo esc_attr( yabi_generate_values( $person[ 'city' ] ) ); ?>,  <?php echo esc_attr( $person[ 'citycode' ] ); ?>
        </td>
    </tr>
    
    <?php if( !empty( $person[ 'observations' ] ) ): ?>
    
    <tr>
        <th><?php echo __('Observations','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'observations' ] ); ?>
        </td>
    </tr>
    
    <?php endif; ?>
    
    <?php if( !empty( $person[ 'note_name' ] ) ): ?>
    
    <tr>
        <th><?php echo __('Note Name','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'note_name' ] ); ?>
        </td>
    </tr>
    
    <?php endif; ?>
    
    <?php if( !empty( $person[ 'note_value' ] ) ): ?>
    
    <tr>
        <th><?php echo __('Note Description','yabi-wc'); ?></th>
        <td>
            <?php echo esc_attr( $person[ 'note_value' ] ); ?>
        </td>
    </tr>
    
    <?php endif; ?>
    
    <tr>
        <th><?php echo __('Invoice Number','yabi-wc'); ?></th>
        <td>
           <?php echo esc_attr( $yabi_invoice[ 'number' ] ); ?>
        </td>
    </tr>
    
    <tr>
        <th><?php echo __('Invoice Serial','yabi-wc'); ?></th>
        <td>
           <?php echo esc_attr( $yabi_invoice[ 'serial' ] ); ?>
        </td>
    </tr>
    
    <tr>
        <th></th>
        <td>
           <button class="button" id="yabi-reenviar" name="reenviar"><?php echo __( 'Resend invoice', 'yabi-wc' ); ?></button>
           <?php if( !empty( $credit_note_number ) && !empty( $credit_prefix ) ): ?>            
            <button class="button" id="yabi-anular" name="anular"><?php echo __( 'Cancel invoice', 'yabi-wc' ); ?></button>
           <?php endif; ?>
        </td>
    </tr>
    
    <tr class="reenviar">
        <th><?php echo __( 'Name', 'yabi-wc' ); ?></th>
        <td>
           <input class="regular-text" type="text" id="yabi-nombre" name="nombre" value=""  />
        </td>
    </tr>
    
    <tr class="reenviar">
        <th><?php echo __( 'Email', 'yabi-wc' ); ?></th>
        <td>
           <input class="regular-text" type="email" id="yabi-email" name="email" value=""  />
        </td>
    </tr>

    <tr class="reenviar">
        <th></th>
        <td>
           <label for="yabi-copy-to-registered">
               <input type="checkbox" id="yabi-copy-to-registered" value="1" />
               <?php echo esc_html__( 'Also send a copy to the original email address', 'yabi-wc' ); ?>
           </label>
        </td>
    </tr>
    
    <tr class="reenviar">
        <th></th>
        <td>
           <button class="button button-primary" id="yabi-enviar" name="enviar"><?php echo __( 'Send', 'yabi-wc' ); ?></button>
           
           <div id="thespiner" class="spinner" style="float:none;width:auto;height:auto;padding:10px 0 10px 30px;background-position:0;"></div>
           
        </td>
    </tr>

</table>

<div id="response"></div> 

<!-- Modal para anular factura -->
<div id="yabi-cancel-modal" style="display:none; position:fixed; z-index:100000; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.4);">
    <div style="background-color:#fefefe; margin:10% auto; padding:20px; border:1px solid #888; width:50%; max-width:500px; border-radius:5px;">
        <h2 style="
    background: #bb2a36;
    font-size: 20px;
    border-radius: 5px;
    color: white;
"><?php echo __( 'Cancel Invoice', 'yabi-wc' ); ?></h2>
        <p><?php echo __( 'Are you sure you want to cancel this invoice? This action cannot be undone.', 'yabi-wc' ); ?></p>
        
        <p>
            <label for="yabi-razon-cancelacion"><strong><?php echo __( 'Cancellation reason', 'yabi-wc' ); ?> *</strong></label><br>
            <textarea id="yabi-razon-cancelacion" name="razon" rows="4" style="width:100%; margin-top:5px;" required></textarea>
            <span id="yabi-razon-error" style="color:red; display:none;"><?php echo __( 'The reason is required', 'yabi-wc' ); ?></span>
        </p>
        
        <p style="text-align:right;">
            <button class="button" id="yabi-cancel-modal-close"><?php echo __( 'Cancel', 'yabi-wc' ); ?></button>
            <button class="button button-primary" id="yabi-confirmar-anular"><?php echo __( 'Confirm Cancellation', 'yabi-wc' ); ?></button>
            <span id="thespiner-cancel" class="spinner" style="float:none;"></span>
        </p>
    </div>
</div>

<script type="application/javascript">

jQuery( document ).ready(function(){

	jQuery( '#yabi-reenviar' ).on( 'click', function(e){
		
		e.preventDefault();
		
		jQuery( '.reenviar' ).toggle( 200 );
		
	} );
	
	jQuery( '#yabi-enviar' ).on( 'click', function(e){
		
		e.preventDefault();
		
		yabiSend();
		
	} );
	
	jQuery( '#yabi-anular' ).on( 'click', function(e){
		
		e.preventDefault();
		
		jQuery( '#yabi-cancel-modal' ).fadeIn( 200 );
		jQuery( '#yabi-razon-cancelacion' ).val( '' );
		jQuery( '#yabi-razon-error' ).hide();
		
	} );
	
	jQuery( '#yabi-cancel-modal-close' ).on( 'click', function(e){
		
		e.preventDefault();
		
		jQuery( '#yabi-cancel-modal' ).fadeOut( 200 );
		
	} );
	
	jQuery( '#yabi-confirmar-anular' ).on( 'click', function(e){
		
		e.preventDefault();
		
		const razon = jQuery( '#yabi-razon-cancelacion' ).val().trim();
		
		if( '' === razon )
		{
			jQuery( '#yabi-razon-error' ).show();
			return;
		}
		
		jQuery( '#yabi-razon-error' ).hide();
		
		yabiCancelInvoice( razon );
		
	} );
	
});

function yabiMessage( type, message, show )
{
	jQuery( '#thespiner' ).removeClass( 'is-active' );
	jQuery( '#response' ).html( '<div class="notice notice-'+ type +' inline"><p>'+ message +'</p></div>' );
	
	if( show )
	{
		jQuery( '#yabi-enviar' ).attr( 'disabled', false );
	}
}

function yabiSend()
{
	jQuery( '#thespiner' ).addClass( 'is-active' );
	jQuery( '#response' ).empty();
	jQuery( '#yabi-enviar' ).attr( 'disabled', true );
	
	const post_id = jQuery( '#post_ID' ).val();
	const name = jQuery( '#yabi-nombre' ).val();
	const email = jQuery( '#yabi-email' ).val();
	const copyToRegistered = jQuery( '#yabi-copy-to-registered' ).is( ':checked' ) ? '1' : '0';
	
	jQuery.post( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { 'action': 'yabi_send_invoice', 'post_id': post_id, 'nombre': name, 'email': email, 'copy_to_registered': copyToRegistered, 'nonce': '<?php echo esc_js( wp_create_nonce( 'yabi_admin_nonce' ) ); ?>' } )
		.done(function( data ) {			
			
			if( 'FAIL' == data )
			{
				yabiMessage( 'error', '<?php echo __( 'Saved data!. Unexpected error on invoice, try again later.!', 'yabi-wc' ); ?>', true );
			}
			else
			{
				var obj = JSON.parse( data );
				
				if( parseInt( obj.error ) == 1 )
				{
					yabiMessage( 'error', obj.message, true );
				}
				else
				{
					yabiMessage( 'success', obj.message, false );
				}
			}			
		});
}

function yabiCancelInvoice( razon )
{
	jQuery( '#thespiner-cancel' ).addClass( 'is-active' );
	jQuery( '#response' ).empty();
	jQuery( '#yabi-confirmar-anular' ).attr( 'disabled', true );
	jQuery( '#yabi-cancel-modal-close' ).attr( 'disabled', true );
	
	const post_id = jQuery( '#post_ID' ).val();
	
	jQuery.post( '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', { 'action': 'yabi_cancel_invoice', 'post_id': post_id, 'razon': razon, 'nonce': '<?php echo esc_js( wp_create_nonce( 'yabi_admin_nonce' ) ); ?>' } )
		.done(function( data ) {
			
			jQuery( '#thespiner-cancel' ).removeClass( 'is-active' );
			jQuery( '#yabi-confirmar-anular' ).attr( 'disabled', false );
			jQuery( '#yabi-cancel-modal-close' ).attr( 'disabled', false );
			
			if( 'FAIL' == data )
			{
				yabiMessage( 'error', '<?php echo __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ); ?>', true );
			}
			else
			{
				var obj = JSON.parse( data );
				
				if( parseInt( obj.error ) == 1 )
				{
					yabiMessage( 'error', obj.message, true );
				}
				else
				{
					yabiMessage( 'success', obj.message, false );
					
					setTimeout(function(){
						location.reload();
					}, 4000);
				}
			}
            jQuery( '#yabi-cancel-modal' ).fadeOut( 200 );
		})
		.fail(function() {
			jQuery( '#thespiner-cancel' ).removeClass( 'is-active' );
			jQuery( '#yabi-confirmar-anular' ).attr( 'disabled', false );
			jQuery( '#yabi-cancel-modal-close' ).attr( 'disabled', false );
            jQuery( '#yabi-cancel-modal' ).fadeOut( 200 );
			yabiMessage( 'error', '<?php echo __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ); ?>', true );
		});
}

</script>
