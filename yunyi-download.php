<?php
/*
Plugin Name: 云翼下载中心
Plugin URI: https://github.com/yyfn/yunyi-download-wordpress
Description: 将下载中心以纯 HTML/CSS/JS 方式嵌入 WordPress，并支持后台配置下载地址。
Author: yyfn
Author URI: https://github.com/yyfn/yunyi-download-wordpress
Version: 1.0.0
*/

/** 避免直接访问文件 */
if (!defined("ABSPATH")) {
  exit;
}

/** 插件版本号 */
define("YUNYI_DOWNLOAD_VERSION", "1.0.0");
/** 插件配置项 Key */
define("YUNYI_DOWNLOAD_OPTION_KEY", "yunyi_download_settings");

/** 获取默认配置项（$config_id 为配置 ID，$config_name 为配置名称） */
function yunyi_download_get_default_config($config_id, $config_name) {
  return array(
    "id" => $config_id,
    "name" => $config_name,
    "windows_url" => "",
    "mac_apple_silicon_url" => "",
    "mac_intel_url" => "",
    "mac_store_url" => "",
    "android_url" => "",
    "ios_app_store_url" => "",
    "web_url" => "",
    "wechat_tip_url" => "",
    "wechat_tip_windows" => 0,
    "wechat_tip_macos" => 0,
    "wechat_tip_android" => 0,
    "wechat_tip_ios" => 0,
    "wechat_tip_web" => 0,
    "android_qr_url" => "",
    "ios_qr_url" => "",
  );
}

/** 获取默认配置集合 */
function yunyi_download_get_default_settings() {
  return array(
    "configs" => array(
      "default" => yunyi_download_get_default_config("default", "默认配置"),
    ),
  );
}

/** 清理单个配置（$raw_config 为配置数据，$fallback_id 为兜底 ID） */
function yunyi_download_sanitize_config_item($raw_config, $fallback_id) {
  /** 原始配置 */
  $config = is_array($raw_config) ? $raw_config : array();
  /** 清理后的配置 ID */
  $config_id = isset($config["id"]) && $config["id"] ? sanitize_key($config["id"]) : sanitize_key($fallback_id);
  /** 清理后的配置名称 */
  $config_name = isset($config["name"]) && $config["name"] ? sanitize_text_field($config["name"]) : "配置";
  /** 默认配置结构 */
  $defaults = yunyi_download_get_default_config($config_id, $config_name);

  return array(
    "id" => $config_id ? $config_id : "config",
    "name" => $config_name,
    "windows_url" => isset($config["windows_url"]) ? esc_url_raw($config["windows_url"]) : $defaults["windows_url"],
    "mac_apple_silicon_url" => isset($config["mac_apple_silicon_url"]) ? esc_url_raw($config["mac_apple_silicon_url"]) : $defaults["mac_apple_silicon_url"],
    "mac_intel_url" => isset($config["mac_intel_url"]) ? esc_url_raw($config["mac_intel_url"]) : $defaults["mac_intel_url"],
    "mac_store_url" => isset($config["mac_store_url"]) ? esc_url_raw($config["mac_store_url"]) : $defaults["mac_store_url"],
    "android_url" => isset($config["android_url"]) ? esc_url_raw($config["android_url"]) : $defaults["android_url"],
    "ios_app_store_url" => isset($config["ios_app_store_url"]) ? esc_url_raw($config["ios_app_store_url"]) : $defaults["ios_app_store_url"],
    "web_url" => isset($config["web_url"]) ? esc_url_raw($config["web_url"]) : $defaults["web_url"],
    "wechat_tip_url" => isset($config["wechat_tip_url"]) ? esc_url_raw($config["wechat_tip_url"]) : "",
    "wechat_tip_windows" => !empty($config["wechat_tip_windows"]) ? 1 : 0,
    "wechat_tip_macos" => !empty($config["wechat_tip_macos"]) ? 1 : 0,
    "wechat_tip_android" => !empty($config["wechat_tip_android"]) ? 1 : 0,
    "wechat_tip_ios" => !empty($config["wechat_tip_ios"]) ? 1 : 0,
    "wechat_tip_web" => !empty($config["wechat_tip_web"]) ? 1 : 0,
    "android_qr_url" => isset($config["android_qr_url"]) ? esc_url_raw($config["android_qr_url"]) : "",
    "ios_qr_url" => isset($config["ios_qr_url"]) ? esc_url_raw($config["ios_qr_url"]) : "",
  );
}

/** 清理保存的配置（$input 为表单提交数据） */
function yunyi_download_sanitize_settings($input) {
  /** 清理后的数据 */
  $clean = array();

  if (!is_array($input)) {
    return $clean;
  }

  /** 原始配置集合 */
  $raw_configs = array();

  if (isset($input["configs"]) && is_array($input["configs"])) {
    $raw_configs = $input["configs"];
  } else {
    $raw_configs = array(
      "default" => $input,
    );
  }

  /** 处理后的配置集合 */
  $sanitized_configs = array();

  foreach ($raw_configs as $config_key => $config_value) {
    /** 当前配置 ID */
    $fallback_id = is_string($config_key) ? $config_key : "config-" . $config_key;
    /** 清理后的配置 */
    $sanitized_config = yunyi_download_sanitize_config_item($config_value, $fallback_id);

    $sanitized_configs[$sanitized_config["id"]] = $sanitized_config;
  }

  if (!$sanitized_configs) {
    /** 默认配置 */
    $default = yunyi_download_get_default_config("default", "默认配置");
    $sanitized_configs[$default["id"]] = $default;
  }

  $clean["configs"] = $sanitized_configs;

  return $clean;
}

/** 获取插件配置（合并默认值） */
function yunyi_download_get_settings() {
  /** 数据库存储配置 */
  $stored = get_option(YUNYI_DOWNLOAD_OPTION_KEY, array());
  /** 清理后的配置 */
  $sanitized = yunyi_download_sanitize_settings($stored);
  /** 默认配置 */
  $defaults = yunyi_download_get_default_settings();

  if (!isset($sanitized["configs"]) || !is_array($sanitized["configs"])) {
    return $defaults;
  }

  return array(
    "configs" => array_merge($defaults["configs"], $sanitized["configs"]),
  );
}

/** 获取配置列表 */
function yunyi_download_get_config_list() {
  /** 当前配置集合 */
  $settings = yunyi_download_get_settings();

  return isset($settings["configs"]) && is_array($settings["configs"]) ? $settings["configs"] : array();
}

/** 获取指定配置（$config_id 为配置 ID） */
function yunyi_download_get_config_by_id($config_id) {
  /** 配置列表 */
  $configs = yunyi_download_get_config_list();
  /** 目标配置 */
  $target_id = $config_id ? sanitize_key($config_id) : "";

  if ($target_id && isset($configs[$target_id])) {
    return $configs[$target_id];
  }

  foreach ($configs as $config) {
    return $config;
  }

  return yunyi_download_get_default_config("default", "默认配置");
}

/** 注册设置项 */
function yunyi_download_register_settings() {
  register_setting(
    "yunyi_download_settings_group",
    YUNYI_DOWNLOAD_OPTION_KEY,
    array(
      "sanitize_callback" => "yunyi_download_sanitize_settings",
    )
  );
}

add_action("admin_init", "yunyi_download_register_settings");

/** 渲染设置页 */
function yunyi_download_render_settings_page() {
  /** 当前配置 */
  $configs = yunyi_download_get_config_list();
  /** 默认微信提示图地址 */
  $default_wechat_tip = plugin_dir_url(__FILE__) . "assets/images/wechatTip.png";
  ?>
  <div class="wrap">
    <h1>云翼下载中心设置</h1>
    <form method="post" action="options.php">
      <?php settings_fields("yunyi_download_settings_group"); ?>
      <div id="yunyi-download-configs">
        <?php foreach ($configs as $config_id => $config) { ?>
          <?php
          /** 配置 ID */
          $safe_id = sanitize_key($config_id);
          /** 配置名称 */
          $config_name = isset($config["name"]) ? $config["name"] : "配置";
          /** 输入框 ID 前缀 */
          $input_prefix = "yunyi_download_" . $safe_id;
          ?>
          <div class="yunyi-download-config" data-config-id="<?php echo esc_attr($safe_id); ?>">
            <h2>
              配置名称
              <input type="text" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][name]" value="<?php echo esc_attr($config_name); ?>" class="regular-text" />
            </h2>
            <input type="hidden" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][id]" value="<?php echo esc_attr($safe_id); ?>" />
            <div class="yunyi-download-config__groups">
              <div class="yunyi-download-group">
                <h3>微信提示</h3>
                <table class="form-table" role="presentation">
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_wechat_tip_url">微信提示图片</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_wechat_tip_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][wechat_tip_url]" value="<?php echo esc_attr($config["wechat_tip_url"]); ?>" class="regular-text" />
                      <button type="button" class="button yunyi-download-media-button" data-target="<?php echo esc_attr($input_prefix); ?>_wechat_tip_url" data-allowed="image" data-title="选择微信提示图片">选择媒体</button>
                      <div class="yunyi-download-default-tip">
                        <div class="yunyi-download-default-tip__label">默认微信提示图</div>
                        <img src="<?php echo esc_url($default_wechat_tip); ?>" alt="默认微信提示图" />
                      </div>
                    </td>
                  </tr>
                </table>
              </div>
              <div class="yunyi-download-group">
                <h3>Windows</h3>
                <table class="form-table" role="presentation">
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_windows_url">Windows 下载地址</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_windows_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][windows_url]" value="<?php echo esc_attr($config["windows_url"]); ?>" class="regular-text" />
                      <button type="button" class="button yunyi-download-media-button" data-target="<?php echo esc_attr($input_prefix); ?>_windows_url" data-allowed="application" data-title="选择 Windows 安装包">选择媒体</button>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row">微信下载提示</th>
                    <td>
                      <label>
                        <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][wechat_tip_windows]" value="1" <?php checked(1, $config["wechat_tip_windows"]); ?> />
                        启用
                      </label>
                    </td>
                  </tr>
                </table>
              </div>
              <div class="yunyi-download-group">
                <h3>macOS</h3>
                <table class="form-table" role="presentation">
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_mac_apple_silicon_url">Apple 芯片</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_mac_apple_silicon_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][mac_apple_silicon_url]" value="<?php echo esc_attr($config["mac_apple_silicon_url"]); ?>" class="regular-text" />
                      <button type="button" class="button yunyi-download-media-button" data-target="<?php echo esc_attr($input_prefix); ?>_mac_apple_silicon_url" data-allowed="application" data-title="选择 macOS Apple 芯片安装包">选择媒体</button>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_mac_intel_url">Intel 处理器</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_mac_intel_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][mac_intel_url]" value="<?php echo esc_attr($config["mac_intel_url"]); ?>" class="regular-text" />
                      <button type="button" class="button yunyi-download-media-button" data-target="<?php echo esc_attr($input_prefix); ?>_mac_intel_url" data-allowed="application" data-title="选择 macOS Intel 安装包">选择媒体</button>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_mac_store_url">商店版</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_mac_store_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][mac_store_url]" value="<?php echo esc_attr($config["mac_store_url"]); ?>" class="regular-text" />
                    </td>
                  </tr>
                  <tr>
                    <th scope="row">微信下载提示</th>
                    <td>
                      <label>
                        <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][wechat_tip_macos]" value="1" <?php checked(1, $config["wechat_tip_macos"]); ?> />
                        启用
                      </label>
                    </td>
                  </tr>
                </table>
              </div>
              <div class="yunyi-download-group">
                <h3>Android</h3>
                <table class="form-table" role="presentation">
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_android_url">Android 下载地址</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_android_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][android_url]" value="<?php echo esc_attr($config["android_url"]); ?>" class="regular-text" />
                      <button type="button" class="button yunyi-download-media-button" data-target="<?php echo esc_attr($input_prefix); ?>_android_url" data-allowed="application" data-title="选择 Android 安装包">选择媒体</button>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_android_qr_url">Android 二维码图片地址（可选）</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_android_qr_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][android_qr_url]" value="<?php echo esc_attr($config["android_qr_url"]); ?>" class="regular-text" />
                      <button type="button" class="button yunyi-download-media-button" data-target="<?php echo esc_attr($input_prefix); ?>_android_qr_url" data-allowed="image" data-title="选择 Android 二维码">选择媒体</button>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row">微信下载提示</th>
                    <td>
                      <label>
                        <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][wechat_tip_android]" value="1" <?php checked(1, $config["wechat_tip_android"]); ?> />
                        启用
                      </label>
                    </td>
                  </tr>
                </table>
              </div>
              <div class="yunyi-download-group">
                <h3>iOS</h3>
                <table class="form-table" role="presentation">
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_ios_app_store_url">iOS App Store 地址</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_ios_app_store_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][ios_app_store_url]" value="<?php echo esc_attr($config["ios_app_store_url"]); ?>" class="regular-text" />
                    </td>
                  </tr>
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_ios_qr_url">iOS 二维码图片地址（可选）</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_ios_qr_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][ios_qr_url]" value="<?php echo esc_attr($config["ios_qr_url"]); ?>" class="regular-text" />
                      <button type="button" class="button yunyi-download-media-button" data-target="<?php echo esc_attr($input_prefix); ?>_ios_qr_url" data-allowed="image" data-title="选择 iOS 二维码">选择媒体</button>
                    </td>
                  </tr>
                  <tr>
                    <th scope="row">微信下载提示</th>
                    <td>
                      <label>
                        <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][wechat_tip_ios]" value="1" <?php checked(1, $config["wechat_tip_ios"]); ?> />
                        启用
                      </label>
                    </td>
                  </tr>
                </table>
              </div>
              <div class="yunyi-download-group">
                <h3>浏览器版</h3>
                <table class="form-table" role="presentation">
                  <tr>
                    <th scope="row"><label for="<?php echo esc_attr($input_prefix); ?>_web_url">浏览器版地址</label></th>
                    <td>
                      <input type="url" id="<?php echo esc_attr($input_prefix); ?>_web_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][web_url]" value="<?php echo esc_attr($config["web_url"]); ?>" class="regular-text" />
                    </td>
                  </tr>
                  <tr>
                    <th scope="row">微信下载提示</th>
                    <td>
                      <label>
                        <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][<?php echo esc_attr($safe_id); ?>][wechat_tip_web]" value="1" <?php checked(1, $config["wechat_tip_web"]); ?> />
                        启用
                      </label>
                    </td>
                  </tr>
                </table>
              </div>
            </div>
            <p>
              <button type="button" class="button yunyi-download-remove-config">删除此配置</button>
            </p>
            <hr />
          </div>
        <?php } ?>
      </div>
      <p>
        <button type="button" class="button button-primary" id="yunyi-download-add-config">新增配置</button>
      </p>
      <script type="text/template" id="yunyi-download-config-template">
        <div class="yunyi-download-config" data-config-id="__ID__">
          <h2>
            配置名称
            <input type="text" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][name]" value="新配置" class="regular-text" />
          </h2>
          <input type="hidden" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][id]" value="__ID__" />
          <div class="yunyi-download-config__groups">
            <div class="yunyi-download-group">
              <h3>微信提示</h3>
              <table class="form-table" role="presentation">
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___wechat_tip_url">微信提示图片</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___wechat_tip_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][wechat_tip_url]" value="" class="regular-text" />
                    <button type="button" class="button yunyi-download-media-button" data-target="yunyi_download___ID___wechat_tip_url" data-allowed="image" data-title="选择微信提示图片">选择媒体</button>
                    <div class="yunyi-download-default-tip">
                      <div class="yunyi-download-default-tip__label">默认微信提示图</div>
                      <img src="<?php echo esc_url($default_wechat_tip); ?>" alt="默认微信提示图" />
                    </div>
                  </td>
                </tr>
              </table>
            </div>
            <div class="yunyi-download-group">
              <h3>Windows</h3>
              <table class="form-table" role="presentation">
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___windows_url">Windows 下载地址</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___windows_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][windows_url]" value="" class="regular-text" />
                    <button type="button" class="button yunyi-download-media-button" data-target="yunyi_download___ID___windows_url" data-allowed="application" data-title="选择 Windows 安装包">选择媒体</button>
                  </td>
                </tr>
                <tr>
                  <th scope="row">微信下载提示</th>
                  <td>
                    <label>
                      <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][wechat_tip_windows]" value="1" />
                      启用
                    </label>
                  </td>
                </tr>
              </table>
            </div>
            <div class="yunyi-download-group">
              <h3>macOS</h3>
              <table class="form-table" role="presentation">
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___mac_apple_silicon_url">macOS Apple 芯片下载地址</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___mac_apple_silicon_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][mac_apple_silicon_url]" value="" class="regular-text" />
                    <button type="button" class="button yunyi-download-media-button" data-target="yunyi_download___ID___mac_apple_silicon_url" data-allowed="application" data-title="选择 macOS Apple 芯片安装包">选择媒体</button>
                  </td>
                </tr>
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___mac_intel_url">macOS Intel 下载地址</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___mac_intel_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][mac_intel_url]" value="" class="regular-text" />
                    <button type="button" class="button yunyi-download-media-button" data-target="yunyi_download___ID___mac_intel_url" data-allowed="application" data-title="选择 macOS Intel 安装包">选择媒体</button>
                  </td>
                </tr>
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___mac_store_url">macOS 商店版下载地址</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___mac_store_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][mac_store_url]" value="" class="regular-text" />
                  </td>
                </tr>
                <tr>
                  <th scope="row">微信下载提示</th>
                  <td>
                    <label>
                      <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][wechat_tip_macos]" value="1" />
                      启用
                    </label>
                  </td>
                </tr>
              </table>
            </div>
            <div class="yunyi-download-group">
              <h3>Android</h3>
              <table class="form-table" role="presentation">
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___android_url">Android 下载地址</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___android_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][android_url]" value="" class="regular-text" />
                    <button type="button" class="button yunyi-download-media-button" data-target="yunyi_download___ID___android_url" data-allowed="application" data-title="选择 Android 安装包">选择媒体</button>
                  </td>
                </tr>
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___android_qr_url">Android 二维码图片地址（可选）</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___android_qr_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][android_qr_url]" value="" class="regular-text" />
                    <button type="button" class="button yunyi-download-media-button" data-target="yunyi_download___ID___android_qr_url" data-allowed="image" data-title="选择 Android 二维码">选择媒体</button>
                  </td>
                </tr>
                <tr>
                  <th scope="row">微信下载提示</th>
                  <td>
                    <label>
                      <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][wechat_tip_android]" value="1" />
                      启用
                    </label>
                  </td>
                </tr>
              </table>
            </div>
            <div class="yunyi-download-group">
              <h3>iOS</h3>
              <table class="form-table" role="presentation">
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___ios_app_store_url">iOS App Store 地址</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___ios_app_store_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][ios_app_store_url]" value="" class="regular-text" />
                  </td>
                </tr>
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___ios_qr_url">iOS 二维码图片地址（可选）</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___ios_qr_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][ios_qr_url]" value="" class="regular-text" />
                    <button type="button" class="button yunyi-download-media-button" data-target="yunyi_download___ID___ios_qr_url" data-allowed="image" data-title="选择 iOS 二维码">选择媒体</button>
                  </td>
                </tr>
                <tr>
                  <th scope="row">微信下载提示</th>
                  <td>
                    <label>
                      <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][wechat_tip_ios]" value="1" />
                      启用
                    </label>
                  </td>
                </tr>
              </table>
            </div>
            <div class="yunyi-download-group">
              <h3>浏览器版</h3>
              <table class="form-table" role="presentation">
                <tr>
                  <th scope="row"><label for="yunyi_download___ID___web_url">浏览器版地址</label></th>
                  <td>
                    <input type="url" id="yunyi_download___ID___web_url" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][web_url]" value="" class="regular-text" />
                  </td>
                </tr>
                <tr>
                  <th scope="row">微信下载提示</th>
                  <td>
                    <label>
                      <input type="checkbox" name="<?php echo esc_attr(YUNYI_DOWNLOAD_OPTION_KEY); ?>[configs][__ID__][wechat_tip_web]" value="1" />
                      启用
                    </label>
                  </td>
                </tr>
              </table>
            </div>
          </div>
          <p>
            <button type="button" class="button yunyi-download-remove-config">删除此配置</button>
          </p>
          <hr />
        </div>
      </script>
      <?php submit_button(); ?>
    </form>
  </div>
  <?php
}

/** 注册设置页入口 */
function yunyi_download_register_settings_menu() {
  add_options_page(
    "云翼下载中心设置",
    "云翼下载中心",
    "manage_options",
    "yunyi-download-settings",
    "yunyi_download_render_settings_page"
  );
}

add_action("admin_menu", "yunyi_download_register_settings_menu");

/** 渲染下载中心短代码（$atts 为短代码参数） */
function yunyi_download_render_shortcode($atts) {
  /** 插件资源基础地址 */
  $asset_base = plugin_dir_url(__FILE__) . "assets/";
  /** 图标资源目录 */
  $icon_base = $asset_base . "images/icons/";
  /** 短代码属性 */
  $attributes = is_array($atts) ? $atts : array();
  /** 目标配置 ID */
  $config_id = isset($attributes["config_id"]) ? sanitize_key($attributes["config_id"]) : "";
  /** 当前配置 */
  $settings = yunyi_download_get_config_by_id($config_id);

  /** Android 二维码地址（无配置则为空） */
  $android_qr = $settings["android_qr_url"] ? $settings["android_qr_url"] : "";
  /** iOS 二维码地址（无配置则为空） */
  $ios_qr = $settings["ios_qr_url"] ? $settings["ios_qr_url"] : "";
  /** 是否存在 Windows 下载地址 */
  $has_windows_url = $settings["windows_url"] ? true : false;
  /** 是否存在 macOS Apple 芯片下载地址 */
  $has_mac_apple_url = $settings["mac_apple_silicon_url"] ? true : false;
  /** 是否存在 macOS Intel 下载地址 */
  $has_mac_intel_url = $settings["mac_intel_url"] ? true : false;
  /** 是否存在 macOS 商店版下载地址 */
  $has_mac_store_url = $settings["mac_store_url"] ? true : false;
  /** 是否存在 macOS 下载地址 */
  $has_mac_url = $has_mac_apple_url || $has_mac_intel_url || $has_mac_store_url;
  /** 是否存在 Android 下载入口 */
  $has_android_entry = ($settings["android_url"] ? true : false) || ($android_qr ? true : false);
  /** 是否存在 iOS 下载入口 */
  $has_ios_entry = ($settings["ios_app_store_url"] ? true : false) || ($ios_qr ? true : false);
  /** 是否存在浏览器版地址 */
  $has_web_url = $settings["web_url"] ? true : false;
  /** 微信提示图地址 */
  $wechat_tip = $settings["wechat_tip_url"] ? $settings["wechat_tip_url"] : $asset_base . "images/wechatTip.png";
  /** 下载按钮图标 */
  $down_icon = $icon_base . "down.svg";
  /** App Store 图标 */
  $app_store_icon = $icon_base . "AppStore.svg";

  /** 平台按钮配置 */
  $items = array();

  if ($has_windows_url) {
    $items[] = array(
      "label" => "Windows",
      "value" => "windows",
      "icon" => $icon_base . "windows.svg",
    );
  }

  if ($has_mac_url) {
    $items[] = array(
      "label" => "macOS",
      "value" => "macos",
      "icon" => $icon_base . "apple.svg",
    );
  }

  if ($has_android_entry) {
    $items[] = array(
      "label" => "Android",
      "value" => "android",
      "icon" => $icon_base . "android.svg",
    );
  }

  if ($has_ios_entry) {
    $items[] = array(
      "label" => "iOS",
      "value" => "ios",
      "icon" => $icon_base . "apple.svg",
    );
  }

  if ($has_web_url) {
    $items[] = array(
      "label" => "浏览器版",
      "value" => "web",
      "icon" => $icon_base . "chrome.svg",
    );
  }
  /** 是否存在下载入口 */
  $has_download_items = !empty($items);

  /** 前端配置（供 JS 读取） */
  $config = array(
    "windowsUrl" => $settings["windows_url"],
    "macAppleSiliconUrl" => $settings["mac_apple_silicon_url"],
    "macIntelUrl" => $settings["mac_intel_url"],
    "macStoreUrl" => $settings["mac_store_url"],
    "androidUrl" => $settings["android_url"],
    "iosAppStoreUrl" => $settings["ios_app_store_url"],
    "webUrl" => $settings["web_url"],
    "androidQrUrl" => $android_qr,
    "iosQrUrl" => $ios_qr,
    "wechatTipWindows" => !empty($settings["wechat_tip_windows"]),
    "wechatTipMacos" => !empty($settings["wechat_tip_macos"]),
    "wechatTipAndroid" => !empty($settings["wechat_tip_android"]),
    "wechatTipIos" => !empty($settings["wechat_tip_ios"]),
    "wechatTipWeb" => !empty($settings["wechat_tip_web"]),
  );

  /** JSON 配置字符串 */
  $config_json = wp_json_encode($config);

  /** 注册并加载资源 */
  wp_enqueue_style(
    "yunyi-download-style",
    $asset_base . "css/download-center.css",
    array(),
    YUNYI_DOWNLOAD_VERSION
  );

  wp_enqueue_script(
    "yunyi-download-script",
    $asset_base . "js/download-center.js",
    array(),
    YUNYI_DOWNLOAD_VERSION,
    true
  );

  ob_start();
  ?>
  <div class="yunyi-download" data-config="<?php echo esc_attr($config_json); ?>">
    <?php if ($has_download_items) { ?>
      <div class="downloadType">
        <?php foreach ($items as $item) { ?>
          <div class="item" data-platform="<?php echo esc_attr($item["value"]); ?>" role="button" tabindex="0">
            <img class="icon" src="<?php echo esc_url($item["icon"]); ?>" alt="<?php echo esc_attr($item["label"]); ?>" />
            <div class="text"><?php echo esc_html($item["label"]); ?></div>
            <span class="current">本机</span>
          </div>
        <?php } ?>
      </div>

      <div class="wechatTip" aria-hidden="true">
        <img src="<?php echo esc_url($wechat_tip); ?>" alt="微信内打开提示" />
      </div>
    <?php } else { ?>
      <div class="yunyi-download-empty">
        暂无可用下载地址，请前往后台「设置 &gt; 下载中心」完成配置。
      </div>
    <?php } ?>

    <?php if ($has_mac_url) { ?>
      <div class="yunyi-download-dialog" data-dialog="mac" aria-hidden="true">
        <div class="yunyi-download-dialog__mask" aria-hidden="true"></div>
        <div class="yunyi-download-dialog__panel" role="dialog" aria-modal="true" aria-label="下载macOS版">
          <div class="yunyi-download-dialog__header">下载macOS版</div>
          <div class="yunyi-download-dialog__content">
            <div class="dialog-row">
              <?php if ($has_mac_apple_url) { ?>
                <div class="downloadBtn" data-action="download-mac-apple">
                  <img class="icon" src="<?php echo esc_url($down_icon); ?>" alt="" />
                  <div class="right">
                    <div class="title">立即下载（适用于Apple芯片）</div>
                  </div>
                </div>
              <?php } ?>
              <?php if ($has_mac_intel_url) { ?>
                <div class="downloadBtn" data-action="download-mac-intel">
                  <img class="icon" src="<?php echo esc_url($down_icon); ?>" alt="" />
                  <div class="right">
                    <div class="title">立即下载（适用于Intel处理器）</div>
                  </div>
                </div>
              <?php } ?>
              <?php if ($has_mac_store_url) { ?>
                <div class="downloadBtn" data-action="download-mac-store">
                  <img class="icon" src="<?php echo esc_url($app_store_icon); ?>" alt="App Store" />
                  <div class="right">
                    <div class="title">打开 Mac App Store</div>
                  </div>
                </div>
              <?php } ?>
            </div>
          </div>
          <div class="yunyi-download-dialog__footer">
            <button type="button" class="yunyi-download-dialog__close">关闭</button>
          </div>
        </div>
      </div>
    <?php } ?>

    <?php if ($android_qr) { ?>
      <div class="yunyi-download-dialog" data-dialog="android" aria-hidden="true">
        <div class="yunyi-download-dialog__mask" aria-hidden="true"></div>
        <div class="yunyi-download-dialog__panel" role="dialog" aria-modal="true" aria-label="下载Android版">
          <div class="yunyi-download-dialog__header">下载Android版</div>
          <div class="yunyi-download-dialog__content">
            <div class="dialog-row">
              <div class="dialog-qr">
                <img src="<?php echo esc_url($android_qr); ?>" alt="Android 下载二维码" />
                <span>扫描二维码下载</span>
              </div>
              <?php if ($settings["android_url"]) { ?>
                <div class="downloadBtn" data-action="download-android">
                  <img class="icon" src="<?php echo esc_url($down_icon); ?>" alt="" />
                  <div class="right">
                    <div class="title">立即下载Apk安装包</div>
                  </div>
                </div>
              <?php } ?>
            </div>
          </div>
          <div class="yunyi-download-dialog__footer">
            <button type="button" class="yunyi-download-dialog__close">关闭</button>
          </div>
        </div>
      </div>
    <?php } ?>

    <?php if ($ios_qr) { ?>
      <div class="yunyi-download-dialog" data-dialog="ios" aria-hidden="true">
        <div class="yunyi-download-dialog__mask" aria-hidden="true"></div>
        <div class="yunyi-download-dialog__panel" role="dialog" aria-modal="true" aria-label="下载iOS版">
          <div class="yunyi-download-dialog__header">下载iOS版</div>
          <div class="yunyi-download-dialog__content">
            <div class="dialog-row">
              <div class="dialog-qr">
                <img src="<?php echo esc_url($ios_qr); ?>" alt="iOS 下载二维码" />
                <span>扫描二维码下载</span>
              </div>
              <?php if ($settings["ios_app_store_url"]) { ?>
                <div class="downloadBtn" data-action="download-ios">
                  <img class="icon" src="<?php echo esc_url($app_store_icon); ?>" alt="App Store" />
                  <div class="right">
                    <div class="title">打开App Store</div>
                  </div>
                </div>
              <?php } ?>
            </div>
          </div>
          <div class="yunyi-download-dialog__footer">
            <button type="button" class="yunyi-download-dialog__close">关闭</button>
          </div>
        </div>
      </div>
    <?php } ?>
  </div>
  <?php
  return ob_get_clean();
}

/** 注册短代码（短代码标识为 yunyi-download） */
function yunyi_download_register_shortcodes() {
  add_shortcode("yunyi-download", "yunyi_download_render_shortcode");
}

add_action("init", "yunyi_download_register_shortcodes");

/** 渲染区块输出（$attributes 为区块属性） */
function yunyi_download_render_block($attributes) {
  /** 区块属性 */
  $block_attrs = is_array($attributes) ? $attributes : array();
  /** 配置 ID */
  $config_id = isset($block_attrs["configId"]) ? sanitize_key($block_attrs["configId"]) : "";

  return yunyi_download_render_shortcode(array("config_id" => $config_id));
}

/** 注册区块（用于区块编辑器插入） */
function yunyi_download_register_block() {
  /** 区块脚本地址 */
  $block_script = plugin_dir_url(__FILE__) . "assets/js/download-center-block.js";
  /** 插件资源基础地址 */
  $asset_base = plugin_dir_url(__FILE__) . "assets/";
  /** 配置列表 */
  $configs = yunyi_download_get_config_list();
  /** 区块配置列表 */
  $config_options = array();

  foreach ($configs as $config) {
    /** 配置 ID */
    $config_id = isset($config["id"]) ? $config["id"] : "";
    /** 配置名称 */
    $config_name = isset($config["name"]) ? $config["name"] : "配置";

    if ($config_id) {
      $config_options[] = array(
        "id" => $config_id,
        "name" => $config_name,
      );
    }
  }

  wp_register_style(
    "yunyi-download-block-style",
    $asset_base . "css/download-center.css",
    array(),
    YUNYI_DOWNLOAD_VERSION
  );

  wp_register_script(
    "yunyi-download-block-editor",
    $block_script,
    array("wp-blocks", "wp-element", "wp-editor", "wp-components", "wp-i18n", "wp-server-side-render"),
    YUNYI_DOWNLOAD_VERSION,
    true
  );

  wp_localize_script(
    "yunyi-download-block-editor",
    "yunyiDownloadBlockData",
    array(
      "configs" => $config_options,
    )
  );

  register_block_type(
    "yunyi-download/download-center",
    array(
      "editor_script" => "yunyi-download-block-editor",
      "style" => "yunyi-download-block-style",
      "editor_style" => "yunyi-download-block-style",
      "attributes" => array(
        /** 区块选择的配置 ID */
        "configId" => array(
          "type" => "string",
          "default" => "",
        ),
      ),
      "render_callback" => "yunyi_download_render_block",
    )
  );
}

add_action("init", "yunyi_download_register_block");

/** 设置页加载媒体选择脚本（$hook 为当前页面 hook） */
function yunyi_download_enqueue_admin_assets($hook) {
  if ($hook !== "settings_page_yunyi-download-settings") {
    return;
  }

  /** 插件资源基础地址 */
  $asset_base = plugin_dir_url(__FILE__) . "assets/";

  wp_enqueue_media();
  wp_enqueue_style(
    "yunyi-download-admin-style",
    $asset_base . "css/download-center-admin.css",
    array(),
    YUNYI_DOWNLOAD_VERSION
  );
  wp_enqueue_script(
    "yunyi-download-admin",
    $asset_base . "js/download-center-admin.js",
    array("jquery"),
    YUNYI_DOWNLOAD_VERSION,
    true
  );
}

add_action("admin_enqueue_scripts", "yunyi_download_enqueue_admin_assets");
