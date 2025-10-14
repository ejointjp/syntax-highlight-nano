<?php
/**
 * Syntax Highlight Nano Uninstaller
 *
 * アンインストール時に実行されるスクリプト
 * プラグインのオプションとキャッシュをデータベースから削除します
 *
 * @package SyntaxHighlightNano
 */

// WordPress経由でない場合は終了
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * シングルサイトまたはマルチサイトの各サイトのデータを削除
 */
function syntax_highlight_nano_uninstall_site() {
	// プラグインのオプションを削除
	delete_option( 'syntax_highlight_nano_options' );

	// 利用可能なすべてのロケールのキャッシュを削除
	$locales = array( 'en_US', 'ja' );

	// インストール済みの言語を取得
	if ( function_exists( 'get_available_languages' ) ) {
		$available_languages = get_available_languages();
		if ( is_array( $available_languages ) ) {
			$locales = array_merge( $locales, $available_languages );
		}
	}

	// 重複を削除
	$locales = array_unique( $locales );

	// 各ロケールのキャッシュを削除
	foreach ( $locales as $locale ) {
		delete_transient( 'syntax_highlight_nano_themes_' . $locale );
		delete_transient( 'syntax_highlight_nano_languages_' . $locale );
	}
}

/**
 * マルチサイトかどうかを判定して適切に削除
 */
if ( is_multisite() ) {
	// マルチサイトの場合、すべてのサイトでデータを削除
	global $wpdb;

	// すべてのブログIDを取得（WordPressの標準関数を使用）
	$blog_ids = get_sites( array( 'fields' => 'ids' ) );

	foreach ( $blog_ids as $blog_id ) {
		switch_to_blog( $blog_id );
		syntax_highlight_nano_uninstall_site();
		restore_current_blog();
	}
} else {
	// シングルサイトの場合
	syntax_highlight_nano_uninstall_site();
}
