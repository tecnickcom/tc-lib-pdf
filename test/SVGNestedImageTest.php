<?php

/**
 * SVGNestedImageTest.php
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

/**
 * SVG documents drawn by SVG image elements: composition and limits.
 *
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 */
class SVGNestedImageTest extends TestUtil
{
    /**
     * Fill operator of the first parent shape.
     */
    private const string FILL_A = '0.121569 0.435294 0.545098 rg';

    /**
     * Fill operator of the second parent shape.
     */
    private const string FILL_B = '0.419608 0.247059 0.627451 rg';

    /**
     * Fill operator of the badge drawn by the nested SVG.
     */
    private const string BADGE_FILL = '0.850980 0.470588 0.164706 rg';

    private string $tmpdir = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->tmpdir = \sys_get_temp_dir() . '/tcpdf_svgnest_' . \str_replace('.', '', \uniqid('', true));
        \mkdir($this->tmpdir, 0o777, true);
    }

    #[\Override]
    protected function tearDown(): void
    {
        foreach ((array) \glob($this->tmpdir . '/*') as $file) {
            if (!\is_string($file)) {
                continue;
            }
            \unlink($file);
        }
        \rmdir($this->tmpdir);
        parent::tearDown();
    }

    /**
     * Return a 40x30 tile SVG with the given content.
     */
    private function tile(string $inner): string
    {
        return (
            '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"'
            . ' width="40" height="30" viewBox="0 0 40 30">'
            . $inner
            . '</svg>'
        );
    }

    /**
     * Return a small SVG that draws one badge of the given color.
     */
    private function badge(string $color = '#d9782a', string $extra = ''): string
    {
        return (
            '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="10" viewBox="0 0 20 10">'
            . '<circle cx="10" cy="5" r="4" fill="'
            . $color
            . '"/>'
            . $extra
            . '</svg>'
        );
    }

    private function writeFile(string $name, string $data): string
    {
        $path = $this->tmpdir . '/' . $name;
        \file_put_contents($path, $data);
        return $path;
    }

    /** @throws \Throwable */
    private function newDoc(?\Com\Tecnick\Pdf\Tcpdf $obj = null): \Com\Tecnick\Pdf\Tcpdf
    {
        $obj ??= new \Com\Tecnick\Pdf\Tcpdf();
        $this->initFontAndPage($obj);
        return $obj;
    }

    /**
     * Return the content with each painted Form XObject replaced by its content stream.
     *
     * @throws \Throwable
     */
    private function getPaintedContent(\Com\Tecnick\Pdf\Tcpdf $obj, string $out): string
    {
        /** @var array<string, array{outdata: string}> $xobjects */
        $xobjects = $this->getObjectProperty($obj, 'xobjects');

        return (string) \preg_replace_callback(
            '/\/(XT[0-9]+) Do/',
            /** @param array<array-key, string> $match */
            static function (array $match) use ($xobjects): string {
                $key = $match[1] ?? '';
                return isset($xobjects[$key]) ? $xobjects[$key]['outdata'] : $match[0] ?? '';
            },
            $out,
        );
    }

    /**
     * Add the SVG, check that the Graph transformation level is unchanged and return its object ID.
     *
     * @throws \Throwable
     */
    private function add(\Com\Tecnick\Pdf\Tcpdf $obj, string $img): int
    {
        $level = $obj->graph->getTransformIndex();
        $soid = $obj->addSVG($img, 10, 10, 40, 30);
        $this->assertSame($level, $obj->graph->getTransformIndex());
        $this->assertBalanced($obj->getSetSVG($soid));
        return $soid;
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
    public function testNestedSvgIsDrawnBetweenItsSiblings(): void
    {
        $badge = $this->writeFile('badge.svg', $this->badge());
        $obj = $this->newDoc();
        $soid = $this->add(
            $obj,
            '@'
                . $this->tile(
                    '<rect width="10" height="10" fill="#1f6f8b"/>'
                    . '<image x="10" y="10" width="20" height="10" href="'
                    . $badge
                    . '"/>'
                    . '<rect x="30" y="20" width="10" height="10" fill="#6b3fa0"/>',
                ),
        );
        $out = $obj->getSetSVG($soid);
        $posa = \strpos($out, self::FILL_A);
        $posbadge = \strpos($out, self::BADGE_FILL);
        $posb = \strpos($out, self::FILL_B);
        $this->assertIsInt($posa);
        $this->assertIsInt($posbadge);
        $this->assertIsInt($posb);
        $this->assertLessThan($posbadge, $posa);
        $this->assertLessThan($posb, $posbadge);
        $this->assertStringNotContainsString(self::FILL_B, $obj->getSetSVG($soid + 1));
        $this->assertSame([], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testNestedSvgFollowsTheTransformOfItsElement(): void
    {
        $badge = $this->writeFile('badge.svg', $this->badge());
        $plain = $this->newDoc();
        $plainout = $plain->getSetSVG($this->add(
            $plain,
            '@' . $this->tile('<image x="10" y="10" width="20" height="10" href="' . $badge . '"/>'),
        ));
        $moved = $this->newDoc();
        $movedout = $moved->getSetSVG($this->add(
            $moved,
            '@'
                . $this->tile(
                    '<image x="10" y="10" width="20" height="10" transform="translate(5,3)" href="' . $badge . '"/>',
                ),
        ));
        $matches = [];
        $this->assertSame(1, \preg_match(
            '/1\.000000 0\.000000 0\.000000 1\.000000 [1-9][0-9.]* -?[1-9][0-9.]* cm/',
            $movedout,
            $matches,
        ));
        $translate = $matches[0] ?? '';
        $this->assertNotSame('', $translate);
        $this->assertStringNotContainsString($translate, $plainout);
        $this->assertLessThan(\strpos($movedout, self::BADGE_FILL), \strpos($movedout, $translate));
    }

    /** @throws \Throwable */
    public function testNestedSvgIsInsideTheOpacityGroupOfItsParent(): void
    {
        $badge = $this->writeFile('badge.svg', $this->badge());
        $obj = $this->newDoc();
        $soid = $this->add(
            $obj,
            '@'
                . $this->tile(
                    '<g opacity="0.5"><image x="10" y="10" width="20" height="10" href="' . $badge . '"/></g>',
                ),
        );
        $out = $obj->getSetSVG($soid);
        $this->assertStringNotContainsString(self::BADGE_FILL, $out);
        $this->assertMatchesRegularExpression('#/[A-Za-z0-9]+ Do#', $out);
    }

    /** @throws \Throwable */
    public function testNestedSvgInUsedGroupKeepsLaterSiblingsInTheParent(): void
    {
        $badge = $this->writeFile('badge.svg', $this->badge());
        $obj = $this->newDoc();
        $soid = $this->add(
            $obj,
            '@'
                . $this->tile(
                    '<defs><g id="statusBadge"><image width="20" height="10" href="'
                    . $badge
                    . '"/></g></defs>'
                    . '<use href="#statusBadge" x="2" y="2"/>'
                    . '<use href="#statusBadge" x="2" y="16"/>'
                    . '<rect x="30" y="20" width="10" height="10" fill="#6b3fa0"/>',
                ),
        );
        $out = $obj->getSetSVG($soid);
        $this->assertSame(2, \substr_count($out, self::BADGE_FILL));
        $this->assertStringContainsString(self::FILL_B, $out);
        $this->assertLessThan(\strpos($out, self::FILL_B), (int) \strrpos($out, self::BADGE_FILL));
    }

    /** @throws \Throwable */
    public function testNestedImageCycleIsSkipped(): void
    {
        $self = $this->tmpdir . '/loop.svg';
        \file_put_contents(
            $self,
            $this->tile('<rect width="10" height="10" fill="#1f6f8b"/><image width="20" height="10" href="loop.svg"/>'),
        );
        $first = $this->tmpdir . '/first.svg';
        $second = $this->tmpdir . '/second.svg';
        \file_put_contents($first, $this->badge('#d9782a', '<image width="10" height="5" href="second.svg"/>'));
        \file_put_contents($second, $this->badge('#6b3fa0', '<image width="10" height="5" href="first.svg"/>'));

        $obj = $this->newDoc();
        $soid = $this->add($obj, $self);
        $this->assertSame(1, \substr_count($obj->getSetSVG($soid), self::FILL_A));
        $soid = $this->add($obj, $first);
        $out = $obj->getSetSVG($soid);
        $this->assertSame(1, \substr_count($out, self::BADGE_FILL));
        $this->assertSame(1, \substr_count($out, self::FILL_B));
        $this->assertSame(
            [
                'SVG: the image "loop.svg" is skipped: nested image cycle',
                'SVG: the image "first.svg" is skipped: nested image cycle',
            ],
            $obj->getWarnings(),
        );
    }

    /** @throws \Throwable */
    public function testNestedImageDepthLimit(): void
    {
        for ($level = 0; $level < 10; ++$level) {
            $color = \sprintf('#%02x4060', 20 + $level);
            $next = $level < 9 ? '<image width="10" height="5" href="level' . ($level + 1) . '.svg"/>' : '';
            $this->writeFile('level' . $level . '.svg', $this->badge($color, $next));
        }

        $obj = $this->newDoc();
        $out = $obj->getSetSVG($this->add($obj, $this->tmpdir . '/level0.svg'));
        for ($level = 0; $level < 10; ++$level) {
            $fill = \sprintf('%.6F 0.250980 0.376471 rg', (20 + $level) / 255);
            $this->assertSame($level <= 8 ? 1 : 0, \substr_count($out, $fill), 'level ' . $level);
        }
        $this->assertSame(['SVG: the image "level9.svg" is skipped: nested image depth limit'], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testNestedImageCountLimitAndSingleRead(): void
    {
        $badge = $this->writeFile('badge.svg', $this->badge());
        $inner = '';
        for ($idx = 0; $idx < 40; ++$idx) {
            $inner .=
                '<image x="'
                . (($idx % 8) * 5)
                . '" y="'
                . (\intdiv($idx, 8) * 6)
                . '" width="5" height="3" href="badge.svg"/>';
        }
        $parent = $this->writeFile('parent.svg', $this->tile($inner));

        $obj = new TestableSVGNestLimits();
        $counter = new CountingFile(allowedPaths: $obj->defaultFileAllowedPaths());
        $obj->file = $counter;
        $this->newDoc($obj);
        $out = $obj->getSetSVG($this->add($obj, $parent));
        $this->assertSame(16, \substr_count($out, self::BADGE_FILL));
        $this->assertSame(['SVG: the image "badge.svg" is skipped: nested image count limit'], $obj->getWarnings());
        $this->assertSame(1, $counter->reads[(string) \realpath($badge)] ?? 0);
    }

    /** @throws \Throwable */
    public function testNestedImageSizeLimit(): void
    {
        $svg = $this->badge();
        $svg = \str_replace(
            '</svg>',
            '<!--' . \str_repeat('.', \max(0, 16_384 - \strlen($svg) - 7)) . '--></svg>',
            $svg,
        );
        $this->assertSame(16_384, \strlen($svg));
        $this->writeFile('badge.svg', $svg);
        $inner = '';
        for ($idx = 0; $idx < 10; ++$idx) {
            $inner .= '<image x="' . ($idx * 4) . '" width="4" height="2" href="badge.svg"/>';
        }
        $parent = $this->writeFile('parent.svg', $this->tile($inner));

        $obj = $this->newDoc(new TestableSVGNestLimits());
        $out = $obj->getSetSVG($this->add($obj, $parent));
        $this->assertSame(4, \substr_count($out, self::BADGE_FILL));
        $this->assertSame(['SVG: the image "badge.svg" is skipped: nested image size limit'], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testLimitsApplyPerTopLevelCall(): void
    {
        $this->writeFile('badge.svg', $this->badge());
        $parent = $this->writeFile(
            'parent.svg',
            $this->tile(\str_repeat('<image width="5" height="3" href="badge.svg"/>', 10)),
        );
        $obj = $this->newDoc(new TestableSVGNestLimits());
        $first = $obj->getSetSVG($this->add($obj, $parent));
        $second = $this->getPaintedContent($obj, $obj->getSetSVG($this->add($obj, $parent)));
        $this->assertSame(10, \substr_count($first, self::BADGE_FILL));
        $this->assertSame(10, \substr_count($second, self::BADGE_FILL));
        $this->assertSame([], $obj->getWarnings());
    }

    /** @throws \Throwable */
    public function testExampleSvgOutputIsBalanced(): void
    {
        $files = \glob(__DIR__ . '/../examples/images/*.svg');
        $files = \is_array($files) ? $files : [];
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $obj = $this->newDoc();
            $this->add($obj, (string) \realpath($file));
            $this->assertNotContains(
                'SVG: graphics state left open by the image content was closed',
                $obj->getWarnings(),
                $file,
            );
        }
    }
}
