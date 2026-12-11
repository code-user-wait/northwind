# Northwind Blog

一个面向个人作者和小型内容团队的 PHP 博客。它想解决两个具体问题：

1. **作者能安心修改已上线的文章**：线上版本、工作草稿、预约版本分开保存，改草稿不会影响读者。
2. **读者能按顺序读完一套专栏**：分类、标签、专栏目录、上下篇和搜索围绕阅读设计。

当前是**本地开发版本**：M1 发布主链路已经跑通，并提前落地了分类/标签/专栏、搜索、RSS/sitemap、评论审核、历史版本、媒体库、文章可见性、作者账号、预约/撤下和签名预览链接。尚未做地图块和备份恢复 UI。

![首页](docs/screenshots/home.png)

![文章页](docs/screenshots/article.png)

![移动端](docs/screenshots/mobile-home.png)

## 技术栈

- PHP 8.4 / Laravel 12
- Blade 服务端渲染
- MariaDB 11.4（MySQL 协议兼容）
- 少量原生 JavaScript（自动保存、阅读进度、封面预览）
- Apple container 作为本地依赖运行环境

## 当前可以访问

- 博客：<http://127.0.0.1:18080>
- 后台：<http://127.0.0.1:18080/admin>
- 管理员：`admin@example.com` / `password123`

> 这是公开的本地默认密码，只适合本机开发；部署前必须更换。

## 不是前后端分离

这是 Laravel 单体 + Blade 服务端渲染，不是 SPA，也不是前后端分离项目：

```
浏览器
  → Laravel 路由 / 中间件 / Session
  → Controller
  → Blade 模板
  → 完整 HTML

自动保存等少量交互：
  → 同源 fetch PATCH /admin/articles/{id}/draft
  → 同一个 Laravel 路由、Session、CSRF
```

没有独立的 `/api` 应用、没有 token 鉴权、没有 CORS 边界，也没有单独的前端工程需要启动。SEO 友好、部署简单；如果以后要做移动端或第三方客户端，再单独加 API 路由和 token 鉴权。

## 功能

### 公开站点

- 现代编辑风格首页：深色首屏、精选文章、最近更新、专栏区块、主题入口。
- 分类归档 `/category/{slug}`、标签归档 `/tag/{slug}`、专栏 `/series/{slug}`。
- 文章页：阅读进度、自动目录、阅读时长、作者卡、相关文章、标签、专栏上下篇。
- 代码块：发布时在服务端做语法高亮，不依赖前端 JS；语言未知或未标注时退化为等宽纯文本。
- 更新记录：显示首次发布与最后更新日期，以及作者每次发布时写的一句话说明；多次更新可展开查看。
- 搜索 `/search?q=`，只搜索当前公开版本。
- RSS `/feed`、sitemap `/sitemap.xml`，只包含公开文章。
- 文章可见性：公开、不列出、密码保护、私有；密码页解锁后按 Session 访问。
- 评论默认待审，通过后才显示；非公开文章自动关闭评论。
- 响应式布局，支持键盘焦点和 `prefers-reduced-motion`。

### 写作台

- 仪表盘：已发布、草稿、待审评论、专栏数量，以及最近编辑和评论。
- Markdown 编辑、工具栏、自动保存、修订号冲突提示、服务端预览。
- 分类多选 + 主分类；标签；专栏和专栏内顺序。
- 媒体库：上传、服务端重编码为 WebP、alt 文本；封面和正文图片都可从媒体库选择。
- 封面图支持图片 URL、站内路径或媒体库；留空使用 CSS 渐变封面。
- 发布时可写一句更新说明，随版本一起保存，读者在文章页看到更新记录。
- 发布时生成不可变版本，切换线上指针，写审计事件。
- 历史版本可恢复为工作草稿，线上版本不变。
- 查看改动：逐行对比线上版本与工作草稿，中文按字符高亮；也可对比任意两个历史版本。
- 分享预览：生成免登录、只读、可撤销的链接，可指向最新草稿或某个历史版本；到期自动失效。
- 分类、标签、专栏管理；评论通过/垃圾/删除。
- 文章可见性设置；密码保护文章不会进入首页、搜索、RSS、sitemap 或相关推荐。
- 登录限速、停用用户拒绝登录、Session 再生。

## 快速启动

前提：macOS + Apple silicon，已安装 Apple `container` CLI（验证版本 1.3.1）。

```bash
./bin/container-up.sh
```

脚本会：

1. 需要时启动 Apple container 服务。
2. 创建/启动 `blog-db`，并创建 `blog_test` 测试库。
3. 创建/启动 `blog-app`，把当前目录挂载到 `/app`。
4. 首次运行时安装 `pdo_mysql`、`zip` 扩展和 Composer 依赖。
5. 生成 `.env`、`APP_KEY`，执行迁移，创建管理员和默认分类。
6. 启动 `php artisan serve`，容器内 `8080` 映射到宿主机 `127.0.0.1:18080`。

常用命令：

```bash
./bin/container-down.sh   # 停止容器，保留数据库 volume
./bin/test.sh             # 在容器内跑 PHPUnit
./bin/shell.sh            # 进入 app 容器
./bin/logs.sh             # 查看 app/db 日志

# 渲染器升级后重渲染历史版本（内容字段不动，只重建 body_html）
container exec blog-app php artisan blog:rerender-versions --dry-run
```

### 端口与安全

- 应用只绑定 `127.0.0.1:18080`。
- 数据库只绑定 Apple container 网关 `192.168.65.1:13306`，不会监听局域网。
- `.env` 使用 `DB_HOST=192.168.65.1`、`DB_PORT=13306`。
- 不要把 `18080` 或 `13306` 做端口转发到公网。

## 演示数据

- `/posts/build-a-blog-with-laravel`：首页精选，属于「从零搭一个博客」专栏。
- `/posts/draft-and-published-version`、`/posts/editorial-reading-on-mobile` 等 6 篇种子文章。
- `/posts/writing-guide`：草稿，公开访问 404，登录后预览可见。
- 文章 2 的草稿改了一版但**没有发布**，可演示“读者看旧版，作者预览看新版”。
- 评论包含已通过和待审两种状态。

重新灌入演示内容（幂等，已存在跳过）：

```bash
container exec blog-app php artisan db:seed --class=DemoContentSeeder --force
```

## 目录

```
app/
  Console/Commands/       blog:install、blog:reset-password、blog:rerender-versions
  Http/Controllers/       公开页、媒体访问、密码解锁、预览链接、后台文章/分类/标签/专栏/评论
  Http/Requests/          登录、草稿保存、发布
  Http/Middleware/        管理员校验、路径规范化、安全响应头
  Models/                 User、Article、Draft、Version、Category、Tag、Series、Comment
  Policies/               ArticlePolicy
  Services/               Markdown 渲染/过滤、媒体存储与访问、可见性/密码、预览 token、slug、路径、发布事务、草稿写入、TOC、审计
database/migrations/      文章、版本、分类、标签、专栏、评论、媒体、可见性
database/seeders/         DemoContentSeeder
resources/views/          公开页、后台、组件、预览、错误页
public/css/app.css        现代编辑风格主题
public/covers/            Unsplash 演示封面（许可见 CREDITS.md）
storage/app/private/media/ 原创媒体（不进入 docroot）
tests/Feature/            发布、权限、冲突、XSS、登录限速、发现/评论/Feed
bin/                      Apple container 脚本
```

## 关键设计

### 线上版本、工作草稿、预约槽位分离

- `published_version_id`：当前线上版本。
- `article_drafts`：唯一工作草稿，带 `revision` 和 `published_revision`。
- `scheduled_version_id` / `scheduled_publish_at`：预约槽位（表结构已留，UI 未做）。

发布时在事务里锁文章行、递增 `version_counter`、插入不可变 `article_versions`、切换指针。发布后继续编辑只改草稿，公开页仍读快照。

### 单一公开入口

```php
Article::where('is_public', true)
    ->whereNotNull('published_version_id')
    ->whereNull('deleted_at');
```

首页、归档、搜索、RSS、sitemap 都依赖这个 scope；预览走登录鉴权。

### 自动保存

`PATCH /admin/articles/{id}/draft` 带 `base_revision`：

```sql
UPDATE article_drafts
SET ..., revision = revision + 1
WHERE article_id = ? AND revision = ?;
```

影响 0 行返回 409，前端显示冲突提示。发布时先保存表单当前内容，避免“刚打完字就点发布，发出去的是旧草稿”。

### 分类 / 标签 / 专栏

- 文章可属于多个分类，但只有一个主分类；主分类用于导航和后续固定链接。
- 标签用于关联主题，不进入导航。
- 一篇最多一个专栏；专栏页按 `series_position` 排序；调整顺序不改文章 URL。
- 分类/标签/专栏归属是文章级元数据，改动即时生效；版本快照覆盖标题、摘要、正文、封面。

## 测试与安全检查

```bash
./bin/test.sh
```

当前：**79 个测试、381 个断言通过**。测试使用 `blog_test` 数据库，不用 SQLite。

覆盖：发布后改草稿不影响线上、预览鉴权、自动保存冲突、XSS、登录限速、分类/标签归档、搜索只出公开版本、专栏顺序、评论审核、Feed/sitemap 不泄漏草稿、协议相对路径拒绝、安全响应头、媒体上传/重编码/私有访问、密码门禁、unlisted/private 边界、预览链接的过期/撤销/媒体隔离、版本对比的行级/字符级差异与转义、更新说明的展示与转义、预约时间按站点时区往返、代码块高亮与转义、重渲染命令。

依赖审计：

```bash
container exec blog-app sh -lc 'COMPOSER_HOME=/tmp/composer php /app/.tools/composer.phar audit'
```

安全审计与上线门槛见 [SECURITY-AUDIT.md](SECURITY-AUDIT.md)，按 commit 的加固路线见 [SECURITY-ROADMAP.md](SECURITY-ROADMAP.md)。

## 尚未完成

- 地图块；实施计划见 [FEATURE-ROADMAP.md](FEATURE-ROADMAP.md)。
- 固定链接预设切换与 301。
- 作者邀请与作者隔离（`author` 角色已有，但后台目前只开放给管理员）。
- 评论邮件通知、2FA、自服务密码重置。
- 备份/恢复按钮和生产化部署。
- 完整 CSP（当前只有 `frame-ancestors 'self'`，内联脚本还需要 nonce）。

## License

- **源代码**：MIT，见 [LICENSE](LICENSE)。
- **演示文章文本**：CC BY 4.0，见 [CONTENT-LICENSE.md](CONTENT-LICENSE.md)。截图仅作文档展示，包含第三方图片，见 [CREDITS.md](CREDITS.md)。
- **第三方图片/字体/依赖**：各自的许可证，见 [CREDITS.md](CREDITS.md) 和 [NOTICE.md](NOTICE.md)。

`LICENSE` 里的版权行目前是 `Northwind Blog contributors`。如果这是你的项目，发布前请替换成你的法定名称或组织名称。

## 注意

当前 `APP_DEBUG=true`、默认管理员密码、HTTP 本地环境，只适合本机开发。部署前至少：关闭 debug、换强密码、配置 HTTPS/Secure Cookie、设置可信 Host、限制端口暴露，并按 [PLAN.md](PLAN.md) 的 M4 做生产检查。