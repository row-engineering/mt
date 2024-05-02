<?php
if ( !defined( 'BASE_PATH' ) ) {
    define( 'BASE_PATH', realpath($_SERVER['DOCUMENT_ROOT']) );
}
define( 'TRANSLATION_PATH', BASE_PATH . '/wp-content/translation' );

define( 'MT_LANGUAGES', array(

"es" => array(
    "code" => "es",
    "name" => "Spanish",
    "name_local" => "Español",
    "public" => true,
    "text" => array(
        "translated" => "Traducido",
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
        "disclaimer_before" => array(
            "Esta _LINK_ORIGINAL_história_LINK_END_ foi traduzida para sua conveniência usando o Google Tradutor. Nenhuma tradução automática é perfeita, nem pretende substituir os tradutores humanos. _LINK_ABOUT_Saiba mais_LINK_END_ &raquo;"
        ),
        "disclaimer_after" => array(
            "As traduções são fornecidas como um serviço aos nossos leitores. Entendemos que possam haver problemas com a precisão, confiabilidade ou exatidão de qualquer tradução feita do inglês para outros idiomas.",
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
        "disclaimer_before" => array(
            "Is le Google Translate a aistríodh _LINK_ORIGINAL_an t-alt seo_LINK_END_ mar áis dár léitheoirí. Ní bhíonn an t-aistriúchán uathoibrithe gan locht agus níl i gceist go dtiocfadh sé in ionad an aistritheora daonna. _LINK_ABOUT_Tuilleadh eolais_LINK_END_ &raquo;"
        ),
        "disclaimer_after" => array(
            "Is mar áis dár léitheoirí a chuirtear na haistriúcháin seo ar fáil. Tuigimid nach i gcónaí a bhíonn aon aistriúchán ó Bhéarla go teanga eile go hiomlán cruinn ceart ná beacht.",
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
        "disclaimer_before" => array(
            "Diese Geschichte wurde für Sie mit Google Translate übersetzt. Keine automatisierte Übersetzung ist perfekt und auch nicht dazu gedacht, menschliche Übersetzer zu ersetzen. _LINK_ABOUT_Erfahren Sie mehr_LINK_END_ &raquo;"
        ),
        "disclaimer_after" => array(
            "Übersetzungen werden unseren Lesern als Dienstleistung zur Verfügung gestellt. Wir verstehen, dass es Probleme mit der Genauigkeit, Zuverlässigkeit oder Korrektheit einer Übersetzung aus dem Englischen in eine andere Sprache geben kann.",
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
        "disclaimer_before" => array(
            "Cette histoire a été traduite pour votre commodité à l'aide de Google Translate. Aucune traduction automatique n’est parfaite et n’est pas destinée à remplacer les traducteurs humains. _LINK_ABOUT_Apprendre encore plus_LINK_END_ &raquo;"
        ),
        "disclaimer_after" => array(
            "Les traductions sont fournies à titre de service à nos lecteurs. Nous comprenons qu'il peut y avoir des problèmes avec l'exactitude, la fiabilité ou l'exactitude de toute traduction réalisée de l'anglais vers une autre langue.",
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
        "disclaimer_before" => array(
            "这篇文章是使用谷歌翻译进行翻译的. 自动翻译并非完美,不能取代人工翻译. _LINK_ABOUT_了解更多_LINK_END_ &raquo;"
        ),
        "disclaimer_after" => array(
            "翻译是为我们读者提供的一项服务.我们了解从英语翻译到任何其他语言, 有可能不准确，或出现和事实有偏差的情况.",
            "原始文章可以_LINK_ORIGINAL_在此_LINK_END_读到. 如果对被翻译的文章的准确性有任何的疑问, 请参考_LINK_ORIGINAL_原始文章_LINK_END_."
        ),
    )
)
));
