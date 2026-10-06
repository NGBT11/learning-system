<?php

namespace App\Http\Controllers;

use App\Services\XlsxWriterService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

abstract class Controller
{
    /**
     * Сохраняет выгрузку во временный файл и отдаёт её на скачивание.
     *
     * Имя на диске делаем уникальным: одновременные выгрузки не должны
     * перетирать друг друга. Наружу при этом уходит аккуратное имя.
     */
    protected function downloadXlsx(XlsxWriterService $writer, string $fileNamePrefix): BinaryFileResponse
    {
        $date = now()->format('Y-m-d');

        // На диске имя уникальное, чтобы одновременные выгрузки не перетирали
        // друг друга, а пользователю уходит понятное имя с датой выгрузки
        $path = storage_path("app/exports/{$fileNamePrefix}{$date}_" . bin2hex(random_bytes(4)) . '.xlsx');

        $writer->save($path);

        return response()->download($path, "{$fileNamePrefix}{$date}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ])->deleteFileAfterSend(true);
    }
}
