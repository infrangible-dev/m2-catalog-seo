<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Catalog\Controller\Category;

use Infrangible\CatalogSeo\Model\Robots;
use Magento\Catalog\Controller\Category\View as Subject;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Framework\View\Result\Page;

/**
 * Sets the robots of category pages.
 */
class View
{
    /**
     * @param Robots $robots
     * @param CatalogHelper $catalogHelper
     */
    public function __construct(protected Robots $robots, protected CatalogHelper $catalogHelper)
    {
    }

    /**
     * Sets the robots, if the category has an own setting.
     *
     * @param Subject $subject
     * @param mixed $result
     *
     * @return mixed
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterExecute(Subject $subject, mixed $result): mixed
    {
        $category = $this->catalogHelper->getCategory();

        if ($result instanceof Page && $category !== null) {
            $this->robots->apply($result->getConfig(), $category);
        }

        return $result;
    }
}
