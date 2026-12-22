<?php

/**
 * ShapedTextLineTest.php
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
use Com\Tecnick\Pdf\Font\Exception as FontException;
use Com\Tecnick\Pdf\Shaping\ClusterUnit;
use Com\Tecnick\Pdf\Shaping\ShapedGlyph;
use Com\Tecnick\Pdf\Shaping\ShapedRun;
use Com\Tecnick\Pdf\Tcpdf;

/**
 * Shaped runs drawn through the Text methods.
 *
 * The fixture font test/fixtures/fonts/glyphrun/glyphrun.json is the tc-lib-pdf-font test
 * font glyphrun.ttf (2048 units per em): glyphs .notdef (0), space (1), a (2), b (3),
 * c (4), acutecomb (5, U+0301, zero advance), a_b (6), c.alt (7) and c.swash (8); a_b,
 * c.alt and c.swash have no cmap entry. Their widths in thousandths of an em are 500, 250,
 * 537, 562, 488, 0, 977, 635 and 635. glyphrunfull.json is the same definition with a
 * glyph count of 65535, which leaves one alias code.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class ShapedTextLineTest extends TestUtil
{
    /**
     * Glyphs of a shaped result: index, advance, x offset, y offset (up) and cluster in codepoints.
     *
     * @var list<array{int, float, float, float, int}>
     */
    private const array ENGINE_GLYPHS = [
        [4, 1000.0, 0.0, 0.0, 0],
        [5, 0.0, -600.0, -300.0, 0],
        [8, 1300.0, 0.0, 0.0, 1],
        [6, 2000.0, 0.0, 0.0, 2],
    ];

    /**
     * Returns a document in points with a page and a fixture definition selected at 10 points.
     *
     * @throws \Throwable
     */
    private function getObject(
        string $mode = '',
        string $name = 'glyphrun',
        float $spacing = 0,
        float $stretching = 1,
    ): Tcpdf {
        self::setUpFontsPath();
        $dir = (string) \realpath(__DIR__ . '/../fixtures/fonts/glyphrun');
        $pdf = new Tcpdf(unit: 'pt', compress: false, mode: $mode, fileOptions: ['allowedPaths' => [
            $dir,
            (string) \constant('K_PATH_FONTS'),
        ]]);
        $pdf->setTitle('Shaped runs');
        $pdf->setLanguage('en');
        $pdf->addPage();
        $font = $pdf->font->insert($pdf->pon, $name, '', 10, $spacing, $stretching, $dir . '/' . $name . '.json');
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
     * Returns the content of a page.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    private function getPageContent(Tcpdf $pdf, int $pid = -1): string
    {
        return \implode("\n", $pdf->page->getPage($pid)['content']);
    }

    /**
     * A ligature, a mark placed back over it and an alternate glyph.
     *
     * @throws PdfException
     */
    private static function getRun(): ShapedRun
    {
        return ShapedRun::fromGlyphTexts([
            new ShapedGlyph(6, 2000, text: 'ab'),
            new ShapedGlyph(5, 0, -800, 0, text: ''),
            new ShapedGlyph(7, 1300, text: 'c'),
        ], "ab\u{0301}c");
    }

    /**
     * @throws \Throwable
     */
    public function testTextObject(): void
    {
        $pdf = $this->getObject();

        // a_b at 0, the mark at (2000 - 800) / 2.048 = 585.9375, c.alt at 976.5625.
        $this->assertSame('/Span <</ActualText <feff0061006203010063>>> BDC'
        . "\n"
        . 'BT /F1 10.000000 Tf 0 Tr 20.000000 811.890000 Td 0 Tc'
        . ' [<0006> 391.063 <0005> -390.626 <0007>] TJ ET'
        . "\n"
        . 'EMC'
        . "\n", $pdf->getShapedTextLine(self::getRun(), 20, 30));
    }

    /**
     * @throws \Throwable
     */
    public function testWidthAndBoundingBox(): void
    {
        $pdf = $this->getObject();
        $width = (3300 * 10) / 2048;

        $this->assertEqualsWithDelta($width, $pdf->getShapedTextWidth(self::getRun()), 1e-9);
        $out = $pdf->getShapedTextLine(self::getRun(), 20, 30, underline: true);
        $bbox = $pdf->getLastBBox();
        $this->assertSame(20.0, $bbox['x'] ?? null);
        $this->assertEqualsWithDelta($width, $bbox['w'] ?? null, 1e-9);
        $this->assertStringContainsString(\sprintf(' %F 0.000000 re f', $width), $out);

        // A run given in points for the 10 point font.
        $run = ShapedRun::fromGlyphTexts([new ShapedGlyph(2, 7.5, text: 'a')], '', 10);
        $this->assertEqualsWithDelta(7.5, $pdf->getShapedTextWidth($run), 1e-9);
    }

    /**
     * @throws \Throwable
     */
    public function testStretchingAppliesAndSpacingDoesNot(): void
    {
        $pdf = $this->getObject('', 'glyphrun', 0.5, 0.8);
        $out = $pdf->getShapedTextLine(self::getRun(), 20, 30);

        $this->assertEqualsWithDelta((3300 * 10 * 0.8) / 2048, $pdf->getShapedTextWidth(self::getRun()), 1e-9);
        $this->assertStringContainsString(' 80.000000 Tz ', $out);
        $this->assertStringContainsString(' 100 Tz ', $out);
        $this->assertStringContainsString(' 0 Tc ', $out);
        $this->assertStringNotContainsString('0.500000 Tc', $out);
    }

    /**
     * @throws \Throwable
     */
    public function testWidthsAndTextsOfTheGlyphs(): void
    {
        $pdf = $this->getObject();
        $run = ShapedRun::fromClusters(
            [
                new ShapedGlyph(6, 2000, cluster: 0),
                new ShapedGlyph(5, 0, -800, cluster: 0),
                new ShapedGlyph(8, 1300, cluster: 3),
            ],
            "ab\u{0301}c",
            ClusterUnit::Codepoint,
        );
        $pdf->page->addContent($pdf->getShapedTextLine($run, 20, 30));
        $out = $pdf->getOutPDFString();

        // The widths of the glyphs with no cmap entry come from the font program.
        $this->assertStringContainsString('/W [ 5 [ 0 977 ] 8 8 635 ]', $out);
        $cmap = $this->getToUnicode($out);
        $this->assertStringContainsString("<0005> <>\n<0006> <006100620301>\n<0008> <0063>\n", $cmap);
        $this->assertStringNotContainsString('<200b>', $cmap);
    }

    /**
     * Returns the run of ENGINE_GLYPHS built as an adapter of the given convention does.
     *
     * The text "\u{00E7}\u{10348}ab" has its characters at the UTF-8 bytes 0, 2, 6 and 7, the
     * UTF-16 code units 0, 1, 3 and 4, and the codepoints 0, 1, 2 and 3.
     *
     * @throws PdfException
     */
    private static function adapt(string $convention): ShapedRun
    {
        $text = "\u{00E7}\u{10348}ab";
        $texts = ["\u{00E7}", '', "\u{10348}", 'ab'];
        $positions = [
            'utf8' => [0, 2, 6, 7],
            'utf16' => [0, 1, 3, 4],
        ];
        $glyphs = [];
        foreach (self::ENGINE_GLYPHS as $idx => $glp) {
            [$gid, $advance, $xoffset, $yoffset, $cluster] = $glp;
            if ($convention === 'ydown') {
                // an engine with y pointing down reports -$yoffset, which the adapter negates
                $engineY = -$yoffset;
                $yoffset = -$engineY;
            }

            $glyphs[] = match ($convention) {
                'texts' => new ShapedGlyph($gid, $advance, $xoffset, $yoffset, text: $texts[$idx] ?? ''),
                'utf8', 'utf16' => new ShapedGlyph(
                    $gid,
                    $advance,
                    $xoffset,
                    $yoffset,
                    cluster: $positions[$convention][$cluster] ?? -1,
                ),
                default => new ShapedGlyph($gid, $advance, $xoffset, $yoffset, cluster: $cluster),
            };
        }

        return match ($convention) {
            'texts' => ShapedRun::fromGlyphTexts($glyphs, $text),
            'utf8' => ShapedRun::fromClusters($glyphs, $text, ClusterUnit::Utf8Byte),
            'utf16' => ShapedRun::fromClusters($glyphs, $text, ClusterUnit::Utf16CodeUnit),
            default => ShapedRun::fromClusters($glyphs, $text, ClusterUnit::Codepoint),
        };
    }

    /**
     * The same shaped result converted by five adapters gives the same content and text.
     *
     * @throws \Throwable
     */
    public function testAdaptersOfDifferentConventions(): void
    {
        $results = [];
        foreach (['texts', 'utf8', 'utf16', 'codepoint', 'ydown'] as $convention) {
            $pdf = $this->getObject();
            $content = $pdf->getShapedTextLine(self::adapt($convention), 20, 30);
            $pdf->page->addContent($content);
            $results[$convention] = [$content, $this->getToUnicode($pdf->getOutPDFString())];
        }

        $first = $results['texts'];
        // the mark is 300 / 2.048 / 100 = 1.465 points below the baseline
        $this->assertStringContainsString(' -1.465 Ts [292.688 <0005>] TJ 0 Ts ', $first[0]);
        $this->assertStringContainsString(
            "<0004> <00e7>\n<0005> <>\n<0006> <00610062>\n<0008> <d800df48>\n",
            $first[1],
        );
        foreach ($results as $result) {
            $this->assertSame($first, $result);
        }
    }

    /**
     * A right-to-left run is written in reading order, from either constructor.
     *
     * @throws \Throwable
     */
    public function testRightToLeftRun(): void
    {
        $glyphs = [[4, 1000, 2], [3, 1000, 1], [2, 1000, 0]];
        $byCluster = [];
        $byText = [];
        foreach ($glyphs as [$gid, $advance, $cluster]) {
            $byCluster[] = new ShapedGlyph($gid, $advance, cluster: $cluster);
            $byText[] = new ShapedGlyph($gid, $advance, text: \substr('abc', $cluster, 1));
        }

        $results = [];
        foreach ([
            ShapedRun::fromClusters($byCluster, 'abc', ClusterUnit::Codepoint),
            ShapedRun::fromGlyphTexts($byText, 'abc', 0, true),
        ] as $run) {
            $pdf = $this->getObject();
            $content = $pdf->getShapedTextLine($run, 20, 30);
            $pdf->page->addContent($content);
            $results[] = [$content, $this->getToUnicode($pdf->getOutPDFString())];
        }

        // a is drawn at 2000 / 2.048 = 976.5625, b at 488.28125 and c at 0.
        $this->assertStringContainsString(
            ' 0 Tc [-976.563 <0002> 1025.282 <0003> 1050.281 <0004>] TJ ET',
            $results[0][0],
        );
        $this->assertSame($results[0], $results[1] ?? null);
    }

    /**
     * Text drawn after a run with a raised mark is on its own baseline.
     *
     * @throws \Throwable
     */
    public function testRunResetsTheTextRise(): void
    {
        $pdf = $this->getObject();
        $run = ShapedRun::fromGlyphTexts([
            new ShapedGlyph(4, 1000, text: 'c'),
            new ShapedGlyph(5, 0, -600, 400, text: "\u{0301}"),
        ], "c\u{0301}");

        $out = $pdf->getShapedTextLine($run, 20, 30);
        $this->assertStringEndsWith(' 1.953 Ts [292.688 <0005>] TJ 0 Ts ET' . "\n" . 'EMC' . "\n", $out);
        $this->assertStringNotContainsString(' Ts ', $pdf->getTextLine('ab', 20, 50));
    }

    /**
     * @throws \Throwable
     */
    public function testNoActualTextInPdf14(): void
    {
        $pdf = $this->getObject('pdfa1b');
        $out = $pdf->getShapedTextLine(self::getRun(), 20, 30);

        $this->assertStringStartsWith('BT /F1 10.000000 Tf ', $out);
        $this->assertStringNotContainsString('ActualText', $out);

        $pdf = $this->getObject();
        $pdf->setPDFVersion('1.4');
        $this->assertStringNotContainsString('ActualText', $pdf->getShapedTextLine(self::getRun(), 20, 30));

        $pdf = $this->getObject();
        $run = ShapedRun::fromGlyphTexts([new ShapedGlyph(2, 1100, text: 'a')]);
        $this->assertStringNotContainsString('ActualText', $pdf->getShapedTextLine($run, 20, 30));
    }

    /**
     * @throws \Throwable
     */
    public function testTaggedRunKeepsItsTextOnASpan(): void
    {
        $pdf = $this->getObject('pdfua1');
        $pdf->addShapedTextLine(self::getRun(), -1, 20, 30, underline: true);
        $content = $this->getPageContent($pdf);

        // ISO 32000-1 14.9.4: marked-content ActualText is on a Span tag.
        $this->assertStringContainsString(
            '/Span <</ActualText <feff0061006203010063>>> BDC' . "\n" . '/P <</MCID 0>> BDC' . "\n" . 'BT ',
            $content,
        );
        $this->assertStringContainsString(' re f' . "\n" . 'EMC' . "\n" . 'EMC', $content);
    }

    /**
     * @throws \Throwable
     */
    public function testUntaggedAddKeepsTheSpan(): void
    {
        $pdf = $this->getObject();
        $pdf->addShapedTextLine(self::getRun(), -1, 20, 30);

        $this->assertStringContainsString($pdf->getShapedTextLine(self::getRun(), 20, 30), $this->getPageContent($pdf));
    }

    /**
     * @throws \Throwable
     */
    public function testAddToAnotherPage(): void
    {
        $pdf = $this->getObject();
        $pdf->addPage();
        $pdf->addShapedTextLine(self::getRun(), 0, 20, 30);

        $this->assertSame(1, $pdf->page->getPageId());
        $this->assertStringContainsString('<0007>] TJ', $this->getPageContent($pdf, 0));
        $this->assertStringNotContainsString('TJ', $this->getPageContent($pdf, 1));
    }

    /**
     * @throws \Throwable
     */
    public function testNotdefIsDroppedWhenForbidden(): void
    {
        $run = ShapedRun::fromGlyphTexts([
            new ShapedGlyph(4, 1000, text: 'c'),
            new ShapedGlyph(0, 500, text: 'q'),
            new ShapedGlyph(3, 1000, text: 'b'),
        ]);

        // b is drawn at 1500 / 2.048 = 732.421875.
        $pdf = $this->getObject('pdfua1');
        $this->assertStringContainsString(' [<0004> -244.422 <0003>] TJ ', $pdf->getShapedTextLine($run, 20, 30));
        $this->assertContains(
            'The active conformance mode forbids a glyph with no Unicode mapping:'
            . ' the glyph 0 (.notdef) of a shaped run was not drawn',
            $pdf->getWarnings(),
        );

        $pdf = $this->getObject();
        $this->assertStringContainsString(' [<0004> -0.281 <0000> 255.859 <0003>] TJ ', $pdf->getShapedTextLine(
            $run,
            20,
            30,
        ));
        $this->assertSame([], $pdf->getWarnings());
    }

    /**
     * @throws \Throwable
     */
    public function testAliasCodesRunOut(): void
    {
        $pdf = $this->getObject('', 'glyphrunfull');
        $run = ShapedRun::fromGlyphTexts([
            new ShapedGlyph(2, 1100, text: 'a'),
            new ShapedGlyph(2, 1100, text: 'o'),
            new ShapedGlyph(2, 1100, text: 'e'),
        ]);
        $out = $pdf->getShapedTextLine($run, 20, 30);

        $this->assertMatchesRegularExpression('/\[<0002> [-\d.]+ <FFFF> [-\d.]+ <0002>\] TJ/', $out);
        $this->assertSame(
            [
                'The current font has no free character code for another text of the glyph 2:'
                    . ' the glyph extracts as the text it was first recorded with',
            ],
            $pdf->getWarnings(),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRejectsAFontWithoutGlyphCodes(): void
    {
        $pdf = $this->getObject();
        $font = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
        $pdf->page->addContent($font['out']);

        $this->expectException(PdfException::class);
        $this->expectExceptionMessageMatches(
            '/'
            . \preg_quote('Shaped text needs a TrueTypeUnicode font that encodes its text as glyph indices', '/')
            . '/',
        );
        $pdf->getShapedTextWidth(self::getRun());
    }

    /**
     * No glyph of a run is recorded when one of its glyph indices is outside the font.
     *
     * @throws \Throwable
     */
    public function testRejectsAGlyphOutsideTheFont(): void
    {
        $pdf = $this->getObject();
        $run = ShapedRun::fromGlyphTexts([new ShapedGlyph(2, 1100, text: 'a'), new ShapedGlyph(9, 1100, text: 'z')]);

        try {
            $pdf->getShapedTextLine($run, 20, 30);
            $this->fail('A glyph outside the font was accepted');
        } catch (FontException $exc) {
            $this->assertStringContainsString('The glyph index 9 is outside', $exc->getMessage());
        }

        $this->expectException(FontException::class);
        $this->expectExceptionMessageMatches('/' . \preg_quote('has not been recorded', '/') . '/');
        $pdf->font->getCurrentCodeText(2);
    }
}
