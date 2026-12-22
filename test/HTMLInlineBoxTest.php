<?php

/**
 * HTMLInlineBoxTest.php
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

use Com\Tecnick\Pdf\Tcpdf;

/**
 * Box model of decorated inline elements: background of nested elements, padding
 * and border edges in the line, per-line slices of wrapped elements and rounded corners.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLInlineBoxTest extends TestUtil
{
    /**
     * Fill colour #336699 as written in the content stream.
     */
    private const string FILL = '0.200000 0.400000 0.600000 rg';

    /**
     * Fill colour #993366 as written in the content stream.
     */
    private const string INNER_FILL = '0.600000 0.200000 0.400000 rg';

    /**
     * Border colour #224466 as written in the content stream: borders are filled.
     */
    private const string BORDER = '0.133333 0.266667 0.400000 rg';

    /**
     * Points per millimetre.
     */
    private const float PT = 72 / 25.4;

    /**
     * A phrase that wraps over three lines of a 40 mm wide cell.
     */
    private const string LONG = 'the nightly job rebuilds every package and uploads the signed archives to the mirror';

    /**
     * Render HTML in a cell at (15, 20) mm and return the uncompressed output.
     *
     * @throws \Throwable
     */
    private function renderHTML(string $html, float $width = 120, string $mode = ''): string
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, $mode);
        $pdf->setTitle('Inline boxes');
        $pdf->setLanguage('en');
        $fontdata = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);
        $pdf->addHTMLCell($html, 15, 20, $width);

        return $pdf->getOutPDFString();
    }

    /**
     * @throws \Throwable
     */
    private function getTestObject(): TestableHTML
    {
        self::setUpFontsPath();
        $obj = new TestableHTML('mm', true, false, false);
        $this->initFontAndPage($obj);

        return $obj;
    }

    /**
     * Return the rectangles filled right after each occurrence of a colour operator.
     *
     * @return list<array{x: float, y: float, w: float, h: float}>
     */
    private function getFillRects(string $out, string $color = self::FILL): array
    {
        $matches = [];
        \preg_match_all(
            '/' . \preg_quote($color, '/') . '\n((?:[-0-9.]+ [-0-9.]+ [-0-9.]+ [-0-9.]+ re\n)+)f\n/',
            $out,
            $matches,
        );

        $rects = [];
        foreach ($matches[1] ?? [] as $block) {
            foreach (\explode("\n", \trim($block)) as $line) {
                $nums = \array_map(\floatval(...), \explode(' ', $line));
                $rects[] = [
                    'x' => $nums[0],
                    'y' => $nums[1] ?? 0.0,
                    'w' => $nums[2] ?? 0.0,
                    'h' => $nums[3] ?? 0.0,
                ];
            }
        }

        return $rects;
    }

    /**
     * Return the path operators that follow each occurrence of a colour operator, up to
     * the painting operator.
     *
     * @return list<list<string>>
     */
    private function getPaths(string $out, string $color): array
    {
        $paths = [];
        $lines = \explode("\n", $out);
        $count = \count($lines);
        for ($idx = 0; $idx < $count; ++$idx) {
            if (($lines[$idx] ?? '') !== $color) {
                continue;
            }

            $path = [];
            for ($next = $idx + 1; $next < $count; ++$next) {
                $line = $lines[$next] ?? '';
                if (\preg_match('/ (m|l|c|re)$/', $line) !== 1) {
                    break;
                }

                $path[] = $line;
            }

            $paths[] = $path;
        }

        return $paths;
    }

    /**
     * Count the curve operators of a path.
     *
     * @param list<string> $path
     */
    private function countCurves(array $path): int
    {
        return \count(\array_filter($path, static fn(string $line): bool => \str_ends_with($line, ' c')));
    }

    /**
     * Return the abscissa of each text string drawn, keyed by the string.
     *
     * @return array<string, float>
     */
    private function getTextX(string $out): array
    {
        $matches = [];
        \preg_match_all('/BT 0 Tr ([-0-9.]+) [-0-9.]+ Td \((.*?)\) Tj ET/', $out, $matches, \PREG_SET_ORDER);
        $pos = [];
        foreach ($matches as $match) {
            $pos[$match[2] ?? ''] = \floatval($match[1] ?? '0');
        }

        return $pos;
    }

    /**
     * @throws \Throwable
     */
    public function testNestedElementsShareTheBackgroundOfTheirOwner(): void
    {
        $out = $this->renderHTML(
            '<p>Status <span style="background-color:#336699">queue <b>paused</b> now</span> here.</p>',
        );
        $rects = $this->getFillRects($out);
        $this->assertCount(3, $rects);
        $pos = $this->getTextX($out);
        $this->assertArrayHasKey('paused', $pos);
        $this->assertEqualsWithDelta($pos['paused'] ?? -1.0, $rects[1]['x'] ?? 0.0, 0.01);
        for ($idx = 0; $idx < 2; ++$idx) {
            $cur = $rects[$idx] ?? ['x' => 0.0, 'w' => 0.0];
            $next = $rects[$idx + 1] ?? ['x' => 0.0];
            $this->assertEqualsWithDelta($cur['x'] + $cur['w'], $next['x'], 0.01);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testInnermostTextOfTwoNestingLevelsIsFilled(): void
    {
        $out = $this->renderHTML('<p><span style="background-color:#336699">one <b>two <i>three</i></b></span></p>');
        $this->assertCount(3, $this->getFillRects($out));
    }

    /**
     * @throws \Throwable
     */
    public function testInnerElementPaintsItsOwnBackground(): void
    {
        $out = $this->renderHTML(
            '<p><span style="background-color:#336699">left <b style="background-color:#993366">mid</b> right</span></p>',
        );
        $this->assertCount(2, $this->getFillRects($out));
        $this->assertCount(1, $this->getFillRects($out, self::INNER_FILL));
    }

    /**
     * @throws \Throwable
     */
    public function testUndecoratedNestingPaintsNothing(): void
    {
        $out = $this->renderHTML('<p><span>left <b>mid</b> right</span></p>');
        $this->assertSame([], $this->getFillRects($out));
    }

    /**
     * @throws \Throwable
     */
    public function testHorizontalPaddingIsReservedInTheLine(): void
    {
        $out = $this->renderHTML(
            '<p>Before <span style="background-color:#336699;padding:0 4mm">padded</span> after.</p>',
        );
        $rects = $this->getFillRects($out);
        $this->assertCount(1, $rects);
        $rect = $rects[0] ?? ['x' => 0.0, 'w' => 0.0];
        $pos = $this->getTextX($out);
        $this->assertEqualsWithDelta($rect['x'] + (4 * self::PT), $pos['padded'] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta($rect['x'] + $rect['w'], $pos[' after.'] ?? 0.0, 0.01);

        $plain = $this->getTextX($this->renderHTML('<p>Before <span>padded</span> after.</p>'));
        $this->assertEqualsWithDelta(8 * self::PT, ($pos[' after.'] ?? 0.0) - ($plain[' after.'] ?? 0.0), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testBorderWidthIsReservedInTheLine(): void
    {
        $out = $this->renderHTML('<p>Before <span style="border:1mm solid #224466">framed</span> after.</p>');
        $plain = $this->getTextX($this->renderHTML('<p>Before <span>framed</span> after.</p>'));
        $pos = $this->getTextX($out);
        $this->assertEqualsWithDelta(self::PT, ($pos['framed'] ?? 0.0) - ($plain['framed'] ?? 0.0), 0.01);
        $this->assertEqualsWithDelta(2 * self::PT, ($pos[' after.'] ?? 0.0) - ($plain[' after.'] ?? 0.0), 0.01);
        // The border is a ring filled between the border box and the padding box.
        $matches = [];
        $this->assertSame(1, \preg_match(
            '/^([-0-9.]+) [-0-9.]+ ([-0-9.]+) [-0-9.]+ re\nh\n([-0-9.]+) [-0-9.]+ ([-0-9.]+) [-0-9.]+ re\nh\nf\*$/m',
            $out,
            $matches,
        ));
        $this->assertEqualsWithDelta(self::PT, \floatval($matches[3] ?? 0) - \floatval($matches[1] ?? 0), 0.01);
        $this->assertEqualsWithDelta(2 * self::PT, \floatval($matches[2] ?? 0) - \floatval($matches[4] ?? 0), 0.01);
        $this->assertEqualsWithDelta($pos['framed'] ?? 0.0, \floatval($matches[3] ?? 0), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testInlineBlockSpansReserveTheirPadding(): void
    {
        $style = 'display:inline-block;background-color:#336699;padding:0 2mm';
        $out = $this->renderHTML(
            '<p><span style="' . $style . '">first</span> <span style="' . $style . '">second</span></p>',
        );
        $rects = $this->getFillRects($out);
        $this->assertCount(2, $rects);
        $pos = $this->getTextX($out);
        $first = $rects[0] ?? ['x' => 0.0, 'w' => 0.0];
        $second = $rects[1] ?? ['x' => 0.0, 'w' => 0.0];
        $this->assertEqualsWithDelta(15 * self::PT, $first['x'], 0.01);
        $this->assertEqualsWithDelta($first['x'] + (2 * self::PT), $pos['first'] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta($second['x'] + (2 * self::PT), $pos['second'] ?? 0.0, 0.01);
        $this->assertGreaterThan($first['x'] + $first['w'], $second['x']);
    }

    /**
     * @throws \Throwable
     */
    public function testStartEdgeIsPlacedBeforeAnImage(): void
    {
        $path = \realpath(__DIR__ . '/../examples/images/200x100_GRAY.jpg');
        $this->assertIsString($path);
        $html =
            '<p>Logo <span style="background-color:#336699;%s"><img src="'
            . $path
            . '" width="8" height="4" /></span></p>';
        $imagex = function (string $out): float {
            $matches = [];
            $this->assertSame(1, \preg_match('/[-0-9.]+ 0 0 [-0-9.]+ ([-0-9.]+) [-0-9.]+ cm \/IMG/', $out, $matches));
            return \floatval($matches[1] ?? '0');
        };
        $padded = $imagex($this->renderHTML(\sprintf($html, 'padding:0 3mm')));
        $plain = $imagex($this->renderHTML(\sprintf($html, '')));
        $this->assertEqualsWithDelta(3 * self::PT, $padded - $plain, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testBackgroundCoversTheVerticalPaddingWithoutMovingTheLines(): void
    {
        $html = '<p>First line<br /><span style="background-color:#336699;%s">second</span><br />third</p>';
        $padded = $this->renderHTML(\sprintf($html, 'padding:1.5mm 0'));
        $plain = $this->renderHTML(\sprintf($html, ''));
        $tall = $this->getFillRects($padded)[0] ?? ['h' => 0.0];
        $tight = $this->getFillRects($plain)[0] ?? ['h' => 0.0];
        $this->assertEqualsWithDelta(\abs($tight['h']) + (3 * self::PT), \abs($tall['h']), 0.01);

        $ypos = static function (string $out): string {
            $matches = [];
            \preg_match('/([-0-9.]+) Td \(third\)/', $out, $matches);
            return $matches[1] ?? '';
        };
        $this->assertSame($ypos($plain), $ypos($padded));
    }

    /**
     * @throws \Throwable
     */
    public function testEmptyElementIsPaintedAsWideAsItsPadding(): void
    {
        $out = $this->renderHTML('<p>Colour <span style="background-color:#336699;padding:0 3mm"></span> key.</p>');
        $rects = $this->getFillRects($out);
        $this->assertCount(1, $rects);
        $this->assertEqualsWithDelta(6 * self::PT, $rects[0]['w'] ?? 0.0, 0.01);
        $pos = $this->getTextX($out);
        // The space after the empty element collapses with the space before it.
        $this->assertEqualsWithDelta(($rects[0]['x'] ?? 0.0) + (6 * self::PT), $pos['key.'] ?? 0.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testNestedPaddingIsAppliedOnlyAtTheOuterEdges(): void
    {
        $out = $this->renderHTML(
            '<p><span style="background-color:#336699;padding:0 2mm">alpha <b>beta</b> gamma</span></p>',
        );
        $rects = $this->getFillRects($out);
        $this->assertCount(3, $rects);
        $pos = $this->getTextX($out);
        $this->assertEqualsWithDelta(($rects[0]['x'] ?? 0.0) + (2 * self::PT), $pos['alpha '] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta($rects[1]['x'] ?? 0.0, $pos['beta'] ?? 0.0, 0.01);
        $this->assertEqualsWithDelta(($rects[0]['x'] ?? 0.0) + ($rects[0]['w'] ?? 0.0), $rects[1]['x'] ?? 0.0, 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testCentredLineCountsThePadding(): void
    {
        $out = $this->renderHTML(
            '<p style="text-align:center"><span style="background-color:#336699;padding:0 5mm">mid</span></p>',
        );
        $rect = $this->getFillRects($out)[0] ?? ['x' => 0.0, 'w' => 0.0];
        $this->assertEqualsWithDelta($rect['x'] + (5 * self::PT), $this->getTextX($out)['mid'] ?? 0.0, 0.01);
        $left = $rect['x'] - (15 * self::PT);
        $right = (135 * self::PT) - ($rect['x'] + $rect['w']);
        $this->assertEqualsWithDelta($left, $right, 0.05);
    }

    /**
     * @throws \Throwable
     */
    public function testHeightEstimateCountsThePadding(): void
    {
        $obj = $this->getTestObject();
        $html = '<div><span style="background-color:#336699;%s">alpha beta</span> gamma</div>';
        $padded = $obj->exposeEstimateHTMLCellContentHeightWithDom(
            $obj->exposeGetHTMLStoredDOM(\sprintf($html, 'padding:0 12mm')),
            3,
            45,
        );
        $plain = $obj->exposeEstimateHTMLCellContentHeightWithDom(
            $obj->exposeGetHTMLStoredDOM(\sprintf($html, '')),
            3,
            45,
        );
        $this->assertGreaterThan($plain, $padded);
    }

    /**
     * @throws \Throwable
     */
    public function testWrappedBackgroundIsPaintedPerLine(): void
    {
        $out = $this->renderHTML(
            '<p>Note: <span style="background-color:#336699">' . self::LONG . '</span> ok</p>',
            40,
        );
        $rects = $this->getFillRects($out);
        $this->assertGreaterThanOrEqual(3, \count($rects));
        $rows = \array_unique(\array_map(static fn(array $rect): string => \sprintf('%.2F', $rect['y']), $rects));
        $this->assertCount(\count($rects), $rows);
        foreach ($rects as $rect) {
            $this->assertLessThan(40 * self::PT, $rect['w']);
            $this->assertLessThanOrEqual((55 * self::PT) + 0.01, $rect['x'] + $rect['w']);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testWrappedBorderHasOpenEdgesAtTheLineBreaks(): void
    {
        $out = $this->renderHTML(
            '<p>Note: <span style="border:0.3mm solid #224466">' . self::LONG . '</span> ok</p>',
            40,
        );
        $this->assertStringNotContainsString(" re\nh\n", $out);
        // Each line slice fills its top and bottom sides; only the first slice has the
        // start side and only the last one the end side.
        $matches = [];
        \preg_match_all('/^[-0-9.]+ [-0-9.]+ ([-0-9.]+) ([-0-9.]+) re$/m', $out, $matches, \PREG_SET_ORDER);
        $vertical = \array_filter(
            $matches,
            static fn(array $match): bool => \abs(\floatval($match[1] ?? '0')) < \abs(\floatval($match[2] ?? '0')),
        );
        $this->assertCount(2, $vertical);
        $this->assertGreaterThanOrEqual(8, \count($matches));
        $this->assertSame(0, \count($matches) % 2);
    }

    /**
     * @throws \Throwable
     */
    public function testRoundedInlineCorners(): void
    {
        $style = 'background-color:#336699;padding:0 1mm;border-radius:1.5mm';
        $single = $this->renderHTML('<p>Tag <span style="' . $style . '">stable</span> build</p>');
        $paths = $this->getPaths($single, self::FILL);
        $this->assertCount(1, $paths);
        $this->assertSame(4, $this->countCurves($paths[0] ?? []));

        $wrapped = $this->renderHTML('<p>Note: <span style="' . $style . '">' . self::LONG . '</span> ok</p>', 40);
        $curves = \array_map($this->countCurves(...), $this->getPaths($wrapped, self::FILL));
        $this->assertGreaterThanOrEqual(3, \count($curves));
        $this->assertSame(2, $curves[0] ?? null);
        $this->assertSame(2, $curves[\count($curves) - 1] ?? null);
        $this->assertSame(4, \array_sum($curves));

        $nested = $this->renderHTML('<p><span style="' . $style . '">left <b>mid</b> right</span></p>');
        $this->assertSame(4, \array_sum(\array_map($this->countCurves(...), $this->getPaths($nested, self::FILL))));
    }

    /**
     * @throws \Throwable
     */
    public function testRoundedInlineBackgroundIsAnArtifact(): void
    {
        $out = $this->renderHTML(
            '<p>Tag <span style="background-color:#336699;border-radius:1.5mm">stable</span> build</p>',
            120,
            'pdfua2',
        );
        $this->assertMatchesRegularExpression(
            '/\/Artifact BMC\n(?:[^\n]*\n){0,12}' . \preg_quote(self::FILL, '/') . '/',
            $out,
        );
    }

    /**
     * @throws \Throwable
     */
    public function testDecorationOwner(): void
    {
        $obj = $this->getTestObject();
        // 0 root, 1 html, 2 body, 3 p, 4 span, 5 text, 6 b, 7 text
        $html = '<p><span style="background-color:#336699">a <b>b</b></span></p>';
        $this->assertSame(4, $obj->exposeGetHTMLInlineDecorationOwner($html, 4));
        $this->assertSame(4, $obj->exposeGetHTMLInlineDecorationOwner($html, 6));
        $this->assertSame(-1, $obj->exposeGetHTMLInlineDecorationOwner($html, 3));

        $inner = '<p><span style="background-color:#336699">a <b style="padding:0 1mm">b</b></span></p>';
        $this->assertSame(6, $obj->exposeGetHTMLInlineDecorationOwner($inner, 6));

        $block = '<div style="background-color:#336699"><b>b</b></div>';
        $this->assertSame(-1, $obj->exposeGetHTMLInlineDecorationOwner($block, 4));
        $this->assertSame(-1, $obj->exposeGetHTMLInlineDecorationOwner($block, 99));
    }

    /**
     * @throws \Throwable
     */
    public function testFragmentEdges(): void
    {
        $obj = $this->getTestObject();
        // 4 span, 5 text, 6 b, 7 text, 8 /b, 9 text, 10 /span
        $html = '<p><span style="padding:0 1mm">a <b>b</b> </span></p>';
        $this->assertSame(['start' => true, 'end' => true], $obj->exposeGetHTMLInlineFragmentEdges($html, 5, -1, null));
        $this->assertSame(['start' => true, 'end' => false], $obj->exposeGetHTMLInlineFragmentEdges($html, 5, 4, null));
        $this->assertSame(['start' => false, 'end' => true], $obj->exposeGetHTMLInlineFragmentEdges($html, 7, 4, null, [
            4 => true,
        ]));
        $this->assertSame(['start' => true, 'end' => false], $obj->exposeGetHTMLInlineFragmentEdges($html, 7, 4, 'x'));
        $this->assertSame(
            ['start' => true, 'end' => false],
            $obj->exposeGetHTMLInlineFragmentEdges($html, 7, 4, null, [], 1),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testInlineContentLookahead(): void
    {
        $obj = $this->getTestObject();
        // 4 span, 5 text, 6 img
        $this->assertTrue($obj->exposeHasHTMLInlineContentBefore('<p><span>a<img src="x.png" /></span></p>', 6, 99));
        $this->assertFalse($obj->exposeHasHTMLInlineContentBefore('<p><span>a<b> </b></span></p>', 6, 99));
        $this->assertFalse($obj->exposeHasHTMLInlineContentBefore(
            '<p><span>a<b style="display:none">hidden</b></span></p>',
            6,
            9,
        ));
        $this->assertTrue($obj->exposeHasHTMLInlineContentBefore(
            '<style>b::after { content: "!"; }</style><p><span>a<b></b></span></p>',
            7,
            9,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testEdgeWidths(): void
    {
        $obj = $this->getTestObject();
        $style = 'padding:0 3mm 0 1mm;border:0.5mm solid #224466';
        $ltr = $obj->exposeGetHTMLInlineEdgeWidths('<p><span style="' . $style . '">a</span></p>', 4);
        $this->assertEqualsWithDelta(1.5, $ltr['start'], 0.0001);
        $this->assertEqualsWithDelta(3.5, $ltr['end'], 0.0001);

        $rtl = $obj->exposeGetHTMLInlineEdgeWidths('<p><span dir="rtl" style="' . $style . '">a</span></p>', 4);
        $this->assertEqualsWithDelta(3.5, $rtl['start'], 0.0001);
        $this->assertEqualsWithDelta(1.5, $rtl['end'], 0.0001);

        $none = ['start' => 0.0, 'end' => 0.0];
        $this->assertSame($none, $obj->exposeGetHTMLInlineEdgeWidths('<p><span>a</span></p>', 4));
        $this->assertSame($none, $obj->exposeGetHTMLInlineEdgeWidths('<p><input style="padding:2mm" /></p>', 4));
        $this->assertSame($none, $obj->exposeGetHTMLInlineEdgeWidths('<div style="padding:2mm">a</div>', 3));
    }

    /**
     * @throws \Throwable
     */
    public function testSliceRectsAndRadii(): void
    {
        $obj = $this->getTestObject();
        $slices = [
            ['x' => 10.0, 'y' => 5.0, 'w' => 20.0, 'h' => 4.0],
            ['x' => 2.0, 'y' => 9.0, 'w' => 8.0, 'h' => 4.0],
        ];
        $padding = ['T' => 0.5, 'R' => 2.0, 'B' => 0.5, 'L' => 1.0];
        $this->assertSame(
            [['x' => 9.0, 'y' => 4.5, 'w' => 21.0, 'h' => 5.0], ['x' => 2.0, 'y' => 8.5, 'w' => 12.0, 'h' => 5.0]],
            $obj->exposeGetHTMLInlineSliceRects($slices, $padding, true, true, false, 12.0),
        );
        $this->assertSame(
            [['x' => 10.0, 'y' => 4.5, 'w' => 22.0, 'h' => 5.0], ['x' => 1.0, 'y' => 8.5, 'w' => 9.0, 'h' => 5.0]],
            $obj->exposeGetHTMLInlineSliceRects($slices, $padding, true, true, true, 0.0),
        );

        $len = ['v' => 1.0, 'pct' => false];
        $spec = ['TL' => [$len, $len], 'TR' => [$len, $len], 'BR' => [$len, $len], 'BL' => [$len, $len]];
        $radii = $obj->exposeGetHTMLInlineSliceRadii($spec, $slices, true, true, true);
        $this->assertSame(['TR', 'BR'], \array_keys($radii[0] ?? []));
        $this->assertSame(['TL', 'BL'], \array_keys($radii[1] ?? []));
        $this->assertSame([[], []], $obj->exposeGetHTMLInlineSliceRadii($spec, $slices, false, false, false));
        $this->assertSame([], $obj->exposeGetHTMLInlineSliceRadii(null, $slices, true, true, false));
    }
}
