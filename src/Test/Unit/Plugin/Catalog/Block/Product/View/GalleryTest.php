<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Plugin\Catalog\Block\Product\View;

use ArrayIterator;
use Infrangible\CatalogSeo\Plugin\Catalog\Block\Product\View\Gallery;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Catalog\Block\Product\View\Gallery as GalleryBlock;
use Magento\Catalog\Helper\Image;
use Magento\Framework\Data\Collection;
use Magento\Framework\DataObject;
use Magento\Framework\Escaper;

/**
 * Tests the image of the microdata of the product page.
 */
class GalleryTest extends ConfigTestCase
{
    /**
     * Creates the plugin.
     *
     * @param array<string, string> $values the settings
     *
     * @return Gallery
     */
    private function createPlugin(array $values = []): Gallery
    {
        $imageHelper = $this->createStub(Image::class);
        $imageHelper->method('getDefaultPlaceholderUrl')->willReturn('https://shop.test/placeholder.jpg');

        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeUrl')->willReturnCallback(fn(string $url): string => htmlspecialchars($url));

        return new Gallery($imageHelper, $escaper, $this->createConfig($values));
    }

    /**
     * Creates a gallery block with the name and the images; the second image is the main image.
     *
     * @param string $name
     * @param list<DataObject> $images
     *
     * @return GalleryBlock
     */
    private function createGallery(string $name, array $images): GalleryBlock
    {
        $collection = $this->createStub(Collection::class);
        $collection->method('getIterator')->willReturn(new ArrayIterator($images));

        $gallery = $this->createStub(GalleryBlock::class);
        $gallery->method('getNameInLayout')->willReturn($name);
        $gallery->method('getGalleryImages')->willReturn($collection);
        $gallery->method('isMainImage')->willReturnCallback(
            fn(DataObject $image): bool => $image->getData('main') === true
        );

        return $gallery;
    }

    /**
     * The main image is added, else the first image, else the placeholder; other galleries stay as they are.
     */
    public function testAddsTheMainImage(): void
    {
        $plugin = $this->createPlugin();

        $first = new DataObject(['medium_image_url' => 'https://shop.test/a.jpg?x=1&y=2']);
        $main = new DataObject(['medium_image_url' => 'https://shop.test/b.jpg', 'main' => true]);

        $this->assertSame(
            '<div></div><meta itemprop="image" content="https://shop.test/b.jpg"/>',
            $plugin->afterToHtml($this->createGallery('product.info.media.image', [$first, $main]), '<div></div>')
        );
        $this->assertSame(
            '<meta itemprop="image" content="https://shop.test/a.jpg?x=1&amp;y=2"/>',
            $plugin->afterToHtml($this->createGallery('product.info.media.image', [$first]), '')
        );
        $this->assertSame(
            '<meta itemprop="image" content="https://shop.test/placeholder.jpg"/>',
            $plugin->afterToHtml($this->createGallery('product.info.media.image', []), '')
        );
        $this->assertSame(
            '<div></div>',
            $plugin->afterToHtml($this->createGallery('product.info.media.video', [$main]), '<div></div>')
        );
    }

    /**
     * With the structured data of products, the product page has no microdata of the product to add the image to.
     */
    public function testAddsNoImageWithTheStructuredDataOfProducts(): void
    {
        $plugin = $this->createPlugin(['infrangible_catalogseo/rich_snippets/product' => '1']);

        $main = new DataObject(['medium_image_url' => 'https://shop.test/b.jpg', 'main' => true]);

        $this->assertSame(
            '<div></div>',
            $plugin->afterToHtml($this->createGallery('product.info.media.image', [$main]), '<div></div>')
        );
    }
}
