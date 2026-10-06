<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Минимальный генератор XLSX без внешних зависимостей.
 *
 * PhpSpreadsheet в проекте отсутствует, а поставить его нельзя (нет сети для
 * composer), поэтому файл собирается напрямую как OOXML-пакет: несколько
 * XML-частей, упакованных в zip. Этого достаточно для табличного экспорта,
 * который открывают Excel, LibreOffice и Google Таблицы.
 */
class XlsxWriterService
{
    /** @var array<int, array{cells: array<int, mixed>, header: bool}> */
    private array $rows = [];

    private const MIN_COLUMN_WIDTH = 8.0;

    private const MAX_COLUMN_WIDTH = 60.0;

    private bool $autoSize = false;

    private string $sheetName;

    public function __construct(string $sheetName = 'Лист1')
    {
        // Имя листа Excel: без служебных символов и не длиннее 31 знака
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], '', $sheetName);

        $this->sheetName = mb_substr($clean !== '' ? $clean : 'Лист1', 0, 31);
    }

    /**
     * Автоподбор ширины колонок по самому длинному значению в столбце
     * (аналог setAutoSize в PhpSpreadsheet).
     */
    public function autoSizeColumns(bool $enabled = true): self
    {
        $this->autoSize = $enabled;

        return $this;
    }

    /**
     * Добавляет строку. Значения: string|int|float|null.
     *
     * @param  array<int, mixed>  $cells
     */
    public function addRow(array $cells, bool $header = false): self
    {
        $this->rows[] = ['cells' => array_values($cells), 'header' => $header];

        return $this;
    }

    /**
     * Записывает готовый xlsx по указанному пути.
     */
    public function save(string $path): void
    {
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException("Не удалось создать каталог: {$directory}");
        }

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Не удалось создать файл: {$path}");
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml());

        $zip->close();
    }

    private function contentTypesXml(): string
    {
        return $this->xmlHeader()
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return $this->xmlHeader()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        return $this->xmlHeader()
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $this->escape($this->sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return $this->xmlHeader()
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /**
     * Стили: 0 — обычная ячейка, 1 — заголовок (жирный, серая заливка).
     */
    private function stylesXml(): string
    {
        return $this->xmlHeader()
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE0E0E0"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function sheetXml(): string
    {
        $rowCount = count($this->rows);
        $maxColumns = 0;

        foreach ($this->rows as $row) {
            $maxColumns = max($maxColumns, count($row['cells']));
        }

        $lastColumn = $this->columnLetter(max($maxColumns, 1) - 1);
        $lastRow = max($rowCount, 1);

        $xml = $this->xmlHeader()
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $lastColumn . $lastRow . '"/>'
            // Шапка закреплена, чтобы при прокрутке она оставалась на месте
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . $this->colsXml()
            . '<sheetData>';

        foreach ($this->rows as $index => $row) {
            $rowNumber = $index + 1;
            $xml .= '<row r="' . $rowNumber . '">';

            foreach ($row['cells'] as $column => $value) {
                $xml .= $this->cellXml($this->columnLetter($column) . $rowNumber, $value, $row['header']);
            }

            $xml .= '</row>';
        }

        $xml .= '</sheetData>';

        if ($rowCount > 0) {
            $xml .= '<autoFilter ref="A1:' . $lastColumn . $rowCount . '"/>';
        }

        return $xml . '</worksheet>';
    }

    private function colsXml(): string
    {
        if (! $this->autoSize) {
            return '';
        }

        $xml = '<cols>';

        foreach ($this->calculateWidths() as $index => $width) {
            $number = $index + 1;
            $xml .= '<col min="' . $number . '" max="' . $number . '" width="' . $width . '" customWidth="1"/>';
        }

        return $xml . '</cols>';
    }

    /**
     * Ширина колонки = самое длинное значение плюс небольшой отступ,
     * чтобы текст не упирался в границу ячейки.
     *
     * @return array<int, float>
     */
    private function calculateWidths(): array
    {
        $lengths = [];

        foreach ($this->rows as $row) {
            foreach ($row['cells'] as $index => $value) {
                $lengths[$index] = max($lengths[$index] ?? 0, mb_strlen((string) $value));
            }
        }

        $widths = [];

        foreach ($lengths as $index => $length) {
            $widths[$index] = min(max($length + 2, self::MIN_COLUMN_WIDTH), self::MAX_COLUMN_WIDTH);
        }

        return $widths;
    }

    private function cellXml(string $reference, mixed $value, bool $header): string
    {
        $style = $header ? ' s="1"' : '';

        // Пустые ячейки не пишем совсем — файл получается компактнее
        if ($value === null || $value === '') {
            return $header ? '<c r="' . $reference . '"' . $style . '/>' : '';
        }

        if (is_int($value) || is_float($value)) {
            return '<c r="' . $reference . '"' . $style . '><v>' . $value . '</v></c>';
        }

        return '<c r="' . $reference . '"' . $style . ' t="inlineStr"><is><t xml:space="preserve">'
            . $this->escape((string) $value)
            . '</t></is></c>';
    }

    private function columnLetter(int $index): string
    {
        $letters = '';
        $number = $index + 1;

        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $letters = chr(65 + $remainder) . $letters;
            $number = intdiv($number - 1, 26);
        }

        return $letters;
    }

    private function xmlHeader(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
    }

    private function escape(string $value): string
    {
        // Управляющие символы, недопустимые в XML 1.0
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
