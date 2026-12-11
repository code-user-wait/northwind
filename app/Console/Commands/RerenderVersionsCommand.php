<?php

namespace App\Console\Commands;

use App\Models\ArticleVersion;
use App\Services\MarkdownRenderer;
use Illuminate\Console\Command;

/**
 * Rebuild the derived `body_html` of every immutable version with the current
 * renderer. Content fields (title, excerpt, note, body_markdown) are never
 * touched: only the cache and the renderer stamp change.
 */
class RerenderVersionsCommand extends Command
{
    protected $signature = 'blog:rerender-versions {--dry-run : 只统计会变化的版本，不写库}';

    protected $description = 'Re-render stored article HTML with the current renderer.';

    public function handle(MarkdownRenderer $renderer): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $total = 0;
        $changed = 0;

        ArticleVersion::query()->orderBy('id')->chunkById(100, function ($versions) use ($renderer, $dryRun, &$total, &$changed): void {
            foreach ($versions as $version) {
                $total++;

                $html = $renderer->render((string) $version->body_markdown);

                if ($html === $version->body_html && $version->renderer_version === $renderer->version()) {
                    continue;
                }

                $changed++;

                if ($dryRun) {
                    continue;
                }

                $version->forceFill([
                    'body_html' => $html,
                    'renderer_version' => $renderer->version(),
                ])->save();
            }
        });

        $this->line(sprintf(
            '%s：共 %d 个版本，%d 个%s。当前渲染器 %s。',
            $dryRun ? '预演' : '完成',
            $total,
            $changed,
            $dryRun ? '会发生变化' : '已重渲染',
            $renderer->version(),
        ));

        return self::SUCCESS;
    }
}
