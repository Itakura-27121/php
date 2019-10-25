$(document).ready(function() {
	$("#faqDetail", window.parent.document).height(document.body.scrollHeight);

	$( window ).resize(function() {
		$("#faqDetail", window.parent.document).height(document.body.scrollHeight);
	});
});
