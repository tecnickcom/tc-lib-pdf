<?php

/**
 * CountingFile.php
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
 * File helper that counts the getFileData() calls per file.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class CountingFile extends \Com\Tecnick\File\File
{
    /**
     * Number of getFileData() calls per file.
     *
     * @var array<string, int>
     */
    public array $reads = [];

    #[\Override]
    public function getFileData(string $file): string|false
    {
        $this->reads[$file] = ($this->reads[$file] ?? 0) + 1;
        return parent::getFileData($file);
    }
}
