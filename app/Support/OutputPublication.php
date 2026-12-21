<?php

namespace App\Support;

use App\Models\BackOfficeTaskOutput;
use App\Models\ExternalOutput;
use App\Models\Output;
use Carbon\CarbonImmutable;

final class OutputPublication
{
    // Most advanced stage first when a type has several unfinished outputs.
    public const STAGES = [
        'awaiting' => 'รอเผยแพร่',
        'review' => 'อยู่ระหว่างพิจารณา',
        'submitted' => 'ส่งแล้ว รอผล',
        'planning' => 'กำลังดำเนินการ',
        'unpublished' => 'ไม่ได้เผยแพร่',
    ];

    public static function isPublishedPaper(Output|BackOfficeTaskOutput|ExternalOutput $output): bool
    {
        // Prefer EA codes over descriptive names such as "EA102 Reports and White Papers".
        $type = trim((string) $output->type);
        $isPaper = preg_match('/^EA\d+/i', $type)
            ? preg_match('/^EA101(?!\d)/i', $type)
            : preg_match('/\b(?:research paper|journal article|publication|paper|article)\b/i', $type);

        return $isPaper && self::forOutput($output)['published'];
    }

    public static function forOutput(Output|BackOfficeTaskOutput|ExternalOutput $output, ?CarbonImmutable $today = null): array
    {
        $external = $output instanceof ExternalOutput;

        return self::assess(
            $output->title,
            $external ? $output->note : $output->project_output,
            $external ? $output->publish_date?->toDateString() : $output->year,
            $today ?? CarbonImmutable::today('Asia/Bangkok'),
        );
    }

    /** @return array{title: string, stage: ?string, date: ?CarbonImmutable, published: bool, status: string} */
    public static function assess(?string $title, ?string $details, ?string $year, CarbonImmutable $today): array
    {
        $markers = [];
        $title = trim(preg_replace_callback(
            '~\(([^()]*)\)|\[([^\[\]]*)\]|（([^（）]*)）~u',
            static function ($match) use (&$markers) {
                $stage = self::marker(end($match));
                if ($stage === null) {
                    return $match[0];
                }
                $markers[$stage] = true;

                return '';
            },
            (string) $title
        ));

        // Only an explicit status or a delimited prefix is a marker. Ordinary
        // titles, links and prose about a previous review must stay intact.
        foreach ([$title, (string) $details] as $text) {
            $text = preg_replace('/^(?:status|สถานะ)\s*[:：]\s*/iu', '', trim($text));
            $prefix = preg_match('/^[(\[（]([^)\]）]+)[)\]）]/u', $text, $match)
                ? $match[1]
                : preg_split('/[:：]|\s+[-–—]\s+|\R/u', $text, 2)[0];
            $stage = self::marker($prefix);
            if ($stage !== null) {
                $markers[$stage] = true;
            }
        }
        $stage = array_key_first(array_intersect_key(self::STAGES, $markers));
        $date = PrimaryOutputDate::parse($year);
        $published = $stage === null && filled($title) && $date !== null && $date <= $today;
        $status = match (true) {
            $published => 'เผยแพร่แล้ว',
            $stage !== null => self::STAGES[$stage],
            blank($title) => 'ไม่ระบุชื่อผลงาน',
            default => $date ? 'ยังไม่ถึงวันเผยแพร่' : 'รอตรวจวันเผยแพร่',
        };

        return compact('title', 'stage', 'date', 'published', 'status');
    }

    private static function marker(string $text): ?string
    {
        $key = trim(preg_replace('/[\s_-]+/u', ' ', strtolower($text)));

        return match ($key) {
            'under review', 'underreview', 'in review', 'under peer review', 'pending review', 'under consideration',
            'รอพิจารณา', 'รอการพิจารณา', 'อยู่ระหว่างพิจารณา', 'อยู่ระหว่างการพิจารณา', 'รอผลการพิจารณา',
            'รอพิจารณาจากวารสาร', 'อยู่ระหว่างการพิจารณาจากวารสาร', 'อยู่ระหว่างการพิจารณาจากสำนักพิมพ์' => 'review',
            'submitted', 'submission', 'resubmitted', 'ส่งบทความแล้ว', 'ส่งวารสารแล้ว' => 'submitted',
            'accepted', 'accepted for publication', 'in press', 'pending publication', 'awaiting publication',
            'รอเผยแพร่', 'รอตีพิมพ์', 'รอการตีพิมพ์', 'รอการเผยแพร่', 'ตอบรับแล้ว' => 'awaiting',
            'planning', 'planing', 'draft', 'first draft', 'drafting', 'in progress', 'in process', 'in preparation',
            'revision', 'under revision', 'minor revision', 'major revision', 'pending', 'ร่าง', 'ฉบับร่าง',
            'อยู่ระหว่างจัดทำ', 'กำลังจัดทำ', 'กำลังดำเนินการ', 'อยู่ระหว่างดำเนินการ', 'อยู่ระหว่างแก้ไข' => 'planning',
            'unpublished', 'not published', 'withdrawn', 'rejected', 'cancelled', 'canceled',
            'ยังไม่เผยแพร่', 'ยังไม่ได้เผยแพร่', 'ถอนบทความ', 'ไม่ผ่านการพิจารณา', 'ยกเลิก' => 'unpublished',
            default => null,
        };
    }
}
