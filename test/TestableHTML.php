<?php

/**
 * TestableHTML.php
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

/**
 * @phpstan-import-type THTMLAttrib from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type THTMLDOMNode from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type THTMLElementBlock from \Com\Tecnick\Pdf\CSS
 * @phpstan-import-type THTMLRenderContext from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type THTMLTableState from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type BorderStyle from \Com\Tecnick\Pdf\CSS
 * @phpstan-import-type TCellDef from \Com\Tecnick\Pdf\Base
 * @phpstan-import-type THTMLBorderRadius from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type THTMLCornerMask from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type THTMLRadii from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type THTMLInlineBlockRow from \Com\Tecnick\Pdf\HTML
 * @phpstan-import-type TBBox from \Com\Tecnick\Pdf\Base
 */
class TestableHTML extends \Com\Tecnick\Pdf\Tcpdf
{
    /** @var THTMLRenderContext */
    private array $testhrc = [
        'cellctx' => [
            'originx' => 0.0,
            'originy' => 0.0,
            'lineoriginx' => 0.0,
            'maxwidth' => 0.0,
            'maxheight' => 0.0,
            'floatrowleftw' => 0.0,
            'floatrowrightw' => 0.0,
            'floatrowtop' => 0.0,
            'floatrowbottom' => 0.0,
            'lineadvance' => 0.0,
            'linebottom' => 0.0,
            'lineascent' => 0.0,
            'lineascentnolookahead' => false,
            'linewordspacing' => 0.0,
            'linewrapped' => false,
            'textindentapplied' => false,
            'firstlineinset' => 0.0,
            'pendingblockmarginb' => 0.0,
            'basefont' => '',
        ],
        'fontcache' => [],
        'liststack' => [],
        'tablestack' => [],
        'bcellctx' => [],
        'blockbuf' => [],
        'linkstack' => [],
        'listack' => [],
        'prelevel' => 0,
        'quotelevel' => 0,
        'dom' => [],
    ];

    public function exposeSanitizeHTML(string $html): string
    {
        return $this->sanitizeHTML($html);
    }

    public function exposeKeptSpace(): string
    {
        return self::HTML_KEPT_SPACE;
    }

    /**
     * Render context defaults are pre-initialized in `$testhrc` for probe-style tests.
     * @throws \Throwable
     */
    private function initExposeRenderContextIfNeeded(): void
    {
        // Intentionally kept as a compatibility hook for existing expose* methods.
    }

    /**
     * Set the DOM of the probe render context and drop the caches built on the previous DOM.
     *
     * @phpstan-param array<int, THTMLDOMNode> $dom
     */
    private function setExposeDOM(array $dom): void
    {
        $this->testhrc['dom'] = $dom;
        unset(
            $this->testhrc['ancestorcache'],
            $this->testhrc['labelforcache'],
            $this->testhrc['idcache'],
            $this->testhrc['inheritcache'],
            $this->testhrc['inlinebox'],
            $this->testhrc['theadheightcache'],
        );
    }

    /** @phpstan-return THTMLRenderContext */
    public function exposeGetHTMLRenderContext(): array
    {
        return $this->testhrc;
    }

    private function stringifyInvokeResult(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }

    /** @return array<int, string> */
    public function exposeParseHTMLTagMethods(): array
    {
        $ref = new \ReflectionClass(\Com\Tecnick\Pdf\HTML::class);
        $names = [];
        foreach ($ref->getMethods(\ReflectionMethod::IS_PROTECTED) as $method) {
            $name = $method->getName();
            if (\str_starts_with($name, 'parseHTMLTagOPEN') || \str_starts_with($name, 'parseHTMLTagCLOSE')) {
                $names[] = $name;
            }
        }
        \sort($names);

        return $names;
    }

    /**
     * @phpstan-param THTMLAttrib $elm
     * @throws \Throwable
     */
    public function exposeInvokeParseHTMLTagMethod(
        string $method,
        array $elm,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM([$elm]);

        $refm = new \ReflectionMethod($this, $method);
        $args = [&$this->testhrc, 0, &$tpx, &$tpy, &$tpw, &$tph];

        return $this->stringifyInvokeResult($refm->invokeArgs($this, $args));
    }

    /**
     * @phpstan-param THTMLAttrib $elm
     * @throws \Throwable
     */
    public function exposeDispatchHTMLTag(
        bool $opening,
        array $elm,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM([$elm]);

        if ($opening) {
            return $this->dispatchHTMLOpeningTag($this->testhrc, $elm['value'], 0, $tpx, $tpy, $tpw, $tph);
        }

        return $this->dispatchHTMLClosingTag($this->testhrc, $elm['value'], 0, $tpx, $tpy, $tpw, $tph);
    }

    /** @return array<int, string> */
    public function exposeHTMLValidTagNames(): array
    {
        $matches = [];
        \preg_match_all('/<([a-z0-9]+)/', self::HTML_VALID_TAGS, $matches);

        return \array_values(\array_unique($matches[1] ?? []));
    }

    /** @phpstan-return THTMLAttrib */
    public function exposeGetHTMLRootProperties(): array
    {
        return $this->getHTMLRootProperties();
    }

    /**
     * @phpstan-return array<int, THTMLAttrib>
     * @throws \Throwable
     */
    public function exposeGetHTMLDOM(string $html): array
    {
        return $this->expandExposedHTMLDOM($this->getHTMLDOM($html));
    }

    /**
     * @phpstan-return array<int, THTMLDOMNode>
     * @throws \Throwable
     */
    public function exposeBuildHTMLDOM(string $html): array
    {
        return $this->buildHTMLDOM($html);
    }

    public function exposeHTMLDOMCacheCount(): int
    {
        return \count($this->htmlDOMCache);
    }

    public function exposeHTMLDOMCacheStoredCount(): int
    {
        return \count(\array_filter($this->htmlDOMCache, \is_array(...)));
    }

    public function exposeHTMLStyleDeclarationCacheCount(): int
    {
        return \count($this->htmlStyleDeclarationCache);
    }

    /**
     * @phpstan-return array<int, THTMLDOMNode>
     * @throws \Throwable
     */
    public function exposeGetHTMLStoredDOM(string $html, bool $slim = true): array
    {
        $prev = $this->htmlSlimDOM;
        $this->htmlSlimDOM = $slim;
        try {
            return $this->getHTMLDOM($html);
        } finally {
            $this->htmlSlimDOM = $prev;
        }
    }

    /**
     * @phpstan-param array<int, THTMLDOMNode> $dom
     * @phpstan-return ?THTMLAttrib
     */
    public function exposeGetHTMLDOMNode(array $dom, int $key): ?array
    {
        return $this->getHTMLDOMNode($dom, $key);
    }

    /**
     * Returns the DOM with every node in its full form.
     *
     * @phpstan-param array<int, THTMLDOMNode> $dom
     * @phpstan-return array<int, THTMLAttrib>
     */
    private function expandExposedHTMLDOM(array $dom): array
    {
        $full = [];
        foreach (\array_keys($dom) as $key) {
            $node = $this->getHTMLDOMNode($dom, $key);
            if ($node !== null) {
                $full[$key] = $node;
            }
        }

        return $full;
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     *
     * @return array<int, float>
     *
     * @throws \Throwable
     */
    public function exposeComputeHTMLTableColWidths(array $dom, int $tablekey, int $cols, float $availableWidth): array
    {
        return $this->computeHTMLTableColWidths($dom, $tablekey, $cols, $availableWidth);
    }

    /**
     * Returns the column widths of the first table of a DOM, as resolved for rendering.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @return array<int, float>
     *
     * @throws \Throwable
     */
    public function exposeHTMLTableLayoutColWidths(array $dom, float $width): array
    {
        foreach (\array_keys($dom) as $key) {
            $elm = $this->getHTMLDOMNode($dom, $key);
            if ($elm !== null && $elm['value'] === 'table' && $elm['opening']) {
                return $this->getHTMLTableLayoutNode($dom, $key, $elm, $width, '')['pendingcolwidths'] ?? [];
            }
        }

        return [];
    }

    /**
     * Returns the minimum content width of the columns of the first table of a DOM.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @return array<int, float>
     *
     * @throws \Throwable
     */
    public function exposeHTMLTableMinColWidths(array $dom): array
    {
        foreach (\array_keys($dom) as $key) {
            $elm = $this->getHTMLDOMNode($dom, $key);
            if ($elm !== null && $elm['value'] === 'table' && $elm['opening']) {
                $grid = $this->getHTMLTableGrid($dom, $key);

                return $this->getHTMLTableMinColWidths($dom, $key, $grid['cols'], $grid['cells'], 0.0);
            }
        }

        return [];
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     *
     * @return array{cols: int, cells: array<int, array{0: int, 1: int}>}
     */
    public function exposeGetHTMLTableGrid(array $dom, int $tablekey): array
    {
        return $this->getHTMLTableGrid($dom, $tablekey);
    }

    /**
     * @phpstan-param array<string, mixed> $markerStyles
     * @throws \Throwable
     */
    public function exposeGetHTMLliBullet(
        int $depth,
        int $count,
        float $posx = 0,
        float $posy = 0,
        string $type = '',
        array $markerStyles = [],
    ): string {
        return $this->getHTMLliBullet($depth, $count, $posx, $posy, $type, $markerStyles);
    }

    /** @throws \Throwable */
    public function exposeIsTextInCurrentFont(string $txt): bool
    {
        return $this->isTextInCurrentFont($txt);
    }

    /** @throws \Throwable */
    public function exposeGetHTMLliBulletGlyph(string $type): string
    {
        return $this->getHTMLliBulletGlyph($type);
    }

    /** @throws \Throwable */
    public function exposePageBreak(): int
    {
        return $this->pageBreak();
    }

    /**
     * @param array<int, int> $ordarr
     *
     * @throws \Throwable
     */
    public function exposeGetHTMLProbeTextOffset(string $text, array $ordarr, int $start, int $length): int
    {
        return $this->getHTMLProbeTextOffset($text, $ordarr, $start, $length);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeProcessHTMLDOMText(array &$dom, string $element, int $key, int $parent): void
    {
        $nodes = $dom;
        $this->processHTMLDOMText($nodes, $element, $key, $parent);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeInheritHTMLProperties(array &$dom, int $key, int $parent): void
    {
        $nodes = $dom;
        $this->inheritHTMLProperties($nodes, $key, $parent);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @phpstan-param array<int, string> $elm
     */
    public function exposeProcessHTMLDOMClosingTag(
        array &$dom,
        array $elm,
        int $key,
        int $parent,
        string $cssarray,
    ): void {
        $nodes = $dom;
        $this->processHTMLDOMClosingTag($nodes, $elm, $key, $parent, $cssarray);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @phpstan-param array<string, string> $css
     * @phpstan-param array<int> $level
     * @throws \Throwable
     */
    public function exposeProcessHTMLDOMOpeningTag(
        array &$dom,
        array $css,
        array $level,
        string $element,
        int $key,
        bool $thead,
    ): void {
        $nodes = $dom;
        $this->processHTMLDOMOpeningTag($nodes, $css, $level, $element, $key, $thead);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /**
     * @phpstan-param THTMLAttrib $elm
     * @throws \Throwable
     */
    public function exposeParseHTMLText(array $elm, float &$tpx, float &$tpy, float &$tpw, float &$tph): string
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM([$elm]);

        return $this->parseHTMLText($this->testhrc, 0, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeParseHTMLTextWithDom(
        array $dom,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->parseHTMLText($this->testhrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Renders a text node of the given DOM and returns the output and the DOM of the
     * render context.
     *
     * @phpstan-param array<int, THTMLDOMNode> $dom
     * @phpstan-return array{out: string, dom: array<int, THTMLDOMNode>}
     * @throws \Throwable
     */
    public function exposeParseHTMLTextInDom(
        array $dom,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): array {
        $this->setExposeDOM($dom);
        $out = $this->parseHTMLText($this->testhrc, $key, $tpx, $tpy, $tpw, $tph);

        return ['out' => $out, 'dom' => $this->testhrc['dom']];
    }

    /** @return array<string> */
    public function exposeGetHTMLInheritedProperties(): array
    {
        return self::HTML_INHERITED_PROPERTIES;
    }

    /** @throws \Throwable */
    public function exposeInitHTMLCellContext(float $originx, float $originy, float $maxwidth, float $maxheight): void
    {
        $this->initHTMLCellContext($this->testhrc, $originx, $originy, $maxwidth, $maxheight);
    }

    /** @throws \Throwable */
    public function exposeSetHTMLLineState(
        float $lineadvance,
        float $linebottom,
        bool $linewrapped,
        float $lineascent = 0.0,
    ): void {
        $this->initExposeRenderContextIfNeeded();
        $this->testhrc['cellctx']['lineadvance'] = $lineadvance;
        $this->testhrc['cellctx']['linebottom'] = $linebottom;
        $this->testhrc['cellctx']['lineascent'] = $lineascent;
        $this->testhrc['cellctx']['linewordspacing'] = 0.0;
        $this->testhrc['cellctx']['linewrapped'] = $linewrapped;
    }

    /**
     * @phpstan-param THTMLAttrib $elm
     * @throws \Throwable
     */
    public function exposeOpenHTMLBlock(array $elm, float &$tpx, float &$tpy, float &$tpw): string
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM([$elm]);

        return $this->openHTMLBlock($this->testhrc, 0, $tpx, $tpy, $tpw);
    }

    /**
     * @phpstan-param THTMLAttrib $elm
     * @throws \Throwable
     */
    public function exposeCloseHTMLBlock(array $elm, float &$tpx, float &$tpy, float &$tpw): string
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM([$elm]);

        return $this->closeHTMLBlock($this->testhrc, 0, $tpx, $tpy, $tpw);
    }

    public function exposePdfuaClampHeadingRole(string $role): string
    {
        return $this->pdfuaClampHeadingRole($role);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeParseHTMLTagOPENbrWithDom(
        array $dom,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->parseHTMLTagOPENbr($this->testhrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /** @param array<string, mixed> $elm */
    public function exposeGetHTMLInputDisplayValue(array $elm): string
    {
        $method = new \ReflectionMethod(\Com\Tecnick\Pdf\HTML::class, 'getHTMLInputDisplayValue');

        /** @var string */
        return $method->invoke($this, $elm);
    }

    /** @param array<string, mixed> $elm */
    public function exposeGetHTMLSelectDisplayValue(array $elm): string
    {
        $method = new \ReflectionMethod(\Com\Tecnick\Pdf\HTML::class, 'getHTMLSelectDisplayValue');

        /** @var string */
        return $method->invoke($this, $elm);
    }

    /** @return ?array{width: int, height: int} */
    public function exposeGetHTMLRasterImportDimensions(string $src, float $width, float $height): ?array
    {
        return $this->getHTMLRasterImportDimensions($src, $width, $height);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     *
     * @return array<int|string, array<string, mixed>>
     * @throws \Throwable
     */
    public function exposeGetHTMLTableCellBorderStylesWithDom(array $dom, int $key): array
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLTableCellBorderStyles($this->testhrc, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     *
     * @return ?array<string, mixed>
     * @throws \Throwable
     */
    public function exposeGetHTMLTableCellFillStyleWithDom(array $dom, int $key): ?array
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLTableCellFillStyle($this->testhrc, $key);
    }

    /** @phpstan-return array<string, mixed> */
    public function exposeGetHTMLFillStyle(string $fillcolor): array
    {
        return $this->getHTMLFillStyle($fillcolor);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeHasBlockLvBgAncestorWithDom(array $dom, int $key): bool
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->hasBlockLvBgAncestor($this->testhrc, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeFindHTMLAncestorOpeningTagWithDom(array $dom, int $key, string $tagname): int
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->findHTMLAncestorOpeningTag($this->testhrc, $key, $tagname);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @phpstan-param array<string, string> $attr
     *
     * @return string|array<string, mixed>
     * @throws \Throwable
     */
    public function exposeGetHTMLInputButtonActionWithDom(array $dom, int $key, string $type, array $attr): string|array
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLInputButtonAction($this->testhrc, $key, $type, $attr);
    }

    /** @return ?array{m: string, p: array<int, mixed>} */
    public function exposeParseHTMLTcpdfSerializedData(string $data): ?array
    {
        return $this->parseHTMLTcpdfSerializedData($data);
    }

    public function exposeIsAllowedHTMLTcpdfMethod(string $method): bool
    {
        return $this->isAllowedHTMLTcpdfMethod($method);
    }

    /** @throws \Throwable */
    public function exposeBreakHTMLPageWithOpenBlocks(string $mode, float &$tpx, float &$tpy, float &$tpw): bool
    {
        $this->initExposeRenderContextIfNeeded();
        return $this->breakHTMLPageWithOpenBlocks(
            $this->testhrc,
            $tpx,
            $tpy,
            $tpw,
            static function (string $fragment): void {
                unset($fragment);
            },
            $mode,
        );
    }

    /** @throws \Throwable */
    public function exposeGetHTMLTcpdfPageBreakMode(string $html): ?string
    {
        foreach ($this->expandExposedHTMLDOM($this->getHTMLDOM($html)) as $elm) {
            if ($elm['tag'] && $elm['opening'] && $elm['value'] === 'tcpdf') {
                return $this->getHTMLTcpdfPageBreakMode($elm);
            }
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $tablestack
     * @phpstan-param array<int, THTMLTableState> $tablestack
     * @throws \Throwable
     */
    public function exposeSetHTMLTableStack(array $tablestack): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->testhrc['tablestack'] = $tablestack;
    }

    /** @phpstan-param BorderStyle $style */
    public function exposeGetHTMLCollapsedBorderStyleName(array $style): string
    {
        return $this->getHTMLCollapsedBorderStyleName($style);
    }

    /** @throws \Throwable */
    public function exposeResetHTMLTableStackOnPageBreak(float $tpy): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->resetHTMLTableStackOnPageBreak($this->testhrc, $tpy);
    }

    /**
     * @phpstan-param array<int, THTMLDOMNode> $dom
     * @throws \Throwable
     */
    public function exposeGetHTMLListMarkerTypeWithDom(array $dom, int $key, bool $ordered): string
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLListMarkerType($this->testhrc, $key, $ordered);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposePushHTMLListWithDom(array $dom, int $key, bool $ordered): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);
        $this->pushHTMLList($this->testhrc, $key, $ordered);
    }

    /** @throws \Throwable */
    public function exposePopHTMLList(): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->popHTMLList($this->testhrc);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeGetHTMLListItemCounterWithDom(array $dom, int $key): int
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLListItemCounter($this->testhrc, $key);
    }

    /** @throws \Throwable */
    public function exposeGetCurrentHTMLListMarkerType(): string
    {
        $this->initExposeRenderContextIfNeeded();

        return $this->getCurrentHTMLListMarkerType($this->testhrc);
    }

    /** @throws \Throwable */
    public function exposeEstimateHTMLTableHeadHeight(string $thead, int $tablekey = -1): float
    {
        $this->initExposeRenderContextIfNeeded();

        return $this->estimateHTMLTableHeadHeight($this->testhrc, $thead, $tablekey);
    }

    /**
     * @phpstan-param array<string, mixed>|null $cell
     * @phpstan-param array<int|string, array<array-key, array<array-key, int>|float|int|string>|float|string> $styles
     * @throws \Throwable
     */
    public function exposeMeasureHTMLCellRenderedHeight(
        string $html,
        float $posx = 0,
        float $posy = 0,
        float $width = 0,
        float $height = 0,
        ?array $cell = null,
        array $styles = [],
    ): float {
        return $this->measureHTMLCellRenderedHeight($html, $posx, $posy, $width, $height, $cell, $styles);
    }

    /** @throws \Throwable */
    public function exposeReplayHTMLTableHead(string $thead, float &$tpx, float &$tpy, float &$tpw, float &$tph): string
    {
        $this->initExposeRenderContextIfNeeded();

        return $this->replayHTMLTableHead($this->testhrc, $thead, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeEstimateHTMLTableRowHeightWithDom(array $dom, int $trkey): float
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->estimateHTMLTableRowHeight($this->testhrc, $trkey);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeFindHTMLClosingTagIndex(array $dom, int $startkey): int
    {
        return $this->findHTMLClosingTagIndex($dom, $startkey);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeEstimateHTMLTextHeightWithDom(array $dom, int $key, string $text, float $width): float
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->estimateHTMLTextHeight($this->testhrc, $key, $text, $width);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeEstimateHTMLNobrHeightWithDom(array $dom, int $startkey, float $width): float
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->estimateHTMLNobrHeight($this->testhrc, $startkey, $width);
    }

    /**
     * @phpstan-param array<int, THTMLDOMNode> $dom
     * @throws \Throwable
     */
    public function exposeEstimateHTMLCellContentHeightWithDom(array $dom, int $cellkey, float $width): float
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->estimateHTMLCellContentHeight($this->testhrc, $cellkey, $width);
    }

    /** @throws \Throwable */
    public function exposeSetHTMLPrelevel(int $prelevel): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->testhrc['prelevel'] = $prelevel;
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeSetHTMLDom(array $dom): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);
    }

    /** @throws \Throwable */
    public function exposeUpdateHTMLParentBlockBottom(int $openkey, float $bottom): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->updateHTMLParentBlockBottom($this->testhrc, $openkey, $bottom);
    }

    /** @throws \Throwable */
    public function exposeGetHTMLBaseFontName(): string
    {
        return $this->getHTMLBaseFontName();
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     */
    public function exposeHasHTMLBooleanAttribute(array &$dom, int $key, string $name): bool
    {
        $nodes = $dom;

        return $this->hasHTMLBooleanAttribute($nodes, $key, $name);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     */
    public function exposeGetHTMLEffectiveLang(array &$dom, int $key): string
    {
        $nodes = $dom;

        return $this->getHTMLEffectiveLang($nodes, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     */
    public function exposeMatchesHTMLPseudoLang(array &$dom, int $key, string $arg): bool
    {
        $nodes = $dom;

        return $this->matchesHTMLPseudoLang($nodes, $key, $arg);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @phpstan-param array<int> $siblings
     * @return array<int>
     */
    public function exposeGetHTMLSiblingKeysByTagName(array &$dom, array $siblings, int $key): array
    {
        $nodes = $dom;

        return $this->getHTMLSiblingKeysByTagName($nodes, $siblings, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @phpstan-param array<int> $siblings
     */
    public function exposeMatchesHTMLPseudoLastOfType(array &$dom, array $siblings, int $key): bool
    {
        $nodes = $dom;

        return $this->matchesHTMLPseudoLastOfType($nodes, $siblings, $key);
    }

    /**
     * @phpstan-param array<int> $siblings
     */
    public function exposeMatchesHTMLPseudoNthChild(array $siblings, int $key, string $arg): bool
    {
        return $this->matchesHTMLPseudoNthChild($siblings, $key, $arg);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     */
    public function exposeMatchesHTMLPseudoEmpty(array &$dom, int $key): bool
    {
        $nodes = $dom;

        return $this->matchesHTMLPseudoEmpty($nodes, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     */
    public function exposeMatchesHTMLSelectorAttribute(
        array &$dom,
        int $key,
        #[\SensitiveParameter]
        string $token,
    ): bool {
        $nodes = $dom;

        return $this->matchesHTMLSelectorAttribute($nodes, $key, $token);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @return array<int>
     */
    public function exposeGetHTMLOpeningSiblingKeys(array &$dom, int $key): array
    {
        $nodes = $dom;

        return $this->getHTMLOpeningSiblingKeys($nodes, $key);
    }

    /** @throws \Throwable */
    public function exposeGetHTMLStyleLengthValue(string $value): ?float
    {
        return $this->getHTMLStyleLengthValue($value);
    }

    /**
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    public function exposeGetHTMLListImageMarkerType(string $listImage): string
    {
        return $this->getHTMLListImageMarkerType($listImage);
    }

    /**
     * @return array{mime: string, data: string}|null
     */
    public function exposeDecodeHTMLDataUri(string $src): ?array
    {
        return $this->decodeDataUri($src);
    }

    public function exposeIsHTMLSvgImageData(string $data): bool
    {
        return $this->isSvgImageData($data);
    }

    /**
     * @return list<THTMLElementBlock>
     */
    public function exposeGetCSSStyleBlocks(string $html): array
    {
        return $this->getCSSStyleBlocks($html);
    }

    /**
     * @return list<THTMLElementBlock>
     */
    public function exposeGetHTMLElementBlocks(string $html, string $open, string $close): array
    {
        return $this->getHTMLElementBlocks($html, $open, $close);
    }

    /**
     * @return list<array{0: string, 1: string, 2: string}>
     */
    public function exposeGetHTMLSelectTokens(string $inner): array
    {
        return self::getHTMLSelectTokens($inner);
    }

    public function exposeGetHTMLTagAttributeValue(string $attrs, string $name): ?string
    {
        return self::getHTMLTagAttributeValue($attrs, $name);
    }

    /**
     * @return list<string>
     */
    public function exposeGetHTMLStyleValueTokens(string $value): array
    {
        return $this->getHTMLStyleValueTokens($value);
    }

    /**
     * @phpstan-param array<int, THTMLDOMNode> $dom
     * @throws \Throwable
     */
    public function exposeGetHTMLLabelTextForControlWithDom(array $dom, int $key): string
    {
        $this->setExposeDOM($dom);

        return $this->getHTMLLabelTextForControl($this->testhrc, $key);
    }

    /**
     * @phpstan-param array<int, THTMLDOMNode> $dom
     *
     * @return array{string, bool}
     *
     * @throws \Throwable
     */
    public function exposeGetHTMLLinkNameWithDom(array $dom, int $key): array
    {
        $this->initExposeRenderContextIfNeeded();
        if ($this->testhrc['dom'] !== $dom) {
            $this->setExposeDOM($dom);
        }

        return $this->getHTMLLinkName($this->testhrc, $key);
    }

    /**
     * @phpstan-param array<int, THTMLDOMNode> $dom
     */
    public function exposeGetHTMLInheritedTextPropertyWithDom(array $dom, int $key, string $prop): string
    {
        $this->setExposeDOM($dom);

        return $this->getHTMLInheritedTextProperty($this->testhrc, $key, $prop);
    }

    public function exposeIsHTMLSvgImageSource(string $src): bool
    {
        return $this->isHTMLSvgImageSource($src);
    }

    public function exposeGetHTMLBackgroundShorthandColor(string $background): string
    {
        return $this->getHTMLBackgroundShorthandColor($background);
    }

    /**
     * @phpstan-param THTMLAttrib $elm
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    public function exposeResolveHTMLFontSizeAdjust(
        array $elm,
        string $fontname,
        string $fontstyle,
        float $fontsize,
    ): float {
        return $this->resolveHTMLFontSizeAdjust($elm, $fontname, $fontstyle, $fontsize);
    }

    /**
     * @phpstan-param THTMLRenderContext $hrc
     * @phpstan-param THTMLAttrib $elm
     */
    public function exposeApplyHTMLNamedPageSemantics(
        array &$hrc,
        array $elm,
        bool $hasExplicitBreakBefore,
        float $tpx,
        float $tpy,
    ): bool {
        return $this->applyHTMLNamedPageSemantics($hrc, $elm, $hasExplicitBreakBefore, $tpx, $tpy);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     *
     * @return array<string, mixed>
     * @throws \Throwable
     */
    public function exposeGetHTMLFontMetricWithDom(array $dom, int $key): array
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLFontMetric($this->testhrc, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeGetHTMLTextPrefixWithDom(array $dom, int $key): string
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLTextPrefix($this->testhrc, $key);
    }

    /**
     * @phpstan-param array<int, THTMLDOMNode> $dom
     * @throws \Throwable
     */
    public function exposeGetHTMLLineAdvanceWithDom(array $dom, int $key): float
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getHTMLLineAdvance($this->testhrc, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeGetCurrentHTMLLineAdvanceWithDom(array $dom, int $key): float
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->getCurrentHTMLLineAdvance($this->testhrc, $key);
    }

    /** @throws \Throwable */
    public function exposeGetUnitValuePoints(string $value): float
    {
        return $this->getUnitValuePoints($value);
    }

    public function exposeToUnitPoints(float $points): float
    {
        return $this->toUnit($points);
    }

    /** @throws \Throwable */
    public function exposeGetStringWidth(string $txt): float
    {
        return $this->getStringWidth($txt);
    }

    /** @throws \Throwable */
    public function exposeUpdateHTMLLineAdvance(float $lineadvance): void
    {
        $this->initExposeRenderContextIfNeeded();
        $this->updateHTMLLineAdvance($this->testhrc, $lineadvance);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     *
     * @return array{width: float, spaces: int, wrapped: bool}
     * @throws \Throwable
     */
    public function exposeMeasureHTMLInlineLineMetricsWithDom(
        array $dom,
        int $startkey,
        float $maxwidth,
        float $wordspacing = 0.0,
    ): array {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->measureHTMLInlineLineMetrics($this->testhrc, $startkey, $maxwidth, $wordspacing);
    }

    /** @throws \Throwable */
    public function exposeGetHTMLTextFirstLineSpaces(string $text, string $forcedir, float $maxwidth): int
    {
        return $this->getHTMLTextFirstLineSpaces($text, $forcedir, $maxwidth);
    }

    /** @throws \Throwable */
    public function exposeGetHTMLTextFirstLineSpacesWithMode(
        string $text,
        string $mode,
        string $forcedir,
        float $maxwidth,
    ): int {
        $this->initExposeRenderContextIfNeeded();

        $root = $this->getHTMLRootProperties();
        $root['white-space'] = $mode;
        $this->setExposeDOM([$root]);

        return $this->getHTMLTextFirstLineSpaces($text, $forcedir, $maxwidth);
    }

    /**
     * @return array{0: string, 1: string, 2: bool}|null
     * @throws \Throwable
     */
    public function exposeSplitHTMLJustifyFirstLine(string $text, string $forcedir, float $maxwidth): ?array
    {
        return $this->splitHTMLJustifyFirstLine($text, $forcedir, $maxwidth);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeMeasureHTMLInlineRunMaxAscentWithDom(array $dom, int $startkey): float
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->measureHTMLInlineRunMaxAscent($this->testhrc, $startkey);
    }

    /** @throws \Throwable */
    public function exposeHasHTMLTextBreakOpportunity(string $text): bool
    {
        $this->initExposeRenderContextIfNeeded();
        return $this->hasHTMLTextBreakOpportunity($this->testhrc, 0, $text);
    }

    /** @throws \Throwable */
    public function exposeHasHTMLTextBreakOpportunityWithMode(string $text, string $mode): bool
    {
        $this->initExposeRenderContextIfNeeded();

        $root = $this->getHTMLRootProperties();
        $root['white-space'] = $mode;
        $this->setExposeDOM([$root]);

        return $this->hasHTMLTextBreakOpportunity($this->testhrc, 0, $text);
    }

    /** @throws \Throwable */
    public function exposeNormalizeHTMLTextWithMode(string $text, string $mode): string
    {
        $this->initExposeRenderContextIfNeeded();

        $root = $this->getHTMLRootProperties();
        $root['white-space'] = $mode;
        $this->setExposeDOM([$root]);

        return $this->normalizeHTMLText($this->testhrc, $text, 0);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeApplyHTMLFontVariantWithDom(array $dom, int $key, string $text): string
    {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);

        return $this->applyHTMLFontVariant($this->testhrc, $text, $key);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeGetHTMLPseudoTextContentWithDom(
        array $dom,
        int $key,
        string $style,
        int $quotelevel = 0,
    ): string {
        $this->initExposeRenderContextIfNeeded();
        $this->setExposeDOM($dom);
        $this->testhrc['quotelevel'] = $quotelevel;

        return $this->getHTMLPseudoTextContent($this->testhrc, $key, $style);
    }

    /**
     * @return array<string, string>
     */
    public function exposeParseHTMLStyleDeclarationMap(string $style): array
    {
        return $this->parseHTMLStyleDeclarationMap($style);
    }

    /**
     * @param array<string, mixed> $elm
     */
    public function exposeGetPdfUaListNumbering(array $elm): string
    {
        return $this->getPdfUaListNumbering($elm);
    }

    /**
     * @return array{T: string, R: string, B: string, L: string}|array{}
     */
    public function exposeExpandHTMLBorderQuadValues(string $value): array
    {
        return $this->expandHTMLBorderQuadValues($value);
    }

    /**
     * @phpstan-param THTMLTableState $table
     * @phpstan-param THTMLAttrib $elm
     * @param array{buffer: string} $cellctx
     */
    public function exposeShouldHideHTMLEmptyTableCell(array $table, array $elm, array $cellctx): bool
    {
        $fullCellCtx = [
            'bstyles' => [],
            'buffer' => $cellctx['buffer'],
            'cellw' => 0.0,
            'cellx' => 0.0,
            'colindex' => 0,
            'colspan' => 1,
            'fillstyle' => null,
            'lineadvance' => 0.0,
            'lineascent' => 0.0,
            'linebottom' => 0.0,
            'linewordspacing' => 0.0,
            'linewrapped' => false,
            'margin' => ['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0],
            'maxheight' => 0.0,
            'maxwidth' => 0.0,
            'minheight' => 0.0,
            'originx' => 0.0,
            'originy' => 0.0,
            'padding' => ['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0],
            'rowspan' => 1,
            'rowtop' => 0.0,
            'valign' => 'top',
        ];

        return $this->shouldHideHTMLEmptyTableCell($table, $elm, $fullCellCtx);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Pdf\Exception
     */
    public function exposeParseHTMLStyleBorderSpacingProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleBorderSpacingProperty($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStylePageBreakInsideProperty(array &$dom, int $key): void
    {
        $nodes = $dom;
        $this->parseHTMLStylePageBreakInsideProperty($nodes, $key);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleBreakInsideAliasProperty(array &$dom, int $key): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleBreakInsideAliasProperty($nodes, $key);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Com\Tecnick\Color\Exception
     */
    public function exposeParseHTMLStyleBackgroundProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleBackgroundProperty($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleTableLayoutProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleKeywordProperty($nodes, $key, $parentkey, 'table-layout', ['auto', 'fixed']);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleCaptionSideProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleKeywordProperty($nodes, $key, $parentkey, 'caption-side', ['top', 'bottom']);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleEmptyCellsProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleKeywordProperty($nodes, $key, $parentkey, 'empty-cells', ['show', 'hide']);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleFontShorthandProperty(array &$dom, int $key): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleFontShorthandProperty($nodes, $key);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleFontFamilyProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleFontFamilyProperty($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleListStyleShorthandProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleListStyleShorthandProperty($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleListStyleTypeProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleListStyleTypeProperty($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleListStylePositionProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleListStylePositionProperty($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /** @phpstan-param array<int, THTMLAttrib> $dom */
    public function exposeParseHTMLStyleListStyleImageProperty(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleListStyleImageProperty($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     * @throws \Throwable
     */
    public function exposeParseHTMLStyleAttributesWithDom(array &$dom, int $key, int $parentkey): void
    {
        $nodes = $dom;
        $this->parseHTMLStyleAttributes($nodes, $key, $parentkey);
        $dom = $this->expandExposedHTMLDOM($nodes);
    }

    /**
     * @param array<string, mixed> $attr
     * @param array<string, mixed> $elm
     *
     * @return array<string, mixed>
     */
    public function exposeGetHTMLFormFieldJSProperties(array $attr, string $fieldkind, array $elm = []): array
    {
        return $this->getHTMLFormFieldJSProperties($attr, $fieldkind, $elm);
    }

    /**
     * @phpstan-param array<int, THTMLAttrib> $dom
     *
     * @phpstan-return THTMLRenderContext
     */
    public function exposeNewHTMLRenderContext(array $dom): array
    {
        return $this->newHTMLRenderContext($dom);
    }

    public function exposeStripHTMLFontKeyStyleSuffix(string $fontkey): string
    {
        return $this->stripHTMLFontKeyStyleSuffix($fontkey);
    }

    /**
     * @phpstan-param TCellDef $cellctx
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     *
     * @return array{
     *     'cellwidth': float,
     *     'offseth': float,
     *     'contentx': float,
     *     'contenty': float,
     *     'contentw': float,
     *     'contenth': float,
     * }
     */
    public function exposeGetHTMLCellContentBox(
        float $posx,
        float $posy,
        float $width,
        float $height,
        array $cellctx,
    ): array {
        return $this->getHTMLCellContentBox($posx, $posy, $width, $height, $cellctx);
    }

    /**
     * Set the probe DOM from HTML and return the DOM key of the decoration owner of
     * the parent element $key.
     *
     * @throws \Throwable
     */
    public function exposeGetHTMLInlineDecorationOwner(string $html, int $key): int
    {
        $this->setExposeDOM($this->getHTMLDOM($html));

        return $this->getHTMLInlineDecorationOwner($this->testhrc, $key);
    }

    /**
     * Set the probe DOM from HTML and check the DOM range [$from, $to) for rendered content.
     *
     * @throws \Throwable
     */
    public function exposeHasHTMLInlineContentBefore(string $html, int $from, int $to): bool
    {
        $this->setExposeDOM($this->getHTMLDOM($html));

        return $this->hasHTMLInlineContentBefore($this->testhrc, $from, $to);
    }

    /**
     * Set the probe DOM from HTML and return the edge widths of the element $key.
     *
     * @return array{start: float, end: float}
     *
     * @throws \Throwable
     */
    public function exposeGetHTMLInlineEdgeWidths(string $html, int $key): array
    {
        $this->setExposeDOM($this->getHTMLDOM($html));

        return $this->getHTMLInlineEdgeWidths($this->testhrc, $key);
    }

    /**
     * Set the probe DOM from HTML and return the start and end flags of a fragment of
     * the text node $key with the decoration owner $owner.
     *
     * @param array<int, bool> $started Owners already started.
     *
     * @return array{start: bool, end: bool}
     *
     * @throws \Throwable
     */
    public function exposeGetHTMLInlineFragmentEdges(
        string $html,
        int $key,
        int $owner,
        ?string $lineBoxTail,
        array $started = [],
        int $headDepth = 0,
    ): array {
        $this->setExposeDOM($this->getHTMLDOM($html));
        foreach ($started as $boxkey => $flag) {
            $this->testhrc['inlinebox'][$boxkey] = ['started' => $flag, 'pending' => 0.0];
        }

        $prevDepth = $this->htmlTextHeadDepth;
        $this->htmlTextHeadDepth = $headDepth;
        try {
            return $this->getHTMLInlineFragmentEdges($this->testhrc, $key, $owner, $lineBoxTail);
        } finally {
            $this->htmlTextHeadDepth = $prevDepth;
        }
    }

    /**
     * @param THTMLBorderRadius $spec
     * @param THTMLCornerMask $mask
     *
     * @return THTMLRadii
     */
    public function exposeResolveHTMLBorderRadii(array $spec, float $width, float $height, array $mask): array
    {
        return $this->resolveHTMLBorderRadii($spec, $width, $height, $mask);
    }

    /**
     * @param ?THTMLBorderRadius $radius
     *
     * @return THTMLRadii
     */
    public function exposeGetHTMLSlicedRadii(
        ?array $radius,
        float $width,
        float $height,
        bool $continued,
        bool $continues,
    ): array {
        return $this->getHTMLSlicedRadii($radius, $width, $height, $continued, $continues);
    }

    /**
     * @return THTMLCornerMask
     */
    public function exposeGetHTMLEdgeCornerMask(bool $start, bool $end, bool $rtl): array
    {
        return $this->getHTMLEdgeCornerMask($start, $end, $rtl);
    }

    /**
     * @param ?THTMLBorderRadius $radius
     * @param list<TBBox> $rects
     *
     * @return list<THTMLRadii>
     */
    public function exposeGetHTMLInlineSliceRadii(
        ?array $radius,
        array $rects,
        bool $start,
        bool $end,
        bool $rtl,
    ): array {
        return $this->getHTMLInlineSliceRadii($radius, $rects, $start, $end, $rtl);
    }

    /**
     * @param list<TBBox> $slices
     * @param array{T: float, R: float, B: float, L: float} $padding
     *
     * @return list<TBBox>
     */
    public function exposeGetHTMLInlineSliceRects(
        array $slices,
        array $padding,
        bool $start,
        bool $end,
        bool $rtl,
        float $minWidth,
    ): array {
        return $this->getHTMLInlineSliceRects($slices, $padding, $start, $end, $rtl, $minWidth);
    }

    /**
     * @param THTMLInlineBlockRow $row
     */
    public function exposeAlignHTMLInlineBlockRow(string $buffer, array $row): string
    {
        return $this->alignHTMLInlineBlockRow($buffer, $row);
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     *
     * @return array<string, mixed>
     *
     * @throws \Com\Tecnick\Pdf\Exception
     */
    public function exposeGetHTMLTableBorderLayout(array $dom, int $tablekey): array
    {
        $elm = $this->getHTMLDOMNode($dom, $tablekey);
        if ($elm === null) {
            return [];
        }

        $grid = $this->getHTMLTableGrid($dom, $tablekey);

        return $this->getHTMLTableBorderLayout(
            $dom,
            $tablekey,
            $elm,
            $this->getHTMLTableBorderModel($elm),
            $grid['cells'],
            \max(1, $grid['cols']),
        );
    }

    /**
     * @param array<array-key, mixed> $border
     *
     * @return array<string, mixed>
     */
    public function exposeApplyHTMLFormFieldBorderJSProperties(array $border): array
    {
        $jsp = [];
        $this->applyHTMLFormFieldBorderJSProperties($jsp, $border);

        return $jsp;
    }
}
