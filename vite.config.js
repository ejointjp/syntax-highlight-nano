import { defineConfig } from 'vite';
import { resolve } from 'path';

export default defineConfig({
  build: {
    // 出力ディレクトリ
    outDir: 'build',
    // アセットのインライン化を無効化
    assetsInlineLimit: 0,
    // CSSを別ファイルとして出力
    cssCodeSplit: true,
    // ソースマップを生成
    sourcemap: true,
    // rollupのオプション
    rollupOptions: {
      input: {
        editor: resolve(__dirname, 'src/js/editor.jsx'),
        'frontend-app': resolve(__dirname, 'src/js/frontend.js'),
        admin: resolve(__dirname, 'src/js/admin.js'),
        frontend: resolve(__dirname, 'src/css/frontend.css'),
        // テーマCSSファイル
        'themes/default': resolve(__dirname, 'src/css/themes/default.css'),
        'themes/github': resolve(__dirname, 'src/css/themes/github.css'),
        'themes/github-dark': resolve(
          __dirname,
          'src/css/themes/github-dark.css',
        ),
        'themes/monokai': resolve(__dirname, 'src/css/themes/monokai.css'),
        'themes/vs': resolve(__dirname, 'src/css/themes/vs.css'),
        'themes/atom-one-dark': resolve(
          __dirname,
          'src/css/themes/atom-one-dark.css',
        ),
      },
      output: {
        // エントリーポイントごとに個別のファイルを出力
        entryFileNames: '[name].js',
        chunkFileNames: '[name]-[hash].js',
        assetFileNames: '[name][extname]',
        // ES形式で出力
        format: 'es',
      },
    },
    // マニフェストを生成
    manifest: true,
  },
  // CSSの設定
  css: {
    devSourcemap: true,
  },
});
