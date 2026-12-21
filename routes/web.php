<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\FteController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\BackOfficeActionLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TaskLinkController;
use App\Http\Controllers\AiDashboardController;
use App\Http\Controllers\OutputController;
use App\Http\Controllers\PrimaryOutputController;
use App\Http\Controllers\BackOfficeController;
use App\Http\Controllers\UserActivityLogController;
use App\Http\Controllers\TermsAcceptanceController;


use App\Http\Controllers\DocumentController;
use App\Http\Controllers\Auth\OtpPasswordResetController;

Route::get('/falldocs', [DocumentController::class, 'gate'])->name('docs.index');
Route::get('/falldocs/login', [DocumentController::class, 'login'])->name('docs.login'); // <= GET
Route::get('/falldocs/secure', [DocumentController::class, 'index'])
     ->name('docs.secure')->middleware('signed');
Route::get('/docs/logout', [DocumentController::class, 'logout'])->name('docs.logout');   // แนะนำให้เป็น GET


// 🌐 หน้าหลัก
Route::get('/', function () {
    // return view('welcome');
    
});
Route::redirect('/', '/login');           // 302 ชั่วคราว (แนะนำ)

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [OtpPasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/forgot-password', [OtpPasswordResetController::class, 'sendOtp'])->name('password.email');
    Route::get('/reset-password', [OtpPasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [OtpPasswordResetController::class, 'reset'])->name('password.update');
});

Route::get('/seminar', [OutputController::class, 'seminar'])->name('seminar');

Route::middleware(['auth'])->group(function () {
    Route::get('/terms/accept', [TermsAcceptanceController::class, 'show'])->name('terms.accept');
    Route::post('/terms/accept', [TermsAcceptanceController::class, 'store'])->name('terms.accept.store');
});

Route::middleware(['auth'])->group(function () {
    Route::view('/user-guide', 'user_guide')->name('user_guide');

    // Admin-only Dev Guide
    Route::get('/dev-guide', function () {
        $user = auth()->user();
        if (!$user || !$user->isAdminEquivalent()) {
            abort(403);
        }
        return view('dev_guide');
    })->name('dev_guide');
});



Route::middleware(['auth'])->group(function () {

    Route::prefix('rm/ai-dashboard')->name('rm.ai_dashboard.')->group(function () {

        // 🧠 หน้าเว็บ (ROOT ของ dashboard)
        Route::get('/', function () {
            return view('rm.ai_dashboard');
        })->name('index');

        // 🔥 endpoint กลาง (AI วิเคราะห์หลายมิติ)
        Route::post('/analyze', [AiDashboardController::class, 'analyze'])
            ->name('analyze');

        // 🔹 endpoint ตามมิติ
        Route::post('/metrics/projects', [AiDashboardController::class, 'projectsMetric'])->name('metrics.projects');
        Route::post('/metrics/budget',   [AiDashboardController::class, 'budgetMetric'])->name('metrics.budget');
        Route::post('/metrics/fte',      [AiDashboardController::class, 'fteMetric'])->name('metrics.fte');
        Route::post('/metrics/output',   [AiDashboardController::class, 'outputMetric'])->name('metrics.output');
        Route::post('/metrics/status',   [AiDashboardController::class, 'statusMetric'])->name('metrics.status');
        Route::post('/metrics/irb',      [AiDashboardController::class, 'irbMetric'])->name('metrics.irb');
    });
});




use App\Http\Controllers\AgentController;

Route::middleware(['auth'])->group(function () {

    // สำหรับ Blade เดิม
    Route::prefix('rm/agent')->name('rm.agent.')->group(function () {
        Route::post('/ask',  [AgentController::class, 'ask'])->name('ask');   // POST /rm/agent/ask
        Route::get('/diag',  [AgentController::class, 'diagGemini'])->name('diag'); // GET /rm/agent/diag
    });

    // API ภายใน (เรียกจากหน้าเดิมได้ด้วย)
    Route::prefix('agent')->name('agent.')->group(function () {
        Route::post('/rag/reindex', [AgentController::class, 'ragReindex'])->name('rag.reindex');
        Route::post('/rag/ask',     [AgentController::class, 'ragAsk'])->name('rag.ask');
        Route::post('/fc/fte',      [AgentController::class, 'fcFteOverrun'])->name('fc.fte');
        Route::post('/fc/irb',      [AgentController::class, 'fcIrbExpiry'])->name('fc.irb');
        Route::post('/fc/delay',    [AgentController::class, 'fcDelayRisk'])->name('fc.delay');
        Route::post('/fc/output',   [AgentController::class, 'fcOutputProb'])->name('fc.output');
    });

});


// 🔐 Auth + Dashboard
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    // Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/new', [DashboardController::class, 'commandCenter'])->name('dashboard.command-center');
    Route::get('/overview', [OverviewController::class, 'index'])->name('overview');
});

use App\Http\Controllers\ProjectLogController;

Route::middleware(['auth'])->group(function () {
    Route::get('/project-logs', [ProjectLogController::class, 'index'])->name('project_logs.index');
    Route::get('/back-office-action-logs', [BackOfficeActionLogController::class, 'index'])->name('back_office_action_logs.index');
    Route::get('/back-office-action-logs/{id}', [BackOfficeActionLogController::class, 'show'])->name('back_office_action_logs.show')->whereNumber('id');
    Route::get('/user-activity-logs', [UserActivityLogController::class, 'index'])->name('user_activity_logs.index');
    Route::get('/project-logs/project-suggestions', [ProjectLogController::class, 'projectSuggestions'])->name('project_logs.project_suggestions');
    Route::get('/project-logs/export', [ProjectLogController::class, 'export'])->name('project_logs.export');
    Route::delete('/project-logs/purge-old', [ProjectLogController::class, 'purgeOld'])->name('project_logs.purge_old');
    Route::get('/project-logs/{id}', [ProjectLogController::class, 'show'])->name('project_logs.show')->whereNumber('id');
    Route::delete('/project-logs/{id}', [ProjectLogController::class, 'destroy'])->name('project_logs.destroy')->whereNumber('id');
    // ดู log เฉพาะโปรเจค
    Route::get('/projects/{project}/logs', [ProjectLogController::class, 'projectLogs'])->name('project_logs.project');
});


use App\Http\Controllers\ProgressReportController;
Route::middleware(['auth'])->group(function () {
   Route::resource('projects.progress_reports', ProgressReportController::class);
});


use App\Http\Controllers\TaskController;
use App\Http\Controllers\GanttController;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/rm/projects/{project}/gantt', [GanttController::class, 'index'])->name('projects.gantt');
    Route::get('/rm/projects/{project}/gantt/export', [GanttController::class, 'export'])->name('projects.gantt.export');

    // Gantt Tasks
    Route::get('/projects/{project}/tasks', [TaskController::class, 'index']);
    Route::get('/projects/{project}/fte-tasks', [TaskController::class, 'fteTasks']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::put('/tasks/{task}', [TaskController::class, 'update']);
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);
    Route::post('/tasks/bulk-save', [TaskController::class, 'bulkSave']); // ✅ เพิ่มตรงนี้

    // Gantt Links

    // Route::post('/task-links', [TaskController::class, 'storeLink']);
    // Route::delete('/task-links/{id}', [TaskController::class, 'destroyLink']);
    // Route::resource('/task-links', TaskLinkController::class)->only([
    //     'store',
    //     'update',
    //     'destroy'

    // ]);
    Route::resource('/task-links', TaskLinkController::class)->only([
        'index',
        'store',
        'update',
        'destroy'
    ]);
    Route::get('/projects/{project}/task-links', [TaskLinkController::class, 'projectLinks']);
});





Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/user', [UserController::class, 'index'])->name('users.index');
    Route::get('/user/manage', [UserController::class, 'manageList'])->name('users.manage');
    Route::put('/user/{user}/role', [UserController::class, 'updateRole'])->name('users.updateRole');

    Route::get('/user/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/user', [UserController::class, 'store'])->name('users.store');

    Route::get('/user/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/user/{user}', [UserController::class, 'update'])->name('users.update');

    Route::delete('/user/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});

    // เปรียบเทียบข้อมูล FTE API AJAX
    Route::get('/fte/compare-data', [FteController::class, 'compareData'])->name('fte.compareData');


// 📁 กลุ่มงานวิจัย (prefix: /rm)
Route::middleware(['auth'])->prefix('rm')->group(function () {

    // ✅ หน้าแรกของ /rm = index ของโครงการ
    Route::get('/', [ProjectController::class, 'index'])->name('projects.index');

    // ✅ สร้างโครงการ
    Route::get('/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/', [ProjectController::class, 'store'])->name('projects.store');

    // ✅ แก้ไขโครงการ
    Route::get('/edit/{project}', [ProjectController::class, 'edit'])->name('projects.edit');
    Route::get('/projects/{project}/fte-snapshot', [ProjectController::class, 'fteSnapshot'])->name('projects.fte.snapshot');
    Route::put('/update/{project}', [ProjectController::class, 'update'])->name('projects.update');

    // ✅ เส้นทางอื่น ๆ
    Route::get('/fte', [FteController::class, 'index'])->name('fte.index');
    Route::get('/fte/projects', [FteController::class, 'projectIndex'])->name('fte.project.index');
    Route::get('/wfa', [FteController::class, 'wfaIndex'])->name('wfa.index');
    Route::get('/wfa/create', [FteController::class, 'wfaCreate'])->name('wfa.create');
    Route::post('/wfa', [FteController::class, 'wfaStore'])->name('wfa.store');
    Route::get('/wfa/{wfaReport}/edit', [FteController::class, 'wfaEdit'])->name('wfa.edit');
    Route::put('/wfa/{wfaReport}', [FteController::class, 'wfaUpdate'])->name('wfa.update');
    Route::delete('/wfa/{wfaReport}', [FteController::class, 'wfaDestroy'])->name('wfa.destroy');
    Route::get('/wfa/{wfaReport}/pdf/{filename?}', [FteController::class, 'wfaPdf'])->name('wfa.pdf');
    Route::get('/wfa/{wfaReport}/word', [FteController::class, 'wfaWord'])->name('wfa.word');
    Route::get('/fte/{person}/detail', [FteController::class, 'detail'])->name('fte.detail');
    Route::get('/fte/project/{project}', [FteController::class, 'projectDetail'])->name('fte.project.detail');
    Route::get('/fte/project/{project}/pdf', [FteController::class, 'projectPdf'])->name('fte.project.pdf');
    Route::get('/fte/{person}/pdf', [FteController::class, 'exportPdf'])->name('fte.pdf');
    Route::get('/fte/{person}/word', [FteController::class, 'exportWord'])->name('fte.word');
    Route::get('/outputs', [OutputController::class, 'index'])->name('outputs.index');
    Route::get('/outputs/primary', [PrimaryOutputController::class, 'index'])->name('primary-outputs.index');
    Route::get('/outputs/items/{source}/{id}/edit', [OutputController::class, 'editOutputItem'])->name('outputs.items.edit');
    Route::put('/outputs/items/{source}/{id}', [OutputController::class, 'updateOutputItem'])->name('outputs.items.update');
    Route::get('/outputs/pdf', [OutputController::class, 'outputsPdf'])->name('outputs.pdf');
    Route::get('/outputs/excel', [OutputController::class, 'outputsExcel'])->name('outputs.excel');
    Route::get('/outputs/people', [OutputController::class, 'people'])->name('outputs.people');
    Route::get('/outputs/people/{person}', [OutputController::class, 'personShow'])->name('outputs.people.show');
    Route::get('/outputs/people/{person}/pdf', [OutputController::class, 'personPdf'])->name('outputs.people.pdf');
    Route::get('/outputs/visualization', [OutputController::class, 'visualization'])->name('outputs.visualization');
    Route::get('/outputs/link-previews/{preview}/image', [OutputController::class, 'linkPreviewImage'])->name('outputs.link-previews.image');
    Route::get('/outputs/visualization/pdf', [OutputController::class, 'visualizationPdf'])->name('outputs.visualization.pdf');
    Route::post('/outputs/visualization/sections', [OutputController::class, 'updateVisualizationSectionVisibility'])->name('outputs.visualization.sections.update');
    Route::post('/outputs/visualization/theme-gap-ai', [OutputController::class, 'rewriteVisualizationThemeGap'])->name('outputs.visualization.theme-gap-ai');
    Route::get('/outputs/project-data-quality', [ProjectController::class, 'dataQualityReport'])->name('outputs.project-data-quality');
    Route::patch('/outputs/project-data-quality/{project}/quick-fix', [ProjectController::class, 'dataQualityQuickFix'])->name('outputs.project-data-quality.quick-fix');
    Route::get('/outputs/project-data-quality/pdf', [ProjectController::class, 'dataQualityReportPdf'])->name('outputs.project-data-quality.pdf');
    Route::get('/outputs/project-data-quality/excel', [ProjectController::class, 'dataQualityReportExcel'])->name('outputs.project-data-quality.excel');
    Route::get('/outputs/papers', [OutputController::class, 'papers'])->name('outputs.papers');
    Route::get('/outputs/external-academic', [OutputController::class, 'externalAcademic'])->name('outputs.external-academic');
    Route::get('/outputs/external-academic/create', [OutputController::class, 'externalAcademicCreate'])->name('outputs.external-academic.create');
    Route::get('/outputs/external-academic/{externalOutput}/edit', [OutputController::class, 'externalAcademicEdit'])->name('outputs.external-academic.edit');
    Route::get('/outputs/external-academic/{externalOutput}', [OutputController::class, 'externalAcademicShow'])->name('outputs.external-academic.show');
    Route::post('/outputs/external-academic', [OutputController::class, 'storeExternalAcademic'])->name('outputs.external-academic.store');
    Route::post('/outputs/external-academic/{externalOutput}/move-to-project', [OutputController::class, 'moveExternalAcademicToProject'])->name('outputs.external-academic.move-to-project');
    Route::put('/outputs/external-academic/{externalOutput}', [OutputController::class, 'updateExternalAcademic'])->name('outputs.external-academic.update');
    Route::delete('/outputs/external-academic/{externalOutput}', [OutputController::class, 'destroyExternalAcademic'])->name('outputs.external-academic.destroy');
    Route::get('/outputs/papers/pdf', [OutputController::class, 'papersPdf'])->name('outputs.papers.pdf');
    Route::get('/outputs/papers/excel', [OutputController::class, 'papersExcel'])->name('outputs.papers.excel');
    Route::get('/outputs/presentations', [OutputController::class, 'presentations'])->name('outputs.presentations');
    Route::get('/outputs/presentations/pdf', [OutputController::class, 'presentationsPdf'])->name('outputs.presentations.pdf');
    Route::get('/outputs/presentations/excel', [OutputController::class, 'presentationsExcel'])->name('outputs.presentations.excel');
    Route::get('/outputs/textbooks', [OutputController::class, 'textbooks'])->name('outputs.textbooks');
    Route::get('/outputs/textbooks/pdf', [OutputController::class, 'textbooksPdf'])->name('outputs.textbooks.pdf');
    Route::get('/outputs/textbooks/excel', [OutputController::class, 'textbooksExcel'])->name('outputs.textbooks.excel');
    Route::get('/back-office', [BackOfficeController::class, 'index'])->name('back_office.index');
    Route::get('/back-office/create', [BackOfficeController::class, 'create'])->name('back_office.create');
    Route::post('/back-office', [BackOfficeController::class, 'store'])->name('back_office.store');
    Route::get('/back-office/{task}', [BackOfficeController::class, 'show'])->name('back_office.show');
    Route::post('/back-office/{task}/entries', [BackOfficeController::class, 'storeEntry'])->name('back_office.entries.store');
    Route::put('/back-office/{task}/entries/{entry}', [BackOfficeController::class, 'updateEntry'])->name('back_office.entries.update');
    Route::delete('/back-office/{task}/entries/{entry}', [BackOfficeController::class, 'destroyEntry'])->name('back_office.entries.destroy');
    Route::post('/back-office/{task}/outputs', [BackOfficeController::class, 'storeOutput'])->name('back_office.outputs.store');
    Route::put('/back-office/{task}/outputs/{output}', [BackOfficeController::class, 'updateOutput'])->name('back_office.outputs.update');
    Route::delete('/back-office/{task}/outputs/{output}', [BackOfficeController::class, 'destroyOutput'])->name('back_office.outputs.destroy');
    Route::get('/back-office/{task}/edit', [BackOfficeController::class, 'edit'])->name('back_office.edit');
    Route::put('/back-office/{task}', [BackOfficeController::class, 'update'])->name('back_office.update');
    Route::delete('/back-office/{task}', [BackOfficeController::class, 'destroy'])->name('back_office.destroy');
    Route::get('/back-office/{task}/pdf', [BackOfficeController::class, 'pdf'])->name('back_office.pdf');



    // 🆕 เพิ่มรายละเอียดโครงการ
    Route::get('/projects/export/list', [ProjectController::class, 'exportList'])->name('projects.export');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::post('/projects/{project}/duplicate', [ProjectController::class, 'duplicate'])->name('projects.duplicate');

    // 🆕 PDF Export
    Route::get('/projects/{project}/pdf', [ProjectController::class, 'exportPdf'])->name('projects.pdf');

    // delete data 
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    // check project name
    Route::post('/projects/check-name', [ProjectController::class, 'checkProjectName'])->name('projects.checkName');

});


use App\Http\Controllers\FteRoleController;

Route::middleware(['auth'])->group(function () {
    // หน้าแสดงฟอร์ม FTE ซ้าย/ขวา
    Route::get('/projects/{project}/fte', [FteRoleController::class, 'index'])
        ->name('projects.fte.index');

    // (มีแล้วจากก่อนหน้า) เซฟแบบ bulk
    Route::put('/projects/{project}/fte', [FteRoleController::class, 'bulkUpdate'])
        ->name('projects.fte.update');
});
