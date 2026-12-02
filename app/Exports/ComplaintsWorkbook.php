<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithProperties;

class ComplaintsWorkbook implements WithMultipleSheets, WithProperties, Export
{
    public function __construct(
        private Builder $query,
        private array $labels,
        private string $generatedFor,
        private bool $withOffice = true,
    ) {}

    public function sheets(): array
    {
        return [
            new ComplaintsExport($this->query, $this->withOffice, $this->generatedFor, $this->labels),
            new ReportDetailsSheet($this->labels, $this->generatedFor, $this->withOffice),
        ];
    }

    public function properties(): array
    {
        return [
            'creator' => 'DENR RDAC IV-A',
            'lastModifiedBy' => 'DENR RDAC IV-A',
            'title' => 'Complaints Report',
            'subject' => 'Complaints report for '.$this->generatedFor,
            'description' => 'Exported from the DENR Region IV-A Complaint Management System.',
            'keywords' => 'DENR, RDAC, complaints, Region IV-A',
            'category' => 'Report',
            'company' => 'Department of Environment and Natural Resources — Region IV-A',
        ];
    }
}
