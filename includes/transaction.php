<?php

function yabi_cancel_invoice_create(  $post_id, $yabi_invoice, $razon )
{
	$response = 'FAIL';
	$order = wc_get_order( $post_id );
	if ( ! $order ) {
		return $response;
	}

	$yabi_settings = get_option( 'yabi_settings' );
	$invoice_name = $yabi_settings[ 'invoice_name' ];
	
	// Separar el prefijo del número
	$invoice_number_full = $yabi_invoice[ 'number' ];
	$invoice_number = str_replace( $invoice_name, '', $invoice_number_full );
	$invoice_number = trim( $invoice_number );
	
	// Agregar espacio entre prefijo y número: SAFE1913 -> SAFE 1913
	$invoice_number_formatted = $invoice_name . ' ' . $invoice_number;
	
	$graphQL = yabi_cancel_invoice_graph( $invoice_number_formatted, $razon );
	
	$response = yabi_send_data( $graphQL, array(
		'event' => 'invoice.cancel',
		'order_id' => $post_id,
		'invoice_number' => $yabi_invoice['number'],
	) );
	
	if( !empty( $response ) )
	{
		if( isset( $response[ 'errors' ] ) )
		{
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ][ 'voidInvoice' ][ 'errors' ] ) && !empty( $response[ 'data' ][ 'voidInvoice' ][ 'errors' ] ) )
		{
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'data' ][ 'voidInvoice' ][ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ][ 'voidInvoice' ][ 'document' ][ 'files' ] ) && !empty( $response[ 'data' ][ 'voidInvoice' ][ 'document' ][ 'files' ] ) )
		{
			// Éxito: hay archivos adjuntos
			yabi_mark_order_meta_as_current( $order, 'yabi_response' );
			yabi_mark_order_meta_as_current( $order, 'yabi_graphQL' );
			yabi_mark_order_meta_as_current( $order, 'yabi_invoice' );
			yabi_mark_order_meta_as_current( $order, 'yabi_cancel' );
			$order->delete_meta_data( 'yabi_response' );
			$order->delete_meta_data( 'yabi_graphQL' );
			$order->delete_meta_data( 'yabi_invoice' );
			$order->update_meta_data( 'yabi_cancel', $response );
			$order->save();

			// Incrementar el contador de notas crédito emitidas
			$credit_notes_issued = intval( get_option( 'yabi_credit_note_number' ) );
			$credit_notes_issued++;
			update_option( 'yabi_credit_note_number', $credit_notes_issued, 'no' );
			
			$credit_note_uid = '';
			if( isset( $response[ 'data' ][ 'voidInvoice' ][ 'document' ][ 'uid' ] ) )
			{
				$credit_note_uid = $response[ 'data' ][ 'voidInvoice' ][ 'document' ][ 'uid' ];
			}
			
			$response = json_encode( array( 'error' => 0, 'message' => __( 'Invoice cancelled successfully!', 'yabi-wc' ) . ( !empty( $credit_note_uid ) ? ' UID: ' . $credit_note_uid : '' ) ) );
		}
		else
		{
			$response = json_encode( array( 'error' => 1, 'message' => __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ) ) );
		}
	}

	return $response;
}

function yabi_cancel_invoice_graph( $invoice_number, $razon )
{
	$yabi_settings = get_option( 'yabi_settings' );
	$credit_note_number = get_option( 'yabi_credit_note_number' );
	$credit_prefix = $yabi_settings[ 'credit_prefix' ];
	
	$graphQL = 'mutation {
	voidInvoice(    
		document: {
			id: { number: '. $credit_note_number .', prefix: "'. $credit_prefix .'" }
			invoiceToVoid: {
				uid: "'. $invoice_number .'"
			}
			reason: {
				locale: ES_CO
				text: "'. $razon .'"
			}			
		}
	) {
		document {
			id
			uid
			documentUid
			documentQr
			documentStatus {
				code
				description
			}
			files {
				attachedDocument {
					data
					fileType
					filename
				}
				graphicalRepresentationPdf {
					data
					fileType
					filename
				}
			}
			transactions {
				application
				applicationResponse
				documentId
				insertedAt
				requestedAt
				respondedAt
				transactionChannel
				transactionFrom
				transactionId
				transactionStage
				transactionStatus {
					message
					title
					warningsAndErrors
				}
				transactionTo
				transactionType
				updatedAt
			}
		}
		errors {
			helpText
			id
			language
			message
			subType
			title
			type
		}
		warnings {
			helpText
			id
			language
			message
			subType
			title
			type
		}
		notifications {
			helpText
			id
			language
			message
			subType
			title
			type
		}
	}
}';
	
	return $graphQL;
}

function yabi_create_invoice( $post_id, $payment_options = null )
{
	$response = 'FAIL';
	
	if( !empty( $post_id ) )
	{
		$order = wc_get_order( $post_id );	
		
		if( !empty( $order ) )
		{	
			$is_virtual = true;	
			$products = array();
					
			$person = yabi_get_order_meta( $order, 'yabi_order_meta' );
				
			$items = $order->get_items();
			
			foreach( $items as $item )
			{
				$data = $item->get_data();
				$total = $item->get_total();			
				$description = $item->get_name();
				$value = round( $item->get_subtotal(), 2 );
				$quantity = $item->get_quantity();
				$id = $item->get_product_id();				
				
				$product = wc_get_product( $id );
				if( !empty( $product ) && !$product->is_virtual() )	
				{
					$is_virtual = false;
				}
				
				if( isset( $data['taxes']['subtotal'] ) )
				{
					$tax = round( current( $data['taxes']['subtotal'] ), 2 );
				}
				else
				{
					$tax = round( $item->get_subtotal_tax(), 2 );
				}
				
				$percent = round( $tax * 100 / $total );
				
				$adjust = round( $total + $item->get_total_tax() );
				
				$theitem = array(
					'id' 			=> $id,
					'description' 	=> $description, 
					'value' 		=> $value, 
					'tax' 			=> $tax, 
					'quantity' 		=> $quantity,
					'percent' 		=> $percent,
					'adjust'		=> $adjust,	
				);
				
				array_push( $products, $theitem );
			}
			
			/* Coupons */
			$numitem = 0;
			$order_items = $order->get_items( 'coupon' );
			foreach( $order_items as $item_id => $item )
			{
				$order_discount_amount = wc_get_order_item_meta( $item_id, 'discount_amount', true );
				$order_discount_tax_amount = wc_get_order_item_meta( $item_id, 'discount_amount_tax', true );
				
				if( isset( $products[ $numitem ] ) )
				{
					$products[ $numitem ][ 'value' ] = floatval( $products[ $numitem ][ 'value' ] ) - floatval( $order_discount_amount );
					$products[ $numitem ][ 'tax' ] = floatval( $products[ $numitem ][ 'tax' ] ) - floatval( $order_discount_tax_amount );
					
					$products[ $numitem ][ 'percent' ] = round( $products[ $numitem ][ 'tax' ] * 100 / $products[ $numitem ][ 'value' ] );
					
					$verified = round( $products[ $numitem ][ 'value' ] * $products[ $numitem ][ 'percent' ] / 100, 2 );
					
					$difference = $products[ $numitem ][ 'tax' ] - $verified;
					
					if( abs( $difference ) > 0.5 )
					{
						$products[ $numitem ][ 'tax' ] = $verified;
						
						$products[ $numitem ][ 'value' ] = $products[ $numitem ][ 'adjust' ] - $products[ $numitem ][ 'tax' ];					
					}
				}			
				
				$numitem++;
			}		
			/***********/
			
			/* Shipping */		
			$total_shipping = $order->get_shipping_total();
			if( 0 < $total_shipping )
			{
				$tax_shipping = $order->get_shipping_tax();
				
				$percent = round( $tax_shipping * 100 / $total_shipping );
				
				$adjust = round( $total_shipping + $tax_shipping );
				
				$theitem = array(
					'id' 			=> '101',
					'description' 	=> 'Transporte', 
					'value' 		=> $total_shipping, 
					'tax' 			=> $tax_shipping, 
					'quantity' 		=> 1,
					'percent' 		=> $percent,
					'adjust'		=> $adjust,	
				);
				
				array_push( $products, $theitem );
			}		
			/************/
			
			$dueDate = date( "Y-m-d" ); 
			$dateTime = date( "Y-m-d" ) .'T'. date("H:i:s") .'Z';
			
			$payment = array(
				'id' => $post_id, 
				'dueDate' => $dueDate, 
				'dateTime' => $dateTime,
			);		
			
			$graphQL = yabi_create_invoice_graph( $person, $products, $payment, $is_virtual, $payment_options );
			
			$response = yabi_send_data( $graphQL, array(
				'event' => 'invoice.create',
				'order_id' => $post_id,
			) );
			
			$order->update_meta_data( 'yabi_graphQL', $graphQL );
			yabi_mark_order_meta_as_current( $order, 'yabi_graphQL' );
			$order->update_meta_data( 'yabi_response', $response );
			yabi_mark_order_meta_as_current( $order, 'yabi_response' );
			$order->save();
			
			if( !empty( $response ) )
			{
				if( isset( $response[ 'errors' ] ) )
				{
					$response = json_encode( array( 'error' => 1, 'message' => $response[ 'errors' ][ 0 ][ 'message' ] ) );
				}
				elseif( isset( $response[ 'data' ][ 'createInvoice' ][ 'document' ][ 'uid' ] ) )
				{			
					$yabi_settings = get_option( 'yabi_settings' );
					$invoice_number = get_option( 'yabi_invoice_number' );
				
					$invoiceConsecutive = $yabi_settings[ 'invoice_name' ] . $invoice_number;
					
					$yabi_invoice_number = intval( $invoice_number ) + 1;
					
					update_option( 'yabi_invoice_number', $yabi_invoice_number, 'no' );
					
					$invoiceid = $response[ 'data' ][ 'createInvoice' ][ 'document' ][ 'uid' ];
					
					$yabi_invoice = array(
						'number' => $invoiceConsecutive,
						'serial' => $invoiceid
					);
					$order->update_meta_data( 'yabi_invoice', $yabi_invoice );
					yabi_mark_order_meta_as_current( $order, 'yabi_invoice' );
					$order->save();
					yabi_log_event( 'invoice.created', array(
						'outcome' => 'success',
						'operation' => 'createInvoice',
						'order_id' => $post_id,
						'invoice_number' => $invoiceConsecutive,
						'summary' => 'Invoice created successfully.',
					) );
					
					$copy_email = $yabi_settings['copy_email'] ?? '';
					$copy_error = '';
					$copy_pending = false;

					if ( ! empty( $copy_email ) ) {
						if ( ! is_email( $copy_email ) ) {
							$copy_error = __( 'Please provide a valid email address.', 'yabi-wc' );
						} else {
							$copy_name = get_bloginfo( 'name' );
							if ( empty( $copy_name ) ) {
								$copy_name = 'Yabi';
							}

							$copy_http_status = null;
							$raw_copy_response = yabi_send_email( $post_id, $copy_email, $copy_name, false, $copy_http_status );
							$copy_response = is_string( $raw_copy_response ) ? json_decode( $raw_copy_response, true ) : null;
							if ( 500 === (int) $copy_http_status || ! is_array( $copy_response ) || ! isset( $copy_response['error'] ) ) {
								$copy_pending = true;
							} elseif ( 0 !== $copy_response['error'] ) {
								$copy_error = isset( $copy_response['message'] )
									? $copy_response['message']
									: __( 'Unexpected error, try again later or contact support.', 'yabi-wc' );
							}
						}
					}

					if ( '' !== $copy_error ) {
						$response = json_encode( array(
							'error' => 1,
							'message' => sprintf(
								__( 'Invoice was generated, but its copy could not be sent: %s', 'yabi-wc' ),
								$copy_error
							),
						) );
					} elseif ( $copy_pending ) {
						$response = json_encode( array(
							'error' => 2,
							'message' => __( 'Invoice generated. Copy resend is in progress; check the email before retrying.', 'yabi-wc' ),
						) );
					} else {
						$response = json_encode( array( 'error' => 0, 'message' => __( 'Success!. Invoice generate: ', 'yabi-wc' ). $invoiceid ) );
					}
				}
				elseif( isset( $response[ 'data' ][ 'createInvoice' ][ 'errors' ] ) )
				{
					$response = json_encode( array( 'error' => 1, 'message' => $response[ 'data' ][ 'createInvoice' ][ 'errors' ][ 0 ][ 'message' ] ) );
				}
				else
				{
					$response = json_encode( array( 'error' => 1, 'message' => __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ) ) );
				}
			}
		}
	}
	
	return $response;
}

function yabi_create_invoice_graph( $person, $products, $payment, $is_virtual, $payment_options = null )
{	
	$yabi_settings = get_option( 'yabi_settings' );
	$invoice_number = get_option( 'yabi_invoice_number' ); 
	
	$businessUnitUuid = $yabi_settings[ 'businessunituuid' ];
	$invoice_name = $yabi_settings[ 'invoice_name' ];
	$payment_type = $payment_options['payment_type'] ?? $yabi_settings[ 'payment_type' ];
	
	$data_products = yabi_create_products( $products );
	$tax_subtotal = yabi_create_tax( $data_products );
	
	$datedue = '';
	if( 'CREDIT' == $payment_type )
	{
		$credit_days = $payment_options['credit_days'] ?? $yabi_settings[ 'credit_days' ];
		
		$newcredit = date( "Y-m-d", strtotime( $payment[ 'dueDate' ] . " +$credit_days days" ) );
		
		$dateTime = $newcredit .'T'. date("H:i:s") .'Z';
		
		$datedue = 'paymentDueDate: "'. $dateTime .'"';	
	}
	
	$address = '';
	$identifier = '';
	$note = '';
	$observations = '';
	$personName = '';
	
	switch( $person[ 'type_person' ] )
	{
		case 'NATURAL_PERSON':
		
			$identifier = $person[ 'identifier' ];
			
			// Procesar nombres
			$firstName = trim( $person[ 'name' ] );
			$secondName = isset( $person[ 'second_name' ] ) ? trim( $person[ 'second_name' ] ) : '';
			
			// Si el nombre tiene espacios, separarlo en primer y segundo nombre
			if( strpos( $firstName, ' ' ) !== false )
			{
				$nameParts = explode( ' ', $firstName, 2 );
				$firstName = $nameParts[0];
				// Solo usar la parte separada como segundo nombre si second_name está vacío
				if( empty( $secondName ) && isset( $nameParts[1] ) )
				{
					$secondName = $nameParts[1];
				}
			}
			
			// Procesar apellidos
			$firstSurname = trim( $person[ 'lastname' ] );
			$secondSurname = isset( $person[ 'second_last_name' ] ) ? trim( $person[ 'second_last_name' ] ) : '';
			
			// Si el apellido tiene espacios, separarlo en primer y segundo apellido
			if( strpos( $firstSurname, ' ' ) !== false )
			{
				$surnameParts = explode( ' ', $firstSurname, 2 );
				$firstSurname = $surnameParts[0];
				// Solo usar la parte separada como segundo apellido si second_last_name está vacío
				if( empty( $secondSurname ) && isset( $surnameParts[1] ) )
				{
					$secondSurname = $surnameParts[1];
				}
			}
		
			$personName = 'personName: {
				firstName: "'. $firstName .'"
				secondName: "'. $secondName .'"
				firstSurname: "'. $firstSurname .'"
				secondSurname: "'. $secondSurname .'"
			}';
		
			break;
			
		case 'LEGAL_ENTITY':
		
			$identifier = $person[ 'identifier' ] .'-'.  $person[ 'identifier_digit' ];
		
			$personName = 'personName: {
				corporateName: "'. $person[ 'commercialname' ] .'"
			}';

			break;		
	}
		
	if( !empty( $person[ 'note_name' ] ) && !empty( $person[ 'note_value' ] ) )
	{
		$note = 'note: {
			key: "'. $person[ 'note_name' ] .'"
		  	value: "'. $person[ 'note_value' ] .'"
		}';
	}	
	
	if( !empty( $person[ 'observations' ] ) )
	{
		$observations = 'notes: [{
			key: "Observations"
		  	value: "'. $person[ 'observations' ] .'"
		}]';
	}
	
	if( !empty( $person[ 'city' ] ) && !empty( $person[ 'address' ] ) && !empty( $person[ 'citycode' ] ) )
	{
		$country = 'CO';		
		if( !empty( $person[ 'country' ] ) )
		{
			$country = $person[ 'country' ];
		}
		
		$address = 'physicalLocation: {
			country: '. $country .'
			city: "'. $person[ 'city' ] .'"
			address: "'. $person[ 'address' ] .'"			
			postalCode: "'. $person[ 'citycode' ] .'"
		}';
	}
	
	
	$graphQL = 'mutation{
	createInvoice(
		document: {
			organizationalUnitId: "'. $businessUnitUuid .'"
			id:{
				number: '. $invoice_number .'
				prefix: "'. $invoice_name .'"
			}
			generalInformation: {
				currency: COP
				issueDateTime: "'. $payment[ 'dateTime' ] .'"
				acquirerEmail: "'. $person[ 'email' ] .'"
				operationCode: STD
				subtypeCode: SALES_INVOICE
			}
			documentLines: [
				'. $data_products[ 'graphQL' ] .'
			]
			documentParties: {
				accountingCustomerParty: {
					additionalAccountId: '. $person[ 'type_person' ] .'
					personId: {
						idType: '. $person[ 'type_document' ] .'
						identifier: "'. $identifier .'"
					}
					'. $personName .'
					'. $address .'
					contact: {
						email: "'. $person[ 'email' ] .'"
						telephone: "'. $person[ 'telephone' ] .'"
						'. $note .'
					}
				}
			}
			'. $observations .'
			taxDescription: [
				{
					taxName: CO_01
					taxAmount: "'. $data_products[ 'total_tax' ] .'"
					roundingAmount: "0"
					taxSubtotal: [
						'. $tax_subtotal .'
					]
				}
			]
			documentTotals: {
				lineExtensionAmount: "'. $data_products[ 'total_value' ] .'"
				taxExclusiveAmount: "'. $data_products[ 'total_value' ] .'"
				taxInclusiveAmount: "'. ( $data_products[ 'total_tax' ] + $data_products[ 'total_value' ] ) .'"
				payableAmount: "'. ( $data_products[ 'total_tax' ] + $data_products[ 'total_value' ] ) .'"
			}
			paymentDescription: {
				paymentMeans: {
					'. $datedue .'
					paymentMeanCode: CO_ZZZ
					paymentMeanId: '. $payment_type .'
					paymentTerms: {
						locale: ES_CO
						text: "'. $payment[ 'id' ] .'"
					}
				}
			}
		}
	)
	{	
		document{
			documentUid
			id
			uid
			billingPrefix{
				creationDate
				id
				prefix
				range{
					from
					to
				}
			}

			documentLines{
				description{
					locale
					text
				}
				itemDescription{
					additionalItemProperty{
						key
						values
					}
					brandName
					informationContentProviderParty{
						endpointId{
							agencyId
							id
							schemeId
						}
						identification{
							idType{
								code
								description
							}
							identifier
						}
						name{
							corporateName
							firstName
							firstSurname
							secondName
							secondSurname
						}
						partyTaxScheme{
							compStringId{
								idType{
									code
									description
								}
								identifier
							}
							partyLegalEntity{
								shareholders{
									identification{
										idType{
											code
											description
										}
										identifier
									}
									name{
										corporateName
										firstName
										firstSurname
										secondName
										secondSurname
									}
									participationPercent
									physicalLocation{
										address
										cityCode
										cityName
										countryCode
										countrySubentity
										countrySubentityCode
										description{
											key
											values
										}
										informationUri
										name
										postalCode
									}
								}
							}
							registrationAddress{
								address
								cityCode
								cityName
								countryCode
								countrySubentity
								countrySubentityCode
								description{
									key
									values
								}
								informationUri
								name
								postalCode
							}
							registrationName
							taxLevelCode
							taxScheme{
								code
								description
							}
						}
						physicalLocation{
							address
							cityCode
							cityName
							countryCode
							countrySubentity
							countrySubentityCode
							description{
								key
								values
							}
							informationUri
							name
							postalCode
						}
					}
					manufacturerParty{
						endpointId{
							agencyId
							id
							schemeId
						}
						identification{
							idType{
								code
								description
							}
							identifier
						}
						name{
							corporateName
							firstName
							firstSurname
							secondName
							secondSurname
						}
						partyTaxScheme{
							compStringId{
								idType{
									code
									description
								}
								identifier
							}
							partyLegalEntity{
								shareholders{
									identification{
										idType{
											code
											description
										}
										identifier
									}
									name{
										corporateName
										firstName
										firstSurname
										secondName
										secondSurname
									}
									participationPercent
									physicalLocation{
										address
										cityCode
										cityName
										countryCode
										countrySubentity
										countrySubentityCode
										description{
											key
											values
										}
										informationUri
										name
										postalCode
									}
								}
							}
							registrationAddress{
								address
								cityCode
								cityName
								countryCode
								countrySubentity
								countrySubentityCode
								description{
									key
									values
								}
								informationUri
								name
								postalCode
							}
							registrationName
							taxLevelCode
							taxScheme{
								code
								description
							}
						}
						physicalLocation{
							address
							cityCode
							cityName
							countryCode
							countrySubentity
							countrySubentityCode
							description{
								key
								values
							}
							informationUri
							name
							postalCode
						}
					}
					modelName
					originCountry{
						code
						description
					}
					standardItemId{
						id
						name
						schemeAgencyId
						schemeId
					}
				}
				lineExtensionAmount
				note{
					locale
					text
				}
				price{
					priceAmount
					baseQuantity
				}
				priceModifier{
					amount
					baseAmount
					chargeIndicator
					percentage
					reason{
						text
					}
					reasonCode{
						code
						description
					}
				}
				pricingReference{
					amount
					priceType{
						code
						description
					}
				}
				quantity
				unitCode{
					code
					description
				}
				uuid
			}
			documentModifiers{
				amount
				baseAmount
				chargeIndicator
				percentage
				reason{
					text
				}
				reasonCode{
					code
					description
				}
			}
			documentParties{
				accountingCustomerParty{
					additionalAccountId{
						code
						description
					}
				}
				accountingSupplierParty{
					additionalAccountId{
						code
						description
					}
				}
			}
			documentTotals{
				allowanceTotalAmount
				chargeTotalAmount
				lineExtensionAmount
				prePaidAmount
				taxExclusiveAmount
				taxInclusiveAmount
			}
			documentType
			generalInformation{
				acquirerEmail
				currency{
					code
					description
				}
				environment
				issueDateTime
			}
			id
			insertedAt
			organizationalUnitId
			paymentDescription{
				paymentMeans{
					paymentDueDate
					paymentMeanCode{
						code
						description
					}
					paymentMeanId{
						code
						description
					}
					paymentTerms{
						text
					}
				}
				prepayments{
					id
					instructionId
					paidAmount
					paidDateTime
				}
			}
			referencedDocuments{
				description{
					locale
					text
				}
				issueDate
				referenceId
				referenceType{
					description
					code
				}
			}
			taxDescription{
				taxName{
					code
					description
				}
				roundingAmount
				taxAmount
				taxSubtotal{
					baseUnitMeasureCode{
						code 
						description
					}
					perUnitAmount
					taxAmount
					percent
					
					taxableAmount
				}
			}
			transactions{
				documentId
				insertedAt
				requestedAt
				respondedAt
				transactionChannel
				transactionFrom
				transactionId
				transactionStage
				transactionStatus{
					message
					title
				}
				transactionTo
				transactionType
				updatedAt
			}
			updatedAt
			files{
				graphicalRepresentationHtml{
					data
					fileType
					filename
				}
				attachedDocument{
					data
					fileType
					filename
				}
			}
		}
		errors{
			helpText
			id
			language
			message
			subType
			title
			type
		}
		warnings{
			helpText
			id
			language
			message
			subType
			title
			type
		}
		notifications{
			helpText
			id
			language
			message
			subType
			title
			type
		}
	}
}';

	return $graphQL;
}

function yabi_create_products( $products )
{
	$data = array( 'graphQL' => '', 'total_quantity' => 0, 'total_tax' => 0, 'total_value' => 0, 'total_tax_type' => array(), 'total_value_type' => array() );
	
	$idsequence = 1;
	
	foreach( $products as $item )
	{	
		$data['total_quantity'] = $data['total_quantity'] + $item['quantity'];
		$data['total_tax'] = $data['total_tax'] + $item['tax'];
		$data['total_value'] = $data['total_value'] + $item['value'];
		
		if( !isset( $data['total_tax_type'][$item['percent']] ) )
		{
			$data['total_tax_type'][$item['percent']] = 0;
			$data['total_value_type'][$item['percent']] = 0;
		}
		
		$data['total_tax_type'][$item['percent']] = $data['total_tax_type'][$item['percent']] + $item['tax'];
		$data['total_value_type'][$item['percent']] = $data['total_value_type'][$item['percent']] + $item['value'];
		
		
		$basevalue = round( ( floatval( $item['value'] ) / intval( $item['quantity'] ) ), 2 );
	  
		$data[ 'graphQL' ] .= '{
			description: {
				locale: ES_CO
				text: "'. $item[ 'description' ] .'"
			}
			itemDescription: {
				standardItemId: {
					id: "'. $item[ 'id' ] .'"
					standardId: GTIN
				}
				incomeType: SELF_OWNED
			}
			lineExtensionAmount: "'. $item[ 'value' ] .'"
			lineId: '. $idsequence .'
			price: {
				priceAmount: "'. $basevalue .'"
				baseQuantity: 1
				unitCode: CO_ZZ
				priceType: COMMERCIAL_VALUE
			}
			quantity: "'. $item[ 'quantity' ] .'"
			taxDescription: [
				{
					taxName: CO_01
					taxAmount: "'. $item[ 'tax' ] .'"
					roundingAmount: "0"
					taxSubtotal: [
						{
							taxAmount: "'. $item[ 'tax' ] .'"
							percent: '. $item[ 'percent' ] .'
							taxableAmount: "'. $item[ 'value' ] .'"
						}
					]
				}
			]
			unitCode: CO_ZZ
		}';
		
		$idsequence++;
	}
	
	return $data;
}

function yabi_create_tax( $data_products )
{
	$tax_data = '';
	
	foreach( $data_products[ 'total_tax_type' ] as $percent => $value )
	{
		$tax_data .= '{
			taxAmount: "'. $value .'"
			percent: '. $percent .'			
			taxableAmount: "'. $data_products[ 'total_value_type' ][ $percent ] .'"
		 }';
	}
	
	return $tax_data;
}

function yabi_dian_create_prefix( $prefix, $from, $to )
{
	$graphQL = yabi_dian_create_prefixes( $prefix, $from, $to );
	
	$response = yabi_send_data( $graphQL );

	update_option( 'yabi_create_prefix', $response, 'no' );
	
	if( !empty( $response ) )
	{
		if( isset( $response[ 'errors' ] ) )
		{
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'createPrefix' ][ 'errors' ] ) )
		{			
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'data' ][ 'createPrefix' ][ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) )
		{
			$response = json_encode( array( 'error' => 0, 'message' => __( 'DIAN prefix were created on Yabi.co', 'yabi-wc' ) ) );
		}
		else
		{
			$response = json_encode( array( 'error' => 1, 'message' => __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ) ) );
		}
	}	
	
	return $response;
}

function yabi_dian_create_prefixes( $prefix, $from, $to )
{
	$graphQL = 'mutation{
  createPrefix(prefixData:{
    prefix: "'. $prefix .'"
    range: {
      from: '. $from .'
      to: '. $to .'
    }
    documentType: CREDIT_NOTE
    environment: PROD		
  }){
		prefixData{
      		prefixId
			prefix
			range {
				from
      			to
			}
			documentType
			environment
			technicalKey
			resolutionNumber
			resolutionDate
			startDate
			endDate
		}
    errors {
      helpText
      id
      language
      message
      subType
      title
      type
    }
    warnings {
      helpText
      id
      language
      message
      subType
      title
      type
    }
    notifications {
      helpText
      id
      language
      message
      subType
      title
      type
    }
  }
}';

	return $graphQL;
}

function yabi_dian_create_resolution()
{	
	$response = 'FAIL';
	$graphQL = yabi_dian_prefixes( $resolutions );
	
	if( !empty( $graphQL ) )
	{
		$response = yabi_send_data( $graphQL );

		update_option( 'yabi_resolution_link', $response, 'no' );
		
		if( !empty( $response ) )
		{
			if( isset( $response[ 'error' ] ) )
			{
				$response = json_encode( array( 'error' => 1, 'message' => $response[ 'error' ][ 0 ][ 'message' ] ) );
			}
			elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'error' ] ) )
			{			
				$response = json_encode( array( 'error' => 1, 'message' => $response[ 'data' ][ 'error' ][ 0 ][ 'message' ] ) );
			}
			elseif( isset( $response[ 'data' ] ) )
			{
				$response = json_encode( array( 'error' => 0, 'message' => __( 'DIAN resolutions were updated on Yabi.co', 'yabi-wc' ) ) );
			}
			else
			{
				$response = json_encode( array( 'error' => 1, 'message' => __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ) ) );
			}
		}	
	}
	
	return $response;
}

function yabi_dian_link_prefixes( $prefixes )
{
	$graphQL = '';
	
	$yabi_settings = get_option( 'yabi_settings' );		
	$businessUnitUuid = $yabi_settings[ 'businessunituuid' ];
	
	$graphQL = 'mutation{
	linkUnitPrefix(prefixData:{
		prefixes: [
			"'. $prefixes .'"
		]
    	organizationalUnitId: "'. $businessUnitUuid .'"
	}){
    organizationalUnit{
      unitName
      organizationalUnitId
      prefixes
    }
    errors {
      helpText
      id
      language
      message
      subType
      title
      type
    }
    warnings {
      helpText
      id
      language
      message
      subType
      title
      type
    }
    notifications {
      helpText
      id
      language
      message
      subType
      title
      type
    }
  }
}';
	
	return $graphQL;
}

function yabi_dian_prefix( $documentType = 'INVOICE' )
{
	$graphQL = 'query {
	prefixes(
		query:{
			and:{
				documentType: '. $documentType .'
			}
		}
		first:100
	){
		edges{
			node{
				documentType
				environment
				prefix
				prefixId
				startDate
				endDate
				resolutionNumber
				organizationalUnitId
			}
		}
	}
}';

	return $graphQL;
}

function yabi_dian_resolution()
{	
	$graphQL = 'mutation{
	updateDianResolutions{
		prefixData{
			prefixId
			prefix
			range {
				from
				to
			}
			documentType
			environment
			resolutionNumber
			resolutionDate 
			startDate
			endDate
		}
	}
}';

	return $graphQL;
}

function yabi_dian_save_prefix( $prefix )
{
	$graphQL = yabi_dian_link_prefixes( $prefix );
	
	$response = yabi_send_data( $graphQL );
	
	update_option( 'yabi_save_prefixes', $response, 'no' );
	
	if( !empty( $response ) )
	{
		if( isset( $response[ 'errors' ] ) )
		{
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'linkUnitPrefix' ] ) && isset( $response[ 'data' ][ 'linkUnitPrefix' ][ 'errors' ] ) && !empty( $response[ 'data' ][ 'linkUnitPrefix' ][ 'errors' ] ) )
		{			
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'data' ][ 'linkUnitPrefix' ][ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'linkUnitPrefix' ] ) )
		{			
			$response = json_encode( array( 'error' => 2, 'message' => 'Saved' ) );
		}
		else
		{
			$response = json_encode( array( 'error' => 1, 'message' => __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ) ) );
		}
	}	
	
	return $response;
}

function yabi_dian_show_prefixes( $cancel = false )
{
	$documentType = 'INVOICE';
	if( $cancel )
	{
		$documentType = 'CREDIT_NOTE';
	}

	$graphQL = yabi_dian_prefix( $documentType );
	
	$response = yabi_send_data( $graphQL );
	
	update_option( 'yabi_prefixes', $response, 'no' );
	
	if( !empty( $response ) )
	{
		if( isset( $response[ 'errors' ] ) )
		{
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'errors' ] ) && !empty( $response[ 'data' ][ 'errors' ] ) )
		{			
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'data' ][ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'prefixes' ][ 'edges' ] ) )
		{
			$newnodes = array();			
			$nodes = $response[ 'data' ][ 'prefixes' ][ 'edges' ];
			$businessUnitUuid = get_option( 'yabi_settings' )[ 'businessunituuid' ];

			foreach( $nodes as $value )
			{
				$orgUnitId = $value[ 'node' ][ 'organizationalUnitId' ];
				// Include prefixes that are associated with the current business unit OR are not associated (null)
				if( $orgUnitId == $businessUnitUuid || $orgUnitId === null )
				{
					array_push( $newnodes, $value );
				}
			}

			$response = json_encode( array( 'error' => 2, 'message' => $newnodes ) );
		}
		else
		{
			$response = json_encode( array( 'error' => 1, 'message' => __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ) ) );
		}
	}	
	
	return $response;
}

function yabi_dian_update_resolution()
{
	$graphQL = yabi_dian_resolution();
	
	$response = yabi_send_data( $graphQL );
	
	update_option( 'yabi_resolution', $response, 'no' );
	
	if( !empty( $response ) )
	{
		if( isset( $response[ 'errors' ] ) )
		{
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'errors' ] ) && !empty( $response[ 'data' ][ 'errors' ] ) )
		{			
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'data' ][ 'errors' ][ 0 ][ 'message' ] ) );
		}
		elseif( isset( $response[ 'data' ] ) && isset( $response[ 'data' ][ 'updateDianResolutions' ][ 'prefixData' ] ) )
		{			
			$response = json_encode( array( 'error' => 0, 'message' => __( 'The new DIAN resolutions are synchronized with Yabi.co', 'yabi-wc' ) ) );
		}
		else
		{
			$response = json_encode( array( 'error' => 1, 'message' => __( 'Unexpected error, try again later or contact support.', 'yabi-wc' ) ) );
		}
	}	
	
	return $response;		
}

function yabi_last_credit()
{
	$yabi_settings = get_option( 'yabi_settings' ); 

	$graphQL = 'query{
	creditNotes(
    query:{
			and:[
				{id:"'. $yabi_settings[ 'credit_prefix' ] .'"}
			]
		}
		first: 1		
	){
		... on CreditNoteConnection {
			edges {
				node {
					id
					documentUid
					uid					
          documentType
				}
			}
		}		
	}
}';

	$response = yabi_send_data( $graphQL );
	
	return $response;
}

function yabi_last_invoice()
{
	$yabi_settings = get_option( 'yabi_settings' ); 

	$graphQL = 'query{
	invoices(
    query:{
			and:[
				{id:"'. $yabi_settings[ 'invoice_name' ] .'"}
			]
		}
		first: 1		
	){
		... on InvoiceConnection {
			edges {
				node {
					id
					documentUid
					uid					
          documentType
				}
			}
		}		
	}
}';

	$response = yabi_send_data( $graphQL );
	
	return $response;
}

function yabi_get_graphql_root_field( $graphQL )
{
	if ( ! is_string( $graphQL )
		|| ! preg_match( '/\b(?:query|mutation|subscription)\b/i', $graphQL, $operation_match, PREG_OFFSET_CAPTURE )
	) {
		return '';
	}

	$selection_start = strpos(
		$graphQL,
		'{',
		$operation_match[0][1] + strlen( $operation_match[0][0] )
	);
	if ( false === $selection_start ) {
		return '';
	}

	$selection = substr( $graphQL, $selection_start + 1 );
	if ( preg_match( '/^\s*(?:[_A-Za-z][_0-9A-Za-z]*\s*:\s*)?([_A-Za-z][_0-9A-Za-z]*)/', $selection, $field_match ) ) {
		return $field_match[1];
	}

	return '';
}

function yabi_get_graphql_errors( $response, $operation )
{
	$errors = array();

	if ( isset( $response['errors'] ) && is_array( $response['errors'] ) ) {
		$errors = array_merge( $errors, $response['errors'] );
	}

	if ( '' !== $operation && isset( $response['data'][ $operation ]['errors'] ) && is_array( $response['data'][ $operation ]['errors'] ) ) {
		$errors = array_merge( $errors, $response['data'][ $operation ]['errors'] );
	}

	if ( isset( $response['data']['errors'] ) && is_array( $response['data']['errors'] ) ) {
		$errors = array_merge( $errors, $response['data']['errors'] );
	}

	return $errors;
}

function yabi_safe_api_log_identifier( $value )
{
	if ( ! is_string( $value ) && ! is_numeric( $value ) ) {
		return null;
	}

	$value = trim( (string) $value );
	if ( '' === $value
		|| ! preg_match( '/^[A-Za-z][A-Za-z0-9_-]{0,59}$/D', $value )
		|| preg_match( '/\d{7,}/', $value )
	) {
		return null;
	}

	return $value;
}

function yabi_get_email_notification_status( $response, $operation )
{
	if ( 0 !== strcasecmp( 'resendDocumentEmail', $operation )
		|| ! isset( $response['data'][ $operation ]['email'] )
		|| ! is_array( $response['data'][ $operation ]['email'] )
	) {
		return array();
	}

	$emails = $response['data'][ $operation ]['email'];
	if ( isset( $emails['notificationStatus'] ) ) {
		$emails = array( $emails );
	}

	foreach ( $emails as $email_result ) {
		if ( isset( $email_result['notificationStatus'] ) && is_array( $email_result['notificationStatus'] ) ) {
			return $email_result['notificationStatus'];
		}
	}

	return array();
}

function yabi_send_data( $graphQL, $log_context = array(), &$http_status = null )
{
	$yabi_settings = get_option( 'yabi_settings' ); 
	$http_status = null;
	$operation = yabi_get_graphql_root_field( $graphQL );
	$event = isset( $log_context['event'] ) && is_string( $log_context['event'] )
		? $log_context['event']
		: 'api.request';
	$started_at = microtime( true );

	$record_request = function ( $outcome, $level, $http_status, $error_code, $error_type, $summary ) use ( $log_context, $event, $operation, $started_at ) {
		$context = array(
			'outcome' => $outcome,
			'level' => $level,
			'operation' => $operation,
			'elapsed_ms' => max( 0, (int) round( ( microtime( true ) - $started_at ) * 1000 ) ),
			'api_error_code' => $error_code,
			'api_error_type' => $error_type,
			'summary' => $summary,
		);

		if ( is_numeric( $http_status ) && 100 <= (int) $http_status && 599 >= (int) $http_status ) {
			$context['http_status'] = (int) $http_status;
		}
		foreach ( array( 'order_id', 'invoice_number', 'recipient' ) as $key ) {
			if ( isset( $log_context[ $key ] ) ) {
				$context[ $key ] = $log_context[ $key ];
			}
		}

		yabi_log_event( $event, $context );
	};
	
	$post_data = json_encode( array( 'query' => $graphQL ) );
	
	$headers = array(
		'Content-Type' 	=> 'application/json',
		'Authorization' => 'Bearer ' . $yabi_settings[ 'token' ],
	);
	
	$args = array(
		'body'        => $post_data,
		'timeout'     => '60',
		'redirection' => '5',
		'httpversion' => '1.0',
		'blocking'    => true,
		'headers'     => $headers,
		'cookies'     => array(),
	);
	
	$response = wp_remote_post( $yabi_settings[ 'url_client' ], $args );

	if ( is_wp_error( $response ) ) {
		$error_code = yabi_safe_api_log_identifier( $response->get_error_code() );
		$record_request(
			'transport_error',
			'error',
			null,
			$error_code,
			'transport',
			'WordPress HTTP request failed.'
		);
		return 0;
	}

	$http_status = wp_remote_retrieve_response_code( $response );
	if ( ! is_array( $response ) || ! array_key_exists( 'body', $response ) ) {
		$record_request( 'no_response_body', 'warning', $http_status, '', 'transport', 'Yabi returned no response body.' );
		return 0;
	}

	if ( '' === $response['body'] || null === $response['body'] ) {
		$record_request( 'empty_response', 'warning', $http_status, '', 'transport', 'Yabi returned an empty response.' );
		return 0;
	}

	$decoded_response = json_decode( $response['body'], true );
	if ( JSON_ERROR_NONE !== json_last_error() ) {
		$record_request( 'invalid_response', 'warning', $http_status, '', 'response', 'Yabi returned an invalid response.' );
		return $decoded_response;
	}

	$errors = is_array( $decoded_response )
		? yabi_get_graphql_errors( $decoded_response, $operation )
		: array();
	$error_code = '';
	$error_type = '';
	$summary = 'Yabi API request completed.';
	$outcome = 'success';
	$level = 'info';

	if ( ! empty( $errors ) && is_array( $errors[0] ) ) {
		$error_code = yabi_safe_api_log_identifier( $errors[0]['id'] ?? $errors[0]['code'] ?? null );
		$error_type = yabi_safe_api_log_identifier( $errors[0]['type'] ?? $errors[0]['subType'] ?? null );
		$summary = 'Yabi reported a GraphQL error.';
		$outcome = 'failed';
		$level = 'error';
	} elseif ( is_numeric( $http_status ) && ( 200 > (int) $http_status || 299 < (int) $http_status ) ) {
		$error_code = 'http_status';
		$error_type = 'http';
		$summary = 'Yabi returned HTTP ' . (int) $http_status . '.';
		$outcome = 'failed';
		$level = 'error';
	}

	$notification_status = is_array( $decoded_response )
		? yabi_get_email_notification_status( $decoded_response, $operation )
		: array();
	if ( ! empty( $notification_status['code'] ) ) {
		$notification_code = (string) $notification_status['code'];
		$safe_notification_code = yabi_safe_api_log_identifier( $notification_code );
		$summary = null !== $safe_notification_code
			? 'Email notification status: ' . $safe_notification_code
			: 'Email notification response received.';
		if ( preg_match( '/(?:fail|error|reject|undeliver|not[_ -]?sent)/i', $notification_code ) ) {
			$error_code = $safe_notification_code;
			$error_type = 'notification_status';
			$outcome = 'failed';
			$level = 'warning';
		}
	}

	$record_request( $outcome, $level, $http_status, $error_code, $error_type, $summary );
	return $decoded_response;
}

function yabi_send_email( $post_id, $email, $name, $to_registered_recipient = false, &$http_status = null )
{
	$http_status = null;
	if ( ! is_email( $email ) ) {
		return json_encode( array( 'error' => 1, 'message' => __( 'Please provide a valid email address.', 'yabi-wc' ) ) );
	}

	$order = wc_get_order( $post_id );
	if ( ! $order ) {
		return json_encode( array( 'error' => 1, 'message' => __( 'Order not found', 'yabi-wc' ) ) );
	}

	$graphQL = yabi_send_email_graph( $order, $email, $name, $to_registered_recipient );
	
	$response = yabi_send_data( $graphQL, array(
		'event' => 'invoice.email.resend',
		'order_id' => $post_id,
		'recipient' => $email,
	), $http_status );
	
	if( !empty( $response ) )
	{
		if( isset( $response[ 'errors' ] ) )
		{
			$response = json_encode( array( 'error' => 1, 'message' => $response[ 'errors' ][ 0 ][ 'message' ] ) );
		}
		else
		{
			$response = json_encode( array( 'error' => 0, 'message' => __( 'Invoice resent!', 'yabi-wc' ) ) );
		}
	}
	
	return $response;
}

function yabi_send_email_graph( WC_Order $order, $email, $name, $to_registered_recipient = false )
{
	$yabi_settings = get_option( 'yabi_settings' );	
	$businessUnitUuid = $yabi_settings[ 'businessunituuid' ];	
	
	$yabi_invoice = yabi_get_order_meta( $order, 'yabi_invoice' );
	
	$toothers = '';
	
	if( !empty( $email ) && !empty( $name ) )
	{
		$toothers = 'toOtherRecipients: [
			{
				email:"'. $email .'"
				name:"'. $name .'"
			}
		]';
	}
	
	$graphQL = 'mutation {
	resendDocumentEmail(
		email: {
			documentType: INVOICE
			documentUid: "'. $yabi_invoice[ 'serial' ] .'"
			organizationalUnitId: "'. $businessUnitUuid .'"
			toRegisteredRecipient: '. ( true === $to_registered_recipient ? 'true' : 'false' ) .'
			'. $toothers .'
		}
	) {
		email {
      to {
      	name
        email
      }
      bcc{
        name
        email
      }
			notificationStatus {
			 	code
			 	description
			}
			transactions {
				application
				applicationResponse
				documentId
				insertedAt
				requestedAt
				respondedAt
				transactionChannel
				transactionFrom
				transactionId
				transactionStage
				transactionStatus {
					message
					title
					warningsAndErrors
				}
				transactionTo
				transactionType
				updatedAt
			}
			documentType
      documentUid
		}
		errors {
			helpText
			id
			language
			message
			subType
			title
			type
		}
		warnings {
			helpText
			id
			language
			message
			subType
			title
			type
		}
		notifications {
			helpText
			id
			language
			message
			subType
			title
			type
		}
	}
}';

	return $graphQL;
}
