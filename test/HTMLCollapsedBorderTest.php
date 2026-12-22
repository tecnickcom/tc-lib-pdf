<?php

/**
 * HTMLCollapsedBorderTest.php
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
 * Table border models: separate frames, collapsed edges and the grid of the border
 * attribute.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLCollapsedBorderTest extends HTMLBorderTestCase
{
    /**
     * Fill colour of the #333 borders.
     */
    private const string GREY = '0.200000 0.200000 0.200000 rg';

    /**
     * Fill colour of the black borders.
     */
    private const string BLACK = '0.000000 0.000000 0.000000 rg';

    /**
     * Width of the border="1" grid lines in mm.
     */
    private const float GRID = 0.75 / self::PT;

    /**
     * Return the bounding box of each path filled with the given colour.
     *
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    private function getPathBounds(string $out, string $color): array
    {
        return \array_map(
            fn(array $path): array => $this->getBounds($path['points']),
            $this->getFilledPaths($out, $color),
        );
    }

    /**
     * Return the bounding box of each subpath filled with the given colour: one for each
     * side, or the outer and inner outlines of a ring.
     *
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    private function getSideBounds(string $out, string $color): array
    {
        return \array_map($this->getBounds(...), $this->getFilledSubpaths($out, $color));
    }

    /**
     * Return the distance between the baseline of "Tail" rendered after the given HTML
     * and the baseline of "Tail" rendered alone.
     *
     * @throws \Throwable
     */
    private function getHeightBeforeTail(string $out): float
    {
        $plain = $this->getTextPos($this->renderHTML('<div>Tail</div>'));

        return ($this->getTextPos($out)['Tail'][1] ?? 0.0) - ($plain['Tail'][1] ?? 0.0);
    }

    /**
     * @throws \Throwable
     */
    public function testSeparateFrameAndSpacingOffsetTheFirstCell(): void
    {
        $out = $this->renderHTML(
            '<table cellpadding="0" style="border:2mm solid #333;border-spacing:1mm">'
            . '<tr><td>Bin</td><td>Lid</td></tr></table><div>Tail</div>',
        );
        $pos = $this->getTextPos($out);
        $bounds = $this->getPathBounds($out, self::GREY);
        $this->assertCount(1, $bounds);
        $frame = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertBounds([15.0, 20.0, 135.0], [$frame[0], $frame[1], $frame[2]]);
        $this->assertEqualsWithDelta(18.0, $pos['Bin'][0] ?? 0.0, 0.01);

        // Two columns share 120 mm less the frame and three spacings.
        $this->assertEqualsWithDelta(18.0 + 56.5 + 1.0, $pos['Lid'][0] ?? 0.0, 0.01);

        // The content below starts after the bottom frame.
        $this->assertEqualsWithDelta($frame[3] - 20.0, $this->getHeightBeforeTail($out), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testCollapsedEdgesLieInsideTheTableBox(): void
    {
        $out = $this->renderHTML(
            '<table cellpadding="0" style="border-collapse:collapse;border:0.5mm solid #333">'
            . '<tr><td style="border:3mm solid #333">Bin</td><td>Lid</td></tr></table><div>Tail</div>',
        );
        $pos = $this->getTextPos($out);
        $plain = $this->getTextPos($this->renderHTML('<div>Bin</div>'));

        // The table border widths are half of the outer edges: 1.5 mm on the left, top
        // and bottom (the 3 mm cell edges win) and 0.25 mm on the right. The cell
        // content is inset by half of its edges from the grid lines.
        $this->assertEqualsWithDelta(18.0, $pos['Bin'][0] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta(($plain['Bin'][1] ?? 0.0) + 3.0, $pos['Bin'][1] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta(16.5 + (118.25 / 2) + 1.5, $pos['Lid'][0] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta(($plain['Bin'][1] ?? 0.0) + 1.75, $pos['Lid'][1] ?? 0.0, 0.01);

        // The table frame is centred on the outer grid lines and painted before the cell.
        $bounds = $this->getPathBounds($out, self::GREY);
        $this->assertCount(2, $bounds);
        $frame = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $cell = $bounds[1] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertBounds([16.25, 21.25, 135.0], [$frame[0], $frame[1], $frame[2]]);

        // The 3 mm cell edges reach the table box edges and the content below.
        $this->assertBounds([15.0, 20.0], [$cell[0], $cell[1]]);
        $this->assertEqualsWithDelta($cell[3] - 20.0, $this->getHeightBeforeTail($out), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testCollapsedJunctionsAndSpans(): void
    {
        $edge = 'border:0.5mm solid #333';
        $out = $this->renderHTML(
            '<table cellpadding="0" style="border-collapse:collapse">'
            . '<tr><td colspan="2" style="'
            . $edge
            . '">Crate</td></tr>'
            . '<tr><td style="'
            . $edge
            . ';border-right:2mm solid #333">Box</td><td style="'
            . $edge
            . '">Bag</td></tr>'
            . '<tr><td style="'
            . $edge
            . '">Tin</td><td style="'
            . $edge
            . '">Jar</td></tr></table>',
        );
        $bounds = $this->getSideBounds($out, self::GREY);

        // The spanning cell is one ring without an edge between its columns.
        $ring = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertBounds([15.0, 20.0, 135.0], [$ring[0], $ring[1], $ring[2]]);
        $inside = \array_filter(
            $bounds,
            static fn(array $box): bool => $box[1] < ($ring[3] - 1.0) && $box[0] > 20.0 && $box[2] < 130.0,
        );
        $this->assertSame([], $inside);

        // The horizontal edges below the second row reach half the 2 mm edge into the junction.
        $last = \max(\array_column($bounds, 3));
        $rowbottom = \array_values(\array_filter(
            $bounds,
            static fn(array $box): bool => (
                ($box[3] - $box[1]) < 0.6
                && ($box[2] - $box[0]) > 50.0
                && $box[3] < ($last - 1.0)
            ),
        ));
        \usort($rowbottom, static fn(array $one, array $two): int => $one[0] <=> $two[0]);
        $this->assertCount(2, $rowbottom);
        $this->assertEqualsWithDelta(76.0, ($rowbottom[0] ?? [0.0, 0.0, 0.0, 0.0])[2], 0.01);
        $this->assertEqualsWithDelta(74.0, ($rowbottom[1] ?? [0.0, 0.0, 0.0, 0.0])[0], 0.01);

        // Each edge is painted once.
        $keys = \array_map(static fn(array $box): string => \implode(',', \array_map(
            static fn(float $val): string => \sprintf('%.2F', $val),
            $box,
        )), $bounds);
        $this->assertSame(\count($keys), \count(\array_unique($keys)));
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta(76.0, $pos['Bag'][0] ?? 0.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testBorderAttributeGridKeepsItsLayout(): void
    {
        $out = $this->renderHTML(
            '<table border="1" cellpadding="2"><tr><td>Oak</td><td>Ash</td></tr>'
            . '<tr><td>Elm</td><td>Yew<br />Fir</td></tr></table><div>Tail</div>',
        );
        $pos = $this->getTextPos($out);
        $expected = [
            'Oak' => [15.529, 23.813],
            'Ash' => [75.529, 23.813],
            'Elm' => [15.529, 28.95],
            'Yew' => [75.529, 28.95],
            'Fir' => [75.529, 33.028],
            'Tail' => [15.0, 37.635],
        ];
        foreach ($expected as $text => [$posx, $posy]) {
            $this->assertEqualsWithDelta($posx, $pos[$text][0] ?? 0.0, 0.001, $text);
            $this->assertEqualsWithDelta($posy, $pos[$text][1] ?? 0.0, 0.001, $text);
        }

        // The outer and inner outlines of the frame ring, and one rectangle for each
        // inner edge segment.
        $bounds = $this->getSideBounds($out, self::BLACK);
        $this->assertCount(6, $bounds);
        $frame = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertBounds([15.0 - (self::GRID / 2), 20.0 - (self::GRID / 2), 135.0 + (self::GRID / 2)], [
            $frame[0],
            $frame[1],
            $frame[2],
        ]);
    }

    /**
     * @throws \Throwable
     */
    public function testWideCellEdgeInABorderAttributeGridInsetsOnlyItsCells(): void
    {
        $grid =
            '<table border="1" cellpadding="2"><tr><td%s>Oak</td><td>Ash</td></tr>'
            . '<tr><td>Elm</td><td>Yew</td></tr></table>';
        $plain = $this->getTextPos($this->renderHTML(\sprintf($grid, '')));
        $pos = $this->getTextPos($this->renderHTML(\sprintf($grid, ' style="border-bottom:2mm solid #333"')));
        $extra = (2.0 - self::GRID) / 2;
        $this->assertEqualsWithDelta($plain['Oak'][1] ?? 0.0, $pos['Oak'][1] ?? -1.0, 0.001);
        $this->assertEqualsWithDelta($plain['Ash'][1] ?? 0.0, $pos['Ash'][1] ?? -1.0, 0.001);
        $this->assertEqualsWithDelta(($plain['Elm'][1] ?? 0.0) + (2 * $extra), $pos['Elm'][1] ?? 0.0, 0.001);
        $this->assertEqualsWithDelta(($plain['Yew'][1] ?? 0.0) + $extra, $pos['Yew'][1] ?? 0.0, 0.001);
        $this->assertEqualsWithDelta($plain['Elm'][0] ?? 0.0, $pos['Elm'][0] ?? -1.0, 0.001);
    }

    /**
     * @throws \Throwable
     */
    public function testExplicitSeparateModelWithBorderAttribute(): void
    {
        $out = $this->renderHTML(
            '<table border="1" cellpadding="2" style="border-collapse:separate"><tr><td>Oak</td><td>Ash</td></tr></table>',
        );
        $pos = $this->getTextPos($out);
        $pad = (2 * 0.75) / self::PT;

        // Frame, cell border and padding inset the first cell.
        $this->assertEqualsWithDelta(15.0 + (2 * self::GRID) + $pad, $pos['Oak'][0] ?? 0.0, 0.001);
        $bounds = $this->getPathBounds($out, self::BLACK);
        $this->assertCount(3, $bounds);
        $frame = $bounds[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertBounds([15.0, 20.0, 135.0], [$frame[0], $frame[1], $frame[2]]);
    }

    /**
     * @return array<string, array{0: string, 1: float}>
     */
    public static function estimateProvider(): array
    {
        $rows =
            '<tr><td style="border:2mm solid #333">Oak</td><td>Ash<br />Fir</td></tr>'
            . '<tr><td>Elm</td><td style="border:0.5mm solid #333">Yew</td></tr></table>';

        return [
            'separate' => ['<table cellpadding="2" style="border:1mm solid #333">' . $rows, 2.0],
            'collapse' => [
                '<table cellpadding="2" style="border-collapse:collapse;border:1mm solid #333">' . $rows,
                1.5,
            ],
            'border attribute' => ['<table border="1" cellpadding="2">' . $rows, 0.0],
            'bordered blocks in cells' => [
                '<table cellpadding="0"><tr><td><div style="border:0.5mm solid #333;padding:1mm">Oak</div></td>'
                    . '<td><div style="border:1mm solid #333;height:15mm">Ash</div></td></tr>'
                    . '<tr><td><div style="display:inline-block;width:40%;border:0.5mm solid #333">Elm<br />Yew</div></td>'
                    . '<td><div style="display:inline-block;width:40%;border:0.5mm solid #333;height:12mm">Fir</div></td></tr>'
                    . '</table>',
                0.0,
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('estimateProvider')]
    public function testRowEstimatesMatchTheRenderedTable(string $html, float $frame): void
    {
        $probe = new TestableHTMLRowEstimateProbe('mm', true, false, false);
        $out = $this->renderHTMLDocument($html . '<div>Tail</div>', 120, '', $probe)->getOutPDFString();
        $estimates = $probe->exposeRowEstimates();
        $this->assertCount(2, $estimates);
        $this->assertEqualsWithDelta($this->getHeightBeforeTail($out), \array_sum($estimates) + $frame, 0.001);
    }

    /**
     * @throws \Throwable
     */
    public function testWiderFrameCoversTheNarrowerCellEdgesAtTheJunctions(): void
    {
        $cell = '<td style="border:0.5mm solid #0000ff">';
        $out = $this->renderHTML(
            '<table cellpadding="2" style="border-collapse:collapse;border:1.5mm solid #333">'
            . '<tr>'
            . $cell
            . 'Bin</td>'
            . $cell
            . 'Lid</td></tr></table>',
        );
        $stream = \implode('', $this->getPageStreams($out));
        $frame = \strrpos($stream, "\n" . self::GREY . "\n");
        $cells = \strrpos($stream, "\n0.000000 0.000000 1.000000 rg\n");
        $this->assertNotFalse($frame);
        $this->assertNotFalse($cells);

        // The frame is painted after the narrower cell edges that end on it.
        $this->assertGreaterThan($cells, $frame);
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenEdgeReservesNoSpaceInEitherCell(): void
    {
        self::setUpFontsPath();
        $obj = new TestableHTML();
        $dom = $obj->exposeGetHTMLStoredDOM(
            '<table style="border-collapse:collapse"><tr><td style="border:2mm solid #333">Bin</td>'
            . '<td style="border:2mm solid #333">Lid</td></tr></table>',
            false,
        );
        $bin = -1;
        $lid = -1;
        $tablekey = -1;
        foreach ($dom as $key => $node) {
            if (!$node['tag'] || !$node['opening']) {
                continue;
            }

            if ($node['value'] === 'table') {
                $tablekey = $key;
            } elseif ($node['value'] === 'td') {
                $lid = $bin < 0 ? -1 : $key;
                $bin = $bin < 0 ? $key : $bin;
            }
        }

        $node = $dom[$lid] ?? null;
        $this->assertNotNull($node);
        $solid = $node['border']['LTRB'] ?? null;
        $this->assertNotNull($solid);
        $hidden = $solid;
        $hidden['cssBorderStyle'] = 'hidden';
        $node['border'] = ['LTRB' => $solid, 'L' => $hidden];
        $dom[$lid] = $node;

        $layout = $obj->exposeGetHTMLTableBorderLayout($dom, $tablekey);
        /** @var array<int, array{ext: array{T: float, R: float, B: float, L: float}}> $cells */
        $cells = $layout['cells'] ?? [];
        $this->assertEqualsWithDelta(0.0, $cells[$bin]['ext']['R'] ?? -1.0, 0.0001);
        $this->assertEqualsWithDelta(0.0, $cells[$lid]['ext']['L'] ?? -1.0, 0.0001);
        $this->assertEqualsWithDelta(1.0, $cells[$bin]['ext']['L'] ?? -1.0, 0.0001);
    }
}
