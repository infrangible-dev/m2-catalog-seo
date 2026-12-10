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
 * The return fees of schema.org (ReturnFeesEnumeration), or none.
 */
class ReturnFees implements OptionSourceInterface
{
    /**
     * Returns the options for a select field.
     *
     * @return array<int, array{value: string, label: mixed}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => '', 'label' => __('-- Please Select --')],
            ['value' => 'FreeReturn', 'label' => __('Free Return')],
            ['value' => 'ReturnFeesCustomerResponsibility', 'label' => __('Paid by the Customer')]
        ];
    }
}
