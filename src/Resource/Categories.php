<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Resource;

use NiekNijland\Jumbo\Data\CategoryNode;
use NiekNijland\Jumbo\Data\ProductPage;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Graphql\Documents;
use NiekNijland\Jumbo\Http\HttpClient;
use NiekNijland\Jumbo\Support\Input;
use NiekNijland\Jumbo\Support\Json;

/**
 * The category tree (names and paths) and the products of a category. The tree has no category ids: take them from
 * `Product::$categories`.
 */
final readonly class Categories
{
    public function __construct(private HttpClient $http) {}

    /**
     * The category tree, $depth levels (1 to 4).
     *
     * @return list<CategoryNode>
     */
    public function tree(int $depth = 2): array
    {
        $data = $this->http->query(Documents::CATEGORIES_TREE, ['depth' => Input::depth($depth), 'megaMenuEnabled' => true]);

        if (! array_key_exists('categoriesTree', $data)) {
            throw JumboException::malformed();
        }

        return array_map(CategoryNode::fromArray(...), Json::optionalObjects($data['categoriesTree']));
    }

    /**
     * Products of a category by its id (for example 1460967906576), never by its path. `limit` is soft upstream.
     */
    public function products(string $categoryId, int $offset = 0, int $limit = 25): ProductPage
    {
        Input::categoryId($categoryId);
        Input::offset($offset);
        Input::limit($limit);

        $input = ['searchType' => 'category', 'searchTerms' => $categoryId, 'offSet' => $offset, 'limit' => $limit];
        $data = $this->http->query(Documents::SEARCH_PRODUCTS, ['input' => $input]);

        return ProductPage::fromArray(Json::object($data['searchProducts'] ?? null), $offset, $limit);
    }
}
