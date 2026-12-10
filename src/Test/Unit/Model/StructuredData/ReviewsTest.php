<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\StructuredData;

use ArrayIterator;
use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\StructuredData\Reviews;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Infrangible\Core\Helper\Review as ReviewHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Review\Model\ResourceModel\Review\Collection;
use Magento\Review\Model\ResourceModel\Review\Summary\Collection as SummaryCollection;
use Magento\Review\Model\Review;

/**
 * Tests the ratings and reviews of products.
 */
class ReviewsTest extends ConfigTestCase
{
    /**
     * Creates the reviews with the settings, a summary and the reviews.
     *
     * @param array<string, string> $values
     * @param array<string, mixed> $summaryData
     * @param list<Review> $reviews
     *
     * @return Reviews
     */
    private function createReviews(array $values, array $summaryData, array $reviews = []): Reviews
    {
        $summaryCollection = $this->createStub(SummaryCollection::class);
        $summaryCollection->method('getFirstItem')->willReturn(new DataObject($summaryData));

        $reviewCollection = $this->createStub(Collection::class);
        $reviewCollection->method('getIterator')->willReturn(new ArrayIterator($reviews));

        $reviewHelper = $this->createStub(ReviewHelper::class);
        $reviewHelper->method('getReviewSummaryCollection')->willReturn($summaryCollection);
        $reviewHelper->method('getReviewCollection')->willReturn($reviewCollection);

        return new Reviews($this->createConfig($values), $reviewHelper, new Text(), new Variables());
    }

    /**
     * Creates a product of store 1.
     *
     * @return Product
     */
    private function createProduct(): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn('5');
        $product->method('getStoreId')->willReturn('1');

        return $product;
    }

    /**
     * The average rating in percent becomes stars, or stays in percent on the scale of 0 to 100.
     */
    public function testReturnsTheAggregateRating(): void
    {
        $summary = ['reviews_count' => '3', 'rating_summary' => '87'];

        $this->assertSame(
            [
                '@type'       => 'AggregateRating',
                'bestRating'  => 5,
                'worstRating' => 1,
                'reviewCount' => 3,
                'ratingValue' => 4.4
            ],
            $this->createReviews([], $summary)->getAggregateRating($this->createProduct())
        );

        $rating = $this->createReviews(
            ['infrangible_catalogseo/rich_snippets/aggregate_rating_scale' => '1'],
            $summary
        )->getAggregateRating($this->createProduct());

        $this->assertSame(100, $rating[ 'bestRating' ] ?? null);
        $this->assertSame(87.0, $rating[ 'ratingValue' ] ?? null);

        $this->assertNull($this->createReviews([], [])->getAggregateRating($this->createProduct()));
    }

    /**
     * Reviews have their author, date, texts and the average of their votes.
     */
    public function testReturnsTheReviews(): void
    {
        $review = $this->createStub(Review::class);
        $review->method('getData')->willReturnCallback(
            fn(string $key): array|string|null => [
                'nickname'     => 'Ann',
                'title'        => 'Great <b>bag</b>',
                'detail'       => "Roomy\nand light",
                'created_at'   => '2026-11-02 10:11:12',
                'rating_votes' => [new DataObject(['value' => '5']), new DataObject(['value' => '4'])]
            ][ $key ] ?? null
        );

        $this->assertSame(
            [
                [
                    '@type'         => 'Review',
                    'author'        => ['@type' => 'Person', 'name' => 'Ann'],
                    'name'          => 'Great bag',
                    'reviewBody'    => 'Roomy and light',
                    'datePublished' => '2026-11-02',
                    'reviewRating'  => [
                        '@type'       => 'Rating',
                        'bestRating'  => 5,
                        'worstRating' => 1,
                        'ratingValue' => 4.5
                    ]
                ]
            ],
            $this->createReviews([], [], [$review])->getReviews($this->createProduct())
        );
    }
}
