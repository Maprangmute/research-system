@php
    use App\Support\PrimaryOutputDate;
    use App\Services\PrimaryOutputProgress;
    $project = $row['project'];
    $cancelled = $row['status'] === 'cancelled';
@endphp
<dialog class="po-dialog" id="po-project-{{ $project->id }}" aria-labelledby="po-name-{{ $project->id }}">
    <header>
        <div>
            <div class="po-project-top">
                <span class="po-code">{{ $project->project_code }}</span>
                @include('primary-outputs.phase')
            </div>
            <h2 id="po-name-{{ $project->id }}">{{ $project->project_name_th ?: $project->project_name_en }}</h2>
            <p>{{ $project->project_type ?: 'ยังไม่ระบุประเภทโครงการ' }} · {{ $project->pi_name ? 'หัวหน้าโครงการ '.$project->pi_name : 'ยังไม่ระบุหัวหน้าโครงการ' }}</p>
            <p>
                {{ ($start = PrimaryOutputDate::parse($project->start_date)) ? 'เริ่ม '.PrimaryOutputDate::format($start) : 'ยังไม่ระบุวันเริ่มโครงการ' }}
                @if ($row['end']) · กำหนดสิ้นสุด {{ PrimaryOutputDate::format($row['end']) }} @endif
            </p>
        </div>
        <button type="button" aria-label="ปิด" class="po-close" data-close><svg><use href="#po-x"/></svg></button>
    </header>
    <div class="po-content">
        <div class="po-between">
            <h3>ผลงานในโครงการทั้ง 3 ประเภท</h3>
            <a class="po-link" href="{{ route('projects.show', $project) }}#section-g" target="_blank" rel="noopener">เปิดโครงการ ↗</a>
        </div>
        <ol class="po-timeline" aria-label="สถานะผลงานหลัก 3 ประเภท">
            @foreach ($row['allSteps'] as $code => $step)
                <li @class([$step['notDue'] ? 'po-not-due' : 'po-'.($step['stage'] ?? $step['state']), 'po-alert' => $step['alert']])>
                    <i aria-hidden="true">{{ $step['date'] ? '✓' : $loop->iteration }}</i>
                    <b>{{ $code }}<span> · </span>{{ $step['label'] }}</b>
                    <strong>{{ $step['status'] }}</strong>
                    @if ($step['date'])
                        <small>{{ PrimaryOutputDate::format($step['date']) }}</small>
                    @elseif ($step['timing'])
                        <small class="po-timing">{{ $step['timing'] }}</small>
                    @endif
                    @foreach ($step['additional'] as $extra)
                        <small class="po-more">{{ $extra }}</small>
                    @endforeach
                    @if ($step['due'] && !$cancelled)
                        <small>กำหนด {{ PrimaryOutputDate::format($step['due']) }}</small>
                    @endif
                </li>
            @endforeach
        </ol>
        <p class="po-caption">{{ $selfOnly ? 'แสดงเฉพาะภารกิจ FTE ของคุณ' : 'รายชื่อและช่วงงานมาจาก FTE' }} · สถานะผลงานเป็นข้อมูลระดับโครงการ</p>
        @foreach ($row['allSteps'] as $code => $step)
            <section class="po-detail">
                <h3>{{ $code }} · {{ $step['label'] }}</h3>
                @foreach ($step['tasks'] as $key => $activity)
                    <div class="po-activity" data-task="{{ $key }}">
                        <div class="po-activity-head">
                            <h4>{{ $activity['task'] }}</h4>
                            @if ($code === 'EA101')
                                <div @class(['po-activity-status', 'po-'.($activity['stage'] ?? $activity['state']), 'po-alert' => $activity['alert']])>
                                    <span class="po-state">
                                        @if ($activity['alert'])
                                            <svg aria-hidden="true"><use href="#po-alert"/></svg>
                                        @endif
                                        {{ $activity['status'] }}
                                    </span>
                                    @if ($activity['timing'])
                                        <small class="po-timing">{{ $activity['timing'] }}</small>
                                    @endif
                                </div>
                            @endif
                        </div>
                        @forelse ($activity['people'] as $person)
                            <div class="po-assignment">
                                <span class="po-name"><svg aria-hidden="true"><use href="#po-user"/></svg>{{ $person['name'] }}</span>
                                <div>
                                    @foreach ($person['periods'] as $period)
                                        <div class="po-interval">
                                            <span>
                                                @if (!$period['start'] && !$period['end'])
                                                    ยังไม่ระบุช่วงงาน
                                                @else
                                                    {{ $period['start'] ? PrimaryOutputDate::format($period['start']) : 'ยังไม่ระบุวันเริ่ม' }} – {{ $period['end'] ? PrimaryOutputDate::format($period['end']) : 'ยังไม่ระบุวันสิ้นสุด' }}
                                                @endif
                                            </span>
                                            @unless ($cancelled || !$period['start'] || !$period['end'])
                                                <span class="po-phase po-{{ $period['phase'] }}">{{ PrimaryOutputProgress::PHASES[$period['phase']] }}</span>
                                            @endunless
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <p class="po-absent">{{ $selfOnly ? 'ไม่พบภารกิจของคุณ' : 'ยังไม่ระบุผู้มีส่วนร่วม' }}</p>
                        @endforelse
                    </div>
                @endforeach
                @forelse ($row['outputs'][$code] as $evidence)
                    @php $record = $evidence['record']; @endphp
                    <div class="po-evidence">
                        <svg aria-hidden="true"><use href="#po-file"/></svg>
                        <span>{{ filled($evidence['title']) ? $evidence['title'] : 'ไม่ระบุชื่อผลงาน' }}
                            @if ($code === 'EA101')
                                <small>{{ $record->journal ?: 'ไม่ระบุวารสาร' }} {{ $record->quartile }}</small>
                            @endif
                        </span>
                        <span class="po-proof po-{{ $evidence['published'] ? 'done' : ($cancelled ? 'cancelled' : ($evidence['stage'] ?? 'incomplete')) }}">
                            {{ $cancelled && !$evidence['published'] ? 'ยกเลิก' : $evidence['status'] }}
                            @if ($evidence['date'])
                                <small>{{ $evidence['published'] ? '' : 'วันที่ระบุ ' }}{{ PrimaryOutputDate::format($evidence['date']) }}</small>
                            @elseif (filled($record->year))
                                <small>วันที่ระบุ {{ $record->year }}</small>
                            @endif
                        </span>
                    </div>
                @empty
                    <div @class(['po-evidence po-missing', 'po-alert' => $step['alert']])>
                        <svg aria-hidden="true"><use href="{{ $step['alert'] ? '#po-alert' : '#po-file' }}"/></svg>
                        <span>ยังไม่พบผลงาน</span>
                    </div>
                @endforelse
            </section>
        @endforeach
    </div>
</dialog>
