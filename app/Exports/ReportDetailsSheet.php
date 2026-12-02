<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportDetailsSheet implements FromArray, WithTitle, WithColumnWidths, WithEvents
{
    public function __construct(
        private array $labels,
        private string $generatedFor,
        private bool $regional,
    ) {}

    public function title(): string
    {
        return 'Report details';
    }

    public function columnWidths(): array
    {
        return ['A' => 28, 'B' => 78];
    }

    public function array(): array
    {
        $rows = [
            ['DENR REGION IV-A', ''],
            ['Complaint Management System    ·    Report Details', ''],
            ['', ''],
            ['REPORT INFORMATION', ''],
            ['Item', 'Detail'],
            ['Prepared for', $this->generatedFor !== '' ? $this->generatedFor : 'DENR RDAC IV-A'],
            ['Generated', now('Asia/Manila')->format('F j, Y  g:i A').' PHT'],
            ['Coverage', $this->regional ? 'Regional report — all offices' : 'Field office report — this office only'],
            ['FILTERS APPLIED', ''],
            ['Filter', 'Value'],
        ];

        foreach ($this->labels as $label) {
            $rows[] = $this->splitLabel((string) $label);
        }

        $rows[] = ['', ''];
        $rows[] = ['Exported from the DENR RDAC IV-A Complaint Management System. The Complaints sheet lists every record that matched these filters at the time of export.', ''];

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $this->design($event->sheet->getDelegate());
            },
        ];
    }

    private function design(Worksheet $sheet): void
    {
        $filterCount = count($this->labels);
        $filterStart = 11;
        $filterEnd = 10 + $filterCount;
        $noteRow = $filterCount === 0 ? 12 : $filterEnd + 2;

        $sheet->getTabColor()->setRGB(ExcelReportTheme::GREEN_MID);

        ExcelReportTheme::banner(
            $sheet,
            'B',
            'DENR REGION IV-A',
            'Complaint Management System    ·    Report Details',
        );
        ExcelReportTheme::accentBar($sheet, 'B', 3);
        ExcelReportTheme::sectionBar($sheet, 'B', 4, 'REPORT INFORMATION');
        ExcelReportTheme::tableHeader($sheet, 'A5:B5', 5);
        ExcelReportTheme::sectionBar($sheet, 'B', 9, 'FILTERS APPLIED');
        ExcelReportTheme::tableHeader($sheet, 'A10:B10', 10);

        $sheet->getStyle('A6:B8')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 11, 'color' => ['rgb' => ExcelReportTheme::INK]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A6:A8')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => ExcelReportTheme::GREEN]],
            'alignment' => ['indent' => 1, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('B6:B8')->getAlignment()->setIndent(1);
        foreach ([6, 7, 8] as $row) {
            $sheet->getRowDimension($row)->setRowHeight(22);
        }

        if ($filterCount > 0) {
            $sheet->getStyle("A{$filterStart}:B{$filterEnd}")->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 11, 'color' => ['rgb' => ExcelReportTheme::INK]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);

            for ($row = $filterStart; $row <= $filterEnd; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(22);
                $value = (string) $sheet->getCell("B{$row}")->getValue();
                if ($value === '') {
                    $sheet->mergeCells("A{$row}:B{$row}");
                    $sheet->getStyle("A{$row}")->getFont()->setItalic(true)->getColor()->setRGB(ExcelReportTheme::MUTED);
                } else {
                    $sheet->getStyle("A{$row}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => ExcelReportTheme::GREEN]],
                        'alignment' => ['indent' => 1, 'vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("B{$row}")->getAlignment()->setIndent(1);
                }
            }

            ExcelReportTheme::zebra($sheet, 'B', $filterStart, $filterEnd);
            ExcelReportTheme::grid($sheet, "A10:B{$filterEnd}");
        }

        ExcelReportTheme::zebra($sheet, 'B', 6, 8);
        ExcelReportTheme::grid($sheet, 'A5:B8');

        $sheet->mergeCells("A{$noteRow}:B{$noteRow}");
        $sheet->getRowDimension($noteRow)->setRowHeight(36);
        $sheet->getStyle("A{$noteRow}:B{$noteRow}")->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'italic' => true,
                'size' => 10,
                'color' => ['rgb' => ExcelReportTheme::MUTED],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
                'indent' => 1,
            ],
        ]);
        $sheet->getStyle("A{$noteRow}:B{$noteRow}")->getBorders()->getTop()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');

        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 2);
        ExcelReportTheme::pageSetup($sheet, 'DENR RDAC IV-A  ·  Report Details', false);
    }

    /** @return array{0: string, 1: string} */
    private function splitLabel(string $label): array
    {
        $parts = explode(': ', $label, 2);
        if (count($parts) === 2) {
            return [$parts[0], $parts[1]];
        }

        return [$label, ''];
    }
}
