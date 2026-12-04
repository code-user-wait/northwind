@if ($paginator->hasPages())
    <nav class="pager" aria-label="分页">
        <div>
            @if (! $paginator->onFirstPage())
                <a href="{{ $paginator->previousPageUrl() }}">
                    <x-icon name="arrow-left" :size="14" /> 上一页
                </a>
            @endif
        </div>
        <span>第 {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }} 页</span>
        <div>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}">
                    下一页 <x-icon name="arrow-right" :size="14" />
                </a>
            @endif
        </div>
    </nav>
@endif