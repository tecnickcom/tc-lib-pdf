<?php

/**
 * HTMLBorderPaintTest.php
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
 * Geometry of the painted border sides of HTML boxes.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLBorderPaintTest extends HTMLBorderTestCase
{
    /**
     * @throws \Throwable
     */
    public function testDoubleBorderPaintsTwoBandsInsideTheBox(): void
    {
        $out = $this->renderHTML('<div style="border:3mm double #1a5c8a;padding:2mm">Swatch A</div>');
        $paths = $this->getFilledPaths($out, '0.101961 0.360784 0.541176 rg');
        $this->assertCount(2, $paths);
        $outer = $paths[0] ?? ['points' => [], 'op' => ''];
        $inner = $paths[1] ?? ['points' => [], 'op' => ''];
        $this->assertSame('f*', $outer['op']);
        $this->assertSame('f*', $inner['op']);
        $this->assertCount(8, $outer['points']);
        $this->assertCount(8, $inner['points']);

        $box = $this->getBounds(\array_slice($outer['points'], 0, 4));
        $this->assertEqualsWithDelta(15.0, $box[0], 0.01);
        $this->assertEqualsWithDelta(20.0, $box[1], 0.01);
        $this->assertEqualsWithDelta(135.0, $box[2], 0.01);
        foreach ([[$outer, 4, 1.0], [$inner, 0, 2.0], [$inner, 4, 3.0]] as [$path, $first, $inset]) {
            $this->assertBounds(
                [$box[0] + $inset, $box[1] + $inset, $box[2] - $inset, $box[3] - $inset],
                $this->getBounds(\array_slice($path['points'], $first, 4)),
            );
        }
    }

    /**
     * @throws \Throwable
     */
    public function testSingleSideIsFilledInsideTheBoxEdge(): void
    {
        $out = $this->renderHTML('<div style="border-left:2mm solid #2e7d32;padding:2mm">Swatch B</div>');
        $paths = $this->getFilledPaths($out, '0.180392 0.490196 0.196078 rg');
        $this->assertCount(1, $paths);
        $path = $paths[0] ?? ['points' => [], 'op' => ''];
        $this->assertSame('f', $path['op']);
        $bounds = $this->getBounds($path['points']);
        $this->assertEqualsWithDelta(15.0, $bounds[0], 0.01);
        $this->assertEqualsWithDelta(20.0, $bounds[1], 0.01);
        $this->assertEqualsWithDelta(17.0, $bounds[2], 0.01);
        $this->assertGreaterThan(25.0, $bounds[3]);
    }

    /**
     * @throws \Throwable
     */
    public function testAdjacentSidesMeetOnTheDiagonalOfTheCorner(): void
    {
        $out = $this->renderHTML(
            '<div style="border-top:4mm solid #c62828;border-left:2mm solid #1565c0;padding:2mm">Tile</div>',
        );
        $top = $this->getFilledPaths($out, '0.776471 0.156863 0.156863 rg');
        $left = $this->getFilledPaths($out, '0.082353 0.396078 0.752941 rg');
        $this->assertCount(1, $top);
        $this->assertCount(1, $left);
        $toppts = ($top[0] ?? ['points' => []])['points'];
        $leftpts = ($left[0] ?? ['points' => []])['points'];

        // The sides share the segment from the outer to the inner corner.
        $this->assertHasPoint($toppts, 15.0, 20.0);
        $this->assertHasPoint($toppts, 17.0, 24.0);
        $this->assertHasPoint($leftpts, 15.0, 20.0);
        $this->assertHasPoint($leftpts, 17.0, 24.0);

        // Without a right border the top side ends square at the box edge.
        $this->assertHasPoint($toppts, 135.0, 20.0);
        $this->assertHasPoint($toppts, 135.0, 24.0);
    }

    /**
     * @throws \Throwable
     */
    public function testDashedBorderIsStrokedInsideItsClippedArea(): void
    {
        $out = $this->renderHTML('<div style="border:1mm dashed #6a1b9a;padding:2mm">Tile</div>');
        $stream = \implode('', $this->getPageStreams($out));
        $this->assertMatchesRegularExpression(
            '/ re\nh\n[^\n]+ re\nh\nW\* n\n(?:[^\n]+\n)*?\[[0-9. ]+\] [0-9.]+ d\n0\.415686 0\.105882 0\.603922 RG\n[^\n]+ re\nh\nS\n/',
            $stream,
        );
        $this->assertBalancedGraphicsState($stream);
    }

    /**
     * @throws \Throwable
     */
    public function testTranslucentColourPaintsWithItsOpacity(): void
    {
        $out = $this->renderHTML('<div style="border:2mm solid rgba(200,30,30,0.4);padding:2mm">Tile</div>');
        $this->assertStringContainsString('/CA 0.400000 /ca 0.400000', $out);
        $paths = $this->getFilledPaths($out, '0.784314 0.117647 0.117647 rg');
        $this->assertCount(1, $paths);
        $this->assertSame('f*', ($paths[0] ?? ['op' => ''])['op']);
    }

    /**
     * @throws \Throwable
     */
    public function testNoneAndHiddenSidesAreNotPainted(): void
    {
        $out = $this->renderHTML('<div style="border:2mm solid #333;border-right-style:none;border-bottom-style:hidden;padding:2mm">'
        . 'Tile</div>');
        // The two sides of the same colour are one path of two rectangles: the top side
        // covers the corner and the left side starts below it.
        $this->assertCount(1, $this->getFilledPaths($out, '0.200000 0.200000 0.200000 rg'));
        $sides = $this->getFilledSubpaths($out, '0.200000 0.200000 0.200000 rg');
        $this->assertCount(2, $sides);
        $top = $this->getBounds($sides[0] ?? []);
        $left = $this->getBounds($sides[1] ?? []);
        $this->assertBounds([15.0, 20.0, 135.0, 22.0], $top);
        $this->assertBounds([15.0, 22.0, 17.0], $left);
    }

    /**
     * @throws \Throwable
     */
    public function testMixedBordersKeepTheGraphicsStateBalanced(): void
    {
        $out = $this->renderHTML(
            '<div style="border:2mm dotted #8d6e63;border-top-style:double;border-radius:3mm;padding:1mm">Kiln</div>'
            . '<p style="border-bottom:1mm groove #455a64">Weir</p>'
            . '<span style="border:0.5mm dashed #00897b">Glen</span>',
        );
        foreach ($this->getPageStreams($out) as $stream) {
            $this->assertBalancedGraphicsState($stream);
        }
    }
}
