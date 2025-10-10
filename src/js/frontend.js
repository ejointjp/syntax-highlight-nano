/**
 * Syntax Highlight Nano - Frontend JavaScript
 * Using highlight.js
 */
import hljs from "highlight.js/lib/core";

// 主要な言語をインポート
import javascript from "highlight.js/lib/languages/javascript";
import typescript from "highlight.js/lib/languages/typescript";
import php from "highlight.js/lib/languages/php";
import python from "highlight.js/lib/languages/python";
import ruby from "highlight.js/lib/languages/ruby";
import java from "highlight.js/lib/languages/java";
import c from "highlight.js/lib/languages/c";
import cpp from "highlight.js/lib/languages/cpp";
import csharp from "highlight.js/lib/languages/csharp";
import go from "highlight.js/lib/languages/go";
import rust from "highlight.js/lib/languages/rust";
import swift from "highlight.js/lib/languages/swift";
import kotlin from "highlight.js/lib/languages/kotlin";
import xml from "highlight.js/lib/languages/xml"; // HTML, XML
import css from "highlight.js/lib/languages/css";
import scss from "highlight.js/lib/languages/scss";
import less from "highlight.js/lib/languages/less";
import json from "highlight.js/lib/languages/json";
import yaml from "highlight.js/lib/languages/yaml";
import markdown from "highlight.js/lib/languages/markdown";
import sql from "highlight.js/lib/languages/sql";
import bash from "highlight.js/lib/languages/bash";
import powershell from "highlight.js/lib/languages/powershell";

// 言語を登録
hljs.registerLanguage("javascript", javascript);
hljs.registerLanguage("typescript", typescript);
hljs.registerLanguage("php", php);
hljs.registerLanguage("python", python);
hljs.registerLanguage("ruby", ruby);
hljs.registerLanguage("java", java);
hljs.registerLanguage("c", c);
hljs.registerLanguage("cpp", cpp);
hljs.registerLanguage("csharp", csharp);
hljs.registerLanguage("go", go);
hljs.registerLanguage("rust", rust);
hljs.registerLanguage("swift", swift);
hljs.registerLanguage("kotlin", kotlin);
hljs.registerLanguage("xml", xml);
hljs.registerLanguage("html", xml); // HTMLはXMLと同じ
hljs.registerLanguage("css", css);
hljs.registerLanguage("scss", scss);
hljs.registerLanguage("less", less);
hljs.registerLanguage("json", json);
hljs.registerLanguage("yaml", yaml);
hljs.registerLanguage("markdown", markdown);
hljs.registerLanguage("sql", sql);
hljs.registerLanguage("bash", bash);
hljs.registerLanguage("shell", bash); // shellはbashと同じ
hljs.registerLanguage("powershell", powershell);

// JSX/TSX用のエイリアス（JavaScriptとして処理）
hljs.registerLanguage("jsx", javascript);
hljs.registerLanguage("tsx", typescript);

/**
 * 行番号を追加
 */
function addLineNumbers(codeElement) {
  const pre = codeElement.parentElement;
  if (!pre || !pre.classList.contains("line-numbers")) {
    return;
  }

  // 既に行番号が追加されている場合はスキップ
  if (codeElement.querySelector(".hljs-ln")) {
    return;
  }

  // ハイライト済みのHTMLを保持
  const originalHTML = codeElement.innerHTML;
  const lines = originalHTML.split("\n");

  // テーブル形式で再構築
  let tableHTML = '<table class="hljs-ln"><tbody>';
  lines.forEach((lineHTML, index) => {
    const lineNum = index + 1;
    tableHTML += `<tr>
      <td class="hljs-ln-numbers"><div class="hljs-ln-line" data-line-number="${lineNum}">${lineNum}</div></td>
      <td class="hljs-ln-code"><div class="hljs-ln-line">${
        lineHTML || "&nbsp;"
      }</div></td>
    </tr>`;
  });
  tableHTML += "</tbody></table>";

  codeElement.innerHTML = tableHTML;
}

/**
 * コードブロックをハイライト
 */
function highlightCode() {
  // すべてのコードブロックを取得
  const codeBlocks = document.querySelectorAll(
    ".syntax-highlight-nano-wrapper code[class*='language-']"
  );

  console.log("Syntax Highlight Nano: Found", codeBlocks.length, "code blocks");

  codeBlocks.forEach((block) => {
    // 既にハイライト済みの場合はスキップ
    if (block.classList.contains("hljs")) {
      console.log("Syntax Highlight Nano: Block already highlighted, skipping");
      return;
    }

    console.log(
      "Syntax Highlight Nano: Highlighting block with language",
      block.className
    );

    // ハイライトを適用
    hljs.highlightElement(block);

    // 行番号を追加
    addLineNumbers(block);
  });
}

/**
 * 初期化とイベント設定
 */
function init() {
  // 初回実行
  highlightCode();

  // 動的コンテンツ対応
  if (window.MutationObserver) {
    const observer = new MutationObserver(() => {
      highlightCode();
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true,
    });
  }
}

// DOMContentLoaded時に実行
console.log(
  "Syntax Highlight Nano: Script loaded, DOM state:",
  document.readyState
);

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", init);
} else {
  init();
}

// グローバルに公開（デバッグ用）
window.syntaxHighlightNano = {
  hljs,
  refresh: highlightCode,
};
