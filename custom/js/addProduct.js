$(function() {
	var scanner = null;
	var cameraAvailable = false;
	var $barcode = $('#barcode');
	var $feedback = $('#barcodeScanFeedbackProduct');

	if (typeof Html5Qrcode !== 'undefined' && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
		Html5Qrcode.getCameras().then(function(cameras) {
			cameraAvailable = !!(cameras && cameras.length);
			$('#cameraScanProductBtn').prop('disabled', !cameraAvailable);
		}).catch(function() {
			$('#cameraScanProductBtn').prop('disabled', true);
		});
	} else {
		$('#cameraScanProductBtn').prop('disabled', true);
	}

	function stopScanner() {
		if (!scanner) {
			$('#cameraViewfinderProduct').slideUp();
			return;
		}
		scanner.stop().then(function() {
			return scanner.clear();
		}).catch(function() {}).then(function() {
			scanner = null;
			$('#cameraViewfinderProduct').slideUp();
		});
	}

	$('#cameraScanProductBtn').on('click', function() {
		if (!cameraAvailable) {
			$feedback.text('Camera access requires HTTPS or localhost. You can enter the barcode manually.').show();
			return;
		}
		$feedback.hide();
		$('#cameraViewfinderProduct').slideDown();
		scanner = new Html5Qrcode('cameraPreviewProduct');
		scanner.start(
			{ facingMode: 'environment' },
			{ fps: 10, qrbox: { width: 280, height: 140 } },
			function(decodedText) {
				$barcode.val(decodedText).trigger('input').focus();
				stopScanner();
			},
			function() {}
		).catch(function(error) {
			$feedback.text('Unable to start camera: ' + error).show();
			stopScanner();
		});
	});

	$('#stopCameraProductBtn').on('click', stopScanner);
	$(window).on('beforeunload', function() {
		if (scanner) {
			scanner.stop().catch(function() {});
		}
	});

	$('#submitProductForm').on('submit', function(event) {
		event.preventDefault();
		var form = this;
		var image = $('#productImage')[0].files[0];
		$('.text-danger.validation-error').remove();
		$('.form-group').removeClass('has-error');
		var valid = true;

		if (!image) {
			$('#productImage').closest('.form-group').addClass('has-error');
			$('<p class="text-danger validation-error">Product image is required.</p>').insertAfter($('#productImage').closest('.kv-avatar'));
			valid = false;
		}
		$('#submitProductForm').find('[required]').each(function() {
			if (!$(this).val()) {
				$(this).closest('.form-group').addClass('has-error');
				$('<p class="text-danger validation-error">This field is required.</p>').insertAfter($(this));
				valid = false;
			}
		});
		if (!valid) return;

		$('#createProductBtn').button('loading');
		$.ajax({
			url: $(form).attr('action'),
			type: $(form).attr('method'),
			data: new FormData(form),
			dataType: 'json',
			cache: false,
			contentType: false,
			processData: false
		}).done(function(response) {
			if (response && response.success === true) {
				$('#add-product-messages').html('<div class="alert alert-success" role="alert"></div>');
				$('#add-product-messages .alert').text(response.messages || 'Product added successfully.');
				form.reset();
				$('html, body').animate({ scrollTop: 0 }, 200);
			} else {
				$('#add-product-messages').html('<div class="alert alert-danger" role="alert"></div>');
				$('#add-product-messages .alert').text((response && response.messages) || 'Unable to save product. Please check the details and try again.');
			}
		}).fail(function() {
			$('#add-product-messages').html('<div class="alert alert-danger" role="alert">The product could not be saved. Please try again.</div>');
		}).always(function() {
			$('#createProductBtn').button('reset');
		});
	});
});
