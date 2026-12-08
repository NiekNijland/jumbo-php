<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo;

use NiekNijland\Jumbo\Http\GuzzleTransport;
use NiekNijland\Jumbo\Http\HttpClient;
use NiekNijland\Jumbo\Resource\Categories;
use NiekNijland\Jumbo\Resource\Products;
use NiekNijland\Jumbo\Resource\Promotions;
use NiekNijland\Jumbo\Resource\Recipes;
use NiekNijland\Jumbo\Resource\Stores;
use NiekNijland\Jumbo\Support\SystemClock;

/**
 * Unofficial, read-only, anonymous client for the GraphQL API behind jumbo.com. For personal, low-volume use only:
 * Jumbo's terms restrict automated access to its website and apps, see the README.
 */
final readonly class Jumbo
{
    private Products $products;

    private Categories $categories;

    private Promotions $promotions;

    private Stores $stores;

    private Recipes $recipes;

    public function __construct(Config $config = new Config)
    {
        $clock = $config->clock ?? new SystemClock;
        $http = new HttpClient($config->transport ?? new GuzzleTransport, $clock, $config);

        $this->products = new Products($http);
        $this->categories = new Categories($http);
        $this->promotions = new Promotions($http);
        $this->stores = new Stores($http, $clock);
        $this->recipes = new Recipes($http);
    }

    public function products(): Products
    {
        return $this->products;
    }

    public function categories(): Categories
    {
        return $this->categories;
    }

    public function promotions(): Promotions
    {
        return $this->promotions;
    }

    public function stores(): Stores
    {
        return $this->stores;
    }

    public function recipes(): Recipes
    {
        return $this->recipes;
    }
}
