<?php

namespace App\Services;

use App\Models\FteRole;
use App\Models\Project;
use App\Support\OutputPublication;
use App\Support\PrimaryOutputDate;
use Carbon\CarbonImmutable;

final class PrimaryOutputProgress
{
    public const TYPES = [
        'EA101' => 'บทความวิจัย / บทความวารสาร',
        'EA102' => 'รายงาน / White Papers',
        'EA106' => 'ข้อเสนอเชิงนโยบาย (Policy Brief)',
    ];

    public const PROJECT_PHASES = [
        'open' => 'ยังไม่สิ้นสุดโครงการ',
        'past' => 'เลยกำหนดเวลาปิดโครงการ',
        'closed' => 'ปิดโครงการแล้ว',
        'undated' => 'ยังไม่ระบุวันสิ้นสุดโครงการ',
        'cancelled' => 'ยกเลิกโครงการ',
    ];

    public const STATUSES = [
        'overdue' => 'เกินกำหนด',
        'soon' => 'ครบกำหนดใน 30 วัน',
        'incomplete' => 'รอตรวจข้อมูล',
        'active' => 'รอผลงาน',
        'complete' => 'เผยแพร่ครบตามประเภทที่เลือก',
        'cancelled' => 'ยกเลิก',
    ];

    public const WORK_FILTERS = [
        'assigned' => 'ระบุผู้มีส่วนร่วมแล้ว',
        'unassigned' => 'ยังไม่ระบุผู้มีส่วนร่วม',
        'current' => 'อยู่ในช่วงงาน · รอผลงาน',
        'ended' => 'สิ้นสุดภาระกิจ · รอผลงาน',
        'planned' => 'ยังไม่ถึงช่วงงาน · รอผลงาน',
    ];

    public const PHASES = [
        'current' => 'อยู่ในช่วงงาน',
        'planned' => 'ยังไม่ถึงช่วงงาน',
        'unknown' => 'ตรวจสอบช่วงงาน',
        'ended' => 'สิ้นสุดภาระกิจ',
    ];

    public static function taskOptions(): array
    {
        return array_merge(...array_values(FteRole::PRIMARY_OUTPUT_TASKS));
    }

    public static function code(?string $type): ?string
    {
        if (! preg_match('/^(EA\d{3})(?!\d)/i', trim((string) $type), $match)) {
            return null;
        }
        $code = strtoupper($match[1]);

        return isset(self::TYPES[$code]) ? $code : null;
    }

    public function summarize(Project $project, CarbonImmutable $today, array $types = self::TYPES, ?string $taskFilter = null): array
    {
        $end = PrimaryOutputDate::parse($project->end_date);
        $stage = trim((string) $project->planning_status);
        $phase = match (true) {
            str_contains($stage, 'ยกเลิก') => 'cancelled',
            in_array($stage, ['ปิดโปรเจค', 'ปิดโครงการ', 'ปิดโครงการแล้ว', 'สิ้นสุดโครงการ'], true) => 'closed',
            ! $end => 'undated',
            $end < $today => 'past',
            default => 'open',
        };
        $cancelled = $phase === 'cancelled';
        $endYear = $end ? $end->year + 543 : null;
        $daysToEnd = $end ? (int) $today->diffInDays($end) : null;
        $outputs = array_fill_keys(array_keys(self::TYPES), []);
        $published = [];
        $recordedTypes = [];
        $assignments = $this->assignments($project, $today);

        foreach ($project->outputs as $output) {
            $code = self::code($output->type);
            if (! $code) {
                continue;
            }
            $evidence = OutputPublication::forOutput($output, $today);
            $outputs[$code][] = ['record' => $output] + $evidence;
            if ($evidence['stage'] !== null || blank($evidence['title'])) {
                continue;
            }

            $recordedTypes[$code] = true;
            $date = $evidence['date'];
            if ($evidence['published'] && (! isset($published[$code]) || $date < $published[$code])) {
                $published[$code] = $date;
            }
        }

        $recorded = count(array_intersect_key($recordedTypes, $types));
        $complete = count(array_intersect_key($published, $types));
        // Publication is evidence for the project and type only, never for an individual's completion.
        $draftTarget = ($published['EA102'] ?? null)?->addMonthsNoOverflow(6);
        $allSteps = [];
        $steps = [];
        foreach (self::TYPES as $code => $label) {
            $date = $published[$code] ?? null;
            $stageCounts = array_count_values(array_filter(array_column($outputs[$code], 'stage')));
            $stages = array_intersect_key(OutputPublication::STAGES, $stageCounts);
            $stage = $date || $cancelled ? null : array_key_first($stages);
            $missing = ! $cancelled && empty($outputs[$code]);
            $due = $code === 'EA101' ? null : $end;
            $state = match (true) {
                (bool) $date => 'done',
                $cancelled => 'cancelled',
                ! $stage && ! empty($outputs[$code]) => 'incomplete',
                $code === 'EA101' && ! $due => 'active',
                ! $due => $stage ? 'active' : 'incomplete',
                $due < $today => 'overdue',
                $due <= $today->addDays(30) => 'soon',
                default => 'active',
            };
            $notDue = $missing && $due && $due > $today;
            $status = match (true) {
                $state === 'done' => 'เผยแพร่แล้ว',
                $cancelled => 'ยกเลิก',
                $stage !== null => $stages[$stage],
                count($outputs[$code]) === 1 => $outputs[$code][0]['status'],
                isset($recordedTypes[$code]) => 'รอตรวจวันเผยแพร่',
                ! empty($outputs[$code]) => 'ไม่ระบุชื่อผลงาน',
                $notDue => 'ยังไม่ถึงกำหนด',
                $due?->isSameDay($today) => 'ครบกำหนดวันนี้',
                default => 'ยังไม่พบผลงาน',
            };
            // A missing record needs attention even when there is no publication deadline.
            $alert = $state === 'overdue' || ($missing && ! $due);
            $timing = match (true) {
                $state === 'overdue' => 'เกินกำหนด '.number_format((int) $due->diffInDays($today)).' วัน',
                $code !== 'EA101' && $missing && ! $due => 'ยังไม่ระบุวันสิ้นสุดโครงการ',
                default => null,
            };
            $additional = [];
            foreach ($stages as $key => $name) {
                if (! $cancelled && $key !== $stage) {
                    $additional[] = $name.'อีก '.$stageCounts[$key].' รายการ';
                }
            }
            // The timeline and publication counts are per EA code, while the table is per task.
            $output = compact('code', 'label', 'date', 'due', 'notDue', 'state', 'status', 'alert', 'timing', 'stage', 'stageCounts', 'additional');
            $allSteps[$code] = $output;
            foreach (FteRole::PRIMARY_OUTPUT_TASKS[$code] as $key => $task) {
                $people = $assignments[$key] ?? [];
                $unrecorded = ! $cancelled && $people && ! $stage && ! isset($recordedTypes[$code]);
                $step = $output + compact('task', 'people', 'unrecorded');
                if ($key === 'manuscript') {
                    $step = $this->manuscript($step, $today, $draftTarget, $missing);
                } elseif ($key === 'submit_journal' && ($missing || $stage === 'planning')) {
                    $step = $this->submissionPlan($step, $today);
                }
                $allSteps[$code]['tasks'][$key] = $step;
                if (isset($types[$code]) && ($taskFilter === null || $key === $taskFilter)) {
                    $steps[$key] = $step;
                }
            }
        }
        $outstanding = array_intersect(array_keys(self::STATUSES), array_column($steps, 'state'));
        $status = $cancelled ? 'cancelled' : (reset($outstanding) ?: ($complete === count($types) ? 'complete' : 'active'));

        return compact('project', 'outputs', 'steps', 'allSteps', 'end', 'endYear', 'daysToEnd', 'phase', 'recorded', 'complete', 'status');
    }

    private function manuscript(array $step, CarbonImmutable $today, ?CarbonImmutable $draftTarget, bool $missing): array
    {
        $step['additional'] = [];
        // Submission confirms a manuscript exists, but gives no actual draft completion date.
        if ($step['date'] || in_array($step['stage'], ['submitted', 'review', 'awaiting'], true)) {
            $step['status'] = 'มีต้นฉบับแล้ว';
            $step['state'] = 'done';
            $step['stage'] = null;
            $step['date'] = null;
        } elseif ($missing || $step['stage'] === 'planning') {
            $step['timing'] = match (true) {
                ! $draftTarget => $missing ? 'รอการเผยแพร่รายงานฉบับสมบูรณ์' : null,
                $draftTarget < $today => 'เลยเป้าร่างแรก '.number_format((int) $draftTarget->diffInDays($today)).' วัน',
                $draftTarget->isSameDay($today) => 'ถึงเป้าร่างแรกวันนี้',
                default => 'เป้าร่างแรก '.PrimaryOutputDate::format($draftTarget),
            };
        }

        return $step;
    }

    private function submissionPlan(array $step, CarbonImmutable $today): array
    {
        // FTE dates describe the submission plan only. They cannot establish that a paper was sent.
        $due = collect($step['people'])->pluck('periods')->flatten(1)
            ->filter(fn ($period) => $period['end'] && (! $period['start'] || $period['end'] >= $period['start']))
            ->max('end');
        $step['due'] = $due;
        $step['stage'] = null;
        $step['state'] = match (true) {
            ! $due => 'active',
            $due < $today => 'overdue',
            $due <= $today->addDays(30) => 'soon',
            default => 'active',
        };
        $overdue = $step['state'] === 'overdue';
        $step['alert'] = ! $due || $overdue;
        $step['status'] = $step['alert'] ? 'ยังไม่พบข้อมูลการส่ง' : 'มีแผนส่งวารสาร';
        $step['timing'] = match (true) {
            ! $due => $step['people'] ? 'ตรวจสอบวันส่งตามแผน' : null,
            $overdue => 'เลยกำหนดส่งตามแผน '.number_format((int) $due->diffInDays($today)).' วัน',
            $due->isSameDay($today) => 'กำหนดส่งวารสารวันนี้',
            default => 'แผนส่งวารสาร '.PrimaryOutputDate::format($due),
        };

        return $step;
    }

    private function assignments(Project $project, CarbonImmutable $today): array
    {
        $normalize = static fn ($value) => strtolower(preg_replace('/\s+/u', '', (string) $value));
        $tasks = array_flip(array_map($normalize, self::taskOptions()));
        $grouped = [];
        foreach ($project->fteRoles as $role) {
            $task = $tasks[$normalize($role->task_detail)] ?? null;
            $name = trim((string) $role->name);
            if (! $task || $name === '') {
                continue;
            }
            $start = PrimaryOutputDate::parse($role->start_date);
            $end = PrimaryOutputDate::parse($role->end_date);
            $phase = match (true) {
                ! $start || ! $end || $end < $start => 'unknown',
                $today < $start => 'planned',
                $today > $end => 'ended',
                default => 'current',
            };
            $period = $start?->toDateString().'/'.$end?->toDateString();
            $grouped[$task][$name][$period] = compact('start', 'end', 'phase');
        }

        $assignments = [];
        foreach ($grouped as $task => $people) {
            foreach ($people as $name => $periods) {
                // Show today's interval first, then the nearest upcoming or most recent past interval.
                $periods = collect($periods)->sortBy(fn ($period) => [
                    array_search($period['phase'], array_keys(self::PHASES), true),
                    $period['phase'] === 'ended' ? -$period['end']->timestamp : $period['start']?->timestamp,
                ])->values()->all();
                $assignments[$task][] = ['name' => (string) $name, 'periods' => $periods];
            }
        }

        return $assignments;
    }
}
