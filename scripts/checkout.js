jQuery( document ).ready(function(){	
	
	const snf = jQuery( '#second_name_field' ).clone();
	const sln = jQuery( '#second_last_name_field' ).clone();
	const idf = jQuery( '#identifier_field' ).clone();
	const idd = jQuery( '#identifier_digit_field' ).clone();
	const tdf = jQuery( '#type_document_field' ).clone();
	jQuery( 'form.checkout' ).attr( 'id', 'checkout' );
	
	jQuery( '#second_name_field' ).remove();
	jQuery( '#second_last_name_field' ).remove();
	jQuery( '#identifier_field' ).remove();
	jQuery( '#identifier_digit_field' ).remove();
	jQuery( '#type_document_field' ).remove();
	
	// Insertar campos en posiciones específicas dentro del wrapper
	const wrapper = jQuery( '#checkout .woocommerce-billing-fields__field-wrapper' );
	
	// Insertar segundo_nombre después de billing_first_name
	jQuery( '#billing_first_name_field' ).after( snf );
	
	// Insertar segundo_apellido después de billing_last_name
	jQuery( '#billing_last_name_field' ).after( sln );
	
	// Añadir los demás campos al final del wrapper (tipo documento primero, luego identificación y dígito)
	wrapper.append( tdf ).append( idf ).append( idd );
	
	wrapper.addClass( 'NATURAL_PERSON' );
	
	jQuery( '#checkout #type_person' ).change(function(){
	
		jQuery( '#checkout .woocommerce-billing-fields__field-wrapper' ).removeClass( 'NATURAL_PERSON' ).removeClass( 'LEGAL_ENTITY' );
		
		jQuery( '#checkout .woocommerce-billing-fields__field-wrapper' ).addClass( jQuery( this ).val() );
		
		yabi_change_type_person();
		
	});
	
	yabi_change_type_person();	
});


function yabi_change_type_person()
{
	if( 'NATURAL_PERSON' == jQuery( '#checkout #type_person' ).val() )
	{		
		jQuery( '#type_document option' ).show();
		jQuery( '#type_document option[value="NIT"]' ).hide();
		jQuery( '#type_document' ).val( 'CC' );
		
		jQuery( '#identifier_field' ).removeClass( 'form-row-first' ).addClass( 'form-row-wide' );
		
		// Persona Natural: cambiar billing_last_name a form-row-first
		jQuery( '#billing_last_name_field' ).removeClass( 'form-row-last' ).addClass( 'form-row-first' );
		
		// Persona Natural: mostrar segundo nombre y segundo apellido, ocultar dígito identificación
		jQuery( '#second_name_field' ).css( 'display', '' );
		jQuery( '#second_last_name_field' ).css( 'display', '' );
		jQuery( '#identifier_digit_field' ).css( 'display', 'none' );
	}
	else
	{		
		jQuery( '#type_document option' ).hide();
		jQuery( '#type_document option[value="NIT"]' ).show();
		jQuery( '#type_document' ).val( 'NIT' );
		
		jQuery( '#identifier_field' ).addClass( 'form-row-first' ).removeClass( 'form-row-wide' );
		
		// Persona Jurídica: cambiar billing_last_name a form-row-last
		jQuery( '#billing_last_name_field' ).removeClass( 'form-row-first' ).addClass( 'form-row-last' );
		
		// Persona Jurídica: ocultar segundo nombre y segundo apellido, mostrar dígito identificación
		jQuery( '#second_name_field' ).css( 'display', 'none' );
		jQuery( '#second_last_name_field' ).css( 'display', 'none' );
		jQuery( '#identifier_digit_field' ).css( 'display', '' );
	}
}
