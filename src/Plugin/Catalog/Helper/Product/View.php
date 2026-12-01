<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Catalog\Helper\Product;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Product\MetaTemplate;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Catalog\Helper\Product\View as Subject;
use Magento\Framework\View\Result\Page as ResultPage;

/**
 * The meta title and the meta description of product pages from the templates of the settings "Product Meta Title"
 * and "Product Meta Description", for products without their own. Magento sets title and description of product pages
 * at the end of prepareAndRender(), from the meta data of the product or its name.
 */
class View
{
    /**
     * @param Config $config
     * @param MetaTemplate $metaTemplate
     * @param CatalogHelper $catalogHelper
     */
    public function __construct(
        protected Config $config,
        protected MetaTemplate $metaTemplate,
        protected CatalogHelper $catalogHelper
    ) {
    }

    /**
     * Sets title and description of the page of a product without its own meta title and description.
     *
     * @param Subject $subject
     * @param Subject $result
     * @param ResultPage $resultPage
     *
     * @return Subject
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterPrepareAndRender(Subject $subject, Subject $result, ResultPage $resultPage): Subject
    {
        $product = $this->catalogHelper->getProduct();

        if ($product === null) {
            return $result;
        }

        $pageConfig = $resultPage->getConfig();

        $titleTemplate = $this->config->getValue('page/product_meta_title');

        if ($titleTemplate !== '' && $this->isEmpty($product->getData('meta_title'))) {
            $title = $this->metaTemplate->render($product, $titleTemplate);

            if ($title !== '') {
                $pageConfig->getTitle()->set($title);
            }
        }

        $descriptionTemplate = $this->config->getValue('page/product_meta_description');

        if ($descriptionTemplate !== '' && $this->isEmpty($product->getData('meta_description'))) {
            $description = $this->metaTemplate->render($product, $descriptionTemplate);

            if ($description !== '') {
                $pageConfig->setDescription($description);
            }
        }

        return $result;
    }

    /**
     * Checks whether the value of the product is empty or only white space.
     *
     * @param mixed $value
     *
     * @return bool
     */
    private function isEmpty(mixed $value): bool
    {
        return ! is_scalar($value) || trim((string)$value) === '';
    }
}
