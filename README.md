# 全景 CMS

基于 `ThinkPHP 8` 的多应用内容管理系统，面向企业官网、内容门户、专题页、会员中心以及可继续扩展的行业场景应用。

全景 CMS 公开源码。个人非商业使用免费，无需申请授权。商业使用须事先取得书面授权。详见[许可与商业授权](#许可与商业授权)。

当前仓库已经形成了完整的 CMS 主体能力，同时保留了继续扩展为多业务门户的结构基础。除了内容管理后台，还包含前台站点、会员注册登录、短信验证码、微信 OAuth 登录、主题模板切换、上传管理，以及队列 / Worker / Cron 的预留配置。

## 项目定位

这个项目不是单纯的后台模板，而是一套以内容管理为核心的业务框架：

- 前台门户：根路径首页，聚合站点、栏目、文章与业务入口
- CMS 前台：栏目页、详情页、单页、自定义模板页渲染
- CMS 后台：站点、栏目、文章、评论、模板等内容管理
- 系统后台：管理员、角色、菜单、字典、通知、消息、系统配置
- 会员体系：注册、登录、找回密码、会员中心
- 接入能力：短信验证码、微信 OAuth 登录、上传资源管理
- 扩展能力：多应用架构、主题目录、队列、Worker、定时任务

## 技术栈

- PHP `>= 8.2`
- ThinkPHP `8`
- think-orm `^3.0|^4.0`
- think-multi-app
- think-view
- think-annotation
- think-queue
- think-worker
- think-migration
- think-captcha
- think-api
- think-ai
- yunwuxin/think-cron
- yansongda/pay
- 后台前端基于 `Layui` 静态资源组织

## 功能概览

### 1. 前台站点

- 根首页位于 `index` 应用，承担整站统一入口
- 支持展示栏目、文章、应用入口、页脚配置等聚合内容
- 可从首页进入 CMS 展示站点、后台管理和会员入口

### 2. CMS 内容管理

- 站点管理
- 栏目管理
- 文章管理
- 评论管理
- 模板管理
- 模板页面管理
- 前台支持栏目页、详情页、单页模板渲染
- 支持按域名解析站点

### 3. 系统后台

- 管理员登录
- 菜单与权限控制
- 角色管理
- 会员管理
- 字典管理
- 通知与消息
- 系统配置管理
- 文件上传

### 4. 会员与登录

- 账号密码登录
- 手机注册
- 短信验证码找回密码
- 微信 OAuth 登录
- 会员中心入口

### 5. 模板与主题

- 主题目录位于 `app/news/template/`
- 模板数据与页面配置在数据库中管理
- 可为站点切换默认模板
- 支持首页、栏目页、详情页、单页分别绑定页面模板

## 目录结构

```text
app/
  admin/        系统后台应用
  news/          CMS 内容应用
  index/        站点首页与会员前台应用
app/news/template/     CMS 主题目录
config/         全局配置
database/       数据库相关脚本
extend/         扩展类
public/         Web 入口与静态资源
route/          路由目录（当前主要依赖配置和多应用默认路由）
runtime/        运行时目录
vendor/         Composer 依赖
think           命令行入口
```

## 运行环境

- PHP 8.2 或更高版本，Composer 2.x
- MySQL 8.0
- PHP 扩展 `bcmath`、`ctype`、`fileinfo`、`gd`、`iconv`、`json`、`libxml`、`mbstring`、`openssl`、`pdo_mysql`、`simplexml`
- 部署时将 Web 根目录设为 `public/`，并启用 URL 重写。也可以使用 ThinkPHP 内置开发服务器。

## 快速开始

### 1. 安装依赖

```bash
composer install
```

### 2. 配置环境变量

将 [环境变量模板](.env.example) 复制为项目根目录的 `.env`，然后填写数据库地址、数据库名、用户名和密码。使用初始化 SQL 时保留 `DB_PREFIX=quanjing_`。

```bash
cp .env.example .env
```

在 PowerShell 中使用 ` Copy-Item .env.example .env `。生产环境保持 `APP_DEBUG=false`。

### 3. 导入数据库并创建管理员

在 MySQL 中创建一个空数据库，将 [初始化 SQL](database/quanjingcms_mysql.sql) 导入该库。下面以模板中的库名和用户为例。

```bash
mysql -u quanjingcms -p quanjingcms -e "source database/quanjingcms_mysql.sql"
php think admin:init
```

命令会创建 `admin` 账号并在终端显示一次随机密码。首次执行后请保存密码。用户表已有账号时，初始化命令会退出。

### 4. 启动开发服务

```bash
php think run
```

打开 [站点首页](http://127.0.0.1:8000/) 或 [后台登录](http://127.0.0.1:8000/admin/login/index)。

## 访问入口

### 前台首页

```text
/
```

默认控制器代码位于 [app/index/controller/Index.php](app/index/controller/Index.php)。

### CMS 前台

```text
/
```

常用页面：

- 首页：`/news`
- 栏目页：`/news/index/channel?id=栏目ID` 或 `?slug=栏目别名`
- 详情页：`/news-detail?id=文章ID` 或 `?slug=文章别名`

核心渲染逻辑位于 [app/news/NewsIndexController.php](app/news/NewsIndexController.php)。

### 管理后台

```text
/admin/login/index
```

后台登录控制器位于 [app/admin/controller/Login.php](app/admin/controller/Login.php)。

### 会员入口

```text
/index/login/index
```

会员登录 / 注册 / 找回密码 / 微信登录位于 [app/index/controller/Login.php](app/index/controller/Login.php)。

## 开发说明

### 多应用结构

项目启用了 `think-multi-app`，主要应用包括：

- `index`：站点首页、前台聚合页、会员相关页面
- `news`：CMS 前台展示 + CMS 后台管理能力
- `admin`：系统后台能力

默认应用配置位于 [config/app.php](config/app.php)。

### 权限模型

- 后台通过菜单 + 角色的方式控制权限
- 代码中使用 `#[Permission(...)]` 注解声明权限点
- 超级管理员判断逻辑内置在公共方法中

可参考：

- [app/common.php](app/common.php)
- [app/common/attribute/Permission.php](app/common/attribute/Permission.php)

### 系统配置

- 站点信息、短信驱动、邮箱、微信登录等配置均通过系统配置表读取
- 读取入口是 `sys_config()` / `sys_config_group()`

可参考：

- [app/common.php](app/common.php)
- [app/admin/model/SysConfig.php](app/admin/model/SysConfig.php)
- [app/admin/controller/Settings.php](app/admin/controller/Settings.php)

### 主题机制

- 实际模板文件保存在 `app/news/template/<theme_dir>/`
- 数据库中的模板记录决定当前站点启用哪个主题
- 页面类型可按首页 / 列表 / 详情 / 单页分别匹配
- 未命中主题模板时，会回退到应用内置视图

可参考：

- [app/news/NewsIndexController.php](app/news/NewsIndexController.php)
- [app/news/model/NewsTemplate.php](app/news/model/NewsTemplate.php)

### 上传与静态资源

- Web 根目录为 `public/`
- 上传文件默认保存到 `public/uploads/`
- 后台静态资源位于 `public/app/admin/`

## 队列、定时任务与 Worker

项目已经预留相关配置，但当前默认状态较保守：

- 队列默认连接为 `sync`
- Cron 任务列表默认为空
- Worker HTTP 服务默认关闭独立使用场景，仅保留配置

相关配置文件：

- [config/queue.php](config/queue.php)
- [config/cron.php](config/cron.php)
- [config/worker.php](config/worker.php)

这意味着：

- 本地开发时大多数功能可以直接运行
- 若要接入异步任务、常驻进程或定时调度，需要结合你的部署环境继续补充配置

## 短信与微信登录现状

### 短信

- 已有统一短信服务类
- 启用短信验证码前，请在后台填写短信服务商的凭据、签名和模板编号。

实现入口位于 [app/common/service/SmsService.php](app/common/service/SmsService.php)。

### 微信登录

- 前台已具备微信 OAuth 登录流程
- 是否启用、回调域名、自动注册等能力依赖系统配置

实现入口位于 [app/index/service/WechatOauthService.php](app/index/service/WechatOauthService.php)。

## 适合二次开发的方向

- 企业官网 / 品牌官网
- 内容门户 / 新闻资讯站
- 专题页 / 活动页
- 多站点内容中台
- 会员型内容站点
- 需要 CMS + 场景应用扩展的行业项目

## 常用命令

安装依赖：

```bash
composer install
```

启动开发服务：

```bash
php think run
```

查看 ThinkPHP 命令：

```bash
php think
```

## 注意事项

- 页面与模板文件统一使用 UTF-8。
- 将数据库和第三方服务凭据保存在部署环境，上传目录应由运行环境管理。

## 许可与商业授权

全景 CMS 自有代码采用 [PolyForm Noncommercial 1.0.0](LICENSE)。个人用于学习、研究、测试或非商业个人项目，可以免费使用，无需申请授权。修改、分发及其他许可范围以许可证原文为准。

个人或组织将全景 CMS 用于商业目的时，须事先取得权利人的书面商业授权，例如在商业业务中部署、为客户有偿交付或提供付费托管服务。申请时请联系仓库维护者，并说明使用场景和部署范围。

ThinkPHP 框架、项目模板中沿用的 ThinkPHP 上游代码和其他第三方组件适用各自的许可证。ThinkPHP 的 [Apache License 2.0 正文](LICENSES/Apache-2.0.txt)及[原始版权声明](LICENSE.txt)随仓库提供。后台使用的 [LayuiAdmin 模板资源](public/app/admin/adminui/)需按实际版本核实再分发许可。
