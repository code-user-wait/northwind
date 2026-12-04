<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Series;
use App\Models\Tag;
use App\Models\User;
use App\Services\ArticlePublisher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->first();

        if (! $admin) {
            $admin = User::create([
                'name' => 'Site Admin',
                'email' => 'admin@example.com',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'status' => 'active',
            ]);
        }

        $categories = collect([
            ['name' => '技术', 'slug' => 'tech', 'description' => 'Laravel、PHP 和做站过程中遇到的具体问题。', 'show_in_nav' => true, 'position' => 1],
            ['name' => '设计', 'slug' => 'design', 'description' => '排版、界面与阅读体验。', 'show_in_nav' => true, 'position' => 2],
            ['name' => '写作', 'slug' => 'writing', 'description' => '写作方法、工具和长期维护一个博客。', 'show_in_nav' => true, 'position' => 3],
            ['name' => '产品', 'slug' => 'product', 'description' => '小团队做内容产品的取舍。', 'show_in_nav' => false, 'position' => 4],
        ])->mapWithKeys(function (array $data) {
            $category = Category::firstOrCreate(['slug' => $data['slug']], $data);
            $category->update([
                'name' => $data['name'],
                'description' => $data['description'],
                'show_in_nav' => $data['show_in_nav'],
                'position' => $data['position'],
            ]);

            return [$data['slug'] => $category];
        });

        $tagData = [
            'Laravel' => 'laravel',
            'PHP' => 'php',
            '写作' => 'writing',
            '设计系统' => 'design-system',
            '独立博客' => 'indie-blog',
            '工作流' => 'workflow',
            '阅读' => 'reading',
            '编辑器' => 'editor',
        ];

        $tags = collect($tagData)->mapWithKeys(function (string $slug, string $name) {
            $tag = Tag::firstOrCreate(['name' => $name], ['slug' => $slug]);
            $tag->update(['slug' => $slug]);

            return [$name => $tag];
        });

        $series = collect([
            ['name' => '从零搭一个博客', 'slug' => 'build-a-blog', 'description' => '从数据模型到发布流程，把一个博客真正跑起来。', 'position' => 1],
            ['name' => '设计系统笔记', 'slug' => 'design-notes', 'description' => '关于排版、界面和阅读体验的持续记录。', 'position' => 2],
            ['name' => '写作与工具', 'slug' => 'writing-and-tools', 'description' => '让写作和发布更顺手的工具与方法。', 'position' => 3],
        ])->mapWithKeys(function (array $data) {
            $item = Series::firstOrCreate(['slug' => $data['slug']], $data);
            $item->update([
                'name' => $data['name'],
                'description' => $data['description'],
                'position' => $data['position'],
            ]);

            return [$data['slug'] => $item];
        });

        $posts = [
            [
                'slug' => 'build-a-blog-with-laravel',
                'cover' => '/covers/build-a-blog-with-laravel.jpg',
                'title' => '用 Laravel 搭一个能安心改稿的博客',
                'excerpt' => '博客最重要的不是后台菜单有多少，而是作者改稿时，读者看到的内容不会跟着抖。',
                'category' => 'tech',
                'tags' => ['Laravel', 'PHP', '独立博客'],
                'series' => 'build-a-blog',
                'series_position' => 1,
                'days_ago' => 0,
                'body' => <<<'MD'
## 先别急着写页面

做博客最容易犯的错，是先做首页、分类页、后台菜单，最后才想“文章发布之后怎么改”。

真正会影响后面所有代码的，是三个状态怎么放：

- **线上版本**：读者此刻看到的快照。
- **工作草稿**：作者正在改的内容。
- **预约版本**：已经准备好、但还没到发布时间的快照。

如果只有一个 `body` 字段，这三个状态迟早会互相覆盖。

## 一个最小的发布事务

发布时，不要直接改文章正文。先生成一个不可变版本，再把文章指针切过去：

```php
DB::transaction(function () use ($article, $draft, $user) {
    $version = ArticleVersion::create([
        'article_id' => $article->id,
        'title' => $draft->title,
        'body_html' => $renderer->render($draft->body_markdown),
    ]);

    $article->update([
        'published_version_id' => $version->id,
        'is_public' => true,
    ]);
});
```

这样，发布之后继续改草稿，线上仍然读旧版本。

> 发布不是保存，发布是一次快照。

## 为什么先做这一条链路

因为它能验证整个设计。首页、分类、RSS 都只是读取层；如果发布链路不稳，后面加再多页面也只是把问题放大。

### 最小验收

1. 发布 A。
2. 匿名窗口读到 A。
3. 后台把草稿改成 C。
4. 匿名窗口仍然读到 A。
5. 作者预览看到 C。

这个场景跑通，博客最重要的设计决定就成立了。

## 下一步

再去做图片、专栏、评论和搜索。顺序不重要，但“线上版本和工作草稿分开”不能后补。
MD,
            ],
            [
                'slug' => 'draft-and-published-version',
                'cover' => '/covers/draft-and-published-version.jpg',
                'title' => '发布之后，为什么还要把草稿和线上版本分开',
                'excerpt' => '作者需要一种确定感：我正在改的东西，不会在保存的瞬间被读者看到。',
                'category' => 'tech',
                'tags' => ['写作', '工作流'],
                'series' => 'build-a-blog',
                'series_position' => 2,
                'days_ago' => 1,
                'body' => <<<'MD'
## 保存不等于发布

大多数写作工具把“保存”和“发布”混在一起。对个人博客来说，这在早期很省事；但只要文章上线，它就会变成一个心理负担。

你会开始担心：

- 我只是改一个错别字，读者会不会看到半句话？
- 我存了一版没写完的草稿，会不会被 RSS 抓走？
- 两个标签页同时编辑，谁覆盖了谁？

## 把确定感做进数据模型

我们的做法很朴素：

| 对象 | 作用 |
|---|---|
| `article_drafts` | 唯一的工作草稿，带 `revision` |
| `article_versions` | 发布/预约时生成的不可变快照 |
| `articles.published_version_id` | 当前线上版本 |

自动保存只更新草稿，浏览器带着 `base_revision` 提交；服务端用条件更新，影响 0 行就返回 409。

```sql
UPDATE article_drafts
SET body_markdown = ?, revision = revision + 1
WHERE article_id = ? AND revision = ?;
```

## 冲突不是错误

两个窗口同时编辑，后保存的人得到 409，不是系统坏了，而是系统在保护内容。

前端要做的不是静默覆盖，而是明确告诉作者：

> 另一个窗口已经更新了这篇草稿。先复制你的内容，再刷新加载最新版本。

这比“保存成功”更让人安心。

## 读者那一侧

读者不需要知道这些。他们只需要打开文章时，看到一个完整、稳定的版本。

这就是为什么公开读取必须只有一个入口：

```php
Article::where('is_public', true)
    ->whereNotNull('published_version_id');
```

所有首页、归档、搜索、RSS 都从这里读。边界一旦收口，后面加功能就不会到处漏。
MD,
            ],
            [
                'slug' => 'editorial-reading-on-mobile',
                'cover' => '/covers/editorial-reading-on-mobile.jpg',
                'title' => '编辑设计：让长文在手机上也能读下去',
                'excerpt' => '移动端阅读不是把桌面版缩小，而是重新决定什么先出现、什么可以晚一点出现。',
                'category' => 'design',
                'tags' => ['设计系统', '阅读'],
                'series' => 'design-notes',
                'series_position' => 1,
                'days_ago' => 3,
                'body' => <<<'MD'
## 先决定阅读顺序

手机上最稀缺的不是像素，是注意力。长文页面应该先回答三个问题：

1. 这是什么？
2. 为什么值得读？
3. 我现在要不要继续？

所以标题、摘要、作者和阅读时间要出现在封面之前或紧邻封面，而不是被一张大图推到首屏之外。

## 排版的三条底线

- 正文不小于 16px，行高在 1.7 左右。
- 每行 35–45 个中文字符，避免左右来回扫。
- 段落之间留出呼吸，不靠首行缩进。

### 标题层级

一级标题只出现一次。二级标题负责分段，三级标题负责细化。不要为了视觉大小跳级。

> 好的排版不是让页面“看起来高级”，而是让读者忘记排版的存在。

## 图片与性能

封面图用 `aspect-ratio` 预留空间，避免加载后页面跳动。非首屏图片加 `loading="lazy"`，并给出 `alt`。

如果图片只是装饰，宁可不用；如果它承担信息，就给它足够的宽度和说明。

## 一个可执行的检查

把文章发到手机上，单手拿设备，从顶部读到评论区。中途不需要放大、不需要横向滑动、不需要找“下一篇”在哪里，这个页面就基本合格了。
MD,
            ],
            [
                'slug' => 'writing-workflow',
                'cover' => '/covers/writing-workflow.jpg',
                'title' => '我的写作工作流：从空白页到发布',
                'excerpt' => '写作不是从“打开编辑器”开始，而是从一个具体问题开始。',
                'category' => 'writing',
                'tags' => ['写作', '工作流'],
                'series' => 'writing-and-tools',
                'series_position' => 1,
                'days_ago' => 6,
                'body' => <<<'MD'
## 先写问题，不写标题

标题很容易变成拖延的借口。我的做法是先写一句具体的问题：

> 为什么发布之后改稿，读者会看到半成品？

这句话会决定文章的重心。标题可以最后再取。

## 三段式草稿

1. **问题**：读者为什么会在意？
2. **过程**：我试了什么，哪里卡住了？
3. **结论**：现在采用的方案，以及它的代价。

不是每篇都要完整，但至少要知道自己在回答什么。

## 工具只做三件事

- 自动保存，别让我丢内容。
- 预览，别让我猜最终效果。
- 发布，别让我手动复制到另一个系统。

工具越多，写作越容易变成配置工作。

## 发布前读一遍

不是检查错别字，而是检查：

- 第一段有没有把问题说清楚？
- 每个小标题是不是在推进？
- 结尾有没有给出可执行的下一步？

如果都没有，就先别发。草稿可以等。
MD,
            ],
            [
                'slug' => 'information-architecture-of-a-small-blog',
                'cover' => '/covers/information-architecture.jpg',
                'title' => '一个小 blog 的信息架构',
                'excerpt' => '分类、标签、专栏不是三个同义词。它们回答的是不同的问题。',
                'category' => 'design',
                'tags' => ['设计系统', '独立博客'],
                'series' => 'design-notes',
                'series_position' => 2,
                'days_ago' => 9,
                'body' => <<<'MD'
## 三个入口，三种问题

读者找内容时，通常带着三种不同的意图：

- **分类**：我想看这个站点有哪些稳定栏目。
- **标签**：我想找某个具体主题的关联文章。
- **专栏**：我想按顺序读完一套内容。

如果三者都做成“文章列表”，它们就失去了存在的理由。

## 分类要少

分类是导航，不是收纳盒。三到五个主分类足够。每篇文章只设一个主分类，其他分类只作为补充。

## 标签要具体

标签可以多，但不要制造同义词。`Laravel` 和 `laravel` 是两个标签，只会让归档变乱。

## 专栏要有顺序

专栏的核心不是“一组文章”，而是“下一篇文章在哪里”。目录、上下篇、当前位置，三者缺一不可。

> 读者不需要记住顺序，页面要替他记住。

## 链接不要跟着变

分类和专栏的排序变化，不应该改变文章 URL。文章的身份是 slug，不是它此刻所在的分类。
MD,
            ],
            [
                'slug' => 'why-i-still-blog',
                'cover' => '/covers/why-i-still-blog.jpg',
                'title' => '为什么我还在写博客',
                'excerpt' => '在一个所有内容都被算法分发的时代，拥有一个自己的小站点仍然有意义。',
                'category' => 'writing',
                'tags' => ['独立博客', '写作'],
                'series' => null,
                'series_position' => null,
                'days_ago' => 14,
                'body' => <<<'MD'
## 因为需要一个不被催促的地方

社交平台奖励的是即时反应：更快、更短、更刺激。博客允许你慢一点。

你可以用一周写一篇，也可以三个月不写。没有推荐流在背后催你。

## 因为可以保留上下文

一条动态很快会被下一条覆盖。文章可以展开一个问题的来龙去脉，把“我为什么这么想”留在那里。

几年后回看，它仍然是一个完整的想法，而不是一句被截断的话。

## 因为拥有自己的地址

域名、RSS、归档页，这些东西不大，但它们意味着：读者可以不经过平台找到你。

> 写作的自由，很大程度上来自发布的自由。

## 所以继续写

不必日更，不必追热点，不必把每篇都写成教程。

写你正在解决的问题，写你刚刚想明白的事。然后把它发布出去，等它慢慢被读到。
MD,
            ],
        ];

        $publisher = app(ArticlePublisher::class);

        foreach ($posts as $data) {
            if (Article::withTrashed()->where('slug', $data['slug'])->exists()) {
                continue;
            }

            $article = Article::create([
                'author_id' => $admin->id,
                'slug' => $data['slug'],
                'version_counter' => 0,
            ]);

            $article->draft()->create([
                'title' => $data['title'],
                'excerpt' => $data['excerpt'],
                'cover_image' => $data['cover'] ?? null,
                'body_markdown' => $data['body'],
                'revision' => 1,
                'updated_by' => $admin->id,
            ]);

            $category = $categories[$data['category']];
            $article->categories()->attach($category->id, ['is_primary' => true]);

            $article->tags()->attach(
                collect($data['tags'])->map(fn (string $name) => $tags[$name]->id)->all()
            );

            if ($data['series']) {
                $article->forceFill([
                    'series_id' => $series[$data['series']]->id,
                    'series_position' => $data['series_position'],
                ])->save();
            }

            $version = $publisher->publish($article, 1, $admin);

            $publishedAt = now()->subDays($data['days_ago'])->setTime(9, 30);

            $article->forceFill([
                'published_at' => $publishedAt,
                'first_published_at' => $publishedAt,
            ])->save();

            $version->forceFill(['created_at' => $publishedAt])->save();
        }

        $this->seedComments();
    }

    private function seedComments(): void
    {
        $article = Article::query()->where('slug', 'build-a-blog-with-laravel')->first();

        if (! $article) {
            return;
        }

        $comments = [
            ['name' => '林一', 'email' => 'lin@example.com', 'body' => '“发布不是保存，发布是一次快照”这句总结得很准确。之前一直没想清楚为什么改稿会心虚。', 'status' => 'approved', 'days' => 1],
            ['name' => '小周', 'email' => 'zhou@example.com', 'body' => '想看看预约发布和撤下是怎么处理的，期待后续。', 'status' => 'approved', 'days' => 2],
            ['name' => 'Aster', 'email' => 'aster@example.com', 'body' => '这个博客的排版很舒服，手机上读长文也不累。', 'status' => 'pending', 'days' => 0],
        ];

        foreach ($comments as $comment) {
            Comment::firstOrCreate(
                [
                    'article_id' => $article->id,
                    'author_email' => $comment['email'],
                    'body' => $comment['body'],
                ],
                [
                    'author_name' => $comment['name'],
                    'status' => $comment['status'],
                    'ip_hash' => hash('sha256', $comment['email'].config('app.key')),
                    'created_at' => now()->subDays($comment['days']),
                    'updated_at' => now()->subDays($comment['days']),
                ],
            );
        }
    }
}
