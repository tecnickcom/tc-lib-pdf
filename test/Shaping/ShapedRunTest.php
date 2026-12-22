<?php

/**
 * ShapedRunTest.php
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
use Com\Tecnick\Pdf\Shaping\ClusterUnit;
use Com\Tecnick\Pdf\Shaping\ShapedGlyph;
use Com\Tecnick\Pdf\Shaping\ShapedRun;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Shaped runs and the glyph texts derived from clusters.
 *
 * The text "m\u{00F6}\u{10348}n" has its characters at the UTF-8 bytes 0, 1, 3 and 7, the
 * UTF-16 code units 0, 1, 2 and 4, and the codepoints 0, 1, 2 and 3.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class ShapedRunTest extends TestUtil
{
    private const string MIXED = "m\u{00F6}\u{10348}n";

    /**
     * Returns one glyph per cluster value.
     *
     * @param list<int> $clusters
     *
     * @return list<ShapedGlyph>
     *
     * @throws PdfException
     */
    private static function clustered(array $clusters): array
    {
        $glyphs = [];
        foreach ($clusters as $idx => $cluster) {
            $glyphs[] = new ShapedGlyph($idx + 1, 100, cluster: $cluster);
        }

        return $glyphs;
    }

    /**
     * @throws \Throwable
     */
    public function testFromGlyphTexts(): void
    {
        $run = ShapedRun::fromGlyphTexts(
            [
                new ShapedGlyph(3, 600.5, text: 'tr'),
                new ShapedGlyph(9, 0, 40, 120, text: ''),
                new ShapedGlyph(5, 410, text: "\u{0101}"),
            ],
            "tr\u{0101}",
            2000,
        );

        $this->assertSame(['tr', '', "\u{0101}"], $run->getGlyphTexts());
        $this->assertSame("tr\u{0101}", $run->getText());
        $this->assertSame(2000.0, $run->getUnitsPerEm());
        $this->assertSame(1010.5, $run->getAdvance());
        $this->assertCount(3, $run->getGlyphs());
        $this->assertSame(9, ($run->getGlyphs()[1] ?? null)?->gid);

        $this->assertSame([0, 1, 2], $run->getReadingOrder());

        $run = ShapedRun::fromGlyphTexts($run->getGlyphs(), "tr\u{0101}", 0, true);
        $this->assertSame([2, 1, 0], $run->getReadingOrder());

        $run = ShapedRun::fromGlyphTexts([new ShapedGlyph(3, 10, text: 'o')]);
        $this->assertSame('', $run->getText());
        $this->assertSame(0.0, $run->getUnitsPerEm());
    }

    /**
     * Glyph arrays with other keys are taken in their array order.
     *
     * @throws \Throwable
     */
    public function testGlyphArrayKeysAreNotKept(): void
    {
        $glyphs = [3 => new ShapedGlyph(2, 100, text: 'a'), 7 => new ShapedGlyph(3, 100, text: 'b')];
        $run = ShapedRun::fromGlyphTexts($glyphs, 'ab', 0, true);
        $this->assertSame([0, 1], \array_keys($run->getGlyphs()));
        $this->assertSame([1, 0], $run->getReadingOrder());

        $glyphs = ['x' => new ShapedGlyph(2, 100, cluster: 1), 'y' => new ShapedGlyph(3, 100, cluster: 0)];
        $run = ShapedRun::fromClusters($glyphs, 'ab', ClusterUnit::Codepoint);
        $this->assertSame(['b', 'a'], $run->getGlyphTexts());
        $this->assertSame([1, 0], $run->getReadingOrder());
    }

    /**
     * @return array<string, array{ClusterUnit, list<int>, int}>
     */
    public static function clusterUnitProvider(): array
    {
        return [
            'utf-8 bytes' => [ClusterUnit::Utf8Byte, [0, 1, 3, 7], 5],
            'utf-16 code units' => [ClusterUnit::Utf16CodeUnit, [0, 1, 2, 4], 3],
            'codepoints' => [ClusterUnit::Codepoint, [0, 1, 2, 3], 2],
        ];
    }

    /**
     * @param list<int> $clusters
     *
     * @throws \Throwable
     */
    #[DataProvider('clusterUnitProvider')]
    public function testEachClusterUnit(ClusterUnit $unit, array $clusters, int $offset): void
    {
        $run = ShapedRun::fromClusters(self::clustered($clusters), self::MIXED, $unit);
        $this->assertSame(['m', "\u{00F6}", "\u{10348}", 'n'], $run->getGlyphTexts());
        $this->assertSame(self::MIXED, $run->getText());

        // Cluster values counted in a longer text where the run text starts at $offset.
        $shifted = \array_map(static fn(int $cluster): int => $cluster + $offset, $clusters);
        $run = ShapedRun::fromClusters(self::clustered($shifted), self::MIXED, $unit, 0, $offset);
        $this->assertSame(['m', "\u{00F6}", "\u{10348}", 'n'], $run->getGlyphTexts());
    }

    /**
     * @return array<string, array{list<int>, string, list<string>}>
     */
    public static function clusterTextProvider(): array
    {
        return [
            'ligature' => [[0, 2], 'flo', ['fl', 'o']],
            'reordered glyph of a cluster' => [[2, 0, 2], 'zuk', ['k', 'zu', '']],
            'right to left' => [[3, 2, 0], 'abcd', ['d', 'c', 'ab']],
            'text before the first cluster' => [[2, 3], 'abcd', ['abc', 'd']],
            'repeated cluster' => [[0, 0, 0], 'yo', ['yo', '', '']],
        ];
    }

    /**
     * @param list<int>    $clusters
     * @param list<string> $expected
     *
     * @throws \Throwable
     */
    #[DataProvider('clusterTextProvider')]
    public function testClusterTexts(array $clusters, string $text, array $expected): void
    {
        $run = ShapedRun::fromClusters(self::clustered($clusters), $text, ClusterUnit::Utf8Byte);

        $this->assertSame($expected, $run->getGlyphTexts());
    }

    /**
     * @return array<string, array{list<int>, list<int>}>
     */
    public static function readingOrderProvider(): array
    {
        return [
            'left to right' => [[0, 1, 3], [0, 1, 2]],
            'right to left' => [[3, 2, 0], [2, 1, 0]],
            'reordered glyph of a cluster' => [[2, 0, 0, 3], [1, 2, 0, 3]],
            'right to left with a two-glyph cluster' => [[3, 1, 1, 0], [3, 1, 2, 0]],
        ];
    }

    /**
     * @param list<int> $clusters
     * @param list<int> $expected
     *
     * @throws \Throwable
     */
    #[DataProvider('readingOrderProvider')]
    public function testReadingOrderFollowsTheClusters(array $clusters, array $expected): void
    {
        $run = ShapedRun::fromClusters(self::clustered($clusters), 'abcd', ClusterUnit::Codepoint);

        $this->assertSame($expected, $run->getReadingOrder());
    }

    /**
     * @return array<string, array{callable(): ShapedRun, string}>
     */
    public static function invalidRunProvider(): array
    {
        return [
            'no glyph' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromGlyphTexts([]),
                'A shaped run needs at least one glyph',
            ],
            'no glyph in a cluster run' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters([], 'a', ClusterUnit::Codepoint),
                'A shaped run needs at least one glyph',
            ],
            'glyph without text' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromGlyphTexts([
                    new ShapedGlyph(1, 1, text: 'a'),
                    new ShapedGlyph(2, 1),
                ]),
                'The glyph 1 of a run built from glyph texts needs a text and no cluster',
            ],
            'glyph with a cluster in a text run' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromGlyphTexts([new ShapedGlyph(1, 1, text: 'a', cluster: 0)]),
                'The glyph 0 of a run built from glyph texts needs a text and no cluster',
            ],
            'invalid run text' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromGlyphTexts([new ShapedGlyph(1, 1, text: 'a')], "a\xFF"),
                'The shaped text is not valid UTF-8',
            ],
            'negative units per em' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromGlyphTexts([new ShapedGlyph(1, 1, text: 'a')], '', -1),
                'The units per em of a shaped run must be 0 or a positive finite number',
            ],
            'infinite units per em' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    [new ShapedGlyph(1, 1, cluster: 0)],
                    'a',
                    ClusterUnit::Codepoint,
                    \INF,
                ),
                'The units per em of a shaped run must be 0 or a positive finite number',
            ],
            'cluster run without text' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    [new ShapedGlyph(1, 1, cluster: 0)],
                    '',
                    ClusterUnit::Codepoint,
                ),
                'A run built from clusters needs a text',
            ],
            'invalid cluster run text' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    [new ShapedGlyph(1, 1, cluster: 0)],
                    "\u{FEFF}",
                    ClusterUnit::Codepoint,
                ),
                'The shaped text contains U+0000, U+FEFF or U+FFFE',
            ],
            'negative cluster offset' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    [new ShapedGlyph(1, 1, cluster: 0)],
                    'a',
                    ClusterUnit::Codepoint,
                    0,
                    -1,
                ),
                'The cluster offset is negative',
            ],
            'glyph without cluster' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    [new ShapedGlyph(1, 1, cluster: 0), new ShapedGlyph(2, 1)],
                    'a',
                    ClusterUnit::Codepoint,
                ),
                'The glyph 1 of a run built from clusters needs a cluster and no text',
            ],
            'glyph with a text in a cluster run' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    [new ShapedGlyph(1, 1, text: 'a', cluster: 0)],
                    'a',
                    ClusterUnit::Codepoint,
                ),
                'The glyph 0 of a run built from clusters needs a cluster and no text',
            ],
            'cluster at the end of the text' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    self::clustered([0, 4]),
                    self::MIXED,
                    ClusterUnit::Codepoint,
                ),
                'The cluster 4 of the glyph 1 is not the start of a character of the run text',
            ],
            'cluster inside a utf-8 character' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    self::clustered([0, 2]),
                    self::MIXED,
                    ClusterUnit::Utf8Byte,
                ),
                'The cluster 2 of the glyph 1 is not the start of a character of the run text',
            ],
            'cluster inside a surrogate pair' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    self::clustered([0, 1, 3]),
                    self::MIXED,
                    ClusterUnit::Utf16CodeUnit,
                ),
                'The cluster 3 of the glyph 2 is not the start of a character of the run text',
            ],
            'cluster before the cluster offset' => [
                /** @throws PdfException */
                static fn(): ShapedRun => ShapedRun::fromClusters(
                    self::clustered([5, 4]),
                    'ab',
                    ClusterUnit::Codepoint,
                    0,
                    5,
                ),
                'The cluster 4 of the glyph 1 is not the start of a character of the run text',
            ],
        ];
    }

    /**
     * @param callable(): ShapedRun $make
     *
     * @throws \Throwable
     */
    #[DataProvider('invalidRunProvider')]
    public function testRejectsInvalidRuns(callable $make, string $message): void
    {
        try {
            $make();
        } catch (PdfException $exc) {
            $this->assertSame($message, $exc->getMessage());
            return;
        }

        $this->fail('No exception for: ' . $message);
    }
}
