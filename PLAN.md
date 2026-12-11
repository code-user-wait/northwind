# PHP 博客 v1 开发计划

> 状态：基线版，已纳入 2026-12-02 的四项产品决策  
> 首轮范围：只做 M1  
> 技术栈：PHP 8.3+ / Laravel 12+ / Blade / MySQL 8.0.16+ / 少量原生 JavaScript  
> 开发环境：Apple container（PHP 8.4 + MariaDB 11.4）；Docker Compose 作为备选  
> 实现状态：M1 已完成；当前演示版还落地了分类/标签/专栏、搜索、RSS/sitemap、评论审核（M3/M4 的部分能力）。运行方式见 [README.md](README.md)  
> 安全加固的 commit 拆分见 [SECURITY-ROADMAP.md](SECURITY-ROADMAP.md)

---

## 0. 一页摘要

**产品定位**：面向个人作者和小型内容团队的 PHP 博客。以 WordPress 的发布体验为基线，把差异化放在两件事：

1. **作者能安心修改已上线的文章**：线上版本、预约版本、工作草稿同时存在，互不覆盖。
2. **读者能按顺序读完一套专栏**：专栏目录、上下篇、移动端阅读路径清晰。

**首版边界**：单站点、管理员邀请作者、内置一套响应式主题。插件市场、在线编辑 PHP 模板、多站点、付费会员、多人实时协作不做。

**三条不可破坏的规则**：

- **R1 三态分离**：`published_version_id`（线上）、`scheduled_version_id`（预约）、`article_drafts`（工作草稿）各自独立；发布/预约只生成不可变快照，不直接改草稿。
- **R2 单一公开入口**：首页、文章页、分类/标签/专栏、搜索、RSS、sitemap 只通过 `Article::publiclyVisible()` 读取；预览和历史版本走登录或签名 token。
- **R3 草稿媒体私有**：上传原图在 docroot 之外；发布时生成不可变公开副本；已公开过的图片视为可能被读者保存。

**M1 演示场景**：管理员发布文章 A → 访客窗口读到 A → 管理员把草稿改成 C 但不发布 → 访客刷新仍是 A → 管理员预览看到 C → 发布后访客读到 C。

---

## 1. 第一版产品范围

| 使用者 | 第一版要能完成的事 |
|---|---|
| 访客 | 从首页、分类、标签或搜索找到文章；从文章页进入专栏、查看目录和上下篇；订阅 RSS；在开放评论的文章下留言。 |
| 作者 | 用 Markdown 写作、自动保存、上传配图、预览、立即或定时发布；修改自己的已发布文章、查看历史、恢复旧版。 |
| 管理员 | 管理作者、文章、专栏顺序和评论；配置站点名称、导航、固定链接；执行备份并恢复站点。 |

**首版不做**：插件市场、在线编辑 PHP 模板、多站点、付费会员、多人实时协作、主题市场、评论盖楼、站内通知。

**第二阶段优先**：投稿审稿、修订差异对比。两者都复用首版的权限模型和版本快照，不需要改发布主链路。

---

## 2. 核心不变量

实现和测试都以这一节为准；任何功能不能破坏这些条件。

| 编号 | 不变量 |
|---|---|
| I1 | `is_public = true` 必须同时有 `published_version_id`；公开读取必须同时满足两者。 |
| I2 | 预约是文章上的**单槽位**：`scheduled_version_id` 与 `scheduled_publish_at` 必须同时为空或同时有值；同一文章不可能有两个待执行预约。 |
| I3 | 每篇文章只有一份工作草稿，`article_drafts.article_id` 唯一；草稿有单调递增的 `revision`。 |
| I4 | 版本行的内容字段（`title`、`excerpt`、`body_markdown`）创建后不可修改、不可删除（文章硬删除除外）；`body_html` 是派生渲染缓存，可由重渲染命令重建；`version_no` 在同一文章内单调递增。 |
| I5 | “恢复旧版”只把旧快照复制进工作草稿，不直接改 `published_version_id`；作者必须再发布才影响线上。 |
| I6 | 撤下文章只把 `is_public` 置 false 并清空预约槽位，保留 `published_version_id` 和全部版本，便于恢复/重发。 |
| I7 | 已发布文章的公开路径必须稳定；路径变化只能通过 301 重定向处理，不能静默 404。 |
| I8 | 草稿和预览引用的媒体默认私有；只有发布时生成的公开派生副本可以被匿名访问。 |
| I9 | 发布、预约、撤下、恢复、审核、改设置、备份/恢复都写审计事件。 |
| I10 | 发布请求必须幂等：草稿 revision 已发布、文章仍在线上且无待执行预约时，重复点击返回现有版本，不重复生成版本。 |

---

## 3. 已拍板的产品决策

### D1 一篇文章可以属于多个分类，但只有一个主分类

- **实现**：`categories` + `article_category(article_id, category_id, is_primary)`；唯一键 `(article_id, category_id)`；每篇最多一个 `is_primary`（生成列唯一约束，应用层再校验）。
- **规则**：发布时至少一个分类且恰好一个主分类；草稿可以先不选。迁移时创建“未分类”默认分类，M1 的新文章自动挂上，M3 再加分类选择器。
- **用途**：面包屑、`{category}` 固定链接、导航都只使用主分类；其他分类只影响归档页，不产生重复 URL。
- **代价**：后台文章表单和分类归档多一块 UI；导航必须手动勾选 `show_in_nav`，不能自动列全部分类。
- **限制**：分类/标签/专栏归属是**文章级元数据**，改动即时生效；版本快照只覆盖标题、摘要、正文、封面。若要求分类也随版本切换，首版不做。

### D2 固定链接可配置，但只提供预设 + 路径字段/重定向表，不提供自由 pattern 编辑器

- **预设**：`/posts/{slug}`（默认）、`/{slug}`、`/{category}/{slug}`、`/{year}/{month}/{slug}`、`/{year}/{month}/{day}/{slug}`，外加一个固定前缀。
- **实现**：`articles.canonical_path` 唯一；`redirects(from_path unique, to_path)` 保存旧路径；公开路由最后一条 catch-all 按路径查文章，先查 canonical，再查 redirects。
- **规则**：slug 全局唯一；中文标题回退 `post-{ulid}`；保留字黑名单覆盖所有显式路由第一段；路径统一小写、无尾斜杠。
- **切换预设**：后台选预设 → 预览影响条数 → 确认 → 批量重算所有已发布文章路径、写 301、清页面缓存、重建 RSS/sitemap；失败可回滚。
- **代价**：每次公开请求多一次路径查询（有索引，可接受）；改主分类在 `{category}` 预设下会改 URL，必须靠 301 兜底。
- **落点**：M3 末，等文章和分类稳定后再上；M1 只启用默认 `/posts/{slug}`。

### D3 后台提供备份/恢复按钮，但按钮只“触发”，执行走独立 CLI 进程

- **实现**：管理员二次验密 + 输入确认词 → 先做安全备份 → 维护模式 → `proc_open` 启动 detached 的 `blog:restore` 进程 → 状态写 `restore-status.json`，页面轮询。
- **保护**：校验和、解包到临时目录、导入数据库、原子替换媒体、清缓存、健康检查、退出维护模式；`APP_KEY` 指纹不匹配则阻止恢复。
- **降级**：主机禁用 `proc_open` 时，按钮只生成可复制的 CLI 命令，不假装能一键。
- **代价**：这是 v1 风险最高的功能；必须配安全备份、恢复演练和 CLI 兜底。
- **落点**：M4；备份命令本身 M2 初先跑起来。

### D4 支持未登录的签名预览链接

- **实现**：`preview_tokens(article_id, version_id nullable, token_hash, expires_at, revoked_at, created_by)`；默认 7 天，可撤销、可重发。
- **两种链接**：`/preview/{token}` 始终看最新草稿；`/preview/{token}/v/{version}` 锁定某个版本快照（给作者确认“预约的 B 版”）。
- **保护**：`noindex, nofollow`、`no-store`、`Referrer-Policy: no-referrer`；独立极简布局；过期给友好 403；预览图片用短时签名 URL。
- **边界**：token 在 URL 里，转发即共享，这是产品预期；用短有效期 + 撤销 + 审计控制，不承诺“绝对私密”。
- **落点**：M2。

### D5 其他默认值（不阻塞 M1，可随时改）

| 项 | 默认 |
|---|---|
| 固定链接默认预设 | `/posts/{slug}` |
| 分类下限 | 自动挂“未分类”，不强制作者选 |
| RSS | 摘要 + 链接（不做全文） |
| 评论 | 游客可评，默认进审核队列，纯文本、扁平结构 |
| 作者邀请 | M2 用一次性邀请链接，管理员自己复制；不依赖 SMTP |
| 专栏 slug | 创建后只读，避免归档 URL 失效 |
| 页面缓存 | M1 不加；M3 若加，用 Redis 或 database + 版本化缓存键 |

---

## 4. 角色与权限

首版两种角色：`admin`、`author`。授权细化到动作；后台列表、表单请求、接口、路由模型绑定共用同一套 Policy。

| 动作 | 访客 | 作者 | 管理员 |
|---|---|---|---|
| 读公开文章/归档/搜索/RSS | ✅ | ✅ | ✅ |
| 读自己的草稿/预览 | — | ✅ | ✅ |
| 读他人草稿/版本/私有媒体 | — | — | ✅ |
| 创建文章 | — | ✅ | ✅ |
| 修改草稿 | — | 仅自己的 | ✅ |
| 发布/预约/撤下/恢复版本 | — | 仅自己的 | ✅ |
| 上传媒体 | — | 仅自己的文章 | ✅ |
| 生成/撤销预览 token | — | 仅自己的 | ✅ |
| 给自己的文章选分类/标签 | — | 仅自己的文章 | ✅ |
| 把自己的文章加入/移出专栏 | — | 仅自己的文章 | ✅ |
| 创建/改名/删除分类、标签、专栏 | — | — | ✅ |
| 调整专栏内顺序 | — | — | ✅ |
| 管理作者/邀请 | — | — | ✅ |
| 审核评论 | — | — | ✅ |
| 站点设置/导航/固定链接 | — | — | ✅ |
| 备份/恢复 | — | — | ✅ |
| 查看审计日志 | — | 仅自己的文章事件 | ✅ |

**规则**：

- 访问他人草稿、版本、私有媒体、预览 token 一律返回 **404**，不返回 403，避免泄露“存在性”。
- 作者列表查询默认 `where author_id = auth()->id()`；管理员可切换“全部”。
- 预览 token 只授予“查看”能力，不能发布、编辑、上传、评论。
- 作者邀请用一次性 token（默认 72 小时），管理员生成/撤销；接受后设置密码并创建 `author` 用户。
- 作者被停用后不能登录；其已发布文章仍公开，管理员可转移归属或撤下。

---

## 5. 数据模型

所有表 `utf8mb4`；时间统一存 UTC；slug/路径列用 `utf8mb4_bin` 或强制小写。下表标了首次落地的里程碑。

### 5.1 M1 表

**users**

- `id`, `name`, `email` unique, `password`, `role` enum(`admin`,`author`), `status` enum(`active`,`disabled`), `last_login_at`, `created_at`, `updated_at`。

**categories**

- `id`, `name`, `slug` unique, `description` nullable, `is_default` bool（生成列唯一，保证只有一个默认分类）, `show_in_nav` bool, `position` int, `created_at`, `updated_at`。

**article_category**

- `article_id`, `category_id`, `is_primary` bool default 0, `created_at`。
- PK `(article_id, category_id)`。
- 生成列 `primary_article_id = IF(is_primary = 1, article_id, NULL)` + 唯一索引，保证每篇最多一个主分类。

**articles**

- `id`, `author_id` FK users, `slug` unique, `canonical_path` unique nullable, `published_version_id` nullable, `scheduled_version_id` nullable, `scheduled_publish_at` nullable, `is_public` bool default false, `published_at` nullable, `first_published_at` nullable, `version_counter` int default 0, `comments_enabled` bool default true, `created_at`, `updated_at`, `deleted_at` nullable。
- CHECK：`is_public = 0 OR published_version_id IS NOT NULL`。
- CHECK：`(scheduled_version_id IS NULL) = (scheduled_publish_at IS NULL)`。
- 指针 FK 在 `article_versions` 建表后用单独 migration 添加，避免循环外键；应用层也必须校验指针属于该文章。
- 软删除；公开读取同时检查 `deleted_at IS NULL`。

**article_drafts**

- `id`, `article_id` unique FK, `title`, `excerpt` nullable, `body_markdown` longtext, `revision` int default 1, `published_revision` nullable int, `updated_by` FK users, `created_at`, `updated_at`。
- 自动保存只更新这一行，不生成版本。
- `published_revision` 记录最近一次成功发布时的草稿 revision，用于发布幂等和双标签页冲突判断。

**article_versions**

- `id`, `article_id` FK, `version_no` int, `title`, `excerpt` nullable, `body_markdown` longtext, `body_html` longtext, `renderer_version` varchar(32), `created_by` FK users, `created_at`。
- 唯一 `(article_id, version_no)`；没有 `updated_at`；内容字段不可变，`body_html` 是派生缓存，可由重渲染命令重建。
- `body_html` 是发布时已过滤的 HTML；公开页直接输出它，预览实时渲染草稿。

**audit_events**

- `id`, `actor_id` nullable FK users, `action` varchar(64), `subject_type` nullable, `subject_id` nullable, `meta` JSON nullable, `ip` varchar(45) nullable, `created_at`。
- 索引 `(subject_type, subject_id)`、`(action, created_at)`。

### 5.2 M2 表

**author_invites**

- `id`, `email`, `token_hash` unique, `expires_at`, `accepted_at` nullable, `created_by`, `created_at`。

**media**

- `id`, `uuid` unique, `uploader_id`, `original_path`, `mime`, `width`, `height`, `bytes`, `checksum`, `alt_text` nullable, `status` enum(`private`,`public`,`deleted`), `created_at`, `deleted_at` nullable。

**media_usages**

- `media_id`, `owner_type` enum(`draft`,`version`), `owner_id`, `role` enum(`inline`,`featured`), `created_at`。
- 唯一 `(media_id, owner_type, owner_id, role)`；用于删除保护和 GC。

**preview_tokens**

- `id`, `article_id`, `version_id` nullable（空表示最新草稿）, `token_hash` unique, `expires_at`, `revoked_at` nullable, `created_by`, `created_at`。

**backup_runs**

- `id`, `filename`, `disk`, `bytes`, `checksum`, `status` enum(`running`,`success`,`failed`), `started_at`, `finished_at`, `created_by`, `error` nullable。
- 备份命令 M2 起使用；M4 的备份/恢复按钮读同一张表。

**article_drafts / article_versions 增列**

- `featured_media_id` nullable FK media。

### 5.3 M3 表

**series**（专栏；表名避开 SQL 关键字 `column`）

- `id`, `name`, `slug` unique, `description` nullable, `position` int, `created_at`, `updated_at`。

**articles 增列**

- `series_id` nullable FK series, `series_position` int nullable。
- 一篇最多一个专栏；目录按 `(series_position, id)` 排序，不要求 position 连续。

**tags**

- `id`, `name`, `slug` unique, `created_at`, `updated_at`。

**article_tag**

- `article_id`, `tag_id`；PK 复合。

**redirects**

- `id`, `from_path` unique, `to_path`, `status_code` default 301, `created_at`。
- 通用表，文章/分类/专栏/固定链接切换共用；解析时最多跟随 3 跳，避免循环。
- `to_path` 只允许站内相对路径，禁止 `http(s)://` 外链，避免开放重定向。

**settings**

- `key` unique, `value` JSON, `updated_at`。缓存读取，保存后清缓存。
- M3 先用于固定链接预设；M4 扩展站点名称、导航等键。

### 5.4 M4 表

**comments**

- `id`, `article_id` FK, `author_name`, `author_email`, `body` text, `status` enum(`pending`,`approved`,`spam`), `ip_hash` char(64), `user_agent` nullable, `created_at`, `updated_at`。
- 扁平结构，不做盖楼；只展示 approved 且文章公开的评论。

### 5.5 关系与索引要点

- `articles(is_public, published_at)`、`articles(author_id)`、`articles(series_id, series_position)`、`articles(canonical_path)`。
- `article_category(category_id)`；`article_tag(tag_id)`。
- `comments(article_id, status, created_at)`。
- `article_versions` 的 FULLTEXT 搜索索引在 M3 加，使用 MySQL ngram parser。
- 媒体、版本、草稿的引用关系不能只靠正文解析；发布/保存时必须同步 `media_usages`。

---

## 6. 状态机与发布语义

### 6.1 状态推导

不单独存 `status` 枚举，避免状态漂移；由字段推导：

| 状态 | 条件 |
|---|---|
| 草稿 | `is_public=false`、`published_version_id IS NULL`、无预约 |
| 预约首发 | `is_public=false`、`published_version_id IS NULL`、有预约 |
| 已发布 | `is_public=true`、无预约 |
| 已发布 + 预约 | `is_public=true`、有预约（线上仍是旧版） |
| 已撤下 | `is_public=false`、`published_version_id IS NOT NULL`、无预约 |
| 已撤下 + 预约 | `is_public=false`、`published_version_id IS NOT NULL`、有预约（预约重发，线上仍 404） |
| 已删除 | `deleted_at IS NOT NULL` |

### 6.2 动作与效果

| 动作 | 前置 | 结果 | 副作用 |
|---|---|---|---|
| 保存草稿 | 作者/管理员 | `revision + 1` | 不生成版本；同步 `media_usages` |
| 立即发布 | 有标题和正文；草稿 revision 匹配；无待执行预约（有则先取消） | 若该 revision 已发布、文章在线且无预约，返回现有版本（幂等）；否则生成新版本并切换指针 | `published_at=now()`；首次发布写 `first_published_at`；写路径；`published_revision=revision`；审计；清缓存 |
| 预约发布 | 时间在未来；无待执行预约（或显式替换） | 生成新版本；写预约槽位 | 线上不变；审计 |
| 取消预约 | 有预约 | 清空槽位 | 线上不变；审计 |
| 撤下 | 已发布或已预约 | `is_public=false`；清空预约 | 保留指针和版本；公开路由 404；审计；清缓存 |
| 恢复旧版 | 有历史版本 | 快照复制进工作草稿，`revision + 1` | 线上不变；审计 |
| 重新发布 | 已撤下 | 生成新版本并指向它 | `published_at` 更新；审计 |
| 删除文章 | 管理员 | 软删除；`is_public=false`；清空预约 | 公开 404；评论隐藏；审计 |
| 调度触发 | 到点、版本有效、文章未删除 | 指向预约版本；清空槽位 | 幂等；审计；失败保留槽位并记录 |

### 6.3 发布事务

1. 授权；锁定文章行。
2. 校验草稿 `revision`（请求带 `base_revision`，不匹配返回 409）。
3. 幂等检查：若 `is_public=true`、`published_version_id` 非空、无待执行预约且 `published_revision == revision`，直接返回当前版本，不生成新版本。有预约时先取消预约，再按当前草稿发布。
4. 用统一渲染/过滤服务把草稿渲染成 `body_html`。
5. `version_no = version_counter + 1`，在同一事务内递增 `version_counter`。
6. 插入不可变版本。
7. 更新文章指针、`is_public`、`published_at`、`first_published_at`、`canonical_path`，清空预约槽位；把 `published_revision` 设为当前 `revision`。
8. 同步 `media_usages`（M2 起）。
9. 写审计事件。
10. 提交后清缓存；不要事务未提交就清缓存。

### 6.4 调度器

- 命令：`blog:publish-scheduled`，每分钟跑，`withoutOverlapping`。
- 查询 `scheduled_publish_at <= now()`，逐篇 `lockForUpdate`；时间统一存 UTC，展示时转站点时区。
- 重新校验：版本存在、属于该文章、文章未删除；无效则清空槽位并写失败审计。
- 发布时 `published_at = scheduled_publish_at`，另记 `actually_published_at` 到审计 meta；首次发布写 `first_published_at`。
- 重复执行是 no-op：第一次执行已清空槽位。
- 调度器只依赖数据库，不依赖队列；队列挂了也不影响定时发布。

### 6.5 并发

- 发布/预约/恢复/自动保存都带乐观锁或行锁。
- 两个标签页同时发布：内容未变时第二次幂等返回现有版本；内容已变时后提交者 revision 不匹配，返回 409，不静默覆盖。
- 版本号由 `version_counter` 原子递增，不查 `max(version_no)`。

---

## 7. 公开读取、路由与固定链接

### 7.1 唯一公开入口

```php
// 概念代码
Article::query()
    ->where('is_public', true)
    ->whereNotNull('published_version_id')
    ->whereNull('deleted_at')
```

- 首页、文章页、分类/标签/专栏归档、搜索、RSS、sitemap、上下篇、相关文章、OG 数据全部走这个 scope。
- 路由模型绑定也用这个 scope；草稿/撤下文章直接 404。
- 预览、历史版本、私有媒体不能复用公开 scope，必须单独鉴权。

### 7.2 路由顺序

显式路由必须定义在 catch-all 之前：

1. `/` 首页
2. `/login`、`/logout`
3. `/admin/*`
4. `/preview/{token}`、`/preview/{token}/v/{version}`
5. `/media/*`（公开派生图与预览签名图）
6. `/category/{slug}`、`/tag/{slug}`、`/series/{slug}`（M3）
7. `/search`（M3）
8. `/feed`、`/sitemap.xml`（M3）
9. `/up` 健康检查
10. `GET /{path}` catch-all：先查 `articles.canonical_path`，再查 `redirects.from_path`，否则 404

### 7.3 路径解析

- `canonical_path` 存不带前导斜杠的路径，例如 `posts/hello`；URL 生成时补 `/`。
- 请求路径统一小写、去尾斜杠；大写或带尾斜杠返回 301 到规范形式。
- `redirects` 命中返回 301，`Location` 指向 `to_path`；解析最多 3 跳。
- 公开文章被撤下后，`canonical_path` 保留，但 resolver 因 `is_public=false` 返回 404；重发时复用原路径。
- 草稿没有 `canonical_path`，直接 404。

### 7.4 固定链接预设与切换

| 预设 | 示例 |
|---|---|
| `posts_slug`（默认） | `/posts/hello` |
| `root_slug` | `/hello` |
| `category_slug` | `/tech/hello` |
| `year_month_slug` | `/2026/12/hello` |
| `year_month_day_slug` | `/2026/12/02/hello` |

- 后台只选预设 + 可选固定前缀，不提供自由 token 编辑。
- 切换时先 dry-run：列出受影响文章数、冲突路径、保留字冲突；确认后进队列分批处理。
- 每篇：算新路径 → 旧 canonical 写 `redirects` → 更新 `canonical_path` → 清缓存。
- 日期预设使用 `first_published_at`，按站点时区计算日期段；重发不改变日期段，避免无意义换 URL。
- 切换使用 staging 表先算好全部新路径，校验无冲突后单事务切换；运行期失败整体回滚，不留下半套路径。
- 批量任务可重试；任务完成前不要重复点击；用锁防止并发切换。
- 分类 slug 变化、主分类变化在 `{category}` 预设下也要触发对应文章路径重算；分类归档旧地址也要写 redirect。
- 新路径若与保留字或其他 canonical 冲突，任务整体失败并报告，不做部分写入。
- 切换时把指向旧路径的历史 redirect 一并改指向新 canonical，避免 301 链越来越长。

### 7.5 slug 规则

- 生成：`Str::slug(title)`；结果为空用 `post-{ulid}`；重复追加 `-2`、`-3`。
- 长度上限 191；只允许 `[a-z0-9-]`；不允许连续 `--` 或首尾 `-`。
- 全局唯一；发布后 M1 只读；M3 允许改，但必须写 301。
- 保留字（第一段）：`admin`、`login`、`logout`、`preview`、`media`、`category`、`tag`、`series`、`search`、`feed`、`sitemap`、`sitemap.xml`、`robots.txt`、`favicon.ico`、`up`、`api`、`storage`、`assets`、`build`。

### 7.6 缓存

- M1 不加页面缓存。
- M3 若加：缓存键必须带 `published_version_id`，例如 `public:article:{id}:v{published_version_id}`；发布/撤下/重发/改路径后失效。
- file/database cache store 不支持 tags，不要用 `Cache::tags`；用 Redis 或显式键。
- RSS/sitemap 缓存 5 分钟，发布/撤下时主动失效。

---

## 8. 写作、预览与媒体

### 8.1 编辑器

- Markdown textarea + 工具栏（粗体、标题、链接、引用、代码；图片上传 M2 启用）。
- 服务端预览，不在浏览器里维护第二套 Markdown 渲染器，避免预览与正式页不一致。
- 编辑器只做少量原生 JS；不引入 SPA 框架。
- 标题必填；正文发布时必填；摘要为空时自动截取纯文本前 160 字。

### 8.2 自动保存协议

- 请求：`PATCH /admin/articles/{id}/draft`，字段 `title`、`excerpt`、`body_markdown`、`base_revision`。
- 服务端：`UPDATE article_drafts SET ..., revision = revision + 1 WHERE article_id = ? AND revision = ?`。
- 0 行受影响 → 409，返回当前 `revision`、`updated_at` 和最新内容摘要。
- 前端 debounce 5 秒；只提交脏字段；409 时显示冲突条：“另一窗口已更新，加载最新 / 保留我的并另存副本”。
- 发布请求也带 `base_revision`；不匹配同样 409。

### 8.3 渲染与过滤

- `league/commonmark` 渲染 GFM；原始 HTML 默认 strip，不允许作者注入脚本/iframe/style。
- 链接只允许 `http`、`https`、`mailto`；外链加 `rel="nofollow noopener"`。
- 输出再过 HTMLPurifier 白名单：标题、段落、列表、引用、代码、表格、链接、图片、强调、分隔线。
- 预览和发布共用同一个 `MarkdownRenderer` 服务；快照存 `renderer_version`。
- 过滤器升级后跑 `blog:rerender-versions`，用 `body_markdown` 重渲染并更新 `body_html` 与 `renderer_version`；内容字段不动，历史语义不变，只替换派生 HTML。（命令已实现，支持 `--dry-run`）

### 8.4 预览

- 登录预览：`GET /admin/articles/{id}/preview`，Policy 校验，`X-Robots-Tag: noindex, nofollow`。
- 签名预览：`GET /preview/{token}`，token 哈希比对、过期/撤销校验；`Cache-Control: no-store`、`Referrer-Policy: no-referrer`。
- 预览布局独立，不显示后台导航、作者邮箱、其他文章；只显示“预览”标识和正文。
- 预览图片：草稿媒体通过短时签名 URL 输出；公开页用发布时生成的公开副本。
- 预览页禁止评论、禁止索引、禁止被 iframe 嵌套（`frame-ancestors 'none'`）。

### 8.5 媒体流水线

1. 上传：校验 MIME + 服务端解码；限制 10 MB、8000×8000 像素；拒绝 SVG。
2. 处理：Imagick/GD 重新编码，去 EXIF，生成 WebP/JPEG；文件名 UUID；原图存 `storage/app/media/originals/`。
3. 引用：Markdown 里写稳定的 `/media/{uuid}`；保存草稿/发布时解析并写 `media_usages`。
4. 发布：为被引用的媒体生成不可变公开副本（内容哈希文件名），存 `storage/app/public/media/`；快照 HTML 里的地址替换为公开 URL。
5. 预览：渲染器把 `/media/{uuid}` 替换为短时签名 URL，不暴露公开副本。
6. 删除：仍被草稿或版本引用则禁止硬删；软删后由 GC 命令清理无引用文件。
7. 封面图：草稿/版本存 `featured_media_id`；公开页、RSS、OG 用公开副本。
8. UI 提示：图片一旦公开，可能已被缓存或保存，撤下文章不能保证收回。

### 8.6 历史与恢复

- 版本列表显示 `version_no`、标题、发布时间、作者、操作。
- “恢复”只复制快照到草稿，生成新 revision；不改变线上指针。
- 草稿有未保存更改时，恢复前必须确认覆盖。
- 第二阶段的差异对比直接读 `article_versions.body_markdown`，不需要额外表。

---

## 9. 专栏、分类、标签、搜索与 Feed

### 9.1 专栏

- 一篇最多一个专栏：`articles.series_id` + `series_position`。
- 目录只列公开文章；显示顺序按 `(series_position, id)`；展示序号按过滤后的列表重新计算（1..n），不暴露草稿造成的空号。
- 上下篇只在同专栏的公开文章之间计算；第一篇/最后一篇不显示对应按钮。
- 调整顺序不改文章 URL；拖拽排序在事务内批量更新 position；允许 position 稀疏，不做唯一约束。
- 作者可把自己的文章加入/移出专栏；专栏内排序由管理员统一维护，避免多人互相覆盖。
- 文章移出专栏后 `series_id`、`series_position` 置空；目录自动重算。
- 专栏 slug 创建后只读；改名可以，改 slug 不做（v1）。

### 9.2 分类

- 一篇文章多个分类，一个主分类；归档页 `/category/{slug}` 只列公开文章。
- 主分类用于面包屑和 `{category}` 路径；其他分类不改变 canonical URL。
- 分类导航只显示 `show_in_nav=true` 的分类，按 `position` 排序。
- 作者可给自己的文章选分类/标签；分类、标签本身的创建、改名、删除由管理员操作。
- 删除分类：有文章引用时禁止；先迁移到其他分类或移除引用。
- 不做多级分类；`parent_id` 不预留，避免 URL 和导航复杂化。

### 9.3 标签

- 多对多；标签页 `/tag/{slug}` 只列公开文章。
- 标签只用于关联主题，不进入导航，不进入 canonical 路径。
- 合并/重命名标签放到后续；v1 可删除无引用标签。

### 9.4 搜索

- MySQL FULLTEXT + ngram parser，索引 `article_versions(title, excerpt, body_html)`。
- 查询必须 join `articles`：`articles.published_version_id = article_versions.id` 且 `is_public=true`，只搜当前公开版本。
- 最少 2 个字符；分页；结果只显示标题、摘要、发布时间、主分类。
- 搜索建议/自动补全也不得出现草稿、预约、撤下标题。
- 若生产 MySQL 不支持 ngram，降级 `LIKE` 并限制频率；M3 前必须用中文用例验证。

### 9.5 RSS 与 sitemap

- `/feed`：摘要 + 链接，`pubDate` RFC 822，GUID 用 canonical URL，封面图作为 enclosure；只含公开文章。
- `/sitemap.xml`：canonical URL + `lastmod`（用 `published_at`），只含公开文章；超过 5 万条再分片。
- 草稿、预约、撤下、预览、后台、私有媒体全部排除。
- 发布/撤下/改路径后主动失效 Feed 与 sitemap 缓存。

---

## 10. 评论、设置与导航

### 10.1 评论

- 游客可评论：昵称、邮箱、正文；邮箱不公开；IP 存哈希。
- 默认 `pending`，管理员审核后 `approved`；后台审核列表也按纯文本展示，不渲染 HTML。
- 正文纯文本，Blade 转义，`nl2br`；最长 2000 字；不接受 Markdown/HTML。
- 频率限制：同一 IP 10 分钟 3 条；蜜罐字段；可疑内容进 `spam`。
- 文章级 `comments_enabled`；关闭后不显示表单和已有评论。
- 评论只在文章公开时显示；撤下/删除后隐藏，恢复后重新显示。
- v1 不做盖楼、不做邮件通知、不接第三方反垃圾；管理员统一审核。

### 10.2 设置

- 键：`site_name`、`tagline`、`timezone`、`posts_per_page`、`permalink_preset`、`permalink_prefix`、`comments_default_enabled`、`nav`。
- 读缓存；保存后清缓存并写审计。
- 时区只影响显示和后台输入；数据库仍存 UTC。
- 固定链接设置保存前做冲突检查；保存后触发路径重算任务。

### 10.3 导航

- `nav` 存 JSON 数组：`label`、`type`（`category`/`series`/`url`）、`target`、`position`。
- 分类/专栏目标按 slug 生成内部 URL；外链只允许 `http`/`https`。
- 最多 10 项，不做二级菜单；保存时校验目标存在。
- 不接受 PHP、模板片段、`javascript:` URL。

---

## 11. 备份与恢复

### 11.1 备份内容

- MySQL 全库（`mysqldump --single-transaction --quick`，或 PHP dumper 兜底）。
- `storage/app/media/` 与 `storage/app/public/media/`。
- manifest：应用版本、迁移批次、文章/版本/媒体计数、`APP_KEY` 指纹、文件校验和。
- `.env` 只作为参考副本放入压缩包，恢复时**不覆盖**当前 `.env`。

### 11.2 命令

- `blog:backup`：生成 `storage/app/backups/{timestamp}.zip`（目录 0700、文件 0600），写 `backup_runs`；保留最近 7 份每日 + 4 份每周。
- `blog:restore {file} --force`：校验 checksum/manifest → 检查 `APP_KEY` 指纹 → 维护模式 → 安全备份 → 导入数据库 → 解包媒体到临时目录 → 原子替换 → 如代码版本更新则 `migrate --force` → 清缓存 → 健康检查 → 退出维护模式。
- 恢复期间写 `storage/framework/restore.lock`；调度命令、队列任务、备份命令检测到锁就退出。
- 恢复前必须停队列 worker；恢复后 `queue:restart`。
- 恢复失败保留安全备份和日志，站点保持维护模式，等待人工处理。

### 11.3 后台按钮

- 仅管理员；二次验密（15 分钟内有效）；CSRF；审计。
- “立即备份”：创建任务，列表显示状态。
- “恢复”：输入 `RESTORE` 确认 → 强制安全备份 → detached 启动 `blog:restore` → 页面轮询 `restore-status.json`。
- 下载：流式响应，管理员 + 验密，不允许直接公开 URL。
- `proc_open` 不可用时显示可复制的 CLI 命令，不执行。
- 恢复完成后要求重新登录（session 失效是预期行为）。

### 11.4 恢复演练

- 每季度在空环境演练一次：新库 + 新媒体目录 + 同一 `APP_KEY` → 恢复 → 登录 → 打开带图文章 → 核对专栏顺序、预约任务、评论状态。
- 演练记录归档；没有演练过的备份视为不可靠。

---

## 12. 安全与上线门槛

### 12.1 权限

- 两个作者账号交叉验证：知道对方的文章、版本、附件、预览 token，也不能读取私密内容或改发布状态。
- 列表、详情、预览、媒体、历史、恢复、预约接口全部覆盖。
- 未授权访问统一 404；管理员接口未登录跳登录。

### 12.2 渲染与上传

- 预览和正式页共用同一套 Markdown 过滤规则。
- XSS 用例：`<script>`、`onerror`、`javascript:`、`data:text/html`、SVG、HTML 实体绕过。
- 图片服务端解码、大小/像素限制、重新编码、系统生成文件名；上传目录禁止执行脚本。
- 私有媒体路由必须过 Policy 或签名校验。
- v1 不抓取远程图片，避免 SSRF；外链图片只由读者浏览器直接加载。

### 12.3 公开边界

撤下/预约/草稿文章逐项检查：文章页、首页、分类/标签/专栏、搜索、RSS、sitemap、上下篇、相关文章、OG、站内搜索建议、页面缓存。

### 12.4 请求与账户

- 登录限速（邮箱 + IP）；通用错误文案；登录后 session 再生；登出失效。
- 所有写请求 CSRF；预览 token 用高熵随机值 + 哈希存储。
- 密码哈希用 bcrypt/Argon2id；作者邀请 token 一次性、可过期。
- 安全响应头：`X-Content-Type-Options: nosniff`、`Referrer-Policy`、`X-Frame-Options`/`frame-ancestors`、HSTS（生产 HTTPS）。
- 生产建议加 CSP：`default-src 'self'`；脚本用 nonce；图片允许 `self` 和必要的外链域名。
- Cookie：`HttpOnly`、`Secure`（生产）、`SameSite=Lax`。

### 12.5 恢复能力

- 拿实际备份在空环境还原，重新登录并打开带图文章；以成功恢复作为验收结果。
- 生产关闭调试输出；自定义 404/500；日志不记录正文、密码、token。

---

## 13. 里程碑

| 里程碑 | 交付内容 | 通过条件 |
|---|---|---|
| **M1 · 跑通发布** | 环境与依赖、数据库迁移、首位管理员、登录、Markdown 草稿、服务端预览、立即发布、首页和文章页、默认路径解析、审计事件、测试与演示脚本。 | 从空数据库起步能发布第一篇文章；发布后继续编辑，匿名窗口仍显示原文；作者预览看到新草稿；草稿 URL 404。 |
| **M2 · 做好写作与修订** | 作者邀请与隔离、图片上传/私有存储/发布派生、自动保存冲突 UI、历史恢复、预约与撤下、签名预览、备份命令。 | 作者之间无法互读草稿；两处编辑不静默覆盖；预约后继续写、取消预约、任务重试均有测试；签名预览可撤销。 |
| **M3 · 做好阅读与发现** | 专栏目录及排序、上下篇、多分类 UI、标签、搜索、移动端布局、RSS、sitemap、固定链接预设切换与 301、公开边界扫描。 | 混有已发布/草稿/撤下文章的专栏验收正确；搜索只出公开内容；切换固定链接后旧 URL 301 到新 URL。 |
| **M4 · 达到上线条件** | 评论审核、站点设置、导航、生产配置、错误日志、备份/恢复按钮、恢复演练。 | 独立环境恢复备份并核对正文、图片、专栏排序、预约任务；生产关闭调试；上传目录禁止执行脚本。 |

---

## 14. M1 任务拆分

M1 只做发布主链路；媒体上传、预约 UI、作者管理、专栏、分类选择器、搜索、RSS、评论、设置、固定链接切换、签名预览都留到后续。

| ID | 任务 | 输出 | 依赖 | 验收 |
|---|---|---|---|---|
| M1-01 | 环境与脚手架 | `compose.yaml`（PHP 8.4 + MySQL 8.4 + Nginx）、Laravel 骨架、`.env.example`、README、健康检查 | — | 新机器 `docker compose up` 后能访问应用并连上 MySQL |
| M1-02 | 数据库基线 | users/categories/article_category/articles/article_drafts/article_versions/audit_events 迁移；约束、索引、工厂 | M1-01 | `migrate:fresh` 在 MySQL 通过；唯一约束和 CHECK 生效 |
| M1-03 | 安装与自检 | `blog:install`：检查 PHP 扩展/DB/目录权限/APP_KEY；迁移；交互式创建首位管理员（无默认密码）；创建“未分类”；可重复执行；`blog:reset-password` 兜底 | M1-02 | 空库安装后能登录；重复执行不产生重复数据；忘记密码可用 CLI 重置 |
| M1-04 | 认证 | 登录/退出、限速、session 再生、管理员中间件；不做注册 | M1-03 | 错误密码触发限速；未登录访问后台跳登录 |
| M1-05 | 后台文章列表 | 后台布局、文章列表（状态/作者/更新时间）、空状态、新建入口、只读审计列表 | M1-04 | 列表分页正确；草稿/已发布状态显示正确；审计可见 |
| M1-06 | 文章编辑与草稿 | 新建/编辑、标题生成 slug、默认分类、Markdown 编辑器、保存草稿、发布后 slug 只读 | M1-05 | 草稿可保存；slug 唯一且有中文回退；发布后不能改 slug |
| M1-07 | 自动保存与冲突 | `base_revision` 协议、409、前端冲突提示、离开未保存提醒 | M1-06 | 两个标签页编辑，第二个保存得到 409，不静默覆盖 |
| M1-08 | 渲染、过滤与预览 | `MarkdownRenderer`、HTMLPurifier、登录预览、noindex、预览布局 | M1-06 | 预览与发布 HTML 一致；XSS 用例被过滤 |
| M1-09 | 发布事务与版本快照 | 发布服务、版本表写入、指针切换、`version_counter`、`published_revision` 幂等、审计、缓存失效 | M1-08 | 发布生成版本；线上指针正确；重复点击返回同一版本，不重复生成 |
| M1-10 | 公开读取与页面 | `publiclyVisible()`、首页、文章页、分页、404、canonical、OG 基础 | M1-09 | 匿名能读已发布；草稿/撤下 404；首页不出现草稿 |
| M1-11 | 路径解析 | `canonical_path`、catch-all、保留字校验、大小写/尾斜杠规范化 | M1-10 | `/posts/{slug}` 可访问；`/admin` 不被吞；未知路径 404 |
| M1-12 | 测试、CI 与演示 | Feature/Unit 测试、MySQL CI、演示脚本、README 验收步骤 | M1-02～M1-11 | 测试全绿；双窗口演示一次通过 |

**关键路径**：M1-01 → M1-02 → M1-03 → M1-04 → M1-05 → M1-06 → M1-08 → M1-09 → M1-10 → M1-11 → M1-12；M1-07 与 M1-08 可并行。

M2–M4 暂不拆到任务卡；进入对应里程碑前，按 M1 的格式补拆，避免过早细化。

### 14.1 M1 明确不做

- 图片上传、媒体库、封面图。
- 预约发布 UI、撤下、恢复历史（表结构预留，功能 M2）。
- 作者邀请、作者隔离（M1 只有管理员）。
- 分类/标签/专栏 UI 与公开归档（M3）。
- 搜索、RSS、sitemap（M3）。
- 评论、设置、导航、固定链接切换（M3/M4）。
- 备份/恢复按钮（M4）；备份命令 M2。
- 签名预览链接（M2）。

### 14.2 M1 演示脚本

1. `docker compose up -d`，`php artisan blog:install`，登录管理员。
2. 新建文章 A，写正文，预览，立即发布。
3. 无痕窗口打开 `/posts/{slug}`，确认看到 A。
4. 回后台把正文改成 C，等待自动保存，不发布。
5. 无痕窗口刷新，仍看到 A。
6. 后台点“预览草稿”，看到 C。
7. 发布 C；无痕窗口刷新，看到 C。
8. 新建一篇草稿 B，不发布；直接访问它的 slug，得到 404。
9. 打开审计日志，确认发布动作有记录。

---

## 15. 测试与 CI

### 15.1 测试矩阵

| 范围 | 用例 |
|---|---|
| 发布 | 发布生成版本；草稿编辑不影响线上；同一 revision 重复发布幂等；修改后发布版本号递增；指针属于本文章 |
| 权限 | 作者互读草稿/版本/预览 404；管理员可读；未登录后台跳登录 |
| 预览 | 登录预览 200；匿名预览 404/403；noindex 头；XSS 被过滤 |
| 路径 | 默认路径可访问；草稿无路径 404；保留字冲突；大小写/尾斜杠 301 |
| 自动保存 | revision 递增；旧 revision 409；发布时旧 revision 409 |
| 公开边界 | 首页/文章页/404 只出现公开版本；撤下后各入口 404（M2/M3 扩展） |
| 调度 | 到点发布一次；重复执行 no-op；取消预约；无效版本清槽位（M2） |
| 固定链接 | 切换预设后旧路径 301；冲突任务失败不部分写入（M3） |
| 恢复 | 版本恢复只改草稿；线上不变（M2） |
| 备份 | 备份可解包；APP_KEY 不匹配拒绝恢复；空环境恢复（M4） |

### 15.2 CI

- PHPUnit/Pest + MySQL service（不用 SQLite 跑关键测试）。
- Pint 代码风格；Larastan 级别 6+；`composer audit`。
- 迁移 `migrate:fresh` + 种子 + 全量测试。
- 前端资源构建（Vite）；Node 版本锁定。
- 关键测试失败阻断合并。

### 15.3 测试数据

- Factory 状态：`draft`、`published`、`scheduled`、`unpublished`、`deleted`。
- 两作者、一管理员、两个分类（含默认）、一个专栏、公开/私有媒体各一。
- 中文标题用例：确保 slug 回退、搜索 ngram、RSS 编码正常。

---

## 16. 部署与运维

### 16.1 开发环境

- 首选 Apple container：`blog-app`（PHP 8.4 CLI，容器内安装 pdo_mysql/zip）、`blog-db`（MariaDB 11.4）；应用端口 `18080 -> 8080`，数据库端口 `13306`。
- 启动脚本：`bin/container-up.sh`、停止 `bin/container-down.sh`、测试 `bin/test.sh`、日志 `bin/logs.sh`。
- Docker Compose 保留为备选方案，用于 CI 或更接近生产的 PHP-FPM + Nginx 组合。
- README 写清：启动、安装、测试、演示脚本。

### 16.2 生产要求

- PHP 8.3+（推荐 8.4），扩展：pdo_mysql、mbstring、xml、curl、fileinfo、gd/imagick、zip、intl、opcache。
- MySQL 8.0.16+（推荐 8.4），`utf8mb4`，严格模式，时区 UTC；CHECK 约束需要 8.0.16 以上。
- Nginx docroot 只指 `public/`；拒绝 `.env`、`storage/`、`vendor/`；上传目录禁止执行 PHP。
- `client_max_body_size` ≥ 10 MB；PHP `upload_max_filesize`、`post_max_size` 匹配。
- HTTPS + HSTS；Cookie Secure；`APP_DEBUG=false`；`APP_ENV=production`。
- 队列 worker 用 supervisor/systemd；调度器 cron：`* * * * * php artisan schedule:run`。
- 日志 daily + 14 天；错误页自定义；健康检查 `/up`；调度心跳、队列、磁盘、备份年龄监控。

### 16.3 部署流程

1. 备份数据库和媒体。
2. 维护模式；暂停队列 worker 和调度器，避免迁移期间写库。
3. 拉代码；`composer install --no-dev --optimize-autoloader`。
4. `php artisan migrate --force`（避免破坏性迁移）。
5. `php artisan config:cache`、`route:cache`、`view:cache`；路由全部用控制器，不用闭包，保证可缓存。
6. `php artisan queue:restart`；恢复调度器；必要时重载 PHP-FPM。
7. 健康检查；退出维护模式。
8. 回滚：代码回滚 + 必要时恢复备份；迁移回滚脚本提前准备。

### 16.4 环境变量（关键项）

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com
APP_KEY=...
DB_CONNECTION=mysql
DB_HOST=...
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
BLOG_SITE_NAME=...
BLOG_TIMEZONE=Asia/Shanghai
```

---

## 17. 风险、未决与后续

### 17.1 风险

| 风险 | 影响 | 缓解 |
|---|---|---|
| 固定链接批量重算出错 | 全站 404、重复内容、SEO 受损 | dry-run、影响预览、staging + 单事务切换、备份、301 |
| 站内恢复失败 | 站点不可用、数据丢失 | detached CLI、安全备份、校验和、APP_KEY 校验、季度演练 |
| 签名预览 token 泄露 | 草稿外泄 | 短有效期、可撤销、noindex/no-store、referrer 策略、审计 |
| 中文搜索不可用 | 搜索形同虚设 | M3 前用 ngram + 中文用例验证；降级 LIKE |
| 分类/标签即时生效 | 线上元数据在发布前变化 | 明确限制；如不可接受，后续把 taxonomy 纳入版本快照 |
| 媒体增长 | 磁盘占满 | 大小/像素限制、GC、保留策略、磁盘监控 |
| 邀请依赖邮件 | M2 作者流程被 SMTP 卡住 | M2 用复制邀请链接；邮件后移 |
| SQLite 测试通过但 MySQL 失败 | 上线才发现约束/索引问题 | CI 用 MySQL 跑关键测试 |
| 备份从未恢复 | 假安全感 | 以恢复演练作为验收，不以“备份成功”作为验收 |
| 版本表长期增长 | 数据库膨胀 | 自动保存不生成版本；版本只在发布/预约/手动保存时生成；M4 评估保留策略 |

### 17.2 未决但不阻塞 M1

- 主题视觉方向（先做可读的编辑风格，M3 再打磨）。
- RSS 是否提供全文（默认摘要）。
- 评论是否允许游客（默认允许 + 审核）。
- 分类是否强制作者选择（默认自动“未分类”）。
- 是否接分析统计（v1 不接）。
- 作者邀请是否发邮件（M2 只发链接）。
- 评论是否需要邮件通知（M4 再定）。

### 17.3 第二阶段

- 投稿/审稿工作流：复用 `author` 角色和文章状态，新增 `reviewer`/`editor` 角色与审稿队列。
- 修订差异对比：复用 `article_versions.body_markdown`，做行级 diff 和“谁改了什么”。（行级 diff + 中文按字符高亮已实现；跨版本的“谁改了什么”摘要待做）
- 专栏多篇排序的批量导入/导出。
- 主题系统、插件市场、多站点、付费会员、多人实时协作仍往后放。

---

## 附录 A：关键约束示例（MySQL 8）

```sql
-- 每篇最多一个主分类
ALTER TABLE article_category
  ADD COLUMN primary_article_id BIGINT UNSIGNED
    GENERATED ALWAYS AS (IF(is_primary = 1, article_id, NULL)) STORED,
  ADD UNIQUE KEY uq_article_primary_category (primary_article_id);

-- 只有一个默认分类
ALTER TABLE categories
  ADD COLUMN default_flag TINYINT UNSIGNED
    GENERATED ALWAYS AS (IF(is_default = 1, 1, NULL)) STORED,
  ADD UNIQUE KEY uq_categories_default (default_flag);

-- 预约槽位必须成对
ALTER TABLE articles
  ADD CONSTRAINT chk_schedule_pair CHECK (
    (scheduled_version_id IS NULL AND scheduled_publish_at IS NULL)
    OR (scheduled_version_id IS NOT NULL AND scheduled_publish_at IS NOT NULL)
  );

-- 公开必须有指针
ALTER TABLE articles
  ADD CONSTRAINT chk_public_pointer CHECK (
    is_public = 0 OR published_version_id IS NOT NULL
  );

-- slug 大小写敏感
ALTER TABLE articles
  MODIFY slug VARCHAR(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  ADD UNIQUE KEY uq_articles_slug (slug);

-- 中文全文搜索（M3）
ALTER TABLE article_versions
  ADD FULLTEXT KEY ft_article_versions_search (title, excerpt, body_html) WITH PARSER ngram;
```

## 附录 B：上线回归清单

- [ ] 权限：两个作者交叉访问文章、版本、媒体、预览 token，全部 404/拒绝。
- [ ] 渲染：预览与正式页同一套过滤；XSS 用例全部被拦截。
- [ ] 上传：MIME/解码/像素/大小限制；文件名系统生成；上传目录不能执行脚本。
- [ ] 公开边界：撤下文章后，文章页、首页、分类、标签、专栏、搜索、RSS、sitemap 全部 404/不出现。
- [ ] 缓存：如果启用页面缓存，发布/撤下/改路径后旧内容不再出现。
- [ ] 预约：到点只发布一次；取消预约不发布；任务重试不重复发布。
- [ ] 固定链接：切换预设后旧 URL 301 到新 URL；无重复 canonical。
- [ ] 备份：空环境恢复成功，正文、图片、专栏顺序、预约任务、评论状态正确。
- [ ] 生产：`APP_DEBUG=false`；错误页不泄露堆栈；HTTPS；安全 Cookie；登录限速。
- [ ] 运维：调度器心跳正常；队列 worker 正常；备份年龄 < 24h；日志可轮转。

---

## 变更记录

- 2026-12-02：初版；纳入多分类、固定链接配置、备份/恢复按钮、签名预览链接四项决策；M1 任务拆分。