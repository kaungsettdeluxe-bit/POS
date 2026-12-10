var manageSupplierTable;

$(document).ready(function() {
	// top bar active
	$('#navSupplier').addClass('active');
	
	// manage supplier table
	manageSupplierTable = $("#manageSupplierTable").DataTable({
		'ajax': 'php_action/fetchSupplier.php',
		'order': []		
	});

	// submit supplier form function
	$("#submitSupplierForm").unbind('submit').bind('submit', function() {
		// remove the error text
		$(".text-danger").remove();
		// remove the form error
		$('.form-group').removeClass('has-error').removeClass('has-success');			

		var supplierName = $("#supplierName").val();
		var supplierStatus = $("#supplierStatus").val();

		if(supplierName == "") {
			$("#supplierName").after('<p class="text-danger">Supplier Name field is required</p>');
			$('#supplierName').closest('.form-group').addClass('has-error');
		} else {
			// remov error text field
			$("#supplierName").find('.text-danger').remove();
			// success out for form 
			$("#supplierName").closest('.form-group').addClass('has-success');	  	
		}

		if(supplierStatus == "") {
			$("#supplierStatus").after('<p class="text-danger">Supplier Name field is required</p>');

			$('#supplierStatus').closest('.form-group').addClass('has-error');
		} else {
			// remov error text field
			$("#supplierStatus").find('.text-danger').remove();
			// success out for form 
			$("#supplierStatus").closest('.form-group').addClass('has-success');	  	
		}

		if(supplierName && supplierStatus) {
			var form = $(this);
			// button loading
			$("#createSupplierBtn").button('loading');

			$.ajax({
				url : form.attr('action'),
				type: form.attr('method'),
				data: form.serialize(),
				dataType: 'json',
				success:function(response) {
					// button loading
					$("#createSupplierBtn").button('reset');

					if(response.success == true) {
						// reload the manage member table 
						manageSupplierTable.ajax.reload(null, false);						

	  			// reset the form text
						$("#submitSupplierForm")[0].reset();
						// remove the error text
						$(".text-danger").remove();
						// remove the form error
						$('.form-group').removeClass('has-error').removeClass('has-success');
	  			
	  			$('#add-supplier-messages').html('<div class="alert alert-success">'+
	            '<button type="button" class="close" data-dismiss="alert">&times;</button>'+
	            '<strong><i class="glyphicon glyphicon-ok-sign"></i></strong> '+ response.messages +
	          '</div>');

	  			$(".alert-success").delay(500).show(10, function() {
							$(this).delay(3000).hide(10, function() {
								$(this).remove();
							});
						}); // /.alert
					}  // if

				} // /success
			}); // /ajax	
		} // if

		return false;
	}); // /submit supplier form function

});

function editSuppliers(supplierId = null) {
	if(supplierId) {
		// remove hidden supplier id text
		$('#supplierId').remove();

		// remove the error 
		$('.text-danger').remove();
		// remove the form-error
		$('.form-group').removeClass('has-error').removeClass('has-success');

		// modal loading
		$('.modal-loading').removeClass('div-hide');
		// modal result
		$('.edit-supplier-result').addClass('div-hide');
		// modal footer
		$('.editSupplierFooter').addClass('div-hide');

		$.ajax({
			url: 'php_action/fetchSelectedSupplier.php',
			type: 'post',
			data: {supplierId : supplierId},
			dataType: 'json',
			success:function(response) {
				// modal loading
				$('.modal-loading').addClass('div-hide');
				// modal result
				$('.edit-supplier-result').removeClass('div-hide');
				// modal footer
				$('.editSupplierFooter').removeClass('div-hide');

				// setting the supplier name value 
				$('#editSupplierName').val(response.supplier_name);
				// setting the supplier status value
				$('#editSupplierStatus').val(response.supplier_active);
				// supplier id 
				$(".editSupplierFooter").after('<input type="hidden" name="supplierId" id="supplierId" value="'+response.supplier_id+'" />');

				// update supplier form 
				$('#editSupplierForm').unbind('submit').bind('submit', function() {

					// remove the error text
					$(".text-danger").remove();
					// remove the form error
					$('.form-group').removeClass('has-error').removeClass('has-success');			

					var supplierName = $('#editSupplierName').val();
					var supplierStatus = $('#editSupplierStatus').val();

					if(supplierName == "") {
						$("#editSupplierName").after('<p class="text-danger">Supplier Name field is required</p>');
						$('#editSupplierName').closest('.form-group').addClass('has-error');
					} else {
						// remov error text field
						$("#editSupplierName").find('.text-danger').remove();
						// success out for form 
						$("#editSupplierName").closest('.form-group').addClass('has-success');	  	
					}

					if(supplierStatus == "") {
						$("#editSupplierStatus").after('<p class="text-danger">Supplier Name field is required</p>');

						$('#editSupplierStatus').closest('.form-group').addClass('has-error');
					} else {
						// remove error text field
						$("#editSupplierStatus").find('.text-danger').remove();
						// success out for form 
						$("#editSupplierStatus").closest('.form-group').addClass('has-success');	  	
					}

					if(supplierName && supplierStatus) {
						var form = $(this);

						// submit btn
						$('#editSupplierBtn').button('loading');

						$.ajax({
							url: form.attr('action'),
							type: form.attr('method'),
							data: form.serialize(),
							dataType: 'json',
							success:function(response) {

								if(response.success == true) {
									console.log(response);
									// submit btn
									$('#editSupplierBtn').button('reset');

									// reload the manage member table 
									manageSupplierTable.ajax.reload(null, false);								  	  												
									// remove the error text
									$(".text-danger").remove();
									// remove the form error
									$('.form-group').removeClass('has-error').removeClass('has-success');
				  			
				  			$('#edit-supplier-messages').html('<div class="alert alert-success">'+
					            '<button type="button" class="close" data-dismiss="alert">&times;</button>'+
					            '<strong><i class="glyphicon glyphicon-ok-sign"></i></strong> '+ response.messages +
					          '</div>');

				  			$(".alert-success").delay(500).show(10, function() {
										$(this).delay(3000).hide(10, function() {
											$(this).remove();
										});
									}); // /.alert
								} // /if
									
							}// /success
						});	 // /ajax												
					} // /if

					return false;
				}); // /update supplier form

			} // /success
		}); // ajax function

	} else {
		alert('error!! Refresh the page again');
	}
} // /edit suppliers function

function removeSuppliers(supplierId = null) {
	if(supplierId) {
		$('#removeSupplierId').remove();
		$.ajax({
			url: 'php_action/fetchSelectedSupplier.php',
			type: 'post',
			data: {supplierId : supplierId},
			dataType: 'json',
			success:function(response) {
				$('.removeSupplierFooter').after('<input type="hidden" name="removeSupplierId" id="removeSupplierId" value="'+response.supplier_id+'" /> ');

				// click on remove button to remove the supplier
				$("#removeSupplierBtn").unbind('click').bind('click', function() {
					// button loading
					$("#removeSupplierBtn").button('loading');

					$.ajax({
						url: 'php_action/removeSupplier.php',
						type: 'post',
						data: {supplierId : supplierId},
						dataType: 'json',
						success:function(response) {
							console.log(response);
							// button loading
							$("#removeSupplierBtn").button('reset');
							if(response.success == true) {

								// hide the remove modal 
								$('#removeSupplierModal').modal('hide');

								// reload the supplier table 
								manageSupplierTable.ajax.reload(null, false);
								
								$('.remove-messages').html('<div class="alert alert-success">'+
					            '<button type="button" class="close" data-dismiss="alert">&times;</button>'+
					            '<strong><i class="glyphicon glyphicon-ok-sign"></i></strong> '+ response.messages +
					          '</div>');

				  			$(".alert-success").delay(500).show(10, function() {
										$(this).delay(3000).hide(10, function() {
											$(this).remove();
										});
									}); // /.alert
							} else {
								$('.remove-messages').html('<div class="alert alert-danger">'+
									'<button type="button" class="close" data-dismiss="alert">&times;</button>'+
									'<strong><i class="glyphicon glyphicon-remove-sign"></i></strong> '+ response.messages +
								'</div>');
							} // /else
						} // /response messages
					}); // /ajax function to remove the supplier

				}); // /click on remove button to remove the supplier

			} // /success
		}); // /ajax

		$('.removeSupplierFooter').after();
	} else {
		alert('error!! Refresh the page again');
	}
} // /remove suppliers function

function viewSupplierHistory(supplierId, supplierName) {
	if(!supplierId) {
		alert('error!! Refresh the page again');
		return;
	}

	$("#supplierHistoryName").text(supplierName);
	$("#supplierHistoryTable tbody").empty();

	$.ajax({
		url: 'php_action/fetchSupplierPurchaseHistory.php',
		type: 'post',
		data: {supplierId: supplierId},
		dataType: 'json',
		success:function(response) {
			$.each(response.data, function(index, row) {
				$("#supplierHistoryTable tbody").append(
					'<tr><td>'+row[0]+'</td><td>'+row[1]+'</td><td>'+row[2]+'</td>'+
					'<td>'+row[3]+'</td><td>'+row[4]+'</td><td>'+row[5]+'</td>'+
					'<td>'+row[6]+'</td><td>'+row[7]+'</td></tr>'
				);
			});
		}
	});
}