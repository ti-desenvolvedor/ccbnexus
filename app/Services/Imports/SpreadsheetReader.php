<?php

namespace App\Services\Imports;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class SpreadsheetReader
{
    public const MAX_COLUMNS = 30;

    /**
     * Lê a primeira folha útil ("Eventos" quando existir). A primeira linha não vazia é o cabeçalho.
     *
     * @return array{headers: list<string>, rows: list<array{row: int, values: array<string, mixed>}>}
     */
    public function read(string $path, string $extension, int $maxRows, ?string $preferredSheet = null): array
    {
        $extension = strtolower($extension);
        $reader = match ($extension) {
            'xlsx' => new Xlsx,
            'csv', 'txt' => $this->csvReader(),
            default => throw ValidationException::withMessages(['file' => 'Formato não suportado. Envie .xlsx ou .csv.']),
        };

        $reader->setReadDataOnly(true);
        $reader->setReadFilter($this->filter($maxRows + 5));

        if ($reader instanceof Xlsx && $preferredSheet) {
            $names = $reader->listWorksheetNames($path);
            if (in_array($preferredSheet, $names, true)) {
                $reader->setLoadSheetsOnly([$preferredSheet]);
            } else {
                $reader->setLoadSheetsOnly([$names[0] ?? '']);
            }
        }

        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getSheet(0);

        $headers = [];
        $rows = [];
        $highestRow = min($sheet->getHighestDataRow(), $maxRows + 50);
        $highestColumn = min(
            Coordinate::columnIndexFromString($sheet->getHighestDataColumn()),
            self::MAX_COLUMNS
        );

        for ($r = 1; $r <= $highestRow; $r++) {
            $values = [];
            $empty = true;
            for ($c = 1; $c <= $highestColumn; $c++) {
                $value = $sheet->getCell([$c, $r])->getValue();
                if (is_string($value)) {
                    $value = trim($value);
                }
                if ($value !== null && $value !== '') {
                    $empty = false;
                }
                $values[$c] = $value;
            }
            if ($empty) {
                continue;
            }

            if ($headers === []) {
                foreach ($values as $c => $value) {
                    $key = self::headerKey((string) $value);
                    if ($key !== '') {
                        $headers[$c] = $key;
                    }
                }

                continue;
            }

            $assoc = [];
            foreach ($headers as $c => $key) {
                $assoc[$key] = $values[$c] ?? null;
            }
            $rows[] = ['row' => $r, 'values' => $assoc];

            if (count($rows) > $maxRows) {
                throw ValidationException::withMessages([
                    'file' => "A planilha passa de {$maxRows} linhas. Divida em arquivos menores.",
                ]);
            }
        }

        $spreadsheet->disconnectWorksheets();

        return ['headers' => array_values($headers), 'rows' => $rows];
    }

    public static function headerKey(string $value): string
    {
        $value = Str::lower(Str::ascii(trim($value)));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';

        return trim($value, '_');
    }

    private function csvReader(): Csv
    {
        $reader = new Csv;
        $reader->setInputEncoding('UTF-8');
        $reader->setDelimiter(null);

        return $reader;
    }

    private function filter(int $maxRow): IReadFilter
    {
        return new class($maxRow) implements IReadFilter
        {
            public function __construct(private int $maxRow) {}

            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $row <= $this->maxRow
                    && Coordinate::columnIndexFromString($columnAddress) <= SpreadsheetReader::MAX_COLUMNS;
            }
        };
    }
}
