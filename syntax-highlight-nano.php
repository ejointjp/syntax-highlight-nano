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
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_reset_syntax_highlight_nano_settings', array( $this, 'ajax_reset_settings' ) );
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

		// デフォルト設定をJavaScriptに渡す
		$default_options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		wp_localize_script(
			'syntax-highlight-nano-editor',
			'syntaxHighlightNanoDefaults',
			$default_options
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

		// デフォルト設定を取得
		$default_options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );

		// カスタム属性を取得（デフォルト値を設定）
		$language    = $attrs['language'] ?? $default_options['default_language'];        // プログラミング言語
		$filename    = $attrs['filename'] ?? '';        // ファイル名
		$show_header = isset( $attrs['showHeader'] ) ? $attrs['showHeader'] : $default_options['default_show_header'];    // ヘッダー表示フラグ
		$show_lines  = isset( $attrs['showLineNumbers'] ) ? $attrs['showLineNumbers'] : $default_options['default_show_line_numbers']; // 行番号表示フラグ
		$theme       = $attrs['theme'] ?? $default_options['default_theme']; // テーマ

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

	/**
	 * 管理画面にメニューページを追加する
	 *
	 * WordPressの管理画面に「Syntax Highlight Nano」の設定ページを追加します。
	 * このページでは、プラグインのデフォルト設定を管理できます。
	 */
	public function add_admin_menu() {
		add_options_page(
			__( 'Syntax Highlight Nano 設定', 'syntax-highlight-nano' ),
			__( 'Syntax Highlight Nano', 'syntax-highlight-nano' ),
			'manage_options',
			'syntax-highlight-nano-settings',
			array( $this, 'admin_page' )
		);
	}

	/**
	 * 設定を登録する
	 *
	 * WordPressの設定APIを使用して、プラグインの設定項目を登録します。
	 * 各設定項目のデフォルト値とバリデーション関数を定義します。
	 */
	public function register_settings() {
		// 設定グループを登録
		register_setting(
			'syntax_highlight_nano_settings',
			'syntax_highlight_nano_options',
			array( $this, 'validate_settings' )
		);

		// 設定セクションを追加
		add_settings_section(
			'syntax_highlight_nano_defaults',
			__( 'デフォルト設定', 'syntax-highlight-nano' ),
			array( $this, 'settings_section_callback' ),
			'syntax-highlight-nano-settings'
		);

		// テーマ設定フィールド
		add_settings_field(
			'default_theme',
			__( 'デフォルトテーマ', 'syntax-highlight-nano' ),
			array( $this, 'theme_field_callback' ),
			'syntax-highlight-nano-settings',
			'syntax_highlight_nano_defaults'
		);

		// プログラミング言語設定フィールド
		add_settings_field(
			'default_language',
			__( 'デフォルトプログラミング言語', 'syntax-highlight-nano' ),
			array( $this, 'language_field_callback' ),
			'syntax-highlight-nano-settings',
			'syntax_highlight_nano_defaults'
		);

		// ヘッダー表示設定フィールド
		add_settings_field(
			'default_show_header',
			__( 'デフォルトヘッダー表示', 'syntax-highlight-nano' ),
			array( $this, 'show_header_field_callback' ),
			'syntax-highlight-nano-settings',
			'syntax_highlight_nano_defaults'
		);

		// 行番号表示設定フィールド
		add_settings_field(
			'default_show_line_numbers',
			__( 'デフォルト行番号表示', 'syntax-highlight-nano' ),
			array( $this, 'show_line_numbers_field_callback' ),
			'syntax-highlight-nano-settings',
			'syntax_highlight_nano_defaults'
		);
	}

	/**
	 * 管理画面のアセットを読み込む
	 *
	 * 設定ページでのみ使用するCSSとJavaScriptを読み込みます。
	 * 設定ページのスタイリングとインタラクションを提供します。
	 *
	 * @param string $hook 現在の管理画面のフック名
	 */
	public function enqueue_admin_assets( $hook ) {
		// 設定ページでのみアセットを読み込む
		if ( 'settings_page_syntax-highlight-nano-settings' !== $hook ) {
			return;
		}

		// 管理画面用のCSS
		wp_enqueue_style(
			'syntax-highlight-nano-admin',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/syntax-highlight-nano.css',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION
		);

		// 管理画面用のJavaScript
		wp_enqueue_script(
			'syntax-highlight-nano-admin',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/admin.js',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// AJAX用の設定をJavaScriptに渡す
		wp_localize_script(
			'syntax-highlight-nano-admin',
			'syntaxHighlightNanoAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'reset_syntax_highlight_nano_settings' ),
				'strings' => array(
					'confirmReset' => __( 'すべての設定をデフォルト値に戻します。この操作は取り消せません。続行しますか？', 'syntax-highlight-nano' ),
					'resetSuccess' => __( '設定が正常に初期化されました。', 'syntax-highlight-nano' ),
					'resetError'   => __( '設定の初期化に失敗しました。', 'syntax-highlight-nano' ),
				),
			)
		);
	}

	/**
	 * 管理画面のページを表示する
	 *
	 * 設定ページのHTMLを出力します。
	 * フォームの送信処理と設定の保存機能を含みます。
	 */
	public function admin_page() {
		// 設定を取得
		$options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			
			<?php settings_errors( 'syntax_highlight_nano_settings' ); ?>
			
			<div class="syntax-highlight-nano-admin">
				<div class="admin-header">
					<h2><?php _e( 'デフォルト設定', 'syntax-highlight-nano' ); ?></h2>
					<p class="description">
						<?php _e( '新しいコードブロックを作成する際のデフォルト設定を変更できます。各ブロックでは個別に設定を上書きすることも可能です。', 'syntax-highlight-nano' ); ?>
					</p>
				</div>

				<form method="post" action="options.php">
					<?php
					settings_fields( 'syntax_highlight_nano_settings' );
					do_settings_sections( 'syntax-highlight-nano-settings' );
					submit_button();
					?>
				</form>

				<div class="admin-reset">
					<h3><?php _e( '設定の初期化', 'syntax-highlight-nano' ); ?></h3>
					<p class="description">
						<?php _e( 'すべての設定をデフォルト値に戻します。この操作は取り消せません。', 'syntax-highlight-nano' ); ?>
					</p>
					<button type="button" id="reset-settings" class="button button-secondary">
						<?php _e( '設定を初期化', 'syntax-highlight-nano' ); ?>
					</button>
				</div>

				<div class="admin-preview">
					<h3><?php _e( 'プレビュー', 'syntax-highlight-nano' ); ?></h3>
					<p class="description">
						<?php _e( '現在の設定でコードブロックがどのように表示されるかを確認できます。', 'syntax-highlight-nano' ); ?>
					</p>
					<div class="preview-container">
						<pre class="wp-block-code syntax-highlight-nano <?php echo $options['default_show_line_numbers'] ? 'has-line-numbers' : ''; ?> <?php echo $options['default_show_header'] ? 'has-header' : ''; ?>"
							data-header="<?php echo esc_attr( $this->get_language_label( $options['default_language'] ) ); ?>"
							data-theme="<?php echo esc_attr( $options['default_theme'] ); ?>">
							<code class="language-<?php echo esc_attr( $options['default_language'] ); ?>"><?php echo esc_html( 'console.log("Hello, World!");' ); ?></code>
						</pre>
					</div>
				</div>

				<div class="admin-debug">
					<h3><?php _e( '現在の設定値（デバッグ用）', 'syntax-highlight-nano' ); ?></h3>
					<p class="description">
						<?php _e( '現在保存されている設定値を確認できます。', 'syntax-highlight-nano' ); ?>
					</p>
					<pre style="background: #f1f1f1; padding: 10px; border-radius: 4px; font-size: 12px;"><?php echo esc_html( print_r( $options, true ) ); ?></pre>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * 設定セクションのコールバック関数
	 *
	 * 設定セクションの説明文を表示します。
	 */
	public function settings_section_callback() {
		echo '<p>' . __( '新しいコードブロックを作成する際に使用されるデフォルト設定を管理します。', 'syntax-highlight-nano' ) . '</p>';
	}

	/**
	 * テーマ設定フィールドのコールバック関数
	 *
	 * テーマ選択のドロップダウンメニューを表示します。
	 */
	public function theme_field_callback() {
		$options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		$themes  = $this->get_available_themes();

		echo '<select name="syntax_highlight_nano_options[default_theme]" id="default_theme">';
		foreach ( $themes as $value => $label ) {
			$selected = selected( $options['default_theme'], $value, false );
			echo '<option value="' . esc_attr( $value ) . '"' . $selected . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . __( 'シンタックスハイライトのデフォルトテーマを選択します。', 'syntax-highlight-nano' ) . '</p>';
	}

	/**
	 * プログラミング言語設定フィールドのコールバック関数
	 *
	 * プログラミング言語選択のドロップダウンメニューを表示します。
	 */
	public function language_field_callback() {
		$options   = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		$languages = $this->get_available_languages();

		echo '<select name="syntax_highlight_nano_options[default_language]" id="default_language">';
		foreach ( $languages as $value => $label ) {
			$selected = selected( $options['default_language'], $value, false );
			echo '<option value="' . esc_attr( $value ) . '"' . $selected . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . __( '新しいコードブロックのデフォルトプログラミング言語を選択します。「自動検出」を選択すると、コードの内容から自動的に言語を判定します。', 'syntax-highlight-nano' ) . '</p>';
	}

	/**
	 * ヘッダー表示設定フィールドのコールバック関数
	 *
	 * ヘッダー表示のチェックボックスを表示します。
	 */
	public function show_header_field_callback() {
		$options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		$checked = checked( $options['default_show_header'], true, false );

		echo '<input type="checkbox" name="syntax_highlight_nano_options[default_show_header]" id="default_show_header" value="1"' . $checked . ' />';
		echo '<label for="default_show_header">' . __( 'ヘッダーを表示する', 'syntax-highlight-nano' ) . '</label>';
		echo '<p class="description">' . __( 'ファイル名または言語名をコードブロックの上部に表示します。', 'syntax-highlight-nano' ) . '</p>';
	}

	/**
	 * 行番号表示設定フィールドのコールバック関数
	 *
	 * 行番号表示のチェックボックスを表示します。
	 */
	public function show_line_numbers_field_callback() {
		$options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		$checked = checked( $options['default_show_line_numbers'], true, false );

		echo '<input type="checkbox" name="syntax_highlight_nano_options[default_show_line_numbers]" id="default_show_line_numbers" value="1"' . $checked . ' />';
		echo '<label for="default_show_line_numbers">' . __( '行番号を表示する', 'syntax-highlight-nano' ) . '</label>';
		echo '<p class="description">' . __( 'コードブロックの左側に行番号を表示します。', 'syntax-highlight-nano' ) . '</p>';
	}

	/**
	 * 設定のバリデーション関数
	 *
	 * フォームから送信された設定値を検証し、安全な値に変換します。
	 *
	 * @param array $input フォームから送信された設定値
	 * @return array 検証済みの設定値
	 */
	public function validate_settings( $input ) {
		$validated = array();

		// テーマの検証
		$themes                     = array_keys( $this->get_available_themes() );
		$validated['default_theme'] = isset( $input['default_theme'] ) && in_array( $input['default_theme'], $themes, true )
			? sanitize_text_field( $input['default_theme'] )
			: 'github-dark';

		// プログラミング言語の検証
		$languages                     = array_keys( $this->get_available_languages() );
		$validated['default_language'] = isset( $input['default_language'] ) && in_array( $input['default_language'], $languages, true )
			? sanitize_text_field( $input['default_language'] )
			: 'auto';

		// ヘッダー表示の検証（チェックボックスがチェックされていない場合はfalse）
		$validated['default_show_header'] = isset( $input['default_show_header'] ) && $input['default_show_header'] === '1';

		// 行番号表示の検証（チェックボックスがチェックされていない場合はfalse）
		$validated['default_show_line_numbers'] = isset( $input['default_show_line_numbers'] ) && $input['default_show_line_numbers'] === '1';

		// 設定保存成功メッセージを追加
		add_settings_error(
			'syntax_highlight_nano_settings',
			'settings_updated',
			__( '設定が正常に保存されました。', 'syntax-highlight-nano' ),
			'updated'
		);

		return $validated;
	}

	/**
	 * デフォルト設定値を取得する
	 *
	 * プラグインの初期設定値を返します。
	 *
	 * @return array デフォルト設定値の配列
	 */
	private function get_default_options() {
		return array(
			'default_theme'             => 'github-dark',
			'default_language'          => 'auto',
			'default_show_header'       => true,
			'default_show_line_numbers' => false,
		);
	}

	/**
	 * 利用可能なテーマのリストを取得する
	 *
	 * highlight.jsでサポートされているテーマのリストを返します。
	 *
	 * @return array テーマの配列（値 => ラベル）
	 */
	private function get_available_themes() {
		return array(
			'github-dark'     => __( 'GitHub Dark', 'syntax-highlight-nano' ),
			'github'          => __( 'GitHub', 'syntax-highlight-nano' ),
			'vs2015'          => __( 'VS Code Dark', 'syntax-highlight-nano' ),
			'monokai'         => __( 'Monokai', 'syntax-highlight-nano' ),
			'solarized-dark'  => __( 'Solarized Dark', 'syntax-highlight-nano' ),
			'solarized-light' => __( 'Solarized Light', 'syntax-highlight-nano' ),
			'atom-one-dark'   => __( 'Atom Dark', 'syntax-highlight-nano' ),
			'atom-one-light'  => __( 'Atom Light', 'syntax-highlight-nano' ),
			'dracula'         => __( 'Dracula', 'syntax-highlight-nano' ),
			'tomorrow-night'  => __( 'Tomorrow Night', 'syntax-highlight-nano' ),
			'tomorrow'        => __( 'Tomorrow', 'syntax-highlight-nano' ),
			'agate'           => __( 'Agate', 'syntax-highlight-nano' ),
		);
	}

	/**
	 * 利用可能なプログラミング言語のリストを取得する
	 *
	 * highlight.jsでサポートされているプログラミング言語のリストを返します。
	 *
	 * @return array プログラミング言語の配列（値 => ラベル）
	 */
	private function get_available_languages() {
		return array(
			'auto'       => __( '自動検出', 'syntax-highlight-nano' ),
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
			'plaintext'  => __( 'Plain Text', 'syntax-highlight-nano' ),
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
	}

	/**
	 * AJAXで設定を初期化する
	 *
	 * 設定をデフォルト値にリセットします。
	 * 管理者権限が必要です。
	 */
	public function ajax_reset_settings() {
		// 管理者権限をチェック
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( '権限がありません。', 'syntax-highlight-nano' ) );
		}

		// 非ceトークンをチェック
		if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'reset_syntax_highlight_nano_settings' ) ) {
			wp_die( __( 'セキュリティチェックに失敗しました。', 'syntax-highlight-nano' ) );
		}

		// 設定をデフォルト値にリセット
		$default_options = $this->get_default_options();
		update_option( 'syntax_highlight_nano_options', $default_options );

		// 成功レスポンスを返す
		wp_send_json_success(
			array(
				'message' => __( '設定が正常に初期化されました。', 'syntax-highlight-nano' ),
				'options'  => $default_options,
			)
		);
	}
}

// プラグインを初期化
SyntaxHighlightNano::get_instance();
