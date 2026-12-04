# 安全加固路线：按阶段与 commit 拆分

> 目标：把安全控制拆成可 review、可回滚的小 commit；主分支始终可部署。
> 前提：**不引入故意漏洞，不提交脆弱基线**；攻击演示只在隔离 lab 做，不拿真实博客当靶子。
> 关联：[PLAN.md](PLAN.md) 的 M1–M4。

---

## 0. 怎么用这份路线

### 0.1 基本纪律

- **主分支一个 commit 一个控制点**：PR 里可以拆成 `test`（红）→ `feat`（绿）两步；合并时 squash 成一个 `feat` commit，主分支不出现红测试。
- **主分支每个 commit 可独立部署、可回滚**：不依赖后续 commit 才能跑；不把半成品控制合进去。
- **不提交秘密**：`.env`、备份、token、真实作者数据都不进仓库。
- **不做“先埋洞再修”**：主分支不出现故意脆弱的基线；需要演示“红→绿”时，用独立 lab 或临时分支，不合并。

### 0.2 Commit 消息模板

```
feat(security): enforce article policy on every admin route

Threat:
  作者 A 知道作者 B 的文章 ID 后，可能读取/修改 B 的草稿。
Control:
  所有后台路由统一走 ArticlePolicy；列表查询按 author_id 收窄；越权返回 404。
Test:
  tests/Feature/Security/ArticleAccessTest.php
Refs: SEC-102
```

类型约定：

- `test(security):` 只加测试/夹具。
- `feat(security):` 新增控制。
- `fix(security):` 修复已验证的缺口。
- `chore(security):` CI、配置、依赖、脚本。
- `docs(security):` 威胁模型、runbook、检查清单。

### 0.3 怎么看清楚

```bash
git log --oneline --reverse --decorate
git show --stat <sha>
git show <sha> -- tests/
git show <sha> -- app/
```

- 每个阶段一个 PR；PR 描述里贴本阶段 commit 列表和退出条件。
- 每个 commit 的 diff 应该能回答三件事：威胁是什么、控制是什么、测试怎么证明。
- 阶段结束打 tag：`sec-phase-0` … `sec-phase-6`。

### 0.4 测试先行与合并策略

- 每个控制点可以在阶段分支上拆成两步：`test(security)`（红）→ `feat(security)`（绿）。PR 里按顺序看，能清楚看到“威胁 → 失败测试 → 修复”。
- **推荐 squash merge**：PR 合并成一个 `feat(security)` commit，主分支每个控制点一个绿色 commit，历史仍然清楚。
- 如果坚持保留两步历史，用 `git merge --no-ff`，并确保整个阶段绿后再合并；不要单独部署或 cherry-pick `test` commit。
- 已有代码的回归测试可能一开始就是绿的，这没问题——它把行为锁住，防止后续回退。
- 想要“失败测试”的截图，用一次性分支或 PR 里的中间 commit，不要把红测试留在主分支。

---

## 1. 阶段总览

| 阶段 | 主题 | 对应 PLAN | 退出条件 |
|---|---|---|---|
| 0 | 威胁模型与护栏 | M1-01/02 | 资产/角色/边界写清；CI 能跑安全测试；环境与秘密分离 |
| 1 | 身份、授权、审计 | M1-03/04、M2 | 两作者交叉访问全部 404；token 可撤销；敏感动作有审计 |
| 2 | 渲染、上传、媒体 | M1-08、M2 | XSS 语料全过；上传拒绝危险文件；私有媒体匿名 404 |
| 3 | 发布、调度、路径 | M1-09/10/11、M2/M3 | 发布幂等；调度重复执行只发一次；旧路径 301；公开边界无泄漏 |
| 4 | 备份恢复与主机 | M2/M4 | 错误备份被拒；空环境恢复成功；运行账号最小权限 |
| 5 | 评论、搜索、Feed | M3/M4 | 评论纯文本；搜索/Feed 不含草稿；限速生效 |
| 6 | 发布门禁与运营 | M4 | 生产自检通过；依赖/秘密扫描通过；最终回归与 tag |

---

## 2. 阶段 0：威胁模型与护栏

**目标**：在写业务代码前，把“保护什么、防谁、边界在哪”写清楚，并让 CI 能持续跑安全测试。

| ID | Commit | 改什么 | 测试/验收 |
|---|---|---|---|
| SEC-001 | `docs(security): add threat model and trust boundaries` | 资产：文章、草稿、版本、媒体、账号、备份、预约；角色：访客、作者、管理员、预览 token 持有者、运维；边界：公开页/后台/预览/媒体/备份；滥用场景清单 | 文档评审通过；每个边界有“允许/拒绝”说明 |
| SEC-002 | `chore(security): add CI security baseline` | GitHub Actions 起 MySQL service；跑 PHPUnit/Pest、Pint、Larastan、`composer audit`、秘密扫描；安全测试不用 SQLite | CI 全绿；故意引入一个失败断言能被拦住；secret scan 能报错 |
| SEC-003 | `chore(security): separate environments and secrets` | `.env.example` 无真实秘密；`APP_DEBUG=false` 生产默认；`APP_KEY` 管理；`SESSION_SECURE_COOKIE`、trusted hosts、storage 权限 | 新环境按 README 能起；仓库扫描无秘密；生产配置检查有清单 |

**威胁模型模板**（SEC-001 的产出）：

| 资产 | 谁能访问 | 边界 | 滥用场景 | 控制 | 验证 |
|---|---|---|---|---|---|
| 工作草稿 | 作者本人、管理员 | `/admin/*`、预览 | 知道他人文章 ID 后直接访问 | Policy + 查询收窄 + 404 | 两作者交叉测试 |
| 私有媒体 | 作者本人、管理员、预览 token | `/media/*`、预览 | 猜 UUID 或复用旧 URL | 签名 URL + 引用表 + 私有目录 | 匿名 404、过期 403 |
| 公开文章 | 所有人 | 首页/文章/Feed/sitemap | 草稿或撤下内容泄漏 | `publiclyVisible()` 单一入口 | 公开边界扫描 |

**退出条件**：威胁模型覆盖公开、后台、预览、媒体、备份五条边界；CI 能在 PR 上跑安全测试。

---

## 3. 阶段 1：身份、授权、审计

**目标**：把“谁能对哪篇文章做什么”收敛到 Policy，作者之间不能互读草稿，所有敏感动作可追溯。

| ID | Commit | 改什么 | 测试/验收 |
|---|---|---|---|
| SEC-101 | `test(security): add access-matrix fixtures and tests` | 工厂：管理员、作者 A/B、草稿/已发布/预约/撤下文章、私有媒体；测试助手 `assertNotFoundForForeignId`；覆盖后台路由、列表过滤、预览、版本、媒体 | 测试先描述期望矩阵；未实现的授权会失败 |
| SEC-102 | `feat(security): enforce article policy on every admin route` | `ArticlePolicy` 覆盖 `viewDraft/update/publish/schedule/unpublish/restore/delete`；控制器、FormRequest、路由绑定统一调用；越权 404 | 作者 A 访问 B 的文章/草稿/版本/预览全部 404；管理员全部 200 |
| SEC-103 | `feat(security): scope admin queries and whitelist filters` | 作者列表默认 `author_id = auth()->id()`；排序/筛选字段白名单；禁止把用户输入拼进 `orderBy`/`whereRaw` | 改 `author_id` 查询参数不能看到他人文章；非法排序字段被忽略/400 |
| SEC-104 | `feat(security): harden login session and throttling` | 登录限速（邮箱+IP）；通用错误文案；session 再生；登出失效；停用用户不能登录；密码哈希 | 连续失败触发限速；登录后 session ID 变化；停用用户登录失败 |
| SEC-105 | `feat(security): issue hashed one-time author invites` | 邀请 token 只存哈希；默认 72 小时；可撤销；接受后设密码并建作者；写审计 | 旧 token 不能复用；过期/撤销被拒；接受后角色正确 |
| SEC-106 | `feat(security): issue hashed revocable preview tokens` | token 哈希存储；默认 7 天；可撤销/重发；`noindex`、`no-store`、`Referrer-Policy`；限制访问范围 | 过期/撤销 403；token 只能看指定文章；响应头正确 |
| SEC-107 | `feat(security): audit sensitive actions` | 发布、预约、撤下、恢复、邀请、设置、备份/恢复写 `audit_events`；记录 actor、IP、subject、meta；不记录正文/token/密码 | 每个动作都能查到审计；作者只能看自己文章的事件 |

**退出条件**：两作者交叉矩阵全绿；知道对方文章/版本/媒体 ID 也拿不到内容；预览 token 可撤销；敏感动作有审计。

---

## 4. 阶段 2：渲染、上传、媒体

**目标**：作者能写 Markdown，但不能通过正文或图片把脚本带进后台/公开页，也不能让上传文件变成可执行内容。

| ID | Commit | 改什么 | 测试/验收 |
|---|---|---|---|
| SEC-201 | `test(security): add markdown XSS corpus` | 覆盖 `script`、事件属性、`javascript:`、`data:`、SVG、HTML 实体绕过；预览和发布两个入口都断言被过滤 | 语料在预览/正式页都不产生可执行脚本 |
| SEC-202 | `feat(security): use one renderer with raw HTML stripped` | CommonMark + HTMLPurifier 白名单；链接只允许 http/https/mailto；外链加 `rel`；预览和发布共用同一服务 | 预览与发布输出一致；危险标签/属性被移除 |
| SEC-203 | `feat(security): add CSP and security headers` | CSP（nonce、`default-src 'self'`、图片白名单）；`nosniff`；`frame-ancestors`；`Referrer-Policy`；生产 HSTS | 安全头在响应里；内联脚本被 CSP 拦截；预览页不可被嵌套 |
| SEC-204 | `test(security): cover upload validation` | SVG、polyglot、双扩展名、错误 MIME、超大文件、超大像素、损坏图片；断言拒绝或安全重编码 | 危险文件全部被拒；错误信息不泄露路径 |
| SEC-205 | `feat(security): re-encode images and keep originals private` | 服务端解码；去 EXIF；限制 10 MB / 8000×8000；UUID 文件名；原图存 docroot 外；拒绝 SVG | 上传后原图不可匿名访问；重编码后 MIME 正确 |
| SEC-206 | `feat(security): generate public derivatives and guard deletion` | 发布时生成内容哈希公开副本；`media_usages` 记录草稿/版本引用；被引用媒体禁止硬删；GC 只清无引用 | 删除被版本引用的图片被拒；公开页图片可访问；草稿图仍私有 |
| SEC-207 | `feat(security): sign preview media URLs` | 预览页图片用短时签名 URL；绑定 article/media；公开页只用公开副本 | 匿名词私有媒体 404；预览页图片能显示；复制 URL 过期后 403 |

**退出条件**：XSS 语料全过；上传危险样本全拒；私有媒体匿名 404；公开派生图可访问；删除保护生效。

---

## 5. 阶段 3：发布、调度、路径

**目标**：保证“线上版本、预约版本、工作草稿”三态不被越权或并发破坏，公开入口不泄漏未公开内容，路径变化可追踪。

| ID | Commit | 改什么 | 测试/验收 |
|---|---|---|---|
| SEC-301 | `test(security): lock publish invariants` | 发布后改草稿线上不变；指针必须属于本文；同一 revision 重复发布幂等；版本号递增；草稿 URL 404 | 测试覆盖 PLAN 的 I1–I10 |
| SEC-302 | `feat(security): publish in a transaction with version snapshot` | 行锁；`version_counter` 原子递增；`published_revision` 幂等；渲染后写 `body_html`；提交后清缓存 | 并发发布不产生重复版本；指针/版本一致 |
| SEC-303 | `feat(security): make scheduled publishing idempotent` | 单槽位；调度命令 `withoutOverlapping` + 行锁；执行前重校验；无效槽位清理并审计；重复执行 no-op | 连跑两次只发布一次；取消预约不发布；无效版本不发布 |
| SEC-304 | `test(security): cover path and redirect validation` | 保留字、大小写、尾斜杠、旧路径 301、外部 `to_path`、路径冲突、重定向链 | 非法路径被拒；旧 URL 301 到 canonical |
| SEC-305 | `feat(security): validate canonical paths and redirects` | 路径小写/去尾斜杠；保留字黑名单；`to_path` 只允许站内；最多 3 跳；冲突整体失败 | 外部重定向被拒；开放重定向测试通过 |
| SEC-306 | `feat(security): switch permalinks with staging and atomic swap` | dry-run 影响面；staging 算路径；单事务切换；写 301；清缓存；锁防止并发 | 切换后旧 URL 301；失败不留下半套路径 |
| SEC-307 | `feat(security): invalidate public caches by published version` | 缓存键带 `published_version_id`；发布/撤下/改路径后失效；RSS/sitemap 同步失效 | 改草稿不影响公开缓存；发布后新内容可见 |
| SEC-308 | `test(security): scan public boundary for leaks` | 枚举首页/文章/分类/标签/专栏/搜索/RSS/sitemap/上下篇/OG；构造草稿/预约/撤下文章；断言标题和 URL 不出现 | 公开边界扫描全绿 |

**退出条件**：发布/调度幂等；路径与 301 正确；公开边界扫描无泄漏；缓存失效可验证。

---

## 6. 阶段 4：备份恢复与主机加固

**目标**：备份可恢复、恢复不可被恶意文件/错误密钥利用，运行账号最小权限。

| ID | Commit | 改什么 | 测试/验收 |
|---|---|---|---|
| SEC-401 | `test(security): cover backup and restore guards` | checksum 不符、错误 `APP_KEY`、路径穿越、损坏 zip、缺媒体、空库；断言拒绝并保持维护模式 | 危险备份全部被拒；错误信息不泄露路径 |
| SEC-402 | `feat(security): harden backup artifacts` | manifest + checksum + `APP_KEY` 指纹；目录 0700/文件 0600；存 docroot 外；保留策略；下载需管理员 | 备份文件不可公网访问；manifest 可校验 |
| SEC-403 | `feat(security): run restore as detached CLI with safety backup` | 维护模式；restore 锁；安全备份；数组参数调用，不拼 shell；状态文件；迁移/清缓存/健康检查 | 恢复成功；失败保留安全备份；不会命令注入 |
| SEC-404 | `feat(security): apply least privilege to runtime` | 独立 DB 账号；禁用未使用的危险 PHP 函数；`open_basedir`；上传目录不可执行；代码只读；秘密文件权限；备份/恢复所需 `proc_open` 单独白名单或走 CLI | 生产自检通过；上传目录访问 `.php` 不执行；备份命令仍可用 |
| SEC-405 | `feat(security): add sudo mode and audit to backup UI` | 二次验密；输入 `RESTORE`；CSRF；限速；审计；下载鉴权；`proc_open` 不可用降级 CLI | 未验密不能恢复；恢复动作有审计 |
| SEC-406 | `docs(security): add restore drill runbook` | 空环境恢复步骤；核对正文/图片/专栏排序/预约/评论；RTO/RPO；失败处理 | 每季度演练一次并留记录 |

**退出条件**：错误备份被拒；空环境恢复成功；运行账号最小权限；恢复操作有二次确认和审计。

---

## 7. 阶段 5：评论、搜索、Feed

**目标**：用户输入不变成脚本，搜索/Feed 不泄露未公开内容，滥用有基本限速。

| ID | Commit | 改什么 | 测试/验收 |
|---|---|---|---|
| SEC-501 | `test(security): cover comment output and abuse controls` | HTML/脚本转义；超长；频率限制；蜜罐；审核状态；邮箱不公开；IP 哈希 | 恶意评论不执行；限速生效；未审核不显示 |
| SEC-502 | `feat(security): implement plain-text moderated comments` | 纯文本 + `nl2br`；2000 字上限；`pending/approved/spam`；文章公开才显示；`comments_enabled` | 评论默认待审；撤下文章评论隐藏 |
| SEC-503 | `test(security): ensure search only reads public versions` | 草稿/预约/撤下标题不出现在结果/建议；中文 ngram；分页 | 构造混合数据，结果只含公开版本 |
| SEC-504 | `feat(security): scope search to published pointer and throttle` | join `articles`，`published_version_id = versions.id` 且 `is_public=true`；ngram FULLTEXT；最短 2 字；限速 | 搜索无草稿泄漏；中文可搜；限速生效 |
| SEC-505 | `feat(security): keep RSS and sitemap public-only` | XML 转义；canonical URL；`lastmod`；排除草稿/预约/撤下/预览；缓存失效 | Feed/sitemap 无未公开标题；XML 合法 |
| SEC-506 | `test(security): cover feed and sitemap leakage` | 标题、URL、`lastmod`、封面、预览 token；混合状态数据 | 扫描无泄漏；解析器可读 |

**退出条件**：评论纯文本且审核生效；搜索/Feed 无草稿泄漏；滥用限速生效。

---

## 8. 阶段 6：发布门禁与运营

**目标**：把前面所有控制固化成发布前必须跑的检查，并留下事故处理手册。

| ID | Commit | 改什么 | 测试/验收 |
|---|---|---|---|
| SEC-601 | `chore(security): add production config verifier` | `blog:doctor --production`：`APP_DEBUG=false`、HTTPS、secure cookie、安全头、目录权限、调度/队列、备份年龄、DB 账号 | 生产环境跑通；缺项直接失败 |
| SEC-602 | `chore(security): add dependency and secret scanning` | `composer audit`、依赖更新机器人、SBOM、秘密扫描、容器/镜像扫描（如用） | CI 对高危依赖失败；仓库无秘密 |
| SEC-603 | `test(security): run final access and leak regression` | 两作者矩阵；公开边界扫描；上传；调度；恢复；预览 token；评论/搜索/Feed | 全套回归绿；失败阻断发布 |
| SEC-604 | `docs(security): add incident response and launch checklist` | 联系人；密钥轮换；token 撤销；备份恢复；通知；发布检查清单；残余风险 | 演练一次；清单可勾选 |
| SEC-605 | `chore(release): tag security baseline` | 打 tag；release notes 写清控制点、残余风险、下次评审时间 | tag 可复现；发布说明完整 |

**退出条件**：生产自检通过；依赖/秘密扫描通过；最终回归绿；事故手册可执行；tag 完成。

---

## 9. 阶段与 PLAN 的对应

| 阶段 | 主要 PLAN 任务 |
|---|---|
| 0 | M1-01 环境、M1-02 数据库基线 |
| 1 | M1-03 安装、M1-04 认证、M2 作者邀请/隔离 |
| 2 | M1-08 渲染预览、M2 图片/媒体 |
| 3 | M1-09 发布、M1-10 公开读取、M1-11 路径、M2 预约/撤下、M3 固定链接 |
| 4 | M2 备份命令、M4 备份/恢复按钮与生产化 |
| 5 | M3 搜索/RSS/sitemap、M4 评论 |
| 6 | M4 上线门槛 |

---

## 10. 明确不做

- 不在主分支提交故意脆弱的基线、后门、绕过鉴权的“教学代码”。
- 不把真实作者/读者数据放进 lab。
- 不把带漏洞的分支接到生产部署或公网。
- 不用 `eval`、拼接 shell、关闭 CSRF/鉴权来做“演示”。
- 不在公开仓库里保留可用的预览 token、备份或 `.env`。

如果确实要做攻击演示：单独仓库、假数据、Docker 内部网络、不接公网，优先用 OWASP Juice Shop / DVWA / WebGoat 这类现成靶场；这个博客仓库只保留加固路径。

---

## 11. 单个 commit 的完成定义

- [ ] commit message 写清 Threat / Control / Test / Refs。
- [ ] 测试覆盖正常路径和拒绝路径（404/403/422）。
- [ ] 没有新增秘密、真实数据、可用 token 或备份。
- [ ] 相关 README / runbook / 威胁模型同步更新。
- [ ] `php artisan test`、Pint、Larastan、`composer audit` 通过。
- [ ] 手动验证至少一个拒绝场景。
- [ ] 回滚这个 commit 不需要后续 commit。
- [ ] 不混入无关重构或格式化。

---

## 12. 建议的推进方式

1. 先做阶段 0 的三个 commit，把威胁模型和 CI 立起来。
2. 阶段 1、2 与 M1 并行；阶段 3 跟着 M1-09～M1-11。
3. 每个阶段一个 PR，PR 里贴 commit 列表和退出条件。
4. 阶段结束打 tag，再开下一阶段；不要跨阶段混 commit。
5. 上线前只跑阶段 6 的门禁，不再临时加“安全补丁”。

这样每个 commit 都能单独看、单独回滚，阶段边界也清楚。