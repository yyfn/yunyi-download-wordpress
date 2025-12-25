(function () {
  "use strict";

  /** 插件容器选择器 */
  var CONTAINER_SELECTOR = ".yunyi-download";

  /** 下载平台值 */
  var PLATFORM = {
    WINDOWS: "windows",
    MACOS: "macos",
    ANDROID: "android",
    IOS: "ios",
    WEB: "web",
  };

  /** 用户代理字符串 */
  var userAgent = window.navigator.userAgent || "";

  /** 获取设备信息（uaString 为 UA 字符串） */
  function getDeviceInfo(uaString) {
    /** 统一小写的 UA */
    var ua = (uaString || "").toLowerCase();

    /** 设备系统 */
    var system = PLATFORM.WINDOWS;
    /** 设备品牌 */
    var brand = "unknow";

    if (/\(i[^;]+;( U;)? CPU.+Mac OS X/i.test(ua)) {
      system = PLATFORM.IOS;
    } else if (/macintosh/i.test(ua)) {
      system = PLATFORM.MACOS;
      brand = "apple";
    } else if (ua.indexOf("android") > -1 || ua.indexOf("adr") > -1) {
      system = PLATFORM.ANDROID;

      if (ua.indexOf("micromessenger") !== -1) {
        brand = "wechat";
      } else if (ua.indexOf("huawei") !== -1) {
        brand = "huawei";
      } else if (ua.indexOf("oppo") !== -1) {
        brand = "oppo";
      }
    }

    if (ua.indexOf("xiaomi") !== -1) {
      system = PLATFORM.ANDROID;
      brand = "xiaoMi";
    }

    if (ua.indexOf("micromessenger") !== -1) {
      brand = "wechat";
    }

    return { system: system, brand: brand };
  }

  /** 解析容器配置（container 为插件容器） */
  function parseConfig(container) {
    /** 配置字符串 */
    var rawConfig = container.getAttribute("data-config") || "{}";

    try {
      return JSON.parse(rawConfig);
    } catch (error) {
      return {};
    }
  }

  /** 显示指定弹窗（container 为插件容器，dialogName 为弹窗标识） */
  function showDialog(container, dialogName) {
    /** 弹窗节点 */
    var dialog = container.querySelector(
      ".yunyi-download-dialog[data-dialog=\"" + dialogName + "\"]",
    );

    if (dialog) {
      dialog.classList.add("is-visible");
    }
  }

  /** 关闭所有弹窗（container 为插件容器） */
  function closeAllDialogs(container) {
    /** 弹窗列表 */
    var dialogs = container.querySelectorAll(".yunyi-download-dialog");

    dialogs.forEach(function (dialog) {
      dialog.classList.remove("is-visible");
    });
  }

  /** 显示微信提示遮罩（container 为插件容器） */
  function showWechatTip(container) {
    /** 遮罩节点 */
    var tip = container.querySelector(".wechatTip");

    if (tip) {
      tip.classList.add("is-visible");
    }
  }

  /** 隐藏微信提示遮罩（container 为插件容器） */
  function hideWechatTip(container) {
    /** 遮罩节点 */
    var tip = container.querySelector(".wechatTip");

    if (tip) {
      tip.classList.remove("is-visible");
    }
  }

  /** 打开下载链接（url 为目标地址） */
  function openUrl(url) {
    if (!url) {
      return;
    }

    window.open(url, "_blank");
  }

  /** 判断是否启用微信提示（platform 为平台值，config 为配置，deviceInfo 为设备信息） */
  function shouldShowWechatTip(platform, config, deviceInfo) {
    if (!config || !deviceInfo || deviceInfo.brand !== "wechat") {
      return false;
    }

    if (platform === PLATFORM.WINDOWS) {
      return !!config.wechatTipWindows;
    }

    if (platform === PLATFORM.MACOS) {
      return !!config.wechatTipMacos;
    }

    if (platform === PLATFORM.ANDROID) {
      return !!config.wechatTipAndroid;
    }

    if (platform === PLATFORM.IOS) {
      return !!config.wechatTipIos;
    }

    if (platform === PLATFORM.WEB) {
      return !!config.wechatTipWeb;
    }

    return false;
  }

  /** 重新排序平台入口（container 为插件容器，systemValue 为系统值） */
  function reorderPlatforms(container, systemValue) {
    /** 平台容器 */
    var list = container.querySelector(".downloadType");

    if (!list) {
      return;
    }

    /** 平台节点列表 */
    var items = Array.prototype.slice.call(
      list.querySelectorAll(".item"),
    );

    /** 浏览器节点 */
    var webItem = items.find(function (item) {
      return item.getAttribute("data-platform") === PLATFORM.WEB;
    });

    /** 非浏览器节点 */
    var nonWebItems = items.filter(function (item) {
      return item.getAttribute("data-platform") !== PLATFORM.WEB;
    });

    /** 当前系统索引 */
    var currentIndex = nonWebItems.findIndex(function (item) {
      return item.getAttribute("data-platform") === systemValue;
    });

    /** 排序后的节点 */
    var orderedItems = [];

    if (currentIndex > -1) {
      orderedItems.push(nonWebItems[currentIndex]);
      nonWebItems.forEach(function (item, index) {
        if (index !== currentIndex) {
          orderedItems.push(item);
        }
      });
    } else {
      orderedItems = nonWebItems;
    }

    if (webItem) {
      orderedItems.push(webItem);
    }

    /** 重新插入节点 */
    var fragment = document.createDocumentFragment();

    orderedItems.forEach(function (item) {
      fragment.appendChild(item);
    });

    list.innerHTML = "";
    list.appendChild(fragment);
  }

  /** 设置当前系统高亮（container 为插件容器，systemValue 为系统值） */
  function markActivePlatform(container, systemValue) {
    /** 平台节点列表 */
    var items = container.querySelectorAll(".downloadType .item");

    items.forEach(function (item) {
      if (item.getAttribute("data-platform") === systemValue) {
        item.classList.add("active");
      } else {
        item.classList.remove("active");
      }
    });
  }

  /** 绑定平台入口点击事件（container 为插件容器，config 为配置，deviceInfo 为设备信息） */
  function bindPlatformClick(container, config, deviceInfo) {
    /** 平台节点列表 */
    var items = container.querySelectorAll(".downloadType .item");

    items.forEach(function (item) {
      item.addEventListener("click", function () {
        /** 当前平台值 */
        var platform = item.getAttribute("data-platform");

        if (shouldShowWechatTip(platform, config, deviceInfo)) {
          showWechatTip(container);
          closeAllDialogs(container);
          return;
        }

        if (platform === PLATFORM.WINDOWS) {
          openUrl(config.windowsUrl);
          return;
        }

        if (platform === PLATFORM.MACOS) {
          showDialog(container, "mac");
          return;
        }

        if (platform === PLATFORM.ANDROID) {
          if (!config.androidQrUrl) {
            openUrl(config.androidUrl);
            return;
          }

          showDialog(container, "android");
          return;
        }

        if (platform === PLATFORM.IOS) {
          if (!config.iosQrUrl) {
            openUrl(config.iosAppStoreUrl);
            return;
          }

          showDialog(container, "ios");
          return;
        }

        if (platform === PLATFORM.WEB) {
          openUrl(config.webUrl);
        }
      });
    });
  }

  /** 绑定弹窗按钮事件（container 为插件容器，config 为配置，deviceInfo 为设备信息） */
  function bindDialogActions(container, config, deviceInfo) {
    /** 关闭按钮集合 */
    var closeButtons = container.querySelectorAll(
      ".yunyi-download-dialog__close, .yunyi-download-dialog__mask",
    );

    closeButtons.forEach(function (button) {
      button.addEventListener("click", function () {
        closeAllDialogs(container);
      });
    });

    /** Mac Apple 芯片下载按钮 */
    var macAppleButton = container.querySelector(
      "[data-action=\"download-mac-apple\"]",
    );

    if (macAppleButton) {
      macAppleButton.addEventListener("click", function () {
        if (shouldShowWechatTip(PLATFORM.MACOS, config, deviceInfo)) {
          showWechatTip(container);
          closeAllDialogs(container);
          return;
        }

        openUrl(config.macAppleSiliconUrl);
      });
    }

    /** Mac Intel 下载按钮 */
    var macIntelButton = container.querySelector(
      "[data-action=\"download-mac-intel\"]",
    );

    if (macIntelButton) {
      macIntelButton.addEventListener("click", function () {
        if (shouldShowWechatTip(PLATFORM.MACOS, config, deviceInfo)) {
          showWechatTip(container);
          closeAllDialogs(container);
          return;
        }

        openUrl(config.macIntelUrl);
      });
    }

    /** Mac 商店版下载按钮 */
    var macStoreButton = container.querySelector(
      "[data-action=\"download-mac-store\"]",
    );

    if (macStoreButton) {
      macStoreButton.addEventListener("click", function () {
        if (shouldShowWechatTip(PLATFORM.MACOS, config, deviceInfo)) {
          showWechatTip(container);
          closeAllDialogs(container);
          return;
        }

        openUrl(config.macStoreUrl);
      });
    }

    /** Android 下载按钮 */
    var androidButton = container.querySelector(
      "[data-action=\"download-android\"]",
    );

    if (androidButton) {
      androidButton.addEventListener("click", function () {
        if (shouldShowWechatTip(PLATFORM.ANDROID, config, deviceInfo)) {
          showWechatTip(container);
          closeAllDialogs(container);
          return;
        }

        openUrl(config.androidUrl);
      });
    }

    /** iOS 下载按钮 */
    var iosButton = container.querySelector(
      "[data-action=\"download-ios\"]",
    );

    if (iosButton) {
      iosButton.addEventListener("click", function () {
        if (shouldShowWechatTip(PLATFORM.IOS, config, deviceInfo)) {
          showWechatTip(container);
          closeAllDialogs(container);
          return;
        }

        openUrl(config.iosAppStoreUrl);
      });
    }

    /** 微信提示遮罩关闭 */
    var wechatTip = container.querySelector(".wechatTip");

    if (wechatTip) {
      wechatTip.addEventListener("click", function () {
        hideWechatTip(container);
      });
    }
  }

  /** 初始化单个插件容器（container 为插件容器，deviceInfo 为设备信息） */
  function initContainer(container, deviceInfo) {
    /** 配置数据 */
    var config = parseConfig(container);

    reorderPlatforms(container, deviceInfo.system);
    markActivePlatform(container, deviceInfo.system);
    bindPlatformClick(container, config, deviceInfo);
    bindDialogActions(container, config, deviceInfo);
  }

  /** 启动入口 */
  function init() {
    /** 插件容器列表 */
    var containers = document.querySelectorAll(CONTAINER_SELECTOR);

    if (!containers.length) {
      return;
    }

    /** 设备信息 */
    var deviceInfo = getDeviceInfo(userAgent);

    containers.forEach(function (container) {
      initContainer(container, deviceInfo);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
