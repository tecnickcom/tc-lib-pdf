<?php

/**
 * TestableSVGNestLimits.php
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Test;

/**
 * Tcpdf with low limits for the nested SVG images loaded by image elements.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class TestableSVGNestLimits extends \Com\Tecnick\Pdf\Tcpdf
{
    /**
     * Maximum number of nested SVG documents in one addSVG() call.
     *
     * @var int
     */
    protected const int SVGMAXIMAGECOUNT = 16;

    /**
     * Maximum total size in bytes of the nested SVG documents in one addSVG() call.
     *
     * @var int
     */
    protected const int SVGMAXIMAGEBYTES = 65_536;
}
