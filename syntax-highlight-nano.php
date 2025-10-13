<?php
/**
 * Plugin Name: Syntax Highlight Nano
 * Plugin URI: https://wordpress.org/plugins/syntax-highlight-nano
 * Description: モダンなシンタックスハイライト機能をWordPress標準のcodeブロックに追加します
 * Version: 1.0.0
 * Author: Takashi Fujisaki
 * Author URI: https://yuiami.jp
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: syntax-highlight-nano
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package SyntaxHighlightNano
 *
 * This plugin uses highlight.js (BSD 3-Clause License)
 * Copyright (c) 2006, Ivan Sagalaev
 * https://github.com/highlightjs/highlight.js
 */

namespace SyntaxHighlightNano;

// 直接アクセスされた場合は終了
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// プラグインのバージョンを取得
if ( ! function_exists( 'get_file_data' ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
}
$plugin_data    = get_file_data( __FILE__, array( 'Version' => 'Version' ), 'plugin' );
$plugin_version = $plugin_data['Version'];

// プラグイン定数を定義
define( 'SYNTAX_HIGHLIGHT_NANO_VERSION', $plugin_version );
define( 'SYNTAX_HIGHLIGHT_NANO_FILE', __FILE__ );
define( 'SYNTAX_HIGHLIGHT_NANO_PATH', plugin_dir_path( __FILE__ ) );
define( 'SYNTAX_HIGHLIGHT_NANO_URL', plugin_dir_url( __FILE__ ) );

// クラスの自動読み込み
require_once SYNTAX_HIGHLIGHT_NANO_PATH . 'vendor/autoload.php';

class SyntaxHighlightNano {
	/**
	 * プラグインのインスタンス（シングルトンパターン用）
	 *
	 * @var SyntaxHighlightNano
	 */
	private static $instance = null;

	/**
	 * プラグインのインスタンスを取得する（シングルトンパターン）
	 *
	 * このメソッドは、プラグイン全体で一つのインスタンスのみを保証します。
	 * 初回呼び出し時に新しいインスタンスを作成し、以降は同じインスタンスを返します。
	 *
	 * @return SyntaxHighlightNano プラグインのインスタンス
	 */
	public static function get_instance() {
		// インスタンスがまだ作成されていない場合のみ新規作成
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * コンストラクタ（プライベート）
	 *
	 * シングルトンパターンのため、外部からの直接インスタンス化を防ぎます。
	 * プラグインの初期化処理を実行します。
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * プラグインの初期化処理
	 *
	 * WordPressのフックシステムを使用して、以下の処理を登録します：
	 * - ブロックエディター用のアセット読み込み
	 * - フロントエンド用のアセット読み込み
	 * - コードブロックのレンダリング処理
	 * - スクリプトタグにtype="module"属性を追加
	 */
	private function init() {
		// ブロックエディター用のアセットを登録
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );

		// フロントエンド用のアセットを登録
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );

		// コードブロックのレンダリング処理をフィルターに登録
		add_filter( 'render_block', array( $this, 'render_code_block' ), 10, 2 );

		// スクリプトタグにtype="module"属性を追加するフィルターを登録
		add_filter( 'script_loader_tag', array( $this, 'add_module_type_attribute' ), 10, 3 );
	}

	/**
	 * ブロックエディター用のアセットを読み込む
	 *
	 * WordPressのブロックエディター（Gutenberg）で使用するJavaScriptとCSSを読み込みます。
	 * エディター内でのコードブロックのプレビュー表示とスタイリングを行います。
	 */
	public function enqueue_editor_assets() {
		// エディター用のメインJavaScript（ブロックエディターの依存関係を含む）
		wp_enqueue_script(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-hooks' ),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// フロントエンドと同じスタイルをエディタにも適用
		wp_enqueue_style(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/syntax-highlight-nano.css',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION
		);
	}

	/**
	 * フロントエンド用のアセットを読み込む
	 *
	 * サイトの表示部分で使用するJavaScriptとCSSを読み込みます。
	 * コードブロックが含まれている投稿でのみアセットを読み込むことで、
	 * パフォーマンスを最適化しています。
	 */
	public function enqueue_frontend_assets() {
		// 現在の投稿にコードブロックが含まれているかチェック
		if ( ! $this->has_code_block() ) {
			return;
		}

		// フロントエンド用のJavaScript（highlight.jsとプラグインを含む）
		wp_enqueue_script(
			'syntax-highlight-nano-frontend',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/frontend.js',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// フロントエンド用のスタイル（highlight.jsのスタイルとカスタムテーマを含む）
		wp_enqueue_style(
			'syntax-highlight-nano-frontend',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/syntax-highlight-nano.css',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION
		);
	}

	/**
	 * 現在の投稿にコードブロックが含まれているかチェックする
	 *
	 * パフォーマンス最適化のため、コードブロックが含まれている投稿でのみ
	 * フロントエンドのアセットを読み込みます。
	 *
	 * @return bool コードブロックが含まれている場合はtrue、そうでなければfalse
	 */
	private function has_code_block() {
		// 単一の投稿ページでない場合はfalseを返す
		if ( ! is_singular() ) {
			return false;
		}

		// 現在の投稿オブジェクトを取得
		$post = get_post();
		if ( ! $post ) {
			return false;
		}

		// WordPressのhas_block関数を使用してcore/codeブロックの存在をチェック
		return has_block( 'core/code', $post );
	}

	/**
	 * コードブロックをシンタックスハイライト付きでレンダリングする
	 *
	 * WordPressのcore/codeブロックを検出し、シンタックスハイライト機能を追加します。
	 * 言語の自動検出、行番号表示、ヘッダー表示などの機能を提供します。
	 *
	 * @param string $block_content ブロックのコンテンツ
	 * @param array  $block ブロックのデータ（属性など）
	 * @return string レンダリングされたHTML
	 */
	public function render_code_block( $block_content, $block ) {
		// core/codeブロックのみを処理
		if ( 'core/code' !== $block['blockName'] ) {
			return $block_content;
		}

		// ブロックの属性を取得
		$attrs = $block['attrs'] ?? array();

		// カスタム属性を取得（デフォルト値を設定）
		$language    = $attrs['language'] ?? '';        // プログラミング言語
		$filename    = $attrs['filename'] ?? '';        // ファイル名
		$show_header = $attrs['showHeader'] ?? true;    // ヘッダー表示フラグ
		$show_lines  = $attrs['showLineNumbers'] ?? true; // 行番号表示フラグ
		$theme       = $attrs['theme'] ?? 'github-dark'; // テーマ

		// コードコンテンツを抽出（正規表現を使用）
		preg_match( '/<code[^>]*>(.*?)<\/code>/s', $block_content, $matches );
		if ( empty( $matches[1] ) ) {
			return $block_content;
		}

		// HTMLエンティティをデコードしてコードを取得
		$code = html_entity_decode( $matches[1], ENT_QUOTES | ENT_HTML5 );

		// フロントエンドのhighlight.jsで自動検出
		if ( empty( $language ) ) {
			$language = 'auto';
		}

		// CSSクラスを準備
		$classes = array( 'wp-block-code', 'syntax-highlight-nano' );
		if ( $show_lines ) {
			$classes[] = 'has-line-numbers';
		}
		if ( $show_header ) {
			$classes[] = 'has-header';
		}
		// ファイル名がある場合はhas-filenameクラスを追加
		if ( ! empty( $filename ) ) {
			$classes[] = 'has-filename';
		}

		// data属性を準備（:before疑似要素で使用）
		$data_attrs = array();
		if ( $show_header ) {
			$header_text  = ! empty( $filename ) ? $filename : $this->get_language_label( $language );
			$data_attrs[] = 'data-header="' . esc_attr( $header_text ) . '"';
		}
		$data_attrs[] = 'data-theme="' . esc_attr( $theme ) . '"';

		// HTML出力を構築（preタグに直接クラスを付与）
		$output = '<pre class="' . esc_attr( implode( ' ', $classes ) ) . '"';
		if ( ! empty( $data_attrs ) ) {
			$output .= ' ' . implode( ' ', $data_attrs );
		}
		$output .= '>';
		$output .= '<code class="language-' . esc_attr( $language ) . '">';
		$output .= esc_html( $code );
		$output .= '</code></pre>';

		return $output;
	}

	/**
	 * 言語コードから表示用のラベルを取得する
	 *
	 * プログラミング言語のコード（例：'javascript'）を
	 * ユーザーに表示するための読みやすいラベル（例：'JavaScript'）に変換します。
	 * ヘッダー表示やUIでの言語名表示に使用されます。
	 *
	 * @param string $language 言語コード
	 * @return string 表示用の言語ラベル
	 */
	private function get_language_label( $language ) {
		// 言語コードと表示ラベルのマッピング配列
		$labels = array(
			'auto'       => '', // 自動検出の場合はフロントエンドで更新される
			'bash'       => 'Bash',
			'c'          => 'C',
			'cpp'        => 'C++',
			'csharp'     => 'C#',
			'css'        => 'CSS',
			'go'         => 'Go',
			'html'       => 'HTML',
			'java'       => 'Java',
			'javascript' => 'JavaScript',
			'json'       => 'JSON',
			'jsx'        => 'JSX',
			'kotlin'     => 'Kotlin',
			'less'       => 'Less',
			'markdown'   => 'Markdown',
			'php'        => 'PHP',
			'plaintext'  => 'Plain Text',
			'powershell' => 'PowerShell',
			'python'     => 'Python',
			'ruby'       => 'Ruby',
			'rust'       => 'Rust',
			'sass'       => 'Sass',
			'scss'       => 'SCSS',
			'shell'      => 'Shell',
			'sql'        => 'SQL',
			'swift'      => 'Swift',
			'tsx'        => 'TSX',
			'typescript' => 'TypeScript',
			'xml'        => 'XML',
			'yaml'       => 'YAML',
		);

		// マッピングにあればそれを返す、なければ最初の文字を大文字に変換
		return isset( $labels[ $language ] ) ? $labels[ $language ] : ucfirst( $language );
	}

	/**
	 * スクリプトタグにtype="module"属性を追加する
	 *
	 * ES6モジュールとして動作するJavaScriptファイルに
	 * type="module"属性を自動的に追加します。
	 * これにより、モダンなJavaScriptのimport/export構文が使用できます。
	 *
	 * @param string $tag    スクリプトタグのHTML
	 * @param string $handle スクリプトのハンドル名
	 * @param string $src    スクリプトのソースURL
	 * @return string 修正されたスクリプトタグ
	 */
	public function add_module_type_attribute( $tag, $handle, $src ) {
		// モジュールとして読み込むべきスクリプトハンドルのリスト
		$module_handles = array(
			'syntax-highlight-nano-frontend',
			'syntax-highlight-nano-editor',
		);

		// このスクリプトがモジュールスクリプトかどうかをチェック
		if ( in_array( $handle, $module_handles, true ) ) {
			// スクリプトタグにtype="module"属性を追加
			$tag = str_replace( '<script ', '<script type="module" ', $tag );
		}

		return $tag;
	}
}

// プラグインを初期化
SyntaxHighlightNano::get_instance();
