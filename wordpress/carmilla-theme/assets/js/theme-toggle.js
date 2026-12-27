/* Light/dark toggle — persists to localStorage under cb_theme (shared with the app boot script). */
window.cbToggleTheme = function () {
	try {
		var el = document.documentElement;
		var cur = el.getAttribute('data-theme');
		if (!cur) {
			cur = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
		}
		var next = cur === 'dark' ? 'light' : 'dark';
		el.setAttribute('data-theme', next);
		localStorage.setItem('cb_theme', next);
	} catch (e) {}
};
