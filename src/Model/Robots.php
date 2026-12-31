<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model;

use FeWeDev\Base\Variables;
use Magento\Framework\DataObject;
use Magento\Framework\View\Page\Config as PageConfig;

/**
 * The own setting of products, categories and CMS pages for the robots of search engines.
 */
class Robots
{
    /** Code of the attributes, and column of the CMS pages. */
    public const ATTRIBUTE_CODE = 'meta_robots';

    /**
     * @param Variables $variables
     */
    public function __construct(protected Variables $variables)
    {
    }

    /**
     * Sets the robots of a page, if its product, category or CMS page has an own setting.
     *
     * @param PageConfig $pageConfig
     * @param DataObject $entity
     *
     * @return void
     */
    public function apply(PageConfig $pageConfig, DataObject $entity): void
    {
        $robots = trim($this->variables->stringValueOrDefault($entity->getData(self::ATTRIBUTE_CODE)));

        if ($robots !== '') {
            $pageConfig->setRobots($robots);
        }
    }

    /**
     * Tells whether a value keeps a page out of the search results.
     *
     * @param mixed $robots
     *
     * @return bool
     */
    public function isNoIndex(mixed $robots): bool
    {
        return stripos($this->variables->stringValueOrDefault($robots), 'noindex') !== false;
    }
}
