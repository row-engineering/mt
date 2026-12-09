<?php

/*
	Where translations are saved. Can be overridden in wp-config.php.
	WP_CONTENT_DIR works under WP-CLI/cron and with a relocated wp-content.
*/
if ( !defined( 'MATR_TRANSLATION_PATH' ) ) {
	define( 'MATR_TRANSLATION_PATH', WP_CONTENT_DIR . '/translation' );
}

/*
	Default languages and disclaimer text. Define MATR_LANGUAGES in wp-config.php,
	or use the 'matr_languages' filter, to change or add languages.

	Disclaimer text must not name the source language ("translated from English"):
	the source language is a setting, so refer to "the original language" instead.
	Language menu: "label" is the language's own name, "label_long" the "Read in …" button
	text (both in that language), "translate" the menu button text, used when this is the
	source language.
	Placeholders: _LINK_ORIGINAL_text_LINK_END_ links to the original post,
	_LINK_ABOUT_text_LINK_END_ to the "About translations page" setting (dropped if unset).

	Rewording to remove references to English (pt, ga, de, fr, zh) and the en entry
	ideally need native-speaker review before release.
*/
if ( !defined( 'MATR_LANGUAGES' ) ) {

	define( 'MATR_LANGUAGES', array(
		"es" => array(
			"code" => "es",
			"name" => "Spanish",
			"name_local" => "Español",
			"public" => true,
			"text" => array(
				"translated" => "Traducido",
				"label" => "Español",
				"label_long" => "Leer en español",
				"translate" => "Traducir",
				"disclaimer_before" => array(
					"Este _LINK_ORIGINAL_artículo_LINK_END_ ha sido traducido para su conveniencia usando Google Translate. Ninguna traducción automática es perfecta ni pretende reemplazar a los traductores humanos. _LINK_ABOUT_Más información_LINK_END_ &raquo;"
				),
				"disclaimer_after" => array(
					"Esta traducción la proporcionamos como un recurso adicional para nuestros lectores hispanohablantes. Es posible que, al ser automatizada, no sea perfecta y que surjan imprecisiones o algunos errores a lo largo del texto.",
					"La historia original la puedes leer _LINK_ORIGINAL_aquí_LINK_END_. Si tienes alguna pregunta relacionada con información puntual contenida en esta traducción, consulta la historia _LINK_ORIGINAL_original_LINK_END_.",
				),
			)
		),
		"pt" => array(
			"code" => "pt",
			"name" => "Portuguese",
			"name_local" => "Português",
			"public" => true,
			"text" => array(
				"translated" => "Traduzido",
				"label" => "Português",
				"label_long" => "Leia em português",
				"translate" => "Traduzir",
				"disclaimer_before" => array(
					"Esta _LINK_ORIGINAL_história_LINK_END_ foi traduzida para sua conveniência usando o Google Tradutor. Nenhuma tradução automática é perfeita, nem pretende substituir os tradutores humanos. _LINK_ABOUT_Saiba mais_LINK_END_ &raquo;"
				),
				"disclaimer_after" => array(
					"As traduções são fornecidas como um serviço aos nossos leitores. Entendemos que possa haver problemas com a precisão, a confiabilidade ou a exatidão de qualquer tradução feita a partir do idioma original.",
					"A reportagem original pode ser encontrada _LINK_ORIGINAL_aqui_LINK_END_. Se surgir alguma dúvida relacionada à precisão das informações contidas na reportagem traduzida, consulte a _LINK_ORIGINAL_original_LINK_END_."
				),
			)
		),
		"ga" => array(
			"code" => "ga",
			"name" => "Irish",
			"name_local" => "Gaeilge",
			"public" => false,
			"text" => array(
				"translated" => "Aistrithe",
				"label" => "Gaeilge",
				"label_long" => "Léigh i nGaeilge",
				"translate" => "Aistrigh",
				"disclaimer_before" => array(
					"Is le Google Translate a aistríodh _LINK_ORIGINAL_an t-alt seo_LINK_END_ mar áis dár léitheoirí. Ní bhíonn an t-aistriúchán uathoibrithe gan locht agus níl i gceist go dtiocfadh sé in ionad an aistritheora daonna. _LINK_ABOUT_Tuilleadh eolais_LINK_END_ &raquo;"
				),
				"disclaimer_after" => array(
					"Is mar áis dár léitheoirí a chuirtear na haistriúcháin seo ar fáil. Tuigimid nach i gcónaí a bhíonn aon aistriúchán ón mbunteanga go teanga eile go hiomlán cruinn ceart ná beacht.",
					"Tá teacht ar an scéal bunaidh _LINK_ORIGINAL_anseo_LINK_END_. Má bhíonn aon amhras i dtaobh iontaofacht an eolais sa leagan aistrithe den scéal, ba cheart an _LINK_ORIGINAL_scéal bunaidh_LINK_END_ a cheadú.",
				),
			)
		),
		"de" => array(
			"code" => "de",
			"name" => "German",
			"name_local" => "Deutsch",
			"public" => false,
			"text" => array(
				"translated" => "Übersetzt",
				"label" => "Deutsch",
				"label_long" => "Ins Deutsche übersetzen",
				"translate" => "Übersetzen",
				"disclaimer_before" => array(
					"Diese Geschichte wurde für Sie mit Google Translate übersetzt. Keine automatisierte Übersetzung ist perfekt und auch nicht dazu gedacht, menschliche Übersetzer zu ersetzen. _LINK_ABOUT_Erfahren Sie mehr_LINK_END_ &raquo;"
				),
				"disclaimer_after" => array(
					"Übersetzungen werden unseren Lesern als Dienstleistung zur Verfügung gestellt. Wir verstehen, dass es Probleme mit der Genauigkeit, Zuverlässigkeit oder Korrektheit einer Übersetzung aus der Originalsprache geben kann.",
					"Die Originalgeschichte finden Sie _LINK_ORIGINAL_hier_LINK_END_. Wenn Fragen zur Richtigkeit der in der übersetzten Geschichte enthaltenen Informationen auftreten, lesen Sie bitte die _LINK_ORIGINAL_Originalgeschichte_LINK_END_."
				),
			)
		),
		"fr" => array(
			"code" => "fr",
			"name" => "French",
			"name_local" => "Français",
			"public" => false,
			"text" => array(
				"translated" => "Traduit",
				"label" => "Français",
				"label_long" => "Traduire en français",
				"translate" => "Traduire",
				"disclaimer_before" => array(
					"Cette histoire a été traduite pour votre commodité à l'aide de Google Translate. Aucune traduction automatique n’est parfaite et n’est pas destinée à remplacer les traducteurs humains. _LINK_ABOUT_Apprendre encore plus_LINK_END_ &raquo;"
				),
				"disclaimer_after" => array(
					"Les traductions sont fournies à titre de service à nos lecteurs. Nous comprenons qu'il peut y avoir des problèmes avec l'exactitude, la fiabilité ou la justesse de toute traduction réalisée à partir de la langue d'origine.",
					"L'histoire originale peut être trouvée _LINK_ORIGINAL_ici_LINK_END_. Si des questions se posent concernant l'exactitude des informations contenues dans l'histoire traduite, reportez-vous à _LINK_ORIGINAL_l'histoire originale_LINK_END_."
				),
			)
		),
		"zh" => array(
			"code" => "zh",
			"name" => "Chinese",
			"name_local" => "简体中文",
			"public" => false,
			"text" => array(
				"translated" => "翻译",
				"label" => "中文 (简体字)",
				"label_long" => "翻译成中文 (简体字)",
				"translate" => "翻译",
				"disclaimer_before" => array(
					"这篇文章是使用谷歌翻译进行翻译的. 自动翻译并非完美,不能取代人工翻译. _LINK_ABOUT_了解更多_LINK_END_ &raquo;"
				),
				"disclaimer_after" => array(
					"翻译是为我们读者提供的一项服务。我们了解，从原文语言翻译成其他语言的译文有可能不准确，或出现和事实有偏差的情况。",
					"原始文章可以_LINK_ORIGINAL_在此_LINK_END_读到. 如果对被翻译的文章的准确性有任何的疑问, 请参考_LINK_ORIGINAL_原始文章_LINK_END_."
				),
			)
		),
		"en" => array(
			"code" => "en",
			"name" => "English",
			"name_local" => "English",
			"public" => true,
			"text" => array(
				"translated" => "Translated",
				"label" => "English",
				"label_long" => "Read in English",
				"translate" => "Translate",
				"disclaimer_before" => array(
					"This _LINK_ORIGINAL_article_LINK_END_ has been translated for your convenience using Google Translate. No automated translation is perfect, nor is it intended to replace human translators. _LINK_ABOUT_Learn more_LINK_END_ &raquo;"
				),
				"disclaimer_after" => array(
					"Translations are provided as a service to our readers. We understand there may be issues with the accuracy, reliability, or correctness of any translation from the original language.",
					"The original story can be found _LINK_ORIGINAL_here_LINK_END_. If you have questions about the accuracy of the information in this translation, please refer to the _LINK_ORIGINAL_original story_LINK_END_."
				),
			)
		)
	));

}