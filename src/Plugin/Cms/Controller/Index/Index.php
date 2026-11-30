<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Cms\Controller\Index;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\Core\Helper\Stores;
use Magento\Cms\Controller\Index\Index as Subject;
use Magento\Framework\View\Result\Page;

/**
 * Adds the canonical link of the home page: the base URL of the store.
 */
class Index
{
    /**
     * @param Config $config
     * @param Stores $storeHelper
     */
    public function __construct(protected Config $config, protected Stores $storeHelper)
    {
    }

    /**
     * Adds the canonical link to the page of the result.
     *
     * @param Subject $subject
     * @param mixed $result
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterExecute(Subject $subject, mixed $result): mixed
    {
        if ($result instanceof Page && $this->config->isEnabled('page/home_canonical_tag')) {
            $result->getConfig()->addRemotePageAsset(
                $this->storeHelper->getWebUrl(),
                'canonical',
                ['attributes' => ['rel' => 'canonical']]
            );
        }

        return $result;
    }
}
