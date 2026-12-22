<?php

/**
 * XObjectTemplateTest.php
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

use Com\Tecnick\Pdf\Encrypt\Encrypt;
use Com\Tecnick\Pdf\Tcpdf;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * XObject templates: nesting, annotations, size, content and output.
 *
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 *
 * @phpstan-import-type TAnnotOpts from \Com\Tecnick\Pdf\Base
 * @phpstan-import-type TXOBject from \Com\Tecnick\Pdf\Base
 */
class XObjectTemplateTest extends TestUtil
{
    /**
     * Returns a document with one page, and helvetica 10 as current font when requested.
     *
     * @throws \Throwable
     */
    private function newDocument(
        bool $withFont = true,
        bool $compress = false,
        ?Encrypt $enc = null,
        string $mode = '',
    ): Tcpdf {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, $compress, $mode, $enc);
        $fontout = '';
        if ($withFont) {
            $fontout = $pdf->font->insert($pdf->pon, 'helvetica', '', 10)['out'];
        }

        $pdf->addPage();
        $pdf->page->addContent($fontout);

        return $pdf;
    }

    /**
     * Returns the registry entry of a template.
     *
     * @return TXOBject
     */
    private function getTemplate(Tcpdf $pdf, string $tid): array
    {
        /** @var array<string, TXOBject> $xobjects */
        $xobjects = $this->getObjectProperty($pdf, 'xobjects');
        $xobj = $xobjects[$tid] ?? null;
        if ($xobj === null) {
            $this->fail('Missing template: ' . $tid);
        }

        return $xobj;
    }

    /**
     * Returns the stored rectangle of an annotation object as [x, y, w, h].
     *
     * @return array{float, float, float, float}
     */
    private function getAnnotationRect(Tcpdf $pdf, int $oid): array
    {
        /** @var array<int, array{x: float, y: float, w: float, h: float}> $annotation */
        $annotation = $this->getObjectProperty($pdf, 'annotation');
        $annot = $annotation[$oid] ?? null;
        if ($annot === null) {
            $this->fail('Missing annotation: ' . $oid);
        }

        return [$annot['x'], $annot['y'], $annot['w'], $annot['h']];
    }

    /**
     * Returns the annotation object IDs of a page.
     *
     * @return array<int, int>
     *
     * @throws \Throwable
     */
    private function getAnnotRefs(Tcpdf $pdf, int $pid = -1): array
    {
        $refs = $pdf->page->getPage($pid)['annotrefs'];

        return \array_values(\array_map('intval', $refs));
    }

    /**
     * Returns the text of an uncompressed object, from "N 0 obj" to "endobj".
     */
    private function getObjectText(string $raw, int $oid): string
    {
        $match = [];
        if (\preg_match('/(?:^|\n)' . $oid . ' 0 obj\n(.*?)\nendobj\n/s', $raw, $match) !== 1) {
            $this->fail('Missing object: ' . $oid);
        }

        return $match[1] ?? '';
    }

    /**
     * Asserts that each object is written once and that each reference has its object.
     */
    private function assertObjectsResolved(string $raw): void
    {
        $objs = [];
        \preg_match_all('/(?:^|\n)([0-9]+) 0 obj\b/', $raw, $objs);
        $counts = \array_count_values($objs[1] ?? []);
        foreach ($counts as $oid => $count) {
            $this->assertSame(1, $count, 'Object written more than once: ' . $oid);
        }

        $refs = [];
        \preg_match_all('/\b([0-9]+) 0 R\b/', $raw, $refs);
        foreach (\array_unique($refs[1] ?? []) as $oid) {
            $this->assertArrayHasKey($oid, $counts, 'Reference to a missing object: ' . $oid);
        }
    }

    /**
     * Asserts that only object 0 is free in the cross-reference table.
     */
    private function assertOnlyObjectZeroIsFree(string $raw): void
    {
        $xref = [];
        $this->assertSame(1, \preg_match('/\nxref\n0 [0-9]+\n(.*?)trailer/s', $raw, $xref));
        $this->assertSame(1, \substr_count($xref[1] ?? '', ' f '), 'Free entries other than object 0');
    }

    /**
     * Returns the object number of a template ID.
     */
    private function getTemplateObjectNumber(string $tid): int
    {
        return (int) \substr($tid, 2);
    }

    /**
     * @throws \Throwable
     */
    public function testPlacementAttachesTheTemplateAnnotationsToTheCurrentPage(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 20);
        $this->assertSame(0, $pdf->setLink(2, 3, 10, 5, 'https://example.com/a'));
        $pdf->exitXObjectTemplate();
        $this->assertSame([], $this->getAnnotRefs($pdf));

        $out = $pdf->getXObjectTemplate($tid, 10, 30, 80, 40);

        $this->assertStringContainsString('/' . $tid . ' Do', $out);
        $this->assertDoesNotMatchRegularExpression('/(?:^|\n)[0-9]+(?:\n|$)/', $out);
        $refs = $this->getAnnotRefs($pdf);
        $this->assertCount(1, $refs);
        $rect = $this->getAnnotationRect($pdf, $refs[0] ?? 0);
        $this->assertEqualsWithDelta([14.0, 36.0, 20.0, 10.0], $rect, 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testEachPlacementCreatesItsOwnAnnotations(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->setLink(0, 0, 10, 5, 'https://example.com/a');
        $pdf->exitXObjectTemplate();

        $pdf->getXObjectTemplate($tid, 10, 10);
        $pdf->getXObjectTemplate($tid, 10, 50);
        $first = $this->getAnnotRefs($pdf);
        $pdf->addPage();
        $pdf->getXObjectTemplate($tid, 10, 10);
        $second = $this->getAnnotRefs($pdf);

        $this->assertCount(2, $first);
        $this->assertCount(1, $second);
        $this->assertCount(3, \array_unique([...$first, ...$second]));
        $this->assertEqualsWithDelta([10.0, 50.0, 10.0, 5.0], $this->getAnnotationRect($pdf, $first[1] ?? 0), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testAnnotationsAreClippedToTheTemplateBox(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->setLink(30, 15, 20, 10, 'https://example.com/partial');
        $pdf->setLink(50, 0, 10, 5, 'https://example.com/outside');
        $pdf->exitXObjectTemplate();

        $pdf->getXObjectTemplate($tid, 10, 10);

        $refs = $this->getAnnotRefs($pdf);
        $this->assertCount(1, $refs);
        $this->assertEqualsWithDelta([40.0, 25.0, 10.0, 5.0], $this->getAnnotationRect($pdf, $refs[0] ?? 0), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testNestedPlacementStoresTheAnnotationsInTheEnclosingTemplate(): void
    {
        $pdf = $this->newDocument();
        $inner = $pdf->newXObjectTemplate(20, 10);
        $pdf->setLink(1, 1, 5, 5, 'https://example.com/inner');
        $pdf->exitXObjectTemplate();

        $outer = $pdf->newXObjectTemplate(60, 40);
        $pdf->setLink(0, 0, 10, 10, 'https://example.com/outer');
        $pdf->addXObjectContent($outer, $pdf->getXObjectTemplate($inner, 5, 5, 40, 20));
        $this->assertSame([], $this->getAnnotRefs($pdf));
        $tpl = $this->getTemplate($pdf, $outer);
        $this->assertContains($inner, $tpl['xobject']);
        /** @var array<int, array{x: float, y: float, w: float, h: float}> $annots */
        $annots = $tpl['annotations'];
        $this->assertCount(2, $annots);
        $this->assertEqualsWithDelta(
            [7.0, 7.0, 10.0, 10.0],
            [$annots[1]['x'] ?? 0.0, $annots[1]['y'] ?? 0.0, $annots[1]['w'] ?? 0.0, $annots[1]['h'] ?? 0.0],
            0.0001,
        );
        $pdf->exitXObjectTemplate();

        $pdf->getXObjectTemplate($outer, 10, 10, 60, 40);

        $refs = $this->getAnnotRefs($pdf);
        $this->assertCount(2, $refs);
        $this->assertEqualsWithDelta([17.0, 17.0, 10.0, 10.0], $this->getAnnotationRect($pdf, $refs[1] ?? 0), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testPlacingAnEnclosingTemplateClosesTheTemplatesUpToIt(): void
    {
        $pdf = $this->newDocument();
        $pheight = $pdf->page->getPage()['pheight'];
        $outer = $pdf->newXObjectTemplate(60, 40);
        $pdf->setLink(0, 0, 10, 10, 'https://example.com/outer');
        $inner = $pdf->newXObjectTemplate(20, 10);
        $pdf->setLink(0, 0, 5, 5, 'https://example.com/inner');

        $this->assertSame('', $pdf->getXObjectTemplate('', 0, 0));
        $this->assertSame($inner, $this->getObjectProperty($pdf, 'xobjtid'));
        $this->assertSame('', $pdf->getXObjectTemplate('XT999999', 0, 0));

        $this->assertStringContainsString('/' . $outer . ' Do', $pdf->getXObjectTemplate($outer, 10, 10));
        $this->assertSame('', $this->getObjectProperty($pdf, 'xobjtid'));
        $this->assertSame([], $this->getObjectProperty($pdf, 'xobjtplstack'));
        $this->assertEqualsWithDelta($pheight, $pdf->page->getPage()['pheight'], 0.0001);
        $this->assertCount(1, $this->getAnnotRefs($pdf));

        $this->assertStringContainsString('/' . $inner . ' Do', $pdf->getXObjectTemplate($inner, 10, 60));
        $this->assertCount(2, $this->getAnnotRefs($pdf));
        $this->assertNotContains($inner, $this->getTemplate($pdf, $outer)['xobject']);
    }

    /**
     * @throws \Throwable
     */
    public function testPlacingTheCurrentTemplateClosesIt(): void
    {
        $pdf = $this->newDocument();
        $pheight = $pdf->page->getPage()['pheight'];
        $outer = $pdf->newXObjectTemplate(60, 40);
        $inner = $pdf->newXObjectTemplate(20, 10);
        $pdf->setLink(0, 0, 5, 5, 'https://example.com/inner');

        $this->assertStringContainsString('/' . $inner . ' Do', $pdf->getXObjectTemplate($inner, 5, 5));
        $this->assertContains($inner, $this->getTemplate($pdf, $outer)['xobject']);
        $this->assertCount(1, $this->getTemplate($pdf, $outer)['annotations']);
        $this->assertSame([], $this->getAnnotRefs($pdf));

        $this->assertStringContainsString('/' . $outer . ' Do', $pdf->getXObjectTemplate($outer, 10, 10));
        $this->assertCount(1, $this->getAnnotRefs($pdf));
        $this->assertEqualsWithDelta($pheight, $pdf->page->getPage()['pheight'], 0.0001);
        $this->assertNotSame('', $pdf->getXObjectTemplate($outer, 10, 60));
    }

    /**
     * @throws \Throwable
     */
    public function testPlacementAlignmentIgnoresTheCellMargins(): void
    {
        $pdf = $this->newDocument();
        $pdf->setDefaultCellMargin(5, 5, 5, 5);
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->setLink(0, 0, 40, 20, 'https://example.com/box');
        $pdf->exitXObjectTemplate();
        $expected = [
            'TL' => [50.0, 60.0],
            'CC' => [30.0, 50.0],
            'BR' => [10.0, 40.0],
        ];
        foreach ($expected as $align => $corner) {
            $pdf->getXObjectTemplate($tid, 50, 60, 40, 20, $align[0], $align[1]);
            $refs = $this->getAnnotRefs($pdf);
            $rect = $this->getAnnotationRect($pdf, (int) \end($refs));
            $this->assertEqualsWithDelta([$corner[0], $corner[1], 40.0, 20.0], $rect, 0.0001, $align);
        }

        $out = $pdf->getXObjectTemplate($tid, 50, 60, 40, 20);
        $ctm = [];
        $this->assertSame(1, \preg_match('/1\.0+ 0\.0+ 0\.0+ 1\.0+ ([0-9.]+) ([0-9.]+) cm/', $out, $ctm));
        $ptmm = 72.0 / 25.4;
        $this->assertEqualsWithDelta(50.0 * $ptmm, (float) ($ctm[1] ?? 0), 0.01);
        $pageh = $pdf->page->getPage()['height'];
        $this->assertEqualsWithDelta(($pageh - 80.0) * $ptmm, (float) ($ctm[2] ?? 0), 0.01);
    }

    /**
     * @throws \Throwable
     */
    public function testZeroSizeAnnotationInsideTheTemplateIsPlaced(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->setLink(10, 5, 0, 0, 'https://example.com/point');
        $pdf->setLink(45, 5, 0, 0, 'https://example.com/outside');
        $pdf->exitXObjectTemplate();

        $pdf->getXObjectTemplate($tid, 20, 30);

        $refs = $this->getAnnotRefs($pdf);
        $this->assertCount(1, $refs);
        $this->assertEqualsWithDelta([30.0, 35.0, 0.0, 0.0], $this->getAnnotationRect($pdf, $refs[0] ?? 0), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testExitRestoresTheEnclosingTemplateAndThePageHeight(): void
    {
        $pdf = $this->newDocument();
        $page = $pdf->page->getPage();
        /** @var float $pageh */
        $pageh = $this->getObjectProperty($pdf->graph, 'pageh');

        $outer = $pdf->newXObjectTemplate(60, 40);
        $inner = $pdf->newXObjectTemplate(20, 10);
        $this->assertSame($inner, $this->getObjectProperty($pdf, 'xobjtid'));
        $pdf->exitXObjectTemplate();
        $this->assertSame($outer, $this->getObjectProperty($pdf, 'xobjtid'));
        $this->assertEqualsWithDelta(40.0, $pdf->page->getPage()['height'], 0.0001);
        $pdf->exitXObjectTemplate();

        $this->assertSame('', $this->getObjectProperty($pdf, 'xobjtid'));
        $this->assertSame($page['pheight'], $pdf->page->getPage()['pheight']);
        $this->assertSame($pageh, $this->getObjectProperty($pdf->graph, 'pageh'));

        $pdf->exitXObjectTemplate();
        $this->assertSame('', $this->getObjectProperty($pdf, 'xobjtid'));
        $this->assertSame($page['pheight'], $pdf->page->getPage()['pheight']);
    }

    /**
     * @throws \Throwable
     */
    public function testFormFieldInATemplateKeepsTheTemplateOpen(): void
    {
        $pdf = $this->newDocument();
        $page = $pdf->page->getPage();
        $tid = $pdf->newXObjectTemplate(60, 40);

        $this->assertSame(0, $pdf->addFFText('name', 1, 1, 30, 6));
        $this->assertSame(0, $pdf->addFFButton('send', 1, 10, 30, 6, 'Send', 'https://example.com'));

        $this->assertSame($tid, $this->getObjectProperty($pdf, 'xobjtid'));
        $this->assertEqualsWithDelta(40.0, $pdf->page->getPage()['height'], 0.0001);
        $this->assertCount(2, $this->getTemplate($pdf, $tid)['annotations']);
        $pdf->exitXObjectTemplate();
        $this->assertSame('', $this->getObjectProperty($pdf, 'xobjtid'));
        $this->assertSame($page['pheight'], $pdf->page->getPage()['pheight']);

        $pdf->getXObjectTemplate($tid, 20, 30);
        $this->assertCount(2, $this->getAnnotRefs($pdf));
        $this->assertObjectsResolved($pdf->getOutPDFString());
    }

    /**
     * @throws \Throwable
     */
    public function testRadioGroupInATemplateListsEachPlacedWidget(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 10);
        $this->assertSame(0, $pdf->addFFRadioButton('choice', 1, 1, 5, 'A', true));
        $this->assertSame(0, $pdf->addFFRadioButton('choice', 10, 1, 5, 'B', false));
        $pdf->exitXObjectTemplate();

        /** @var array<string, array{kids: array<int, array{n: int, def: string}>}> $radio */
        $radio = $this->getObjectProperty($pdf, 'radiobuttons');
        $this->assertSame([], $radio['choice']['kids'] ?? null);

        $pdf->getXObjectTemplate($tid, 10, 10);
        $pdf->getXObjectTemplate($tid, 10, 30);

        /** @var array<string, array{kids: array<int, array{n: int, def: string}>}> $radio */
        $radio = $this->getObjectProperty($pdf, 'radiobuttons');
        $kids = $radio['choice']['kids'] ?? [];
        $this->assertSame($this->getAnnotRefs($pdf), \array_column($kids, 'n'));
        $this->assertSame(['A', 'Off', 'A', 'Off'], \array_column($kids, 'def'));

        $raw = $pdf->getOutPDFString();
        $this->assertObjectsResolved($raw);
        $kidlist = [];
        $this->assertSame(1, \preg_match('/\/FT \/Btn \/Kids \[([0-9 R]+)\]/', $raw, $kidlist));
        $this->assertSame(4, \substr_count($kidlist[1] ?? '', ' R'));
        $this->assertStringContainsString('/V /A', $raw);
    }

    /**
     * @throws \Throwable
     */
    public function testHtmlCellInATemplateIsAddedToTheTemplate(): void
    {
        $pdf = $this->newDocument();
        $content = $pdf->page->getPage()['content'];
        $pages = $pdf->page->getPages();
        $tid = $pdf->newXObjectTemplate(60, 20);

        $pdf->addHTMLCell('<p>Alpha <a href="https://example.com">Bravo</a></p>', 0, 0, 60);
        $pdf->exitXObjectTemplate();

        $this->assertSame($content, $pdf->page->getPage()['content']);
        $this->assertCount(\count($pages), $pdf->page->getPages());
        $tpl = $this->getTemplate($pdf, $tid);
        $this->assertStringContainsString('Alpha', $tpl['outdata']);
        $this->assertCount(1, $tpl['annotations']);
    }

    /**
     * @throws \Throwable
     */
    public function testLongHtmlCellInATemplateAddsNoPage(): void
    {
        $pdf = $this->newDocument();
        $content = $pdf->page->getPage()['content'];
        $pages = $pdf->page->getPages();
        $pdf->newXObjectTemplate(50, 20);

        $pdf->addHTMLCell(\str_repeat('<p>Charlie delta echo foxtrot.</p>', 100), 0, 0, 50);
        $pdf->exitXObjectTemplate();

        $this->assertSame($content, $pdf->page->getPage()['content']);
        $this->assertCount(\count($pages), $pdf->page->getPages());
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateUsesTheDocumentResourcesAndKeepsItsGroup(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(10, 10, ['CS' => 'DeviceRGB', 'I' => true, 'K' => false]);
        $pdf->addXObjectContent($tid, $pdf->getTextCell('Golf', 0, 0, 10, 10));
        $pdf->exitXObjectTemplate();
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 10));

        $raw = $pdf->getOutPDFString();

        $obj = $this->getObjectText($raw, $this->getTemplateObjectNumber($tid));
        $resdic = $pdf->page->getResourceDictObjID();
        $this->assertStringContainsString('/Resources ' . $resdic . ' 0 R', $obj);
        $this->assertStringContainsString(
            '/Group << /Type /Group /S /Transparency /CS /DeviceRGB /I true /K false >>',
            $obj,
        );
        $this->assertObjectsResolved($raw);
        $this->assertOnlyObjectZeroIsFree($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateSizeFollowsTheGivenDimensionsAndTheAspectRatio(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->exitXObjectTemplate();

        $this->assertSame([30.0, 50.0], $pdf->getXObjectTemplateSize($tid, 30, 50));
        $this->assertSame([80.0, 40.0], $pdf->getXObjectTemplateSize($tid, 80));
        $this->assertSame([20.0, 10.0], $pdf->getXObjectTemplateSize($tid, 0, 10));
        $this->assertSame([40.0, 20.0], $pdf->getXObjectTemplateSize($tid));
        $this->assertSame([0.0, 0.0], $pdf->getXObjectTemplateSize('XT999999'));
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateLargerThanTheRegionKeepsItsSize(): void
    {
        $pdf = $this->newDocument();
        $region = $pdf->page->getRegion();
        $wide = $pdf->newXObjectTemplate($region['RW'] * 2, $region['RH']);
        $pdf->exitXObjectTemplate();
        $tall = $pdf->newXObjectTemplate($region['RW'], $region['RH'] * 4);
        $pdf->exitXObjectTemplate();

        $this->assertEqualsWithDelta([$region['RW'] * 2, $region['RH']], $pdf->getXObjectTemplateSize($wide), 0.0001);
        $this->assertEqualsWithDelta([$region['RW'], $region['RH'] * 4], $pdf->getXObjectTemplateSize($tall), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testPageSizedTemplateWithNoSizeCoversThePage(): void
    {
        $pdf = $this->newDocument();
        $pdf->addPage(['margin' => ['PL' => 15, 'PR' => 15, 'PT' => 20, 'PB' => 20]]);
        $page = $pdf->page->getPage();
        $region = $pdf->page->getRegion();
        $this->assertLessThan($page['width'], $region['RW']);
        $this->assertLessThan($page['height'], $region['RH']);
        $tid = $pdf->newXObjectTemplate($page['width'], $page['height']);
        $pdf->exitXObjectTemplate();

        $out = $pdf->getXObjectTemplate($tid, 0, 0);

        $this->assertMatchesRegularExpression(
            '/\n1\.000000 0\.000000 0\.000000 1\.000000 0\.000000 -?0\.000000 cm\n\/' . $tid . ' Do\n/',
            $out,
        );
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateWithNoSizeInsideATemplateKeepsItsSize(): void
    {
        $pdf = $this->newDocument();
        $inner = $pdf->newXObjectTemplate(250, 250);
        $pdf->exitXObjectTemplate();
        $outer = $pdf->newXObjectTemplate(300, 300);

        $out = $pdf->getXObjectTemplate($inner, 0, 0);
        $pdf->exitXObjectTemplate();

        $this->assertSame([$inner], $this->getTemplate($pdf, $outer)['xobject']);
        $this->assertMatchesRegularExpression(
            '/\n1\.000000 0\.000000 0\.000000 1\.000000 0\.000000 [0-9.]+ cm\n\/' . $inner . ' Do\n/',
            $out,
        );
    }

    /**
     * @throws \Throwable
     */
    public function testTaggedLinkInATemplateHasAStructureElement(): void
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, 'pdfua1');
        $pdf->setTitle('Template link');
        $pdf->setLanguage('en');
        $font = $pdf->font->insert($pdf->pon, 'freesans', '', 12);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->setLink(0, 0, 20, 5, 'https://example.com/tagged');
        $pdf->exitXObjectTemplate();
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 10));

        $refs = $this->getAnnotRefs($pdf);
        $raw = $pdf->getOutPDFString();

        $this->assertCount(1, $refs);
        $annot = $this->getObjectText($raw, $refs[0] ?? 0);
        $this->assertStringContainsString('/Subtype /Link', $annot);
        $this->assertStringContainsString('/StructParent ', $annot);
        $this->assertMatchesRegularExpression('/\/S \/Link\b/', $raw);
        $this->assertObjectsResolved($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testTaggedHtmlInATemplateHasNoMarkedContentIds(): void
    {
        $pdf = $this->newDocument(true, false, null, 'pdfua1');
        $pdf->setTitle('Template HTML');
        $pdf->setLanguage('en');
        $tid = $pdf->newXObjectTemplate(80, 20);
        $pdf->addHTMLCell('<p>See <a href="https://example.com/html">the site</a></p>', 0, 0, 80);
        $pdf->exitXObjectTemplate();
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 10));
        $pdf->addPage();
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 10));

        $tpl = $this->getTemplate($pdf, $tid);
        $this->assertStringContainsString('the site', $tpl['outdata']);
        $this->assertStringNotContainsString('MCID', $tpl['outdata']);
        $raw = $pdf->getOutPDFString();
        $this->assertSame(0, \preg_match('/\/Type \/MCR/', $raw));
        $this->assertSame(2, \preg_match_all('/\/StructParent /', $raw));
        $this->assertObjectsResolved($raw);
    }

    /**
     * @return array<string, array{bool, int}>
     */
    public static function emptyTemplateOutputProvider(): array
    {
        return [
            'plain' => [false, -1],
            'compressed' => [true, -1],
            'aes-128' => [false, 2],
            'aes-256' => [true, 3],
        ];
    }

    /**
     * @throws \Throwable
     */
    #[DataProvider('emptyTemplateOutputProvider')]
    public function testEmptyTemplateIsWritten(bool $compress, int $encmode): void
    {
        $enc = null;
        if ($encmode >= 0) {
            $enc = new Encrypt(true, \md5('xobject-template'), $encmode, ['print'], 'user', 'owner');
        }

        $pdf = $this->newDocument(false, $compress, $enc);
        $tid = $pdf->newXObjectTemplate(50, 20);
        $pdf->exitXObjectTemplate();
        $this->assertSame('', $this->getTemplate($pdf, $tid)['outdata']);
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 10));

        $raw = $pdf->getOutPDFString();

        $oid = $this->getTemplateObjectNumber($tid);
        $this->assertMatchesRegularExpression('/\n' . $oid . ' 0 obj\n<< \/Type \/XObject \/Subtype \/Form/', $raw);
        $this->assertObjectsResolved($raw);
        $this->assertOnlyObjectZeroIsFree($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testEmptyTemplateNeverPlacedIsWritten(): void
    {
        $pdf = $this->newDocument(false);
        $tid = $pdf->newXObjectTemplate(50, 20);
        $pdf->exitXObjectTemplate();

        $raw = $pdf->getOutPDFString();

        $this->assertStringContainsString('/' . $tid . ' ' . $this->getTemplateObjectNumber($tid) . ' 0 R', $raw);
        $this->assertObjectsResolved($raw);
        $this->assertOnlyObjectZeroIsFree($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testEmptyTemplateInsideATemplateIsWritten(): void
    {
        $pdf = $this->newDocument(false);
        $inner = $pdf->newXObjectTemplate(50, 50);
        $pdf->exitXObjectTemplate();
        $outer = $pdf->newXObjectTemplate(100, 100);
        $pdf->addXObjectContent($outer, $pdf->getXObjectTemplate($inner, 0, 0));
        $pdf->exitXObjectTemplate();
        $pdf->page->addContent($pdf->getXObjectTemplate($outer, 10, 10));

        $raw = $pdf->getOutPDFString();

        $this->assertStringContainsString('/Subtype /Form', $this->getObjectText(
            $raw,
            $this->getTemplateObjectNumber($inner),
        ));
        $this->assertStringContainsString('/' . $inner . ' Do', $this->getObjectText(
            $raw,
            $this->getTemplateObjectNumber($outer),
        ));
        $this->assertObjectsResolved($raw);
        $this->assertOnlyObjectZeroIsFree($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testImportedPageIsWrittenOnceNextToAnEmptyTemplate(): void
    {
        $pdf = $this->newDocument(false);
        $srcId = $pdf->setImportSourceFile(__DIR__ . '/fixtures/simple_import.pdf');
        $tpl = $pdf->importPage($srcId, 1);
        $pdf->useImportedPage($tpl, 10, 10, 100);
        $tid = $pdf->newXObjectTemplate(50, 20);
        $pdf->exitXObjectTemplate();
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 150));

        $raw = $pdf->getOutPDFString();

        $this->assertStringContainsString('/' . $tpl->getXobjId() . ' Do', $raw);
        $this->assertObjectsResolved($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testAppearanceStreamsAreWrittenOnceNextToAnEmptyTemplate(): void
    {
        $pdf = $this->newDocument();
        $pdf->page->addAnnotRef($pdf->addFFText('name', 10, 10, 50, 6));
        $pdf->page->addAnnotRef($pdf->addFFCheckBox('agree', 10, 20, 5));
        $tid = $pdf->newXObjectTemplate(50, 20);
        $pdf->exitXObjectTemplate();
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 150));

        $raw = $pdf->getOutPDFString();

        $this->assertMatchesRegularExpression('/\/AP << \/N [0-9]+ 0 R/', $raw);
        $this->assertObjectsResolved($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateInsideATemplateIsPaintedAndKeepsThePageGeometry(): void
    {
        $pdf = $this->newDocument();
        $page = $pdf->page->getPage();
        /** @var float $pageh */
        $pageh = $this->getObjectProperty($pdf->graph, 'pageh');
        $inner = $pdf->newXObjectTemplate(100, 100);
        $pdf->addXObjectContent($inner, $pdf->getTextCell('A simple test', 0, 0, 100, 10));
        $pdf->exitXObjectTemplate();

        $outer = $pdf->newXObjectTemplate(200, 200);
        $pdf->addXObjectContent($outer, $pdf->getXObjectTemplate($inner, 0, 0));
        $this->assertSame($outer, $this->getObjectProperty($pdf, 'xobjtid'));
        $pdf->exitXObjectTemplate();
        $this->assertSame($page['pheight'], $pdf->page->getPage()['pheight']);
        $this->assertSame($pageh, $this->getObjectProperty($pdf->graph, 'pageh'));
        $pdf->page->addContent($pdf->getXObjectTemplate($outer, 10, 10));

        $raw = $pdf->getOutPDFString();

        $this->assertContains($inner, $this->getTemplate($pdf, $outer)['xobject']);
        $obj = $this->getObjectText($raw, $this->getTemplateObjectNumber($outer));
        $this->assertStringContainsString('/Resources ' . $pdf->page->getResourceDictObjID() . ' 0 R', $obj);
        $this->assertStringContainsString('/' . $inner . ' Do', $obj);
        $resdic = $this->getObjectText($raw, $pdf->page->getResourceDictObjID());
        $this->assertStringContainsString(
            '/' . $inner . ' ' . $this->getTemplateObjectNumber($inner) . ' 0 R',
            $resdic,
        );
        $this->assertObjectsResolved($raw);
        $this->assertOnlyObjectZeroIsFree($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateStartsWithTheCurrentFont(): void
    {
        $pdf = $this->newDocument();
        $current = $pdf->font->getCurrentFont();
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->exitXObjectTemplate();

        $tpl = $this->getTemplate($pdf, $tid);
        $this->assertSame($current['out'] . "\n", $tpl['outdata']);
        $this->assertSame([$current['key']], $tpl['font']);
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateWithoutACurrentFontStartsEmpty(): void
    {
        $pdf = $this->newDocument(false);
        $tid = $pdf->newXObjectTemplate(40, 20);
        $pdf->exitXObjectTemplate();

        $tpl = $this->getTemplate($pdf, $tid);
        $this->assertSame('', $tpl['outdata']);
        $this->assertSame([], $tpl['font']);
    }

    /**
     * @throws \Throwable
     */
    public function testFontChangeInATemplateFollowsTheInitialSelection(): void
    {
        $pdf = $this->newDocument();
        $initial = $pdf->font->getCurrentFont()['out'];
        $tid = $pdf->newXObjectTemplate(40, 20);
        $times = $pdf->font->insert($pdf->pon, 'times', 'B', 14);
        $pdf->addXObjectContent($tid, $times['out']);
        $pdf->exitXObjectTemplate();

        $outdata = $this->getTemplate($pdf, $tid)['outdata'];
        $this->assertStringStartsWith($initial . "\n", $outdata);
        $this->assertGreaterThan(\strpos($outdata, $initial), \strpos($outdata, $times['out']));
    }

    /**
     * @throws \Throwable
     */
    public function testTemplateTextKeepsTheCreationFontAfterAFontChange(): void
    {
        $pdf = $this->newDocument();
        $initial = $pdf->font->getCurrentFont()['out'];
        $tid = $pdf->newXObjectTemplate(100, 20);
        $pdf->addXObjectContent($tid, $pdf->getTextCell('WWWW helvetica', 0, 0, 60, 8));
        $pdf->exitXObjectTemplate();
        $courier = $pdf->font->insert($pdf->pon, 'courier', 'B', 30);
        $pdf->page->addContent($courier['out']);
        $pdf->page->addContent($pdf->getXObjectTemplate($tid, 10, 50));

        $raw = $pdf->getOutPDFString();

        $obj = $this->getObjectText($raw, $this->getTemplateObjectNumber($tid));
        $fontpos = \strpos($obj, $initial);
        $textpos = \strpos($obj, 'WWWW');
        $this->assertNotFalse($fontpos);
        $this->assertNotFalse($textpos);
        $this->assertLessThan($textpos, $fontpos);
        $this->assertStringNotContainsString($courier['out'], $obj);
    }

    /**
     * @throws \Throwable
     */
    public function testHtmlIdInATemplateSetsTheDestinationAtEachPlacement(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(60, 40);
        $pdf->addHTMLCell('<p>Opening line</p><p id="spot">Landing line</p>', 0, 0, 60);
        $this->assertSame('#fixed', $pdf->setNamedDestination('fixed', 0, 5, 6));
        $pdf->setNamedDestination('below', -1, 5, 50);
        $pdf->exitXObjectTemplate();

        /** @var array<string, array{p: int, x: float, y: float}> $dests */
        $dests = $this->getObjectProperty($pdf, 'dests');
        $this->assertSame(['fixed'], \array_keys($dests));
        $spot = $this->getTemplate($pdf, $tid)['dests']['spot'] ?? null;
        $this->assertNotNull($spot);
        $this->assertGreaterThan(0.0, $spot['y']);

        $pdf->getXObjectTemplate($tid, 10, 10);
        $pdf->addPage();
        $pdf->getXObjectTemplate($tid, 20, 100, 120, 80);

        /** @var array<string, array{p: int, x: float, y: float}> $dests */
        $dests = $this->getObjectProperty($pdf, 'dests');
        $this->assertArrayNotHasKey('below', $dests);
        $placed = $dests['spot'] ?? null;
        $this->assertNotNull($placed);
        $this->assertSame(1, $placed['p']);
        $this->assertEqualsWithDelta(
            [20.0 + (2.0 * $spot['x']), 100.0 + (2.0 * $spot['y'])],
            [$placed['x'], $placed['y']],
            0.0001,
        );
        $this->assertObjectsResolved($pdf->getOutPDFString());
    }

    /**
     * @throws \Throwable
     */
    public function testNestedPlacementStoresTheDestinationsInTheEnclosingTemplate(): void
    {
        $pdf = $this->newDocument();
        $inner = $pdf->newXObjectTemplate(20, 10);
        $pdf->setNamedDestination('mark', -1, 2, 3);
        $pdf->setNamedDestination('2026', -1, 4, 5);
        $pdf->exitXObjectTemplate();
        $outer = $pdf->newXObjectTemplate(60, 40);
        $pdf->addXObjectContent($outer, $pdf->getXObjectTemplate($inner, 5, 5));
        $pdf->exitXObjectTemplate();

        $this->assertSame([], $this->getObjectProperty($pdf, 'dests'));
        $this->assertEqualsWithDelta(
            ['x' => 7.0, 'y' => 8.0],
            $this->getTemplate($pdf, $outer)['dests']['mark'] ?? [],
            0.0001,
        );

        $pdf->getXObjectTemplate($outer, 10, 20);

        /** @var array<string, array{p: int, x: float, y: float}> $dests */
        $dests = $this->getObjectProperty($pdf, 'dests');
        $this->assertEqualsWithDelta(['p' => 0, 'x' => 17.0, 'y' => 28.0], $dests['mark'] ?? [], 0.0001);
        $this->assertEqualsWithDelta(['p' => 0, 'x' => 19.0, 'y' => 30.0], $dests['2026'] ?? [], 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testAlignedHtmlInATemplateMovesItsAnnotationsAndDestinations(): void
    {
        $html =
            '<table><tr><td height="30mm" style="vertical-align:bottom">'
            . '<a id="low" href="https://example.com/low">Low corner</a> <span id="2027">year</span></td></tr></table>';
        $page = $this->newDocument();
        $page->addHTMLCell($html, 0, 0, 100);
        /** @var array<int, array{y: float}> $annotation */
        $annotation = $this->getObjectProperty($page, 'annotation');
        $this->assertCount(1, $annotation);
        $expected = \reset($annotation)['y'] ?? 0.0;
        /** @var array<string, array{y: float}> $pagedests */
        $pagedests = $this->getObjectProperty($page, 'dests');
        $this->assertGreaterThan(20.0, $expected);

        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(100, 60);
        $pdf->addHTMLCell($html, 0, 0, 100);
        $pdf->exitXObjectTemplate();

        $tpl = $this->getTemplate($pdf, $tid);
        $this->assertCount(1, $tpl['annotations']);
        $this->assertEqualsWithDelta($expected, $tpl['annotations'][0]['y'] ?? 0.0, 0.0001);
        $this->assertEqualsWithDelta($pagedests['low']['y'] ?? -1.0, $tpl['dests']['low']['y'] ?? 0.0, 0.0001);
        $this->assertEqualsWithDelta($pagedests['2027']['y'] ?? -1.0, $tpl['dests']['2027']['y'] ?? 0.0, 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testFieldsInATemplatePlacedTwiceShareOneParentField(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(80, 20);
        $pdf->addFFText('city', 1, 1, 30, 6, ['subtype' => 'text', 'v' => 'Lyon']);
        $pdf->addFFCheckBox('agree', 40, 1, 5, 'Yes', true);
        $pdf->exitXObjectTemplate();
        $single = $pdf->addFFText('alone', 10, 200, 30, 6);
        $pdf->page->addAnnotRef($single);
        $pdf->getXObjectTemplate($tid, 10, 10);
        $pdf->getXObjectTemplate($tid, 10, 40);

        $raw = $pdf->getOutPDFString();
        $this->assertObjectsResolved($raw);
        $parents = [];
        \preg_match_all(
            '/\n([0-9]+) 0 obj\n<< \/FT \/(Tx|Btn) \/T \(([a-z]+)\) \/Kids \[([0-9 R]+)\]([^\n]*)>>\nendobj/',
            $raw,
            $parents,
            PREG_SET_ORDER,
        );
        $this->assertCount(2, $parents);
        $fields = [];
        $this->assertSame(1, \preg_match('/\/AcroForm << \/Fields \[([0-9 R]+)\]/', $raw, $fields));
        $fieldrefs = \array_map('intval', \explode(' 0 R', \trim(\str_replace('  ', ' ', $fields[1] ?? ''))));
        $this->assertContains($single, $fieldrefs);
        $this->assertStringContainsString('/T (alone)', $this->getObjectText($raw, $single));
        $this->assertStringNotContainsString('/Parent', $this->getObjectText($raw, $single));
        foreach ($parents as $parent) {
            $poid = (int) ($parent[1] ?? 0);
            $this->assertContains($poid, $fieldrefs);
            $this->assertSame(['Tx' => 'city', 'Btn' => 'agree'][$parent[2] ?? ''] ?? '', $parent[3] ?? '');
            $kids = [];
            \preg_match_all('/([0-9]+) 0 R/', $parent[4] ?? '', $kids);
            $this->assertCount(2, $kids[1] ?? []);
            $value = [];
            $this->assertSame(1, \preg_match('/\/V (\([^)]*\)|\/[A-Za-z]+)/', $parent[5] ?? '', $value));
            foreach ($kids[1] ?? [] as $kid) {
                $this->assertNotContains((int) $kid, $fieldrefs);
                $kidobj = $this->getObjectText($raw, (int) $kid);
                $this->assertStringContainsString('/Parent ' . $poid . ' 0 R', $kidobj);
                $this->assertStringNotContainsString('/T (', $kidobj);
                $this->assertStringNotContainsString('/V ', $kidobj);
                $this->assertStringNotContainsString('/Opt ', $kidobj);
            }
        }

        $this->assertStringContainsString('L' . "\0" . 'y' . "\0" . 'o' . "\0" . 'n', $parents[0][5] ?? '');
        $this->assertStringContainsString('/V /Yes', $parents[1][5] ?? '');
    }

    /**
     * @throws \Throwable
     */
    public function testSharedCheckBoxTakesTheCheckedValueAndTheExportValues(): void
    {
        $pdf = $this->newDocument(false);
        $first = $pdf->addFFCheckBox('lamp', 10, 10, 5, 'amber', false);
        $second = $pdf->addFFCheckBox('lamp', 10, 20, 5, 'amber', true);
        $pdf->page->addAnnotRef($first);
        $pdf->page->addAnnotRef($second);

        $raw = $pdf->getOutPDFString();

        $parent = [];
        $this->assertSame(1, \preg_match(
            '/<< \/FT \/Btn \/T \(lamp\) \/Kids \[ ' . $first . ' 0 R ' . $second . ' 0 R \]([^\n]*)>>/',
            $raw,
            $parent,
        ));
        $pdict = $parent[1] ?? '';
        $this->assertStringContainsString('/V /Yes', $pdict);
        $amber = "(\xFE\xFF\0a\0m\0b\0e\0r)";
        $this->assertStringContainsString('/Opt [' . $amber . $amber . ']', $pdict);
        foreach ([$first, $second] as $kid) {
            $kidobj = $this->getObjectText($raw, $kid);
            $this->assertStringContainsString('/AS /Yes', $kidobj);
            $this->assertStringNotContainsString('/Opt ', $kidobj);
        }

        $this->assertObjectsResolved($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testSharedFieldParentHasADescription(): void
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, 'pdfua1');
        $pdf->setTitle('Shared fields');
        $pdf->setLanguage('en');
        $font = $pdf->font->insert($pdf->pon, 'freesans', '', 12);
        $pdf->addPage();
        $pdf->page->addContent($font['out']);
        $tid = $pdf->newXObjectTemplate(80, 20);
        $pdf->addFFText('harbor', 1, 1, 30, 6, ['subtype' => 'text', 'tu' => 'Harbor name']);
        $pdf->addFFText('pier', 1, 10, 30, 6);
        $pdf->exitXObjectTemplate();
        $pdf->getXObjectTemplate($tid, 10, 10);
        $pdf->getXObjectTemplate($tid, 10, 40);

        $raw = $pdf->getOutPDFString();

        $this->assertSame(1, \preg_match(
            '/<< \/FT \/Tx \/T \(harbor\) \/Kids \[[0-9 R]+\] \/TU \(Harbor name\)/',
            $raw,
        ));
        $this->assertSame(1, \preg_match('/<< \/FT \/Tx \/T \(pier\) \/Kids \[[0-9 R]+\] \/TU \(pier\)/', $raw));
        $this->assertObjectsResolved($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testRadioGroupPlacedTwiceTurnsOnInUnison(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 10);
        $pdf->addFFRadioButton('twice', 1, 1, 5, 'A', true);
        $pdf->addFFRadioButton('twice', 10, 1, 5, 'B', false);
        $pdf->exitXObjectTemplate();
        $pdf->getXObjectTemplate($tid, 10, 10);
        $pdf->getXObjectTemplate($tid, 10, 30);
        $pdf->page->addAnnotRef($pdf->addFFRadioButton('once', 10, 60, 5, 'A', true));
        $pdf->page->addAnnotRef($pdf->addFFRadioButton('once', 20, 60, 5, 'B', false));

        $raw = $pdf->getOutPDFString();

        $this->assertSame(1, \preg_match('/\/Ff 33603584 \/T \(twice\)/', $raw));
        $this->assertSame(1, \preg_match('/\/Ff 49152 \/T \(once\)/', $raw));
        $this->assertObjectsResolved($raw);
    }

    /**
     * @throws \Throwable
     */
    public function testDistinctRadioButtonsSharingAnOnStateStayExclusive(): void
    {
        $pdf = $this->newDocument();
        foreach ([10.0, 20.0, 30.0] as $posx) {
            $pdf->page->addAnnotRef($pdf->addFFRadioButton('plain', $posx, 10, 5));
        }

        $tid = $pdf->newXObjectTemplate(20, 10);
        $pdf->addFFRadioButton('mixed', 1, 1, 5, 'A', true);
        $pdf->exitXObjectTemplate();
        $pdf->getXObjectTemplate($tid, 10, 30);
        $pdf->getXObjectTemplate($tid, 10, 50);
        $pdf->page->addAnnotRef($pdf->addFFRadioButton('mixed', 40, 30, 5, 'A'));

        $raw = $pdf->getOutPDFString();

        $this->assertSame(1, \preg_match('/\/Ff 49152 \/T \(plain\)/', $raw));
        $this->assertSame(1, \preg_match('/\/Ff 49152 \/T \(mixed\)/', $raw));
    }

    /**
     * @throws \Throwable
     */
    public function testSharedCheckBoxesWithDifferentExportValuesGetDistinctOnStates(): void
    {
        $pdf = $this->newDocument();
        $kids = [
            $pdf->addFFCheckBox('mood', 10, 10, 5, 'calm', false),
            $pdf->addFFCheckBox('mood', 20, 10, 5, 'brisk', true),
            $pdf->addFFCheckBox('mood', 30, 10, 5, 'brisk', false),
        ];
        /** @var TAnnotOpts $fresh */
        $fresh = [
            'subtype' => 'Widget',
            'ft' => 'Btn',
            't' => 'mood',
            'as' => 'Off',
            'opt' => ['fresh'],
            'ap' => ['n' => ['Yes' => '0 g', 'Off' => '1 g'], 'd' => '0.5 g'],
        ];
        $kids[] = $pdf->setAnnotation(40, 10, 5, 5, 'mood', $fresh);
        foreach ($kids as $oid) {
            $pdf->page->addAnnotRef($oid);
        }

        $raw = $pdf->getOutPDFString();

        $parent = [];
        $this->assertSame(1, \preg_match('/<< \/FT \/Btn \/T \(mood\) \/Kids \[[^\]]*\]([^\n]*)>>/', $raw, $parent));
        $pdict = $parent[1] ?? '';
        $this->assertStringContainsString('/V /1', $pdict);
        $calm = "(\xFE\xFF\0c\0a\0l\0m)";
        $brisk = "(\xFE\xFF\0b\0r\0i\0s\0k)";
        $freshopt = "(\xFE\xFF\0f\0r\0e\0s\0h)";
        $this->assertStringContainsString('/Opt [' . $calm . $brisk . $brisk . $freshopt . ']', $pdict);
        $expected = [
            ['/AS /Off', '/N << /0 '],
            ['/AS /1',   '/N << /1 '],
            ['/AS /1',   '/N << /1 '],
            ['/AS /Off', '/N << /3 '],
        ];
        foreach ($kids as $idx => $oid) {
            $kidobj = $this->getObjectText($raw, $oid);
            $this->assertStringContainsString($expected[$idx][0] ?? '', $kidobj);
            $this->assertStringContainsString($expected[$idx][1] ?? '', $kidobj);
            $this->assertStringNotContainsString('/Yes', $kidobj);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testFailedTemplateOpeningLeavesNoTemplateOpen(): void
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false);
        $this->expectExceptionObject(new \Com\Tecnick\Pdf\Page\Exception('The page with index -1 does not exist.'));
        try {
            $pdf->newXObjectTemplate(20, 10);
        } finally {
            $this->assertSame('', $this->getObjectProperty($pdf, 'xobjtid'));
            $this->assertSame([], $this->getObjectProperty($pdf, 'xobjtplstack'));
            $this->assertSame([], $this->getObjectProperty($pdf, 'xobjects'));
        }
    }

    /**
     * Returns the object ID of the normal appearance of an annotation.
     */
    private function getNormalAppearanceObject(string $annot): int
    {
        $match = [];
        $this->assertSame(1, \preg_match('/\/AP << \/N ([0-9]+) 0 R/', $annot, $match));

        return (int) ($match[1] ?? 0);
    }

    /**
     * @throws \Throwable
     */
    public function testScaledWidgetKeepsItsAppearanceSize(): void
    {
        $pdf = $this->newDocument();
        $tid = $pdf->newXObjectTemplate(40, 8);
        $pdf->addFFButton('halfsize', 0, 0, 40, 8, 'Half', 'app.beep(0);');
        $pdf->exitXObjectTemplate();
        $pdf->getXObjectTemplate($tid, 10, 10, 20);
        $pdf->getXObjectTemplate($tid, 10, 40);

        $refs = $this->getAnnotRefs($pdf);
        $raw = $pdf->getOutPDFString();

        $ptmm = 72.0 / 25.4;
        $bbox = \sprintf('/BBox [0 0 %F %F]', 40 * $ptmm, 8 * $ptmm);
        $this->assertCount(2, $refs);
        foreach ($refs as $oid) {
            $annot = $this->getObjectText($raw, $oid);
            $apobj = $this->getObjectText($raw, $this->getNormalAppearanceObject($annot));
            $this->assertStringContainsString($bbox, $apobj);
        }

        $this->assertEqualsWithDelta([10.0, 10.0, 20.0, 4.0], $this->getAnnotationRect($pdf, $refs[0] ?? 0), 0.0001);
    }

    /**
     * @throws \Throwable
     */
    public function testClippedWidgetShowsTheVisiblePartOfItsAppearance(): void
    {
        $pdf = $this->newDocument();
        $inner = $pdf->newXObjectTemplate(60, 20);
        $pdf->addFFButton('edge', -10, 12, 30, 10, 'Edge', 'app.beep(0);');
        $pdf->exitXObjectTemplate();
        $outer = $pdf->newXObjectTemplate(40, 20);
        $pdf->addXObjectContent($outer, $pdf->getXObjectTemplate($inner, 0, -14));
        $pdf->exitXObjectTemplate();
        $pdf->getXObjectTemplate($inner, 10, 10);
        $pdf->getXObjectTemplate($outer, 10, 50);

        $refs = $this->getAnnotRefs($pdf);
        $raw = $pdf->getOutPDFString();

        $ptmm = 72.0 / 25.4;
        $this->assertCount(2, $refs);
        $this->assertEqualsWithDelta([10.0, 22.0, 20.0, 8.0], $this->getAnnotationRect($pdf, $refs[0] ?? 0), 0.0001);
        $this->assertEqualsWithDelta([10.0, 50.0, 20.0, 6.0], $this->getAnnotationRect($pdf, $refs[1] ?? 0), 0.0001);
        $boxes = [
            [10.0, 2.0, 30.0, 10.0],
            [10.0, 2.0, 30.0, 8.0],
        ];
        foreach ($refs as $idx => $oid) {
            $box = $boxes[$idx] ?? [];
            $apobj = $this->getObjectText($raw, $this->getNormalAppearanceObject($this->getObjectText($raw, $oid)));
            $this->assertStringContainsString(
                \vsprintf('/BBox [%F %F %F %F]', [
                    ($box[0] ?? 0.0) * $ptmm,
                    ($box[1] ?? 0.0) * $ptmm,
                    ($box[2] ?? 0.0) * $ptmm,
                    ($box[3] ?? 0.0) * $ptmm,
                ]),
                $apobj,
            );
        }
    }

    /**
     * @throws \Throwable
     */
    public function testSharedButtonWithANumericOnStateShowsItOnEachKid(): void
    {
        $pdf = $this->newDocument();
        $kids = [];
        foreach ([[10.0, 'Off'], [30.0, '7']] as $kid) {
            /** @var TAnnotOpts $opt */
            $opt = [
                'subtype' => 'Widget',
                'ft' => 'Btn',
                't' => 'pick',
                'as' => $kid[1],
                'ap' => ['n' => ['7' => '0 g', 'Off' => '1 g']],
            ];
            $kids[] = $pdf->setAnnotation($kid[0], 10, 5, 5, 'pick', $opt);
        }

        /** @var TAnnotOpts $bareopt */
        $bareopt = ['subtype' => 'Widget', 'ft' => 'Btn', 't' => 'pick', 'as' => '7'];
        $bare = $pdf->setAnnotation(50, 10, 5, 5, 'pick', $bareopt);
        foreach ([...$kids, $bare] as $oid) {
            $pdf->page->addAnnotRef($oid);
        }

        $raw = $pdf->getOutPDFString();

        $this->assertSame(1, \preg_match('/<< \/FT \/Btn \/T \(pick\) \/Kids \[/', $raw));
        foreach ($kids as $oid) {
            $this->assertStringContainsString('/AS /7', $this->getObjectText($raw, $oid));
        }

        $this->assertStringContainsString('/AS /Off', $this->getObjectText($raw, $bare));
    }

    /**
     * @throws \Throwable
     */
    public function testEncryptedTemplateWidgetsUseTheirOwnObjectNumber(): void
    {
        $enc = new Encrypt(true, 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6', 2, ['print'], 'owl', 'raven');
        $pdf = $this->newDocument(true, false, $enc);
        $tid = $pdf->newXObjectTemplate(60, 10);
        $pdf->addFFButton('ring', 0, 0, 30, 8, 'Ring', 'app.beep(0);');
        $pdf->addFFRadioButton('tone', 35, 1, 5, 'Low', true);
        $pdf->exitXObjectTemplate();
        $pdf->getXObjectTemplate($tid, 10, 10);
        $pdf->getXObjectTemplate($tid, 10, 40);

        $refs = $this->getAnnotRefs($pdf);
        $raw = $pdf->getOutPDFString();
        $ring = "\xFE\xFF\0R\0i\0n\0g";
        $dot = 'l';
        $beep = "\xFE\xFF\0a\0p\0p\0.\0b\0e\0e\0p\0(\x000\0)\0;";

        $this->assertCount(4, $refs);
        foreach ([
            [$refs[0] ?? 0, $ring],
            [$refs[2] ?? 0, $ring],
            [$refs[1] ?? 0, $dot],
            [$refs[3] ?? 0, $dot],
        ] as $kid) {
            $this->assertSame($kid[1], $this->decryptEntry($enc, $raw, $kid[0], 'CA'));
        }

        foreach ([$refs[0] ?? 0, $refs[2] ?? 0] as $oid) {
            $this->assertSame($beep, $this->decryptEntry($enc, $raw, $oid, 'JS'));
        }
    }

    /**
     * Returns an AES-128 encrypted literal string entry of an object, decrypted with the object key.
     *
     * @throws \Throwable
     */
    private function decryptEntry(Encrypt $enc, string $raw, int $oid, string $key): string
    {
        $match = [];
        if (
            \preg_match('/\/' . $key . ' \(((?:\\\\.|[^\\\\)])*)\)/s', $this->getObjectText($raw, $oid), $match) !== 1
        ) {
            $this->fail('Missing /' . $key . ' in object ' . $oid);
        }

        $bin = (string) \preg_replace_callback(
            '/\\\\(.)/s',
            static fn(array $chr): string => ($chr[1] ?? '') === 'r' ? "\r" : $chr[1] ?? '',
            $match[1] ?? '',
        );
        $plain = \openssl_decrypt(
            \substr($bin, 16),
            'aes-128-cbc',
            $enc->getObjectKey($oid),
            OPENSSL_RAW_DATA,
            \substr($bin, 0, 16),
        );
        $this->assertIsString($plain);

        return $plain;
    }
}
