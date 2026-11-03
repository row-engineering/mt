/**
 * Machine Translation: language menu
 *
 * window.matrTranslations is printed before this file on single posts:
 *   {
 *     current: 'en', source: 'en', available: ['es', 'pt'],
 *     original: 'https://…/story', urls: { es: 'https://…/story/es' },
 *     labels: { es: { label: 'Español', label_long: 'Leer en español' } },
 *     translate: 'Translate', attribution: { light: '…png', dark: '…png' }
 *   }
 * (available is false for posts not written in the source language)
 *
 * The menu renders into the first .matr-language-menu placeholder: above the content,
 * after a paragraph, or wherever the theme calls matr_language_menu().
 *
 * Behaviour (from the Rest of World article menu):
 * - On a translation, the main button is "Read in {source language}".
 * - On the original, if the reader's browser language is available, the main button is
 *   "Read in {that language}".
 * - Otherwise a single "Translate" button opens the list of languages.
 */
(function () {
	'use strict';

	var SVG_NS = 'http://www.w3.org/2000/svg';

	// The language's own name, from the browser, for languages without a label
	function nativeName(code) {
		try {
			var name = new Intl.DisplayNames([code], { type: 'language' }).of(code);
			return name ? name.charAt(0).toLocaleUpperCase(code) + name.slice(1) : code;
		} catch (e) {
			return code;
		}
	}

	function getLabels(data, code) {
		var labels = (data.labels && data.labels[code]) || {};
		var label = labels.label || nativeName(code);
		return { label: label, label_long: labels.label_long || label };
	}

	function chevron() {
		var svg = document.createElementNS(SVG_NS, 'svg');
		svg.setAttribute('viewBox', '0 0 30 14');
		svg.setAttribute('fill', 'none');
		svg.setAttribute('aria-hidden', 'true');
		var path = document.createElementNS(SVG_NS, 'path');
		path.setAttribute('d', 'M29 1L15.2154 13L1 1');
		svg.appendChild(path);
		return svg;
	}

	// Parse "rgb(a)(r, g, b[, a])" into [r, g, b, a]
	function rgba(color) {
		var m = (color || '').match(/rgba?\(([^)]+)\)/);
		if (!m) {
			return null;
		}
		var parts = m[1].split(/[\s,\/]+/).filter(Boolean).map(parseFloat);
		return [parts[0], parts[1], parts[2], parts.length > 3 ? parts[3] : 1];
	}

	// The colour actually painted behind a node: the first ancestor with an opaque background
	function backgroundBehind(node) {
		while (node && node.nodeType === 1) {
			var c = rgba(getComputedStyle(node).backgroundColor);
			if (c && c[3] > 0.5) {
				return 'rgb(' + c[0] + ', ' + c[1] + ', ' + c[2] + ')';
			}
			node = node.parentElement;
		}
		return 'rgb(255, 255, 255)';
	}

	function isDark(color) {
		var c = rgba(color);
		return !!c && (0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]) < 128;
	}

	function el(tag, className, text) {
		var node = document.createElement(tag);
		if (className) {
			node.className = className;
		}
		if (text) {
			node.textContent = text;
		}
		return node;
	}

	function render(slot, data) {
		var source = data.source;
		var current = data.current;
		var available = data.available;
		var isTranslation = current !== source;

		// Main button: back to the source language, or to the reader's own language
		var primary = null;
		if (isTranslation) {
			primary = { code: source, url: data.original };
		} else {
			var browser = navigator.language || '';
			var candidates = [browser, browser.split('-')[0]];
			for (var i = 0; i < candidates.length; i++) {
				if (candidates[i] && candidates[i] !== source && available.indexOf(candidates[i]) !== -1) {
					primary = { code: candidates[i], url: data.urls[candidates[i]] };
					break;
				}
			}
		}

		var wrapper = el('div', 'post-subheader__meta-translation meta');
		wrapper.id = 'translate';

		var toggle = el('button', 'translate-dropdown');
		toggle.type = 'button';
		toggle.setAttribute('aria-expanded', 'false');
		toggle.setAttribute('aria-haspopup', 'true');

		if (primary) {
			var labels = getLabels(data, primary.code);
			var button = el('a', 'translate-button meta', labels.label_long);
			button.href = primary.url;
			button.lang = primary.code;
			button.dir = 'auto';
			wrapper.appendChild(button);
			toggle.setAttribute('aria-label', data.translate);
		} else {
			toggle.appendChild(document.createTextNode(data.translate));
		}
		toggle.appendChild(chevron());
		wrapper.appendChild(toggle);

		// Language options
		var dropdown = el('div', 'translations-options-wrapper');
		var list = el('div');
		available.forEach(function (code) {
			var option = el('a', 'translation-dropdown-option', getLabels(data, code).label);
			option.lang = code;
			option.dir = 'auto';
			option.setAttribute('data-val', code);
			if (code === current) {
				option.className += ' is-disabled';
				option.setAttribute('aria-current', 'page');
				option.setAttribute('aria-disabled', 'true');
				option.tabIndex = -1;
			} else {
				option.href = data.urls[code];
			}
			list.appendChild(option);
		});
		dropdown.appendChild(list);

		// Google attribution (required next to translation controls)
		var img = null;
		if (data.attribution) {
			var attribution = el('div', 'google-translate');
			img = document.createElement('img');
			img.alt = 'Powered by Google Translate';
			img.loading = 'lazy';
			attribution.appendChild(img);
			dropdown.appendChild(attribution);
		}

		wrapper.appendChild(dropdown);
		slot.appendChild(wrapper);

		/*
			Without a theme background colour (--body), use the one actually behind the menu,
			so the dropdown matches the page in light and dark themes alike.
		*/
		if (getComputedStyle(slot).getPropertyValue('--matr-bg').trim().toLowerCase() === 'canvas') {
			slot.style.setProperty('--matr-bg', backgroundBehind(slot.parentElement));
		}
		if (img) {
			img.src = isDark(getComputedStyle(dropdown).backgroundColor) ? data.attribution.dark : data.attribution.light;
		}

		// Match the dropdown to the button width when there is a "Read in …" button
		if (primary) {
			dropdown.style.width = wrapper.offsetWidth + 'px';
		}

		function setExpanded(expanded) {
			toggle.classList.toggle('expanded', expanded);
			dropdown.classList.toggle('expanded', expanded);
			toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
		}

		toggle.addEventListener('click', function () {
			setExpanded(!toggle.classList.contains('expanded'));
		});

		// Close on an outside click, or Escape
		window.addEventListener('click', function (e) {
			if (toggle.classList.contains('expanded') && !wrapper.contains(e.target)) {
				setExpanded(false);
			}
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && toggle.classList.contains('expanded')) {
				setExpanded(false);
				toggle.focus();
			}
		});
	}

	function init() {
		var data = window.matrTranslations;
		var slot = document.querySelector('.matr-language-menu');
		if (!slot || !data || !Array.isArray(data.available) || !data.urls) {
			return;
		}
		if (data.available.length === 0 && data.current === data.source) {
			return;
		}
		render(slot, data);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
