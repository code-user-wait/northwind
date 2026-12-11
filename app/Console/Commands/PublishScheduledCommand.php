<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Services\ArticlePublisher;
use Illuminate\Console\Command;
use Throwable;

class PublishScheduledCommand extends Command
{
    protected $signature = 'blog:publish-scheduled';

    protected $description = 'Publish articles whose scheduled time has arrived.';

    public function handle(ArticlePublisher $publisher): int
    {
        $due = Article::query()
            ->whereNotNull('scheduled_version_id')
            ->whereNotNull('scheduled_publish_at')
            ->where('scheduled_publish_at', '<=', now())
            ->orderBy('scheduled_publish_at')
            ->get();

        if ($due->isEmpty()) {
            $this->line('没有到期的预约。');

            return self::SUCCESS;
        }

        foreach ($due as $article) {
            try {
                $version = $publisher->publishScheduled($article);
            } catch (Throwable $exception) {
                $this->error("文章 #{$article->id} 发布失败：{$exception->getMessage()}");

                continue;
            }

            if ($version) {
                $this->line("已发布文章 #{$article->id} 的 v{$version->version_no}。");
            }
        }

        return self::SUCCESS;
    }
}