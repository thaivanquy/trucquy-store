<?php

namespace App\Http\Resources;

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
            return [
                'id' => $unit->id,
                'unit_id' => $unit->unit_id,
                'unit_name' => $unit->unit?->name ?? '',
                'conversion_rate' => (float) ($unit->conversion_rate ?? 1),
                'cost_price' => (float) ($unit->cost_price ?? 0),
                'selling_price' => (float) ($unit->selling_price ?? 0),
                'barcode' => $unit->barcode ?? '',
                'is_base_unit' => (bool) $unit->is_base_unit,
                'is_direct_sale' => (bool) $unit->is_direct_sale,
            ];
        })->values();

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
            'selling_price' => $basePrice,
            'stock_quantity' => (float) ($this->inventory?->quantity ?? 0),
            'image' => $this->image ?? '',
            'description' => $this->description ?? '',
            'is_active' => (bool) $this->is_active,
            'product_units' => $productUnits,
        ];
    }
}
