<?php

/**
 * HTMLWrappedLinkAnnotationTest.php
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
 * Every line of an HTML link that wraps gets its own link annotation.
 *
 * @since       2026-12-05
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLWrappedLinkAnnotationTest extends TestUtil
{
    private const LINK_TEXT = 'one two three four five six seven eight nine ten';

    /**
     * Render HTML in a 30 mm wide cell at (15, 20) mm and return the output PDF.
     *
     * @throws \Throwable
     */
    private function renderHTML(string $html, string $mode = '', string $font = 'freesans', float $width = 30): string
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, $mode);
        $pdf->setTitle('Wrapped links');
        $pdf->setLanguage('en');
        $fontdata = $pdf->font->insert($pdf->pon, $font, '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);
        $pdf->addHTMLCell($html, 15, 20, $width);

        return $pdf->getOutPDFString();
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
     * Return the distinct bottom edges of the rectangles, from the top line down.
     *
     * @param list<array{float, float, float, float}> $rects
     *
     * @return list<float>
     */
    private function getRectLines(array $rects): array
    {
        $lines = \array_values(\array_unique(\array_map(static fn(array $rect): string => \sprintf(
            '%.3F',
            $rect[1],
        ), $rects)));
        $lines = \array_map(\floatval(...), $lines);
        \rsort($lines);

        return $lines;
    }

    /**
     * @param list<array{float, float, float, float}> $rects
     */
    private function assertOneRectPerLine(array $rects, int $lines): void
    {
        $this->assertCount($lines, $rects);
        $this->assertCount($lines, $this->getRectLines($rects));
        $cellLeft = (15 * 72) / 25.4;
        $cellRight = (45 * 72) / 25.4;
        foreach ($rects as $rect) {
            $this->assertGreaterThan($rect[0], $rect[2]);
            $this->assertGreaterThan($rect[1], $rect[3]);
            $this->assertGreaterThanOrEqual($cellLeft - 0.01, $rect[0]);
            $this->assertLessThanOrEqual($cellRight + 0.01, $rect[2]);
        }
    }

    /**
     * A link made of one text run that wraps gets one annotation per line,
     * from the top line down, each line height apart.
     *
     * @throws \Throwable
     */
    public function testWrappedLinkGetsOneAnnotationPerLine(): void
    {
        $rects = $this->getLinkRects($this->renderHTML(
            '<p><a href="https://example.com/">' . self::LINK_TEXT . '</a></p>',
        ));

        $this->assertOneRectPerLine($rects, 3);
        $first = $rects[0] ?? [0.0, 0.0, 0.0, 0.0];
        $firstBottom = $first[1];
        $height = $first[3] - $firstBottom;
        foreach ($rects as $idx => $rect) {
            $this->assertEqualsWithDelta($height, $rect[3] - $rect[1], 0.001);
            $this->assertEqualsWithDelta($firstBottom - ($idx * $height), $rect[1], 0.001);
            $this->assertEqualsWithDelta((15 * 72) / 25.4, $rect[0], 0.001);
        }
    }

    /**
     * A link that fits on one line keeps a single annotation.
     *
     * @throws \Throwable
     */
    public function testSingleLineLinkKeepsOneAnnotation(): void
    {
        $this->assertCount(
            1,
            $this->getLinkRects($this->renderHTML('<p><a href="https://example.com/">one two</a></p>')),
        );
    }

    /**
     * Each line of a justified wrapped link gets an annotation; the lines that are
     * not the last one span the cell width.
     *
     * @throws \Throwable
     */
    public function testJustifiedWrappedLink(): void
    {
        $rects = $this->getLinkRects($this->renderHTML(
            '<p style="text-align:justify"><a href="https://example.com/">' . self::LINK_TEXT . '</a></p>',
        ));

        $this->assertOneRectPerLine($rects, 3);
    }

    /**
     * @return array<string, array{string, string, int, bool}>
     */
    public static function justifiedLinkProvider(): array
    {
        $link = '<a href="https://example.com/">' . self::LINK_TEXT . '</a>';
        $after = ' end of the paragraph text after the link.';

        return [
            'composite font, link starting mid-line' => ['freesans', 'Intro words here ' . $link . $after, 2, true],
            'composite font, link at the line start' => ['freesans', $link . $after, 2, false],
            'composite font, link ending the first line' => [
                'freesans',
                'Some intro words before <a href="https://example.com/">the link</a> and some text after it to wrap.',
                1,
                true,
            ],
            'byte font, link starting mid-line' => ['helvetica', 'Intro words here ' . $link . $after, 3, false],
            'byte font, link at the line start' => ['helvetica', $link . $after, 2, false],
        ];
    }

    /**
     * On a justified line the link area covers the word spacing: each link line
     * that ends a justified line reaches the right edge of the cell.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('justifiedLinkProvider')]
    public function testJustifiedLinkAreaCoversTheWordSpacing(
        string $font,
        string $html,
        int $lines,
        bool $lastAtEdge,
    ): void {
        $rects = $this->getLinkRects($this->renderHTML(
            '<p style="text-align:justify">' . $html . '</p>',
            '',
            $font,
            50,
        ));

        $this->assertCount($lines, $rects);
        $this->assertCount($lines, $this->getRectLines($rects));
        $cellRight = (65 * 72) / 25.4;
        $last = \count($rects) - 1;
        foreach ($rects as $idx => $rect) {
            if ($idx < $last || $lastAtEdge) {
                $this->assertEqualsWithDelta($cellRight, $rect[2], 0.01);
                continue;
            }

            $this->assertLessThan($cellRight - 1, $rect[2]);
        }
    }

    /**
     * A link that starts after text on the same line gets an annotation on each of
     * its lines; the first one starts after the text.
     *
     * @throws \Throwable
     */
    public function testWrappedLinkStartingMidLine(): void
    {
        $rects = $this->getLinkRects($this->renderHTML(
            '<p>Intro <a href="https://example.com/">' . self::LINK_TEXT . '</a> end.</p>',
        ));

        $this->assertGreaterThan(1, \count($rects));
        $this->assertCount(\count($rects), $this->getRectLines($rects));
        $this->assertGreaterThan(((15 * 72) / 25.4) + 1, $rects[0][0] ?? 0.0);
    }

    /**
     * A right-to-left wrapped link gets an annotation on each line.
     *
     * @throws \Throwable
     */
    public function testRightToLeftWrappedLink(): void
    {
        $rects = $this->getLinkRects($this->renderHTML(
            '<p dir="rtl"><a href="https://example.com/">'
            . 'שלום עולם זה טקסט ארוך מאוד שנשבר לשורות רבות'
            . '</a></p>',
        ));

        $this->assertGreaterThan(1, \count($rects));
        $this->assertCount(\count($rects), $this->getRectLines($rects));
    }

    /**
     * In tagged documents every annotation of a wrapped link carries the link name,
     * a /StructParent entry, and an object reference in the Link structure element.
     *
     * @throws \Throwable
     */
    public function testTaggedWrappedLinkAnnotations(): void
    {
        $out = $this->renderHTML('<p><a href="https://example.com/">' . self::LINK_TEXT . '</a></p>', 'pdfua1');

        $this->assertOneRectPerLine($this->getLinkRects($out), 3);
        $this->assertSame(3, \preg_match_all('/\/Subtype \/Link [^\n]*\/StructParent [0-9]+/', $out));
        $this->assertSame(3, \preg_match_all('/\/Type \/OBJR/', $out));
    }

    /**
     * The measurement of a table head replayed on the next page adds no link
     * annotation: each page has one annotation per line of the head link.
     *
     * @throws \Throwable
     */
    public function testRepeatedTableHeadLinkHasNoMeasurementAnnotations(): void
    {
        foreach (['', 'pdfua1'] as $mode) {
            $out = $this->renderHTML(
                '<table border="1"><thead><tr><th><a href="https://example.com/">'
                . self::LINK_TEXT
                . '</a></th></tr></thead><tbody>'
                . \str_repeat('<tr><td>row</td></tr>', 80)
                . '</tbody></table>',
                $mode,
            );

            $matches = [];
            \preg_match_all('/\/Annots \[([^\]]*)\]/', $out, $matches);
            $annots = \array_map(
                static fn(string $refs): int => (int) \preg_match_all('/[0-9]+ 0 R/', $refs),
                $matches[1] ?? [],
            );
            $this->assertSame([4, 4], $annots, $mode);
            $this->assertCount(8, $this->getLinkRects($out), $mode);
            if ($mode !== '') {
                $this->assertSame(8, \preg_match_all('/\/Type \/OBJR/', $out));
            }
        }
    }

    /**
     * The inline element that follows a wrapped link is not covered by its annotations.
     *
     * @throws \Throwable
     */
    public function testWrappedLinkFollowedByInlineText(): void
    {
        $rects = $this->getLinkRects($this->renderHTML(
            '<p><a href="https://example.com/">' . self::LINK_TEXT . '</a> <b>after</b></p>',
        ));

        $this->assertOneRectPerLine($rects, 3);
    }
}
