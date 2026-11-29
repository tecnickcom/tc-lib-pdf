<?php

/**
 * HTMLSubSupBaselineTest.php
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
 * Vertical position of HTML sub and sup content and of the text that follows it.
 *
 * Each case renders a document and a reference where the shifted element is replaced
 * by an unshifted span of the same font size. The line layout is the same in both, so
 * every fragment is at the same position, except the sub/sup content, which is moved
 * by the expected offset.
 *
 * @since       2026-11-29
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class HTMLSubSupBaselineTest extends TestUtil
{
    /**
     * Raise of a sup element in mm for a 10 pt parent font.
     */
    private const SUP_RAISE_MM = 2.0;

    /**
     * Drop of a sub element in mm for a 10 pt parent font.
     */
    private const SUB_DROP_MM = 2.0 / 3.0;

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
    private function render(string $html, string $unit = 'mm', float $width = 60.0): array
    {
        $obj = new TestableHTMLBBoxProbe($unit);
        $this->initFontAndPage($obj);
        $obj->exposeResetBBoxTrace();
        $out = $obj->getHTMLCell($html, 0, 0, $width, 0);
        $trace = [];
        foreach ($obj->exposeGetBBoxTrace() as $entry) {
            $trace[] = ['txt' => $entry['txt'], 'y' => $entry['in_y']];
        }

        return ['trace' => $trace, 'end' => $obj->getLastHTMLCellEnd()['y'], 'out' => $out];
    }

    /**
     * Asserts that the document matches the reference fragment by fragment, with the
     * fragments listed in $shifted moved by the given offset (user units, positive down).
     *
     * @param array<string, float> $shifted Offset by fragment text.
     *
     * @throws \Throwable
     */
    private function assertShiftedLike(string $html, string $reference, array $shifted, float $width = 60.0): void
    {
        $doc = $this->render($html, 'mm', $width);
        $ref = $this->render($reference, 'mm', $width);

        $this->assertSame(\array_column($ref['trace'], 'txt'), \array_column($doc['trace'], 'txt'));
        foreach ($doc['trace'] as $idx => $frag) {
            $expected = ($ref['trace'][$idx]['y'] ?? 0.0) + ($shifted[$frag['txt']] ?? 0.0);
            $this->assertEqualsWithDelta($expected, $frag['y'], self::DELTA, 'fragment "' . $frag['txt'] . '"');
        }

        // A lowered glyph box can extend the bottom of the last line, never by more than the drop.
        $drop = \max([0.0, ...\array_values($shifted)]);
        $this->assertGreaterThanOrEqual($ref['end'] - self::DELTA, $doc['end'], 'cell end');
        $this->assertLessThanOrEqual($ref['end'] + $drop + self::DELTA, $doc['end'], 'cell end');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function fontSizeProvider(): array
    {
        return [
            'half' => ['50%'],
            'same' => ['100%'],
            'larger' => ['150%'],
            'points' => ['8pt'],
        ];
    }

    /** @throws \Throwable */
    public function testDefaultSupAndSubKeepTheirOffset(): void
    {
        $this->assertShiftedLike(
            '<p>a<sup>b</sup>c<sub>d</sub>e</p>',
            '<p>a<small>b</small>c<small>d</small>e</p>',
            ['b' => -self::SUP_RAISE_MM, 'd' => self::SUB_DROP_MM],
        );
    }

    /** @throws \Throwable */
    public function testIssueCaseKeepsTheBaselineAfterEachSup(): void
    {
        $this->assertShiftedLike(
            '<style>sup { font-size: 50%; }</style><p>Opening hours 9<sup>00</sup>17<sup>01</sup> each day.</p>',
            '<p>Opening hours 9<span style="font-size:50%">00</span>17<span style="font-size:50%">01</span>'
            . ' each day.</p>',
            ['00' => -self::SUP_RAISE_MM, '01' => -self::SUP_RAISE_MM],
            50.0,
        );
    }

    /** @throws \Throwable */
    #[DataProvider('fontSizeProvider')]
    public function testCustomSupSizeDoesNotMoveTheFollowingText(string $size): void
    {
        $this->assertShiftedLike(
            '<style>sup { font-size: ' . $size . '; }</style><p>a<sup>b</sup>c<sup>d</sup>e<sup>f</sup>g</p>',
            '<p>a<span style="font-size:'
            . $size
            . '">b</span>c<span style="font-size:'
            . $size
            . '">d</span>e'
            . '<span style="font-size:'
            . $size
            . '">f</span>g</p>',
            ['b' => -self::SUP_RAISE_MM, 'd' => -self::SUP_RAISE_MM, 'f' => -self::SUP_RAISE_MM],
        );
    }

    /** @throws \Throwable */
    #[DataProvider('fontSizeProvider')]
    public function testCustomSubSizeDoesNotMoveTheFollowingText(string $size): void
    {
        $this->assertShiftedLike(
            '<style>sub { font-size: ' . $size . '; }</style><p>a<sub>b</sub>c<sub>d</sub>e</p>',
            '<p>a<span style="font-size:' . $size . '">b</span>c<span style="font-size:' . $size . '">d</span>e</p>',
            ['b' => self::SUB_DROP_MM, 'd' => self::SUB_DROP_MM],
        );
    }

    /** @throws \Throwable */
    public function testInlineStyleFontSize(): void
    {
        $this->assertShiftedLike(
            '<p>a<sup style="font-size:5pt">b</sup>c</p>',
            '<p>a<span style="font-size:5pt">b</span>c</p>',
            ['b' => -self::SUP_RAISE_MM],
        );
    }

    /** @throws \Throwable */
    public function testOffsetIsRelativeToTheParentFontSize(): void
    {
        $this->assertShiftedLike(
            '<p><span style="font-size:20pt">a<sup>b</sup>c</span></p>',
            '<p><span style="font-size:20pt">a<small>b</small>c</span></p>',
            ['b' => -2.0 * self::SUP_RAISE_MM],
        );
    }

    /** @throws \Throwable */
    public function testNestedElementsAddUpAndReturnToEachParentBaseline(): void
    {
        // The inner sup is raised by 0.2 of its 5 pt parent (1 mm) above the outer one.
        $this->assertShiftedLike(
            '<style>sup { font-size: 50%; }</style><p>a<sup>b<sup>c</sup>d<sub>e</sub>f</sup>g</p>',
            '<p>a<span style="font-size:50%">b<span style="font-size:50%">c</span>d<small>e</small>f</span>g</p>',
            [
                'b' => -self::SUP_RAISE_MM,
                'c' => -1.5 * self::SUP_RAISE_MM,
                'd' => -self::SUP_RAISE_MM,
                'e' => -self::SUP_RAISE_MM + (self::SUB_DROP_MM / 2.0),
                'f' => -self::SUP_RAISE_MM,
            ],
        );
    }

    /** @throws \Throwable */
    public function testSupInsideSubReturnsToTheSubBaseline(): void
    {
        $this->assertShiftedLike(
            '<p>a<sub>b<sup>c</sup>d</sub>e</p>',
            '<p>a<small>b<small>c</small>d</small>e</p>',
            [
                'b' => self::SUB_DROP_MM,
                'c' => self::SUB_DROP_MM - ((self::SUP_RAISE_MM * 2.0) / 3.0),
                'd' => self::SUB_DROP_MM,
            ],
        );
    }

    /** @throws \Throwable */
    public function testWrappedSupKeepsTheLineTopOfTheFollowingText(): void
    {
        $words = 'one two three four five six seven eight nine ten eleven twelve';
        $doc = $this->render('<p>start <sup>' . $words . '</sup> after the superscript</p>', 'mm', 30.0);
        $ref = $this->render('<p>start <small>' . $words . '</small> after the superscript</p>', 'mm', 30.0);

        $this->assertSame(\array_column($ref['trace'], 'txt'), \array_column($doc['trace'], 'txt'));
        $this->assertGreaterThanOrEqual(3, \count($doc['trace']));
        $this->assertGreaterThan(5.0, $doc['end']);
        foreach ($doc['trace'] as $idx => $frag) {
            $shift = \str_contains($words, \trim($frag['txt'])) ? -self::SUP_RAISE_MM : 0.0;
            $this->assertEqualsWithDelta(
                ($ref['trace'][$idx]['y'] ?? 0.0) + $shift,
                $frag['y'],
                self::DELTA,
                'fragment "' . $frag['txt'] . '"',
            );
        }

        $this->assertEqualsWithDelta($ref['end'], $doc['end'], self::DELTA);
    }

    /**
     * @return array<string, array{0: string, 1: float}>
     */
    public static function unitProvider(): array
    {
        return [
            'millimeter' => ['mm', 72.0 / 25.4],
            'point' => ['pt', 1.0],
            'inch' => ['in', 72.0],
        ];
    }

    /** @throws \Throwable */
    #[DataProvider('unitProvider')]
    public function testOffsetDoesNotDependOnTheUnit(string $unit, float $ptPerUnit): void
    {
        $width = (60.0 * (72.0 / 25.4)) / $ptPerUnit;
        $doc = $this->render('<p>a<sup>b</sup>c<sub>d</sub>e</p>', $unit, $width);
        $ref = $this->render('<p>a<small>b</small>c<small>d</small>e</p>', $unit, $width);

        $this->assertCount(5, $doc['trace']);
        $offsets = [];
        foreach ($doc['trace'] as $idx => $frag) {
            $offsets[] = ($frag['y'] - ($ref['trace'][$idx]['y'] ?? 0.0)) * $ptPerUnit;
        }

        $raise = (self::SUP_RAISE_MM * 72.0) / 25.4;
        $drop = (self::SUB_DROP_MM * 72.0) / 25.4;
        $expected = [0.0, -$raise, 0.0, $drop, 0.0];
        foreach ($expected as $idx => $value) {
            $this->assertEqualsWithDelta($value, $offsets[$idx] ?? null, 1e-4);
        }
    }

    /** @throws \Throwable */
    public function testRightToLeftRunShiftsSupAndSub(): void
    {
        $this->assertShiftedLike(
            '<p dir="rtl">abc<sup>s</sup>def<sub>t</sub>ghi</p>',
            '<p dir="rtl">abc<small>s</small>def<small>t</small>ghi</p>',
            ['s' => -self::SUP_RAISE_MM, 't' => self::SUB_DROP_MM],
        );
    }

    /** @throws \Throwable */
    public function testHebrewRunShiftsSupAndSub(): void
    {
        $hebrew = "\u{05E9}\u{05DC}\u{05D5}\u{05DD}";
        $this->assertShiftedLike(
            '<p dir="rtl" style="font-family:dejavusans">' . $hebrew . '<sup>s</sup>' . $hebrew . '<sub>t</sub>x</p>',
            '<p dir="rtl" style="font-family:dejavusans">'
            . $hebrew
            . '<small>s</small>'
            . $hebrew
            . '<small>t</small>x</p>',
            ['s' => -self::SUP_RAISE_MM, 't' => self::SUB_DROP_MM],
        );
    }

    /** @throws \Throwable */
    public function testImageInsideSupIsRaised(): void
    {
        $path = \realpath(__DIR__ . '/../examples/images/200x100_GRAY.jpg');
        $this->assertIsString($path);
        $img = '<img src="' . $path . '" width="4" height="2"/>';
        $doc = $this->render('<p>a<sup>' . $img . '</sup>b</p>');
        $ref = $this->render('<p>a' . $img . 'b</p>');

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
        $this->assertEqualsWithDelta((self::SUP_RAISE_MM * 72.0) / 25.4, (float) $docy - (float) $refy, 1e-4);
        $this->assertSame(\array_column($ref['trace'], 'y'), \array_column($doc['trace'], 'y'));
    }

    /** @throws \Throwable */
    public function testPageBreakInsideSupKeepsTheOffset(): void
    {
        $words = \str_repeat('word ', 150);
        $traces = [];
        foreach (['sup', 'small'] as $tag) {
            $obj = new TestableHTMLBBoxProbe();
            $this->initFontAndPage($obj);
            $obj->exposeResetBBoxTrace();
            $obj->addHTMLCell('<p>start<' . $tag . '>' . $words . '</' . $tag . '>after</p><p>next</p>', 10, 270, 50);
            $traces[$tag] = $obj->exposeGetBBoxTrace();
            $this->assertGreaterThan(0, $obj->getLastHTMLCellEnd()['page']);
        }

        $this->assertSame(\array_column($traces['small'], 'txt'), \array_column($traces['sup'], 'txt'));
        foreach ($traces['sup'] as $idx => $frag) {
            $shift =
                \trim($frag['txt']) !== '' && \trim(\str_replace('word', '', $frag['txt'])) === ''
                    ? -self::SUP_RAISE_MM
                    : 0.0;
            $this->assertEqualsWithDelta(
                ($traces['small'][$idx]['in_y'] ?? 0.0) + $shift,
                $frag['in_y'],
                self::DELTA,
                'fragment ' . $idx,
            );
        }
    }
}
