<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="assets/images/logo/begonia-dark.svg">
    <img src="assets/images/logo/begonia.svg" alt="Begonia" width="360">
  </picture>
</p>

<p align="center"><strong>一款简洁却强大、采用卡片式界面的 Typecho 主题</strong></p>

<p align="center">
  <img alt="Version 1.0.0" src="https://img.shields.io/badge/version-1.0.0-FA5D19?style=flat-square">
  <img alt="Typecho 1.3+" src="https://img.shields.io/badge/Typecho-1.3%2B-FA5D19?style=flat-square">
  <img alt="PHP 8.0+" src="https://img.shields.io/badge/PHP-8.0%2B-FA5D19?style=flat-square">
  <img alt="MIT License" src="https://img.shields.io/badge/License-MIT-FA5D19?style=flat-square">
</p>

<p align="center">简体中文 | <a href="README.en.md">English</a></p>

![Begonia 主题预览](docs/imgs/screenshot-home-mockup-branded.jpg)

## 简介

Begonia 是为 Typecho 1.3 打造的卡片式主题，界面与交互由作者的 Hugo 主题 `inaline-theme` 迁移而来。主题提供首页一言打字机、多图封面背景、文章卡片与侧边栏卡片、亮 / 暗色模式、无刷新切页，以及完整增强的 Markdown 阅读体验；评论、搜索、统计、Sitemap、Robots.txt 与后台设置全部内置，无需安装任何插件。

## 特性

### 界面与体验

- **卡片式界面**：毛玻璃 Hero 卡片、文章卡片、侧边栏卡片，桌面与移动端自适应
- **整页封面背景**：多张封面随机展示，可使用 Hero 卡片上的箭头交叉淡入切换
- **一言打字机**：首页短句逐字打出、随机轮换，鼠标悬停时暂停
- **首页轮播**：后台可视化添加文章或外部链接，支持自动播放与触屏滑动
- **亮 / 暗色模式**：跟随系统并可手动切换
- **Swup 无刷新切页**：页面切换带过渡动效，尊重系统「减少动态效果」设置
- **侧边栏**：博主名片与社交链接、文章目录、最新文章、近期评论、多级分类（可折叠）与标签

### 内容与 Markdown

- **Markdown 增强**：GFM Alerts（`> [!NOTE]` 等五种类型）、任务列表、表格
- **代码高亮**：服务端语法高亮，代码窗口带行号、复制、折叠与自动换行
- **数学公式**：`$...$` 与 `$$...$$` 在服务端渲染为 MathML，无需前端脚本
- **短代码**：`checkbox`、`bilibili`、`tabs`、`notice`，可在编辑器工具栏一键插入
- **文章目录**：自动为正文标题生成锚点并提取侧栏目录
- **动态（说说）**：无需插件，支持多图（每行 2 / 3 张）、动态列表页与多种详情链接样式
- **丰富页面模板**：带大图 / 无大图自定义页、动态列表页、归档页（含发布热力图）、标签索引、分类索引、搜索页
- **友链页**：以可视化列表维护友链，卡片显示域名、轮换封面与 RSS 入口

### 功能

- **服务端搜索**：全屏搜索浮层 + 搜索页分页，不依赖前端索引；支持多关键词与结果高亮
- **原生评论**：首屏服务端直出，支持排序、分页、回复、刷新与 Markdown 预览
- **评论增强**：评论设备信息与 IP 属地、评论者角色标签、可配置头像服务（默认 WeAvatar）与 QQ 邮箱头像
- **数据统计**：访问量 / 访客（Cookie 去重）与文章阅读量，后台「数据统计」查看访问、发布、评论趋势
- **SEO**：独立 meta / Open Graph / JSON-LD，文章与页面可单独设置 SEO 关键词与简介，可配置 Sitemap / Sitemap.txt / Robots.txt

### 后台

- **Begonia 菜单**：主题设置、功能设置、数据统计三套后台页面
- **可视化编辑**：导航菜单、轮播、社交链接、友链、动态配图、分类图标与简介均可表单化操作
- **编辑器增强**：行号栏、自动折行 / 横向滚动切换、短代码插入弹窗、图标选择器

## 系统要求

- Typecho 1.3.0 及以上
- PHP 8.0 及以上（开发与测试环境为 PHP 8.4），需启用 `mbstring` 扩展；`curl` 扩展可选，用于评论 IP 属地查询
- 现代浏览器（支持 CSS 变量与 ES6）

## 安装

1. 将主题放入 Typecho 的 `usr/themes/` 目录，**目录名保持为 `begonia`**：

   ```bash
   cd usr/themes
   git clone https://github.com/Inaline/typecho-theme-begonia.git begonia
   ```

   也可以从 Releases 下载压缩包，解压到 `usr/themes/begonia`。

2. 登录 Typecho 后台，进入 **外观**，找到 **Begonia** 并点击 **启用**。
3. 建议到 **设置 → 永久链接** 选择一种美观的链接格式（主题兼容 Typecho 的各类永久链接设置）。
4. 进入后台顶部菜单 **Begonia**，按需完成主题设置与功能设置。

> 更新主题时直接覆盖主题目录中的文件即可（请先备份自己的修改）。根目录 `config.php` 中的 `mode` 默认为 `release`；开发调试时可改为 `debug`。

## 页面模板

新建独立页面时，可在「自定义模板」中选择：

| 模板名称 | 文件 | 用途 |
| --- | --- | --- |
| 带顶部大图的自定义页 | `page-hero.php` | 带顶部大图的页面，适合「关于」等 |
| 无顶部大图的自定义页 | `page-plain.php` | 普通页面与友链页（附带友链设置面板） |
| 动态列表页 | `page-moments.php` | 动态（说说）列表，可设置背景大图、头像、用户名与签名 |
| 归档页 | `page-archives.php` | 按年份浏览文章归档，含发布热力图 |
| 标签索引页 | `page-tags.php` | 全部标签一览 |
| 分类索引页 | `page-categories.php` | 多级分类索引 |
| 搜索页 | `page-search.php` | 搜索结果页，可建多个并在功能设置中指定使用哪一个 |
| 默认 | `page.php` | 普通独立页面 |

- **搜索**：不创建搜索页也能使用——主题会自动在 `/search/` 提供默认搜索页。创建了搜索页模板页面时，可在 **Begonia → 功能设置 → 搜索** 中指定使用的页面与每页结果数。
- **动态**：发布动态时将文章的「文章类型」选为「动态」，填写内容与配图即可（标题与链接自动生成，不会出现在首页文章列表）。新建一个独立页面并选择「动态列表页」模板作为动态列表；说说详情链接样式在 **Begonia → 功能设置 → 永久链接** 中设置。
- **友链**：新建独立页面并选择「无顶部大图的自定义页」模板，页面下方会出现「友链设置」面板，可添加友好站点的图标、名称、链接、简介、截图与 RSS。在正文中使用 `{{links}}` 可指定友链卡片的位置，不写则显示在正文最前面。
- **归档 / 标签 / 分类索引**：分别新建独立页面并选择对应模板即可。

## Markdown 与短代码

正文支持 Markdown 及以下扩展：

- GFM Alerts：`> [!NOTE]` / `> [!TIP]` / `> [!IMPORTANT]` / `> [!WARNING]` / `> [!CAUTION]`
- 任务列表：`- [x] 已完成` / `- [ ] 未完成`
- 表格、删除线等常见语法
- 代码块：服务端语法高亮，输出带行号、复制、折叠与自动换行的代码窗口
- 数学公式：行内 `$...$`、块级 `$$...$$`（TeX 语法，服务端转换为 MathML）
- 目录：自动为正文标题生成锚点并提取到侧边栏

短代码采用 Hugo 风格语法 `{{< 名称 参数 >}}`：

| 短代码 | 作用 | 示例 |
| --- | --- | --- |
| `checkbox` | 只读复选框 | `{{< checkbox checked label="已完成" >}}` |
| `bilibili` | 嵌入 Bilibili 视频（`bvid` 或 `aid`） | `{{< bilibili bvid="BV1oK411q7mp" page="1" >}}` |
| `tabs` / `tab` | 标签页 | 见下方示例 |
| `notice` | 提示块（与 GFM Alerts 同款样式） | `{{< notice tip title="提示" >}}正文{{< /notice >}}` |

标签页写法：

```markdown
{{< tabs >}}
{{< tab name="标签一" >}}
面板内容
{{< /tab >}}
{{< tab name="标签二" icon="fa-solid fa-code" >}}
面板内容
{{< /tab >}}
{{< /tabs >}}
```

> 在后台撰写文章或页面时，Markdown 工具栏会显示短代码按钮，点击即可通过弹窗填写参数并插入，无需手写。

## 后台设置

启用主题后，后台顶部会出现 **Begonia** 菜单：

- **主题设置**：站点信息、标题栏（Logo 与导航菜单）、首页顶部（头像、封面、短句）、首页轮播、文章、侧边栏、页脚、自定义 HTML、关于
- **功能设置**：永久链接（说说详情链接样式、RSS / Sitemap / Robots.txt 地址）、Sitemap、Robots.txt、搜索、头像、评论
- **数据统计**：站点概览、访问统计、发布统计与评论统计

## 配置文件

主题根目录的 `config.php` 提供少量本地配置：

```php
return [
    'mode' => 'release', // 运行模式：release / debug
    'begonia_url' => 'https://inaline.net', // 预留：公告与版本更新信息的来源地址
];
```

- `mode`：默认为 `release`，隐藏错误详情；开发调试时改为 `debug` 可显示详细错误与调试面板。
- 图标与后台统计图表分别从 BootCDN 加载 Font Awesome 6 与 Chart.js；无法访问该 CDN 时图标或图表将无法显示。

## 更多截图

| 桌面端 | 移动端 |
| --- | --- |
| <img src="docs/imgs/screenshot-home.jpg" width="540" alt="桌面端首页截图"> | <img src="docs/imgs/screenshot-home-mobile.jpg" width="200" alt="移动端首页截图"> |

## 更新内容

### v1.0.0（2026-12-26）

首个正式版本：

- 卡片式界面：毛玻璃 Hero 卡片、文章卡片、侧边栏卡片、亮 / 暗色模式与响应式布局
- 首页一言打字机、多图封面背景切换与可视化首页轮播
- Markdown 增强：GFM Alerts、任务列表、表格、服务端代码高亮与代码窗口、数学公式（MathML）
- 内置短代码 `checkbox`、`bilibili`、`tabs`、`notice`，支持后台工具栏弹窗插入
- 动态（说说）：文章类型切换、多图布局、动态列表页与可配置的详情链接样式
- 独立页面模板：自定义页、动态列表页、归档页（含热力图）、标签索引、分类索引、搜索页与友链页
- 服务端搜索（全屏浮层 + 搜索页分页）与 Typecho 原生评论增强（设备信息与 IP 属地、角色标签、可配置头像服务）
- 访问统计、文章阅读量与后台「数据统计」（访问 / 发布 / 评论趋势）
- SEO：meta / Open Graph / JSON-LD、独立 SEO 字段与 Sitemap / Sitemap.txt / Robots.txt
- 后台「Begonia」菜单：主题设置、功能设置、数据统计，以及编辑器增强（行号、折行切换、短代码弹窗、图标选择器）

## 目录结构

```
begonia/
├── index.php / post.php / page-*.php   根模板
├── components/    页面组件
├── core/          核心逻辑（数据查询、配置、路由、渲染管线等）
├── shortcodes/    内置短代码
├── admin/         后台设置页与编辑器增强脚本
├── library/       第三方 PHP 库（highlight.php、phactorial）
├── assets/        样式、脚本、字体与图片
├── docs/          文档与截图
└── DESIGN.md      设计与迁移说明
```

## 开源协议与致谢

本主题采用 [MIT License](LICENSE) 开源。

- `assets/images/logo/` 下的 Begonia Logo 作品版权归 Inaline Studio 所有，不在 MIT 协议范围内。
- 第三方库与资源：
  - [Typecho](https://typecho.org/) — 博客平台（内置 Markdown 解析器 HyperDown）
  - [highlight.php](https://github.com/scrivo/highlight.php)（BSD-3-Clause）— 服务端代码高亮
  - [phactorial](https://github.com/One-Learning-Community/phactorial)（MIT）— TeX → MathML 数学公式渲染
  - [Swup](https://swup.js.org/)（MIT）— 页面切换动画
  - [Font Awesome Free](https://fontawesome.com/)（CC BY 4.0 / SIL OFL 1.1 / MIT）— 图标
  - [Chart.js](https://www.chartjs.org/)（MIT）— 后台统计图表
  - 字体：汉仪唐美人（HYTangMeiRen）、JetBrains Mono / 霞鹜文楷（JetBrainsLxgwNerdMono），版权归原作者所有

界面设计源自作者的 Hugo 主题 `inaline-theme`。感谢 Typecho 提供简洁好用的博客平台。
