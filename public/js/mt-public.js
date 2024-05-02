(function( $ ) {
	'use strict';
	/**
	 * All of the code for your public-facing JavaScript source
	 * should reside in this file.
	 *
	 * Note: It has been assumed you will write jQuery code here, so the
	 * $ function reference has been prepared for usage within the scope
	 * of this function.
	 *
	 * This enables you to define handlers, for when the DOM is ready:
	 *
	 * $(function() {
	 *
	 * });
	 *
	 * When the window is loaded:
	 *
	 * $( window ).load(function() {
	 *
	 * });
	 *
	 * ...and/or other possibilities.
	 *
	 * Ideally, it is not considered best practise to attach more than a
	 * single DOM-ready or window-load handler for a particular page.
	 * Although scripts in the WordPress core, Plugins and Themes may be
	 * practising this, we should strive to set a better example in our own work.
	 */

	class MTranslation {
		constructor() {
			this.setGlobalMTVar()
			this.setText()
			this.insertTranslation()
			this.addButtonListener()
		}

		setGlobalMTVar() {
			window._mt = {}
			const el = document.querySelector('script#mt_') || false
			if (el && el.innerText.length > 0) {
				try {
					window._mt = Object.assign(window._mt, JSON.parse(el.innerText))
				} catch (e) {
					console.log('Unable to set window._mt: ', e)
				}
			}
		}
	
		setText() {
			this.languageText = {
				'en': {
					'id': 'en',
					'name': 'English',
					'text': {
						'label': 'English',
						'label_long': 'Read in English',
						'feedback_lead': 'How is this machine translation so far?',
						'feedback_negative': 'We are sorry to hear that. Your feedback helps us improve and identify issues. Tell us more. Contact us: <a href="mailto:email@example.com">feedback@restofworld.org</a>',
						'feedback_positive': 'Thank you!'
					}
				},
				'es': {
					'id': 'es',
					'name': 'Spanish',
					'text': {
						'label': 'Español',
						'label_long': 'Leer en español',
						'feedback_lead': '¿Cómo es esta traducción automática hasta ahora?',
						'feedback_negative': 'Lamento escuchar eso. Tus comentarios nos ayudarán a identificar problemas y mejorar estas traducciones. Cuéntanos más vía correo <a href="mailto:email@example.com">feedback@restofworld.org</a>',
						'feedback_positive': '¡Gracias!'
					}
				},
				'pt': {
					'id': 'pt',
					'name': 'Portuguese',
					'text': {
						'label': 'Português',
						'label_long': 'Leia em português',
						'feedback_lead': 'Como está essa tradução automática até agora?',
						'feedback_negative': 'Lamento escutar isso. Seu feedback nos ajuda a melhorar e a identificar problemas. Conte-nos mais. Envie um e-mail para <a href="mailto:email@example.com">feedback@restofworld.org</a>',
						'feedback_positive': 'Obrigado'
					}
				},
				'zh': {
					'id': 'zh',
					'name': 'Chinese (Simplified)',
					'text': {
						'label': '中文 (简体字)',
						'label_long': '翻译成中文 (简体字)',
						'feedback_lead': '到目前为止, 机器翻译如何?',
						'feedback_negative': '我们很抱歉. 你的反馈可以帮助我们改进并识别问题. 欢迎通过我们的电子邮箱与我们联系: <a href="mailto:email@example.com">feedback@restofworld.org</a>',
						'feedback_positive': '谢谢!'
					}
				},
				'de': {
					'id': 'de',
					'name': 'German',
					'text': {
						'label': 'Deutsch',
						'label_long': 'Ins Deutsche übersetzen',
						'feedback_lead': 'Wie ist diese maschinelle Übersetzung bisher?',
						'feedback_negative': 'Es tut uns leid, das zu hören. Ihr Feedback hilft uns, Probleme zu verbessern und zu identifizieren. Erzählen Sie uns mehr. Schicken Sie uns eine E-Mail an <a href="mailto:email@example.com">feedback@restofworld.org</a>',
						'feedback_positive': 'Danke schön!'
					}
				},
				'fr': {
					'id': 'fr',
					'name': 'French',
					'text': {
						'label': 'Français',
						'label_long': 'Traduire en français',
						'feedback_lead': 'Comment se passe cette traduction automatique jusqu’à présent?',
						'feedback_negative': 'Nous sommes navrés d\'apprendre cela. Vos commentaires nous aident à améliorer et à identifier les problèmes. Dis nous en plus. Envoyez-nous un e-mail à <a href="mailto:email@example.com">feedback@restofworld.org</a>',
						'feedback_positive': 'Merci!'
					}
				}
			}
		}
	
		insertTranslation() {
			let insertionPoint = document.querySelector('.post-subheader__meta-date')
			if (window._mt.available.length === 0 || !insertionPoint) {
				return
			}
			insertionPoint.insertAdjacentHTML('afterend', '<div class="post-subheader__meta-translation" id="translate"></div>')
			const currentLanguage = window._mt.current
			const primaryLanguage = window._mt.primaryLanguage
			const language_code = navigator.language.split('-')[0] //user's perferred language
	
			const originalLink = window._mt.originalSource
			// get urls of translations and add options
			let languageButtons = window._mt.available.map(language => {
				return `<a class="${currentLanguage === language ? 'translation-dropdown-option isDisabled' : 'translation-dropdown-option'}" id="${this.languageText[language]['id']}" href="${originalLink + this.languageText[language]['id']}">${this.languageText[language]['text']['label']}</a>`
			})
	
			let html;
			if (currentLanguage !== primaryLanguage || (language_code && language_code !== primaryLanguage && window._mt['available'].includes(language_code))) { // translated page or user's default language isn't primary language, add button with dropdown
				const buttonText = currentLanguage !== primaryLanguage ? this.languageText[primaryLanguage]['text']['label_long'] : this.languageText[language_code]['text']['label_long']

				html = ['<div class="post-subheader__meta-translation" id="translate">',
									`<a href='${currentLanguage !== primaryLanguage ? originalLink + '/#translate' : originalLink + language_code + '/#translate'}' class="translate-button" aria-label="Translate">`,
										buttonText,
									'</a>',
									'<button type="button" class="translate-dropdown" aria-label="Translate">'
							 ]
			} else { // only add dropdown 
				html = [`<div class="post-subheader__meta-translation" id="translate" >`, `<button type="button" class="translate-dropdown" aria-label="Translate">`, 'Translate']
			}	
	
			let closingButtonHTML = [
				'<svg width="28px" height="12px" fill="none" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 14"><path stroke="#262626" d="M29 0.999997L15.2154 13L0.999999 1"></path></svg>',
				'</button>',
				'<div class="translations-options-wrapper"><div>',
				...languageButtons,
				'</div><div class="google-translate">',
				'<img src="/wp-content/plugins/mt/assets/attribution/color-multiline.png" alt="Powered by Google Translate"/>',
				'</div></div></div>']
			html.push(...closingButtonHTML)
			html = html.join('');
			if (insertionPoint) {
				insertionPoint.insertAdjacentHTML('afterend', html);
			} else {
				document.querySelector('.post-subheader__meta').insertAdjacentHTML('beforeend', html);
			}
	
			// adjust size of dropdown for translate button in different languages
			const translateBtn = document.querySelector('.translate-button')
			this.dropdown = document.querySelector('.translations-options-wrapper')
			this.btnWrapper = document.querySelector('.post-subheader__meta-translation')
	
			if (translateBtn && this.btnWrapper) {
				this.dropdown.style.width = this.btnWrapper.offsetWidth + 'px'
			}
		}
	
		addButtonListener() {
			let translateDropdownButton = document.querySelector('.translate-dropdown')
			if (translateDropdownButton) {
				translateDropdownButton.addEventListener('click', () => {
					translateDropdownButton.classList.toggle('expanded')
					this.dropdown.classList.toggle('expanded')
				})
			
				window.addEventListener('click', (e) => {
					if (translateDropdownButton.classList.contains('expanded') && !e.target.closest('.post-subheader__meta-translation button')) {
						translateDropdownButton.classList.remove('expanded')
						this.dropdown.classList.remove('expanded')
					}
				})
			}
		}
	}

	window.addEventListener('DOMContentLoaded', () => {
		new MTranslation()
	})

})( jQuery );
