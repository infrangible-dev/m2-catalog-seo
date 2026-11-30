<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model;

use Infrangible\Core\Helper\Stores;

/**
 * The settings of the module and of Magento that the module uses, of the current store.
 */
class Config
{
    /** The section of the settings of the module. */
    public const SECTION = 'infrangible_catalogseo';

    /**
     * @param Stores $storeHelper
     */
    public function __construct(protected Stores $storeHelper)
    {
    }

    /**
     * Checks whether a setting of the module is enabled.
     *
     * @param string $path the path in the section of the module, for example "open_graph/enable"
     *
     * @return bool
     */
    public function isEnabled(string $path): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::SECTION . '/' . $path);
    }

    /**
     * Returns a setting of the module as trimmed text, an empty text if it is not set.
     *
     * @param string $path the path in the section of the module, for example "facebook/app_id"
     *
     * @return string
     */
    public function getValue(string $path): string
    {
        return $this->getStoreValue(self::SECTION . '/' . $path);
    }

    /**
     * Returns a setting of the module as number, 0 if it is not set or no number.
     *
     * @param string $path the path in the section of the module, for example "page/title_max_length"
     *
     * @return int
     */
    public function getNumber(string $path): int
    {
        $value = $this->getValue($path);

        return preg_match('/^\d+$/', $value) === 1 ? (int)$value : 0;
    }

    /**
     * Returns any setting of the store as trimmed text, an empty text if it is not set.
     *
     * @param string $path the full path, for example "general/store_information/name"
     *
     * @return string
     */
    public function getStoreValue(string $path): string
    {
        $value = $this->storeHelper->getStoreConfig($path);

        return is_scalar($value) ? trim((string)$value) : '';
    }
}
