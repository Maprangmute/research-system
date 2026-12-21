@php
    if ($selfOnly) {
        $workFilters['assigned'] = 'มีภารกิจของคุณ';
        $workFilters['unassigned'] = 'ไม่พบภารกิจของคุณ';
    }
    $mainFields = [
        'type' => ['ประเภทโครงการ', 'ทุกประเภท', $projectTypes->combine($projectTypes)],
        'stage' => ['สถานะโครงการ', 'ทุกสถานะ', $stages->combine($stages)],
        'phase' => ['กำหนดปิดโครงการ', 'ทุกโครงการ', $phases, $phaseCounts],
        'work' => ['ภารกิจตามแผน', 'ทุกภารกิจ', $workFilters],
    ];
    $extraFields = [
        'year' => ['ปีโครงการ', 'ทุกปี', $years->combine($years)],
        'end_year' => ['ปีสิ้นสุดตามสัญญา', 'ทุกปี', $endYears->combine($endYears)],
        'pi' => ['หัวหน้าโครงการ', 'ทุกคน', $leaders->combine($leaders)],
        'task' => ['รายละเอียดภารกิจ', 'ทุกภารกิจ', $taskOptions],
        'person' => ['ผู้มีส่วนร่วมในการทำงาน', 'ทุกคน', $people->combine($people)],
        'status' => ['ภาพรวมผลงานต่อโครงการ', 'ทุกสถานะ', $statuses, $counts],
    ];
    $extraCount = count(array_intersect_key($filters, $extraFields));
@endphp
<form class="po-filters" method="get" action="{{ route('primary-outputs.index') }}">
    <div class="po-filter-grid">
        <label>ค้นหา
            <span class="po-search">
                <svg aria-hidden="true"><use href="#po-search"/></svg>
                <input type="search" name="q" maxlength="200" placeholder="รหัส โครงการ คน หรือภารกิจ" value="{{ $filters['q'] ?? '' }}">
            </span>
        </label>
        <div class="po-type-field">
            <span id="po-type-label">ประเภทผลงาน</span>
            <details class="po-types">
                <summary aria-labelledby="po-type-label po-type-value">
                    <span id="po-type-value">{{ match (count($dropdownTypes)) {
                        1 => reset($dropdownTypes),
                        count($types) => 'ทุกประเภท',
                        default => implode(', ', array_keys($dropdownTypes)),
                    } }}</span>
                    <svg aria-hidden="true"><use href="#po-arrow"/></svg>
                </summary>
                <div class="po-options" role="group" aria-labelledby="po-type-label">
                    <button class="po-all" type="button">
                        <svg aria-hidden="true"><use href="#po-check"/></svg>ทุกประเภท
                    </button>
                    @foreach ($types as $code => $label)
                        <label class="po-choice">
                            <input type="checkbox" name="code[]" value="{{ $code }}" data-label="{{ $label }}"
                                @checked(in_array($code, (array) ($filters['code'] ?? []), true))>
                            {{ $label }} <small>{{ $code }}</small>
                        </label>
                    @endforeach
                </div>
            </details>
        </div>
        @include('primary-outputs.selects', ['fields' => $mainFields])
    </div>
    <div class="po-filter-actions">
        <a data-reset class="po-link po-reset" href="{{ route('primary-outputs.index') }}">
            <svg aria-hidden="true"><use href="#po-reset"/></svg>ล้างตัวกรอง
        </a>
        <details class="po-extra" @if ($extraCount) open @endif>
            <summary><svg aria-hidden="true"><use href="#po-arrow"/></svg>ตัวกรองเพิ่มเติม <span>{{ $extraCount ? "($extraCount)" : '' }}</span></summary>
            <div class="po-filter-grid">
                @include('primary-outputs.selects', ['fields' => $extraFields])
            </div>
            <small>ภาพรวมผลงานต่อโครงการใช้สถานะที่เร่งด่วนที่สุดจากประเภทผลงานที่เลือก</small>
        </details>
    </div>
    <noscript><button type="submit" class="po-btn">ค้นหา</button></noscript>
</form>
