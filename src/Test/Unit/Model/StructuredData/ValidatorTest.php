<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\StructuredData;

use Infrangible\CatalogSeo\Model\StructuredData\Validator;
use PHPUnit\Framework\TestCase;

/**
 * Tests the check of the structured data of products against the rules of Google.
 */
class ValidatorTest extends TestCase
{
    /** The structured data of a product without problems. */
    private const COMPLETE = [
        '@type'       => 'Product',
        'name'        => 'Awakening',
        'image'       => 'https://shop.test/media/awakening.jpg',
        'description' => 'A unique piece.',
        'brand'       => ['@type' => 'Brand', 'name' => 'Art by Johanna'],
        'offers'      => [
            '@type'                   => 'Offer',
            'price'                   => 550.0,
            'priceCurrency'           => 'EUR',
            'availability'            => 'https://schema.org/InStock',
            'shippingDetails'         => ['@type' => 'OfferShippingDetails'],
            'hasMerchantReturnPolicy' => ['@type' => 'MerchantReturnPolicy']
        ]
    ];

    /**
     * Returns the codes and severities of the problems.
     *
     * @param array<string, mixed> $data
     * @param bool $reviewsEnabled
     *
     * @return array<string, string>
     */
    private function getProblems(array $data, bool $reviewsEnabled = false): array
    {
        $problems = [];

        foreach ((new Validator())->validate($data, $reviewsEnabled) as $problem) {
            $problems[ $problem[ 'code' ] ] = $problem[ 'severity' ];
        }

        return $problems;
    }

    /**
     * Complete data has no problems; without reviews in the shop, missing ratings and reviews are no problem.
     */
    public function testFindsNoProblemsInCompleteData(): void
    {
        $this->assertSame([], $this->getProblems(self::COMPLETE));
        $this->assertSame(
            ['aggregate_rating' => Validator::SEVERITY_WARNING, 'review' => Validator::SEVERITY_WARNING],
            $this->getProblems(self::COMPLETE, true)
        );
        $this->assertSame(
            [],
            $this->getProblems(self::COMPLETE + ['aggregateRating' => ['ratingValue' => 5], 'review' => [['x']]], true)
        );
    }

    /**
     * The problems that the Search Console reported for the shop before version 2.3.0 are warnings.
     */
    public function testFindsTheMissingRecommendedFields(): void
    {
        $data = self::COMPLETE;

        unset($data[ 'description' ], $data[ 'brand' ]);
        $data[ 'offers' ] = ['@type' => 'Offer', 'price' => 550.0, 'priceCurrency' => 'EUR'];

        $this->assertSame(
            [
                'description'      => Validator::SEVERITY_WARNING,
                'identifier'       => Validator::SEVERITY_WARNING,
                'availability'     => Validator::SEVERITY_WARNING,
                'shipping_details' => Validator::SEVERITY_WARNING,
                'return_policy'    => Validator::SEVERITY_WARNING
            ],
            $this->getProblems($data)
        );

        $data[ 'gtin13' ] = '4006381333931';

        $this->assertArrayNotHasKey('identifier', $this->getProblems($data));
    }

    /**
     * Missing name, image or price and a price of zero are critical.
     */
    public function testFindsTheCriticalProblems(): void
    {
        $data = self::COMPLETE;

        $data[ 'name' ] = ' ';
        unset($data[ 'image' ]);
        $data[ 'offers' ][ 'price' ] = 0.0;
        $data[ 'offers' ][ 'priceCurrency' ] = '';

        $this->assertSame(
            [
                'name'           => Validator::SEVERITY_CRITICAL,
                'image'          => Validator::SEVERITY_CRITICAL,
                'price_zero'     => Validator::SEVERITY_CRITICAL,
                'price_currency' => Validator::SEVERITY_CRITICAL
            ],
            $this->getProblems($data)
        );

        unset($data[ 'offers' ][ 'price' ]);

        $this->assertArrayHasKey('price', $this->getProblems($data));

        unset($data[ 'offers' ]);

        $this->assertSame(
            [
                'name'                => Validator::SEVERITY_CRITICAL,
                'offer_review_rating' => Validator::SEVERITY_CRITICAL,
                'offers'              => Validator::SEVERITY_CRITICAL,
                'image'               => Validator::SEVERITY_CRITICAL
            ],
            $this->getProblems($data)
        );
    }

    /**
     * An aggregate offer has its lowest price instead of a price.
     */
    public function testAcceptsTheLowestPriceOfAnAggregateOffer(): void
    {
        $data = self::COMPLETE;

        $data[ 'offers' ] = ['@type' => 'AggregateOffer', 'lowPrice' => 10.0, 'highPrice' => 20.0] +
            $data[ 'offers' ];
        unset($data[ 'offers' ][ 'price' ]);

        $this->assertSame([], $this->getProblems($data));
    }

    /**
     * Every problem has a message, the problems of the settings an advice.
     */
    public function testDescribesTheProblems(): void
    {
        $validator = new Validator();

        $this->assertSame(
            'Missing field "shippingDetails" (in "offers")',
            $validator->getMessage('shipping_details')->render()
        );
        $this->assertSame(
            'No global identifier provided (e.g., GTIN or brand)',
            $validator->getMessage('identifier')->render()
        );
        $this->assertNotNull($validator->getAdvice('return_policy'));
        $this->assertNull($validator->getAdvice('availability'));
    }
}
