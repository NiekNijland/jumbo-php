<?php

declare(strict_types=1);

namespace NiekNijland\Jumbo\Tests\Unit\Graphql;

use NiekNijland\Jumbo\Graphql\Documents;
use NiekNijland\Jumbo\Testing\FakeJumbo;
use PHPUnit\Framework\TestCase;

final class DocumentsTest extends TestCase
{
    public function test_every_document_is_a_named_query_without_trailing_whitespace(): void
    {
        $this->assertCount(11, Documents::all());

        foreach (Documents::all() as $name => $document) {
            $this->assertStringStartsWith('query '.$name.'(', $document, $name);
            $this->assertSame(rtrim($document), $document, $name);
            $this->assertStringNotContainsString("\r", $document);
            $this->assertStringNotContainsString("\t", $document);
            $this->assertStringNotContainsString("\u{2014}", $document);
            $this->assertStringNotContainsString('__schema', $document);
            $this->assertStringNotContainsString('mutation', $document);
            $this->assertSame(substr_count($document, '{'), substr_count($document, '}'), $name);
        }
    }

    public function test_the_fake_operation_names_match_the_documents(): void
    {
        $names = [
            FakeJumbo::SEARCH_PRODUCTS, FakeJumbo::SEARCH_SUGGESTIONS, FakeJumbo::PRODUCT, FakeJumbo::PRODUCTS,
            FakeJumbo::CATEGORIES_TREE, FakeJumbo::PROMOTION_TAB, FakeJumbo::PROMOTION, FakeJumbo::STORES_BY_COORDINATES,
            FakeJumbo::STORE, FakeJumbo::SEARCH_RECIPES, FakeJumbo::RECIPE,
        ];

        $this->assertEqualsCanonicalizing(array_keys(Documents::all()), $names);
    }
}
