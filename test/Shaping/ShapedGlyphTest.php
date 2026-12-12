<?php

/**
 * ShapedGlyphTest.php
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

use Com\Tecnick\Pdf\Exception as PdfException;
use Com\Tecnick\Pdf\Shaping\ShapedGlyph;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Validation of a shaped glyph.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class ShapedGlyphTest extends TestUtil
{
    /**
     * @throws \Throwable
     */
    public function testKeepsTheValues(): void
    {
        $glyph = new ShapedGlyph(65535, 512.5, -10, 20.25, 3, "r\u{00E9}", null);

        $this->assertSame(65535, $glyph->gid);
        $this->assertSame(512.5, $glyph->xAdvance);
        $this->assertSame(-10.0, $glyph->xOffset);
        $this->assertSame(20.25, $glyph->yOffset);
        $this->assertSame(3.0, $glyph->yAdvance);
        $this->assertSame("r\u{00E9}", $glyph->text);
        $this->assertNull($glyph->cluster);

        $glyph = new ShapedGlyph(0, 0, cluster: 0, text: '');
        $this->assertSame(0, $glyph->cluster);
        $this->assertSame('', $glyph->text);
    }

    /**
     * @return array<string, array{callable(): ShapedGlyph, string}>
     */
    public static function invalidGlyphProvider(): array
    {
        return [
            'negative gid' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(-1, 0),
                'The glyph index -1 is outside the 0..65535 range',
            ],
            'gid above 16 bits' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(65536, 0),
                'The glyph index 65536 is outside the 0..65535 range',
            ],
            'infinite advance' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, \INF),
                'The advances and offsets of the glyph 4 must be finite numbers',
            ],
            'nan x offset' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, \NAN),
                'The advances and offsets of the glyph 4 must be finite numbers',
            ],
            'infinite y offset' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, 0, -\INF),
                'The advances and offsets of the glyph 4 must be finite numbers',
            ],
            'nan y advance' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, 0, 0, \NAN),
                'The advances and offsets of the glyph 4 must be finite numbers',
            ],
            'invalid utf-8' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, text: "k\xC3"),
                'The shaped text is not valid UTF-8',
            ],
            'null character' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, text: "k\0"),
                'The shaped text contains U+0000, U+FEFF or U+FFFE',
            ],
            'byte order mark' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, text: "\u{FEFF}k"),
                'The shaped text contains U+0000, U+FEFF or U+FFFE',
            ],
            'noncharacter fffe' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, text: "\u{FFFE}"),
                'The shaped text contains U+0000, U+FEFF or U+FFFE',
            ],
            'negative cluster' => [
                /** @throws PdfException */
                static fn(): ShapedGlyph => new ShapedGlyph(4, 1, cluster: -1),
                'The cluster of the glyph 4 is negative',
            ],
        ];
    }

    /**
     * @param callable(): ShapedGlyph $make
     *
     * @throws \Throwable
     */
    #[DataProvider('invalidGlyphProvider')]
    public function testRejectsInvalidValues(callable $make, string $message): void
    {
        try {
            $make();
        } catch (PdfException $exc) {
            $this->assertSame($message, $exc->getMessage());
            return;
        }

        $this->fail('No exception for: ' . $message);
    }
}
