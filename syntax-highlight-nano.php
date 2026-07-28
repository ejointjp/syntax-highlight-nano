<?php
/**
 * Plugin Name: Syntax Highlight Nano
 * Plugin URI: https://wordpress.org/plugins/syntax-highlight-nano
 * Description: Adds modern syntax highlighting to the core/code block with highlight.js
 * Version: 1.1.3
 * Author: Takashi Fujisaki
 * Author URI: https://yuiami.jp
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: syntax-highlight-nano
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package SyntaxHighlightNano
 *
 * This plugin uses highlight.js (BSD 3-Clause License)
 * Copyright (c) 2006, Ivan Sagalaev
 * https://github.com/highlightjs/highlight.js
 */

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
define( 'SYNANO_VERSION', $plugin_version );
define( 'SYNANO_FILE', __FILE__ );
define( 'SYNANO_PATH', plugin_dir_path( __FILE__ ) );
define( 'SYNANO_URL', plugin_dir_url( __FILE__ ) );

// 管理画面クラスを読み込み
require_once SYNANO_PATH . 'includes/admin.php';

/**
 * プラグイン本体。アセットの登録とcodeブロックのレンダリングを担当する
 */
class Synano {
	/**
	 * プラグインのインスタンス（シングルトンパターン用）
	 *
	 * @var Synano
	 */
	private static $instance = null;

	/**
	 * 管理画面クラスのインスタンス
	 *
	 * @var Synano_Admin
	 */
	private $admin;

	/**
	 * プラグインのインスタンスを取得する（シングルトンパターン）
	 *
	 * このメソッドは、プラグイン全体で一つのインスタンスのみを保証します。
	 * 初回呼び出し時に新しいインスタンスを作成し、以降は同じインスタンスを返します。
	 *
	 * @return Synano プラグインのインスタンス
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
		$this->migrate_legacy_options();

		// 管理画面クラスを初期化
		$this->admin = new Synano_Admin();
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
	 * - 管理画面の設定ページ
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

		// 管理画面の設定ページを登録
		add_action( 'admin_menu', array( $this->admin, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this->admin, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this->admin, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_synano_reset_settings', array( $this->admin, 'ajax_reset_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SYNANO_FILE ), array( $this, 'add_plugin_action_link' ) );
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
			'synano-editor',
			SYNANO_URL . 'build/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-hooks' ),
			SYNANO_VERSION,
			true
		);

		// JavaScriptの翻訳を設定
		wp_set_script_translations(
			'synano-editor',
			'syntax-highlight-nano',
			SYNANO_PATH . 'languages'
		);

		wp_enqueue_style(
			'synano-editor-extra',
			SYNANO_URL . 'build/editor.css',
			array(),
			SYNANO_VERSION
		);

		// デフォルト設定をJavaScriptに渡す
		$default_options = $this->admin->get_options();
		wp_localize_script(
			'synano-editor',
			'synanoDefaults',
			$default_options
		);

		// 言語ラベルをJavaScriptに渡す
		$language_labels = $this->admin->get_language_labels_array();
		wp_localize_script(
			'synano-editor',
			'synanoLanguageLabels',
			$language_labels
		);

		// 言語リストをJavaScriptに渡す（エディター用）
		$available_languages = $this->admin->get_available_languages();
		$language_options    = array();
		foreach ( $available_languages as $value => $label ) {
			$language_options[] = array(
				'label' => $label,
				'value' => $value,
			);
		}
		wp_localize_script(
			'synano-editor',
			'synanoLanguages',
			$language_options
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
			'synano-frontend',
			SYNANO_URL . 'build/frontend-app.js',
			array(),
			SYNANO_VERSION . '.' . filemtime( SYNANO_PATH . 'build/frontend-app.js' ),
			true
		);

		// JavaScriptの翻訳を設定
		wp_set_script_translations(
			'synano-frontend',
			'syntax-highlight-nano',
			SYNANO_PATH . 'languages'
		);

		// フロントエンド用のスタイル（highlight.jsのスタイルとカスタムテーマを含む）
		wp_enqueue_style(
			'synano-frontend',
			SYNANO_URL . 'build/frontend.css',
			array(),
			SYNANO_VERSION
		);

		// 設定されたテーマのCSSを読み込み（ローカルファイルを使用）
		$default_options = $this->admin->get_options();
		$theme           = $default_options['default_theme'];

		// ローカルのテーマCSSファイルを読み込み
		$theme_css_path = SYNANO_PATH . "build/themes/{$theme}.css";
		if ( file_exists( $theme_css_path ) ) {
			wp_enqueue_style(
				'synano-theme',
				SYNANO_URL . "build/themes/{$theme}.css",
				array( 'synano-frontend' ),
				SYNANO_VERSION
			);
		}

		// 言語ラベルをJavaScriptに渡す
		$language_labels = $this->admin->get_language_labels_array();
		wp_localize_script(
			'synano-frontend',
			'synanoLanguageLabels',
			$language_labels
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

		// デフォルト設定を取得
		$default_options = $this->admin->get_options();

		// カスタム属性を取得
		$language = $attrs['language'] ?? $default_options['default_language']; // プログラミング言語
		$filename = $attrs['filename'] ?? ''; // ファイル名

		// 重要: デフォルトは「新規作成時の初期値」のみ。
		// 既存ブロックではグローバル設定に引っ張られないよう、
		// 属性が存在しない場合は false を用いる（表示しない）。
		$show_header = array_key_exists( 'showHeader', $attrs ) ? (bool) $attrs['showHeader'] : false;
		$show_lines  = array_key_exists( 'showLineNumbers', $attrs ) ? (bool) $attrs['showLineNumbers'] : false;

		$theme = $default_options['default_theme']; // テーマ（設定画面の値のみ使用）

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
		$classes = array( 'wp-block-code', 'synano' );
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
			$header_text  = ! empty( $filename ) ? $filename : $this->admin->get_language_label( $language );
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
	public function add_module_type_attribute( $tag, $handle, $src ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- script_loader_tag フィルターのシグネチャを満たすため必要
		// モジュールとして読み込むべきスクリプトハンドルのリスト
		$module_handles = array(
			'synano-frontend',
			'synano-editor',
		);

		// このスクリプトがモジュールスクリプトかどうかをチェック
		if ( in_array( $handle, $module_handles, true ) ) {
			// スクリプトタグにtype="module"属性を追加
			$tag = str_replace( '<script ', '<script type="module" ', $tag );
		}

		return $tag;
	}

	/**
	 * プラグイン一覧画面に設定ページへのリンクを追加する
	 *
	 * @param array $links 既存のプラグインアクションリンク
	 * @return array 変更後のリンク
	 */
	public function add_plugin_action_link( $links ) {
		$settings_url  = admin_url( 'options-general.php?page=synano-settings' );
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $settings_url ),
			esc_html__( 'Settings', 'syntax-highlight-nano' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * 旧オプション・キャッシュをsynanoプレフィックスに移行
	 */
	private function migrate_legacy_options() {
		$legacy_option_name = 'syntax_highlight_nano_options';
		$new_option_name    = 'synano_options';

		$legacy_options = get_option( $legacy_option_name, null );
		$new_options    = get_option( $new_option_name, null );

		if ( false !== $legacy_options && ( false === $new_options || null === $new_options ) ) {
			update_option( $new_option_name, $legacy_options );
		}

		if ( false !== $legacy_options ) {
			delete_option( $legacy_option_name );
		}

		$legacy_transients = array(
			'syntax_highlight_nano_themes_' . get_locale(),
			'syntax_highlight_nano_languages_' . get_locale(),
		);

		foreach ( $legacy_transients as $transient ) {
			delete_transient( $transient );
		}
	}
}

// プラグインを初期化
Synano::get_instance();
