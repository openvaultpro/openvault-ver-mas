(function () {
	function syncColorMode(target) {
		var radios = document.querySelectorAll('.ovm-color-mode[data-target="' + target + '"]');
		var current = '';
		radios.forEach(function (r) { if (r.checked) current = r.value; });
		var fields = document.querySelectorAll('.ovm-' + target + '-field');
		fields.forEach(function (f) {
			f.classList.toggle('is-active', f.dataset.mode === current);
		});
	}
	function syncUnderline() {
		var on = document.getElementById('openvault_read_more_underline_enabled').checked;
		document.querySelectorAll('.ovm-row-underline').forEach(function (r) {
			r.classList.toggle('is-disabled', !on);
		});
	}
	document.querySelectorAll('.ovm-color-mode').forEach(function (r) {
		r.addEventListener('change', function () { syncColorMode(r.dataset.target); });
	});
	document.getElementById('openvault_read_more_underline_enabled').addEventListener('change', syncUnderline);
	syncColorMode('color');
	syncColorMode('text_color');
	syncColorMode('text_color_hover');
	syncUnderline();
})();
