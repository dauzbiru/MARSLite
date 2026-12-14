<?php

namespace App\Services\Ai;

use App\Models\AiFindingStandard;
use App\Services\AiFindingStandardService;
use App\Services\SafeSpreadsheetRow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use PhpOffice\PhpSpreadsheet\IOFactory;

class AiFindingSpreadsheetService
{
    /**
     * Membaca file master (xlsx, xls, csv) lalu mencari baris header.
     *
     * @return list<array{finding: string, answer: string}>
     */
    public function readImportRows(UploadedFile $file, AiFindingStandardService $normalizer): array
    {
        $extension = $this->detectSpreadsheetType($file->getPathname())
            ?: strtolower($file->getClientOriginalExtension() ?: 'xlsx');
        $sheets = $this->readSpreadsheetSheets($file, $extension);

        foreach ($sheets as $matrix) {
            $parsed = $this->parseMatrix($matrix, $normalizer);
            if ($parsed !== null) {
                return $parsed['rows'];
            }
        }

        $sample = collect($sheets[0] ?? [])->take(3)
            ->map(fn (array $cells) => collect($cells)->take(4)->implode(' | '))
            ->filter()
            ->implode(' / ');

        throw ValidationException::withMessages([
            'file' => 'Header tidak ditemukan. Wajib ada kolom "Temuan" dan "Jawaban Temuan".'
                .($sample !== '' ? " Isi file terbaca: {$sample}" : ''),
        ]);
    }

    public function regenerateExcel(): string
    {
        $directory = storage_path('app/private/ai');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/finding-standards.xlsx';
        $temporaryPath = $directory.'/'.Str::uuid().'.xlsx';
        $writer = new Writer;

        try {
            $writer->openToFile($temporaryPath);
            $writer->addRow(SafeSpreadsheetRow::fromValues(['Temuan', 'Jawaban Temuan']));
            AiFindingStandard::orderBy('finding')->chunk(500, function ($standards) use ($writer): void {
                foreach ($standards as $standard) {
                    $writer->addRow(SafeSpreadsheetRow::fromValues([$standard->finding, $standard->answer]));
                }
            });
        } finally {
            $writer->close();
        }

        if (File::exists($path)) {
            File::delete($path);
        }
        File::move($temporaryPath, $path);

        return $path;
    }

    /**
     * @param  list<list<mixed>>  $matrix
     * @return array{rows: list<array{finding: string, answer: string}>}|null
     */
    private function parseMatrix(array $matrix, AiFindingStandardService $normalizer): ?array
    {
        $findingIndex = null;
        $answerIndex = null;
        $headerRow = null;

        foreach ($matrix as $rowIndex => $cells) {
            if (! is_array($cells)) {
                continue;
            }
            foreach ($cells as $columnIndex => $value) {
                $normalized = mb_strtolower(trim((string) $value));
                if ($findingIndex === null && $normalized === 'temuan') {
                    $findingIndex = $columnIndex;
                }
                if ($answerIndex === null && in_array($normalized, ['jawaban temuan', 'jawaban'], true)) {
                    $answerIndex = $columnIndex;
                }
            }

            if ($findingIndex !== null && $answerIndex !== null) {
                $headerRow = $rowIndex;

                break;
            }

            $findingIndex = null;
            $answerIndex = null;

            if ($rowIndex >= 49) {
                break;
            }
        }

        if ($headerRow === null) {
            return null;
        }

        $rows = [];
        $processed = 0;
        $maxRows = (int) config('app.import_max_rows', 20000);

        foreach ($matrix as $rowIndex => $cells) {
            if ($rowIndex <= $headerRow || ! is_array($cells)) {
                continue;
            }

            if (++$processed > $maxRows) {
                throw ValidationException::withMessages(['file' => 'Jumlah baris melebihi batas import.']);
            }

            $finding = $normalizer->normalizeFinding((string) ($cells[$findingIndex] ?? ''));
            $answer = $normalizer->normalizeAnswer((string) ($cells[$answerIndex] ?? ''));

            if ($finding === '' && $answer === '') {
                continue;
            }

            if ($finding === '' || $answer === '') {
                throw ValidationException::withMessages([
                    'file' => 'Baris '.($rowIndex + 1).': Temuan dan Jawaban Temuan wajib diisi.',
                ]);
            }

            $rows[] = ['finding' => $finding, 'answer' => $answer];
        }

        return $rows === [] ? null : ['rows' => $rows];
    }

    private function detectSpreadsheetType(string $path): ?string
    {
        try {
            return strtolower(IOFactory::identify($path));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return list<list<list<mixed>>>
     */
    private function readSpreadsheetSheets(UploadedFile $file, string $extension): array
    {
        $path = $file->getPathname();

        if (in_array($extension, ['xls', 'csv'], true)) {
            return $this->readWithPhpSpreadsheet($path);
        }

        try {
            $reader = new Reader;
            $sheets = [];
            try {
                $reader->open($path);
                foreach ($reader->getSheetIterator() as $sheet) {
                    $matrix = [];
                    foreach ($sheet->getRowIterator() as $row) {
                        $matrix[] = $row->toArray();
                    }
                    $sheets[] = $matrix;
                }
            } finally {
                $reader->close();
            }

            if ($sheets !== []) {
                return $sheets;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->readWithPhpSpreadsheet($path);
    }

    /** @return list<list<list<mixed>>> */
    private function readWithPhpSpreadsheet(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheets = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheets[] = $sheet->toArray(null, true, false, false);
        }
        $spreadsheet->disconnectWorksheets();

        return $sheets;
    }
}
