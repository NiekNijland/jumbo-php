<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Resource;

use NiekNijland\Jumbo\Data\Store;
use NiekNijland\Jumbo\Data\StorePage;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Graphql\Documents;
use NiekNijland\Jumbo\Http\HttpClient;
use NiekNijland\Jumbo\Support\AmsterdamTime;
use NiekNijland\Jumbo\Support\ClockInterface;
use NiekNijland\Jumbo\Support\Input;
use NiekNijland\Jumbo\Support\Json;
use NiekNijland\Jumbo\Support\Text;

/**
 * Stores by coordinates (ten per page, nearest first) and one store by id, with opening hours converted to
 * Europe/Amsterdam local times.
 */
final readonly class Stores
{
    public function __construct(
        private HttpClient $http,
        private ClockInterface $clock,
    ) {}

    /**
     * Stores near a point. Coordinates are sent as strings, as upstream requires.
     */
    public function near(float $latitude, float $longitude, int $page = 0): StorePage
    {
        $input = [
            'latitude' => Text::coordinate(Input::latitude($latitude)),
            'longitude' => Text::coordinate(Input::longitude($longitude)),
            'page' => Input::page($page),
        ];
        $data = $this->http->query(Documents::STORES_BY_COORDINATES, ['input' => $input]);

        return StorePage::fromArray(Json::object($data['storesByCoordinates'] ?? null), $page, $this->today());
    }

    /**
     * One store by id (for example 4735), with phone number and facilities; reason not_found for an unknown id.
     */
    public function get(string $storeId): Store
    {
        $data = $this->http->query(Documents::STORE, ['storeId' => Input::storeId($storeId)]);

        if (! array_key_exists('storeV2', $data)) {
            throw JumboException::malformed();
        }

        if ($data['storeV2'] === null) {
            throw JumboException::notFound('Store not found.');
        }

        return Store::fromArray(Json::object($data['storeV2']), $this->today());
    }

    private function today(): string
    {
        return AmsterdamTime::dateAt($this->clock->now());
    }
}
