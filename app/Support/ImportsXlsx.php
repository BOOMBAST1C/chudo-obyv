<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

trait ImportsXlsx
{
    /**
     * Read an XLSX file from database/imports and return rows keyed by header names.
     */
    protected function importRows(string $filename, int $sheetIndex = 0): array
    {
        $spreadsheet = IOFactory::load(database_path('imports/'.$filename));
        $sheet = $spreadsheet->getSheet($sheetIndex);
        $raw = $sheet->toArray(null, true, true, false);

        $headers = array_shift($raw) ?? [];
        $rows = [];

        foreach ($raw as $values) {
            if (collect($values)->every(fn ($value) => $value === null || $value === '')) {
                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $key = trim((string) $header);
                if ($key !== '') {
                    $row[$key] = $values[$index] ?? null;
                }
            }
            $rows[] = $row;
        }

        $spreadsheet->disconnectWorksheets();

        return $rows;
    }

    /**
     * Normalize whitespace (including non-breaking spaces) coming from Excel.
     */
    protected function normalizeText(mixed $value): string
    {
        $value = str_replace(["\u{00A0}", "\u{202F}", "\t", "\r", "\n"], ' ', (string) $value);

        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    /**
     * Normalize Excel date values (serial numbers or formatted strings) to Y-m-d.
     */
    protected function excelDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return now()->toDateString();
        }

        if (is_numeric($value) && (float) $value > 20000) {
            return SpreadsheetDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return \Illuminate\Support\Carbon::parse((string) $value)->toDateString();
    }
}
