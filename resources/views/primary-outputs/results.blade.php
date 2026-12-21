@php
    use App\Support\PrimaryOutputDate;
    use App\Services\PrimaryOutputProgress;
    use App\Support\ProjectBadge;
    $mobile = \App\Support\ResponsiveView::isPhone(request());
    $icons = ['overdue' => 'alert', 'soon' => 'clock', 'incomplete' => 'file', 'active' => 'activity', 'done' => 'check', 'cancelled' => 'x'];
@endphp
@if ($projects->count())
    <table @class(['po-table', 'po-single' => count($selectedTypes) === 1])>
        <thead>
            <tr>
                <th scope="col">โครงการ</th>
                <th scope="col">รายละเอียดภารกิจ</th>
                <th scope="col">
                    <div class="po-person"><span>ผู้มีส่วนร่วมในการทำงาน</span><span>ช่วงงานตามแผน</span></div>
                </th>
                <th scope="col">สถานะผลงาน</th>
            </tr>
        </thead>
        @foreach ($projects as $row)
            @php
                $project = $row['project'];
                $dialogId = 'po-project-'.$project->id;
                $cancelled = $row['status'] === 'cancelled';
            @endphp
            <tbody>
                @foreach ($row['steps'] as $taskKey => $step)
                    @php
                        $code = $step['code'];
                        $highlight = count($row['matches']) < count($row['steps']) && in_array($taskKey, $row['matches'], true);
                        $state = $step['state'];
                    @endphp
                    <tr data-task="{{ $taskKey }}" @class(['po-match' => $highlight])>
                        @if ($loop->first)
                            <th class="po-project" scope="rowgroup" rowspan="{{ count($row['steps']) }}">
                                <div class="po-project-top">
                                    <span class="po-code">{{ $project->project_code ?: '#'.$project->id }}</span>
                                    @include('primary-outputs.phase')
                                    <button type="button" class="po-link" data-open="{{ $dialogId }}" aria-label="ดูรายละเอียด {{ $project->project_code }}">
                                        ดูข้อมูล <svg><use href="#po-arrow"/></svg>
                                    </button>
                                </div>
                                <button type="button" class="po-title" data-open="{{ $dialogId }}" title="{{ $project->project_name_th }}">{{ $project->project_name_th ?: ($project->project_name_en ?: 'ยังไม่ระบุชื่อโครงการ') }}</button>
                                <div class="po-meta">
                                    <small>{{ $project->pi_name ? 'หัวหน้าโครงการ '.$project->pi_name : 'ยังไม่ระบุหัวหน้าโครงการ' }}</small>
                                    @if ($row['end'])
                                        <small>กำหนดสิ้นสุด {{ PrimaryOutputDate::format($row['end']) }}</small>
                                    @endif
                                </div>
                                <div class="po-project-tags">
                                    <span class="{{ ProjectBadge::type($project->project_type) }}" title="ประเภทโครงการ">{{ trim((string) $project->project_type) ?: 'ยังไม่ระบุประเภทโครงการ' }}</span>
                                    @unless (in_array($row['phase'], ['closed', 'cancelled']))
                                        <span class="{{ ProjectBadge::stage($project->planning_status, $mobile) }}" title="สถานะโครงการ">{{ trim((string) $project->planning_status) ?: 'ยังไม่ระบุสถานะโครงการ' }}</span>
                                    @endunless
                                </div>
                            </th>
                        @endif
                        <th class="po-task" scope="row">
                            <span>{{ $step['task'] }}</span>
                            <small>{{ $code }} · {{ $step['label'] }}</small>
                        </th>
                        <td class="po-people">
                            @forelse ($step['people'] as $person)
                                @php
                                    $period = $person['periods'][0];
                                    $phase = $period['phase'];
                                @endphp
                                <div class="po-person">
                                    <span class="po-name"><svg aria-hidden="true"><use href="#po-user"/></svg>{{ $person['name'] }}</span>
                                    <div class="po-phase po-{{ $phase }}">
                                        @if (!$period['start'] && !$period['end'])
                                            <span>ยังไม่ระบุช่วงงาน</span>
                                        @elseif (!$period['start'])
                                            <span>ยังไม่ระบุวันเริ่ม</span>
                                        @elseif (!$period['end'])
                                            <span>ยังไม่ระบุวันสิ้นสุด</span>
                                        @elseif (!$cancelled)
                                            <span>{{ PrimaryOutputProgress::PHASES[$phase] }}</span>
                                        @endif
                                        <small>
                                            @if ($phase === 'planned' || ($period['start'] && !$period['end']))
                                                เริ่ม {{ PrimaryOutputDate::format($period['start']) }}
                                            @elseif ($period['end'])
                                                {{ $phase === 'ended' ? 'วันที่' : 'ถึง' }} {{ PrimaryOutputDate::format($period['end']) }}
                                            @endif
                                            @if (count($person['periods']) > 1)
                                                <button class="po-link" data-open="{{ $dialogId }}" type="button">อีก {{ count($person['periods']) - 1 }} ช่วง</button>
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            @empty
                                <div class="po-person po-absent">
                                    <span>{{ $selfOnly ? 'ไม่พบภารกิจของคุณ' : 'ยังไม่ระบุผู้มีส่วนร่วม' }}</span>
                                    <span>{{ $selfOnly ? 'ไม่พบช่วงงานของคุณ' : 'ยังไม่ระบุช่วงงาน' }}</span>
                                </div>
                            @endforelse
                        </td>
                        <td @class(['po-output', $step['notDue'] ? 'po-not-due' : 'po-'.$state, 'po-alert' => $step['alert']])>
                            <div @class(['po-state', 'po-'.$step['stage'] => $step['stage'] !== null && !$step['alert']])>
                                <svg aria-hidden="true"><use href="#po-{{ $step['alert'] ? 'alert' : ($step['stage'] || $step['notDue'] ? 'clock' : $icons[$state]) }}"/></svg>
                                {{ $step['status'] }}
                            </div>
                            @if ($step['date'])
                                <small>{{ PrimaryOutputDate::format($step['date']) }}</small>
                            @elseif ($step['timing'])
                                <small class="po-timing">{{ $step['timing'] }}</small>
                            @elseif ($state === 'soon' || ($state === 'active' && $step['due']))
                                <small>กำหนด {{ PrimaryOutputDate::format($step['due']) }}</small>
                            @elseif ($state === 'incomplete')
                                <small>{{ count($row['outputs'][$code]) ? 'มี '.count($row['outputs'][$code]).' รายการ' : 'รอกำหนดส่งจากโครงการ' }}</small>
                            @endif
                            @foreach ($step['additional'] as $extra)
                                <small class="po-more">{{ $extra }}</small>
                            @endforeach
                        </td>
                    </tr>
                @endforeach
            </tbody>
        @endforeach
    </table>
    @if ($projects->hasPages())
        <div class="po-pagination">{{ $projects->onEachSide(1)->links('vendor.pagination.th') }}</div>
    @endif
@else
    <div class="po-empty">
        <svg><use href="#po-search"/></svg>
        <h2>ไม่พบโครงการตามเงื่อนไข</h2>
        <a class="po-link" data-reset href="{{ route('primary-outputs.index') }}">ดูทุกโครงการ</a>
    </div>
@endif
@foreach ($projects as $row)
    @include('primary-outputs.project', ['row' => $row])
@endforeach
