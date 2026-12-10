<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Catalog\Block\Product\View;

use Infrangible\CatalogSeo\Model\Config;
use Magento\Catalog\Block\Product\View\Gallery as Subject;
use Magento\Catalog\Helper\Image;
use Magento\Framework\DataObject;
use Magento\Framework\Escaper;

/**
 * Adds the main image of the product to the microdata of the product page (schema.org Product of Luma), which has
 * none because the gallery is built by JavaScript. Not if the structured data of products is shown: then the product
 * page has no microdata of the product.
 */
class Gallery
{
    /** The name of the gallery of the product page in the layout. */
    private const BLOCK_NAME = 'product.info.media.image';

    /**
     * @param Image $imageHelper
     * @param Escaper $escaper
     * @param Config $config
     */
    public function __construct(
        protected Image $imageHelper,
        protected Escaper $escaper,
        protected Config $config
    ) {
    }

    /**
     * Adds the image to the HTML of the gallery of the product page.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     */
    public function afterToHtml(Subject $subject, string $result): string
    {
        if ($subject->getNameInLayout() !== self::BLOCK_NAME || $this->config->isEnabled('rich_snippets/product')) {
            return $result;
        }

        $imageUrl = null;
        $firstImageUrl = null;

        /** @var DataObject $image */
        foreach ($subject->getGalleryImages() as $image) {
            $url = $image->getData('medium_image_url');

            if (! is_string($url) || $url === '') {
                continue;
            }

            $firstImageUrl ??= $url;

            if ($subject->isMainImage($image)) {
                $imageUrl = $url;
                break;
            }
        }

        $imageUrl ??= $firstImageUrl ?? $this->imageHelper->getDefaultPlaceholderUrl('image');

        return $result . sprintf('<meta itemprop="image" content="%s"/>', $this->escaper->escapeUrl($imageUrl));
    }
}
