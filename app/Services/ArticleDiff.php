<?php

namespace App\Services;

use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\UnifiedDiffOutputBuilder;

/**
 * Line-level diff with inline (character/word) highlighting for paired lines.
 *
 * Chinese prose has one paragraph per markdown line, so a pure line diff would
 * mark a whole paragraph as removed and re-added after a one-character edit.
 * Changed lines are therefore paired and diffed again at token level, where a
 * token is a CJK character, a latin word, a run of whitespace, or a single
 * punctuation mark.
 *
 * The result is plain data: the view escapes every segment itself, so nothing
 * here can inject markup.
 */
class ArticleDiff
{
    /**
     * Above this many tokens per line the inline pass is skipped and the whole
     * line is shown as removed + added. Keeps pathological paragraphs cheap.
     */
    private const MAX_INLINE_TOKENS = 2000;

    private Differ $differ;

    public function __construct()
    {
        $this->differ = new Differ(new UnifiedDiffOutputBuilder(''));
    }

    /**
     * @return array{
     *     rows: list<array{type: string, segments: list<array{type: string, text: string}>}>,
     *     added: int,
     *     removed: int,
     *     changed: bool
     * }
     */
    public function body(?string $from, ?string $to): array
    {
        $rows = $this->group($this->differ->diffToArray($this->split($from), $this->split($to)));

        $added = 0;
        $removed = 0;
        $changed = false;

        foreach ($rows as $row) {
            if ($row['type'] === 'add') {
                $added++;
                $changed = true;
            } elseif ($row['type'] === 'del') {
                $removed++;
                $changed = true;
            } elseif ($row['type'] === 'change') {
                $added++;
                $removed++;
                $changed = true;
            }
        }

        return ['rows' => $rows, 'added' => $added, 'removed' => $removed, 'changed' => $changed];
    }

    /**
     * Fields that live outside the body. Returned only when they differ.
     *
     * @param  array<string, mixed>  $from
     * @param  array<string, mixed>  $to
     * @return list<array{label: string, from: string, to: string}>
     */
    public function meta(array $from, array $to): array
    {
        $fields = [
            ['label' => '标题', 'key' => 'title'],
            ['label' => '摘要', 'key' => 'excerpt'],
            ['label' => '封面', 'key' => 'cover_image'],
        ];

        $changes = [];

        foreach ($fields as $field) {
            $before = trim((string) ($from[$field['key']] ?? ''));
            $after = trim((string) ($to[$field['key']] ?? ''));

            if ($before === $after) {
                continue;
            }

            $changes[] = ['label' => $field['label'], 'from' => $before, 'to' => $after];
        }

        return $changes;
    }

    /**
     * @return list<string>
     */
    private function split(?string $text): array
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);

        if ($text === '') {
            return [];
        }

        $lines = explode("\n", $text);

        if (end($lines) === '') {
            array_pop($lines);
        }

        return $lines;
    }

    /**
     * Turn raw diff operations into display rows, pairing removed and added
     * lines so inline highlighting can show what actually changed.
     *
     * @param  list<array{0: string, 1: int}>  $ops
     * @return list<array{type: string, segments: list<array{type: string, text: string}>}>
     */
    private function group(array $ops): array
    {
        $rows = [];
        $count = count($ops);
        $index = 0;

        while ($index < $count) {
            [$line, $type] = $ops[$index];

            if ($type === Differ::OLD) {
                $rows[] = ['type' => 'same', 'segments' => [['type' => 'same', 'text' => $line]]];
                $index++;

                continue;
            }

            $removed = [];
            $added = [];

            while ($index < $count && $ops[$index][1] !== Differ::OLD) {
                if ($ops[$index][1] === Differ::REMOVED) {
                    $removed[] = $ops[$index][0];
                } else {
                    $added[] = $ops[$index][0];
                }

                $index++;
            }

            $pairs = min(count($removed), count($added));

            for ($i = 0; $i < $pairs; $i++) {
                $rows[] = ['type' => 'change', 'segments' => $this->inline($removed[$i], $added[$i])];
            }

            for ($i = $pairs; $i < count($removed); $i++) {
                $rows[] = ['type' => 'del', 'segments' => [['type' => 'del', 'text' => $removed[$i]]]];
            }

            for ($i = $pairs; $i < count($added); $i++) {
                $rows[] = ['type' => 'add', 'segments' => [['type' => 'add', 'text' => $added[$i]]]];
            }
        }

        return $rows;
    }

    /**
     * @return list<array{type: string, text: string}>
     */
    private function inline(string $before, string $after): array
    {
        $beforeTokens = $this->tokenize($before);
        $afterTokens = $this->tokenize($after);

        if (count($beforeTokens) > self::MAX_INLINE_TOKENS || count($afterTokens) > self::MAX_INLINE_TOKENS) {
            return [
                ['type' => 'del', 'text' => $before],
                ['type' => 'add', 'text' => $after],
            ];
        }

        $segments = [];

        foreach ($this->differ->diffToArray($beforeTokens, $afterTokens) as [$text, $type]) {
            $kind = match ($type) {
                Differ::ADDED => 'add',
                Differ::REMOVED => 'del',
                default => 'same',
            };

            $last = count($segments) - 1;

            if ($last >= 0 && $segments[$last]['type'] === $kind) {
                $segments[$last]['text'] .= $text;

                continue;
            }

            $segments[] = ['type' => $kind, 'text' => $text];
        }

        return $segments;
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $line): array
    {
        if ($line === '') {
            return [];
        }

        $pattern = '/[\x{4e00}-\x{9fff}]|\s+|[A-Za-z0-9]+|[^\s\x{4e00}-\x{9fff}A-Za-z0-9]/u';

        if (preg_match_all($pattern, $line, $matches) === false || $matches[0] === []) {
            return [$line];
        }

        return $matches[0];
    }
}
