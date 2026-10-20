<?php

namespace App\Services;

use App\Models\Program;
use App\Models\SchoolSetting;
use App\Models\Student;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentSpreadsheet
{
    /** @var list<string> */
    public const IMPORT_HEADERS = [
        'full_name', 'email', 'student_number', 'program_code', 'curriculum_code', 'admission_date', 'year_level', 'status', 'section',
    ];

    /** @var list<string> */
    public const TEMPLATE_HEADERS = [
        'Student Name', 'Email Address', 'Student Number', 'Program Code', 'Curriculum Code (optional)',
        'Admission Date (YYYY-MM-DD)', 'Year Level (1-10)', 'Status', 'Section (optional)',
    ];

    /** @var array<string, string> */
    public const HEADER_ALIASES = [
        'student name' => 'full_name',
        'email address' => 'email',
        'student number' => 'student_number',
        'program code' => 'program_code',
        'curriculum code (optional)' => 'curriculum_code',
        'curriculum code' => 'curriculum_code',
        'admission date (yyyy-mm-dd)' => 'admission_date',
        'admission date' => 'admission_date',
        'year level (1-10)' => 'year_level',
        'year level' => 'year_level',
        'status' => 'status',
        'section (optional)' => 'section',
        'section' => 'section',
    ];

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Students');
        $sheet->mergeCells('A1:I1');
        $siteName = SchoolSetting::branding()['site_name'];
        $sheet->setCellValue('A1', Str::upper($siteName).'  |  STUDENT MIGRATION');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType('solid')->getStartColor()->setRGB('173B70');
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A2', 'Enter one student per row below. Required: Student Name, Email Address, Student Number, Program Code, and Year Level.');
        $sheet->getStyle('A2:I2')->getFont()->getColor()->setRGB('475569');
        $sheet->getStyle('A2:I2')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(2)->setRowHeight(30);
        $sheet->mergeCells('A3:I3');
        $sheet->setCellValue('A3', 'Keep the blue column headers as they are. Dates must use YYYY-MM-DD.');
        $sheet->getStyle('A3:I3')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('64748B');
        $sheet->getRowDimension(3)->setRowHeight(22);
        $this->writeRow($sheet, 4, self::TEMPLATE_HEADERS);
        $sheet->getStyle('A4:I4')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A4:I4')->getFill()->setFillType('solid')->getStartColor()->setRGB('1D4ED8');
        $sheet->getStyle('A4:I4')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A5:I204')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('A5:I204')->getBorders()->getBottom()->setBorderStyle('hair')->getColor()->setRGB('DBEAFE');
        $sheet->getRowDimension(4)->setRowHeight(34);
        $sheet->freezePane('A5');
        $sheet->setAutoFilter('A4:I204');
        foreach (['A' => 26, 'B' => 30, 'C' => 22, 'D' => 18, 'E' => 24, 'F' => 28, 'G' => 19, 'H' => 18, 'I' => 20] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        for ($row = 5; $row <= 204; $row++) {
            $validation = $sheet->getCell("G{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(true);
            $validation->setShowDropDown(false);
            $validation->setFormula1('"1,2,3,4,5,6,7,8,9,10"');

            $statusValidation = $sheet->getCell("H{$row}")->getDataValidation();
            $statusValidation->setType(DataValidation::TYPE_LIST);
            $statusValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $statusValidation->setAllowBlank(true);
            $statusValidation->setShowDropDown(false);
            $statusValidation->setFormula1('"active,on_leave,graduated,withdrawn,inactive"');
        }

        $instructions = $spreadsheet->createSheet();
        $instructions->setTitle('Instructions');
        $rows = [
            [$siteName.' student import template'],
            ['Fill one student per row under the blue headers on the Students sheet. Do not rename or reorder the columns.'],
            ['Required: Student Name, Email Address, Student Number, Program Code, and Year Level.'],
            ['Optional: Curriculum Code, Admission Date (YYYY-MM-DD), and Section.'],
            ['Choose Year Level and Status from the dropdowns. Default status is active if left blank.'],
            ['If Section is filled, each student will be enrolled in matching subjects from that section in the current active term.'],
            ['Program Code and Curriculum Code must match the codes in Academic setup.'],
            ['Rows with duplicate emails or student numbers are rejected. Existing accounts are never overwritten.'],
            ['Imported accounts use the temporary password entered by the Registrar and must change it at first login.'],
            ['Available program codes: '.(Program::query()->orderBy('code')->pluck('code')->implode(', ') ?: 'No programs have been set up yet.')],
        ];
        foreach ($rows as $index => $row) {
            $this->writeRow($instructions, $index + 1, $row);
        }
        $instructions->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $instructions->getColumnDimension('A')->setWidth(105);
        $instructions->getStyle('A1:A10')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        return $this->download($spreadsheet, Str::slug($siteName).'-student-import-template.xlsx');
    }

    public function export(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Students');
        $this->writeRow($sheet, 1, self::TEMPLATE_HEADERS);
        $rowNumber = 2;
        Student::query()->with(['user', 'program', 'curriculum', 'enrollments.offering.academicTerm'])->orderBy('student_number')->chunk(500, function ($students) use ($sheet, &$rowNumber): void {
            foreach ($students as $student) {
                $this->writeRow($sheet, $rowNumber++, [
                    $student->user?->name ?? '', $student->user?->email ?? '', $student->student_number,
                    $student->program?->code ?? '', $student->curriculum?->code ?? '',
                    $student->admission_date?->format('Y-m-d') ?? '', (string) $student->year_level, $student->status,
                    $student->enrollments->first(fn ($enrollment): bool => $enrollment->status === 'enrolled' && $enrollment->offering?->academicTerm?->is_current)?->offering?->section ?? '',
                ]);
            }
        });
        $lastRow = max(1, $rowNumber - 1);
        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType('solid')->getStartColor()->setRGB('1D4ED8');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:I{$lastRow}");
        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return $this->download($spreadsheet, Str::slug(SchoolSetting::branding()['site_name']).'-students.xlsx');
    }

    /** @param list<string> $values */
    private function writeRow(Worksheet $sheet, int $row, array $values): void
    {
        foreach ($values as $index => $value) {
            $sheet->setCellValueExplicit([$index + 1, $row], (string) $value, DataType::TYPE_STRING);
        }
    }

    private function download(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(static function () use ($spreadsheet): void {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
