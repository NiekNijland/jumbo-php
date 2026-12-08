<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Resource;

use NiekNijland\Jumbo\Data\Promotion;
use NiekNijland\Jumbo\Data\PromotionPeriod;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Graphql\Documents;
use NiekNijland\Jumbo\Http\HttpClient;
use NiekNijland\Jumbo\Support\Input;
use NiekNijland\Jumbo\Support\Json;

/**
 * The curated promotion tab and promotion detail. The tab is a selection, not the complete promo catalogue.
 */
final readonly class Promotions
{
    public function __construct(private HttpClient $http) {}

    /**
     * The running and upcoming periods of the "actieprijs" tab.
     *
     * @return list<PromotionPeriod>
     */
    public function current(): array
    {
        $data = $this->http->query(Documents::PROMOTION_TAB, ['id' => 'actieprijs']);
        $tab = Json::object($data['promotionTab'] ?? null);

        return array_map(PromotionPeriod::fromArray(...), Json::optionalObjects($tab['runtimes'] ?? null));
    }

    /**
     * One promotion with the skus it covers; reason not_found for an unknown id.
     */
    public function get(string $id): Promotion
    {
        $data = $this->http->query(Documents::PROMOTION, ['id' => Input::promotionId($id)]);

        if (! array_key_exists('promotion', $data)) {
            throw JumboException::malformed();
        }

        if ($data['promotion'] === null) {
            throw JumboException::notFound('Promotion not found.');
        }

        return Promotion::fromArray(Json::object($data['promotion']));
    }
}
