<?php

/**
 * SVGPointShapeTest.php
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

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * SVG point lists, shapes without interior, empty clipping regions and
 * clipping rules.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class SVGPointShapeTest extends TestUtil
{
    /** Fill color operator of #2d6a4f. */
    private const string GREEN_FILL = '0.176471 0.415686 0.309804 rg';

    /** Stroke color operator of #2d6a4f. */
    private const string GREEN_STROKE = '0.176471 0.415686 0.309804 RG';

    /** Fill color operator of #bc4749. */
    private const string RED_FILL = '0.737255 0.278431 0.286275 rg';

    /** Stroke color operator of #bc4749. */
    private const string RED_STROKE = '0.737255 0.278431 0.286275 RG';

    /** Linear gradient with the id "g". */
    private const string GRADIENT =
        '<defs><linearGradient id="g"><stop offset="0" stop-color="#2d6a4f"/>'
            . '<stop offset="1" stop-color="#f2e8cf"/></linearGradient></defs>';

    /** Tiling pattern with the id "p". */
    private const string PATTERN =
        '<defs><pattern id="p" width="10" height="10" patternUnits="userSpaceOnUse">'
            . '<rect width="5" height="5" fill="#bc4749"/></pattern></defs>';

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        self::setUpFontsPath();
    }

    /**
     * Render an SVG body on a 100 mm square and return the content stream and
     * the warnings.
     *
     * @return array{0: string, 1: array<int, string>}
     *
     * @throws \Throwable
     */
    private function render(string $body, string $viewBox = '0 0 100 100'): array
    {
        $pdf = new \Com\Tecnick\Pdf\Tcpdf('mm', true, false, false);
        $this->initFont($pdf);
        $pdf->addPage();
        $svg =
            '@<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100" viewBox="'
            . $viewBox
            . '">'
            . $body
            . '</svg>';
        $out = $pdf->getSetSVG($pdf->addSVG($svg, 0, 0, 100, 100, 297));

        return [$out, \array_values($pdf->getWarnings())];
    }

    /**
     * Render an SVG body and return the content stream only.
     *
     * @throws \Throwable
     */
    private function renderOut(string $body, string $viewBox = '0 0 100 100'): string
    {
        return $this->render($body, $viewBox)[0];
    }

    /**
     * Return the warnings that contain a text.
     *
     * @param array<int, string> $warnings
     *
     * @return array<int, string>
     */
    private function filterWarnings(array $warnings, string $needle): array
    {
        return \array_values(\array_filter($warnings, static fn(string $warning): bool => \str_contains(
            $warning,
            $needle,
        )));
    }

    /**
     * Count the graphics state save and restore operators.
     *
     * @return array{0: int, 1: int}
     */
    private function countGraphicStates(string $out): array
    {
        return [
            (int) \preg_match_all('/(?<![A-Za-z0-9])q(?![A-Za-z0-9])/', $out),
            (int) \preg_match_all('/(?<![A-Za-z0-9])Q(?![A-Za-z0-9])/', $out),
        ];
    }

    /**
     * @throws \Throwable
     */
    public function testTwoPointPolylineIsStroked(): void
    {
        $out = $this->renderOut('<polyline points="20,30 70,30" stroke="#2d6a4f" fill="none"/>');

        $this->assertStringContainsString(self::GREEN_STROKE, $out);
        $this->assertStringContainsString("15.000000 819.389764 m\n52.500000 819.389764 l\nS\n", $out);
    }

    /**
     * @throws \Throwable
     */
    public function testTwoPointPolygonIsStrokedAsAClosedOutline(): void
    {
        $out = $this->renderOut('<polygon points="20,60 70,60" stroke="#bc4749" fill="none"/>');

        $this->assertStringContainsString(
            "15.000000 796.889764 m\n52.500000 796.889764 l\n15.000000 796.889764 l\ns\n",
            $out,
        );
    }

    /**
     * @throws \Throwable
     */
    public function testTwoPointPolylineDrawsTheSegmentAndBothMarkers(): void
    {
        $out = $this->renderOut(
            '<defs><marker id="stop" markerWidth="4" markerHeight="4" refX="2" refY="2">'
            . '<circle cx="2" cy="2" r="2" fill="#bc4749"/></marker></defs>'
            . '<polyline points="20,30 70,30" stroke="#2d6a4f" fill="none"'
            . ' marker-start="url(#stop)" marker-end="url(#stop)"/>',
        );

        $this->assertStringContainsString("15.000000 819.389764 m\n52.500000 819.389764 l\nS\n", $out);
        $this->assertSame(2, \substr_count($out, self::RED_FILL));
    }

    /**
     * @throws \Throwable
     */
    public function testStrokedPolygonIsClosedAndPolylineIsNot(): void
    {
        $points = '20,60 70,60 45,20';
        $polygon = $this->renderOut('<polygon points="' . $points . '" stroke="#bc4749" fill="none"/>');
        $polyline = $this->renderOut('<polyline points="' . $points . '" stroke="#bc4749" fill="none"/>');

        $this->assertMatchesRegularExpression('/ l\ns\nQ/', $polygon);
        $this->assertMatchesRegularExpression('/ l\nS\nQ/', $polyline);
        $this->assertDoesNotMatchRegularExpression('/\ns\n/', $polyline);
    }

    /**
     * @throws \Throwable
     */
    public function testStrokedPentagonIsClosed(): void
    {
        $out = $this->renderOut('<polygon points="50,10 90,40 75,90 25,90 10,40" stroke="#2d6a4f" fill="none"/>');

        $this->assertMatchesRegularExpression('/37\.500000 834\.389764 l\ns\nQ/', $out);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function filledAndStrokedPolygonProvider(): array
    {
        return [
            'nonzero' => ['nonzero', "h f\n"],
            'evenodd' => ['evenodd', "h f*\n"],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('filledAndStrokedPolygonProvider')]
    public function testFilledAndStrokedPolygonFillsThenClosesTheStroke(string $rule, string $fill): void
    {
        $out = $this->renderOut(
            '<polygon points="20,60 70,60 45,20" stroke="#bc4749" fill="#f2e8cf" fill-rule="' . $rule . '"/>',
        );

        $fillpos = \strpos($out, $fill);
        $this->assertIsInt($fillpos);
        $this->assertMatchesRegularExpression('/ l\ns\nQ/', \substr($out, $fillpos));
    }

    /**
     * @throws \Throwable
     */
    public function testFilledPolygonAndPolylineWithoutStrokeAreFilled(): void
    {
        foreach (['polygon', 'polyline'] as $tag) {
            $out = $this->renderOut('<' . $tag . ' points="20,60 70,60 45,20" fill="#f2e8cf"/>');

            $this->assertMatchesRegularExpression('/ l\nh? ?f\n/', $out, $tag);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testPolylineReturningToItsStartStaysOpen(): void
    {
        $out = $this->renderOut(
            '<polyline points="20,20 80,20 80,80 20,20" stroke="#2d6a4f" stroke-width="8" fill="none"/>',
        );

        $this->assertMatchesRegularExpression('/ l\nS\nQ/', $out);
        $this->assertDoesNotMatchRegularExpression('/\ns\n/', $out);
    }

    /**
     * @throws \Throwable
     */
    public function testOddCoordinateListDropsTheLastCoordinate(): void
    {
        [$odd, $warnings] = $this->render('<polyline points="20,30 70,30 90" stroke="#2d6a4f" fill="none"/>');
        $even = $this->renderOut('<polyline points="20,30 70,30" stroke="#2d6a4f" fill="none"/>');

        $this->assertSame($even, $odd);
        $this->assertCount(1, $this->filterWarnings($warnings, 'odd number of coordinates'));
    }

    /**
     * @throws \Throwable
     */
    public function testOddCoordinateListOfOnePointDrawsNothing(): void
    {
        $out = $this->renderOut('<polyline points="20,30 70" stroke="#2d6a4f" fill="none"/>');

        $this->assertStringNotContainsString(self::GREEN_STROKE, $out);
        $this->assertStringNotContainsString(" m\n", $out);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function packedPointListProvider(): array
    {
        return [
            'sign separators' => ['10-20 60-20', '10,-20 60,-20'],
            'exponents' => ['1.5e1,20 6e1,20', '15,20 60,20'],
            'decimal separators' => ['.5.5 9.5.5', '0.5,0.5 9.5,0.5'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('packedPointListProvider')]
    public function testPackedPointListMatchesTheSeparatedList(string $packed, string $separated): void
    {
        $this->assertSame(
            $this->renderOut('<polyline points="' . $separated . '" stroke="#2d6a4f" fill="none"/>'),
            $this->renderOut('<polyline points="' . $packed . '" stroke="#2d6a4f" fill="none"/>'),
        );
    }

    /**
     * @throws \Throwable
     */
    public function testTextPathOnAPackedPolylineMatchesTheSeparatedList(): void
    {
        $text = '<text font-size="6" fill="#2d6a4f"><textPath href="#route">Harbour line</textPath></text>';
        $packed = $this->renderOut('<defs><polyline id="route" points="10.5.5 90.5.5 90.5 80"/></defs>' . $text);
        $separated = $this->renderOut('<defs><polyline id="route" points="10.5,0.5 90.5,0.5 90.5,80"/></defs>' . $text);

        $this->assertStringContainsString('Tj', $separated);
        $this->assertSame($separated, $packed);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function geometryWithoutInteriorProvider(): array
    {
        return [
            'two-point polyline' => ['<polyline points="20,30 70,30" stroke="#2d6a4f" fill="url(#X)"/>'],
            'two-point polygon' => ['<polygon points="20,30 70,30" stroke="#2d6a4f" fill="url(#X)"/>'],
            'collinear polyline' => ['<polyline points="10,10 40,40 90,90" stroke="#2d6a4f" fill="url(#X)"/>'],
            'collinear polygon' => ['<polygon points="10,10 40,40 90,90" stroke="#2d6a4f" fill="url(#X)"/>'],
            'line' => ['<line x1="20" y1="30" x2="70" y2="80" stroke="#2d6a4f" fill="url(#X)"/>'],
            'straight path' => ['<path d="M10 10 L60 60" stroke="#2d6a4f" fill="url(#X)"/>'],
            'closed straight path' => ['<path d="M10 40 H60 Z" stroke="#2d6a4f" fill="url(#X)"/>'],
            'straight cubic' => ['<path d="M10 10 C20 20 40 40 60 60" stroke="#2d6a4f" fill="url(#X)"/>'],
            'straight quadratic' => ['<path d="M10 10 Q30 30 60 60" stroke="#2d6a4f" fill="url(#X)"/>'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('geometryWithoutInteriorProvider')]
    public function testGradientIsNotPaintedOnGeometryWithoutInterior(string $shape): void
    {
        $out = $this->renderOut(self::GRADIENT . \str_replace('#X', '#g', $shape));

        $this->assertStringNotContainsString(' sh', $out);
        $this->assertStringContainsString(self::GREEN_STROKE, $out);
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('geometryWithoutInteriorProvider')]
    public function testPatternIsNotPaintedOnGeometryWithoutInterior(string $shape): void
    {
        $out = $this->renderOut(self::PATTERN . \str_replace('#X', '#p', $shape));

        $this->assertStringNotContainsString('/Pattern cs', $out);
        $this->assertStringContainsString(self::GREEN_STROKE, $out);
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('geometryWithoutInteriorProvider')]
    public function testSolidFillIsNotPaintedOnGeometryWithoutInterior(string $shape): void
    {
        $out = $this->renderOut(\str_replace('url(#X)', '#f2e8cf', $shape));

        $this->assertDoesNotMatchRegularExpression('/\n(?:h )?(?:f|f\*|B|B\*|b|b\*)\n/', $out);
        $this->assertMatchesRegularExpression('/\n[sS]\n/', $out);
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function pathAreaProvider(): array
    {
        return [
            'relative square' => ['m10 10 h40 v40 z', true],
            'absolute square' => ['M10 10 H50 V50 H10 Z', true],
            'vertical back and forth' => ['M10 10 v40 V10 Z', false],
            'relative line pairs' => ['m10 10 20 20 20 20', false],
            'relative bend' => ['m10 10 20 20 20 -20', true],
            'second subpath with area' => ['M10 10 L60 60 Z M70 10 l10 0 0 10 z', true],
            'arc end points on a line' => ['M10 50 A20 20 0 0 1 50 50', true],
            'arc without radius' => ['M10 50 A0 20 0 0 1 50 50', false],
            'two flat subpaths' => ['M10 10 L90 10 M10 50 L90 50', false],
            'flat subpaths after closepath' => ['M10 10 L90 10 Z L10 50 Z', false],
            'subpath after closepath with area' => ['M10 10 L90 10 Z L50 50 l10 0', true],
            'cubic with controls on its line' => ['M10 10 C20 20 30 30 40 40', false],
            'cubic with a control off its line' => ['M10 10 C20 20 30 10 40 40', true],
            'smooth cubic reflecting off the line' => ['M10 10 C10 20 20 30 30 30 S50 50 60 60', true],
            'smooth quadratic on its line' => ['M10 10 Q20 20 30 30 T50 50', false],
            'smooth quadratic reflecting off the line' => ['M10 10 Q20 0 30 30 T70 30', true],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('pathAreaProvider')]
    public function testPathFillFollowsItsArea(string $pathd, bool $filled): void
    {
        $out = $this->renderOut('<path d="' . $pathd . '" fill="#f2e8cf" stroke="#2d6a4f"/>');

        $this->assertSame($filled, \preg_match('/\n(?:h )?(?:f|f\*|B|B\*|b|b\*)\n/', $out) === 1);
    }

    /**
     * @throws \Throwable
     */
    public function testCurveWithCollinearEndPointsKeepsItsFill(): void
    {
        $solid = $this->renderOut('<path d="M10 60 C30 10 50 10 70 60" fill="#f2e8cf"/>');
        $gradient = $this->renderOut(self::GRADIENT . '<path d="M10 60 C30 10 50 10 70 60" fill="url(#g)"/>');

        $this->assertMatchesRegularExpression('/\nf\n/', $solid);
        $this->assertStringContainsString(' sh', $gradient);
    }

    /**
     * @throws \Throwable
     */
    public function testGradientBoxOfShapesWithNegativeCoordinates(): void
    {
        $viewBox = '-100 -100 100 100';
        $rect = $this->renderOut(
            self::GRADIENT . '<rect x="-90" y="-90" width="80" height="80" fill="url(#g)"/>',
            $viewBox,
        );
        $polygon = $this->renderOut(
            self::GRADIENT . '<polygon points="-90,-90 -10,-90 -10,-10 -90,-10" fill="url(#g)"/>',
            $viewBox,
        );
        $path = $this->renderOut(self::GRADIENT . '<path d="M-90,-90 H-10 V-10 H-90 Z" fill="url(#g)"/>', $viewBox);

        $box = [];
        $this->assertSame(1, \preg_match('/\n([^\n]+ cm)\n\/Sh\d+ sh/', $rect, $box));
        $matrix = "\n" . ($box[1] ?? '') . "\n";
        $this->assertStringContainsString($matrix, $polygon);
        $this->assertStringContainsString($matrix, $path);
    }

    /**
     * @throws \Throwable
     */
    public function testTextPathOnAPathWithPackedArcFlags(): void
    {
        $text = '<text font-size="6" fill="#2d6a4f"><textPath href="#arc">Ring road stops</textPath></text>';
        $packed = $this->renderOut('<defs><path id="arc" d="M10,80a40,40 0 0180,0"/></defs>' . $text);
        $separated = $this->renderOut('<defs><path id="arc" d="M10,80 a40,40 0 0 1 80,0"/></defs>' . $text);

        $this->assertGreaterThan(1, \substr_count($separated, 'Tj'));
        $this->assertSame($separated, $packed);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function emptyClipPathProvider(): array
    {
        return [
            'no children' => [''],
            'line' => ['<line x1="0" y1="0" x2="100" y2="100"/>'],
            'two-point polyline' => ['<polyline points="0,0 100,100"/>'],
            'collinear polygon' => ['<polygon points="0,0 50,50 100,100"/>'],
            'straight path' => ['<path d="M0 0 L100 100"/>'],
            'circle without radius' => ['<circle cx="50" cy="50" r="0"/>'],
            'ellipse without radius' => ['<ellipse cx="50" cy="50" rx="0" ry="30"/>'],
            'rect without width' => ['<rect x="10" y="10" width="0" height="80"/>'],
            'hidden rect' => ['<rect x="0" y="0" width="100" height="100" display="none"/>'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('emptyClipPathProvider')]
    public function testElementWithAnEmptyClipRegionIsNotPainted(string $children): void
    {
        [$out, $warnings] = $this->render(
            '<defs><clipPath id="c">'
            . $children
            . '</clipPath></defs>'
            . '<rect x="10" y="10" width="80" height="80" fill="#bc4749" clip-path="url(#c)"/>'
            . '<rect x="20" y="20" width="10" height="10" fill="#2d6a4f"/>',
        );

        $this->assertStringNotContainsString(self::RED_FILL, $out);
        $this->assertStringContainsString(self::GREEN_FILL, $out);
        $this->assertSame([], $this->filterWarnings($warnings, 'clipPath'));
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('emptyClipPathProvider')]
    public function testGroupWithAnEmptyClipRegionIsNotPainted(string $children): void
    {
        [$out, $warnings] = $this->render(
            '<defs><clipPath id="c">'
            . $children
            . '</clipPath></defs>'
            . '<g clip-path="url(#c)"><rect x="10" y="10" width="80" height="80" fill="#bc4749"/>'
            . '<circle cx="50" cy="50" r="20" stroke="#bc4749" fill="none"/></g>'
            . '<rect x="20" y="20" width="10" height="10" fill="#2d6a4f"/>',
        );

        $this->assertStringNotContainsString(self::RED_FILL, $out);
        $this->assertStringNotContainsString(self::RED_STROKE, $out);
        $this->assertStringContainsString(self::GREEN_FILL, $out);
        $this->assertSame([], $this->filterWarnings($warnings, 'clipPath'));
        [$open, $close] = $this->countGraphicStates($out);
        $this->assertSame($open, $close);
    }

    /**
     * @throws \Throwable
     */
    public function testTextWithAnEmptyClipRegionIsNotPainted(): void
    {
        [$out, $warnings] = $this->render(
            '<defs><clipPath id="c"><line x1="0" y1="0" x2="100" y2="100"/></clipPath></defs>'
            . '<text x="10" y="30" font-size="8" fill="#bc4749" clip-path="url(#c)">Closed</text>'
            . '<text x="10" y="60" font-size="8" fill="#2d6a4f">Open</text>',
        );

        $this->assertStringNotContainsString('(Closed)', $out);
        $this->assertStringContainsString('(Open)', $out);
        $this->assertSame([], $warnings);
        [$open, $close] = $this->countGraphicStates($out);
        $this->assertSame($open, $close);
    }

    /**
     * @throws \Throwable
     */
    public function testTspanWithAnEmptyClipRegionHidesOnlyItsText(): void
    {
        [$out, $warnings] = $this->render(
            '<defs><clipPath id="c"/></defs>'
            . '<text x="10" y="30" font-size="8" fill="#2d6a4f">North<tspan clip-path="url(#c)"'
            . ' fill="#bc4749">Quay</tspan>South</text>',
        );

        $this->assertStringContainsString('(North)', $out);
        $this->assertStringContainsString('(South)', $out);
        $this->assertStringNotContainsString('(Quay)', $out);
        $this->assertSame([], $warnings);
        [$open, $close] = $this->countGraphicStates($out);
        $this->assertSame($open, $close);
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenTspanKeepsTheRestOfItsText(): void
    {
        [$out, $warnings] =
            $this->render('<text x="10" y="50" font-size="8" fill="#2d6a4f">Alpha<tspan visibility="hidden">Beta</tspan>'
            . 'Gamma</text>');
        $visible = $this->renderOut(
            '<text x="10" y="50" font-size="8" fill="#2d6a4f">Alpha<tspan>Beta</tspan>Gamma</text>',
        );

        $this->assertStringContainsString('(Alpha)', $out);
        $this->assertStringNotContainsString('(Beta)', $out);
        $gamma = [];
        $this->assertSame(1, \preg_match('/[0-9.]+ [0-9.]+ Td \(Gamma\) Tj/', $visible, $gamma));
        $this->assertStringContainsString($gamma[0] ?? '', $out);
        $this->assertSame([], $warnings);
        [$open, $close] = $this->countGraphicStates($out);
        $this->assertSame($open, $close);
    }

    /**
     * @throws \Throwable
     */
    public function testHiddenTextKeepsTheStyleOfTheFollowingText(): void
    {
        $out = $this->renderOut(
            '<g fill="#2d6a4f"><text x="10" y="30" font-size="8">Depot<tspan display="none">Yard</tspan>'
            . '</text><text x="10" y="60" font-size="8">Terminal</text></g>',
        );

        $pos = \strpos($out, '(Terminal)');
        $this->assertIsInt($pos);
        $colors = [];
        \preg_match_all('/[0-9.]+ [0-9.]+ [0-9.]+ rg/', \substr($out, 0, $pos), $colors);
        $fills = $colors[0] ?? [];
        $this->assertSame(self::GREEN_FILL, \end($fills));
    }

    /**
     * @throws \Throwable
     */
    public function testClipPathWithAZeroAreaShapeAndARectClipsToTheRect(): void
    {
        [$out, $warnings] = $this->render(
            '<defs><clipPath id="c"><line x1="0" y1="0" x2="100" y2="100"/>'
            . '<rect x="10" y="10" width="30" height="30"/></clipPath></defs>'
            . '<rect x="0" y="0" width="100" height="100" fill="#bc4749" clip-path="url(#c)"/>',
        );

        $this->assertStringContainsString(self::RED_FILL, $out);
        $this->assertSame(2, \substr_count($out, "\nW n\n"));
        $this->assertSame([], $warnings);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function zeroSizeShapeProvider(): array
    {
        return [
            'rect without width' => ['<rect x="20" y="10" width="0" height="80"/>'],
            'rect without height' => ['<rect x="20" y="10" width="60" height="0"/>'],
            'circle without radius' => ['<circle cx="50" cy="50" r="0" stroke-linecap="round"/>'],
            'ellipse without radius' => ['<ellipse cx="50" cy="50" rx="0" ry="30"/>'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('zeroSizeShapeProvider')]
    public function testShapeWithoutSizeIsNotPainted(string $shape): void
    {
        $out = $this->renderOut(\str_replace('/>', ' stroke="#bc4749" stroke-width="6" fill="#bc4749"/>', $shape));

        $this->assertStringNotContainsString(self::RED_STROKE, $out);
        $this->assertStringNotContainsString(self::RED_FILL, $out);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function evenOddClipShapeProvider(): array
    {
        return [
            'path' => ['<path d="M0,0 H60 V60 H0 Z M10,10 H50 V50 H10 Z"%s/>'],
            'rect' => ['<rect x="10" y="10" width="60" height="60"%s/>'],
            'circle' => ['<circle cx="50" cy="50" r="30"%s/>'],
            'ellipse' => ['<ellipse cx="50" cy="50" rx="30" ry="20"%s/>'],
            'polygon' => ['<polygon points="0,0 60,0 60,60 0,60"%s/>'],
        ];
    }

    /**
     * Render a rect clipped by a clipPath and return the content stream and
     * the warnings.
     *
     * @return array{0: string, 1: array<int, string>}
     *
     * @throws \Throwable
     */
    private function renderClipped(string $clipPathAttr, string $children, string $rectAttr = ''): array
    {
        return $this->render(
            '<defs><clipPath id="c"'
            . $clipPathAttr
            . '>'
            . $children
            . '</clipPath></defs>'
            . '<rect x="0" y="0" width="100" height="100" fill="#2d6a4f" clip-path="url(#c)"'
            . $rectAttr
            . '/>',
        );
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('evenOddClipShapeProvider')]
    public function testClipRuleAttributeOfAClipPathChild(string $shape): void
    {
        [$out] = $this->renderClipped('', \sprintf($shape, ' clip-rule="evenodd"'));

        $this->assertStringContainsString("\nW* n\n", $out);
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('evenOddClipShapeProvider')]
    public function testClipRuleStylePropertyOfAClipPathChild(string $shape): void
    {
        [$out] = $this->renderClipped('', \sprintf($shape, ' style="clip-rule:evenodd"'));

        $this->assertStringContainsString("\nW* n\n", $out);
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('evenOddClipShapeProvider')]
    public function testClipRuleInheritedFromTheClipPathElement(string $shape): void
    {
        [$out] = $this->renderClipped(' clip-rule="evenodd"', \sprintf($shape, ''));

        $this->assertStringContainsString("\nW* n\n", $out);
    }

    /**
     * @throws \Throwable
     */
    public function testChildClipRuleOverridesTheClipPathElement(): void
    {
        [$out] = $this->renderClipped(
            ' clip-rule="evenodd"',
            '<rect x="10" y="10" width="60" height="60" clip-rule="nonzero"/>',
        );

        $this->assertStringNotContainsString("\nW* n\n", $out);
    }

    /**
     * @throws \Throwable
     */
    public function testClipRuleOfTheReferencingElementIsNotInherited(): void
    {
        [$out] = $this->renderClipped('', '<rect x="10" y="10" width="60" height="60"/>', ' clip-rule="evenodd"');

        $this->assertStringNotContainsString("\nW* n\n", $out);
        $this->assertSame(2, \substr_count($out, "\nW n\n"));
    }

    /**
     * @throws \Throwable
     */
    public function testClipPathWithSeveralShapesUsesTheNonzeroRule(): void
    {
        [$out, $warnings] = $this->renderClipped(
            '',
            '<path d="M0,0 H60 V60 H0 Z M10,10 H50 V50 H10 Z" clip-rule="evenodd"/>'
            . '<rect x="0" y="70" width="60" height="10"/>',
        );

        $this->assertStringNotContainsString("\nW* n\n", $out);
        $this->assertCount(1, $this->filterWarnings($warnings, 'evenodd clip-rule is not applied'));
        $this->assertSame([], $this->filterWarnings($warnings, 'different transforms'));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function emptyClipImageProvider(): array
    {
        $svg = \base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10">'
        . '<rect width="10" height="10" fill="#bc4749"/></svg>');

        return [
            'raster image' => [
                'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAFklEQVQImWPUzfJnYGBgYmBgYGBgAAAK0ADq5EPEggAAAABJRU5ErkJggg==',
            ],
            'svg image' => ['data:image/svg+xml;base64,' . $svg],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('emptyClipImageProvider')]
    public function testImageWithAnEmptyClipRegionIsNotPainted(string $href): void
    {
        $out = $this->renderOut(
            '<defs><clipPath id="c"><circle cx="50" cy="50" r="0"/></clipPath></defs>'
            . '<image x="10" y="10" width="40" height="40" clip-path="url(#c)" href="'
            . $href
            . '"/>',
        );

        $this->assertStringNotContainsString(' Do', $out);
        $this->assertStringNotContainsString(self::RED_FILL, $out);
        [$saves, $restores] = $this->countGraphicStates($out);
        $this->assertSame($saves, $restores);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function markedShapeProvider(): array
    {
        return [
            'polyline' => ['<polyline points="10,10 50,50 90,10"'],
            'polygon' => ['<polygon points="10,10 50,50 90,10"'],
            'path' => ['<path d="M10 10 L50 50 L90 10"'],
            'line' => ['<line x1="10" y1="10" x2="90" y2="90"'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('markedShapeProvider')]
    public function testMarkersOfAnElementWithAnEmptyClipRegionAreNotPainted(string $shape): void
    {
        $out = $this->renderOut(
            '<defs><clipPath id="c"><circle cx="5" cy="5" r="0"/></clipPath>'
            . '<marker id="dot" markerWidth="4" markerHeight="4" refX="2" refY="2">'
            . '<circle cx="2" cy="2" r="2" fill="#bc4749"/></marker></defs>'
            . $shape
            . ' fill="none" stroke="#2d6a4f" clip-path="url(#c)"'
            . ' marker-start="url(#dot)" marker-mid="url(#dot)" marker-end="url(#dot)"/>',
        );

        $this->assertStringNotContainsString(self::GREEN_STROKE, $out);
        $this->assertStringNotContainsString(self::RED_FILL, $out);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function autoRadiusProvider(): array
    {
        return [
            'ellipse with rx only' => ['<ellipse cx="50" cy="50" rx="30"/>'],
            'ellipse with ry only' => ['<ellipse cx="50" cy="50" ry="30"/>'],
            'ellipse with rx auto' => ['<ellipse cx="50" cy="50" rx="auto" ry="30"/>'],
            'rect with rx auto' => ['<rect x="20" y="20" width="60" height="60" rx="auto" ry="10"/>'],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('autoRadiusProvider')]
    public function testMissingOrAutoRadiusTakesTheOtherRadius(string $shape): void
    {
        $out = $this->renderOut(\str_replace('/>', ' fill="#bc4749"/>', $shape));

        $this->assertStringContainsString(self::RED_FILL, $out);
        // rounded outlines are drawn with Bezier curves
        $this->assertGreaterThanOrEqual(4, \preg_match_all('/ c\n/', $out));
    }

    /**
     * @throws \Throwable
     */
    public function testEllipseWithOneRadiusIsACircle(): void
    {
        $one = $this->renderOut('<ellipse cx="50" cy="50" rx="30" fill="#bc4749"/>');
        $two = $this->renderOut('<ellipse cx="50" cy="50" rx="30" ry="30" fill="#bc4749"/>');

        $this->assertSame($two, $one);
    }
}
