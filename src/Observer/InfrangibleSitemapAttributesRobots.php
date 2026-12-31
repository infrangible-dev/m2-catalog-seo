<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Observer;

use Infrangible\CatalogSeo\Model\Robots;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Loads the robots of the products and categories for the sitemap.
 */
class InfrangibleSitemapAttributesRobots implements ObserverInterface
{
    /**
     * Adds the robots to the attributes that the sitemap loads.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $attributes = $observer->getEvent()->getData('attributes');

        if (! $attributes instanceof DataObject) {
            return;
        }

        $attributeCodes = $attributes->getData('attributes');
        $attributeCodes = is_array($attributeCodes) ? $attributeCodes : [];
        $attributeCodes[] = Robots::ATTRIBUTE_CODE;

        $attributes->setData('attributes', $attributeCodes);
    }
}
