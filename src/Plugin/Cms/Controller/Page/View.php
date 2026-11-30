<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Cms\Controller\Page;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Config;
use Magento\Cms\Controller\Page\View as Subject;
use Magento\Cms\Helper\Page as PageHelper;
use Magento\Framework\View\Result\Page;

/**
 * Adds the canonical link of CMS pages: the URL of the page without parameters.
 */
class View
{
    /**
     * @param Config $config
     * @param PageHelper $pageHelper
     * @param Variables $variables
     */
    public function __construct(
        protected Config $config,
        protected PageHelper $pageHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Adds the canonical link to the page of the result.
     *
     * @param Subject $subject
     * @param mixed $result
     *
     * @return mixed
     */
    public function afterExecute(Subject $subject, mixed $result): mixed
    {
        if (! $result instanceof Page || ! $this->config->isEnabled('page/cms_canonical_tag')) {
            return $result;
        }

        $request = $subject->getRequest();
        $pageId = $request->getParam('page_id', $request->getParam('id'));
        $pageUrl = is_scalar($pageId) ? $this->pageHelper->getPageUrl((string)$pageId) : null;

        if (is_string($pageUrl) && $pageUrl !== '') {
            $result->getConfig()->addRemotePageAsset($pageUrl, 'canonical', ['attributes' => ['rel' => 'canonical']]);
        }

        return $result;
    }
}
