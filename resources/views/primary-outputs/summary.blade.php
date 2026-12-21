<div class="po-strip">
    <div data-po-total>
        <strong>พบ {{ number_format($projects->total()) }} โครงการ</strong>
        @if ($projects->total())
            <span @class(['po-published', 'po-none-published' => !$publishedCount])>
                @if (!$publishedCount)
                    {{ count($selectedTypes) === 1
                        ? 'ยังไม่มีโครงการที่เผยแพร่ '.reset($selectedTypes)
                        : 'ยังไม่มีโครงการที่เผยแพร่ครบทั้ง '.count($selectedTypes).' ประเภท' }}
                @else
                    <svg aria-hidden="true"><use href="#po-check"/></svg>
                    {{ count($selectedTypes) === 1
                        ? reset($selectedTypes).' เผยแพร่แล้ว'
                        : 'เผยแพร่ครบทั้ง '.count($selectedTypes).' ประเภทแล้ว' }}
                    {{ number_format($publishedCount) }} โครงการ
                @endif
            </span>
        @endif
    </div>
</div>
