<?php

/**
 * HTMLWordSpacingTest.php
 *
 * @since       2002-08-03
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

use Com\Tecnick\Pdf\Tcpdf;

/**
 * CSS word-spacing on text that wraps.
 *
 * The text is written inside links: a link rectangle covers the drawn text of a
 * line, word spacing included.
 *
 * @since       2026-12-05
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLWordSpacingTest extends TestUtil
{
    private const TEXT = 'this link text is long enough to wrap over three lines of the cell';

    private const CELL_LEFT = (15 * 72) / 25.4;

    private const CELL_RIGHT = (55 * 72) / 25.4;

    /**
     * Render HTML in a 40 mm wide cell at (15, 20) mm and return the output PDF.
     *
     * @throws \Throwable
     */
    private function renderHTML(string $html, string $font): string
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false);
        $fontdata = $pdf->font->insert($pdf->pon, $font, '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);
        $pdf->addHTMLCell($html, 15, 20, 40);

        return $pdf->getOutPDFString();
    }

    /**
     * Return the width of a string in the current font, in user units.
     */
    private function getStringWidth(Tcpdf $pdf, string $txt): float
    {
        /** @var float $width */
        $width = (new \ReflectionMethod($pdf, 'getStringWidth'))->invoke($pdf, $txt);
        $this->assertGreaterThan(0.0, $width);

        return $width;
    }

    /**
     * Return the /Rect of every link annotation as [llx, lly, urx, ury], in output order.
     *
     * @return list<array{float, float, float, float}>
     */
    private function getLinkRects(string $out): array
    {
        $matches = [];
        \preg_match_all(
            '/\/Subtype \/Link \/Rect \[([-0-9.]+) ([-0-9.]+) ([-0-9.]+) ([-0-9.]+)\]/',
            $out,
            $matches,
            \PREG_SET_ORDER,
        );

        $rects = [];
        foreach ($matches as $match) {
            $rects[] = [
                \floatval($match[1] ?? '0'),
                \floatval($match[2] ?? '0'),
                \floatval($match[3] ?? '0'),
                \floatval($match[4] ?? '0'),
            ];
        }

        return $rects;
    }

    /**
     * Return the number of distinct lines covered by the rectangles.
     *
     * @param list<array{float, float, float, float}> $rects
     */
    private function countLines(array $rects): int
    {
        return \count(\array_unique(\array_map(static fn(array $rect): string => \sprintf('%.3F', $rect[1]), $rects)));
    }

    /**
     * @param list<array{float, float, float, float}> $rects
     */
    private function assertInsideCell(array $rects): void
    {
        $this->assertNotEmpty($rects);
        foreach ($rects as $rect) {
            $this->assertGreaterThanOrEqual(self::CELL_LEFT - 0.01, $rect[0]);
            $this->assertLessThanOrEqual(self::CELL_RIGHT + 0.01, $rect[2]);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fontProvider(): array
    {
        return [
            'composite font' => ['freesans'],
            'byte font' => ['helvetica'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function alignmentProvider(): array
    {
        $cases = [];
        foreach (['freesans', 'helvetica'] as $font) {
            foreach (['left', 'center', 'right'] as $align) {
                $cases[$font . ', ' . $align] = [$font, $align];
            }
        }

        return $cases;
    }

    /**
     * A link that wraps keeps the word spacing of its paragraph on every line:
     * it takes more lines than without word spacing and stays inside the cell.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('alignmentProvider')]
    public function testWrappedLinkKeepsTheWordSpacing(string $font, string $align): void
    {
        $html =
            '<p style="text-align:'
            . $align
            . '%s">Intro <a href="https://example.com/">'
            . self::TEXT
            . '</a> after text.</p>';
        $plain = $this->getLinkRects($this->renderHTML(\sprintf($html, ''), $font));
        $spaced = $this->getLinkRects($this->renderHTML(\sprintf($html, '; word-spacing:2mm'), $font));

        $this->assertInsideCell($plain);
        $this->assertInsideCell($spaced);
        $this->assertGreaterThan($this->countLines($plain), $this->countLines($spaced));
    }

    /**
     * Right-aligned and centred lines are placed with their drawn width: every
     * line of a link that is the only content of its lines touches the right
     * edge, or has equal margins.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('fontProvider')]
    public function testAlignedLinesUseTheDrawnWidth(string $font): void
    {
        $html = '<p style="word-spacing:2mm; text-align:%s"><a href="https://example.com/">' . self::TEXT . '</a></p>';

        $right = $this->getLinkRects($this->renderHTML(\sprintf($html, 'right'), $font));
        $this->assertInsideCell($right);
        $this->assertGreaterThan(2, \count($right));
        foreach ($right as $rect) {
            $this->assertEqualsWithDelta(self::CELL_RIGHT, $rect[2], 0.01);
        }

        $center = $this->getLinkRects($this->renderHTML(\sprintf($html, 'center'), $font));
        $this->assertInsideCell($center);
        $this->assertGreaterThan(2, \count($center));
        foreach ($center as $rect) {
            $this->assertEqualsWithDelta($rect[0] - self::CELL_LEFT, self::CELL_RIGHT - $rect[2], 0.02);
        }
    }

    /**
     * A text that fits the line only without its word spacing wraps instead of
     * overflowing the cell, and its first line holds as many words as fit.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('fontProvider')]
    public function testTextFittingOnlyWithoutSpacingWraps(string $font): void
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false);
        $fontdata = $pdf->font->insert($pdf->pon, $font, '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);
        $this->assertLessThan(40.0, $this->getStringWidth($pdf, 'aa bb cc dd ee ff gg hh ii'));
        $pdf->addHTMLCell(
            '<p style="word-spacing:3mm"><a href="https://example.com/">aa bb cc dd ee ff gg hh ii</a></p>',
            15,
            20,
            40,
        );
        $rects = $this->getLinkRects($pdf->getOutPDFString());

        $this->assertInsideCell($rects);
        $this->assertSame(2, $this->countLines($rects));
        $first = $rects[0] ?? [0.0, 0.0, 0.0, 0.0];
        $this->assertEqualsWithDelta(
            (($this->getStringWidth($pdf, 'aa bb cc dd ee') + 12.0) * 72) / 25.4,
            $first[2] - $first[0],
            0.01,
        );
        $this->assertGreaterThan(40.0, $this->getStringWidth($pdf, 'aa bb cc dd ee ff') + 15.0);
    }

    /**
     * A right-to-left paragraph with word spacing that wraps stays inside the
     * cell, with every line ending at the right edge.
     *
     * @throws \Throwable
     */
    public function testRightToLeftParagraphWithWordSpacing(): void
    {
        $rects = $this->getLinkRects($this->renderHTML(
            '<p dir="rtl" style="word-spacing:2mm"><a href="https://example.com/">'
            . 'שלום עולם זה טקסט ארוך מאוד שנשבר לשורות רבות'
            . '</a></p>',
            'freesans',
        ));

        $this->assertInsideCell($rects);
        $this->assertGreaterThan(1, $this->countLines($rects));
        foreach ($rects as $rect) {
            $this->assertEqualsWithDelta(self::CELL_RIGHT, $rect[2], 0.01);
        }
    }

    /**
     * Word spacing set on an inline element applies to its text on every line.
     *
     * @throws \Throwable
     */
    public function testInlineElementWordSpacing(): void
    {
        $html = '<p>Intro <a href="https://example.com/"%s>' . self::TEXT . '</a> after text.</p>';
        $plain = $this->getLinkRects($this->renderHTML(\sprintf($html, ''), 'freesans'));
        $spaced = $this->getLinkRects($this->renderHTML(\sprintf($html, ' style="word-spacing:2mm"'), 'freesans'));

        $this->assertInsideCell($spaced);
        $this->assertGreaterThan($this->countLines($plain), $this->countLines($spaced));
    }

    /**
     * A long paragraph with word spacing is rendered one line at a time, each line
     * measured from a bounded prefix of the remaining text: its time stays within a
     * small factor of the same paragraph without word spacing.
     *
     * @throws \Throwable
     */
    public function testLongParagraphTimeIsLinear(): void
    {
        $words = \trim(\str_repeat('alpha beta gamma delta epsilon ', 300));

        $plain = $this->getRenderTime('<p>' . $words . '</p>');
        $spaced = $this->getRenderTime('<p style="word-spacing:1mm">' . $words . '</p>');

        $this->assertLessThan(10 * $plain, $spaced);
    }

    /**
     * Return the time in seconds taken to render HTML in a 180 mm wide cell.
     *
     * @throws \Throwable
     */
    private function getRenderTime(string $html): float
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false);
        $fontdata = $pdf->font->insert($pdf->pon, 'freesans', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);
        $start = \microtime(true);
        $pdf->addHTMLCell($html, 15, 20, 180);

        return \microtime(true) - $start;
    }
}
