<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use App\Models\ProjectLog;

class FteRole extends Model
{
    public const PRIMARY_OUTPUT_TASKS = [
        'EA101' => [
            'manuscript' => 'เขียนmanuscript',
            'submit_journal' => 'submit journal',
        ],
        'EA102' => ['report' => 'เขียนเล่มรายงาน'],
        'EA106' => ['policy_brief' => 'เขียน Policy Brief'],
    ];

    public const TASK_DETAILS = [
        'ติดต่อประสานงาน',
        'ประชุมผู้มีส่วนได้ส่วนเสีย (Stakeholder meeting)',
        'review literature',
        'ดำเนินการเอกสารขอทุน/submit ทุน',
        'พัฒนาเครื่องมือและแนวทางในการเก็บข้อมูล',
        'ดำเนินการเอกสารขอirb/submit irb',
        'อบรมพัฒนาศักยภาพ',
        'เก็บข้อมูล',
        'วิเคราะห์ข้อมูล',
        'จัดทำรายงานความก้าวหน้า',
        'ยืนขอขยายระยะเวลาโครงการ',
        self::PRIMARY_OUTPUT_TASKS['EA102']['report'],
        'ส่งเล่มรายงาน เเละ แก้ไขตามข้อเสนอเเนะจากผู้ให้ทุน',
        'ส่งเล่มรายงานฉบับสมบูรณ์',
        'สรุปงบประมาณที่ใช้จริง เเละ ปิดโครงการ',
        self::PRIMARY_OUTPUT_TASKS['EA101']['manuscript'],
        self::PRIMARY_OUTPUT_TASKS['EA101']['submit_journal'],
        'เบิกเงินรางวัลตีพิมพ์/ค่าตอบแทนตีพิมพ์',
        'นำเสนอผลงานวิจัย Oral/Poster presentation',
        'เขียนproposal',
        self::PRIMARY_OUTPUT_TASKS['EA106']['policy_brief'],
        'ประชาสัมพันธ์',
        'จัดนิทรรศการแลกเปลี่ยนเรียนรู้ (Knowledge Sharing)',
        'จัดทำสื่อ / Communication Assets',
        'สร้างโปรเเกรม ฐานข้อมูล เเละ โปรเเกรมที่เกี่ยวข้องกับงานวิจัย',
        'IT and Technical support',
        'ที่ปรึกษาโครงการ',
        'เบิกงบประมาณทุน',
        'พัฒนา Scientific concept note / training program',
    ];

    protected $touches = ['project'];

        protected $fillable = [
        'project_id',
        'role_group',           // ถ้ามีไว้ใช้ก็ปล่อยไว้ได้
        'name',
        'fte_value',
        'fte_value_research',   // ⬅️ เพิ่ม
         'hours',
        'job_detail',
        'start_date',
        'end_date',
        'task_detail'
    ];

    protected $casts = [
        'fte_value' => 'float',
        'fte_value_research' => 'float', // ⬅️ เพิ่ม
         'hours' => 'float',   // ⬅️ เพิ่มตรงนี้

    ];
    // ==== Log ทุก action ที่เกี่ยวกับ FTE ====
    protected static function booted()
    {
        // Log create
        static::created(function ($fte) {
            ProjectLog::create([
                'project_id'      => $fte->project_id,
                'user_id'         => Auth::id() ?? null,
                'project_name_th' => $fte->project->project_name_th ?? '',
                'action'          => 'fte_create',
                'changes'         => ProjectLog::sanitizeChanges($fte->toArray()),
            ]);
        });

        // Log update
        static::updating(function ($fte) {
            $changes = ProjectLog::buildUpdateChanges($fte);
            if (!empty($changes)) {
                ProjectLog::create([
                    'project_id'      => $fte->project_id,
                    'user_id'         => Auth::id() ?? null,
                    'project_name_th' => $fte->project->project_name_th ?? '',
                    'action'          => 'fte_update',
                    'changes'         => $changes,
                ]);
            }
        });

        // Log delete
        static::deleting(function ($fte) {
            ProjectLog::create([
                'project_id'      => $fte->project_id,
                'user_id'         => Auth::id() ?? null,
                'project_name_th' => $fte->project->project_name_th ?? '',
                'action'          => 'fte_delete',
                'changes'         => ProjectLog::sanitizeChanges($fte->toArray()),
            ]);
        });

        
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
