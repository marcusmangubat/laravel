<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ComplaintsExport implements FromQuery, WithHeadings, WithMapping, WithColumnWidths, WithCustomStartCell, WithEvents, WithTitle
{
    private const HEADER_ROW = 7;

    public function __construct(
        private Builder $query,
        private bool $withOffice = true,
        private string $generatedFor = '',
        private array $labels = [],
    ) {}

    public function query(): QueryBuilder|Builder|Relation
    {
        return $this->query;
    }

    public function title(): string
    {
        return 'Complaints';
    }

    public function startCell(): string
    {
        return 'A'.self::HEADER_ROW;
    }

    public function headings(): array
    {
        $head = ['Reference No.', 'Subject', 'Category', 'Location'];
        if ($this->withOffice) {
            $head[] = 'Office';
        }

        return array_merge($head, ['Status', 'Priority', 'Received', 'Target Date', 'Overdue']);
    }

    public function map(mixed $row): array
    {
        $cells = [
            $row->reference_no,
            $row->title,
            $row->category_name ?? 'Uncategorized',
            implode(', ', array_filter([$row->barangay, $row->municipality, $row->province_name])) ?: '—',
        ];
        if ($this->withOffice) {
            $cells[] = $row->office_name ?? 'Not yet assigned';
        }

        return array_merge($cells, [
            $row->status_name,
            ucfirst((string) $row->priority),
            optional($row->received_at)->format('Y-m-d H:i'),
            optional($row->target_date)->format('Y-m-d'),
            $row->is_overdue ? 'Yes' : 'No',
        ]);
    }

    public function columnWidths(): array
    {
        if ($this->withOffice) {
            return [
                'A' => 20, 'B' => 42, 'C' => 24, 'D' => 32, 'E' => 28,
                'F' => 22, 'G' => 14, 'H' => 18, 'I' => 15, 'J' => 12,
            ];
        }

        return [
            'A' => 20, 'B' => 46, 'C' => 24, 'D' => 34,
            'E' => 22, 'F' => 14, 'G' => 18, 'H' => 15, 'I' => 12,
        ];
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
        $cols = $this->columns();
        $last = $cols['last'];
        $header = self::HEADER_ROW;
        $lastRow = $sheet->getHighestRow();
        $firstData = $header + 1;
        $count = max(0, $lastRow - $header);

        $sheet->getTabColor()->setRGB(ExcelReportTheme::GREEN);

        ExcelReportTheme::banner(
            $sheet,
            $last,
            'DENR REGION IV-A',
            'Complaint Management System    ·    Complaints Report',
        );
        ExcelReportTheme::accentBar($sheet, $last, 3);
        ExcelReportTheme::metaRow($sheet, $last, 4, 'Prepared for', $this->generatedFor !== '' ? $this->generatedFor : 'DENR RDAC IV-A');
        ExcelReportTheme::metaRow($sheet, $last, 5, 'Generated', now('Asia/Manila')->format('F j, Y  g:i A').' PHT');
        ExcelReportTheme::metaRow($sheet, $last, 6, 'This export', $this->scopeLine($count));

        ExcelReportTheme::tableHeader($sheet, "A{$header}:{$last}{$header}", $header);

        $sheet->getStyle("A{$header}:{$last}{$lastRow}")->getFont()->setName('Calibri');

        if ($lastRow >= $firstData) {
            $sheet->getStyle("A{$firstData}:{$last}{$lastRow}")->applyFromArray([
                'font' => ['size' => 10, 'color' => ['rgb' => ExcelReportTheme::INK]],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ]);
            ExcelReportTheme::grid($sheet, "A{$header}:{$last}{$lastRow}");
            ExcelReportTheme::zebra($sheet, $last, $firstData, $lastRow);

            $sheet->getStyle("A{$firstData}:A{$lastRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => ExcelReportTheme::GREEN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            foreach (['B', 'C', 'D', $this->withOffice ? 'E' : null] as $column) {
                if ($column === null) {
                    continue;
                }
                $sheet->getStyle("{$column}{$firstData}:{$column}{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
            }
            foreach ([$cols['status'], $cols['priority'], $cols['received'], $cols['target'], $cols['overdue']] as $column) {
                $sheet->getStyle("{$column}{$firstData}:{$column}{$lastRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            for ($row = $firstData; $row <= $lastRow; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(28);
                $this->tint($sheet, $cols['status'].$row, $this->statusColors((string) $sheet->getCell($cols['status'].$row)->getValue()));
                $this->tint($sheet, $cols['priority'].$row, $this->priorityColors((string) $sheet->getCell($cols['priority'].$row)->getValue()));
                if (strcasecmp((string) $sheet->getCell($cols['overdue'].$row)->getValue(), 'Yes') === 0) {
                    $this->tint($sheet, $cols['overdue'].$row, ['FDE8E8', '9F1239']);
                }
            }
        } else {
            ExcelReportTheme::grid($sheet, "A{$header}:{$last}{$header}");
        }

        $sheet->freezePane('A'.$firstData);
        $sheet->setAutoFilter("A{$header}:{$last}".max($header, $lastRow));
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($header, $header);
        ExcelReportTheme::pageSetup($sheet, 'DENR RDAC IV-A  ·  Complaints Report');
    }

    /** @return array{status: string, priority: string, received: string, target: string, overdue: string, last: string} */
    private function columns(): array
    {
        if ($this->withOffice) {
            return [
                'status' => 'F', 'priority' => 'G', 'received' => 'H',
                'target' => 'I', 'overdue' => 'J', 'last' => 'J',
            ];
        }

        return [
            'status' => 'E', 'priority' => 'F', 'received' => 'G',
            'target' => 'H', 'overdue' => 'I', 'last' => 'I',
        ];
    }

    private function scopeLine(int $count): string
    {
        $records = number_format($count).' '.($count === 1 ? 'record' : 'records');
        $filters = $this->labels === [] || $this->labels === ['No filters (all matching records)']
            ? 'No filters applied'
            : implode('   ·   ', $this->labels);

        return $records.'    ·    '.$filters;
    }

    /** @param  array{0: string, 1: string}|null  $colors */
    private function tint(Worksheet $sheet, string $cell, ?array $colors): void
    {
        if ($colors === null) {
            return;
        }

        $sheet->getStyle($cell)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => $colors[1]], 'size' => 10],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $colors[0]],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
    }

    /** @return array{0: string, 1: string} */
    private function statusColors(string $name): array
    {
        $status = strtolower($name);

        return match (true) {
            str_contains($status, 'resolved'), str_contains($status, 'closed') => ['E8F5EE', '166534'],
            str_contains($status, 'investigat') => ['EEF2FF', '3730A3'],
            str_contains($status, 'rdac') => ['F3E8FF', '6B21A8'],
            str_contains($status, 'info') => ['FFEDD5', '9A3412'],
            str_contains($status, 'assign') => ['FEF3C7', '92400E'],
            str_contains($status, 'review') => ['E0F2FE', '075985'],
            default => ['F1F5F9', '334155'],
        };
    }

    /** @return array{0: string, 1: string}|null */
    private function priorityColors(string $priority): ?array
    {
        return match (strtolower($priority)) {
            'urgent' => ['FDE8E8', '9F1239'],
            'high' => ['FFEDD5', '9A3412'],
            'normal' => ['F1F5F9', '334155'],
            'low' => ['F8FAFC', '64748B'],
            default => null,
        };
    }
}
