<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvExport
{
    /** @param iterable<list<string|int|float|null>> $rows */
    public static function download(string $filename, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows): void {
            $stream = fopen('php://output', 'w');
            if ($stream === false) {
                throw new \RuntimeException('Aliran unduhan tidak dapat dibuka.');
            }
            fwrite($stream, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                $row = array_map(static fn ($cell) => is_string($cell) && preg_match('/\A[\s]*[=+\-@\t\r]/u', $cell)
                    ? "'".$cell : $cell, $row);
                fputcsv($stream, $row, ';', '"', '');
            }
            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
