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
}
