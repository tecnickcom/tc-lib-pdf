<?php

/**
 * SVGStyleStackProbe.php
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
 * Records the parent style that resolveSVGTagStyle() reads from the style stack.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * @phpstan-import-type TSVGAttributes from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TSVGStyle from \Com\Tecnick\Pdf\SVG
 * @phpstan-import-type TTMatrix from \Com\Tecnick\Pdf\Graph\Base
 */
class SVGStyleStackProbe extends \Com\Tecnick\Pdf\Tcpdf
{
    /**
     * Parent styles that are not equal to their normalized form.
     *
     * @var list<array<string, mixed>>
     */
    public array $unnormalized = [];

    /**
     * Number of parent styles read.
     */
    public int $reads = 0;

    /**
     * @param TSVGAttributes $attr
     * @param TTMatrix $ctm
     *
     * @return array{0: TSVGStyle, 1: TSVGStyle, 2: TTMatrix}
     */
    #[\Override]
    protected function resolveSVGTagStyle(int $soid, array &$attr, int $xmldepth, array $ctm): array
    {
        $result = parent::resolveSVGTagStyle($soid, $attr, $xmldepth, $ctm);
        $prev = $result[1];
        $normalized = $prev;
        $this->normalizeSVGStyleArray($normalized);
        ++$this->reads;
        if ($normalized !== $prev) {
            $this->unnormalized[] = $prev;
        }

        return $result;
    }
}
