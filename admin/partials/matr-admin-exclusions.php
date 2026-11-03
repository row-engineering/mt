<?php

/**
 * Provide a admin area view for the plugin
 *
 * This file is used to markup the admin-facing aspects of the plugin.
 *
 * @link       plugin_name.com/team
 * @since      1.0.0
 *
 * @package    PluginName
 * @subpackage PluginName/admin/partials
 */

$matr_excluded_posts = get_option( 'matr_excluded_posts' );
$matr_excluded_posts_data = array();
$matr_excluded_posts_html = '';

if (!empty($matr_excluded_posts)) {
	$ids = array_filter( array_map( 'absint', explode(',', $matr_excluded_posts) ) );

	$args = array(
		'post_type' => 'post',
		'post__in' => $ids
	);

	$posts = get_posts($args);

	foreach ($posts as $p) :
		$matr_excluded_posts_data[] = array(
			'id'    => $p->ID,
			'title' => $p->post_title,
			'slug'  => $p->post_name,
			'date'  => $p->post_date_gmt
		);
		$p_id    = (int) $p->ID;
		$p_title = esc_html( $p->post_title );
		$matr_excluded_posts_html .= implode('', array(
			"<li id=\"matr-excluded-id-{$p_id}\" class=\"matr-item\"><span title=\"" . esc_attr( $p->post_title ) . "\">{$p_title}</span> <button type=\"button\" class=\"notice-dismiss\" data-id=\"{$p_id}\"><span class=\"screen-reader-text\">Dismiss this notice.</span></button></li>"
		));
	endforeach;
}

$matr_excluded_tag_id = get_option( 'matr_excluded_tag_id' );

if (!empty($matr_excluded_tag_id)) {
	$className = 'matr-hide-search';
	$tag = get_term_by('id', absint( $matr_excluded_tag_id ), 'post_tag');
	if (!empty($tag)) {
		$matr_excluded_tag = array(
			'id'   => $tag->term_id,
			'name' => $tag->name,
			'slug' => $tag->slug,
		);
	}
} else {
	$className = '';
	$matr_excluded_tag = array(
		'id'   => '',
		'name' => '',
		'slug' => ''
	);
}

$matr_excluded_tag_html = implode('', array(
	'<div id="matr-tag-wrapper" class="' . $className . '">',
		'<input type="text" id="matr-tag-search" name="" value="">',
		'<div id="matr-tag-item" class="matr-item">',
			'<span title="' . esc_attr( $matr_excluded_tag['name'] ) . '">' . esc_html( $matr_excluded_tag['name'] ) . '</span> ',
			'<button type="button" class="notice-dismiss" data-id="' . esc_attr( $matr_excluded_tag['id'] ) . '">',
				'<span class="screen-reader-text">Dismiss this notice.</span>',
			'</button>',
		'</div>',
	'</div>',
));
?>
<!-- This file should primarily consist of HTML with a little bit of PHP. -->

<style>

#matr-page-exclusions {
	display: flex;
}

#matr-page-exclusions hr {
	margin-top: 22px;
}

p.submit {
	margin-top: 0;
    padding-top: 0;
}

.matr-box {
	padding-bottom: 0px;
	margin-top: 10px;
}

#matr-exclusions input[type=text] {
    width: 100%;
    padding: 4px 8px;
    margin: 0;
    box-sizing: border-box;
    font-size: 14px;
    line-height: 1.4;
    vertical-align: middle;
}

#matr-exclusion-terms li {
	margin-bottom: 6px;
	float: left;
	margin-right: 10px;
	width: 100%;
}

.matr-w2 {
	max-width: 48%;
	overflow: hidden;
    width: 100%;
    margin-right: 22px;
}

.matr-w3 {
	max-width: 32%;
	overflow: hidden;
    width: 100%;
    margin-right: 22px;
	float: left;
}

#matr-add-term {
    margin-top: 10px;
}

/* Auto-Suggest */

#matr-exclusion-posts {
	overflow-y: scroll;
    height: 300px;
}

#matr-tag-search,
#matr-post-search-term {
	border: 1px solid #8c8f94;
    height: 36px;
    width: 100%;
}

.matr-item {
	margin-bottom: 6px;
    background-color: #eee;
    padding: 5px 10px 2px 10px;
    border-radius: 4px;
	position: relative;
}

.matr-item > span {
	width: calc(100% - 22px);
    display: inline-block;
	text-overflow: ellipsis;
	/* Needed to make it work */
	overflow: hidden;
	white-space: nowrap;
}

.matr-item .notice-dismiss {
    padding: 5px;
	top: 4px;
}

.matr-item .action-remove,
#matr-exclusion-posts .action-remove {
	float: right;
    width: 20px;
    text-align: center;
}

#matr-tag-wrapper {

}

#matr-tag-wrapper #matr-tag-search {
	display: inline-block;
}

#matr-tag-wrapper #matr-tag-item {
	display: none;
}

#matr-tag-wrapper.matr-hide-search #matr-tag-search {
	display: none;
}

#matr-tag-wrapper.matr-hide-search #matr-tag-item {
	display: inline-block;
}

#matr-tag-item > span {
	margin-right: 22px;
	width: auto;
}
</style>

<div id="matr-page-exclusions" class="wrap">

	<div class="matr-box matr-section matr-section-status matr-w3">
		<h2>Excluded Terms</h2>
		<p>Words or short phrases that should not be translated. Matches are case sensitive.</p>
		<div id="matr-exclusions">
			<ul id="matr-exclusion-terms">
				<li><input type="text" name="" value=""></li>
			</ul>
			<div class="clear">
				<a id="matr-add-term" class="button button-secondary clear" href="#" data-event="add-term">Add Term</a>
				<div class="clear"></div>
			</div>
		</div>
		<hr>
		<h2>Tag</h2>
		<p>Posts with this tag will not be translated.</p>
		<div id="matr-exclusion-tag-group">
			<?= $matr_excluded_tag_html  ?>
		</div>
	</div>

	<div class="matr-box matr-section matr-section-status matr-w3">
		<h2>Excluded Stories</h2>
		<p>Whether a poor translation, or story sensitivity, posts can be excluded from translations.</p>
		<div id="matr-post-search">
			<input type="text" id="matr-post-search-term" name="matr-post-search-term" value="">
			<div id="matr-exclusion-posts">
				<ul><?= $matr_excluded_posts_html ?></ul>
			</div>
		</div>
	</div>

</div>

<div class="wrap">
<form method="POST" action="options.php">
<?php
	settings_fields( 'matr-exclusions' );
	do_settings_sections( 'matr-exclusions' );
	submit_button();
?>
</form>
</div>

<script>
	var ExclusionControls = {
		init: function(){
			this.updateList()
			this.addEvents()
		},

		addEvents: function(){
			const self = this;

			const buttonEl = document.getElementById('matr-add-term')
			buttonEl.addEventListener('click', function(event) {
				self.addNewTerm()
			});

			const listEl = document.getElementById('matr-exclusion-terms')
			listEl.addEventListener('keyup', function(event) {
				if (event.target.nodeName.toLowerCase() === 'input') {
					self.updateTerms()
					if (event.key === 'Enter') {
						self.addNewTerm()
					}
				}
			});

			const postsEl = document.getElementById('matr-exclusion-posts')
			postsEl.addEventListener('click', function(event) {
				if (event.target.type === 'button') {
					self.removePostFromList(event.target)
				}
			});

			const tagEl = document.getElementById('matr-exclusion-tag-group')
			tagEl.addEventListener('click', function(event) {
				if (event.target.type === 'button') {
					self.removeTag()
				}
			});
		},

	/*	Manage Tag */

		addTag: function(){
			const searchEl = document.getElementById('matr-tag-search') || false

			if (searchEl) {
				const self = ExclusionControls
				const tag_title = self.getTitle(searchEl.value)
				const tag_id = self.getId(searchEl.value)

			//	Add to seetings field
				const settingsEl = document.getElementById('matr_excluded_tag_id') || false
				if (settingsEl) {
					settingsEl.value = tag_id
					self.renderTag()
				}
			}
		},


		renderTag: function(){
			const tagSearchEl = document.getElementById('matr-tag-search') || false
			if (tagSearchEl){
				const tag = tagSearchEl.value || ''
				const tag_id    = this.getId(tagSearchEl.value)
				if (tag_id) {
					const tag_title = this.getTitle(tagSearchEl.value)
					const el = document.getElementById('matr-tag-item') || false
					el.querySelector('span').title = tag_title
					el.querySelector('span').textContent = tag_title
					el.querySelector('button').setAttribute('data-id', tag_id)
					document.getElementById('matr-tag-wrapper').classList.toggle('matr-hide-search');
					tagSearchEl.value = ''
				}
			}
		},

		removeTag: function(){
			document.getElementById('matr_excluded_tag_id').value = ''
			document.getElementById('matr-tag-wrapper').classList.toggle('matr-hide-search')
			document.getElementById('matr-tag-search').focus()
		},

	/*	Manage Terms */

		updateTerms: function(){
			let inputEls = document.querySelectorAll('#matr-exclusion-terms input')
			let terms = []
			inputEls = [...inputEls];
			inputEls.forEach(function(input) {
				// Any script's letters, combining marks (e.g. Devanagari vowel signs) and digits,
				// plus a little punctuation. "|" is never allowed: terms are stored joined by "||".
				let t = input.value.replace(/[^\p{L}\p{M}\p{N} .,'’_-]/gu, '').replace(/\s+/g, ' ').trim()
				if (t !== '') {
					terms.push(t)
				}
			})
			document.getElementById('matr_excluded_terms').value = terms.join('||')
		},

		addNewTerm: function(){
			const li = document.createElement('LI')
			li.innerHTML = '<input type="text" name="" value="">'
			const el = document.getElementById('matr-exclusion-terms')
			el.appendChild(li)
			const lastTermEl = el.querySelector('li:last-child input')
			if (lastTermEl) {
				lastTermEl.focus()
			}
		},

		updateList: function(){
			const el = document.getElementById('matr_excluded_terms')
			if (el.value) {
				const listEl = document.getElementById('matr-exclusion-terms')
				const terms = el.value.split('||')
				listEl.replaceChildren()
				terms.forEach(function(t) {
					const li = document.createElement('LI')
					const input = document.createElement('INPUT')
					input.type = 'text'
					input.value = t
					li.appendChild(input)
					listEl.appendChild(li)
				})
			} 
		},

	/*  Auto-suggest */

		getId: function(str) {
			var match = str.match(/\((\d+)\)/);
			if (match) {
				return match[1];
			}
			return 0
		},

		getTitle: function(str) {
			return str.replace(/\(\d+\)/, '').trim();
		},

	/*	Manage Posts */

		addPost: function() {
			const el = document.getElementById('matr-post-search-term') || false
			if (el) {

				const self = ExclusionControls
				const post_title = self.getTitle(el.value)
				const post_id = self.getId(el.value)

				if (post_id.length > 0) {
					const postsListEl = document.getElementById('matr_excluded_posts') || false
					if (postsListEl) {
						let ids = postsListEl.value.split(',')
						ids.push(post_id)
						postsListEl.value = ids.join(',')

						const li = document.createElement('LI')
						li.id = 'matr-excluded-id-' + post_id
						li.className = 'matr-item'
						const span = document.createElement('SPAN')
						span.title = post_title
						span.textContent = post_title
						const button = document.createElement('BUTTON')
						button.type = 'button'
						button.className = 'notice-dismiss'
						button.setAttribute('data-id', post_id)
						button.innerHTML = '<span class="screen-reader-text">Dismiss this notice.</span>'
						li.append(span, ' ', button)
						document.querySelector('#matr-exclusion-posts ul').appendChild(li)
					}
				}
			}
		},

		removePostFromList: function(el){
			const id = el.getAttribute('data-id') || ''
			const postsListEl = document.getElementById('matr_excluded_posts') || false
			if (id && postsListEl) {
				let ids = postsListEl.value.split(',')
				let index = ids.indexOf(id);
				if (index !== -1) {
					ids.splice(index, 1);
				}
				postsListEl.value = ids.join(',')
				el.parentNode.remove()
			}
		}
	};

	ExclusionControls.init();

	/* https://github.com/WordPress/WordPress/blob/master/wp-includes/js/jquery/suggest.js */

<?php
	$matr_lookup_nonce = wp_create_nonce( 'matr_lookup' );
	$matr_post_lookup_url = add_query_arg( array( 'action' => 'matr_post_lookup', '_ajax_nonce' => $matr_lookup_nonce ), admin_url( 'admin-ajax.php' ) );
	$matr_tag_lookup_url  = add_query_arg( array( 'action' => 'matr_tag_lookup',  '_ajax_nonce' => $matr_lookup_nonce ), admin_url( 'admin-ajax.php' ) );
?>
    jQuery(document).ready(function() {
        jQuery('#matr-post-search-term').suggest(
			<?php echo wp_json_encode( esc_url_raw( $matr_post_lookup_url ) ); ?>,
			{ onSelect: window.ExclusionControls.addPost }
		);
		jQuery('#matr-tag-search').suggest(
			<?php echo wp_json_encode( esc_url_raw( $matr_tag_lookup_url ) ); ?>,
			{ onSelect: window.ExclusionControls.addTag }
		);
    });
</script>
