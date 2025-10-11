<?php
/**
 * Plugin Name: Syntax Highlight Nano
 * Plugin URI: https://example.com/syntax-highlight-nano
 * Description: モダンなシンタックスハイライト機能をWordPress標準のcodeブロックに追加します
 * Version: 1.0.3
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: syntax-highlight-nano
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package SyntaxHighlightNano
 */

namespace SyntaxHighlightNano;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// プラグインのバージョンを取得
if ( ! function_exists( 'get_file_data' ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
}
$plugin_data    = get_file_data( __FILE__, array( 'Version' => 'Version' ), 'plugin' );
$plugin_version = $plugin_data['Version'];

// Define plugin constants.
define( 'SYNTAX_HIGHLIGHT_NANO_VERSION', $plugin_version );
define( 'SYNTAX_HIGHLIGHT_NANO_FILE', __FILE__ );
define( 'SYNTAX_HIGHLIGHT_NANO_PATH', plugin_dir_path( __FILE__ ) );
define( 'SYNTAX_HIGHLIGHT_NANO_URL', plugin_dir_url( __FILE__ ) );

// Autoload classes.
require_once SYNTAX_HIGHLIGHT_NANO_PATH . 'vendor/autoload.php';

/**
 * Main plugin class.
 */
class Plugin {
	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private static $instance = null;

	/**
	 * Get plugin instance.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * Initialize plugin.
	 */
	private function init() {
		// Register block editor assets.
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );

		// Register frontend assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

		// Filter code block rendering.
		add_filter( 'render_block', array( $this, 'render_code_block' ), 10, 2 );

		// Add type="module" to script tags.
		add_filter( 'script_loader_tag', array( $this, 'add_module_type_attribute' ), 10, 3 );
	}

	/**
	 * Enqueue editor assets.
	 */
	public function enqueue_editor_assets() {
		// Editor preview support (highlight.js for preview).
		wp_enqueue_script(
			'syntax-highlight-nano-editor-preview',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/editor-preview.js',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// Editor JavaScript.
		wp_enqueue_script(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-hooks', 'syntax-highlight-nano-editor-preview' ),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// Frontend styles for editor (WordPress標準の方法).
		// エディター内でフロントエンドと同じスタイルを適用.
		wp_enqueue_style(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/css/frontend-style.css',
			array( 'wp-edit-blocks' ),
			SYNTAX_HIGHLIGHT_NANO_VERSION
		);

		// Add editor-specific styles wrapper.
		$custom_css = '
			.editor-styles-wrapper .syntax-highlight-nano-wrapper {
				margin: 1rem 0;
			}
			.editor-styles-wrapper .wp-block-code {
				font-family: "SF Mono", "Monaco", "Inconsolata", "Fira Code", "Droid Sans Mono", "Source Code Pro", monospace;
			}
		';
		wp_add_inline_style( 'syntax-highlight-nano-editor', $custom_css );
	}

	/**
	 * Enqueue frontend assets.
	 */
	public function enqueue_frontend_assets() {
		// Check if the current post has code blocks.
		if ( ! $this->has_code_block() ) {
			return;
		}

		// Frontend JavaScript (includes highlight.js and plugins).
		wp_enqueue_script(
			'syntax-highlight-nano-frontend',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/frontend.js',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// Frontend styles (includes highlight.js styles and custom theme).
		wp_enqueue_style(
			'syntax-highlight-nano-frontend',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/css/frontend-style.css',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION
		);
	}

	/**
	 * Check if the current post has code blocks.
	 *
	 * @return bool
	 */
	private function has_code_block() {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post ) {
			return false;
		}

		return has_block( 'core/code', $post );
	}

	/**
	 * Render code block with syntax highlighting.
	 *
	 * @param string $block_content Block content.
	 * @param array  $block Block data.
	 * @return string
	 */
	public function render_code_block( $block_content, $block ) {
		// Only process core/code blocks.
		if ( 'core/code' !== $block['blockName'] ) {
			return $block_content;
		}

		// Get block attributes.
		$attrs = $block['attrs'] ?? array();

		// Get custom attributes.
		$language    = $attrs['language'] ?? '';
		$filename    = $attrs['filename'] ?? '';
		$show_header = $attrs['showHeader'] ?? true;
		$show_lines  = $attrs['showLineNumbers'] ?? true;
		$auto_detect = $attrs['autoDetect'] ?? true;

		// Extract code content.
		preg_match( '/<code[^>]*>(.*?)<\/code>/s', $block_content, $matches );
		if ( empty( $matches[1] ) ) {
			return $block_content;
		}

		$code = html_entity_decode( $matches[1], ENT_QUOTES | ENT_HTML5 );

		// Auto-detect language if enabled and no language specified.
		if ( $auto_detect && empty( $language ) ) {
			$language = $this->detect_language( $code );
		}

		// Use 'plaintext' if no language detected.
		if ( empty( $language ) ) {
			$language = 'plaintext';
		}

		// Prepare classes.
		$classes = array( 'syntax-highlight-nano-wrapper' );
		if ( $show_lines ) {
			$classes[] = 'line-numbers';
		}

		// Build output.
		$output = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		// Add header if enabled.
		if ( $show_header ) {
			$header_text = ! empty( $filename ) ? $filename : $this->get_language_label( $language );
			$output     .= '<div class="code-header">';
			$output     .= '<span class="code-language">' . esc_html( $header_text ) . '</span>';
			$output     .= '</div>';
		}

		// Add code block.
		$pre_classes = array();
		if ( $show_lines ) {
			$pre_classes[] = 'line-numbers';
		}

		$output .= '<pre class="' . esc_attr( implode( ' ', $pre_classes ) ) . '">';
		$output .= '<code class="language-' . esc_attr( $language ) . '">';
		$output .= esc_html( $code );
		$output .= '</code></pre>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Detect programming language from code using highlight.php.
	 *
	 * @param string $code Code content.
	 * @return string
	 */
	private function detect_language( $code ) {
		// Use highlight.php for language detection.
		try {
			$highlighter = new \Highlight\Highlighter();
			$result      = $highlighter->highlightAuto( $code );

			// Get detected language.
			$language = $result->language;

			// Map highlight.php language names to our format.
			$language_map = array(
				'html'       => 'html',
				'xml'        => 'xml',
				'markdown'   => 'markdown',
				'plaintext'  => 'plaintext',
			);

			if ( isset( $language_map[ $language ] ) ) {
				return $language_map[ $language ];
			}

			return $language;
		} catch ( \Exception $e ) {
			// Fallback to manual detection if highlight.php fails.
			return $this->detect_language_fallback( $code );
		}
	}

	/**
	 * Fallback language detection (original method).
	 *
	 * @param string $code Code content.
	 * @return string
	 */
	private function detect_language_fallback( $code ) {
		$code_trimmed = trim( $code );
		$scores       = array();

		// PHP - 最優先（開始タグで判定）
		if ( preg_match( '/^<\?php/', $code_trimmed ) || preg_match( '/<\?php\s/', $code_trimmed ) ) {
			return 'php';
		}

		// JSON - 構造が明確なので優先
		if ( preg_match( '/^\s*[\[{]/', $code_trimmed ) ) {
			$json_test = json_decode( $code_trimmed );
			if ( null !== $json_test && JSON_ERROR_NONE === json_last_error() ) {
				return 'json';
			}
		}

		// HTML - DOCTYPE, html タグで明確に判定
		if ( preg_match( '/^<!DOCTYPE\s+html>/i', $code_trimmed ) || preg_match( '/^<html[>\s]/i', $code_trimmed ) ) {
			return 'html';
		}

		// XML - XML宣言で判定
		if ( preg_match( '/^<\?xml/', $code_trimmed ) ) {
			return 'xml';
		}

		// Shebang があれば優先
		if ( preg_match( '/^#!\/.*\/(bash|sh|zsh)/', $code_trimmed ) ) {
			return 'bash';
		}
		if ( preg_match( '/^#!\/.*\/(python|python3)/', $code_trimmed ) ) {
			return 'python';
		}
		if ( preg_match( '/^#!\/.*\/ruby/', $code_trimmed ) ) {
			return 'ruby';
		}
		if ( preg_match( '/^#!\/.*\/node/', $code_trimmed ) ) {
			return 'javascript';
		}

		// TypeScript 固有の構文（JSより優先）
		$ts_patterns = array(
			'/\binterface\s+\w+\s*\{/'             => 3,
			'/\btype\s+\w+\s*=/'                   => 3,
			'/:\s*(string|number|boolean|any|void|never)\b/' => 2,
			'/\benum\s+\w+\s*\{/'                  => 3,
			'/\bnamespace\s+\w+/'                  => 3,
			'/\bas\s+(string|number|boolean|any)/' => 2,
			'/\bimport\s+type\s+/'                 => 3,
			'/\b(public|private|protected|readonly)\s+\w+:/' => 2,
		);
		foreach ( $ts_patterns as $pattern => $score ) {
			if ( preg_match( $pattern, $code_trimmed ) ) {
				$scores['typescript'] = ( $scores['typescript'] ?? 0 ) + $score;
			}
		}

		// JavaScript パターン
		$js_patterns = array(
			'/\b(const|let|var)\s+\w+\s*=/'              => 2,
			'/\bfunction\s+\w+\s*\(/'                    => 2,
			'/\b(async|await)\b/'                        => 2,
			'/=>\s*\{/'                                  => 2,
			'/\bexport\s+(default|const|function)/'      => 2,
			'/\bimport\s+.*\bfrom\s+[\'"]/'              => 2,
			'/console\.(log|error|warn)/'                => 2,
			'/document\.(querySelector|getElementById)/' => 2,
		);
		foreach ( $js_patterns as $pattern => $score ) {
			if ( preg_match( $pattern, $code_trimmed ) ) {
				$scores['javascript'] = ( $scores['javascript'] ?? 0 ) + $score;
			}
		}

		// JSX/TSX の判定（React コンポーネント）
		if ( preg_match( '/<[A-Z]\w+/', $code_trimmed ) || preg_match( '/React\.(createElement|Component)/', $code_trimmed ) ) {
			if ( isset( $scores['typescript'] ) && $scores['typescript'] > 0 ) {
				return 'tsx';
			}
			if ( isset( $scores['javascript'] ) && $scores['javascript'] > 0 ) {
				return 'jsx';
			}
		}

		// CSS/SCSS/LESS
		$css_patterns = array(
			'/^[\s]*[.#][\w-]+\s*\{/' => 2,
			'/@media\s+/'             => 2,
			'/@keyframes\s+/'         => 2,
			'/\w+\s*:\s*[^;]+;/'      => 1,
		);
		foreach ( $css_patterns as $pattern => $score ) {
			if ( preg_match( $pattern, $code_trimmed ) ) {
				$scores['css'] = ( $scores['css'] ?? 0 ) + $score;
			}
		}

		// SCSS 固有
		if ( preg_match( '/\$[\w-]+\s*:/', $code_trimmed ) || preg_match( '/@(mixin|include|extend)/', $code_trimmed ) ) {
			return 'scss';
		}

		// LESS 固有
		if ( preg_match( '/@[\w-]+\s*:/', $code_trimmed ) && preg_match( '/\.[\w-]+\s*\(/', $code_trimmed ) ) {
			return 'less';
		}

		// Python
		$py_patterns = array(
			'/^def\s+\w+\s*\(/m'      => 3,
			'/^class\s+\w+.*:/m'      => 3,
			'/^import\s+\w+/m'        => 2,
			'/^from\s+\w+\s+import/m' => 2,
			'/if\s+__name__\s*==\s*[\'"]__main__[\'"]\s*:/' => 3,
			'/\bprint\s*\(/'          => 1,
			'/\bself\.\w+/'           => 2,
		);
		foreach ( $py_patterns as $pattern => $score ) {
			if ( preg_match( $pattern, $code_trimmed ) ) {
				$scores['python'] = ( $scores['python'] ?? 0 ) + $score;
			}
		}

		// Ruby
		$rb_patterns = array(
			'/^def\s+\w+/m'                      => 2,
			'/^class\s+\w+/m'                    => 2,
			'/\bend\s*$/m'                       => 2,
			'/\b(puts|require|attr_accessor)\b/' => 2,
			'/\|\w+\|/'                          => 1,
			'/:\w+\s*=>/'                        => 2,
		);
		foreach ( $rb_patterns as $pattern => $score ) {
			if ( preg_match( $pattern, $code_trimmed ) ) {
				$scores['ruby'] = ( $scores['ruby'] ?? 0 ) + $score;
			}
		}

		// Java
		$java_patterns = array(
			'/^(public|private|protected)\s+(class|interface)/m' => 3,
			'/\bSystem\.out\.println/'          => 3,
			'/\bpublic\s+static\s+void\s+main/' => 3,
		);
		foreach ( $java_patterns as $pattern => $score ) {
			if ( preg_match( $pattern, $code_trimmed ) ) {
				$scores['java'] = ( $scores['java'] ?? 0 ) + $score;
			}
		}

		// C/C++
		if ( preg_match( '/#include\s*<\w+\.h>/', $code_trimmed ) ) {
			if ( preg_match( '/\b(std::|cout|cin|namespace|template|class)/', $code_trimmed ) ) {
				return 'cpp';
			}
			return 'c';
		}

		// C#
		if ( preg_match( '/\busing\s+System/', $code_trimmed ) || preg_match( '/\bnamespace\s+\w+/', $code_trimmed ) ) {
			return 'csharp';
		}

		// Go
		if ( preg_match( '/^package\s+\w+/m', $code_trimmed ) || preg_match( '/\bfunc\s+\w+\s*\(/', $code_trimmed ) ) {
			return 'go';
		}

		// Rust
		if ( preg_match( '/\bfn\s+\w+/', $code_trimmed ) || preg_match( '/\blet\s+mut\s+/', $code_trimmed ) ) {
			return 'rust';
		}

		// Swift
		if ( preg_match( '/\bfunc\s+\w+.*->/', $code_trimmed ) || preg_match( '/\bvar\s+\w+:\s*\w+/', $code_trimmed ) ) {
			return 'swift';
		}

		// Kotlin
		if ( preg_match( '/\bfun\s+\w+\s*\(/', $code_trimmed ) || preg_match( '/\bval\s+\w+/', $code_trimmed ) ) {
			return 'kotlin';
		}

		// SQL
		if ( preg_match( '/\b(SELECT|INSERT|UPDATE|DELETE|CREATE|ALTER|DROP|FROM|WHERE|JOIN)\b/i', $code_trimmed ) ) {
			return 'sql';
		}

		// YAML
		if ( preg_match( '/^[\w-]+:\s*$/m', $code_trimmed ) && preg_match( '/^\s+-\s+/m', $code_trimmed ) ) {
			return 'yaml';
		}

		// Markdown
		if ( preg_match( '/^#{1,6}\s+/m', $code_trimmed ) || preg_match( '/^\s*[-*+]\s+/m', $code_trimmed ) ) {
			return 'markdown';
		}

		// Bash/Shell
		$bash_patterns = array(
			'/\b(echo|export|source|alias)\s+/' => 2,
			'/\$\{?\w+\}?/'                     => 1,
			'/\|\s*\w+/'                        => 1,
		);
		foreach ( $bash_patterns as $pattern => $score ) {
			if ( preg_match( $pattern, $code_trimmed ) ) {
				$scores['bash'] = ( $scores['bash'] ?? 0 ) + $score;
			}
		}

		// スコアが最も高い言語を返す
		if ( ! empty( $scores ) ) {
			arsort( $scores );
			$detected = array_key_first( $scores );
			if ( $scores[ $detected ] >= 2 ) {
				return $detected;
			}
		}

		return 'plaintext';
	}

	/**
	 * Get language label for display.
	 *
	 * @param string $language Language code.
	 * @return string
	 */
	private function get_language_label( $language ) {
		$labels = array(
			'javascript' => 'JavaScript',
			'typescript' => 'TypeScript',
			'jsx'        => 'JSX',
			'tsx'        => 'TSX',
			'php'        => 'PHP',
			'python'     => 'Python',
			'ruby'       => 'Ruby',
			'java'       => 'Java',
			'csharp'     => 'C#',
			'cpp'        => 'C++',
			'c'          => 'C',
			'go'         => 'Go',
			'rust'       => 'Rust',
			'swift'      => 'Swift',
			'kotlin'     => 'Kotlin',
			'html'       => 'HTML',
			'css'        => 'CSS',
			'scss'       => 'SCSS',
			'sass'       => 'Sass',
			'less'       => 'Less',
			'json'       => 'JSON',
			'xml'        => 'XML',
			'yaml'       => 'YAML',
			'markdown'   => 'Markdown',
			'sql'        => 'SQL',
			'bash'       => 'Bash',
			'shell'      => 'Shell',
			'powershell' => 'PowerShell',
			'plaintext'  => 'Plain Text',
		);

		return $labels[ $language ] ?? ucfirst( $language );
	}

	/**
	 * Add type="module" attribute to script tags.
	 *
	 * @param string $tag    Script tag HTML.
	 * @param string $handle Script handle.
	 * @param string $src    Script source URL.
	 * @return string Modified script tag.
	 */
	public function add_module_type_attribute( $tag, $handle, $src ) {
		// List of script handles that should be loaded as modules.
		$module_handles = array(
			'syntax-highlight-nano-frontend',
			'syntax-highlight-nano-editor',
			'syntax-highlight-nano-editor-preview',
		);

		// Check if this is one of our module scripts.
		if ( in_array( $handle, $module_handles, true ) ) {
			// Replace the script tag to include type="module".
			$tag = str_replace( '<script ', '<script type="module" ', $tag );
		}

		return $tag;
	}
}

// Initialize plugin.
Plugin::get_instance();
