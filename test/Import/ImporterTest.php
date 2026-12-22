<?php

/**
 * ImporterTest.php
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

namespace Test\Import;

use Com\Tecnick\File\File as ObjFile;
use Com\Tecnick\Pdf\Import\FontInspector;
use Com\Tecnick\Pdf\Import\ImportCorruptedSourceException;
use Com\Tecnick\Pdf\Import\Importer;
use Com\Tecnick\Pdf\Import\ImportPageOutOfRangeException;
use Com\Tecnick\Pdf\Import\ImportSourceNotFoundException;
use Com\Tecnick\Pdf\Import\ImportUnsupportedFeatureException;
use Com\Tecnick\Pdf\Import\ObjectMap;
use Com\Tecnick\Pdf\Import\PageTemplate;
use Com\Tecnick\Pdf\Import\SourceDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ImporterTest extends TestCase
{
    private function getObjectProperty(object $obj, string $name): mixed
    {
        $ref = new \ReflectionClass($obj);
        while ($ref !== false) {
            if ($ref->hasProperty($name)) {
                return $ref->getProperty($name)->getValue($obj);
            }

            $ref = $ref->getParentClass();
        }

        $this->fail('Property not found: ' . $name);
    }

    private function setObjectProperty(object $obj, string $name, mixed $value): void
    {
        $ref = new \ReflectionClass($obj);
        while ($ref !== false) {
            if ($ref->hasProperty($name)) {
                $ref->getProperty($name)->setValue($obj, $value);
                return;
            }

            $ref = $ref->getParentClass();
        }

        $this->fail('Property not found: ' . $name);
    }

    private function invokeImporterMethod(Importer $importer, string $method, mixed ...$args): mixed
    {
        $ref = new \ReflectionClass($importer);
        return $ref->getMethod($method)->invokeArgs($importer, $args);
    }

    private function fixtureData(): string
    {
        $path = __DIR__ . '/../fixtures/simple_import.pdf';
        $data = file_get_contents($path);
        $this->assertNotFalse($data);
        return $data;
    }

    private function multipageFixtureData(): string
    {
        $path = __DIR__ . '/../fixtures/multipage_import.pdf';
        $data = file_get_contents($path);
        $this->assertNotFalse($data);
        return $data;
    }

    private function encryptedFixtureData(): string
    {
        $path = __DIR__ . '/../fixtures/encrypted_import_stub.pdf';
        $data = file_get_contents($path);
        $this->assertNotFalse($data);
        return $data;
    }

    private function rotatedFixtureData(): string
    {
        $path = __DIR__ . '/../fixtures/rotated_import.pdf';
        $data = file_get_contents($path);
        $this->assertNotFalse($data);
        return $data;
    }

    /** @throws \Throwable */
    private function makeObjFile(): ObjFile
    {
        return new ObjFile(allowedPaths: ['*']);
    }

    /** @throws \Throwable */
    private function makeImporter(): Importer
    {
        $xobjects = [];
        $pon = 0;
        return new Importer($xobjects, $pon, $this->makeObjFile());
    }

    /**
     * Build a minimal classic-xref donor PDF with a configurable declared
     * /Count and a configurable number of real pages, to verify that the
     * declared value never drives page counting or import loops.
     * Only small values must ever be used here.
     */
    private function buildDonorPdf(?int $declaredCount, int $realPages): string
    {
        $objects = [];
        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";

        $kids = [];
        for ($idx = 0; $idx < $realPages; ++$idx) {
            $kids[] = (3 + $idx) . ' 0 R';
        }

        $countEntry = $declaredCount === null ? '' : ' /Count ' . $declaredCount;
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [" . implode(' ', $kids) . ']' . $countEntry . " >>\nendobj\n";
        for ($idx = 0; $idx < $realPages; ++$idx) {
            $num = 3 + $idx;
            $objects[$num] =
                $num . " 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Resources << >> >>\nendobj\n";
        }

        $pdf = "%PDF-1.7\n";
        $offsets = [];
        foreach ($objects as $num => $text) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $text;
        }

        $xrefStart = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach (array_keys($objects) as $num) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        return $pdf . "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefStart}\n%%EOF";
    }

    /**
     * Build a donor PDF whose objects form a chain of indirect /Length references.
     *
     * @param int $chain Number of chained stream objects.
     */
    private function buildLengthChainPdf(int $chain): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Resources << >> >>',
        ];

        for ($idx = 0; $idx < $chain; ++$idx) {
            $objects[4 + $idx] = '<< /Length ' . (5 + $idx) . " 0 R >>\nstream\nab\nendstream";
        }

        $objects[4 + $chain] = '2';

        $pdf = "%PDF-1.7\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefStart = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach (array_keys($objects) as $num) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        return $pdf . "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefStart}\n%%EOF";
    }

    /**
     * Build a one-page PDF whose page resources reference the given number of Form XObjects.
     *
     * @param int $forms Number of Form XObjects listed in the page resources.
     */
    private function buildWideResourcePdf(int $forms): string
    {
        $refs = [];
        for ($idx = 0; $idx < $forms; ++$idx) {
            $refs[] = '/X' . $idx . ' ' . (5 + $idx) . ' 0 R';
        }

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 =>
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 200] /Contents 4 0 R'
                    . ' /Resources << /XObject << '
                    . implode(' ', $refs)
                    . ' >> >> >>',
            4 => "<< /Length 0 >>\nstream\n\nendstream",
        ];

        for ($idx = 0; $idx < $forms; ++$idx) {
            $objects[5 + $idx] =
                '<< /Type /XObject /Subtype /Form /BBox [0 0 1 1]'
                . " /Resources << /ProcSet [/PDF] >> /Length 0 >>\nstream\n\nendstream";
        }

        $pdf = "%PDF-1.7\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefStart = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
        foreach (array_keys($objects) as $num) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
        }

        return $pdf . "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefStart}\n%%EOF";
    }

    /**
     * Assemble a classic-xref PDF from a map of object number to object body.
     *
     * @param array<int, string> $objects Object bodies keyed by object number.
     */
    private function assemblePdf(array $objects): string
    {
        $pdf = "%PDF-1.7\n";
        $xrefRows = '';
        foreach ($objects as $num => $body) {
            $xrefRows .= sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefStart = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n" . $xrefRows;

        return $pdf . "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefStart}\n%%EOF";
    }

    /**
     * Build a one-page PDF whose /Contents is an indirect reference to the
     * object given as the page content value.
     *
     * @param string             $contentsValue Value written as the page /Contents entry.
     * @param array<int, string> $extra         Additional objects, keyed by object number.
     */
    private function buildIndirectContentsPdf(string $contentsValue, array $extra): string
    {
        return $this->assemblePdf([
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 100] /Contents ' . $contentsValue . ' >>',
        ] + $extra);
    }

    /**
     * Build the body of a plain (unfiltered) stream object.
     */
    private function plainStreamObject(string $bytes): string
    {
        return '<< /Length ' . strlen($bytes) . " >>\nstream\n" . $bytes . "\nendstream";
    }

    /** @throws \Throwable */
    public function testImportPageResolvesContentsReferenceToStreamArray(): void
    {
        // /Contents 4 0 R where object 4 is [5 0 R 6 0 R], not a stream.
        $data = $this->buildIndirectContentsPdf('4 0 R', [
            4 => '[5 0 R 6 0 R]',
            5 => $this->plainStreamObject('10 20 m 30 40 l S'),
            6 => $this->plainStreamObject('50 60 m 70 80 l S'),
        ]);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);
        $out = $importer->getOutImportedObjects();

        $this->assertStringContainsString('10 20 m 30 40 l S', $out);
        $this->assertStringContainsString('50 60 m 70 80 l S', $out);
        $this->assertStringNotContainsString('/Length 0 >>', $out);
        $this->assertSame([], $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testImportPageResolvesContentsReferenceToSingleStreamArray(): void
    {
        $data = $this->buildIndirectContentsPdf('4 0 R', [
            4 => '[5 0 R]',
            5 => $this->plainStreamObject('10 20 m 30 40 l S'),
        ]);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);

        $this->assertStringContainsString('10 20 m 30 40 l S', $importer->getOutImportedObjects());
        $this->assertSame([], $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testImportPageWritesEscapedResourceNamesMatchingTheContent(): void
    {
        $data = \file_get_contents(__DIR__ . '/../fixtures/escaped_names_import.pdf');
        $this->assertNotFalse($data);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);
        $out = $importer->getOutImportedObjects();

        $this->assertStringContainsString('/#2FG1 gs /CS#200 cs', $out);
        $this->assertMatchesRegularExpression('#/ColorSpace << /CS\#200 \d+ 0 R >>#', $out);
        $this->assertMatchesRegularExpression('#/ExtGState << /\#2FG1 \d+ 0 R >>#', $out);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function emptyResourcesPageProvider(): array
    {
        return [
            'empty resource dictionary' => [' /Resources << >>'],
            'no resource dictionary' => [''],
        ];
    }

    /** @throws \Throwable */
    #[DataProvider('emptyResourcesPageProvider')]
    public function testImportPageWritesAResourceDictionaryForAPageWithoutResources(string $resources): void
    {
        $data = $this->assemblePdf([
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 200 100]' . $resources . ' /Contents 4 0 R >>',
            4 => $this->plainStreamObject(''),
        ]);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);
        $out = $importer->getOutImportedObjects();

        $this->assertStringContainsString('/Subtype /Form', $out);
        $this->assertStringContainsString('/Resources << >>', $out);
        $this->assertDoesNotMatchRegularExpression('#/Resources\s+/#', $out);
    }

    /** @throws \Throwable */
    public function testImportPageReportsUnextractableContentStream(): void
    {
        // /Contents points to a dictionary that carries no stream.
        $data = $this->buildIndirectContentsPdf('4 0 R', [4 => '<< /Type /Metadata >>']);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);

        $this->assertStringContainsString('has a /Contents entry but no content stream could be extracted', implode(
            "\n",
            $importer->getWarnings(),
        ));
    }

    /** @throws \Throwable */
    public function testImportPageDoesNotReportLegallyEmptyContentStream(): void
    {
        $data = $this->buildIndirectContentsPdf('4 0 R', [4 => "<< /Length 0 >>\nstream\n\nendstream"]);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);

        $this->assertSame([], $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testImportPageDoesNotReportEmptyContentsArray(): void
    {
        // An empty /Contents array is a legal empty content: the page is blank by design.
        $data = $this->buildIndirectContentsPdf('4 0 R', [4 => '[]']);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);

        $this->assertSame([], $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testImportPageKeepsStreamWithFalseEndstreamMarkerInPayload(): void
    {
        // An indirect /Length that cannot be resolved makes the parser cut the payload at the
        // "endstream" marker it contains and tokenize the rest: the object is still a stream.
        $data = $this->buildIndirectContentsPdf('4 0 R', [
            4 => "<< /Length 99 0 R >>\nstream\nq endstream [(a) (b)] Q\nendstream",
        ]);

        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);

        $this->assertStringContainsString('q ', $importer->getOutImportedObjects());
        $this->assertSame([], $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testTruncatedEmbeddedFontWalkIsReported(): void
    {
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile(), requireEmbeddedFonts: true);

        $srcId = $importer->setImportSourceData($this->buildWideResourcePdf(FontInspector::MAX_RESOURCE_NODES + 1));
        $importer->importPage($srcId, 1);

        $warnings = implode("\n", $importer->getWarnings());

        $this->assertStringContainsString(
            'stopped after ' . FontInspector::MAX_RESOURCE_NODES . ' resource dictionaries',
            $warnings,
        );
    }

    /** @throws \Throwable */
    public function testCompleteEmbeddedFontWalkIsNotReported(): void
    {
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile(), requireEmbeddedFonts: true);

        $srcId = $importer->setImportSourceData($this->buildWideResourcePdf(4));
        $importer->importPage($srcId, 1);

        $this->assertSame([], $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testParserLimitsAreReportedAsImporterWarnings(): void
    {
        $importer = $this->makeImporter();
        $importer->setImportSourceData($this->buildLengthChainPdf(20), ['max_resolution_depth' => 4]);

        $warnings = $importer->getWarnings();

        $this->assertCount(1, $warnings);
        $warning = $warnings[0] ?? '';
        $this->assertStringContainsString('was not fully resolved while parsing', $warning);
        $this->assertStringContainsString('resolution depth limit (4)', $warning);
    }

    /** @throws \Throwable */
    public function testParserLimitWarningsAreNotDuplicatedPerSource(): void
    {
        $data = $this->buildLengthChainPdf(20);
        $importer = $this->makeImporter();
        $importer->setImportSourceData($data, ['max_resolution_depth' => 4]);
        $importer->setImportSourceData($data, ['max_resolution_depth' => 4]);

        $this->assertCount(1, $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testNoWarningIsReportedWhenNoLimitIsReached(): void
    {
        $importer = $this->makeImporter();
        $importer->setImportSourceData($this->buildLengthChainPdf(20));

        $this->assertSame([], $importer->getWarnings());
    }

    /** @throws \Throwable */
    public function testSetImportSourceDataReturnsSha256Id(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $this->assertSame(hash('sha256', $data), $srcId);
    }

    /** @throws \Throwable */
    public function testSetImportSourceFileReturnsSourceId(): void
    {
        $path = __DIR__ . '/../fixtures/simple_import.pdf';
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceFile($path);
        $this->assertNotEmpty($srcId);
    }

    /** @throws \Throwable */
    public function testSetImportSourceFileThrowsForMissingFile(): void
    {
        $importer = $this->makeImporter();
        $this->expectException(ImportSourceNotFoundException::class);
        $importer->setImportSourceFile('/nonexistent/path/to/file.pdf');
    }

    /** @throws \Throwable */
    public function testSetImportSourceDataIsIdempotent(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $id1 = $importer->setImportSourceData($data);
        $id2 = $importer->setImportSourceData($data);
        $this->assertSame($id1, $id2);
    }

    /** @throws \Throwable */
    public function testSetImportSourceDataAcceptsPasswordOptionForUnencryptedPdf(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data, ['password' => 'secret']);
        $this->assertNotEmpty($srcId);
    }

    /** @throws \Throwable */
    public function testSetImportSourceDataThrowsForEncryptedPdf(): void
    {
        $data = $this->encryptedFixtureData();
        $importer = $this->makeImporter();
        $this->expectException(ImportUnsupportedFeatureException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote('encrypted PDF', '/') . '/');
        $importer->setImportSourceData($data);
    }

    /** @throws \Throwable */
    public function testSetImportSourceDataWithPasswordStillThrowsForEncryptedPdf(): void
    {
        $data = $this->encryptedFixtureData();
        $importer = $this->makeImporter();
        $this->expectException(ImportUnsupportedFeatureException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote('password-based import is not supported', '/') . '/');
        $importer->setImportSourceData($data, ['password' => 'secret']);
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountReturnsOne(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $this->assertSame(1, $importer->getSourcePageCount($srcId));
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountThrowsForUnknownSource(): void
    {
        $importer = $this->makeImporter();
        $this->expectException(ImportSourceNotFoundException::class);
        $importer->getSourcePageCount('invalid-source-id');
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountIgnoresForgedOversizedCount(): void
    {
        // The donor declares /Count 50 but only one page is reachable
        // through /Kids; the declared value must not be trusted.
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($this->buildDonorPdf(50, 1));
        $this->assertSame(1, $importer->getSourcePageCount($srcId));
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountIgnoresUndersizedCount(): void
    {
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($this->buildDonorPdf(1, 2));
        $this->assertSame(2, $importer->getSourcePageCount($srcId));
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountWorksWithoutDeclaredCount(): void
    {
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($this->buildDonorPdf(null, 2));
        $this->assertSame(2, $importer->getSourcePageCount($srcId));
    }

    /** @throws \Throwable */
    public function testImportPageReturnsPageTemplate(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $tpl = $importer->importPage($srcId, 1);
        $this->assertInstanceOf(PageTemplate::class, $tpl);
    }

    /** @throws \Throwable */
    public function testImportPageRegistersXobject(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $tpl = $importer->importPage($srcId, 1);
        $this->assertArrayHasKey($tpl->getXobjId(), $xobjects);
    }

    /** @throws \Throwable */
    public function testImportPageRebuildsMissingObjectMapForKnownSource(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);

        $this->setObjectProperty($importer, 'objectMaps', []);

        $tpl = $importer->importPage($srcId, 1, ['cache' => false]);
        /** @var array<string, ObjectMap> $maps */
        $maps = $this->getObjectProperty($importer, 'objectMaps');

        $this->assertInstanceOf(PageTemplate::class, $tpl);
        $this->assertIsArray($maps);
        $this->assertArrayHasKey($srcId, $maps);
        $this->assertInstanceOf(ObjectMap::class, $maps[$srcId] ?? null);
    }

    /** @throws \Throwable */
    public function testImportPageXobjectHasCorrectObjectNumber(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $tpl = $importer->importPage($srcId, 1);
        // The xobject's object number must be a positive integer allocated from pon.
        $xobjId = $tpl->getXobjId();
        $xobj = [];
        if (isset($xobjects[$xobjId]) && \is_array($xobjects[$xobjId])) {
            $xobj = $xobjects[$xobjId];
        }
        $this->assertIsArray($xobj);
        $this->assertArrayHasKey('n', $xobj);
        $this->assertGreaterThan(0, $xobj['n'] ?? 0);
    }

    /** @throws \Throwable */
    public function testImportPageSwapsDimensionsForQuarterTurnRotation(): void
    {
        $data = $this->rotatedFixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);

        $tpl = $importer->importPage($srcId, 1);

        $this->assertSame(90, $tpl->getRotation());
        $this->assertSame(500.0, $tpl->getWidth());
        $this->assertSame(300.0, $tpl->getHeight());
    }

    /** @throws \Throwable */
    public function testImportPageCanIgnoreRotationWhenRequested(): void
    {
        $data = $this->rotatedFixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);

        $tpl = $importer->importPage($srcId, 1, ['respectRotation' => false, 'cache' => false]);

        $this->assertSame(0, $tpl->getRotation());
        $this->assertSame(300.0, $tpl->getWidth());
        $this->assertSame(500.0, $tpl->getHeight());
    }

    /** @throws \Throwable */
    public function testImportPageTemplateHasExpectedDimensions(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $tpl = $importer->importPage($srcId, 1);
        // fixture mediabox is 612x792; cropbox falls back to mediabox
        $this->assertEqualsWithDelta(612.0, $tpl->getWidth(), 0.01);
        $this->assertEqualsWithDelta(792.0, $tpl->getHeight(), 0.01);
    }

    /** @throws \Throwable */
    public function testImportPageCacheReturnsIdenticalTemplate(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $tpl1 = $importer->importPage($srcId, 1);
        $tpl2 = $importer->importPage($srcId, 1);
        $this->assertSame($tpl1->getXobjId(), $tpl2->getXobjId());
    }

    /** @throws \Throwable */
    public function testImportPageThrowsForOutOfRangePage(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $this->expectException(ImportPageOutOfRangeException::class);
        $importer->importPage($srcId, 999);
    }

    /** @throws \Throwable */
    public function testImportPageThrowsForUnknownSourceId(): void
    {
        $importer = $this->makeImporter();
        $this->expectException(ImportSourceNotFoundException::class);
        $importer->importPage('unknown-id', 1);
    }

    /** @throws \Throwable */
    public function testGetOutImportedObjectsReturnsNonEmptyString(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);
        $out = $importer->getOutImportedObjects();
        $this->assertNotEmpty($out);
        $this->assertStringContainsString(' 0 obj', $out);
        $this->assertStringContainsString('endobj', $out);
    }

    /** @throws \Throwable */
    public function testGetOutImportedObjectsClearsQueue(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $importer->importPage($srcId, 1);
        $importer->getOutImportedObjects();
        $this->assertSame('', $importer->getOutImportedObjects());
    }

    /** @throws \Throwable */
    public function testCleanUpReleasesState(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $importer->cleanUp();
        $this->expectException(ImportSourceNotFoundException::class);
        $importer->getSourcePageCount($srcId);
    }

    /** @throws \Throwable */
    public function testCleanUpClearsPageIndexCache(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $this->assertSame(1, $importer->getSourcePageCount($srcId));
        $importer->cleanUp();
        $this->assertSame([], $this->getObjectProperty($importer, 'pageIndexes'));
    }

    /** @throws \Throwable */
    public function testSelectBoxFallsBackToMediaBoxWhenRequestedBoxIsMissing(): void
    {
        $importer = $this->makeImporter();

        /** @var array{0: float, 1: float, 2: float, 3: float} $box */
        $box = $this->invokeImporterMethod(
            $importer,
            'selectBox',
            [
                'mediaBox' => [10, 20, 210, 420],
            ],
            'BleedBox',
        );

        $this->assertSame([10.0, 20.0, 210.0, 420.0], $box);
    }

    /** @throws \Throwable */
    public function testSelectBoxReturnsZeroBoxForInvalidCoordinates(): void
    {
        $importer = $this->makeImporter();

        /** @var array{0: float, 1: float, 2: float, 3: float} $box */
        $box = $this->invokeImporterMethod(
            $importer,
            'selectBox',
            [
                'cropBox' => [0, 1, 2, 'bad'],
            ],
            'CropBox',
        );

        $this->assertSame([0.0, 0.0, 0.0, 0.0], $box);
    }

    /** @throws \Throwable */
    public function testFormMatrixSupportsHalfAndThreeQuarterTurns(): void
    {
        $importer = $this->makeImporter();
        $box = [0.0, 0.0, 200.0, 400.0];

        /** @var array<int, float> $halfTurn */
        $halfTurn = $this->invokeImporterMethod($importer, 'formMatrix', $box, 180);
        /** @var array<int, float> $threeQuarterTurn */
        $threeQuarterTurn = $this->invokeImporterMethod($importer, 'formMatrix', $box, 270);
        /** @var array<int, float> $negativeQuarterTurn */
        $negativeQuarterTurn = $this->invokeImporterMethod($importer, 'formMatrix', $box, -90);

        $this->assertSame([-1.0, 0.0, 0.0, -1.0, 200.0, 400.0], $halfTurn);
        $this->assertEquals([0.0, 1.0, -1.0, 0.0, 400.0, 0.0], $threeQuarterTurn);
        $this->assertSame($threeQuarterTurn, $negativeQuarterTurn);

        // a box away from the origin is moved onto it
        /** @var array<int, float> $offsetQuarterTurn */
        $offsetQuarterTurn = $this->invokeImporterMethod($importer, 'formMatrix', [30.0, 24.0, 390.0, 276.0], 90);
        $this->assertEquals([0.0, -1.0, 1.0, 0.0, -24.0, 390.0], $offsetQuarterTurn);
    }

    /**
     * Build a one-page ticket stub: a dashed perforation line and a filled tab
     * at the upper-left corner of the visible area.
     *
     * @param string $boxes Page box entries of the page dictionary.
     * @param int    $tabX  Abscissa of the lower-left corner of the tab.
     * @param int    $tabY  Ordinate of the lower-left corner of the tab.
     */
    private function buildTicketStubPdf(string $boxes, int $tabX = 34, int $tabY = 236): string
    {
        $content = '0.55 g ' . $tabX . ' ' . $tabY . ' 36 36 re f 0 G 1 w [4 3] 0 d 300 30 m 300 270 l S';

        return $this->assemblePdf([
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R ' . $boxes . ' /Resources << >> /Contents 4 0 R >>',
            4 => $this->plainStreamObject($content),
        ]);
    }

    /**
     * Return the /BBox and /Matrix numbers of the imported page form.
     *
     * @return array{0: list<float>, 1: list<float>}
     */
    private function getFormBoxAndMatrix(string $out): array
    {
        $match = [];
        $this->assertSame(1, \preg_match('/\/BBox \[([^\]]+)\] \/Matrix \[([^\]]+)\]/', $out, $match));
        $bbox = \array_map(\floatval(...), \explode(' ', $match[1] ?? ''));
        $matrix = \array_map(\floatval(...), \explode(' ', $match[2] ?? ''));
        $this->assertCount(4, $bbox);
        $this->assertCount(6, $matrix);

        return [$bbox, $matrix];
    }

    /**
     * Map a form space point to the template space.
     *
     * @param list<float> $matrix Form matrix.
     *
     * @return array{0: float, 1: float}
     */
    private function mapFormPoint(array $matrix, float $posx, float $posy): array
    {
        return [
            (($matrix[0] ?? 0.0) * $posx) + (($matrix[2] ?? 0.0) * $posy) + ($matrix[4] ?? 0.0),
            (($matrix[1] ?? 0.0) * $posx) + (($matrix[3] ?? 0.0) * $posy) + ($matrix[5] ?? 0.0),
        ];
    }

    /**
     * Assert that the form maps its /BBox exactly onto [0 0 width height] and
     * the tab centre into the expected quadrant of the template.
     *
     * @param string $quadrant Two letters: T or B, then L or R.
     */
    private function assertFormFillsTemplate(
        string $out,
        float $width,
        float $height,
        float $tabX,
        float $tabY,
        string $quadrant,
    ): void {
        [$bbox, $matrix] = $this->getFormBoxAndMatrix($out);
        $xs = [];
        $ys = [];
        foreach ([[0, 1], [2, 1], [2, 3], [0, 3]] as [$ix, $iy]) {
            [$mapx, $mapy] = $this->mapFormPoint($matrix, $bbox[$ix] ?? 0.0, $bbox[$iy] ?? 0.0);
            $xs[] = $mapx;
            $ys[] = $mapy;
        }

        $this->assertEqualsWithDelta(0.0, \min($xs), 0.0001);
        $this->assertEqualsWithDelta(0.0, \min($ys), 0.0001);
        $this->assertEqualsWithDelta($width, \max($xs), 0.0001);
        $this->assertEqualsWithDelta($height, \max($ys), 0.0001);

        [$mapx, $mapy] = $this->mapFormPoint($matrix, $tabX, $tabY);
        $this->assertSame($quadrant[0] === 'T', $mapy > ($height / 2), 'vertical quadrant ' . $quadrant);
        $this->assertSame($quadrant[1] === 'R', $mapx > ($width / 2), 'horizontal quadrant ' . $quadrant);
    }

    /** @throws \Throwable */
    public function testImportPageMapsAnOffsetCropBoxOntoTheTemplateForEveryRotation(): void
    {
        $quadrants = [0 => 'TL', 90 => 'TR', 180 => 'BR', 270 => 'BL', -90 => 'BL'];
        foreach ($quadrants as $rotate => $quadrant) {
            $data = $this->buildTicketStubPdf('/MediaBox [0 0 420 300] /CropBox [30 24 390 276] /Rotate ' . $rotate);
            $importer = $this->makeImporter();
            $tpl = $importer->importPage($importer->setImportSourceData($data), 1);
            $turned = $rotate === 90 || $rotate === 270 || $rotate === -90;

            $this->assertSame($turned ? 252.0 : 360.0, $tpl->getWidth());
            $this->assertSame($turned ? 360.0 : 252.0, $tpl->getHeight());
            $this->assertFormFillsTemplate(
                $importer->getOutImportedObjects(),
                $tpl->getWidth(),
                $tpl->getHeight(),
                52.0,
                254.0,
                $quadrant,
            );
        }
    }

    /** @throws \Throwable */
    public function testImportPageMapsAnOffsetMediaBoxOntoTheTemplate(): void
    {
        foreach (['' => 'TL', ' /Rotate 90' => 'TR'] as $rotate => $quadrant) {
            $data = $this->buildTicketStubPdf('/MediaBox [30 24 390 276]' . $rotate);
            $importer = $this->makeImporter();
            $tpl = $importer->importPage($importer->setImportSourceData($data), 1);
            $this->assertFormFillsTemplate(
                $importer->getOutImportedObjects(),
                $tpl->getWidth(),
                $tpl->getHeight(),
                52.0,
                254.0,
                $quadrant,
            );
        }

        // a box with negative coordinates
        $data = $this->buildTicketStubPdf('/MediaBox [-60 -40 320 240] /CropBox [-50 -30 310 222]', -46, 180);
        $importer = $this->makeImporter();
        $tpl = $importer->importPage($importer->setImportSourceData($data), 1);
        $this->assertSame(360.0, $tpl->getWidth());
        $this->assertSame(252.0, $tpl->getHeight());
        $this->assertFormFillsTemplate($importer->getOutImportedObjects(), 360.0, 252.0, -28.0, 198.0, 'TL');
    }

    /** @throws \Throwable */
    public function testImportPageMapsOffsetBoxOptionsOntoTheTemplate(): void
    {
        $data = $this->buildTicketStubPdf(
            '/MediaBox [0 0 420 300] /BleedBox [12 9 408 291] /TrimBox [24 18 396 282] /ArtBox [30 24 390 276]',
        );
        foreach ([
            'BleedBox' => [396.0, 282.0],
            'TrimBox' => [372.0, 264.0],
            'ArtBox' => [360.0, 252.0],
        ] as $box => $size) {
            $importer = $this->makeImporter();
            $tpl = $importer->importPage($importer->setImportSourceData($data), 1, ['box' => $box]);
            $this->assertSame($size, [$tpl->getWidth(), $tpl->getHeight()], $box);
            $this->assertFormFillsTemplate($importer->getOutImportedObjects(), $size[0], $size[1], 52.0, 254.0, 'TL');
        }
    }

    /** @throws \Throwable */
    public function testImportPageWritesTheFormMatrixWithFixedDecimals(): void
    {
        $out = '';
        foreach (['/MediaBox [0.0000001 0 420 300]', '/MediaBox [0 0 420 300]'] as $boxes) {
            $importer = $this->makeImporter();
            $importer->importPage($importer->setImportSourceData($this->buildTicketStubPdf($boxes)), 1);
            $out = $importer->getOutImportedObjects();
            $match = [];
            $this->assertSame(1, \preg_match('/\/Matrix \[([^\]]+)\]/', $out, $match));
            foreach (\explode(' ', $match[1] ?? '') as $num) {
                $this->assertMatchesRegularExpression('/^-?[0-9]+\.[0-9]{6}$/', $num);
            }
        }

        // a zero origin is not written as a negative zero
        $this->assertStringContainsString('/Matrix [1.000000 0.000000 0.000000 1.000000 0.000000 0.000000]', $out);
    }

    /** @throws \Throwable */
    public function testImportPageNormalizesReversedBoxCorners(): void
    {
        $data = $this->buildTicketStubPdf('/MediaBox [420 300 0 0] /CropBox [390 276 30 24] /TrimBox [396 18 24 282]');
        foreach ([
            'MediaBox' => [0.0, 0.0, 420.0, 300.0],
            'CropBox' => [30.0, 24.0, 390.0, 276.0],
            'TrimBox' => [
                24.0,
                18.0,
                396.0,
                282.0,
            ],
        ] as $box => $expected) {
            $importer = $this->makeImporter();
            $tpl = $importer->importPage($importer->setImportSourceData($data), 1, ['box' => $box]);
            $this->assertSame($expected, $tpl->getMediaBox(), $box);
            $this->assertSame($expected[2] - $expected[0], $tpl->getWidth(), $box);
            $this->assertSame($expected[3] - $expected[1], $tpl->getHeight(), $box);
        }
    }

    /** @throws \Throwable */
    public function testImportPageClampsBoxesToTheMediaBox(): void
    {
        $data = $this->buildTicketStubPdf('/MediaBox [0 0 420 300] /CropBox [-30 24 450 330] /ArtBox [10 -15 400 280]');
        $expected = [
            'CropBox' => [0.0, 24.0, 420.0, 300.0],
            // the trim box defaults to the clamped crop box
            'TrimBox' => [0.0, 24.0, 420.0, 300.0],
            'ArtBox' => [10.0, 0.0, 400.0, 280.0],
        ];
        foreach ($expected as $box => $dims) {
            $importer = $this->makeImporter();
            $tpl = $importer->importPage($importer->setImportSourceData($data), 1, ['box' => $box]);
            $this->assertSame($dims, $tpl->getMediaBox(), $box);
            $this->assertSame([], $importer->getWarnings(), $box);
        }
    }

    /** @throws \Throwable */
    public function testImportPageUsesTheMediaBoxWhenTheSelectedBoxHasNoArea(): void
    {
        $data = $this->buildTicketStubPdf('/MediaBox [0 0 420 300] /CropBox [450 320 520 400]');
        $importer = $this->makeImporter();
        $tpl = $importer->importPage($importer->setImportSourceData($data), 1);

        $this->assertSame([0.0, 0.0, 420.0, 300.0], $tpl->getMediaBox());
        $this->assertSame(
            ['The /CropBox of the imported page 1 has no area inside the /MediaBox: the /MediaBox is used'],
            $importer->getWarnings(),
        );
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountThrowsWhenRootDictionaryHasNoPagesEntry(): void
    {
        $importer = $this->makeImporter();
        $sourceId = 'stub-source';
        $src = $this->createStub(SourceDocument::class);

        $src->method('getTrailer')->willReturn(['root' => '1 0 R']);
        $src->method('getObject')->willReturnCallback(static fn(string $ref): array => match ($ref) {
            '1_0' => [[
                '<<',
                [
                    ['/', 'Type'],
                    ['/', 'Catalog'],
                ],
            ]],
            default => [],
        });

        $this->setObjectProperty($importer, 'sources', [$sourceId => $src]);

        $this->expectException(ImportCorruptedSourceException::class);
        $importer->getSourcePageCount($sourceId);
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountReturnsZeroForEmptyPageTree(): void
    {
        $importer = $this->makeImporter();
        $sourceId = 'stub-source';
        $src = $this->createStub(SourceDocument::class);

        $src->method('getTrailer')->willReturn(['root' => '1 0 R']);
        $src->method('getObject')->willReturnCallback(static fn(string $ref): array => match ($ref) {
            '1_0' => [[
                '<<',
                [
                    ['/', 'Pages'],
                    ['objref', '2 0 R'],
                ],
            ]],
            '2_0' => [[
                '<<',
                [
                    ['/', 'Type'],
                    ['/', 'Pages'],
                    ['/', 'Kids'],
                    ['[', []],
                ],
            ]],
            default => [],
        });

        $this->setObjectProperty($importer, 'sources', [$sourceId => $src]);

        $this->assertSame(0, $importer->getSourcePageCount($sourceId));
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountThrowsWhenPagesNodeHasNoKids(): void
    {
        $importer = $this->makeImporter();
        $sourceId = 'stub-source';
        $src = $this->createStub(SourceDocument::class);

        $src->method('getTrailer')->willReturn(['root' => '1 0 R']);
        $src->method('getObject')->willReturnCallback(static fn(string $ref): array => match ($ref) {
            '1_0' => [[
                '<<',
                [
                    ['/', 'Pages'],
                    ['objref', '2 0 R'],
                ],
            ]],
            '2_0' => [[
                '<<',
                [
                    ['/', 'Type'],
                    ['/', 'Pages'],
                ],
            ]],
            default => [],
        });

        $this->setObjectProperty($importer, 'sources', [$sourceId => $src]);

        $this->expectException(ImportCorruptedSourceException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote('/Kids', '/') . '/');
        $importer->getSourcePageCount($sourceId);
    }

    /** @throws \Throwable */
    public function testGetSourcePageCountIsCachedPerSource(): void
    {
        $importer = $this->makeImporter();
        $sourceId = 'stub-source';
        $src = $this->createStub(SourceDocument::class);
        $calls = 0;

        $src->method('getTrailer')->willReturn(['root' => '1 0 R']);
        $src->method('getObject')->willReturnCallback(static function (string $ref) use (&$calls): array {
            ++$calls;
            return match ($ref) {
                '1_0' => [[
                    '<<',
                    [
                        ['/', 'Pages'],
                        ['objref', '2 0 R'],
                    ],
                ]],
                '2_0' => [[
                    '<<',
                    [
                        ['/', 'Type'],
                        ['/', 'Pages'],
                        ['/', 'Kids'],
                        [
                            '[',
                            [
                                ['objref', '3 0 R'],
                            ],
                        ],
                    ],
                ]],
                '3_0' => [[
                    '<<',
                    [
                        ['/', 'Type'],
                        ['/', 'Page'],
                    ],
                ]],
                default => [],
            };
        });

        $this->setObjectProperty($importer, 'sources', [$sourceId => $src]);

        $this->assertSame(1, $importer->getSourcePageCount($sourceId));
        $callsAfterFirst = $calls;
        $this->assertGreaterThan(0, $callsAfterFirst);
        $this->assertSame(1, $importer->getSourcePageCount($sourceId));
        $this->assertSame($callsAfterFirst, $calls);
    }

    // -------------------------------------------------------------------------
    // importPages
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testImportPagesWithNullRangeImportsAllPages(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $templates = $importer->importPages($srcId);
        // Fixture has one page.
        $this->assertCount(1, $templates);
        assert(isset($templates[0]), "\$templates[0] must be set");
        $this->assertInstanceOf(PageTemplate::class, $templates[0]);
    }

    /** @throws \Throwable */
    public function testImportPagesNullRangeIgnoresForgedOversizedCount(): void
    {
        // With a forged /Count the null range must import only the pages
        // actually reachable through /Kids, without materializing any
        // /Count-sized structure.
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($this->buildDonorPdf(50, 1));
        $templates = $importer->importPages($srcId, null);
        $this->assertCount(1, $templates);
        assert(isset($templates[0]), "\$templates[0] must be set");
        $this->assertInstanceOf(PageTemplate::class, $templates[0]);
    }

    /** @throws \Throwable */
    public function testImportPagesRangeBeyondReachablePagesThrows(): void
    {
        // The bounds check must use the verified page count, not the
        // forged declared /Count.
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($this->buildDonorPdf(50, 1));
        $this->expectException(ImportPageOutOfRangeException::class);
        $this->expectExceptionMessageMatches('/' . preg_quote('out of range [1,1]', '/') . '/');
        $importer->importPages($srcId, [2]);
    }

    /** @throws \Throwable */
    public function testImportPagesWithExplicitRange(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $templates = $importer->importPages($srcId, [1]);
        $this->assertCount(1, $templates);
        assert(isset($templates[0]), "\$templates[0] must be set");
        $this->assertInstanceOf(PageTemplate::class, $templates[0]);
    }

    /** @throws \Throwable */
    public function testImportPagesMatchesImportPageResult(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);

        $single = $importer->importPage($srcId, 1);
        $batch = $importer->importPages($srcId, [1]);

        assert(isset($batch[0]), "\$batch[0] must be set");
        // Same page imported again (cache hit) - must return the exact same template.
        $this->assertSame($single->getXobjId(), $batch[0]->getXobjId());
    }

    /**
     * Counting the pages and importing all of them must walk the page tree
     * exactly once per source: the flattened page index built on first use is
     * reused for every subsequent page resolution.
     *
     * @throws \Throwable
     */
    public function testImportPagesWalksPageTreeOnlyOnce(): void
    {
        $importer = $this->makeImporter();
        $src = new class($this->buildDonorPdf(null, 2)) extends SourceDocument {
            /** @var array<string, int> */
            public array $fetches = [];

            #[\Override]
            public function getObject(string $ref): array
            {
                $this->fetches[$ref] = ($this->fetches[$ref] ?? 0) + 1;
                return parent::getObject($ref);
            }
        };
        $sourceId = 'counting-source';
        $this->setObjectProperty($importer, 'sources', [$sourceId => $src]);

        $this->assertSame(2, $importer->getSourcePageCount($sourceId));
        $templates = $importer->importPages($sourceId);

        $this->assertCount(2, $templates);
        // Catalog, /Pages node, and each page leaf fetched exactly once for
        // the count plus the whole batch import.
        $this->assertSame(1, $src->fetches['1_0'] ?? 0);
        $this->assertSame(1, $src->fetches['2_0'] ?? 0);
        $this->assertSame(1, $src->fetches['3_0'] ?? 0);
        $this->assertSame(1, $src->fetches['4_0'] ?? 0);
    }

    /** @throws \Throwable */
    public function testImportPagesThrowsForUnknownSource(): void
    {
        $importer = $this->makeImporter();
        $this->expectException(ImportSourceNotFoundException::class);
        $importer->importPages('unknown-id');
    }

    /** @throws \Throwable */
    public function testImportPagesThrowsForOutOfRangePage(): void
    {
        $data = $this->fixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $this->expectException(ImportPageOutOfRangeException::class);
        $importer->importPages($srcId, [1, 999]);
    }

    // -------------------------------------------------------------------------
    // Dedup: repeated import without cache must not inflate pon
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testRepeatedImportNoCacheUsesSharedObjectMap(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);

        // First import (no cache): allocates objects from the source.
        $importer->importPage($srcId, 1, ['cache' => false]);
        $ponAfterFirst = $pon;
        $this->assertGreaterThan(0, $ponAfterFirst);

        // Second import of the same page (cache off): shared resources are already
        // in the ObjectMap - only the new Form XObject itself increments pon.
        $importer->importPage($srcId, 1, ['cache' => false]);
        $ponAfterSecond = $pon;

        // pon must have increased by exactly 1 (the new XObject), not by the full
        // resource set again.
        $this->assertSame(1, $ponAfterSecond - $ponAfterFirst);
    }

    /** @throws \Throwable */
    public function testRepeatedImportNoCacheDoesNotDuplicateAuxObjects(): void
    {
        $data = $this->fixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);

        $importer->importPage($srcId, 1, ['cache' => false]);
        $importer->importPage($srcId, 1, ['cache' => false]);

        $out = $importer->getOutImportedObjects();
        // Count occurrences of the font object serialized string to verify
        // it appears exactly once (dedup works).
        $xobjCount = \substr_count($out, '/Type /XObject');
        $this->assertSame(2, $xobjCount, 'Each non-cached import should produce exactly one XObject');

        // The font object (5_0) should be written exactly once despite two imports.
        $fontCount = \substr_count($out, '/Type /Font');
        $this->assertSame(1, $fontCount, 'Shared font object must not be duplicated across imports');
    }

    // -------------------------------------------------------------------------
    // Multi-page fixture tests
    // -------------------------------------------------------------------------

    /** @throws \Throwable */
    public function testGetSourcePageCountMultipage(): void
    {
        $data = $this->multipageFixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $this->assertSame(2, $importer->getSourcePageCount($srcId));
    }

    /** @throws \Throwable */
    public function testImportPagesNullRangeImportsAllMultipagePages(): void
    {
        $data = $this->multipageFixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $templates = $importer->importPages($srcId);
        $this->assertCount(2, $templates);
        assert(isset($templates[0]), "\$templates[0] must be set");
        $this->assertInstanceOf(PageTemplate::class, $templates[0]);
        assert(isset($templates[1]), "\$templates[1] must be set");
        $this->assertInstanceOf(PageTemplate::class, $templates[1]);
    }

    /** @throws \Throwable */
    public function testImportPagesMultipagePartialRange(): void
    {
        $data = $this->multipageFixtureData();
        $importer = $this->makeImporter();
        $srcId = $importer->setImportSourceData($data);
        $templates = $importer->importPages($srcId, [2]);
        $this->assertCount(1, $templates);
        assert(isset($templates[0]), "\$templates[0] must be set");
        $this->assertEqualsWithDelta(612.0, $templates[0]->getWidth(), 0.01);
    }

    /** @throws \Throwable */
    public function testImportAllPagesMultipageSharedFontNotDuplicated(): void
    {
        $data = $this->multipageFixtureData();
        $xobjects = [];
        $pon = 0;
        $importer = new Importer($xobjects, $pon, $this->makeObjFile());
        $srcId = $importer->setImportSourceData($data);
        $importer->importPages($srcId);
        $out = $importer->getOutImportedObjects();

        // Two pages should produce two Form XObjects.
        $this->assertSame(2, \substr_count($out, '/Type /XObject'));
        // The shared font (5_0) must appear exactly once in the output.
        $this->assertSame(1, \substr_count($out, '/Type /Font'));
    }

    /**
     * importPages(null) must import nothing when the source reports a missing or
     * negative page count. Otherwise \range(1, $total) would yield a descending
     * sequence (e.g. [1, 0]) and attempt to import bogus page numbers.
     *
     * @throws \Throwable
     */
    public function testImportPagesWithNonPositivePageCountReturnsEmpty(): void
    {
        $xobjects = [];
        $pon = 0;
        $importer = new class($xobjects, $pon, $this->makeObjFile()) extends Importer {
            public int $fakeCount = 0;

            #[\Override]
            public function getSourcePageCount(string $sourceId): int
            {
                return $this->fakeCount;
            }
        };

        $importer->fakeCount = 0;
        $this->assertSame([], $importer->importPages('any-source', null));

        $importer->fakeCount = -3;
        $this->assertSame([], $importer->importPages('any-source', null));
    }
}
