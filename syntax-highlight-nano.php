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
		// エディタープレビュー用のスクリプト（highlight.jsを使用）
		wp_enqueue_script(
			'syntax-highlight-nano-editor-preview',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/editor-preview.js',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// エディター用のメインJavaScript（ブロックエディターの依存関係を含む）
		wp_enqueue_script(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-hooks', 'syntax-highlight-nano-editor-preview' ),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// エディター用のスタイル（フロントエンドと同じスタイルを適用）
		// WordPressの標準的な方法でエディター内でフロントエンドと同じスタイルを適用
		wp_enqueue_style(
			'syntax-highlight-nano-editor',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/css/frontend-style.css',
			array( 'wp-edit-blocks' ),
			SYNTAX_HIGHLIGHT_NANO_VERSION
		);

		// エディター専用のスタイルを追加（インラインCSS）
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
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/js/frontend.js',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// フロントエンド用のスタイル（highlight.jsのスタイルとカスタムテーマを含む）
		wp_enqueue_style(
			'syntax-highlight-nano-frontend',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/css/frontend-style.css',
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
		$auto_detect = $attrs['autoDetect'] ?? true;     // 自動言語検出フラグ

		// コードコンテンツを抽出（正規表現を使用）
		preg_match( '/<code[^>]*>(.*?)<\/code>/s', $block_content, $matches );
		if ( empty( $matches[1] ) ) {
			return $block_content;
		}

		// HTMLエンティティをデコードしてコードを取得
		$code = html_entity_decode( $matches[1], ENT_QUOTES | ENT_HTML5 );

		// 自動言語検出が有効で言語が指定されていない場合
		if ( $auto_detect && empty( $language ) ) {
			$language = $this->detect_language( $code );
		}

		// 言語が検出されない場合は'plaintext'を使用
		if ( empty( $language ) ) {
			$language = 'plaintext';
		}

		// CSSクラスを準備
		$classes = array( 'syntax-highlight-nano' );
		if ( $show_lines ) {
			$classes[] = 'has-line-numbers';
		}

		// HTML出力を構築
		$output = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '">';

		// ヘッダーが有効な場合は追加
		if ( $show_header ) {
			$header_text = ! empty( $filename ) ? $filename : $this->get_language_label( $language );
			$output     .= '<div class="syntax-highlight-nano-header">';
			$output     .= '<span class="syntax-highlight-nano-header-label">' . esc_html( $header_text ) . '</span>';
			$output     .= '</div>';
		}

		// コードブロックを追加
		$output .= '<pre>';
		$output .= '<code class="language-' . esc_attr( $language ) . '">';
		$output .= esc_html( $code );
		$output .= '</code></pre>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * highlight.phpライブラリを使用してコードからプログラミング言語を検出する
	 *
	 * @param string $code 検出対象のコードコンテンツ
	 * @return string 検出された言語コード（検出できない場合は'plaintext'）
	 */
	private function detect_language( $code ) {
		// highlight.phpライブラリを使用して言語検出を実行
		try {
			$highlighter = new \Highlight\Highlighter();
			$result      = $highlighter->highlightAuto( $code );

			// 検出された言語を取得
			$language = $result->language;

			// highlight.phpの言語名をプラグインの形式にマッピング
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
			// highlight.phpでエラーが発生した場合は手動検出にフォールバック
			return $this->detect_language_fallback( $code );
		}
	}

	/**
	 * フォールバック用の手動言語検出機能（元の検出方法）
	 *
	 * highlight.phpライブラリが使用できない場合や、
	 * 検出に失敗した場合に使用される手動の言語検出機能です。
	 * 正規表現パターンマッチングとスコアリングシステムを使用して、
	 * コードの特徴からプログラミング言語を判定します。
	 *
	 * @param string $code 検出対象のコードコンテンツ
	 * @return string 検出された言語コード（検出できない場合は'plaintext'）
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

		// マッピングに存在する場合は対応するラベルを返し、
		// 存在しない場合は言語コードの最初の文字を大文字にして返す
		return $labels[ $language ] ?? ucfirst( $language );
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
			'syntax-highlight-nano-editor-preview',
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
