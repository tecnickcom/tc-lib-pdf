<?php

/**
 * CellBorderStabilityTest.php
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

use Com\Tecnick\Pdf\Base;
use Com\Tecnick\Pdf\Tcpdf;

/**
 * Output of the cell functions that take border styles, and the graphic state they
 * find after HTML cells with painted borders.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * @phpstan-import-type TextCellStylesInput from \Com\Tecnick\Pdf\Text
 * @phpstan-import-type BorderStyle from \Com\Tecnick\Pdf\CSS
 */
class CellBorderStabilityTest extends TestUtil
{
    /**
     * MD5 of the page content stream and of the last cell bounding box, by style set
     * and border position.
     */
    private const array EXPECTED = [
        'all/default' => '10ff30c885dab005a111d14fdd4b95fd',
        'all/internal' => 'c4dbe7322ec928f78e1164c19bfbfd8a',
        'all/external' => '3fac315f055e42ea3af1d74c4f214bc8',
        'allsq/default' => '0535da8ce21d4790fef05ce9a5d9cffd',
        'allsq/internal' => 'fdfd1d8b3d7be3d41a6b9d3bfabf0c0b',
        'allsq/external' => 'e46e9b4812ef834fb791f812021356d1',
        'num/default' => 'f8aaece471fb52f763070dae3d1bf290',
        'num/internal' => '258ee444fd89b8154e341d1bb1dcae68',
        'num/external' => '41d8f81b4ebc350f0452b0d4ddeee366',
        'tlrb/default' => 'f64607b0e6943da1d77fa78dd60cb8d2',
        'tlrb/internal' => 'b4890891f86536d0cd51c0fc1fbf5b6a',
        'tlrb/external' => '2bafd771ed5f729bd69d31bbf0301d49',
        'fill/default' => '25c3a07d4ffef983d8ee72bd5c865039',
        'fill/internal' => '25c3a07d4ffef983d8ee72bd5c865039',
        'fill/external' => '25c3a07d4ffef983d8ee72bd5c865039',
        'both/default' => '72aeacd97b6de9c1528fa191dc09fd2a',
        'both/internal' => '750686aa6e5e4c017a189653669cb620',
        'both/external' => 'ab390796bf94bfcd44ec71834cb3c33a',
    ];

    /**
     * Return a document with a font and a page.
     *
     * @throws \Throwable
     */
    private function getDocument(): Tcpdf
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false);
        $fontdata = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);

        return $pdf;
    }

    /**
     * Return the border style sets.
     *
     * @return array<string, TextCellStylesInput>
     */
    private static function getStyleSets(): array
    {
        $line = [
            'lineWidth' => 0.5,
            'lineCap' => 'butt',
            'lineJoin' => 'miter',
            'miterLimit' => 10.0,
            'dashArray' => [],
            'dashPhase' => 0.0,
            'lineColor' => '#1f4e79',
            'fillColor' => '',
        ];
        $square = ['lineCap' => 'square'] + $line;

        return [
            'all' => ['all' => $line],
            'allsq' => ['all' => $square],
            'num' => [0 => $line, 2 => $square],
            'tlrb' => ['T' => $line, 'R' => $square, 'B' => $line, 'L' => $square],
            'fill' => ['all' => ['lineWidth' => 0.0, 'lineColor' => '', 'fillColor' => '#e8f1d4'] + $line],
            'both' => ['all' => ['fillColor' => '#fbe3c8'] + $line],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function cellProvider(): array
    {
        $cases = [];
        foreach (\array_keys(self::getStyleSets()) as $set) {
            foreach (['default', 'internal', 'external'] as $pos) {
                $cases[$set . '/' . $pos] = [$set, $pos];
            }
        }

        return $cases;
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('cellProvider')]
    public function testCellFunctionsWithBorderStylesKeepTheirOutput(string $set, string $pos): void
    {
        $styles = self::getStyleSets()[$set] ?? [];
        $cell = Base::ZEROCELL;
        $cell['padding'] = ['T' => 1.0, 'R' => 1.0, 'B' => 1.0, 'L' => 1.0];
        $cell['borderpos'] = match ($pos) {
            'internal' => Base::BORDERPOS_INTERNAL,
            'external' => Base::BORDERPOS_EXTERNAL,
            default => Base::BORDERPOS_DEFAULT,
        };

        $pdf = $this->getDocument();
        $text = $pdf->getTextCell('Ledger total', 20, 30, 60, 0, 0, 0, 'T', 'L', $cell, $styles);
        $pdf->addTextCell('Freight', -1, 20, 50, 60, 0, 0, 0, 'T', 'L', $cell, $styles);
        $pdf->addTextCellXY('Harbor dues', -1, 20, 70, 60, 0, 0, 0, 'T', 'L', $cell, $styles);
        /** @var array<int|string, BorderStyle> $frame */
        $frame = $styles;
        $html = $pdf->getHTMLCell('<p>Invoice line</p>', 20, 90, 60, 0, $cell, $frame);
        $pdf->addHTMLCell('<p>Manifest note</p>', 20, 110, 60, 0, $cell, $frame);
        $bbox = (string) \json_encode($pdf->getLastCellBBox());
        $pdf->page->addContent($text . $html);
        $matches = [];
        \preg_match('/stream\n(.*?)endstream/s', $pdf->getOutPDFString(), $matches);

        $this->assertSame(self::EXPECTED[$set . '/' . $pos] ?? '', \md5(($matches[1] ?? '') . $bbox));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function htmlBorderProvider(): array
    {
        return [
            'double' => ['<div style="border:2mm double #5d4037;padding:1mm">Kiln</div>'],
            'mixed sides' => [
                '<div style="border-top:3mm solid #c62828;border-left:1mm dashed #1565c0;padding:1mm">Kiln</div>',
            ],
            'rounded' => ['<div style="border:1mm solid #2e7d32;border-radius:3mm;padding:1mm">Kiln</div>'],
            'collapse' => [
                '<table style="border-collapse:collapse;border:1mm solid #333"><tr>'
                    . '<td style="border:2mm dotted #6a1b9a">Kiln</td><td>Weir</td></tr></table>',
            ],
            'inline-block row' => [
                '<div><div style="display:inline-block;width:30%;border:1mm solid #00838f">Kiln<br />Weir</div>'
                    . '<div style="display:inline-block;width:30%;border:1mm solid #00838f;vertical-align:bottom">'
                    . '<a href="https://example.org/kiln">Glen</a></div></div>',
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('htmlBorderProvider')]
    public function testHTMLBordersLeaveNoGraphicStateToTheNextCell(string $html): void
    {
        $plain = $this->getDocument();
        $plainstyle = $plain->graph->getCurrentStyleArray();
        $plaindepth = $plain->graph->getTransformIndex();
        $plain->addTextCell('Freight', -1, 20, 80, 60, 0, 0, 0, 'T', 'L', null, []);

        $pdf = $this->getDocument();
        $pdf->addHTMLCell($html, 20, 20, 120);
        $this->assertSame($plainstyle, $pdf->graph->getCurrentStyleArray());
        $this->assertSame($plaindepth, $pdf->graph->getTransformIndex());
        $pdf->addTextCell('Freight', -1, 20, 80, 60, 0, 0, 0, 'T', 'L', null, []);

        $expected = $this->getLastTextOperator($plain);
        $this->assertNotSame('', $expected);
        $this->assertSame($expected, $this->getLastTextOperator($pdf));
        $this->assertSame($plain->getLastCellBBox(), $pdf->getLastCellBBox());
    }

    /**
     * Return the last text drawing operator of the first page.
     *
     * @throws \Throwable
     */
    private function getLastTextOperator(Tcpdf $pdf): string
    {
        $matches = [];
        \preg_match_all('/BT 0 Tr [-0-9.]+ [-0-9.]+ Td \(Freight\) Tj ET/', $pdf->getOutPDFString(), $matches);
        $all = $matches[0] ?? [];

        return (string) \end($all);
    }
}
