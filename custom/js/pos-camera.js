$(function() {
	var scanner = null;
	var scanInProgress = false;
	var $button = $('#cameraScanBtn');
	var $feedback = $('#barcodeScanFeedback');
	var $viewfinder = $('#cameraViewfinder');

	// Replace the inherited order-page handlers: camera enumeration can fail
	// before the browser has asked the user for permission, so request access
	// directly from the button gesture instead.
	$button.off('click').prop('disabled', false).attr('title', 'Scan barcode with camera');
	$('#stopCameraBtn').off('click').on('click', stopScanner);

	function showError(message) {
		$feedback.text(message).show();
	}

	function stopScanner() {
		if (!scanner) {
			scanInProgress = false;
			$viewfinder.slideUp();
			return;
		}

		var activeScanner = scanner;
		scanner = null;
		scanInProgress = false;
		activeScanner.stop().catch(function() {}).then(function() {
			try { activeScanner.clear(); } catch (error) {}
			$viewfinder.slideUp();
		});
	}

	$button.on('click', function() {
		if (scanInProgress) return;
		if (typeof Html5Qrcode === 'undefined') {
			showError('The camera scanner could not load. Check your internet connection and reload this page.');
			return;
		}
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.isSecureContext) {
			showError('Camera access requires HTTPS or localhost. You can still scan with a hardware scanner or type the barcode.');
			return;
		}

		$feedback.hide();
		$viewfinder.slideDown();
		scanInProgress = true;

		var formats = [];
		if (typeof Html5QrcodeSupportedFormats !== 'undefined') {
			formats = [
				Html5QrcodeSupportedFormats.EAN_13,
				Html5QrcodeSupportedFormats.EAN_8,
				Html5QrcodeSupportedFormats.UPC_A,
				Html5QrcodeSupportedFormats.UPC_E,
				Html5QrcodeSupportedFormats.CODE_128,
				Html5QrcodeSupportedFormats.CODE_39,
				Html5QrcodeSupportedFormats.ITF,
				Html5QrcodeSupportedFormats.CODABAR
			];
		}

		scanner = new Html5Qrcode('cameraPreview', formats.length ? { formatsToSupport: formats } : {});
		scanner.start(
			{ facingMode: 'environment' },
			{ fps: 12, qrbox: { width: 280, height: 140 } },
			function(decodedText) {
				if (!scanInProgress) return;
				scanInProgress = false;
				$('#barcodeScan').val(decodedText).trigger($.Event('keypress', { which: 13, keyCode: 13 }));
				stopScanner();
			},
			function() {}
		).catch(function(error) {
			scanner = null;
			scanInProgress = false;
			$viewfinder.slideUp();
			showError('Unable to start the camera. Allow camera permission, close other camera apps, and try again. ' + (error && error.message ? error.message : ''));
		});
	});

	$(window).on('beforeunload', function() {
		if (scanner) scanner.stop().catch(function() {});
	});
});
