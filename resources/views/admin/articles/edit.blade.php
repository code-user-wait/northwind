@extends('layouts.admin')

@section('title', ($isNew ? '新建文章' : '编辑文章').' · '.config('app.name'))

@section('admin-content')
    <div class="editor-head">
        <div>
            <h1>{{ $isNew ? '新建文章' : '编辑文章' }}</h1>
            <p>
                @if ($isNew)
                    先保存草稿，再预览和发布。
                @else
                    草稿改动不会影响线上版本，直到你点击“立即发布”。
                @endif
            </p>
        </div>
        <a class="btn btn-ghost" href="{{ route('admin.articles.index') }}">返回列表</a>
    </div>

    <form
        id="article-form"
        method="POST"
        action="{{ $isNew ? route('admin.articles.store') : route('admin.articles.draft', $article) }}"
        data-draft-url="{{ $isNew ? '' : route('admin.articles.draft', $article) }}"
    >
        @csrf
        @if (! $isNew)
            @method('PATCH')
        @endif

        <input type="hidden" name="base_revision" value="{{ old('base_revision', $draft->revision ?? 1) }}" id="base-revision">

        <div id="conflict" class="conflict" hidden>
            <strong>草稿已在另一个窗口更新。</strong>
            为避免覆盖，请先复制当前内容，再刷新页面加载最新版本。
            <a href="{{ url()->current() }}">刷新页面</a>
        </div>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="editor-grid">
            <div class="editor-main">
                <input
                    class="title-input"
                    type="text"
                    name="title"
                    value="{{ old('title', $draft->title ?? '') }}"
                    placeholder="文章标题"
                    maxlength="255"
                    aria-label="文章标题"
                >

                <div class="form-row">
                    <div class="form-field">
                        <label for="slug">固定链接</label>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span class="muted small">/posts/</span>
                            <input
                                id="slug"
                                type="text"
                                name="slug"
                                value="{{ old('slug', $article->slug ?? '') }}"
                                maxlength="191"
                                placeholder="留空自动生成"
                                @if ($article->isPublished()) readonly @endif
                            >
                        </div>
                        <div class="hint">
                            @if ($article->isPublished())
                                已发布文章的固定链接不可修改。
                            @else
                                发布后不可修改；留空则按标题自动生成。
                            @endif
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="excerpt">摘要</label>
                        <input id="excerpt" type="text" name="excerpt" value="{{ old('excerpt', $draft->excerpt ?? '') }}" maxlength="500" placeholder="留空自动截取正文">
                    </div>
                </div>

                <div class="form-field">
                    <label for="cover_image">封面图 <span class="muted" style="font-weight: 400;">（可选）</span></label>
                    <input type="hidden" name="featured_media_id" id="featured-media-id" value="{{ old('featured_media_id', $draft->featured_media_id ?? '') }}">
                    <div style="display: flex; gap: 8px;">
                        <input id="cover_image" type="text" inputmode="url" name="cover_image" value="{{ old('cover_image', $draft->cover_image ?? '') }}" maxlength="2048" placeholder="https://example.com/cover.jpg">
                        <button class="btn btn-sm" type="button" id="open-media-library">媒体库</button>
                    </div>
                    <div class="hint">填图片 URL、站内路径，或从媒体库选择；留空则使用自动生成的渐变封面。</div>
                    @php($coverPreviewUrl = $draft->featuredMedia?->url ?: $draft->cover_image)
                    <div class="cover-preview" id="cover-preview" style="margin-top: 10px; {{ $coverPreviewUrl ? '' : 'display: none;' }}">
                        <img id="cover-preview-image" src="{{ $coverPreviewUrl }}" alt="封面预览">
                    </div>
                </div>

                <div>
                    <div class="toolbar" aria-label="Markdown 工具栏">
                        <button type="button" data-md="bold">粗体</button>
                        <button type="button" data-md="h2">标题</button>
                        <button type="button" data-md="quote">引用</button>
                        <button type="button" data-md="link">链接</button>
                        <button type="button" data-md="code">代码</button>
                    </div>
                    <label for="body-input" class="sr-only">正文 · Markdown</label>
                    <textarea id="body-input" class="body-input" name="body_markdown" placeholder="## 从一个小标题开始…">{{ old('body_markdown', $draft->body_markdown ?? '') }}</textarea>
                </div>
            </div>

            <aside class="editor-side">
                <div class="panel">
                    <div class="panel-head">
                        <h2>发布</h2>
                    </div>
                    <p style="margin: 0 0 10px;">
                        <span class="badge {{ $article->isPublished() ? 'badge--published' : 'badge--draft' }}">{{ $article->statusLabel() }}</span>
                    </p>
                    <div id="save-status" class="save-status" style="margin-bottom: 12px;">
                        @if ($isNew) 尚未保存 @else 自动保存已开启 @endif
                    </div>

                    <div class="stack" style="gap: 8px;">
                        <button class="btn btn-block" type="submit">保存草稿</button>

                        @if (! $isNew)
                            <button
                                class="btn btn-primary btn-block"
                                type="submit"
                                formaction="{{ route('admin.articles.publish', $article) }}"
                                formmethod="post"
                            >立即发布</button>

                            <div class="form-row" style="grid-template-columns: 1fr 1fr; gap: 8px;">
                                <a class="btn btn-sm" href="{{ route('admin.articles.preview', $article) }}" target="_blank" rel="noopener">预览</a>
                                @if ($article->isPublished())
                                    <a class="btn btn-sm" href="{{ $article->publicUrl() }}" target="_blank" rel="noopener">查看线上</a>
                                @endif
                            </div>

                            <a class="btn btn-sm btn-block" href="{{ route('admin.articles.compare', $article) }}">查看改动（线上 vs 草稿）</a>

                            <a class="btn btn-sm btn-block" href="#share-preview">分享预览链接</a>
                        @endif
                    </div>

                    @if (! $isNew)
                        <div class="form-field" style="margin: 12px 0 0;">
                            <label for="publish_note">本次更新说明 <span class="muted" style="font-weight: 400;">（可选）</span></label>
                            <input id="publish_note" type="text" name="note" maxlength="200" value="{{ old('note') }}" placeholder="例如：补了第三节的代码示例">
                            <div class="hint">发布后显示在文章页的更新记录里；留空则不显示。</div>
                        </div>

                        <div style="margin-top: 14px; padding-top: 14px; border-top: 1px solid rgba(0,0,0,.08);">
                            <p class="publish-note" style="margin: 0 0 8px; font-weight: 600;">预约发布</p>

                            @if ($article->scheduled_version_id)
                                <p class="publish-note" style="margin: 0 0 8px;">
                                    已预约 v{{ $article->scheduledVersion?->version_no }}
                                    · {{ $article->scheduled_publish_at?->timezone(config('blog.timezone'))->format('Y-m-d H:i') }}
                                </p>
                                <button
                                    class="btn btn-sm"
                                    type="submit"
                                    formaction="{{ route('admin.articles.schedule.cancel', $article) }}"
                                    formmethod="post"
                                    formnovalidate
                                >取消预约</button>
                            @else
                                <div class="form-field" style="margin: 0 0 8px;">
                                    <label for="publish_at">发布时间</label>
                                    <input id="publish_at" type="datetime-local" name="publish_at">
                                </div>
                                <button
                                    class="btn btn-sm"
                                    type="submit"
                                    formaction="{{ route('admin.articles.schedule', $article) }}"
                                    formmethod="post"
                                >预约发布</button>
                                <p class="publish-note" style="margin: 8px 0 0;">
                                    到点后由 <code>blog:publish-scheduled</code> 自动发布，线上版本在此之前不变。
                                </p>
                            @endif
                        </div>
                    @endif

                    @if (! $isNew)
                        <p class="publish-note">
                            修订 {{ $draft->revision }} · 线上版本 v{{ $article->publishedVersion?->version_no ?? '—' }}
                            · <a href="{{ route('admin.articles.versions', $article) }}">历史版本</a>
                        </p>
                    @else
                        <p class="publish-note">保存后会生成固定链接。</p>
                    @endif
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <h2>分类</h2>
                    </div>
                    <div class="check-list">
                        @foreach ($categories as $category)
                            <label>
                                <input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked($selectedCategories->contains($category->id))>
                                {{ $category->name }}
                            </label>
                        @endforeach
                    </div>
                    <div class="form-field" style="margin: 12px 0 0;">
                        <label for="primary_category">主分类</label>
                        <select id="primary_category" name="primary_category">
                            <option value="">自动选择</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('primary_category', $primaryCategoryId) === $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <h2>标签</h2>
                    </div>
                    <div class="check-list">
                        @foreach ($tags as $tag)
                            <label>
                                <input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked($selectedTags->contains($tag->id))>
                                {{ $tag->name }}
                            </label>
                        @endforeach
                    </div>
                    <p class="hint" style="margin-top: 10px;">在「标签」页新增标签后，这里会出现。</p>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <h2>可见性</h2>
                    </div>
                    <div class="form-field">
                        <label for="visibility">谁可以看</label>
                        <select id="visibility" name="visibility">
                            @foreach (['public' => '公开', 'unlisted' => '不列出（有链接可看）', 'password' => '密码保护', 'private' => '私有（仅作者/管理员）'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('visibility', $article->visibility ?? 'public') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="password-fields" style="display: none;">
                        <div class="form-field">
                            <label for="access_password">访问密码</label>
                            <input id="access_password" type="password" name="access_password" minlength="6" maxlength="72" autocomplete="new-password" placeholder="{{ $article->access_password_hash ? '留空保持现有密码' : '至少 6 位' }}">
                        </div>
                        @if ($article->access_password_hash)
                            <label class="checkbox-row">
                                <input type="checkbox" name="clear_password" value="1">
                                清除现有密码
                            </label>
                        @endif
                        <p class="hint">密码保护不是内容加密；站点管理员仍可访问数据库内容。</p>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <h2>评论</h2>
                    </div>
                    <input type="hidden" name="comments_enabled" value="0">
                    <label class="checkbox-row" style="margin-bottom: 0;">
                        <input type="checkbox" name="comments_enabled" value="1" @checked($article->comments_enabled ?? true)>
                        允许读者评论
                    </label>
                    <p class="hint" style="margin-top: 8px;">关闭后，已有评论也会隐藏。</p>
                </div>

                <div class="panel">
                    <div class="panel-head">
                        <h2>专栏</h2>
                    </div>
                    <div class="form-field">
                        <label for="series_id">所属专栏</label>
                        <select id="series_id" name="series_id">
                            <option value="">不属于专栏</option>
                            @foreach ($seriesList as $series)
                                <option value="{{ $series->id }}" @selected((int) old('series_id', $article->series_id) === $series->id)>
                                    {{ $series->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-field" style="margin-bottom: 0;">
                        <label for="series_position">专栏内顺序</label>
                        <input id="series_position" type="number" name="series_position" min="0" max="9999" value="{{ old('series_position', $article->series_position) }}" placeholder="留空排在最后">
                    </div>
                </div>
            </aside>
        </div>
    </form>

    @if (! $isNew)
        <section class="panel" id="share-preview" style="margin-top: 24px;">
            <div class="panel-head">
                <h2>分享预览</h2>
                <span class="muted small">免登录 · 只读 · 可撤销</span>
            </div>

            <p class="hint" style="margin: 0 0 14px;">
                生成一个链接，请别人看还没发布的内容。链接 {{ config('blog.preview_days') }} 天后自动失效，
                可以随时撤销；预览页不会被搜索引擎收录，也不会暴露后台入口。
            </p>

            @if (session('preview_link'))
                <div class="alert alert-success" style="margin-bottom: 14px;">
                    <strong>链接只显示这一次，请现在复制。</strong>
                    <div style="display: flex; gap: 8px; margin-top: 8px;">
                        <input
                            type="text"
                            readonly
                            value="{{ session('preview_link') }}"
                            onclick="this.select()"
                            aria-label="预览链接"
                            style="flex: 1;"
                        >
                        <a class="btn btn-sm" href="{{ session('preview_link') }}" target="_blank" rel="noopener noreferrer">打开</a>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.articles.preview-tokens.store', $article) }}" class="form-row" style="grid-template-columns: minmax(0, 240px) auto; align-items: end; gap: 10px;">
                @csrf
                <div class="form-field" style="margin: 0;">
                    <label for="preview_version">预览哪一份内容</label>
                    <select id="preview_version" name="version_id">
                        <option value="">最新草稿</option>
                        @foreach ($previewVersions as $previewVersion)
                            <option value="{{ $previewVersion->id }}">历史版本 v{{ $previewVersion->version_no }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-sm" type="submit">生成链接</button>
            </form>

            @if ($previewTokens->isNotEmpty())
                <table class="table" style="margin-top: 18px;">
                    <thead>
                        <tr>
                            <th>内容</th>
                            <th>生成时间</th>
                            <th>有效期至</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($previewTokens as $previewToken)
                            <tr>
                                <td>{{ $previewToken->version ? '历史版本 v'.$previewToken->version->version_no : '最新草稿' }}</td>
                                <td>{{ $previewToken->created_at?->timezone(config('blog.timezone'))->format('Y-m-d H:i') }}</td>
                                <td>{{ $previewToken->expires_at?->timezone(config('blog.timezone'))->format('Y-m-d H:i') }}</td>
                                <td style="text-align: right;">
                                    <form method="POST" action="{{ route('admin.articles.preview-tokens.destroy', [$article, $previewToken]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm" type="submit">撤销</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="hint" style="margin-top: 14px;">还没有生效的预览链接。</p>
            @endif
        </section>
    @endif

    <dialog id="media-dialog" class="media-dialog" data-index-url="{{ route('admin.media.index') }}" data-upload-url="{{ route('admin.media.store') }}">
        <div class="media-dialog__head">
            <div>
                <h2>媒体库</h2>
                <p>上传后会压缩为 WebP；正文插入使用稳定媒体引用。</p>
            </div>
            <button class="icon-button" type="button" id="close-media-library" aria-label="关闭媒体库">
                <x-icon name="close" :size="17" />
            </button>
        </div>

        <form id="media-upload-form" class="media-upload" enctype="multipart/form-data">
            @csrf
            <label class="sr-only" for="media-file">选择图片</label>
            <input id="media-file" type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
            <input type="text" name="alt" placeholder="alt 文本（可选）" maxlength="255">
            <button class="btn btn-sm btn-primary" type="submit">上传</button>
            <span id="media-upload-status" class="small muted" role="status"></span>
        </form>

        <div id="media-grid" class="media-grid" aria-live="polite"></div>
    </dialog>

    @push('scripts')
        <script>
            (() => {
                const form = document.getElementById('article-form');
                if (!form) return;

                const body = document.getElementById('body-input');
                const revisionInput = document.getElementById('base-revision');
                const revisionLabel = document.getElementById('revision-label');
                const status = document.getElementById('save-status');
                const conflict = document.getElementById('conflict');
                const draftUrl = form.dataset.draftUrl;
                const token = form.querySelector('input[name="_token"]')?.value;
                const coverInput = document.getElementById('cover_image');
                const coverPreview = document.getElementById('cover-preview');
                const coverImage = document.getElementById('cover-preview-image');
                const visibility = document.getElementById('visibility');
                const passwordFields = document.getElementById('password-fields');
                const accessPassword = document.getElementById('access_password');
                const clearPassword = form.querySelector('input[name="clear_password"]');

                const syncPasswordFields = () => {
                    if (passwordFields) {
                        passwordFields.style.display = visibility?.value === 'password' ? 'block' : 'none';
                    }
                };

                visibility?.addEventListener('change', syncPasswordFields);
                syncPasswordFields();

                let timer = null;
                let dirty = false;
                let saving = false;

                const setStatus = (text, cls = '') => {
                    status.textContent = text;
                    status.className = 'save-status ' + cls;
                };

                const selected = (name) => [...form.querySelectorAll(`input[name="${name}"]:checked`)]
                    .map((input) => Number(input.value));

                const payload = () => ({
                    title: form.querySelector('input[name="title"]')?.value ?? '',
                    slug: form.querySelector('input[name="slug"]')?.value ?? '',
                    excerpt: form.querySelector('input[name="excerpt"]')?.value ?? '',
                    cover_image: coverInput?.value ?? '',
                    featured_media_id: document.getElementById('featured-media-id')?.value || null,
                    body_markdown: body?.value ?? '',
                    categories: selected('categories[]'),
                    primary_category: Number(form.querySelector('select[name="primary_category"]')?.value || 0),
                    tags: selected('tags[]'),
                    series_id: form.querySelector('select[name="series_id"]')?.value || '',
                    series_position: form.querySelector('input[name="series_position"]')?.value || '',
                    comments_enabled: form.querySelector('input[name="comments_enabled"][type="checkbox"]')?.checked ?? true,
                    visibility: form.querySelector('select[name="visibility"]')?.value || 'public',
                    access_password: form.querySelector('input[name="access_password"]')?.value || '',
                    clear_password: form.querySelector('input[name="clear_password"]')?.checked || false,
                    base_revision: Number(revisionInput?.value ?? 1),
                });

                const updateCoverPreview = () => {
                    const url = coverInput?.value.trim();
                    if (!url) {
                        coverPreview.style.display = 'none';
                        coverImage.removeAttribute('src');
                        return;
                    }
                    coverImage.src = url;
                    coverPreview.style.display = 'block';
                };

                coverInput?.addEventListener('input', updateCoverPreview);
                updateCoverPreview();

                const save = async () => {
                    if (!draftUrl || !dirty || saving) return;
                    saving = true;
                    setStatus('保存中…');

                    try {
                        const response = await fetch(draftUrl, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token ?? '',
                            },
                            body: JSON.stringify(payload()),
                        });

                        if (response.status === 409) {
                            conflict.hidden = false;
                            setStatus('另一窗口已更新，请刷新。', 'is-error');
                            return;
                        }

                        if (response.status === 419) {
                            setStatus('页面已过期，请刷新后重试。', 'is-error');
                            return;
                        }

                        if (!response.ok) {
                            setStatus('保存失败，请检查表单。', 'is-error');
                            return;
                        }

                        const data = await response.json();
                        revisionInput.value = data.revision;
                        if (revisionLabel) revisionLabel.textContent = data.revision;
                        const slugInput = form.querySelector('input[name="slug"]');
                        if (slugInput && !slugInput.readOnly && data.slug) slugInput.value = data.slug;
                        dirty = false;
                        if (accessPassword && accessPassword.value !== '') {
                            accessPassword.value = '';
                        }
                        if (clearPassword) {
                            clearPassword.checked = false;
                        }
                        setStatus('已保存 ' + new Date(data.saved_at).toLocaleTimeString(), '');
                    } catch (error) {
                        setStatus('网络异常，草稿未保存。', 'is-error');
                    } finally {
                        saving = false;
                    }
                };

                form.addEventListener('input', (event) => {
                    if (!event.target.matches('input, textarea, select')) return;
                    if (!draftUrl) return;
                    dirty = true;
                    setStatus('未保存', 'is-dirty');
                    clearTimeout(timer);
                    timer = setTimeout(save, 1800);
                });

                form.addEventListener('submit', () => {
                    dirty = false;
                });

                window.addEventListener('beforeunload', (event) => {
                    if (!dirty) return;
                    event.preventDefault();
                    event.returnValue = '';
                });

                const insert = (before, after = '') => {
                    const start = body.selectionStart;
                    const end = body.selectionEnd;
                    const selectedText = body.value.slice(start, end) || '文本';
                    body.value = body.value.slice(0, start) + before + selectedText + after + body.value.slice(end);
                    body.focus();
                    body.selectionStart = start + before.length;
                    body.selectionEnd = start + before.length + selectedText.length;
                    body.dispatchEvent(new Event('input', { bubbles: true }));
                };

                document.querySelectorAll('[data-md]').forEach((button) => {
                    button.addEventListener('click', () => {
                        switch (button.dataset.md) {
                            case 'bold': insert('**', '**'); break;
                            case 'h2': insert('## '); break;
                            case 'quote': insert('> '); break;
                            case 'link': insert('[', '](https://)'); break;
                            case 'code': insert('\n```\n', '\n```\n'); break;
                        }
                    });
                });
            })();
        </script>
        <script>
            (() => {
                const dialog = document.getElementById('media-dialog');
                if (!dialog) return;

                const openButton = document.getElementById('open-media-library');
                const closeButton = document.getElementById('close-media-library');
                const grid = document.getElementById('media-grid');
                const form = document.getElementById('article-form');
                const uploadForm = document.getElementById('media-upload-form');
                const uploadStatus = document.getElementById('media-upload-status');
                const body = document.getElementById('body-input');
                const featuredInput = document.getElementById('featured-media-id');
                const coverInput = document.getElementById('cover_image');
                const coverPreview = document.getElementById('cover-preview');
                const coverImage = document.getElementById('cover-preview-image');
                const token = form?.querySelector('input[name="_token"]')?.value ?? '';

                const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
                }[char]));

                const markDirty = () => body.dispatchEvent(new Event('input', { bubbles: true }));

                const load = async () => {
                    grid.innerHTML = '<p class="small muted">加载中…</p>';
                    const response = await fetch(dialog.dataset.indexUrl, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!response.ok) {
                        grid.innerHTML = '<p class="small muted">媒体库加载失败。</p>';
                        return;
                    }
                    const data = await response.json();
                    if (!data.data?.length) {
                        grid.innerHTML = '<p class="small muted">还没有上传图片。</p>';
                        return;
                    }
                    grid.innerHTML = data.data.map((item) => `
                        <article class="media-card">
                            <img src="${escapeHtml(item.url)}" alt="${escapeHtml(item.alt || '')}" loading="lazy">
                            <div class="media-card__body">
                                <span>${item.width} × ${item.height}</span>
                                <div class="media-card__actions">
                                    <button type="button" class="btn btn-sm" data-insert="${escapeHtml(item.uuid)}" data-alt="${escapeHtml(item.alt || '')}">插入</button>
                                    <button type="button" class="btn btn-sm btn-ghost" data-cover="${item.id}" data-url="${escapeHtml(item.url)}">设为封面</button>
                                </div>
                            </div>
                        </article>
                    `).join('');
                };

                const insertMedia = (uuid, alt) => {
                    const start = body.selectionStart;
                    const end = body.selectionEnd;
                    const safeAlt = String(alt || '').replace(/\]/g, '');
                    const markdown = `![${safeAlt}](media:${uuid})`;
                    body.value = body.value.slice(0, start) + markdown + body.value.slice(end);
                    body.focus();
                    body.selectionStart = body.selectionEnd = start + markdown.length;
                    body.dispatchEvent(new Event('input', { bubbles: true }));
                    dialog.close();
                };

                openButton?.addEventListener('click', () => {
                    dialog.showModal();
                    load();
                });

                closeButton?.addEventListener('click', () => dialog.close());

                uploadForm?.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    uploadStatus.textContent = '上传中…';
                    const response = await fetch(dialog.dataset.uploadUrl, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                        body: new FormData(uploadForm),
                    });

                    if (!response.ok) {
                        const data = await response.json().catch(() => ({}));
                        uploadStatus.textContent = data.message || '上传失败，请检查文件。';
                        return;
                    }

                    uploadForm.reset();
                    uploadStatus.textContent = '已上传';
                    load();
                });

                grid.addEventListener('click', (event) => {
                    const insertButton = event.target.closest('[data-insert]');
                    if (insertButton) {
                        insertMedia(insertButton.dataset.insert, insertButton.dataset.alt);
                        return;
                    }

                    const coverButton = event.target.closest('[data-cover]');
                    if (coverButton) {
                        featuredInput.value = coverButton.dataset.cover;
                        coverInput.value = '';
                        coverImage.src = coverButton.dataset.url;
                        coverPreview.style.display = 'block';
                        markDirty();
                        dialog.close();
                    }
                });

                coverInput?.addEventListener('input', () => {
                    if (coverInput.value.trim() !== '') {
                        featuredInput.value = '';
                    }
                });
            })();
        </script>
    @endpush
@endsection