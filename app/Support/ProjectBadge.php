<?php

namespace App\Support;

final class ProjectBadge
{
    // Keep the palette order stable so each project type retains its colour.
    private const TYPE_PALETTE = [
        'bg-rose-100 text-rose-800 border border-rose-200',
        'bg-orange-100 text-orange-800 border border-orange-200',
        'bg-amber-100 text-amber-800 border border-amber-200',
        'bg-lime-100 text-lime-800 border border-lime-200',
        'bg-emerald-100 text-emerald-800 border border-emerald-200',
        'bg-teal-100 text-teal-800 border border-teal-200',
        'bg-cyan-100 text-cyan-800 border border-cyan-200',
        'bg-sky-100 text-sky-800 border border-sky-200',
        'bg-blue-100 text-blue-800 border border-blue-200',
        'bg-indigo-100 text-indigo-800 border border-indigo-200',
        'bg-violet-100 text-violet-800 border border-violet-200',
        'bg-fuchsia-100 text-fuchsia-800 border border-fuchsia-200',
        'bg-pink-100 text-pink-800 border border-pink-200',
    ];

    public static function type(?string $type): string
    {
        $label = trim((string) $type);
        if ($label === '') {
            return 'bg-slate-200 text-slate-800 border border-slate-300';
        }

        $hash = hexdec(substr(md5(mb_strtolower($label, 'UTF-8')), 0, 8));

        return self::TYPE_PALETTE[$hash % count(self::TYPE_PALETTE)];
    }

    public static function stage(?string $status, bool $mobile = false): string
    {
        $stage = trim(mb_strtolower((string) $status, 'UTF-8'));

        return match (true) {
            str_contains($stage, 'ยกเลิก') => $mobile ? 'bg-rose-100 text-rose-800' : 'bg-rose-200 text-rose-900',
            str_contains($stage, 'ปิดโปรเจค'), str_contains($stage, 'เสร็จ') => $mobile ? 'bg-emerald-100 text-emerald-800' : 'bg-emerald-200 text-emerald-900',
            str_contains($stage, 'เขียนรายงาน'), str_contains($stage, 'publication') => $mobile ? 'bg-indigo-100 text-indigo-800' : 'bg-indigo-200 text-indigo-900',
            str_contains($stage, 'วิเคราะห์') => $mobile ? 'bg-violet-100 text-violet-800' : 'bg-violet-200 text-violet-900',
            str_contains($stage, 'เก็บข้อมูล') => $mobile ? 'bg-sky-100 text-sky-800' : 'bg-sky-200 text-sky-900',
            str_contains($stage, 'plan'), str_contains($stage, 'เริ่มต้น'), str_contains($stage, 'submit irb') => $mobile ? 'bg-amber-100 text-amber-800' : 'bg-amber-200 text-amber-900',
            default => $mobile ? 'bg-slate-100 text-slate-700' : 'bg-slate-200 text-slate-800',
        };
    }
}
