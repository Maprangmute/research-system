@php
    $publication = \App\Support\OutputPublication::forOutput($output);
    $date = $publication['date'];
    $showStatus = !$publication['published'] && ($publication['stage'] || \App\Services\PrimaryOutputProgress::code($output->type));
@endphp
@if ($showStatus)
    <span class="font-semibold text-indigo-700">{{ $publication['status'] }}</span>
@endif
@if (!$showStatus || filled($output->year))
    <span class="text-slate-500">{{ $showStatus ? 'วันที่ระบุ' : 'วันที่เผยแพร่' }}</span>
    <span class="font-medium text-slate-700">{{ $date ? $date->locale('th')->translatedFormat('j F').' '.($date->year + 543) : ($output->year ?: '-') }}</span>
@endif
