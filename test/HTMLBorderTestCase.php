<?php

/**
 * HTMLBorderTestCase.php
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
 * Helpers that render HTML and read the geometry of the painted borders, the text
 * positions and the annotation rectangles from the uncompressed output.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
abstract class HTMLBorderTestCase extends TestUtil
{
    /**
     * Points per millimetre.
     */
    protected const float PT = 72 / 25.4;

    /**
     * Height of an A4 page in points.
     */
    protected const float PAGE_H = 841.889764;

    /**
     * Render HTML in a cell at (15, 20) mm and return the uncompressed output.
     *
     * @throws \Throwable
     */
    protected function renderHTML(string $html, float $width = 120, string $mode = ''): string
    {
        return $this->renderHTMLDocument($html, $width, $mode)->getOutPDFString();
    }

    /**
     * Render HTML in a cell at (15, 20) mm of a new document, or of the given one, and
     * return the document.
     *
     * @throws \Throwable
     */
    protected function renderHTMLDocument(
        string $html,
        float $width = 120,
        string $mode = '',
        ?Tcpdf $pdf = null,
    ): Tcpdf {
        self::setUpFontsPath();
        $pdf ??= new Tcpdf('mm', true, false, false, $mode);
        $pdf->setTitle('Border boxes');
        $pdf->setLanguage('en');
        $fontdata = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);
        $pdf->addHTMLCell($html, 15, 20, $width);

        return $pdf;
    }

    /**
     * Return the content streams of the pages that draw text.
     *
     * @return list<string>
     */
    protected function getPageStreams(string $out): array
    {
        $matches = [];
        \preg_match_all('/stream\n(.*?)endstream/s', $out, $matches);
        return \array_values(\array_filter($matches[1] ?? [], static fn(string $stream): bool => \str_contains(
            $stream,
            ' Tj ET',
        )));
    }

    /**
     * Return the baseline position of each text string drawn, keyed by the trimmed
     * string, in millimetres from the top-left page corner.
     *
     * @return array<string, array{0: float, 1: float}>
     */
    protected function getTextPos(string $out): array
    {
        $lines = \explode("\n", $out);
        $offsets = $this->getLineOffsets($lines);
        $pos = [];
        foreach ($lines as $idx => $line) {
            $matches = [];
            \preg_match_all('/BT 0 Tr ([-0-9.]+) ([-0-9.]+) Td \((.*?)\) Tj ET/', $line, $matches, \PREG_SET_ORDER);
            $off = $offsets[$idx] ?? [0.0, 0.0];
            foreach ($matches as $match) {
                $pos[\trim($match[3] ?? '')] = $this->toPageMM(
                    \floatval($match[1] ?? '0') + $off[0],
                    \floatval($match[2] ?? '0') + $off[1],
                );
            }
        }

        return $pos;
    }

    /**
     * Return the consecutive paths filled after each occurrence of a fill colour operator:
     * the points of each path in millimetres from the top-left page corner, and for
     * each point whether it starts a subpath. The corners of a rectangle are returned as
     * four points.
     *
     * @return list<array{points: list<array{0: float, 1: float}>, op: string, starts: list<bool>}>
     */
    protected function getFilledPaths(string $out, string $color): array
    {
        /** @var list<array{points: list<array{0: float, 1: float}>, op: string, starts: list<bool>}> $paths */
        $paths = [];
        $lines = \explode("\n", $out);
        $offsets = $this->getLineOffsets($lines);
        $count = \count($lines);
        for ($idx = 0; $idx < $count; ++$idx) {
            if (($lines[$idx] ?? '') !== $color) {
                continue;
            }

            $off = $offsets[$idx] ?? [0.0, 0.0];
            $points = [];
            $starts = [];
            for ($next = $idx + 1; $next < $count; ++$next) {
                $line = $lines[$next] ?? '';
                if (\preg_match('/^(f|f\*)$/', $line) === 1) {
                    $paths[] = ['points' => $points, 'op' => $line, 'starts' => $starts];
                    $points = [];
                    $starts = [];
                    continue;
                }

                $nums = \array_map(\floatval(...), \explode(' ', $line));
                if (\str_ends_with($line, ' re')) {
                    $posx = $nums[0] + $off[0];
                    $posy = ($nums[1] ?? 0.0) + $off[1];
                    $width = $nums[2] ?? 0.0;
                    $height = $nums[3] ?? 0.0;
                    $points[] = $this->toPageMM($posx, $posy);
                    $points[] = $this->toPageMM($posx + $width, $posy);
                    $points[] = $this->toPageMM($posx + $width, $posy + $height);
                    $points[] = $this->toPageMM($posx, $posy + $height);
                    \array_push($starts, true, false, false, false);
                    continue;
                }

                if (\preg_match('/ (m|l)$/', $line) === 1) {
                    $points[] = $this->toPageMM($nums[0] + $off[0], ($nums[1] ?? 0.0) + $off[1]);
                    $starts[] = \str_ends_with($line, ' m');
                    continue;
                }

                if (\preg_match('/ c$/', $line) === 1) {
                    $points[] = $this->toPageMM(($nums[4] ?? 0.0) + $off[0], ($nums[5] ?? 0.0) + $off[1]);
                    $starts[] = false;
                    continue;
                }

                if ($line !== 'h') {
                    break;
                }
            }
        }

        return $paths;
    }

    /**
     * Return the subpaths filled after each occurrence of a fill colour operator: one
     * list of points for each rectangle and for each path started by a move.
     *
     * @return list<list<array{0: float, 1: float}>>
     */
    protected function getFilledSubpaths(string $out, string $color): array
    {
        $subpaths = [];
        foreach ($this->getFilledPaths($out, $color) as $path) {
            $current = [];
            foreach ($path['points'] as $idx => $point) {
                if (($path['starts'][$idx] ?? false) && $current !== []) {
                    $subpaths[] = $current;
                    $current = [];
                }

                $current[] = $point;
            }

            if ($current !== []) {
                $subpaths[] = $current;
            }
        }

        return $subpaths;
    }

    /**
     * Return the translation in points set by the "1 0 0 1 x y cm" operators in
     * effect at each line.
     *
     * @param list<string> $lines Output lines.
     *
     * @return list<array{0: float, 1: float}>
     */
    protected function getLineOffsets(array $lines): array
    {
        /** @var list<array{0: float, 1: float}> $stack */
        $stack = [];
        $cur = [0.0, 0.0];
        $offsets = [];
        foreach ($lines as $line) {
            $line = \trim($line);
            $match = [];
            if ($line === 'q') {
                $stack[] = $cur;
            } elseif ($line === 'Q') {
                $cur = \array_pop($stack) ?? [0.0, 0.0];
            } elseif (\preg_match('/^1 0 0 1 ([-0-9.]+) ([-0-9.]+) cm$/', $line, $match) === 1) {
                $cur = [$cur[0] + \floatval($match[1] ?? '0'), $cur[1] + \floatval($match[2] ?? '0')];
            } elseif (\str_starts_with($line, 'endstream')) {
                $stack = [];
                $cur = [0.0, 0.0];
            }

            $offsets[] = $cur;
        }

        return $offsets;
    }

    /**
     * Convert a point in user space points to millimetres from the top-left page corner.
     *
     * @return array{0: float, 1: float}
     */
    protected function toPageMM(float $posx, float $posy): array
    {
        return [$posx / self::PT, (self::PAGE_H - $posy) / self::PT];
    }

    /**
     * Return the bounding box [left, top, right, bottom] of a list of points.
     *
     * @param list<array{0: float, 1: float}> $points
     *
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    protected function getBounds(array $points): array
    {
        $xs = \array_column($points, 0);
        $ys = \array_column($points, 1);
        if ($xs === [] || $ys === []) {
            return [0.0, 0.0, 0.0, 0.0];
        }

        return [\min($xs), \min($ys), \max($xs), \max($ys)];
    }

    /**
     * Return the annotation rectangles [left, top, right, bottom] in millimetres from
     * the top-left page corner.
     *
     * @return list<array{0: float, 1: float, 2: float, 3: float}>
     */
    protected function getAnnotRects(string $out): array
    {
        $matches = [];
        \preg_match_all('/\/Rect \[([-0-9.]+) ([-0-9.]+) ([-0-9.]+) ([-0-9.]+)\]/', $out, $matches, \PREG_SET_ORDER);
        $rects = [];
        foreach ($matches as $match) {
            $rects[] = [
                \floatval($match[1] ?? '0') / self::PT,
                (self::PAGE_H - \floatval($match[4] ?? '0')) / self::PT,
                \floatval($match[3] ?? '0') / self::PT,
                (self::PAGE_H - \floatval($match[2] ?? '0')) / self::PT,
            ];
        }

        return $rects;
    }

    /**
     * Assert that a list of points contains the given point, within 0.01 mm.
     *
     * @param list<array{0: float, 1: float}> $points
     */
    protected function assertHasPoint(array $points, float $posx, float $posy): void
    {
        $found = \array_filter(
            $points,
            static fn(array $point): bool => \abs($point[0] - $posx) < 0.01 && \abs($point[1] - $posy) < 0.01,
        );
        $this->assertNotEmpty($found, \sprintf('Point (%.3F, %.3F) not found.', $posx, $posy));
    }

    /**
     * Assert that the leading values of a bounding box match within 0.01 mm.
     *
     * @param array<int, float> $expected
     * @param array<int, float> $actual
     */
    protected function assertBounds(array $expected, array $actual): void
    {
        foreach ($expected as $idx => $value) {
            $this->assertEqualsWithDelta($value, $actual[$idx] ?? \NAN, 0.01);
        }
    }

    /**
     * Assert that the q and Q operators of a content stream are balanced.
     */
    protected function assertBalancedGraphicsState(string $stream): void
    {
        $depth = 0;
        foreach (\explode("\n", $stream) as $line) {
            $line = \trim($line);
            if ($line === 'q' || \str_ends_with($line, ' q') || \str_starts_with($line, 'q ')) {
                ++$depth;
            }

            if ($line === 'Q' || \str_ends_with($line, ' Q') || \str_starts_with($line, 'Q ')) {
                --$depth;
                $this->assertGreaterThanOrEqual(0, $depth);
            }
        }

        $this->assertSame(0, $depth);
    }
}
