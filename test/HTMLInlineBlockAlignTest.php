<?php

/**
 * HTMLInlineBlockAlignTest.php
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
 * Vertical alignment of inline-blocks in their line, and the annotations that move
 * with aligned content.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLInlineBlockAlignTest extends HTMLBorderTestCase
{
    /**
     * Inline style of a route card.
     */
    private const string CARD = 'display:inline-block;border:0.3mm solid #445566;';

    /**
     * Return a route card with the given stops, one per line.
     *
     * @param list<string> $stops
     */
    private function card(array $stops, string $align = '', string $width = '30%'): string
    {
        $style = self::CARD . 'width:' . $width . ';' . ($align === '' ? '' : 'vertical-align:' . $align . ';');

        return '<div style="' . $style . '">' . \implode('<br />', $stops) . '</div>';
    }

    /**
     * @throws \Throwable
     */
    public function testMiddleAndBottomBoxesAreAlignedInTheirLine(): void
    {
        $out = $this->renderHTML(
            '<div>'
            . $this->card(['Depot', 'Harbor', 'Mill', 'Ridge', 'Ferry'], 'top')
            . $this->card(['Kiln', 'Weir'], 'middle')
            . $this->card(['Quay', 'Fen', 'Moor'], 'bottom')
            . '</div>',
        );
        $pos = $this->getTextPos($out);
        $line = ($pos['Harbor'][1] ?? 0.0) - ($pos['Depot'][1] ?? 0.0);
        $this->assertGreaterThan(1.0, $line);

        // The first box is five lines high, the second two and the third three.
        $this->assertEqualsWithDelta(1.5 * $line, ($pos['Kiln'][1] ?? 0.0) - ($pos['Depot'][1] ?? 0.0), 0.01);
        $this->assertEqualsWithDelta(2 * $line, ($pos['Quay'][1] ?? 0.0) - ($pos['Depot'][1] ?? 0.0), 0.01);
        $this->assertEqualsWithDelta($pos['Ferry'][1] ?? 0.0, $pos['Moor'][1] ?? -1.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testBoxesAreAlignedOnABoxWithExplicitHeight(): void
    {
        $out = $this->renderHTML(
            '<div><div style="'
            . self::CARD
            . 'width:30%;height:24mm">Depot</div>'
            . $this->card(['Kiln'], 'bottom')
            . '</div><div>Tail</div>',
        );
        $pos = $this->getTextPos($out);
        $plain = $this->getTextPos($this->renderHTML('<div>Kiln</div>'));
        $line =
            ($this->getTextPos($this->renderHTML($this->card(['Depot', 'Harbor'])))['Harbor'][1] ?? 0.0)
            - ($plain['Kiln'][1] ?? 0.0);

        // The tall box is 24.6 mm high; the bottom box ends with it.
        $this->assertEqualsWithDelta(($plain['Kiln'][1] ?? 0.0) + 24.6 - $line, $pos['Kiln'][1] ?? 0.0, 0.05);
        $this->assertEqualsWithDelta(($plain['Kiln'][1] ?? 0.0) + 24.6, $pos['Tail'][1] ?? 0.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testBoxesWithoutMiddleOrBottomStayAtTheLineTop(): void
    {
        $out = $this->renderHTML(
            '<div>'
            . $this->card(['Depot', 'Harbor', 'Mill'])
            . $this->card(['Kiln'], 'top')
            . $this->card(['Quay', 'Fen'], 'baseline')
            . '</div>',
        );
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta($pos['Depot'][1] ?? 0.0, $pos['Kiln'][1] ?? -1.0, 0.01);
        $this->assertEqualsWithDelta($pos['Depot'][1] ?? 0.0, $pos['Quay'][1] ?? -1.0, 0.01);
        $this->assertStringNotContainsString(' cm', \implode('', $this->getPageStreams($out)));
    }

    /**
     * @throws \Throwable
     */
    public function testEachWrappedLineIsAlignedToItsOwnHeight(): void
    {
        $out = $this->renderHTML(
            '<div>'
            . $this->card(['Depot', 'Harbor', 'Mill'], '', '45%')
            . $this->card(['Kiln'], 'bottom', '45%')
            . $this->card(['Quay', 'Fen', 'Moor', 'Dune', 'Cove'], '', '45%')
            . $this->card(['Weir', 'Glen'], 'middle', '45%')
            . '</div>',
        );
        $pos = $this->getTextPos($out);
        $line = ($pos['Harbor'][1] ?? 0.0) - ($pos['Depot'][1] ?? 0.0);
        $this->assertGreaterThan(($pos['Mill'][1] ?? 0.0) + 1.0, $pos['Quay'][1] ?? 0.0);

        // First line: three lines high. Second line: five lines high.
        $this->assertEqualsWithDelta($pos['Mill'][1] ?? 0.0, $pos['Kiln'][1] ?? -1.0, 0.01);
        $this->assertEqualsWithDelta(1.5 * $line, ($pos['Weir'][1] ?? 0.0) - ($pos['Quay'][1] ?? 0.0), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testLinkInABottomBoxMovesWithItsText(): void
    {
        $out = $this->renderHTML(
            '<div>'
            . $this->card(['Depot', 'Harbor', 'Mill', 'Ridge'])
            . '<div style="'
            . self::CARD
            . 'width:30%;vertical-align:bottom"><a href="https://example.org/route">Track</a></div>'
            . '</div>',
        );
        $pos = $this->getTextPos($out);
        $rects = $this->getAnnotRects($out);
        $this->assertCount(1, $rects);
        $rect = $rects[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertEqualsWithDelta($pos['Ridge'][1] ?? 0.0, $pos['Track'][1] ?? -1.0, 0.01);
        $this->assertLessThan($pos['Track'][1] ?? 0.0, $rect[1]);
        $this->assertGreaterThan($pos['Track'][1] ?? 0.0, $rect[3]);
    }

    /**
     * @throws \Throwable
     */
    public function testRowInATableCellIsAligned(): void
    {
        $out = $this->renderHTML(
            '<table cellpadding="2"><tr><td>'
            . $this->card(['Depot', 'Harbor', 'Mill'])
            . $this->card(['Kiln'], 'middle')
            . '</td><td>Closing note</td></tr></table>',
        );
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta($pos['Harbor'][1] ?? 0.0, $pos['Kiln'][1] ?? -1.0, 0.01);
        // The card content is inset by the 0.3 mm card border.
        $this->assertEqualsWithDelta(($pos['Depot'][1] ?? 0.0) - 0.3, $pos['Closing note'][1] ?? -1.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testRowCutByAPageBreakStaysAtTheLineTop(): void
    {
        $stops = [];
        for ($idx = 1; $idx <= 70; ++$idx) {
            $stops[] = 'Stop ' . $idx;
        }

        $out = $this->renderHTML('<div>' . $this->card($stops) . $this->card(['Kiln'], 'bottom') . '</div>');
        $pages = $this->getPageStreams($out);
        $this->assertGreaterThanOrEqual(2, \count($pages));
        foreach ($pages as $stream) {
            $this->assertBalancedGraphicsState($stream);
        }

        $this->assertStringContainsString('(Kiln) Tj', \implode('', $pages));
    }

    /**
     * @throws \Throwable
     */
    public function testLinkInABottomAlignedTableCellMovesWithItsText(): void
    {
        $out = $this->renderHTML(
            '<table><tr><td style="height:30mm">Manifest</td>'
            . '<td style="vertical-align:bottom"><a href="https://example.org/manifest">Open</a></td></tr></table>',
        );
        $pos = $this->getTextPos($out);
        $rects = $this->getAnnotRects($out);
        $this->assertCount(1, $rects);
        $rect = $rects[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertGreaterThan(($pos['Manifest'][1] ?? 0.0) + 20.0, $pos['Open'][1] ?? 0.0);
        $this->assertLessThan($pos['Open'][1] ?? 0.0, $rect[1]);
        $this->assertGreaterThan($pos['Open'][1] ?? 0.0, $rect[3]);
    }

    /**
     * @throws \Throwable
     */
    public function testAlignedRowInTaggedModeKeepsTheMarkedContent(): void
    {
        $html = '<div>' . $this->card(['Depot', 'Harbor', 'Mill']) . $this->card(['Kiln'], 'middle') . '</div>';
        $out = $this->renderHTML($html, 120, 'pdfua2');
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta($pos['Harbor'][1] ?? 0.0, $pos['Kiln'][1] ?? -1.0, 0.01);
        foreach ($this->getPageStreams($out) as $stream) {
            $this->assertBalancedGraphicsState($stream);
            $this->assertSame(
                \substr_count($stream, ' BDC') + \substr_count($stream, ' BMC'),
                \substr_count($stream, 'EMC'),
            );
        }
    }

    /**
     * @throws \Throwable
     */
    public function testRowIsAlignedWhenItsParentContinuesOnTheNextPage(): void
    {
        $paragraphs = '';
        for ($idx = 1; $idx <= 60; ++$idx) {
            $paragraphs .= '<p>Ledger entry ' . $idx . '</p>';
        }

        $out = $this->renderHTML(
            '<div style="background-color:#eeeeee">'
            . $this->card(['Depot', 'Harbor', 'Mill', 'Ridge'])
            . '<div style="'
            . self::CARD
            . 'width:30%;vertical-align:bottom"><a href="https://example.org/route">Track</a></div>'
            . $paragraphs
            . '</div>',
        );
        $this->assertGreaterThanOrEqual(2, \count($this->getPageStreams($out)));
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta($pos['Ridge'][1] ?? 0.0, $pos['Track'][1] ?? -1.0, 0.01);
        $rects = $this->getAnnotRects($out);
        $this->assertCount(1, $rects);
        $rect = $rects[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertLessThan($pos['Track'][1] ?? 0.0, $rect[1]);
        $this->assertGreaterThan($pos['Track'][1] ?? 0.0, $rect[3]);
    }

    /**
     * @throws \Throwable
     */
    public function testRowIsAlignedWhenTheTextAfterItCrossesAPage(): void
    {
        $out = $this->renderHTML(
            '<div>'
            . $this->card(['Depot', 'Harbor', 'Mill'])
            . $this->card(['Kiln'], 'bottom')
            . \str_repeat(' cargo manifest checked', 400)
            . '</div>',
        );
        $this->assertGreaterThanOrEqual(2, \count($this->getPageStreams($out)));
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta($pos['Mill'][1] ?? 0.0, $pos['Kiln'][1] ?? -1.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testFinishedLineIsAlignedWhenALaterBoxIsCutByAPageBreak(): void
    {
        $stops = [];
        for ($idx = 1; $idx <= 70; ++$idx) {
            $stops[] = 'Stop ' . $idx;
        }

        $out = $this->renderHTML(
            '<div>'
            . $this->card(['Depot', 'Harbor', 'Mill'], '', '45%')
            . $this->card(['Kiln'], 'bottom', '45%')
            . $this->card($stops, '', '45%')
            . $this->card(['Weir'], 'bottom', '45%')
            . '</div>',
        );
        $pages = $this->getPageStreams($out);
        $this->assertGreaterThanOrEqual(2, \count($pages));
        $pos = $this->getTextPos($out);
        $this->assertEqualsWithDelta($pos['Mill'][1] ?? 0.0, $pos['Kiln'][1] ?? -1.0, 0.01);
        foreach ($pages as $stream) {
            $this->assertBalancedGraphicsState($stream);
        }
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function rightToLeftAfterRowProvider(): array
    {
        $text = \str_repeat('שלום <b>עולם</b> זה טקסט ארוך ', 300);

        return [
            'paragraph after the row' => [
                '<div style="font-family:dejavusans">ROW<p dir="rtl">' . $text . '</p></div>',
            ],
            'text after a line break' => [
                '<div dir="rtl" style="font-family:dejavusans">ROW<br />' . $text . '</div>',
            ],
            'text on the line of the row' => [
                '<div dir="rtl" style="font-family:dejavusans">ROW' . $text . '</div>',
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('rightToLeftAfterRowProvider')]
    public function testRightToLeftTextAfterARowFlowsOverPagesAsWithoutAlignment(string $html): void
    {
        $top = $this->getPageStreams($this->renderHTML(\str_replace('ROW', $this->card(['Depot'], 'top'), $html)));
        $middle = $this->getPageStreams($this->renderHTML(\str_replace(
            'ROW',
            $this->card(['Depot'], 'middle'),
            $html,
        )));
        $this->assertGreaterThanOrEqual(2, \count($top));
        $this->assertSame(\count($top), \count($middle));
        foreach ($top as $idx => $stream) {
            $this->assertSame($this->getTextOps($stream), $this->getTextOps($middle[$idx] ?? ''));
        }
    }

    /**
     * @throws \Throwable
     */
    public function testBoxesBeforeAKeptTogetherBoxStayOnTheirPage(): void
    {
        $lines = '';
        for ($idx = 1; $idx <= 34; ++$idx) {
            $lines .= '<p>Ledger entry ' . $idx . '</p>';
        }

        $stops = [];
        for ($idx = 1; $idx <= 12; ++$idx) {
            $stops[] = 'Stop ' . $idx;
        }

        foreach (['top', 'middle'] as $align) {
            $out = $this->renderHTML(
                $lines
                . '<div>'
                . $this->card(['Depot'])
                . '<div nobr="true" style="'
                . self::CARD
                . 'width:30%;vertical-align:'
                . $align
                . '">'
                . \implode('<br />', $stops)
                . '</div></div>',
            );
            $pages = $this->getPageStreams($out);
            $this->assertCount(2, $pages, $align);
            $this->assertStringContainsString('(Depot) Tj', $pages[0] ?? '', $align);
            $this->assertStringNotContainsString('(Depot) Tj', $pages[1] ?? '', $align);
            $this->assertStringContainsString('(Stop 1 ) Tj', $pages[1] ?? '', $align);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testBoxSplitOverPagesDoesNotSizeItsLine(): void
    {
        self::setUpFontsPath();
        $obj = new TestableHTML();
        $range = [0, 0, 0, 0, 0, 0, 0, 0];
        $item = [
            'start' => 0,
            'end' => 4,
            'top' => 20.0,
            'pid' => 0,
            'bottom' => 30.0,
            'valign' => 'bottom',
            'mark' => [0, 0, 0, 0],
            'range' => $range,
        ];
        $tall = ['start' => 4, 'end' => -1, 'bottom' => 80.0, 'valign' => 'top'] + $item;
        $row = ['parent' => 0, 'items' => [1 => $item, 2 => $tall]];
        $this->assertSame('Kiln', $obj->exposeAlignHTMLInlineBlockRow('Kiln', $row));

        $row['items'][2]['end'] = 4;
        $this->assertNotSame('Kiln', $obj->exposeAlignHTMLInlineBlockRow('Kiln', $row));
    }

    /**
     * @throws \Throwable
     */
    public function testDestinationLogStartsEmptyForEachCell(): void
    {
        $pdf = $this->renderHTMLDocument('<p id="bin">Bin</p><p id="lid">Lid</p>');
        $this->assertSame(['bin', 'lid'], $this->getObjectProperty($pdf, 'htmlDestLog'));
        $pdf->addHTMLCell('<p id="crate">Crate</p>', 15, 120, 120);
        $this->assertSame(['crate'], $this->getObjectProperty($pdf, 'htmlDestLog'));
    }

    /**
     * @throws \Throwable
     */
    public function testMeasurementPassLogsNoDestination(): void
    {
        $pdf = $this->renderHTMLDocument('<p id="bin">Bin</p>');
        $measure = new \ReflectionMethod($pdf, 'measureHTMLCellRenderedHeight');
        $this->assertGreaterThan(0.0, $measure->invoke($pdf, '<p id="lid">Lid</p>', 15.0, 120.0, 120.0));
        $this->assertSame(['bin'], $this->getObjectProperty($pdf, 'htmlDestLog'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function shiftedDestinationProvider(): array
    {
        return [
            'inline-block' => [
                '<div><div style="display:inline-block;width:30%">Depot<br />Harbor<br />Mill<br />Ridge</div>'
                    . '<div style="display:inline-block;width:30%;vertical-align:VALIGN"><span id="kiln">Kiln</span></div>'
                    . '</div>',
            ],
            'table cell' => [
                '<table><tr><td style="height:30mm">Manifest</td>'
                    . '<td style="vertical-align:VALIGN"><span id="kiln">Kiln</span></td></tr></table>',
            ],
            'id of the inline-block' => [
                '<div><div style="display:inline-block;width:30%">Depot<br />Harbor<br />Mill<br />Ridge</div>'
                    . '<div id="kiln" style="display:inline-block;width:30%;vertical-align:VALIGN">Kiln</div></div>',
            ],
            'id repeated in the inline-block' => [
                '<div><div style="display:inline-block;width:30%">Depot<br />Harbor<br />Mill<br />Ridge</div>'
                    . '<div style="display:inline-block;width:30%;vertical-align:VALIGN"><span id="kiln">Weir</span>'
                    . ' <span id="kiln">Kiln</span></div></div>',
            ],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('shiftedDestinationProvider')]
    public function testNamedDestinationMovesWithItsText(string $html): void
    {
        $top = $this->renderHTML(\str_replace('VALIGN', 'top', $html));
        $bottom = $this->renderHTML(\str_replace('VALIGN', 'bottom', $html));
        $shift = ($this->getTextPos($bottom)['Kiln'][1] ?? 0.0) - ($this->getTextPos($top)['Kiln'][1] ?? 0.0);
        $this->assertGreaterThan(5.0, $shift);
        $this->assertEqualsWithDelta(
            $this->getDestTop($top, 'kiln') + $shift,
            $this->getDestTop($bottom, 'kiln'),
            0.01,
        );
    }

    /**
     * Return the ordinate of a named destination in millimetres from the top page edge.
     */
    private function getDestTop(string $out, string $name): float
    {
        $match = [];
        $this->assertSame(1, \preg_match(
            '/\/' . $name . ' \[[0-9]+ 0 R \/XYZ [-0-9.]+ ([-0-9.]+) null\]/',
            $out,
            $match,
        ));

        return (self::PAGE_H - \floatval($match[1] ?? '0')) / self::PT;
    }

    /**
     * Return the text drawing operators of a content stream.
     *
     * @return list<string>
     */
    private function getTextOps(string $stream): array
    {
        $matches = [];
        \preg_match_all('/0 Tr [-0-9.]+ [-0-9.]+ Td \(.*?\) Tj ET/', $stream, $matches);

        return $matches[0] ?? [];
    }
}
