<?php

/**
 * PdfUaStructParentsTest.php
 *
 * @since       2026-11-28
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
 * Page objects of tagged documents carry exactly one StructParents entry.
 *
 * @since       2026-11-28
 * @category    Library
 * @package     Pdf
 * @author      Nicola Asuni <info@tecnick.com>
 * @copyright   2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license     https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link        https://github.com/tecnickcom/tc-lib-pdf
 */
class PdfUaStructParentsTest extends TestUtil
{
    /**
     * Build a tagged document with one paragraph per page.
     *
     * @param int $pages Number of pages.
     * @param list<int> $linkPages 0-based indexes of the pages that get a link annotation.
     * @param string $rawContent Raw content appended to the first page.
     *
     * @throws \Throwable
     */
    private function getTaggedDocument(int $pages, array $linkPages = [], string $rawContent = ''): string
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false, 'pdfua1');
        $pdf->setTitle('StructParents');
        $pdf->setLanguage('en');
        $font = $pdf->font->insert($pdf->pon, 'freesans', '', 12);
        for ($idx = 0; $idx < $pages; ++$idx) {
            $page = $pdf->addPage();
            $pdf->page->addContent($font['out']);
            $pdf->addHTMLCell('<p>Page ' . ($idx + 1) . '</p>', 10, 10, 100);
            if (\in_array($idx, $linkPages, true)) {
                $aoid = $pdf->setLink(10, 30, 40, 10, 'https://example.com/' . $idx);
                $pdf->page->addAnnotRef($aoid, \intval($page['pid'] ?? -1));
            }

            if ($idx === 0 && $rawContent !== '') {
                $pdf->page->addContent($rawContent);
            }
        }

        return $pdf->getOutPDFString();
    }

    /**
     * Return the dictionary text of each page object, keyed by object number.
     *
     * @return array<int, string>
     */
    private function getPageObjects(string $out): array
    {
        $matches = [];
        \preg_match_all('/\n([0-9]+) 0 obj\n<<\n\/Type \/Page\n(.*?)\n>>\nendobj\n/s', $out, $matches, \PREG_SET_ORDER);
        $pages = [];
        foreach ($matches as $match) {
            $pages[(int) ($match[1] ?? 0)] = $match[2] ?? '';
        }

        return $pages;
    }

    /**
     * Return the StructParents keys of a page dictionary.
     *
     * @return list<int>
     */
    private function getStructParentsKeys(string $dict): array
    {
        $found = [];
        \preg_match_all('/\/StructParents ([0-9]+)/', $dict, $found);

        return \array_values(\array_map(\intval(...), $found[1] ?? []));
    }

    /**
     * @throws \Throwable
     */
    public function testEveryPageHasOneStructParentsEntry(): void
    {
        $out = $this->getTaggedDocument(25);
        $pages = $this->getPageObjects($out);

        $this->assertCount(25, $pages);
        $keys = [];
        foreach ($pages as $oid => $dict) {
            $found = $this->getStructParentsKeys($dict);
            $this->assertCount(1, $found, 'page object ' . $oid);
            $keys[] = $found[0] ?? -1;
            $this->assertStringNotContainsString('/Tabs', $dict, 'page object ' . $oid);
        }

        $this->assertSame(\range(0, 24), $keys);
    }

    /**
     * @throws \Throwable
     */
    public function testParentTreeEntriesReferToTheirPage(): void
    {
        $out = $this->getTaggedDocument(25);
        $pages = $this->getPageObjects($out);
        $pageByKey = [];
        foreach ($pages as $oid => $dict) {
            $found = $this->getStructParentsKeys($dict);
            $this->assertCount(1, $found);
            $pageByKey[$found[0] ?? -1] = $oid;
        }

        $tree = [];
        $this->assertSame(1, \preg_match('/<< \/Nums \[((?: [0-9]+ \[(?: [0-9]+ 0 R)* \])+)/', $out, $tree));
        $entries = [];
        \preg_match_all('/ ([0-9]+) \[((?: [0-9]+ 0 R)*) \]/', $tree[1] ?? '', $entries, \PREG_SET_ORDER);
        $this->assertCount(25, $entries);
        foreach ($entries as $entry) {
            $key = (int) ($entry[1] ?? -1);
            $this->assertArrayHasKey($key, $pageByKey);
            $refs = [];
            \preg_match_all('/([0-9]+) 0 R/', $entry[2] ?? '', $refs);
            $elemOids = $refs[1] ?? [];
            $this->assertNotEmpty($elemOids, 'parent tree key ' . $key);
            foreach ($elemOids as $elemOid) {
                $elem = [];
                $this->assertSame(1, \preg_match(
                    '/\n' . $elemOid . ' 0 obj\n<< \/Type \/StructElem [^\n]*\/Pg ([0-9]+) 0 R/',
                    $out,
                    $elem,
                ));
                $this->assertSame($pageByKey[$key] ?? -1, (int) ($elem[1] ?? 0), 'parent tree key ' . $key);
            }
        }
    }

    /**
     * @throws \Throwable
     */
    public function testTabsEntryOnlyOnPagesWithAnnotations(): void
    {
        $out = $this->getTaggedDocument(25, [3, 13]);
        $pages = \array_values($this->getPageObjects($out));

        $this->assertCount(25, $pages);
        foreach ($pages as $idx => $dict) {
            $expected = \in_array($idx, [3, 13], true) ? 1 : 0;
            $this->assertSame($expected, \substr_count($dict, '/Tabs /S'), 'page ' . $idx);
            $this->assertSame(1, \substr_count($dict, '/StructParents '), 'page ' . $idx);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testPageHeaderTextInsideContentStreamIsLeftUnchanged(): void
    {
        $raw = "% 4 0 obj\n4 0 obj\n<<\n/Type /Page\n% end\n";
        $out = $this->getTaggedDocument(12, [], $raw);

        $this->assertStringContainsString($raw, $out);
        foreach ($this->getPageObjects($out) as $oid => $dict) {
            $this->assertSame(1, \substr_count($dict, '/StructParents '), 'page object ' . $oid);
        }
    }

    /**
     * @throws \Throwable
     */
    public function testUntaggedDocumentHasNoStructParents(): void
    {
        self::setUpFontsPath();
        $pdf = new Tcpdf('mm', true, false, false);
        $font = $pdf->font->insert($pdf->pon, 'helvetica', '', 12);
        for ($idx = 0; $idx < 12; ++$idx) {
            $pdf->addPage();
            $pdf->page->addContent($font['out']);
            $pdf->addHTMLCell('<p>Page ' . ($idx + 1) . '</p>', 10, 10, 100);
        }

        $this->assertStringNotContainsString('/StructParents', $pdf->getOutPDFString());
    }
}
