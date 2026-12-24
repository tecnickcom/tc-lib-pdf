<?php

/**
 * HTMLPageFlowTest.php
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
 * HTML content flowing over pages, table painting order and the state kept
 * between HTML calls.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLPageFlowTest extends TestUtil
{
    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Returns an uncompressed document with helvetica 10 and one page.
     *
     * @throws \Throwable
     */
    private function getDocument(): \Com\Tecnick\Pdf\Tcpdf
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        /** @var int $pon */
        $pon = $this->getObjectProperty($pdf, 'pon');
        $font = $pdf->font->insert($pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);

        return $pdf;
    }

    /**
     * Returns the content stream of each page.
     *
     * @return list<string>
     */
    private function getPageContents(\Com\Tecnick\Pdf\Tcpdf $pdf): array
    {
        $out = [];
        foreach ($pdf->page->getPages() as $page) {
            $out[] = \implode("\n", $page['content']);
        }

        return $out;
    }

    /**
     * Returns the ordinate (points) of every text shown with Td, keyed by text, in
     * stream order.
     *
     * @return list<array{0: string, 1: float}>
     */
    private function getTextOrdinates(string $content): array
    {
        $matches = [];
        \preg_match_all('/ ([-0-9.]+) ([-0-9.]+) Td \(((?:\\\\.|[^\\\\)])*)\) Tj/', $content, $matches, PREG_SET_ORDER);
        $out = [];
        foreach ($matches as $match) {
            $out[] = [$match[3] ?? '', \floatval($match[2] ?? 0.0)];
        }

        return $out;
    }

    /**
     * Returns the content stream of the given page, or an empty string.
     */
    private function getPageContent(\Com\Tecnick\Pdf\Tcpdf $pdf, int $idx): string
    {
        return $this->getPageContents($pdf)[$idx] ?? '';
    }

    /**
     * Returns the text and the ordinate at the given position of a list.
     *
     * @param list<array{0: string, 1: float}> $list
     *
     * @return array{0: string, 1: float}
     */
    private function getTextAt(array $list, int $idx): array
    {
        return $list[$idx] ?? ['', 0.0];
    }

    /**
     * Returns the 120 numbered lines used by the page flow cases.
     */
    private function getNumberedLines(int $num = 120): string
    {
        $lines = [];
        for ($idx = 1; $idx <= $num; ++$idx) {
            $lines[] = 'Line ' . $idx;
        }

        return \implode('<br />', $lines);
    }

    /** @throws \Throwable */
    public function testGetHTMLCellKeepsContentOnTheCurrentPage(): void
    {
        $pdf = $this->getDocument();
        $pid = $pdf->page->getPageId();

        $out = $pdf->getHTMLCell('<p>' . $this->getNumberedLines() . '</p>', 15, 20, 180);

        $this->assertSame($pid, $pdf->page->getPageId());
        $this->assertCount(1, $pdf->page->getPages());
        $lines = $this->getTextOrdinates($out);
        $this->assertCount(120, $lines);
        for ($idx = 1; $idx < 120; ++$idx) {
            $this->assertLessThan($this->getTextAt($lines, $idx - 1)[1], $this->getTextAt($lines, $idx)[1]);
        }
    }

    /** @throws \Throwable */
    public function testGetHTMLCellIgnoresRequestedPageBreaks(): void
    {
        $pdf = $this->getDocument();

        $pdf->getHTMLCell(
            '<p>A</p><p style="page-break-before:always">B</p><p style="page-break-after:always">C</p>'
            . '<tcpdf method="pagebreak" /><p>D</p>',
            15,
            20,
            180,
        );

        $this->assertCount(1, $pdf->page->getPages());
    }

    /** @throws \Throwable */
    public function testExplicitRowPageBreakInStyledTableKeepsRowsOnTheirPages(): void
    {
        $pdf = $this->getDocument();
        $rows = '';
        for ($idx = 1; $idx <= 6; ++$idx) {
            $rows .=
                '<tr'
                . ($idx === 4 ? ' style="page-break-before:always"' : '')
                . '><td>row '
                . $idx
                . '</td><td>x</td></tr>';
        }

        $pdf->addHTMLCell(
            '<table border="1" cellpadding="2" style="background-color:#ddeeff">' . $rows . '</table>',
            15,
            20,
            180,
        );

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $first = \array_column($this->getTextOrdinates($this->getPageContent($pdf, 0)), 0);
        $second = \array_column($this->getTextOrdinates($this->getPageContent($pdf, 1)), 0);
        $this->assertSame(['row 1', 'x', 'row 2', 'x', 'row 3', 'x'], $first);
        $this->assertSame(['row 4', 'x', 'row 5', 'x', 'row 6', 'x'], $second);
    }

    /** @throws \Throwable */
    public function testTcpdfPageBreakContinuesAtThePageTop(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell('<p>first</p><tcpdf method="pagebreak" /><p>AfterBreak</p>', 15, 100, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $first = $this->getTextOrdinates($this->getPageContent($pdf, 0));
        $after = $this->getTextOrdinates($this->getPageContent($pdf, 1));
        $this->assertSame('first', $this->getTextAt($first, 0)[0]);
        $this->assertSame('AfterBreak', $this->getTextAt($after, 0)[0]);
        $this->assertGreaterThan($this->getTextAt($first, 0)[1], $this->getTextAt($after, 0)[1]);
    }

    /** @throws \Throwable */
    public function testExplicitPageBreakContinuesAtTheRegionTop(): void
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        /** @var int $pon */
        $pon = $this->getObjectProperty($pdf, 'pon');
        $font = $pdf->font->insert($pon, 'helvetica', '', 10);
        $pdf->addPage(['margin' => ['PT' => 10, 'PB' => 10, 'CT' => 10, 'CB' => 10]]);
        $pdf->page->addContent($font['out']);

        $pdf->addHTMLCell('<p>first</p><p style="page-break-before:always">second</p>', 15, 100, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $second = $this->getTextOrdinates($this->getPageContent($pdf, 1));
        $this->assertSame('second', $this->getTextAt($second, 0)[0]);
        // The baseline of the first line sits right below the 10 mm top margin.
        $pageh = $pdf->page->getPage()['height'];
        $top = $pdf->toPoints($pageh - 10.0);
        $this->assertLessThan($top, $this->getTextAt($second, 0)[1]);
        $this->assertGreaterThan($top - 15.0, $this->getTextAt($second, 0)[1]);
    }

    /** @throws \Throwable */
    public function testTcpdfPageBreakWithModeBreaksOnce(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell('<p>first</p><tcpdf method="pagebreak" pagebreak="true" /><p>AfterBreak</p>', 15, 100, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $this->assertStringContainsString('(AfterBreak)', $this->getPageContent($pdf, 1));
    }

    /** @throws \Throwable */
    public function testTableBordersArePaintedAfterTheBackgroundsOfLaterRows(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table cellpadding="2">'
            . '<tr><td style="border-bottom: 2px solid #ff0000;">row 1</td></tr>'
            . '<tr><td style="background-color: #cccccc;">row 2</td></tr>'
            . '</table>',
            15,
            20,
            180,
        );

        $content = $this->getPageContent($pdf, 0);
        $fill = \strpos($content, '0.800000 0.800000 0.800000 rg');
        $border = \strpos($content, '1.000000 0.000000 0.000000 rg');
        $this->assertIsInt($fill);
        $this->assertIsInt($border);
        $this->assertGreaterThan($fill, $border);
    }

    /** @throws \Throwable */
    public function testTableBordersStayOnThePageOfTheirRows(): void
    {
        $pdf = $this->getDocument();
        $rows = '';
        for ($idx = 1; $idx <= 80; ++$idx) {
            $rows .= '<tr><td style="background-color:#cccccc;border:1px solid #ff0000">row ' . $idx . '</td></tr>';
        }

        $pdf->addHTMLCell('<table cellpadding="2">' . $rows . '</table>', 15, 20, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        foreach ($pages as $content) {
            $rowsOnPage = \substr_count($content, ') Tj');
            $this->assertGreaterThan(0, $rowsOnPage);
            // One fill and one border ring per row, every border after the last fill.
            $this->assertSame($rowsOnPage, \substr_count($content, '0.800000 0.800000 0.800000 rg'));
            $this->assertSame($rowsOnPage, \substr_count($content, '1.000000 0.000000 0.000000 rg'));
            $lastFill = \strrpos($content, '0.800000 0.800000 0.800000 rg');
            $firstBorder = \strpos($content, '1.000000 0.000000 0.000000 rg');
            $this->assertIsInt($lastFill);
            $this->assertIsInt($firstBorder);
            $this->assertGreaterThan($lastFill, $firstBorder);
        }
    }

    /** @throws \Throwable */
    public function testBoundingBoxesKeepOnlyTheLastEntry(): void
    {
        $pdf = $this->getDocument();
        $rows = \str_repeat('<tr><td>a</td><td><b>b</b></td></tr>', 50);

        $pdf->addHTMLCell('<table border="1">' . $rows . '</table>', 15, 20, 180);

        foreach (['bbox', 'textbbox', 'cellbbox'] as $name) {
            /** @var array<int, array{x: float, y: float, w: float, h: float}> $list */
            $list = $this->getObjectProperty($pdf, $name);
            $this->assertCount(1, $list, $name);
        }

        $this->assertGreaterThan(0.0, $pdf->getLastTextBBox()['w']);
    }

    /** @throws \Throwable */
    public function testHTMLRenderingKeepsTheFontStackDepth(): void
    {
        $pdf = $this->getDocument();
        $depth = $pdf->font->getCurrentFont()['idx'];
        $html =
            '<p>plain <b>bold</b> <i>italic</i> <span style="font-size:14pt">big</span></p>'
            . '<ul><li>one</li><li style="list-style-type:disc">two</li></ul>'
            . '<table border="1"><caption>cap</caption><thead><tr><th>H</th></tr></thead>';

        foreach ([10, 200] as $num) {
            $pdf->addHTMLCell($html . \str_repeat('<tr><td>a <b>b</b></td></tr>', $num) . '</table>', 15, 20, 180);
            $this->assertSame($depth, $pdf->font->getCurrentFont()['idx']);
            $pdf->getHTMLCell($html . '</table>', 15, 20, 180);
            $this->assertSame($depth, $pdf->font->getCurrentFont()['idx']);
        }

        $this->assertSame('helvetica', $pdf->font->getCurrentFont()['key']);
        $this->assertEqualsWithDelta(10.0, $pdf->font->getCurrentFont()['size'], 0.001);
    }

    /** @throws \Throwable */
    public function testLastHTMLCellEndContinuesBelowThePreviousBlock(): void
    {
        $pdf = $this->getDocument();
        $this->assertSame(-1, $pdf->getLastHTMLCellEnd()['page']);

        $pdf->addHTMLCell('<table border="1" cellpadding="2"><tr><td>chunk 1</td></tr></table>', 15, 20, 180);
        $end = $pdf->getLastHTMLCellEnd();
        $this->assertSame($pdf->page->getPageId(), $end['page']);
        $this->assertGreaterThan(20.0, $end['y']);

        $pdf->addHTMLCell('<table border="1" cellpadding="2"><tr><td>chunk 2</td></tr></table>', 15, $end['y'], 180);

        $lines = $this->getTextOrdinates($this->getPageContent($pdf, 0));
        $this->assertSame('chunk 1', $this->getTextAt($lines, 0)[0]);
        $this->assertSame('chunk 2', $this->getTextAt($lines, 1)[0]);
        // One row below the other, without overlap: the row step is the row height.
        $this->assertEqualsWithDelta(14.56, $this->getTextAt($lines, 0)[1] - $this->getTextAt($lines, 1)[1], 0.01);

        $pdf->addHTMLCell('<p>text</p>', 15, 50, 180, 40);
        $this->assertEqualsWithDelta(90.0, $pdf->getLastHTMLCellEnd()['y'], 0.001);
    }

    /**
     * Returns the texts of each page, in stream order.
     *
     * @return list<list<string>>
     */
    private function getPageTexts(\Com\Tecnick\Pdf\Tcpdf $pdf): array
    {
        $out = [];
        foreach ($this->getPageContents($pdf) as $content) {
            $texts = [];
            foreach ($this->getTextOrdinates($content) as $line) {
                $texts[] = \trim($line[0]);
            }

            $out[] = $texts;
        }

        return $out;
    }

    /**
     * Returns the numbered lines from start to end joined with <br />.
     */
    private function getLines(string $prefix, int $num): string
    {
        $lines = [];
        for ($idx = 1; $idx <= $num; ++$idx) {
            $lines[] = $prefix . ' ' . $idx;
        }

        return \implode('<br />', $lines);
    }

    /** @throws \Throwable */
    public function testRowTallerThanAPageIsSplitOverThePages(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table border="1" cellpadding="2"><tr><td>' . $this->getLines('Line', 120) . '</td></tr></table>',
            15,
            20,
            180,
        );

        $pages = $this->getPageTexts($pdf);
        $this->assertCount(2, $pages);
        $this->assertSame('Line 1', $pages[0][0] ?? '');
        $all = \array_merge(...$pages);
        $this->assertSame(\explode('<br />', $this->getLines('Line', 120)), $all);
        foreach ($this->getPageContents($pdf) as $content) {
            foreach ($this->getTextOrdinates($content) as $line) {
                $this->assertGreaterThan(0.0, $line[1]);
            }
        }

        // The first part has no bottom edge and the second part no top edge.
        $first = $this->getPageContent($pdf, 0);
        $second = $this->getPageContent($pdf, 1);
        $this->assertStringNotContainsString("552.755906 0.000000 m\n42.519685 0.000000 l", $first);
        $this->assertStringNotContainsString("42.519685 841.890000 m\n552.755906 841.890000 l", $second);
    }

    /** @throws \Throwable */
    public function testCellsOfASplitRowContinueOnTheSamePages(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table border="1" cellpadding="2"><thead><tr><th>Head</th><th>Head</th></tr></thead>'
            . '<tr><td style="background-color:#ffeecc">'
            . $this->getLines('A', 40)
            . '</td><td style="background-color:#ccddff">'
            . $this->getLines('B', 120)
            . '</td></tr><tr><td>after</td><td>row</td></tr></table>',
            15,
            20,
            180,
        );

        $pages = $this->getPageTexts($pdf);
        $this->assertCount(2, $pages);
        $this->assertSame(['Head', 'Head'], \array_slice($pages[1] ?? [], 0, 2));
        $this->assertContains('A 40', $pages[0] ?? []);
        $this->assertContains('B 120', $pages[1] ?? []);
        $this->assertSame(['after', 'row'], \array_slice($pages[1] ?? [], -2));
        // Both cell backgrounds are on both pages.
        foreach ($this->getPageContents($pdf) as $content) {
            $this->assertStringContainsString('0.800000 0.866667 1.000000 rg', $content);
        }
    }

    /** @throws \Throwable */
    public function testRowFittingAnEmptyPageMovesWhole(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table border="1" cellpadding="2"><tr><td>' . $this->getLines('A', 60) . '</td></tr></table>',
            15,
            200,
            180,
        );

        $pages = $this->getPageTexts($pdf);
        $this->assertCount(2, $pages);
        $this->assertSame([], $pages[0] ?? []);
        $this->assertCount(60, $pages[1] ?? []);
    }

    /** @throws \Throwable */
    public function testKeepTogetherBlockTallerThanAPageStartsInPlace(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table border="1" cellpadding="2" nobr="true"><tr><td>' . $this->getLines('A', 120) . '</td></tr></table>',
            15,
            20,
            180,
        );

        $pages = $this->getPageTexts($pdf);
        $this->assertCount(2, $pages);
        $this->assertSame('A 1', $pages[0][0] ?? '');
    }

    /** @throws \Throwable */
    public function testLinkInTheContinuationOfASplitRowIsOnItsPage(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table border="1" cellpadding="2"><tr><td>'
            . $this->getLines('A', 100)
            . '<br /><a href="https://tcpdf.org">link</a></td></tr></table>',
            15,
            20,
            180,
        );

        $pages = $pdf->page->getPages();
        $this->assertCount(2, $pages);
        $this->assertSame([], $pages[0]['annotrefs'] ?? []);
        $this->assertNotSame([], $pages[1]['annotrefs'] ?? []);
    }

    /**
     * Returns a table whose first cell spans the given number of rows.
     */
    private function getRowspanTable(int $num): string
    {
        $rows = '';
        for ($idx = 1; $idx <= $num; ++$idx) {
            $rows .=
                '<tr>'
                . ($idx === 1 ? '<td rowspan="' . $num . '" style="background-color:#ffcc00">SPAN</td>' : '')
                . '<td>row '
                . $idx
                . '<br />a<br />b<br />c<br />d</td></tr>';
        }

        return '<table border="1" cellpadding="2">' . $rows . '<tr><td>last</td><td>row</td></tr></table>';
    }

    /** @throws \Throwable */
    public function testRowsSpannedByATallCellStayWhenTheyFit(): void
    {
        $pdf = $this->getDocument();
        $html =
            '<table border="1" cellpadding="2"><tr><td rowspan="4">S1<br />S2<br />S3<br />S4<br />S5<br />S6'
            . '<br />S7<br />S8</td><td>r1<br />a</td></tr><tr><td>r2<br />a</td></tr><tr><td>r3<br />a</td></tr>'
            . '<tr><td>r4<br />a</td></tr></table>';

        // The spanning cell is as tall as the four rows it covers: the rows fit below 245 mm.
        $pdf->addHTMLCell($html, 15, 245, 180);

        $pages = $this->getPageTexts($pdf);
        $this->assertCount(1, $pages);
        $this->assertContains('S8', $pages[0] ?? []);
        $this->assertContains('r4', $pages[0] ?? []);
    }

    /** @throws \Throwable */
    public function testRowsSpannedByACellMoveTogether(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell($this->getRowspanTable(6), 15, 250, 180);

        $pages = $this->getPageTexts($pdf);
        $this->assertCount(2, $pages);
        $this->assertSame([], $pages[0] ?? []);
        $this->assertContains('SPAN', $pages[1] ?? []);
        $this->assertStringContainsString('1.000000 0.800000 0.000000 rg', $this->getPageContent($pdf, 1));
    }

    /** @throws \Throwable */
    public function testCellSpanningRowsOverPagesContinuesOnEachPage(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell($this->getRowspanTable(40), 15, 20, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertGreaterThan(2, \count($pages));
        $this->assertStringContainsString('(SPAN)', $pages[0] ?? '');
        foreach ($pages as $content) {
            $this->assertStringContainsString('1.000000 0.800000 0.000000 rg', $content);
        }

        $texts = \array_merge(...$this->getPageTexts($pdf));
        for ($idx = 1; $idx <= 40; ++$idx) {
            $this->assertContains('row ' . $idx, $texts);
        }
    }

    /**
     * Returns a table of two columns with a bordered table of the given rows in its
     * second cell.
     */
    private function getNestedTable(string $rows): string
    {
        return (
            '<table cellpadding="2"><tr><td width="80">Left cell</td><td width="100">'
            . '<table border="1" cellpadding="2">'
            . $rows
            . '</table></td></tr></table>'
        );
    }

    /** @throws \Throwable */
    public function testNestedTableBordersInASplitRowStayOnTheirPages(): void
    {
        $pdf = $this->getDocument();
        $rows = '';
        for ($idx = 1; $idx <= 80; ++$idx) {
            $rows .= '<tr><td>r' . $idx . '</td><td>value</td></tr>';
        }

        $pdf->addHTMLCell($this->getNestedTable($rows), 15, 20, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $total = 0;
        foreach ($pages as $idx => $content) {
            $rowsOnPage = \substr_count($content, '(value) Tj');
            $this->assertGreaterThan(0, $rowsOnPage);
            // The frame of the nested table is one ring of two rectangles on each page.
            // Each cell fills its sides in one path, one rectangle for each inner edge:
            // the right side of the first cell and the bottom of both cells, plus the top
            // of the first row continued on the second page; the top and bottom edges of
            // the table belong to the frame, so the last cell paints nothing.
            $first = $idx === 0;
            $last = $idx === \array_key_last($pages);
            $this->assertSame(1, \substr_count($content, "f*\n"));
            $this->assertSame((2 * $rowsOnPage) - ($last ? 1 : 0), \substr_count($content, "\nf\n"));
            $this->assertSame(
                2 + (3 * $rowsOnPage) + ($first ? 0 : 2) - ($last ? 2 : 0),
                \substr_count($content, " re\n"),
            );
            $total += $rowsOnPage;
        }

        $this->assertSame(80, $total);
    }

    /** @throws \Throwable */
    public function testNestedTableSpanningCellInASplitRowContinuesOnEachPage(): void
    {
        $pdf = $this->getDocument();
        $rows = '<tr><td rowspan="70">SPAN</td><td>r1</td></tr>';
        for ($idx = 2; $idx <= 80; ++$idx) {
            $rows .= '<tr>' . ($idx > 70 ? '<td>x</td>' : '') . '<td>r' . $idx . '</td></tr>';
        }

        $pdf->addHTMLCell($this->getNestedTable($rows), 15, 20, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $this->assertStringContainsString('(SPAN) Tj', $pages[0] ?? '');
        $this->assertStringNotContainsString('(SPAN) Tj', $pages[1] ?? '');
        $texts = $this->getPageTexts($pdf);
        foreach ($pages as $idx => $content) {
            $cells = \count(\array_filter(
                $texts[$idx] ?? [],
                static fn(string $text): bool => \preg_match('/^(r\d+|x)$/', $text) === 1,
            ));
            // The frame of the nested table is one ring on each page; the cells and
            // the part of the spanning cell fill their inner sides.
            $this->assertGreaterThan(0, $cells);
            $this->assertSame(1, \substr_count($content, "f*\n"));
            $this->assertGreaterThanOrEqual($cells, \substr_count($content, "\nf\n"));
        }
    }

    /**
     * Returns a bordered table with one row of words in the given element.
     *
     * @param non-negative-int $num Number of words.
     */
    private function getLargeTextRow(string $open, string $close, int $num = 600): string
    {
        return (
            '<table border="1" cellpadding="2"><tr>'
            . $open
            . \implode(' ', \array_fill(0, $num, 'word'))
            . $close
            . '</tr></table>'
        );
    }

    /**
     * Returns the number of words written on each page.
     *
     * @return list<int>
     */
    private function getWordsPerPage(\Com\Tecnick\Pdf\Tcpdf $pdf): array
    {
        $out = [];
        foreach ($this->getPageContents($pdf) as $content) {
            $out[] = \substr_count($content, 'word');
        }

        return $out;
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: non-negative-int, 3: float}>
     */
    public static function splitRowNearThePageBottomProvider(): array
    {
        $span = ['<td><span style="font-size:20pt">', '</span></td>', 600];

        return [
            'larger text at 280' => [...$span, 280.0],
            'larger text at 288' => [...$span, 288.0],
            'orphans 3 at 285' => ['<td style="orphans:3">', '</td>', 3000, 285.0],
            'list item at 280' => ['<td><ul><li style="font-size:20pt">', '</li></ul></td>', 600, 280.0],
        ];
    }

    /**
     * @param non-negative-int $num Number of words.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('splitRowNearThePageBottomProvider')]
    public function testSplitRowWithoutRoomForItsFirstLinesMovesToTheNextPage(
        string $open,
        string $close,
        int $num,
        float $posy,
    ): void {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell($this->getLargeTextRow($open, $close, $num), 15, $posy, 180);

        $words = $this->getWordsPerPage($pdf);
        $this->assertGreaterThan(2, \count($words));
        $this->assertSame(0, $words[0] ?? -1);
        $this->assertSame($num, \array_sum($words));
    }

    /** @throws \Throwable */
    public function testSplitRowWithLargerTextAfterTheFirstWordStartsInPlace(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell($this->getLargeTextRow('<td>a <span style="font-size:20pt">', '</span></td>'), 15, 280, 180);

        $words = $this->getWordsPerPage($pdf);
        $this->assertGreaterThan(2, \count($words));
        $this->assertSame(600, \array_sum($words));
    }

    /** @throws \Throwable */
    public function testGetHTMLCellWithAParagraphTallerThanThePageEnds(): void
    {
        $pdf = $this->getDocument();
        $words = \implode(' ', \array_fill(0, 600, 'word'));

        $out = $pdf->getHTMLCell('<p>x</p><p style="font-size:20pt">' . $words . '</p>', 15, 20, 180);

        $this->assertSame(600, \substr_count($out, 'word'));
        $this->assertCount(1, $this->getPageContents($pdf));
    }

    /**
     * Returns a table of four columns with the given number of rows.
     */
    private function getTableRows(int $num): string
    {
        $html = '<table border="1" cellpadding="2">';
        for ($idx = 1; $idx <= $num; ++$idx) {
            $html .=
                '<tr><td class="c1">Row ' . $idx . '</td><td>Lorem ipsum</td><td>dolor sit amet</td><td>1,00</td></tr>';
        }

        return $html . '</table>';
    }

    /**
     * Returns a stylesheet of 41 rules.
     */
    private function getStylesheet(): string
    {
        $css = '<style>';
        for ($idx = 0; $idx < 40; ++$idx) {
            $css .= '.c' . $idx . ' { color: #123456; font-weight: bold; padding: 1px 2px; } ';
        }

        return $css . 'td { border: 1px solid #000; }</style>';
    }

    /**
     * Returns a test object with helvetica 10 and one page.
     *
     * @throws \Throwable
     */
    private function getTestableDocument(): TestableHTML
    {
        $obj = new TestableHTML();
        $font = $obj->font->insert($obj->pon, 'helvetica', '', 10);
        $obj->addPage();
        $obj->page->addContent($font['out']);

        return $obj;
    }

    /**
     * Returns the memory used by the stored DOM of the given HTML.
     *
     * @throws \Throwable
     */
    private function getStoredDomMemory(TestableHTML $obj, string $html, int &$count): int
    {
        \gc_collect_cycles();
        $before = \memory_get_usage();
        $dom = $obj->exposeGetHTMLStoredDOM($html);
        $used = \memory_get_usage() - $before;
        $count = \count($dom);

        return $used;
    }

    /** @throws \Throwable */
    public function testTableDomDoesNotKeepCopiesOfRepeatedValues(): void
    {
        $count = 0;
        $used = $this->getStoredDomMemory($this->getTestableDocument(), $this->getTableRows(200), $count);

        // 14 nodes per row (no injected node per cell) and the document nodes.
        $this->assertSame(2807, $count);
        // About 19 KB per row of four cells; a full style copy on text or closing-tag
        // nodes, a copy of the repeated arrays of every cell, or an injected node per
        // cell exceeds the bound.
        $this->assertLessThan(200 * 22 * 1024, $used);
    }

    /** @throws \Throwable */
    public function testTableDomWithStylesheetDoesNotKeepCopiesOfRepeatedValues(): void
    {
        $count = 0;
        $used = $this->getStoredDomMemory(
            $this->getTestableDocument(),
            $this->getStylesheet() . $this->getTableRows(200),
            $count,
        );

        // The cells keep neither a copy of the stylesheet nor of their computed style arrays.
        $this->assertLessThan(200 * 22 * 1024, $used);
    }

    /** @throws \Throwable */
    public function testTableCellContentHoldsTheCellHtmlOnly(): void
    {
        $obj = $this->getTestableDocument();
        $html = $this->getStylesheet() . '<table><tr><td class="c1">a <b>b</b></td><td></td><td>c</tr></table>';
        $dom = $obj->exposeGetHTMLStoredDOM($html);

        $contents = [];
        foreach (\array_keys($dom) as $key) {
            $node = $obj->exposeGetHTMLDOMNode($dom, $key);
            if ($node === null || !$node['opening'] || $node['value'] !== 'td') {
                continue;
            }

            $contents[] = $node['content'];
        }

        // A closed cell ends with its end tag; the unclosed cell has no content.
        $this->assertSame(['a <b>b</b></td>', '</td>', ''], $contents);
    }

    /** @throws \Throwable */
    public function testTextAndClosingTagNodesAreStoredSlim(): void
    {
        $obj = new TestableHTML();
        $dom = $obj->exposeGetHTMLStoredDOM('<p style="color:red">a <b>b</b></p>');

        $text = 0;
        $closing = 0;
        foreach ($dom as $node) {
            if ($node['tag'] && $node['opening']) {
                $this->assertArrayNotHasKey('slim', $node);
                continue;
            }

            if (!isset($node['slim'])) {
                continue;
            }

            if ($node['tag']) {
                ++$closing;
                $this->assertArrayHasKey('stylesrc', $node);
                continue;
            }

            ++$text;
            $this->assertSame(['slim', 'tag', 'opening', 'value', 'parent', 'elkey'], \array_keys($node));
        }

        $this->assertSame(2, $text);
        $this->assertGreaterThanOrEqual(2, $closing);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function slimDomHtmlProvider(): array
    {
        $body =
            '<div style="text-align:center;color:#336699;line-height:14pt">A <b>bold <i>both</i></b> and '
            . '<span style="font-size:14pt;text-transform:uppercase">big</span> text<br/>'
            . '<ul><li>one</li><li>two <ol><li>n1</li></ol></li></ul><p dir="rtl">שלום <b>עולם</b></p>'
            . '<table border="1"><caption>cap <b>x</b></caption><thead><tr><th>H</th></tr></thead>'
            . '<tr><td style="white-space:nowrap">a b</td></tr></table>'
            . '<blockquote>q</blockquote><h1>T</h1><pre>x  y</pre><font color="red" size="2">f</font>'
            . '<p style="white-space:pre-line">l1'
            . "\n"
            . 'l2</p></div>';

        return [
            'no stylesheet' => [$body],
            'stylesheet' => [
                '<style>p { color: red; } .x b { font-size: 9pt; } li:last-child { font-style: italic; } '
                    . 'td { word-break: break-all; }</style>'
                    . $body
                    . '<p class="x">p <b>b</b> <span dir="rtl">r</span></p>',
            ],
        ];
    }

    /** @throws \Throwable */
    #[\PHPUnit\Framework\Attributes\DataProvider('slimDomHtmlProvider')]
    public function testSlimDomNodesHaveTheStyleOfFullNodes(string $html): void
    {
        $obj = $this->getTestableDocument();
        $full = $obj->exposeGetHTMLStoredDOM($html, false);
        $slim = $obj->exposeGetHTMLStoredDOM($html);

        $this->assertSame(\array_keys($full), \array_keys($slim));
        $numslim = 0;
        foreach ($full as $key => $node) {
            if (isset($slim[$key]['slim'])) {
                ++$numslim;
            }

            $view = $obj->exposeGetHTMLDOMNode($slim, $key);
            $this->assertNotNull($view);
            \ksort($node);
            \ksort($view);
            $this->assertSame($node, $view, 'DOM node ' . $key);
        }

        $this->assertGreaterThan(40, $numslim);
    }

    /**
     * Renders the text node of a preformatted block split at its line break.
     *
     * @return array{out: string, before: mixed, after: mixed}
     *
     * @throws \Throwable
     */
    private function renderSplitTextNode(bool $slim): array
    {
        $obj = $this->getTestableDocument();
        $obj->exposeInitHTMLCellContext(0, 0, 150, 60);
        $dom = $obj->exposeGetHTMLStoredDOM('<pre>one' . "\n" . 'two</pre>', $slim);

        $key = -1;
        foreach ($dom as $idx => $node) {
            if ($node['tag']) {
                continue;
            }

            $key = $idx;
        }

        $tpx = 0.0;
        $tpy = 0.0;
        $tpw = 150.0;
        $tph = 60.0;
        $result = $obj->exposeParseHTMLTextInDom($dom, $key, $tpx, $tpy, $tpw, $tph);

        return ['out' => $result['out'], 'before' => $dom[$key] ?? null, 'after' => $result['dom'][$key] ?? null];
    }

    /** @throws \Throwable */
    public function testSplitTextNodeStaysSlim(): void
    {
        $full = $this->renderSplitTextNode(false);
        $slim = $this->renderSplitTextNode(true);

        $this->assertStringContainsString('(two) Tj', $slim['out']);
        $this->assertSame($full['out'], $slim['out']);
        $this->assertIsArray($slim['before']);
        $this->assertArrayHasKey('slim', $slim['before']);
        $this->assertSame($slim['before'], $slim['after']);
    }

    /** @throws \Throwable */
    public function testRenderingKeepsTheInheritedPropertiesOfOpeningNodes(): void
    {
        $obj = new TestableHTMLDOMProbe();
        $font = $obj->font->insert($obj->pon, 'helvetica', '', 10);
        $obj->addPage();
        $obj->page->addContent($font['out']);
        $html =
            '<p>a <span color="#ff0000" bgcolor="#00ff00">red</span></p><table border="1">'
            . '<tr><th>h</th><td style="font-weight:bold">b</td></tr></table><ul><li>i</li></ul>'
            . '<div style="display:inline-block;width:20mm">ib</div>';
        $obj->addHTMLCell($html, 10, 10, 100);

        $snapshots = $obj->exposeInheritedSnapshots();
        $this->assertNotEmpty($snapshots);
        foreach ($snapshots as $snapshot) {
            $this->assertNotEmpty($snapshot['before']);
            $this->assertSame($snapshot['before'], $snapshot['after']);
        }
    }

    /**
     * Renders the table at each start position from 40 mm above the page bottom down
     * to the bottom, and checks every page of each document: a header row is drawn at
     * most once, and never without a body row after it.
     *
     * @param list<string> $heads Text of the header cells.
     *
     * @throws \Throwable
     */
    private function assertTableHeadDrawnOncePerPage(string $table, array $heads, string $mode = ''): void
    {
        for ($offset = 40.0; $offset > 0.0; $offset -= 0.5) {
            $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false, $mode);
            /** @var int $pon */
            $pon = $this->getObjectProperty($pdf, 'pon');
            $font = $pdf->font->insert($pon, 'helvetica', '', 10);
            $pdf->addPage();
            $pdf->page->addContent($font['out']);
            $region = $pdf->page->getRegion();
            $pdf->addHTMLCell($table, 10, $region['RY'] + $region['RH'] - $offset, 100);

            foreach ($this->getPageContents($pdf) as $pidx => $content) {
                foreach ($heads as $head) {
                    $count = \substr_count($content, '(' . $head . ')');
                    $this->assertLessThanOrEqual(1, $count, $head . ' at offset ' . $offset . ' page ' . $pidx);
                    if ($count === 1) {
                        $this->assertTrue(
                            $this->hasTextAfter($content, $head, $heads),
                            $head . ' without a body row at offset ' . $offset . ' page ' . $pidx,
                        );
                    }
                }
            }
        }
    }

    /**
     * Returns true when a text other than the given ones is shown after $text.
     *
     * @param list<string> $skip Texts to skip.
     */
    private function hasTextAfter(string $content, string $text, array $skip): bool
    {
        $matches = [];
        \preg_match_all('/\\(((?:\\\\.|[^\\\\)])*)\\) Tj/', $content, $matches);
        $texts = [];
        foreach ($matches[1] ?? [] as $match) {
            $texts[] = \trim($match);
        }

        $pos = \array_search($text, $texts, true);
        if (!\is_int($pos)) {
            return false;
        }

        foreach (\array_slice($texts, $pos + 1) as $next) {
            if ($next !== '' && !\in_array($next, $skip, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the body rows of the table head cases.
     */
    private function getTableHeadBodyRows(int $num = 6): string
    {
        $rows = '';
        for ($idx = 1; $idx <= $num; ++$idx) {
            $rows .= '<tr><td>r' . $idx . '</td><td>t' . $idx . '</td></tr>';
        }

        return $rows;
    }

    /**
     * @throws \Throwable
     */
    public function testTableHeadMovesOnceWithTheFirstBodyRow(): void
    {
        $this->assertTableHeadDrawnOncePerPage('<table border="1" cellpadding="3"><thead><tr><th>A</th><th>B</th></tr></thead><tbody>'
        . $this->getTableHeadBodyRows()
        . '</tbody></table>', ['A']);
    }

    /**
     * @throws \Throwable
     */
    public function testTableHeadOfTwoRowsMovesTogether(): void
    {
        $this->assertTableHeadDrawnOncePerPage('<table border="1" cellpadding="2"><thead><tr><th>A</th><th>B</th></tr>'
        . '<tr><th>H2</th><th>H3</th></tr></thead><tbody>'
        . $this->getTableHeadBodyRows()
        . '</tbody></table>', ['A', 'H2']);
    }

    /**
     * @throws \Throwable
     */
    public function testTableHeadMovesOnceInTaggedMode(): void
    {
        $this->assertTableHeadDrawnOncePerPage(
            '<table border="1" cellpadding="3"><thead><tr><th>A</th><th>B</th></tr></thead><tbody>'
            . $this->getTableHeadBodyRows()
            . '</tbody></table>',
            ['A'],
            'pdfua',
        );
    }

    /**
     * The first body row taller than the page splits under the head without a loop.
     *
     * @throws \Throwable
     */
    public function testTableHeadWithFirstBodyRowTallerThanThePage(): void
    {
        $this->assertTableHeadDrawnOncePerPage(
            '<table border="1"><thead><tr><th>A</th></tr></thead><tbody><tr><td>r1<br />'
            . $this->getNumberedLines(90)
            . '</td></tr></tbody></table>',
            ['A'],
        );
    }

    /**
     * A header row with a page break before it is drawn once on the new page.
     *
     * @throws \Throwable
     */
    public function testTableHeadRowWithPageBreakIsDrawnOnce(): void
    {
        $pdf = $this->getDocument();
        $pdf->addHTMLCell(
            '<p>Intro</p><table border="1"><thead><tr pagebreak="true"><th>A</th></tr></thead><tbody>'
            . $this->getTableHeadBodyRows(2)
            . '</tbody></table>',
            10,
            20,
            100,
        );

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $this->assertStringNotContainsString('(A)', $pages[0] ?? '');
        $this->assertSame(1, \substr_count($pages[1] ?? '', '(A)'));
    }

    /**
     * Renders a table with a caption at each start position from 40 mm above the page
     * bottom down to the bottom, and checks that the caption is drawn once, inside the
     * page, on a page that also holds a body row.
     *
     * @throws \Throwable
     */
    private function assertTableCaptionKeptWithRows(string $side): void
    {
        for ($offset = 40.0; $offset > 0.0; $offset -= 0.5) {
            $pdf = $this->getDocument();
            $region = $pdf->page->getRegion();
            $pdf->addHTMLCell(
                '<table border="1" cellpadding="3"><caption style="caption-side:'
                . $side
                . '">Cap</caption><thead><tr><th>A</th><th>B</th></tr></thead><tbody>'
                . $this->getTableHeadBodyRows(2)
                . '</tbody></table>',
                10,
                $region['RY'] + $region['RH'] - $offset,
                100,
            );

            $found = 0;
            foreach ($this->getPageContents($pdf) as $pidx => $content) {
                $texts = $this->getTextOrdinates($content);
                $names = \array_map(static fn(array $text): string => $text[0], $texts);
                $pos = \array_search('Cap', $names, true);
                if (!\is_int($pos)) {
                    continue;
                }

                ++$found;
                $where = $side . ' caption at offset ' . $offset . ' page ' . $pidx;
                $this->assertGreaterThan(0.0, $this->getTextAt($texts, $pos)[1], $where . ' below the page');
                $this->assertNotSame([], \preg_grep('/^r[0-9]+$/', $names), $where . ' without a body row');
            }

            $this->assertSame(1, $found, $side . ' caption count at offset ' . $offset);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testTableTopCaptionMovesWithTheFirstRows(): void
    {
        $this->assertTableCaptionKeptWithRows('top');
    }

    /**
     * @throws \Throwable
     */
    public function testTableBottomCaptionMovesWithTheLastRow(): void
    {
        $this->assertTableCaptionKeptWithRows('bottom');
    }

    /**
     * Returns the abscissa and ordinate (points) of the first text shown with Td that
     * equals $text, or null.
     *
     * @return array{0: float, 1: float}|null
     */
    private function getTextPosition(string $content, string $text): ?array
    {
        $matches = [];
        \preg_match_all('/ ([-0-9.]+) ([-0-9.]+) Td \(((?:\\\\.|[^\\\\)])*)\) Tj/', $content, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            if (($match[3] ?? '') === $text) {
                return [\floatval($match[1] ?? 0.0), \floatval($match[2] ?? 0.0)];
            }
        }

        return null;
    }

    /**
     * Renders a 60-row table with the given head and table attributes, and checks that the
     * head repeated on the second page has the abscissae of the head on the first page and
     * the same distance to the first body row below it.
     *
     * @throws \Throwable
     */
    private function assertRepeatedHeadMatchesTheFirst(string $tableattr, string $headrow): void
    {
        $rows = '';
        for ($idx = 1; $idx <= 60; ++$idx) {
            $rows .= '<tr><td>Item ' . $idx . '</td><td>Desc ' . $idx . '</td><td>' . $idx . '.00</td></tr>';
        }

        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        /** @var int $pon */
        $pon = $this->getObjectProperty($pdf, 'pon');
        $font = $pdf->font->insert($pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);
        $pdf->addHTMLCell(
            '<table ' . $tableattr . '><thead>' . $headrow . '</thead><tbody>' . $rows . '</tbody></table>',
            15,
            20,
            180,
        );

        $first = $this->getPageContent($pdf, 0);
        $second = $this->getPageContent($pdf, 1);
        $matches = [];
        $this->assertSame(1, \preg_match('/\(Item ([0-9]+)\) Tj(?![\s\S]*\(Item [0-9]+\) Tj)/', $first, $matches));
        $nextrow = 'Item ' . ((int) ($matches[1] ?? 0) + 1);

        foreach (['Item', 'Description', 'Price'] as $head) {
            $one = $this->getTextPosition($first, $head);
            $two = $this->getTextPosition($second, $head);
            $this->assertNotNull($one, $head);
            $this->assertNotNull($two, $head . ' repeated');
            $this->assertEqualsWithDelta($one[0], $two[0], 0.01, $head . ' abscissa');
        }

        $headfirst = $this->getTextPosition($first, 'Item');
        $rowfirst = $this->getTextPosition($first, 'Item 1');
        $headsecond = $this->getTextPosition($second, 'Item');
        $rowsecond = $this->getTextPosition($second, $nextrow);
        $this->assertNotNull($headfirst);
        $this->assertNotNull($rowfirst);
        $this->assertNotNull($headsecond);
        $this->assertNotNull($rowsecond, $nextrow);
        $this->assertEqualsWithDelta(
            $headfirst[1] - $rowfirst[1],
            $headsecond[1] - $rowsecond[1],
            0.01,
            'distance between the head and the first body row',
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRepeatedHeadKeepsTheColumnsOfPercentWidthHeadCells(): void
    {
        $this->assertRepeatedHeadMatchesTheFirst(
            'border="1" cellpadding="4"',
            '<tr><th style="width: 25%">Item</th><th>Description</th><th width="15%">Price</th></tr>',
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRepeatedHeadOfATableWithMarginsTouchesTheBody(): void
    {
        $this->assertRepeatedHeadMatchesTheFirst(
            'border="1" cellpadding="4" style="margin: 20px 40px"',
            '<tr><th>Item</th><th>Description</th><th>Price</th></tr>',
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRepeatedHeadOfAPaddedTableKeepsItsColumns(): void
    {
        $this->assertRepeatedHeadMatchesTheFirst(
            'border="1" cellpadding="4" style="padding: 10px; border: 2px solid red"',
            '<tr><th style="width: 25%">Item</th><th>Description</th><th>Price</th></tr>',
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRepeatedHeadOfAPercentWidthTableKeepsItsColumns(): void
    {
        $this->assertRepeatedHeadMatchesTheFirst(
            'border="1" cellpadding="4" cellspacing="3" style="width: 80%"',
            '<tr><th style="width: 25%">Item</th><th>Description</th><th style="width: 15%">Price</th></tr>',
        );
    }

    /**
     * Returns a table with a row of two cells followed by a second row.
     */
    private static function getBreakTable(string $left, string $right, string $attr = ''): string
    {
        return (
            '<table width="100%"'
            . $attr
            . '><tr><td width="40%">'
            . $left
            . '</td><td width="60%">'
            . $right
            . '</td></tr><tr><td>AFTER</td><td>END</td></tr></table>'
        );
    }

    /**
     * Returns table rows of one cell with numbered texts.
     */
    private static function getNumberedRows(string $prefix, int $num): string
    {
        $rows = '';
        for ($idx = 1; $idx <= $num; ++$idx) {
            $rows .= '<tr><td>' . $prefix . $idx . '</td></tr>';
        }

        return $rows;
    }

    /**
     * Returns the numbered texts from start to end.
     *
     * @return list<string>
     */
    private static function getTextRange(string $prefix, int $start, int $end): array
    {
        return \array_map(static fn(int $idx): string => $prefix . $idx, \range($start, $end));
    }

    /**
     * Asserts the texts of each page, in any order, each inside the page area.
     *
     * @param list<list<string>> $expected
     */
    private function assertPageTexts(array $expected, \Com\Tecnick\Pdf\Tcpdf $pdf): void
    {
        $pages = $this->getPageTexts($pdf);
        foreach ($pages as $idx => $texts) {
            \sort($texts);
            $pages[$idx] = $texts;
        }

        foreach ($expected as $idx => $texts) {
            \sort($texts);
            $expected[$idx] = $texts;
        }

        $this->assertSame($expected, $pages);
        foreach ($this->getPageContents($pdf) as $content) {
            foreach ($this->getTextOrdinates($content) as $line) {
                $this->assertGreaterThan(0.0, $line[1]);
                $this->assertLessThan(841.89, $line[1]);
            }
        }
    }

    /**
     * @return array<string, array{0: string, 1: list<list<string>>}>
     */
    public static function rowBreakProvider(): array
    {
        $brk = 'X1<br pagebreak="true" />X2';
        $split = [['LEFT', 'X1'], ['X2', 'AFTER', 'END']];
        $nested = static fn(string $cell): string => (
            '<table width="100%"><tr><td width="40%">NEST</td><td width="60%">' . $cell . '</td></tr></table>'
        );
        $spanned = static fn(string $cell): string => (
            '<table width="100%"><tr><td width="20%" rowspan="2">SPAN</td><td width="30%">LEFT</td><td width="50%">'
            . $cell
            . '</td></tr><tr><td>S2</td><td>S3</td></tr></table>'
        );
        $lines = \implode('<br />', self::getTextRange('R', 1, 80));
        $first = ['LEFT', ...self::getTextRange('R', 1, 67)];
        $rest = self::getTextRange('R', 68, 80);

        return [
            'br' => [self::getBreakTable('LEFT', $brk), $split],
            'page-break-before' => [
                self::getBreakTable('LEFT', 'X1<div style="page-break-before:always">X2</div>'),
                $split,
            ],
            'break after an empty element' => [
                self::getBreakTable('LEFT', 'X1<br pagebreakafter="true" />X2'),
                $split,
            ],
            'tcpdf tag' => [self::getBreakTable('LEFT', 'X1<tcpdf method="AddPage" />X2'), $split],
            'right side' => [
                self::getBreakTable('LEFT', 'X1<div style="page-break-before:right">X2</div>'),
                [['LEFT', 'X1'], [], ['X2', 'AFTER', 'END']],
            ],
            'left side' => [self::getBreakTable('LEFT', 'X1<div style="page-break-before:left">X2</div>'), $split],
            'named page' => [self::getBreakTable('LEFT', 'X1<div style="page:other">X2</div>'), $split],
            'before any content' => [
                self::getBreakTable('LEFT', '<div style="page-break-before:always">X2</div>'),
                [['LEFT'], ['X2', 'AFTER', 'END']],
            ],
            'in the first cell' => [
                self::getBreakTable('X1<br pagebreak="true" />X2', 'RIGHT'),
                [['X1', 'RIGHT'], ['X2', 'AFTER', 'END']],
            ],
            'in both cells' => [
                self::getBreakTable('A1<br pagebreak="true" />A2', $brk),
                [['A1', 'X1'], ['A2', 'X2', 'AFTER', 'END']],
            ],
            'in the middle cell' => [
                '<table width="100%"><tr><td>LEFT</td><td>' . $brk . '</td><td>THIRD</td></tr></table>',
                [['LEFT', 'X1', 'THIRD'], ['X2']],
            ],
            'twice in a cell' => [
                self::getBreakTable('LEFT', $brk . '<br pagebreak="true" />X3'),
                [['LEFT', 'X1'], ['X2'], ['X3', 'AFTER', 'END']],
            ],
            'after more than a page of text' => [
                self::getBreakTable('LEFT', $lines . '<br pagebreak="true" />X2'),
                [$first, $rest, ['X2', 'AFTER', 'END']],
            ],
            'on a cell' => [
                '<table width="100%"><tr><td>LEFT</td><td style="page-break-before:always">X2</td></tr></table>',
                [['LEFT'], ['X2']],
            ],
            'beside a spanning cell' => [
                $spanned($brk),
                [
                    ['SPAN', 'LEFT', 'X1'],
                    ['X2',   'S2',   'S3'],
                ],
            ],
            'before a spanning cell' => [
                '<table width="100%"><tr><td>'
                    . $brk
                    . '</td><td rowspan="2">SPAN</td></tr><tr><td>S2</td></tr></table>',
                [['X1'], ['X2', 'SPAN', 'S2']],
            ],
            'in a spanning cell' => [
                '<table width="100%"><tr><td>LEFT</td><td rowspan="2">'
                    . $brk
                    . '</td></tr><tr><td>S2</td></tr></table>',
                [['LEFT', 'X1'], ['X2', 'S2']],
            ],
            'nested rows beside a spanning cell' => [
                $spanned('<table width="100%">' . self::getNumberedRows('N', 90) . '</table>'),
                [
                    [],
                    ['SPAN', 'LEFT', ...self::getTextRange('N', 1, 72)],
                    [...self::getTextRange('N', 73, 90), 'S2', 'S3'],
                ],
            ],
            'in a nested table' => [
                self::getBreakTable('LEFT', $nested($brk) . 'TAIL'),
                [['LEFT', 'NEST', 'X1'], ['X2', 'TAIL', 'AFTER', 'END']],
            ],
            'on a nested row' => [
                self::getBreakTable(
                    'LEFT',
                    '<table width="100%"><tr><td>N1</td></tr><tr style="page-break-before:always"><td>N2</td></tr></table>',
                ),
                [['LEFT', 'N1'], ['N2', 'AFTER', 'END']],
            ],
            'in a nested table of a split row' => [
                self::getBreakTable('LEFT', $lines . $nested($brk) . 'TAIL'),
                [$first, [...$rest, 'NEST', 'X1'], ['X2', 'TAIL', 'AFTER', 'END']],
            ],
            'nested tables of two levels in a split row' => [
                self::getBreakTable(
                    'LEFT',
                    $lines . $nested('<table width="100%">' . self::getNumberedRows('N', 90) . '</table>') . 'TAIL',
                ),
                [
                    $first,
                    $rest,
                    ['NEST', ...self::getTextRange('N', 1, 72)],
                    [...self::getTextRange('N', 73, 90), 'TAIL', 'AFTER', 'END'],
                ],
            ],
            'nested tables of three levels in a split row' => [
                self::getBreakTable(
                    'LEFT',
                    $lines
                    . $nested($nested('<table width="100%">' . self::getNumberedRows('N', 90) . '</table>'))
                    . 'TAIL',
                ),
                [
                    $first,
                    $rest,
                    ['NEST', 'NEST', ...self::getTextRange('N', 1, 72)],
                    [...self::getTextRange('N', 73, 90), 'TAIL', 'AFTER', 'END'],
                ],
            ],
        ];
    }

    /**
     * @param list<list<string>> $expected
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('rowBreakProvider')]
    public function testBreakInAnOpenRowKeepsItsCells(string $html, array $expected): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell($html, 15, 20, 180);

        $this->assertPageTexts($expected, $pdf);
    }

    /**
     * @return array<string, array{0: float, 1: int}>
     */
    public static function splitRowStartProvider(): array
    {
        return ['top' => [15.0, 69], 'middle' => [150.0, 36], 'bottom' => [250.0, 11]];
    }

    /** @throws \Throwable */
    #[\PHPUnit\Framework\Attributes\DataProvider('splitRowStartProvider')]
    public function testShortCellBesideACellTallerThanAPage(float $posy, int $lines): void
    {
        $pdf = $this->getDocument();
        $html = self::getBreakTable('LEFT', \implode('<br />', self::getTextRange('R', 1, 80)));

        $pdf->addHTMLCell($html, 15, $posy, 180);

        $this->assertPageTexts(
            [
                ['LEFT', ...self::getTextRange('R', 1, $lines)],
                [...self::getTextRange('R', $lines + 1, 80), 'AFTER', 'END'],
            ],
            $pdf,
        );
    }

    /** @throws \Throwable */
    public function testRowWithARequestedBreakRepeatsTheTableHead(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table width="100%" cellspacing="4"><thead><tr><th>H1</th><th>H2</th></tr></thead>'
            . '<tr><td>LEFT</td><td>X1<br pagebreak="true" />X2</td></tr><tr><td>AFTER</td><td>END</td></tr></table>',
            15,
            20,
            180,
        );

        $this->assertPageTexts([['H1', 'H2', 'LEFT', 'X1'], ['H1', 'H2', 'X2', 'AFTER', 'END']], $pdf);
        $lines = \array_column($this->getTextOrdinates($this->getPageContent($pdf, 1)), 1, 0);
        $this->assertGreaterThan($lines['X2'] ?? 0.0, $lines['H1'] ?? 0.0);
        $this->assertGreaterThan($lines['AFTER'] ?? 0.0, $lines['X2'] ?? 0.0);
    }

    /** @throws \Throwable */
    public function testNestedTableHeadIsRepeatedBesideASpanningCell(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            '<table width="100%"><tr><td width="20%" rowspan="2">SPAN</td><td width="30%">LEFT</td>'
            . '<td width="50%" style="background-color:#ffeecc">'
            . '<table width="100%"><thead><tr><th>HEAD</th></tr></thead>'
            . self::getNumberedRows('N', 90)
            . '</table></td></tr><tr><td>S2</td><td>S3</td></tr></table>',
            15,
            20,
            180,
        );

        $this->assertPageTexts(
            [
                [],
                ['SPAN', 'LEFT', 'HEAD', ...self::getTextRange('N', 1, 71)],
                ['HEAD', ...self::getTextRange('N', 72, 90), 'S2', 'S3'],
            ],
            $pdf,
        );
        // The background of the cell is painted before the repeated head.
        $content = $this->getPageContent($pdf, 2);
        $this->assertLessThan(\strpos($content, '(HEAD)'), \strpos($content, '1.000000 0.933333 0.800000 rg'));
    }

    /** @throws \Throwable */
    public function testBreakInAnOpenRowMovesToTheNextColumn(): void
    {
        foreach (['', ' rowspan="2"'] as $attr) {
            $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
            /** @var int $pon */
            $pon = $this->getObjectProperty($pdf, 'pon');
            $font = $pdf->font->insert($pon, 'helvetica', '', 10);
            $pdf->addPage(['columns' => 2]);
            $pdf->page->addContent($font['out']);

            $pdf->addHTMLCell(
                '<table width="100%"><tr><td'
                . $attr
                . '>LEFT</td><td>X1<br pagebreak="true" />X2</td></tr>'
                . '<tr>'
                . ($attr === '' ? '<td>S1</td>' : '')
                . '<td>S2</td></tr><tr><td>A1</td><td>A2</td></tr></table>'
                . '<p>TAIL</p>',
                0,
                20,
                100,
            );

            $matches = [];
            \preg_match_all('/ ([-0-9.]+) [-0-9.]+ Td \(([A-Z0-9]+) ?\) Tj/', $this->getPageContent($pdf, 0), $matches);
            $posx = \array_map(floatval(...), \array_combine($matches[2] ?? [], $matches[1] ?? []));
            // The second column of the page starts at half of its width.
            $shift = 595.276 / 2;
            $this->assertCount(1, $pdf->page->getPages());
            $this->assertEqualsWithDelta(($posx['X1'] ?? 0.0) + $shift, $posx['X2'] ?? 0.0, 0.1);
            $this->assertEqualsWithDelta(($posx['X1'] ?? 0.0) + $shift, $posx['S2'] ?? 0.0, 0.1);
            $this->assertEqualsWithDelta(($posx['X1'] ?? 0.0) + $shift, $posx['A2'] ?? 0.0, 0.1);
            $this->assertEqualsWithDelta(($posx['LEFT'] ?? 0.0) + $shift, $posx['A1'] ?? 0.0, 0.1);
            $this->assertEqualsWithDelta(($posx['LEFT'] ?? 0.0) + $shift, $posx['TAIL'] ?? 0.0, 0.1);
        }
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function rowBreakPaintProvider(): array
    {
        $cells = '<td style="background-color:#ffeecc">LEFT</td><td style="background-color:#ccddff">%s</td>';
        $brk = 'X1<br pagebreak="true" />X2';

        return [
            'separate' => ['<tr>' . $cells . '</tr>', $brk],
            'spanning' => ['<tr><td rowspan="2">SPAN</td>' . $cells . '</tr><tr><td>S2</td><td>S3</td></tr>', $brk],
            'nested' => [
                '<tr>' . $cells . '</tr>',
                '<table border="1"><tr><td>N1</td><td>' . $brk . '</td></tr></table>',
            ],
        ];
    }

    /** @throws \Throwable */
    #[\PHPUnit\Framework\Attributes\DataProvider('rowBreakPaintProvider')]
    public function testBreakInAnOpenRowPaintsTheCellsOnBothPages(string $rows, string $cell): void
    {
        foreach (['separate', 'collapse'] as $model) {
            $pdf = $this->getDocument();
            $row = \sprintf($rows, $cell);
            $html =
                '<div style="background-color:#ddeedd"><table width="100%" border="1" style="border-collapse:'
                . $model
                . '">'
                . $row
                . '</table></div>';

            $pdf->addHTMLCell($html, 15, 20, 180);

            $pages = $this->getPageContents($pdf);
            $this->assertCount(2, $pages);
            foreach ($pages as $idx => $content) {
                $block = \strpos($content, '0.866667 0.933333 0.866667 rg');
                $left = \strpos($content, '1.000000 0.933333 0.800000 rg');
                $right = \strpos($content, '0.800000 0.866667 1.000000 rg');
                $text = \strpos($content, $idx === 0 ? '(X1' : '(X2');
                $this->assertIsInt($block);
                $this->assertIsInt($left);
                $this->assertIsInt($right);
                $this->assertIsInt($text);
                // The block is painted first, then the cells, then the text of the cell.
                $this->assertLessThan($left, $block);
                $this->assertLessThan($right, $left);
                $this->assertLessThan($text, $right);
                $this->assertSame(\substr_count($content, "q\n") - \substr_count($content, "Q\n"), 0);
            }
        }
    }

    /** @throws \Throwable */
    public function testStyledBlockWithABreakInARowKeepsItsHeight(): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell(
            self::getBreakTable(
                'LEFT',
                '<div style="background-color:#ffeecc"><p>A1</p><p>A2</p><p>A3</p>'
                . '<p style="page-break-before:always">X2</p></div>',
            ),
            15,
            150,
            180,
        );

        $this->assertPageTexts([['LEFT', 'A1', 'A2', 'A3'], ['X2', 'AFTER', 'END']], $pdf);
        $lines = \array_column($this->getTextOrdinates($this->getPageContent($pdf, 1)), 1, 0);
        $this->assertLessThan(60.0, ($lines['X2'] ?? 0.0) - ($lines['AFTER'] ?? 0.0));
    }

    /** @throws \Throwable */
    public function testRowWithAnUnusedBreakKeepsItsVerticalAlignment(): void
    {
        $lines = [];
        foreach (['<p style="page:auto">B1</p>', '<p style="page:other">B1</p>'] as $cell) {
            $pdf = $this->getDocument();
            $pdf->addHTMLCell(
                '<table width="100%"><tr><td valign="middle">LEFT</td><td>'
                . $cell
                . '<p>B2</p><p>B3</p></td></tr></table>',
                15,
                20,
                180,
            );
            $this->assertCount(1, $pdf->page->getPages());
            $lines[] = $this->getPageContent($pdf, 0);
        }

        $this->assertCount(1, \array_unique($lines));
    }

    /** @throws \Throwable */
    public function testLinksOfABrokenRowStayOnTheirPages(): void
    {
        foreach (['', ' rowspan="2"'] as $attr) {
            $pdf = $this->getDocument();
            $pdf->addHTMLCell(
                '<table width="100%"><tr><td'
                . $attr
                . '>LEFT</td><td valign="bottom"><a href="https://tcpdf.org/1">L1</a><br pagebreak="true" />'
                . '<a href="https://tcpdf.org/2">L2</a><br /><a href="https://tcpdf.org/3">L3</a></td><td>C</td></tr>'
                . '<tr><td>A</td><td>B</td></tr></table>',
                15,
                20,
                180,
            );

            $pages = $pdf->page->getPages();
            $this->assertCount(2, $pages);
            $this->assertCount(1, $pages[0]['annotrefs'] ?? []);
            $this->assertCount(2, $pages[1]['annotrefs'] ?? []);
        }
    }

    /** @throws \Throwable */
    public function testBreaksInARowAreIgnoredByGetHTMLCell(): void
    {
        $pdf = $this->getDocument();

        $out = $pdf->getHTMLCell(self::getBreakTable('LEFT', 'X1<br pagebreak="true" />X2'), 15, 20, 180);

        $this->assertCount(1, $pdf->page->getPages());
        $texts = \array_map(static fn(array $line): string => \trim($line[0]), $this->getTextOrdinates($out));
        \sort($texts);
        $this->assertSame(['AFTER', 'END', 'LEFT', 'X1', 'X2'], $texts);
    }

    /** @throws \Throwable */
    public function testBreakInARowWithoutANextPageKeepsTheContentInPlace(): void
    {
        foreach (['', ' rowspan="2"'] as $attr) {
            $pdf = $this->getDocument();
            $pdf->page->enableAutoPageBreak(false);
            $pdf->addHTMLCell(
                '<table width="100%"><tr><td' . $attr . '>LEFT</td><td>X1<br pagebreak="true" />X2</td></tr></table>',
                15,
                20,
                180,
            );

            $this->assertPageTexts([['LEFT', 'X1', 'X2']], $pdf);
        }
    }

    /** @throws \Throwable */
    public function testTaggedBrokenRowIsClosedOnBothPages(): void
    {
        foreach (['', ' rowspan="2"'] as $attr) {
            $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false, 'pdfua1');
            /** @var int $pon */
            $pon = $this->getObjectProperty($pdf, 'pon');
            $font = $pdf->font->insert($pon, 'dejavusans', '', 10);
            $pdf->setTitle('Table');
            $pdf->setLanguage('en-US');
            $pdf->addPage();
            $pdf->page->addContent($font['out']);
            $pdf->addHTMLCell(
                '<table border="1"><tr><td'
                . $attr
                . '>LEFT</td><td>X1<br pagebreak="true" />X2</td></tr>'
                . '<tr>'
                . ($attr === '' ? '<td>S1</td>' : '')
                . '<td>S2</td></tr></table>',
                15,
                20,
                180,
            );

            $pages = $this->getPageContents($pdf);
            $this->assertCount(2, $pages);
            foreach ($pages as $content) {
                $opened = \preg_match_all('/\bB[DM]C\b/', $content);
                $this->assertSame($opened, \preg_match_all('/\bEMC\b/', $content));
                $mcids = [];
                \preg_match_all('/\/MCID (\d+)/', $content, $mcids);
                $ids = $mcids[1] ?? [];
                $this->assertSame(\array_unique($ids), $ids);
                $this->assertGreaterThan(1, \count($ids));
            }

            $this->assertStringStartsWith('%PDF-', $pdf->getOutPDFString());
        }
    }

    /** @throws \Throwable */
    public function testContentAfterARowSplitOverTheColumnsStaysInTheColumn(): void
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        /** @var int $pon */
        $pon = $this->getObjectProperty($pdf, 'pon');
        $font = $pdf->font->insert($pon, 'helvetica', '', 10);
        $pdf->addPage(['columns' => 2]);
        $pdf->page->addContent($font['out']);
        $lines = $this->getLines('R', 80);

        $pdf->addHTMLCell(
            '<table width="100%"><tr><td>'
            . $lines
            . '</td><td>'
            . $lines
            . '</td></tr>'
            . self::getNumberedRows('N', 60)
            . '</table><p>TAIL</p>',
            0,
            20,
            100,
        );

        $matches = [];
        \preg_match_all('/ ([-0-9.]+) [-0-9.]+ Td \((N60|TAIL) ?\) Tj/', $this->getPageContent($pdf, 1), $matches);
        $this->assertSame(['N60', 'TAIL'], $matches[2] ?? []);
        foreach ($matches[1] ?? [] as $posx) {
            $this->assertEqualsWithDelta(0.0, (float) $posx, 0.1);
        }
    }

    /**
     * @return array<string, array{0: string, 1: list<list<string>>}>
     */
    public static function breakAfterProvider(): array
    {
        $after = ' style="page-break-after:always"';
        $before = ' style="page-break-before:always"';
        $head = '<thead><tr><th>HEAD</th></tr></thead>';

        return [
            'block' => ['<div' . $after . '>A</div><p>B</p>', [['A'], ['B']]],
            'break-after alias' => ['<div style="break-after:page">A</div><p>B</p>', [['A'], ['B']]],
            'before a text' => ['<div' . $after . '>A</div>B', [['A'], ['B']]],
            'before an inline element' => ['<p' . $after . '>A</p><b>B</b>', [['A'], ['B']]],
            'last element' => ['<p>A</p><p' . $after . '>B</p>', [['A', 'B']]],
            'last element before white space' => ['<p>A</p><p' . $after . ">B</p> \n ", [['A', 'B']]],
            'last element of a block' => ['<div><p' . $after . '>A</p></div><p>B</p>', [['A'], ['B']]],
            'on nested blocks' => ['<div' . $after . '><p' . $after . '>A</p></div><p>B</p>', [['A'], ['B']]],
            'next to a break before' => ['<p' . $after . '>A</p><p' . $before . '>B</p>', [['A'], ['B']]],
            'next to a tcpdf tag' => ['<p' . $after . '>A</p><tcpdf method="AddPage" /><p>B</p>', [['A'], ['B']]],
            'next to a named page' => ['<p' . $after . '>A</p><p style="page:other">B</p>', [['A'], ['B']]],
            'right side' => ['<p style="page-break-after:right">A</p><p>B</p>', [['A'], [], ['B']]],
            'right side next to a break before' => [
                '<p style="page-break-after:right">A</p><p' . $before . '>B</p>',
                [['A'], [], ['B']],
            ],
            'avoid' => ['<p style="page-break-after:avoid">A</p><p>B</p>', [['A', 'B']]],
            'every paragraph' => [
                '<p' . $after . '>A</p><p' . $after . '>B</p><p' . $after . '>C</p>',
                [['A'], ['B'], ['C']],
            ],
            'hidden element' => ['<p>A</p><p style="display:none;page-break-after:always">X</p><p>B</p>', [['A', 'B']]],
            'before a hidden element' => ['<p' . $after . '>A</p><p style="display:none">X</p>', [['A']]],
            'table' => ['<table' . $after . '><tr><td>A</td></tr></table><p>B</p>', [['A'], ['B']]],
            'table row' => [
                '<table>' . $head . '<tr' . $after . '><td>A</td></tr><tr><td>B</td></tr></table>',
                [['HEAD', 'A'], ['HEAD', 'B']],
            ],
            'last table row' => [
                '<table>' . $head . '<tr' . $after . '><td>A</td></tr></table><p>B</p>',
                [['HEAD', 'A'], ['B']],
            ],
            'table cell' => ['<table><tr><td' . $after . '>A</td><td>B</td></tr></table>', [['A', 'B']]],
            'in a table cell' => [
                self::getBreakTable('LEFT', '<div' . $after . '>X1</div>X2'),
                [['LEFT', 'X1'], ['X2', 'AFTER', 'END']],
            ],
            'last element of a table cell' => [
                self::getBreakTable('LEFT', '<div' . $after . '>X1</div>'),
                [['LEFT', 'X1', 'AFTER', 'END']],
            ],
            'list item' => ['<ul><li' . $after . '>A</li><li>B</li></ul>', [['A'], ['B']]],
            'unmatched closing tag' => ['<div' . $after . '>A</p>B</div>C', [['A', 'B', 'C']]],
        ];
    }

    /**
     * @param list<list<string>> $expected
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('breakAfterProvider')]
    public function testBreakAfterAnElementMovesTheFollowingContent(string $html, array $expected): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell($html, 15, 20, 180);

        $this->assertPageTexts($expected, $pdf);
    }

    /** @throws \Throwable */
    public function testBreakAfterAnElementIsIgnoredByGetHTMLCell(): void
    {
        $pdf = $this->getDocument();

        $out = $pdf->getHTMLCell('<p style="page-break-after:always">A</p><p>B</p>', 15, 20, 180);

        $this->assertCount(1, $pdf->page->getPages());
        $this->assertCount(2, $this->getTextOrdinates($out));
    }

    /** @throws \Throwable */
    public function testBreakAfterAnElementMovesAFollowingImage(): void
    {
        $image = '<img src="' . \dirname(__DIR__) . '/examples/images/tcpdf_logo.jpg" width="50" height="20" />';
        $pdf = $this->getDocument();

        $pdf->addHTMLCell('<p style="page-break-after:always">A</p>' . $image, 15, 20, 180);

        $pages = $this->getPageContents($pdf);
        $this->assertCount(2, $pages);
        $this->assertStringNotContainsString(' Do', $pages[0] ?? '');
        $this->assertStringContainsString(' Do', $pages[1] ?? '');
    }

    /**
     * @return array<string, array{0: string, 1: list<list<string>>}>
     */
    public static function mixedBreakProvider(): array
    {
        $after = ' style="page-break-after:always"';
        $before = ' style="page-break-before:always"';
        $brk = '<br pagebreak="true" />';
        $lines = \implode('<br />', self::getTextRange('R', 1, 80));

        return [
            'before the first cell of a row with a break' => [
                '<p>INTRO</p><table><tr><td' . $before . '>M1' . $brk . 'M2</td><td>N</td></tr></table>',
                [['INTRO'], ['M1', 'N'], ['M2']],
            ],
            'before the first cell of a tall row' => [
                '<p>INTRO</p><table width="100%"><tr><td' . $before . '>' . $lines . '</td><td>N</td></tr></table>',
                [['INTRO'], [...self::getTextRange('R', 1, 72), 'N'], self::getTextRange('R', 73, 80)],
            ],
            'before the first cell, with a table head' => [
                '<table><thead><tr><th>HEAD</th></tr></thead><tr><td>A</td></tr><tr><td'
                    . $before
                    . '>B</td></tr></table>',
                [['HEAD', 'A'], ['HEAD', 'B']],
            ],
            'before the second cell of a row with a break' => [
                '<table><tr><td>L1' . $brk . 'L2</td><td' . $before . '>M</td></tr></table>',
                [['L1'], ['L2', 'M']],
            ],
            'before the second cell, empty, of a row with a break' => [
                '<table><tr><td>L1' . $brk . 'L2</td><td' . $before . '></td></tr></table><p>B</p>',
                [['L1'], ['L2', 'B']],
            ],
            'after a row, before a row group' => [
                '<table><tr' . $after . '><td>A</td></tr><tfoot' . $before . '><tr><td>B</td></tr></tfoot></table>',
                [['A'], ['B']],
            ],
            'before a row group' => [
                '<table><tr><td>A</td></tr><tfoot' . $before . '><tr><td>B</td></tr></tfoot></table>',
                [['A'], ['B']],
            ],
            'before the first visible cell' => [
                '<table><tr><td>A</td></tr><tr><td style="display:none">H</td><td' . $before . '>B</td></tr></table>',
                [['A'], ['B']],
            ],
            'before the first cell of a nested table' => [
                '<table><tr><td>L1<table><tr><td' . $before . '>B</td></tr></table></td><td>M</td></tr></table>',
                [['L1'], ['B', 'M']],
            ],
            'after, before a bordered empty block' => [
                '<p' . $after . '>A</p><div style="border:1px solid black"></div>',
                [['A'], []],
            ],
            'after, before a hidden block' => ['<p' . $after . '>A</p><div style="display:none">H</div>', [['A']]],
            'after, before a rule' => ['<p' . $after . '>A</p><hr />', [['A'], []]],
            'after, before an empty block' => ['<p' . $after . '>A</p><div></div>', [['A']]],
            'after, before an empty line' => ['<p' . $after . '>A</p><br />', [['A']]],
            'after, before empty blocks and a text' => [
                '<p' . $after . '>A</p><div></div><p></p><p>B</p>',
                [['A'], ['B']],
            ],
            'after, before an empty block in a cell' => [
                '<table><tr><td><p' . $after . '>A</p><div></div></td></tr><tr><td>B</td></tr></table>',
                [['A', 'B']],
            ],
            'after, before an empty table cell' => [
                '<p' . $after . '>A</p><table border="1"><tr><td></td></tr></table>',
                [['A'], []],
            ],
        ];
    }

    /**
     * @param list<list<string>> $expected
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('mixedBreakProvider')]
    public function testMixedBreaksKeepTheContentInOrder(string $html, array $expected): void
    {
        $pdf = $this->getDocument();

        $pdf->addHTMLCell($html, 15, 20, 180);

        $this->assertPageTexts($expected, $pdf);
    }

    /** @throws \Throwable */
    public function testTableHeightIsKeptByARowWithABreak(): void
    {
        $ends = [];
        foreach (['', ' style="page-break-after:always"'] as $attr) {
            $pdf = $this->getDocument();
            $pdf->addHTMLCell(
                '<table border="1" height="400"><tr><td>A<p' . $attr . '>x</p></td><td>B</td></tr></table>TAIL',
                15,
                20,
                180,
            );
            $this->assertCount(1, $pdf->page->getPages());
            $lines = \array_column($this->getTextOrdinates($this->getPageContent($pdf, 0)), 1, 0);
            $ends[] = \round($lines['TAIL'] ?? 0.0, 2);
        }

        $this->assertCount(1, \array_unique($ends));
    }

    /** @throws \Throwable */
    public function testSpanningCellContinuesBelowTheRepeatedHead(): void
    {
        $head = '<thead><tr><th>HEAD</th><th>HEAD2</th></tr></thead>';
        $span = '<td rowspan="2" style="background-color:#ffcc00">SPAN</td>';
        $tables = [
            '<table width="100%">'
                . $head
                . '<tr style="page-break-after:always">'
                . $span
                . '<td>r1</td></tr><tr><td>r2</td></tr></table>',
            '<table width="100%"><tr><td><table width="100%">'
                . $head
                . '<tr>'
                . $span
                . '<td>r1</td></tr><tr style="page-break-before:always"><td>r2</td></tr></table></td></tr></table>',
        ];
        foreach ($tables as $html) {
            $pdf = $this->getDocument();
            $pdf->addHTMLCell($html, 15, 20, 180);

            $this->assertCount(2, $pdf->page->getPages());
            $content = $this->getPageContent($pdf, 1);
            $lines = \array_column($this->getTextOrdinates($content), 1, 0);
            $rect = [];
            $this->assertSame(1, \preg_match(
                '/1\.000000 0\.800000 0\.000000 rg\s+[-0-9.]+ ([-0-9.]+) [-0-9.]+ ([-0-9.]+) re/',
                $content,
                $rect,
            ));
            $top = (float) ($rect[1] ?? 0.0);
            $bottom = $top + (float) ($rect[2] ?? 0.0);
            $this->assertLessThan($lines['HEAD'] ?? 0.0, \max($top, $bottom));
            $this->assertLessThan($lines['r2'] ?? 0.0, \min($top, $bottom));
        }
    }

    /** @throws \Throwable */
    public function testBlockInANestedCellEndsInsideItsCellAtABreak(): void
    {
        $pdf = $this->getDocument();
        $pdf->addHTMLCell(
            '<table width="100%" cellpadding="20"><tr><td rowspan="2">SPAN</td><td>'
            . '<table width="100%" border="1" cellpadding="4"><tr><td>N</td><td>'
            . '<div style="background-color:#ffeecc">x<br pagebreak="true" />y</div></td></tr></table>'
            . '</td></tr><tr><td>S2</td></tr></table>',
            15,
            20,
            180,
        );

        $rect = [];
        $this->assertSame(1, \preg_match(
            '/1\.000000 0\.933333 0\.800000 rg\s+[-0-9.]+ ([-0-9.]+) [-0-9.]+ ([-0-9.]+) re/',
            $this->getPageContent($pdf, 0),
            $rect,
        ));
        // 20 px and 4 px of padding above the page bottom.
        $top = (float) ($rect[1] ?? 0.0);
        $this->assertEqualsWithDelta(18.0, \min($top, $top + (float) ($rect[2] ?? 0.0)), 0.5);
    }

    /** @throws \Throwable */
    public function testTableHeightCoversThePartsOfItsLastRow(): void
    {
        $brk = '<br pagebreak="true" />';
        $bottoms = [];
        foreach (['', ' height="1500"', ' height="9000"'] as $attr) {
            $pdf = $this->getDocument();
            $pdf->addHTMLCell(
                '<table' . $attr . '><tr><td style="background-color:#ffcc00">A' . $brk . 'B</td></tr></table>',
                15,
                20,
                180,
            );
            $this->assertCount(2, $pdf->page->getPages());
            $rect = [];
            $this->assertSame(1, \preg_match(
                '/1\.000000 0\.800000 0\.000000 rg\s+[-0-9.]+ ([-0-9.]+) [-0-9.]+ ([-0-9.]+) re/',
                $this->getPageContent($pdf, 1),
                $rect,
            ));
            $top = (float) ($rect[1] ?? 0.0);
            $bottoms[] = \min($top, $top + (float) ($rect[2] ?? 0.0));
        }

        $this->assertLessThan($bottoms[0] ?? 0.0, $bottoms[1] ?? 0.0);
        $this->assertLessThan($bottoms[1] ?? 0.0, $bottoms[2] ?? 0.0);
        $this->assertGreaterThanOrEqual(-0.01, $bottoms[2] ?? -1.0);
    }
}
