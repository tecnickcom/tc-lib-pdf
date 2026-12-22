<?php

/**
 * HTMLBorderBoxTest.php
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
 * Space reserved by the borders of HTML boxes and the border slices of boxes split
 * over pages.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLBorderBoxTest extends HTMLBorderTestCase
{
    /**
     * Fill colour of the #333 borders.
     */
    private const string GREY = '0.200000 0.200000 0.200000 rg';

    /**
     * Return the bounding box of each #333 border path.
     *
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    private function getBorderBounds(string $out): array
    {
        return \array_map(
            fn(array $path): array => $this->getBounds($path['points']),
            $this->getFilledPaths($out, self::GREY),
        );
    }

    /**
     * Return the bounding box of each #333 border subpath: one for each side, or the
     * outer and inner outlines of a ring.
     *
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    private function getSideBounds(string $out): array
    {
        return \array_map($this->getBounds(...), $this->getFilledSubpaths($out, self::GREY));
    }

    /**
     * Return the bounding boxes of the 2 mm high horizontal sides.
     *
     * @param list<array{0: float, 1: float, 2: float, 3: float}> $bounds
     *
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    private function getHorizontalSides(array $bounds): array
    {
        return \array_values(\array_filter(
            $bounds,
            static fn(array $box): bool => \abs($box[3] - $box[1] - 2.0) < 0.01 && ($box[2] - $box[0]) > 100.0,
        ));
    }

    /**
     * Return the height of one line of text, from a box with a thin border.
     *
     * @throws \Throwable
     */
    private function getLineHeight(): float
    {
        $bounds = $this->getBorderBounds($this->renderHTML('<div style="border:0.1mm solid #333">Bin</div>'));
        $box = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];

        return $box[3] - $box[1] - 0.2;
    }

    /**
     * @return array<string, array{0: string, 1: float}>
     */
    public static function insetBoxProvider(): array
    {
        return [
            'block' => ['<div style="border:2mm solid #333;padding:1mm">Bin</div>', 135.0],
            'inline-block' => [
                '<div style="display:inline-block;border:2mm solid #333;padding:1mm;width:40mm">Bin</div>',
                61.0,
            ],
            'float' => ['<div style="float:left;border:2mm solid #333;padding:1mm;width:40mm">Bin</div>', 61.0],
            'table cell' => [
                '<table cellpadding="0"><tr><td style="border:2mm solid #333;padding:1mm">Bin</td>'
                    . '<td>Lid</td></tr></table>',
                75.0,
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('insetBoxProvider')]
    public function testContentIsInsetByTheBorderAndPadding(string $html, float $right): void
    {
        $out = $this->renderHTML($html);
        $pos = $this->getTextPos($out);
        $bounds = $this->getBorderBounds($out);
        $this->assertCount(1, $bounds);
        $box = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertBounds([15.0, 20.0, $right], [$box[0], $box[1], $box[2]]);
        $this->assertEqualsWithDelta(18.0, $pos['Bin'][0] ?? 0.0, 0.01);

        // The baseline is 3 mm lower than in an unbordered box.
        $plain = $this->getTextPos($this->renderHTML('<div>Bin</div>'));
        $this->assertEqualsWithDelta(($plain['Bin'][1] ?? 0.0) + 3.0, $pos['Bin'][1] ?? 0.0, 0.01);

        // The box is the line height plus border and padding on both sides.
        $this->assertEqualsWithDelta($this->getLineHeight() + 6.0, $box[3] - $box[1], 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testExplicitSizeIsTheContentBox(): void
    {
        $out = $this->renderHTML('<div style="border:2mm solid #333;padding:1mm;width:50mm;height:20mm">Crate</div>');
        $bounds = $this->getBorderBounds($out);
        $this->assertCount(1, $bounds);
        $this->assertBounds([15.0, 20.0, 71.0, 46.0], $bounds[0] ?? [0.0, 0.0, 0.0, 0.0]);
        $this->assertEqualsWithDelta(18.0, $this->getTextPos($out)['Crate'][0] ?? 0.0, 0.01);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function explicitHeightProvider(): array
    {
        return [
            'inline-block' => [
                '<div><div style="display:inline-block;width:48mm;border:0.5mm solid #333;height:24mm">Crate</div>'
                    . '<div style="display:inline-block;width:48mm">Lid</div></div><div>Tail</div>',
            ],
            'float' => [
                '<div style="float:left;width:48mm;border:0.5mm solid #333;height:24mm">Crate</div>'
                    . '<div style="clear:both">Tail</div>',
            ],
            'inline-block in a table cell' => [
                '<table cellpadding="0"><tr><td><div style="display:inline-block;width:48mm;border:0.5mm solid #333;'
                    . 'height:24mm">Crate</div></td></tr></table><div>Tail</div>',
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('explicitHeightProvider')]
    public function testContentAfterABoxWithExplicitHeightStartsBelowIt(string $html): void
    {
        $out = $this->renderHTML($html);
        $plain = $this->getTextPos($this->renderHTML('<div>Tail</div>'));
        $bounds = $this->getBorderBounds($out);
        $this->assertCount(1, $bounds);
        $this->assertBounds([15.0, 20.0, 64.0, 45.0], $bounds[0] ?? [0.0, 0.0, 0.0, 0.0]);
        $this->assertEqualsWithDelta(
            ($plain['Tail'][1] ?? 0.0) + 25.0,
            $this->getTextPos($out)['Tail'][1] ?? 0.0,
            0.01,
        );
    }

    /**
     * @throws \Throwable
     */
    public function testTableCellGrowsWithItsInlineBlocks(): void
    {
        $out = $this->renderHTML(
            '<table cellpadding="0"><tr><td><div style="display:inline-block;width:40%;border:0.5mm solid #333">'
            . 'Bin<br />Lid<br />Crate</div></td></tr></table><div>Tail</div>',
        );
        $bounds = $this->getBorderBounds($out);
        $this->assertCount(1, $bounds);
        $box = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $plain = $this->getTextPos($this->renderHTML('<div>Tail</div>'));
        $this->assertEqualsWithDelta(
            ($plain['Tail'][1] ?? 0.0) + ($box[3] - $box[1]),
            $this->getTextPos($out)['Tail'][1] ?? 0.0,
            0.01,
        );
    }

    /**
     * @throws \Throwable
     */
    public function testFollowingContentStartsBelowTheBottomBorder(): void
    {
        $out = $this->renderHTML('<div style="border:2mm solid #333">Upper</div><div>Lower</div>');
        $pos = $this->getTextPos($out);
        $plain = $this->getTextPos($this->renderHTML('<div>Upper</div><div>Lower</div>'));
        $gap = ($pos['Lower'][1] ?? 0.0) - ($pos['Upper'][1] ?? 0.0);
        $plaingap = ($plain['Lower'][1] ?? 0.0) - ($plain['Upper'][1] ?? 0.0);
        $this->assertEqualsWithDelta($plaingap + 2.0, $gap, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testInlineBordersReserveOnlyHorizontalSpace(): void
    {
        $out = $this->renderHTML('<div><span style="border:1mm solid #333">Lid</span> Bin</div>');
        $pos = $this->getTextPos($out);
        $plain = $this->getTextPos($this->renderHTML('<div><span>Lid</span> Bin</div>'));
        $this->assertEqualsWithDelta(16.0, $pos['Lid'][0] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta(($plain['Bin'][0] ?? 0.0) + 2.0, $pos['Bin'][0] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta($plain['Lid'][1] ?? 0.0, $pos['Lid'][1] ?? -1.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testSplitBoxPaintsOneSliceOnEachPage(): void
    {
        $out = $this->renderHTML(
            '<div style="border:2mm solid #333;padding:1mm">' . \str_repeat('Pallet row<br />', 70) . '</div>',
        );
        $pages = $this->getPageStreams($out);
        $this->assertCount(2, $pages);
        $first = $this->getSideBounds($pages[0] ?? '');
        $second = $this->getSideBounds($pages[1] ?? '');
        $this->assertCount(3, $first);
        $this->assertCount(3, $second);

        // The first page has the top side and no bottom side.
        $top = $this->getHorizontalSides($first);
        $this->assertCount(1, $top);
        $this->assertEqualsWithDelta(20.0, ($top[0] ?? [0.0, 0.0, 0.0, 0.0])[1], 0.01);
        $this->assertGreaterThan(250.0, \max(\array_column($first, 3)));

        // The second page has the bottom side and no top side.
        $bottom = $this->getHorizontalSides($second);
        $this->assertCount(1, $bottom);
        $this->assertEqualsWithDelta(\max(\array_column($second, 3)), ($bottom[0] ?? [0.0, 0.0, 0.0, 0.0])[3], 0.01);
        $this->assertLessThan(($bottom[0] ?? [0.0, 0.0, 0.0, 0.0])[1], \min(\array_column($second, 1)));
        foreach ($pages as $stream) {
            $this->assertBalancedGraphicsState($stream);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testSeparateTableFrameIsInsideTheTableBox(): void
    {
        $out = $this->renderHTML(
            '<table cellpadding="0" style="border:1.5mm solid #333"><tr><td>Bin</td><td>Lid</td></tr></table>',
        );
        $bounds = $this->getBorderBounds($out);
        $this->assertCount(1, $bounds);
        $frame = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertBounds([15.0, 20.0, 135.0], [$frame[0], $frame[1], $frame[2]]);
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta(16.5, $pos['Bin'][0] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta(75.0, $pos['Lid'][0] ?? 0.0, 0.01);
    }
}
