<?php

namespace SmartCityStack\ParkingBahnpark;

use App\Services\Parking\ParkingSource;

use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class BahnparkSource implements ParkingSource
{
    private const URL = 'https://apis.deutschebahn.com/db-api-marketplace/apis/parking-information/db-bahnpark/v2/parking-facilities';

    public function name(): string
    {
        return 'DB BahnPark';
    }

    public function isConfigured(): bool
    {
        return filled(config('parking-bahnpark.clientid')) && filled(config('parking-bahnpark.secret'));
    }

    public function facilities(): iterable
    {
        $rows = $this->request('', ['zipCode' => config('parking-bahnpark.zip_code')]);
        foreach ($rows as $row) {
            $address = $row['address'] ?? [];
            yield [
                'external_id' => (string) ($row['id'] ?? ''),
                'name' => $row['name'][0]['name'] ?? null,
                'street' => $address['streetAndNumber'] ?? null,
                'postcode' => $address['zip'] ?? null,
                'city' => $address['city'] ?? null,
                'latitude' => $address['location']['latitude'] ?? null,
                'longitude' => $address['location']['longitude'] ?? null,
                'info_url' => $row['url'] ?? null,
                'total_spots' => $row['capacity'][0]['total'] ?? null,
            ];
        }
    }

    public function availability(string $externalId): ?array
    {
        $rows = $this->request('/' . rawurlencode($externalId) . '/capacities');
        $latest = null;
        $latestTimestamp = null;
        foreach ($rows as $row) {
            if (($row['validData'] ?? true) === false) {
                continue;
            }
            $time = $row['time'] ?? null;
            $timestamp = is_string($time) ? strtotime($time) : false;
            if ($timestamp === false || $timestamp <= ($latestTimestamp ?? PHP_INT_MIN)) {
                continue;
            }
            $latest = $row;
            $latestTimestamp = $timestamp;
        }

        [$minimum, $maximum] = match ($latest['free']['category'] ?? null) {
            '0_TO_10' => [0, 10],
            '11_TO_30' => [11, 30],
            '31_TO_50' => [31, 50],
            'MORE_THAN_FIFTY' => [51, null],
            default => [null, null],
        };
        if ($minimum === null) {
            return null;
        }

        $total = $latest['total'] ?? null;
        if (is_string($total)) {
            $total = filter_var($total, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? $total;
        }
        if (is_int($total) && $total >= 0) {
            $maximum = $maximum === null ? $total : min($maximum, $total);
        }

        return [
            'minimum' => $minimum,
            'maximum' => $maximum,
            'total_spots' => $total,
            'observed_at' => $latest['time'],
        ];
    }

    private function request(string $path, array $query = []): array
    {
        $rows = Http::acceptJson()->withHeaders([
            'DB-API-Key' => config('parking-bahnpark.secret'),
            'DB-Client-ID' => config('parking-bahnpark.clientid'),
        ])->connectTimeout(5)->timeout(15)->get(self::URL . $path, $query)->throw()->json('_embedded');

        if (!is_array($rows) || !array_is_list($rows)) {
            throw new UnexpectedValueException('DB BahnPark response lacks a record list.');
        }

        return $rows;
    }
}
