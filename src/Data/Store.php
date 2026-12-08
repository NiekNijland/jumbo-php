<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Data;

use JsonSerializable;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\Text;
use SensitiveParameter;

/**
 * A Jumbo store. Store ids are not unique per address (a store and its online fulfilment node can share one).
 * Coordinates and distance that upstream sends as strings are numbers here.
 */
final readonly class Store implements JsonSerializable
{
    /**
     * @param  list<StoreException>  $exceptions
     */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $url,
        public ?string $street,
        public ?string $houseNumber,
        public ?string $city,
        public ?string $postalCode,
        public int|float|null $latitude,
        public int|float|null $longitude,
        public int|float|null $distanceKm,
        public OpeningHours $openingHours,
        public array $exceptions,
        public ?bool $homeDelivery,
        public ?bool $collection,
        public ?bool $inStore,
        public ?string $locationType,
        public ?string $phone,
        public ?StoreFacilities $facilities,
    ) {}

    /**
     * @param  array<string, mixed>  $item  A `stores` element or the `storeV2` object.
     * @param  string  $today  The reference date (YYYY-MM-DD, Europe/Amsterdam) for the local opening times.
     */
    public static function fromArray(#[SensitiveParameter] array $item, string $today): self
    {
        $location = Json::section($item['location'] ?? null);
        $address = Json::section($location['address'] ?? null);
        $hours = Json::section($item['openingHours'] ?? null);
        $commerce = Json::section($item['commerce'] ?? null);
        $facilities = Json::section($item['facilities'] ?? null);

        return new self(
            id: Json::string($item['storeId'] ?? null),
            name: Json::string($item['name'] ?? null),
            url: Text::absoluteUrl($item['websiteURL'] ?? null),
            street: Json::optionalString($address['street'] ?? null),
            houseNumber: Json::optionalString($address['houseNumber'] ?? null),
            city: Json::optionalString($address['city'] ?? null),
            postalCode: Json::optionalString($address['postalCode'] ?? null),
            latitude: Text::number($location['latitude'] ?? null),
            longitude: Text::number($location['longitude'] ?? null),
            distanceKm: Text::number($item['distance'] ?? null),
            openingHours: OpeningHours::fromArray($hours, $today),
            exceptions: array_map(StoreException::fromArray(...), Json::optionalObjects($hours['exceptions'] ?? null)),
            homeDelivery: self::available($commerce, 'homeDelivery'),
            collection: self::available($commerce, 'collection'),
            inStore: self::available($commerce, 'inStore'),
            locationType: Json::optionalString($facilities['locationType'] ?? null),
            phone: Json::optionalString(Json::section($item['contact'] ?? null)['phoneNumber'] ?? null),
            facilities: StoreFacilities::fromArray($facilities),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'url' => $this->url,
            'street' => $this->street,
            'houseNumber' => $this->houseNumber,
            'city' => $this->city,
            'postalCode' => $this->postalCode,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'distanceKm' => $this->distanceKm,
            'openingHours' => $this->openingHours,
            'exceptions' => $this->exceptions,
            'homeDelivery' => $this->homeDelivery,
            'collection' => $this->collection,
            'inStore' => $this->inStore,
            'locationType' => $this->locationType,
            'phone' => $this->phone,
            'facilities' => $this->facilities,
        ];
    }

    /**
     * @param  array<string, mixed>  $commerce
     */
    private static function available(#[SensitiveParameter] array $commerce, string $key): ?bool
    {
        return Json::optionalBoolean(Json::section($commerce[$key] ?? null)['available'] ?? null);
    }
}
