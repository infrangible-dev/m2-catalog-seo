<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model;

use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;

/**
 * Tests the settings of the module.
 */
class ConfigTest extends ConfigTestCase
{
    /**
     * Settings of the module are read in its section, numbers only from digits.
     */
    public function testReadsTheSettings(): void
    {
        $config = $this->createConfig(
            [
                'infrangible_catalogseo/open_graph/enable'      => '1',
                'infrangible_catalogseo/facebook/app_id'        => ' 123 ',
                'infrangible_catalogseo/page/title_max_length'  => '70',
                'infrangible_catalogseo/page/title_max_description' => '-1',
                'general/store_information/name'                => 'Luma'
            ]
        );

        $this->assertTrue($config->isEnabled('open_graph/enable'));
        $this->assertFalse($config->isEnabled('twitter_card/enable'));
        $this->assertSame('123', $config->getValue('facebook/app_id'));
        $this->assertSame('', $config->getValue('twitter_card/user_name'));
        $this->assertSame(70, $config->getNumber('page/title_max_length'));
        $this->assertSame(0, $config->getNumber('page/title_max_description'));
        $this->assertSame('Luma', $config->getStoreValue('general/store_information/name'));
    }
}
