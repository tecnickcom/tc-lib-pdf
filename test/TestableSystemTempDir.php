<?php

/**
 * TestableSystemTempDir.php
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
 * Tcpdf with a configurable system temporary directory.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class TestableSystemTempDir extends \Com\Tecnick\Pdf\Tcpdf
{
    /**
     * Directory returned by systemTempDir(); empty for the PHP default.
     */
    public static string $tempDir = '';

    #[\Override]
    protected function systemTempDir(): string
    {
        return self::$tempDir !== '' ? self::$tempDir : parent::systemTempDir();
    }
}
