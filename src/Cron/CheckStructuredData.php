<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Cron;

use Infrangible\CatalogSeo\Model\StructuredData\Check;

/**
 * Checks the structured data of all products every night.
 */
class CheckStructuredData
{
    /**
     * @param Check $check
     */
    public function __construct(protected Check $check)
    {
    }

    /**
     * Runs the check.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->check->checkAll();
    }
}
