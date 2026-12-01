<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Observer;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Product\MetaTemplate;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Gives Infrangible AI Visibility the description of products without description for llms.txt and their Markdown
 * versions: the text of the template "Product Meta Description", the meta description of their product page.
 */
class InfrangibleAiVisibilityProductDescription implements ObserverInterface
{
    /**
     * @param Config $config
     * @param MetaTemplate $metaTemplate
     */
    public function __construct(protected Config $config, protected MetaTemplate $metaTemplate)
    {
    }

    /**
     * Sets the description of the transport object if it has none.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $product = $event->getData('product');
        $transport = $event->getData('transport');

        $description = $transport instanceof DataObject ? $transport->getDataByKey('description') : null;

        if (! $product instanceof Product || ! $transport instanceof DataObject ||
            (is_scalar($description) && trim((string)$description) !== '')) {

            return;
        }

        $template = $this->config->getValue('page/product_meta_description');

        if ($template !== '') {
            $transport->setData('description', $this->metaTemplate->render($product, $template));
        }
    }
}
