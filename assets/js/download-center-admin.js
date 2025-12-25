(function ($) {
  "use strict";

  /** 媒体上传按钮选择器 */
  var MEDIA_BUTTON_SELECTOR = ".yunyi-download-media-button";
  /** 配置容器选择器 */
  var CONFIG_CONTAINER_SELECTOR = "#yunyi-download-configs";
  /** 新增配置按钮选择器 */
  var ADD_CONFIG_SELECTOR = "#yunyi-download-add-config";
  /** 删除配置按钮选择器 */
  var REMOVE_CONFIG_SELECTOR = ".yunyi-download-remove-config";
  /** 配置模板选择器 */
  var TEMPLATE_SELECTOR = "#yunyi-download-config-template";

  /** 绑定媒体上传按钮 */
  function bindMediaButtons() {
    $(document).on("click", MEDIA_BUTTON_SELECTOR, function () {
      /** 当前按钮 */
      var button = $(this);
      /** 输入框 ID */
      var targetId = button.data("target");
      /** 允许类型 */
      var allowedType = button.data("allowed");
      /** 选择框标题 */
      var title = button.data("title") || "选择文件";

      if (!targetId) {
        return;
      }

      /** 目标输入框 */
      var targetInput = $("#" + targetId);

      /** 媒体选择框 */
      var frame = wp.media({
        title: title,
        library: {
          type: allowedType || undefined,
        },
        multiple: false,
      });

      frame.on("select", function () {
        /** 选中资源 */
        var attachment = frame.state().get("selection").first();

        if (!attachment) {
          return;
        }

        /** 资源地址 */
        var url = attachment.get("url");

        if (url && targetInput.length) {
          targetInput.val(url).trigger("change");
        }
      });

      frame.open();
    });
  }

  /** 生成配置 ID */
  function createConfigId() {
    /** 时间戳 */
    var timestamp = Date.now();
    /** 随机数 */
    var random = Math.floor(Math.random() * 1000);

    return "config-" + timestamp + "-" + random;
  }

  /** 获取配置模板 */
  function getConfigTemplate() {
    /** 模板节点 */
    var template = $(TEMPLATE_SELECTOR);

    return template.length ? template.html() : "";
  }

  /** 插入新的配置区块（configId 为配置 ID） */
  function appendConfig(configId) {
    /** 原始模板 */
    var template = getConfigTemplate();

    if (!template) {
      return;
    }

    /** 替换后的模板 */
    var html = template.replace(/__ID__/g, configId);

    $(CONFIG_CONTAINER_SELECTOR).append(html);
  }

  /** 更新删除按钮状态 */
  function updateRemoveButtons() {
    /** 配置区块集合 */
    var configs = $(CONFIG_CONTAINER_SELECTOR).find(".yunyi-download-config");
    /** 是否禁用删除 */
    var shouldDisable = configs.length <= 1;

    configs.find(REMOVE_CONFIG_SELECTOR).prop("disabled", shouldDisable);
  }

  /** 绑定新增配置按钮 */
  function bindAddConfig() {
    $(document).on("click", ADD_CONFIG_SELECTOR, function () {
      /** 新的配置 ID */
      var configId = createConfigId();

      appendConfig(configId);
      updateRemoveButtons();
    });
  }

  /** 绑定删除配置按钮 */
  function bindRemoveConfig() {
    $(document).on("click", REMOVE_CONFIG_SELECTOR, function () {
      /** 配置区块集合 */
      var configs = $(CONFIG_CONTAINER_SELECTOR).find(".yunyi-download-config");

      if (configs.length <= 1) {
        return;
      }

      $(this).closest(".yunyi-download-config").remove();
      updateRemoveButtons();
    });
  }

  $(document).ready(function () {
    bindMediaButtons();
    bindAddConfig();
    bindRemoveConfig();
    updateRemoveButtons();
  });
})(jQuery);
