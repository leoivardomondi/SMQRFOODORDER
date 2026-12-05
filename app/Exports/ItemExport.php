<?php

namespace App\Exports;

use App\Http\Requests\PaginateRequest;
use App\Libraries\AppLibrary;
use App\Services\ItemService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ItemExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithTitle
{
    public ItemService $itemService;
    public PaginateRequest $request;

    public function __construct(ItemService $itemService, $request)
    {
        $this->itemService = $itemService;
        $this->request     = $request;
    }

    public function title(): string
    {
        return 'Menu';
    }

    public function headings(): array
    {
        return [
            'Category',
            'Item',
            'Description',
            'Price',
            'Extras',
            'Options',
            'Add-ons',
            'Status',
        ];
    }

    public function collection(): \Illuminate\Support\Collection
    {
        $rows  = [];
        $items = $this->itemService->exportList($this->request);

        foreach ($items as $item) {
            $rows[] = [
                $item->category?->name ?? 'Uncategorized',
                $item->name,
                trim((string) $item->description),
                AppLibrary::currencyAmountFormat($item->price),
                $this->formatExtras($item),
                $this->formatOptions($item),
                $this->formatAddons($item),
                trans('statuse.' . $item->status),
            ];
        }

        return collect($rows);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 24,
            'B' => 28,
            'C' => 44,
            'D' => 16,
            'E' => 32,
            'F' => 38,
            'G' => 30,
            'H' => 12,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $highestRow = max(1, $sheet->getHighestRow());

        // Bold, styled header row
        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'size'  => 12,
                'color' => ['rgb' => '111827'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F3F4F6'],
            ],
            'alignment' => [
                'vertical'   => Alignment::VERTICAL_CENTER,
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'wrapText'   => true,
            ],
            'borders' => [
                'bottom' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color'       => ['rgb' => 'C6A15B'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Clean text wrapping, top alignment, and subtle row dividers for menu items
        if ($highestRow > 1) {
            $sheet->getStyle("A2:H{$highestRow}")->applyFromArray([
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_TOP,
                    'wrapText' => true,
                ],
                'borders' => [
                    'horizontal' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'E5E7EB'],
                    ],
                ],
            ]);

            $sheet->getStyle("D2:D{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:H{$highestRow}");

        return [];
    }

    private function formatExtras($item): string
    {
        if (!$item->extras || $item->extras->isEmpty()) {
            return '';
        }

        $lines = [];
        foreach ($item->extras as $extra) {
            $price = (float) $extra->price;
            $lines[] = $price > 0
                ? "{$extra->name} (+" . AppLibrary::currencyAmountFormat($price) . ")"
                : $extra->name;
        }

        return implode("\n", $lines);
    }

    private function formatOptions($item): string
    {
        if (!$item->variations || $item->variations->isEmpty()) {
            return '';
        }

        $grouped = $item->variations->groupBy(function ($variation) {
            return $variation->itemAttribute?->name ?: 'Option';
        });

        $lines = [];
        foreach ($grouped as $attributeName => $variations) {
            $choices = [];
            foreach ($variations as $variation) {
                $price = (float) $variation->price;
                $choices[] = $price > 0
                    ? "{$variation->name} (+" . AppLibrary::currencyAmountFormat($price) . ")"
                    : $variation->name;
            }
            $lines[] = "{$attributeName}: " . implode(', ', $choices);
        }

        return implode("\n", $lines);
    }

    private function formatAddons($item): string
    {
        if (!$item->addons || $item->addons->isEmpty()) {
            return '';
        }

        $lines = [];
        foreach ($item->addons as $addon) {
            $addonItem = $addon->addonItem;
            if (!$addonItem) {
                continue;
            }
            $price = (float) $addonItem->price;
            $lines[] = $price > 0
                ? "{$addonItem->name} (+" . AppLibrary::currencyAmountFormat($price) . ")"
                : $addonItem->name;
        }

        return implode("\n", $lines);
    }
}
