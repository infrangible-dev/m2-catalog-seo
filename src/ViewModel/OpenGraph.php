<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\ViewModel;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Text;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\Page\Config as PageConfig;

/**
 * The Open Graph description of product pages, for the template of Magento's Open Graph tags of products.
 */
class OpenGraph implements ArgumentInterface
{
    /**
     * @param PageConfig $pageConfig
     * @param Text $text
     * @param Config $config
     */
    public function __construct(protected PageConfig $pageConfig, protected Text $text, protected Config $config)
    {
    }

    /**
     * Returns the description of the product for Open Graph.
     *
     * The short description of the product, else the meta description of the page, as plain text shortened to the
     * maximum length of descriptions.
     *
     * @param Product $product
     *
     * @return string
     */
    public function getProductDescription(Product $product): string
    {
        $description = $this->text->clean($product->getData('short_description'));

        if ($description === '') {
            $description = $this->text->clean($this->pageConfig->getDescription());
        }

        return $this->text->truncate($description, $this->config->getNumber('page/title_max_description'));
    }
}
