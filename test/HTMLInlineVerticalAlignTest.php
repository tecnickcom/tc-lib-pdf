<?php

/**
 * HTMLInlineVerticalAlignTest.php
 *
 * @since       2026-11-29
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

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Baseline shift of inline elements from CSS vertical-align and from the top/bottom
 * offsets of relatively positioned inline elements.
 *
 * Each case renders a document and a reference without the shift. The line layout is
 * the same in both, so every fragment is at the same position, except the shifted
 * content, which is moved by the expected offset.
 *
 * @since       2026-11-29
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLInlineVerticalAlignTest extends TestUtil
{
    /**
     * Raise of vertical-align: super in mm for a 10 pt parent font.
     */
    private const SUP_RAISE_MM = 2.0;

    /**
     * Drop of vertical-align: sub in mm for a 10 pt parent font.
     */
    private const SUB_DROP_MM = 2.0 / 3.0;

    /**
     * Millimeters per point.
     */
    private const MM_PER_PT = 25.4 / 72.0;

    private const DELTA = 1e-6;

    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Renders the HTML and returns the text fragments, the cell end and the PDF code.
     *
     * @return array{trace: array<int, array{txt: string, y: float}>, end: float, out: string}
     *
     * @throws \Throwable
     */
    private function render(string $html): array
    {
        $obj = new TestableHTMLBBoxProbe();
        $this->initFontAndPage($obj);
        $obj->exposeResetBBoxTrace();
        $out = $obj->getHTMLCell($html, 0, 0, 60, 0);
        $trace = [];
        foreach ($obj->exposeGetBBoxTrace() as $entry) {
            $trace[] = ['txt' => \trim($entry['txt']), 'y' => $entry['in_y']];
        }

        return ['trace' => $trace, 'end' => $obj->getLastHTMLCellEnd()['y'], 'out' => $out];
    }

    /**
     * Asserts that the document matches the reference fragment by fragment, with the
     * fragments listed in $shifted moved by the given offset (mm, positive down).
     *
     * @param array<string, float> $shifted Offset by fragment text.
     *
     * @throws \Throwable
     */
    private function assertShiftedLike(string $html, string $reference, array $shifted): void
    {
        $doc = $this->render($html);
        $ref = $this->render($reference);

        $this->assertSame(\array_column($ref['trace'], 'txt'), \array_column($doc['trace'], 'txt'));
        foreach ($doc['trace'] as $idx => $frag) {
            $expected = ($ref['trace'][$idx]['y'] ?? 0.0) + ($shifted[$frag['txt']] ?? 0.0);
            $this->assertEqualsWithDelta($expected, $frag['y'], self::DELTA, 'fragment "' . $frag['txt'] . '"');
        }
    }

    /** @throws \Throwable */
    public function testSuperAndSubOnSpanMatchTheSupAndSubTags(): void
    {
        $small = 'font-size:66.666667%';
        $this->assertShiftedLike(
            '<p>a<span style="vertical-align:super;'
            . $small
            . '">b</span>c'
            . '<span style="vertical-align:sub;'
            . $small
            . '">d</span>e</p>',
            '<p>a<span style="' . $small . '">b</span>c<span style="' . $small . '">d</span>e</p>',
            ['b' => -self::SUP_RAISE_MM, 'd' => self::SUB_DROP_MM],
        );
    }

    /** @throws \Throwable */
    public function testBaselineCancelsTheSupAndSubShift(): void
    {
        $this->assertShiftedLike(
            '<style>sup, sub { vertical-align: baseline; }</style><p>a<sup>b</sup>c<sub>d</sub>e</p>',
            '<p>a<small>b</small>c<small>d</small>e</p>',
            [],
        );
    }

    /**
     * @return array<string, array{0: string, 1: float}>
     */
    public static function lengthProvider(): array
    {
        return [
            'points up' => ['2pt', -2.0 * self::MM_PER_PT],
            'points down' => ['-3pt', 3.0 * self::MM_PER_PT],
            'millimeters' => ['1.5mm', -1.5],
            'negative millimeters' => ['-1mm', 1.0],
            'own em' => ['0.5em', -5.0 * self::MM_PER_PT],
            'zero' => ['0', 0.0],
            'line height percentage' => ['50%', -5.0 * self::MM_PER_PT],
        ];
    }

    /** @throws \Throwable */
    #[DataProvider('lengthProvider')]
    public function testLengthAndPercentageMoveTheElement(string $value, float $shift): void
    {
        $this->assertShiftedLike(
            '<p>a<span style="vertical-align:' . $value . '">b</span>c</p>',
            '<p>a<span>b</span>c</p>',
            ['b' => $shift],
        );
    }

    /** @throws \Throwable */
    public function testPercentageRefersToTheLineHeight(): void
    {
        $this->assertShiftedLike(
            '<p>a<span style="vertical-align:50%;line-height:2">b</span>c</p>',
            '<p>a<span style="line-height:2">b</span>c</p>',
            ['b' => -10.0 * self::MM_PER_PT],
        );
    }

    /** @throws \Throwable */
    public function testEmRefersToTheElementFontSize(): void
    {
        $this->assertShiftedLike(
            '<p>a<span style="vertical-align:1em;font-size:6pt">b</span>c</p>',
            '<p>a<span style="font-size:6pt">b</span>c</p>',
            ['b' => -6.0 * self::MM_PER_PT],
        );
    }

    /** @throws \Throwable */
    public function testInheritStacksTheParentShift(): void
    {
        $this->assertShiftedLike(
            '<p>a<sup>b<span style="vertical-align:inherit">c</span>d</sup>e</p>',
            '<p>a<small>b<span>c</span>d</small>e</p>',
            ['b' => -self::SUP_RAISE_MM, 'c' => -2.0 * self::SUP_RAISE_MM, 'd' => -self::SUP_RAISE_MM],
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unsupportedKeywordProvider(): array
    {
        return [
            'top' => ['top'],
            'middle' => ['middle'],
            'bottom' => ['bottom'],
            'text-top' => ['text-top'],
            'text-bottom' => ['text-bottom'],
            'unitless number' => ['3'],
            'unknown unit' => ['2qq'],
        ];
    }

    /** @throws \Throwable */
    #[DataProvider('unsupportedKeywordProvider')]
    public function testOtherValuesKeepTheTagShift(string $value): void
    {
        $this->assertShiftedLike(
            '<style>sup { vertical-align: '
            . $value
            . '; }</style><p>a<sup>b</sup>c<span style="vertical-align:'
            . $value
            . '">d</span>e</p>',
            '<p>a<small>b</small>c<span>d</span>e</p>',
            ['b' => -self::SUP_RAISE_MM],
        );
    }

    /** @throws \Throwable */
    public function testTableCellIgnoresLengthValues(): void
    {
        $doc = $this->render('<table><tr><td style="vertical-align:5pt">a</td><td>b</td></tr></table>');
        $ref = $this->render('<table><tr><td>a</td><td>b</td></tr></table>');

        $this->assertSame($ref['trace'], $doc['trace']);
        $this->assertSame($ref['end'], $doc['end']);
    }

    /** @throws \Throwable */
    public function testImageVerticalAlignLength(): void
    {
        $path = \realpath(__DIR__ . '/../examples/images/200x100_GRAY.jpg');
        $this->assertIsString($path);
        $img = '<img src="' . $path . '" width="4" height="2"';
        $doc = $this->render('<p>a' . $img . ' style="vertical-align:3pt"/>b</p>');
        $ref = $this->render('<p>a' . $img . '/>b</p>');

        $pattern = '/ ([0-9.]+) cm \/IMG/';
        $docm = [];
        $refm = [];
        $this->assertSame(1, \preg_match($pattern, $doc['out'], $docm));
        $this->assertSame(1, \preg_match($pattern, $ref['out'], $refm));
        $docy = $docm[1] ?? '';
        $refy = $refm[1] ?? '';
        $this->assertIsNumeric($docy);
        $this->assertIsNumeric($refy);
        // PDF ordinates grow upward.
        $this->assertEqualsWithDelta(3.0, (float) $docy - (float) $refy, 1e-4);
    }

    /** @throws \Throwable */
    public function testNormalizeStyleSupAndSub(): void
    {
        $css =
            '<style>sub, sup { font-size: 75%; line-height: 0; position: relative; vertical-align: baseline; }'
            . ' sup { top: -0.5em; } sub { bottom: -0.25em; }</style>';
        $span = '<span style="font-size:75%">';
        $this->assertShiftedLike(
            $css . '<p>a<sup>b</sup>c<sub>d</sub>e</p>',
            '<p>a' . $span . 'b</span>c' . $span . 'd</span>e</p>',
            ['b' => -3.75 * self::MM_PER_PT, 'd' => 1.875 * self::MM_PER_PT],
        );

        // Without a lowered glyph box the next block starts where it does without superscripts.
        $doc = $this->render($css . '<p>a<sup>b</sup>c</p><p>next</p>');
        $ref = $this->render('<p>a' . $span . 'b</span>c</p><p>next</p>');
        $this->assertSame(\array_column($ref['trace'], 'y')[3] ?? null, \array_column($doc['trace'], 'y')[3] ?? null);
        $this->assertEqualsWithDelta($ref['end'], $doc['end'], self::DELTA);
    }

    /** @throws \Throwable */
    public function testRelativeTopAndBottomMoveInlineText(): void
    {
        $this->assertShiftedLike(
            '<p>a<span style="position:relative;top:1mm">b</span>c'
            . '<span style="position:relative;bottom:2mm">d</span>e'
            . '<span style="position:relative;top:1mm;bottom:3mm">f</span>g</p>',
            '<p>a<span>b</span>c<span>d</span>e<span>f</span>g</p>',
            ['b' => 1.0, 'd' => -2.0, 'f' => 1.0],
        );
    }

    /** @throws \Throwable */
    public function testRelativeInlineBlockKeepsTheMarginOffset(): void
    {
        $obj = new TestableHTML();
        $this->initFontAndPage($obj);
        $dom = $obj->exposeGetHTMLStoredDOM(
            '<p><span style="display:inline-block;position:relative;top:2mm">a</span>'
            . '<span style="position:relative;top:2mm">b</span></p>',
            false,
        );

        $nodes = [];
        foreach ($dom as $node) {
            if (!$node['tag'] || !$node['opening'] || $node['value'] !== 'span') {
                continue;
            }

            $nodes[] = $node;
        }

        $this->assertCount(2, $nodes);
        $inlineBlock = $nodes[0] ?? [];
        $inline = $nodes[1] ?? [];
        $this->assertEqualsWithDelta(2.0, $inlineBlock['margin']['T'] ?? 0.0, self::DELTA);
        $this->assertArrayNotHasKey('baselineoffset', $inlineBlock);
        $this->assertSame(0.0, $inline['margin']['T'] ?? null);
        $this->assertEqualsWithDelta(2.0 / self::MM_PER_PT, $inline['baselineoffset'] ?? 0.0, 1e-9);
    }

    /** @throws \Throwable */
    public function testRightToLeftRunAppliesVerticalAlignAndRelativeOffsets(): void
    {
        $this->assertShiftedLike(
            '<p dir="rtl">abc<span style="vertical-align:2mm">s</span>def'
            . '<span style="position:relative;top:1mm">t</span>ghi</p>',
            '<p dir="rtl">abc<span>s</span>def<span>t</span>ghi</p>',
            ['s' => -2.0, 't' => 1.0],
        );
    }
}
