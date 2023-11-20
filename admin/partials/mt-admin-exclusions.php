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

$mt_excluded_posts = get_option( 'mt_excluded_posts' );
$mt_excluded_posts_data = array();
$mt_excluded_posts_html = '';

if (!empty($mt_excluded_posts)) {
	$ids = explode(',', $mt_excluded_posts);

	$args = array(
		'post_type' => 'post',
		'post__in' => $ids
	);

	$posts = get_posts($args);

	foreach ($posts as $p) :
		$mt_excluded_posts_data[] = array(
			'id'    => $p->ID,
			'title' => $p->post_title,
			'slug'  => $p->post_name,
			'date'  => $p->post_date_gmt
		);
		$mt_excluded_posts_html .= implode('', array(
			"<li id=\"mt-excluded-id-{$p->ID}\" class=\"mt-item\"><span title=\"{$p->post_title}\">{$p->post_title}</span> <button type=\"button\" class=\"notice-dismiss\" data-id=\"{$p->ID}\"><span class=\"screen-reader-text\">Dismiss this notice.</span></button></li>"
		));
	endforeach;
}

$mt_excluded_tag_id = get_option( 'mt_excluded_tag_id' );

if (!empty($mt_excluded_tag_id)) {
	$className = 'mt-hide-search';
	$tag = get_term_by('id', $mt_excluded_tag_id, 'post_tag');
	if (!empty($tag)) {
		$mt_excluded_tag = array(
			'id'   => $tag->term_id,
			'name' => $tag->name,
			'slug' => $tag->slug,
		);
	}
} else {
	$className = '';
	$mt_excluded_tag = array(
		'id'   => '',
		'name' => '',
		'slug' => ''
	);
}

$mt_excluded_tag_html = implode('', array(
	'<div id="mt-tag-wrapper" class="' . $className . '">',
		'<input type="text" id="mt-tag-search" name="" value="">',
		'<div id="mt-tag-item" class="mt-item">',
			'<span title="' . $mt_excluded_tag['name'] . '">' . $mt_excluded_tag['name'] . '</span> ',
			'<button type="button" class="notice-dismiss" data-id="' . $mt_excluded_tag['id'] . '">',
				'<span class="screen-reader-text">Dismiss this notice.</span>',
			'</button>',
		'</div>',
	'</div>',
));
?>
<!-- This file should primarily consist of HTML with a little bit of PHP. -->

<style>

#mt-page-exclusions {
	display: flex;
}

#mt-page-exclusions hr {
	margin-top: 22px;
}

p.submit {
	margin-top: 0;
    padding-top: 0;
}

.mt-box {
	padding-bottom: 0px;
	margin-top: 10px;
}

#mt-exclusions input[type=text] {
    width: 100%;
    padding: 4px 8px;
    margin: 0;
    box-sizing: border-box;
    font-size: 14px;
    line-height: 1.4;
    vertical-align: middle;
}

#mt-exclusion-terms li {
	margin-bottom: 6px;
	float: left;
	margin-right: 10px;
	width: 100%;
}

.mt-w2 {
	max-width: 48%;
	overflow: hidden;
    width: 100%;
    margin-right: 22px;
}

.mt-w3 {
	max-width: 32%;
	overflow: hidden;
    width: 100%;
    margin-right: 22px;
	float: left;
}

#mt-add-term {
    margin-top: 10px;
}

/* Auto-Suggest */

#mt-exclusion-posts {
	overflow-y: scroll;
    height: 300px;
}

#mt-tag-search,
#mt-post-search-term {
	border: 1px solid #8c8f94;
    height: 36px;
    width: 100%;
}

.mt-item {
	margin-bottom: 6px;
    background-color: #eee;
    padding: 5px 10px 2px 10px;
    border-radius: 4px;
	position: relative;
}

.mt-item > span {
	width: calc(100% - 22px);
    display: inline-block;
	text-overflow: ellipsis;
	/* Needed to make it work */
	overflow: hidden;
	white-space: nowrap;
}

.mt-item .notice-dismiss {
    padding: 5px;
}

.mt-item .action-remove,
#mt-exclusion-posts .action-remove {
	float: right;
    width: 20px;
    text-align: center;
}

#mt-tag-wrapper {

}

#mt-tag-wrapper #mt-tag-search {
	display: inline-block;
}

#mt-tag-wrapper #mt-tag-item {
	display: none;
}

#mt-tag-wrapper.mt-hide-search #mt-tag-search {
	display: none;
}

#mt-tag-wrapper.mt-hide-search #mt-tag-item {
	display: inline-block;
}

#mt-tag-item > span {
	margin-right: 22px;
	width: auto;
}
</style>

<div id="mt-page-exclusions" class="wrap">

	<div class="mt-box mt-section mt-section-status mt-w3">
		<h2>Excluded Terms</h2>
		<p>Words or short phrases that should not be translated. Matches are case sensitive.</p>
		<div id="mt-exclusions">
			<ul id="mt-exclusion-terms">
				<li><input type="text" name="" value=""></li>
			</ul>
			<div class="clear">
				<a id="mt-add-term" class="button button-secondary clear" href="#" data-event="add-term">Add Term</a>
				<div class="clear"></div>
			</div>
		</div>
		<hr>
		<h2>Tag</h2>
		<p>Posts with this tag will not be translated.</p>
		<div id="mt-exclusion-tag-group">
			<?= $mt_excluded_tag_html  ?>
		</div>
	</div>

	<div class="mt-box mt-section mt-section-status mt-w3">
		<h2>Excluded Stories</h2>
		<p>Whether a poor translation, or story sensitivity, posts can be excluded from translations.</p>
		<div id="mt-post-search">
			<input type="text" id="mt-post-search-term" name="mt-post-search-term" value="">
			<div id="mt-exclusion-posts">
				<ul><?= $mt_excluded_posts_html ?></ul>
			</div>
		</div>
	</div>

</div>

<div class="wrap">
<form method="POST" action="options.php">
<?php
	settings_fields( 'mt-exclusions' );
	do_settings_sections( 'mt-exclusions' );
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

			const buttonEl = document.getElementById('mt-add-term')
			buttonEl.addEventListener('click', function(event) {
				self.addNewTerm()
			});

			const listEl = document.getElementById('mt-exclusion-terms')
			listEl.addEventListener('keyup', function(event) {
				if (event.target.nodeName.toLowerCase() === 'input') {
					self.updateTerms()
					if (event.key === 'Enter') {
						self.addNewTerm()
					}
				}
			});

			const postsEl = document.getElementById('mt-exclusion-posts')
			postsEl.addEventListener('click', function(event) {
				if (event.target.type === 'button') {
					self.removePostFromList(event.target)
				}
			});

			const tagEl = document.getElementById('mt-exclusion-tag-group')
			tagEl.addEventListener('click', function(event) {
				if (event.target.type === 'button') {
					self.removeTag()
				}
			});
		},

	/*	Manage Tag */

		addTag: function(){
			const searchEl = document.getElementById('mt-tag-search') || false

			if (searchEl) {
				const self = ExclusionControls
				const tag_title = self.getTitle(searchEl.value)
				const tag_id = self.getId(searchEl.value)

			//	Add to seetings field
				const settingsEl = document.getElementById('mt_excluded_tag_id') || false
				if (settingsEl) {
					settingsEl.value = tag_id
					self.renderTag()
				}
			}
		},


		renderTag: function(){
			const tagSearchEl = document.getElementById('mt-tag-search') || false
			if (tagSearchEl){
				const tag = tagSearchEl.value || ''
				const tag_id    = this.getId(tagSearchEl.value)
				if (tag_id) {
					const tag_title = this.getTitle(tagSearchEl.value)
					const el = document.getElementById('mt-tag-item') || false
					el.querySelector('span').title = tag_title
					el.querySelector('span').innerHTML = tag_title
					el.querySelector('button').setAttribute('data-id', tag_id)
					document.getElementById('mt-tag-wrapper').classList.toggle('mt-hide-search');
					tagSearchEl.value = ''
				}
			}
		},

		removeTag: function(){
			document.getElementById('mt_excluded_tag_id').value = ''
			document.getElementById('mt-tag-wrapper').classList.toggle('mt-hide-search')
			document.getElementById('mt-tag-search').focus()
		},

	/*	Manage Terms */

		updateTerms: function(){
			let inputEls = document.querySelectorAll('#mt-exclusion-terms input')
			let terms = []
			inputEls = [...inputEls];
			inputEls.forEach(function(input) {
				let t = input.value
				if (t !== '') {
					t = t.replace(/[^a-z0-9áéíóúñü \.,_-]/gim,"").trim();
					terms.push(t)
				}
			})
			document.getElementById('mt_excluded_terms').value = terms.join('||')
		},

		addNewTerm: function(){
			const li = document.createElement('LI')
			li.innerHTML = '<input type="text" name="" value="">'
			const el = document.getElementById('mt-exclusion-terms')
			el.appendChild(li)
			const lastTermEl = el.querySelector('li:last-child input')
			if (lastTermEl) {
				lastTermEl.focus()
			}
		},

		updateList: function(){
			const html = []
			const el = document.getElementById('mt_excluded_terms')
			if (el.value) {
				const terms = el.value.split('||')
				terms.forEach(function(t) {
					html.push( '<li><input type="text" name="" value="' + t + '"></li>' )
				})
				document.getElementById('mt-exclusion-terms').innerHTML = html.join('')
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
			const el = document.getElementById('mt-post-search-term') || false
			if (el) {

				const self = ExclusionControls
				const post_title = self.getTitle(el.value)
				const post_id = self.getId(el.value)

				if (post_id.length > 0) {
					const postsListEl = document.getElementById('mt_excluded_posts') || false
					if (postsListEl) {
						let ids = postsListEl.value.split(',')
						ids.push(post_id)
						postsListEl.value = ids.join(',')

						const li = document.createElement('LI')
						li.id = 'mt-excluded-id-' + post_id
						li.className = 'mt-item'
						li.innerHTML = '<span title="' + post_title + '">' + post_title + '</span> <button type="button" class="notice-dismiss" data-id="' + post_id + '"><span class="screen-reader-text">Dismiss this notice.</span></button>'
						document.querySelector('#mt-exclusion-posts ul').appendChild(li)
					}
				}
			}
		},

		removePostFromList: function(el){
			const id = el.getAttribute('data-id') || ''
			const postsListEl = document.getElementById('mt_excluded_posts') || false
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

    jQuery(document).ready(function() {
        jQuery('#mt-post-search-term').suggest(
			'<?php echo admin_url('admin-ajax.php'); ?>?action=post_lookup', 
			{ onSelect: window.ExclusionControls.addPost }
		);
		jQuery('#mt-tag-search').suggest(
			'<?php echo admin_url('admin-ajax.php'); ?>?action=tag_lookup', 
			{ onSelect: window.ExclusionControls.addTag }
		);
    });
</script>
