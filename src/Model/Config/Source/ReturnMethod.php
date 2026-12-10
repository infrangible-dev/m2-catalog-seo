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
 * The return methods of schema.org (ReturnMethodEnumeration), or none.
 */
class ReturnMethod implements OptionSourceInterface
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
            ['value' => 'ReturnByMail', 'label' => __('By Mail')],
            ['value' => 'ReturnInStore', 'label' => __('In Store')],
            ['value' => 'ReturnAtKiosk', 'label' => __('At Kiosk')]
        ];
    }
}
