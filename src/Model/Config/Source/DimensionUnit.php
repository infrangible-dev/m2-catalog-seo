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
 * The units of the dimensions of products: the unit codes of schema.org (common codes of the UN) with their symbols, or
 * no unit.
 */
class DimensionUnit implements OptionSourceInterface
{
    /** The symbols of the units by code. */
    public const UNITS = [
        'MMT' => 'mm',
        'CMT' => 'cm',
        'MTR' => 'm',
        'INH' => 'in',
        'FOT' => 'ft'
    ];

    /**
     * Returns the options for a select field, first the option without unit.
     *
     * @return array<int, array{value: string, label: mixed}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('No Unit')]];

        foreach (self::UNITS as $code => $symbol) {
            $options[] = ['value' => $code, 'label' => $symbol];
        }

        return $options;
    }
}
