import js from "@eslint/js";
import react from "eslint-plugin-react";
import reactHooks from "eslint-plugin-react-hooks";
import jsxA11y from "eslint-plugin-jsx-a11y";

export default [
  js.configs.recommended,
  {
    files: ["**/*.{js,jsx}"],
    languageOptions: {
      ecmaVersion: 2022,
      sourceType: "module",
      globals: {
        // ブラウザ環境のグローバル変数
        window: "readonly",
        document: "readonly",
        console: "readonly",
        navigator: "readonly",
        confirm: "readonly",
        alert: "readonly",
        setTimeout: "readonly",
        clearTimeout: "readonly",
        setInterval: "readonly",
        clearInterval: "readonly",
        fetch: "readonly",
        FormData: "readonly",
        MutationObserver: "readonly",
        // WordPress環境
        wp: "readonly",
        jQuery: "readonly",
        // プラグイン固有のグローバル変数
        syntaxHighlightNanoAdmin: "readonly",
        syntaxHighlightNanoLanguageLabels: "readonly",
        syntaxHighlightNanoLanguages: "readonly",
        syntaxHighlightNanoDefaults: "readonly",
      },
      parserOptions: {
        ecmaFeatures: {
          jsx: true,
        },
      },
    },
    plugins: {
      react,
      "react-hooks": reactHooks,
      "jsx-a11y": jsxA11y,
    },
    rules: {
      // React プラグインのルール
      ...react.configs.recommended.rules,
      "react/react-in-jsx-scope": "off", // React 17+ では不要
      "react/prop-types": "off", // TypeScript を使う場合は不要
      "react/display-name": "off", // WordPress環境では不要

      // React Hooks のルール
      ...reactHooks.configs.recommended.rules,

      // アクセシビリティのルール
      ...jsxA11y.configs.recommended.rules,

      // カスタムルール
      "no-console": "warn", // console.log を警告
      "no-unused-vars": "warn", // 未使用変数を警告
      "prefer-const": "error", // let より const を推奨
      "no-var": "error", // var の使用を禁止
    },
    settings: {
      react: {
        version: "18.0", // WordPress 6.0+ の React バージョン
      },
    },
  },
  {
    files: ["**/*.config.js", "**/*.config.mjs"],
    languageOptions: {
      sourceType: "module",
      globals: {
        process: "readonly",
        __dirname: "readonly",
        __filename: "readonly",
      },
    },
  },
];
