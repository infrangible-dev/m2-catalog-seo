<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Cms\Helper;

use Infrangible\CatalogSeo\Model\Robots;
use Magento\Cms\Helper\Page as Subject;
use Magento\Cms\Model\Page as CmsPage;
use Magento\Framework\View\Result\Page as ResultPage;

/**
 * Sets the robots of CMS pages, also of the home page.
 */
class Page
{
    /**
     * @param Robots $robots
     * @param CmsPage $cmsPage the page that the helper loads
     */
    public function __construct(protected Robots $robots, protected CmsPage $cmsPage)
    {
    }

    /**
     * Sets the robots, if the CMS page has an own setting.
     *
     * @param Subject $subject
     * @param mixed $result
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterPrepareResultPage(Subject $subject, mixed $result): mixed
    {
        if ($result instanceof ResultPage) {
            $this->robots->apply($result->getConfig(), $this->cmsPage);
        }

        return $result;
    }
}
