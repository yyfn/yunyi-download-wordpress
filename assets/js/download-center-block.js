(function (wp) {
  "use strict";

  /** 区块注册函数 */
  var registerBlockType = wp.blocks.registerBlockType;
  /** 创建元素函数 */
  var createElement = wp.element.createElement;
  /** 侧边栏容器 */
  var InspectorControls = wp.blockEditor
    ? wp.blockEditor.InspectorControls
    : wp.editor.InspectorControls;
  /** 处理属性函数 */
  var useBlockProps = wp.blockEditor
    ? wp.blockEditor.useBlockProps
    : wp.editor.useBlockProps;
  /** 面板容器 */
  var PanelBody = wp.components.PanelBody;
  /** 下拉选择组件 */
  var SelectControl = wp.components.SelectControl;
  /** 服务端渲染组件 */
  var ServerSideRender = wp.serverSideRender;
  /** 区块配置数据 */
  var blockData = window.yunyiDownloadBlockData || {};
  /** 配置列表 */
  var configList = Array.isArray(blockData.configs) ? blockData.configs : [];

  registerBlockType("yunyi-download/download-center", {
    /** 区块标题 */
    title: "云翼下载中心",
    /** 区块描述 */
    description: "展示多平台下载入口，并支持后台配置下载地址",
    /** 区块分类 */
    category: "widgets",
    /** 区块图标 */
    icon: "download",
    /** 区块关键词 */
    keywords: ["下载", "download", "二维码"],
    /** 区块属性 */
    attributes: {
      /** 选中的配置 ID */
      configId: {
        type: "string",
        default: "",
      },
    },
    /** 编辑器显示（动态渲染占位） */
    edit: function (props) {
      /** 区块容器属性 */
      var blockProps = useBlockProps();
      /** 区块属性 */
      var attributes = props.attributes || {};
      /** 更新属性方法 */
      var setAttributes = props.setAttributes;
      /** 当前选中配置 */
      var activeConfigId = attributes.configId || "";
      /** 下拉选项 */
      var options = configList.map(function (item) {
        return {
          label: item.name || item.id,
          value: item.id,
        };
      });

      if (!options.length) {
        options = [{ label: "默认配置", value: "" }];
      }

      if (!activeConfigId && configList.length) {
        setAttributes({ configId: configList[0].id });
      }

      if (!ServerSideRender) {
        return createElement("div", blockProps, "下载中心将以区块形式渲染（前台显示完整界面）");
      }

      return createElement(
        "div",
        blockProps,
        createElement(
          InspectorControls,
          {},
          createElement(
            PanelBody,
            { title: "下载配置", initialOpen: true },
            createElement(SelectControl, {
              label: "选择配置",
              value: activeConfigId || "",
              options: options,
              onChange: function (value) {
                setAttributes({ configId: value });
              },
            })
          )
        ),
        createElement(ServerSideRender, {
          block: "yunyi-download/download-center",
          attributes: {
            configId: activeConfigId || "",
          },
        })
      );
    },
    /** 保存时使用 PHP render_callback */
    save: function () {
      return null;
    },
  });
})(window.wp || {});
