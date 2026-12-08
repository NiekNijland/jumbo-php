<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Resource;

use NiekNijland\Jumbo\Data\Recipe;
use NiekNijland\Jumbo\Data\RecipePage;
use NiekNijland\Jumbo\Exception\JumboException;
use NiekNijland\Jumbo\Graphql\Documents;
use NiekNijland\Jumbo\Http\HttpClient;
use NiekNijland\Jumbo\Support\Input;
use NiekNijland\Jumbo\Support\Json;

/**
 * Recipe search and detail. Ingredients are mapped to purchasable products (sku and price) by Jumbo.
 */
final readonly class Recipes
{
    public function __construct(private HttpClient $http) {}

    public function search(string $query, int $offset = 0, int $limit = 10): RecipePage
    {
        $input = ['searchTerms' => Input::terms($query), 'offSet' => Input::offset($offset), 'limit' => Input::limit($limit, 50)];
        $data = $this->http->query(Documents::SEARCH_RECIPES, ['input' => $input]);

        return RecipePage::fromArray(Json::object($data['searchRecipes'] ?? null), $offset, $limit);
    }

    /**
     * One recipe, rescaled to $portions persons when given; reason not_found for an unknown id.
     */
    public function get(string $id, ?int $portions = null): Recipe
    {
        $variables = ['id' => Input::recipeId($id)];

        if ($portions !== null) {
            $variables['portions'] = Input::portions($portions);
        }

        $data = $this->http->query(Documents::RECIPE, $variables);

        if (! array_key_exists('recipe', $data)) {
            throw JumboException::malformed();
        }

        if ($data['recipe'] === null) {
            throw JumboException::notFound('Recipe not found.');
        }

        return Recipe::fromArray(Json::object($data['recipe']));
    }
}
