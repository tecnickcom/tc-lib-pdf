<?php

/**
 * HTMLDOMCacheTest.php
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

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * DOM cache of getHTMLDOM().
 */
class HTMLDOMCacheTest extends TestUtil
{
    /** @throws \Throwable */
    private function getObject(): TestableHTML
    {
        self::setUpFontsPath();
        $obj = new TestableHTML();
        $this->initFontAndPage($obj);

        return $obj;
    }

    /** @throws \Throwable */
    public function testRepeatedMarkupIsStoredOnItsSecondParse(): void
    {
        $obj = $this->getObject();
        $html = '<p style="color:#336699">Quarterly <b>notes</b></p>';

        $first = $obj->exposeGetHTMLStoredDOM($html);
        $this->assertSame(1, $obj->exposeHTMLDOMCacheCount());
        $this->assertSame(0, $obj->exposeHTMLDOMCacheStoredCount());

        $second = $obj->exposeGetHTMLStoredDOM($html);
        $this->assertSame(1, $obj->exposeHTMLDOMCacheCount());
        $this->assertSame(1, $obj->exposeHTMLDOMCacheStoredCount());
        $this->assertSame($first, $second);
        $this->assertSame($obj->exposeBuildHTMLDOM($html), $second);
    }

    /** @throws \Throwable */
    public function testStoredDOMIsServedFromTheCache(): void
    {
        $obj = $this->getObject();
        $html = '<p>Ledger <i>entry</i></p>';
        $obj->exposeGetHTMLStoredDOM($html);
        $obj->exposeGetHTMLStoredDOM($html);

        /** @var array<string, mixed> $cache */
        $cache = $this->getObjectProperty($obj, 'htmlDOMCache');
        $marker = [0 => ['value' => 'stored-marker']];
        $this->setObjectProperty($obj, 'htmlDOMCache', \array_map(static fn(): array => $marker, $cache));

        $this->assertSame($marker, $obj->exposeGetHTMLStoredDOM($html));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function settingProvider(): array
    {
        return [
            'font size' => ['font', '<p style="margin-left:2em">indent</p>'],
            'direction' => ['rtl', '<div>alpha</div>'],
            'region width' => ['region', '<p style="margin:10%">share</p>'],
            'global css' => ['css', '<p class="note">styled</p>'],
            'monospace font' => ['mono', '<code>x = 1</code>'],
            'slim nodes' => ['slim', '<p>slim <i>text</i></p>'],
        ];
    }

    /**
     * A change of a setting read by the DOM build gives the DOM built with the new setting.
     *
     * @throws \Throwable
     */
    #[DataProvider('settingProvider')]
    public function testSettingChangeIsNotServedFromTheCache(string $setting, string $html): void
    {
        $obj = $this->getObject();
        $obj->exposeGetHTMLStoredDOM($html);
        $before = $obj->exposeGetHTMLStoredDOM($html);

        $slim = true;
        switch ($setting) {
            case 'font':
                $font = $obj->font->insert($obj->pon, 'helvetica', '', 23);
                $obj->page->addContent($font['out']);
                break;
            case 'rtl':
                $obj->setRTL(true);
                break;
            case 'region':
                $obj->addPage(['width' => 100, 'height' => 100]);
                break;
            case 'css':
                $obj->setGlobalCSS('.note { color: #aa3300; }');
                break;
            case 'mono':
                $obj->setHTMLMonospaceFont('times');
                break;
            default:
                $slim = false;
        }

        $after = $obj->exposeGetHTMLStoredDOM($html, $slim);

        $this->assertNotSame($before, $after);
        $this->assertSame(2, $obj->exposeHTMLDOMCacheCount());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function bypassProvider(): array
    {
        return [
            'import rule' => ['<style>@import url("missing.css");</style><p>a</p>'],
            'spot colour' => ['<p style="color:spot(\'Brand\', 1)">a</p>'],
            'tcpdf tag' => ['<p>a</p><tcpdf data="x" />'],
            'long markup' => ['<p>' . \str_repeat('long text ', 500) . '</p>'],
        ];
    }

    /**
     * Markup with per-instance or side-effect inputs, or longer than the cache limit, is not cached.
     *
     * @throws \Throwable
     */
    #[DataProvider('bypassProvider')]
    public function testMarkupIsNotCached(string $html): void
    {
        $obj = $this->getObject();
        $obj->exposeGetHTMLStoredDOM($html);

        $this->assertSame(0, $obj->exposeHTMLDOMCacheCount());
    }

    /**
     * The cache holds at most 32 entries and is emptied when full; a second parse
     * of a listed markup stores its DOM without emptying the cache.
     *
     * @throws \Throwable
     */
    public function testCacheIsBounded(): void
    {
        $obj = $this->getObject();
        for ($idx = 0; $idx < 32; ++$idx) {
            $obj->exposeGetHTMLStoredDOM('<p>entry ' . $idx . '</p>');
        }

        $this->assertSame(32, $obj->exposeHTMLDOMCacheCount());

        $obj->exposeGetHTMLStoredDOM('<p>entry 0</p>');
        $this->assertSame(32, $obj->exposeHTMLDOMCacheCount());
        $this->assertSame(1, $obj->exposeHTMLDOMCacheStoredCount());

        $obj->exposeGetHTMLStoredDOM('<p>entry 32</p>');
        $this->assertSame(1, $obj->exposeHTMLDOMCacheCount());
    }

    /**
     * Return markup of about the given number of DOM nodes.
     */
    private function getNodeMarkup(string $label, int $nodes): string
    {
        return '<p>' . $label . \str_repeat('<i>v</i>', \max(0, \intdiv($nodes, 3))) . '</p>';
    }

    /**
     * Return the number of nodes of the stored DOMs.
     *
     * @throws \Throwable
     */
    private function getCacheNodes(TestableHTML $obj): int
    {
        /** @var array<string, false|array<int, mixed>> $cache */
        $cache = $this->getObjectProperty($obj, 'htmlDOMCache');
        $total = 0;
        foreach ($cache as $entry) {
            $total += \is_array($entry) ? \count($entry) : 0;
        }

        return $total;
    }

    /**
     * The stored DOMs hold at most 2048 nodes in total.
     *
     * @throws \Throwable
     */
    public function testCacheNodesAreBounded(): void
    {
        $obj = $this->getObject();
        $total = 0;
        foreach (['alpha', 'beta', 'gamma'] as $label) {
            $html = $this->getNodeMarkup($label, 900);
            $obj->exposeGetHTMLStoredDOM($html);
            $obj->exposeGetHTMLStoredDOM($html);

            $total = $this->getCacheNodes($obj);
            $this->assertGreaterThan(0, $total);
            $this->assertLessThanOrEqual(2048, $total);
        }

        $this->assertSame(1, $obj->exposeHTMLDOMCacheStoredCount());
    }

    /**
     * Repeated cells render the same content with and without the cache.
     *
     * @throws \Throwable
     */
    public function testRepeatedCellsRenderAsUncached(): void
    {
        $html = '<p>Total <b>42</b></p>';
        $outputs = [];
        foreach ([false, true] as $cached) {
            $obj = $this->getObject();
            $out = '';
            for ($idx = 0; $idx < 3; ++$idx) {
                if (!$cached) {
                    $this->setObjectProperty($obj, 'htmlDOMCache', []);
                }

                $out .= $obj->getHTMLCell($html, 10, 10 + (20 * $idx), 60, 0);
            }

            $outputs[] = $out;
        }

        $this->assertSame([$outputs[0]], \array_slice($outputs, 1));
    }
}
