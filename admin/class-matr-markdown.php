<?php

/**
 * Minimal Markdown renderer for the plugin's own documentation (docs/*.md).
 *
 * Supports what the guides use: headings (with ids), paragraphs, bulleted and numbered lists
 * (with nesting), fenced code, tables, block quotes, horizontal rules, and inline code, bold,
 * italic, links and images. All text is escaped; link and image URLs are passed through a
 * resolver and esc_url().
 *
 * @link       https://github.com/row-engineering/mt
 * @since      1.0.0
 *
 * @package    Matr
 * @subpackage Matr/admin
 */
class Matr_Markdown {

	/**
	 * @var callable Maps a Markdown link target to a URL: function( $url ) : string
	 */
	private $resolve_link;

	/**
	 * @var callable Maps a Markdown image source to a URL: function( $url ) : string
	 */
	private $resolve_image;

	public function __construct( callable $resolve_link, callable $resolve_image ) {
		$this->resolve_link  = $resolve_link;
		$this->resolve_image = $resolve_image;
	}

	public function render( $markdown ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $markdown );
		return $this->render_blocks( $lines );
	}

	private function render_blocks( array $lines ) {
		$html  = '';
		$count = count( $lines );
		$i     = 0;

		while ( $i < $count ) {
			$line = $lines[ $i ];

			// Blank line
			if ( trim( $line ) === '' ) {
				$i++;
				continue;
			}

			// Fenced code
			if ( preg_match( '/^\s*```\s*([\w-]*)\s*$/', $line, $m ) ) {
				$code = array();
				$i++;
				while ( $i < $count && ! preg_match( '/^\s*```\s*$/', $lines[ $i ] ) ) {
					$code[] = $lines[ $i ];
					$i++;
				}
				$i++;
				$class = $m[1] !== '' ? ' class="language-' . esc_attr( $m[1] ) . '"' : '';
				$html .= '<pre><code' . $class . '>' . $this->escape( implode( "\n", $code ) ) . "</code></pre>\n";
				continue;
			}

			// Heading
			if ( preg_match( '/^(#{1,6})\s+(.+?)\s*#*\s*$/', $line, $m ) ) {
				$level = strlen( $m[1] );
				$id    = sanitize_title( wp_strip_all_tags( $this->inline( $m[2] ) ) );
				$html .= "<h{$level} id=\"" . esc_attr( $id ) . "\">" . $this->inline( $m[2] ) . "</h{$level}>\n";
				$i++;
				continue;
			}

			// Horizontal rule
			if ( preg_match( '/^\s*(-{3,}|\*{3,})\s*$/', $line ) ) {
				$html .= "<hr>\n";
				$i++;
				continue;
			}

			// Table: a header row followed by a separator row
			if ( strpos( ltrim( $line ), '|' ) === 0 && isset( $lines[ $i + 1 ] ) && preg_match( '/^\s*\|?\s*:?-{3,}/', $lines[ $i + 1 ] ) ) {
				$header = $this->table_cells( $line );
				$i += 2;
				$rows = array();
				while ( $i < $count && strpos( ltrim( $lines[ $i ] ), '|' ) === 0 ) {
					$rows[] = $this->table_cells( $lines[ $i ] );
					$i++;
				}
				$html .= '<table class="widefat striped"><thead><tr>';
				foreach ( $header as $cell ) {
					$html .= '<th>' . $this->inline( $cell ) . '</th>';
				}
				$html .= '</tr></thead><tbody>';
				foreach ( $rows as $row ) {
					$html .= '<tr>';
					foreach ( $row as $cell ) {
						$html .= '<td>' . $this->inline( $cell ) . '</td>';
					}
					$html .= '</tr>';
				}
				$html .= "</tbody></table>\n";
				continue;
			}

			// Block quote
			if ( preg_match( '/^\s*>\s?/', $line ) ) {
				$quote = array();
				while ( $i < $count && preg_match( '/^\s*>\s?(.*)$/', $lines[ $i ], $m ) ) {
					$quote[] = $m[1];
					$i++;
				}
				$html .= '<blockquote>' . $this->render_blocks( $quote ) . "</blockquote>\n";
				continue;
			}

			// List
			if ( preg_match( '/^(\s*)([-*+]|\d+\.)\s+/', $line, $m ) ) {
				$indent = strlen( $m[1] );
				$block  = array();
				while ( $i < $count ) {
					$current = $lines[ $i ];
					if ( trim( $current ) === '' ) {
						// A blank line ends the list unless an indented continuation follows
						if ( isset( $lines[ $i + 1 ] ) && preg_match( '/^\s{' . ( $indent + 2 ) . ',}\S/', $lines[ $i + 1 ] ) ) {
							$i++;
							continue;
						}
						break;
					}
					$current_indent = strlen( $current ) - strlen( ltrim( $current ) );
					if ( $current_indent < $indent || ( $current_indent === $indent && ! preg_match( '/^\s*([-*+]|\d+\.)\s+/', $current ) ) ) {
						break;
					}
					$block[] = $current;
					$i++;
				}
				$html .= $this->render_list( $block, $indent );
				continue;
			}

			// Paragraph: consecutive lines that don't start another block
			$paragraph = array();
			while ( $i < $count && trim( $lines[ $i ] ) !== '' && ! preg_match( '/^(\s*```|#{1,6}\s|\s*>|\s*([-*+]|\d+\.)\s+|\s*\|)/', $lines[ $i ] ) ) {
				$paragraph[] = trim( $lines[ $i ] );
				$i++;
			}
			if ( empty( $paragraph ) ) {
				// Unrecognised line: show it as text
				$paragraph[] = trim( $line );
				$i++;
			}
			$html .= '<p>' . $this->inline( implode( ' ', $paragraph ) ) . "</p>\n";
		}

		return $html;
	}

	/*
		Items at $indent, each with its following, more indented lines (continuations or a nested list)
	*/
	private function render_list( array $lines, $indent ) {
		$ordered = (bool) preg_match( '/^\s*\d+\./', $lines[0] );
		$items   = array();
		foreach ( $lines as $line ) {
			$line_indent = strlen( $line ) - strlen( ltrim( $line ) );
			if ( $line_indent === $indent && preg_match( '/^\s*([-*+]|\d+\.)\s+(.*)$/', $line, $m ) ) {
				$items[] = array( 'text' => array( $m[2] ), 'children' => array() );
			} elseif ( ! empty( $items ) ) {
				$last = count( $items ) - 1;
				if ( preg_match( '/^\s*([-*+]|\d+\.)\s+/', $line ) || ! empty( $items[ $last ]['children'] ) ) {
					$items[ $last ]['children'][] = $line;
				} else {
					$items[ $last ]['text'][] = trim( $line );
				}
			}
		}

		$tag  = $ordered ? 'ol' : 'ul';
		$html = "<{$tag}>";
		foreach ( $items as $item ) {
			$html .= '<li>' . $this->inline( implode( ' ', $item['text'] ) );
			if ( ! empty( $item['children'] ) ) {
				$child_indent = strlen( $item['children'][0] ) - strlen( ltrim( $item['children'][0] ) );
				$html .= $this->render_list( $item['children'], $child_indent );
			}
			$html .= '</li>';
		}
		return $html . "</{$tag}>\n";
	}

	private function table_cells( $line ) {
		$line = trim( trim( $line ), '|' );
		// Split on pipes that aren't inside `code`
		$cells = array();
		$cell  = '';
		$code  = false;
		foreach ( preg_split( '//u', $line, -1, PREG_SPLIT_NO_EMPTY ) as $char ) {
			if ( $char === '`' ) {
				$code = ! $code;
			}
			if ( $char === '|' && ! $code ) {
				$cells[] = trim( $cell );
				$cell = '';
				continue;
			}
			$cell .= $char;
		}
		$cells[] = trim( $cell );
		return $cells;
	}

	private function inline( $text ) {
		// Code spans first, so nothing inside them is formatted
		$codes = array();
		$text = preg_replace_callback( '/`([^`]+)`/', function( $m ) use ( &$codes ) {
			$codes[] = '<code>' . $this->escape( $m[1] ) . '</code>';
			return "\x01" . ( count( $codes ) - 1 ) . "\x02";
		}, $text );

		$text = $this->escape( $text );

		// Images: ![alt](url). Before links, which would otherwise match the same brackets
		$text = preg_replace_callback( '/!\[([^\]]*)\]\(([^)\s]+)\)/', function( $m ) {
			$url = call_user_func( $this->resolve_image, html_entity_decode( $m[2], ENT_QUOTES ) );
			return '<img src="' . esc_url( $url ) . '" alt="' . $m[1] . '">';
		}, $text );

		// Links: [text](url)
		$text = preg_replace_callback( '/\[([^\]]+)\]\(([^)\s]+)\)/', function( $m ) {
			$url = call_user_func( $this->resolve_link, html_entity_decode( $m[2], ENT_QUOTES ) );
			$external = (bool) preg_match( '#^https?://#', $url ) && strpos( $url, admin_url() ) !== 0;
			return '<a href="' . esc_url( $url ) . '"' . ( $external ? ' target="_blank" rel="noopener"' : '' ) . '>' . $m[1] . '</a>';
		}, $text );

		$text = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text );
		$text = preg_replace( '/(?<![\w*])\*(?!\s)([^*]+?)\*(?![\w*])/', '<em>$1</em>', $text );

		return preg_replace_callback( "/\x01(\d+)\x02/", function( $m ) use ( $codes ) {
			return $codes[ (int) $m[1] ];
		}, $text );
	}

	private function escape( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8', true );
	}
}
