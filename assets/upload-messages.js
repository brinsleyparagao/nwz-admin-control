/* NIBWOZ Admin Control — clearer uploader errors (Upload protection module). Strings come from wp_localize_script. */
(function () {
	'use strict';
	function apply() {
		var strings = window.nwzacUploadMessages;
		if (!strings || typeof window.pluploadL10n === 'undefined') {
			return;
		}
		window.pluploadL10n.invalid_filetype = strings.invalidFiletype;
		window.pluploadL10n.file_exceeds_size_limit = strings.fileTooLarge;
		window.pluploadL10n.security_error = strings.securityError;
		window.pluploadL10n.upload_failed = strings.uploadFailed;
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', apply);
	} else {
		apply();
	}
}());
