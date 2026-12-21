<?php

namespace App\Http\Controllers;

use App\Models\FteRole;
use App\Models\Project;
use App\Services\PrimaryOutputProgress;
use App\Support\OutputPublication;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrimaryOutputController extends Controller
{
    public function index(Request $request, PrimaryOutputProgress $progress): View|JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->canViewPrimaryOutputs(), 403);

        $today = CarbonImmutable::today('Asia/Bangkok');
        $types = PrimaryOutputProgress::TYPES;
        $statuses = PrimaryOutputProgress::STATUSES;
        $phases = PrimaryOutputProgress::PROJECT_PHASES;
        $workFilters = PrimaryOutputProgress::WORK_FILTERS;
        $taskOptions = PrimaryOutputProgress::taskOptions();
        $selfOnly = $user->mustLimitFteToSelf();
        $filters = $request->validate([
            // Ignore the retired shortcut in bookmarked URLs while keeping their other filters.
            'work' => ['exclude_if:work,unrecorded', 'nullable', Rule::in(array_keys($workFilters))],
            'q' => ['nullable', 'string', 'max:200'],
            'year' => ['nullable', 'digits:4'],
            'type' => ['nullable', 'string', 'max:255'],
            'end_year' => ['nullable', 'digits:4'],
            'phase' => ['nullable', Rule::in(array_keys($phases))],
            'stage' => ['nullable', 'string', 'max:255'],
            'pi' => ['nullable', 'string', 'max:255'],
            'person' => ['nullable', 'string', 'max:255'],
            'task' => ['nullable', Rule::in(array_keys($taskOptions))],
            'status' => ['nullable', Rule::in(array_keys($statuses))],
            'code' => is_array($request->input('code'))
                ? ['array', 'list', 'min:1', 'max:'.count($types)]
                : ['nullable', 'string', Rule::in(array_keys($types))],
            'code.*' => ['required', 'string', 'distinct', Rule::in(array_keys($types))],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $filters = array_filter($filters, fn ($value) => filled($value));
        // Old links may encode the selected EA type in the retired status control.
        $legacyCode = $request->query('missing');
        if (! isset($filters['code']) && is_string($legacyCode) && isset($types[$legacyCode])) {
            $filters['code'] = $legacyCode;
        }
        $dropdownTypes = isset($filters['code'])
            ? array_intersect_key($types, array_flip((array) $filters['code']))
            : $types;
        $taskFilter = $filters['task'] ?? null;
        $selectedTypes = $taskFilter
            ? array_filter($dropdownTypes, fn ($code) => isset(FteRole::PRIMARY_OUTPUT_TASKS[$code][$taskFilter]), ARRAY_FILTER_USE_KEY)
            : $dropdownTypes;

        // Match the project list's visibility before deriving filter options and counts.
        $query = Project::query();
        if (! $user->isAdminLike()) {
            $query->where(function ($visible) use ($user) {
                $visible->where('user_id', $user->id);
                if (filled($user->full_name)) {
                    $visible->orWhereHas('fteRoles', fn ($fte) => $fte->where('name', $user->full_name));
                }
            });
        }

        $rows = $query->select([
            'id', 'project_code', 'project_name_th', 'project_name_en', 'pi_name', 'start_year',
            'project_type', 'planning_status', 'start_date', 'end_date',
        ])->with([
            'outputs' => fn ($outputs) => $outputs
                ->select(['id', 'project_id', 'type', 'year', 'title', 'project_output', 'journal', 'quartile'])
                ->whereIn(DB::raw('UPPER(SUBSTR(TRIM(type), 1, 5))'), array_keys($types))
                ->orderBy('id'),
            'fteRoles' => fn ($roles) => $roles
                ->select(['id', 'project_id', 'name', 'task_detail', 'start_date', 'end_date'])
                ->whereNotNull('task_detail')
                ->when($selfOnly, fn ($roles) => $roles->whereRaw('TRIM(name) = ?', [$user->full_name]))
                ->orderBy('id'),
        ])->get()->map(function (Project $project) use ($selfOnly, $user, $progress, $today, $selectedTypes, $taskFilter) {
            if ($selfOnly) {
                $project->setRelation('fteRoles', $project->fteRoles->filter(
                    fn ($role) => trim((string) $role->name) === $user->full_name
                ));
            }

            return $progress->summarize($project, $today, $selectedTypes, $taskFilter);
        });

        $options = $request->ajax() ? [] : $this->filterOptions($rows);
        $rows = $rows->map(function ($row) use ($filters) {
            $row['matches'] = $this->matchingTasks($row, $filters);
            $row['awaitingOutput'] = collect($row['matches'])->contains(fn ($key) => $row['steps'][$key]['unrecorded']);

            return $row;
        })->filter(fn ($row) => ! empty($row['matches']));

        // Each counter includes all other filters except its own group.
        $phase = $filters['phase'] ?? null;
        $status = $filters['status'] ?? null;
        $byStatus = $status ? $rows->where('status', $status) : $rows;
        $byPhase = $phase ? $rows->where('phase', $phase) : $rows;
        $phaseCounts = ['all' => $byStatus->count()] + $byStatus->countBy('phase')->all();
        $counts = ['all' => $byPhase->count()] + $byPhase->countBy('status')->all();
        $rows = $phase ? $byStatus->where('phase', $phase) : $byStatus;
        $publishedCount = $rows->where('complete', count($selectedTypes))->count();
        $rows = $rows->sortBy(fn ($row) => [
            array_search($row['phase'], array_keys($phases), true),
            ! $row['awaitingOutput'],
            array_search($row['status'], array_keys($statuses), true),
            $row['phase'] === 'open' ? $row['daysToEnd'] : -($row['daysToEnd'] ?? 0),
            $row['project']->project_code, $row['project']->id,
        ])->values();
        $perPage = 15;
        $page = min((int) ($filters['page'] ?? 1), max(1, (int) ceil($rows->count() / $perPage)));
        $projects = (new LengthAwarePaginator($rows->forPage($page, $perPage), $rows->count(), $perPage, $page, [
            'path' => route('primary-outputs.index'),
        ]))->appends($filters);

        $data = compact(
            'projects', 'filters', 'counts', 'phaseCounts', 'phases', 'types', 'statuses', 'today',
            'workFilters', 'taskOptions', 'selfOnly', 'dropdownTypes', 'selectedTypes', 'publishedCount'
        );
        if ($request->ajax()) {
            return response()->json([
                'summary' => view('primary-outputs.summary', $data)->render(),
                'results' => view('primary-outputs.results', $data)->render(),
                'filterCounts' => ['phase' => $phaseCounts, 'status' => $counts],
            ])->header('Cache-Control', 'private, no-store');
        }

        return view('primary-outputs.index', $data + $options + ['outputStages' => OutputPublication::STAGES]);
    }

    private function filterOptions(Collection $rows): array
    {
        $choices = fn (string $field) => $rows->pluck($field)->map(fn ($v) => trim((string) $v))
            ->filter()->unique()->sort()->values();
        $years = $choices('project.start_year')->filter(fn ($year) => preg_match('/^\d{4}$/', $year))->reverse()->values();
        $endYears = $choices('endYear')->reverse()->values();
        $stages = $choices('project.planning_status');
        $leaders = $choices('project.pi_name');
        $projectTypes = $choices('project.project_type')->unique(fn ($type) => Str::lower($type))->values();
        $people = $rows->pluck('allSteps')->flatten(1)->pluck('tasks')->flatten(1)
            ->pluck('people')->flatten(1)->pluck('name')->unique()->sort()->values();

        return compact('years', 'endYears', 'stages', 'leaders', 'people', 'projectTypes');
    }

    // A person, time window and output must all refer to the same task.
    private function matchingTasks(array $row, array $filters): array
    {
        $project = $row['project'];
        $task = $filters['task'] ?? null;
        $work = $filters['work'] ?? ($task ? 'assigned' : null);
        $personName = $filters['person'] ?? null;
        $search = $filters['q'] ?? '';
        if ((isset($filters['year']) && trim((string) $project->start_year) !== (string) $filters['year'])
            || (isset($filters['type']) && Str::lower(trim((string) $project->project_type)) !== Str::lower(trim($filters['type'])))
            || (isset($filters['end_year']) && $row['endYear'] !== (int) $filters['end_year'])
            || (isset($filters['stage']) && trim((string) $project->planning_status) !== $filters['stage'])
            || (isset($filters['pi']) && trim((string) $project->pi_name) !== $filters['pi'])) {
            return [];
        }

        $projectMatches = $search === '' || Str::contains(implode("\n", [
            $project->project_code, $project->project_name_th, $project->project_name_en, $project->pi_name, $project->project_type,
        ]), $search, true);
        $matches = [];
        foreach ($row['steps'] as $key => $step) {
            if ($projectMatches && ! $personName && (! $work || ($work === 'unassigned' && ! $step['people']))) {
                $matches[] = $key;

                continue;
            }
            foreach ($step['people'] as $person) {
                if (($personName && $personName !== $person['name'])
                    || (! $projectMatches && ! Str::contains($person['name'].' '.$step['task'], $search, true))) {
                    continue;
                }
                $included = match ($work) {
                    null, 'assigned' => true,
                    'unassigned' => false,
                    default => $row['phase'] !== 'cancelled' && $step['state'] !== 'done'
                        && $person['periods'][0]['phase'] === $work,
                };
                if ($included) {
                    $matches[] = $key;
                    break;
                }
            }
        }

        return $matches;
    }
}
