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
use Infrangible\CatalogSeo\Model\Product\MetaTemplate;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\Core\Helper\Stores;
use Magento\Catalog\Helper\Product as ProductHelper;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product as ProductModel;
use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Catalog\Model\ResourceModel\Category\Collection as CategoryCollection;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Catalog\Pricing\Price\FinalPriceInterface;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\GroupedProduct\Model\Product\Type\Grouped;

/**
 * The structured data of a product (schema.org Product) with its offer, ratings and reviews.
 *
 * Prices are the final prices of the product in the currency of the store, with or without tax like in the catalog.
 * Configurable and grouped products get the prices of their variants or products, bundle products the lowest and
 * highest price of their selections.
 */
class Product
{
    /** The availability of salable products. */
    public const IN_STOCK = 'https://schema.org/InStock';

    /** The availability of products that cannot be bought. */
    public const OUT_OF_STOCK = 'https://schema.org/OutOfStock';

    /** Properties that are things with a name, not texts. */
    private const NAMED_PROPERTIES = ['brand' => 'Brand', 'manufacturer' => 'Organization'];

    /** The properties that are dimensions, values with the unit of the setting "Dimension Unit". */
    private const DIMENSIONS = ['depth', 'height', 'width'];

    /**
     * @param Config $config
     * @param ProductAttributes $productAttributes
     * @param Reviews $reviews
     * @param Stores $storeHelper
     * @param Text $text
     * @param Variables $variables
     * @param ProductHelper $productHelper
     * @param MediaConfig $mediaConfig
     * @param OfferPolicies $offerPolicies
     * @param MetaTemplate $metaTemplate
     */
    public function __construct(
        protected Config $config,
        protected ProductAttributes $productAttributes,
        protected Reviews $reviews,
        protected Stores $storeHelper,
        protected Text $text,
        protected Variables $variables,
        protected ProductHelper $productHelper,
        protected MediaConfig $mediaConfig,
        protected OfferPolicies $offerPolicies,
        protected MetaTemplate $metaTemplate
    ) {
    }

    /**
     * Checks whether the structured data of products is shown.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->isEnabled('rich_snippets/product');
    }

    /**
     * Returns the structured data of the product.
     *
     * @param ProductModel $product
     *
     * @return array<string, mixed>
     */
    public function getData(ProductModel $product): array
    {
        $sku = $this->variables->stringValueOrDefault($product->getSku());

        $data = [
            '@context'   => 'https://schema.org',
            '@type'      => 'Product',
            // the name is required, the setting only chooses the attribute
            'name'       => $this->text->clean($product->getName()),
            'identifier' => $sku,
            'productID'  => $sku,
            'sku'        => $sku,
            'url'        => $this->getUrl($product)
        ];

        $imageUrl = $this->getImageUrl($product);

        if ($imageUrl !== '') {
            $data[ 'image' ] = $imageUrl;
        }

        foreach (ProductAttributes::PROPERTIES as $property) {
            if (! $this->productAttributes->isEnabled($property)) {
                continue;
            }

            $value = $this->productAttributes->getValue($product, $property);

            if ($value === '' && $property === 'description') {
                $value = $this->getMetaDescription($product);
            }

            if ($value !== '') {
                $data[ $property ] = $this->formatProperty($property, $value);
            }
        }

        $categories = $this->getCategoryNames($product);

        if (count($categories) > 0) {
            $data[ 'category' ] = $categories;
        }

        $data[ 'offers' ] = $this->getOffers($product);

        if ($this->config->isEnabled('rich_snippets/aggregate_rating')) {
            $aggregateRating = $this->reviews->getAggregateRating($product);

            if ($aggregateRating !== null) {
                $data[ 'aggregateRating' ] = $aggregateRating;
            }
        }

        if ($this->config->isEnabled('rich_snippets/review')) {
            $reviews = $this->reviews->getReviews($product);

            if (count($reviews) > 0) {
                $data[ 'review' ] = $reviews;
            }
        }

        return $data;
    }

    /**
     * Returns the meta description of the product, else the text of the template "Product Meta Description".
     *
     * @param ProductModel $product
     *
     * @return string an empty text without meta description
     */
    private function getMetaDescription(ProductModel $product): string
    {
        $metaDescription = $this->text->clean($product->getData('meta_description'));

        if ($metaDescription !== '') {
            return $metaDescription;
        }

        $template = $this->config->getValue('page/product_meta_description');

        return $template === '' ? '' : $this->metaTemplate->render($product, $template);
    }

    /**
     * Returns the URL of the base image of the product.
     *
     * @param ProductModel $product
     *
     * @return string an empty text if the product has no image
     */
    public function getImageUrl(ProductModel $product): string
    {
        $image = $product->getData('image');

        return is_string($image) && $image !== '' && $image !== 'no_selection' ?
            $this->mediaConfig->getMediaUrl($image) : '';
    }

    /**
     * Returns the value of a property in the form of schema.org.
     *
     * @param string $property
     * @param string $value
     *
     * @return string|array<string, mixed>
     */
    private function formatProperty(string $property, string $value): string|array
    {
        if (array_key_exists($property, self::NAMED_PROPERTIES)) {
            return ['@type' => self::NAMED_PROPERTIES[ $property ], 'name' => $value];
        }

        if ($property === 'weight' && is_numeric($value)) {
            $weightUnit = $this->config->getStoreValue('general/locale/weight_unit');

            return [
                '@type'    => 'QuantitativeValue',
                'value'    => (float)$value,
                'unitCode' => $weightUnit === 'lbs' ? 'LBR' : 'KGM'
            ];
        }

        $dimensionUnit = $this->config->getValue('rich_snippets/dimension_unit');

        if (in_array($property, self::DIMENSIONS, true) && is_numeric($value) && $dimensionUnit !== '') {
            return ['@type' => 'QuantitativeValue', 'value' => (float)$value, 'unitCode' => $dimensionUnit];
        }

        return $value;
    }

    /**
     * Returns the offer of the product.
     *
     * One offer with the lowest price, or with the setting "Aggregate Offer" for composite products the lowest and
     * highest price with an offer for each variant or product.
     *
     * @param ProductModel $product
     *
     * @return array<string, mixed>
     */
    public function getOffers(ProductModel $product): array
    {
        $url = $this->getUrl($product);
        $currency = $this->getCurrencyCode();

        $childOffers = array_map(
            fn(ProductModel $childProduct): array => [
                '@type'         => 'Offer',
                'name'          => $this->text->clean($childProduct->getName()),
                'sku'           => $this->variables->stringValueOrDefault($childProduct->getSku()),
                'url'           => $url,
                'price'         => $this->getFinalPrice($childProduct),
                'priceCurrency' => $currency,
                'availability'  => $this->getAvailability($childProduct)
            ],
            $this->getChildProducts($product)
        );

        [$lowPrice, $highPrice] = $this->getPriceRange($product, $childOffers);

        if ($product->isComposite() && $this->config->isEnabled('rich_snippets/aggregate_offer')) {
            $aggregateOffer = [
                '@type'         => 'AggregateOffer',
                'lowPrice'      => $lowPrice,
                'highPrice'     => $highPrice,
                'priceCurrency' => $currency,
                'availability'  => $this->getAvailability($product)
            ];

            if (count($childOffers) > 0) {
                $aggregateOffer[ 'offerCount' ] = count($childOffers);
                $aggregateOffer[ 'offers' ] = $childOffers;
            }

            return $this->addPolicies($aggregateOffer, $currency);
        }

        return $this->addPolicies(
            [
                '@type'         => 'Offer',
                'sku'           => $this->variables->stringValueOrDefault($product->getSku()),
                'url'           => $url,
                'price'         => $lowPrice,
                'priceCurrency' => $currency,
                'availability'  => $this->getAvailability($product)
            ],
            $currency
        );
    }

    /**
     * Adds the shipping details and the return policy of the settings to the offer.
     *
     * @param array $offer
     * @param string $currency
     *
     * @phpstan-param array<string, mixed> $offer
     *
     * @return array<string, mixed>
     */
    private function addPolicies(array $offer, string $currency): array
    {
        $shippingDetails = $this->offerPolicies->getShippingDetails($currency);

        if ($shippingDetails !== null) {
            $offer[ 'shippingDetails' ] = $shippingDetails;
        }

        $returnPolicy = $this->offerPolicies->getReturnPolicy();

        if ($returnPolicy !== null) {
            $offer[ 'hasMerchantReturnPolicy' ] = $returnPolicy;
        }

        return $offer;
    }

    /**
     * Returns the variants of configurable products and the products of grouped products.
     *
     * @param ProductModel $product
     *
     * @return list<ProductModel>
     */
    private function getChildProducts(ProductModel $product): array
    {
        $typeInstance = $product->getTypeInstance();

        if ($typeInstance instanceof Configurable) {
            $childProducts = $typeInstance->getUsedProducts($product);
        } elseif ($typeInstance instanceof Grouped) {
            $childProducts = $typeInstance->getAssociatedProducts($product);
        } else {
            return [];
        }

        return array_values(
            array_filter(
                $childProducts,
                static fn(mixed $childProduct): bool => $childProduct instanceof ProductModel
            )
        );
    }

    /**
     * Returns the lowest and the highest price of the product.
     *
     * @param ProductModel $product
     * @param array $childOffers
     *
     * @phpstan-param list<array<string, mixed>> $childOffers
     *
     * @return array{float, float}
     */
    private function getPriceRange(ProductModel $product, array $childOffers): array
    {
        $prices = array_filter(
            array_column($childOffers, 'price'),
            'is_float'
        );

        if (count($prices) > 0) {
            return [min($prices), max($prices)];
        }

        $finalPrice = $product->getPriceInfo()->getPrice(FinalPrice::PRICE_CODE);

        // bundle products: the cheapest and the most expensive choice of selections
        if ($product->isComposite() && $finalPrice instanceof FinalPriceInterface) {
            return [
                round($finalPrice->getMinimalPrice()->getValue(), 2),
                round($finalPrice->getMaximalPrice()->getValue(), 2)
            ];
        }

        $price = $this->getFinalPrice($product);

        return [$price, $price];
    }

    /**
     * Returns the final price of the product in the currency of the store, with tax if the catalog shows it.
     *
     * @param ProductModel $product
     *
     * @return float
     */
    private function getFinalPrice(ProductModel $product): float
    {
        return round($product->getPriceInfo()->getPrice(FinalPrice::PRICE_CODE)->getAmount()->getValue(), 2);
    }

    /**
     * Returns the availability of the product.
     *
     * @param ProductModel $product
     *
     * @return string
     */
    private function getAvailability(ProductModel $product): string
    {
        return $this->productHelper->getSkipSaleableCheck() || $product->isSalable() ? self::IN_STOCK :
            self::OUT_OF_STOCK;
    }

    /**
     * Returns the URL of the product without category path.
     *
     * @param ProductModel $product
     *
     * @return string
     */
    private function getUrl(ProductModel $product): string
    {
        return $product->getUrlModel()->getUrl($product, ['_ignore_category' => true]);
    }

    /**
     * Returns the code of the currency of the current store.
     *
     * @return string an empty text if there is no current store
     */
    private function getCurrencyCode(): string
    {
        try {
            return $this->variables->stringValueOrDefault($this->storeHelper->getStore()->getCurrentCurrencyCode());
        } catch (NoSuchEntityException) {
            return '';
        }
    }

    /**
     * Returns the names of the active categories of the product in the category tree of its store.
     *
     * @param ProductModel $product
     *
     * @return list<string>
     */
    private function getCategoryNames(ProductModel $product): array
    {
        try {
            $rootCategoryId = $this->storeHelper->getStore($product->getStoreId())->getRootCategoryId();

            /** @var CategoryCollection $categoryCollection */
            $categoryCollection = $product->getCategoryCollection();

            $categoryCollection->addNameToResult();
            $categoryCollection->addIsActiveFilter();
            $categoryCollection->addFieldToFilter(
                'path',
                ['like' => sprintf('%s/%d/%%', Category::TREE_ROOT_ID, $this->variables->intValue($rootCategoryId))]
            );
        } catch (LocalizedException) {
            return [];
        }

        $names = [];

        /** @var Category $category */
        foreach ($categoryCollection as $category) {
            $name = $this->text->clean($category->getName());

            if ($name !== '') {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }
}
