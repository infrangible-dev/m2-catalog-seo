<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\Config\Source;

use Magento\Config\Model\Config\Source\Design\Robots as RobotsSource;
use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

/**
 * The values for the robots of search engines, with the default of the store view.
 */
class Robots extends AbstractSource
{
    /**
     * @param RobotsSource $robotsSource
     */
    public function __construct(protected RobotsSource $robotsSource)
    {
    }

    /**
     * Returns the options, first the default of the store view.
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    public function getAllOptions(): array
    {
        return array_merge(
            [['value' => '', 'label' => __('Default of the Store View')]],
            $this->robotsSource->toOptionArray()
        );
    }
}
