<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use Magento\Framework\Phrase;

/**
 * Checks the structured data of a product against the rules of Google for merchant listings and product snippets, as
 * the Search Console reports them: critical problems keep the product out of the rich results, warnings are
 * recommended fields that are missing.
 */
class Validator
{
    /** A problem that keeps the product out of the rich results. */
    public const SEVERITY_CRITICAL = 'critical';

    /** A recommended field that is missing. */
    public const SEVERITY_WARNING = 'warning';

    /** The merchant listings of Google (Shopping tab, product knowledge panels). */
    public const FEATURE_MERCHANT = 'merchant';

    /** The product snippets of Google (price, availability and rating in the search results). */
    public const FEATURE_SNIPPET = 'snippet';

    /** Both features. */
    public const FEATURE_ALL = 'all';

    /** The properties that identify a product globally. */
    private const IDENTIFIERS = ['brand', 'gtin', 'gtin8', 'gtin12', 'gtin13', 'gtin14', 'mpn'];

    /**
     * Returns the problems of the structured data of a product.
     *
     * @param array $data the structured data of the product
     * @param bool $reviewsEnabled whether the shop has reviews, else their absence is no problem
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @return list<array{code: string, feature: string, severity: string}>
     */
    public function validate(array $data, bool $reviewsEnabled): array
    {
        $problems = [];

        $add = static function (string $code, string $feature, string $severity) use (&$problems): void {
            $problems[] = ['code' => $code, 'feature' => $feature, 'severity' => $severity];
        };

        if (! $this->hasValue($data, 'name')) {
            $add('name', self::FEATURE_ALL, self::SEVERITY_CRITICAL);
        }

        $offer = is_array($data[ 'offers' ] ?? null) ? $data[ 'offers' ] : null;

        if ($offer === null) {
            if (! $this->hasValue($data, 'review') && ! $this->hasValue($data, 'aggregateRating')) {
                $add('offer_review_rating', self::FEATURE_SNIPPET, self::SEVERITY_CRITICAL);
            }

            $add('offers', self::FEATURE_MERCHANT, self::SEVERITY_CRITICAL);
        }

        if (! $this->hasValue($data, 'image')) {
            $add('image', self::FEATURE_MERCHANT, self::SEVERITY_CRITICAL);
        }

        if ($offer !== null) {
            // an aggregate offer of composite products has its lowest price instead of a price
            $price = $offer[ 'price' ] ?? $offer[ 'lowPrice' ] ?? null;

            if (! is_numeric($price)) {
                $add('price', self::FEATURE_MERCHANT, self::SEVERITY_CRITICAL);
            } elseif ((float)$price <= 0) {
                $add('price_zero', self::FEATURE_MERCHANT, self::SEVERITY_CRITICAL);
            }

            if (! $this->hasValue($offer, 'priceCurrency')) {
                $add('price_currency', self::FEATURE_MERCHANT, self::SEVERITY_CRITICAL);
            }
        }

        if (! $this->hasValue($data, 'description')) {
            $add('description', self::FEATURE_MERCHANT, self::SEVERITY_WARNING);
        }

        if (! $this->hasIdentifier($data)) {
            $add('identifier', self::FEATURE_MERCHANT, self::SEVERITY_WARNING);
        }

        if ($offer !== null) {
            if (! $this->hasValue($offer, 'availability')) {
                $add('availability', self::FEATURE_ALL, self::SEVERITY_WARNING);
            }

            if (! $this->hasValue($offer, 'shippingDetails')) {
                $add('shipping_details', self::FEATURE_MERCHANT, self::SEVERITY_WARNING);
            }

            if (! $this->hasValue($offer, 'hasMerchantReturnPolicy')) {
                $add('return_policy', self::FEATURE_MERCHANT, self::SEVERITY_WARNING);
            }
        }

        if ($reviewsEnabled) {
            if (! $this->hasValue($data, 'aggregateRating')) {
                $add('aggregate_rating', self::FEATURE_SNIPPET, self::SEVERITY_WARNING);
            }

            if (! $this->hasValue($data, 'review')) {
                $add('review', self::FEATURE_SNIPPET, self::SEVERITY_WARNING);
            }
        }

        return $problems;
    }

    /**
     * Returns the description of a problem, in the words of the Search Console.
     *
     * @param string $code
     *
     * @return Phrase
     */
    public function getMessage(string $code): Phrase
    {
        return match ($code) {
            'name'                => __('Missing field "%1"', 'name'),
            'image'               => __('Missing field "%1"', 'image'),
            'offers'              => __('Missing field "%1"', 'offers'),
            'offer_review_rating' => __('Either "offers", "review" or "aggregateRating" should be specified'),
            'price'               => __('Missing field "%1" (in "offers")', 'price'),
            'price_zero'          => __('The price must be greater than zero (in "offers")'),
            'price_currency'      => __('Missing field "%1" (in "offers")', 'priceCurrency'),
            'description'         => __('Missing field "%1"', 'description'),
            'identifier'          => __('No global identifier provided (e.g., GTIN or brand)'),
            'availability'        => __('Missing field "%1" (in "offers")', 'availability'),
            'shipping_details'    => __('Missing field "%1" (in "offers")', 'shippingDetails'),
            'return_policy'       => __('Missing field "%1" (in "offers")', 'hasMerchantReturnPolicy'),
            'aggregate_rating'    => __('Missing field "%1"', 'aggregateRating'),
            'review'              => __('Missing field "%1"', 'review'),
            default               => __('Unknown problem "%1"', $code)
        };
    }

    /**
     * Returns how to solve a problem with the settings of the module (Rich Snippets) or the product.
     *
     * @param string $code
     *
     * @return Phrase|null null without advice
     */
    public function getAdvice(string $code): ?Phrase
    {
        return match ($code) {
            'name'                => __('Give the product a name.'),
            'image'               => __('Give the product a base image.'),
            'price', 'price_zero' => __('Give the product a price above zero.'),
            'description'         => __('Switch on Description; Product Meta Description is its fallback.'),
            'identifier'          => __('Switch on Brand with an attribute or a default value, or GTIN or MPN.'),
            'shipping_details'    => __('Switch on Shipping Details with a shipping rate or the carrier Flat Rate.'),
            'return_policy'       => __('Switch on Return Policy.'),
            'aggregate_rating',
            'review'              => __('Switch on Aggregate Rating and Reviews; they need approved reviews.'),
            default               => null
        };
    }

    /**
     * Checks whether the property has a value.
     *
     * @param array $data
     * @param string $property
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @return bool
     */
    private function hasValue(array $data, string $property): bool
    {
        $value = $data[ $property ] ?? null;

        return is_array($value) ? count($value) > 0 : is_scalar($value) && trim((string)$value) !== '';
    }

    /**
     * Checks whether the product has a brand, a GTIN or an MPN.
     *
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     *
     * @return bool
     */
    private function hasIdentifier(array $data): bool
    {
        foreach (self::IDENTIFIERS as $property) {
            if ($this->hasValue($data, $property)) {
                return true;
            }
        }

        return false;
    }
}
