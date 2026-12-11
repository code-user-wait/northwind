@extends('layouts.admin')

@section('title', '查看改动 · '.config('app.name'))

@section('admin-content')
    <div class="admin-topbar">
        <div>
            <h1>查看改动</h1>
            <p>{{ $article->draft?->title ?: '（无标题）' }} · 逐行对比两份快照，不会修改任何内容。</p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.articles.edit', $article) }}">返回编辑</a>
    </div>

    <div class="panel">
        <form method="GET" action="{{ route('admin.articles.compare', $article) }}" class="form-row" style="grid-template-columns: 1fr 1fr auto; align-items: end; gap: 10px;">
            <div class="form-field" style="margin: 0;">
                <label for="from">左侧</label>
                <select id="from" name="from">
                    <option value="none" @selected($from['key'] === 'none')>空白</option>
                    <option value="draft" @selected($from['key'] === 'draft')>工作草稿</option>
                    <option value="published" @selected($from['key'] === 'published')>线上版本</option>
                    @foreach ($versions as $version)
                        <option value="{{ $version->id }}" @selected($from['key'] === (string) $version->id)>历史版本 v{{ $version->version_no }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field" style="margin: 0;">
                <label for="to">右侧</label>
                <select id="to" name="to">
                    <option value="none" @selected($to['key'] === 'none')>空白</option>
                    <option value="draft" @selected($to['key'] === 'draft')>工作草稿</option>
                    <option value="published" @selected($to['key'] === 'published')>线上版本</option>
                    @foreach ($versions as $version)
                        <option value="{{ $version->id }}" @selected($to['key'] === (string) $version->id)>历史版本 v{{ $version->version_no }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-sm" type="submit">对比</button>
        </form>

        <div class="diff-head">
            <span class="diff-side">{{ $from['label'] }}</span>
            <span class="diff-arrow" aria-hidden="true">→</span>
            <span class="diff-side">{{ $to['label'] }}</span>

            @if ($body['changed'])
                <span class="diff-stat diff-stat--add">+{{ $body['added'] }} 行</span>
                <span class="diff-stat diff-stat--del">−{{ $body['removed'] }} 行</span>
            @endif
        </div>
    </div>

    @if ($metaChanges !== [])
        <div class="panel">
            <div class="panel-head">
                <h2>标题与摘要</h2>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 80px;">字段</th>
                        <th>左侧</th>
                        <th>右侧</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($metaChanges as $change)
                        <tr>
                            <td class="muted">{{ $change['label'] }}</td>
                            <td><del>{{ $change['from'] !== '' ? $change['from'] : '（空）' }}</del></td>
                            <td><ins>{{ $change['to'] !== '' ? $change['to'] : '（空）' }}</ins></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="panel">
        <div class="panel-head">
            <h2>正文</h2>
            <span class="muted small">按 Markdown 源码逐行对比</span>
        </div>

        @if (! $body['changed'])
            <div class="empty-state" style="padding: 32px 20px;">
                <h2>两侧正文一致</h2>
                <p>没有需要显示的差异。</p>
            </div>
        @else
            <table class="diff">
                <tbody>
                    @foreach ($body['rows'] as $row)
                        <tr class="diff-row diff-row--{{ $row['type'] }}">
                            <td class="diff-sign" aria-hidden="true">
                                @if ($row['type'] === 'add') +
                                @elseif ($row['type'] === 'del') −
                                @elseif ($row['type'] === 'change') ±
                                @endif
                            </td>
                            <td class="diff-text">
                                @foreach ($row['segments'] as $segment)
                                    @if ($segment['type'] === 'add')
                                        <ins>{{ $segment['text'] }}</ins>
                                    @elseif ($segment['type'] === 'del')
                                        <del>{{ $segment['text'] }}</del>
                                    @else
                                        {{ $segment['text'] }}
                                    @endif
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
