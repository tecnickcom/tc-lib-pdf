<?php

/**
 * TextSharedGlyphTest.php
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
 * Text drawn with glyphs the font maps from more than one codepoint.
 *
 * The fixture font test/fixtures/fonts/shared/sharedtest.json is the tc-lib-pdf-font test
 * font sharedtest.ttf: glyphs .notdef (0), space (1), bar (2), dot (3), H (4) and i (5),
 * with U+0020 and U+00A0 mapped to space, U+007C and U+2223 to bar, U+00B7 and U+2219 to
 * dot. sharedlegacy.json is the same definition without the glyph count.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class TextSharedGlyphTest extends TestUtil
{
    /**
     * Returns a document with a page and the given fixture definition selected at 10 points.
     *
     * @throws \Throwable
     */
    private function getObject(string $name = 'sharedtest'): \Com\Tecnick\Pdf\Tcpdf
    {
        self::setUpFontsPath();
        $dir = (string) \realpath(__DIR__ . '/fixtures/fonts/shared');
        $pdf = new \Com\Tecnick\Pdf\Tcpdf(unit: 'pt', compress: false, fileOptions: ['allowedPaths' => [
            $dir,
            (string) \constant('K_PATH_FONTS'),
        ]]);
        $pdf->addPage();
        $font = $pdf->font->insert($pdf->pon, $name, '', 10, null, null, $dir . '/' . $name . '.json');
        $pdf->page->addContent($font['out']);

        return $pdf;
    }

    /**
     * Returns the ToUnicode CMap of the document.
     */
    private function getToUnicode(string $out): string
    {
        $matches = [];
        $this->assertSame(1, \preg_match('#/ToUnicode (\d+) 0 R#', $out, $matches));
        $this->assertSame(1, \preg_match(
            '#\n' . ($matches[1] ?? '') . ' 0 obj\n<<[^>]*>> stream\n(.*?)\nendstream#s',
            $out,
            $matches,
        ));
        $cmap = \gzuncompress($matches[1] ?? '');
        $this->assertIsString($cmap);

        return $cmap;
    }

    /**
     * @throws \Throwable
     */
    public function testEachCharacterOfASharedGlyphHasItsOwnCode(): void
    {
        $pdf = $this->getObject();
        $out = $pdf->getTextCell("H|i\u{2223}|", 10, 10, 300);

        // H, bar, i, bar (alias code 6), bar
        $this->assertStringContainsString("(\x00\x04\x00\x02\x00\x05\x00\x06\x00\x02) Tj", $out);
    }

    /**
     * Each line is extracted with the characters it was written with, in either order.
     *
     * @throws \Throwable
     */
    public function testExtractedTextKeepsEachCharacter(): void
    {
        $pdf = $this->getObject();
        $pdf->page->addContent($pdf->getTextCell("\u{2223}", 10, 10, 300));
        $pdf->page->addContent($pdf->getTextCell('H|i', 10, 30, 300));
        $out = $pdf->getOutPDFString();

        $this->assertStringContainsString(
            "<0002> <2223>\n<0004> <0048>\n<0005> <0069>\n<0006> <007c>\n",
            $this->getToUnicode($out),
        );
        $this->assertMatchesRegularExpression('#/CIDToGIDMap \d+ 0 R#', $out);

        $pdf = $this->getObject();
        $pdf->page->addContent($pdf->getTextCell('H|i', 10, 10, 300));
        $pdf->page->addContent($pdf->getTextCell("\u{2223}", 10, 30, 300));

        $this->assertStringContainsString(
            "<0002> <007c>\n<0004> <0048>\n<0005> <0069>\n<0006> <2223>\n",
            $this->getToUnicode($pdf->getOutPDFString()),
        );
    }

    /**
     * A definition file without a glyph count takes it from the font program.
     *
     * @throws \Throwable
     */
    public function testDefinitionWithoutGlyphCount(): void
    {
        $pdf = $this->getObject('sharedlegacy');
        $pdf->page->addContent($pdf->getTextCell("\u{00B7}\u{2219}", 10, 10, 300));
        $out = $pdf->getOutPDFString();

        $this->assertStringContainsString("(\x00\x03\x00\x06) Tj", $out);
        $this->assertStringContainsString("<0003> <00b7>\n<0006> <2219>\n", $this->getToUnicode($out));
    }
}
