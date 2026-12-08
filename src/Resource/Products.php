<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Resource;

use Generator;
use NiekNijland\Jumbo\Data\Product;
use NiekNijland\Jumbo\Data\ProductPage;
use NiekNijland\Jumbo\Data\ProductSummary;
use NiekNijland\Jumbo\Data\SearchOptions;
use NiekNijland\Jumbo\Data\Suggestion;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Graphql\Documents;
use NiekNijland\Jumbo\Http\HttpClient;
use NiekNijland\Jumbo\Support\Input;
use NiekNijland\Jumbo\Support\Json;

/**
 * Product search, detail, batch lookup and suggestions. Meant for small, occasional lookups: pages are small,
 * `iterate()` is capped and there is no bulk-crawl helper.
 */
final readonly class Products
{
    /** Hard cap of `iterate()`. */
    public const int MAX_ITERATE_PAGES = 20;

    public function __construct(private HttpClient $http) {}

    /**
     * Keyword search. `limit` is soft upstream: a page can hold more products than asked for.
     */
    public function search(SearchOptions $options): ProductPage
    {
        $data = $this->http->query(Documents::SEARCH_PRODUCTS, ['input' => $options->input()]);

        return ProductPage::fromArray(Json::object($data['searchProducts'] ?? null), $options->offset, $options->limit);
    }

    /**
     * Product detail by sku; reason not_found for an unknown sku.
     */
    public function get(string $sku): Product
    {
        $data = $this->http->query(Documents::PRODUCT, ['sku' => Input::sku($sku)]);

        if (! array_key_exists('product', $data)) {
            throw JumboException::malformed();
        }

        if ($data['product'] === null) {
            throw JumboException::notFound('Product not found.');
        }

        return Product::fromArray(Json::object($data['product']));
    }

    /**
     * List-level data for 1 to 50 distinct skus, in the order of the response. Jumbo drops unknown skus silently, so
     * the result can be shorter than the input.
     *
     * @param  array<array-key, mixed>  $skus
     * @return list<ProductSummary>
     */
    public function many(array $skus): array
    {
        $data = $this->http->query(Documents::PRODUCTS, ['skus' => Input::skus($skus)]);

        return array_map(ProductSummary::fromArray(...), Json::objects($data['products'] ?? null));
    }

    /**
     * Search suggestions for a (partial) term.
     *
     * @return list<Suggestion>
     */
    public function suggest(string $query): array
    {
        $data = $this->http->query(Documents::SEARCH_SUGGESTIONS, ['input' => ['searchTerms' => Input::terms($query)]]);
        $suggestions = Json::object($data['searchSuggestions'] ?? null);

        return array_map(Suggestion::fromArray(...), Json::optionalObjects($suggestions['keywords'] ?? null));
    }

    /**
     * Lazy, bounded pagination over a search: at most $maxPages pages (hard cap 20), products repeated by sponsored
     * slots are emitted once, and it stops after the last page or the first empty page. The next page starts at
     * offset plus the number of products returned, because the page size is soft.
     *
     * @return Generator<int, ProductSummary>
     */
    public function iterate(SearchOptions $options, int $maxPages = 5): Generator
    {
        Input::range($maxPages, 1, self::MAX_ITERATE_PAGES, 'The maxPages');

        return $this->pages($options, $maxPages);
    }

    /**
     * @return Generator<int, ProductSummary>
     */
    private function pages(SearchOptions $options, int $maxPages): Generator
    {
        $seen = [];

        for ($fetched = 0; $fetched < $maxPages; $fetched++) {
            $page = $this->search($options);

            foreach ($page->products as $product) {
                if (! isset($seen[$product->sku])) {
                    $seen[$product->sku] = true;

                    yield $product;
                }
            }

            if ($page->products === [] || ! $page->hasNextPage()) {
                return;
            }

            $options = $options->withOffset($page->offset + count($page->products));
        }
    }
}
