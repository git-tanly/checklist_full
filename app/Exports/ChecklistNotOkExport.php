<?php

namespace App\Exports;

use App\Models\ChecklistAnswer;
use App\Models\ChecklistSubmission;
use App\Models\ChecklistSubmissionRevisionAnswer;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ChecklistNotOkExport
{
    public function __construct(
        private readonly ?string $startDate = null,
        private readonly ?string $endDate = null,
        private readonly ?array $restaurantIds = null,
        private readonly ?int $sectionId = null,
        private readonly ?string $sessionType = null,
        private readonly ?string $status = null,
    ) {}

    /**
     * @return array{file: string, filename: string}
     */
    public function export(): array
    {
        $rows = $this->rows();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap NOT OK');

        $headers = [
            'Tanggal',
            'Outlet',
            'Section',
            'Sesi',
            'Staff',
            'Check Point',
            'Key Check Point',
            'Jawaban',
            'Standar',
            'Remarks',
            'Status Verifikasi',
            'Sumber',
            'Waktu Submit',
        ];

        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col.'1', $header);
            $sheet->getStyle($col.'1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '172A40'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $col++;
        }

        $row = 2;
        foreach ($rows as $item) {
            $sheet->setCellValueExplicit('A'.$row, $item['date'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('B'.$row, self::safeText($item['restaurant']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('C'.$row, self::safeText($item['section']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('D'.$row, ucfirst($item['session_type']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E'.$row, self::safeText($item['employee']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('F'.$row, self::safeText($item['check_point']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('G'.$row, self::safeText($item['key_check_point'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('H'.$row, self::safeText($item['answer']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('I'.$row, self::safeText($item['standard']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('J'.$row, self::safeText($item['remarks'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('K'.$row, ucfirst($item['status']), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('L'.$row, $item['source'] === 'archive' ? 'Arsip (Ditolak)' : 'Aktif', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('M'.$row, $item['submitted_at'] ?? '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $row++;
        }

        $lastCol = 'M';
        foreach (range('A', $lastCol) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        if ($row > 2) {
            $sheet->getStyle('A1:'.$lastCol.($row - 1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CCCCCC'],
                    ],
                ],
            ]);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'Rekap_NOT_OK_'.$this->startDate.'_sd_'.($this->endDate ?? now()->toDateString()).'_'.date('Ymd_His').'.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), 'notok_');
        $tempFile .= '.xlsx';
        $writer->save($tempFile);

        return ['file' => $tempFile, 'filename' => $filename];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(): Collection
    {
        $active = ChecklistAnswer::query()
            ->where('result', 'not_ok')
            ->with([
                'submission.restaurant:id,code,name',
                'submission.section:id,name',
                'submission.employee:id,name,position',
            ])
            ->when($this->restaurantIds !== null, fn ($q) => $q->whereHas('submission', fn ($s) => $s->whereIn('restaurant_id', $this->restaurantIds)))
            ->when($this->sectionId, fn ($q) => $q->whereHas('submission', fn ($s) => $s->where('section_id', $this->sectionId)))
            ->when($this->sessionType, fn ($q) => $q->whereHas('submission', fn ($s) => $s->where('session_type', $this->sessionType)))
            ->when($this->status, fn ($q) => $q->whereHas('submission', fn ($s) => $s->where('status', $this->status)))
            ->when($this->startDate, fn ($q) => $q->whereHas('submission', fn ($s) => $s->whereDate('date', '>=', $this->startDate)))
            ->when($this->endDate, fn ($q) => $q->whereHas('submission', fn ($s) => $s->whereDate('date', '<=', $this->endDate)))
            ->get()
            ->map(fn ($answer) => $this->mapRow($answer, 'active'));

        $archived = ChecklistSubmissionRevisionAnswer::query()
            ->where('result', 'not_ok')
            ->with([
                'revision.restaurant:id,code,name',
                'revision.section:id,name',
                'revision.employee:id,name,position',
            ])
            ->when($this->restaurantIds !== null, fn ($q) => $q->whereHas('revision', fn ($s) => $s->whereIn('restaurant_id', $this->restaurantIds)))
            ->when($this->sectionId, fn ($q) => $q->whereHas('revision', fn ($s) => $s->where('section_id', $this->sectionId)))
            ->when($this->sessionType, fn ($q) => $q->whereHas('revision', fn ($s) => $s->where('session_type', $this->sessionType)))
            ->when($this->status, fn ($q) => $q->whereHas('revision.submission', fn ($s) => $s->where('status', $this->status)))
            ->when($this->startDate, fn ($q) => $q->whereHas('revision', fn ($s) => $s->whereDate('date', '>=', $this->startDate)))
            ->when($this->endDate, fn ($q) => $q->whereHas('revision', fn ($s) => $s->whereDate('date', '<=', $this->endDate)))
            ->get()
            ->map(fn ($answer) => $this->mapRow($answer, 'archive'));

        return $active->concat($archived)
            ->sortByDesc(fn ($item) => $item['date'].' '.$item['submitted_at'])
            ->values();
    }

    private function mapRow($answer, string $source): array
    {
        $parent = $source === 'archive' ? $answer->revision : $answer->submission;

        // Foto bukti koreksi untuk baris arsip: ambil dari jawaban aktif
        // pada submission + pertanyaan yang sama (bukti koreksi terkini).
        $photoAnswerId = $answer->id;
        $photoPath = $answer->correction_photo_path ?? null;
        $correctionNote = $answer->correction_note ?? null;
        $staffPhotoPath = $answer->photo_path ?? null;

        $displayStatus = $parent?->status ?? '';

        if ($source === 'archive' && $parent?->submission_id) {
            // Status yang ditampilkan mengikuti submission aktif terkini,
            // bukan snapshot status revision saat koreksi/penolakan.
            $displayStatus = ChecklistSubmission::query()
                ->whereKey($parent->submission_id)
                ->value('status') ?? $displayStatus;

            if ($answer->question_id !== null) {
                $activeAnswer = ChecklistAnswer::query()
                    ->where('submission_id', $parent->submission_id)
                    ->where('question_id', $answer->question_id)
                    ->first(['id', 'correction_photo_path', 'correction_note', 'photo_path']);

                if ($activeAnswer !== null) {
                    if ($activeAnswer->correction_photo_path) {
                        $photoAnswerId = $activeAnswer->id;
                        $photoPath = $activeAnswer->correction_photo_path;
                    }
                    if ($activeAnswer->correction_note) {
                        $correctionNote = $activeAnswer->correction_note;
                    }
                    if (! $staffPhotoPath && $activeAnswer->photo_path) {
                        $staffPhotoPath = $activeAnswer->photo_path;
                    }
                }
            }
        }

        $answerText = $answer->answer_type === 'number'
            ? trim(((string) $answer->answer_number).' '.((string) ($answer->unit ?? '')))
            : ($answer->answer_boolean ? 'Yes' : 'No');

        $standardParts = [];
        if ($answer->temp_max !== null) {
            $standardParts[] = '<= '.((string) $answer->temp_max).' '.((string) ($answer->unit ?? ''));
        }
        if ($answer->std_min !== null || $answer->std_max !== null) {
            $standardParts[] = trim(((string) ($answer->std_min ?? '')).' - '.((string) ($answer->std_max ?? '')).' '.((string) ($answer->unit ?? '')));
        }

        return [
            'date' => $parent?->date?->format('Y-m-d') ?? '',
            'restaurant' => $parent?->restaurant ? $parent->restaurant->code.' — '.$parent->restaurant->name : '',
            'section' => $parent?->section?->name ?? '',
            'session_type' => $parent?->session_type ?? '',
            'employee' => $parent?->employee ? $parent->employee->name.' ('.$parent->employee->position.')' : '',
            'check_point' => $answer->check_point,
            'key_check_point' => $answer->key_check_point,
            'answer' => $answerText,
            'standard' => implode(' / ', $standardParts),
            'remarks' => $answer->remarks,
            'correction_note' => $correctionNote,
            'correction_photo_path' => $photoPath,
            'staff_photo_path' => $staffPhotoPath,
            'photo_answer_id' => $photoAnswerId,
            'status' => $displayStatus,
            'source' => $source,
            'submitted_at' => $parent?->submitted_at?->format('Y-m-d H:i') ?? '',
            'answer_model' => $answer,
            'parent' => $parent,
        ];
    }

    private static function safeText(?string $value): string
    {
        $value = (string) ($value ?? '');

        if ($value !== '' && preg_match('/^[=+@\t\r-]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
