import { defineConfig } from "vite";
import { resolve } from "path";

export default defineConfig({
  build: {
    // 出力ディレクトリ
    outDir: "dist",
    // アセットのインライン化を無効化
    assetsInlineLimit: 0,
    // CSSを別ファイルとして出力
    cssCodeSplit: true,
    // ソースマップを生成
    sourcemap: true,
    // rollupのオプション
    rollupOptions: {
      input: {
        editor: resolve(__dirname, "src/js/editor.jsx"),
        frontend: resolve(__dirname, "src/js/frontend.js"),
        admin: resolve(__dirname, "src/js/admin.js"),
        "syntax-highlight-nano": resolve(
          __dirname,
          "src/css/syntax-highlight-nano.css"
        ),
      },
      output: {
        // エントリーポイントごとに個別のファイルを出力
        entryFileNames: "[name].js",
        chunkFileNames: "[name]-[hash].js",
        assetFileNames: "[name][extname]",
        // ES形式で出力
        format: "es",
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
