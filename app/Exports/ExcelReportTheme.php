<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Shared look for the complaints workbook so both sheets read as one report. */
final class ExcelReportTheme
{
    public const GREEN = '0F3D2E';

    public const GREEN_MID = '15803D';

    public const GOLD = 'C4A35A';

    public const INK = '1F2937';

    public const MUTED = '4B5563';

    public const LINE = 'D1E7DD';

    public const PAPER = 'F7FBF8';

    public const ZEBRA = 'F3FAF6';

    public const WHITE = 'FFFFFF';

    public static function banner(Worksheet $sheet, string $lastColumn, string $title, string $subtitle): void
    {
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', $subtitle);

        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->getRowDimension(2)->setRowHeight(22);

        self::paint($sheet, "A1:{$lastColumn}1", self::GREEN, self::WHITE, 16, true);
        self::paint($sheet, "A2:{$lastColumn}2", self::GREEN_MID, self::WHITE, 12, true);
    }

    public static function accentBar(Worksheet $sheet, string $lastColumn, int $row): void
    {
        $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
        $sheet->getRowDimension($row)->setRowHeight(6);
        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::GOLD],
            ],
        ]);
    }

    public static function sectionBar(Worksheet $sheet, string $lastColumn, int $row, string $label): void
    {
        $sheet->mergeCells("A{$row}:{$lastColumn}{$row}");
        $sheet->setCellValue("A{$row}", $label);
        $sheet->getRowDimension($row)->setRowHeight(20);
        self::paint($sheet, "A{$row}:{$lastColumn}{$row}", self::GREEN_MID, self::WHITE, 11, true);
    }

    public static function metaRow(Worksheet $sheet, string $lastColumn, int $row, string $label, string $value): void
    {
        $sheet->setCellValue("A{$row}", $label);
        if ($lastColumn !== 'A') {
            $sheet->mergeCells("B{$row}:{$lastColumn}{$row}");
        }
        $sheet->setCellValue($lastColumn === 'A' ? "A{$row}" : "B{$row}", $value);

        $lines = max(1, (int) ceil(mb_strlen($value) / 140));
        $sheet->getRowDimension($row)->setRowHeight(min(48, 16 * $lines + 8));

        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 11, 'color' => ['rgb' => self::INK]],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::PAPER],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle("A{$row}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::GREEN]],
            'alignment' => ['indent' => 1, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E5E7EB');
    }

    public static function tableHeader(Worksheet $sheet, string $range, int $row): void
    {
        $sheet->getRowDimension($row)->setRowHeight(24);
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['name' => 'Calibri', 'bold' => true, 'size' => 11, 'color' => ['rgb' => self::WHITE]],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => self::GREEN],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
    }

    public static function grid(Worksheet $sheet, string $range): void
    {
        $sheet->getStyle($range)->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB(self::LINE);
    }

    public static function zebra(Worksheet $sheet, string $lastColumn, int $start, int $end): void
    {
        for ($row = $start; $row <= $end; $row++) {
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA);
            }
        }
    }

    public static function pageSetup(Worksheet $sheet, string $footerLeft, bool $landscape = true): void
    {
        $setup = $sheet->getPageSetup();
        $setup->setOrientation($landscape ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT);
        $setup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $setup->setFitToPage(true);
        $setup->setFitToWidth(1);
        $setup->setFitToHeight(0);
        $setup->setHorizontalCentered(true);

        $sheet->getPageMargins()
            ->setTop(0.55)->setBottom(0.55)
            ->setLeft(0.4)->setRight(0.4)
            ->setHeader(0.25)->setFooter(0.25);

        $sheet->getHeaderFooter()->setOddFooter('&L'.$footerLeft.'&RPage &P of &N');
        $sheet->setShowGridlines(false);
        $sheet->getSheetView()->setZoomScale(110);
        $sheet->setSelectedCells('A1');
    }

    private static function paint(
        Worksheet $sheet,
        string $range,
        string $fill,
        string $font,
        int $size,
        bool $bold,
    ): void {
        $sheet->getStyle($range)->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'bold' => $bold,
                'size' => $size,
                'color' => ['rgb' => $font],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $fill],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);
    }
}
