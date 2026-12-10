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
use Infrangible\CatalogSeo\Model\Product\MetaTemplate;
use Infrangible\CatalogSeo\Model\StructuredData\OfferPolicies;
use Infrangible\CatalogSeo\Model\StructuredData\Product;
use Infrangible\CatalogSeo\Model\StructuredData\ProductAttributes;
use Infrangible\CatalogSeo\Model\StructuredData\Reviews;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Catalog\Helper\Product as ProductHelper;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product as ProductModel;
use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Catalog\Model\Product\Type\Simple;
use Magento\Catalog\Model\Product\Url;
use Magento\Catalog\Model\ResourceModel\Category\Collection;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\Pricing\Amount\AmountInterface;
use Magento\Framework\Pricing\PriceInfo\Base;
use Magento\Store\Model\Store;

/**
 * Tests the structured data of products.
 */
class ProductTest extends ConfigTestCase
{
    /**
     * Creates the product data with the settings and the attribute values of the properties.
     *
     * @param array<string, string> $values
     * @param array<string, string> $attributeValues values by property, the enabled properties
     *
     * @return Product
     */
    private function createProductData(array $values, array $attributeValues = []): Product
    {
        $productAttributes = $this->createStub(ProductAttributes::class);
        $productAttributes->method('isEnabled')->willReturnCallback(
            fn(string $property): bool => array_key_exists($property, $attributeValues)
        );
        $productAttributes->method('getValue')->willReturnCallback(
            fn(ProductModel $product, string $property): string => $attributeValues[ $property ] ?? ''
        );

        $reviews = $this->createStub(Reviews::class);
        $reviews->method('getAggregateRating')->willReturn(
            ['@type' => 'AggregateRating', 'reviewCount' => 2, 'ratingValue' => 4.5]
        );
        $reviews->method('getReviews')->willReturn([]);

        $store = $this->createStub(Store::class);
        $store->method('getCurrentCurrencyCode')->willReturn('EUR');
        $store->method('getRootCategoryId')->willReturn('2');

        $storeHelper = $this->createStoreHelper($values);
        $storeHelper->method('getStore')->willReturn($store);

        $mediaConfig = $this->createStub(MediaConfig::class);
        $mediaConfig->method('getMediaUrl')->willReturnCallback(
            fn(string $file): string => 'https://shop.test/media/catalog/product' . $file
        );

        $metaTemplate = $this->createStub(MetaTemplate::class);
        $metaTemplate->method('render')->willReturnCallback(
            fn(ProductModel $product, string $template): string =>
                str_replace('{{sku}}', (string)$product->getSku(), $template)
        );

        $config = $this->createConfig($values);

        return new Product(
            $config,
            $productAttributes,
            $reviews,
            $storeHelper,
            new Text(),
            new Variables(),
            $this->createStub(ProductHelper::class),
            $mediaConfig,
            new OfferPolicies($config),
            $metaTemplate
        );
    }

    /**
     * Creates a product.
     *
     * @param string $sku
     * @param float $finalPrice
     * @param bool $salable
     * @param list<ProductModel>|null $variants the variants of a configurable product, null for a simple product
     * @param string|null $metaDescription
     *
     * @return ProductModel
     */
    private function createProduct(
        string $sku,
        float $finalPrice,
        bool $salable = true,
        ?array $variants = null,
        ?string $metaDescription = null
    ): ProductModel {
        $amount = $this->createStub(AmountInterface::class);
        $amount->method('getValue')->willReturn($finalPrice);

        $price = $this->createStub(FinalPrice::class);
        $price->method('getAmount')->willReturn($amount);

        $priceInfo = $this->createStub(Base::class);
        $priceInfo->method('getPrice')->willReturn($price);

        $urlModel = $this->createStub(Url::class);
        $urlModel->method('getUrl')->willReturn('https://shop.test/' . strtolower($sku) . '.html');

        $category = $this->createStub(Category::class);
        $category->method('getName')->willReturn('Bags');

        $categoryCollection = $this->createStub(Collection::class);
        $categoryCollection->method('getIterator')->willReturn(new ArrayIterator([$category]));

        if ($variants === null) {
            $typeInstance = $this->createStub(Simple::class);
        } else {
            $typeInstance = $this->createStub(Configurable::class);
            $typeInstance->method('getUsedProducts')->willReturn($variants);
        }

        $product = $this->createStub(ProductModel::class);
        $product->method('getSku')->willReturn($sku);
        $product->method('getName')->willReturn('Product ' . $sku);
        $product->method('getStoreId')->willReturn('1');
        $product->method('getData')->willReturnCallback(
            fn(string $key): ?string => match ($key) {
                'image'            => '/m/b/' . strtolower($sku) . '.jpg',
                'meta_description' => $metaDescription,
                default            => null
            }
        );
        $product->method('getUrlModel')->willReturn($urlModel);
        $product->method('getPriceInfo')->willReturn($priceInfo);
        $product->method('isSalable')->willReturn($salable);
        $product->method('isComposite')->willReturn($variants !== null);
        $product->method('getTypeInstance')->willReturn($typeInstance);
        $product->method('getCategoryCollection')->willReturn($categoryCollection);

        return $product;
    }

    /**
     * A simple product has its data, the properties of the attributes and one offer.
     */
    public function testReturnsTheDataOfASimpleProduct(): void
    {
        $productData = $this->createProductData(
            [
                'infrangible_catalogseo/rich_snippets/product'          => '1',
                'infrangible_catalogseo/rich_snippets/aggregate_rating' => '1',
                'general/locale/weight_unit'                            => 'kgs'
            ],
            ['name' => 'Joust Duffle Bag', 'brand' => 'Luma', 'gtin13' => '4006381333931', 'weight' => '1.5']
        );

        $this->assertTrue($productData->isEnabled());
        $this->assertSame(
            [
                '@context'        => 'https://schema.org',
                '@type'           => 'Product',
                'name'            => 'Joust Duffle Bag',
                'identifier'      => '24-MB01',
                'productID'       => '24-MB01',
                'sku'             => '24-MB01',
                'url'             => 'https://shop.test/24-mb01.html',
                'image'           => 'https://shop.test/media/catalog/product/m/b/24-mb01.jpg',
                'brand'           => ['@type' => 'Brand', 'name' => 'Luma'],
                'gtin13'          => '4006381333931',
                'weight'          => ['@type' => 'QuantitativeValue', 'value' => 1.5, 'unitCode' => 'KGM'],
                'category'        => ['Bags'],
                'offers'          => [
                    '@type'         => 'Offer',
                    'sku'           => '24-MB01',
                    'url'           => 'https://shop.test/24-mb01.html',
                    'price'         => 34.0,
                    'priceCurrency' => 'EUR',
                    'availability'  => Product::IN_STOCK
                ],
                'aggregateRating' => ['@type' => 'AggregateRating', 'reviewCount' => 2, 'ratingValue' => 4.5]
            ],
            $productData->getData($this->createProduct('24-MB01', 34.0))
        );
    }

    /**
     * Configurable products get the lowest price of their variants, or with "Aggregate Offer" an offer per variant.
     */
    public function testReturnsTheOffersOfTheVariants(): void
    {
        $product = $this->createProduct(
            'WJ01',
            0.0,
            true,
            [$this->createProduct('WJ01-S', 66.4), $this->createProduct('WJ01-M', 59.996, false)]
        );

        $offer = $this->createProductData([])->getOffers($product);

        $this->assertSame('Offer', $offer[ '@type' ] ?? null);
        $this->assertSame(60.0, $offer[ 'price' ] ?? null);

        $aggregateOffer = $this->createProductData(['infrangible_catalogseo/rich_snippets/aggregate_offer' => '1'])
            ->getOffers($product);

        $this->assertSame('AggregateOffer', $aggregateOffer[ '@type' ] ?? null);
        $this->assertSame(60.0, $aggregateOffer[ 'lowPrice' ] ?? null);
        $this->assertSame(66.4, $aggregateOffer[ 'highPrice' ] ?? null);
        $this->assertSame(2, $aggregateOffer[ 'offerCount' ] ?? null);
        $this->assertSame(
            [
                '@type'         => 'Offer',
                'name'          => 'Product WJ01-M',
                'sku'           => 'WJ01-M',
                'url'           => 'https://shop.test/wj01.html',
                'price'         => 60.0,
                'priceCurrency' => 'EUR',
                'availability'  => Product::OUT_OF_STOCK
            ],
            is_array($aggregateOffer[ 'offers' ] ?? null) ? ($aggregateOffer[ 'offers' ][ 1 ] ?? null) : null
        );
    }

    /**
     * Numeric dimensions are values with the unit of the setting "Dimension Unit", texts without unit.
     */
    public function testReturnsTheDimensionsWithTheUnit(): void
    {
        $attributeValues = ['depth' => 'flat', 'height' => '60', 'width' => '80.5'];

        $data = $this->createProductData(
            [
                'infrangible_catalogseo/rich_snippets/product'        => '1',
                'infrangible_catalogseo/rich_snippets/dimension_unit' => 'CMT'
            ],
            $attributeValues
        )->getData($this->createProduct('ART-1', 900.0));

        $this->assertSame('flat', $data[ 'depth' ]);
        $this->assertSame(['@type' => 'QuantitativeValue', 'value' => 60.0, 'unitCode' => 'CMT'], $data[ 'height' ]);
        $this->assertSame(['@type' => 'QuantitativeValue', 'value' => 80.5, 'unitCode' => 'CMT'], $data[ 'width' ]);

        $data = $this->createProductData(['infrangible_catalogseo/rich_snippets/product' => '1'], $attributeValues)
            ->getData($this->createProduct('ART-1', 900.0));

        $this->assertSame('60', $data[ 'height' ]);
        $this->assertSame('80.5', $data[ 'width' ]);
    }

    /**
     * Without value of the attributes, the description is the meta description of the product, else the text of the
     * template "Product Meta Description".
     */
    public function testReturnsTheMetaDescriptionAsDescription(): void
    {
        $values = [
            'infrangible_catalogseo/rich_snippets/product'         => '1',
            'infrangible_catalogseo/page/product_meta_description' => 'Painting {{sku}}. A unique piece.'
        ];

        $data = $this->createProductData($values, ['description' => ''])
            ->getData($this->createProduct('ART-1', 900.0));

        $this->assertSame('Painting ART-1. A unique piece.', $data[ 'description' ]);

        $data = $this->createProductData($values, ['description' => ''])
            ->getData($this->createProduct('ART-1', 900.0, true, null, ' <p>Own text</p> '));

        $this->assertSame('Own text', $data[ 'description' ]);

        $data = $this->createProductData($values, ['description' => 'Long text'])
            ->getData($this->createProduct('ART-1', 900.0, true, null, 'Own text'));

        $this->assertSame('Long text', $data[ 'description' ]);

        $data = $this->createProductData(['infrangible_catalogseo/rich_snippets/product' => '1'], ['description' => ''])
            ->getData($this->createProduct('ART-1', 900.0));

        $this->assertArrayNotHasKey('description', $data);
    }

    /**
     * The offer has the shipping details and the return policy of the settings.
     */
    public function testReturnsTheOfferWithShippingDetailsAndReturnPolicy(): void
    {
        $offer = $this->createProductData(
            [
                'infrangible_catalogseo/rich_snippets/shipping_details' => '1',
                'infrangible_catalogseo/rich_snippets/shipping_rate'    => '9.90',
                'infrangible_catalogseo/rich_snippets/return_policy'    => '1',
                'infrangible_catalogseo/rich_snippets/return_days'      => '14',
                'general/country/allow'                                 => 'DE'
            ]
        )->getOffers($this->createProduct('ART-1', 900.0));

        $this->assertSame(
            [
                '@type'               => 'OfferShippingDetails',
                'shippingRate'        => ['@type' => 'MonetaryAmount', 'value' => 9.9, 'currency' => 'EUR'],
                'shippingDestination' => [['@type' => 'DefinedRegion', 'addressCountry' => 'DE']]
            ],
            $offer[ 'shippingDetails' ] ?? null
        );
        $this->assertSame(
            [
                '@type'                => 'MerchantReturnPolicy',
                'applicableCountry'    => ['DE'],
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays'   => 14
            ],
            $offer[ 'hasMerchantReturnPolicy' ] ?? null
        );

        $offer = $this->createProductData([])->getOffers($this->createProduct('ART-1', 900.0));

        $this->assertArrayNotHasKey('shippingDetails', $offer);
        $this->assertArrayNotHasKey('hasMerchantReturnPolicy', $offer);
    }
}
