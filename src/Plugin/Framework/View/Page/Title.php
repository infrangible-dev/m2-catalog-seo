<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Plugin\Framework\View\Page;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Text;
use Magento\Framework\View\Page\Title as Subject;

/**
 * Shortens the title of the pages, with prefix and suffix, to the maximum length of the settings.
 *
 * Only the full title is shortened; the heading of the page (the short title) stays complete.
 */
class Title
{
    /**
     * @param Config $config
     * @param Text $text
     */
    public function __construct(protected Config $config, protected Text $text)
    {
    }

    /**
     * Shortens the full title.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     * @noinspection PhpUnusedParameterInspection the signature of the plugin is given
     */
    public function afterGet(Subject $subject, string $result): string
    {
        return $this->text->truncate($result, $this->config->getNumber('page/title_max_length'));
    }
}
