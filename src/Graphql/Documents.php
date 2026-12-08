<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Graphql;

/**
 * The read-only GraphQL documents, verified live on 2026-12-08. They are fixed strings, one per operation, byte
 * identical in every port and listed in docs/jumbo-graphql-documents.md of the specification. Selection sets are minimal
 * and part of the contract: never reformat or extend them without changing all ports. There is no way to run any other
 * document through the client.
 */
final class Documents
{
    public const string SEARCH_PRODUCTS = <<<'GRAPHQL'
query SdkSearchProducts($input: ProductSearchInput!) {
  searchProducts(input: $input) {
    count
    start
    products {
      sku title subtitle brand link image weightMeasure netContent
      availability { isAvailable reason }
      price { price promoPrice pricePerUnit { price quantity unit } }
      promotions { id tags { text } start { iso } end { iso } }
    }
  }
}
GRAPHQL;

    public const string SEARCH_SUGGESTIONS = <<<'GRAPHQL'
query SdkSearchSuggestions($input: SearchSuggestionsInput!) {
  searchSuggestions(input: $input) {
    keywords { query displayText }
  }
}
GRAPHQL;

    public const string PRODUCT = <<<'GRAPHQL'
query SdkProduct($sku: String!) {
  product(sku: $sku) {
    sku title subtitle brand link image weightMeasure netContent
    ean rootCategory
    categories { id name path }
    ingredients storage
    productAllergens { contains mayContain }
    nutritionsTable { columns rows }
    nutriScore { value }
    images { image type }
    manufacturer { address phone website }
    availability { isAvailable reason }
    price { price promoPrice pricePerUnit { price quantity unit } }
    promotions { id tags { text } start { iso } end { iso } }
    quantityDetails { maxAmount minAmount stepAmount defaultAmount }
  }
}
GRAPHQL;

    public const string PRODUCTS = <<<'GRAPHQL'
query SdkProducts($skus: [String!]!) {
  products(skus: $skus) {
    sku title subtitle brand link image weightMeasure netContent
    availability { isAvailable reason }
    price { price promoPrice pricePerUnit { price quantity unit } }
    promotions { id tags { text } start { iso } end { iso } }
  }
}
GRAPHQL;

    public const string CATEGORIES_TREE = <<<'GRAPHQL'
query SdkCategoriesTree($depth: Int!, $megaMenuEnabled: Boolean!) {
  categoriesTree(depth: $depth, megaMenuEnabled: $megaMenuEnabled) {
    name seoURL
    children { name seoURL children { name seoURL children { name seoURL } } }
  }
}
GRAPHQL;

    public const string PROMOTION_TAB = <<<'GRAPHQL'
query SdkPromotionTab($id: String!) {
  promotionTab(id: $id) {
    id
    runtimes {
      id title shortTitle
      sections { promotions { id title subtitle tags { text } url } }
    }
  }
}
GRAPHQL;

    public const string PROMOTION = <<<'GRAPHQL'
query SdkPromotion($id: String!) {
  promotion(id: $id) {
    id title group isKiesAndMix url
    start { iso } end { iso }
    tags { text }
    products { sku }
  }
}
GRAPHQL;

    public const string STORES_BY_COORDINATES = <<<'GRAPHQL'
query SdkStoresByCoordinates($input: StoresByCoordinatesInput!) {
  storesByCoordinates(input: $input) {
    totalCount totalPages page
    stores {
      storeId name distance websiteURL
      location { address { street houseNumber city postalCode } latitude longitude }
      openingHours {
        monday { opensAt closesAt } tuesday { opensAt closesAt } wednesday { opensAt closesAt }
        thursday { opensAt closesAt } friday { opensAt closesAt } saturday { opensAt closesAt }
        sunday { opensAt closesAt }
        exceptions { startsOn endsOn reason }
      }
      commerce { homeDelivery { available } collection { available } inStore { available } }
      facilities { locationType }
    }
  }
}
GRAPHQL;

    public const string STORE = <<<'GRAPHQL'
query SdkStore($storeId: String!) {
  storeV2(storeId: $storeId) {
    storeId name websiteURL
    location { address { street houseNumber city postalCode } latitude longitude }
    openingHours {
      monday { opensAt closesAt } tuesday { opensAt closesAt } wednesday { opensAt closesAt }
      thursday { opensAt closesAt } friday { opensAt closesAt } saturday { opensAt closesAt }
      sunday { opensAt closesAt }
      exceptions { startsOn endsOn reason }
    }
    commerce { homeDelivery { available } collection { available } inStore { available } }
    contact { phoneNumber }
    facilities { locationType pickUpType parking pharmacy selfScan selfCheckout }
  }
}
GRAPHQL;

    public const string SEARCH_RECIPES = <<<'GRAPHQL'
query SdkSearchRecipes($input: RecipeSearchInput!) {
  searchRecipes(input: $input) {
    count start
    items {
      id title time link numberOfIngredients numberOfPersons calories course
      rating { count value }
    }
  }
}
GRAPHQL;

    public const string RECIPE = <<<'GRAPHQL'
query SdkRecipe($id: String!, $portions: Int) {
  recipe(id: $id, portions: $portions) {
    id title description time course dishType numberOfPersons fullImageUrl link
    instructions cookingTip kitchenUtensils { id name }
    ingredients { quantity name product { sku title price { price promoPrice } } }
  }
}
GRAPHQL;

    /**
     * Every document by operation name.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            'SdkSearchProducts' => self::SEARCH_PRODUCTS,
            'SdkSearchSuggestions' => self::SEARCH_SUGGESTIONS,
            'SdkProduct' => self::PRODUCT,
            'SdkProducts' => self::PRODUCTS,
            'SdkCategoriesTree' => self::CATEGORIES_TREE,
            'SdkPromotionTab' => self::PROMOTION_TAB,
            'SdkPromotion' => self::PROMOTION,
            'SdkStoresByCoordinates' => self::STORES_BY_COORDINATES,
            'SdkStore' => self::STORE,
            'SdkSearchRecipes' => self::SEARCH_RECIPES,
            'SdkRecipe' => self::RECIPE,
        ];
    }
}
