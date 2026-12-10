<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Console\Command\Script;

use Infrangible\CatalogSeo\Model\StructuredData\Check;
use Infrangible\CatalogSeo\Model\StructuredData\Problems;
use Infrangible\CatalogSeo\Model\StructuredData\Validator;
use Infrangible\Core\Console\Command\Script;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Checks the structured data of all products, or of one, and lists the problems. Ends with 1 if there are critical
 * problems, so that a deployment can stop on them.
 */
class CheckStructuredData extends Script
{
    /**
     * @param Check $check
     * @param Problems $problems
     * @param Validator $validator
     */
    public function __construct(
        protected Check $check,
        protected Problems $problems,
        protected Validator $validator
    ) {
    }

    /**
     * Runs the check and lists the problems.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return int
     */
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $productOption = $input->getOption('product');
        $productId = is_numeric($productOption) ? (int)$productOption : 0;

        if ($productId > 0) {
            $this->check->checkProduct($productId);
        } else {
            $output->writeln(sprintf('Checked products: %d', $this->check->checkAll()));
        }

        $critical = false;

        foreach ($this->problems->getRows() as $row) {
            if ($productId > 0 && $row[ 'product_id' ] !== $productId) {
                continue;
            }

            $critical = $critical || $row[ 'severity' ] === Validator::SEVERITY_CRITICAL;

            $output->writeln(
                sprintf(
                    '%s (%s, store %d): %s: %s',
                    $row[ 'name' ],
                    $row[ 'sku' ],
                    $row[ 'store_id' ],
                    $row[ 'severity' ],
                    $this->validator->getMessage($row[ 'code' ])->render()
                )
            );
        }

        $counts = $this->problems->getProductCounts();

        $output->writeln(
            sprintf(
                'Products with critical problems: %d, with warnings only: %d',
                $counts[ Validator::SEVERITY_CRITICAL ],
                $counts[ Validator::SEVERITY_WARNING ]
            )
        );

        return $critical ? 1 : 0;
    }
}
