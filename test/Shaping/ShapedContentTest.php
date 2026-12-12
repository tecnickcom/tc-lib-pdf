<?php

/**
 * ShapedContentTest.php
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

use Com\Tecnick\Pdf\Exception as PdfException;
use Com\Tecnick\Pdf\Shaping\ShapedContent;
use Com\Tecnick\Pdf\Shaping\ShapedGlyph;
use Com\Tecnick\Pdf\Shaping\ShapedRun;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Text showing operators of shaped runs.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class ShapedContentTest extends TestUtil
{
    /**
     * Returns a run from glyph index, advance, x offset, y offset and y advance tuples.
     *
     * @param list<array{int, float, float, float, float}> $glyphs
     * @param bool $rightToLeft True to read the glyphs from right to left.
     *
     * @throws PdfException
     */
    private static function makeRun(array $glyphs, bool $rightToLeft = false): ShapedRun
    {
        $list = [];
        foreach ($glyphs as $glyph) {
            $list[] = new ShapedGlyph($glyph[0], $glyph[1], $glyph[2], $glyph[3], $glyph[4], '');
        }

        return ShapedRun::fromGlyphTexts($list, '', 0, $rightToLeft);
    }

    /**
     * @throws \Throwable
     */
    public function testNoAdjustmentWhenTheAdvancesMatchTheWidths(): void
    {
        $run = self::makeRun([[2, 500, 0, 0, 0], [3, 300, 0, 0, 0]]);

        $this->assertSame('0 Tc [<0002> <0003>] TJ', ShapedContent::getOperators(
            $run,
            [2, 3],
            [500.0, 300.0],
            1000,
            10,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testAdvancesAndOffsetsDifferentFromTheWidths(): void
    {
        // 2000 units per em: the second glyph is drawn at (1000 + 100) / 2 = 550.
        $run = self::makeRun([[2, 1000, 0, 0, 0], [3, 600, 100, 0, 0]]);

        $this->assertSame('0 Tc [<0002> -150 <0003>] TJ', ShapedContent::getOperators(
            $run,
            [2, 3],
            [400.0, 250.0],
            2000,
            10,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testZeroAdvanceMarkOverItsBase(): void
    {
        $run = self::makeRun([[4, 600, 0, 0, 0], [5, 0, -450, 200, 0], [6, 500, 0, 0, 0]]);

        // The mark is drawn at 150 and 2.4 points up; the next glyph at 600 on the baseline.
        $this->assertSame('0 Tc [<0004>] TJ 2.4 Ts [450 <0005>] TJ 0 Ts [-450 <0006>] TJ', ShapedContent::getOperators(
            $run,
            [4, 5, 6],
            [600.0, 0.0, 500.0],
            1000,
            12,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testRiseOfTheRunIsResetAfterIt(): void
    {
        $run = self::makeRun([[2, 500, 0, 0, 0], [3, 500, 0, 100, 0]]);

        $this->assertSame('0 Tc 3 Ts [<0002>] TJ 4 Ts [<0003>] TJ 0 Ts', ShapedContent::getOperators(
            $run,
            [2, 3],
            [500.0, 500.0],
            1000,
            10,
            3,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testVerticalAdvanceMovesTheNextGlyphs(): void
    {
        $run = self::makeRun([[2, 500, 0, 0, -50], [3, 500, 0, 0, 0], [7, 500, 0, 50, 0]]);

        $this->assertSame('0 Tc [<0002>] TJ -0.5 Ts [<0003>] TJ 0 Ts [<0007>] TJ', ShapedContent::getOperators(
            $run,
            [2, 3, 7],
            [500.0, 500.0, 500.0],
            1000,
            10,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testRightToLeftGlyphsAreWrittenInReadingOrder(): void
    {
        $run = self::makeRun([[2, 500, 0, 0, 0], [3, 500, 0, 0, 0], [5, 0, -300, 100, 0]], true);

        // The mark (drawn at 700) first, then 3 at 500 and 2 at 0.
        $this->assertSame('0 Tc 1 Ts [-700 <0005>] TJ 0 Ts [200 <0003> 1000 <0002>] TJ', ShapedContent::getOperators(
            $run,
            [2, 3, 5],
            [500.0, 500.0, 0.0],
            1000,
            10,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenGlyphKeepsItsAdvance(): void
    {
        $run = self::makeRun([[2, 500, 0, 0, 0], [0, 500, 0, 0, 0], [3, 500, 0, 0, 0]]);

        $this->assertSame('0 Tc [<0002> -500 <0003>] TJ', ShapedContent::getOperators(
            $run,
            [2, null, 3],
            [500.0, 500.0, 500.0],
            1000,
            10,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testRunUnitsInPoints(): void
    {
        // A run in points for a 12 point font: 6 points is half an em.
        $run = self::makeRun([[2, 6, 0, 0, 0], [65535, 6, 0, 1.2, 0], [65535, 6, 0, 1.2, 0]]);

        $this->assertSame('0 Tc [<0002>] TJ 1.2 Ts [-100 <FFFF> -500 <FFFF>] TJ 0 Ts', ShapedContent::getOperators(
            $run,
            [2, 65535, 65535],
            [400.0, 0.0, 0.0],
            12,
            12,
        ));
    }

    /**
     * @throws \Throwable
     */
    public function testRoundedAdjustmentsDoNotDrift(): void
    {
        $glyphs = \array_fill(0, 1000, [2, 1000.0004, 0.0, 0.0, 0.0]);
        $out = ShapedContent::getOperators(
            self::makeRun($glyphs),
            \array_fill(0, 1000, 2),
            \array_fill(0, 1000, 1000.0),
            1000,
            10,
        );

        $matches = [];
        $this->assertSame(1, \preg_match('/^0 Tc \[(.*)\] TJ$/', $out, $matches));
        $items = \explode(' ', $matches[1] ?? '');
        $pos = 0.0;
        $last = 0.0;
        foreach ($items as $item) {
            if ($item === '<0002>') {
                $last = $pos;
                $pos += 1000;
                continue;
            }

            if (!\is_numeric($item)) {
                $this->fail('Unexpected TJ item ' . $item);
            }

            $pos -= (float) $item;
        }

        $this->assertEqualsWithDelta(999 * 1000.0004, $last, 0.0005);
        $this->assertLessThan(1000, \count($items) - 1000);
    }

    /**
     * @return array<string, array{list<int|null>, list<float>, float, float, string}>
     */
    public static function invalidInputProvider(): array
    {
        return [
            'missing code' => [
                [2],
                [500.0, 500.0],
                1000,
                10,
                'The codes and widths of a shaped run must match its glyphs',
            ],
            'missing width' => [
                [2, 3],
                [500.0],
                1000,
                10,
                'The codes and widths of a shaped run must match its glyphs',
            ],
            'zero units per em' => [
                [2, 3],
                [500.0, 500.0],
                0,
                10,
                'The units per em, font size and rise of a shaped run must be finite numbers',
            ],
            'infinite font size' => [
                [2, 3],
                [500.0, 500.0],
                1000,
                \INF,
                'The units per em, font size and rise of a shaped run must be finite numbers',
            ],
            'code above 16 bits' => [
                [2, 65536],
                [500.0, 500.0],
                1000,
                10,
                'The character code of the glyph 1 is outside the 0..65535 range',
            ],
            'negative code' => [
                [-1, 3],
                [500.0, 500.0],
                1000,
                10,
                'The character code of the glyph 0 is outside the 0..65535 range',
            ],
        ];
    }

    /**
     * @param list<int|null> $codes
     * @param list<float>    $widths
     *
     * @throws \Throwable
     */
    #[DataProvider('invalidInputProvider')]
    public function testRejectsInvalidInput(
        array $codes,
        array $widths,
        float $unitsPerEm,
        float $fontSize,
        string $message,
    ): void {
        $run = self::makeRun([[2, 500, 0, 0, 0], [3, 500, 0, 0, 0]]);

        $this->expectException(PdfException::class);
        $this->expectExceptionMessageMatches('/' . \preg_quote($message, '/') . '/');
        ShapedContent::getOperators($run, $codes, $widths, $unitsPerEm, $fontSize);
    }

    /**
     * @throws \Throwable
     */
    public function testRejectsAnInfiniteRise(): void
    {
        $run = self::makeRun([[2, 500, 0, 0, 0]]);

        $this->expectException(PdfException::class);
        ShapedContent::getOperators($run, [2], [500.0], 1000, 10, \NAN);
    }
}
