<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Saves the attributes of the product properties of the structured data by code instead of ID, as the settings do
 * since version 2.1.0. Codes stay the same in all installations of a shop, IDs do not.
 */
class AttributeCodes implements DataPatchInterface
{
    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(protected ModuleDataSetupInterface $moduleDataSetup)
    {
    }

    /**
     * Replaces the IDs of the attribute settings with the codes of the attributes.
     *
     * Settings of missing attributes are emptied.
     *
     * @return $this
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $configTable = $this->moduleDataSetup->getTable('core_config_data');

        $settings = $connection->fetchPairs(
            $connection->select()->from($configTable, ['config_id', 'value'])->where(
                'path LIKE ?',
                'infrangible_catalogseo/rich_snippets/%_attribute_id%'
            )->where('value REGEXP ?', '^[0-9]+$')
        );

        if ($settings === []) {
            return $this;
        }

        $attributeCodes = $connection->fetchPairs(
            $connection->select()->from(
                $this->moduleDataSetup->getTable('eav_attribute'),
                ['attribute_id', 'attribute_code']
            )->where('attribute_id IN (?)', array_map('intval', $settings))
        );

        foreach ($settings as $configId => $attributeId) {
            $connection->update(
                $configTable,
                ['value' => $attributeCodes[ $attributeId ] ?? null],
                ['config_id = ?' => $configId]
            );
        }

        return $this;
    }

    /**
     * Returns the patches to apply before this one.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * Returns the former names of this patch.
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
