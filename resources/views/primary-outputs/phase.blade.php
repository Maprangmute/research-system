<span class="po-phase-badge {{ in_array($row['phase'], ['closed', 'cancelled'])
    ? \App\Support\ProjectBadge::stage($row['phase'] === 'closed' ? 'ปิดโปรเจค' : 'ยกเลิกโปรเจค', $mobile)
    : 'po-project-'.$row['phase'] }}">
    {{ $phases[$row['phase']] }}
    @if ($row['phase'] === 'open')
        · {{ $row['daysToEnd'] ? 'เหลือ '.number_format($row['daysToEnd']).' วัน' : 'ครบกำหนดวันนี้' }}
    @endif
</span>
