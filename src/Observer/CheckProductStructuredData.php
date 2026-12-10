<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\StructuredData\Check;
use Magento\Catalog\Model\Product;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Checks the structured data of a product after it was saved in the admin, so that the report and the message of the
 * admin show its problems right away.
 */
class CheckProductStructuredData implements ObserverInterface
{
    /**
     * @param Check $check
     * @param Variables $variables
     * @param LoggerInterface $logger
     */
    public function __construct(
        protected Check $check,
        protected Variables $variables,
        protected LoggerInterface $logger
    ) {
    }

    /**
     * Checks the saved product; an error never stops the saving.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $product = $observer->getEvent()->getData('product');

        if (! $product instanceof Product) {
            return;
        }

        try {
            $this->check->checkProduct($this->variables->intValue($product->getId()));
        } catch (\Throwable $exception) {
            $this->logger->error(
                sprintf('Could not check the structured data of the saved product: %s', $exception->getMessage())
            );
        }
    }
}
