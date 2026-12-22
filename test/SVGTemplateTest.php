<?php

/**
 * SVGTemplateTest.php
 *
 * @since       2026-12-13
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE.TXT)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Test;

/**
 * Form XObject templates of SVG drawings placed more than once.
 */
class SVGTemplateTest extends TestUtil
{
    /**
     * Fill operator of the hull of the sailboat drawing.
     */
    private const string HULL_FILL = '0.545098 0.270588 0.074510 rg';

    /**
     * Sailboat drawing: a hull and a sail.
     */
    private const string SAILBOAT =
        '@<svg xmlns="http://www.w3.org/2000/svg" width="80" height="40" viewBox="0 0 80 40">'
            . '<path d="M8 28 L72 28 L62 38 L18 38 Z" fill="#8b4513"/>'
            . '<polygon points="40,4 40,26 62,26" fill="#f5f5dc" stroke="#555555" stroke-width="0.5"/>'
            . '</svg>';

    /** @throws \Throwable */
    private function newDoc(): \Com\Tecnick\Pdf\Tcpdf
    {
        $obj = new \Com\Tecnick\Pdf\Tcpdf();
        $this->initFontAndPage($obj);

        return $obj;
    }

    /**
     * Return the output of a placement of the drawing.
     *
     * @throws \Throwable
     */
    private function place(
        \Com\Tecnick\Pdf\Tcpdf $obj,
        string $img,
        float $posx,
        float $posy,
        float $width,
        float $height,
    ): string {
        return $obj->getSetSVG($obj->addSVG($img, $posx, $posy, $width, $height));
    }

    /**
     * Return the XObjects registered by the document.
     *
     * @return array<string, array{outdata: string, w: float, h: float, font: array<string>}>
     *
     * @throws \Throwable
     */
    private function getXObjects(\Com\Tecnick\Pdf\Tcpdf $obj): array
    {
        /** @var array<string, array{outdata: string, w: float, h: float, font: array<string>}> $xobjects */
        $xobjects = $this->getObjectProperty($obj, 'xobjects');
        $this->assertIsArray($xobjects);

        return $xobjects;
    }

    /**
     * Return true when the output paints a template.
     */
    private function isPlacement(string $out): bool
    {
        return \preg_match('/^q\n[^\n]+ cm\n\/XT[0-9]+ Do\nQ\n$/', $out) === 1;
    }

    /**
     * Return the matrix and the XObject ID of a template placement.
     *
     * @return array{0: list<float>, 1: string}
     */
    private function getPlacement(string $out): array
    {
        $match = [];
        $num = '(-?[0-9.]+)';
        $pattern = '/^q\n' . \implode(' ', \array_fill(0, 6, $num)) . ' cm\n\/(XT[0-9]+) Do\nQ\n$/';
        if (\preg_match($pattern, $out, $match) !== 1) {
            $this->fail('not a template placement');
        }

        $matrix = [];
        for ($idx = 1; $idx <= 6; ++$idx) {
            $matrix[] = \floatval($match[$idx] ?? '0');
        }

        return [$matrix, $match[7] ?? ''];
    }

    /** @throws \Throwable */
    public function testRepeatedDrawingIsPaintedFromOneTemplate(): void
    {
        $obj = $this->newDoc();
        $first = $this->place($obj, self::SAILBOAT, 10, 10, 40, 20);
        $this->assertStringContainsString(self::HULL_FILL, $first);
        $this->assertFalse($this->isPlacement($first));
        $this->assertSame([], $this->getXObjects($obj));

        $second = $this->getPlacement($this->place($obj, self::SAILBOAT, 60, 10, 40, 20));
        $third = $this->getPlacement($this->place($obj, self::SAILBOAT, 10, 50, 80, 40));
        $this->assertSame($second[1], $third[1]);

        $xobjects = $this->getXObjects($obj);
        $this->assertSame([$second[1]], \array_keys($xobjects));
        $template = $xobjects[$second[1]] ?? ['outdata' => '', 'w' => 0.0, 'h' => 0.0];
        $this->assertStringContainsString(self::HULL_FILL, $template['outdata']);
        $this->assertSame(40.0, $template['w']);
        $this->assertSame(20.0, $template['h']);
    }

    /** @throws \Throwable */
    public function testPlacementMatrixMapsTheTemplateBox(): void
    {
        $obj = $this->newDoc();
        $pageheight = $obj->page->getPage()['height'];
        $kunit = $obj->toPoints(1.0);
        $this->place($obj, self::SAILBOAT, 10, 10, 40, 20);
        $this->place($obj, self::SAILBOAT, 60, 10, 40, 20);

        $placement = $this->getPlacement($this->place($obj, self::SAILBOAT, 15, 25, 80, 40));
        $expected = [2.0, 0.0, 0.0, 2.0, 15 * $kunit, ($pageheight - 25 - 40) * $kunit];
        foreach ($expected as $idx => $value) {
            $this->assertEqualsWithDelta($value, $placement[0][$idx] ?? 0.0, 1e-5);
        }
    }

    /**
     * The template holds the drawing as placed at the origin of a page of the template size.
     *
     * @throws \Throwable
     */
    public function testTemplateMatchesTheDrawingOnAPageOfItsSize(): void
    {
        $inline = $this->newDoc();
        $expected = $inline->getSetSVG($inline->addSVG(self::SAILBOAT, 0, 0, 40, 20, 20));

        $obj = $this->newDoc();
        $this->place($obj, self::SAILBOAT, 10, 10, 40, 20);
        $placement = $this->getPlacement($this->place($obj, self::SAILBOAT, 60, 70, 40, 20));

        $this->assertSame($expected, $this->getXObjects($obj)[$placement[1]]['outdata'] ?? '');
    }

    /** @throws \Throwable */
    public function testOtherAspectRatioIsNotPaintedFromTheTemplate(): void
    {
        $obj = $this->newDoc();
        $this->place($obj, self::SAILBOAT, 10, 10, 40, 20);
        $this->place($obj, self::SAILBOAT, 60, 10, 40, 20);

        $square = $this->place($obj, self::SAILBOAT, 10, 50, 30, 30);
        $this->assertFalse($this->isPlacement($square));
        $this->assertStringContainsString(self::HULL_FILL, $square);
        $this->assertCount(1, $this->getXObjects($obj));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function separateDrawingProvider(): array
    {
        $boat = \substr(self::SAILBOAT, 1);
        return [
            'other data' => [self::SAILBOAT, '@' . \str_replace('#f5f5dc', '#fafad2', $boat)],
            'other directory' => [self::SAILBOAT, 'dir'],
            'markup resources' => [self::SAILBOAT, 'markup'],
        ];
    }

    /**
     * A placement with other data, image directory or resource mode does not use the template.
     *
     * @throws \Throwable
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('separateDrawingProvider')]
    public function testSeparateDrawingKeys(string $img, string $variant): void
    {
        $obj = new TestableSVG();
        $this->initFontAndPage($obj);
        $base = $obj->exposeGetSVGTemplateKey(\substr($img, 1), '', false, 40, 20);
        $other = match ($variant) {
            'dir' => $obj->exposeGetSVGTemplateKey(\substr($img, 1), '/tmp/boats', false, 40, 20),
            'markup' => $obj->exposeGetSVGTemplateKey(\substr($img, 1), '', true, 40, 20),
            default => $obj->exposeGetSVGTemplateKey(\substr($variant, 1), '', false, 40, 20),
        };

        $this->assertNotSame('', $base);
        $this->assertNotSame('', $other);
        $this->assertNotSame($base, $other);
        $this->assertSame($base, $obj->exposeGetSVGTemplateKey(\substr($img, 1), '', false, 80, 40));
    }

    /** @throws \Throwable */
    public function testLinkedDrawingIsNotTemplated(): void
    {
        $obj = $this->newDoc();
        $linked = \str_replace(
            '<polygon',
            '<a href="https://example.org/harbour"><rect x="2" y="2" width="6" height="6"/></a><polygon',
            self::SAILBOAT,
        );
        for ($idx = 0; $idx < 3; ++$idx) {
            $out = $this->place($obj, $linked, 10 + ($idx * 45), 10, 40, 20);
            $this->assertFalse($this->isPlacement($out));
            $this->assertStringContainsString(self::HULL_FILL, $out);
        }

        $this->assertSame([], $this->getXObjects($obj));
    }

    /** @throws \Throwable */
    public function testPlacementInsideATransformationIsNotTemplated(): void
    {
        $obj = $this->newDoc();
        $outer = $obj->graph->getStartTransform();
        $outer .= $obj->graph->getTransformation([1.0, 0.0, 0.0, 1.0, 5.0, 5.0]);
        for ($idx = 0; $idx < 3; ++$idx) {
            $this->assertFalse($this->isPlacement($this->place($obj, self::SAILBOAT, 10 + ($idx * 45), 10, 40, 20)));
        }

        $obj->graph->getStopTransform();
        $this->assertNotSame('', $outer);
        $this->assertSame([], $this->getXObjects($obj));
    }

    /** @throws \Throwable */
    public function testPlacementInsideAnXObjectTemplateIsNotTemplated(): void
    {
        $obj = $this->newDoc();
        $tid = $obj->newXObjectTemplate(150, 60);
        for ($idx = 0; $idx < 3; ++$idx) {
            $this->assertFalse($this->isPlacement($this->place($obj, self::SAILBOAT, $idx * 45, 0, 40, 20)));
        }

        $obj->exitXObjectTemplate();
        $this->assertSame([$tid], \array_keys($this->getXObjects($obj)));
    }

    /** @throws \Throwable */
    public function testTemplateRegistryIsBounded(): void
    {
        $obj = $this->newDoc();
        for ($idx = 0; $idx <= 256; ++$idx) {
            $this->place($obj, \str_replace('</svg>', '<!-- ' . $idx . ' --></svg>', self::SAILBOAT), 10, 10, 40, 20);
        }

        /** @var array<string, string|false> $registry */
        $registry = $this->getObjectProperty($obj, 'svgtemplates');
        $this->assertCount(1, $registry);
    }

    /** @throws \Throwable */
    public function testTemplateListsTheResourcesOfTheDrawing(): void
    {
        $obj = $this->newDoc();
        $label = \str_replace(
            '</svg>',
            '<text x="10" y="12" font-family="helvetica" font-size="8">Harbour</text></svg>',
            self::SAILBOAT,
        );
        $this->place($obj, $label, 10, 10, 40, 20);
        $placement = $this->getPlacement($this->place($obj, $label, 60, 10, 40, 20));

        $template = $this->getXObjects($obj)[$placement[1]] ?? null;
        $this->assertNotNull($template);
        $this->assertNotSame([], $template['font']);

        $pdf = $obj->getOutPDFString();
        $this->assertMatchesRegularExpression('/\/' . $placement[1] . ' [0-9]+ 0 R/', $pdf);
        $this->assertMatchesRegularExpression('/\/BBox \[0\.000000 0\.000000 113\.385827 56\.692913\]/', $pdf);
    }

    /**
     * A group of a template is boxed by the template page, not by the document page.
     *
     * @throws \Throwable
     */
    public function testGroupBoxOfATemplateIsTheTemplatePage(): void
    {
        $obj = $this->newDoc();
        $faded = \str_replace(
            '<polygon',
            '<g opacity="0.5"><circle cx="70" cy="8" r="5"/></g><polygon',
            self::SAILBOAT,
        );
        $this->place($obj, $faded, 10, 10, 40, 20);
        $placement = $this->getPlacement($this->place($obj, $faded, 60, 10, 40, 20));

        $xobjects = $this->getXObjects($obj);
        $match = [];
        $this->assertSame(1, \preg_match('/\/(XT[0-9]+) Do/', $xobjects[$placement[1]]['outdata'] ?? '', $match));
        $group = $xobjects[$match[1] ?? ''] ?? null;
        $this->assertNotNull($group);
        // The template page (40 x 20 mm) in the user space of the drawing (80 x 40 px).
        $this->assertEqualsWithDelta((80 * 25.4) / 96, $group['w'], 1e-6);
        $this->assertEqualsWithDelta((40 * 25.4) / 96, $group['h'], 1e-6);
    }

    /**
     * A raster image of a drawing is placed against the page height of the drawing.
     *
     * @throws \Throwable
     */
    public function testRasterImageUsesTheDrawingPageHeight(): void
    {
        $obj = $this->newDoc();
        $png = \base64_encode((string) \file_get_contents(__DIR__ . '/../examples/images/200x100_GRAY.png'));
        $svg =
            '@<svg xmlns="http://www.w3.org/2000/svg" width="40" height="20" viewBox="0 0 40 20">'
            . '<image x="0" y="0" width="40" height="20" href="data:image/png;base64,'
            . $png
            . '"/></svg>';
        $out = $obj->getSetSVG($obj->addSVG($svg, 0, 0, 40, 20, 50));

        $match = [];
        $this->assertSame(1, \preg_match(
            '/ (-?[0-9.]+) 0 0 (-?[0-9.]+) (-?[0-9.]+) (-?[0-9.]+) cm \/IMG/',
            $out,
            $match,
        ));
        $height = \floatval($match[2] ?? '0');
        $posy = \floatval($match[4] ?? '0');
        $this->assertEqualsWithDelta(50 * $obj->toPoints(1.0), $posy + $height, 1e-3);
    }
}
