<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\Core\Helper\Stores;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * Tests with settings of the store.
 */
abstract class ConfigTestCase extends TestCase
{
    /**
     * Creates the settings of the module with the values of the current store.
     *
     * @param array<string, string> $values the values by full path
     *
     * @return Config
     */
    protected function createConfig(array $values): Config
    {
        return new Config($this->createStoreHelper($values));
    }

    /**
     * Creates the helper of the stores with the values of the current store.
     *
     * @param array<string, string> $values the values by full path
     * @param string $webUrl the base URL of the store
     *
     * @return Stores&Stub
     */
    protected function createStoreHelper(array $values, string $webUrl = 'https://shop.test/'): Stores&Stub
    {
        $storeHelper = $this->createStub(Stores::class);
        $storeHelper->method('getStoreConfig')->willReturnCallback(
            fn(string $path): ?string => $values[ $path ] ?? null
        );
        $storeHelper->method('getStoreConfigFlag')->willReturnCallback(
            fn(string $path): bool => ($values[ $path ] ?? '') === '1'
        );
        $storeHelper->method('getWebUrl')->willReturn($webUrl);
        $storeHelper->method('getSiteLogo')->willReturn($webUrl . 'media/logo/logo.png');

        return $storeHelper;
    }
}
