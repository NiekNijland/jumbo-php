<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Testing;

/**
 * Builds raw store objects as the GraphQL API returns them. Opening hours are real UTC ("HH:MM:SS.000Z").
 */
final class StoreFactory
{
    /**
     * @return array<string, mixed>
     */
    public static function item(string $storeId = '8041', string $name = 'Jumbo Utrecht Vredenburg', string $distance = '0.55'): array
    {
        $weekday = ['opensAt' => '07:00:00.000Z', 'closesAt' => '19:00:00.000Z'];

        return [
            'storeId' => $storeId,
            'name' => $name,
            'distance' => $distance,
            'websiteURL' => 'https://www.jumbo.com/winkel/utrecht/'.strtolower(str_replace(' ', '-', $name)),
            'location' => [
                'address' => ['street' => 'Vredenburg', 'houseNumber' => '9', 'city' => 'UTRECHT', 'postalCode' => '3511BA'],
                'latitude' => 52.09271,
                'longitude' => 5.115,
            ],
            'openingHours' => [
                'monday' => $weekday,
                'tuesday' => $weekday,
                'wednesday' => $weekday,
                'thursday' => $weekday,
                'friday' => $weekday,
                'saturday' => $weekday,
                'sunday' => ['opensAt' => '09:00:00.000Z', 'closesAt' => '19:00:00.000Z'],
                'exceptions' => [],
            ],
            'commerce' => ['homeDelivery' => ['available' => false], 'collection' => ['available' => false], 'inStore' => ['available' => false]],
            'facilities' => ['locationType' => 'SUPERMARKET'],
        ];
    }

    /**
     * A single store as `storeV2` returns it: no distance, plus contact and facilities.
     *
     * @return array<string, mixed>
     */
    public static function detail(string $storeId = '4735', string $name = 'Jumbo Utrecht Rijnkade'): array
    {
        $store = self::item($storeId, $name);
        unset($store['distance']);

        return [
            ...$store,
            'contact' => ['phoneNumber' => '0302027460'],
            'facilities' => ['locationType' => 'SUPERMARKET', 'pickUpType' => 'NONE', 'parking' => 'NO_INFO', 'pharmacy' => false, 'selfScan' => true, 'selfCheckout' => false],
        ];
    }
}
