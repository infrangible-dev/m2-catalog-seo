<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The return policies of schema.org (MerchantReturnEnumeration).
 */
class ReturnPolicyCategory implements OptionSourceInterface
{
    /**
     * Returns the options for a select field.
     *
     * @return array<int, array{value: string, label: mixed}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 'MerchantReturnFiniteReturnWindow', 'label' => __('Within a Number of Days')],
            ['value' => 'MerchantReturnUnlimitedWindow', 'label' => __('Without Time Limit')],
            ['value' => 'MerchantReturnNotPermitted', 'label' => __('Not Permitted')]
        ];
    }
}
