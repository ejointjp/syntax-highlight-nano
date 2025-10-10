<?php
/**
 * Plugin Name: Syntax Highlight Nano
 * Plugin URI: https://example.com/syntax-highlight-nano
 * Description: モダンなシンタックスハイライト機能をWordPress標準のcodeブロックに追加します
 * Version: 1.0.0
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

// Define plugin constants.
define( 'SYNTAX_HIGHLIGHT_NANO_VERSION', '1.0.0' );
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
	}

	/**
	 * Enqueue editor assets.
	 */
	public function enqueue_editor_assets() {
		// Editor JavaScript.
		wp_enqueue_script(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-hooks' ),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// Editor styles.
		wp_enqueue_style(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/css/editor-style.css',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION
		);
	}

	/**
	 * Enqueue frontend assets.
	 */
	public function enqueue_frontend_assets() {
		// Check if the current post has code blocks.
		if ( ! $this->has_code_block() ) {
			return;
		}

		// Prism.js core (CDN).
		wp_enqueue_script(
			'prismjs-core',
			'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/prism.min.js',
			array(),
			'1.29.0',
			true
		);

		// Prism.js autoloader plugin (CDN).
		wp_enqueue_script(
			'prismjs-autoloader',
			'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/autoloader/prism-autoloader.min.js',
			array( 'prismjs-core' ),
			'1.29.0',
			true
		);

		// Prism.js line numbers plugin (CDN).
		wp_enqueue_script(
			'prismjs-line-numbers',
			'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/line-numbers/prism-line-numbers.min.js',
			array( 'prismjs-core' ),
			'1.29.0',
			true
		);

		// Frontend JavaScript.
		wp_enqueue_script(
			'syntax-highlight-nano-frontend',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/frontend.js',
			array( 'prismjs-core', 'prismjs-autoloader', 'prismjs-line-numbers' ),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// Prism.js line numbers style (CDN).
		wp_enqueue_style(
			'prismjs-line-numbers',
			'https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/plugins/line-numbers/prism-line-numbers.min.css',
			array(),
			'1.29.0'
		);

		// Frontend styles (includes custom theme with dark mode support).
		wp_enqueue_style(
			'syntax-highlight-nano-frontend',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/css/frontend-style.css',
			array( 'prismjs-line-numbers' ),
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
	 * Detect programming language from code.
	 *
	 * @param string $code Code content.
	 * @return string
	 */
	private function detect_language( $code ) {
		$code_trimmed = trim( $code );

		// PHP.
		if ( preg_match( '/^<\?php/', $code_trimmed ) ) {
			return 'php';
		}

		// JavaScript/JSX.
		if ( preg_match( '/\b(import|export|const|let|var|function|class|=>|async|await)\b/', $code_trimmed ) ) {
			if ( preg_match( '/<[A-Z][a-zA-Z0-9]*/', $code_trimmed ) ) {
				return 'jsx';
			}
			return 'javascript';
		}

		// TypeScript/TSX.
		if ( preg_match( '/\b(interface|type|enum|namespace|declare|as)\b/', $code_trimmed ) ) {
			if ( preg_match( '/<[A-Z][a-zA-Z0-9]*/', $code_trimmed ) ) {
				return 'tsx';
			}
			return 'typescript';
		}

		// CSS/SCSS.
		if ( preg_match( '/^[\s]*[.#@][\w-]+\s*\{/', $code_trimmed ) || preg_match( '/\$[\w-]+\s*:/', $code_trimmed ) ) {
			if ( preg_match( '/\$[\w-]+\s*:|@mixin|@include/', $code_trimmed ) ) {
				return 'scss';
			}
			return 'css';
		}

		// HTML.
		if ( preg_match( '/^<!DOCTYPE html>|^<html|^<div|^<section|^<article/i', $code_trimmed ) ) {
			return 'html';
		}

		// Python.
		if ( preg_match( '/\b(def|class|import|from|if __name__|print)\b/', $code_trimmed ) ) {
			return 'python';
		}

		// Ruby.
		if ( preg_match( '/\b(def|class|module|require|end|puts)\b/', $code_trimmed ) ) {
			return 'ruby';
		}

		// JSON.
		if ( preg_match( '/^\s*[\[{]/', $code_trimmed ) && json_decode( $code_trimmed ) !== null ) {
			return 'json';
		}

		// SQL.
		if ( preg_match( '/\b(SELECT|INSERT|UPDATE|DELETE|CREATE|ALTER|DROP)\b/i', $code_trimmed ) ) {
			return 'sql';
		}

		// Bash/Shell.
		if ( preg_match( '/^#!\/bin\/(bash|sh)|^\s*(echo|cd|ls|mkdir|grep|awk|sed)\b/', $code_trimmed ) ) {
			return 'bash';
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
}

// Initialize plugin.
Plugin::get_instance();
