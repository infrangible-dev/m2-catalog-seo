<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Setup\Patch\Data;

use Infrangible\CatalogSeo\Model\Config\Source\Robots as RobotsSource;
use Infrangible\CatalogSeo\Model\Robots;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Setup\CategorySetupFactory;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Validator\ValidateException;

/**
 * Adds the attribute for the robots of search engines to products and categories.
 */
class RobotsAttributes implements DataPatchInterface
{
    /** The groups of the attribute in the attribute sets. */
    private const GROUPS = [
        Product::ENTITY  => 'Search Engine Optimization',
        Category::ENTITY => 'General Information'
    ];

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param CategorySetupFactory $categorySetupFactory
     */
    public function __construct(
        protected ModuleDataSetupInterface $moduleDataSetup,
        protected CategorySetupFactory $categorySetupFactory
    ) {
    }

    /**
     * Adds the attributes to all attribute sets, if they do not exist.
     *
     * @return $this
     * @throws LocalizedException
     * @throws ValidateException
     */
    public function apply(): static
    {
        $categorySetup = $this->categorySetupFactory->create(['setup' => $this->moduleDataSetup]);

        foreach (self::GROUPS as $entityType => $group) {
            if ($categorySetup->getAttributeId($entityType, Robots::ATTRIBUTE_CODE)) {
                continue;
            }

            $categorySetup->addAttribute(
                $entityType,
                Robots::ATTRIBUTE_CODE,
                [
                    'label'                   => 'Robots',
                    'type'                    => 'varchar',
                    'source'                  => RobotsSource::class,
                    'input'                   => 'select',
                    'group'                   => $group,
                    'sort_order'              => 100,
                    'global'                  => ScopedAttributeInterface::SCOPE_STORE,
                    'visible'                 => true,
                    'required'                => false,
                    'user_defined'            => false,
                    'searchable'              => false,
                    'filterable'              => false,
                    'comparable'              => false,
                    'visible_on_front'        => false,
                    'used_in_product_listing' => false,
                    'used_for_sort_by'        => false,
                    'used_for_promo_rules'    => false,
                    'is_used_in_grid'         => false
                ]
            );
        }

        return $this;
    }

    /**
     * Returns the patches that have to run first: none.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * Returns other names of the patch: none.
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
    }
}
