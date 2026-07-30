# 全景 CMS

基于 `ThinkPHP 8` 的多应用内容管理系统，面向企业官网、内容门户、专题页、会员中心以及可继续扩展的行业场景应用。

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

- PHP `>= 8.0`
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

建议环境：

- PHP `8.0` 及以上
- MySQL `5.7+` 或 `8.0+`
- Composer `2.x`
- Nginx / Apache，或直接使用 ThinkPHP 内置开发服务器

常见 PHP 扩展建议开启：

- `pdo`
- `pdo_mysql`
- `mbstring`
- `json`
- `openssl`
- `fileinfo`

## 快速开始

### 1. 安装依赖

```bash
composer install
```

### 2. 配置环境变量

根目录已有 `.env`，至少需要确认这些数据库配置：

```env
APP_DEBUG=true

DB_TYPE=mysql
DB_HOST=127.0.0.1
DB_NAME=your_database
DB_USER=your_user
DB_PASS=your_password
DB_PORT=3306
DB_CHARSET=utf8mb4
DB_PREFIX=quanjing_
```

数据库配置文件位于 [config/database.php](E:\workspace\quanjingcms\framework\config\database.php)。

### 3. 准备数据库

这里需要特别说明：

- 仓库当前包含业务代码、模型、后台页面和部分升级脚本
- 但 `database/` 下暂未提供完整的建表迁移与种子数据
- 也就是说，这个仓库当前更像“完整业务代码 + 现有数据库配套”的项目，而不是一个开箱即用的一键初始化仓库

如果你是首次部署，需要自行准备与当前代码匹配的数据库结构及初始数据，至少应包含：

- 系统用户、角色、菜单、配置相关表
- CMS 站点、栏目、文章、模板相关表
- 会员相关表

现有数据库相关脚本：

- [database/upgrade_settings_menu.php](E:\workspace\quanjingcms\framework\database\upgrade_settings_menu.php)：补充 / 修正系统设置菜单

如果你准备将项目真正开源给外部使用，建议后续补齐：

- 完整 migration
- 初始 seed 数据
- 默认管理员创建脚本

### 4. 启动开发服务

使用 ThinkPHP 内置服务器：

```bash
php think run
```

默认访问地址：

```text
http://127.0.0.1:8000
```

Web 入口文件位于 [public/index.php](E:\workspace\quanjingcms\framework\public\index.php)。

## 访问入口

### 前台首页

```text
/
```

默认控制器代码位于 [app/index/controller/Index.php](E:\workspace\quanjingcms\framework\app\index\controller\Index.php)。

### CMS 前台

```text
/
```

常用页面：

- 首页：`/news`
- 栏目页：`/news/index/channel?id=栏目ID` 或 `?slug=栏目别名`
- 详情页：`/news-detail?id=文章ID` 或 `?slug=文章别名`

核心渲染逻辑位于 [app/news/NewsIndexController.php](E:\workspace\quanjingcms\framework\app\news\NewsIndexController.php)。

### 管理后台

```text
/admin/login/index
```

后台登录控制器位于 [app/admin/controller/Login.php](E:\workspace\quanjingcms\framework\app\admin\controller\Login.php)。

### 会员入口

```text
/index/login/index
```

会员登录 / 注册 / 找回密码 / 微信登录位于 [app/index/controller/Login.php](E:\workspace\quanjingcms\framework\app\index\controller\Login.php)。

## 开发说明

### 多应用结构

项目启用了 `think-multi-app`，主要应用包括：

- `index`：站点首页、前台聚合页、会员相关页面
- `news`：CMS 前台展示 + CMS 后台管理能力
- `admin`：系统后台能力

默认应用配置位于 [config/app.php](E:\workspace\quanjingcms\framework\config\app.php)。

### 权限模型

- 后台通过菜单 + 角色的方式控制权限
- 代码中使用 `#[Permission(...)]` 注解声明权限点
- 超级管理员判断逻辑内置在公共方法中

可参考：

- [app/common.php](E:\workspace\quanjingcms\framework\app\common.php)
- [app/common/attribute/Permission.php](E:\workspace\quanjingcms\framework\app\common\attribute\Permission.php)

### 系统配置

- 站点信息、短信驱动、邮箱、微信登录等配置均通过系统配置表读取
- 读取入口是 `sys_config()` / `sys_config_group()`

可参考：

- [app/common.php](E:\workspace\quanjingcms\framework\app\common.php)
- [app/admin/model/SysConfig.php](E:\workspace\quanjingcms\framework\app\admin\model\SysConfig.php)
- [app/admin/controller/Settings.php](E:\workspace\quanjingcms\framework\app\admin\controller\Settings.php)

### 主题机制

- 实际模板文件保存在 `app/news/template/<theme_dir>/`
- 数据库中的模板记录决定当前站点启用哪个主题
- 页面类型可按首页 / 列表 / 详情 / 单页分别匹配
- 未命中主题模板时，会回退到应用内置视图

可参考：

- [app/news/NewsIndexController.php](E:\workspace\quanjingcms\framework\app\news\NewsIndexController.php)
- [app/news/model/NewsTemplate.php](E:\workspace\quanjingcms\framework\app\news\model\NewsTemplate.php)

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

- [config/queue.php](E:\workspace\quanjingcms\framework\config\queue.php)
- [config/cron.php](E:\workspace\quanjingcms\framework\config\cron.php)
- [config/worker.php](E:\workspace\quanjingcms\framework\config\worker.php)

这意味着：

- 本地开发时大多数功能可以直接运行
- 若要接入异步任务、常驻进程或定时调度，需要结合你的部署环境继续补充配置

## 短信与微信登录现状

### 短信

- 已有统一短信服务类
- 当前默认推荐 `mock` 模式
- 如果切换为真实短信通道，需要自行补齐驱动实现

实现入口位于 [app/common/service/SmsService.php](E:\workspace\quanjingcms\framework\app\common\service\SmsService.php)。

### 微信登录

- 前台已具备微信 OAuth 登录流程
- 是否启用、回调域名、自动注册等能力依赖系统配置

实现入口位于 [app/index/service/WechatOauthService.php](E:\workspace\quanjingcms\framework\app\index\service\WechatOauthService.php)。

## 适合二次开发的方向

- 企业官网 / 品牌官网
- 内容门户 / 新闻资讯站
- 专题页 / 活动页
- 多站点内容中台
- 会员型内容站点
- 需要 CMS + 场景应用扩展的行业项目

如果你后续要把它建设成更标准的开源项目，建议优先补齐这几项：

1. 完整数据库 migration 与 seed
2. 默认管理员初始化命令
3. Docker / docker-compose 部署方案
4. 生产环境部署文档
5. API 文档与权限说明
6. 示例站点初始化数据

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

执行已有脚本示例：

```bash
php database/upgrade_settings_menu.php
```

## 注意事项

- 页面与模板文件建议统一使用 `UTF-8`
- 仓库当前存在运行数据与上传文件目录，部署时应注意清理无关开发数据
- `.env` 中不要提交真实生产数据库账号
- 如果你准备公开仓库，建议先移除测试上传文件和敏感环境配置

## License

项目根目录包含 [LICENSE.txt](E:\workspace\quanjingcms\framework\LICENSE.txt)。

如无额外说明，请结合你实际业务代码、第三方依赖协议以及后续发布策略统一整理开源许可证说明。
