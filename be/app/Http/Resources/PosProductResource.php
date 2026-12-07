<?php

namespace App\Http\Resources;

use App\Support\Common\FormatHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PosProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $baseUnit = $this->baseUnit;

        $baseUnitName = $baseUnit?->unit?->name ?? '';
        $baseUnitId = $baseUnit?->unit_id ?? null;
        $basePrice = (float) ($baseUnit?->selling_price ?? 0);
        $baseCostPrice = (float) ($baseUnit?->cost_price ?? 0);
        $baseBarcode = $baseUnit?->barcode ?? '';

        $productUnits = $this->productUnits->sortBy('conversion_rate')->map(function ($unit) {
            $cost = (float) ($unit->cost_price ?? 0);
            $sell = (float) ($unit->selling_price ?? 0);

            return [
                'id' => $unit->id,
                'unit_id' => $unit->unit_id,
                'unit_name' => $unit->unit?->name ?? '',
                'conversion_rate' => (float) ($unit->conversion_rate ?? 1),
                'cost_price' => $cost,
                'cost_price_formatted' => FormatHelper::formatPrice($cost),
                'selling_price' => $sell,
                'selling_price_formatted' => FormatHelper::formatPrice($sell),
                'barcode' => $unit->barcode ?? '',
                'is_base_unit' => (bool) $unit->is_base_unit,
                'is_direct_sale' => (bool) $unit->is_direct_sale,
            ];
        })->values();

        $stockQty = (float) ($this->inventory?->quantity ?? 0);

        return [
            'id' => $this->id,
            'code' => $this->code ?? '',
            'barcode' => $baseBarcode,
            'name' => $this->name ?? '',
            'category_id' => $this->category_id,
            'category_name' => $this->category?->name ?? '',
            'unit_id' => $baseUnitId,
            'unit_name' => $baseUnitName,
            'cost_price' => $baseCostPrice,
            'cost_price_formatted' => FormatHelper::formatPrice($baseCostPrice),
            'selling_price' => $basePrice,
            'selling_price_formatted' => FormatHelper::formatPrice($basePrice),
            'stock_quantity' => $stockQty,
            'stock_quantity_formatted' => FormatHelper::formatNumber($stockQty),
            'image' => $this->image ?? '',
            'description' => $this->description ?? '',
            'is_active' => (bool) $this->is_active,
            'product_units' => $productUnits,
        ];
    }
}
