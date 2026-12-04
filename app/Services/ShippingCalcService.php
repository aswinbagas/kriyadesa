<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class ShippingCalcService
{
    /**
     * Daftar kota tujuan dengan zona tarif dari Gudang BUMDes (Sentra Gerabah).
     */
    public function getCities(): array
    {
        return [
            ['id' => 444, 'name' => 'Surabaya', 'province' => 'Jawa Timur', 'zone_multiplier' => 1.0],
            ['id' => 256, 'name' => 'Malang', 'province' => 'Jawa Timur', 'zone_multiplier' => 1.0],
            ['id' => 409, 'name' => 'Sidoarjo', 'province' => 'Jawa Timur', 'zone_multiplier' => 0.9],
            ['id' => 501, 'name' => 'Yogyakarta', 'province' => 'DI Yogyakarta', 'zone_multiplier' => 1.2],
            ['id' => 399, 'name' => 'Semarang', 'province' => 'Jawa Tengah', 'zone_multiplier' => 1.2],
            ['id' => 445, 'name' => 'Surakarta (Solo)', 'province' => 'Jawa Tengah', 'zone_multiplier' => 1.15],
            ['id' => 151, 'name' => 'Jakarta Selatan', 'province' => 'DKI Jakarta', 'zone_multiplier' => 1.5],
            ['id' => 23, 'name' => 'Bandung', 'province' => 'Jawa Barat', 'zone_multiplier' => 1.5],
            ['id' => 114, 'name' => 'Denpasar', 'province' => 'Bali', 'zone_multiplier' => 1.7],
            ['id' => 254, 'name' => 'Makassar', 'province' => 'Sulawesi Selatan', 'zone_multiplier' => 2.5],
            ['id' => 278, 'name' => 'Medan', 'province' => 'Sumatera Utara', 'zone_multiplier' => 2.6],
        ];
    }

    public function findCity(int $cityId): ?array
    {
        return collect($this->getCities())->firstWhere('id', $cityId);
    }

    /**
     * Hitung detail packing kayu dan berat tertagih untuk satu baris item.
     */
    public function calculateItemMetrics(Product $product, int $quantity, bool $useWoodenCrate): array
    {
        $effectiveCrate = $product->requires_wooden_crate ? true : $useWoodenCrate;

        $crateCount = $effectiveCrate
            ? (int) ceil($quantity / max(1, (int) $product->max_items_per_crate))
            : 0;

        $itemCrateCost = round($crateCount * (float) $product->wooden_crate_fee);

        $actualWeightTotal = (int) $product->weight_gram * $quantity;
        $volumetricWeightTotal = (((int) $product->length_cm * (int) $product->width_cm * (int) $product->height_cm * $quantity) / 6000) * 1000;
        $crateWoodWeightTotal = $crateCount * 1500;

        $itemChargeableWeightGram = max($actualWeightTotal, $volumetricWeightTotal) + $crateWoodWeightTotal;

        $unitPrice = $product->resolveUnitPrice($quantity);
        $subtotal = round($unitPrice * $quantity);

        return [
            'unit_price' => $unitPrice,
            'subtotal' => $subtotal,
            'use_wooden_crate' => $effectiveCrate,
            'crate_count' => $crateCount,
            'wooden_crate_fee_per_crate' => (float) $product->wooden_crate_fee,
            'crate_cost' => $itemCrateCost,
            'actual_weight_gram' => $actualWeightTotal,
            'volumetric_weight_gram' => (int) round($volumetricWeightTotal),
            'crate_wood_weight_gram' => $crateWoodWeightTotal,
            'chargeable_weight_gram' => $itemChargeableWeightGram,
        ];
    }

    /**
     * Hitung total berat tertagih per sub-order (dibulatkan ke atas per 1.000 gram / 1 kg).
     */
    public function calculateSubOrderBilledWeightKg(Collection|array $itemMetrics): int
    {
        $subOrderTotalGram = collect($itemMetrics)->sum('chargeable_weight_gram');

        return max(1, (int) ceil($subOrderTotalGram / 1000));
    }

    /**
     * Hitung opsi kurir dan ongkos kirim dari Gudang BUMDes ke city_id tujuan.
     */
    public function getShippingOptions(int $cityId, int $billedWeightKg): array
    {
        $city = $this->findCity($cityId);
        $multiplier = $city['zone_multiplier'] ?? 1.5;
        $weight = max(1, $billedWeightKg);

        $services = [
            [
                'code' => 'JNE|REG',
                'courier' => 'JNE',
                'service' => 'REG (Reguler)',
                'base_per_kg' => 11000,
                'min_weight' => 1,
                'etd' => '2-4 hari',
            ],
            [
                'code' => 'JNE|JTR',
                'courier' => 'JNE',
                'service' => 'JTR (Kargo Gerabah)',
                'base_per_kg' => 6500,
                'min_weight' => 5,
                'etd' => '3-6 hari',
            ],
            [
                'code' => 'J&T|CARGO',
                'courier' => 'J&T Cargo',
                'service' => 'Kargo Darat',
                'base_per_kg' => 7000,
                'min_weight' => 3,
                'etd' => '3-5 hari',
            ],
            [
                'code' => 'POS|KILAT',
                'courier' => 'Pos Indonesia',
                'service' => 'Pos Reguler',
                'base_per_kg' => 9500,
                'min_weight' => 1,
                'etd' => '3-5 hari',
            ],
        ];

        return collect($services)->map(function (array $svc) use ($weight, $multiplier) {
            $chargedKg = max($weight, $svc['min_weight']);
            $cost = (int) (round(($chargedKg * $svc['base_per_kg'] * $multiplier) / 500) * 500);

            return [
                'code' => $svc['code'],
                'courier' => $svc['courier'],
                'service' => $svc['service'],
                'billed_weight_kg' => $weight,
                'charged_weight_kg' => $chargedKg,
                'etd' => $svc['etd'],
                'cost' => $cost,
            ];
        })->values()->all();
    }

    public function resolveShippingOption(int $cityId, int $billedWeightKg, string $serviceCode): array
    {
        $options = $this->getShippingOptions($cityId, $billedWeightKg);
        $matched = collect($options)->firstWhere('code', $serviceCode);

        return $matched ?? $options[0];
    }
}
