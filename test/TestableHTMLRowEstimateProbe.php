<?php

/**
 * TestableHTMLRowEstimateProbe.php
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Test;

/**
 * Records the estimated height of each table row rendered.
 */
class TestableHTMLRowEstimateProbe extends \Com\Tecnick\Pdf\Tcpdf
{
    /** @var array<int, float> */
    private array $rowEstimates = [];

    /**
     * Return the estimated row heights keyed by the DOM index of the row.
     *
     * @return array<int, float>
     */
    public function exposeRowEstimates(): array
    {
        return $this->rowEstimates;
    }

    #[\Override]
    protected function estimateHTMLTableRowCells(array &$hrc, int $trkey): array
    {
        $cells = parent::estimateHTMLTableRowCells($hrc, $trkey);
        $this->rowEstimates[$trkey] = $cells['height'];

        return $cells;
    }
}
