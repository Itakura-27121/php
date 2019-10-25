
window.addEventListener("message", receiveSize, false);
function receiveSize(e, id) {
	document.getElementById("header1").style.height = e.data + "px";
	$('#contents2,#contents1').height((window.innerHeight - document.getElementById("header").clientHeight));
	$('#detailHeaderContainer').css("top", $('#header').height() + $('#buttonContainer').height());
}
