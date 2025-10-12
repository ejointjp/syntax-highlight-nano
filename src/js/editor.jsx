(function (wp) {
  const { addFilter } = wp.hooks;
  const { Fragment } = wp.element;
  const { InspectorControls } = wp.blockEditor;
  const { PanelBody, TextControl, SelectControl, ToggleControl } =
    wp.components;
  const { createHigherOrderComponent } = wp.compose;
  const { __ } = wp.i18n;

  // 対応言語のリスト
  const languages = [
    { label: __("自動検出", "syntax-highlight-nano"), value: "" },
    { label: "JavaScript", value: "javascript" },
    { label: "TypeScript", value: "typescript" },
    { label: "JSX", value: "jsx" },
    { label: "TSX", value: "tsx" },
    { label: "PHP", value: "php" },
    { label: "Python", value: "python" },
    { label: "Ruby", value: "ruby" },
    { label: "Java", value: "java" },
    { label: "C#", value: "csharp" },
    { label: "C++", value: "cpp" },
    { label: "C", value: "c" },
    { label: "Go", value: "go" },
    { label: "Rust", value: "rust" },
    { label: "Swift", value: "swift" },
    { label: "Kotlin", value: "kotlin" },
    { label: "HTML", value: "html" },
    { label: "CSS", value: "css" },
    { label: "SCSS", value: "scss" },
    { label: "Sass", value: "sass" },
    { label: "Less", value: "less" },
    { label: "JSON", value: "json" },
    { label: "XML", value: "xml" },
    { label: "YAML", value: "yaml" },
    { label: "Markdown", value: "markdown" },
    { label: "SQL", value: "sql" },
    { label: "Bash", value: "bash" },
    { label: "Shell", value: "shell" },
    { label: "PowerShell", value: "powershell" },
    { label: "Plain Text", value: "plaintext" },
  ];

  /**
   * カスタム属性を追加
   */
  function addAttributes(settings, name) {
    if (name !== "core/code") {
      return settings;
    }

    return {
      ...settings,
      attributes: {
        ...settings.attributes,
        language: {
          type: "string",
          default: "",
        },
        filename: {
          type: "string",
          default: "",
        },
        showHeader: {
          type: "boolean",
          default: true,
        },
        showLineNumbers: {
          type: "boolean",
          default: true,
        },
        autoDetect: {
          type: "boolean",
          default: true,
        },
      },
    };
  }

  addFilter(
    "blocks.registerBlockType",
    "syntax-highlight-nano/add-attributes",
    addAttributes
  );

  /**
   * インスペクターコントロールを追加
   */
  const withInspectorControls = createHigherOrderComponent((BlockEdit) => {
    return (props) => {
      if (props.name !== "core/code") {
        return <BlockEdit {...props} />;
      }

      const { attributes, setAttributes } = props;
      const {
        language = "",
        filename = "",
        showHeader = true,
        showLineNumbers = true,
        autoDetect = true,
      } = attributes;

      return (
        <Fragment>
          <BlockEdit {...props} />
          <InspectorControls>
            <PanelBody
              title={__("シンタックスハイライト設定", "syntax-highlight-nano")}
              initialOpen={true}
            >
              <SelectControl
                label={__("プログラミング言語", "syntax-highlight-nano")}
                value={language}
                options={languages}
                onChange={(value) => setAttributes({ language: value })}
                help={__(
                  "コードの言語を選択します。空の場合は自動検出されます。",
                  "syntax-highlight-nano"
                )}
              />
              <TextControl
                label={__("ファイル名", "syntax-highlight-nano")}
                value={filename}
                onChange={(value) => setAttributes({ filename: value })}
                help={__(
                  "ファイル名を入力すると、コードブロックのヘッダーに表示されます。",
                  "syntax-highlight-nano"
                )}
                placeholder="例: example.js"
              />
              <ToggleControl
                label={__("ヘッダーを表示", "syntax-highlight-nano")}
                checked={showHeader}
                onChange={(value) => setAttributes({ showHeader: value })}
                help={__(
                  "ファイル名または言語名を表示します。",
                  "syntax-highlight-nano"
                )}
              />
              <ToggleControl
                label={__("行番号を表示", "syntax-highlight-nano")}
                checked={showLineNumbers}
                onChange={(value) => setAttributes({ showLineNumbers: value })}
              />
              <ToggleControl
                label={__("自動言語検出", "syntax-highlight-nano")}
                checked={autoDetect}
                onChange={(value) => setAttributes({ autoDetect: value })}
                help={__(
                  "言語が指定されていない場合、コンテンツから自動的に検出します。",
                  "syntax-highlight-nano"
                )}
              />
            </PanelBody>
          </InspectorControls>
        </Fragment>
      );
    };
  }, "withInspectorControls");

  addFilter(
    "editor.BlockEdit",
    "syntax-highlight-nano/with-inspector-controls",
    withInspectorControls
  );

  /**
   * エディター内でのプレビュー表示をカスタマイズ
   */
  const addEditorClassName = createHigherOrderComponent((BlockListBlock) => {
    return (props) => {
      if (props.name !== "core/code") {
        return <BlockListBlock {...props} />;
      }

      const { attributes } = props;
      const { showLineNumbers } = attributes;

      let className = props.className || "";
      if (showLineNumbers) {
        className += " has-has-line-numbers";
      }

      return <BlockListBlock {...props} className={className} />;
    };
  }, "addEditorClassName");

  addFilter(
    "editor.BlockListBlock",
    "syntax-highlight-nano/add-editor-class",
    addEditorClassName
  );

  /**
   * wp-block-codeを取得してconsole.logに出力
   */
  wp.domReady(() => {
    console.log("=== wp-block-code Debug Start ===");

    // エディタの選択変更を監視
    if (wp.data && wp.data.subscribe) {
      let previousBlockCount = 0;

      wp.data.subscribe(() => {
        const blocks = wp.data.select("core/block-editor").getBlocks();
        const codeBlocks = blocks.filter((block) => block.name === "core/code");

        if (codeBlocks.length !== previousBlockCount) {
          previousBlockCount = codeBlocks.length;

          console.group(
            `📦 wp-block-code 検出: ${codeBlocks.length}個のコードブロック`
          );

          codeBlocks.forEach((block, index) => {
            console.group(`Code Block [${index}]`);
            console.log("Block Object:", block);
            console.log("Client ID:", block.clientId);
            console.log("Block Name:", block.name);
            console.log("Attributes:", block.attributes);
            console.log("Content:", block.attributes?.content || "");
            console.log("Language:", block.attributes?.language || "auto");
            console.log("Filename:", block.attributes?.filename || "");
            console.log(
              "Show Line Numbers:",
              block.attributes?.showLineNumbers ?? true
            );
            console.groupEnd();
          });

          console.groupEnd();

          // iframe内のDOM要素も探索
          const iframes = document.querySelectorAll("iframe");
          console.log(`🔍 Checking ${iframes.length} iframes for DOM elements`);

          iframes.forEach((iframe, idx) => {
            try {
              const iframeDoc =
                iframe.contentDocument || iframe.contentWindow.document;
              const codeElements = iframeDoc.querySelectorAll(
                ".wp-block-code, [data-type='core/code'], pre"
              );
              if (codeElements.length > 0) {
                console.log(
                  `✅ Found ${codeElements.length} code elements in iframe[${idx}]:`,
                  codeElements
                );
              }
            } catch (e) {
              // Cross-origin iframeの場合はスキップ
            }
          });
        }
      });
    }
  });
})(window.wp);
