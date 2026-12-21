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

    public static function code(?string $type): ?string
    {
        if (! preg_match('/^(EA\d{3})(?!\d)/i', trim((string) $type), $match)) {
            return null;
        }
        $code = strtoupper($match[1]);

        return isset(self::TYPES[$code]) ? $code : null;
    }

    public function summarize(Project $project, CarbonImmutable $today, array $types = self::TYPES): array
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
        foreach (self::TYPES as $code => $label) {
            $date = $published[$code] ?? null;
            $due = $code === 'EA101' ? null : $end;
            $stageCounts = array_count_values(array_filter(array_column($outputs[$code], 'stage')));
            $stages = array_intersect_key(OutputPublication::STAGES, $stageCounts);
            $stage = $date || $cancelled ? null : array_key_first($stages);
            $state = match (true) {
                (bool) $date => 'done',
                $cancelled => 'cancelled',
                ! $stage && ! empty($outputs[$code]) => 'incomplete',
                $code === 'EA101' => 'active',
                ! $due => $stage ? 'active' : 'incomplete',
                $due < $today => 'overdue',
                $due <= $today->addDays(30) => 'soon',
                default => 'active',
            };
            $status = match (true) {
                $state === 'done' => 'เผยแพร่แล้ว',
                $cancelled => 'ยกเลิก',
                $stage !== null => $stages[$stage],
                count($outputs[$code]) === 1 => $outputs[$code][0]['status'],
                isset($recordedTypes[$code]) => 'รอตรวจวันเผยแพร่',
                ! empty($outputs[$code]) => 'ไม่ระบุชื่อผลงาน',
                $phase === 'open' && $due => $daysToEnd === 0 ? 'ครบกำหนดวันนี้' : 'ยังไม่ถึงกำหนด',
                default => 'ยังไม่พบผลงาน',
            };
            $task = FteRole::PRIMARY_OUTPUT_TASKS[$code];
            $people = $assignments[$code] ?? [];
            $unrecorded = ! $cancelled && $people && ! $stage && ! isset($recordedTypes[$code]);
            $additional = [];
            foreach ($stages as $key => $name) {
                if (! $cancelled && $key !== $stage) {
                    $additional[] = $name.'อีก '.$stageCounts[$key].' รายการ';
                }
            }
            $allSteps[$code] = compact('label', 'date', 'due', 'state', 'status', 'task', 'people', 'unrecorded', 'stage', 'stageCounts', 'additional');
        }
        // The detail dialog retains the project timeline. Only selected types drive the table and totals.
        $steps = array_intersect_key($allSteps, $types);
        $outstanding = array_intersect(array_keys(self::STATUSES), array_column($steps, 'state'));
        $status = $cancelled ? 'cancelled' : (reset($outstanding) ?: 'complete');

        return compact('project', 'outputs', 'steps', 'allSteps', 'end', 'endYear', 'daysToEnd', 'phase', 'draftTarget', 'recorded', 'complete', 'status');
    }

    private function assignments(Project $project, CarbonImmutable $today): array
    {
        $normalize = static fn ($value) => strtolower(preg_replace('/\s+/u', '', (string) $value));
        $codes = array_flip(array_map($normalize, FteRole::PRIMARY_OUTPUT_TASKS));
        $grouped = [];
        foreach ($project->fteRoles as $role) {
            $code = $codes[$normalize($role->task_detail)] ?? null;
            $name = trim((string) $role->name);
            if (! $code || $name === '') {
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
            $grouped[$code][$name][$period] = compact('start', 'end', 'phase');
        }

        $assignments = [];
        foreach ($grouped as $code => $people) {
            foreach ($people as $name => $periods) {
                // Show today's interval first, then the nearest upcoming or most recent past interval.
                $periods = collect($periods)->sortBy(fn ($period) => [
                    array_search($period['phase'], array_keys(self::PHASES), true),
                    $period['phase'] === 'ended' ? -$period['end']->timestamp : $period['start']?->timestamp,
                ])->values()->all();
                $assignments[$code][] = ['name' => (string) $name, 'periods' => $periods];
            }
        }

        return $assignments;
    }
}
