<?php

/**
 * HTMLBorderRadiusTest.php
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
 * CSS border-radius: parsing, corner radii and rounded boxes of blocks and tables.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * @phpstan-import-type THTMLAttrib from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type THTMLBorderRadius from \Com\Tecnick\Pdf\HTML
 */
class HTMLBorderRadiusTest extends TestUtil
{
    /**
     * Fill colour #336699 as written in the content stream.
     */
    private const string FILL = '0.200000 0.400000 0.600000 rg';

    /**
     * Border colour #993366 as written in the content stream: borders are filled.
     */
    private const string BORDER = '0.600000 0.200000 0.400000 rg';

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
     * Return the first opening node with the given tag name.
     *
     * @return THTMLAttrib
     *
     * @throws \Throwable
     */
    private function getNode(string $html, string $tag): array
    {
        $dom = $this->getTestObject()->exposeGetHTMLDOM($html);
        foreach ($dom as $node) {
            if ($node['tag'] && $node['opening'] && $node['value'] === $tag) {
                return $node;
            }
        }

        $this->fail('Missing node: ' . $tag);
    }

    /**
     * Return the border radius of the first div of the HTML.
     *
     * @return ?THTMLBorderRadius
     *
     * @throws \Throwable
     */
    private function getDivRadius(string $style): ?array
    {
        return $this->getNode('<div style="' . $style . '">Panel</div>', 'div')['border-radius'] ?? null;
    }

    /**
     * Return the horizontal and vertical radius values of each corner.
     *
     * @param ?THTMLBorderRadius $radius
     *
     * @return array<string, array{0: float, 1: float}>
     */
    private function getCornerValues(?array $radius): array
    {
        $this->assertNotNull($radius);
        $values = [];
        foreach (['TL', 'TR', 'BR', 'BL'] as $corner) {
            $values[$corner] = [
                \round($radius[$corner][0]['v'], 4),
                \round($radius[$corner][1]['v'], 4),
            ];
        }

        return $values;
    }

    /**
     * Render HTML in a 120 mm wide cell at (15, 20) mm and return the uncompressed output.
     *
     * @throws \Throwable
     */
    private function renderHTML(string $html, string $mode = ''): string
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, $mode);
        $pdf->setTitle('Rounded corners');
        $pdf->setLanguage('en');
        $fontdata = $pdf->font->insert($pdf->pon, 'helvetica', '', 10);
        $pdf->addPage();
        $pdf->page->addContent($fontdata['out']);
        $pdf->addHTMLCell($html, 15, 20, 120);

        return $pdf->getOutPDFString();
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
     * Return the lines that follow each occurrence of a colour operator, up to and
     * including the painting operator.
     *
     * @return list<list<string>>
     */
    private function getPaintedPaths(string $out, string $color): array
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
                $path[] = $line;
                if (\preg_match('/^(f|f\*|S|B|B\*)$/', $line) === 1) {
                    break;
                }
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
     * @throws \Throwable
     */
    public function testShorthandValuesExpandLikeMargin(): void
    {
        $this->assertSame(
            ['TL' => [2.0, 2.0], 'TR' => [2.0, 2.0], 'BR' => [2.0, 2.0], 'BL' => [2.0, 2.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:2mm')),
        );
        $this->assertSame(
            ['TL' => [1.0, 1.0], 'TR' => [3.0, 3.0], 'BR' => [1.0, 1.0], 'BL' => [3.0, 3.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:1mm 3mm')),
        );
        $this->assertSame(
            ['TL' => [1.0, 1.0], 'TR' => [2.0, 2.0], 'BR' => [3.0, 3.0], 'BL' => [2.0, 2.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:1mm 2mm 3mm')),
        );
        $this->assertSame(
            ['TL' => [1.0, 1.0], 'TR' => [2.0, 2.0], 'BR' => [3.0, 3.0], 'BL' => [4.0, 4.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:1mm 2mm 3mm 4mm')),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testSlashSeparatesTheVerticalRadii(): void
    {
        $this->assertSame(
            ['TL' => [6.0, 2.0], 'TR' => [6.0, 2.0], 'BR' => [6.0, 2.0], 'BL' => [6.0, 2.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:6mm / 2mm')),
        );
        $this->assertSame(
            ['TL' => [1.0, 5.0], 'TR' => [2.0, 6.0], 'BR' => [3.0, 5.0], 'BL' => [2.0, 6.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:1mm 2mm 3mm / 5mm 6mm')),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testLonghandsAndDeclarationOrder(): void
    {
        $this->assertSame(
            ['TL' => [0.0, 0.0], 'TR' => [3.0, 1.0], 'BR' => [0.0, 0.0], 'BL' => [0.0, 0.0]],
            $this->getCornerValues($this->getDivRadius('border-top-right-radius:3mm 1mm')),
        );
        $this->assertSame(
            ['TL' => [2.0, 2.0], 'TR' => [2.0, 2.0], 'BR' => [5.0, 5.0], 'BL' => [2.0, 2.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:2mm; border-bottom-right-radius:5mm')),
        );
        $this->assertSame(
            ['TL' => [2.0, 2.0], 'TR' => [2.0, 2.0], 'BR' => [2.0, 2.0], 'BL' => [2.0, 2.0]],
            $this->getCornerValues($this->getDivRadius('border-bottom-right-radius:5mm; border-radius:2mm')),
        );
        $this->assertSame(
            ['TL' => [2.0, 2.0], 'TR' => [2.0, 2.0], 'BR' => [5.0, 5.0], 'BL' => [2.0, 2.0]],
            $this->getCornerValues($this->getDivRadius('border-bottom-right-radius:5mm !important; border-radius:2mm')),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testUnitsAndPercentages(): void
    {
        $radius = $this->getDivRadius('border-radius:72pt 50% 10% / 25%');
        $this->assertNotNull($radius);
        $this->assertEqualsWithDelta(25.4, $radius['TL'][0]['v'], 0.001);
        $this->assertFalse($radius['TL'][0]['pct']);
        $this->assertEqualsWithDelta(0.5, $radius['TR'][0]['v'], 0.0001);
        $this->assertTrue($radius['TR'][0]['pct']);
        $this->assertEqualsWithDelta(0.1, $radius['BR'][0]['v'], 0.0001);
        $this->assertEqualsWithDelta(0.25, $radius['BL'][1]['v'], 0.0001);
        $this->assertTrue($radius['BL'][1]['pct']);
    }

    /**
     * @throws \Throwable
     */
    public function testInvalidAndZeroValuesLeaveSquareCorners(): void
    {
        foreach ([
            'border-radius:-2mm',
            'border-radius:1mm 2mm 3mm 4mm 5mm',
            'border-radius:1mm / 2mm / 3mm',
            'border-radius:auto',
            'border-radius:3qq',
            'border-radius:0',
            'border-radius:0mm 0 0% 0pt',
        ] as $style) {
            $this->assertNull($this->getDivRadius($style), $style);
        }

        $this->assertSame(
            ['TL' => [4.0, 4.0], 'TR' => [0.0, 0.0], 'BR' => [0.0, 0.0], 'BL' => [0.0, 0.0]],
            $this->getCornerValues($this->getDivRadius('border-radius:-1mm; border-top-left-radius:4mm')),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRadiusIsNotInheritedUnlessRequested(): void
    {
        $html = '<div style="border-radius:3mm"><p>Plain</p><p style="border-radius:inherit">Copy</p></div>';
        $dom = $this->getTestObject()->exposeGetHTMLDOM($html);
        $paragraphs = \array_values(\array_filter(
            $dom,
            static fn(array $node): bool => $node['tag'] && $node['opening'] && $node['value'] === 'p',
        ));
        $this->assertCount(2, $paragraphs);
        $this->assertArrayNotHasKey('border-radius', $paragraphs[0] ?? []);
        $this->assertSame(
            ['TL' => [3.0, 3.0], 'TR' => [3.0, 3.0], 'BR' => [3.0, 3.0], 'BL' => [3.0, 3.0]],
            $this->getCornerValues($paragraphs[1]['border-radius'] ?? null),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testStyleSheetRuleApplies(): void
    {
        $node = $this->getNode('<style>.card { border-radius: 1mm 2mm; }</style><div class="card">Panel</div>', 'div');
        $this->assertSame(
            ['TL' => [1.0, 1.0], 'TR' => [2.0, 2.0], 'BR' => [1.0, 1.0], 'BL' => [2.0, 2.0]],
            $this->getCornerValues($node['border-radius'] ?? null),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRadiiResolution(): void
    {
        $obj = $this->getTestObject();
        $spec = [
            'TL' => [['v' => 0.5, 'pct' => true], ['v' => 0.25, 'pct' => true]],
            'TR' => [['v' => 2.0, 'pct' => false], ['v' => 0.0, 'pct' => false]],
            'BR' => [['v' => 3.0, 'pct' => false], ['v' => 1.0, 'pct' => false]],
            'BL' => [['v' => 1.0, 'pct' => false], ['v' => 1.0, 'pct' => false]],
        ];
        $all = ['TL' => true, 'TR' => true, 'BR' => true, 'BL' => true];
        $this->assertSame(
            ['TL' => [20.0, 5.0], 'BR' => [3.0, 1.0], 'BL' => [1.0, 1.0]],
            $obj->exposeResolveHTMLBorderRadii($spec, 40.0, 20.0, $all),
        );
        $this->assertSame([], $obj->exposeResolveHTMLBorderRadii($spec, 0.0, 20.0, $all));
        $this->assertSame(
            ['BR' => [3.0, 1.0], 'BL' => [1.0, 1.0]],
            $obj->exposeGetHTMLSlicedRadii($spec, 40.0, 20.0, true, false),
        );
        $this->assertSame(['TL' => [20.0, 5.0]], $obj->exposeGetHTMLSlicedRadii($spec, 40.0, 20.0, false, true));
        $this->assertSame([], $obj->exposeGetHTMLSlicedRadii(null, 40.0, 20.0, false, false));
        $this->assertSame(
            ['TL' => true, 'TR' => false, 'BR' => false, 'BL' => true],
            $obj->exposeGetHTMLEdgeCornerMask(true, false, false),
        );
        $this->assertSame(
            ['TL' => false, 'TR' => true, 'BR' => true, 'BL' => false],
            $obj->exposeGetHTMLEdgeCornerMask(true, false, true),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testRoundedBlockBackgroundAndBorder(): void
    {
        $out = $this->renderHTML('<div style="background-color:#336699;border:0.4mm solid #993366;border-radius:3mm;padding:2mm">'
        . 'Release notes</div>');
        $fills = $this->getPaths($out, self::FILL);
        $this->assertCount(1, $fills);
        $fill = $fills[0] ?? [];
        $this->assertSame(4, $this->countCurves($fill));
        $this->assertSame([], \array_filter($fill, static fn(string $line): bool => \str_ends_with($line, ' re')));

        // The border is a ring between the outer and the inner rounded outline.
        $rings = $this->getPaintedPaths($out, self::BORDER);
        $this->assertCount(1, $rings);
        $ring = $rings[0] ?? [];
        $this->assertSame(8, $this->countCurves($ring));
        $this->assertSame('f*', \end($ring));
    }

    /**
     * @throws \Throwable
     */
    public function testPerSideBorderColoursSplitTheCorners(): void
    {
        $out = $this->renderHTML(
            '<div style="border-style:solid;border-width:0.5mm;border-color:#993366 #111111 #222222 #333333;'
            . 'border-radius:3mm;padding:2mm">Sides</div>',
        );
        // Each side fills the ring inside its own clip wedge; the wedges meet on the
        // lines from the outer to the inner corners.
        $this->assertSame(4, \substr_count($out, "W n\n"));
        $rings = $this->getPaintedPaths($out, self::BORDER);
        $this->assertCount(1, $rings);
        $this->assertSame(8, $this->countCurves($rings[0] ?? []));
    }

    /**
     * @throws \Throwable
     */
    public function testRadiusWithoutDecorationChangesNothing(): void
    {
        $plain = $this->renderHTML('<div>Unstyled block</div>');
        $rounded = $this->renderHTML('<div style="border-radius:4mm">Unstyled block</div>');
        $this->assertSame($this->stripVolatile($plain), $this->stripVolatile($rounded));
    }

    /**
     * @throws \Throwable
     */
    public function testSquareBlockKeepsTheRectangle(): void
    {
        $out = $this->renderHTML('<div style="background-color:#336699;padding:2mm">Square</div>');
        $fills = $this->getPaths($out, self::FILL);
        $this->assertCount(1, $fills);
        $this->assertSame(1, \count(\array_filter($fills[0] ?? [], static fn(string $line): bool => \str_ends_with(
            $line,
            ' re',
        ))));
    }

    /**
     * @throws \Throwable
     */
    public function testBlockSplitOverPagesRoundsOnlyTheOuterCorners(): void
    {
        $text = \str_repeat('<p>Queue entry waiting for an idle build agent.</p>', 90);
        $out = $this->renderHTML('<div style="background-color:#336699;border-radius:3mm">' . $text . '</div>');
        $fills = $this->getPaths($out, self::FILL);
        $this->assertGreaterThanOrEqual(2, \count($fills));
        $curves = \array_map($this->countCurves(...), $fills);
        $this->assertSame(2, $curves[0] ?? null);
        $this->assertSame(2, $curves[\count($curves) - 1] ?? null);
        foreach (\array_slice($curves, 1, -1) as $middle) {
            $this->assertSame(0, $middle);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testSeparateTableCellsAreRoundedAndCollapsedAreNot(): void
    {
        $cell = 'background-color:#336699;border:0.3mm solid #993366;border-radius:2mm';
        $separate = $this->renderHTML(
            '<table style="border-collapse:separate;border-spacing:1mm"><tr><td style="'
            . $cell
            . '">queue</td>'
            . '<td style="'
            . $cell
            . '">agents</td></tr></table>',
        );
        $fills = $this->getPaths($separate, self::FILL);
        $this->assertCount(2, $fills);
        foreach ($fills as $fill) {
            $this->assertSame(4, $this->countCurves($fill));
        }

        $collapsed = '<table style="border-collapse:collapse"><tr><td style="%s">queue</td></tr></table>';
        $square = $this->renderHTML(\sprintf($collapsed, 'background-color:#336699;border:0.3mm solid #993366'));
        $rounded = $this->renderHTML(\sprintf($collapsed, $cell));
        $this->assertSame($this->stripVolatile($square), $this->stripVolatile($rounded));
    }

    /**
     * @throws \Throwable
     */
    public function testRoundedTableFrame(): void
    {
        $out = $this->renderHTML(
            '<table style="border-collapse:separate;background-color:#336699;border-radius:3mm">'
            . '<tr><td>build</td><td>passing</td></tr></table>',
        );
        $fills = $this->getPaths($out, self::FILL);
        $this->assertNotSame([], $fills);
        $this->assertSame(4, $this->countCurves($fills[0] ?? []));
    }

    /**
     * @throws \Throwable
     */
    public function testRowspanCellsAreRounded(): void
    {
        $cell = 'background-color:#336699;border-radius:2mm';
        foreach ([2, 3] as $rowspan) {
            $out = $this->renderHTML(
                '<table style="border-collapse:separate"><tr><td rowspan="'
                . $rowspan
                . '" style="'
                . $cell
                . '">'
                . 'shared</td><td>first</td></tr><tr><td>second</td></tr></table>',
            );
            $fills = $this->getPaths($out, self::FILL);
            $this->assertCount(1, $fills);
            $this->assertSame(4, $this->countCurves($fills[0] ?? []));
        }
    }

    /**
     * @throws \Throwable
     */
    public function testSplitRowCellRoundsOnlyTheOuterCorners(): void
    {
        $text = \str_repeat('<p>Artifact uploaded to the release mirror.</p>', 90);
        $out = $this->renderHTML(
            '<table style="border-collapse:separate"><tr><td style="background-color:#336699;border-radius:2mm">'
            . $text
            . '</td><td>side</td></tr></table>',
        );
        $curves = \array_map($this->countCurves(...), $this->getPaths($out, self::FILL));
        $this->assertGreaterThanOrEqual(2, \count($curves));
        $this->assertSame(2, $curves[0] ?? null);
        $this->assertSame(2, $curves[\count($curves) - 1] ?? null);
    }

    /**
     * Remove the document parts that change between two renders.
     */
    private function stripVolatile(string $out): string
    {
        return (string) \preg_replace(
            [
                '/\(D:[0-9]{14}[^)]*\)/',
                '/\/ID \[ *<[0-9a-f]+> *<[0-9a-f]+> *\]/',
                '/uuid:[0-9a-f-]{36}/',
                '/<(xmp|pdf):[A-Za-z]*Date>[^<]*</',
            ],
            ['(D:X)', '/ID [X]', 'uuid:X', '<X>X<'],
            $out,
        );
    }
}
