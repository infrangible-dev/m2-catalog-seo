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
 * The types of stores of schema.org for the structured data of the organization. The names are the English names of
 * schema.org.
 */
class Store implements OptionSourceInterface
{
    /** The names of the types by type. */
    private const TYPES = [
        'AutoPartsStore'       => 'Auto Parts Store',
        'BikeStore'            => 'Bike Store',
        'BookStore'            => 'Book Store',
        'ClothingStore'        => 'Clothing Store',
        'ComputerStore'        => 'Computer Store',
        'ConvenienceStore'     => 'Convenience Store',
        'DepartmentStore'      => 'Department Store',
        'ElectronicsStore'     => 'Electronics Store',
        'Florist'              => 'Florist',
        'FurnitureStore'       => 'Furniture Store',
        'GardenStore'          => 'Garden Store',
        'GroceryStore'         => 'Grocery Store',
        'HardwareStore'        => 'Hardware Store',
        'HobbyShop'            => 'Hobby Shop',
        'HomeGoodsStore'       => 'Home Goods Store',
        'JewelryStore'         => 'Jewelry Store',
        'LiquorStore'          => 'Liquor Store',
        'MensClothingStore'    => 'Men\'s Clothing Store',
        'MobilePhoneStore'     => 'Mobile Phone Store',
        'MovieRentalStore'     => 'Movie Rental Store',
        'MusicStore'           => 'Music Store',
        'OfficeEquipmentStore' => 'Office Equipment Store',
        'OutletStore'          => 'Outlet Store',
        'PawnShop'             => 'Pawn Shop',
        'PetStore'             => 'Pet Store',
        'ShoeStore'            => 'Shoe Store',
        'SportingGoodsStore'   => 'Sporting Goods Store',
        'Store'                => 'Store',
        'TireShop'             => 'Tire Shop',
        'ToyStore'             => 'Toy Store',
        'WholesaleStore'       => 'Wholesale Store'
    ];

    /**
     * Returns the types as options.
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];

        foreach (self::TYPES as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }

    /**
     * Returns the names of the types by type.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return self::TYPES;
    }
}
