<?php

namespace App\Http\Controllers;

use App\Models\KegiatanKelompok;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use XMLWriter;
use ZipArchive;

class KegiatanKelompokExportController extends Controller
{
    /**
     * @var list<string>
     */
    private const HEADERS = [
        'Tanggal Kegiatan',
        'Nama Kelompok',
        'Jenis Kegiatan',
        'Keterangan',
    ];

    public function export(string $format): BinaryFileResponse|StreamedResponse
    {
        return match ($format) {
            'csv' => $this->csvResponse($this->activitiesQuery()),
            'xlsx' => $this->xlsxResponse($this->activitiesQuery()),
            default => abort(404),
        };
    }

    private function activitiesQuery(): Builder
    {
        return KegiatanKelompok::query()
            ->with('kelompok:id,nama_kelompok')
            ->orderByDesc('tanggal_kegiatan')
            ->orderByDesc('id');
    }

    private function csvResponse(Builder $activities): StreamedResponse
    {
        return response()->streamDownload(function () use ($activities): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new RuntimeException('Tidak dapat membuka output untuk ekspor CSV kegiatan.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            $this->writeCsvRow($output, self::HEADERS);

            $activities->chunk(500, function (EloquentCollection $batch) use ($output): void {
                foreach ($batch as $activity) {
                    $values = $this->valuesFor($activity);
                    foreach ($values as $index => $value) {
                        if ($index > 0 && $value !== '-' && preg_match('/^[\t\r\n ]*[=+\-@]/u', $value) === 1) {
                            $values[$index] = "'".$value;
                        }
                    }

                    $this->writeCsvRow($output, $values);
                }
            });

            fclose($output);
        }, 'kegiatan-kelompok.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  resource  $output
     * @param  list<string>  $cells
     */
    private function writeCsvRow($output, array $cells): void
    {
        if (fputcsv($output, $cells, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('Gagal menulis baris pada ekspor CSV kegiatan.');
        }
    }

    private function xlsxResponse(Builder $activities): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'kegiatan-kelompok-');
        if ($path === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara untuk ekspor Excel kegiatan.');
        }

        $worksheetPath = tempnam(sys_get_temp_dir(), 'kegiatan-sheet-');
        if ($worksheetPath === false) {
            unlink($path);

            throw new RuntimeException('Tidak dapat membuat lembar kerja sementara untuk ekspor Excel kegiatan.');
        }

        $archive = new ZipArchive;
        $isOpen = false;

        try {
            $this->writeWorksheet($activities, $worksheetPath);

            if ($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Tidak dapat membuat berkas Excel kegiatan.');
            }
            $isOpen = true;

            $files = [
                '[Content_Types].xml' => $this->contentTypesXml(),
                '_rels/.rels' => $this->packageRelationshipsXml(),
                'xl/workbook.xml' => $this->workbookXml(),
                'xl/_rels/workbook.xml.rels' => $this->workbookRelationshipsXml(),
            ];

            foreach ($files as $name => $contents) {
                if (! $archive->addFromString($name, $contents)) {
                    throw new RuntimeException("Gagal menulis bagian {$name} pada berkas Excel kegiatan.");
                }
            }

            if (! $archive->addFile($worksheetPath, 'xl/worksheets/sheet1.xml')) {
                throw new RuntimeException('Gagal menulis lembar kerja pada berkas Excel kegiatan.');
            }

            if (! $archive->close()) {
                $isOpen = false;

                throw new RuntimeException('Gagal menyelesaikan berkas Excel kegiatan.');
            }
            $isOpen = false;
        } catch (Throwable $exception) {
            if ($isOpen) {
                $archive->close();
            }
            unlink($path);
            unlink($worksheetPath);

            throw $exception;
        }

        unlink($worksheetPath);

        return response()->download($path, 'kegiatan-kelompok.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function writeWorksheet(Builder $activities, string $path): void
    {
        $xml = new XMLWriter;
        if (! $xml->openUri($path)) {
            throw new RuntimeException('Tidak dapat menulis lembar kerja Excel kegiatan.');
        }

        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('worksheet');
        $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->startElement('sheetData');

        $rowNumber = 1;
        $this->writeWorksheetRow($xml, $rowNumber, self::HEADERS);

        $activities->chunk(500, function (EloquentCollection $batch) use ($xml, &$rowNumber): void {
            foreach ($batch as $activity) {
                $this->writeWorksheetRow($xml, ++$rowNumber, $this->valuesFor($activity));
            }
        });

        $xml->endElement();
        $xml->startElement('autoFilter');
        $xml->writeAttribute('ref', 'A1:D'.$rowNumber);
        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();
        $xml->flush();
    }

    /**
     * @param  list<string>  $values
     */
    private function writeWorksheetRow(XMLWriter $xml, int $rowNumber, array $values): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $rowNumber);

        foreach ($values as $index => $value) {
            $xml->startElement('c');
            $xml->writeAttribute('r', $this->columnLetter($index + 1).$rowNumber);
            $xml->writeAttribute('t', 'inlineStr');
            $xml->startElement('is');
            $xml->startElement('t');
            $xml->writeAttributeNs('xml', 'space', 'http://www.w3.org/XML/1998/namespace', 'preserve');
            $xml->text($value);
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }

        $xml->endElement();
    }

    /**
     * @return list<string>
     */
    private function valuesFor(KegiatanKelompok $activity): array
    {
        return [
            $activity->tanggal_kegiatan->format('Y-m-d'),
            $activity->kelompok->nama_kelompok,
            $activity->jenis_kegiatan,
            $activity->keterangan ?? '-',
        ];
    }

    private function columnLetter(int $column): string
    {
        $letter = '';
        while ($column > 0) {
            $remainder = ($column - 1) % 26;
            $letter = chr(65 + $remainder).$letter;
            $column = intdiv($column - 1, 26);
        }

        return $letter;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function packageRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Kegiatan Kelompok" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }
}
