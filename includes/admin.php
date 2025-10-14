<?php
/**
 * Syntax Highlight Nano 管理画面機能
 *
 * @package SyntaxHighlightNano
 */

namespace SyntaxHighlightNano;

// 直接アクセスされた場合は終了
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 管理画面クラス
 */
class Admin {
	/**
	 * 管理画面にメニューページを追加する
	 *
	 * WordPressの管理画面に「Syntax Highlight Nano」の設定ページを追加します。
	 * このページでは、プラグインのデフォルト設定を管理できます。
	 */
	public function add_admin_menu() {
		add_options_page(
			'Syntax Highlight Nano',
			'Syntax Highlight Nano',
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
			__( 'Default Settings', 'syntax-highlight-nano' ),
			array( $this, 'settings_section_callback' ),
			'syntax-highlight-nano-settings'
		);

		// テーマ設定フィールド
		add_settings_field(
			'default_theme',
			__( 'Theme', 'syntax-highlight-nano' ),
			array( $this, 'theme_field_callback' ),
			'syntax-highlight-nano-settings',
			'syntax_highlight_nano_defaults'
		);

		// プログラミング言語設定フィールド
		add_settings_field(
			'default_language',
			__( 'Default Language', 'syntax-highlight-nano' ),
			array( $this, 'language_field_callback' ),
			'syntax-highlight-nano-settings',
			'syntax_highlight_nano_defaults'
		);

		// ヘッダー表示設定フィールド
		add_settings_field(
			'default_show_header',
			__( 'Header Settings', 'syntax-highlight-nano' ),
			array( $this, 'show_header_field_callback' ),
			'syntax-highlight-nano-settings',
			'syntax_highlight_nano_defaults'
		);

		// 行番号表示設定フィールド
		add_settings_field(
			'default_show_line_numbers',
			__( 'Line Numbers Settings', 'syntax-highlight-nano' ),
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

		// 管理画面用のJavaScript
		wp_enqueue_script(
			'syntax-highlight-nano-admin',
			SYNTAX_HIGHLIGHT_NANO_URL . 'dist/admin.js',
			array(),
			SYNTAX_HIGHLIGHT_NANO_VERSION,
			true
		);

		// JavaScriptの翻訳を設定
		wp_set_script_translations(
			'syntax-highlight-nano-admin',
			'syntax-highlight-nano',
			SYNTAX_HIGHLIGHT_NANO_PATH . 'languages'
		);

		// AJAX用の設定をJavaScriptに渡す
		wp_localize_script(
			'syntax-highlight-nano-admin',
			'syntaxHighlightNanoAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'reset_syntax_highlight_nano_settings' ),
				'strings' => array(
					'confirmReset' => __( 'This will reset all settings to defaults. This action cannot be undone. Continue?', 'syntax-highlight-nano' ),
					'resetSuccess' => __( 'Settings have been reset successfully.', 'syntax-highlight-nano' ),
					'resetError'   => __( 'Failed to reset settings.', 'syntax-highlight-nano' ),
				),
			)
		);

		// テーマ変更時のプレビュー更新用JavaScript
		wp_add_inline_script(
			'syntax-highlight-nano-admin',
			'
			document.addEventListener("DOMContentLoaded", function() {
				const themeSelect = document.getElementById("default_theme");
				if (themeSelect) {
					themeSelect.addEventListener("change", function() {
						updatePreviewTheme(this.value);
					});
				}
			});

			function updatePreviewTheme(themeName) {
				const previewPre = document.querySelector(".preview-container pre");
				if (previewPre) {
					previewPre.setAttribute("data-theme", themeName);
					
					// 既存のテーマCSSを削除
					const existingThemeLink = document.querySelector("link[data-preview-theme]");
					if (existingThemeLink) {
						existingThemeLink.remove();
					}
					
					// 新しいテーマCSSを読み込み
					const link = document.createElement("link");
					link.rel = "stylesheet";
					link.href = "https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.11.1/styles/" + themeName + ".min.css";
					link.setAttribute("data-preview-theme", themeName);
					document.head.appendChild(link);
				}
			}
			'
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


				<form method="post" action="options.php">
					<?php
					settings_fields( 'syntax_highlight_nano_settings' );
					do_settings_sections( 'syntax-highlight-nano-settings' );
					submit_button();
					?>
				</form>

				<div class="admin-reset">
					<h3><?php esc_html_e( 'Reset Settings', 'syntax-highlight-nano' ); ?></h3>
					<p class="description">
						<?php esc_html_e( 'Reset all settings to default values. This action cannot be undone.', 'syntax-highlight-nano' ); ?>
					</p>
					<p>
						<button type="button" id="reset-settings" class="button button-secondary">
							<?php esc_html_e( 'Reset Settings', 'syntax-highlight-nano' ); ?>
						</button>
					</p>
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
		echo '<p>' . esc_html( __( 'Manage the default options used when creating new code blocks.', 'syntax-highlight-nano' ) ) . '</p>';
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

		// optgroupを使ってカテゴリ分け
		foreach ( $themes as $group_key => $group_data ) {
			echo '<optgroup label="' . esc_attr( $group_data['label'] ) . '">';
			foreach ( $group_data['options'] as $value => $label ) {
				$selected = selected( $options['default_theme'], $value, false );
				echo '<option value="' . esc_attr( $value ) . '"' . esc_attr( $selected ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</optgroup>';
		}

		echo '</select>';
		echo '<p class="description">' . esc_html( __( 'Select the syntax highlighting theme applied to all code blocks. This cannot be changed per block.', 'syntax-highlight-nano' ) ) . '</p>';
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
			echo '<option value="' . esc_attr( $value ) . '"' . esc_attr( $selected ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		echo '<p class="description">' . esc_html( __( 'Select the default programming language for new code blocks. Choose "Auto Detect" to detect language from code automatically.', 'syntax-highlight-nano' ) ) . '</p>';
	}

	/**
	 * ヘッダー表示設定フィールドのコールバック関数
	 *
	 * ヘッダー表示のチェックボックスを表示します。
	 */
	public function show_header_field_callback() {
		$options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		$checked = checked( $options['default_show_header'], true, false );

		echo '<input type="checkbox" name="syntax_highlight_nano_options[default_show_header]" id="default_show_header" value="1"' . esc_attr( $checked ) . ' />';
		echo '<label for="default_show_header">' . esc_html( __( 'Show header by Default', 'syntax-highlight-nano' ) ) . '</label>';
		echo '<p class="description">' . esc_html( __( 'Display the filename or language name above the code block.', 'syntax-highlight-nano' ) ) . '</p>';
	}

	/**
	 * 行番号表示設定フィールドのコールバック関数
	 *
	 * 行番号表示のチェックボックスを表示します。
	 */
	public function show_line_numbers_field_callback() {
		$options = get_option( 'syntax_highlight_nano_options', $this->get_default_options() );
		$checked = checked( $options['default_show_line_numbers'], true, false );

		echo '<input type="checkbox" name="syntax_highlight_nano_options[default_show_line_numbers]" id="default_show_line_numbers" value="1"' . esc_attr( $checked ) . ' />';
		echo '<label for="default_show_line_numbers">' . esc_html( __( 'Show line numbers by Default', 'syntax-highlight-nano' ) ) . '</label>';
		echo '<p class="description">' . esc_html( __( 'Display line numbers on the left side of the code block.', 'syntax-highlight-nano' ) ) . '</p>';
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

		// テーマの検証 - ネストされた配列から全テーマキーを取得
		$themes_grouped = $this->get_available_themes();
		$all_themes     = array();
		foreach ( $themes_grouped as $group ) {
			$all_themes = array_merge( $all_themes, array_keys( $group['options'] ) );
		}
		$validated['default_theme'] = isset( $input['default_theme'] ) && in_array( $input['default_theme'], $all_themes, true )
			? sanitize_text_field( $input['default_theme'] )
			: 'default';

		// プログラミング言語の検証
		$languages                     = array_keys( $this->get_available_languages() );
		$validated['default_language'] = isset( $input['default_language'] ) && in_array( $input['default_language'], $languages, true )
			? sanitize_text_field( $input['default_language'] )
			: 'auto';

		// ヘッダー表示の検証（チェックボックスがチェックされていない場合はfalse）
		$validated['default_show_header'] = isset( $input['default_show_header'] ) && '1' === $input['default_show_header'];

		// 行番号表示の検証（チェックボックスがチェックされていない場合はfalse）
		$validated['default_show_line_numbers'] = isset( $input['default_show_line_numbers'] ) && '1' === $input['default_show_line_numbers'];

		// 設定保存時にキャッシュをクリア
		$this->clear_cache();

		return $validated;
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
			wp_die( esc_html( __( 'You do not have permission.', 'syntax-highlight-nano' ) ) );
		}

		// Verify nonce
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'reset_syntax_highlight_nano_settings' ) ) {
			wp_die( esc_html( __( 'Security check failed.', 'syntax-highlight-nano' ) ) );
		}

		// 設定をデフォルト値にリセット
		$default_options = $this->get_default_options();
		update_option( 'syntax_highlight_nano_options', $default_options );

		// キャッシュをクリア
		$this->clear_cache();

		// 成功レスポンスを返す
		wp_send_json_success(
			array(
				'message' => __( 'Settings have been reset successfully.', 'syntax-highlight-nano' ),
				'options'  => $default_options,
			)
		);
	}

	/**
	 * デフォルト設定値を取得する
	 *
	 * プラグインの初期設定値を返します。
	 *
	 * @return array デフォルト設定値の配列
	 */
	public function get_default_options() {
		return array(
			'default_theme'             => 'default',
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
		// キャッシュキー
		$cache_key = 'syntax_highlight_nano_themes_' . get_locale();

		// キャッシュから取得を試行
		$cached_themes = get_transient( $cache_key );
		if ( false !== $cached_themes ) {
			return $cached_themes;
		}

		// 人気の高いテーマ（メインカテゴリ）
		$popular_themes = array(
			'default' => 'Default',
			'github' => 'GitHub',
			'github-dark' => 'GitHub Dark',
			'monokai' => 'Monokai',
			'darcula' => 'Darcula',
			'atom-one-dark' => 'Atom One Dark',
			'atom-one-light' => 'Atom One Light',
			'vs' => 'Visual Studio',
			'vs2015' => 'Visual Studio 2015',
			'xcode' => 'Xcode',
			'nord' => 'Nord',
			'night-owl' => 'Night Owl',
			'tokyo-night-dark' => 'Tokyo Night Dark',
			'tokyo-night-light' => 'Tokyo Night Light',
		);

		// その他のテーマ（その他カテゴリ）
		$other_themes = array(
			'dark' => 'Dark',
			'github-dark-dimmed' => 'GitHub Dark Dimmed',
			'a11y-dark' => 'A11y Dark',
			'a11y-light' => 'A11y Light',
			'agate' => 'Agate',
			'an-old-hope' => 'An Old Hope',
			'androidstudio' => 'Android Studio',
			'arduino-light' => 'Arduino Light',
			'arta' => 'Arta',
			'ascetic' => 'Ascetic',
			'brown-paper' => 'Brown Paper',
			'codepen-embed' => 'CodePen Embed',
			'color-brewer' => 'Color Brewer',
			'docco' => 'Docco',
			'far' => 'Far',
			'felipec' => 'Felipec',
			'foundation' => 'Foundation',
			'gml' => 'GML',
			'googlecode' => 'Google Code',
			'gradient-dark' => 'Gradient Dark',
			'gradient-light' => 'Gradient Light',
			'grayscale' => 'Grayscale',
			'hybrid' => 'Hybrid',
			'idea' => 'IntelliJ IDEA',
			'intellij-light' => 'IntelliJ Light',
			'ir-black' => 'IR Black',
			'isbl-editor-dark' => 'ISBL Editor Dark',
			'isbl-editor-light' => 'ISBL Editor Light',
			'kimbie-dark' => 'Kimbie Dark',
			'kimbie-light' => 'Kimbie Light',
			'lioshi' => 'Lioshi',
			'magula' => 'Magula',
			'mono-blue' => 'Mono Blue',
			'monokai-sublime' => 'Monokai Sublime',
			'nnfx-dark' => 'NNFX Dark',
			'nnfx-light' => 'NNFX Light',
			'obsidian' => 'Obsidian',
			'panda-syntax-dark' => 'Panda Syntax Dark',
			'panda-syntax-light' => 'Panda Syntax Light',
			'paraiso-dark' => 'Paraiso Dark',
			'paraiso-light' => 'Paraiso Light',
			'pojoaque' => 'Pojoaque',
			'purebasic' => 'PureBasic',
			'qtcreator-dark' => 'Qt Creator Dark',
			'qtcreator-light' => 'Qt Creator Light',
			'rainbow' => 'Rainbow',
			'routeros' => 'RouterOS',
			'school-book' => 'School Book',
			'shades-of-purple' => 'Shades of Purple',
			'srcery' => 'Srcery',
			'stackoverflow-dark' => 'Stack Overflow Dark',
			'stackoverflow-light' => 'Stack Overflow Light',
			'sunburst' => 'Sunburst',
			'tomorrow-night-blue' => 'Tomorrow Night Blue',
			'tomorrow-night-bright' => 'Tomorrow Night Bright',
			'xt256' => 'XT256',
		);

		// optgroup用の構造でテーマを返す
		$themes = array(
			'popular' => array(
				'label' => __( 'Popular Themes', 'syntax-highlight-nano' ),
				'options' => $popular_themes,
			),
			'others' => array(
				'label' => __( 'Other Themes', 'syntax-highlight-nano' ),
				'options' => $other_themes,
			),
		);

		// キャッシュに保存（24時間）
		set_transient( $cache_key, $themes, DAY_IN_SECONDS );

		return $themes;
	}

	/**
	 * 利用可能なプログラミング言語のリストを取得する
	 *
	 * highlight.jsでサポートされているプログラミング言語のリストを返します。
	 *
	 * @return array プログラミング言語の配列（値 => ラベル）
	 */
	public function get_available_languages() {
		// キャッシュキー
		$cache_key = 'syntax_highlight_nano_languages_' . get_locale();

		// キャッシュから取得を試行
		$cached_languages = get_transient( $cache_key );
		if ( false !== $cached_languages ) {
			return $cached_languages;
		}

		$languages = array(
			'auto'       => __( 'Auto Detect', 'syntax-highlight-nano' ),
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

		// キャッシュに保存（24時間）
		set_transient( $cache_key, $languages, DAY_IN_SECONDS );

		return $languages;
	}

	/**
	 * キャッシュをクリアする
	 *
	 * テーマと言語リストのキャッシュを削除します。
	 * プラグインの更新時や設定変更時に呼び出されます。
	 */
	public function clear_cache() {
		$locales = array( get_locale() );

		// マルチサイトの場合、すべての言語をクリア
		if ( is_multisite() ) {
			$locales = array_unique( array_merge( $locales, get_available_languages() ) );
		}

		foreach ( $locales as $locale ) {
			delete_transient( 'syntax_highlight_nano_themes_' . $locale );
			delete_transient( 'syntax_highlight_nano_languages_' . $locale );
		}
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
	public function get_language_label( $language ) {
		// 利用可能な言語リストから取得
		$labels = $this->get_available_languages();

		// autoの場合は空文字を返す（自動検出の場合はフロントエンドで更新される）
		if ( 'auto' === $language ) {
			return '';
		}

		// マッピングにあればそれを返す、なければ最初の文字を大文字に変換
		return isset( $labels[ $language ] ) ? $labels[ $language ] : ucfirst( $language );
	}

	/**
	 * 言語ラベル配列を取得する（JavaScript用）
	 *
	 * JavaScriptに渡すための言語ラベル配列を返します。
	 * これにより、PHPとJavaScriptで言語ラベルを統一できます。
	 *
	 * @return array 言語ラベル配列（言語コード => 表示ラベル）
	 */
	public function get_language_labels_array() {
		// 利用可能な言語リストから取得
		$labels = $this->get_available_languages();

		// autoの場合は空文字に変更（JavaScript用）
		$labels['auto'] = '';

		return $labels;
	}
}
