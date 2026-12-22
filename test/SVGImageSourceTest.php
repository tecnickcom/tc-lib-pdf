<?php

/**
 * SVGImageSourceTest.php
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

use PHPUnit\Framework\Attributes\RequiresPhpExtension;

/**
 * Sources of SVG image elements: data URIs, references and file access rules.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
#[RequiresPhpExtension('gd')]
class SVGImageSourceTest extends TestUtil
{
    /**
     * A 3x2 PNG status swatch whose bytes hold no '/'.
     */
    private const string SWATCH_PLAIN = 'iVBORw0KGgoAAAANSUhEUgAAAAMAAAACCAIAAAASFvFNAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAHElEQVQI12P89eurWkI3AwMD8+K7bAwMDAwMDABRFAWF9qc3nAAAAABJRU5ErkJggg==';

    /**
     * A 3x2 PNG status swatch whose bytes hold a '/'.
     */
    private const string SWATCH_SLASH = 'iVBORw0KGgoAAAANSUhEUgAAAAMAAAACCAIAAAASFvFNAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAHUlEQVQI12P+9evr4mdsAkYOzIufsTEwMDAwMAAAX9AGkHYlLzcAAAAASUVORK5CYII=';

    /**
     * Fill operator of the tile background.
     */
    private const string TILE_FILL = '0.874510 0.917647 0.952941 rg';

    /**
     * Fill operator of the badge drawn by the nested panel SVG.
     */
    private const string BADGE_FILL = '0.850980 0.470588 0.164706 rg';

    private string $tmpdir = '';

    /** @var list<string> */
    private array $fixtureFiles = [];

    private string $cwd = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->cwd = (string) \getcwd();
        $this->tmpdir =
            (string) \realpath(\sys_get_temp_dir()) . '/tcpdf_svgsrc_' . \str_replace('.', '', \uniqid('', true));
        \mkdir($this->tmpdir . '/tiles/icons', 0o777, true);
        \mkdir($this->tmpdir . '/other', 0o777, true);
    }

    #[\Override]
    protected function tearDown(): void
    {
        \chdir($this->cwd);
        foreach ($this->fixtureFiles as $file) {
            if (!\is_file($file)) {
                continue;
            }
            \unlink($file);
        }
        $this->removeDir($this->tmpdir);
        parent::tearDown();
    }

    private function removeDir(string $dir): void
    {
        if (!\is_dir($dir)) {
            return;
        }
        foreach ((array) \scandir($dir) as $entry) {
            if (!\is_string($entry) || $entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (\is_dir($path)) {
                $this->removeDir($path);
                continue;
            }
            \unlink($path);
        }
        \rmdir($dir);
    }

    /**
     * Return a 40x30 dashboard tile SVG with the given content over its background.
     */
    private function tile(string $inner): string
    {
        return (
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"'
            . ' width="40" height="30" viewBox="0 0 40 30">'
            . '<rect width="40" height="30" fill="#dfeaf3"/>'
            . $inner
            . '</svg>'
        );
    }

    /**
     * Return a small panel SVG that draws one orange badge.
     */
    private function panel(): string
    {
        return (
            '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="10" viewBox="0 0 20 10">'
            . '<circle cx="10" cy="5" r="4" fill="#d9782a"/></svg>'
        );
    }

    private function swatch(string $b64): string
    {
        return (string) \base64_decode($b64, true);
    }

    /** @throws \Throwable */
    private function newDoc(): \Com\Tecnick\Pdf\Tcpdf
    {
        $obj = new \Com\Tecnick\Pdf\Tcpdf();
        $this->initFontAndPage($obj);
        return $obj;
    }

    /**
     * Add the SVG, check that the Graph transformation level is unchanged and return its output.
     *
     * @throws \Throwable
     */
    private function render(\Com\Tecnick\Pdf\Tcpdf $obj, string $img): string
    {
        $level = $obj->graph->getTransformIndex();
        $soid = $obj->addSVG($img, 10, 10, 40, 30);
        $this->assertSame($level, $obj->graph->getTransformIndex());
        $out = $obj->getSetSVG($soid);
        $this->assertBalanced($out);
        $obj->page->addContent($out);
        return $out;
    }

    /**
     * Check that the q/Q operators of a content stream are balanced and never close an outer level.
     */
    private function assertBalanced(string $stream): void
    {
        $plain = (string) \preg_replace(['/\((?:\\\\.|[^\\\\)])*\)/s', '/<[0-9A-Fa-f\s]*>/'], ' ', $stream);
        $depth = 0;
        $ops = \preg_split('/\s+/', $plain);
        foreach (\is_array($ops) ? $ops : [] as $op) {
            if ($op === 'q') {
                ++$depth;
            } elseif ($op === 'Q') {
                --$depth;
                $this->assertGreaterThanOrEqual(0, $depth, 'Q closes a level opened outside the stream');
            }
        }
        $this->assertSame(0, $depth, 'q/Q operators are not balanced');
    }

    /** @throws \Throwable */
    private function countImages(\Com\Tecnick\Pdf\Tcpdf $obj): int
    {
        return (int) \preg_match_all('#/Subtype /Image#', $obj->getOutPDFString());
    }

    private function writeFile(string $path, string $data): string
    {
        \file_put_contents($path, $data);
        return $path;
    }

    private function dataUri(string $b64): string
    {
        return 'data:image/png;base64,' . $b64;
    }

    /** @throws \Throwable */
    public function testStringSvgDataUriImageWithoutSlashBytes(): void
    {
        $this->assertStringNotContainsString('/', $this->swatch(self::SWATCH_PLAIN));
        $obj = $this->newDoc();
        $out = $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="4" y="4" width="12" height="8" xlink:href="'
                    . $this->dataUri(self::SWATCH_PLAIN)
                    . '"/>',
                ),
        );
        $this->assertMatchesRegularExpression('#/IMG[0-9]+ Do#', $out);
        $this->assertSame(1, $this->countImages($obj));
        $this->assertSame([], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testStringSvgDataUriImageWithSlashBytes(): void
    {
        $this->assertStringContainsString('/', $this->swatch(self::SWATCH_SLASH));
        $obj = $this->newDoc();
        $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="4" y="4" width="12" height="8" href="' . $this->dataUri(self::SWATCH_SLASH) . '"/>',
                ),
        );
        $this->assertSame(1, $this->countImages($obj));
        $this->assertSame([], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testFileSvgDataUriImage(): void
    {
        $this->assertStringNotContainsString('/', $this->swatch(self::SWATCH_PLAIN));
        $svgfile = $this->writeFile(
            $this->tmpdir . '/tiles/status.svg',
            $this->tile('<image x="4" y="4" width="12" height="8" href="' . $this->dataUri(self::SWATCH_PLAIN) . '"/>'),
        );
        $obj = $this->newDoc();
        $this->render($obj, $svgfile);
        $this->assertSame(1, $this->countImages($obj));
    }

    /** @throws \Throwable */
    public function testHtmlSvgDataUriWithEmbeddedImage(): void
    {
        $this->assertStringNotContainsString('/', $this->swatch(self::SWATCH_PLAIN));
        $svg = $this->tile(
            '<image x="4" y="4" width="12" height="8" href="' . $this->dataUri(self::SWATCH_PLAIN) . '"/>',
        );
        $obj = $this->newDoc();
        $obj->addHTMLCell(
            '<p>Build status <img src="data:image/svg+xml;base64,'
            . \base64_encode($svg)
            . '" width="40" height="30"/></p>',
            10,
            10,
            120,
        );
        $this->assertSame(1, $this->countImages($obj));
    }

    /** @throws \Throwable */
    public function testDataUriSchemeCaseParametersAndLineBreaks(): void
    {
        $wrapped = \implode("\n", \str_split(self::SWATCH_SLASH, 40));
        $obj = $this->newDoc();
        $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="2" y="2" width="8" height="6" href="DATA:image/png;name=status;base64,'
                    . self::SWATCH_PLAIN
                    . '"/>'
                    . '<image x="20" y="2" width="8" height="6" href="data:image/png;base64,'
                    . $wrapped
                    . '"/>',
                ),
        );
        $this->assertSame(2, $this->countImages($obj));
        $this->assertSame([], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testInvalidDataUriIsSkippedWithBalancedOutput(): void
    {
        $obj = $this->newDoc();
        $out = $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="2" y="2" width="8" height="6" href="data:image/png;base64,c3RhdHVz*YmFkZ2U="/>'
                    . '<rect x="20" y="10" width="10" height="10" fill="#6b3fa0"/>',
                ),
        );
        $this->assertStringContainsString('0.419608 0.247059 0.627451 rg', $out);
        $this->assertSame(0, $this->countImages($obj));
        $this->assertSame(['SVG: an image data URI could not be decoded; the image is skipped'], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testTextAfterSkippedImageIsOutsideTheSvgGroups(): void
    {
        $obj = $this->newDoc();
        $svgout = $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="2" y="2" width="8" height="6" href="data:image/png;base64,c3RhdHVz*YmFkZ2U="/>',
                ),
        );
        $stream = $svgout . $obj->getTextCell('Quarterly totals follow', 20, 150, 120);
        $before = \substr($stream, 0, (int) \strpos($stream, 'BT'));
        $this->assertBalanced($before);
    }

    /** @throws \Throwable */
    public function testUnreadableReferencesAreSkipped(): void
    {
        $obj = $this->newDoc();
        $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="2" y="2" width="8" height="6" href="'
                    . $this->tmpdir
                    . '/missing-chart.png"/>'
                    . '<image x="20" y="2" width="8" height="6" href="'
                    . $this->tmpdir
                    . '/missing-panel.svg"/>',
                ),
        );
        $this->assertSame(0, $this->countImages($obj));
        $this->assertSame(
            [
                'SVG: the image "' . $this->tmpdir . '/missing-chart.png" could not be loaded; the image is skipped',
                'SVG: the image "' . $this->tmpdir . '/missing-panel.svg" could not be loaded; the image is skipped',
            ],
            $obj->getWarnings(),
        );
    }

    /** @throws \Throwable */
    public function testSvgDataUriIsDrawnInline(): void
    {
        $obj = $this->newDoc();
        $out = $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="2" y="2" width="16" height="8" href="data:image/svg+xml;base64,'
                    . \base64_encode($this->panel())
                    . '"/>'
                    . '<image x="20" y="2" width="16" height="8" href="data:image/svg+xml,'
                    . \rawurlencode($this->panel())
                    . '"/>',
                ),
        );
        $this->assertSame(2, \substr_count($out, self::BADGE_FILL));
        $this->assertSame([], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testRelativeNestedSvgResolvesAgainstTheParentDirectory(): void
    {
        $this->writeFile($this->tmpdir . '/tiles/badge.svg', $this->panel());
        $parent = $this->writeFile(
            $this->tmpdir . '/tiles/parent.svg',
            $this->tile('<image x="2" y="2" width="16" height="8" href="badge.svg"/>'),
        );
        \chdir($this->tmpdir . '/other');
        $obj = $this->newDoc();
        $out = $this->render($obj, $parent);
        $this->assertSame(1, \substr_count($out, self::BADGE_FILL));
    }

    /** @throws \Throwable */
    public function testSubdirectoryReferenceResolvesAgainstTheSvgDirectory(): void
    {
        $this->writeFile($this->tmpdir . '/tiles/icons/status.png', $this->swatch(self::SWATCH_SLASH));
        $this->writeFile($this->tmpdir . '/tiles/icons/badge.svg', $this->panel());
        $parent = $this->writeFile(
            $this->tmpdir . '/tiles/parent.svg',
            $this->tile(
                '<image x="2" y="2" width="8" height="6" href="icons/status.png"/>'
                . '<image x="20" y="2" width="16" height="8" href="icons/badge.svg"/>',
            ),
        );
        \chdir($this->tmpdir . '/other');
        $obj = $this->newDoc();
        $out = $this->render($obj, $parent);
        $this->assertSame(1, \substr_count($out, self::BADGE_FILL));
        $this->assertSame(1, $this->countImages($obj));
    }

    /** @throws \Throwable */
    public function testRelativeTopLevelPathGivesAnAbsoluteBaseDirectory(): void
    {
        $this->writeFile($this->tmpdir . '/tiles/icons/status.png', $this->swatch(self::SWATCH_PLAIN));
        $this->writeFile(
            $this->tmpdir . '/tiles/parent.svg',
            $this->tile('<image x="2" y="2" width="8" height="6" href="icons/status.png"/>'),
        );
        \chdir($this->tmpdir);
        $obj = $this->newDoc();
        $this->render($obj, 'tiles/parent.svg');
        $this->assertSame(1, $this->countImages($obj));
    }

    /** @throws \Throwable */
    public function testBaseDirectory(): void
    {
        $obj = new TestableSVG();
        $this->assertSame('', $obj->exposeGetSVGBaseDir('@<svg/>'));
        $this->assertSame('', $obj->exposeGetSVGBaseDir('chart.svg'));
        $this->assertSame('/srv/charts', $obj->exposeGetSVGBaseDir('/srv/charts/q4.svg'));
        $this->assertSame(
            'https://cdn.example.org/a',
            $obj->exposeGetSVGBaseDir('https://cdn.example.org/a/b.svg?v=1/2#part/3'),
        );
        $this->assertSame('https://cdn.example.org', $obj->exposeGetSVGBaseDir('https://cdn.example.org/b.svg'));
        $this->assertSame('https://cdn.example.org', $obj->exposeGetSVGBaseDir('https://cdn.example.org?x=/y'));
    }

    /** @throws \Throwable */
    public function testDecodedDataIsNeverUsedAsAPath(): void
    {
        // A file named like the joined '@' data, in the directory of the SVG.
        $this->writeFile($this->tmpdir . '/tiles/@status.png', $this->swatch(self::SWATCH_PLAIN));
        $this->writeFile($this->tmpdir . '/tiles/status.png', $this->swatch(self::SWATCH_PLAIN));
        $parent = $this->writeFile(
            $this->tmpdir . '/tiles/parent.svg',
            $this->tile(
                '<image x="2" y="2" width="8" height="6" href="data:image/png;base64,'
                . \base64_encode('status.png')
                . '"/>'
                . '<image x="20" y="2" width="8" height="6" href="data:image/png,'
                . \rawurlencode($this->tmpdir . '/tiles/status.png')
                . '"/>',
            ),
        );
        $obj = $this->newDoc();
        $this->render($obj, $parent);
        $this->assertSame(0, $this->countImages($obj));
        $this->assertSame(
            ['SVG: the image data URI (image/png) could not be loaded; the image is skipped'],
            $obj->getWarnings(),
        );
    }

    /** @throws \Throwable */
    public function testParentDirectorySegmentInRasterReferenceIsRefused(): void
    {
        $this->writeFile($this->tmpdir . '/other/status.png', $this->swatch(self::SWATCH_PLAIN));
        $parent = $this->writeFile(
            $this->tmpdir . '/tiles/parent.svg',
            $this->tile('<image x="2" y="2" width="8" height="6" href="../other/status.png"/>'),
        );
        $obj = $this->newDoc();
        $this->render($obj, $parent);
        $this->assertSame(0, $this->countImages($obj));
        $this->assertCount(1, $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testRelativeReferenceInSvgDataIsRefused(): void
    {
        $this->writeFile($this->tmpdir . '/other/status.png', $this->swatch(self::SWATCH_PLAIN));
        \chdir($this->tmpdir . '/other');
        $obj = $this->newDoc();
        $this->render($obj, '@' . $this->tile('<image x="2" y="2" width="8" height="6" href="status.png"/>'));
        $this->assertSame(0, $this->countImages($obj));
        $this->assertSame(
            ['SVG: the image "status.png" could not be loaded; the image is skipped'],
            $obj->getWarnings(),
        );
    }

    /** @throws \Throwable */
    public function testParentDirectorySegmentInNestedSvgReferenceIsRefused(): void
    {
        $this->writeFile($this->tmpdir . '/other/badge.svg', $this->panel());
        $parent = $this->writeFile(
            $this->tmpdir . '/tiles/parent.svg',
            $this->tile('<image x="2" y="2" width="16" height="8" href="../other/badge.svg"/>'),
        );
        $obj = $this->newDoc();
        $out = $this->render($obj, $parent);
        $this->assertStringNotContainsString(self::BADGE_FILL, $out);
        $this->assertSame(
            ['SVG: the image "../other/badge.svg" could not be loaded; the image is skipped'],
            $obj->getWarnings(),
        );
    }

    /**
     * Write an SVG fixture inside the library tree, which the markup file helper reads.
     */
    private function writeMarkupFixture(string $svg): string
    {
        $path = __DIR__ . '/fixtures/svg_source_' . \str_replace('.', '', \uniqid('', true)) . '.svg';
        $this->fixtureFiles[] = $path;
        return $this->writeFile($path, $svg);
    }

    /** @throws \Throwable */
    public function testHtmlSvgReadsRasterWithTheMarkupFileHelper(): void
    {
        $png = $this->writeFile($this->tmpdir . '/other/status.png', $this->swatch(self::SWATCH_PLAIN));
        $svg = $this->writeMarkupFixture($this->tile('<image x="2" y="2" width="8" height="6" href="' . $png . '"/>'));
        $obj = $this->newDoc();
        $this->assertTrue($obj->file->isAllowedFile($png));
        $this->assertFalse($obj->markupFile->isAllowedFile($png));
        $obj->addHTMLCell('<p><img src="' . $svg . '" width="40" height="30"/></p>', 10, 10, 120);
        $this->assertSame(0, $this->countImages($obj));
        $this->assertContains(
            'SVG: the image "' . $png . '" could not be loaded; the image is skipped',
            $obj->getWarnings(),
        );
    }

    /** @throws \Throwable */
    public function testHtmlSvgDataUriReadsRasterWithTheMarkupFileHelper(): void
    {
        $png = $this->writeFile($this->tmpdir . '/other/status.png', $this->swatch(self::SWATCH_PLAIN));
        $svg = $this->tile('<image x="2" y="2" width="8" height="6" href="' . $png . '"/>');
        $obj = $this->newDoc();
        $obj->addHTMLCell(
            '<p><img src="data:image/svg+xml;base64,' . \base64_encode($svg) . '" width="40" height="30"/></p>',
            10,
            10,
            120,
        );
        $this->assertSame(0, $this->countImages($obj));
    }

    /** @throws \Throwable */
    public function testHtmlSvgReadsNestedSvgWithTheMarkupFileHelper(): void
    {
        $badge = $this->writeFile($this->tmpdir . '/other/badge.svg', $this->panel());
        $svg = $this->writeMarkupFixture($this->tile(
            '<image x="2" y="2" width="16" height="8" href="' . $badge . '"/>',
        ));
        $obj = $this->newDoc();
        $obj->addHTMLCell('<p><img src="' . $svg . '" width="40" height="30"/></p>', 10, 10, 120);
        $this->assertStringNotContainsString(self::BADGE_FILL, $obj->getOutPDFString());
        $this->assertContains(
            'SVG: the image "' . $badge . '" could not be loaded; the image is skipped',
            $obj->getWarnings(),
        );
    }

    /** @throws \Throwable */
    public function testWarningFieldsHoldNoControlsAndNoPayload(): void
    {
        $longref = 'reports/' . \str_repeat('q', 4096) . "\nnext.png";
        $obj = $this->newDoc();
        $this->render(
            $obj,
            '@'
                . $this->tile(
                    '<image x="2" y="2" width="8" height="6" href="'
                    . $longref
                    . '"/>'
                    . '<image x="20" y="2" width="8" height="6" href="data:image/'
                    . \str_repeat('x', 300)
                    . ';base64,'
                    . \base64_encode('quarterly payload bytes')
                    . '"/>',
                ),
        );
        $warnings = $obj->getWarnings();
        $this->assertCount(2, $warnings);
        foreach ($warnings as $warning) {
            $this->assertSame(0, \preg_match('/[\x00-\x1F\x7F]/', $warning));
            $this->assertStringNotContainsString('quarterly payload', $warning);
            $this->assertLessThan(200, \strlen($warning));
        }
    }

    /** @throws \Throwable */
    public function testFixtureTileColors(): void
    {
        $obj = $this->newDoc();
        $out = $this->render($obj, '@' . $this->tile(''));
        $this->assertStringContainsString(self::TILE_FILL, $out);
    }
}
