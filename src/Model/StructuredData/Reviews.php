<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\Core\Helper\Review as ReviewHelper;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Review\Model\Review;

/**
 * The ratings and the approved reviews of a product in the store of the product as structured data.
 */
class Reviews
{
    /**
     * @param Config $config
     * @param ReviewHelper $reviewHelper
     * @param Text $text
     * @param Variables $variables
     */
    public function __construct(
        protected Config $config,
        protected ReviewHelper $reviewHelper,
        protected Text $text,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the average rating of the product (schema.org AggregateRating), on a scale of 1 to 5 or of 0 to 100.
     *
     * @param Product $product
     *
     * @return array<string, mixed>|null null if the product has no reviews
     */
    public function getAggregateRating(Product $product): ?array
    {
        $summaryCollection = $this->reviewHelper->getReviewSummaryCollection();

        $summaryCollection->addEntityFilter($this->variables->intValue($product->getId()));
        $summaryCollection->addStoreFilter($this->variables->intValue($product->getStoreId()));

        $summary = $summaryCollection->getFirstItem();

        $reviewsCount = $summary->getData('reviews_count');
        $ratingSummary = $summary->getData('rating_summary');

        if (! is_numeric($reviewsCount) || (int)$reviewsCount === 0 || ! is_numeric($ratingSummary)) {
            return null;
        }

        $reviewsCount = (int)$reviewsCount;

        // Magento keeps the average in percent
        $percent = (float)$ratingSummary;

        if ($this->config->isEnabled('rich_snippets/aggregate_rating_scale')) {
            return [
                '@type'       => 'AggregateRating',
                'bestRating'  => 100,
                'worstRating' => 0,
                'reviewCount' => $reviewsCount,
                'ratingValue' => round($percent, 1)
            ];
        }

        return [
            '@type'       => 'AggregateRating',
            'bestRating'  => 5,
            'worstRating' => 1,
            'reviewCount' => $reviewsCount,
            'ratingValue' => round($percent / 20, 1)
        ];
    }

    /**
     * Returns the approved reviews of the product (schema.org Review), the newest first.
     *
     * @param Product $product
     *
     * @return list<array<string, mixed>>
     */
    public function getReviews(Product $product): array
    {
        $reviewCollection = $this->reviewHelper->getReviewCollection();

        $reviewCollection->addEntityFilter('product', $this->variables->intValue($product->getId()));
        $reviewCollection->addStoreFilter($this->variables->intValue($product->getStoreId()));
        $reviewCollection->addStatusFilter(Review::STATUS_APPROVED);
        $reviewCollection->setDateOrder();
        $reviewCollection->addRateVotes();

        $reviews = [];

        /** @var Review $review */
        foreach ($reviewCollection as $review) {
            $reviews[] = $this->getReview($review);
        }

        return $reviews;
    }

    /**
     * Returns the review as structured data; its rating is the average of its votes.
     *
     * @param Review $review
     *
     * @return array<string, mixed>
     */
    private function getReview(Review $review): array
    {
        $data = [
            '@type'      => 'Review',
            'author'     => ['@type' => 'Person', 'name' => $this->text->clean($review->getData('nickname'))],
            'name'       => $this->text->clean($review->getData('title')),
            'reviewBody' => $this->text->clean($review->getData('detail'))
        ];

        $createdAt = strtotime($this->variables->stringValueOrDefault($review->getData('created_at')));

        if ($createdAt !== false) {
            $data[ 'datePublished' ] = date('Y-m-d', $createdAt);
        }

        $votes = $review->getData('rating_votes');
        $values = [];

        if (is_iterable($votes)) {
            foreach ($votes as $vote) {
                if ($vote instanceof DataObject && is_numeric($vote->getData('value'))) {
                    $values[] = (float)$vote->getData('value');
                }
            }
        }

        if (count($values) > 0) {
            $data[ 'reviewRating' ] = [
                '@type'       => 'Rating',
                'bestRating'  => 5,
                'worstRating' => 1,
                'ratingValue' => round(array_sum($values) / count($values), 1)
            ];
        }

        return $data;
    }
}
