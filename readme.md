# 云翼下载中心

版本：1.0.0  
作者：yyfn  
插件主页：https://github.com/yyfn/yunyi-download-wordpress

## 简介
云翼下载中心是一个纯 HTML/CSS/JS 的 WordPress 下载中心插件，可在后台配置多套下载方案，并通过区块或短代码插入页面/文章。

## 功能概览
- 多套下载配置：每套配置独立管理，互不影响
- 平台入口：Windows、macOS（Apple 芯片 / Intel / 商店版）、Android、iOS、浏览器版
- 二维码支持：Android 与 iOS 可配置二维码（可选）
- 微信提示：可配置微信提示图，并对每个平台单独开启提示
- 媒体库选择：下载地址与二维码可直接从媒体库选择
- 空态提示：当没有任何下载地址时，前端显示提示文案

## 安装方式
1. 将插件目录上传至 `wp-content/plugins/yunyi-download/`。
2. 在后台插件列表启用「云翼下载中心」。

## 使用方式
### 区块（Block）
在区块编辑器中搜索并插入「下载中心」区块，然后在右侧面板选择要使用的配置。

区块名称：`yunyi-download/download-center`

### 短代码（Shortcode）
```
[yunyi-download]
```
指定配置：
```
[yunyi-download config_id="your_config_id"]
```

## 后台配置
路径：**设置 → 云翼下载中心**

每套配置包含：
- Windows 下载地址
- macOS Apple 芯片 / Intel / 商店版下载地址
- Android 下载地址 + 二维码（可选）
- iOS App Store 地址 + 二维码（可选）
- 浏览器版地址
- 微信提示图片（可选，未配置则使用插件默认图片）
- 各平台微信提示开关（Windows/macOS/Android/iOS/浏览器版）

支持新增/删除配置，并可为每套配置命名。

## 前端表现说明
- 未配置任何下载地址时，会显示提示文本：
  “暂无可用下载地址，请前往后台「设置 > 下载中心」完成配置。”
- 当配置了二维码时，Android/iOS 会展示二维码弹窗。

## 目录结构（核心文件）
- 插件入口：`yunyi-download.php`
- 前端样式：`assets/css/download-center.css`
- 前端脚本：`assets/js/download-center.js`
- 后台脚本：`assets/js/download-center-admin.js`
- 后台样式：`assets/css/download-center-admin.css`
- 静态资源：`assets/images/`
