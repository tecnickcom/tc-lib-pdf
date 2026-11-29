<?php

declare(strict_types=1);

/**
 * HTML.php
 *
 * @since     2002-08-03
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 *
 * This file is part of tc-lib-pdf software library.
 */

namespace Com\Tecnick\Pdf;

use Com\Tecnick\Pdf\CSS\ListStyle;
use Com\Tecnick\Pdf\Exception as PdfException;
use Com\Tecnick\Unicode\Data\Constant as UnicodeConstant;
use Com\Tecnick\Unicode\Data\Type as UnicodeType;

/**
 * Com\Tecnick\Pdf\HTML
 *
 * HTML PDF class
 *
 * @since     2002-08-03
 * @category  Library
 * @package   Pdf
 * @author    Nicola Asuni <info@tecnick.com>
 * @copyright 2002-2026 Nicola Asuni - Tecnick.com LTD
 * @license   https://www.gnu.org/copyleft/lesser.html GNU-LGPL v3 (see LICENSE)
 * @link      https://github.com/tecnickcom/tc-lib-pdf
 *
 * @phpstan-import-type BorderStyle from \Com\Tecnick\Pdf\CSS
 * @phpstan-import-type THTMLElementBlock from \Com\Tecnick\Pdf\CSS
 * @phpstan-import-type BorderStyleOpt from \Com\Tecnick\Pdf\CSS
 * @phpstan-import-type TCSSBorderSpacing from \Com\Tecnick\Pdf\CSS
 * @phpstan-import-type TCSSData from \Com\Tecnick\Pdf\CSS
 * @phpstan-import-type TCellDef from \Com\Tecnick\Pdf\Base
 * @phpstan-import-type StyleDataOpt from \Com\Tecnick\Pdf\Cell
 * @phpstan-import-type TCellBound from \Com\Tecnick\Pdf\Base
 * @phpstan-import-type TTextDims from \Com\Tecnick\Pdf\Font\Stack
 * @phpstan-import-type TFontMetric from \Com\Tecnick\Pdf\Font\Stack
 * @phpstan-import-type TBidiLevels from \Com\Tecnick\Pdf\Text
 * @phpstan-import-type TAnnotOpts from \Com\Tecnick\Pdf\Base
 * @phpstan-import-type TRefUnitValues from \Com\Tecnick\Pdf\Base
 * @phpstan-type THTMLTableCell array{
 *     cellx: float,
 *     cellw: float,
 *     colindex: int,
 *     colspan: int,
 *     contenth: float,
 *     valign: string,
 *     bstyles: array<int|string, BorderStyle>,
 *     fillstyle: ?BorderStyle,
 *     buffer: string,
 *     segbuffers?: array<int, string>,
 *     lastseg?: int,
 *     lastbottom?: float,
 *     minheight?: float
 * }
 * @phpstan-type THTMLTableRowspanCell array{
 *     cellx: float,
 *     cellw: float,
 *     colindex: int,
 *     colspan: int,
 *     rowtop: float,
 *     rowsremaining: int,
 *     usedheight: float,
 *     contenth: float,
 *     valign: string,
 *     bstyles: array<int|string, BorderStyle>,
 *     fillstyle: ?BorderStyle,
 *     buffer: string,
 *     continued?: bool
 * }
 * @phpstan-type THTMLRowSegment array{
 *     pid: int,
 *     region: int,
 *     rx: float,
 *     tabletop: float,
 *     top: float,
 *     bottom: float
 * }
 * @phpstan-type THTMLRowFragment array{
 *     segments: array<int, THTMLRowSegment>,
 *     thead: string
 * }
 * @phpstan-type THTMLTableState array{
 *     originx: float,
 *     originy: float,
 *     captiontopy: float,
 *     width: float,
 *     dir: string,
 *     cols: int,
 *     colwidth: float,
 *     colwidths: array<int, float>,
 *     cellspacingh: float,
 *     cellspacingv: float,
 *     cellpadding: float,
 *     collapse: bool,
 *     hascellborders: bool,
 *     prevrowbottom: array<int, BorderStyle>,
 *     rowtop: float,
 *     rowheight: float,
 *     minheight: float,
 *     domkey: int,
 *     colindex: int,
 *     cells: array<int, THTMLTableCell>,
 *     occupied: array<int, int>,
 *     rowspans: array<int, THTMLTableRowspanCell>,
 *     regionoffset: float,
 *     borderbuf?: string,
 *     frag?: THTMLRowFragment|null
 * }
 * @phpstan-type THTMLTableCellContext array{
 *     originx: float,
 *     originy: float,
 *     maxwidth: float,
 *     maxheight: float,
 *     lineadvance: float,
 *     linebottom: float,
 *     lineascent: float,
 *     linewordspacing: float,
 *     linewrapped: bool,
 *     rowtop: float,
 *     cellx: float,
 *     cellw: float,
 *     colindex: int,
 *     colspan: int,
 *     padding: array{'T': float, 'R': float, 'B': float, 'L': float},
 *     margin: array{'T': float, 'R': float, 'B': float, 'L': float},
 *     bstyles: array<int|string, BorderStyle>,
 *     fillstyle: ?BorderStyle,
 *     rowspan: int,
 *     minheight: float,
 *     valign: string,
 *     buffer: string,
 *     frag?: bool,
 *     segindex?: int,
 *     segbuffers?: array<int, string>
 * }
 *
 * @phpstan-type THTMLAttrib array{
 *     'align': bool|float|string,
 *     'attribute': array<string, string|array<string, mixed>>,
 *     'caption-top-html'?: string,
 *     'caption-bottom-html'?: string,
 *     'caption-side': string,
 *     'closekey'?: int,
 *     'tableclosekey'?: int,
 *     'baselineoffset'?: float,
 *     'bgcolor': bool|float|string,
 *     'block': bool,
 *     'border-collapse': string,
 *     'border-spacing'?: TCSSBorderSpacing,
 *     'border': array<string, BorderStyle>,
 *     'clip': bool,
 *     'cols': int,
 *     'content': string,
 *     'cssdata': array<string, TCSSData>,
 *     'csssel': array<string>,
 *     'clear': string,
 *     'dir': string,
 *     'display': string,
 *     'empty-cells': string,
 *     'elkey': int,
 *     'fgcolor': string,
 *     'fill': bool,
 *     'font-size-adjust': float|string,
 *     'font-stretch': float,
 *     'font-variant': string,
 *     'fontname': string,
 *     'fontsize': float,
 *     'fontstyle': string,
 *     'height': float,
 *     'hide': bool,
 *     'letter-spacing': float,
 *     'line-height': float,
 *     'line-height-absolute'?: float,
 *     'line-height-font-size-basis'?: bool,
 *     'list-style-position': string,
 *     'listtype': string,
 *     'listtypeset': bool,
 *     'float': string,
 *     'margin': array<string, float>,
 *     'opening': bool,
 *     'orphans': int,
 *     'overflow-wrap'?: string,
 *     'page': string,
 *     'padding': array<string, float>,
 *     'parent': int,
 *     'pendingcellpadding'?: float,
 *     'pendingcellspacingh'?: float,
 *     'pendingcellspacingv'?: float,
 *     'pendingcolwidths'?: array<int, float>,
 *     'pendinggrid'?: array<int, array{0: int, 1: int}>,
 *     'position': string,
 *     'quotes': string,
 *     'rows': int,
 *     'self': bool,
 *     'stroke': float,
 *     'strokecolor': string,
 *     'childblockbottom'?: float,
 *     'ctxoriginx'?: float,
 *     'ctxmaxwidth'?: float,
 *     'ctxregionoffset'?: float,
 *     'inlineblocknextx'?: float,
 *     'inlineblockrowy'?: float,
 *     'inlineblockpageid'?: int,
 *     'table-layout': string,
 *     'style': array<string, string>,
 *     'list-style-image'?: string,
 *     'tag': bool,
 *     'text-indent': float,
 *     'text-indent-each-line': bool,
 *     'text-transform': string,
 *     'thead': string,
 *     'trids': array<int>,
 *     'valign': string,
 *     'value': string,
 *     'white-space': string,
 *     'widows': int,
 *     'word-break'?: string,
 *     'word-spacing': float,
 *     'width': float,
 *     'x': float,
 *     'y': float,
 * }
 *
 * @phpstan-type THTMLSlimNode array{
 *     'slim': true,
 *     'tag': bool,
 *     'opening': bool,
 *     'value': string,
 *     'parent': int,
 *     'elkey': int,
 *     'stylesrc'?: int,
 *     'dir'?: string,
 *     'hide'?: bool,
 *     'block'?: bool,
 *     'display'?: string,
 *     'margin'?: array<string, float>,
 *     'padding'?: array<string, float>,
 * }
 *
 * @phpstan-type THTMLDOMNode THTMLAttrib|THTMLSlimNode
 *
 * @phpstan-type THTMLSharedArrays array{
 *     'attribute': array<string, array<string, string|array<string, mixed>>>,
 *     'border': array<string, array<string, BorderStyle>>,
 *     'border-spacing': array<string, TCSSBorderSpacing>,
 *     'cssdata': array<string, array<string, TCSSData>>,
 *     'csssel': array<string, array<string>>,
 *     'margin': array<string, array<string, float>>,
 *     'padding': array<string, array<string, float>>,
 *     'style': array<string, array<string, string>>,
 * }
 *
 * @phpstan-type THTMLCSSRule array{
 *     'k': string,
 *     's': string,
 *     'c': string,
 *     'match': string,
 *     'pseudo': string,
 * }
 *
 * @phpstan-type THTMLCSSRuleIndex array{
 *     'css': array<string, string>,
 *     'rules': list<THTMLCSSRule>,
 *     'buckets': array<string, list<int>>,
 * }
 *
 * @phpstan-type THTMLBlockBuf array{
 *     openkey: int,
 *     bx: float,
 *     by: float,
 *     bw: float,
 *     buffer: string,
 *     celldepth: int,
 *     decorate: bool
 * }
 *
 * @phpstan-type THTMLRenderContext array{
 *     'cellctx': array{
 *         originx: float,
 *         originy: float,
 *         lineoriginx: float,
 *         maxwidth: float,
 *         maxheight: float,
 *         floatrowleftw: float,
 *         floatrowrightw: float,
 *         floatrowtop: float,
 *         floatrowbottom: float,
 *         lineadvance: float,
 *         linebottom: float,
 *         lineascent: float,
 *         lineascentnolookahead: bool,
 *         linewordspacing: float,
 *         linewrapped: bool,
 *         textindentapplied: bool,
 *         firstlineinset: float,
 *         pendingblockmarginb: float,
 *         activepage?: string,
 *         regionoffset?: float,
 *         basefont: string
 *     },
 *     'currentkey'?: int,
 *     'fontcache': array<string, array<string, mixed>>,
 *     'liststack': array<int, array{
 *         type: string,
 *         count: int,
 *         indent: float
 *     }>,
 *     'tablestack': array<int, THTMLTableState>,
 *     'bcellctx': array<int, THTMLTableCellContext>,
 *     'blockbuf': array<int, THTMLBlockBuf>,
 *     'pageout'?: array<int, array{pid: int, out: string}>,
 *     'linkstack': array<int, string>,
 *     'listack': array<int, array{
 *         originx: float,
 *         maxwidth: float
 *     }>,
 *     'prelevel': int,
 *     'quotelevel': int,
 *     'dom': array<int, THTMLDOMNode>,
 *     'ancestorcache'?: array<string, array<int, int>>,
 *     'labelforcache'?: array<string, list<int>>,
 *     'inheritcache'?: array<string, array<int, string>>,
 * }
 *
 * @phpstan-type THTMLRtlPiece array{
 *     key: int,
 *     text: string,
 *     image: bool,
 *     src: string,
 *     width: float,
 *     height: float,
 *     valign: string
 * }
 * @phpstan-type THTMLRtlSegment array{
 *     key: int,
 *     text: string,
 *     width: float,
 *     ascent: float,
 *     image: bool,
 *     height: float,
 *     valign: string,
 *     src: string
 * }
 * @phpstan-type THTMLTcpdfObject array{
 *     tid: string,
 *     width: float,
 *     height: float,
 *     display: string,
 *     valign: string,
 *     halign: string,
 *     alt: string
 * }
 *
 * @mixin \Com\Tecnick\Pdf\Base
 * @SuppressWarnings("PHPMD.DepthOfInheritance")
 */
abstract class HTML extends \Com\Tecnick\Pdf\JavaScript
{
    /**
     * Preserve SHY during HTML text rendering only.
     */
    protected bool $htmlRenderSoftHyphen = false;

    /**
     * DOM keys of the elements of the current HTML rendering that opened a structure
     * element to carry their language.
     *
     * @var list<int>
     */
    protected array $htmlLangStructKeys = [];

    /**
     * Set to true while rendering the head fragment of a paragraph that is split
     * across page regions or no-write bands. The remainder flows into the next
     * region, so the head's final visual line is not the paragraph's last line
     * and must be justified like an interior line (getTextCell jlast = false).
     */
    protected bool $htmlJustifyContinuationLine = false;

    /**
     * Set to true while rendering the head fragment of a paragraph split by
     * splitHTMLTextForVerticalFit(). The head is sized to fit the current
     * region, so it is not split again.
     */
    protected bool $htmlVerticalFitHead = false;

    /**
     * Set while rendering the head fragment of a split text node: true when the
     * word separator at the split point was removed, so the head ends with a word
     * break. Null when the rendered fragment ends where its text node ends.
     */
    protected ?bool $htmlTrailWordSeparator = null;

    /**
     * Set to true when a whitespace-only fragment of the block is not rendered:
     * it is a word break before the next text fragment.
     */
    protected bool $htmlLeadWordSeparator = false;

    /**
     * Set to true when the last text fragment written in the block ends with a
     * word break: a whitespace glyph or a word separator.
     */
    protected bool $htmlWordBreakWritten = false;

    /**
     * Base direction ('L' or 'R') used to prepare the text of a fragment whose
     * element sets no direction. Set while rendering the tail of a split
     * paragraph, so the tail keeps the base direction of the whole paragraph.
     */
    protected string $htmlTextBaseDir = '';

    /**
     * Word spacing of the justified line rendered by splitHTMLTextJustifyOverflow(),
     * or null. Set while rendering the head of the split fragment: the head is a
     * complete line, so it keeps the word spacing measured on the whole fragment.
     */
    protected ?float $htmlJustifyHeadWordSpacing = null;

    /**
     * Set to true while rendering an HTML cell once a translucent (alpha < 1)
     * graphics state has been emitted. It lets addHTMLCell() restore an opaque
     * alpha at the end of the cell so the transparency does not leak into later
     * operations (e.g. raw graph primitives that do not manage alpha themselves).
     */
    protected bool $htmlTranslucentAlphaEmitted = false;

    /**
     * Index of the font stack entry pushed by the last HTML font switch, or -1.
     * The next switch replaces that entry while it is still the current font.
     */
    protected int $htmlFontSwitchIdx = -1;

    /**
     * Set to true while the HTML content is laid out on the current page only
     * (getHTMLCell() and measurement passes): no page or region break is made.
     */
    protected bool $htmlSinglePage = false;

    /**
     * When true, getHTMLDOM() stores text and closing-tag nodes as slim nodes
     * (THTMLSlimNode) that take their style from another node.
     */
    protected bool $htmlSlimDOM = true;

    /**
     * HTML_INHERITED_PROPERTIES as array keys.
     *
     * @var array<string, true>
     */
    protected static array $htmlInheritedKeys = [];

    /**
     * Last slim node views built by getHTMLDOMNode(), by DOM key, with the slim
     * node, style source and root each was built from.
     *
     * @var array<int, array{node: array<string, mixed>, source: array<string, mixed>, root: THTMLAttrib, view: THTMLAttrib}>
     */
    protected array $htmlDOMViewCache = [];

    /**
     * Opening child keys by parent key of the DOM being built by getHTMLDOM(), in
     * document order; null outside getHTMLDOM().
     *
     * @var ?array<int, list<int>>
     */
    protected ?array $htmlDOMChildKeys = null;

    /**
     * Border styles by CSS border shorthand value, resolved while getHTMLDOM() builds
     * a DOM; null outside getHTMLDOM().
     *
     * @var ?array<string, BorderStyle>
     */
    protected ?array $htmlDOMBorderStyles = null;

    /**
     * Parsed CSS selectors by selector string (see parseHTMLSelectorLastCompound()).
     *
     * @var array<string, ?array{selector: string, operator: string, tag: string, attrib: string, offset: int}>
     */
    protected array $htmlSelectorParseCache = [];

    /**
     * Rule index of the last stylesheet (see getHTMLCSSRuleIndex()).
     *
     * @var ?THTMLCSSRuleIndex
     */
    protected ?array $htmlCSSRuleIndex = null;

    /**
     * When true, getHTMLDOM() runs the final-tree CSS pass for every stylesheet, not
     * only for stylesheets with selectors that depend on the content after an element.
     */
    protected bool $htmlAlwaysRecomputeCSS = false;

    /**
     * Page and ordinate (user units) of the bottom of the last block rendered by
     * getHTMLCell() or addHTMLCell(); the page is -1 before the first call.
     *
     * @var array{page: int, y: float}
     */
    protected array $htmlCellEnd = ['page' => -1, 'y' => 0.0];

    /**
     * Valid bullet types for list-items
     *
     * @var array<string>
     */
    protected const LIST_SYMBOL = [
        '!',
        '#',
        '1',
        'A',
        'I',
        'a',
        'circle',
        'cjk-ideographic',
        'decimal',
        'decimal-leading-zero',
        'disc',
        'georgian',
        'hebrew',
        'hiragana',
        'hiragana-iroha',
        'i',
        'katakana',
        'katakana-iroha',
        'lower-alpha',
        'lower-armenian',
        'lower-greek',
        'lower-latin',
        'lower-roman',
        'none',
        'square',
        'upper-alpha',
        'upper-armenian',
        'upper-latin',
        'upper-roman',
    ];

    /**
     * Highest list counter value: one below the integer limit,
     * so that the next counter cannot overflow.
     */
    protected const LIST_COUNTER_MAX = PHP_INT_MAX - 1;

    /**
     * Lowest list counter value: two above the integer limit,
     * so that the list start value cannot underflow.
     */
    protected const LIST_COUNTER_MIN = PHP_INT_MIN + 2;

    /**
     * Default list types for unordered lists.
     *
     * @var array<string>
     */
    protected const LIST_DEF_ULTYPE = [
        'disc',
        'circle',
        'square',
    ];

    /**
     * Unicode glyphs for the unordered list markers.
     *
     * @var array<string, string>
     */
    protected const LIST_BULLET_GLYPH = [
        'disc' => "\u{2022}",
        'circle' => "\u{25E6}",
        'square' => "\u{25AA}",
    ];

    /**
     * HTML block tags.
     *
     * @var array<string>
     */
    protected const HTML_BLOCK_TAGS = [
        'blockquote',
        'br',
        'caption',
        'dd',
        'div',
        'dl',
        'figure',
        'figcaption',
        'dt',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'hr',
        'li',
        'ol',
        'p',
        'pre',
        'table',
        'tcpdf',
        'th',
        'td',
        'tr',
        'ul',
    ];

    /**
     * HTML self-closing tags.
     *
     * @var array<string>
     */
    protected const HTML_SELF_CLOSING_TAGS = [
        'area',
        'base',
        'basefont',
        'br',
        'col',
        'hr',
        'img',
        'input',
        'link',
        'meta',
    ];

    /**
     * Supported CSS display values recognized by the HTML style parser.
     *
     * @var array<string>
     */
    protected const HTML_SUPPORTED_DISPLAY_VALUES = [
        'none',
        'inline',
        'block',
        'inline-block',
        'list-item',
        'table',
        'inline-table',
        'table-row-group',
        'table-header-group',
        'table-footer-group',
        'table-row',
        'table-column-group',
        'table-column',
        'table-cell',
        'table-caption',
    ];

    /**
     * Internal marker for a collapsible space that must survive whitespace collapsing.
     * It is turned back into a space by processHTMLDOMText() and is never rendered.
     */
    protected const HTML_KEPT_SPACE = "\u{E01F}";

    /**
     * PCRE character class matching every collapsible whitespace character,
     * that is any "\s" character except the non-breaking ones.
     */
    protected const HTML_COLLAPSIBLE_SPACE = '[^\S' . self::NO_BREAK_SPACE_CLASS . ']';

    /**
     * PCRE fragment matching a whole run of collapsible whitespace characters.
     */
    protected const HTML_COLLAPSIBLE_SPACE_RUN =
        '(?<!' . self::HTML_COLLAPSIBLE_SPACE . ')' . self::HTML_COLLAPSIBLE_SPACE . '+';

    /**
     * Inline tags rendered as atomic boxes: they end a sequence of collapsible spaces.
     *
     * @var array<string>
     */
    protected const HTML_ATOMIC_INLINE_TAGS = [
        'button',
        'img',
        'input',
        'select',
        'textarea',
    ];

    /**
     * HTML character replacements.
     *
     * @var array<string, string>
     */
    protected const HTML_REPLACEMENT_CHARS = [
        "\t" => ' ',
        "\0" => ' ',
        "\x0B" => ' ',
        "\\" => "\\\\",
    ];

    /**
     * HTML text transform cases.
     *
     * @var array<string, int>
     */
    protected const HTML_TEXT_TRANSFORM = [
        'capitalize' => \MB_CASE_TITLE,
        'uppercase' => \MB_CASE_UPPER,
        'lowercase' => \MB_CASE_LOWER,
    ];

    /**
     * Number of slim node views kept by getHTMLDOMNode().
     */
    protected const HTML_DOM_VIEW_CACHE_SIZE = 16;

    /**
     * Tokens of the suffix of a compound selector: classes, ids, attribute selectors
     * and pseudo-classes.
     */
    protected const HTML_SELECTOR_TOKEN_PATTERN = '/(\.(?:\\\\.|[\p{L}\p{N}_-])++|#(?:\\\\.|[\p{L}\p{N}_-])++|\[[^\]]+\]|:{1,2}[a-zA-Z-]+(?:\([^\)]*\))?)/u';

    /**
     * Number of parsed CSS selectors kept by parseHTMLSelectorLastCompound().
     */
    protected const HTML_SELECTOR_PARSE_CACHE_SIZE = 1024;

    /**
     * Pseudo-classes that depend on the content after an element: a stylesheet using
     * one of them needs the final-tree CSS pass of getHTMLDOM().
     */
    protected const HTML_FINAL_TREE_PSEUDO_PATTERN = '/:(?:last-child|nth-last-child|only-child|last-of-type|nth-last-of-type|only-of-type|empty)(?![a-z-])/';

    /**
     * Line-height keys that a slim DOM node takes from its style source when set.
     *
     * @var array<string, true>
     */
    protected const HTML_LINE_HEIGHT_EXTRA_KEYS = [
        'line-height-absolute' => true,
        'line-height-font-size-basis' => true,
    ];

    /**
     * Keys of a slim DOM node that are not node properties.
     *
     * @var array<string, true>
     */
    protected const HTML_SLIM_ONLY_KEYS = [
        'slim' => true,
        'stylesrc' => true,
    ];

    /**
     * DOM properties that are inherited from parent elements.
     *
     * @var array<string>
     */
    protected const HTML_INHERITED_PROPERTIES = [
        'align',
        'bgcolor',
        'clip',
        'dir',
        'fgcolor',
        'fill',
        'font-size-adjust',
        'font-stretch',
        'font-variant',
        'fontname',
        'fontsize',
        'fontstyle',
        'hide',
        'letter-spacing',
        'line-height',
        'list-style-image',
        'list-style-position',
        'listtype',
        'orphans',
        'overflow-wrap',
        'quotes',
        'stroke',
        'strokecolor',
        'text-indent',
        'text-indent-each-line',
        'text-transform',
        'white-space',
        'widows',
        'word-break',
        'word-spacing',
    ];

    /**
     * HTML valid (supported) tags.
     *
     * @var string
     */
    protected const HTML_VALID_TAGS =
        '<marker/><a><b><blockquote><body><br><br/><code><dd><del><div><dl><dt><em>'
            . '<button><caption><col><colgroup><figure><figcaption><font><form>'
            . '<h1><h2><h3><h4><h5><h6><hr><hr/><html><i><img><input><label>'
            . '<li><ol><optgroup><option>'
            . '<p><pre><s><select><small><span><strike><strong><sub><sup><table><tablehead>'
            . '<tcpdf><td><textarea><tfoot><th><thead><tr><tt><u><ul>';

    /**
     * HTML generic regexp tag pattern.
     *
     * @var string
     */
    protected const HTML_TAG_PATTERN = '/(<[^>]+>)/';

    /**
     * Baseline drop of the HTML sub tag (and vertical-align: sub), as a ratio of the parent font size.
     *
     * @var float
     */
    protected const VERT_SHIFT_SUB = ((0.2 / 3.0) * 72.0) / 25.4;

    /**
     * Baseline raise of the HTML sup tag (and vertical-align: super), as a ratio of the parent font size.
     *
     * @var float
     */
    protected const VERT_SHIFT_SUP = (0.2 * 72.0) / 25.4;

    /**
     * Width wrapping tolerance in user units (mm).
     * Accounts for floating-point rounding errors in width calculations.
     *
     * @var float
     */
    protected const WIDTH_TOLERANCE = 0.01;

    /**
     * First code point of the CJK blocks (CJK Radicals Supplement): the CJK scripts,
     * kana, Hangul syllables and the fullwidth forms are at or above it.
     */
    protected const FIRST_CJK_ORD = 0x2E80;

    /**
     * Elements that carry their language on a structure element of their own, or that
     * hold no text.
     *
     * @var array<int, string>
     */
    protected const HTML_LANG_OWN_STRUCT_TAGS = [
        'a',
        'br',
        'hr',
        'img',
        'input',
        'select',
        'textarea',
        'button',
        'td',
        'th',
        'tr',
        'table',
        'tablehead',
        'li',
        'marker',
    ];

    /**
     * Maximum colspan or rowspan of a table cell.
     *
     * @var int
     */
    protected const HTML_TABLE_MAX_SPAN = 1000;

    /**
     * Engine default values used to resolve CSS `initial` in inline style parsing.
     *
     * Values are expressed as CSS declaration strings so existing property parsers
     * can process them without special-case branching.
     *
     * @var array<string, string>
     */
    protected const HTML_STYLE_INITIAL_VALUE_MAP = [
        'direction' => 'ltr',
        'display' => 'inline',
        'font-family' => 'helvetica',
        'font-size-adjust' => 'none',
        'list-style' => 'none',
        'list-style-type' => 'disc',
        'list-style-position' => 'outside',
        'list-style-image' => 'none',
        'text-indent' => '0',
        'text-transform' => 'none',
        'white-space' => 'normal',
        'word-break' => 'normal',
        'overflow-wrap' => 'normal',
        'font-size' => '10pt',
        'font-stretch' => 'normal',
        'letter-spacing' => 'normal',
        'word-spacing' => 'normal',
        'line-height' => 'normal',
        'font-weight' => 'normal',
        'font-style' => 'normal',
        'font-variant' => 'normal',
        'color' => 'black',
        'background-color' => 'transparent',
        'background' => 'transparent',
        'text-decoration' => 'none',
        'width' => '0',
        'height' => '0',
        'min-width' => 'auto',
        'min-height' => 'auto',
        'max-width' => 'none',
        'max-height' => 'none',
        'text-align' => 'left',
        'vertical-align' => 'baseline',
        'padding' => '0',
        'padding-top' => '0',
        'padding-right' => '0',
        'padding-bottom' => '0',
        'padding-left' => '0',
        'margin' => '0',
        'margin-top' => '0',
        'margin-right' => '0',
        'margin-bottom' => '0',
        'margin-left' => '0',
        'border' => 'none',
        'border-top' => 'none',
        'border-right' => 'none',
        'border-bottom' => 'none',
        'border-left' => 'none',
        'border-width' => '0',
        'border-top-width' => '0',
        'border-right-width' => '0',
        'border-bottom-width' => '0',
        'border-left-width' => '0',
        'border-style' => 'none',
        'border-color' => 'black',
        'border-collapse' => 'separate',
        'border-spacing' => '0',
        'overflow' => 'visible',
        'orphans' => '2',
        'page' => 'auto',
        'page-break-inside' => 'auto',
        'page-break-before' => 'auto',
        'page-break-after' => 'auto',
        'quotes' => 'auto',
        'break-inside' => 'auto',
        'break-before' => 'auto',
        'break-after' => 'auto',
        'widows' => '2',
    ];

    /**
     * CSS properties read by the style parsers whose value is inherited by default.
     *
     * @var array<string, true>
     */
    protected const HTML_STYLE_INHERITED_CSS_PROPERTIES = [
        'border-collapse' => true,
        'border-spacing' => true,
        'caption-side' => true,
        'color' => true,
        'direction' => true,
        'empty-cells' => true,
        'font' => true,
        'font-family' => true,
        'font-size' => true,
        'font-size-adjust' => true,
        'font-stretch' => true,
        'font-style' => true,
        'font-variant' => true,
        'font-weight' => true,
        'letter-spacing' => true,
        'line-height' => true,
        'list-style' => true,
        'list-style-image' => true,
        'list-style-position' => true,
        'list-style-type' => true,
        'orphans' => true,
        'overflow-wrap' => true,
        'quotes' => true,
        'text-align' => true,
        'text-indent' => true,
        'text-transform' => true,
        'visibility' => true,
        'white-space' => true,
        'widows' => true,
        'word-break' => true,
        'word-spacing' => true,
    ];

    /**
     * Length properties checked by dropHTMLStyleInvalidLengths(): the keywords each one
     * accepts besides a value with a number, and the maximum number of values.
     *
     * @var array<string, array{0: array<int, string>, 1: int}>
     */
    protected const HTML_STYLE_LENGTH_KEYWORDS = [
        'border-bottom-width' => [['thin', 'medium', 'thick'], 1],
        'border-left-width' => [['thin', 'medium', 'thick'], 1],
        'border-right-width' => [['thin', 'medium', 'thick'], 1],
        'border-spacing' => [[], 2],
        'border-top-width' => [['thin', 'medium', 'thick'], 1],
        'border-width' => [['thin', 'medium', 'thick'], 4],
        'bottom' => [['auto'], 1],
        'font-size' => [
            ['xx-small', 'x-small', 'small', 'medium', 'large', 'x-large', 'xx-large', 'smaller', 'larger'],
            1,
        ],
        'height' => [['auto'], 1],
        'left' => [['auto'], 1],
        'letter-spacing' => [['normal'], 1],
        'line-height' => [['normal'], 1],
        'margin' => [['auto'], 4],
        'margin-bottom' => [['auto'], 1],
        'margin-left' => [['auto'], 1],
        'margin-right' => [['auto'], 1],
        'margin-top' => [['auto'], 1],
        'max-height' => [['none'], 1],
        'max-width' => [['none'], 1],
        'min-height' => [['auto'], 1],
        'min-width' => [['auto'], 1],
        'padding' => [[], 4],
        'padding-bottom' => [[], 1],
        'padding-left' => [[], 1],
        'padding-right' => [[], 1],
        'padding-top' => [[], 1],
        'right' => [['auto'], 1],
        'top' => [['auto'], 1],
        'width' => [['auto'], 1],
        'word-spacing' => [['normal'], 1],
    ];

    /**
     * Typoe of symbol used for HTML unordered list items.
     *
     * @var string
     */
    protected string $ullidot = '!';

    /**
     * Monospaced font applied to <pre>, <code> and <tt> elements when the author
     * has not set an explicit font-family. Defaults to the standard-14 Courier;
     * set an embedded font with setHTMLMonospaceFont() for PDF/UA output, which
     * requires every font to be embedded.
     *
     * @var string
     */
    protected string $monospaceFontName = self::FONT_MONO;

    /**
     * Custom vertical spacing overrides for HTML block tags.
     * Structure: [ tagname => [ 0 => ['h' => float, 'n' => int], 1 => ['h' => float, 'n' => int] ] ]
     * Index 0 = before-open spacing, index 1 = after-close spacing.
     *
     * @var array<string, array<int, array{h?: float|int, n?: int}>>
     */
    protected array $tagvspaces = [];

    /**
     * Cache of intrinsic image dimensions by resolved image source.
     *
     * @var array<string, array{width: float, height: float}|null>
     */
    protected array $htmlImageIntrinsicSizeCache = [];

    /**
     * Random key of the HMAC that signs the TCPDF tag payloads of this instance.
     */
    protected string $htmlTcpdfTagKey = '';

    /**
     * Objects drawn by TCPDF tags, keyed by the image source that places them.
     *
     * @var array<string, THTMLTcpdfObject>
     */
    protected array $htmlTcpdfObjects = [];

    /**
     * Image sources of the TCPDF tag objects, keyed by the tag payload.
     *
     * @var array<string, string>
     */
    protected array $htmlTcpdfObjectSources = [];

    /**
     * Number of active HTML render passes whose output is discarded.
     */
    protected int $htmlDiscardDepth = 0;

    /**
     * Enable optional raster downscaling during HTML image import.
     */
    protected bool $htmlImageImportResize = false;

    /**
     * Cleanup HTML code (requires HTML Tidy library).
     *
     * @param string $html htmlcode to fix.
     * @param string $defcss CSS to add.
     *
     * @return string XHTML code cleaned up.
     *
     * @throws PdfException If Tidy cannot parse the input HTML.
     */
    public function tidyHTML(string $html, string $defcss): string
    {
        $tidyopts = [
            'clean' => 1,
            'drop-empty-paras' => 0,
            'drop-proprietary-attributes' => 1,
            'fix-backslash' => 1,
            'hide-comments' => 1,
            'join-styles' => 1,
            'lower-literals' => 1,
            'merge-divs' => 1,
            'merge-spans' => 1,
            'output-xhtml' => 1,
            'word-2000' => 1,
            'wrap' => 0,
            'output-bom' => 0,
        ];
        // clean up the HTML code
        $tidy = \tidy_parse_string($html, $tidyopts);
        if ($tidy === false) {
            throw new PdfException('Unable to tidy the HTML');
        }
        // fix the HTML
        $tidy->cleanRepair();
        // get the CSS part
        $headnode = \tidy_get_head($tidy);
        $css = $headnode->value ?? '';
        $css = AsciiPattern::replaceFolded('/<style([^>]+)>/ms', static fn(): string => '<style>', $css) ?? '';
        $css = AsciiPattern::replaceFolded('/<\/style>(.*)<style>/ms', static fn(): string => "\n", $css) ?? '';
        $css = \str_replace('/*<![CDATA[*/', '', $css);
        $css = \str_replace('/*]]>*/', '', $css);
        $matches = [];
        if (AsciiPattern::matchFolded('/<style>(.*)<\/style>/ms', $css, $matches) === 1) {
            $css = !isset($matches[1]) || $matches[1] === '' ? '' : \strtolower($matches[1]);
        } else {
            $css = '';
        }
        // get the body part
        $bodynode = \tidy_get_body($tidy);
        $body = $bodynode->value ?? '';
        // fix some self-closing tags
        $body = \str_replace('<br>', '<br />', $body);
        // remove some empty tag blocks
        $body = \preg_replace('/<div([^\>]*)><\/div>/', '', $body) ?? '';
        $body = \preg_replace('/<p([^\>]*)><\/p>/', '', $body) ?? '';
        // return the cleaned XHTML code with CSS
        return '<style>' . $defcss . $css . '</style>' . $body;
    }

    /**
     * Left trim the input string.
     *
     * @param string $str string to trim.
     * @param string $replace string that replace spaces.
     *
     * @return string left trimmed string.
     */
    public function strTrimLeft(string $str, string $replace = ''): string
    {
        return \preg_replace('/^' . self::HTML_COLLAPSIBLE_SPACE . '+/u', $replace, $str) ?? '';
    }

    /**
     * Right trim the input string.
     *
     * @param string $str string to trim.
     * @param string $replace string that replace spaces.
     *
     * @return string right trimmed string.
     */
    public function strTrimRight(string $str, string $replace = ''): string
    {
        return \preg_replace('/' . self::HTML_COLLAPSIBLE_SPACE . '+$/u', $replace, $str) ?? '';
    }

    /**
     * Trim the input string.
     *
     * @param string $str string to trim.
     * @param string $replace string that replace spaces.
     *
     * @return string trimmed string.
     */
    public function strTrim(string $str, string $replace = ''): string
    {
        $str = $this->strTrimLeft($str, $replace);
        return $this->strTrimRight($str, $replace);
    }

    /**
     * Add the implicit html and body elements to an HTML fragment.
     *
     * Selectors targeting the document root elements match the whole
     * fragment, as they do when the markup is a complete document.
     *
     * @param string $html Sanitized HTML code.
     *
     * @return string HTML code containing the html and body elements.
     */
    protected function addHTMLImplicitBody(string $html): string
    {
        if (AsciiPattern::matchFolded('/<body[\t\n\x0B\f\r >\/]/', $html) !== 1) {
            $html = '<body>' . $html . '</body>';
        }

        if (AsciiPattern::matchFolded('/<html[\t\n\x0B\f\r >\/]/', $html) !== 1) {
            $html = '<html>' . $html . '</html>';
        }

        return $html;
    }

    /**
     * Apply a callback to the content of the HTML elements that end with $close.
     *
     * Each block runs from the previous $close to the next $close. The content
     * starts after the first '>' that follows the first case-insensitive $open of
     * the block and ends before $close.
     *
     * @param string                   $html  HTML code.
     * @param string                   $open  Opening tag prefix, e.g. '<textarea'.
     * @param string                   $close Closing tag, e.g. '</textarea>'.
     * @param callable(string): string $map   Returns the new content.
     *
     * @return string
     */
    protected function mapHTMLBlockContent(string $html, string $open, string $close, callable $map): string
    {
        $out = '';
        $pos = 0;
        $olen = \strlen($open);
        $clen = \strlen($close);
        $start = -1;
        while (($closepos = \strpos($html, $close, $pos)) !== false) {
            if ($start !== false && $start < $pos) {
                $start = \stripos($html, $open, $pos);
            }

            $gtpos = $start !== false && $start < $closepos ? \strpos($html, '>', $start + $olen) : false;
            if ($gtpos === false || $gtpos >= $closepos) {
                $out .= \substr($html, $pos, $closepos + $clen - $pos);
            } else {
                $out .=
                    \substr($html, $pos, $gtpos + 1 - $pos)
                    . $map(\substr($html, $gtpos + 1, $closepos - $gtpos - 1))
                    . $close;
            }

            $pos = $closepos + $clen;
        }

        return $out . \substr($html, $pos);
    }

    /**
     * Split the content of a <select> element into option and optgroup tokens.
     *
     * @param string $inner Content of the select element.
     *
     * @return list<array{0: string, 1: string, 2: string}> Token type ('optgroup', '/optgroup' or 'option'),
     *                                                     tag attributes and option label.
     */
    protected static function getHTMLSelectTokens(string $inner): array
    {
        $tokens = [];
        $pos = 0;
        $closepos = -1;
        while (($ltpos = \strpos($inner, '<', $pos)) !== false) {
            $pos = $ltpos + 1;
            if (\substr_compare($inner, '</optgroup>', $ltpos, 11, true) === 0) {
                $tokens[] = ['/optgroup', '', ''];
                $pos = $ltpos + 11;
                continue;
            }

            $taglen = \substr_compare($inner, '<optgroup', $ltpos, 9, true) === 0 ? 9 : 7;
            if ($taglen === 7 && \substr_compare($inner, '<option', $ltpos, 7, true) !== 0) {
                continue;
            }

            $gtpos = \strpos($inner, '>', $ltpos + $taglen);
            if ($gtpos === false) {
                continue;
            }

            $attrs = \substr($inner, $ltpos + $taglen, $gtpos - $ltpos - $taglen);
            if ($taglen === 9) {
                $tokens[] = ['optgroup', $attrs, ''];
                $pos = $gtpos + 1;
                continue;
            }

            if ($closepos !== false && $closepos <= $gtpos) {
                $closepos = \stripos($inner, '</option>', $gtpos + 1);
            }

            if ($closepos === false) {
                continue;
            }

            $tokens[] = ['option', $attrs, \substr($inner, $gtpos + 1, $closepos - $gtpos - 1)];
            $pos = $closepos + 9;
        }

        return $tokens;
    }

    /**
     * Value of an attribute in the attribute string of an HTML tag.
     *
     * Double-quoted, single-quoted and unquoted values are tried in this order.
     *
     * @param string $attrs Attribute string of the tag.
     * @param string $name  Attribute name.
     *
     * @return string|null Attribute value, or null when the attribute is not set.
     */
    protected static function getHTMLTagAttributeValue(string $attrs, string $name): ?string
    {
        $qname = \preg_quote(\strtolower($name), '/');
        foreach (['"([^"]*)"', '\'([^\']*)\'', '([^\t\n\x0B\f\r >]+)'] as $valpattern) {
            $match = [];
            $pattern =
                '/(?<![\t\n\x0B\f\r ])[\t\n\x0B\f\r ]+'
                . $qname
                . '[\t\n\x0B\f\r ]*=[\t\n\x0B\f\r ]*'
                . $valpattern
                . '/s';
            if (AsciiPattern::matchFolded($pattern, $attrs, $match) === 1) {
                return $match[1] ?? '';
            }
        }

        return null;
    }

    /**
     * Return the regex result, or the previous string and a warning when the regex failed.
     *
     * @param ?string $result Result of a preg_* replacement.
     * @param string $previous Input of the replacement.
     */
    protected function getHTMLRegexResult(?string $result, string $previous): string
    {
        if ($result !== null) {
            return $result;
        }

        $this->addWarning('HTML: regular expression error: ' . \preg_last_error_msg());

        return $previous;
    }

    /**
     * Sanitize the HTML code for getHTMLDOM().
     *
     * @param string $html HTML code to parse.
     *
     * @return string
     */
    protected function sanitizeHTML(string $html): string
    {
        $html = $this->getValidUtf8($html);
        // remove head and style blocks
        $html = $this->replaceHTMLElementBlocks($html, $this->getHTMLElementBlocks($html, '<head', '</head>'));
        $html = $this->replaceHTMLElementBlocks($html, $this->getCSSStyleBlocks($html));
        // a word break opportunity is a zero width space
        $html = $this->getHTMLRegexResult(
            AsciiPattern::replaceFolded('/<wbr(?![0-9a-z_])[^>]*>/', static fn(): string => "\u{200B}", $html),
            $html,
        );
        // remove all unsupported
        $html = \strip_tags($html, self::HTML_VALID_TAGS);
        // preserve pre tag
        $html = $this->getHTMLRegexResult(\preg_replace('/<pre/', '<xre', $html), $html);
        //replace some blank characters
        $regexp_block_tags = \implode('|', self::HTML_BLOCK_TAGS);
        $html = $this->getHTMLRegexResult(
            \preg_replace('/<(' . $regexp_block_tags . ')([^\>]*)>[\n\r\t]+/', '<\\1\\2>', $html),
            $html,
        );
        // newlines
        $html = $this->getHTMLRegexResult(\preg_replace('@(\r\n|\r)@', "\n", $html), $html);
        // special chars
        $html = \strtr($html, self::HTML_REPLACEMENT_CHARS);

        // tag: pre (preserve newlines and spaces)
        $html = $this->mapHTMLBlockContent($html, '<xre', '</pre>', static function (string $text): string {
            $text = \str_replace("\n", '<br />', $text);
            return \preg_replace('/' . self::HTML_COLLAPSIBLE_SPACE . '/u', self::HTML_KEPT_SPACE, $text) ?? $text;
        });

        // tag: textarea (preserve newlines, replace double quotes)
        $html = $this->mapHTMLBlockContent(
            $html,
            '<textarea',
            '</textarea>',
            static fn(string $text): string => \str_replace(["\n", '"'], ['<TBR>', "''"], $text),
        );

        // tags: select / optgroup / option
        $html = $this->replaceHTMLElementBlocks(
            $html,
            $this->getHTMLElementBlocks($html, '<select', '</select>'),
            static function (array $block): string {
                $packed = '';
                $groupLabel = '';
                foreach (self::getHTMLSelectTokens($block['body']) as [$toktype, $tokattrs, $label]) {
                    if ($toktype === '/optgroup') {
                        $groupLabel = '';
                        continue;
                    }

                    if ($toktype === 'optgroup') {
                        $groupLabel = self::getHTMLTagAttributeValue($tokattrs, 'label') ?? '';
                        continue;
                    }

                    if ($groupLabel !== '') {
                        $label = $groupLabel . ' - ' . $label;
                    }

                    $value = self::getHTMLTagAttributeValue($tokattrs, 'value') ?? '';
                    $selPattern = '/(^|[\t\n\x0B\f\r ])selected([\t\n\x0B\f\r ]*=[\t\n\x0B\f\r ]*("[^"]*"|\'[^\']*\'|[^\t\n\x0B\f\r >]+))?([\t\n\x0B\f\r ]|$)/s';
                    $selected = AsciiPattern::matchFolded($selPattern, $tokattrs) === 1;
                    $prefix = $selected ? '#!SeL!#' : '';

                    if ($value !== '') {
                        $packed .= $prefix . $value . '#!TaB!#' . $label . '#!NwL!#';
                    } else {
                        $packed .= $prefix . $label . '#!NwL!#';
                    }
                }

                if (\str_ends_with($packed, '#!NwL!#')) {
                    $packed = \substr($packed, 0, -7);
                }

                return '<select' . $block['attr'] . ' opt="' . $packed . '" />';
            },
        );

        // tag: button
        $html = $this->replaceHTMLElementBlocks(
            $html,
            $this->getHTMLElementBlocks($html, '<button', '</button>'),
            static function (array $block): string {
                $caption = \trim(\strip_tags($block['body']));

                $type = \strtolower(\trim(self::getHTMLTagAttributeValue($block['attr'], 'type') ?? 'button'));
                if (!\in_array($type, ['button', 'submit', 'reset'], true)) {
                    $type = 'button';
                }

                // Keep all original attributes except type/value, then inject normalized ones.
                $btnattrs =
                    AsciiPattern::replaceFolded(
                        '/(?<![\t\n\x0B\f\r ])[\t\n\x0B\f\r ]+(?:type|value)[\t\n\x0B\f\r ]*=[\t\n\x0B\f\r ]*(?:"[^"]*"|\'[^\']*\'|[^\t\n\x0B\f\r >]+)/s',
                        static fn(): string => '',
                        $block['attr'],
                    ) ?? $block['attr'];

                $safeCaption = \str_replace('"', '&quot;', $caption);
                return '<button' . $btnattrs . ' type="' . $type . '" value="' . $safeCaption . '" />';
            },
        );

        // newlines
        $html = \str_replace("\n", ' ', $html);
        // restore textarea newlines
        $html = \str_replace('<TBR>', "\n", $html);

        // remove extra spaces
        $html = $this->getHTMLRegexResult(
            \preg_replace('/(?<![\t\n\x0B\f\r ])[\t\n\x0B\f\r ]+<\/(table|tr|ul|ol|dl)>/', '</\\1>', $html),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace('/' . self::HTML_COLLAPSIBLE_SPACE_RUN . '<\/(td|th|li|dt|dd)>/u', '</\\1>', $html),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace('/(?<![\t\n\x0B\f\r ])[\t\n\x0B\f\r ]+<(tr|td|th|li|dt|dd)/', '<\\1', $html),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace('/' . self::HTML_COLLAPSIBLE_SPACE_RUN . '<(ul|ol|dl|br)/u', '<\\1', $html),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace(
                '/<\/(table|tr|td|th|blockquote|dd|dt|dl|div|h1|h2|h3|h4|h5|h6|hr|li|ol|ul|p)>[\t\n\x0B\f\r ]+</',
                '</\\1><',
                $html,
            ),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace('/' . self::HTML_COLLAPSIBLE_SPACE_RUN . '<img/u', chr(32) . '<img', $html),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            AsciiPattern::replaceFolded(
                '/<img([^\>]*)>[\t\n\x0B\f\r ]+([^\<])/x',
                static fn(array $mtc): string => (
                    '<img' . ($mtc[1] ?? '') . '>' . self::HTML_KEPT_SPACE . ($mtc[2] ?? '')
                ),
                $html,
            ),
            $html,
        );
        // restore pre tag
        $html = $this->getHTMLRegexResult(\preg_replace('/<xre/', '<pre', $html), $html);
        $html = $this->getHTMLRegexResult(
            AsciiPattern::replaceFolded(
                '/<textarea([^\>]*)>([^\<]*)<\/textarea>/x',
                static fn(array $mtc): string => '<textarea' . ($mtc[1] ?? '') . ' value="' . ($mtc[2] ?? '') . '" />',
                $html,
            ),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace('/<li([^\>]*)><\/li>/', '<li\\1>' . self::HTML_KEPT_SPACE . '</li>', $html),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace(
                '/<li([^\>]*)>' . self::HTML_COLLAPSIBLE_SPACE . '*<img/u',
                '<li\\1><font size="1">' . self::HTML_KEPT_SPACE . '</font><img',
                $html,
            ),
            $html,
        );
        // preserve some spaces
        $html = $this->getHTMLRegexResult(
            \preg_replace('/<([^\>\/]*)>[\t\n\x0B\f\r ]/', '<\\1>' . self::HTML_KEPT_SPACE, $html),
            $html,
        );
        $html = $this->getHTMLRegexResult(
            \preg_replace('/[\t\n\x0B\f\r ]<\/([^\>]*)>/', self::HTML_KEPT_SPACE . '</\\1>', $html),
            $html,
        );
        // fix sub/sup alignment
        $html = $this->getHTMLRegexResult(\preg_replace('/<su([bp])/', '<zws/><su\\1', $html), $html);
        $html = $this->getHTMLRegexResult(\preg_replace('/<\/su([bp])>/', '</su\\1><zws/>', $html), $html);
        // replace multiple spaces with a single space
        $html = $this->getHTMLRegexResult(
            \preg_replace('/' . self::HTML_COLLAPSIBLE_SPACE . '+/u', chr(32), $html),
            $html,
        );

        // trim string
        $html = $this->strTrim($html);

        // fix br tag after li
        $html = $this->getHTMLRegexResult(\preg_replace('/<li><br([^\>]*)>/', '<li> <br\\1>', $html), $html);

        // fix first image tag alignment
        return $this->getHTMLRegexResult(
            \preg_replace('/^<img/', '<span style="font-size:0"><br /></span> <img', $html, 1),
            $html,
        );
    }

    /**
     * Returns the default properties for the root HTML element.
     *
     * @return THTMLAttrib
     */
    protected function getHTMLRootProperties(): array
    {
        $fontStack = $this->font;
        $fontkey = '';
        $fontstretch = 100.0;
        $fontsize = 0.0;
        $fontstyle = '';
        $fontspacing = 0.0;
        $fontname = '';

        try {
            /** @var array{key?: string, stretching?: numeric, size?: numeric, style?: string, spacing?: numeric} $font */
            $font = $fontStack->getCurrentFont();
            $fontkey = $font['key'] ?? '';
            if (isset($font['stretching'])) {
                // The font stack stores stretching as a ratio (1.0 = 100%), but every
                // parsed CSS font-stretch value is a percentage; normalise to percent.
                $fontstretch = (float) $font['stretching'] * 100.0;
            }
            if (isset($font['size'])) {
                $fontsize = (float) $font['size'];
            }
            $fontstyle = $font['style'] ?? '';
            if (isset($font['spacing'])) {
                $fontspacing = (float) $font['spacing'];
            }

            $fontname = $fontStack->getFontFamilyName($fontkey);
            if ($fontname === '') {
                $fontname = $fontkey;
            }
        } catch (\Com\Tecnick\Pdf\Font\Exception) {
            $fontname = $fontkey;
        }

        $defaultDir = $this->rtl ? 'rtl' : 'ltr';

        // CSS declarations are parsed into canonical engine fields
        // (for example: color -> fgcolor, direction -> dir, text-align -> align).
        // Aural properties (azimuth, speak, speak-header, volume) are ignored.

        return [
            'align' => '',
            'attribute' => [],
            //'azimuth' => '', // unsupported - incompatible
            'bgcolor' => '',
            'block' => false,
            'caption-side' => 'top',
            'border-collapse' => 'separate',
            'border-spacing' => ['H' => 0.0, 'V' => 0.0],
            'border' => [],
            'clip' => false,
            'clear' => 'none',
            //'color' => '', // mapped to fgcolor
            'cols' => 0,
            'content' => '',
            'cssdata' => [],
            'csssel' => [],
            //'cursor' => '', // unsupported - incompatible
            'dir' => $defaultDir,
            //'direction' => '', // mapped to dir
            'display' => 'inline',
            'elkey' => 0,
            'empty-cells' => 'show',
            'fgcolor' => 'black',
            'fill' => true,
            //'font' => '', // mapped via font-family/font-size/font-style/font-weight/line-height/font-stretch
            //'font-family' => '', // mapped to fontname
            //'font-size' => $font['size'], // mapped to fontsize
            'font-size-adjust' => 'none',
            'font-stretch' => $fontstretch,
            //'font-style' => $font['style'], // mapped to fontstyle
            'font-variant' => 'normal',
            //'font-weight' => '', // mapped to fontstyle (B flag)
            'fontname' => $fontname,
            'fontsize' => $fontsize,
            'fontstyle' => $fontstyle,
            'height' => 0.0,
            'hide' => false,
            'letter-spacing' => $fontspacing,
            'line-height' => 1.0,
            //'list-style' => '', // mapped to listtype/list-style-position/list-style-image
            'list-style-image' => '',
            'list-style-position' => 'outside',
            //'list-style-type' => '', // mapped to listtype
            'listtype' => '',
            'listtypeset' => false,
            'float' => 'none',
            'margin' => ['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0],
            'opening' => false,
            'orphans' => 2,
            'padding' => ['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0],
            'page' => 'auto',
            //'page-break-inside' => '', // mapped to attribute["nobr"]
            'parent' => 0,
            'position' => 'static',
            'quotes' => 'auto',
            'rows' => 0,
            'self' => false,
            //'speak' => '', // unsupported - incompatible
            //'speak-header' => '', // unsupported - incompatible
            'stroke' => 0.0,
            'strokecolor' => 'black',
            'table-layout' => 'auto',
            'style' => [],
            'tag' => false,
            //'text-align' => '', // mapped to align
            'text-indent' => 0.0,
            'text-indent-each-line' => false,
            'text-transform' => '',
            'thead' => '',
            'trids' => [],
            'valign' => 'top',
            'value' => '',
            //'volume' => '', // unsupported - incompatible
            'white-space' => 'normal',
            'widows' => 2,
            'word-spacing' => 0.0,
            'width' => 0.0,
            'x' => 0.0,
            'y' => 0.0,
        ];
    }

    /**
     * Parse and returs the HTML DOM array,
     *
     * @param string $html HTML code to parse.
     *
     * @return array<int, THTMLDOMNode> HTML DOM Array
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    protected function getHTMLDOM(string $html): array
    {
        $css = [];
        // Table captions and repeated headers are re-parsed as standalone
        // fragments carrying the resolved CSS map: they are already inside the
        // document body, so the implicit body element must not be added again.
        $nested = \str_contains($html, '<cssarray>');
        $rawCss = $this->getCSSArrayFromHTML($html);
        foreach ($rawCss as $selector => $declaration) {
            $css[$selector] = $declaration;
        }

        // create a custom tag to contain the encoded CSS data array (used for table captions and headers).
        $jcss = \json_encode($css);
        $cssarray = '';
        if ($jcss !== false) {
            $cssarray = '<cssarray>' . \htmlentities($jcss) . '</cssarray>';
        }

        $html = $this->sanitizeHTML($html);
        if (!$nested) {
            $html = $this->addHTMLImplicitBody($html);
        }

        $rootNode = $this->getHTMLRootProperties();
        /** @var array<int, THTMLDOMNode> $dom */
        $dom = [0 => $rootNode];
        $prevChildKeys = $this->htmlDOMChildKeys;
        $prevBorderStyles = $this->htmlDOMBorderStyles;
        $this->htmlDOMChildKeys = [];
        $this->htmlDOMBorderStyles = [];

        try {
            /** @var array<int> $level */
            $level = [0];

            $elm = \preg_split(self::HTML_TAG_PATTERN, $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
            if ($elm === false) {
                return $dom;
            }

            if (\stripos($html, '<tcpdf') !== false) {
                $elm = $this->expandHTMLTcpdfObjectTags($elm);
            }

            $maxel = \count($elm);
            $elkey = 0;
            $key = 1;
            $sharedArrays = $this->newHTMLDOMSharedArrays();
            $inthead = false;

            while ($elkey < $maxel) {
                $element = $elm[$elkey] ?? '';
                $parent = \intval(\end($level));
                if (!isset($dom[$parent])) {
                    $parent = 0;
                }
                $parentDir = ($this->getHTMLDOMNode($dom, $parent) ?? $rootNode)['dir'];

                // init new DOM element
                $node = $rootNode;
                $node['dir'] = $parentDir;
                $node['elkey'] = $elkey;
                $node['opening'] = false;
                $node['parent'] = $parent;
                $dom[$key] = $node;

                if (\preg_match(self::HTML_TAG_PATTERN, $element) === 1) {
                    $element = \substr($element, 1, -1);
                    $tag = [];
                    if (\preg_match('/[\/]?([a-zA-Z0-9]*)/', $element, $tag) !== 1) {
                        continue;
                    }
                    $tagname = isset($tag[1]) ? \strtolower($tag[1]) : '';
                    if ($tagname === 'thead') {
                        $inthead = !\str_starts_with($element, '/');
                        ++$elkey;
                        continue;
                    }
                    $node['tag'] = true;
                    $node['value'] = $tagname;
                    $node['block'] = \in_array($tagname, self::HTML_BLOCK_TAGS, true);
                    $node['display'] = $node['block'] ? 'block' : 'inline';
                    $dom[$key] = $node;
                    if (\str_starts_with($element, '/')) { // closing tag
                        array_pop($level);

                        $this->processHTMLDOMClosingTag($dom, $elm, $key, $parent, $cssarray);
                        $this->slimHTMLDOMClosingNode($dom, $key);
                    } else { // opening or self-closing html tag
                        $this->processHTMLDOMOpeningTag($dom, $css, $level, $element, $key, $inthead);
                    }
                } else {
                    // content between tags (TEXT)
                    $this->processHTMLDOMText($dom, $element, $key, $parent);
                }

                $this->shareHTMLDOMNodeArrays($dom, $key, $sharedArrays);

                ++$elkey;
                ++$key;
            }

            if ($css !== [] && ($this->htmlAlwaysRecomputeCSS || $this->hasHTMLFinalTreeSelectors($css))) {
                $this->recomputeHTMLDOMCSSAgainstFinalTree($dom, $css);
            }

            $this->collapseHTMLDOMInlineSpaces($dom);
            $this->shareHTMLDOMArrays($dom);
            $this->setHTMLDOMClosingKeys($dom);
            $this->htmlDOMViewCache = [];

            return $dom;
        } finally {
            $this->htmlDOMChildKeys = $prevChildKeys;
            $this->htmlDOMBorderStyles = $prevBorderStyles;
        }
    }

    /**
     * Store in each opening tag node the key of its matching closing tag node.
     *
     * A closing tag matches the nearest unmatched opening tag with the same name
     * ('closekey'). The 'table' and 'tablehead' tags are also matched as one name
     * ('tableclosekey'). An unmatched opening tag stores its own key.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function setHTMLDOMClosingKeys(array &$dom): void
    {
        /** @var array<string, list<int>> $open */
        $open = [];
        /** @var list<int> $opentable */
        $opentable = [];
        /** @var array<int, int> $closekeys */
        $closekeys = [];
        /** @var array<int, int> $tablekeys */
        $tablekeys = [];
        $numel = \count($dom);
        for ($key = 0; $key < $numel; ++$key) {
            if (!isset($dom[$key]) || !$dom[$key]['tag'] || $dom[$key]['value'] === '') {
                continue;
            }

            $tag = $dom[$key]['value'];
            $istable = $tag === 'table' || $tag === 'tablehead';
            if ($dom[$key]['opening']) {
                $open[$tag][] = $key;
                $closekeys[$key] = $key;
                if ($istable) {
                    $opentable[] = $key;
                    $tablekeys[$key] = $key;
                }

                continue;
            }

            if (isset($open[$tag]) && $open[$tag] !== []) {
                $closekeys[\array_pop($open[$tag])] = $key;
            }

            if ($istable && $opentable !== []) {
                $tablekeys[\array_pop($opentable)] = $key;
            }
        }

        foreach ($closekeys as $start => $closekey) {
            if (isset($dom[$start]['slim'])) {
                continue;
            }

            $dom[$start]['closekey'] = $closekey;
            if (isset($tablekeys[$start])) {
                $dom[$start]['tableclosekey'] = $tablekeys[$start];
            }
        }
    }

    /**
     * Makes the DOM nodes with equal array values share one array, so that repeated
     * elements (for example the cells of a long table) do not keep a copy each.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function shareHTMLDOMArrays(array &$dom): void
    {
        $shared = $this->newHTMLDOMSharedArrays();
        foreach (\array_keys($dom) as $key) {
            $this->shareHTMLDOMNodeArrays($dom, $key, $shared);
        }
    }

    /**
     * Returns empty maps of shared DOM array values.
     *
     * @return THTMLSharedArrays
     */
    protected function newHTMLDOMSharedArrays(): array
    {
        return [
            'attribute' => [],
            'border' => [],
            'border-spacing' => [],
            'cssdata' => [],
            'csssel' => [],
            'margin' => [],
            'padding' => [],
            'style' => [],
        ];
    }

    /**
     * Makes the array values of a DOM node share the array of an equal value seen
     * before, recorded in the given maps.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param THTMLSharedArrays $shared Shared values by property and serialized value.
     */
    protected function shareHTMLDOMNodeArrays(array &$dom, int $key, array &$shared): void
    {
        if (isset($dom[$key]['slim'])) {
            return;
        }

        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $attribute = $this->getSharedHTMLDOMArray($node['attribute'], $shared['attribute']);
        $border = $this->getSharedHTMLDOMArray($node['border'], $shared['border']);
        $spacing = isset($node['border-spacing'])
            ? $this->getSharedHTMLDOMArray($node['border-spacing'], $shared['border-spacing'])
            : null;
        $cssdata = $this->getSharedHTMLDOMArray($node['cssdata'], $shared['cssdata']);
        $csssel = $this->getSharedHTMLDOMArray($node['csssel'], $shared['csssel']);
        $margin = $this->getSharedHTMLDOMArray($node['margin'], $shared['margin']);
        $padding = $this->getSharedHTMLDOMArray($node['padding'], $shared['padding']);
        $style = $this->getSharedHTMLDOMArray($node['style'], $shared['style']);
        unset($node);

        if ($attribute !== null) {
            $dom[$key]['attribute'] = $attribute;
        }

        if ($border !== null) {
            $dom[$key]['border'] = $border;
        }

        if ($spacing !== null) {
            $dom[$key]['border-spacing'] = $spacing;
        }

        if ($cssdata !== null) {
            $dom[$key]['cssdata'] = $cssdata;
        }

        if ($csssel !== null) {
            $dom[$key]['csssel'] = $csssel;
        }

        if ($margin !== null) {
            $dom[$key]['margin'] = $margin;
        }

        if ($padding !== null) {
            $dom[$key]['padding'] = $padding;
        }

        if ($style !== null) {
            $dom[$key]['style'] = $style;
        }
    }

    /**
     * Returns the recorded array equal to the given non-empty value, or null after
     * recording the value when no equal one is recorded.
     *
     * @template T of array<array-key, mixed>
     *
     * @param T $value
     * @param array<string, T> $pool Recorded values by serialized value.
     *
     * @return ?T
     */
    protected function getSharedHTMLDOMArray(array $value, array &$pool): ?array
    {
        if ($value === []) {
            return null;
        }

        $hash = \serialize($value);
        if (isset($pool[$hash])) {
            return $pool[$hash];
        }

        $pool[$hash] = $value;
        return null;
    }

    /**
     * Removes the collapsible spaces that follow another collapsible space in the
     * same inline formatting context, across inline element boundaries.
     * Blocks, atomic inline elements and preserved white space end the sequence.
     * Hidden nodes are skipped.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     */
    protected function collapseHTMLDOMInlineSpaces(array &$dom): void
    {
        $afterspace = false;
        foreach (\array_keys($dom) as $key) {
            $raw = $dom[$key] ?? null;
            if ($key === 0 || !\is_array($raw)) {
                continue;
            }

            if ($raw['tag']) {
                if ($raw['hide'] ?? false) {
                    continue;
                }

                // A closing tag ends the box of the element opened by its parent node.
                $elm = $raw['opening'] ? null : $this->getHTMLDOMNode($dom, $raw['parent']);
                $elm ??= $this->getHTMLDOMNode($dom, $key);
                if ($elm === null || $elm['hide']) {
                    continue;
                }

                if (
                    $elm['block']
                    || $elm['display'] !== 'inline'
                    || \in_array($elm['value'], self::HTML_ATOMIC_INLINE_TAGS, true)
                ) {
                    $afterspace = false;
                }

                continue;
            }

            $node = $this->getHTMLDOMNode($dom, $key);
            if ($node === null || $node['hide']) {
                continue;
            }

            if (!\in_array(\strtolower(\trim($node['white-space'])), ['', 'normal', 'nowrap'], true)) {
                $afterspace = false;
                continue;
            }

            $value = $node['value'];
            if ($afterspace) {
                $value = \preg_replace('/^' . self::HTML_COLLAPSIBLE_SPACE . '+/u', '', $value) ?? $value;
                $dom[$key]['value'] = $value;
            }

            if ($value !== '') {
                $afterspace = \preg_match('/' . self::HTML_COLLAPSIBLE_SPACE . '$/u', $value) === 1;
            }
        }
    }

    /**
     * Returns true when a selector of the stylesheet depends on the content after the
     * element it applies to (following siblings or children), which the streaming DOM
     * pass cannot see.
     *
     * @param array<string, string> $css
     */
    protected function hasHTMLFinalTreeSelectors(array $css): bool
    {
        foreach (\array_keys($css) as $selector) {
            if (AsciiPattern::matchFolded(self::HTML_FINAL_TREE_PSEUDO_PATTERN, $selector) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Recompute selector matching against the fully built DOM tree.
     *
     * Structural pseudo-classes (for example :last-child) require complete
     * sibling sets and can be mis-evaluated during streaming DOM construction.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, string> $css
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    protected function recomputeHTMLDOMCSSAgainstFinalTree(array &$dom, array $css): void
    {
        $defaults = $this->getHTMLDOMNode($dom, 0);
        if ($defaults === null) {
            return;
        }

        $shared = $this->newHTMLDOMSharedArrays();

        $domLen = \count($dom);

        // The streaming DOM pass serializes table header rows into each table
        // node's 'thead' slot for replay on continuation pages. The re-cascade
        // below clears that slot without rebuilding it, so snapshot the stored
        // headers here and restore them afterwards.
        $savedThead = [];
        for ($key = 1; $key < $domLen; ++$key) {
            if (isset($dom[$key]['slim'])) {
                continue;
            }

            $node = $this->getHTMLDOMNode($dom, $key);
            if ($node === null || $node['value'] !== 'table' || $node['thead'] === '') {
                continue;
            }

            $savedThead[$key] = $node['thead'];
        }

        for ($key = 1; $key < $domLen; ++$key) {
            if (!\is_array($dom[$key] ?? null)) {
                continue;
            }

            if (isset($dom[$key]['slim'])) {
                $this->recomputeHTMLDOMSlimNode($dom, $key);
                continue;
            }

            $node = &$dom[$key];

            foreach ($defaults as $prop => $defaultValue) {
                if (!\in_array($prop, self::HTML_INHERITED_PROPERTIES, true) || !\array_key_exists($prop, $node)) {
                    continue;
                }

                $node[$prop] = $defaultValue;
            }

            $node['border'] = $defaults['border'];
            unset($node);

            $elm = $this->getHTMLDOMNode($dom, $key);
            if ($elm === null) {
                continue;
            }

            $parentkey = $elm['parent'];
            if ($elm['tag'] && !$elm['opening']) {
                $this->recomputeHTMLDOMClosingNode($dom, $key, $parentkey);
                continue;
            }

            $this->inheritHTMLProperties($dom, $key, $parentkey);

            if (!$elm['tag']) {
                continue;
            }

            // Structural pseudo-classes (e.g. :empty) can mis-match during
            // streaming DOM construction, before children are parsed. Reset the
            // non-inherited style-derived geometry so the final-tree cascade
            // re-derives it below.
            if (!\is_array($dom[$key] ?? null)) {
                continue;
            }

            $node = &$dom[$key];
            $node['style'] = $defaults['style'];
            $node['height'] = $defaults['height'];
            $node['width'] = $defaults['width'];

            $node['cssdata'] = [];
            $node['csssel'] = [];

            $attributes = [];
            foreach ($elm['attribute'] as $name => $value) {
                if (!\is_string($value)) {
                    continue;
                }

                $attributes[$name] = $value;
            }

            unset($attributes['pseudo-before-style']);
            unset($attributes['pseudo-after-style']);
            unset($attributes['pseudo-marker-style']);

            $rawInlineStyle = $attributes['data-tcpdf-inline-style'] ?? '';
            if ($rawInlineStyle !== '') {
                $attributes['style'] = $rawInlineStyle;
            } else {
                unset($attributes['style']);
            }

            $node['attribute'] = $attributes;
            unset($node);
            $this->getHTMLDOMCSSData($dom, $css, $key);

            $cssData = ($this->getHTMLDOMNode($dom, $key) ?? $elm)['cssdata'];
            if ($cssData !== [] && \is_array($dom[$key] ?? null)) {
                $node = &$dom[$key];
                $node['attribute']['style'] = $this->implodeCSSData($cssData);
                unset($node);
            }

            $this->parseHTMLStyleAttributes($dom, $key, $parentkey);
            $this->parseHTMLAttributes($dom, $key, $this->isHTMLNodeInsideThead($dom, $key));
            $this->shareHTMLDOMNodeArrays($dom, $key, $shared);
        }

        // Restore the serialized table headers cleared by the re-cascade above.
        foreach ($savedThead as $key => $thead) {
            if (!\is_array($dom[$key] ?? null)) {
                continue;
            }

            $dom[$key]['thead'] = $thead;
        }
    }

    /**
     * Applies the final-tree cascade to a full closing-tag node: it takes the style
     * of its grandparent and the direction and visibility of its element.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Closing-tag node key.
     * @param int $parentkey Key of the opening tag of the element.
     */
    protected function recomputeHTMLDOMClosingNode(array &$dom, int $key, int $parentkey): void
    {
        $parent = $this->getHTMLDOMNode($dom, $parentkey);
        if ($parent === null) {
            $this->inheritHTMLProperties($dom, $key, $parentkey);
            return;
        }

        $this->inheritHTMLProperties($dom, $key, $parent['parent']);
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $dom[$key]['dir'] = $parent['dir'];
        $dom[$key]['hide'] = $parent['hide'];
    }

    /**
     * Applies the final-tree cascade to a slim DOM node: a closing tag takes the
     * style of its grandparent, the style that applies after the element.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Slim node key.
     */
    protected function recomputeHTMLDOMSlimNode(array &$dom, int $key): void
    {
        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null || !$node['tag']) {
            return;
        }

        $parent = $this->getHTMLDOMNode($dom, $node['parent']);
        if ($parent === null) {
            return;
        }

        $dom[$key]['stylesrc'] = $parent['parent'];
        $dom[$key]['dir'] = $parent['dir'];
        $dom[$key]['hide'] = $parent['hide'];
    }

    /**
     * Returns true when the specified node is inside a THEAD section.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function isHTMLNodeInsideThead(array &$dom, int $key): bool
    {
        if (!isset($dom[$key])) {
            return false;
        }

        $node = $key;
        while ($node > 0) {
            $elm = $this->getHTMLDOMNode($dom, $node);
            if ($elm === null) {
                break;
            }

            // The <thead> wrapper is never materialized as a DOM node: its rows
            // carry thead === 'true' from the streaming pass. Match on that
            // marker, on the row itself or on an ancestor row.
            if ($elm['value'] === 'tr' && $elm['thead'] === 'true') {
                return true;
            }

            if ($elm['tag'] && $elm['opening'] && $elm['value'] === 'thead') {
                return true;
            }

            $next = $elm['parent'];
            if ($next === $node) {
                break;
            }

            $node = $next;
        }

        return false;
    }

    /**
     * Process the content between tags (text).
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param string $element Element data.
     * @param int $key Current element ID.
     * @param int $parent ID of the parent element.
     *
     * @return void
     */
    protected function processHTMLDOMText(array &$dom, string $element, int $key, int $parent): void
    {
        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        if (!$this->htmlSlimDOM) {
            $this->inheritHTMLProperties($dom, $key, $parent);
        }

        $encoding = $this->encoding;

        $parentNode = $this->getHTMLDOMNode($dom, $parent);
        $transform = $parentNode['text-transform'] ?? '';

        if ($transform !== '') {
            $transformMode = self::HTML_TEXT_TRANSFORM[$transform] ?? null;
            if ($transformMode !== null) {
                $element = \mb_convert_case($element, $transformMode, $encoding);
            }
            $element = \str_ireplace('&nbsp;', '&nbsp;', $element);
        }

        $decoded = \html_entity_decode($element, ENT_QUOTES, $encoding);
        $decoded = \str_replace(self::HTML_KEPT_SPACE, ' ', $decoded);
        $value = \stripslashes($decoded);
        if (!$this->htmlSlimDOM) {
            $dom[$key]['value'] = $value;
            return;
        }

        $dom[$key] = [
            'slim' => true,
            'tag' => false,
            'opening' => false,
            'value' => $value,
            'parent' => $parent,
            'elkey' => $node['elkey'],
        ];
    }

    /**
     * Replaces a processed closing-tag node with a slim node that takes the
     * inherited properties of its grandparent.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Closing-tag node key.
     */
    protected function slimHTMLDOMClosingNode(array &$dom, int $key): void
    {
        if (!$this->htmlSlimDOM || isset($dom[$key]['slim'])) {
            return;
        }

        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $parent = $this->getHTMLDOMNode($dom, $node['parent']);
        if ($parent === null) {
            return;
        }

        $dom[$key] = [
            'slim' => true,
            'tag' => $node['tag'],
            'opening' => false,
            'value' => $node['value'],
            'parent' => $node['parent'],
            'elkey' => $node['elkey'],
            'stylesrc' => $parent['parent'],
            'dir' => $node['dir'],
            'hide' => $node['hide'],
            'block' => $node['block'],
            'display' => $node['display'],
            'margin' => $node['margin'],
            'padding' => $node['padding'],
        ];
    }

    /**
     * Returns a DOM node with all its properties. A slim node (text or closing tag)
     * takes the root properties, the inherited properties of its style source (the
     * 'stylesrc' key, or else the parent) and the keys stored on it.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key DOM node key.
     *
     * @return ?THTMLAttrib
     */
    protected function getHTMLDOMNode(array $dom, int $key): ?array
    {
        $node = $dom[$key] ?? null;
        if (!\is_array($node)) {
            return null;
        }

        if (!isset($node['slim'])) {
            /** @var THTMLAttrib $node */
            return $node;
        }

        /** @var THTMLAttrib $root */
        $root = $dom[0] ?? $this->getHTMLRootProperties();
        $source = $dom[$node['stylesrc'] ?? $node['parent']] ?? $root;
        $cache = $this->htmlDOMViewCache[$key] ?? null;
        if ($cache !== null && $cache['node'] === $node && $cache['source'] === $source && $cache['root'] === $root) {
            return $cache['view'];
        }

        if (self::$htmlInheritedKeys === []) {
            self::$htmlInheritedKeys = \array_fill_keys(self::HTML_INHERITED_PROPERTIES, true);
        }

        $view = \array_replace(
            $root,
            \array_intersect_key($source, self::$htmlInheritedKeys, $root),
            \array_intersect_key($source, self::HTML_LINE_HEIGHT_EXTRA_KEYS),
            \array_diff_key($node, self::HTML_SLIM_ONLY_KEYS),
        );

        /** @var THTMLAttrib $view */
        if (\count($this->htmlDOMViewCache) >= self::HTML_DOM_VIEW_CACHE_SIZE) {
            unset($this->htmlDOMViewCache[\array_key_first($this->htmlDOMViewCache)]);
        }

        $this->htmlDOMViewCache[$key] = ['node' => $node, 'source' => $source, 'root' => $root, 'view' => $view];

        return $view;
    }

    /**
     * Inherit HTML properties from a parent element.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key ID of the current HTML element.
     * @param int $parent ID of the parent element from which to inherit properties.
     *
     * @return void
     */
    protected function inheritHTMLProperties(array &$dom, int $key, int $parent): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $defaults = $dom[0] ?? [];
        $parentNode = $dom[$parent] ?? [];

        $node = &$dom[$key];
        foreach (self::HTML_INHERITED_PROPERTIES as $prop) {
            if (!\array_key_exists($prop, $parentNode) || !\array_key_exists($prop, $defaults)) {
                continue;
            }

            $defaultValue = $defaults[$prop];
            $parentValue = $parentNode[$prop];

            if (!isset($node[$prop]) || $node[$prop] === $defaultValue) {
                $node[$prop] = $parentValue;
            }
        }

        // Keep inherited absolute line-height when no explicit declaration is present.
        $nodeStyle = $node['style'] ?? [];
        $styleLineHeight = isset($nodeStyle['line-height']) && \is_string($nodeStyle['line-height'])
            ? $nodeStyle['line-height']
            : '';
        if ($styleLineHeight === '') {
            if (isset($parentNode['line-height-absolute'])) {
                $node['line-height-absolute'] = $parentNode['line-height-absolute'];
            } elseif (isset($node['line-height-absolute'])) {
                unset($node['line-height-absolute']);
            }

            if (isset($parentNode['line-height-font-size-basis'])) {
                $node['line-height-font-size-basis'] = $parentNode['line-height-font-size-basis'];
            } elseif (isset($node['line-height-font-size-basis'])) {
                unset($node['line-height-font-size-basis']);
            }
        }
    }

    /**
     * Process the HTML DOM closing tag.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param array<int, string> $elm Current element.
     * @param int $key Current element ID.
     * @param int $parent ID of the parent element.
     * @param string $cssarray.
     *
     * @return void
     */
    protected function processHTMLDOMClosingTag(array &$dom, array $elm, int $key, int $parent, string $cssarray): void
    {
        $parentNode = $this->getHTMLDOMNode($dom, $parent);
        if ($parentNode === null) {
            return;
        }

        $granparent = $parentNode['parent'];
        $tableparent = $granparent;
        while ($tableparent >= 0) {
            $tableNode = $this->getHTMLDOMNode($dom, $tableparent);
            if ($tableNode === null) {
                break;
            }

            $tableValue = $tableNode['value'];
            if (\in_array($tableValue, ['table', 'tablehead'], true)) {
                break;
            }

            $nextParent = $tableNode['parent'];
            if ($nextParent === $tableparent) {
                break;
            }

            $tableparent = $nextParent;
        }

        if (!isset($dom[$tableparent], $dom[$key])) {
            return;
        }

        $this->inheritHTMLProperties($dom, $key, $granparent);
        if (!isset($dom[$key], $dom[$parent], $dom[$tableparent])) {
            return;
        }

        $keyValue = $dom[$key]['value'];

        // Carry margin and padding from the opening tag so that closeHTMLBlock
        // can correctly apply bottom spacing (e.g. CSS margin-bottom, heading defaults).
        $node = &$dom[$key];
        if ($parentNode['margin'] !== []) {
            $node['margin'] = $parentNode['margin'];
        }
        if ($parentNode['padding'] !== []) {
            $node['padding'] = $parentNode['padding'];
        }
        unset($node);

        // set the number of columns in table tag
        $tableparentNode = $this->getHTMLDOMNode($dom, $tableparent);
        $tablenode = &$dom[$tableparent];
        if ($keyValue === 'tr' && ($tableparentNode === null || $tableparentNode['cols'] === 0)) {
            $tablenode['cols'] = $parentNode['cols'];
        }
        $content = '';
        if ($keyValue === 'td' || $keyValue === 'th') {
            for ($idx = $parent + 1; $idx < $key; ++$idx) {
                $elidx = $dom[$idx]['elkey'] ?? null;
                if ($elidx === null || !isset($elm[$elidx])) {
                    continue;
                }

                $content .= \stripslashes($elm[$elidx]);
            }
            $key = $idx;
            // The end tag of the cell makes the content of a closed cell non-empty.
            $content .= $elm[$dom[$key]['elkey'] ?? -1] ?? '';
            // mark nested tables
            $content = \str_replace('<table', '<table nested="true"', $content);
            // remove thead sections from nested tables
            $content = \str_replace('<thead>', '', $content);
            $content = \str_replace('</thead>', '', $content);
        }

        $parentref = &$dom[$parent];
        $parentref['content'] = $content;
        // store header rows on a new table
        if ($keyValue === 'tr' && $parentNode['thead'] !== '') {
            if ($tableparentNode === null || $tableparentNode['thead'] === '') {
                $tableelkey = $tableparentNode['elkey'] ?? null;

                $tablenode['thead'] =
                    $cssarray . ($tableelkey !== null && isset($elm[$tableelkey]) ? $elm[$tableelkey] : '');
            }
            for ($idx = $parent; $idx <= $key; ++$idx) {
                $elidx = $dom[$idx]['elkey'] ?? null;
                if ($elidx === null) {
                    continue;
                }

                $elhtml = $elm[$elidx] ?? null;
                if ($elhtml === null) {
                    continue;
                }

                $tablenode['thead'] = ($tablenode['thead'] ?? '') . $elhtml;
            }
            // header elements must be always contained in a single page

            $parentref['attribute']['nobr'] = 'true';
        }
        if ($keyValue === 'table' && $parentNode['thead'] !== '') {
            // remove the nobr attributes from the table header

            $parentref['thead'] = \str_replace(' nobr="true"', '', $parentref['thead'] ?? '');

            $parentref['thead'] .= '</tablehead>';
        }
        unset($parentref);

        if ($keyValue === 'caption' && $tableparent > 0) {
            $captionSide = $parentNode['caption-side'] !== '' ? \strtolower(\trim($parentNode['caption-side'])) : 'top';
            $captionhtml = $cssarray;
            for ($idx = $parent; $idx <= $key; ++$idx) {
                // Suppress in-flow rendering of the full caption subtree; it
                // will be replayed deterministically at table open/close.
                if (!isset($dom[$idx])) {
                    continue;
                }

                // A slim text node takes 'hide' from its parent.
                if (!isset($dom[$idx]['slim']) || $dom[$idx]['tag']) {
                    $hidden = &$dom[$idx];
                    $hidden['hide'] = true;
                    unset($hidden);
                }

                $elkey = $dom[$idx]['elkey'];
                if (isset($elm[$elkey])) {
                    $captionhtml .= $elm[$elkey];
                }
            }

            if ($captionSide === 'bottom') {
                $tablenode['caption-bottom-html'] = $captionhtml;
            } else {
                $tablenode['caption-top-html'] = $captionhtml;
            }
        }
        unset($tablenode);
    }

    /**
     * Parse the attributes of a tag (the tag text without the angle brackets).
     *
     * Values may be quoted or unquoted; valueless boolean attributes (e.g. readonly,
     * required, disabled) are set to "true". Character references are decoded in
     * every value except href, which is decoded when the link annotation is written.
     *
     * @param string $element Tag text without the angle brackets.
     * @param string $tagname Lowercase tag name (not parsed as an attribute).
     *
     * @return array<string, string>
     */
    protected function parseHTMLTagAttributeValues(string $element, string $tagname): array
    {
        $attributes = [];
        $attr_array = [];
        \preg_match_all(
            '/([a-zA-Z_:][a-zA-Z0-9_:\-\.]*)[\t\n\x0B\f\r ]*(?:=[\t\n\x0B\f\r ]*(?:"([^"]*)"|\'([^\']*)\'|([^\t\n\x0B\f\r "\'`=<>]+)))?/',
            $element,
            $attr_array,
            PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL,
        );
        foreach ($attr_array as $attrm) {
            $name = isset($attrm[1]) ? \strtolower($attrm[1]) : '';
            if ($name === '' || $tagname !== '' && $name === $tagname) {
                continue;
            }

            // An unmatched value group is null, so an empty quoted value stays empty.
            $value = $attrm[2] ?? $attrm[3] ?? $attrm[4] ?? 'true';
            if ($name !== 'href') {
                $value = \html_entity_decode($value, ENT_QUOTES, $this->encoding);
            }

            $attributes[$name] = $value;
        }

        return $attributes;
    }

    /**
     * Process HTML DOM Opening Tag.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, string> $css
     * @param array<int> $level
     * @param string $element
     * @param int $key
     * @param bool $thead
     *
     * @return void
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    protected function processHTMLDOMOpeningTag(
        array &$dom,
        array $css,
        array &$level,
        string $element,
        int $key,
        bool $thead,
    ): void {
        $dom[$key]['opening'] = true;
        if ($this->htmlDOMChildKeys !== null) {
            $this->htmlDOMChildKeys[$dom[$key]['parent']][] = $key;
        }

        $dom[$key]['self'] =
            \substr($element, -1, 1) === '/' || \in_array($dom[$key]['value'], self::HTML_SELF_CLOSING_TAGS, true);
        if (!$dom[$key]['self']) {
            \array_push($level, $key);
        }
        $parentkey = 0;
        if ($key > 0) {
            $parentkey = (int) $dom[$key]['parent'];

            $this->inheritHTMLProperties($dom, $key, $parentkey);
        }

        $dom[$key]['attribute'] = [];
        $tagname = $dom[$key]['value'];
        foreach ($this->parseHTMLTagAttributeValues($element, $tagname) as $name => $value) {
            $dom[$key]['attribute'][$name] = $value;
        }

        // Keep the author-provided inline style separate from merged CSS so
        // selector recomputation against the final DOM can remain idempotent.
        if (!isset($dom[$key]['attribute']['data-tcpdf-inline-style'])) {
            $dom[$key]['attribute']['data-tcpdf-inline-style'] = isset($dom[$key]['attribute']['style'])
                ? $dom[$key]['attribute']['style']
                : '';
        }

        if ($css !== []) {
            // merge CSS style to current style
            $this->getHTMLDOMCSSData($dom, $css, $key);
            if (isset($dom[$key]['cssdata']) && $dom[$key]['cssdata'] !== []) {
                $dom[$key]['attribute']['style'] = $this->implodeCSSData($dom[$key]['cssdata']);
            }
        }
        $this->parseHTMLStyleAttributes($dom, $key, $parentkey);
        $this->parseHTMLAttributes($dom, $key, $thead);
    }

    /**
     * Returns the styles array that apply for the selected HTML tag.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, string> $css
     * @param int $key Key of the current HTML tag.
     */
    public function getHTMLDOMCSSData(array &$dom, array $css, int $key): void
    {
        /** @var array<TCSSData> $ret */
        $ret = [];
        /** @var array<TCSSData> $pseudobefore */
        $pseudobefore = [];
        /** @var array<TCSSData> $pseudoafter */
        $pseudoafter = [];
        /** @var array<TCSSData> $pseudomarker */
        $pseudomarker = [];
        /** @var array<string> $selectors */
        $selectors = [];

        $parentkey = -1;
        if (isset($dom[$key]['parent'])) {
            $parentkey = (int) $dom[$key]['parent'];
        }

        // get all styles that apply, checking only the rules that can match the tag,
        // classes and id of the element, in stylesheet order
        $index = $this->getHTMLCSSRuleIndex($css);
        foreach ($this->getHTMLCSSCandidateRules($dom, $key, $index['buckets']) as $ruleidx) {
            $rule = $index['rules'][$ruleidx] ?? null;
            if ($rule === null || !$this->isValidCSSSelectorForTag($dom, $key, $rule['match'])) {
                continue;
            }

            $entry = [
                'k' => $rule['k'],
                's' => $rule['s'],
                'c' => $rule['c'],
            ];
            if ($rule['pseudo'] === '') {
                $ret[] = $entry;
                $selectors[] = $rule['k'];
            } elseif ($rule['pseudo'] === 'before') {
                $pseudobefore[] = $entry;
            } elseif ($rule['pseudo'] === 'after') {
                $pseudoafter[] = $entry;
            } elseif (($dom[$key]['value'] ?? '') === 'li') {
                // Only apply marker styles to li elements
                $pseudomarker[] = $entry;
            }
        }

        $inlineStyle = '';
        if (
            isset($dom[$key]['attribute'])
            && $dom[$key]['attribute'] !== []
            && isset($dom[$key]['attribute']['data-tcpdf-inline-style'])
        ) {
            $inlineStyle = $dom[$key]['attribute']['data-tcpdf-inline-style'];
        } elseif (
            isset($dom[$key]['attribute'])
            && $dom[$key]['attribute'] !== []
            && isset($dom[$key]['attribute']['style'])
        ) {
            $inlineStyle = $dom[$key]['attribute']['style'];
        }

        if ($inlineStyle !== '') {
            // attach inline style (latest properties have high priority)
            // Use maximum source order for inline styles to ensure they override stylesheet rules
            $ret[] = [
                'k' => '',
                's' => (string) \Com\Tecnick\Pdf\CSS\CascadeContext::getInlineStyleSourceOrder(),
                'c' => $inlineStyle,
            ];
        }
        // order the css array to account for specificity
        $cssordered = [];
        foreach ($ret as $idx => $val) {
            // If specificity already contains source order (new format with underscore),
            // use it directly; otherwise append the per-element index for backward compatibility
            if (\str_contains($val['s'], '_')) {
                // New format: specificity is already a sort key
                $skey = $val['s'];
            } else {
                // Backward compatibility: append per-element index
                $skey = \sprintf('%s_%04d', $val['s'], $idx);
            }
            $cssordered[$skey] = $val;
        }

        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];
        if ($selectors !== []) {
            $node['csssel'] = $selectors;
        }
        if ($cssordered !== []) {
            // sort selectors alphabetically to account for specificity
            \ksort($cssordered, SORT_STRING);
            $node['cssdata'] = $cssordered;
        }

        if ($pseudobefore !== []) {
            $beforeordered = [];
            foreach ($pseudobefore as $idx => $val) {
                $beforeordered[\sprintf('%s_%04d', $val['s'], $idx)] = $val;
            }
            \ksort($beforeordered, SORT_STRING);

            $attributes = $node['attribute'] ?? [];
            $attributes['pseudo-before-style'] = $this->implodeCSSData($beforeordered);
            $node['attribute'] = $attributes;
        }

        if ($pseudoafter !== []) {
            $afterordered = [];
            foreach ($pseudoafter as $idx => $val) {
                $afterordered[\sprintf('%s_%04d', $val['s'], $idx)] = $val;
            }
            \ksort($afterordered, SORT_STRING);

            $attributes = $node['attribute'] ?? [];
            $attributes['pseudo-after-style'] = $this->implodeCSSData($afterordered);
            $node['attribute'] = $attributes;
        }

        if ($pseudomarker !== []) {
            $markerordered = [];
            foreach ($pseudomarker as $idx => $val) {
                $markerordered[\sprintf('%s_%04d', $val['s'], $idx)] = $val;
            }
            \ksort($markerordered, SORT_STRING);
            // Filter marker styles to only supported properties
            $mergedMarkerstyles = $this->implodeCSSData($markerordered);
            $parsedMarkerstyles = $this->parseHTMLStyleDeclarationMap($mergedMarkerstyles);
            $filtered = $this->filterHTMLMarkerStyles($parsedMarkerstyles);
            if ($filtered !== []) {
                $attributes = $node['attribute'] ?? [];
                $attributes['pseudo-marker-style'] = $filtered;
                $node['attribute'] = $attributes;
            }
        }
    }

    /**
     * Returns the rules of a stylesheet and the keys of the rules grouped by the class,
     * id or tag an element needs to match them ('c:', 'i:' and 't:' prefixes; '*' for
     * the rules that every element can match). The index of the last stylesheet is
     * kept.
     *
     * @param array<string, string> $css
     *
     * @return THTMLCSSRuleIndex
     */
    protected function getHTMLCSSRuleIndex(array $css): array
    {
        if ($this->htmlCSSRuleIndex !== null && $this->htmlCSSRuleIndex['css'] === $css) {
            return $this->htmlCSSRuleIndex;
        }

        $rules = [];
        $buckets = [];
        foreach ($css as $selector => $style) {
            $pos = \strpos($selector, ' ');
            if ($pos === false) {
                continue;
            }

            $specificity = \substr($selector, 0, $pos);
            $selector = \substr($selector, $pos);
            $match = $selector;
            $pseudo = '';
            $pseudomatch = [];
            if (
                AsciiPattern::matchFolded('/^(.*)::(before|after|marker)[\t\n\x0B\f\r ]*$/', $selector, $pseudomatch)
                === 1
            ) {
                $match = isset($pseudomatch[1]) ? \trim($pseudomatch[1]) : '';
                $pseudo = isset($pseudomatch[2]) ? \strtolower($pseudomatch[2]) : '';
                if ($match === '') {
                    continue;
                }
            }

            $buckets[$this->getHTMLCSSRuleBucket($match)][] = \count($rules);
            $rules[] = ['k' => $selector, 's' => $specificity, 'c' => $style, 'match' => $match, 'pseudo' => $pseudo];
        }

        $this->htmlCSSRuleIndex = ['css' => $css, 'rules' => $rules, 'buckets' => $buckets];

        return $this->htmlCSSRuleIndex;
    }

    /**
     * Returns the bucket of a selector in the rule index: the first class or the id of
     * its last compound, else its tag name, else '*'. A selector whose last compound
     * cannot be parsed goes to '*'.
     */
    protected function getHTMLCSSRuleBucket(string $selector): string
    {
        $parsed = $this->parseHTMLSelectorLastCompound($selector);
        if ($parsed === null) {
            return '*';
        }

        $attrib = $parsed['attrib'];
        $tokens = [];
        $count = $attrib === '' ? 0 : \preg_match_all(self::HTML_SELECTOR_TOKEN_PATTERN, $attrib, $tokens);
        $tokenList = $count !== false && $count > 0 ? $tokens[0] ?? [] : [];
        if ($tokenList !== [] && \implode('', $tokenList) === $attrib) {
            $classname = '';
            $selectorid = '';
            foreach ($tokenList as $token) {
                if ($classname === '' && $token[0] === '.') {
                    $classname = \strtolower($this->decodeHTMLCSSIdentifier(\substr($token, 1)));
                } elseif ($selectorid === '' && $token[0] === '#') {
                    $selectorid = \strtolower($this->decodeHTMLCSSIdentifier(\substr($token, 1)));
                }
            }

            if ($classname !== '') {
                return 'c:' . $classname;
            }

            if ($selectorid !== '') {
                return 'i:' . $selectorid;
            }
        }

        return $parsed['tag'] === '*' ? '*' : 't:' . $parsed['tag'];
    }

    /**
     * Returns the keys of the rules an element can match, in stylesheet order.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, list<int>> $buckets Rule keys by bucket (see getHTMLCSSRuleIndex()).
     *
     * @return list<int>
     */
    protected function getHTMLCSSCandidateRules(array &$dom, int $key, array $buckets): array
    {
        $names = ['*', 't:' . \strtolower($dom[$key]['value'] ?? '')];
        $attr = $dom[$key]['attribute'] ?? [];
        if (isset($attr['id']) && \is_string($attr['id']) && $attr['id'] !== '') {
            $names[] = 'i:' . \strtolower($attr['id']);
        }

        if (isset($attr['class']) && \is_string($attr['class']) && $attr['class'] !== '') {
            foreach (\explode(' ', \strtolower($attr['class'])) as $classname) {
                $names[] = 'c:' . $classname;
            }
        }

        $candidates = [];
        foreach (\array_unique($names) as $name) {
            foreach ($buckets[$name] ?? [] as $ruleidx) {
                $candidates[$ruleidx] = true;
            }
        }

        \ksort($candidates);

        return \array_keys($candidates);
    }

    /**
     * Splits a CSS selector into its last compound selector and the part before it.
     * Results are kept in a bounded cache by selector string.
     *
     * @return ?array{selector: string, operator: string, tag: string, attrib: string, offset: int}
     *     The normalized selector, the combinator before the last compound, its tag
     *     name ('*' for any), its lowercase suffix (classes, id, attributes and
     *     pseudo-classes) and the length of the part before it; null when the
     *     selector has no compound.
     */
    protected function parseHTMLSelectorLastCompound(string $selector): ?array
    {
        if (\array_key_exists($selector, $this->htmlSelectorParseCache)) {
            return $this->htmlSelectorParseCache[$selector];
        }

        if (\count($this->htmlSelectorParseCache) >= self::HTML_SELECTOR_PARSE_CACHE_SIZE) {
            $this->htmlSelectorParseCache = [];
        }

        $parsed = null;
        $sel = \trim($selector);
        if ($sel !== '') {
            $sel = \preg_replace('/\\\\(?:\r\n|\r|\n|\f)/', '', $sel) ?? $sel;
            $sel = $this->escapeHTMLSelectorFunctionalOperators($sel);
            $sel = \preg_replace('/[\t\n\x0B\f\r ]*([>+~])[\t\n\x0B\f\r ]*/', '\\1', $sel) ?? '';
            $sel = ' ' . \ltrim($sel);
            $sel =
                \preg_replace('/([\>\+\~\t\n\x0B\f\r ]{1})([\.]{1})([^\>\+\~\t\n\x0B\f\r ]*)/s', '\\1*.\\3', $sel)
                ?? '';
            $sel =
                \preg_replace('/([\>\+\~\t\n\x0B\f\r ]{1})([\#]{1})([^\>\+\~\t\n\x0B\f\r ]*)/s', '\\1*#\\3', $sel)
                ?? '';
            $sel = \preg_replace('/([\>\+\~\t\n\x0B\f\r ]{1})(\[)/s', '\\1*\\2', $sel) ?? '';
            $matches = [];
            $count = \preg_match_all(
                '/([\>\+\~\s]{1})(\*|(?:\\\\.|[\p{L}\p{N}_-])+)([^\>\+\~\s]*)/su',
                $sel,
                $matches,
                PREG_PATTERN_ORDER,
            );
            if ($count !== false && $count > 0) {
                $operators = isset($matches[1]) ? $matches[1] : [];
                $lasttags = isset($matches[2]) ? $matches[2] : [];
                $attribs = isset($matches[3]) ? $matches[3] : [];
                $operator = \array_pop($operators) ?? '';
                $lasttagRaw = \array_pop($lasttags) ?? '';
                $attribRaw = \array_pop($attribs) ?? '';
                $attrib = $this->unescapeHTMLSelectorFunctionalOperators(\strtolower(\trim($attribRaw)));
                $parsed = [
                    'selector' => $sel,
                    'operator' => $operator,
                    'tag' => \strtolower($this->decodeHTMLCSSIdentifier(\trim($lasttagRaw))),
                    'attrib' => $attrib,
                    'offset' => \strlen($sel) - \strlen($operator . $lasttagRaw . $attribRaw),
                ];
            }
        }

        $this->htmlSelectorParseCache[$selector] = $parsed;

        return $parsed;
    }

    /**
     * Returns true if the CSS selector is valid for the selected HTML tag.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int $key key of the current HTML tag
     * @param string $selector CSS selector string
     *
     * @return bool True if the selector is valid, false otherwise
     */
    public function isValidCSSSelectorForTag(array &$dom, int $key, string $selector): bool
    {
        $ret = false;
        $parsed = $this->parseHTMLSelectorLastCompound($selector);
        if ($parsed === null) {
            return false;
        }

        $tag = \strtolower($dom[$key]['value'] ?? '');
        $operator = $parsed['operator'];
        $lasttag = $parsed['tag'];
        if ($lasttag !== '*' && $lasttag !== $tag) {
            return $ret;
        }
        $class = [];
        if (
            isset($dom[$key]['attribute']['class'])
            && \is_string($dom[$key]['attribute']['class'])
            && $dom[$key]['attribute']['class'] !== ''
        ) {
            $class = \explode(' ', \strtolower($dom[$key]['attribute']['class']));
        }
        $idattr = '';
        if (
            isset($dom[$key]['attribute']['id'])
            && \is_string($dom[$key]['attribute']['id'])
            && $dom[$key]['attribute']['id'] !== ''
        ) {
            $idattr = \strtolower($dom[$key]['attribute']['id']);
        }
        // the last element on selector is our tag or 'any tag'
        $attrib = $parsed['attrib'];
        $selector = $parsed['selector'];
        $offset = $parsed['offset'];
        if ($offset < 0) {
            return $ret;
        }
        if ($attrib === '') {
            $ret = true;
        } else {
            $ret = $this->matchesHTMLSelectorSuffix($dom, $key, $attrib, $class, $idattr);
        }

        if ($ret && $offset > 0) {
            $ret = false;
            // check remaining selector part
            $selector = \substr($selector, 0, $offset);
            $selector = $this->unescapeHTMLSelectorFunctionalOperators($selector);
            switch ($operator) {
                case ' ': // descendant of an element
                    while (true) {
                        $node = $this->getHTMLDOMNode($dom, $key);
                        if (!\is_array($node)) {
                            break;
                        }

                        $parent = $node['parent'];
                        if ($parent <= 0) {
                            break;
                        }

                        if ($this->isValidCSSSelectorForTag($dom, $parent, $selector)) {
                            $ret = true;
                            break;
                        } else {
                            $key = $parent;
                        }
                    }
                    break;
                case '>': // child of an element
                    $ret = $this->isValidCSSSelectorForTag($dom, $dom[$key]['parent'], $selector);
                    break;
                case '+': // immediately preceded by an element
                    $sibling = $this->getHTMLPreviousOpeningSibling($dom, $key);
                    if ($sibling !== null) {
                        $ret = $this->isValidCSSSelectorForTag($dom, $sibling, $selector);
                    }
                    break;
                case '~': // preceded by an element
                    $ret = false;
                    foreach ($this->getHTMLOpeningSiblingKeys($dom, $key) as $sibling) {
                        if ($sibling >= $key) {
                            continue;
                        }

                        if ($this->isValidCSSSelectorForTag($dom, $sibling, $selector)) {
                            $ret = true;
                            break;
                        }
                    }
                    break;
            }
        }

        return $ret;
    }

    /**
     * Match selector suffix (.class, #id, [attr], pseudo-class) for the current tag.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string> $class
     */
    protected function matchesHTMLSelectorSuffix(
        array &$dom,
        int $key,
        string $attrib,
        array $class,
        string $idattr,
    ): bool {
        $tokens = [];
        if (\preg_match_all(self::HTML_SELECTOR_TOKEN_PATTERN, $attrib, $tokens) === 0) {
            return false;
        }

        $tokenList = isset($tokens[0]) ? \array_values($tokens[0]) : [];
        if ($tokenList === []) {
            return false;
        }

        $suffix = \implode('', $tokenList);
        if ($suffix !== $attrib) {
            // The suffix contains unsupported or malformed fragments.
            return false;
        }

        foreach ($tokenList as $token) {
            if ($token[0] === '.') {
                $classname = \strtolower($this->decodeHTMLCSSIdentifier(\substr($token, 1)));
                if (!\in_array($classname, $class, true)) {
                    return false;
                }

                continue;
            }

            if ($token[0] === '#') {
                $selectorid = \strtolower($this->decodeHTMLCSSIdentifier(\substr($token, 1)));
                if ($selectorid !== $idattr) {
                    return false;
                }

                continue;
            }

            if ($token[0] === '[') {
                if (!$this->matchesHTMLSelectorAttribute($dom, $key, $token)) {
                    return false;
                }

                continue;
            }

            if ($token[0] === ':') {
                if (!$this->matchesHTMLPseudoClass($dom, $key, $token)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Match attribute selector token against current tag attributes.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function matchesHTMLSelectorAttribute(array &$dom, int $key, #[\SensitiveParameter] string $token): bool
    {
        $attrmatch = [];
        if (
            \preg_match(
                '/\[([^\t\n\x0B\f\r \~\^\$\*\|\]=]+)[\t\n\x0B\f\r ]*([\~\^\$\*\|\=]*)[\t\n\x0B\f\r ]*(?:"([^"]*)"|\'([^\']*)\'|([^\]]*))?\]/',
                $token,
                $attrmatch,
            ) === 0
        ) {
            return false;
        }

        $attrName = isset($attrmatch[1]) ? $attrmatch[1] : '';
        $att = \strtolower($this->decodeHTMLCSSIdentifier($attrName));
        $val = '';
        if (isset($attrmatch[3]) && $attrmatch[3] !== '') {
            $val = $attrmatch[3];
        } elseif (isset($attrmatch[4]) && $attrmatch[4] !== '') {
            $val = $attrmatch[4];
        } elseif (isset($attrmatch[5])) {
            $val = \trim($attrmatch[5]);
        }
        $val = $this->decodeHTMLCSSIdentifier($val);
        if (!isset($dom[$key]['attribute'][$att]) || $dom[$key]['attribute'][$att] === '') {
            return false;
        }

        $current = $dom[$key]['attribute'][$att];
        if (!\is_string($current)) {
            return false;
        }

        $qval = \preg_quote(\strtolower($val), '/');
        $dashPrefixed = AsciiPattern::matchFolded('/^' . $qval . '-/', $current) === 1;
        $operator = isset($attrmatch[2]) ? $attrmatch[2] : '';

        return match ($operator) {
            '=' => $current === $val,
            '~=' => \in_array($val, \explode(' ', $current), true),
            '^=' => $val === \substr($current, 0, \strlen($val)),
            '$=' => $val === \substr($current, -\strlen($val)),
            '*=' => \str_contains($current, $val),
            '|=' => $current === $val || $dashPrefixed,
            default => true,
        };
    }

    /**
     * Decode CSS escaped sequences inside selector identifiers.
     */
    protected function decodeHTMLCSSIdentifier(string $value): string
    {
        if ($value === '' || !\str_contains($value, '\\')) {
            return $value;
        }

        $value = \preg_replace('/\\\\(?:\r\n|\r|\n|\f)/', '', $value) ?? $value;

        return \preg_replace_callback(
            '/\\\\([0-9a-fA-F]{1,6}\s?|.)/u',
            static function (array $match): string {
                $esc = $match[1] ?? '';
                if (\preg_match('/^[0-9a-fA-F]{1,6}[\t\n\x0B\f\r ]?$/', $esc) === 1) {
                    $hex = \trim($esc);
                    $codepoint = (int) \hexdec($hex);
                    if ($codepoint <= 0 || $codepoint > 0x10_FFFF) {
                        return '';
                    }

                    $chr = \mb_chr($codepoint, 'UTF-8');
                    return $chr === false ? '' : $chr;
                }

                return $esc;
            },
            $value,
        ) ?? $value;
    }

    /**
     * Match pseudo-class token against current element.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function matchesHTMLPseudoClass(array &$dom, int $key, #[\SensitiveParameter] string $token): bool
    {
        if (\str_starts_with($token, '::')) {
            return false;
        }

        $pseudo = [];
        if (!\preg_match('/^:([A-Za-z-]+)(?:\(([^\)]*)\))?$/', $token, $pseudo)) {
            return false;
        }

        $name = isset($pseudo[1]) ? \strtolower($pseudo[1]) : '';
        $arg = isset($pseudo[2]) ? \trim($pseudo[2]) : '';
        $node = $this->getHTMLDOMNode($dom, $key);
        if (!\is_array($node)) {
            return false;
        }

        $parent = $node['parent'];
        $siblings = $this->getHTMLOpeningChildKeys($dom, $parent);

        $firstSibling = $siblings[0] ?? null;
        $lastSibling = null;
        if ($siblings !== []) {
            $lastIndex = \count($siblings) - 1;
            $lastSibling = $siblings[$lastIndex] ?? null;
        }

        return match ($name) {
            'first-child' => $firstSibling !== null && $firstSibling === $key,
            'last-child' => $lastSibling !== null && $lastSibling === $key,
            'nth-child' => $this->matchesHTMLPseudoNthChild($siblings, $key, $arg),
            'nth-last-child' => $this->matchesHTMLPseudoNthLastChild($siblings, $key, $arg),
            'only-child' => \count($siblings) === 1 && $firstSibling === $key,
            'first-of-type' => $this->matchesHTMLPseudoFirstOfType($dom, $siblings, $key),
            'last-of-type' => $this->matchesHTMLPseudoLastOfType($dom, $siblings, $key),
            'nth-of-type' => $this->matchesHTMLPseudoNthOfType($dom, $siblings, $key, $arg),
            'empty' => $this->matchesHTMLPseudoEmpty($dom, $key),
            'lang' => $this->matchesHTMLPseudoLang($dom, $key, $arg),
            'link' => $node['value'] === 'a'
            && (isset($node['attribute']['href']) && $node['attribute']['href'] !== ''),
            'visited' => $node['value'] === 'a'
            && (isset($node['attribute']['href']) && $node['attribute']['href'] !== ''),
            'hover', 'focus', 'active' => $this->isHTMLStaticInteractivePseudoTarget($dom, $key),
            'disabled' => $this->hasHTMLBooleanAttribute($dom, $key, 'disabled'),
            'enabled' => $this->isHTMLFormControlTag($dom, $key)
                && !$this->hasHTMLBooleanAttribute($dom, $key, 'disabled'),
            'checked' => $this->hasHTMLBooleanAttribute($dom, $key, 'checked')
                || $this->hasHTMLBooleanAttribute($dom, $key, 'selected') && $node['value'] === 'option',
            default => false,
        };
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function isHTMLStaticInteractivePseudoTarget(array &$dom, int $key): bool
    {
        if ($this->isHTMLFormControlTag($dom, $key)) {
            return true;
        }

        return (
            ($dom[$key]['value'] ?? '') === 'a'
            && (isset($dom[$key]['attribute']['href']) && $dom[$key]['attribute']['href'] !== '')
        );
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function isHTMLFormControlTag(array &$dom, int $key): bool
    {
        $tag = $dom[$key]['value'] ?? '';
        return \in_array($tag, ['input', 'button', 'select', 'textarea', 'option'], true);
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function hasHTMLBooleanAttribute(array &$dom, int $key, string $name): bool
    {
        $attr = $dom[$key]['attribute'] ?? null;
        if (!\is_array($attr) || !\array_key_exists($name, $attr)) {
            return false;
        }

        $attrValue = $attr[$name];
        if (!\is_string($attrValue)) {
            return false;
        }

        $raw = \strtolower(\trim($attrValue));
        if ($raw === '') {
            return true;
        }

        return !\in_array($raw, ['0', 'false', 'off', 'no'], true);
    }

    /**
     * Resolve the effective language for an element by traversing ancestors.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function getHTMLEffectiveLang(array &$dom, int $key): string
    {
        $current = $key;
        while (($node = $this->getHTMLDOMNode($dom, $current)) !== null) {
            $attr = $node['attribute'];
            $lang = $attr['lang'] ?? $attr['xml:lang'] ?? '';
            if (!\is_string($lang)) {
                $lang = '';
            }
            $lang = \strtolower(\trim($lang));
            if ($lang !== '') {
                return $lang;
            }
            $parent = $node['parent'];
            if ($parent === $current) {
                break;
            }
            $current = $parent;
        }

        return '';
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function matchesHTMLPseudoLang(array &$dom, int $key, string $arg): bool
    {
        $arg = \strtolower(\trim($arg, " \t\n\r\0\x0B\"'"));
        if ($arg === '') {
            return false;
        }

        $lang = $this->getHTMLEffectiveLang($dom, $key);
        if ($lang === '') {
            return false;
        }

        return $lang === $arg || \str_starts_with($lang, $arg . '-');
    }

    /**
     * @param array<int> $siblings
     */
    protected function matchesHTMLPseudoNthLastChild(array $siblings, int $key, string $arg): bool
    {
        $reversed = \array_reverse($siblings);
        return $this->matchesHTMLPseudoNthChild($reversed, $key, $arg);
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     * @param array<int> $siblings
     *
     * @return array<int>
     */
    protected function getHTMLSiblingKeysByTagName(array &$dom, array $siblings, int $key): array
    {
        $tag = $dom[$key]['value'] ?? '';
        if ($tag === '') {
            return [];
        }

        $matched = [];
        foreach ($siblings as $sibling) {
            if (($dom[$sibling]['value'] ?? '') !== $tag) {
                continue;
            }

            $matched[] = $sibling;
        }

        return $matched;
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     * @param array<int> $siblings
     */
    protected function matchesHTMLPseudoFirstOfType(array &$dom, array $siblings, int $key): bool
    {
        $typed = $this->getHTMLSiblingKeysByTagName($dom, $siblings, $key);
        $firstTyped = $typed[0] ?? null;
        return $firstTyped !== null && $firstTyped === $key;
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     * @param array<int> $siblings
     */
    protected function matchesHTMLPseudoLastOfType(array &$dom, array $siblings, int $key): bool
    {
        $typed = $this->getHTMLSiblingKeysByTagName($dom, $siblings, $key);
        if ($typed === []) {
            return false;
        }

        $lastIndex = \count($typed) - 1;
        $lastTyped = $typed[$lastIndex] ?? null;
        return $lastTyped !== null && $lastTyped === $key;
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     * @param array<int> $siblings
     */
    protected function matchesHTMLPseudoNthOfType(array &$dom, array $siblings, int $key, string $arg): bool
    {
        $typed = $this->getHTMLSiblingKeysByTagName($dom, $siblings, $key);
        return $this->matchesHTMLPseudoNthChild($typed, $key, $arg);
    }

    /**
     * @param array<int> $siblings
     */
    protected function matchesHTMLPseudoNthChild(array $siblings, int $key, string $arg): bool
    {
        if ($arg === '') {
            return false;
        }

        $arg = \strtolower(\str_replace(' ', '', $arg));
        if ($arg === '') {
            return false;
        }

        $index = \array_search($key, $siblings, true);
        if ($index === false || !\is_int($index)) {
            return false;
        }

        $position = $index + 1;
        if ($position < 1) {
            return false;
        }

        if ($arg === 'odd') {
            return ($position % 2) === 1;
        }

        if ($arg === 'even') {
            return ($position % 2) === 0;
        }

        if (\preg_match('/^\d+$/', $arg)) {
            $nth = (int) $arg;
            if ($nth < 1) {
                return false;
            }

            return $position === $nth;
        }

        $matches = [];
        if (!\preg_match('/^([+\-]?\d*)n([+\-]\d+)?$/', $arg, $matches)) {
            return false;
        }

        $acoef = $matches[1] ?? '';
        $boffset = $matches[2] ?? '0';

        if ($acoef === '' || $acoef === '+') {
            $factor = 1;
        } elseif ($acoef === '-') {
            $factor = -1;
        } else {
            $factor = (int) $acoef;
        }

        $offset = (int) $boffset;
        $delta = $position - $offset;

        if ($factor === 0) {
            return $position === $offset;
        }

        if ($factor > 0) {
            return $delta >= 0 && ($delta % $factor) === 0;
        }

        $absFactor = \abs($factor);
        return $delta <= 0 && (-$delta % $absFactor) === 0;
    }

    /**
     * Escape combinator characters inside pseudo-function arguments and
     * attribute selector values/operators.
     */
    protected function escapeHTMLSelectorFunctionalOperators(string $selector): string
    {
        $out = '';
        $parenDepth = 0;
        $attrDepth = 0;
        $len = \strlen($selector);

        for ($idx = 0; $idx < $len; ++$idx) {
            $char = $selector[$idx];

            if ($char === '[') {
                ++$attrDepth;
                $out .= $char;
                continue;
            }

            if ($char === ']' && $attrDepth > 0) {
                --$attrDepth;
                $out .= $char;
                continue;
            }

            if ($char === '(') {
                ++$parenDepth;
                $out .= $char;
                continue;
            }

            if ($char === ')' && $parenDepth > 0) {
                --$parenDepth;
                $out .= $char;
                continue;
            }

            if ($parenDepth > 0 || $attrDepth > 0) {
                $out .= match ($char) {
                    '+' => "\x1D",
                    '>' => "\x1E",
                    '~' => "\x1F",
                    default => $char,
                };
                continue;
            }

            $out .= $char;
        }

        return $out;
    }

    /**
     * Restore escaped combinator characters in pseudo-function arguments.
     */
    protected function unescapeHTMLSelectorFunctionalOperators(string $selector): string
    {
        return \strtr($selector, [
            "\x1D" => '+',
            "\x1E" => '>',
            "\x1F" => '~',
        ]);
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function matchesHTMLPseudoEmpty(array &$dom, int $key): bool
    {
        foreach ($dom as $idx => $node) {
            if ($idx === $key) {
                continue;
            }

            if ($node['parent'] !== $key) {
                continue;
            }

            if ($node['tag'] && $node['opening']) {
                return false;
            }

            if (!$node['tag'] && \trim($node['value']) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     *
     * @return array<int>
     */
    protected function getHTMLOpeningChildKeys(array &$dom, int $parent): array
    {
        if ($this->htmlDOMChildKeys !== null) {
            return $this->htmlDOMChildKeys[$parent] ?? [];
        }

        $children = [];
        foreach ($dom as $idx => $node) {
            if (!($node['parent'] === $parent && $node['tag'] && $node['opening'])) {
                continue;
            }

            $children[] = $idx;
        }

        return $children;
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     *
     * @return array<int>
     */
    protected function getHTMLOpeningSiblingKeys(array &$dom, int $key): array
    {
        $parent = $dom[$key]['parent'] ?? null;
        if (!\is_int($parent)) {
            return [];
        }

        return $this->getHTMLOpeningChildKeys($dom, $parent);
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function getHTMLPreviousOpeningSibling(array &$dom, int $key): ?int
    {
        $siblings = $this->getHTMLOpeningSiblingKeys($dom, $key);
        $prev = null;
        foreach ($siblings as $sibling) {
            if ($sibling >= $key) {
                break;
            }

            $prev = $sibling;
        }

        return $prev;
    }

    /**
     * Parse HTML DOM Style attributes.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int $key key of the current HTML tag.
     * @param int $parentkey Key of the parent element.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    public function parseHTMLStyleAttributes(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['attribute']['style']) || $dom[$key]['attribute']['style'] === '') {
            return;
        }

        if (!\is_string($dom[$key]['attribute']['style'])) {
            return;
        }

        $styles = $this->parseHTMLStyleDeclarationMap($dom[$key]['attribute']['style']);
        $styles = $this->dropHTMLStyleInvalidLengths($this->resolveHTMLStyleWideKeywords($styles));
        if ($styles === []) {
            return;
        }

        $dom[$key]['style'] = $styles;

        // Layout and list properties.
        $this->parseHTMLStyleDirectionProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleDisplayProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFloatProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleClearProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePositionProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFontShorthandProperty($dom, $key);
        $this->parseHTMLStyleFontFamilyProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleListStyleShorthandProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleListStyleTypeProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleListStylePositionProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleListStyleImageProperty($dom, $key, $parentkey);

        // Text flow and font metrics.
        $this->parseHTMLStyleTextTransformProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleWhiteSpaceProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleOverflowWrapProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleWordBreakProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFontSizeProperty($dom, $key, $parentkey);
        // Resolved after font-size: its font-relative units refer to the element font size.
        $this->parseHTMLStyleTextIndentProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFontSizeAdjustProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFontStretchProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleLetterSpacingProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleWordSpacingProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleLineHeightProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFontWeightProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFontStyleProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleFontVariantProperty($dom, $key, $parentkey);

        // Colors and text decoration.
        $this->parseHTMLStyleColorProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleBackgroundProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleTextDecorationProperty($dom, $key, $parentkey);

        // Dimensions and alignment.
        $this->parseHTMLStyleWidthProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleMinMaxWidthProperties($dom, $key);
        $this->parseHTMLStyleHeightProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleMinMaxHeightProperties($dom, $key);
        $this->parseHTMLStyleOverflowProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleTextAlignProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleVerticalAlignProperty($dom, $key, $parentkey);

        // Box model.
        $this->parseHTMLStylePaddingProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePaddingTopProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePaddingRightProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePaddingBottomProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePaddingLeftProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleMarginProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleMarginTopProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleMarginRightProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleMarginBottomProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleMarginLeftProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePositionOffsetProperties($dom, $key, $parentkey);

        // Borders and table border model.
        $this->parseHTMLStyleBorderProperties($dom, $key, $parentkey);
        $this->parseHTMLStyleCaptionSideProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleTableLayoutProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleEmptyCellsProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleBorderCollapseProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleBorderSpacingProperty($dom, $key, $parentkey);

        // Page break properties and modern break aliases.
        $this->parseHTMLStylePageBreakInsideProperty($dom, $key);
        $this->parseHTMLStyleBreakInsideAliasProperty($dom, $key);
        $this->parseHTMLStyleOrphansProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleWidowsProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePageProperty($dom, $key, $parentkey);
        $this->parseHTMLStyleQuotesProperty($dom, $key, $parentkey);
        $this->parseHTMLStylePageBreakBeforeProperty($dom, $key);
        $this->parseHTMLStyleBreakBeforeAliasProperty($dom, $key);
        $this->parseHTMLStylePageBreakAfterProperty($dom, $key);
        $this->parseHTMLStyleBreakAfterAliasProperty($dom, $key);
    }

    /**
     * Resolve the CSS-wide keywords of a declaration map.
     *
     * - `initial`: the value of HTML_STYLE_INITIAL_VALUE_MAP; a property without one is
     *   dropped, so the element keeps its default.
     * - `unset`: `inherit` for an inherited property, `initial` otherwise.
     * - `revert`, `revert-layer`: the declaration is dropped, so the element keeps the
     *   value of its tag defaults or of its parent.
     * - `inherit` is left to the property parsers.
     *
     * @param array<string, string> $styles
     *
     * @return array<string, string>
     */
    protected function resolveHTMLStyleWideKeywords(array $styles): array
    {
        if ($styles === []) {
            return [];
        }

        $resolved = $styles;
        if (isset($resolved['all']) && \trim(\strtolower($resolved['all'])) === 'initial') {
            foreach (self::HTML_STYLE_INITIAL_VALUE_MAP as $property => $default) {
                if (isset($resolved[$property])) {
                    continue;
                }

                $resolved[$property] = $default;
            }
            unset($resolved['all']);
        }

        foreach ($resolved as $property => $value) {
            $keyword = \trim(\strtolower($value));
            if ($keyword === 'unset') {
                $keyword = isset(self::HTML_STYLE_INHERITED_CSS_PROPERTIES[$property]) ? 'inherit' : 'initial';
                $resolved[$property] = $keyword;
            }

            if ($keyword === 'initial') {
                if (isset(self::HTML_STYLE_INITIAL_VALUE_MAP[$property])) {
                    $resolved[$property] = self::HTML_STYLE_INITIAL_VALUE_MAP[$property];
                } else {
                    unset($resolved[$property]);
                }
            } elseif ($keyword === 'revert' || $keyword === 'revert-layer') {
                unset($resolved[$property]);
            }
        }

        return $resolved;
    }

    /**
     * Split a CSS value into space separated tokens.
     *
     * A parenthesized group runs to the next ')' and is part of the token that
     * contains it. A '(' without a following ')' separates tokens.
     *
     * @param string $value CSS value.
     *
     * @return list<string>
     */
    protected function getHTMLStyleValueTokens(string $value): array
    {
        $tokens = [];
        $token = '';
        $len = \strlen($value);
        $pos = 0;
        $closepos = -1;
        while ($pos < $len) {
            $run = \strcspn($value, " \t\n\x0B\f\r(", $pos);
            if ($run > 0) {
                $token .= \substr($value, $pos, $run);
                $pos += $run;
                continue;
            }

            if ($value[$pos] === '(') {
                if ($closepos !== false && $closepos < $pos) {
                    $closepos = \strpos($value, ')', $pos);
                }

                if ($closepos !== false) {
                    $token .= \substr($value, $pos, $closepos - $pos + 1);
                    $pos = $closepos + 1;
                    continue;
                }
            }

            if ($token !== '') {
                $tokens[] = $token;
                $token = '';
            }

            ++$pos;
        }

        if ($token !== '') {
            $tokens[] = $token;
        }

        return $tokens;
    }

    /**
     * Drop the length declarations that hold a value the length parsers cannot read.
     *
     * Each space separated value must contain a digit or be a keyword the property
     * accepts (see HTML_STYLE_LENGTH_KEYWORDS); `inherit` is accepted by every property.
     * A parenthesized group such as calc(...) counts as one value. An invalid
     * declaration is ignored, as in CSS, and the element keeps its inherited or default
     * value.
     *
     * @param array<string, string> $styles
     *
     * @return array<string, string>
     */
    protected function dropHTMLStyleInvalidLengths(array $styles): array
    {
        foreach ($styles as $property => $value) {
            $rule = self::HTML_STYLE_LENGTH_KEYWORDS[$property] ?? null;
            if ($rule === null) {
                continue;
            }

            $value = \strtolower(\trim($value));
            if ($value === 'inherit') {
                continue;
            }

            $values = $this->getHTMLStyleValueTokens($value);
            $valid = $values !== [] && \count($values) <= $rule[1];
            foreach ($values as $token) {
                $valid = $valid && (\preg_match('/\d/', $token) === 1 || \in_array($token, $rule[0], true));
            }

            if (!$valid) {
                unset($styles[$property]);
            }
        }

        return $styles;
    }

    /**
     * Parse direction style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleDirectionProperty(array &$dom, int $key, int $parentkey): void
    {
        if (
            !\is_array($dom[$key] ?? null)
            || !isset($dom[$key]['style']['direction'])
            || $dom[$key]['style']['direction'] === ''
        ) {
            return;
        }

        $node = &$dom[$key];
        $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
        $direction = \strtolower(\trim($dom[$key]['style']['direction']));
        if ($direction === 'inherit') {
            if (\is_array($parentNode)) {
                $node['dir'] = $parentNode['dir'];
            }
        } elseif (\in_array($direction, ['ltr', 'rtl'], true)) {
            $node['dir'] = $direction;
        }
    }

    /**
     * Parse display style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleDisplayProperty(array &$dom, int $key, int $parentkey): void
    {
        if (
            !\is_array($dom[$key] ?? null)
            || !isset($dom[$key]['style']['display'])
            || $dom[$key]['style']['display'] === ''
        ) {
            return;
        }

        $node = &$dom[$key];
        $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
        $display = \strtolower(\trim($dom[$key]['style']['display']));
        if ($display === 'inherit') {
            if (\is_array($parentNode)) {
                $node['hide'] = $parentNode['hide'];
            }
            if (\is_array($parentNode) && $parentNode['display'] !== '') {
                $parentDisplay = \strtolower(\trim($parentNode['display']));
                if ($this->isSupportedHTMLDisplayValue($parentDisplay)) {
                    $node['display'] = $parentDisplay;
                    $node['block'] = $this->isHTMLDisplayBlockLike($parentDisplay);
                }
            }
            return;
        }

        if (!$this->isSupportedHTMLDisplayValue($display)) {
            return;
        }

        $node['display'] = $display;
        if ($display === 'none') {
            $node['hide'] = true;
        } else {
            $node['hide'] = false;
            $node['block'] = $this->isHTMLDisplayBlockLike($display);
        }
    }

    /**
     * Return true when the CSS display value is supported by the HTML renderer.
     *
     * @param string $display Normalized CSS display value.
     */
    protected function isSupportedHTMLDisplayValue(string $display): bool
    {
        return \in_array($display, self::HTML_SUPPORTED_DISPLAY_VALUES, true);
    }

    /**
     * Return true when the CSS display value produces a block-like box (not inline or none).
     *
     * @param string $display Normalized CSS display value.
     */
    protected function isHTMLDisplayBlockLike(string $display): bool
    {
        return !\in_array($display, ['inline', 'none'], true);
    }

    /**
     * Parse float style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleFloatProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['float']) || $dom[$key]['style']['float'] === '') {
            return;
        }

        $float = \strtolower(\trim($dom[$key]['style']['float']));
        if ($float === 'inherit') {
            if (isset($dom[$parentkey]['float']) && $dom[$parentkey]['float'] !== '') {
                $dom[$key]['float'] = $dom[$parentkey]['float'];
            } elseif (isset($dom[$parentkey]['style']['float']) && $dom[$parentkey]['style']['float'] !== '') {
                $parentFloat = \strtolower(\trim($dom[$parentkey]['style']['float']));
                if (\in_array($parentFloat, ['left', 'right', 'none'], true)) {
                    $dom[$key]['float'] = $parentFloat;
                }
            }

            return;
        }

        if (\in_array($float, ['left', 'right', 'none'], true)) {
            $dom[$key]['float'] = $float;
        }
    }

    /**
     * Parse clear style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleClearProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['clear']) || $dom[$key]['style']['clear'] === '') {
            return;
        }

        $clear = \strtolower(\trim($dom[$key]['style']['clear']));
        if ($clear === 'inherit') {
            if (isset($dom[$parentkey]['clear']) && $dom[$parentkey]['clear'] !== '') {
                $dom[$key]['clear'] = $dom[$parentkey]['clear'];
            } elseif (isset($dom[$parentkey]['style']['clear']) && $dom[$parentkey]['style']['clear'] !== '') {
                $parentClear = \strtolower(\trim($dom[$parentkey]['style']['clear']));
                if (\in_array($parentClear, ['left', 'right', 'both', 'none'], true)) {
                    $dom[$key]['clear'] = $parentClear;
                }
            }

            return;
        }

        if (\in_array($clear, ['left', 'right', 'both', 'none'], true)) {
            $dom[$key]['clear'] = $clear;
        }
    }

    /**
     * Parse position style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStylePositionProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['position']) || $dom[$key]['style']['position'] === '') {
            return;
        }

        $position = \strtolower(\trim($dom[$key]['style']['position']));
        if ($position === 'inherit') {
            if (isset($dom[$parentkey]['position']) && $dom[$parentkey]['position'] !== '') {
                $dom[$key]['position'] = $dom[$parentkey]['position'];
            } elseif (isset($dom[$parentkey]['style']['position']) && $dom[$parentkey]['style']['position'] !== '') {
                $parentPosition = \strtolower(\trim($dom[$parentkey]['style']['position']));
                if (\in_array($parentPosition, ['static', 'relative', 'absolute', 'fixed'], true)) {
                    $dom[$key]['position'] = $parentPosition;
                }
            }
            return;
        }

        if (\in_array($position, ['static', 'relative', 'absolute', 'fixed'], true)) {
            $dom[$key]['position'] = $position;
        }
    }

    /**
     * Parse top/left offsets for positioned elements using conservative flow emulation.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStylePositionOffsetProperties(array &$dom, int $key, int $parentkey): void
    {
        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $position = $node['position'] !== '' ? \strtolower(\trim($node['position'])) : 'static';
        if (!\in_array($position, ['relative', 'absolute', 'fixed'], true)) {
            return;
        }

        // The vertical offset of a relative inline element moves its baseline (see parseHTMLAttributesBaselineOffset).
        $inlineRelative = $position === 'relative' && $node['display'] === 'inline';
        $keyMargin = $node['margin'];
        unset($node);
        $offsetL = $this->getHTMLStylePositionOffsetValue($dom, $key, $parentkey, 'left');
        $offsetT = $inlineRelative ? 0.0 : $this->getHTMLStylePositionOffsetValue($dom, $key, $parentkey, 'top');

        if ($offsetL !== 0.0) {
            $keyMargin['L'] = ($keyMargin['L'] ?? 0.0) + $offsetL;
        }

        if ($offsetT !== 0.0) {
            $keyMargin['T'] = ($keyMargin['T'] ?? 0.0) + $offsetT;
        }

        if (isset($dom[$key])) {
            $node = &$dom[$key];
            $node['margin'] = $keyMargin;
        }
    }

    /**
     * Resolve a position offset style value in user units.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function getHTMLStylePositionOffsetValue(array &$dom, int $key, int $parentkey, string $prop): float
    {
        $points = $this->getHTMLStylePositionOffsetPoints($dom, $key, $parentkey, $prop);

        return $points === null ? 0.0 : $this->toUnit($points);
    }

    /**
     * Resolve a position offset style value in points, or null when it is not set, auto or invalid.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function getHTMLStylePositionOffsetPoints(array $dom, int $key, int $parentkey, string $prop): ?float
    {
        if (!isset($dom[$key]['style'][$prop]) || $dom[$key]['style'][$prop] === '') {
            return null;
        }

        $raw = \strtolower(\trim($dom[$key]['style'][$prop]));
        $refkey = $key;
        if ($raw === 'inherit') {
            if (!isset($dom[$parentkey]['style'][$prop]) || $dom[$parentkey]['style'][$prop] === '') {
                return null;
            }

            $raw = \strtolower(\trim($dom[$parentkey]['style'][$prop]));
            if ($raw === 'inherit') {
                return null;
            }

            $refkey = $parentkey;
        }

        if ($raw === '' || $raw === 'auto') {
            return null;
        }

        return $this->getUnitValuePoints($raw, $this->getHTMLNodeUnitRef($dom, $refkey));
    }

    /**
     * Parse the CSS font shorthand and map supported tokens to longhands.
     *
     * Conservative policy: only fill missing longhands so explicit longhand
     * declarations remain authoritative.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleFontShorthandProperty(array &$dom, int $key): void
    {
        if (!isset($dom[$key]['style']['font']) || $dom[$key]['style']['font'] === '') {
            return;
        }

        $font = \trim($dom[$key]['style']['font']);
        if ($font === '') {
            return;
        }

        $fontLower = \strtolower($font);
        if ($fontLower === 'inherit') {
            foreach ([
                'font-family',
                'font-size',
                'font-style',
                'font-weight',
                'line-height',
                'font-stretch',
            ] as $prop) {
                if (isset($dom[$key]['style'][$prop]) && $dom[$key]['style'][$prop] !== '') {
                    continue;
                }

                $dom[$key]['style'][$prop] = 'inherit';
            }

            return;
        }

        if (\in_array($fontLower, ['caption', 'icon', 'menu', 'message-box', 'small-caption', 'status-bar'], true)) {
            return;
        }

        $matches = [];
        $pattern =
            '/^(.+?[\t\n\x0B\f\r ])?'
            . '(xx-small|x-small|small|medium|large|x-large|xx-large|smaller|larger|'
            . '(?:[0-9]*+\.)?[0-9]++(?:px|pt|pc|mm|cm|in|em|rem|ex|%))'
            . '(?:[\t\n\x0B\f\r ]*\/[\t\n\x0B\f\r ]*([^\t\n\x0B\f\r ]+))?[\t\n\x0B\f\r ]+(.+)$/';
        if (AsciiPattern::matchFolded($pattern, $font, $matches) !== 1) {
            return;
        }

        $prefix = isset($matches[1]) ? \trim($matches[1]) : '';
        $size = isset($matches[2]) ? \trim($matches[2]) : '';
        $lineHeight = isset($matches[3]) ? \trim($matches[3]) : '';
        $family = isset($matches[4]) ? \trim($matches[4]) : '';

        if ($size !== '' && (!isset($dom[$key]['style']['font-size']) || $dom[$key]['style']['font-size'] === '')) {
            $dom[$key]['style']['font-size'] = $size;
        }
        if (
            $lineHeight !== ''
            && (!isset($dom[$key]['style']['line-height']) || $dom[$key]['style']['line-height'] === '')
        ) {
            $dom[$key]['style']['line-height'] = $lineHeight;
        }
        if (
            $family !== ''
            && (!isset($dom[$key]['style']['font-family']) || $dom[$key]['style']['font-family'] === '')
        ) {
            $dom[$key]['style']['font-family'] = $family;
        }

        if ($prefix === '') {
            return;
        }

        $prefixTokens = \preg_split('/[\t\n\x0B\f\r ]+/', \strtolower($prefix));
        if ($prefixTokens === false) {
            return;
        }

        foreach ($prefixTokens as $token) {
            if (
                (!isset($dom[$key]['style']['font-style']) || $dom[$key]['style']['font-style'] === '')
                && \in_array($token, ['italic', 'oblique'], true)
            ) {
                $dom[$key]['style']['font-style'] = $token;
                continue;
            }

            if (
                (!isset($dom[$key]['style']['font-weight']) || $dom[$key]['style']['font-weight'] === '')
                && (\in_array($token, ['bold', 'bolder', 'lighter'], true) || \preg_match('/^[1-9]00$/', $token) === 1)
            ) {
                $dom[$key]['style']['font-weight'] = $token;
                continue;
            }

            if (
                (!isset($dom[$key]['style']['font-stretch']) || $dom[$key]['style']['font-stretch'] === '')
                && \in_array(
                    $token,
                    [
                        'ultra-condensed',
                        'extra-condensed',
                        'condensed',
                        'semi-condensed',
                        'semi-expanded',
                        'expanded',
                        'extra-expanded',
                        'ultra-expanded',
                    ],
                    true,
                )
            ) {
                $dom[$key]['style']['font-stretch'] = $token;
            }
        }
    }

    /**
     * Parse font-family style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleFontFamilyProperty(array &$dom, int $key, int $parentkey): void
    {
        if (
            !\is_array($dom[$key] ?? null)
            || !isset($dom[$key]['style']['font-family'])
            || $dom[$key]['style']['font-family'] === ''
        ) {
            return;
        }

        $node = &$dom[$key];
        $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
        $fontFamily = \trim($dom[$key]['style']['font-family']);
        if (\strtolower($fontFamily) === 'inherit') {
            if (\is_array($parentNode)) {
                $node['fontname'] = $parentNode['fontname'];
            }
        } else {
            // Keep the raw CSS family list and defer font resolution to insert().
            $node['fontname'] = $fontFamily;
        }
    }

    /**
     * Parse list-style shorthand property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleListStyleShorthandProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['list-style']) || $dom[$key]['style']['list-style'] === '') {
            return;
        }

        $listStyle = \strtolower(\trim($dom[$key]['style']['list-style']));
        if ($listStyle === 'inherit') {
            $parentListType = '';
            if (isset($dom[$parentkey]['listtype']) && $dom[$parentkey]['listtype'] !== '') {
                $parentListType = \trim(\strtolower($dom[$parentkey]['listtype']));
            } elseif (
                isset($dom[$parentkey]['style']['list-style-type'])
                && $dom[$parentkey]['style']['list-style-type'] !== ''
            ) {
                $styleListType = \trim(\strtolower($dom[$parentkey]['style']['list-style-type']));
                if ($styleListType !== 'inherit') {
                    $parentListType = $styleListType;
                }
            }
            if ($parentListType !== '') {
                $dom[$key]['listtype'] = $parentListType;
                $dom[$key]['listtypeset'] = true;
            }

            $parentListPosition = '';
            if (isset($dom[$parentkey]['list-style-position']) && $dom[$parentkey]['list-style-position'] !== '') {
                $parentListPosition = \trim(\strtolower($dom[$parentkey]['list-style-position']));
            } elseif (
                isset($dom[$parentkey]['style']['list-style-position'])
                && $dom[$parentkey]['style']['list-style-position'] !== ''
            ) {
                $styleListPosition = \trim(\strtolower($dom[$parentkey]['style']['list-style-position']));
                if (\in_array($styleListPosition, ['inside', 'outside'], true)) {
                    $parentListPosition = $styleListPosition;
                }
            }
            if ($parentListPosition !== '') {
                $dom[$key]['list-style-position'] = $parentListPosition;
            }

            $parentImage = '';
            if (
                isset($dom[$parentkey]['style']['list-style-image'])
                && $dom[$parentkey]['style']['list-style-image'] !== ''
            ) {
                $parentImage = \trim($dom[$parentkey]['style']['list-style-image']);
            } elseif (isset($dom[$parentkey]['list-style-image']) && $dom[$parentkey]['list-style-image'] !== '') {
                $parentImage = \trim($dom[$parentkey]['list-style-image']);
            }

            if ($parentImage !== '') {
                $dom[$key]['list-style-image'] = $parentImage;
                $dom[$key]['style']['list-style-image'] = $parentImage;
            }
        }
    }

    /**
     * Parse list-style-type property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleListStyleTypeProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['list-style-type']) || $dom[$key]['style']['list-style-type'] === '') {
            return;
        }

        $dom[$key]['listtype'] = \trim(\strtolower($dom[$key]['style']['list-style-type']));
        $dom[$key]['listtypeset'] = true;
        if ($dom[$key]['listtype'] === 'inherit') {
            if (isset($dom[$parentkey]['listtype']) && $dom[$parentkey]['listtype'] !== '') {
                $dom[$key]['listtype'] = \trim(\strtolower($dom[$parentkey]['listtype']));
            } elseif (
                isset($dom[$parentkey]['style']['list-style-type'])
                && $dom[$parentkey]['style']['list-style-type'] !== ''
            ) {
                $parentListType = \trim(\strtolower($dom[$parentkey]['style']['list-style-type']));
                if ($parentListType !== 'inherit') {
                    $dom[$key]['listtype'] = $parentListType;
                }
            }
        }
    }

    /**
     * Parse list-style-position property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleListStylePositionProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['list-style-position']) || $dom[$key]['style']['list-style-position'] === '') {
            return;
        }

        $position = \trim(\strtolower($dom[$key]['style']['list-style-position']));
        if ($position === 'inherit') {
            if (isset($dom[$parentkey]['list-style-position']) && $dom[$parentkey]['list-style-position'] !== '') {
                $dom[$key]['list-style-position'] = \trim(\strtolower($dom[$parentkey]['list-style-position']));
            } elseif (
                isset($dom[$parentkey]['style']['list-style-position'])
                && $dom[$parentkey]['style']['list-style-position'] !== ''
            ) {
                $parentPosition = \trim(\strtolower($dom[$parentkey]['style']['list-style-position']));
                if (\in_array($parentPosition, ['inside', 'outside'], true)) {
                    $dom[$key]['list-style-position'] = $parentPosition;
                }
            }
        } elseif (\in_array($position, ['inside', 'outside'], true)) {
            $dom[$key]['list-style-position'] = $position;
        }
    }

    /**
     * Parse list-style-image property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleListStyleImageProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['list-style-image']) || $dom[$key]['style']['list-style-image'] === '') {
            return;
        }

        $listImage = \trim($dom[$key]['style']['list-style-image']);
        if (\strtolower($listImage) === 'inherit') {
            $parentImage = '';
            if (
                isset($dom[$parentkey]['style']['list-style-image'])
                && $dom[$parentkey]['style']['list-style-image'] !== ''
            ) {
                $parentImage = \trim($dom[$parentkey]['style']['list-style-image']);
            } elseif (isset($dom[$parentkey]['list-style-image']) && $dom[$parentkey]['list-style-image'] !== '') {
                $parentImage = \trim($dom[$parentkey]['list-style-image']);
            }

            $dom[$key]['list-style-image'] = $parentImage;
            if ($parentImage === '') {
                unset($dom[$key]['style']['list-style-image']);
            } else {
                $dom[$key]['style']['list-style-image'] = $parentImage;
            }
        } else {
            $dom[$key]['list-style-image'] = $listImage;
        }
    }

    /**
     * Parse text-indent style property.
     *
     * The value is a length or percentage, optionally followed or preceded by the
     * each-line keyword, which also indents the first line after each forced line break.
     * A declaration with an unknown token, or with the hanging keyword, is ignored.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleTextIndentProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['text-indent']) || $dom[$key]['style']['text-indent'] === '') {
            return;
        }

        $textIndent = \strtolower(\trim($dom[$key]['style']['text-indent']));
        if ($textIndent !== 'inherit') {
            $parsed = $this->parseHTMLTextIndentValue($textIndent, $this->getHTMLNodeUnitRef($dom, $key));
            if ($parsed !== null) {
                [$dom[$key]['text-indent'], $dom[$key]['text-indent-each-line']] = $parsed;
            }

            return;
        }

        $parentTextIndent = $dom[$parentkey]['text-indent'] ?? null;
        if (\is_float($parentTextIndent)) {
            $dom[$key]['text-indent'] = $parentTextIndent;
            $dom[$key]['text-indent-each-line'] = $dom[$parentkey]['text-indent-each-line'] ?? false;
            return;
        }

        $parentStyle = \strtolower(\trim($dom[$parentkey]['style']['text-indent'] ?? ''));
        if ($parentStyle === '' || $parentStyle === 'inherit') {
            return;
        }

        $parsed = $this->parseHTMLTextIndentValue($parentStyle, $this->getHTMLNodeUnitRef($dom, $parentkey));
        if ($parsed !== null) {
            [$dom[$key]['text-indent'], $dom[$key]['text-indent-each-line']] = $parsed;
        }
    }

    /**
     * Parse a text-indent value: a length or percentage and the optional each-line keyword,
     * in any order.
     *
     * @param string $value Lower case value.
     * @param TRefUnitValues $ref Reference values for relative units.
     *
     * @return ?array{0: float, 1: bool} Indent in user units and each-line flag, or null
     *                                   when the value has an unknown token, the hanging
     *                                   keyword or no length.
     *
     * @throws PdfException
     */
    protected function parseHTMLTextIndentValue(string $value, array $ref): ?array
    {
        $length = '';
        $eachLine = false;
        $tokens = \preg_split('/[\t\n\x0B\f\r ]+/', $value);
        foreach ($tokens === false ? [] : $tokens as $token) {
            if ($token === 'each-line' && !$eachLine) {
                $eachLine = true;
                continue;
            }

            if ($length !== '' || \preg_match('/^[+-]?(\d+\.?\d*|\.\d+)([a-z%]*)$/', $token) !== 1) {
                return null;
            }

            $length = $token;
        }

        if ($length === '') {
            return null;
        }

        return [$this->toUnit($this->getUnitValuePoints($length, $ref)), $eachLine];
    }

    /**
     * Parse text-transform style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleTextTransformProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['text-transform']) || $dom[$key]['style']['text-transform'] === '') {
            return;
        }

        $transform = \strtolower(\trim($dom[$key]['style']['text-transform']));
        if ($transform === 'inherit') {
            if (isset($dom[$parentkey]['text-transform']) && $dom[$parentkey]['text-transform'] !== '') {
                $dom[$key]['text-transform'] = \strtolower(\trim($dom[$parentkey]['text-transform']));
            } elseif (
                isset($dom[$parentkey]['style']['text-transform'])
                && $dom[$parentkey]['style']['text-transform'] !== ''
            ) {
                $parentTransform = \strtolower(\trim($dom[$parentkey]['style']['text-transform']));
                if (\in_array($parentTransform, ['uppercase', 'lowercase', 'capitalize'], true)) {
                    $dom[$key]['text-transform'] = $parentTransform;
                } elseif ($parentTransform === 'none') {
                    $dom[$key]['text-transform'] = '';
                }
            }
        } elseif ($transform === 'none') {
            $dom[$key]['text-transform'] = '';
        } elseif (\in_array($transform, ['uppercase', 'lowercase', 'capitalize'], true)) {
            $dom[$key]['text-transform'] = $transform;
        }
    }

    /**
     * Parse white-space style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleWhiteSpaceProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['white-space']) || $dom[$key]['style']['white-space'] === '') {
            return;
        }

        $whitespace = \strtolower(\trim($dom[$key]['style']['white-space']));
        if ($whitespace === 'inherit') {
            if (isset($dom[$parentkey]['white-space']) && $dom[$parentkey]['white-space'] !== '') {
                $dom[$key]['white-space'] = \strtolower(\trim($dom[$parentkey]['white-space']));
            } elseif (
                isset($dom[$parentkey]['style']['white-space'])
                && $dom[$parentkey]['style']['white-space'] !== ''
            ) {
                $parentWhitespace = \strtolower(\trim($dom[$parentkey]['style']['white-space']));
                if (\in_array($parentWhitespace, ['normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line'], true)) {
                    $dom[$key]['white-space'] = $parentWhitespace;
                }
            }
        } elseif (\in_array($whitespace, ['normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line'], true)) {
            $dom[$key]['white-space'] = $whitespace;
        }
    }

    /**
     * Parse overflow-wrap style property.
     * Allows breaking long words to fit container width.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleOverflowWrapProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['overflow-wrap']) || $dom[$key]['style']['overflow-wrap'] === '') {
            return;
        }

        $overflow = \strtolower(\trim($dom[$key]['style']['overflow-wrap']));
        if ($overflow === 'inherit') {
            if (isset($dom[$parentkey]['overflow-wrap']) && $dom[$parentkey]['overflow-wrap'] !== '') {
                $parentOverflowWrap = $dom[$parentkey]['overflow-wrap'];
                $dom[$key]['overflow-wrap'] = \strtolower(\trim($parentOverflowWrap));
            }
        } elseif (\in_array($overflow, ['normal', 'break-word'], true)) {
            $dom[$key]['overflow-wrap'] = $overflow;
        }
    }

    /**
     * Parse word-break style property.
     * Controls breaking behavior for words.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleWordBreakProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['word-break']) || $dom[$key]['style']['word-break'] === '') {
            return;
        }

        $wordbreak = \strtolower(\trim($dom[$key]['style']['word-break']));
        if ($wordbreak === 'inherit') {
            if (isset($dom[$parentkey]['word-break']) && $dom[$parentkey]['word-break'] !== '') {
                $parentWordBreak = $dom[$parentkey]['word-break'];
                $dom[$key]['word-break'] = \strtolower(\trim($parentWordBreak));
            }
        } elseif (\in_array($wordbreak, ['normal', 'break-all', 'break-word', 'keep-all'], true)) {
            $dom[$key]['word-break'] = $wordbreak;
        }
    }

    /**
     * Reference values to resolve CSS units.
     *
     * The font-relative units em, ex and ch refer to $fontsize and rem to $rootsize.
     *
     * @param float $fontsize Font size in points the font-relative units refer to.
     * @param float $rootsize Root element font size in points the rem unit refers to.
     * @param float $parent Value the percentage unit refers to.
     *
     * @return TRefUnitValues
     */
    protected function getHTMLUnitRef(float $fontsize, float $rootsize = 0.0, float $parent = 0.0): array
    {
        $ref = self::REFUNITVAL;
        $ref['parent'] = $parent;
        if ($fontsize <= 0) {
            return $ref;
        }

        $ref['font']['size'] = $fontsize;
        $ref['font']['rootsize'] = $rootsize > 0 ? $rootsize : $fontsize;
        $ref['font']['xheight'] = $fontsize / 2;
        $ref['font']['zerowidth'] = $fontsize / 3;
        return $ref;
    }

    /**
     * Reference values to resolve CSS units of a DOM element from its own font size.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int $key ID of the element providing the font-relative reference size.
     * @param float $parent Value the percentage unit refers to.
     *
     * @return TRefUnitValues
     */
    protected function getHTMLNodeUnitRef(array $dom, int $key, float $parent = 0.0): array
    {
        return $this->getHTMLUnitRef(
            isset($dom[$key]['fontsize']) ? \floatval($dom[$key]['fontsize']) : 0.0,
            isset($dom[0]['fontsize']) ? \floatval($dom[0]['fontsize']) : 0.0,
            $parent,
        );
    }

    /**
     * Parse font-size style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleFontSizeProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['font-size']) || $dom[$key]['style']['font-size'] === '') {
            return;
        }

        $fsize = \strtolower(\trim($dom[$key]['style']['font-size']));
        $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
        if ($fsize === 'inherit') {
            if (\is_array($parentNode)) {
                $dom[$key]['fontsize'] = $parentNode['fontsize'];

                if (isset($parentNode['style']['font-size']) && $parentNode['style']['font-size'] !== '') {
                    $parentFontSize = \strtolower(\trim($parentNode['style']['font-size']));
                    if ($parentFontSize !== 'inherit') {
                        $rootNode = $this->getHTMLDOMNode($dom, 0);
                        $rootsize = \is_array($rootNode) ? \floatval($rootNode['fontsize']) : 0.0;
                        $ref = $this->getHTMLUnitRef($rootsize, $rootsize, $rootsize);
                        $dom[$key]['fontsize'] = $this->getFontValuePoints($parentFontSize, $ref, 'pt');
                    }
                }
            }
        } else {
            $parentsize = \is_array($parentNode) ? \floatval($parentNode['fontsize']) : 0.0;
            // The font-relative units of font-size refer to the parent font size.
            $ref = $this->getHTMLNodeUnitRef($dom, $parentkey, $parentsize);
            $dom[$key]['fontsize'] = $this->getFontValuePoints($fsize, $ref, 'pt');
        }
    }

    /**
     * Parse font-size-adjust style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleFontSizeAdjustProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['font-size-adjust']) || $dom[$key]['style']['font-size-adjust'] === '') {
            return;
        }

        $adjustRaw = \trim($dom[$key]['style']['font-size-adjust']);
        $adjust = \strtolower($adjustRaw);
        if ($adjust === 'inherit') {
            if (isset($dom[$parentkey]['font-size-adjust'])) {
                $dom[$key]['font-size-adjust'] = $dom[$parentkey]['font-size-adjust'];
            }
            return;
        }

        if ($adjust === 'none') {
            $dom[$key]['font-size-adjust'] = 'none';
            return;
        }

        if (\preg_match('/^[+\-]?(?:\d+\.?\d*|\d*\.\d+)$/', $adjustRaw) === 1) {
            $adjustValue = \filter_var($adjustRaw, FILTER_VALIDATE_FLOAT);
            if ($adjustValue !== false && $adjustValue >= 0.0) {
                $dom[$key]['font-size-adjust'] = $adjustValue;
            }
        }
    }

    /**
     * Parse font-stretch style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleFontStretchProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['font-stretch']) || $dom[$key]['style']['font-stretch'] === '') {
            return;
        }

        $fontStretch = \strtolower(\trim($dom[$key]['style']['font-stretch']));
        $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
        $parentStretch = 100.0;
        if (\is_array($parentNode)) {
            $parentStretch = \floatval($parentNode['font-stretch']);
            if (isset($parentNode['style']['font-stretch']) && $parentNode['style']['font-stretch'] !== '') {
                $parentStretchStyle = \strtolower(\trim($parentNode['style']['font-stretch']));
                if ($parentStretchStyle !== 'inherit') {
                    $parentStretch = $this->getTAFontStretching($parentStretchStyle, 100.0);
                }
            }
        }
        $dom[$key]['font-stretch'] = $this->getTAFontStretching($fontStretch, $parentStretch);
    }

    /**
     * Parse letter-spacing style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleLetterSpacingProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['letter-spacing']) || $dom[$key]['style']['letter-spacing'] === '') {
            return;
        }

        $letterSpacing = \strtolower(\trim($dom[$key]['style']['letter-spacing']));
        $parentNode = $dom[$parentkey] ?? [];
        $parentStyle = isset($parentNode['style']) ? $parentNode['style'] : [];

        $parentLetterSpacing = 0.0;
        if (isset($parentNode['letter-spacing'])) {
            $parentSpacingValue = $parentNode['letter-spacing'];
            $parentLetterSpacing = \floatval($parentSpacingValue);
        }

        if (
            $parentLetterSpacing === 0.0
            && isset($parentStyle['letter-spacing'])
            && $parentStyle['letter-spacing'] !== ''
        ) {
            $parentSpacingStyle = \strtolower(\trim($parentStyle['letter-spacing']));
            if ($parentSpacingStyle !== 'inherit') {
                $parentLetterSpacing = $this->getTALetterSpacing($parentSpacingStyle, 0.0);
            }
        }
        $dom[$key]['letter-spacing'] = $this->getTALetterSpacing($letterSpacing, $parentLetterSpacing);
    }

    /**
     * Parse word-spacing style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleWordSpacingProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['word-spacing']) || $dom[$key]['style']['word-spacing'] === '') {
            return;
        }

        $spacing = \strtolower(\trim($dom[$key]['style']['word-spacing']));
        $parentNode = $dom[$parentkey] ?? [];
        $parentStyle = isset($parentNode['style']) ? $parentNode['style'] : [];

        $parentWordSpacing = 0.0;
        if (isset($parentNode['word-spacing'])) {
            $parentSpacingValue = $parentNode['word-spacing'];
            $parentWordSpacing = \floatval($parentSpacingValue);
        }

        if ($parentWordSpacing === 0.0 && isset($parentStyle['word-spacing']) && $parentStyle['word-spacing'] !== '') {
            $parentSpacingStyle = \strtolower(\trim($parentStyle['word-spacing']));
            if ($parentSpacingStyle !== 'inherit') {
                if ($parentSpacingStyle === 'normal') {
                    $parentWordSpacing = 0.0;
                } else {
                    $parentWordSpacing = $this->toUnit($this->getUnitValuePoints($parentSpacingStyle, $this->getHTMLNodeUnitRef(
                        $dom,
                        $parentkey,
                    )));
                }
            }
        }
        if ($spacing === 'inherit') {
            $dom[$key]['word-spacing'] = $parentWordSpacing;
        } elseif ($spacing === 'normal') {
            $dom[$key]['word-spacing'] = 0.0;
        } else {
            $dom[$key]['word-spacing'] = $this->toUnit($this->getUnitValuePoints($spacing, $this->getHTMLNodeUnitRef(
                $dom,
                $key,
                $parentWordSpacing,
            )));
        }
    }

    /**
     * Parse line-height style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleLineHeightProperty(array &$dom, int $key, int $parentkey): void
    {
        if (
            !\is_array($dom[$key] ?? null)
            || !isset($dom[$key]['style']['line-height'])
            || $dom[$key]['style']['line-height'] === ''
        ) {
            return;
        }

        $node = &$dom[$key];
        $lineheight = \strtolower(\trim($dom[$key]['style']['line-height']));
        $rootLineHeight = isset($dom[0]['line-height']) ? $dom[0]['line-height'] : 1.0;
        $rootsize = \floatval($this->getHTMLDOMNode($dom, 0)['fontsize'] ?? 0.0);
        $parentLineHeight = isset($dom[$parentkey]['line-height']) ? $dom[$parentkey]['line-height'] : $rootLineHeight;
        $parentLineHeightAbsolute = isset($dom[$parentkey]['line-height-absolute'])
            ? $dom[$parentkey]['line-height-absolute']
            : null;
        $parentLineHeightFontSizeBasis = isset($dom[$parentkey]['line-height-font-size-basis'])
            ? $dom[$parentkey]['line-height-font-size-basis']
            : null;

        switch ($lineheight) {
            // A normal line height. This is default
            case 'normal':
                $node['line-height'] = $rootLineHeight;
                if (isset($node['line-height-absolute'])) {
                    unset($node['line-height-absolute']);
                }
                if (isset($node['line-height-font-size-basis'])) {
                    unset($node['line-height-font-size-basis']);
                }
                break;
            case 'inherit':
                $node['line-height'] = $parentLineHeight;
                if (\is_float($parentLineHeightAbsolute)) {
                    $node['line-height-absolute'] = $parentLineHeightAbsolute;
                } elseif (isset($node['line-height-absolute'])) {
                    unset($node['line-height-absolute']);
                }
                if (\is_bool($parentLineHeightFontSizeBasis)) {
                    $node['line-height-font-size-basis'] = $parentLineHeightFontSizeBasis;
                } elseif (isset($node['line-height-font-size-basis'])) {
                    unset($node['line-height-font-size-basis']);
                }
                break;
            default:
                if (\is_numeric($lineheight)) {
                    // Unitless number: multiplier applied to the effective font size.
                    $node['line-height'] = \floatval($lineheight);
                    $node['line-height-font-size-basis'] = true;
                    if (isset($node['line-height-absolute'])) {
                        unset($node['line-height-absolute']);
                    }

                    /** @var array<int, THTMLDOMNode> $dom */
                } elseif (\substr($lineheight, -1) === '%') {
                    // Percentage: store as a dimensionless ratio (150% -> 1.5).
                    $pctMatch = [];
                    if (
                        \preg_match('/^([0-9.+\-]+)[\t\n\x0B\f\r ]*%$/', $lineheight, $pctMatch) === 1
                        && isset($pctMatch[1])
                    ) {
                        $node['line-height'] = \floatval($pctMatch[1]) / 100.0;
                        $node['line-height-font-size-basis'] = true;
                    }
                    if (isset($node['line-height-absolute'])) {
                        unset($node['line-height-absolute']);
                    }

                    /** @var array<int, THTMLDOMNode> $dom */
                } else {
                    // Absolute unit (pt, mm, ...): keep explicit length in points.
                    $fontsize = isset($node['fontsize']) ? \floatval($node['fontsize']) : 0.0;
                    $lhpts = $this->getUnitValuePoints($lineheight, $this->getHTMLUnitRef($fontsize, $rootsize));
                    $node['line-height'] = $fontsize > 0 ? $lhpts / $fontsize : 1.0;
                    $node['line-height-absolute'] = $lhpts;
                    if (isset($node['line-height-font-size-basis'])) {
                        unset($node['line-height-font-size-basis']);
                    }

                    /** @var array<int, THTMLDOMNode> $dom */
                }
        }
    }

    /**
     * Parse font-weight style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleFontWeightProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['font-weight']) || $dom[$key]['style']['font-weight'] === '') {
            return;
        }

        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $fontstyle = $node['fontstyle'];
        unset($node);
        $fontWeight = \strtolower(\trim($dom[$key]['style']['font-weight']));
        if ($fontWeight === 'inherit') {
            $parentNode = $dom[$parentkey] ?? [];
            $parentStyle = isset($parentNode['style']) ? $parentNode['style'] : [];

            $parentBold = isset($parentNode['fontstyle']) && \str_contains($parentNode['fontstyle'], 'B');
            if (!$parentBold && isset($parentStyle['font-weight']) && $parentStyle['font-weight'] !== '') {
                $parentWeight = \strtolower(\trim($parentStyle['font-weight']));
                $parentBold =
                    \is_numeric($parentWeight) && (int) $parentWeight >= 600
                    || $parentWeight !== '' && $parentWeight[0] === 'b';
            }
            if ($parentBold) {
                if (!\str_contains($fontstyle, 'B')) {
                    $fontstyle .= 'B';
                }
            } elseif (\str_contains($fontstyle, 'B')) {
                $fontstyle = \str_replace('B', '', $fontstyle);
            }
        } elseif (\is_numeric($fontWeight)) {
            if ((int) $fontWeight >= 600) {
                $fontstyle .= 'B';
            } else {
                $fontstyle = \str_replace('B', '', $fontstyle);
            }
        } elseif ($fontWeight !== '' && $fontWeight[0] === 'n') {
            if (\str_contains($fontstyle, 'B')) {
                $fontstyle = \str_replace('B', '', $fontstyle);
            }
        } elseif ($fontWeight !== '' && $fontWeight[0] === 'b') {
            $fontstyle .= 'B';
        }

        $dom[$key]['fontstyle'] = $fontstyle;
    }

    /**
     * Parse font-style style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleFontStyleProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['font-style']) || $dom[$key]['style']['font-style'] === '') {
            return;
        }

        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $fontstyle = $node['fontstyle'];
        unset($node);
        $fontStyle = \strtolower(\trim($dom[$key]['style']['font-style']));
        if ($fontStyle === 'inherit') {
            if (isset($dom[$parentkey]['fontstyle']) && $dom[$parentkey]['fontstyle'] !== '') {
                $fontstyle = $dom[$parentkey]['fontstyle'];
            } elseif (
                isset($dom[$parentkey]['style']['font-style'])
                && $dom[$parentkey]['style']['font-style'] !== ''
            ) {
                $parentFontStyle = \strtolower(\trim($dom[$parentkey]['style']['font-style']));
                if ($parentFontStyle === 'normal') {
                    $fontstyle = \str_replace('I', '', $fontstyle);
                } elseif ($parentFontStyle !== '' && ($parentFontStyle[0] === 'i' || $parentFontStyle[0] === 'o')) {
                    if (!\str_contains($fontstyle, 'I')) {
                        $fontstyle .= 'I';
                    }
                }
            }
        } elseif ($fontStyle === 'normal') {
            $fontstyle = \str_replace('I', '', $fontstyle);
        } elseif ($fontStyle !== '' && ($fontStyle[0] === 'i' || $fontStyle[0] === 'o')) {
            if (!\str_contains($fontstyle, 'I')) {
                $fontstyle .= 'I';
            }
        }

        $dom[$key]['fontstyle'] = $fontstyle;
    }

    /**
     * Parse font-variant style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleFontVariantProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['font-variant']) || $dom[$key]['style']['font-variant'] === '') {
            return;
        }

        $variant = \strtolower(\trim($dom[$key]['style']['font-variant']));
        if ($variant === 'inherit') {
            if (isset($dom[$parentkey]['font-variant']) && $dom[$parentkey]['font-variant'] !== '') {
                $dom[$key]['font-variant'] = $dom[$parentkey]['font-variant'];
            }
            return;
        }

        if (\in_array($variant, ['normal', 'small-caps'], true)) {
            $dom[$key]['font-variant'] = $variant;
        }
    }

    /**
     * Parse color style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleColorProperty(array &$dom, int $key, int $parentkey): void
    {
        if (isset($dom[$key]['style']['color']) && $dom[$key]['style']['color'] !== '') {
            $fontColor = \trim($dom[$key]['style']['color']);
            if (\strtolower($fontColor) === 'inherit') {
                if (isset($dom[$parentkey]['fgcolor']) && $dom[$parentkey]['fgcolor'] !== '') {
                    $dom[$key]['fgcolor'] = $dom[$parentkey]['fgcolor'];
                } elseif (isset($dom[$parentkey]['style']['color']) && $dom[$parentkey]['style']['color'] !== '') {
                    $parentColor = \trim($dom[$parentkey]['style']['color']);
                    if (\strtolower($parentColor) !== 'inherit') {
                        $dom[$key]['fgcolor'] = $this->getCSSColor($parentColor);
                    }
                }
            } else {
                $dom[$key]['fgcolor'] = $this->getCSSColor($fontColor);
            }
        } elseif ($dom[$key]['value'] === 'a') {
            $dom[$key]['fgcolor'] = 'blue';
        }
    }

    /**
     * Parse background and background-color style properties.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleBackgroundProperty(array &$dom, int $key, int $parentkey): void
    {
        $keyStyle = isset($dom[$key]['style']) ? $dom[$key]['style'] : [];
        $hasBackgroundColor = isset($keyStyle['background-color']) && $keyStyle['background-color'] !== '';
        $hasBackground = isset($keyStyle['background']) && $keyStyle['background'] !== '';
        $resolvedBg = null;

        $prefBgColor = true;
        if ($hasBackgroundColor && $hasBackground) {
            $lastBgProp = $this->getLastHTMLStyleDeclarationProperty($dom, $key, ['background-color', 'background']);
            if ($lastBgProp === 'background') {
                $prefBgColor = false;
            }
        }

        if ($hasBackgroundColor && (!$hasBackground || $prefBgColor)) {
            $backgroundColor = \trim($keyStyle['background-color']);
            if (\strtolower($backgroundColor) === 'inherit') {
                if (
                    isset($dom[$parentkey]['bgcolor'])
                    && $dom[$parentkey]['bgcolor'] !== ''
                    && \is_string($dom[$parentkey]['bgcolor'])
                ) {
                    $resolvedBg = $dom[$parentkey]['bgcolor'];
                } elseif (
                    isset($dom[$parentkey]['style']['background-color'])
                    && $dom[$parentkey]['style']['background-color'] !== ''
                ) {
                    $parentBgColor = \trim($dom[$parentkey]['style']['background-color']);
                    if (\strtolower($parentBgColor) !== 'inherit') {
                        $resolvedBg = $this->getCSSColor($parentBgColor);
                    }
                } elseif (
                    isset($dom[$parentkey]['style']['background'])
                    && $dom[$parentkey]['style']['background'] !== ''
                ) {
                    $parentBackground = \trim($dom[$parentkey]['style']['background']);
                    if (\strtolower($parentBackground) !== 'inherit') {
                        $resolvedBg = $this->getHTMLBackgroundShorthandColor($parentBackground);
                    }
                }
            } else {
                $resolvedBg = $this->getCSSColor($backgroundColor);
            }
        } elseif ($hasBackground) {
            $backgroundRaw = $keyStyle['background'];
            $background = \trim($backgroundRaw);
            if (\strtolower($background) === 'inherit') {
                if (
                    isset($dom[$parentkey]['bgcolor'])
                    && $dom[$parentkey]['bgcolor'] !== ''
                    && \is_string($dom[$parentkey]['bgcolor'])
                ) {
                    $resolvedBg = $dom[$parentkey]['bgcolor'];
                } elseif (
                    isset($dom[$parentkey]['style']['background-color'])
                    && $dom[$parentkey]['style']['background-color'] !== ''
                ) {
                    $parentBgColor = \trim($dom[$parentkey]['style']['background-color']);
                    if (\strtolower($parentBgColor) !== 'inherit') {
                        $resolvedBg = $this->getCSSColor($parentBgColor);
                    }
                } elseif (
                    isset($dom[$parentkey]['style']['background'])
                    && $dom[$parentkey]['style']['background'] !== ''
                ) {
                    $parentBackground = \trim($dom[$parentkey]['style']['background']);
                    if (\strtolower($parentBackground) !== 'inherit') {
                        $resolvedBg = $this->getHTMLBackgroundShorthandColor($parentBackground);
                    }
                }
            } else {
                $resolvedBg = $this->getHTMLBackgroundShorthandColor($background);
            }
        }

        if (\is_string($resolvedBg)) {
            $dom[$key]['bgcolor'] = $resolvedBg;
        }
    }

    /**
     * Return the last declared property from the requested list in the element inline style string.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<int, string> $properties
     */
    protected function getLastHTMLStyleDeclarationProperty(array &$dom, int $key, array $properties): string
    {
        if (!isset($dom[$key]['attribute']['style']) || $dom[$key]['attribute']['style'] === '' || $properties === []) {
            return '';
        }

        if (!\is_string($dom[$key]['attribute']['style'])) {
            return '';
        }

        $quoted = [];
        foreach ($properties as $property) {
            $quoted[] = \preg_quote(\strtolower($property), '/');
        }

        $pattern = '/(?:^|;)[\t\n\x0B\f\r ]*(' . \implode('|', $quoted) . ')[\t\n\x0B\f\r ]*:/';
        $matches = [];
        \preg_match_all($pattern, \strtolower($dom[$key]['attribute']['style']), $matches, PREG_OFFSET_CAPTURE);

        $lastProperty = '';
        $lastOffset = -1;
        foreach ($matches[1] ?? [] as $entry) {
            $prop = $entry[0];
            $offset = (int) $entry[1];
            if ($offset >= $lastOffset) {
                $lastOffset = $offset;
                $lastProperty = $prop;
            }
        }

        return $lastProperty;
    }

    /**
     * Check whether a CSS property is the last declared one among competing properties.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<int, string> $properties
     */
    protected function isLastHTMLStyleDeclarationProperty(
        array &$dom,
        int $key,
        string $property,
        array $properties,
    ): bool {
        $lastProperty = $this->getLastHTMLStyleDeclarationProperty($dom, $key, $properties);

        // If order cannot be recovered, preserve historical behavior.
        if ($lastProperty === '') {
            return true;
        }

        return $lastProperty === \strtolower($property);
    }

    /**
     * Parse text-decoration style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleTextDecorationProperty(array &$dom, int $key, int $parentkey): void
    {
        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $fontstyle = $node['fontstyle'];
        $tagname = $node['value'];
        unset($node);
        if (isset($dom[$key]['style']['text-decoration']) && $dom[$key]['style']['text-decoration'] !== '') {
            $fontStyleNoDecor = \str_replace(['U', 'D', 'O'], '', $fontstyle);
            $decorations = '';
            $textDecoration = \strtolower(\trim($dom[$key]['style']['text-decoration']));

            if ($textDecoration === 'inherit') {
                $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
                $parentStyle = \is_array($parentNode) ? $parentNode['fontstyle'] : '';
                foreach (['U', 'D', 'O'] as $flag) {
                    if (!\str_contains($parentStyle, $flag)) {
                        continue;
                    }

                    $decorations .= $flag;
                }
            } elseif ($textDecoration !== 'none') {
                $decors = \explode(' ', $textDecoration);
                foreach ($decors as $dec) {
                    $dec = \trim($dec);
                    if ($dec === '') {
                        continue;
                    }

                    $flag = match ($dec[0]) {
                        'u' => 'U',
                        'l' => 'D',
                        'o' => 'O',
                        default => '',
                    };
                    if ($flag !== '' && !\str_contains($decorations, $flag)) {
                        $decorations .= $flag;
                    }
                }
            }

            $dom[$key]['fontstyle'] = $fontStyleNoDecor . $decorations;
        } elseif ($tagname === 'a') {
            $dom[$key]['fontstyle'] = $fontstyle . 'U';
        }
    }

    /**
     * Parse width style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleWidthProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['width']) || $dom[$key]['style']['width'] === '') {
            return;
        }

        $width = \trim($dom[$key]['style']['width']);
        if (\strtolower($width) === 'inherit') {
            $parentWidthValue = $dom[$parentkey]['width'] ?? null;
            if (\is_numeric($parentWidthValue)) {
                $dom[$key]['width'] = $parentWidthValue;
            } elseif (isset($dom[$parentkey]['style']['width']) && $dom[$parentkey]['style']['width'] !== '') {
                $parentWidth = \trim($dom[$parentkey]['style']['width']);
                if (\strtolower($parentWidth) !== 'inherit') {
                    $ref = $this->getHTMLNodeUnitRef($dom, $parentkey);
                    $dom[$key]['width'] = $this->toUnit($this->getUnitValuePoints($parentWidth, $ref));
                }
            }
        } elseif (\strtolower($width) === 'auto') {
            $dom[$key]['width'] = 0.0;
        } else {
            $ref = $this->getHTMLNodeUnitRef($dom, $key);
            $dom[$key]['width'] = $this->toUnit($this->getUnitValuePoints($width, $ref));
        }
    }

    /**
     * Parse min-width/max-width style properties.
     *
     * Conservative policy: clamp only when width is explicitly specified
     * (or inherited) in the same declaration set.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleMinMaxWidthProperties(array &$dom, int $key): void
    {
        if (!isset($dom[$key]['style']['width']) || $dom[$key]['style']['width'] === '') {
            return;
        }

        $min = null;
        $max = null;
        $ref = $this->getHTMLNodeUnitRef($dom, $key);

        if (isset($dom[$key]['style']['min-width']) && $dom[$key]['style']['min-width'] !== '') {
            $min = $this->getHTMLStyleLengthValue($dom[$key]['style']['min-width'], $ref);
        }

        if (isset($dom[$key]['style']['max-width']) && $dom[$key]['style']['max-width'] !== '') {
            $maxRaw = \strtolower(\trim($dom[$key]['style']['max-width']));
            if ($maxRaw !== 'none') {
                $max = $this->getHTMLStyleLengthValue($dom[$key]['style']['max-width'], $ref);
            }
        }

        if ($min === null && $max === null) {
            return;
        }

        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $width = $node['width'];
        unset($node);
        if ($min !== null && $max !== null && $max < $min) {
            $max = $min;
        }
        if ($min !== null && $width < $min) {
            $width = $min;
        }
        if ($max !== null && $width > $max) {
            $width = $max;
        }

        $dom[$key]['width'] = $width;
    }

    /**
     * Parse height style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleHeightProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['height']) || $dom[$key]['style']['height'] === '') {
            return;
        }

        $height = \trim($dom[$key]['style']['height']);
        if (\strtolower($height) === 'inherit') {
            $parentHeightValue = $dom[$parentkey]['height'] ?? null;
            if (\is_numeric($parentHeightValue)) {
                $dom[$key]['height'] = $parentHeightValue;
            } elseif (isset($dom[$parentkey]['style']['height']) && $dom[$parentkey]['style']['height'] !== '') {
                $parentHeight = \trim($dom[$parentkey]['style']['height']);
                if (\strtolower($parentHeight) !== 'inherit') {
                    $ref = $this->getHTMLNodeUnitRef($dom, $parentkey);
                    $dom[$key]['height'] = $this->toUnit($this->getUnitValuePoints($parentHeight, $ref));
                }
            }
        } elseif (\strtolower($height) === 'auto') {
            $dom[$key]['height'] = 0.0;
        } else {
            $ref = $this->getHTMLNodeUnitRef($dom, $key);
            $dom[$key]['height'] = $this->toUnit($this->getUnitValuePoints($height, $ref));
        }
    }

    /**
     * Parse min-height/max-height style properties.
     *
     * Conservative policy: clamp only when height is explicitly specified
     * (or inherited) in the same declaration set.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleMinMaxHeightProperties(array &$dom, int $key): void
    {
        if (!isset($dom[$key]['style']['height']) || $dom[$key]['style']['height'] === '') {
            return;
        }

        $min = null;
        $max = null;
        $ref = $this->getHTMLNodeUnitRef($dom, $key);

        if (isset($dom[$key]['style']['min-height']) && $dom[$key]['style']['min-height'] !== '') {
            $min = $this->getHTMLStyleLengthValue($dom[$key]['style']['min-height'], $ref);
        }

        if (isset($dom[$key]['style']['max-height']) && $dom[$key]['style']['max-height'] !== '') {
            $maxRaw = \strtolower(\trim($dom[$key]['style']['max-height']));
            if ($maxRaw !== 'none') {
                $max = $this->getHTMLStyleLengthValue($dom[$key]['style']['max-height'], $ref);
            }
        }

        if ($min === null && $max === null) {
            return;
        }

        $node = $this->getHTMLDOMNode($dom, $key);
        if ($node === null) {
            return;
        }

        $height = $node['height'];
        unset($node);
        if ($min !== null && $max !== null && $max < $min) {
            $max = $min;
        }
        if ($min !== null && $height < $min) {
            $height = $min;
        }
        if ($max !== null && $height > $max) {
            $height = $max;
        }

        $dom[$key]['height'] = $height;
    }

    /**
     * Parse overflow style properties and map to the engine clipping flag.
     *
     * Conservative policy: support visible/hidden/inherit using a single clip flag.
     * Axis-specific declarations override the shorthand when present.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleOverflowProperty(array &$dom, int $key, int $parentkey): void
    {
        $hasOverflow = isset($dom[$key]['style']['overflow']) && $dom[$key]['style']['overflow'] !== '';
        $hasOverflowX = isset($dom[$key]['style']['overflow-x']) && $dom[$key]['style']['overflow-x'] !== '';
        $hasOverflowY = isset($dom[$key]['style']['overflow-y']) && $dom[$key]['style']['overflow-y'] !== '';
        if (!$hasOverflow && !$hasOverflowX && !$hasOverflowY) {
            return;
        }

        $clip = null;
        if ($hasOverflow) {
            $value = \strtolower(\trim($dom[$key]['style']['overflow']));
            $clip = $this->resolveHTMLOverflowValueToClip($dom, $parentkey, $value);
        }

        foreach (['overflow-x', 'overflow-y'] as $axisProp) {
            if (!isset($dom[$key]['style'][$axisProp]) || $dom[$key]['style'][$axisProp] === '') {
                continue;
            }

            $axisValue = \strtolower(\trim($dom[$key]['style'][$axisProp]));
            $axisClip = $this->resolveHTMLOverflowValueToClip($dom, $parentkey, $axisValue);
            if ($axisClip === null) {
                continue;
            }

            if ($axisClip) {
                $clip = true;
            } elseif ($clip === null) {
                $clip = false;
            }
        }

        if ($clip !== null) {
            $dom[$key]['clip'] = $clip;
        }
    }

    /**
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function resolveHTMLOverflowValueToClip(array &$dom, int $parentkey, string $value): ?bool
    {
        return match ($value) {
            'hidden' => true,
            'visible' => false,
            'inherit' => $dom[$parentkey]['clip'] ?? false,
            default => null,
        };
    }

    /**
     * Convert a CSS length-like token to user units for box constraints.
     *
     * @param ?TRefUnitValues $ref Reference values in internal points.
     *
     * @throws PdfException
     */
    protected function getHTMLStyleLengthValue(string $value, ?array $ref = null): ?float
    {
        $value = \trim($value);
        $normalized = \strtolower($value);
        if ($normalized === '' || $normalized === 'auto' || $normalized === 'none') {
            return null;
        }

        return $this->toUnit($this->getUnitValuePoints($value, $ref ?? self::REFUNITVAL));
    }

    /**
     * Parse text-align style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleTextAlignProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['text-align']) || $dom[$key]['style']['text-align'] === '') {
            return;
        }

        $textAlign = \strtolower(\trim($dom[$key]['style']['text-align']));
        if ($textAlign === 'inherit') {
            if (
                isset($dom[$parentkey]['align'])
                && $dom[$parentkey]['align'] !== ''
                && \is_string($dom[$parentkey]['align'])
            ) {
                $dom[$key]['align'] = \strtoupper(\trim($dom[$parentkey]['align']));
            } elseif (
                isset($dom[$parentkey]['style']['text-align'])
                && $dom[$parentkey]['style']['text-align'] !== ''
            ) {
                $parentTextAlign = \strtolower(\trim($dom[$parentkey]['style']['text-align']));
                if ($parentTextAlign === 'left') {
                    $dom[$key]['align'] = 'L';
                } elseif ($parentTextAlign === 'right') {
                    $dom[$key]['align'] = 'R';
                } elseif ($parentTextAlign === 'center') {
                    $dom[$key]['align'] = 'C';
                } elseif ($parentTextAlign === 'justify') {
                    $dom[$key]['align'] = 'J';
                }
            }
        } elseif ($textAlign === 'left') {
            $dom[$key]['align'] = 'L';
        } elseif ($textAlign === 'right') {
            $dom[$key]['align'] = 'R';
        } elseif ($textAlign === 'center') {
            $dom[$key]['align'] = 'C';
        } elseif ($textAlign === 'justify') {
            $dom[$key]['align'] = 'J';
        }
    }

    /**
     * Parse vertical-align style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleVerticalAlignProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['vertical-align']) || $dom[$key]['style']['vertical-align'] === '') {
            return;
        }

        $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
        $valign = \strtolower(\trim($dom[$key]['style']['vertical-align']));
        if ($valign === 'inherit') {
            if (\is_array($parentNode) && $parentNode['valign'] !== '') {
                $dom[$key]['valign'] = \strtolower(\trim($parentNode['valign']));
            } elseif (
                \is_array($parentNode)
                && isset($parentNode['style']['vertical-align'])
                && $parentNode['style']['vertical-align'] !== ''
            ) {
                $parentValign = \strtolower(\trim($parentNode['style']['vertical-align']));
                if (\in_array($parentValign, ['top', 'middle', 'bottom'], true)) {
                    $dom[$key]['valign'] = $parentValign;
                }
            }
        } elseif (\in_array($valign, ['top', 'middle', 'bottom'], true)) {
            $dom[$key]['valign'] = $valign;
        }
    }

    /**
     * Parse padding shorthand property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    protected function parseHTMLStylePaddingProperty(array &$dom, int $key, int $parentkey): void
    {
        if (isset($dom[$key]['style']['padding']) && $dom[$key]['style']['padding'] !== '') {
            $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
            $padding = \trim($dom[$key]['style']['padding']);
            if (\strtolower($padding) === 'inherit') {
                $dom[$key]['padding'] = \is_array($parentNode) ? $parentNode['padding'] : self::ZEROCELLBOUND;
            } elseif (\preg_match('/^0(?:[A-Za-z%]+)?$/', $padding) === 1) {
                $dom[$key]['padding'] = self::ZEROCELLBOUND;
            } else {
                $dom[$key]['padding'] = $this->getCSSPadding($padding, 0.0, $this->getHTMLNodeUnitRef($dom, $key));
            }
        } else {
            $dom[$key]['padding'] = self::ZEROCELLBOUND;
        }
    }

    /**
     * Parse padding-top style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStylePaddingTopProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'padding', 'padding-top', 'T');
    }

    /**
     * Parse padding-right style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStylePaddingRightProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'padding', 'padding-right', 'R');
    }

    /**
     * Parse padding-bottom style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStylePaddingBottomProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'padding', 'padding-bottom', 'B');
    }

    /**
     * Parse padding-left style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStylePaddingLeftProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'padding', 'padding-left', 'L');
    }

    /**
     * Parse one padding/margin side override property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleBoxSideOverrideProperty(
        array &$dom,
        int $key,
        int $parentkey,
        string $box,
        string $prop,
        string $side,
    ): void {
        if (!\is_array($dom[$key] ?? null) || !isset($dom[$key]['style'][$prop]) || $dom[$key]['style'][$prop] === '') {
            return;
        }

        $node = &$dom[$key];
        $nodeBox = isset($node[$box]) && \is_array($node[$box]) ? $node[$box] : [];
        $pvalue = \trim($dom[$key]['style'][$prop]);
        $pvalueLower = \strtolower($pvalue);
        if ($pvalueLower === 'inherit') {
            $parentNode = $dom[$parentkey] ?? [];
            $parentBox = isset($parentNode[$box]) && \is_array($parentNode[$box]) ? $parentNode[$box] : [];
            foreach ($parentBox as $parentSide => $parentSideValue) {
                if ((string) $parentSide !== $side) {
                    continue;
                }

                $nodeBox[$side] = $parentSideValue;
                $node[$box] = $nodeBox;
                break;
            }

            return;
        }

        if ($pvalueLower === 'auto') {
            return;
        }

        if (\preg_match('/^0(?:[A-Za-z%]+)?$/', $pvalue) === 1) {
            $nodeBox[$side] = 0.0;
            $node[$box] = $nodeBox;
            return;
        }

        $nodeBox[$side] = $this->toUnit($this->getUnitValuePoints($pvalue, $this->getHTMLNodeUnitRef($dom, $key)));
        $node[$box] = $nodeBox;
    }

    /**
     * Parse margin shorthand property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    protected function parseHTMLStyleMarginProperty(array &$dom, int $key, int $parentkey): void
    {
        if (isset($dom[$key]['style']['margin']) && $dom[$key]['style']['margin'] !== '') {
            $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
            $margin = \trim($dom[$key]['style']['margin']);
            if (\strtolower($margin) === 'inherit') {
                $dom[$key]['margin'] = \is_array($parentNode) ? $parentNode['margin'] : self::ZEROCELLBOUND;
            } elseif (\preg_match('/^0(?:[A-Za-z%]+)?$/', $margin) === 1) {
                $dom[$key]['margin'] = self::ZEROCELLBOUND;
            } else {
                $dom[$key]['margin'] = $this->getCSSMargin($margin, 0.0, $this->getHTMLNodeUnitRef($dom, $key));
            }
        } else {
            $dom[$key]['margin'] = self::ZEROCELLBOUND;
        }
    }

    /**
     * Parse margin-top style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleMarginTopProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'margin', 'margin-top', 'T');
    }

    /**
     * Parse margin-right style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleMarginRightProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'margin', 'margin-right', 'R');
    }

    /**
     * Parse margin-bottom style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleMarginBottomProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'margin', 'margin-bottom', 'B');
    }

    /**
     * Parse margin-left style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleMarginLeftProperty(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBoxSideOverrideProperty($dom, $key, $parentkey, 'margin', 'margin-left', 'L');
    }

    /**
     * Parse border style properties and side-level overrides.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleBorderProperties(array &$dom, int $key, int $parentkey): void
    {
        $this->parseHTMLStyleBorderShorthandProperty($dom, $key, $parentkey);
        $ctx = $this->getHTMLBorderParentContext($dom, $parentkey);
        $brdr = $this->getHTMLDefaultBorderSides();
        $activeColor = $this->isActiveHTMLStyleBorderLonghand($dom, $key, 'border-color');
        $activeWidth = $this->isActiveHTMLStyleBorderLonghand($dom, $key, 'border-width');
        $activeStyle = $this->isActiveHTMLStyleBorderLonghand($dom, $key, 'border-style');
        $globalOverrides = $activeColor || $activeWidth || $activeStyle;
        if ($globalOverrides) {
            // Longhand overrides (border-width/style/color) cascade on top of
            // the element's own border shorthand.
            $this->seedHTMLBorderSidesFromShorthand($dom, $key, $brdr);
        }

        if ($activeColor) {
            $this->parseHTMLStyleBorderColorProperty($dom, $key, $brdr, $ctx['parentBorder'], $ctx['parentLTRB']);
        }

        if ($activeWidth) {
            $this->parseHTMLStyleBorderWidthProperty($dom, $key, $brdr, $ctx['parentBorder'], $ctx['parentLTRB']);
        }

        if ($activeStyle) {
            $this->parseHTMLStyleBorderStyleProperty($dom, $key, $brdr, $ctx['parentBorder'], $ctx['parentLTRB']);
        }

        $cellside = [
            'L' => 'left',
            'R' => 'right',
            'T' => 'top',
            'B' => 'bottom',
        ];
        $ref = $this->getHTMLNodeUnitRef($dom, $key);
        $this->parseHTMLStyleBorderSideProperties(
            $dom,
            $key,
            $parentkey,
            $brdr,
            $ctx['parentBorder'],
            $ctx['parentLTRB'],
            $cellside,
            $ref,
            $globalOverrides,
        );
    }

    /**
     * Check whether a border longhand property (border-width/style/color) is
     * declared and not overridden by a later border shorthand declaration.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function isActiveHTMLStyleBorderLonghand(array &$dom, int $key, string $property): bool
    {
        if (!isset($dom[$key]['style'][$property]) || $dom[$key]['style'][$property] === '') {
            return false;
        }

        $lastProperty = $this->getLastHTMLStyleDeclarationProperty($dom, $key, ['border', $property]);
        if ($lastProperty === '') {
            // Declaration order is unknown: apply the longhand on top of the
            // border shorthand.
            return true;
        }

        return $lastProperty === $property;
    }

    /**
     * Seed all per-side working styles from the element's own border
     * shorthand so longhand overrides cascade on top of it.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     */
    protected function seedHTMLBorderSidesFromShorthand(array &$dom, int $key, array &$brdr): void
    {
        $keyBorderLTRB = isset($dom[$key]['border']['LTRB']) ? $dom[$key]['border']['LTRB'] : [];
        if ($keyBorderLTRB === []) {
            return;
        }

        foreach (\array_keys($brdr) as $bsk) {
            if (isset($keyBorderLTRB['lineWidth'])) {
                $brdr[$bsk]['lineWidth'] = $keyBorderLTRB['lineWidth'];
            }

            if (isset($keyBorderLTRB['cssBorderStyle'])) {
                $sideBorder = $brdr[$bsk] ?? null;
                $sideStyle = \is_array($sideBorder) ? $sideBorder : [];
                $brdr[$bsk] = $this->applyCSSBorderStyleKeyword($sideStyle, $keyBorderLTRB['cssBorderStyle']);
            }

            if (isset($keyBorderLTRB['lineColor'])) {
                $brdr[$bsk]['lineColor'] = $keyBorderLTRB['lineColor'];
            }
        }
    }

    /**
     * Parse border shorthand style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleBorderShorthandProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['border']) || $dom[$key]['style']['border'] === '') {
            return;
        }

        $border = \trim($dom[$key]['style']['border']);
        if (\strtolower($border) === 'inherit') {
            $parentNode = $this->getHTMLDOMNode($dom, $parentkey);
            if (\is_array($parentNode)) {
                $dom[$key]['border'] = $parentNode['border'];
            }
        } elseif ($this->htmlDOMBorderStyles !== null) {
            $this->htmlDOMBorderStyles[$border] ??= $this->getCSSBorderStyle($border);
            $dom[$key]['border']['LTRB'] = $this->htmlDOMBorderStyles[$border];
        } else {
            $dom[$key]['border']['LTRB'] = $this->getCSSBorderStyle($border);
        }
    }

    /**
     * Build parent border context used for inherit fallbacks.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @return array{parentBorder: array<string, BorderStyleOpt>, parentLTRB: BorderStyleOpt}
     */
    protected function getHTMLBorderParentContext(array &$dom, int $parentkey): array
    {
        /** @var array<string, BorderStyleOpt> $parentBorder */
        $parentBorder = isset($dom[$parentkey]['border']) ? $dom[$parentkey]['border'] : [];
        $parentLTRB = isset($parentBorder['LTRB']) ? $parentBorder['LTRB'] : [];

        return [
            'parentBorder' => $parentBorder,
            'parentLTRB' => $parentLTRB,
        ];
    }

    /**
     * Get default border style map for all sides.
     *
     * @return array<string, BorderStyle>
     */
    protected function getHTMLDefaultBorderSides(): array
    {
        return [
            'L' => $this->getCSSDefaultBorderStyle(),
            'R' => $this->getCSSDefaultBorderStyle(),
            'T' => $this->getCSSDefaultBorderStyle(),
            'B' => $this->getCSSDefaultBorderStyle(),
        ];
    }

    /**
     * Expand CSS border quad-value syntax to explicit T/R/B/L values.
     *
     * @return array{T: string, R: string, B: string, L: string}|array{}
     */
    protected function expandHTMLBorderQuadValues(string $value): array
    {
        $tokens = \preg_split('/[\t\n\x0B\f\r ]+/', \trim($value));
        if ($tokens === false || $tokens === []) {
            return [];
        }

        $tokens = \array_values($tokens);

        $count = \count($tokens);
        if ($count === 1) {
            $t0 = $tokens[0];
            return [
                'T' => $t0,
                'R' => $t0,
                'B' => $t0,
                'L' => $t0,
            ];
        }

        if ($count === 2) {
            $t0 = $tokens[0];
            $t1 = $tokens[1] ?? '';
            return [
                'T' => $t0,
                'R' => $t1,
                'B' => $t0,
                'L' => $t1,
            ];
        }

        if ($count === 3) {
            $t0 = $tokens[0];
            $t1 = $tokens[1] ?? '';
            $t2 = $tokens[2] ?? '';
            return [
                'T' => $t0,
                'R' => $t1,
                'B' => $t2,
                'L' => $t1,
            ];
        }

        $t0 = $tokens[0];
        $t1 = $tokens[1] ?? '';
        $t2 = $tokens[2] ?? '';
        $t3 = $tokens[3] ?? '';
        return [
            'T' => $t0,
            'R' => $t1,
            'B' => $t2,
            'L' => $t3,
        ];
    }

    /**
     * Parse border-color style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     */
    protected function parseHTMLStyleBorderColorProperty(
        array &$dom,
        int $key,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
    ): void {
        if (!isset($dom[$key]['style']['border-color']) || $dom[$key]['style']['border-color'] === '') {
            return;
        }

        $borderColor = \trim($dom[$key]['style']['border-color']);
        if (\strtolower($borderColor) === 'inherit') {
            foreach (['L', 'R', 'T', 'B'] as $bkey) {
                if (isset($parentBorder[$bkey]['lineColor'])) {
                    $brdr[$bkey]['lineColor'] = $parentBorder[$bkey]['lineColor'];
                } elseif (isset($parentLTRB['lineColor'])) {
                    $brdr[$bkey]['lineColor'] = $parentLTRB['lineColor'];
                }
            }
        } else {
            $colors = $this->expandHTMLBorderQuadValues($borderColor);
            if ($colors !== []) {
                $brdr['L']['lineColor'] = $this->getCSSColor($colors['L']);
                $brdr['R']['lineColor'] = $this->getCSSColor($colors['R']);
                $brdr['T']['lineColor'] = $this->getCSSColor($colors['T']);
                $brdr['B']['lineColor'] = $this->getCSSColor($colors['B']);
            }
        }
    }

    /**
     * Parse border-width style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleBorderWidthProperty(
        array &$dom,
        int $key,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
    ): void {
        if (!isset($dom[$key]['style']['border-width']) || $dom[$key]['style']['border-width'] === '') {
            return;
        }

        $borderWidth = \trim($dom[$key]['style']['border-width']);
        if (\strtolower($borderWidth) === 'inherit') {
            foreach (['L', 'R', 'T', 'B'] as $bkey) {
                if (isset($parentBorder[$bkey]['lineWidth'])) {
                    $brdr[$bkey]['lineWidth'] = $parentBorder[$bkey]['lineWidth'];
                } elseif (isset($parentLTRB['lineWidth'])) {
                    $brdr[$bkey]['lineWidth'] = $parentLTRB['lineWidth'];
                }
            }
        } else {
            $widths = $this->expandHTMLBorderQuadValues($borderWidth);
            if ($widths !== []) {
                $brdr['L']['lineWidth'] = $this->getCSSBorderWidth($widths['L']);
                $brdr['R']['lineWidth'] = $this->getCSSBorderWidth($widths['R']);
                $brdr['T']['lineWidth'] = $this->getCSSBorderWidth($widths['T']);
                $brdr['B']['lineWidth'] = $this->getCSSBorderWidth($widths['B']);
            }
        }
    }

    /**
     * Parse border-style style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     */
    protected function parseHTMLStyleBorderStyleProperty(
        array &$dom,
        int $key,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
    ): void {
        if (!isset($dom[$key]['style']['border-style']) || $dom[$key]['style']['border-style'] === '') {
            return;
        }

        $borderStyle = \trim($dom[$key]['style']['border-style']);
        if (\strtolower($borderStyle) === 'inherit') {
            foreach (['L', 'R', 'T', 'B'] as $bkey) {
                $sideStyle = $brdr[$bkey] ?? $this->getCSSDefaultBorderStyle();
                if (isset($parentBorder[$bkey]['cssBorderStyle'])) {
                    $brdr[$bkey] = $this->applyCSSBorderStyleKeyword(
                        $sideStyle,
                        $parentBorder[$bkey]['cssBorderStyle'],
                    );
                } elseif (isset($parentLTRB['cssBorderStyle'])) {
                    $brdr[$bkey] = $this->applyCSSBorderStyleKeyword($sideStyle, $parentLTRB['cssBorderStyle']);
                }
            }
        } else {
            $styles = $this->expandHTMLBorderQuadValues($borderStyle);
            if ($styles !== []) {
                $brdr['L'] = $this->applyCSSBorderStyleKeyword(
                    $brdr['L'] ?? $this->getCSSDefaultBorderStyle(),
                    $styles['L'],
                );
                $brdr['R'] = $this->applyCSSBorderStyleKeyword(
                    $brdr['R'] ?? $this->getCSSDefaultBorderStyle(),
                    $styles['R'],
                );
                $brdr['T'] = $this->applyCSSBorderStyleKeyword(
                    $brdr['T'] ?? $this->getCSSDefaultBorderStyle(),
                    $styles['T'],
                );
                $brdr['B'] = $this->applyCSSBorderStyleKeyword(
                    $brdr['B'] ?? $this->getCSSDefaultBorderStyle(),
                    $styles['B'],
                );
            }
        }
    }

    /**
     * Parse per-side border, padding and margin style overrides.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     * @param array<string, string> $cellside
     * @param array{
     *     parent: float,
     *     font: array{rootsize: float, size: float, xheight: float, zerowidth: float},
     *     viewport: array{width: float, height: float},
     *     page: array{width: float, height: float}
     * } $ref
     * @param bool $globalOverrides Whether active border-width/style/color longhands already seeded the sides.
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleBorderSideProperties(
        array &$dom,
        int $key,
        int $parentkey,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
        array $cellside,
        array $ref,
        bool $globalOverrides = false,
    ): void {
        foreach ($cellside as $bsk => $bsv) {
            $keyStyle = isset($dom[$key]['style']) ? $dom[$key]['style'] : [];
            $side = $bsv;
            $borderSide = $keyStyle['border-' . $side] ?? '';
            $borderSideColor = $keyStyle['border-' . $side . '-color'] ?? '';
            $borderSideWidth = $keyStyle['border-' . $side . '-width'] ?? '';
            $borderSideStyle = $keyStyle['border-' . $side . '-style'] ?? '';
            $hasSideDecl =
                $borderSide !== '' || $borderSideColor !== '' || $borderSideWidth !== '' || $borderSideStyle !== '';

            // Side-only overrides (e.g. border-right-color) stay renderable when
            // the border shorthand supplies width/style. Skip when the sides were
            // already seeded for global longhand overrides.
            if ($hasSideDecl && !$globalOverrides) {
                $keyBorderLTRB = isset($dom[$key]['border']['LTRB']) ? $dom[$key]['border']['LTRB'] : [];
                if (isset($keyBorderLTRB['lineWidth'])) {
                    $brdr[$bsk]['lineWidth'] = $keyBorderLTRB['lineWidth'];
                }

                if (isset($keyBorderLTRB['cssBorderStyle'])) {
                    if (!isset($brdr[$bsk])) {
                        $brdr[$bsk] = [];
                    }
                    $brdr[$bsk] = $this->applyCSSBorderStyleKeyword($brdr[$bsk], $keyBorderLTRB['cssBorderStyle']);
                }

                if (isset($keyBorderLTRB['lineColor'])) {
                    $brdr[$bsk]['lineColor'] = $keyBorderLTRB['lineColor'];
                }
            }
            $this->parseHTMLStyleBorderSideShorthandProperty($dom, $key, $brdr, $parentBorder, $parentLTRB, $bsk, $bsv);
            $this->parseHTMLStyleBorderSideColorProperty($dom, $key, $brdr, $parentBorder, $parentLTRB, $bsk, $bsv);
            $this->parseHTMLStyleBorderSideWidthProperty($dom, $key, $brdr, $parentBorder, $parentLTRB, $bsk, $bsv);
            $this->parseHTMLStyleBorderSideStyleProperty($dom, $key, $brdr, $parentBorder, $parentLTRB, $bsk, $bsv);
            $this->commitHTMLRenderableBorderSide($dom, $key, $brdr, $bsk, $hasSideDecl || $globalOverrides);
            $this->parseHTMLStylePaddingSideProperty($dom, $key, $parentkey, $ref, $bsk, $bsv);
            $this->parseHTMLStyleMarginSideProperty($dom, $key, $parentkey, $ref, $bsk, $bsv);
        }
    }

    /**
     * Parse border-<side> style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleBorderSideShorthandProperty(
        array &$dom,
        int $key,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
        string $bsk,
        string $bsv,
    ): void {
        $keyStyle = isset($dom[$key]['style']) ? $dom[$key]['style'] : [];
        $borderVal = $keyStyle['border-' . $bsv] ?? '';
        if ($borderVal === '') {
            return;
        }

        // If border shorthand appears after border-<side> in declaration order,
        // the border shorthand wins and we should not apply the border-<side> override.
        $lastProperty = $this->getLastHTMLStyleDeclarationProperty($dom, $key, ['border', 'border-' . $bsv]);
        if ($lastProperty !== 'border-' . $bsv) {
            return;
        }

        $sideBorder = \trim($borderVal);
        if (\strtolower($sideBorder) === 'inherit') {
            if (isset($parentBorder[$bsk])) {
                $parentSideBorder = $parentBorder[$bsk];

                $brdr[$bsk] = $parentSideBorder;
            } elseif ($parentLTRB !== []) {
                /** @var BorderStyleOpt $parentSideBorder */
                $parentSideBorder = $parentLTRB;

                $brdr[$bsk] = $parentSideBorder;
            }
        } else {
            $brdr[$bsk] = $this->getCSSBorderStyle($sideBorder);
        }
    }

    /**
     * Parse border-<side>-color style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     */
    protected function parseHTMLStyleBorderSideColorProperty(
        array &$dom,
        int $key,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
        string $bsk,
        string $bsv,
    ): void {
        $keyStyle = isset($dom[$key]['style']) ? $dom[$key]['style'] : [];
        $colorVal = $keyStyle['border-' . $bsv . '-color'] ?? '';
        if ($colorVal === '') {
            return;
        }

        // If border or border-<side> shorthand appears after border-<side>-color in declaration order,
        // the shorthand wins and we should not apply the side-specific color override.
        $lastProperty = $this->getLastHTMLStyleDeclarationProperty(
            $dom,
            $key,
            ['border', 'border-' . $bsv, 'border-' . $bsv . '-color'],
        );
        if ($lastProperty !== 'border-' . $bsv . '-color') {
            return;
        }

        $sideColor = \trim($colorVal);
        if (\strtolower($sideColor) === 'inherit') {
            if (isset($parentBorder[$bsk]['lineColor'])) {
                $brdr[$bsk]['lineColor'] = $parentBorder[$bsk]['lineColor'];
            } elseif (isset($parentLTRB['lineColor'])) {
                $brdr[$bsk]['lineColor'] = $parentLTRB['lineColor'];
            }
        } else {
            $brdr[$bsk]['lineColor'] = $this->getCSSColor($sideColor);
        }
    }

    /**
     * Parse border-<side>-width style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleBorderSideWidthProperty(
        array &$dom,
        int $key,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
        string $bsk,
        string $bsv,
    ): void {
        $keyStyle = isset($dom[$key]['style']) ? $dom[$key]['style'] : [];
        $widthVal = $keyStyle['border-' . $bsv . '-width'] ?? '';
        if ($widthVal === '') {
            return;
        }

        // If border or border-<side> shorthand appears after border-<side>-width in declaration order,
        // the shorthand wins and we should not apply the side-specific width override.
        $lastProperty = $this->getLastHTMLStyleDeclarationProperty(
            $dom,
            $key,
            ['border', 'border-' . $bsv, 'border-' . $bsv . '-width'],
        );
        if ($lastProperty !== 'border-' . $bsv . '-width') {
            return;
        }

        $sideWidth = \trim($widthVal);
        if (\strtolower($sideWidth) === 'inherit') {
            if (isset($parentBorder[$bsk]['lineWidth'])) {
                $brdr[$bsk]['lineWidth'] = $parentBorder[$bsk]['lineWidth'];
            } elseif (isset($parentLTRB['lineWidth'])) {
                $brdr[$bsk]['lineWidth'] = $parentLTRB['lineWidth'];
            }
        } else {
            $brdr[$bsk]['lineWidth'] = $this->getCSSBorderWidth($sideWidth);
        }
    }

    /**
     * Parse border-<side>-style style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     * @param array<string, BorderStyleOpt> $parentBorder
     * @param BorderStyleOpt $parentLTRB
     */
    protected function parseHTMLStyleBorderSideStyleProperty(
        array &$dom,
        int $key,
        array &$brdr,
        array $parentBorder,
        array $parentLTRB,
        string $bsk,
        string $bsv,
    ): void {
        $keyStyle = isset($dom[$key]['style']) ? $dom[$key]['style'] : [];
        $styleVal = $keyStyle['border-' . $bsv . '-style'] ?? '';
        if ($styleVal === '') {
            return;
        }

        // If border or border-<side> shorthand appears after border-<side>-style in declaration order,
        // the shorthand wins and we should not apply the side-specific style override.
        $lastProperty = $this->getLastHTMLStyleDeclarationProperty(
            $dom,
            $key,
            ['border', 'border-' . $bsv, 'border-' . $bsv . '-style'],
        );
        if ($lastProperty !== 'border-' . $bsv . '-style') {
            return;
        }

        $sideStyle = \trim($styleVal);
        if (\strtolower($sideStyle) === 'inherit') {
            if (isset($parentBorder[$bsk]['cssBorderStyle'])) {
                $brdr[$bsk] = $this->applyCSSBorderStyleKeyword(
                    $brdr[$bsk] ?? $this->getCSSDefaultBorderStyle(),
                    $parentBorder[$bsk]['cssBorderStyle'],
                );
            } elseif (isset($parentLTRB['cssBorderStyle'])) {
                $brdr[$bsk] = $this->applyCSSBorderStyleKeyword(
                    $brdr[$bsk] ?? $this->getCSSDefaultBorderStyle(),
                    $parentLTRB['cssBorderStyle'],
                );
            }
        } else {
            $brdr[$bsk] = $this->applyCSSBorderStyleKeyword(
                $brdr[$bsk] ?? $this->getCSSDefaultBorderStyle(),
                $sideStyle,
            );
        }
    }

    /**
     * Commit a border side when renderable.
     *
     * A side explicitly declared non-renderable (e.g. border-width:0 or
     * border-left:none) is also committed when a border shorthand exists, so it
     * shadows the renderable LTRB fallback.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<string, BorderStyleOpt> $brdr
     */
    protected function commitHTMLRenderableBorderSide(
        array &$dom,
        int $key,
        array $brdr,
        string $bsk,
        bool $declared = false,
    ): void {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $borderStyle = $brdr[$bsk] ?? $this->getCSSDefaultBorderStyle();
        if (!$this->isHTMLRenderableBorderStyle($borderStyle) && (!$declared || !isset($dom[$key]['border']['LTRB']))) {
            return;
        }

        $node = &$dom[$key];
        $border = $node['border'] ?? [];
        $border[$bsk] = $borderStyle;
        $node['border'] = $border;
    }

    /**
     * Parse padding-<side> style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array{
     *     parent: float,
     *     font: array{rootsize: float, size: float, xheight: float, zerowidth: float},
     *     viewport: array{width: float, height: float},
     *     page: array{width: float, height: float}
     * } $ref
     *
     * @throws PdfException
     */
    protected function parseHTMLStylePaddingSideProperty(
        array &$dom,
        int $key,
        int $parentkey,
        array $ref,
        string $bsk,
        string $bsv,
    ): void {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];
        $keyStyle = $node['style'] ?? [];
        $paddingVal = $keyStyle['padding-' . $bsv] ?? '';
        if ($paddingVal === '') {
            return;
        }

        $padding = $node['padding'] ?? [];
        $paddingSide = \trim($paddingVal);
        $paddingSideLower = \strtolower($paddingSide);
        if ($paddingSideLower === 'inherit') {
            $parentPadding = isset($dom[$parentkey]['padding']) ? $dom[$parentkey]['padding'] : [];
            $inheritedPadding = $parentPadding[$bsk] ?? null;
            if (\is_numeric($inheritedPadding)) {
                $padding[$bsk] = $inheritedPadding;
            }
        } elseif ($paddingSideLower !== 'auto') {
            $padding[$bsk] = $this->toUnit($this->getUnitValuePoints($paddingSide, $ref));
        }

        $node['padding'] = $padding;
    }

    /**
     * Parse margin-<side> style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array{
     *     parent: float,
     *     font: array{rootsize: float, size: float, xheight: float, zerowidth: float},
     *     viewport: array{width: float, height: float},
     *     page: array{width: float, height: float}
     * } $ref
     *
     * @throws PdfException
     */
    protected function parseHTMLStyleMarginSideProperty(
        array &$dom,
        int $key,
        int $parentkey,
        array $ref,
        string $bsk,
        string $bsv,
    ): void {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];
        $keyStyle = $node['style'] ?? [];
        $marginVal = $keyStyle['margin-' . $bsv] ?? '';
        if ($marginVal === '') {
            return;
        }

        $margin = $node['margin'] ?? [];
        $marginSide = \trim($marginVal);
        $marginSideLower = \strtolower($marginSide);
        if ($marginSideLower === 'inherit') {
            $parentMargin = isset($dom[$parentkey]['margin']) ? $dom[$parentkey]['margin'] : [];
            $inheritedMargin = $parentMargin[$bsk] ?? null;
            if (\is_numeric($inheritedMargin)) {
                $margin[$bsk] = $inheritedMargin;
            }
        } else {
            $margin[$bsk] = $this->toUnit($this->getUnitValuePoints(\str_replace('auto', '0', $marginSide), $ref));
        }

        $node['margin'] = $margin;
    }

    /**
     * Parse border-collapse style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleBorderCollapseProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['border-collapse']) || $dom[$key]['style']['border-collapse'] === '') {
            return;
        }

        $bordercollapse = \strtolower(\trim($dom[$key]['style']['border-collapse']));
        if ($bordercollapse === 'inherit') {
            if (isset($dom[$parentkey]['border-collapse']) && $dom[$parentkey]['border-collapse'] !== '') {
                $dom[$key]['border-collapse'] = $dom[$parentkey]['border-collapse'];
            } elseif (
                isset($dom[$parentkey]['style']['border-collapse'])
                && $dom[$parentkey]['style']['border-collapse'] !== ''
            ) {
                $parentCollapse = \strtolower(\trim($dom[$parentkey]['style']['border-collapse']));
                if (\in_array($parentCollapse, ['collapse', 'separate'], true)) {
                    $dom[$key]['border-collapse'] = $parentCollapse;
                }
            }
        } elseif (\in_array($bordercollapse, ['collapse', 'separate'], true)) {
            $dom[$key]['border-collapse'] = $bordercollapse;
        }
    }

    /**
     * Parse table-layout style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleTableLayoutProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['table-layout']) || $dom[$key]['style']['table-layout'] === '') {
            return;
        }

        $tableLayout = \strtolower(\trim($dom[$key]['style']['table-layout']));
        if ($tableLayout === 'inherit') {
            if (isset($dom[$parentkey]['table-layout']) && $dom[$parentkey]['table-layout'] !== '') {
                $dom[$key]['table-layout'] = $dom[$parentkey]['table-layout'];
            } elseif (
                isset($dom[$parentkey]['style']['table-layout'])
                && $dom[$parentkey]['style']['table-layout'] !== ''
            ) {
                $parentLayout = \strtolower(\trim($dom[$parentkey]['style']['table-layout']));
                if (\in_array($parentLayout, ['auto', 'fixed'], true)) {
                    $dom[$key]['table-layout'] = $parentLayout;
                }
            }
        } elseif (\in_array($tableLayout, ['auto', 'fixed'], true)) {
            $dom[$key]['table-layout'] = $tableLayout;
        }
    }

    /**
     * Parse caption-side style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleCaptionSideProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['caption-side']) || $dom[$key]['style']['caption-side'] === '') {
            return;
        }

        $captionSide = \strtolower(\trim($dom[$key]['style']['caption-side']));
        if ($captionSide === 'inherit') {
            if (isset($dom[$parentkey]['caption-side']) && $dom[$parentkey]['caption-side'] !== '') {
                $dom[$key]['caption-side'] = $dom[$parentkey]['caption-side'];
            } elseif (
                isset($dom[$parentkey]['style']['caption-side'])
                && $dom[$parentkey]['style']['caption-side'] !== ''
            ) {
                $parentCaptionSide = \strtolower(\trim($dom[$parentkey]['style']['caption-side']));
                if (\in_array($parentCaptionSide, ['top', 'bottom'], true)) {
                    $dom[$key]['caption-side'] = $parentCaptionSide;
                }
            }
        } elseif (\in_array($captionSide, ['top', 'bottom'], true)) {
            $dom[$key]['caption-side'] = $captionSide;
        }
    }

    /**
     * Parse empty-cells style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleEmptyCellsProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['empty-cells']) || $dom[$key]['style']['empty-cells'] === '') {
            return;
        }

        $emptyCells = \strtolower(\trim($dom[$key]['style']['empty-cells']));
        if ($emptyCells === 'inherit') {
            if (isset($dom[$parentkey]['empty-cells']) && $dom[$parentkey]['empty-cells'] !== '') {
                $dom[$key]['empty-cells'] = $dom[$parentkey]['empty-cells'];
            } elseif (
                isset($dom[$parentkey]['style']['empty-cells'])
                && $dom[$parentkey]['style']['empty-cells'] !== ''
            ) {
                $parentEmptyCells = \strtolower(\trim($dom[$parentkey]['style']['empty-cells']));
                if (\in_array($parentEmptyCells, ['show', 'hide'], true)) {
                    $dom[$key]['empty-cells'] = $parentEmptyCells;
                }
            }
        } elseif (\in_array($emptyCells, ['show', 'hide'], true)) {
            $dom[$key]['empty-cells'] = $emptyCells;
        }
    }

    /**
     * Return true when empty-cells requires skipping cell paint operations.
     *
     * @param THTMLTableState $table
     * @param THTMLAttrib $elm
     * @param THTMLTableCellContext $cellctx
     */
    protected function shouldHideHTMLEmptyTableCell(array $table, array $elm, array $cellctx): bool
    {
        if ($table['collapse']) {
            return false;
        }

        $emptyCells = $elm['empty-cells'] !== '' ? \strtolower(\trim($elm['empty-cells'])) : 'show';
        if ($emptyCells !== 'hide') {
            return false;
        }

        if ($cellctx['buffer'] !== '') {
            return false;
        }

        return true;
    }

    /**
     * Parse border-spacing style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    protected function parseHTMLStyleBorderSpacingProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['border-spacing']) || $dom[$key]['style']['border-spacing'] === '') {
            return;
        }

        $borderSpacing = \trim($dom[$key]['style']['border-spacing']);
        if (\preg_match('/^0(?:[A-Za-z%]+)?$/', $borderSpacing) === 1) {
            $dom[$key]['border-spacing'] = ['H' => 0.0, 'V' => 0.0];
            return;
        }

        if (\strtolower($borderSpacing) === 'inherit') {
            $parentBorderSpacing = $dom[$parentkey]['border-spacing'] ?? null;
            if (\is_array($parentBorderSpacing)) {
                $dom[$key]['border-spacing'] = $parentBorderSpacing;
            } elseif (
                isset($dom[$parentkey]['style']['border-spacing'])
                && $dom[$parentkey]['style']['border-spacing'] !== ''
            ) {
                $parentSpacing = \trim($dom[$parentkey]['style']['border-spacing']);
                if (\strtolower($parentSpacing) !== 'inherit') {
                    $dom[$key]['border-spacing'] = $this->getCSSBorderMargin(
                        $parentSpacing,
                        0.0,
                        $this->getHTMLNodeUnitRef($dom, $parentkey),
                    );
                }
            }
        } else {
            $dom[$key]['border-spacing'] = $this->getCSSBorderMargin(
                $borderSpacing,
                0.0,
                $this->getHTMLNodeUnitRef($dom, $key),
            );
        }
    }

    /**
     * Parse page-break-inside style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStylePageBreakInsideProperty(array &$dom, int $key): void
    {
        if (
            isset($dom[$key]['style']['page-break-inside'])
            && $dom[$key]['style']['page-break-inside'] !== ''
            && \strtolower(\trim($dom[$key]['style']['page-break-inside'])) === 'avoid'
        ) {
            $dom[$key]['attribute']['nobr'] = 'true';
        }
    }

    /**
     * Parse break-inside alias style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleBreakInsideAliasProperty(array &$dom, int $key): void
    {
        if (
            (!isset($dom[$key]['attribute']['nobr']) || $dom[$key]['attribute']['nobr'] === '')
            && isset($dom[$key]['style']['break-inside'])
            && $dom[$key]['style']['break-inside'] !== ''
            && \strtolower(\trim($dom[$key]['style']['break-inside'])) === 'avoid'
        ) {
            $dom[$key]['attribute']['nobr'] = 'true';
        }
    }

    /**
     * Parse orphans style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleOrphansProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['orphans']) || $dom[$key]['style']['orphans'] === '') {
            return;
        }

        $orphans = \strtolower(\trim($dom[$key]['style']['orphans']));
        if ($orphans === 'inherit') {
            if (isset($dom[$parentkey]['orphans'])) {
                $dom[$key]['orphans'] = \max(1, (int) $dom[$parentkey]['orphans']);
            }
            return;
        }

        if (\preg_match('/^\d+$/', $orphans) === 1) {
            $dom[$key]['orphans'] = \max(1, (int) $orphans);
        }
    }

    /**
     * Parse widows style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleWidowsProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['widows']) || $dom[$key]['style']['widows'] === '') {
            return;
        }

        $widows = \strtolower(\trim($dom[$key]['style']['widows']));
        if ($widows === 'inherit') {
            if (isset($dom[$parentkey]['widows'])) {
                $dom[$key]['widows'] = \max(1, (int) $dom[$parentkey]['widows']);
            }
            return;
        }

        if (\preg_match('/^\d+$/', $widows) === 1) {
            $dom[$key]['widows'] = \max(1, (int) $widows);
        }
    }

    /**
     * Parse page style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStylePageProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['page']) || $dom[$key]['style']['page'] === '') {
            return;
        }

        $page = \strtolower(\trim($dom[$key]['style']['page']));
        if ($page === 'inherit') {
            if (isset($dom[$parentkey]['page']) && $dom[$parentkey]['page'] !== '') {
                $dom[$key]['page'] = $dom[$parentkey]['page'];
            }
            return;
        }

        if ($page === 'auto' || \preg_match('/^[-_A-Za-z][-_A-Za-z0-9]*$/', $page) === 1) {
            $dom[$key]['page'] = $page;
        }
    }

    /**
     * Parse quotes style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleQuotesProperty(array &$dom, int $key, int $parentkey): void
    {
        if (!isset($dom[$key]['style']['quotes']) || $dom[$key]['style']['quotes'] === '') {
            return;
        }

        $quotes = \trim($dom[$key]['style']['quotes']);
        $quotesLower = \strtolower($quotes);
        if ($quotesLower === 'inherit') {
            if (isset($dom[$parentkey]['quotes']) && $dom[$parentkey]['quotes'] !== '') {
                $dom[$key]['quotes'] = $dom[$parentkey]['quotes'];
            }
            return;
        }

        if ($quotesLower === 'auto' || $quotesLower === 'none') {
            $dom[$key]['quotes'] = $quotesLower;
            return;
        }

        if (\preg_match('/^(?:"[^"]*"|\'[^\']*\')(?:[\t\n\x0B\f\r ]+(?:"[^"]*"|\'[^\']*\'))*$/', $quotes) === 1) {
            $dom[$key]['quotes'] = $quotes;
        }
    }

    /**
     * Parse page-break-before style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStylePageBreakBeforeProperty(array &$dom, int $key): void
    {
        if (!isset($dom[$key]['style']['page-break-before']) || $dom[$key]['style']['page-break-before'] === '') {
            return;
        }

        $pageBreakBefore = \strtolower(\trim($dom[$key]['style']['page-break-before']));
        $this->applyHTMLStyleBreakBeforeValue($dom, $key, $pageBreakBefore);
    }

    /**
     * Parse break-before alias style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleBreakBeforeAliasProperty(array &$dom, int $key): void
    {
        if (
            (!isset($dom[$key]['style']['page-break-before']) || $dom[$key]['style']['page-break-before'] === '')
            && (isset($dom[$key]['style']['break-before']) && $dom[$key]['style']['break-before'] !== '')
        ) {
            $breakBefore = \strtolower(\trim($dom[$key]['style']['break-before']));
            $this->applyHTMLStyleBreakBeforeValue($dom, $key, $breakBefore);
        }
    }

    /**
     * Apply computed break-before value.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function applyHTMLStyleBreakBeforeValue(array &$dom, int $key, string $value): void
    {
        if ($value === '') {
            return;
        }

        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $elm = &$dom[$key];

        $elm['attribute']['pagebreak'] = match ($value) {
            'always' => 'true',
            'page' => 'true',
            'left' => 'left',
            'right' => 'right',
            default => '',
        };
    }

    /**
     * Parse page-break-after style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStylePageBreakAfterProperty(array &$dom, int $key): void
    {
        if (!isset($dom[$key]['style']['page-break-after']) || $dom[$key]['style']['page-break-after'] === '') {
            return;
        }

        $pageBreakAfter = \strtolower(\trim($dom[$key]['style']['page-break-after']));
        $this->applyHTMLStyleBreakAfterValue($dom, $key, $pageBreakAfter);
    }

    /**
     * Parse break-after alias style property.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function parseHTMLStyleBreakAfterAliasProperty(array &$dom, int $key): void
    {
        if (
            (!isset($dom[$key]['style']['page-break-after']) || $dom[$key]['style']['page-break-after'] === '')
            && (isset($dom[$key]['style']['break-after']) && $dom[$key]['style']['break-after'] !== '')
        ) {
            $breakAfter = \strtolower(\trim($dom[$key]['style']['break-after']));
            $this->applyHTMLStyleBreakAfterValue($dom, $key, $breakAfter);
        }
    }

    /**
     * Apply computed break-after value.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function applyHTMLStyleBreakAfterValue(array &$dom, int $key, string $value): void
    {
        if ($value === '') {
            return;
        }

        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $elm = &$dom[$key];

        $elm['attribute']['pagebreakafter'] = match ($value) {
            'always' => 'true',
            'page' => 'true',
            'left' => 'left',
            'right' => 'right',
            default => '',
        };
    }

    /**
     * Parse a CSS declaration list into a property map.
     *
     * This parser keeps semicolons and colons inside quoted strings and
     * parenthesized expressions (for example `url(data:image/...;base64,...)`).
     *
     * @return array<string, string>
     */
    protected function parseHTMLStyleDeclarationMap(string $style): array
    {
        $out = [];
        $decl = '';
        $quote = '';
        $parenDepth = 0;
        $slen = \strlen($style);

        for ($idx = 0; $idx < $slen; ++$idx) {
            $chr = $style[$idx];

            if ($quote !== '') {
                $decl .= $chr;
                if ($chr === $quote && ($idx === 0 || $style[$idx - 1] !== '\\')) {
                    $quote = '';
                }

                continue;
            }

            if ($chr === '"' || $chr === "'") {
                $quote = $chr;
                $decl .= $chr;
                continue;
            }

            if ($chr === '(') {
                ++$parenDepth;
                $decl .= $chr;
                continue;
            }

            if ($chr === ')') {
                $parenDepth = \max(0, $parenDepth - 1);
                $decl .= $chr;
                continue;
            }

            if ($chr === ';' && $parenDepth === 0) {
                $this->addHTMLStyleDeclaration($out, $decl);
                $decl = '';
                continue;
            }

            $decl .= $chr;
        }

        $this->addHTMLStyleDeclaration($out, $decl);

        return $out;
    }

    /**
     * Add one CSS declaration to the parsed map if valid.
     *
     * @param array<string, string> $out
     */
    protected function addHTMLStyleDeclaration(array &$out, string $decl): void
    {
        $decl = \trim($decl);
        if ($decl === '') {
            return;
        }

        $quote = '';
        $parenDepth = 0;
        $dlen = \strlen($decl);
        $split = -1;

        for ($idx = 0; $idx < $dlen; ++$idx) {
            $chr = $decl[$idx];
            if ($quote !== '') {
                if ($chr === $quote && ($idx === 0 || $decl[$idx - 1] !== '\\')) {
                    $quote = '';
                }

                continue;
            }

            if ($chr === '"' || $chr === "'") {
                $quote = $chr;
                continue;
            }

            if ($chr === '(') {
                ++$parenDepth;
                continue;
            }

            if ($chr === ')') {
                $parenDepth = \max(0, $parenDepth - 1);
                continue;
            }

            if ($chr === ':' && $parenDepth === 0) {
                $split = $idx;
                break;
            }
        }

        if ($split < 1) {
            return;
        }

        $name = \strtolower(\trim(\substr($decl, 0, $split)));
        if ($name === '') {
            return;
        }

        $value = \trim(\substr($decl, $split + 1));
        // Keep the declaration value content while dropping CSS priority marker.
        // Priority is handled by the cascade layer before inline declaration parsing.
        $value = \trim(
            AsciiPattern::replaceFolded(
                '/[\t\n\x0B\f\r ]*!important[\t\n\x0B\f\r ]*$/',
                static fn(): string => '',
                $value,
            ) ?? $value,
        );
        $out[$name] = $value;
    }

    /**
     * Parst HTML DOM attributes.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int $key key of the current HTML tag.
     * @param bool $thead
     *
     * @throws PdfException
     */
    public function parseHTMLAttributes(array &$dom, int $key, bool $thead): void
    {
        $this->parseHTMLAttributesDisplayProperty($dom, $key);
        $this->parseHTMLAttributesBorderProperty($dom, $key);
        $this->parseHTMLAttributesFontTag($dom, $key);
        $this->parseHTMLAttributesListAlignment($dom, $key);
        $this->parseHTMLAttributesSmallSupSub($dom, $key);
        $this->parseHTMLAttributesBaselineOffset($dom, $key);
        $this->parseHTMLAttributesEnsureFontStyle($dom, $key);
        $this->parseHTMLAttributesStrongBold($dom, $key);
        $this->parseHTMLAttributesEmItalic($dom, $key);
        $this->parseHTMLAttributesUnderline($dom, $key);
        $this->parseHTMLAttributesStrikeThrough($dom, $key);
        $this->parseHTMLAttributesAnchorUnderline($dom, $key);
        $this->parseHTMLAttributesMonospace($dom, $key);
        $this->parseHTMLAttributesHeadingDefaults($dom, $key);
        $this->parseHTMLAttributesBlockMargins($dom, $key);
        $this->parseHTMLAttributesTableDefaults($dom, $key);
        $this->parseHTMLAttributesCaptionDefaults($dom, $key);
        $this->parseHTMLAttributesTableRowDefaults($dom, $key, $thead);
        $this->parseHTMLAttributesTableCellDefaults($dom, $key);
        $this->parseHTMLAttributesDirection($dom, $key);
        $this->parseHTMLAttributesForegroundColor($dom, $key);
        $this->parseHTMLAttributesBackgroundColor($dom, $key);
        $this->parseHTMLAttributesStrokeColor($dom, $key);
        $this->parseHTMLAttributesWidth($dom, $key);
        $this->parseHTMLAttributesHeight($dom, $key);
        $this->parseHTMLAttributesAlignment($dom, $key);
        $this->parseHTMLAttributesVerticalAlignment($dom, $key);
        $this->parseHTMLAttributesStroke($dom, $key);
        $this->parseHTMLAttributesFill($dom, $key);
        $this->parseHTMLAttributesClip($dom, $key);
        $this->parseHTMLAttributesHeadReplay($dom, $key);
    }

    /**
     * Drops the margins and padding of the table of a repeated table head (see
     * injectHTMLTableHeadColWidths()), which is drawn at the content edge of the table it
     * repeats.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesHeadReplay(array &$dom, int $key): void
    {
        if (($dom[$key]['attribute']['data-tcpdf-headreplay'] ?? '') === '1') {
            $dom[$key]['margin'] = ['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0];
            $dom[$key]['padding'] = ['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0];
        }
    }

    /**
     * Applies display-related HTML attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesDisplayProperty(array &$dom, int $key): void
    {
        if (
            isset($dom[$key]['attribute']['display'])
            && \is_string($dom[$key]['attribute']['display'])
            && $dom[$key]['attribute']['display'] !== ''
        ) {
            $dom[$key]['hide'] = \trim(\strtolower($dom[$key]['attribute']['display'])) === 'none';
        }
    }

    /**
     * Applies border-related HTML attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     *
     * @throws PdfException
     */
    protected function parseHTMLAttributesBorderProperty(array &$dom, int $key): void
    {
        if (
            isset($dom[$key]['attribute']['border'])
            && \is_string($dom[$key]['attribute']['border'])
            && $dom[$key]['attribute']['border'] !== ''
        ) {
            $borderstyle = $this->getCSSBorderStyle($dom[$key]['attribute']['border'] . ' solid black');
            $dom[$key]['border']['LTRB'] = $borderstyle;
        }
    }

    /**
     * Applies font-tag attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesFontTag(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        // check for font tag
        if ($node['value'] === 'font') {
            // font family
            if (
                isset($node['attribute']['face'])
                && \is_string($node['attribute']['face'])
                && $node['attribute']['face'] !== ''
            ) {
                // Keep the raw face value and defer font resolution to insert().
                $node['fontname'] = \trim($node['attribute']['face']);
            }
            $parent = $node['parent'];
            // font size
            $size = $node['attribute']['size'] ?? null;
            if (\is_string($size) && $size !== '') {
                if ($key > 0 && isset($dom[$parent]['fontsize'])) {
                    $node['fontsize'] = match ($size[0]) {
                        '+' => $dom[$parent]['fontsize'] + \floatval(\substr($size, 1)),
                        '-' => $dom[$parent]['fontsize'] - \floatval(\substr($size, 1)),
                        default => \floatval($size),
                    };
                } elseif (\is_numeric($size)) {
                    $node['fontsize'] = \floatval($size);
                }
            }
        }
    }

    /**
     * Forces natural alignment for list elements.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesListAlignment(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        // force natural alignment for lists
        if (
            ($node['value'] === 'ul' || $node['value'] === 'ol' || $node['value'] === 'dl')
            && ($node['align'] ?? '') !== 'J'
        ) {
            $node['align'] = $this->rtl ? 'R' : 'L';
        }
    }

    /**
     * Applies default sizing for small/sup/sub elements.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesSmallSupSub(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'small' || $node['value'] === 'sup' || $node['value'] === 'sub') {
            if (
                !isset($node['attribute']['size'])
                && (!isset($node['style']['font-size']) || $node['style']['font-size'] === '')
            ) {
                $node['fontsize'] = \floatval($node['fontsize'] ?? 0.0) * self::FONT_SMALL_RATIO;
            }
        }
    }

    /**
     * Sets the baseline offset of an element (points, positive values move down): the parent
     * offset plus the shift from vertical-align or the sub/sup tag, and from the top/bottom
     * offsets of a relatively positioned inline element.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     *
     * @throws PdfException
     */
    protected function parseHTMLAttributesBaselineOffset(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null) || isset($dom[$key]['slim'])) {
            return;
        }

        $elm = $this->getHTMLDOMNode($dom, $key);
        if ($elm === null || !$elm['tag'] || !$elm['opening'] || $elm['parent'] === $key) {
            return;
        }

        $parentkey = $elm['parent'];
        $parent = $this->getHTMLDOMNode($dom, $parentkey);
        if ($parent === null) {
            return;
        }

        $delta = $this->getHTMLVerticalAlignShift($dom, $key, $elm, $parent);
        if ($elm['display'] === 'inline' && $elm['position'] === 'relative') {
            $top = $this->getHTMLStylePositionOffsetPoints($dom, $key, $parentkey, 'top');
            $bottom = $this->getHTMLStylePositionOffsetPoints($dom, $key, $parentkey, 'bottom');
            $delta += $top ?? -($bottom ?? 0.0);
        }

        // Only non-zero offsets are stored.
        $offset = ($parent['baselineoffset'] ?? 0.0) + $delta;
        $node = &$dom[$key];
        if ($offset === 0.0) {
            unset($node['baselineoffset']);
            return;
        }

        $node['baselineoffset'] = $offset;
    }

    /**
     * Returns the baseline shift in points (positive values move down) set by the vertical-align
     * property of an inline element: super, sub, baseline, a length, a percentage of the line
     * height, or inherit. Any other value keeps the shift of the sub/sup tag.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     * @param THTMLAttrib $elm Current element.
     * @param THTMLAttrib $parent Parent element.
     *
     * @throws PdfException
     */
    protected function getHTMLVerticalAlignShift(array $dom, int $key, array $elm, array $parent): float
    {
        $super = -self::VERT_SHIFT_SUP * $parent['fontsize'];
        $sub = self::VERT_SHIFT_SUB * $parent['fontsize'];
        $tagShift = match ($elm['value']) {
            'sup' => $super,
            'sub' => $sub,
            default => 0.0,
        };

        $raw = $elm['display'] === 'inline' ? \strtolower(\trim($elm['style']['vertical-align'] ?? '')) : '';
        if ($raw === 'inherit') {
            $grandparent = $this->getHTMLDOMNode($dom, $parent['parent']);
            return ($parent['baselineoffset'] ?? 0.0) - ($grandparent['baselineoffset'] ?? 0.0);
        }

        if ($raw === 'super' || $raw === 'sub' || $raw === 'baseline' || $raw === '0') {
            return match ($raw) {
                'super' => $super,
                'sub' => $sub,
                default => 0.0,
            };
        }

        $match = [];
        if (
            \preg_match('/^[+-]?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)(%|[a-z]+)$/', $raw, $match) !== 1
            || !\in_array($match[1] ?? '', self::VALIDUNITS, true)
        ) {
            return $tagShift;
        }

        $lineheight = $elm['line-height-absolute'] ?? 0.0;
        if ($lineheight <= 0.0) {
            $lineheight = $elm['fontsize'] * ($elm['line-height'] > 0.0 ? $elm['line-height'] : 1.0);
        }

        // A positive length raises the element.
        return -$this->getUnitValuePoints($raw, $this->getHTMLNodeUnitRef($dom, $key, $lineheight));
    }

    /**
     * Ensures the font style string is initialized.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesEnsureFontStyle(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if (($node['fontstyle'] ?? '') === '') {
            $node['fontstyle'] = '';
        }
    }

    /**
     * Applies bold defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesStrongBold(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'strong' || $node['value'] === 'b') {
            $node['fontstyle'] = ($node['fontstyle'] ?? '') . 'B';
        }
    }

    /**
     * Applies italic defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesEmItalic(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'em' || $node['value'] === 'i') {
            $node['fontstyle'] = ($node['fontstyle'] ?? '') . 'I';
        }
    }

    /**
     * Applies underline defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesUnderline(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'u') {
            $node['fontstyle'] = ($node['fontstyle'] ?? '') . 'U';
        }
    }

    /**
     * Applies strike-through defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesStrikeThrough(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'del' || $node['value'] === 's' || $node['value'] === 'strike') {
            $node['fontstyle'] = ($node['fontstyle'] ?? '') . 'D';
        }
    }

    /**
     * Applies underline defaults for anchors when CSS does not override it.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesAnchorUnderline(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if (
            (!isset($node['style']['text-decoration']) || $node['style']['text-decoration'] === '')
            && $node['value'] === 'a'
        ) {
            $node['fontstyle'] = ($node['fontstyle'] ?? '') . 'U';
        }
    }

    /**
     * Applies monospace font defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesMonospace(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'pre' || $node['value'] === 'tt' || $node['value'] === 'code') {
            // Respect an explicit author font-family; otherwise apply the configured
            // monospace font (Courier by default, or an embedded font for PDF/UA).
            if (!isset($node['style']['font-family']) || $node['style']['font-family'] === '') {
                $node['fontname'] = $this->monospaceFontName;
            }
        }
    }

    /**
     * Set the monospaced font used for <pre>, <code> and <tt> elements.
     *
     * PDF/UA requires every font to be embedded and the default Courier is a
     * non-embedded standard-14 font, so an embedded monospace font must be set
     * (after inserting it with the font stack) for tagged or accessible PDFs.
     */
    public function setHTMLMonospaceFont(string $fontname): void
    {
        $fontname = \trim($fontname);
        if ($fontname !== '') {
            $this->monospaceFontName = $fontname;
        }
    }

    /**
     * Applies heading defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesHeadingDefaults(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if (
            $node['value'] !== ''
            && $node['value'][0] === 'h'
            && \is_numeric($node['value'][1])
            && \intval($node['value'][1]) > 0
            && \intval($node['value'][1]) < 7
        ) {
            // headings h1, h2, h3, h4, h5, h6
            if (
                !isset($node['attribute']['size'])
                && (!isset($node['style']['font-size']) || $node['style']['font-size'] === '')
            ) {
                $headsize = (4 - \intval($node['value'][1])) * 2;
                $rootFontsize = $this->getHTMLDOMNode($dom, 0)['fontsize'] ?? 0.0;
                $node['fontsize'] = $rootFontsize + $headsize;
            }
            if (!isset($node['style']['font-weight']) || $node['style']['font-weight'] === '') {
                $node['fontstyle'] = ($node['fontstyle'] ?? '') . 'B';
            }
            $hasMarginShorthand = isset($node['style']['margin']) && \trim($node['style']['margin']) !== '';
            $hasMarginTop = isset($node['style']['margin-top']) && \trim($node['style']['margin-top']) !== '';
            $hasMarginBottom = isset($node['style']['margin-bottom']) && \trim($node['style']['margin-bottom']) !== '';
            // apply default proportional top/bottom margin unless overridden by CSS
            $keyFontsize = $node['fontsize'] ?? 0.0;
            $keyMargin = $node['margin'] ?? [];
            if (!$hasMarginShorthand && !$hasMarginTop) {
                $keyMargin['T'] = $this->toUnit($keyFontsize * 0.67);
            }
            if (!$hasMarginShorthand && !$hasMarginBottom) {
                $keyMargin['B'] = $this->toUnit($keyFontsize * 0.67);
            }

            $node['margin'] = $keyMargin;
        }
    }

    /**
     * Applies default block margins.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesBlockMargins(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        // apply default 1em top/bottom margin for block elements that have it in standard CSS
        // skip nested lists (ol/ul/dl inside li) as browsers do not apply margins to sublists
        if (\in_array($node['value'], ['p', 'ol', 'ul', 'dl', 'blockquote', 'pre'], true)) {
            $hasMarginShorthand = isset($node['style']['margin']) && \trim($node['style']['margin']) !== '';
            $hasMarginTop = isset($node['style']['margin-top']) && \trim($node['style']['margin-top']) !== '';
            $hasMarginBottom = isset($node['style']['margin-bottom']) && \trim($node['style']['margin-bottom']) !== '';
            $parentNode = $dom[$node['parent']] ?? null;
            $isSublist =
                \in_array($node['value'], ['ol', 'ul', 'dl'], true)
                && $node['parent'] > 0
                && \is_array($parentNode)
                && $parentNode['value'] === 'li';
            if (!$isSublist) {
                $keyFontsize = $node['fontsize'] ?? 0.0;
                $keyMargin = $node['margin'] ?? [];
                if (!$hasMarginShorthand && !$hasMarginTop) {
                    $keyMargin['T'] = $this->toUnit($keyFontsize);
                }
                if (!$hasMarginShorthand && !$hasMarginBottom) {
                    $keyMargin['B'] = $this->toUnit($keyFontsize);
                }

                $node['margin'] = $keyMargin;
            }
        }
    }

    /**
     * Applies table defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesTableDefaults(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'table') {
            $node['rows'] = 0; // number of rows
            $node['trids'] = []; // IDs of TR elements
            $node['thead'] = ''; // table header rows
        }
    }

    /**
     * Applies caption defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesCaptionDefaults(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'caption') {
            $parent = $node['parent'];
            $parentNode = $this->getHTMLDOMNode($dom, $parent);
            if (
                (!isset($node['style']['text-align']) || $node['style']['text-align'] === '')
                && (!isset($node['attribute']['align']) || $node['attribute']['align'] === '')
                && ($node['align'] ?? '') === ''
            ) {
                // Match browser default caption behavior when author style is absent.
                $node['align'] = 'C';
            }

            if (
                (!isset($node['style']['caption-side']) || $node['style']['caption-side'] === '')
                && \is_array($parentNode)
            ) {
                $node['caption-side'] = $parentNode['caption-side'];
            }

            if (\is_array($parentNode) && \in_array($parentNode['value'], ['table', 'tablehead'], true)) {
                // Defer caption rendering to table open/close for deterministic placement.
                $node['hide'] = true;
            }
        }
    }

    /**
     * Applies table row defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     * @param bool $thead Whether the row belongs to a table head block.
     */
    protected function parseHTMLAttributesTableRowDefaults(array &$dom, int $key, bool $thead): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'tr') {
            $node['cols'] = 0;
            if ($thead) {
                $node['thead'] = 'true';

                // rows on thead block are printed as a separate table
            } else {
                $parent = $node['parent'];
                while (
                    // @mago-expect analysis:redundant-isset-check
                    isset($dom[$parent]['value'])
                    && !\in_array($dom[$parent]['value'], ['table', 'tablehead'], true)
                    && isset($dom[$parent]['parent'])
                    && $dom[$parent]['parent'] !== $parent
                ) {
                    $parent = $dom[$parent]['parent'];
                }
                if (!\is_array($dom[$parent] ?? null)) {
                    return;
                }

                $node = &$dom[$parent];
                $node += ['rows' => 0, 'trids' => []];
                $node['rows'] = (int) $node['rows'];
                // store the number of rows on table element

                ++$node['rows'];
                $trids = $node['trids'];
                // store the TR elements IDs on table element

                \array_push($trids, $key);
                $node['trids'] = $trids;
            }
        }
    }

    /**
     * Applies table cell defaults.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     *
     * @throws PdfException
     */
    protected function parseHTMLAttributesTableCellDefaults(array &$dom, int $key): void
    {
        if (!\is_array($dom[$key] ?? null)) {
            return;
        }

        $node = &$dom[$key];

        if ($node['value'] === 'th' || $node['value'] === 'td') {
            $attributes = $node['attribute'] ?? [];
            $styles = $node['style'] ?? [];

            if ($node['value'] === 'th') {
                // HTML default semantics for TH: centered + bold unless explicitly overridden.
                if (
                    (!isset($attributes['align']) || $attributes['align'] === '')
                    && (!isset($styles['text-align']) || $styles['text-align'] === '')
                ) {
                    $node['align'] = 'C';
                }

                if (
                    (!isset($styles['font-weight']) || $styles['font-weight'] === '')
                    && (!isset($styles['font']) || $styles['font'] === '')
                ) {
                    $keyFontstyle = $node['fontstyle'] ?? '';
                    if (!\str_contains($keyFontstyle, 'B')) {
                        $node['fontstyle'] = $keyFontstyle . 'B';
                    }
                }
            }

            $colspan = isset($attributes['colspan']) && \is_numeric($attributes['colspan'])
                ? $attributes['colspan']
                : '1';

            $parent = $node['parent'];
            if (\is_array($dom[$parent] ?? null)) {
                $parentNode = &$dom[$parent];
                $parentNode['cols'] = ($parentNode['cols'] ?? 0) + \intval($colspan);
            }

            // The table border attribute propagates to cells when no explicit
            // cell border is provided.
            if (
                (!isset($attributes['border']) || $attributes['border'] === '')
                && !isset($styles['border'])
                && !isset($styles['border-width'])
                && !isset($styles['border-style'])
                && !isset($styles['border-top'])
                && !isset($styles['border-right'])
                && !isset($styles['border-bottom'])
                && !isset($styles['border-left'])
            ) {
                $tableParent = $parent;
                while (
                    // @mago-expect analysis:redundant-isset-check
                    isset($dom[$tableParent]['value'])
                    && !\in_array($dom[$tableParent]['value'], ['table', 'tablehead'], true)
                    && isset($dom[$tableParent]['parent'])
                    && $dom[$tableParent]['parent'] !== $tableParent
                ) {
                    $tableParent = $dom[$tableParent]['parent'];
                }

                $tableParentNode = $this->getHTMLDOMNode($dom, $tableParent);
                if (
                    \is_array($tableParentNode)
                    && isset($tableParentNode['attribute']['border'])
                    && \is_string($tableParentNode['attribute']['border'])
                    && $tableParentNode['attribute']['border'] !== ''
                ) {
                    $borderStyle = $this->getCSSBorderStyle($tableParentNode['attribute']['border'] . ' solid black');
                    $node['border']['LTRB'] = $borderStyle;
                }
            }
        }
    }

    /**
     * Applies text direction attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesDirection(array &$dom, int $key): void
    {
        // text direction
        if (isset($dom[$key]['attribute']['dir']) && $dom[$key]['attribute']['dir'] !== '') {
            $node = &$dom[$key];
            $node['dir'] = $node['attribute']['dir'];
        }
    }

    /**
     * Applies foreground color attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesForegroundColor(array &$dom, int $key): void
    {
        // set foreground color attribute
        if (
            isset($dom[$key]['attribute']['color'])
            && \is_string($dom[$key]['attribute']['color'])
            && $dom[$key]['attribute']['color'] !== ''
        ) {
            $dom[$key]['fgcolor'] = $this->getCSSColor($dom[$key]['attribute']['color']);
        } elseif (
            (!isset($dom[$key]['style']['color']) || $dom[$key]['style']['color'] === '')
            && $dom[$key]['value'] === 'a'
        ) {
            $dom[$key]['fgcolor'] = 'blue';
        }
    }

    /**
     * Applies background color attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesBackgroundColor(array &$dom, int $key): void
    {
        // set background color attribute
        if (
            isset($dom[$key]['attribute']['bgcolor'])
            && \is_string($dom[$key]['attribute']['bgcolor'])
            && $dom[$key]['attribute']['bgcolor'] !== ''
        ) {
            $dom[$key]['bgcolor'] = $this->getCSSColor($dom[$key]['attribute']['bgcolor']);
        }
    }

    /**
     * Applies stroke color attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesStrokeColor(array &$dom, int $key): void
    {
        // set stroke color attribute
        if (
            isset($dom[$key]['attribute']['strokecolor'])
            && \is_string($dom[$key]['attribute']['strokecolor'])
            && $dom[$key]['attribute']['strokecolor'] !== ''
        ) {
            $dom[$key]['strokecolor'] = $this->getCSSColor($dom[$key]['attribute']['strokecolor']);
        }
    }

    /**
     * Applies width attributes.
     *
     * The attribute is a presentational hint: a width declared in the style takes
     * precedence, and a value without a number is ignored.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     *
     * @throws PdfException
     */
    protected function parseHTMLAttributesWidth(array &$dom, int $key): void
    {
        $width = $dom[$key]['attribute']['width'] ?? null;
        if (\is_string($width) && \preg_match('/\d/', $width) === 1 && ($dom[$key]['style']['width'] ?? '') === '') {
            $dom[$key]['width'] = $this->toUnit($this->getUnitValuePoints($width));
        }
    }

    /**
     * Applies height attributes.
     *
     * The attribute is a presentational hint: a height declared in the style takes
     * precedence, and a value without a number is ignored.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     *
     * @throws PdfException
     */
    protected function parseHTMLAttributesHeight(array &$dom, int $key): void
    {
        $height = $dom[$key]['attribute']['height'] ?? null;
        if (\is_string($height) && \preg_match('/\d/', $height) === 1 && ($dom[$key]['style']['height'] ?? '') === '') {
            $dom[$key]['height'] = $this->toUnit($this->getUnitValuePoints($height));
        }
    }

    /**
     * Applies text alignment attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesAlignment(array &$dom, int $key): void
    {
        // check for text alignment
        if (
            isset($dom[$key]['attribute']['align'])
            && $dom[$key]['attribute']['align'] !== ''
            && $dom[$key]['value'] !== 'img'
            && \is_string($dom[$key]['attribute']['align'])
        ) {
            $dom[$key]['align'] = \strtoupper($dom[$key]['attribute']['align'][0]);
        }
    }

    /**
     * Applies vertical alignment attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesVerticalAlignment(array &$dom, int $key): void
    {
        // check for vertical alignment
        $hasCssValign = false;
        if (isset($dom[$key]['style']['vertical-align']) && $dom[$key]['style']['vertical-align'] !== '') {
            $cssValign = \strtolower(\trim($dom[$key]['style']['vertical-align']));
            $hasCssValign = \in_array($cssValign, ['top', 'middle', 'bottom'], true);
        }
        if (
            !$hasCssValign
            && isset($dom[$key]['attribute']['valign'])
            && \is_string($dom[$key]['attribute']['valign'])
            && $dom[$key]['attribute']['valign'] !== ''
        ) {
            $valign = \strtolower(\trim($dom[$key]['attribute']['valign']));
            if (\in_array($valign, ['top', 'middle', 'bottom'], true)) {
                $dom[$key]['valign'] = $valign;
            }
        }
    }

    /**
     * Applies stroke width attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     *
     * @throws PdfException
     */
    protected function parseHTMLAttributesStroke(array &$dom, int $key): void
    {
        // check for text rendering mode (the following attributes do not exist in HTML)
        if (
            isset($dom[$key]['attribute']['stroke'])
            && $dom[$key]['attribute']['stroke'] !== ''
            && \is_numeric($dom[$key]['attribute']['stroke'])
        ) {
            $ref = $this->getHTMLNodeUnitRef(
                $dom,
                $key,
                \floatval($this->getHTMLDOMNode($dom, $key)['fontsize'] ?? 0.0),
            );
            // font stroke width
            $dom[$key]['stroke'] = $this->toUnit($this->getUnitValuePoints($dom[$key]['attribute']['stroke'], $ref));
        }
    }

    /**
     * Applies fill attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesFill(array &$dom, int $key): void
    {
        if (isset($dom[$key]['attribute']['fill'])) {
            // font fill
            $dom[$key]['fill'] = $dom[$key]['attribute']['fill'] === 'true';
        }
    }

    /**
     * Applies clip attributes.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     * @param int $key Current element ID.
     */
    protected function parseHTMLAttributesClip(array &$dom, int $key): void
    {
        if (isset($dom[$key]['attribute']['clip'])) {
            // clipping mode
            $dom[$key]['clip'] = $dom[$key]['attribute']['clip'] === 'true';
        }
    }

    /**
     * Sets the default symbol to be used as unordered-list (UL) list-item (LI) bullet.
     *
     * @param string $sym This can be one of the values in self::LIST_SYMBOL
     *                       or an image specified as:'img|type|width|height|image.ext').
     */
    public function setULLIDot(string $sym = '!'): void
    {
        if (\substr($sym, 0, 4) === 'img|') {
            // image type
            $this->ullidot = $sym;
            return;
        }

        $sym = ListStyle::resolveType($sym);
        $this->ullidot = \in_array($sym, self::LIST_SYMBOL, true) ? $sym : '!';
    }

    /**
     * Whether every codepoint of the text has a glyph in the current font.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function isTextInCurrentFont(string $txt): bool
    {
        if (\preg_match('//u', $txt) !== 1) {
            // not a valid UTF-8 string: no font can render it
            return false;
        }

        foreach ($this->uniconv->strToOrdArr($txt) as $ord) {
            if (!$this->font->isCharDefined($ord)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the Unicode glyph for an unordered list marker,
     * or an empty string when the current font cannot render it.
     *
     * @param string $type Type of list.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLliBulletGlyph(string $type): string
    {
        $glyph = self::LIST_BULLET_GLYPH[$type] ?? '';
        if ($glyph === '' || !$this->isunicode || $this->font->isCurrentByteFont()) {
            return '';
        }

        return $this->isTextInCurrentFont($glyph) ? $glyph : '';
    }

    /**
     * Returns the abscissa of the left edge of the list marker box.
     * An outside marker hangs before the item text edge, an inside marker
     * starts at the item content edge.
     *
     * @param float $posx   Abscissa of the list item text edge for an outside
     *                      marker, of the item content edge for an inside one.
     * @param float $gap    Space between the marker box and the item text.
     * @param float $width  Marker box width.
     * @param bool  $inside True for a list-style-position: inside marker.
     */
    protected function getHTMLliMarkerX(float $posx, float $gap, float $width, bool $inside = false): float
    {
        if ($inside) {
            return $this->rtl ? $posx - $width : $posx;
        }

        return $this->rtl ? $posx + $gap : $posx - $gap - $width;
    }

    /**
     * Returns the abscissa of the left edge of the list marker box, and sets the
     * horizontal space the marker takes from the item content edge.
     *
     * @param float $posx    Abscissa of the list item text edge for an outside
     *                       marker, of the item content edge for an inside one.
     * @param float $gap     Space between the marker box and the item text.
     * @param float $width   Marker box width.
     * @param bool  $inside  True for a list-style-position: inside marker.
     * @param float $advance Set to the space the marker takes before the item text.
     */
    protected function placeHTMLliMarker(float $posx, float $gap, float $width, bool $inside, float &$advance): float
    {
        $advance = $width + $gap;

        return $this->getHTMLliMarkerX($posx, $gap, $width, $inside);
    }

    /**
     * Closes the marker style block of a graphic list marker and marks it as an Artifact.
     *
     * A vector or image marker carries no text, so in a tagged document it is decoration:
     * ISO 14289-1 clause 7.1 requires it to be marked as an Artifact instead of being left
     * as untagged content. Outside tagged modes the wrapping is a no-op.
     *
     * @param string               $result       Marker drawing operators.
     * @param string               $markerPrefix Marker style operators to prepend.
     * @param array<string, mixed> $markerState  Graphic state saved before the marker styles.
     * @param array<string, mixed> $markerStyles Marker style declarations from li::marker.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws PdfException
     */
    protected function finishHTMLliGraphicMarker(
        string $result,
        string $markerPrefix,
        array $markerState,
        array $markerStyles,
    ): string {
        if ($markerStyles !== []) {
            $result = $markerPrefix . $result . $this->getStopMarkerStyle($markerState);
        }

        return $this->tagPdfUaArtifactContent($result);
    }

    /**
     * Returns the PDF code for an HTML list bullet or ordered list item symbol.
     *
     * @param int    $depth  List nesting level.
     * @param int    $count  List entry position, starting form 1.
     * @param float  $posx   Abscissa of the list item text edge the marker is placed
     *                       against, of the item content edge for an inside marker.
     * @param float  $posy   Ordinate of upper-left corner.
     * @param string $type   Type of list.
     * @param array<string, mixed> $markerStyles Marker style declarations from li::marker.
     * @param bool   $inside True for a list-style-position: inside marker.
     * @param float  $advance Set to the horizontal space the marker takes from the
     *                        item content edge, including the gap before the text.
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     */
    protected function getHTMLliBullet(
        int $depth,
        int $count,
        float $posx = 0,
        float $posy = 0,
        string $type = '',
        array $markerStyles = [],
        bool $inside = false,
        float &$advance = 0.0,
    ): string {
        $advance = 0.0;
        $markerState = [];
        $markerPrefix = '';
        $img = ['', '', '0', '0', ''];
        $markerColor = '';
        if (isset($markerStyles['color']) && \is_string($markerStyles['color'])) {
            $markerColor = \trim($markerStyles['color']);
        }
        if ($markerStyles !== []) {
            $markerPrefix = $this->getStartMarkerStyle($markerStyles, $markerState);
        }

        switch ($type) {
            case '^': // special symbol used for avoid justification of rect bullet
                if ($markerStyles !== []) {
                    $this->getStopMarkerStyle($markerState);
                }
                return '';
            case '!': // default list type for unordered list
                $typeidx = ($depth + 2) % 3;
                $type = self::LIST_DEF_ULTYPE[$typeidx] ?? 'disc';
                break;
            case '#': // default list type for ordered list
                $type = 'decimal';
                break;
            default:
                if (\substr($type, 0, 4) === 'img|') {
                    // custom image type ('img|type|width|height|image.ext')
                    $img = \explode('|', $type, 5);
                    $type = 'img';
                    break;
                }

                $type = ListStyle::resolveType($type);
        }

        $font = $this->font->getCurrentFont();
        $size = $font['usize'];
        $lspace = $this->getStringWidth(' '); // width of one space in document units
        $fontheight = $this->toUnit($font['height']);
        $fontascent = $this->toUnit($font['ascent']);
        $fontTop = $posy - $fontascent;
        $txti = '';

        switch ($type) {
            // unordered types
            case 'none':
                break;
            case 'disc':
                $txti = $this->getHTMLliBulletGlyph($type);
                if ($txti !== '') {
                    break;
                }
                $rad = $size / 4;
                $markerx = $this->placeHTMLliMarker($posx, $lspace, 2 * $rad, $inside, $advance);
                $style = [
                    'lineWidth' => 0,
                    'lineCap' => 'butt',
                    'lineJoin' => 'miter',
                    'dashArray' => [],
                    'dashPhase' => 0,
                    'lineColor' => $markerColor !== ''
                        ? $markerColor
                        : (string) $this->graph->getLastStyleProperty('lineColor', 'black'),
                    'fillColor' => $markerColor !== ''
                        ? $markerColor
                        : (string) $this->graph->getLastStyleProperty('fillColor', 'black'),
                ];
                $result =
                    $this->graph->getStartTransform()
                    . $this->graph->getCircle(
                        $markerx + $rad,
                        $fontTop + ($fontheight / 2),
                        $rad,
                        0,
                        360,
                        'F',
                        $style,
                        8,
                    )
                    . $this->graph->getStopTransform();
                return $this->finishHTMLliGraphicMarker($result, $markerPrefix, $markerState, $markerStyles);
            case 'circle':
                $txti = $this->getHTMLliBulletGlyph($type);
                if ($txti !== '') {
                    break;
                }
                $rad = $size / 4;
                $markerx = $this->placeHTMLliMarker($posx, $lspace, 2 * $rad, $inside, $advance);
                $style = [
                    'lineWidth' => $rad / 3,
                    'lineCap' => 'butt',
                    'lineJoin' => 'miter',
                    'dashArray' => [],
                    'dashPhase' => 0,
                    'lineColor' => $markerColor !== ''
                        ? $markerColor
                        : (string) $this->graph->getLastStyleProperty('lineColor', 'black'),
                    'fillColor' => $markerColor !== ''
                        ? $markerColor
                        : (string) $this->graph->getLastStyleProperty('fillColor', 'black'),
                ];
                $result =
                    $this->graph->getStartTransform()
                    . $this->graph->getCircle(
                        $markerx + $rad,
                        $fontTop + ($fontheight / 2),
                        $rad,
                        0,
                        360,
                        'D',
                        $style,
                        8,
                    )
                    . $this->graph->getStopTransform();
                return $this->finishHTMLliGraphicMarker($result, $markerPrefix, $markerState, $markerStyles);
            case 'square':
                $txti = $this->getHTMLliBulletGlyph($type);
                if ($txti !== '') {
                    break;
                }
                $len = $size / 2;
                $markerx = $this->placeHTMLliMarker($posx, $lspace, $len, $inside, $advance);
                $style = [
                    'lineWidth' => 0,
                    'lineCap' => 'butt',
                    'lineJoin' => 'miter',
                    'dashArray' => [],
                    'dashPhase' => 0,
                    'lineColor' => $markerColor !== ''
                        ? $markerColor
                        : (string) $this->graph->getLastStyleProperty('lineColor', 'black'),
                    'fillColor' => $markerColor !== ''
                        ? $markerColor
                        : (string) $this->graph->getLastStyleProperty('fillColor', 'black'),
                ];
                $result =
                    $this->graph->getStartTransform()
                    . $this->graph->getBasicRect(
                        $markerx,
                        $fontTop + (($fontheight - $len) / 2),
                        $len,
                        $len,
                        'F',
                        $style,
                    )
                    . $this->graph->getStopTransform();
                return $this->finishHTMLliGraphicMarker($result, $markerPrefix, $markerState, $markerStyles);
            case 'img':
                // 1=>type, 2=>width, 3=>height, 4=>image.ext
                $imgWidthRaw = $img[2] ?? null;
                $imgw = \is_numeric($imgWidthRaw) ? \floatval($imgWidthRaw) : 0.0;
                $markerx = $this->placeHTMLliMarker($posx, $lspace, $imgw, $inside, $advance);
                $imgtype = strtolower($img[1] ?? '');
                $imgsrc = $img[4] ?? '';
                $datauri = $this->decodeHTMLDataUri($imgsrc);
                if ($datauri !== null) {
                    $imgsrc = '@' . $datauri['data'];
                }

                if ($imgtype === 'svg+xml' || $this->isHTMLSvgImageSource($imgsrc)) {
                    $imgtype = 'svg';
                }
                $imgwidth = $imgw;
                $imgHeightRaw = $img[3] ?? null;
                $imgheight = \is_numeric($imgHeightRaw) ? \floatval($imgHeightRaw) : 0.0;
                $imgposy = $posy - $fontascent + (($fontheight - $imgheight) / 2);
                $pageheight = $this->page->getPage()['height'];
                $result = '';
                switch ($imgtype) {
                    case 'svg':
                        $svgid = $this->addSVG($imgsrc, $markerx, $imgposy, $imgwidth, $imgheight, $pageheight, true);
                        $result = $this->getSetSVG($svgid);
                        break;
                    default:
                        $imgid = $this->addMarkupRasterImage($imgsrc, $imgwidth, $imgheight);
                        $result = $this->image->getSetImage(
                            $imgid,
                            $markerx,
                            $imgposy,
                            $imgwidth,
                            $imgheight,
                            $pageheight,
                        );
                        break;
                }
                return $this->finishHTMLliGraphicMarker($result, $markerPrefix, $markerState, $markerStyles);
            default:
                $txti = ListStyle::counterText($type, $count);
                break;
        }

        if ($txti === '') {
            if ($markerStyles !== []) {
                $this->getStopMarkerStyle($markerState);
            }
            return '';
        }

        if (!$this->isTextInCurrentFont($txti)) {
            // the current font has no glyph for this counter style: use the decimal counter
            $txti = \strval($count);
        }

        // append dot separator for ordered list types only
        if (!ListStyle::isUnordered($type)) {
            $txti = $this->rtl ? '.' . $txti : $txti . '.';
        }

        $itemWidth = $this->getStringWidth($txti);
        $markerx = $this->placeHTMLliMarker($posx, $lspace, $itemWidth, $inside, $advance);

        $out = $this->getTextLine($txti, $markerx, $posy);

        if ($markerPrefix !== '') {
            $out = $markerPrefix . $out;
        }

        if ($markerStyles !== []) {
            $out .= $this->getStopMarkerStyle($markerState);
        }

        return $out;
    }

    /**
     * Move to the next page region and returns the page ID.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function pageBreak(): int
    {
        $pid = (int) $this->page->getPageId();
        $this->page->getNextRegion($pid);
        $cpid = (int) $this->page->getPageId();
        if ($cpid > $pid) {
            $pid = $cpid;
            $this->setPageContext($pid);
        }
        return $pid;
    }

    /**
     * Initialize the temporary HTML cell rendering context.
     *
     * @param THTMLRenderContext $hrc HTML render context
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function initHTMLCellContext(array &$hrc, float $posx, float $posy, float $width, float $height): void
    {
        $basefont = $this->getHTMLBaseFontName();
        $cellctx = [
            'originx' => $posx,
            'originy' => $posy,
            'lineoriginx' => $posx,
            'maxwidth' => $width,
            'maxheight' => $height,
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
            'activepage' => 'auto',
            'regionoffset' => 0.0,
            'basefont' => $basefont,
        ];
        $hrc['cellctx'] = $cellctx;
        $hrc['fontcache'] = [];
        $hrc['liststack'] = [];
        $hrc['listack'] = [];
        $hrc['tablestack'] = [];
        $hrc['bcellctx'] = [];
        $hrc['blockbuf'] = [];
        $hrc['linkstack'] = [];
        $hrc['prelevel'] = 0;
    }

    /**
     * Reset the temporary HTML cell rendering context.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function clearHTMLCellContext(array &$hrc): void
    {
        $cellctx = [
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
            'activepage' => 'auto',
            'regionoffset' => 0.0,
            'basefont' => 'helvetica',
        ];
        $hrc['cellctx'] = $cellctx;
        $hrc['fontcache'] = [];
        $hrc['liststack'] = [];
        $hrc['listack'] = [];
        $hrc['tablestack'] = [];
        $hrc['bcellctx'] = [];
        $hrc['blockbuf'] = [];
        $hrc['linkstack'] = [];
        $hrc['prelevel'] = 0;
    }

    /**
     * Estimate the total rendered height for rows inside a table-header fragment,
     * with the font of the table node.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the table node, or -1 to keep the active font.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function estimateHTMLTableHeadHeight(array &$hrc, string $thead, int $tablekey = -1): float
    {
        if ($thead === '') {
            return 0.0;
        }

        $callerfont = $this->captureHTMLCallerFontState();
        $this->selectHTMLTableFont($hrc, $tablekey);
        $dom = $this->getHTMLDOM($thead);
        $height = 0.0;
        $rowheight = 0.0;
        $inrow = false;
        $rowcount = 0;

        // Resolve the table-level cellpadding/cellspacing defaults applied at
        // render time by parseHTMLTagOPENtable / parseHTMLTagOPENtd: the
        // standalone thead DOM does not run those handlers.
        $tablecellpadding = 0.0;
        $tablecellspacingv = 0.0;
        foreach ($dom as $tkey => $tnode) {
            if (
                !$tnode['tag']
                || !$tnode['opening']
                || $tnode['value'] === ''
                || $tnode['value'] !== 'table' && $tnode['value'] !== 'tablehead'
            ) {
                continue;
            }
            $elm = $this->getHTMLDOMNode($dom, $tkey);
            if ($elm === null) {
                continue;
            }
            $attr = $elm['attribute'];
            if (isset($attr['cellpadding']) && \is_numeric($attr['cellpadding']) && $attr['cellpadding'] > 0) {
                $tablecellpadding = $this->toUnit($this->getUnitValuePoints($attr['cellpadding']));
            }
            if (isset($attr['cellspacing']) && \is_numeric($attr['cellspacing']) && $attr['cellspacing'] > 0) {
                $tablecellspacingv = $this->toUnit($this->getUnitValuePoints($attr['cellspacing']));
            } elseif (isset($elm['border-spacing'])) {
                $tablecellspacingv = $elm['border-spacing']['V'];
            }
            if ($elm['border-collapse'] === 'collapse') {
                $tablecellspacingv = 0.0;
            }
            break;
        }

        $savedDom = $hrc['dom'];
        $savedAncestorCache = $hrc['ancestorcache'] ?? [];
        $savedLabelForCache = $hrc['labelforcache'] ?? null;
        $hrc['dom'] = $dom;
        $hrc['ancestorcache'] = [];
        $savedInheritCache = $hrc['inheritcache'] ?? [];
        $hrc['inheritcache'] = [];
        unset($hrc['labelforcache']);

        foreach (\array_keys($dom) as $key) {
            $elm = $this->getHTMLDOMNode($dom, $key);
            if ($elm === null || !$elm['tag'] || $elm['value'] === '') {
                continue;
            }

            if ($elm['opening'] && $elm['value'] === 'tr') {
                $inrow = true;
                $rowheight = 0.0;
                continue;
            }

            if ($inrow && $elm['opening'] && ($elm['value'] === 'td' || $elm['value'] === 'th')) {
                $padding = $this->getHTMLTableCellPaddingWithDefault($elm, $tablecellpadding);
                $padT = $padding['T'];
                $padB = $padding['B'];
                $elmMargin = $elm['margin'];
                $cellh =
                    $this->getHTMLLineAdvance($hrc, $key)
                    + $padT
                    + $padB
                    + ($elmMargin['T'] ?? 0.0)
                    + ($elmMargin['B'] ?? 0.0);
                if ($elm['height'] > 0) {
                    $cellh = \max($cellh, $elm['height']);
                }
                $rowheight = \max($rowheight, $cellh);
                continue;
            }

            if (!$elm['opening'] && $elm['value'] === 'tr' && $inrow) {
                if ($rowheight <= 0.0) {
                    $curfont = $this->font->getCurrentFont();
                    $fontHeight = $curfont['height'];
                    $rowheight = $this->toUnit($fontHeight);
                }
                // Each closed row advances the cursor by rowheight + cellspacing
                // (parseHTMLTagCLOSEtr); the table opening also advances by one
                // cellspacing (parseHTMLTagOPENtable).
                $height += $rowheight + $tablecellspacingv;
                if ($rowcount === 0) {
                    $height += $tablecellspacingv;
                }
                ++$rowcount;
                $rowheight = 0.0;
                $inrow = false;
            }
        }

        $hrc['dom'] = $savedDom;
        $hrc['ancestorcache'] = $savedAncestorCache;
        $hrc['inheritcache'] = $savedInheritCache;
        unset($hrc['labelforcache']);
        if ($savedLabelForCache !== null) {
            $hrc['labelforcache'] = $savedLabelForCache;
        }
        $this->restoreHTMLCallerFontState($callerfont);

        return $height;
    }

    /**
     * Replay stored table-header HTML at the current row position, with the font of
     * the table node.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the table node, or -1 to keep the active font.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function replayHTMLTableHead(
        array &$hrc,
        string $thead,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        int $tablekey = -1,
    ): string {
        if ($thead === '') {
            return '';
        }

        // The header rows inherit the font of their table, not the font left active
        // by the last rendered row.
        $callerfont = $this->captureHTMLCallerFontState();
        $this->selectHTMLTableFont($hrc, $tablekey);
        $theadh = $this->measureHTMLCellRenderedHeight($thead, $tpx, $tpy, $tpw, $tph);

        // The header is replayed at the top of each continuation page and is already
        // present once in the structure tree. Tagging is suspended during the replay
        // and the replayed header is emitted as an Artifact.
        $savedPdfuaMode = $this->suspendPdfUaTagging();
        try {
            $rendered = $this->getHTMLCell($thead, $tpx, $tpy, $tpw, $tph);
        } finally {
            $this->resumePdfUaTagging($savedPdfuaMode);
            $this->restoreHTMLCallerFontState($callerfont);
        }

        $out = $this->tagPdfUaArtifactContent($rendered);
        if ($theadh > 0.0) {
            $tpy += $theadh;
            $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
        }

        return $out;
    }

    /**
     * Create a fresh HTML render context bound to the given DOM.
     *
     * @param array<int, THTMLDOMNode> $dom HTML DOM array.
     *
     * @return THTMLRenderContext
     */
    protected function newHTMLRenderContext(array $dom): array
    {
        /** @var THTMLRenderContext $hrc */
        $hrc = [
            'cellctx' => [
                'originx' => 0.0,
                'originy' => 0.0,
                'maxwidth' => 0.0,
                'maxheight' => 0.0,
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
        // Assigned after the literal to keep the THTMLRenderContext coercion
        // above: the seed omits the keys initHTMLCellContext() fills in.
        $hrc['dom'] = $dom;

        return $hrc;
    }

    /**
     * Compute the content-box geometry of an HTML cell in user units.
     *
     * Resolves the effective cell width (falling back to the maximum
     * available width at the given abscissa when not positive) and converts
     * the cell context margins and paddings (in internal points) into the
     * offsets that locate and size the content area.
     *
     * @param float    $posx    Abscissa of the cell upper-left corner.
     * @param float    $posy    Ordinate of the cell upper-left corner.
     * @param float    $width   Cell width (not positive = maximum available width).
     * @param float    $height  Cell height (not positive = automatic).
     * @param TCellDef $cellctx Cell parameters for padding, margin etc.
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
     * } Effective cell width, vertical margin+padding extent and content
     *   area origin and size, all in user units.
     */
    protected function getHTMLCellContentBox(
        float $posx,
        float $posy,
        float $width,
        float $height,
        array $cellctx,
    ): array {
        $cellwidth = $width;
        if ($cellwidth <= 0.0) {
            $cellwidth = $this->toUnit($this->cellMaxWidth($this->toPoints($posx), $cellctx));
        }

        $offsetx = $this->toUnit($cellctx['margin']['L'] + $cellctx['padding']['L']);
        $offsety = $this->toUnit($cellctx['margin']['T'] + $cellctx['padding']['T']);
        $offsetw = $this->toUnit(
            $cellctx['margin']['L'] + $cellctx['margin']['R'] + $cellctx['padding']['L'] + $cellctx['padding']['R'],
        );
        $offseth = $this->toUnit(
            $cellctx['margin']['T'] + $cellctx['margin']['B'] + $cellctx['padding']['T'] + $cellctx['padding']['B'],
        );

        return [
            'cellwidth' => $cellwidth,
            'offseth' => $offseth,
            'contentx' => $posx + $offsetx,
            'contenty' => $posy + $offsety,
            'contentw' => \max(0.0, $cellwidth - $offsetw),
            'contenth' => $height > 0 ? \max(0.0, $height - $offseth) : 0.0,
        ];
    }

    /**
     * Measure the actual rendered height consumed by an HTML cell fragment.
     *
     * Follows the getHTMLCell() rendering flow and discards the output, so
     * callers can advance cursors by the real rendered height.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     *
     * @param array<string, mixed>|null $cell
     * @param array<int|string, array<array-key, array<array-key, int>|float|int|string>|float|string> $styles
     */
    protected function measureHTMLCellRenderedHeight(
        string $html,
        float $posx = 0,
        float $posy = 0,
        float $width = 0,
        float $height = 0,
        ?array $cell = null,
        array $styles = [],
    ): float {
        $callerfont = $this->captureHTMLCallerFontState();

        $dom = $this->getHTMLDOM($html);

        $hrc = $this->newHTMLRenderContext($dom);

        $styles = $this->normalizeCellSideStyles($styles);
        /** @var TCellDef|null $cellForPadding */
        $cellForPadding = $cell;
        $cellctx = $this->adjustMinCellPadding($styles, $cellForPadding);

        $cbox = $this->getHTMLCellContentBox($posx, $posy, $width, $height, $cellctx);
        $contentx = $cbox['contentx'];
        $contenty = $cbox['contenty'];
        $contentw = $cbox['contentw'];
        $contenth = $cbox['contenth'];

        $tpx = $contentx;
        $tpy = $contenty;
        $tpw = $contentw;
        $tph = $contenth;

        $this->initHTMLCellContext($hrc, $contentx, $contenty, $contentw, $contenth);
        // Measurement renders into a discarded buffer: PDF/UA tagging is suspended
        // so this pass adds no structure elements and does not advance the MCID
        // counter.
        $savedPdfuaMode = $this->suspendPdfUaTagging();
        $savedSinglePage = $this->htmlSinglePage;
        $this->htmlSinglePage = true;
        ++$this->htmlDiscardDepth;
        try {
            $this->renderHTMLCellFragments($hrc, $tpx, $tpy, $tpw, $tph, static function (string $fragment): void {
                unset($fragment);
            });
        } finally {
            --$this->htmlDiscardDepth;
            $this->htmlSinglePage = $savedSinglePage;
            $this->resumePdfUaTagging($savedPdfuaMode);
        }

        $this->clearHTMLCellContext($hrc);
        $this->restoreHTMLCallerFontState($callerfont);

        return \max(0.0, $tpy - $contenty);
    }

    /**
     * Inject explicit COL widths into a serialized table-header fragment so
     * replayed headers on continuation pages use the same column geometry
     * computed for the original table.
     *
     * The table tag of the fragment is marked with data-tcpdf-headreplay: its COL
     * widths are used as they are (see getHTMLTableReplayColWidths()) and its margins
     * and padding are dropped (see parseHTMLAttributesHeadReplay()), as the fragment is
     * drawn at the content edge of the table it repeats.
     *
     * @param array<int, float> $colwidths
     */
    protected function injectHTMLTableHeadColWidths(string $thead, array $colwidths): string
    {
        if ($thead === '' || $colwidths === []) {
            return $thead;
        }

        if (\str_contains($thead, 'data-tcpdf-colwidths="1"')) {
            return $thead;
        }

        $tablePos = \strpos($thead, '<table');
        if ($tablePos === false) {
            return $thead;
        }

        $tagEnd = \strpos($thead, '>', $tablePos);
        if ($tagEnd === false) {
            return $thead;
        }

        // Serialize widths in points: the values are re-parsed with the CSS unit
        // ratios (e.g. 1px = 0.75pt), which can differ from the document unit ratio.
        $colgroup = '<colgroup data-tcpdf-colwidths="1">';
        foreach ($colwidths as $width) {
            if ($width <= 0.0) {
                continue;
            }

            $colgroup .= \sprintf('<col style="width:%.6Fpt;" />', $this->toPoints($width));
        }

        $colgroup .= '</colgroup>';

        return (
            \substr($thead, 0, $tablePos + 6)
            . ' data-tcpdf-headreplay="1"'
            . \substr($thead, $tablePos + 6, $tagEnd + 1 - ($tablePos + 6))
            . $colgroup
            . \substr($thead, $tagEnd + 1)
        );
    }

    /**
     * Estimate rendered height for a deferred table-caption fragment, with the font
     * of its table.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the table node.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTableCaptionHeight(array &$hrc, string $caption, int $tablekey): float
    {
        if ($caption === '') {
            return 0.0;
        }

        $callerfont = $this->captureHTMLCallerFontState();
        $this->selectHTMLTableCaptionFont($hrc, $tablekey, $callerfont['family'], $callerfont['size']);
        $dom = $this->getHTMLDOM($caption);
        $savedDom = $hrc['dom'];
        $savedAncestorCache = $hrc['ancestorcache'] ?? [];
        $savedLabelForCache = $hrc['labelforcache'] ?? null;
        $hrc['dom'] = $dom;
        $hrc['ancestorcache'] = [];
        $savedInheritCache = $hrc['inheritcache'] ?? [];
        $hrc['inheritcache'] = [];
        unset($hrc['labelforcache']);

        $height = 0.0;
        foreach (\array_keys($dom) as $key) {
            $elm = $this->getHTMLDOMNode($dom, $key);
            if (
                $elm === null
                || !$elm['tag']
                || !$elm['opening']
                || $elm['value'] === ''
                || $elm['value'] !== 'caption'
            ) {
                continue;
            }

            $elmMargin2 = $elm['margin'];
            $padTop = isset($elm['padding']['T']) ? $elm['padding']['T'] : 0.0;
            $padBottom = isset($elm['padding']['B']) ? $elm['padding']['B'] : 0.0;
            $height =
                $this->getHTMLLineAdvance($hrc, $key)
                + $padTop
                + $padBottom
                + ($elmMargin2['T'] ?? 0.0)
                + ($elmMargin2['B'] ?? 0.0);
            break;
        }

        $hrc['dom'] = $savedDom;
        $hrc['ancestorcache'] = $savedAncestorCache;
        $hrc['inheritcache'] = $savedInheritCache;
        unset($hrc['labelforcache']);
        if ($savedLabelForCache !== null) {
            $hrc['labelforcache'] = $savedLabelForCache;
        }
        $this->restoreHTMLCallerFontState($callerfont);

        return $height;
    }

    /**
     * Select the font of a table node, used by the HTML fragments replayed for the
     * table (caption and header rows).
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the table node.
     *
     * @return bool True when the table node exists and its font is selected.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function selectHTMLTableFont(array &$hrc, int $tablekey): bool
    {
        $table = $tablekey >= 0 ? $this->getHTMLDOMNode($hrc['dom'], $tablekey) : null;
        if ($table === null || !$table['tag'] || !$table['opening']) {
            return false;
        }

        $this->getHTMLFontMetric($hrc, $tablekey);

        return true;
    }

    /**
     * Select the font of a table for its caption: the font of the table node, or the
     * base font at the given size when the node is not available.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the table node.
     * @param string $family Font family used when the HTML context has no base font.
     * @param float $size Font size used when the table node is not available.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function selectHTMLTableCaptionFont(array &$hrc, int $tablekey, string $family, float $size): void
    {
        if ($this->selectHTMLTableFont($hrc, $tablekey)) {
            return;
        }

        $basefont = $hrc['cellctx']['basefont'];
        $this->font->insert($this->pon, $basefont !== '' ? $basefont : $family, '', $size);
    }

    /**
     * Replay deferred bottom caption HTML at the current table cursor.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function replayHTMLTableCaption(
        array &$hrc,
        string $caption,
        int $tablekey,
        float &$tpx,
        float &$tpy,
        float &$tpw,
    ): string {
        if ($caption === '') {
            return '';
        }

        // The caption inherits the font of its table, not the font left active by
        // the content before the table.
        $callerfont = $this->captureHTMLCallerFontState();
        $this->selectHTMLTableCaptionFont($hrc, $tablekey, $callerfont['family'], $callerfont['size']);

        $tmph = 0.0;
        $out = $this->getHTMLCell($caption, $tpx, $tpy, $tpw, $tmph);
        $this->restoreHTMLCallerFontState($callerfont);
        $captionh = $this->estimateHTMLTableCaptionHeight($hrc, $caption, $tablekey);
        if ($captionh > 0.0) {
            $tpy += $captionh;
            $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
        }

        return $out;
    }

    /**
     * Estimate the total rendered height for a table row starting at the given TR node.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTableRowHeight(array &$hrc, int $trkey): float
    {
        return $this->estimateHTMLTableRowCells($hrc, $trkey)['height'];
    }

    /**
     * Estimates the heights of a table row starting at the given TR node: 'height' of
     * all its cells, 'ownheight' of the cells that span one row only (both the current
     * font height for a row without such cells), 'spans' with the number of rows
     * and the height of each cell that spans more rows, and 'firstpart' of the
     * largest cell padding and first lines kept together by the orphans property.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @return array{
     *     height: float,
     *     ownheight: float,
     *     spans: list<array{rows: int, height: float}>,
     *     firstpart: float,
     * }
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTableRowCells(array &$hrc, int $trkey): array
    {
        $callerfont = $this->captureHTMLCallerFontState();

        try {
            $dom = &$hrc['dom'];

            if (!isset($dom[$trkey]) || !$dom[$trkey]['tag'] || !$dom[$trkey]['opening']) {
                return ['height' => 0.0, 'ownheight' => 0.0, 'spans' => [], 'firstpart' => 0.0];
            }

            // Fetch the parent-table per-column widths and cellpadding fallback to
            // measure the wrapped text height inside each cell, so the estimate
            // accounts for multi-line cell content.
            $tableColWidths = [];
            $tableGrid = [];
            $tableCellPad = 0.0;
            $tableCellSpacing = 0.0;
            $parentTableKey = $dom[$trkey]['parent'];
            if (
                $parentTableKey > 0
                && isset($dom[$parentTableKey])
                && $dom[$parentTableKey]['tag']
                && \in_array($dom[$parentTableKey]['value'], ['table', 'tablehead'], true)
            ) {
                if (isset($dom[$parentTableKey]['pendingcolwidths'])) {
                    $tableColWidths = $dom[$parentTableKey]['pendingcolwidths'];
                }
                if (isset($dom[$parentTableKey]['pendinggrid'])) {
                    $tableGrid = $dom[$parentTableKey]['pendinggrid'];
                }
                if (isset($dom[$parentTableKey]['pendingcellpadding'])) {
                    $tableCellPad = $dom[$parentTableKey]['pendingcellpadding'];
                }
                $tableNode = $this->getHTMLDOMNode($dom, $parentTableKey);
                if ($tableNode !== null) {
                    $tableCellSpacing = $this->getHTMLTableCellSpacingH($tableNode);
                }
            }

            $rowheight = 0.0;
            $ownheight = 0.0;
            $firstpart = 0.0;
            $spans = [];
            $depth = 0;
            $colidx = -1;
            $numel = \count($dom);
            for ($key = $trkey + 1; $key < $numel; ++$key) {
                $elm = $dom[$key] ?? null;
                if (!\is_array($elm)) {
                    continue;
                }

                if (!$elm['tag'] || $elm['value'] === '') {
                    continue;
                }

                if ($elm['opening'] && $elm['value'] === 'tr') {
                    if ($depth === 0 && isset($elm['closekey'])) {
                        // skip a nested row; nothing after an unmatched one is counted
                        if ($elm['closekey'] <= $key) {
                            break;
                        }

                        $key = $elm['closekey'];
                        continue;
                    }

                    ++$depth;
                    continue;
                }

                if (!$elm['opening'] && $elm['value'] === 'tr') {
                    if ($depth === 0) {
                        break;
                    }

                    --$depth;
                    continue;
                }

                if ($depth > 0) {
                    continue;
                }

                if (!$elm['opening'] || $elm['value'] !== 'td' && $elm['value'] !== 'th') {
                    continue;
                }

                $elm = $this->getHTMLDOMNode($dom, $key);
                if ($elm === null) {
                    continue;
                }

                ++$colidx;

                // Determine the cell's content area width for line-wrap measurement,
                // applying the table's cellpadding HTML attribute fallback on the
                // sides without explicit CSS padding, mirroring parseHTMLTagOPENtd.
                $padding = $this->getHTMLTableCellPaddingWithDefault($elm, $tableCellPad);
                $padL = $padding['L'];
                $padR = $padding['R'];
                $padT = $padding['T'];
                $padB = $padding['B'];

                // A spanning cell is as wide as its columns and the spacing between them.
                [$firstcol, $colspan] = $tableGrid[$key] ?? [$colidx, 1];
                $colidx = $firstcol + $colspan - 1;
                $colwidth = 0.0;
                for ($idx = $firstcol; $idx <= $colidx; ++$idx) {
                    $colwidth += $tableColWidths[$idx] ?? 0.0;
                }
                $colwidth += ($colspan - 1) * $tableCellSpacing;
                $contentWidth = \max(0.0, $colwidth - $padL - $padR);

                $cellInner = $this->estimateHTMLCellContentHeight($hrc, $key, $contentWidth);
                $elmMargin = $elm['margin'];
                $cellh = $cellInner + $padT + $padB + ($elmMargin['T'] ?? 0.0) + ($elmMargin['B'] ?? 0.0);
                if ($elm['height'] > 0) {
                    $cellh = \max($cellh, $elm['height']);
                }

                $rowheight = \max($rowheight, $cellh);
                $firstpart = \max(
                    $firstpart,
                    $padT + $padB + ($elmMargin['T'] ?? 0.0) + $this->estimateHTMLCellFirstLinesHeight($hrc, $key),
                );
                $rowspan = $this->getHTMLTableCellSpanAttr($elm, 'rowspan');
                if ($rowspan > 1) {
                    $spans[] = ['rows' => $rowspan, 'height' => $cellh];
                } else {
                    $ownheight = \max($ownheight, $cellh);
                }
            }

            $curfont = $this->font->getCurrentFont();
            $fontHeight = $this->toUnit($curfont['height']);
            if ($rowheight <= 0.0) {
                $rowheight = $fontHeight;
            }

            if ($ownheight <= 0.0) {
                $ownheight = $fontHeight;
            }

            return ['height' => $rowheight, 'ownheight' => $ownheight, 'spans' => $spans, 'firstpart' => $firstpart];
        } finally {
            $this->restoreHTMLCallerFontState($callerfont);
        }
    }

    /**
     * Returns the height of the first lines of a TD/TH cell that the orphans property
     * keeps together: the line advance of the first text of the cell times its
     * orphans value, or 0 when the cell has no text.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLCellFirstLinesHeight(array &$hrc, int $cellkey): float
    {
        $endkey = $this->findHTMLClosingTagIndex($hrc['dom'], $cellkey);
        for ($key = $cellkey + 1; $key < $endkey; ++$key) {
            $node = $hrc['dom'][$key] ?? null;
            if (!\is_array($node) || $node['tag'] || \trim($node['value']) === '') {
                continue;
            }

            $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
            if ($elm === null || \trim($this->normalizeHTMLText($hrc, $elm['value'], $key)) === '') {
                continue;
            }

            return \max(1, (int) $elm['orphans']) * $this->getHTMLLineAdvance($hrc, $key);
        }

        return 0.0;
    }

    /**
     * Estimate the height of a single TD/TH cell's inner content for the given
     * content-area width (already net of padding). Walks inline text fragments
     * and common inline tags to measure wrapped line count.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLCellContentHeight(array &$hrc, int $cellkey, float $width): float
    {
        $callerfont = $this->captureHTMLCallerFontState();

        try {
            $dom = &$hrc['dom'];

            if (!isset($dom[$cellkey]) || !$dom[$cellkey]['tag'] || !$dom[$cellkey]['opening']) {
                return 0.0;
            }

            $endkey = $this->findHTMLClosingTagIndex($dom, $cellkey);
            if ($endkey <= $cellkey) {
                return $this->getHTMLLineAdvance($hrc, $cellkey);
            }

            $lineadvance = $this->getHTMLLineAdvance($hrc, $cellkey);
            $height = 0.0;
            $inlinewidth = 0.0;
            $inlineadvance = 0.0;
            $hasinlinecontent = false;
            // Stack of open nested block elements carrying an explicit CSS
            // height, mirroring the min-height policy of closeHTMLBlock().
            /** @var array<int, array{minheight: float, starth: float}> $blockminstack */
            $blockminstack = [];

            for ($key = $cellkey + 1; $key < $endkey; ++$key) {
                $elm = $this->getHTMLDOMNode($dom, $key);
                if (!\is_array($elm)) {
                    continue;
                }

                if (!$elm['tag']) {
                    $text = $elm['value'];
                    if ($text === '') {
                        continue;
                    }

                    $text = $this->normalizeHTMLText($hrc, $text, $key);
                    if ($text === '') {
                        continue;
                    }

                    $forcedir = $elm['dir'] === 'rtl' ? 'R' : '';
                    $this->getHTMLFontMetric($hrc, $key);
                    $ordarr = [];
                    $dim = $this->getHTMLDefaultTextDims();
                    $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);

                    $fragmentadvance = $this->getHTMLLineAdvance($hrc, $key);
                    if ($width <= 0.0 || $ordarr === []) {
                        $inlineadvance = \max($inlineadvance, $fragmentadvance);
                        $hasinlinecontent = true;
                        continue;
                    }

                    $lines = $this->splitLines($ordarr, $dim, $this->toPoints($width), $this->toPoints($inlinewidth));
                    if ($lines === []) {
                        continue;
                    }

                    $inlineadvance = \max($inlineadvance, $fragmentadvance);
                    $hasinlinecontent = true;
                    if (\count($lines) === 1) {
                        $lineWidth = $lines[0]['totwidth'] ?? null;
                        $inlinewidth += $this->toUnit(\is_numeric($lineWidth) ? $lineWidth : 0.0);
                        continue;
                    }

                    $height += $inlineadvance;

                    $lastline = \count($lines) - 1;
                    if ($lastline > 1) {
                        $height += ($lastline - 1) * $fragmentadvance;
                    }

                    $lastWidth = $lines[$lastline]['totwidth'] ?? null;
                    $inlinewidth = $this->toUnit(\is_numeric($lastWidth) ? $lastWidth : 0.0);
                    $inlineadvance = $fragmentadvance;
                    $hasinlinecontent = true;
                    continue;
                }

                if ($elm['opening']) {
                    if ($elm['value'] === 'br') {
                        $state = $this->flushHTMLInlineLine(
                            $height,
                            $inlineadvance,
                            $hasinlinecontent,
                            $lineadvance,
                            true,
                        );
                        $height = $state['height'];
                        $inlinewidth = $state['inlinewidth'];
                        $inlineadvance = $state['inlineadvance'];
                        $hasinlinecontent = $state['hasinlinecontent'];
                        continue;
                    }

                    if ($elm['value'] === 'img') {
                        $state = $this->flushHTMLInlineLine($height, $inlineadvance, $hasinlinecontent, $lineadvance);
                        $height = $state['height'];
                        $inlinewidth = $state['inlinewidth'];
                        $inlineadvance = $state['inlineadvance'];
                        $hasinlinecontent = $state['hasinlinecontent'];
                        $imgdim = $this->getHTMLResolvedImageDimensions($elm, $lineadvance, $width);
                        $height += $imgdim['height'];
                        continue;
                    }

                    if ($elm['value'] === 'table' || $elm['value'] === 'tablehead') {
                        // A nested table is measured row by row with its own column widths.
                        $state = $this->flushHTMLInlineLine($height, $inlineadvance, $hasinlinecontent, $lineadvance);
                        $height = $state['height'];
                        $inlinewidth = $state['inlinewidth'];
                        $inlineadvance = $state['inlineadvance'];
                        $hasinlinecontent = $state['hasinlinecontent'];
                        $elmMargin = $elm['margin'];
                        $elmPadding = $elm['padding'];
                        $tableh =
                            ($elmPadding['T'] ?? 0.0)
                            + $this->estimateHTMLNestedTableHeight($hrc, $key, $width)
                            + ($elmPadding['B'] ?? 0.0);
                        if ($elm['height'] > 0.0) {
                            $tableh = \max(
                                $tableh,
                                $elm['height'] + ($elmPadding['T'] ?? 0.0) + ($elmPadding['B'] ?? 0.0),
                            );
                        }

                        $height += ($elmMargin['T'] ?? 0.0) + $tableh + ($elmMargin['B'] ?? 0.0);
                        $key = $this->findHTMLClosingTagIndex($dom, $key);
                        continue;
                    }

                    if (\in_array($elm['value'], self::HTML_BLOCK_TAGS, true)) {
                        $state = $this->flushHTMLInlineLine($height, $inlineadvance, $hasinlinecontent, $lineadvance);
                        $height = $state['height'];
                        $inlinewidth = $state['inlinewidth'];
                        $inlineadvance = $state['inlineadvance'];
                        $hasinlinecontent = $state['hasinlinecontent'];
                        $elmMargin = $elm['margin'];
                        $elmPadding = $elm['padding'];
                        $height += ($elmMargin['T'] ?? 0.0) + ($elmPadding['T'] ?? 0.0);
                        if (!$elm['self']) {
                            $minblockheight = 0.0;
                            if ($elm['height'] > 0.0) {
                                $minblockheight =
                                    $elm['height'] + ($elmPadding['T'] ?? 0.0) + ($elmPadding['B'] ?? 0.0);
                            }
                            $blockminstack[] = [
                                'minheight' => $minblockheight,
                                'starth' => $height - ($elmPadding['T'] ?? 0.0),
                            ];
                        }
                    }

                    continue;
                }

                // Closing tag.
                if (\in_array($elm['value'], self::HTML_BLOCK_TAGS, true)) {
                    $state = $this->flushHTMLInlineLine($height, $inlineadvance, $hasinlinecontent, $lineadvance);
                    $height = $state['height'];
                    $inlinewidth = $state['inlinewidth'];
                    $inlineadvance = $state['inlineadvance'];
                    $hasinlinecontent = $state['hasinlinecontent'];
                    $elmMargin = $elm['margin'];
                    $elmPadding = $elm['padding'];
                    $blockmin = \array_pop($blockminstack);
                    if ($blockmin !== null && $blockmin['minheight'] > 0.0) {
                        // Enforce the explicit CSS height of the closing block
                        // as a minimum box height (content may exceed it).
                        $boxheight = $height + ($elmPadding['B'] ?? 0.0) - $blockmin['starth'];
                        if ($boxheight < $blockmin['minheight']) {
                            $height += $blockmin['minheight'] - $boxheight;
                        }
                    }
                    $height += ($elmMargin['B'] ?? 0.0) + ($elmPadding['B'] ?? 0.0);
                }
            }

            $state = $this->flushHTMLInlineLine($height, $inlineadvance, $hasinlinecontent, $lineadvance);
            $height = $state['height'];
            $inlinewidth = $state['inlinewidth'];
            $inlineadvance = $state['inlineadvance'];
            $hasinlinecontent = $state['hasinlinecontent'];

            if ($height <= 0.0) {
                $height = $lineadvance;
            }

            return $height;
        } finally {
            $this->restoreHTMLCallerFontState($callerfont);
        }
    }

    /**
     * Flush current inline fragment metrics into block height.
     *
     * @phpstan-return array{
     *     height: float,
     *     inlinewidth: float,
     *     inlineadvance: float,
     *     hasinlinecontent: bool
     * }
     */
    protected function flushHTMLInlineLine(
        float $height,
        float $inlineadvance,
        bool $hasinlinecontent,
        float $fallbackadvance,
        bool $forceempty = false,
    ): array {
        if ($hasinlinecontent) {
            $height += $inlineadvance > 0.0 ? $inlineadvance : $fallbackadvance;
        } elseif ($forceempty) {
            $height += $fallbackadvance;
        }

        return [
            'height' => $height,
            'inlinewidth' => 0.0,
            'inlineadvance' => 0.0,
            'hasinlinecontent' => false,
        ];
    }

    /**
     * Find the matching closing tag index for an opening DOM tag.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function findHTMLClosingTagIndex(array $dom, int $startkey): int
    {
        $node = $dom[$startkey] ?? null;
        if ($node === null || !$node['tag'] || !$node['opening'] || $node['value'] === '') {
            return $startkey;
        }

        if (isset($node['closekey'])) {
            return $node['closekey'];
        }

        $tag = $node['value'];
        $depth = 0;
        $numel = \count($dom);
        for ($key = $startkey + 1; $key < $numel; ++$key) {
            $elm = $dom[$key] ?? null;
            if (!\is_array($elm)) {
                continue;
            }

            if (!$elm['tag'] || $elm['value'] === '' || $elm['value'] !== $tag) {
                continue;
            }

            if ($elm['opening']) {
                ++$depth;
                continue;
            }

            if ($depth === 0) {
                return $key;
            }

            --$depth;
        }

        return $startkey;
    }

    /**
     * Estimate the rendered height of plain HTML text for the available width.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTextHeight(array &$hrc, int $key, string $text, float $width): float
    {
        $callerfont = $this->captureHTMLCallerFontState();

        try {
            $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
            if (!\is_array($elm)) {
                return 0.0;
            }

            $text = $this->normalizeHTMLText($hrc, $text, $key);
            if ($text === '') {
                return 0.0;
            }

            $forcedir = $elm['dir'] === 'rtl' ? 'R' : '';
            $this->getHTMLFontMetric($hrc, $key);
            $ordarr = [];
            $dim = $this->getHTMLDefaultTextDims();
            $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);

            $lineadvance = $this->getHTMLLineAdvance($hrc, $key);
            if ($width <= 0.0 || $ordarr === []) {
                return $lineadvance;
            }

            $lines = $this->splitLines($ordarr, $dim, $this->toPoints($width));
            return \max($lineadvance, \count($lines) * $lineadvance);
        } finally {
            $this->restoreHTMLCallerFontState($callerfont);
        }
    }

    /**
     * Whether the leading text of a list item would be moved to the next region
     * by the orphans and widows rules of splitHTMLTextForVerticalFit(), leaving
     * the list marker alone in the current region.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM key of the opening li tag.
     * @param float $tpy Current ordinate.
     * @param float $width Available line width.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Throwable
     */
    protected function isHTMLListItemTextDeferred(array &$hrc, int $key, float $tpy, float $width): bool
    {
        $li = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($li)) {
            return false;
        }

        // Vertical offset added by openHTMLBlock() before the item text starts.
        $offset = $li['padding']['T'] ?? 0.0;
        if ($tpy > $hrc['cellctx']['originy']) {
            $marginTop = $li['margin']['T'] ?? 0.0;
            $collapsed = \min($hrc['cellctx']['pendingblockmarginb'], $marginTop);
            $offset += $marginTop + $this->getHTMLTagVSpace($hrc, $key, 0) - \max(0.0, $collapsed);
        }

        $remaining = $this->getHTMLRemainingHeight($hrc, $tpy) - \max(0.0, $offset);
        $numel = \count($hrc['dom']);
        for ($idx = $key + 1; $idx < $numel; ++$idx) {
            $elm = $this->getHTMLDOMNode($hrc['dom'], $idx);
            if (!\is_array($elm)) {
                return false;
            }

            if ($elm['tag']) {
                if (
                    !$elm['opening']
                    || \in_array($elm['value'], self::HTML_BLOCK_TAGS, true)
                    || \in_array($elm['value'], ['img', 'input', 'output', 'select', 'textarea'], true)
                ) {
                    return false;
                }

                continue;
            }

            $text = $this->normalizeHTMLText($hrc, $elm['value'], $idx);
            if (\trim($text) === '') {
                continue;
            }

            $lineadvance = $this->getHTMLLineAdvance($hrc, $idx);
            if ($lineadvance <= 0.0) {
                return false;
            }

            $fit = \max(1, (int) \floor(($remaining + self::WIDTH_TOLERANCE) / $lineadvance));
            $orphans = \max(1, (int) $elm['orphans']);
            $widows = \max(1, (int) $elm['widows']);
            if ($fit >= ($orphans + $widows) || !$this->hasHTMLTextBreakOpportunity($hrc, $idx, $text)) {
                // Enough room for any split, or the text cannot be split.
                return false;
            }

            $height = $this->estimateHTMLTextHeight($hrc, $idx, $elm['value'], $width);
            $lines = (int) \round($height / $lineadvance);
            if ($lines <= $fit) {
                return false;
            }

            if (($lines - $fit) < $widows) {
                $fit = \max(0, $lines - $widows);
            }

            return $fit < $orphans;
        }

        return false;
    }

    /**
     * Number of visible text rows of a textarea.
     *
     * @param array<string, mixed> $attr Element attributes.
     */
    protected function getHTMLTextareaRows(array $attr): int
    {
        return isset($attr['rows']) && \is_numeric($attr['rows']) ? \max(1, (int) $attr['rows']) : 3;
    }

    /**
     * Number of visible rows of a select element: 1 for a combo box.
     *
     * @param array<string, mixed> $attr Attributes of the select element.
     */
    protected function getHTMLSelectRows(array $attr): int
    {
        $size = isset($attr['size']) && \is_numeric($attr['size']) ? (int) $attr['size'] : 0;
        if (!$this->isHTMLBooleanAttributeEnabled($attr, 'multiple') && $size <= 1) {
            return 1;
        }

        return \max(1, $size);
    }

    /**
     * Height of a submit, reset or button input.
     *
     * @param THTMLAttrib $elm DOM element.
     * @param float $lineheight Current line advance.
     */
    protected function getHTMLInputButtonHeight(array $elm, float $lineheight): float
    {
        $padTop = isset($elm['padding']['T']) ? $elm['padding']['T'] : 0.0;
        $padBottom = isset($elm['padding']['B']) ? $elm['padding']['B'] : 0.0;
        return \max($lineheight, $lineheight + $padTop + $padBottom);
    }

    /**
     * Estimate the height of an inline form control or image.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM key of the opening tag.
     * @param float $width Available line width.
     *
     * @return float Height, or 0 when the element is not a placed inline box.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLInlineBoxHeight(array &$hrc, int $key, float $width): float
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm) || !$elm['tag'] || !$elm['opening']) {
            return 0.0;
        }

        $attrStr = [];
        foreach ($elm['attribute'] as $attrName => $attrValue) {
            if (!\is_string($attrValue)) {
                continue;
            }

            $attrStr[$attrName] = $attrValue;
        }

        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
        switch ($elm['value']) {
            case 'img':
                if (($attrStr['src'] ?? '') === '') {
                    return $lineheight;
                }

                $imgdim = $this->getHTMLResolvedImageDimensions($elm, $lineheight, $width);
                return \max($lineheight, $imgdim['height']);
            case 'textarea':
                return $lineheight * (float) $this->getHTMLTextareaRows($elm['attribute']);
            case 'select':
                return $lineheight * (float) $this->getHTMLSelectRows($attrStr);
            case 'button':
                return $this->getHTMLInputButtonHeight($elm, $lineheight);
            case 'input':
                $type = \strtolower(\trim($attrStr['type'] ?? ''));
                if ($type === 'hidden') {
                    return 0.0;
                }

                if ($type === 'submit' || $type === 'button' || $type === 'reset') {
                    return $this->getHTMLInputButtonHeight($elm, $lineheight);
                }

                return $lineheight;
            default:
                return 0.0;
        }
    }

    /**
     * Estimate the rendered height of a table: its captions, its own rows and the
     * vertical cell spacing around them. Nested tables are measured with the cell
     * that holds them.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTableHeight(array &$hrc, int $tablekey): float
    {
        $dom = &$hrc['dom'];
        $table = $this->getHTMLDOMNode($dom, $tablekey);
        if ($table === null || !$table['tag'] || !$table['opening']) {
            return 0.0;
        }

        $height =
            $this->estimateHTMLTableCaptionHeight($hrc, $table['caption-top-html'] ?? '', $tablekey)
            + $this->estimateHTMLTableCaptionHeight($hrc, $table['caption-bottom-html'] ?? '', $tablekey);

        $endkey = $this->findHTMLClosingTagIndex($dom, $tablekey);
        $rows = 0;
        $depth = 0;
        for ($key = $tablekey + 1; $key < $endkey; ++$key) {
            $elm = $this->getHTMLDOMNode($dom, $key);
            if ($elm === null || !$elm['tag']) {
                continue;
            }

            if ($elm['value'] === 'table' || $elm['value'] === 'tablehead') {
                $depth += $elm['opening'] ? 1 : -1;
                continue;
            }

            if ($depth > 0 || !$elm['opening'] || $elm['value'] !== 'tr') {
                continue;
            }

            $height += $this->estimateHTMLTableRowHeight($hrc, $key);
            ++$rows;
        }

        return $height + (($rows + 1) * $this->getHTMLTableCellSpacingV($table));
    }

    /**
     * Estimate the rendered height of a table that may not be open yet. A table
     * without a pending layout is measured with the layout it gets in a container
     * of the given width; the DOM node is left unchanged.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM index of the opening <table> or <tablehead> tag.
     * @param float $width Width of the container of the table.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLNestedTableHeight(array &$hrc, int $tablekey, float $width): float
    {
        $node = $hrc['dom'][$tablekey] ?? null;
        if ($node === null || \array_key_exists('pendingcolwidths', $node)) {
            return $this->estimateHTMLTableHeight($hrc, $tablekey);
        }

        $table = $this->getHTMLDOMNode($hrc['dom'], $tablekey);
        if ($table === null || !$table['tag'] || !$table['opening']) {
            return 0.0;
        }

        $hrc['dom'][$tablekey] = $this->getHTMLTableLayoutNode(
            $hrc['dom'],
            $tablekey,
            $table,
            $width,
            $hrc['cellctx']['basefont'],
        );

        try {
            return $this->estimateHTMLTableHeight($hrc, $tablekey);
        } finally {
            $hrc['dom'][$tablekey] = $node;
        }
    }

    /**
     * Estimate the height of a nobr subtree so it can be moved intact to a new region.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLNobrHeight(array &$hrc, int $startkey, float $width): float
    {
        $callerfont = $this->captureHTMLCallerFontState();

        try {
            $dom = &$hrc['dom'];

            if (!isset($dom[$startkey]) || !$dom[$startkey]['tag'] || !$dom[$startkey]['opening']) {
                return 0.0;
            }

            $starttag = $dom[$startkey]['value'];
            if ($starttag === 'tr') {
                return $this->estimateHTMLTableRowHeight($hrc, $startkey);
            }

            if ($starttag === 'table' || $starttag === 'tablehead') {
                return $this->estimateHTMLNestedTableHeight($hrc, $startkey, $width);
            }

            $endkey = $this->findHTMLClosingTagIndex($dom, $startkey);
            if ($endkey <= $startkey) {
                return 0.0;
            }

            $height = 0.0;
            for ($key = $startkey + 1; $key < $endkey; ++$key) {
                $elm = $this->getHTMLDOMNode($dom, $key);
                if (!\is_array($elm)) {
                    continue;
                }

                if (!$elm['tag']) {
                    $text = $elm['value'];
                    $height += $this->estimateHTMLTextHeight($hrc, $key, $text, $width);
                    continue;
                }

                if ($elm['opening']) {
                    if ($elm['value'] === 'br') {
                        $height += $this->getHTMLLineAdvance($hrc, $key);
                        continue;
                    }

                    if ($elm['value'] === 'img') {
                        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
                        $imgdim = $this->getHTMLResolvedImageDimensions($elm, $lineheight, $width);
                        $height += $imgdim['height'];
                        continue;
                    }

                    if ($elm['value'] === 'input' || $elm['value'] === 'output') {
                        $height += $this->estimateHTMLTextHeight(
                            $hrc,
                            $key,
                            $this->getHTMLInputDisplayValue($elm),
                            $width,
                        );
                        continue;
                    }

                    if ($elm['value'] === 'select') {
                        $selectDisplay = $this->getHTMLSelectDisplayValue($elm);
                        $height += $this->estimateHTMLTextHeight($hrc, $key, $selectDisplay, $width);
                        continue;
                    }

                    if ($elm['value'] === 'textarea') {
                        $value = isset($elm['attribute']['value']) && $elm['attribute']['value'] !== ''
                            ? $elm['attribute']['value']
                            : '';
                        if (!\is_string($value)) {
                            $value = '';
                        }
                        $height += $this->estimateHTMLTextHeight($hrc, $key, $value, $width);
                        continue;
                    }

                    if ($elm['value'] === 'table' || $elm['value'] === 'tablehead') {
                        $height += $this->estimateHTMLNestedTableHeight($hrc, $key, $width);
                        $key = $this->findHTMLClosingTagIndex($dom, $key);
                        continue;
                    }
                }

                if (\in_array($elm['value'], self::HTML_BLOCK_TAGS, true)) {
                    $elmMargin = $elm['margin'];
                    $elmPadding = $elm['padding'];
                    if ($elm['opening']) {
                        $height += ($elmMargin['T'] ?? 0.0) + ($elmPadding['T'] ?? 0.0);
                    } else {
                        $height += ($elmMargin['B'] ?? 0.0) + ($elmPadding['B'] ?? 0.0);
                    }
                }
            }

            if ($height <= 0.0) {
                $height = $this->getHTMLLineAdvance($hrc, $startkey);
            }

            return $height;
        } finally {
            $this->restoreHTMLCallerFontState($callerfont);
        }
    }

    /**
     * Return the remaining vertical space in the current region or explicit cell box.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function getHTMLRemainingHeight(array &$hrc, float $tpy): float
    {
        $region = $this->page->getRegion();
        $regionY = $region['RY'];
        $regionH = $region['RH'];
        $remaining = $regionY + $regionH - $tpy;

        $cellCtx = $hrc['cellctx'];
        if ($cellCtx['maxheight'] > 0.0) {
            $remaining = \min($remaining, $cellCtx['originy'] + $cellCtx['maxheight'] - $tpy);
        }

        $lastcell = \array_key_last($hrc['bcellctx']);
        if ($lastcell !== null && $this->isHTMLFragmentingCell($hrc)) {
            // The bottom padding of the cell stays on the page.
            $remaining -= ($hrc['bcellctx'][$lastcell] ?? ['padding' => ['B' => 0.0]])['padding']['B'];
        }

        return \max(0.0, $remaining);
    }

    /**
     * Returns the ordinate of the top of the current flow area: the content top of
     * the current part of a cell of a split table row, or the top of the region.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function getHTMLFlowTop(array $hrc): float
    {
        $regiontop = $this->page->getRegion()['RY'];
        if (!$this->isHTMLFragmentingCell($hrc)) {
            return $regiontop;
        }

        $cellidx = \array_key_last($hrc['bcellctx']);
        $cell = $cellidx === null ? null : $hrc['bcellctx'][$cellidx] ?? null;
        $frag = $hrc['tablestack'][$this->getHTMLFragmentingTableIndex($hrc)]['frag'] ?? null;
        $segment = $cell === null ? null : $frag['segments'][$cell['segindex'] ?? 0] ?? null;
        if ($cell === null || $segment === null) {
            return $regiontop;
        }

        return $segment['top'] + $cell['padding']['T'];
    }

    /**
     * Whether a region break would advance somewhere new: another writable
     * region on the current page, or, on the last region, a fresh page added by
     * the automatic page break.
     *
     * A paragraph taller than its region is split only when there is somewhere
     * for the remainder to go: the lines that fit render in place and the rest
     * continues in the next region or page. On the last region with automatic
     * page break disabled there is nowhere to advance and the paragraph flows
     * in place.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function htmlCanAdvanceRegion(): bool
    {
        if ($this->htmlSinglePage) {
            return false;
        }

        $page = $this->page->getPage();
        $current = (int) $page['currentRegion'];
        if (\array_key_exists($current + 1, $page['region'])) {
            return true;
        }

        return $this->page->isAutoPageBreakEnabled();
    }

    /**
     * Break to the next page region when the required height does not fit.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param string $thead Table header HTML replayed after the break.
     * @param int $tablekey DOM key of the table of the header, or -1 to keep the active font.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function breakHTMLIfNeeded(
        array &$hrc,
        float $requiredh,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        string $thead = '',
        int $tablekey = -1,
    ): string {
        if ($requiredh <= 0.0 || $this->htmlSinglePage) {
            return '';
        }

        if ($this->isHTMLFragmentingCell($hrc)) {
            if ($requiredh <= ($this->getHTMLRemainingHeight($hrc, $tpy) + self::WIDTH_TOLERANCE)) {
                return '';
            }

            $this->advanceHTMLTableCellSegment($hrc, $tpx, $tpy, $tpw, $tph);
            return '';
        }

        $region = $this->page->getRegion();
        $regiontop = $region['RY'];
        $remaining = $this->getHTMLRemainingHeight($hrc, $tpy);
        if ($requiredh <= ($remaining + self::WIDTH_TOLERANCE) || $tpy <= ($regiontop + self::WIDTH_TOLERANCE)) {
            return '';
        }

        $oldRX = $region['RX'];
        $oldRY = $region['RY'];
        $oldRW = $region['RW'];
        $oldpid = (int) $this->page->getPageId();
        $this->pageBreak();
        $region = $this->page->getRegion();
        $newpid = (int) $this->page->getPageId();
        $newRY = $region['RY'];

        // pageBreak() is a no-op when automatic page break is disabled and there
        // is no further region or page: getNextPage() returns the same page and
        // region, and the cursor is left where it is. A real break always changes
        // the page id or the region origin.
        if (
            $newpid === $oldpid
            && \abs($region['RX'] - $oldRX) <= self::WIDTH_TOLERANCE
            && \abs($newRY - $oldRY) <= self::WIDTH_TOLERANCE
        ) {
            return '';
        }

        $rxDelta = $region['RX'] - $oldRX;
        $rwDelta = $region['RW'] - $oldRW;

        $cellCtx = $hrc['cellctx'];
        $cellCtx['originy'] = $newRY;
        $cellCtx['originx'] += $rxDelta;
        $cellCtx['regionoffset'] = ($cellCtx['regionoffset'] ?? 0.0) + $rxDelta;
        // Adapt the writable width to the new region: regions of differing width
        // (no-write page regions) each carry their own RW. Equal-width layouts
        // (multi-column, plain page breaks) have rwDelta == 0 and are untouched.
        if ($cellCtx['maxwidth'] > 0.0 && \abs($rwDelta) > self::WIDTH_TOLERANCE) {
            $cellCtx['maxwidth'] = \max(0.0, $cellCtx['maxwidth'] + $rwDelta);
        }

        $hrc['cellctx'] = $cellCtx;

        $tpy = $newRY;
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);

        return $thead === '' ? '' : $this->replayHTMLTableHead($hrc, $thead, $tpx, $tpy, $tpw, $tph, $tablekey);
    }

    /**
     * Render the partial styled rectangles for all currently-open block-level
     * buffers up to the given vertical position, reset their accumulated
     * content, and return the concatenated PDF code for the caller to emit onto
     * the current page before the page break.
     *
     * Buffers are rendered innermost-first, so nested blocks stay wrapped inside
     * their outer block's rectangle. The caller updates each remaining buffer's
     * `by` to the new region top after the page break. Only the buffers opened at a
     * table cell depth from $mindepth to $maxdepth are flushed.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function flushOpenBlockBuffers(
        array &$hrc,
        float $tpy,
        int $mindepth = 0,
        int $maxdepth = \PHP_INT_MAX,
    ): string {
        if ($hrc['blockbuf'] === []) {
            return '';
        }

        // Extend the partial rectangle bottom to the page region bottom so the
        // styled block (background/border) is continuous across the page break.
        // Each buffer's `by` is reset to the new region top after the break, so
        // the next page's rectangle abuts this one.
        $pageBottom = $tpy + $this->getHTMLRemainingHeight($hrc, $tpy);

        $rendered = '';
        for ($i = \count($hrc['blockbuf']) - 1; $i >= 0; --$i) {
            $blk = $hrc['blockbuf'][$i] ?? null;
            if (!\is_array($blk)) {
                continue;
            }

            $celldepth = $blk['celldepth'];
            if ($celldepth < $mindepth || $celldepth > $maxdepth) {
                continue;
            }

            $openkey = (int) $blk['openkey'];
            // For <table> blocks the outer border ends at the last rendered
            // row's bottom rather than the page region bottom: row borders draw
            // their own horizontals and the next page replays the head with its
            // own top border.
            $isTable = $openkey >= 0 && ($hrc['dom'][$openkey]['value'] ?? '') === 'table';
            $blockBottom = $isTable ? $tpy : $pageBottom;
            $partialHeight = $blockBottom - $blk['by'];
            $content = $blk['buffer'] . $rendered;
            if ($blk['bw'] > 0.0 && $partialHeight > 0.0) {
                // Height-only buffers (decorate=false) carry no own
                // background/border to paint on the split rectangle.
                $decorate = $blk['decorate'];
                $bstyles = $decorate && $openkey >= 0 ? $this->getHTMLTableCellBorderStyles($hrc, $openkey) : [];
                $fillstyle = $decorate && $openkey >= 0 ? $this->getHTMLTableCellFillStyle($hrc, $openkey) : null;
                if ($isTable) {
                    // Keep table border ownership in parseHTMLTagCLOSEtable();
                    // page-split block flush must paint only the background.
                    $bstyles = [];
                }
                $rendered = $this->renderHTMLTableCell(
                    $blk['bx'],
                    $blk['by'],
                    $blk['bw'],
                    $partialHeight,
                    $partialHeight,
                    'top',
                    $bstyles,
                    $fillstyle,
                    $content,
                );
            } else {
                $rendered = $content;
            }

            $blk['buffer'] = '';
            $hrc['blockbuf'][$i] = $blk;
        }

        return $rendered;
    }

    /**
     * After a page break with one or more HTML tables open, reset each open
     * table's per-page top references (`originy`, `rowtop`) to the new region
     * top.
     *
     * The cells of the outermost table spanning rows that continue on the new page,
     * painted on the previous page by renderHTMLOpenTableFramesBeforeBreak(), continue
     * from the new row top. The other in-progress rowspan cells are dropped.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function resetHTMLTableStackOnPageBreak(array &$hrc, float $tpy): void
    {
        // In a fragmenting row the tables are moved by advanceHTMLTableCellSegment().
        if ($hrc['tablestack'] === [] || $this->isHTMLFragmentingCell($hrc)) {
            return;
        }

        // Account for region offset changes (e.g., multi-column layout shifts).
        $currentOffset = $hrc['cellctx']['regionoffset'] ?? 0.0;

        $tableStack = &$hrc['tablestack'];
        foreach ($tableStack as $tidx => $table) {
            $cellspacing = $table['cellspacingv'];
            $table['originy'] = $tpy;
            $table['captiontopy'] = $tpy;
            $table['rowtop'] = $tpy + $cellspacing;
            $table['rowheight'] = 0.0;
            $table['cells'] = [];
            $rowspans = [];
            foreach ($tidx === 0 ? $table['rowspans'] : [] as $cell) {
                if (!($cell['continued'] ?? false)) {
                    continue;
                }

                $cell['rowtop'] = $table['rowtop'];
                $cell['usedheight'] = 0.0;
                $cell['contenth'] = 0.0;
                $rowspans[] = $cell;
            }

            $table['rowspans'] = $rowspans;

            // Adjust table originx if region offset has changed since table opened.
            // This handles multi-column/multi-page layouts where content shifts horizontally.
            $table += ['regionoffset' => $currentOffset];
            $savedOffset = $table['regionoffset'];
            $offsetDelta = $currentOffset - $savedOffset;
            if ($offsetDelta !== 0.0) {
                $table['originx'] += $offsetDelta;
                $table['regionoffset'] = $currentOffset;
            }

            $tableStack[$tidx] = $table;
        }
    }

    /**
     * Sets the top of the open block buffers to the given ordinate after a page or
     * region break. In a split table row they are moved by
     * advanceHTMLTableCellSegment() and createHTMLRowSegment().
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function rebaseHTMLBlockBuffers(array &$hrc, float $tpy): void
    {
        if ($this->isHTMLFragmentingCell($hrc)) {
            return;
        }

        foreach ($hrc['blockbuf'] as $bidx => $blkEntry) {
            $blkEntry['by'] = $tpy;
            $hrc['blockbuf'][$bidx] = $blkEntry;
        }
    }

    /**
     * Returns the height an empty region leaves to a table row: the region height less
     * the repeated table head.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the table node, or -1 to keep the active font.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Throwable
     */
    protected function getHTMLTableRowRegionHeight(array &$hrc, string $thead, int $tablekey = -1): float
    {
        $region = $this->page->getRegion();
        $height = $region['RH'];
        if ($thead !== '') {
            $height -= $this->estimateHTMLTableHeadHeight($hrc, $thead, $tablekey);
        }

        return \max(0.0, $height);
    }

    /**
     * Returns the table head HTML replayed before the given row after a page break:
     * empty for a row of the table head, which is drawn itself.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $trkey DOM key of the opening <tr> tag.
     * @param array<int, string> $tabletheadmap Table head HTML keyed by the DOM key of its table.
     */
    protected function getHTMLTableRowReplayHead(array &$hrc, int $trkey, array $tabletheadmap): string
    {
        $row = $this->getHTMLDOMNode($hrc['dom'], $trkey);
        if ($row === null || $row['thead'] === 'true') {
            return '';
        }

        $parent = $row['parent'];
        $table = $this->getHTMLDOMNode($hrc['dom'], $parent);
        if ($table !== null && $table['thead'] !== '') {
            return $table['thead'];
        }

        return $tabletheadmap[$parent] ?? '';
    }

    /**
     * Returns the height that keeps the table head together with the first body row,
     * when the given row is the first row of the table head; 0 otherwise, or when the
     * head and the first body row do not fit an empty region together.
     *
     * The first body row counts with the rows its cells span, or with its first part
     * when it can be split over the pages.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $trkey DOM key of the opening <tr> tag.
     * @param int $tablekey DOM key of the table node.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTableHeadKeepHeight(array &$hrc, int $trkey, int $tablekey): float
    {
        $row = $this->getHTMLDOMNode($hrc['dom'], $trkey);
        if ($row === null || $row['thead'] !== 'true') {
            return 0.0;
        }

        $rows = $this->getHTMLTableRowKeys($hrc, $tablekey);
        if (($rows[0] ?? -1) !== $trkey) {
            return 0.0;
        }

        $headh = 0.0;
        $bodykey = -1;
        foreach ($rows as $rowkey) {
            if (($hrc['dom'][$rowkey]['thead'] ?? '') !== 'true') {
                $bodykey = $rowkey;
                break;
            }

            $headh += $this->estimateHTMLTableRowCells($hrc, $rowkey)['height'];
        }

        if ($bodykey < 0) {
            return 0.0;
        }

        $regionh = $this->page->getRegion()['RH'];
        $keeph = $headh + $this->estimateHTMLTableRowStartHeight($hrc, $bodykey, $regionh - $headh);

        return $keeph > ($regionh + self::WIDTH_TOLERANCE) ? 0.0 : $keeph;
    }

    /**
     * Returns the height of the bottom caption of a table when the given row is the last
     * row of the table; 0 otherwise.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $trkey DOM key of the opening <tr> tag.
     * @param int $tablekey DOM key of the table node.
     *
     * @throws \Throwable
     */
    protected function estimateHTMLTableLastRowCaptionHeight(array &$hrc, int $trkey, int $tablekey): float
    {
        $caption = $this->getHTMLDOMNode($hrc['dom'], $tablekey)['caption-bottom-html'] ?? '';
        if ($caption === '') {
            return 0.0;
        }

        $rows = $this->getHTMLTableRowKeys($hrc, $tablekey);
        if (($rows[\count($rows) - 1] ?? -1) !== $trkey) {
            return 0.0;
        }

        $callerfont = $this->captureHTMLCallerFontState();
        try {
            return $this->estimateHTMLTableCaptionHeight($hrc, $caption, $tablekey);
        } finally {
            $this->restoreHTMLCallerFontState($callerfont);
        }
    }

    /**
     * Returns the height a table row needs where it starts: the row with the rows its
     * cells span, or its first part when it is taller than the given height and can be
     * split over the pages.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $trkey DOM key of the opening <tr> tag.
     * @param float $availh Height available to the row.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTableRowStartHeight(array &$hrc, int $trkey, float $availh): float
    {
        $cells = $this->estimateHTMLTableRowCells($hrc, $trkey);
        $height = \max($cells['height'], $this->estimateHTMLTableRowGroupHeight($hrc, $trkey));
        if ($height > $availh && $this->canFragmentHTMLTableRow($hrc, $trkey)) {
            return \max(2.0 * $this->getHTMLLineAdvance($hrc, $trkey), $cells['firstpart']);
        }

        return $height;
    }

    /**
     * Returns the height that keeps the top caption of a table together with its first
     * row, or with its head and first body row; 0 for a table without a top caption.
     *
     * When they do not fit an empty region together, the caption is kept with the first
     * lines of the first row only.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the opening <table> tag.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Throwable
     */
    protected function estimateHTMLTableCaptionKeepHeight(array &$hrc, int $tablekey): float
    {
        $caption = $this->getHTMLDOMNode($hrc['dom'], $tablekey)['caption-top-html'] ?? '';
        if ($caption === '') {
            return 0.0;
        }

        $regionh = $this->page->getRegion()['RH'];
        $callerfont = $this->captureHTMLCallerFontState();
        try {
            $captionh = $this->estimateHTMLTableCaptionHeight($hrc, $caption, $tablekey);
            $first = $this->getHTMLTableRowKeys($hrc, $tablekey)[0] ?? -1;
            if ($first < 0) {
                return $captionh;
            }

            $rowh = $this->estimateHTMLTableHeadKeepHeight($hrc, $first, $tablekey);
            if ($rowh <= 0.0) {
                $rowh = $this->estimateHTMLTableRowStartHeight($hrc, $first, $regionh - $captionh);
            }

            if (($captionh + $rowh) > ($regionh + self::WIDTH_TOLERANCE)) {
                $rowh = \max(
                    2.0 * $this->getHTMLLineAdvance($hrc, $first),
                    $this->estimateHTMLTableRowCells($hrc, $first)['firstpart'],
                );
            }
        } finally {
            $this->restoreHTMLCallerFontState($callerfont);
        }

        return \min($captionh + $rowh, $regionh);
    }

    /**
     * Returns the DOM keys of the opening <tr> tags of a table, in document order,
     * excluding the rows of nested tables.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tablekey DOM key of the opening <table> tag.
     *
     * @return list<int>
     */
    protected function getHTMLTableRowKeys(array &$hrc, int $tablekey): array
    {
        $rows = [];
        $depth = 0;
        $numel = \count($hrc['dom']);
        for ($key = $tablekey + 1; $key < $numel; ++$key) {
            $node = $hrc['dom'][$key] ?? null;
            if (!\is_array($node) || !$node['tag']) {
                continue;
            }

            if ($node['value'] === 'table') {
                if (!$node['opening'] && $depth === 0) {
                    break;
                }

                $depth += $node['opening'] ? 1 : -1;
                continue;
            }

            if ($depth === 0 && $node['opening'] && $node['value'] === 'tr') {
                $rows[] = $key;
            }
        }

        return $rows;
    }

    /**
     * Returns true when the table row can be split over the pages: a row of a table
     * that is not inside a table cell, without cells spanning other rows, with a next
     * region or page to continue on.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $trkey DOM key of the opening <tr> tag.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function canFragmentHTMLTableRow(array &$hrc, int $trkey): bool
    {
        $table = $hrc['tablestack'][\array_key_last($hrc['tablestack']) ?? -1] ?? null;
        if (
            $table === null
            || $hrc['bcellctx'] !== []
            || $table['rowspans'] !== []
            || $this->htmlSinglePage
            || !$this->htmlCanAdvanceRegion()
        ) {
            return false;
        }

        $numel = \count($hrc['dom']);
        $depth = 0;
        for ($key = $trkey + 1; $key < $numel; ++$key) {
            $node = $this->getHTMLDOMNode($hrc['dom'], $key);
            if ($node === null || !$node['tag']) {
                continue;
            }

            if ($node['value'] === 'table') {
                $depth += $node['opening'] ? 1 : -1;
                continue;
            }

            if ($depth > 0) {
                continue;
            }

            if ($node['value'] === 'tr') {
                break;
            }

            if ($node['opening'] && ($node['value'] === 'td' || $node['value'] === 'th')) {
                if ($this->getHTMLTableCellSpanAttr($node, 'rowspan') > 1) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Returns the estimated height of the rows covered by the cells of a table row
     * that span more than one row, from that row; 0 when no cell spans rows.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $trkey DOM key of the opening <tr> tag.
     *
     * @throws \Throwable
     */
    protected function estimateHTMLTableRowGroupHeight(array &$hrc, int $trkey): float
    {
        $span = 1;
        $rows = [];
        $depth = 0;
        $numel = \count($hrc['dom']);
        for ($key = $trkey; $key < $numel; ++$key) {
            $node = $hrc['dom'][$key] ?? null;
            if (!\is_array($node) || !$node['tag']) {
                continue;
            }

            if ($node['value'] === 'table') {
                if (!$node['opening'] && $depth === 0) {
                    break;
                }

                $depth += $node['opening'] ? 1 : -1;
                continue;
            }

            if ($depth > 0 || !$node['opening']) {
                continue;
            }

            $node = $this->getHTMLDOMNode($hrc['dom'], $key);
            if ($node === null) {
                continue;
            }

            if ($node['value'] === 'tr') {
                if (\count($rows) >= $span) {
                    break;
                }

                $rows[] = $key;
                continue;
            }

            if (\count($rows) === 1 && ($node['value'] === 'td' || $node['value'] === 'th')) {
                $span = \max($span, $this->getHTMLTableCellSpanAttr($node, 'rowspan'));
            }
        }

        if ($span < 2) {
            return 0.0;
        }

        $tidx = \array_key_last($hrc['tablestack']);
        $spacing = $tidx === null ? 0.0 : $hrc['tablestack'][$tidx]['cellspacingv'] ?? 0.0;
        // Each row takes the height of its own cells; a cell spanning more rows adds
        // what exceeds the rows it covers to the last of them.
        $heights = [];
        $spans = [];
        foreach ($rows as $idx => $rowkey) {
            $cells = $this->estimateHTMLTableRowCells($hrc, $rowkey);
            $heights[$idx] = $cells['ownheight'];
            foreach ($cells['spans'] as $span) {
                $spans[] = ['first' => $idx, 'rows' => $span['rows'], 'height' => $span['height']];
            }
        }

        // Shorter spans first, so that a longer span covers the rows they extended.
        \usort($spans, static fn(array $sa, array $sb): int => $sa['rows'] <=> $sb['rows']);
        $last = \count($heights) - 1;
        foreach ($spans as $span) {
            $end = \min($last, $span['first'] + $span['rows'] - 1);
            $covered = ($end - $span['first']) * $spacing;
            for ($idx = $span['first']; $idx <= $end; ++$idx) {
                $covered += $heights[$idx] ?? 0.0;
            }

            if ($span['height'] > $covered) {
                $heights[$end] = ($heights[$end] ?? 0.0) + $span['height'] - $covered;
            }
        }

        return \array_sum($heights) + (\count($heights) * $spacing);
    }

    /**
     * Marks the row that starts at the current table row top as split over the pages:
     * its first part is the rest of the current region.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param string $thead Table head repeated at the top of the next parts.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function startHTMLRowFragment(array &$hrc, string $thead): void
    {
        $tidx = \array_key_last($hrc['tablestack']);
        $table = $tidx === null ? null : $hrc['tablestack'][$tidx] ?? null;
        if ($tidx === null || $table === null) {
            return;
        }

        $region = $this->page->getRegion();
        $table['frag'] = [
            'segments' => [
                0 => [
                    'pid' => (int) $this->page->getPageId(),
                    'region' => (int) $this->page->getPage()['currentRegion'],
                    'rx' => $region['RX'],
                    'tabletop' => $table['originy'],
                    'top' => $table['rowtop'],
                    'bottom' => $region['RY'] + $region['RH'],
                ],
            ],
            'thead' => $thead,
        ];
        $hrc['tablestack'][$tidx] = $table;
    }

    /**
     * Paints a table row split over the pages: each part of each cell with its fill,
     * its content and its borders, without the bottom edge before a break and the top
     * edge after it, and the table frame of the pages left. The table continues below
     * the last part.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @return string PDF code of the last part.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function closeHTMLFragmentedRow(array &$hrc, int $tableidx, float &$tpx, float &$tpy, float &$tpw): string
    {
        $table = $hrc['tablestack'][$tableidx] ?? null;
        $frag = $table['frag'] ?? null;
        if ($table === null || $frag === null) {
            return '';
        }

        $segments = $frag['segments'];
        $first = $segments[0] ?? null;
        if ($first === null) {
            return '';
        }

        $cellOffset = $hrc['cellctx']['regionoffset'] ?? 0.0;
        $last = 0;
        foreach ($table['cells'] as $cell) {
            $last = \max($last, $cell['lastseg'] ?? 0);
        }

        $lastseg = $segments[$last] ?? $first;
        $lastbottom = $last === 0 ? $table['rowtop'] : $lastseg['top'];
        foreach ($table['cells'] as $cell) {
            if (($cell['lastseg'] ?? 0) !== $last) {
                continue;
            }

            $lastbottom = \max($lastbottom, $cell['lastbottom'] ?? 0.0);
            if ($last === 0) {
                $lastbottom = \max($lastbottom, $table['rowtop'] + ($cell['minheight'] ?? 0.0));
            }
        }

        $out = '';
        for ($seg = 0; $seg <= $last; ++$seg) {
            $segment = $segments[$seg] ?? $first;
            $top = $seg === 0 ? $table['rowtop'] : $segment['top'];
            $bottom = $seg < $last ? $segment['bottom'] : $lastbottom;
            $height = \max(0.0, $bottom - $top);
            $dx = $segment['rx'] - $first['rx'];
            $fills = '';
            $borders = '';
            foreach ($table['cells'] as $cell) {
                $fills .= $this->renderHTMLTableCell(
                    $cell['cellx'] + $dx,
                    $top,
                    $cell['cellw'],
                    $height,
                    $height,
                    'top',
                    [],
                    $cell['fillstyle'],
                    ($cell['segbuffers'] ?? [])[$seg] ?? '',
                );
                $borders .= $this->renderHTMLTableCellBorders(
                    $cell['cellx'] + $dx,
                    $top,
                    $cell['cellw'],
                    $height,
                    $this->sliceHTMLCellBorderStyles($cell['bstyles'], $seg > 0, $seg < $last),
                );
            }

            if ($seg === $last) {
                $out = $fills;
                $table['borderbuf'] = ($table['borderbuf'] ?? '') . $borders;
                continue;
            }

            $pageout = $fills;
            if ($seg === 0) {
                $pageout .= $table['borderbuf'] ?? '';
                $table['borderbuf'] = '';
            }

            $hrc['tablestack'][$tableidx] = $table;
            $pageout .=
                $borders
                . $this->renderHTMLTableFrame($hrc, $tableidx, $bottom, $dx, $seg === 0 ? null : $segment['tabletop']);
            $hrc['pageout'][] = ['pid' => $segment['pid'], 'out' => $pageout];
        }

        $this->setCurrentPage($lastseg['pid']);
        $this->page->selectRegion($lastseg['region']);
        if ($last > 0) {
            $dx = $lastseg['rx'] - $first['rx'];
            $table['originx'] += $dx;
            $table['originy'] = $lastseg['tabletop'];
            $table['captiontopy'] = $lastseg['tabletop'];
            $table['regionoffset'] += $dx;
            $hrc['cellctx']['originx'] += $dx;
            $hrc['cellctx']['originy'] = $lastseg['tabletop'];
            $hrc['cellctx']['regionoffset'] = $cellOffset + $dx;
        }

        $prevRowBottom = [];
        foreach ($table['cells'] as $cell) {
            if (!isset($cell['bstyles'][2])) {
                continue;
            }

            for ($idx = $cell['colindex']; $idx < ($cell['colindex'] + $cell['colspan']); ++$idx) {
                $prevRowBottom[$idx] = $cell['bstyles'][2];
            }
        }

        $tpy = $lastbottom + $table['cellspacingv'];
        $table['rowtop'] = $tpy;
        $table['rowheight'] = 0.0;
        $table['colindex'] = 0;
        $table['cells'] = [];
        $table['prevrowbottom'] = $prevRowBottom;
        $table['frag'] = null;
        $hrc['tablestack'][$tableidx] = $table;
        $this->resetHTMLTableCursor($hrc, $tpx, $tpw, ['originx' => $table['originx'], 'width' => $table['width']]);

        if ($this->isTaggedMode()) {
            $this->endStructElem();
        }

        return $out;
    }

    /**
     * Returns true when the innermost open table cell belongs to a table row that is
     * split over more than one page or region (see advanceHTMLTableCellSegment()).
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function isHTMLFragmentingCell(array $hrc): bool
    {
        if ($hrc['bcellctx'] === []) {
            return false;
        }

        $cell = $hrc['bcellctx'][\array_key_last($hrc['bcellctx'])] ?? null;

        return $cell !== null && ($cell['frag'] ?? false);
    }

    /**
     * Returns the index in the table stack of the table whose row is split over more
     * than one page or region, or -1.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getHTMLFragmentingTableIndex(array $hrc): int
    {
        $found = -1;
        foreach ($hrc['tablestack'] as $tidx => $table) {
            if (($table['frag'] ?? null) === null) {
                continue;
            }

            $found = $tidx;
        }

        return $found;
    }

    /**
     * Continues the content of a cell of a split table row in the next part of the
     * row: on the next page or region, which is created by the first cell that needs
     * it (the table head is then repeated at its top). The cell content written so
     * far is kept for the current part, the open blocks of the cell and the tables
     * nested in it are closed there and continue at the top of the next part.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @return bool True when the content moved to the next part.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function advanceHTMLTableCellSegment(
        array &$hrc,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): bool {
        $cellidx = \array_key_last($hrc['bcellctx']);
        $fragidx = $this->getHTMLFragmentingTableIndex($hrc);
        $cell = $cellidx === null ? null : $hrc['bcellctx'][$cellidx] ?? null;
        $frag = $hrc['tablestack'][$fragidx]['frag'] ?? null;
        if ($cellidx === null || $cell === null || $frag === null) {
            return false;
        }

        $seg = $cell['segindex'] ?? 0;
        $segment = $frag['segments'][$seg] ?? null;
        if ($segment === null || $tpy <= ($segment['top'] + $cell['padding']['T'] + self::WIDTH_TOLERANCE)) {
            // Content taller than a whole part stays where it is.
            return false;
        }

        $region = $this->page->getRegion();
        $bottom = $region['RY'] + $region['RH'];
        $celldepth = \count($hrc['bcellctx']);

        // Close the open blocks of the cell and the tables nested in it on this part.
        $inner = $this->flushOpenBlockBuffers($hrc, $tpy, $celldepth);
        $numtables = \count($hrc['tablestack']);
        for ($tidx = $fragidx + 1; $tidx < $numtables; ++$tidx) {
            $inner .= $this->renderHTMLOpenTablePart($hrc, $tidx) . $this->renderHTMLTableFrame($hrc, $tidx, $tpy);
        }

        $segbuffers = $cell['segbuffers'] ?? [];
        $segbuffers[$seg] = $cell['buffer'] . $inner;
        $cell['segbuffers'] = $segbuffers;
        $cell['buffer'] = '';

        $next = $seg + 1;
        $nextseg = $frag['segments'][$next] ?? null;
        if ($nextseg === null) {
            $nextseg = $this->createHTMLRowSegment($hrc, $fragidx, $bottom, $celldepth);
        } else {
            $this->setCurrentPage($nextseg['pid']);
            $this->page->selectRegion($nextseg['region']);
        }

        if ($nextseg === null) {
            $cell['buffer'] = $segbuffers[$seg];
            unset($segbuffers[$seg]);
            $cell['segbuffers'] = $segbuffers;
            $hrc['bcellctx'][$cellidx] = $cell;
            return false;
        }

        $cell['segindex'] = $next;
        $hrc['bcellctx'][$cellidx] = $cell;

        $dx = $nextseg['rx'] - $segment['rx'];
        $hrc['cellctx']['originx'] += $dx;
        $hrc['cellctx']['originy'] = $nextseg['top'] + $cell['padding']['T'];
        $hrc['cellctx']['regionoffset'] = ($hrc['cellctx']['regionoffset'] ?? 0.0) + $dx;
        $tpy = $hrc['cellctx']['originy'];
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
        unset($tph);

        foreach ($hrc['blockbuf'] as $bidx => $blk) {
            if ($blk['celldepth'] < $celldepth) {
                continue;
            }

            $blk['by'] = $tpy;
            $blk['bx'] += $dx;
            $hrc['blockbuf'][$bidx] = $blk;
        }

        for ($tidx = $fragidx + 1; $tidx < $numtables; ++$tidx) {
            $table = $hrc['tablestack'][$tidx] ?? null;
            if ($table === null) {
                continue;
            }

            $table['originx'] += $dx;
            $table['originy'] = $tpy;
            $table['captiontopy'] = $tpy;
            $table['rowtop'] = $tpy + $table['cellspacingv'];
            foreach ($table['rowspans'] as $sidx => $span) {
                $span['cellx'] += $dx;
                $span['rowtop'] = $table['rowtop'];
                $span['usedheight'] = 0.0;
                $span['contenth'] = 0.0;
                $table['rowspans'][$sidx] = $span;
            }

            $hrc['tablestack'][$tidx] = $table;
        }

        return true;
    }

    /**
     * Adds the next part of a split table row on the next page or region: the open
     * blocks around the table are closed on the current page, and the table head is
     * repeated at the top of the new part.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int   $fragidx   Index of the split table in the table stack.
     * @param float $bottom    Bottom of the current part.
     * @param int   $celldepth Table cell depth of the split row.
     *
     * @return THTMLRowSegment|null The new part, or null when there is no next page or region.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function createHTMLRowSegment(array &$hrc, int $fragidx, float $bottom, int $celldepth): ?array
    {
        $table = $hrc['tablestack'][$fragidx] ?? null;
        $frag = $table['frag'] ?? null;
        $first = $frag['segments'][0] ?? null;
        if ($table === null || $frag === null || $first === null) {
            return null;
        }

        $oldpid = (int) $this->page->getPageId();
        $oldregion = $this->page->getRegion();
        $outer = $this->flushOpenBlockBuffers($hrc, $bottom, 0, $celldepth - 1);
        if ($outer !== '') {
            $hrc['pageout'][] = ['pid' => $oldpid, 'out' => $outer];
        }

        $this->pageBreak();
        $pid = (int) $this->page->getPageId();
        $region = $this->page->getRegion();
        if (
            $pid === $oldpid
            && \abs($region['RX'] - $oldregion['RX']) <= self::WIDTH_TOLERANCE
            && \abs($region['RY'] - $oldregion['RY']) <= self::WIDTH_TOLERANCE
        ) {
            return null;
        }

        $page = $this->page->getPage();
        $top = $region['RY'];
        $dx = $region['RX'] - $first['rx'];
        if ($frag['thead'] !== '') {
            $headx = $table['originx'] + $dx;
            $headw = $table['width'];
            $headh = 0.0;
            $head = $this->replayHTMLTableHead($hrc, $frag['thead'], $headx, $top, $headw, $headh, $table['domkey']);
            if ($head !== '') {
                $hrc['pageout'][] = ['pid' => $pid, 'out' => $head];
            }
        }

        $segment = [
            'pid' => $pid,
            'region' => (int) $page['currentRegion'],
            'rx' => $region['RX'],
            'tabletop' => $region['RY'],
            'top' => $top + $table['cellspacingv'],
            'bottom' => $region['RY'] + $region['RH'],
        ];
        $frag['segments'][] = $segment;
        $table['frag'] = $frag;
        $hrc['tablestack'][$fragidx] = $table;

        $olddx = $region['RX'] - $oldregion['RX'];
        foreach ($hrc['blockbuf'] as $bidx => $blk) {
            if ($blk['celldepth'] >= $celldepth) {
                continue;
            }

            $blk['by'] = $region['RY'];
            $blk['bx'] += $olddx;
            $hrc['blockbuf'][$bidx] = $blk;
        }

        return $segment;
    }

    /**
     * Returns the PDF code of the outer frame of an open table, from its top to the
     * given ordinate.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function renderHTMLTableFrame(
        array &$hrc,
        int $tidx,
        float $bottom,
        float $dx = 0.0,
        ?float $top = null,
    ): string {
        $table = $hrc['tablestack'][$tidx] ?? null;
        if ($table === null || $table['domkey'] < 0) {
            return '';
        }

        $top ??= $table['originy'];
        $height = \max(0.0, \max($bottom, $table['rowtop']) - $top);
        $styles = $this->getHTMLTableCellBorderStyles($hrc, $table['domkey']);
        if ($height <= 0.0 || $styles === []) {
            return '';
        }

        return $this->renderHTMLTableCell(
            $table['originx'] + $dx,
            $top,
            $table['width'],
            $height,
            $height,
            'top',
            $styles,
            null,
            '',
        );
    }

    /**
     * Writes the PDF code queued for other pages by a split table row.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param callable(string):void $appendFragment Per-page sink.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function flushHTMLPageOutput(array &$hrc, callable $appendFragment): void
    {
        $queue = $hrc['pageout'] ?? [];
        if ($queue === []) {
            return;
        }

        $hrc['pageout'] = [];
        $pid = (int) $this->page->getPageId();
        $region = (int) $this->page->getPage()['currentRegion'];
        foreach ($queue as $entry) {
            $this->setCurrentPage($entry['pid']);
            $appendFragment($entry['out']);
        }

        $this->setCurrentPage($pid);
        $this->page->selectRegion($region);
    }

    /**
     * Returns the border styles of a cell part of a split row: no top edge after a
     * break and no bottom edge before one.
     *
     * @param array<int|string, BorderStyle> $styles Border styles by side.
     *
     * @return array<int|string, BorderStyle>
     */
    protected function sliceHTMLCellBorderStyles(array $styles, bool $continued, bool $continues): array
    {
        if (!$continued && !$continues) {
            return $styles;
        }

        $all = $styles['all'] ?? null;
        if ($all !== null) {
            unset($styles['all']);
            $styles += [0 => $all, 1 => $all, 2 => $all, 3 => $all];
        }

        if ($continued) {
            unset($styles[0]);
        }

        if ($continues) {
            unset($styles[2]);
        }

        return $styles;
    }

    /**
     * Break to the next page for a page break requested by the content. The open
     * block buffers and the open tables are closed on the page being left and
     * continue at the top of the next one.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param callable(string):void $appendFragment Per-page sink.
     * @param string $mode 'left' or 'right' to continue on a page of that side,
     *                     any other value for the next page.
     *
     * @return bool True when the page changed (never while $htmlSinglePage is set).
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function breakHTMLPageWithOpenBlocks(
        array &$hrc,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        callable $appendFragment,
        string $mode,
    ): bool {
        if ($this->htmlSinglePage) {
            return false;
        }

        if ($this->isHTMLFragmentingCell($hrc)) {
            $tph = 0.0;
            return $this->advanceHTMLTableCellSegment($hrc, $tpx, $tpy, $tpw, $tph);
        }

        if ($hrc['blockbuf'] !== []) {
            $flush = $this->flushOpenBlockBuffers($hrc, $tpy);
            if ($flush !== '') {
                $appendFragment($flush);
            }
        }

        if ($hrc['tablestack'] !== []) {
            // Frame the section left on this page before the
            // table origin is rebased to the next page's top.
            $tableFrames = $this->renderHTMLOpenTableFramesBeforeBreak($hrc, $tpy);
            if ($tableFrames !== '') {
                $appendFragment($tableFrames);
            }
        }

        $oldregion = $this->page->getRegion();
        $pid = $this->pageBreak();
        if ($mode === 'left' || $mode === 'right') {
            $leftmode = $this->rtl ^ ($pid % 2) === 0;
            if ($mode === 'left' && $leftmode || $mode === 'right' && !$leftmode) {
                $this->pageBreak();
            }
        }

        // The content continues from the top of the new region, as after an
        // automatic break (see breakHTMLIfNeeded()).
        $region = $this->page->getRegion();
        $rxDelta = $region['RX'] - $oldregion['RX'];
        $rwDelta = $region['RW'] - $oldregion['RW'];
        $hrc['cellctx']['originy'] = $region['RY'];
        $hrc['cellctx']['originx'] += $rxDelta;
        $hrc['cellctx']['regionoffset'] = ($hrc['cellctx']['regionoffset'] ?? 0.0) + $rxDelta;
        if ($hrc['cellctx']['maxwidth'] > 0.0 && \abs($rwDelta) > self::WIDTH_TOLERANCE) {
            $hrc['cellctx']['maxwidth'] = \max(0.0, $hrc['cellctx']['maxwidth'] + $rwDelta);
        }

        $this->resetHTMLCursorAfterPageBreak($hrc, $tpx, $tpy, $tpw);

        if ($hrc['blockbuf'] !== []) {
            $this->rebaseHTMLBlockBuffers($hrc, $tpy);
        }

        if ($hrc['tablestack'] !== []) {
            $this->resetHTMLTableStackOnPageBreak($hrc, $tpy);
        }

        return true;
    }

    /**
     * Stroke the outer frame of every currently-open HTML table around the
     * section that was rendered on the page about to be left.
     *
     * The closing </table> handler frames only the final section, because
     * resetHTMLTableStackOnPageBreak() rebases each open table's originy/rowtop
     * to the new region top. This method must be called before that rebasing and
     * before the page break, so each continuation page keeps its own outer
     * border.
     *
     * The returned PDF code is dispatched onto the current page after the
     * section's cells, so the frame overlays the cell content as
     * parseHTMLTagCLOSEtable() does.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param float $tpy Vertical cursor at the bottom of the last rendered row.
     *
     * @return string PDF code.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function renderHTMLOpenTableFramesBeforeBreak(array &$hrc, float $tpy): string
    {
        if ($hrc['tablestack'] === []) {
            return '';
        }

        // The rows of the outermost table are already on the page; the rows of a
        // nested table are still in the buffer of the enclosing cell, so its cell
        // borders are kept for its closing tag.
        $out = $this->renderHTMLOpenTablePart($hrc, 0);

        foreach ($hrc['tablestack'] as $table) {
            $domkey = $table['domkey'];
            if ($domkey < 0) {
                continue;
            }

            // Match parseHTMLTagCLOSEtable(): the frame ends at the last rendered
            // row's bottom, not the cursor, when a tall rowspan stretched lower.
            $tablebottom = \max($tpy, $table['rowtop']);
            $tableheight = \max(0.0, $tablebottom - $table['originy']);
            if ($tableheight <= 0.0) {
                continue;
            }

            $tablebstyles = $this->getHTMLTableCellBorderStyles($hrc, $domkey);
            if ($tablebstyles === []) {
                continue;
            }

            $out .= $this->renderHTMLTableCell(
                $table['originx'],
                $table['originy'],
                $table['width'],
                $tableheight,
                $tableheight,
                'top',
                $tablebstyles,
                null,
                '',
            );
        }

        return $out;
    }

    /**
     * Returns the PDF code of the part of an open table on the page or region left
     * by a break: the cells spanning rows that continue after it, down to the last
     * row of the part and without their bottom edge, after the buffered cell borders.
     * The spanning cells continue with an empty buffer and no top edge.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $tidx Index of the table in the table stack.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function renderHTMLOpenTablePart(array &$hrc, int $tidx): string
    {
        $table = $hrc['tablestack'][$tidx] ?? null;
        if ($table === null) {
            return '';
        }

        $parts = '';
        $partborders = '';
        $partbottom = $table['rowtop'] - $table['cellspacingv'];
        foreach ($table['rowspans'] as $sidx => $cell) {
            $height = \max(0.0, $partbottom - $cell['rowtop']);
            $parts .= $this->renderHTMLTableCell(
                $cell['cellx'],
                $cell['rowtop'],
                $cell['cellw'],
                $height,
                $height,
                'top',
                [],
                $cell['fillstyle'],
                $cell['buffer'],
            );
            $partborders .= $this->renderHTMLTableCellBorders(
                $cell['cellx'],
                $cell['rowtop'],
                $cell['cellw'],
                $height,
                $this->sliceHTMLCellBorderStyles($cell['bstyles'], $cell['continued'] ?? false, true),
            );
            $cell['buffer'] = '';
            $cell['continued'] = true;
            $table['rowspans'][$sidx] = $cell;
        }

        $out = $parts . ($table['borderbuf'] ?? '') . $partborders;
        $table['borderbuf'] = '';
        $hrc['tablestack'][$tidx] = $table;

        return $out;
    }

    /**
     * Push a new active HTML link.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function pushHTMLLink(array &$hrc, string $href): void
    {
        $hrc['linkstack'][] = $href;
    }

    /**
     * Pop the current active HTML link.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function popHTMLLink(array &$hrc): void
    {
        if ($hrc['linkstack'] === []) {
            return;
        }

        \array_pop($hrc['linkstack']);
    }

    /**
     * Add a link annotation for the current active HTML link over the given area.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     */
    protected function addHTMLLinkAnnotation(array &$hrc, float $posx, float $posy, float $width, float $height): void
    {
        $link = $this->getCurrentHTMLLink($hrc);
        if ($link === '' || $width <= 0.0 || $height <= 0.0) {
            return;
        }

        $lnkid = $this->setLink($posx, $posy, $width, $height, $link);
        $this->page->addAnnotRef($lnkid, $this->page->getPageID());
        if ($this->isTaggedMode() && $lnkid > 0) {
            $this->registerPdfUaAnnotation($lnkid, $this->page->getPageID());
        }
    }

    /**
     * Get the current active HTML link.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getCurrentHTMLLink(array &$hrc): string
    {
        if ($hrc['linkstack'] === []) {
            return '';
        }

        $hrefkey = \array_key_last($hrc['linkstack']);
        return $hrc['linkstack'][$hrefkey] ?? '';
    }

    /**
     * Returns the indentation width used by HTML lists.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLListIndentWidth(): float
    {
        return $this->getStringWidth('000000');
    }

    /**
     * Returns true when the element explicitly defines list indentation via CSS.
     *
     * @param THTMLAttrib $elm
     */
    protected function hasHTMLListIndentOverride(array $elm): bool
    {
        if ($elm['style'] === []) {
            return false;
        }

        foreach (['padding-left', 'margin-left', 'padding', 'margin'] as $prop) {
            if (isset($elm['style'][$prop]) && $elm['style'][$prop] !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the CSS-driven list indentation value for one element.
     *
     * @param THTMLAttrib $elm
     */
    protected function getHTMLListIndentFromElement(array $elm): float
    {
        $padding = isset($elm['padding']['L']) ? $elm['padding']['L'] : 0.0;
        $margin = isset($elm['margin']['L']) ? $elm['margin']['L'] : 0.0;

        return \max(0.0, $padding + $margin);
    }

    /**
     * Returns the explicit CSS list indent override for a DOM node.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getHTMLListIndentOverrideByKey(array &$hrc, int $key): float
    {
        if ($key < 0) {
            return 0.0;
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return 0.0;
        }

        if (!$this->hasHTMLListIndentOverride($elm)) {
            return 0.0;
        }

        return $this->getHTMLListIndentFromElement($elm);
    }

    /**
     * Returns the current list indentation width.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getCurrentHTMLListIndentWidth(array &$hrc): float
    {
        $depth = $this->getHTMLListDepth($hrc);
        if ($depth < 1) {
            return $this->getHTMLListIndentWidth();
        }

        $idx = $depth - 1;
        if (isset($hrc['liststack'][$idx]['indent'])) {
            $indent = $hrc['liststack'][$idx]['indent'];
            if ($indent > 0) {
                return $indent;
            }
        }

        return $this->getHTMLListIndentWidth();
    }

    /**
     * Resolve a CSS url(...) list-style-image value to a list marker type.
     *
     * @param string $listImage CSS list-style-image value.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function getHTMLListImageMarkerType(string $listImage): string
    {
        if ($listImage === '') {
            return '';
        }

        $match = [];
        if (AsciiPattern::matchFolded('/^url\((.*)\)$/', \trim($listImage), $match) !== 1) {
            return '';
        }

        $sourceMatch = $match[1] ?? '';
        $source = \trim($sourceMatch);
        $source = \trim($source, " \t\n\r\0\x0B\"'");
        if ($source === '') {
            return '';
        }

        $imgtype = '';
        if (\str_starts_with(\strtolower($source), 'data:')) {
            $datauri = $this->decodeHTMLDataUri($source);
            if ($datauri === null) {
                return '';
            }

            $source = '@' . $datauri['data'];
            if ($this->isHTMLSvgImageData($datauri['data'])) {
                $imgtype = 'svg';
            } elseif (\str_starts_with($datauri['mime'], 'image/')) {
                $imgtype = \substr($datauri['mime'], 6);
            }
        }

        if ($imgtype === '') {
            if (AsciiPattern::matchFolded('/\.svg([?#].*)?$/', $source) === 1) {
                $imgtype = 'svg';
            } else {
                $extMatch = [];
                if (\preg_match('/\.([A-Za-z0-9]+)([?#].*)?$/', $source, $extMatch)) {
                    $extTypeMatch = $extMatch[1] ?? '';
                    $imgtype = \strtolower($extTypeMatch);
                }
            }
        }

        if ($imgtype === '') {
            $imgtype = 'png';
        }

        if ($source[0] !== '@' && !\str_contains($source, '://')) {
            $baseDirs = [$this->getHTMLScriptDir($_SERVER)];

            $cwd = \getcwd();
            if (\is_string($cwd)) {
                $baseDirs[] = $cwd;
            }

            $source = $this->file->resolveLocalPath($source, $baseDirs);
        }

        $curfont = $this->font->getCurrentFont();
        $fontsize = $curfont['usize'];
        if ($fontsize <= 0.0) {
            $fontsize = $this->toUnit(8.0);
        }
        $imgsize = \max(1.0, \round($fontsize * 0.5, 3));

        return 'img|' . $imgtype . '|' . (string) $imgsize . '|' . (string) $imgsize . '|' . $source;
    }

    /**
     * Return the directory of the executing script, or an empty string when
     * SCRIPT_FILENAME is not set.
     *
     * @param array<array-key, mixed> $server Server and execution environment variables.
     */
    protected function getHTMLScriptDir(array $server): string
    {
        return isset($server['SCRIPT_FILENAME']) && \is_string($server['SCRIPT_FILENAME'])
            ? \dirname($server['SCRIPT_FILENAME'])
            : '';
    }

    /**
     * Resolve the list marker style for UL/OL elements.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function getHTMLListMarkerType(array &$hrc, int $key, bool $ordered): string
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($key < 0 || !\is_array($elm)) {
            return $ordered ? '#' : $this->ullidot;
        }

        $default = $ordered ? '#' : $this->ullidot;

        if (isset($elm['style']['list-style-image']) && $elm['style']['list-style-image'] !== '') {
            $imagetype = \trim($elm['style']['list-style-image']);
            if ($imagetype !== '' && \strtolower($imagetype) !== 'none') {
                $imgmarker = $this->getHTMLListImageMarkerType($imagetype);
                if ($imgmarker !== '') {
                    return $imgmarker;
                }
            }
        } elseif (isset($elm['list-style-image']) && $elm['list-style-image'] !== '') {
            $imagetype = \trim($elm['list-style-image']);
            if ($imagetype !== '' && \strtolower($imagetype) !== 'none') {
                $imgmarker = $this->getHTMLListImageMarkerType($imagetype);
                if ($imgmarker !== '') {
                    return $imgmarker;
                }
            }
        }

        $inheritsListStyle =
            isset($elm['style']['list-style'])
            && $elm['style']['list-style'] !== ''
            && \strtolower(\trim($elm['style']['list-style'])) === 'inherit';
        $inheritsLStyType =
            isset($elm['style']['list-style-type'])
            && $elm['style']['list-style-type'] !== ''
            && \strtolower(\trim($elm['style']['list-style-type'])) === 'inherit';
        if (($inheritsListStyle || $inheritsLStyType) && $hrc['liststack'] !== []) {
            $parentidx = \count($hrc['liststack']) - 1;
            if (isset($hrc['liststack'][$parentidx]['type'])) {
                $parenttype = $hrc['liststack'][$parentidx]['type'];
                if (!$ordered && $parenttype === '!') {
                    $parentDepth = \count($hrc['liststack']);
                    $typeidx = ($parentDepth + 2) % 3;

                    return self::LIST_DEF_ULTYPE[$typeidx] ?? 'disc';
                }
                if ($ordered && $parenttype === '#') {
                    return 'decimal';
                }

                if ($parenttype !== '') {
                    return $parenttype;
                }

                return $default;
            }
        }

        // A list-style-type declared on this element wins over the presentational
        // type attribute, an inherited one does not. Unsupported values are ignored,
        // as an unknown type would otherwise render as a decimal counter.
        if ($elm['listtypeset']) {
            $declared = ListStyle::resolveKnownType($elm['listtype']);
            if ($declared !== '') {
                return $declared;
            }
        }

        if (isset($elm['attribute']['type']) && \is_string($elm['attribute']['type'])) {
            $attrtype = ListStyle::resolveKnownType($elm['attribute']['type']);
            if ($attrtype !== '') {
                return $attrtype;
            }
        }

        $csstype = ListStyle::resolveKnownType($elm['listtype']);
        if ($csstype !== '') {
            return $csstype;
        }

        return $default;
    }

    /**
     * Push a new list level onto the rendering stack.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Throwable
     */
    protected function pushHTMLList(array &$hrc, int $key, bool $ordered): void
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($key < 0 || !\is_array($elm)) {
            $hrc['liststack'][] = [
                'type' => $ordered ? '#' : $this->ullidot,
                'count' => 0,
                'indent' => 0.0,
            ];
            return;
        }
        // The start attribute sets the first counter, including zero and negative
        // values: those fall back to the decimal counter when rendered.
        $start = 0;
        if ($ordered && isset($elm['attribute']['start']) && \is_numeric($elm['attribute']['start'])) {
            $start = $this->clampHTMLListCounter((int) $elm['attribute']['start']) - 1;
        }

        $indent = $this->getHTMLListIndentOverrideByKey($hrc, $key);

        $hrc['liststack'][] = [
            'type' => $this->getHTMLListMarkerType($hrc, $key, $ordered),
            'count' => $start,
            'indent' => $indent,
        ];
    }

    /**
     * Remove the current list level from the rendering stack.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function popHTMLList(array &$hrc): void
    {
        if ($hrc['liststack'] !== []) {
            \array_pop($hrc['liststack']);
        }
    }

    /**
     * Returns the current list depth.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getHTMLListDepth(array &$hrc): int
    {
        return \count($hrc['liststack']);
    }

    /**
     * Returns the next list marker counter for the current list level.
     * The counter belongs to the list, so every item advances it whatever the
     * list element is: the marker type selects how the counter is rendered, and
     * a bullet or image marker ignores its value. The value attribute of the
     * item sets the counter for that item and for the ones that follow it.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     */
    protected function getHTMLListItemCounter(array &$hrc, int $key): int
    {
        $depth = $this->getHTMLListDepth($hrc);
        if ($depth < 1) {
            return 1;
        }

        $idx = $depth - 1;
        $current = \is_int($hrc['liststack'][$idx]['count'] ?? null) ? $hrc['liststack'][$idx]['count'] : 0;
        $count = $current >= self::LIST_COUNTER_MAX ? self::LIST_COUNTER_MAX : $current + 1;

        $value = $hrc['dom'][$key]['attribute']['value'] ?? null;
        if ($key >= 0 && \is_numeric($value)) {
            $count = $this->clampHTMLListCounter((int) $value);
        }

        $hrc['liststack'][$idx]['count'] = $count;

        return $count;
    }

    /**
     * Clamps a list counter to the range the counter arithmetic can represent.
     *
     * @param int $count List counter value.
     */
    protected function clampHTMLListCounter(int $count): int
    {
        return \max(self::LIST_COUNTER_MIN, \min(self::LIST_COUNTER_MAX, $count));
    }

    /**
     * Returns the marker type for the current list level.
     * The type attribute of the list item overrides the list type for that item only.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key of the list item, or -1 to ignore it.
     */
    protected function getCurrentHTMLListMarkerType(array &$hrc, int $key = -1): string
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($key >= 0 && \is_array($elm) && \is_string($elm['attribute']['type'] ?? null)) {
            $itemtype = ListStyle::resolveKnownType($elm['attribute']['type']);
            if ($itemtype !== '') {
                return $itemtype;
            }
        }

        $depth = $this->getHTMLListDepth($hrc);
        if ($depth < 1) {
            return '#';
        }

        $listEntry = $hrc['liststack'][$depth - 1] ?? [];
        return $listEntry['type'] ?? '#';
    }

    /**
     * Filter CSS data to only include supported li::marker properties.
     * Supported properties: color, font-weight, font-style, font-size.
     *
     * @param array<string, mixed> $cssdata CSS data array with property keys.
     *
     * @return array<string, mixed> Filtered CSS data containing only supported marker properties.
     */
    protected function filterHTMLMarkerStyles(array $cssdata): array
    {
        /** @var array<string, mixed> $filtered */
        $filtered = [];
        /** @var array<string> $supportedProperties */
        $supportedProperties = ['color', 'font-weight', 'font-style', 'font-size'];

        foreach ($supportedProperties as $prop) {
            if (!isset($cssdata[$prop])) {
                continue;
            }

            $filtered[$prop] = $cssdata[$prop];
        }

        return $filtered;
    }

    /**
     * Apply marker styles by pushing them to the style stack.
     *
     * @param array<string, mixed> $markerStyles Marker-specific CSS styles.
     * @param array<string, mixed> $markerState Previous style state captured before applying marker styles.
     *
     * @return string PDF prefix commands for marker style activation.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws PdfException
     */
    protected function getStartMarkerStyle(array $markerStyles, array &$markerState): string
    {
        $markerState['lineColor'] = (string) $this->graph->getLastStyleProperty('lineColor', 'black');
        $markerState['fillColor'] = (string) $this->graph->getLastStyleProperty('fillColor', 'black');
        $markerState['font'] = $this->captureHTMLCallerFontState();

        $out = '';

        if (isset($markerStyles['color']) && \is_string($markerStyles['color'])) {
            $color = \trim($markerStyles['color']);
            if ($color !== '') {
                $out .= $this->color->getPdfFillColor($color);
            }
        }

        $fontstate = $markerState['font'];
        $fontstyle = $fontstate['style'];
        if (isset($markerStyles['font-weight']) && \is_string($markerStyles['font-weight'])) {
            $weight = \strtolower(\trim($markerStyles['font-weight']));
            if (\in_array($weight, ['bold', 'bolder', '600', '700', '800', '900'], true)) {
                if (!\str_contains($fontstyle, 'B')) {
                    $fontstyle .= 'B';
                }
            } elseif (\in_array($weight, ['normal', '100', '200', '300', '400', '500'], true)) {
                $fontstyle = \str_replace('B', '', $fontstyle);
            }
        }

        if (isset($markerStyles['font-style']) && \is_string($markerStyles['font-style'])) {
            $style = \strtolower(\trim($markerStyles['font-style']));
            if (\in_array($style, ['italic', 'oblique'], true)) {
                if (!\str_contains($fontstyle, 'I')) {
                    $fontstyle .= 'I';
                }
            } elseif ($style === 'normal') {
                $fontstyle = \str_replace('I', '', $fontstyle);
            }
        }

        $fontsize = $fontstate['size'];
        if (isset($markerStyles['font-size']) && \is_string($markerStyles['font-size'])) {
            $fsize = \trim($markerStyles['font-size']);
            // a value without a number is not a length and is ignored
            if (\preg_match('/\d/', $fsize) === 1) {
                $ref = $this->getHTMLUnitRef($fontsize, $fontsize, $fontsize);
                $csssize = $this->getUnitValuePoints($fsize, $ref);
                if ($csssize > 0.0) {
                    $fontsize = $csssize;
                }
            }
        }

        $metric = $this->font->insert(
            $this->pon,
            $fontstate['family'],
            $fontstyle,
            $fontsize,
            $fontstate['spacing'],
            $fontstate['stretching'],
        );
        if ($metric['out'] !== '') {
            $out .= $metric['out'];
        }

        return $out;
    }

    /**
     * Restore marker styles by popping them from the style stack.
     *
     * @param array<string, mixed> $markerState Previous style state captured before marker styles.
     *
     * @return string PDF suffix commands for marker style restore.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws PdfException
     */
    protected function getStopMarkerStyle(array $markerState): string
    {
        $fillColor = 'black';
        if (
            isset($markerState['fillColor'])
            && \is_string($markerState['fillColor'])
            && $markerState['fillColor'] !== ''
        ) {
            $fillColor = $markerState['fillColor'];
        }

        $out = $this->color->getPdfFillColor($fillColor);
        if (
            isset($markerState['font'])
            && \is_array($markerState['font'])
            && isset($markerState['font']['family'], $markerState['font']['style'], $markerState['font']['size'])
            && \is_string($markerState['font']['family'])
            && \is_string($markerState['font']['style'])
            && \is_numeric($markerState['font']['size'])
        ) {
            if (\is_int($markerState['font']['idx'] ?? null) && \is_int($markerState['font']['switchidx'] ?? null)) {
                $fontout = $this->restoreHTMLCallerFontState([
                    'family' => $markerState['font']['family'],
                    'style' => $markerState['font']['style'],
                    'size' => \floatval($markerState['font']['size']),
                    'spacing' => \floatval($markerState['font']['spacing'] ?? 0.0),
                    'stretching' => \floatval($markerState['font']['stretching'] ?? 1.0),
                    'idx' => $markerState['font']['idx'],
                    'switchidx' => $markerState['font']['switchidx'],
                ]);

                return $fontout . $out;
            }

            $markerSpacing = isset($markerState['font']['spacing']) && \is_numeric($markerState['font']['spacing'])
                ? (float) $markerState['font']['spacing']
                : 0.0;
            $markerStretching = isset($markerState['font']['stretching'])
            && \is_numeric($markerState['font']['stretching'])
                ? (float) $markerState['font']['stretching']
                : 1.0;
            $metric = $this->font->insert(
                $this->pon,
                $markerState['font']['family'],
                $markerState['font']['style'],
                (float) $markerState['font']['size'],
                $markerSpacing,
                $markerStretching,
            );
            if ($metric['out'] !== '') {
                $out = $metric['out'] . $out;
            }
        }

        return $out;
    }

    /**
     * Strip the font-key style suffix from the given font name.
     *
     * Font keys are the lowercase family name plus an optional uppercase 'B'
     * (bold) and/or 'I' (italic) suffix. Only trailing uppercase 'B'/'I'
     * characters are stripped, case-sensitively, so family names ending in 'b',
     * 'i', 'u', 'd' or 'o' (e.g. "dejavusanscondensed") are preserved.
     *
     * @param string $fontkey Font key or family name.
     *
     * @return string Font name without the style suffix (may be empty).
     */
    protected function stripHTMLFontKeyStyleSuffix(string $fontkey): string
    {
        return \rtrim($fontkey, 'BI');
    }

    /**
     * Append the base font to a CSS font family list, as the family used when no
     * listed family is available.
     *
     * @param string $fontname CSS font family list.
     * @param string $basefont Base font family.
     */
    protected function appendHTMLBaseFontFamily(string $fontname, string $basefont): string
    {
        if ($basefont === '' || $fontname === '' || $fontname === $basefont) {
            return $fontname;
        }

        return $fontname . ',' . $basefont;
    }

    /**
     * Return a stable base font family name for HTML rendering.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function getHTMLBaseFontName(): string
    {
        $curfont = $this->font->getCurrentFont();
        $fontname = $this->stripHTMLFontKeyStyleSuffix($curfont['key']);
        if ($fontname === '') {
            return 'helvetica';
        }

        $family = $this->font->getFontFamilyName($fontname);
        if ($family !== '' && $this->stripHTMLFontKeyStyleSuffix($family) === $family) {
            return $family;
        }

        return $fontname;
    }

    /**
     * Capture the active font state so HTML rendering can restore it afterwards.
     * The current font stack entry is not replaced by the font switches that follow,
     * until the state is restored.
     *
     * @return array{
     *     family: string,
     *     style: string,
     *     size: float,
     *     spacing: float,
     *     stretching: float,
     *     idx: int,
     *     switchidx: int,
     * }
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function captureHTMLCallerFontState(): array
    {
        $curfont = $this->font->getCurrentFont();
        $fontkey = $curfont['key'];
        $family = $this->font->getFontFamilyName($fontkey);
        // getFontFamilyName may return the full font key (e.g. "helveticaB")
        // instead of the base family name, because the bold variant is itself a
        // valid key in the buffer. Strip the style suffix so
        // restoreHTMLCallerFontState re-inserts (family, style) correctly.
        $family = $this->stripHTMLFontKeyStyleSuffix($family);
        if ($family === '') {
            $family = 'helvetica';
        }

        $style = '';
        if ($curfont['style'] !== '') {
            foreach (['B', 'I'] as $fontstyle) {
                if (!\str_contains($curfont['style'], $fontstyle)) {
                    continue;
                }

                $style .= $fontstyle;
            }
        }

        $size = $curfont['size'];
        $switchidx = $this->htmlFontSwitchIdx;
        $this->htmlFontSwitchIdx = -1;

        return [
            'family' => $family,
            'style' => $style,
            'size' => $size,
            'spacing' => $curfont['spacing'],
            'stretching' => $curfont['stretching'],
            'idx' => $curfont['idx'],
            'switchidx' => $switchidx,
        ];
    }

    /**
     * Restore the font state captured before HTML rendering started: the font stack
     * entries added since the capture are removed. The font is inserted again when
     * the captured entry is no longer on the stack.
     *
     * @param array{
     *     family: string,
     *     style: string,
     *     size: float,
     *     spacing: float,
     *     stretching: float,
     *     idx: int,
     *     switchidx: int,
     * } $fontstate Captured font state.
     *
     * @return string PDF code selecting the restored font.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function restoreHTMLCallerFontState(array $fontstate): string
    {
        $this->htmlFontSwitchIdx = $fontstate['switchidx'];
        $curidx = $this->font->getCurrentFont()['idx'];
        while ($curidx > $fontstate['idx']) {
            $this->font->popLastFont();
            $curidx = $this->font->getCurrentFont()['idx'];
        }

        if ($curidx === $fontstate['idx']) {
            return $this->font->getCurrentFont()['out'];
        }

        $this->htmlFontSwitchIdx = -1;
        $font = $this->font->insert(
            $this->pon,
            $fontstate['family'],
            $fontstate['style'],
            $fontstate['size'],
            $fontstate['spacing'],
            $fontstate['stretching'],
        );

        return $font['out'];
    }

    /**
     * Select a font for an HTML node. The font stack entry pushed by the previous
     * switch is replaced when it is still the current font.
     *
     * @return TFontMetric
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function insertHTMLFont(
        string $fontname,
        string $fontstyle,
        float $fontsize,
        float $spacing,
        float $stretching,
    ): array {
        if ($this->htmlFontSwitchIdx >= 0 && $this->font->getCurrentFont()['idx'] === $this->htmlFontSwitchIdx) {
            $this->font->popLastFont();
        }

        $metric = $this->font->insert($this->pon, $fontname, $fontstyle, $fontsize, $spacing, $stretching);
        $this->htmlFontSwitchIdx = $metric['idx'];

        return $metric;
    }

    /**
     * Return the metric for the specified HTML node font.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @return array<string, mixed>
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function getHTMLFontMetric(array &$hrc, int $key): array
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return [];
        }

        $curfont = $this->font->getCurrentFont();
        $basefont = $hrc['cellctx']['basefont'];
        $fontname = $elm['fontname'] === '' ? $basefont : $elm['fontname'];

        // The 'B'/'I' style suffix is applied separately via $fontstyle.
        $stripped = $this->stripHTMLFontKeyStyleSuffix($fontname);
        if ($stripped !== '') {
            $fontname = $stripped;
        }

        $fontname = $this->appendHTMLBaseFontFamily($fontname, $basefont);
        $fontsize = $elm['fontsize'] > 0 ? $elm['fontsize'] : $curfont['size'];
        $fontstyle = '';
        if ($elm['fontstyle'] !== '') {
            foreach (['B', 'I'] as $style) {
                if (!\str_contains($elm['fontstyle'], $style)) {
                    continue;
                }

                $fontstyle .= $style;
            }
        }

        $fontsize = $this->resolveHTMLFontSizeAdjust($elm, $fontname, $fontstyle, $fontsize);

        // CSS font-stretch is authored as a percentage but the font stack expects a
        // ratio (1.0 = 100%); CSS letter-spacing is already in points. A non-positive
        // stretch is treated as the neutral 100%.
        $stretchPercent = $elm['font-stretch'];
        $stretching = $stretchPercent > 0.0 ? $stretchPercent / 100.0 : 1.0;
        $spacing = $elm['letter-spacing'];

        $cachekey =
            $fontname
            . '|'
            . $fontstyle
            . '|'
            . (string) $fontsize
            . '|'
            . (string) $stretching
            . '|'
            . (string) $spacing;
        if (isset($hrc['fontcache'][$cachekey])) {
            // Re-insert when the active font differs from the cached one. The font key
            // and size alone are not enough because distinct stretching/spacing values
            // share the same key, and so do the styles a family does not ship and that
            // are synthesized from the one font it does; compare those too.
            $curfont = $this->font->getCurrentFont();
            $cursize = $curfont['size'];
            $curstretch = $curfont['stretching'];
            $curspacing = $curfont['spacing'];
            $curkey = $this->font->getCurrentFontKey();
            $cachefontkey = '';
            if (isset($hrc['fontcache'][$cachekey]['key']) && \is_string($hrc['fontcache'][$cachekey]['key'])) {
                $cachefontkey = $hrc['fontcache'][$cachekey]['key'];
            }

            $cachefakestyle = '';
            if (
                isset($hrc['fontcache'][$cachekey]['fakestyle'])
                && \is_string($hrc['fontcache'][$cachekey]['fakestyle'])
            ) {
                $cachefakestyle = $hrc['fontcache'][$cachekey]['fakestyle'];
            }

            if (
                $curkey !== $cachefontkey
                || $curfont['fakestyle'] !== $cachefakestyle
                || \abs($cursize - $fontsize) > 0.0001
                || \abs($curstretch - $stretching) > 0.0001
                || \abs($curspacing - $spacing) > 0.0001
            ) {
                $this->insertHTMLFont($fontname, $fontstyle, $fontsize, $spacing, $stretching);
            }

            return $hrc['fontcache'][$cachekey];
        }

        $metric = $this->insertHTMLFont($fontname, $fontstyle, $fontsize, $spacing, $stretching);
        $hrc['fontcache'][$cachekey] = $metric;

        return $metric;
    }

    /**
     * Resolve effective font size when CSS font-size-adjust is provided.
     *
     * @param THTMLAttrib $elm
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function resolveHTMLFontSizeAdjust(
        array $elm,
        string $fontname,
        string $fontstyle,
        float $fontsize,
    ): float {
        $adjust = $elm['font-size-adjust'];
        if (!\is_float($adjust)) {
            return $fontsize;
        }

        $adjustValue = $adjust;
        if ($adjustValue <= 0.0 || $fontsize <= 0.0) {
            return $fontsize;
        }

        $probe = $this->font->insert($this->pon, $fontname, $fontstyle, $fontsize);
        $this->font->popLastFont();
        $probeSize = $probe['size'];
        $probeXHeight = $probe['xheight'];
        if ($probeSize <= 0.0 || $probeXHeight <= 0.0) {
            return $fontsize;
        }

        $actualRatio = $probeXHeight / $probeSize;
        if ($actualRatio <= 0.0) {
            return $fontsize;
        }

        return $fontsize * ($adjustValue / $actualRatio);
    }

    /**
     * Build the font and color prefix for a text fragment.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function getHTMLTextPrefix(array &$hrc, int $key): string
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return '';
        }

        $font = $this->getHTMLFontMetric($hrc, $key);
        $color = $elm['fgcolor'] === '' ? 'black' : $elm['fgcolor'];
        $fontout = isset($font['out']) && \is_string($font['out']) ? $font['out'] : '';

        // Always set text alpha in transparency-capable modes to keep previous
        // translucent text states from affecting later opaque text fragments.
        $alphaCmd = $this->getHTMLColorAlphaCmd($color, true);

        $out = $fontout . $alphaCmd . $this->color->getPdfFillColor($color);

        // The glyphs are stroked when a stroke width is set and when a missing bold
        // variation is synthesized; without this the outline would keep the stroke
        // colour left by an earlier operation.
        $fakestyle = isset($font['fakestyle']) && \is_string($font['fakestyle']) ? $font['fakestyle'] : '';
        $strokecolor = '';
        if ($elm['stroke'] > 0) {
            $strokecolor = $elm['strokecolor'] === '' ? 'black' : $elm['strokecolor'];
        } elseif ($this->getSyntheticStyle($fakestyle)['bold']) {
            // A synthetic bold thickens the glyphs with their own colour.
            $strokecolor = $color;
        }

        if ($strokecolor !== '') {
            $out .= $this->color->getPdfStrokeColor($strokecolor);
        }

        return $out;
    }

    /**
     * Return the current HTML text advance for line-based layout.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function getHTMLLineAdvance(array &$hrc, int $key): float
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return 0.0;
        }

        if (isset($elm['line-height-absolute'])) {
            $lineHeightPoints = $elm['line-height-absolute'];
            if ($lineHeightPoints > 0.0) {
                return $this->toUnit($lineHeightPoints);
            }
        }

        $font = $this->getHTMLFontMetric($hrc, $key);
        $ratio = $elm['line-height'] > 0 ? $elm['line-height'] : 1.0;
        $useFontSizeBasis = isset($elm['line-height-font-size-basis']) && $elm['line-height-font-size-basis'];

        if (!$useFontSizeBasis) {
            $fontheight = isset($font['height']) && \is_numeric($font['height']) ? (float) $font['height'] : 0.0;

            return $this->toUnit($fontheight * $ratio);
        }

        $fontsize = isset($font['size']) && \is_numeric($font['size']) ? (float) $font['size'] : 0.0;

        if ($fontsize <= 0.0) {
            $fontheight = isset($font['height']) && \is_numeric($font['height']) ? (float) $font['height'] : 0.0;

            return $this->toUnit($fontheight * $ratio);
        }

        return $this->toUnit($fontsize * $ratio);
    }

    /**
     * Return the additional word spacing for the specified HTML node.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     */
    protected function getHTMLWordSpacing(array &$hrc, int $key): float
    {
        if (!isset($hrc['dom'][$key])) {
            return 0.0;
        }

        $wordSpacing = $this->getHTMLDOMNode($hrc['dom'], $key)['word-spacing'] ?? 0.0;

        return \max(0.0, $wordSpacing);
    }

    /**
     * Resolve the effective table cellspacing after CSS border-collapse rules.
     * Collapse mode suppresses inter-cell gutters in the current table engine.
     *
     * @param THTMLAttrib $elm Table element.
     */
    protected function getHTMLTableCellSpacingH(array $elm): float
    {
        $cellspacing = isset($elm['pendingcellspacingh']) ? $elm['pendingcellspacingh'] : 0.0;

        if ($elm['border-collapse'] === 'collapse') {
            return 0.0;
        }

        return $cellspacing;
    }

    /**
     * Resolve the effective vertical table spacing after CSS border-collapse rules.
     * Collapse mode suppresses inter-row gutters in the current table engine.
     *
     * @param THTMLAttrib $elm Table element.
     */
    protected function getHTMLTableCellSpacingV(array $elm): float
    {
        $cellspacing = isset($elm['pendingcellspacingv']) ? $elm['pendingcellspacingv'] : 0.0;

        if ($elm['border-collapse'] === 'collapse') {
            return 0.0;
        }

        return $cellspacing;
    }

    /**
     * Extract a background color token from the CSS background shorthand.
     * Unsupported image/position/repeat parts are ignored.
     */
    protected function getHTMLBackgroundShorthandColor(string $background): string
    {
        $background = \trim($background);
        if ($background === '') {
            return '';
        }

        // split at the whitespace runs that are not inside parentheses
        $parts = \preg_split('/(\s+)/u', $background, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return '';
        }

        $tokens = [];
        $token = '';
        $len = \strlen($background);
        $pos = 0;
        $parenpos = -1;
        foreach ($parts as $idx => $part) {
            $pos += \strlen($part);
            if (($idx % 2) === 0) {
                $token .= $part;
                continue;
            }

            if ($parenpos < $pos) {
                $parenpos = $pos + \strcspn($background, '()', $pos);
            }

            if ($parenpos < $len && $background[$parenpos] === ')') {
                $token .= $part;
                continue;
            }

            $tokens[] = $token;
            $token = '';
        }

        $tokens[] = $token;

        foreach ($tokens as $token) {
            $token = \trim($token);
            if ($token === '' || \str_contains($token, '/')) {
                continue;
            }

            try {
                $color = $this->getCSSColor($token);
            } catch (\Throwable) {
                $color = '';
            }
            if ($color !== '') {
                return $color;
            }
        }

        return '';
    }

    /**
     * Reset HTML flow cursor after an explicit page break.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function resetHTMLCursorAfterPageBreak(array &$hrc, float &$tpx, float &$tpy, float &$tpw): void
    {
        $region = $this->page->getRegion();
        $regiontop = $region['RY'];
        $tpy = \max($regiontop, $hrc['cellctx']['originy']);
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
        $hrc['cellctx']['floatrowleftw'] = 0.0;
        $hrc['cellctx']['floatrowrightw'] = 0.0;
        $hrc['cellctx']['floatrowtop'] = 0.0;
        $hrc['cellctx']['floatrowbottom'] = 0.0;
        $hrc['cellctx']['pendingblockmarginb'] = 0.0;
    }

    /**
     * Apply conservative named-page semantics for block-level HTML elements.
     *
     * Full @page templates are not implemented. A named page token is treated
     * as a section boundary: a break-before is forced when the requested page
     * name changes and the cursor is not already at the top of a fresh
     * page/region.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param THTMLAttrib $elm Current DOM element.
     *
     */
    protected function applyHTMLNamedPageSemantics(
        array &$hrc,
        array $elm,
        bool $hasExplicitBreakBefore,
        float $tpx,
        float $tpy,
    ): bool {
        $requestedPage = \strtolower(\trim($elm['page']));
        if ($requestedPage === '' || $requestedPage === 'auto') {
            return false;
        }

        $display = \strtolower(\trim($elm['display']));
        if ($display === 'none' || $display === 'inline' || $display === 'inline-block') {
            return false;
        }

        $isBlockLike = $elm['block'];
        if (!$isBlockLike && !\in_array($display, ['block', 'list-item', 'table', 'table-row'], true)) {
            return false;
        }

        $activePage = \strtolower(\trim($hrc['cellctx']['activepage'] ?? 'auto'));
        if ($activePage === $requestedPage) {
            return false;
        }

        $hrc['cellctx']['activepage'] = $requestedPage;

        if ($hasExplicitBreakBefore) {
            return false;
        }

        $atFlowStart =
            $tpy <= ($hrc['cellctx']['originy'] + self::WIDTH_TOLERANCE)
            && $tpx <= ($hrc['cellctx']['originx'] + self::WIDTH_TOLERANCE)
            && $hrc['cellctx']['lineadvance'] <= self::WIDTH_TOLERANCE
            && $hrc['cellctx']['linebottom'] <= ($tpy + self::WIDTH_TOLERANCE);
        if ($atFlowStart) {
            return false;
        }

        return true;
    }

    /**
     * Return the current HTML line advance, including previously rendered inline fragments.
     * For a closing tag the line is measured with the element itself, then the font of the
     * closing tag (the font after the element) is selected.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Throwable
     */
    protected function getCurrentHTMLLineAdvance(array &$hrc, int $key): float
    {
        $lineadvance = 0.0;
        if ($hrc['cellctx']['lineadvance'] > 0) {
            $lineadvance = $hrc['cellctx']['lineadvance'];
        }

        $node = $hrc['dom'][$key] ?? null;
        if ($node !== null && $node['tag'] && !$node['opening'] && isset($hrc['dom'][$node['parent']])) {
            $advance = $this->getHTMLLineAdvance($hrc, $node['parent']);
            $this->getHTMLFontMetric($hrc, $key);

            return \max($lineadvance, $advance);
        }

        return \max($lineadvance, $this->getHTMLLineAdvance($hrc, $key));
    }

    /**
     * Track the tallest inline fragment rendered on the current HTML line.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function updateHTMLLineAdvance(array &$hrc, float $lineadvance): void
    {
        if ($lineadvance <= 0.0) {
            return;
        }

        if ($hrc['cellctx']['lineadvance'] <= 0 || $lineadvance > $hrc['cellctx']['lineadvance']) {
            $hrc['cellctx']['lineadvance'] = $lineadvance;
        }
    }

    /**
     * Normalize plain HTML text before rendering it.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    /**
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getHTMLWhiteSpaceMode(array &$hrc, int $key = -1): string
    {
        if ($hrc['prelevel'] > 0) {
            return 'pre';
        }

        $node = $key >= 0 ? $this->getHTMLDOMNode($hrc['dom'], $key) : null;
        if ($node !== null) {
            $mode = \strtolower(\trim($node['white-space']));
            if (\in_array($mode, ['normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line'], true)) {
                return $mode;
            }
        }

        return 'normal';
    }

    /**
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function isHTMLPreLikeWhiteSpaceMode(array &$hrc, int $key = -1): bool
    {
        $mode = $this->getHTMLWhiteSpaceMode($hrc, $key);
        return $mode === 'pre' || $mode === 'pre-wrap';
    }

    /**
     * Normalize the text of a node for layout: font variant, white space and the
     * line break controls of the word-break, overflow-wrap and white-space rules.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function normalizeHTMLText(array &$hrc, string $text, int $key = -1): string
    {
        return $this->applyHTMLWordBreakRules($hrc, $this->normalizeHTMLTextSpaces($hrc, $text, $key), $key);
    }

    /**
     * Apply the font variant and the white-space rules to the text of a node.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function normalizeHTMLTextSpaces(array &$hrc, string $text, int $key = -1): string
    {
        $text = $this->applyHTMLFontVariant($hrc, $text, $key);

        $mode = $this->getHTMLWhiteSpaceMode($hrc, $key);
        if ($mode === 'pre' || $mode === 'pre-wrap') {
            return $text;
        }

        if ($mode === 'pre-line') {
            $text = \str_replace(["\r\n", "\r", "\f"], "\n", $text);
            $lines = \explode("\n", $text);
            $count = \count($lines);
            for ($idx = 0; $idx < $count; ++$idx) {
                $lineText = $lines[$idx] ?? '';
                $normalizedLine = \preg_replace('/[^\S\n' . self::NO_BREAK_SPACE_CLASS . ']+/u', ' ', $lineText);
                $line = \is_string($normalizedLine) ? $normalizedLine : '';
                $lines[$idx] = \trim($line, ' ');
            }

            return \implode("\n", $lines);
        }

        $text = \preg_replace('/' . self::HTML_COLLAPSIBLE_SPACE . '+/u', ' ', $text) ?? '';
        if ($text === '') {
            return '';
        }

        if (\trim($text) === '') {
            return ' ';
        }

        if ($mode === 'nowrap') {
            // Keep collapsed spacing but remove wrap opportunities at spaces.
            return \str_replace(' ', "\u{00A0}", $text);
        }

        return $text;
    }

    /**
     * Apply font-variant transformations needed by the renderer.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function applyHTMLFontVariant(array &$hrc, string $text, int $key = -1): string
    {
        if ($key < 0) {
            return $text;
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return $text;
        }

        $variant = \strtolower(\trim($elm['font-variant']));
        if ($variant !== 'small-caps') {
            return $text;
        }

        return \mb_convert_case($text, MB_CASE_UPPER, $this->encoding);
    }

    /**
     * Apply the word-break and white-space CSS rules to the line break opportunities
     * of the text.
     *
     * - white-space: nowrap keeps the whole text together (a WORD JOINER is inserted
     *   between any two characters);
     * - word-break: keep-all keeps CJK text together (a WORD JOINER is inserted between
     *   any two characters when one of them is a CJK character);
     * - word-break: break-all allows a line break between any two characters.
     *
     * A word wider than the line is broken between two characters by the text layer
     * (see enableWordBreakFallback()), which provides overflow-wrap: break-word and
     * anywhere and word-break: break-word. The rules can be applied twice to the same
     * text: no control is inserted next to another one.
     *
     * @param THTMLRenderContext $hrc HTML render context
     * @param string $text Normalized text to process
     * @param int $key Element key in DOM
     * @return string Text with the line break controls inserted where needed
     *
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function applyHTMLWordBreakRules(array &$hrc, string $text, int $key = -1): string
    {
        if ($text === '' || \trim($text) === '') {
            return $text;
        }

        if ($this->getHTMLWhiteSpaceMode($hrc, $key) === 'nowrap') {
            return $this->insertHTMLBetweenChars($text, self::WORD_JOINER, false);
        }

        $wordBreak = $this->getHTMLInheritedTextProperty($hrc, $key, 'word-break');
        if ($wordBreak === 'keep-all') {
            return $this->insertHTMLBetweenChars($text, self::WORD_JOINER, true);
        }

        if ($wordBreak === 'break-all') {
            return $this->insertHTMLBetweenChars($text, UnicodeConstant::ZERO_WIDTH_SPACE, false);
        }

        return $text;
    }

    /**
     * Returns the value of an inherited text property of the element or of its closest
     * ancestor that sets it, or 'normal'.
     *
     * The result for each visited node is stored in $hrc['inheritcache'].
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param string $prop Property name: 'word-break' or 'overflow-wrap'.
     */
    protected function getHTMLInheritedTextProperty(array &$hrc, int $key, string $prop): string
    {
        $current = $key;
        $visited = [];
        $result = 'normal';
        while ($current >= 0 && isset($hrc['dom'][$current])) {
            if (isset($hrc['inheritcache'][$prop][$current])) {
                $result = $hrc['inheritcache'][$prop][$current];
                break;
            }

            $visited[] = $current;
            $value = $prop === 'word-break'
                ? $hrc['dom'][$current]['word-break'] ?? ''
                : $hrc['dom'][$current]['overflow-wrap'] ?? '';
            if ($value !== '') {
                $result = \strtolower($value);
                break;
            }

            $parent = $hrc['dom'][$current]['parent'];
            if ($parent === $current) {
                break;
            }

            $current = $parent;
        }

        foreach ($visited as $node) {
            $hrc['inheritcache'][$prop][$node] = $result;
        }

        return $result;
    }

    /**
     * Return the code points of a text without the characters prepareText() drops
     * from the layout (see getLayoutOrdArr()). No warning is recorded.
     *
     * @return array<int, int>
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLLayoutOrdArr(string $text): array
    {
        $ordarr = \array_values($this->uniconv->strToOrdArr($text));
        if (!$this->dropsUnmappedOrds()) {
            return $ordarr;
        }

        $kept = [];
        foreach ($ordarr as $ord) {
            if ($this->isDroppedLayoutOrd($ord)) {
                continue;
            }

            $kept[] = $ord;
        }

        return $kept;
    }

    /**
     * Insert a code point between two adjacent characters of the text that are not
     * spaces, line break controls or combining marks; when $cjk is true, only where
     * one of them is a CJK character (U+2E80 or above).
     *
     * @param string $text Text to process.
     * @param int    $insert Code point to insert.
     * @param bool   $cjk True to insert only next to the CJK characters.
     *
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function insertHTMLBetweenChars(string $text, int $insert, bool $cjk): string
    {
        $ordarr = $this->uniconv->strToOrdArr($text);
        $out = [];
        $prev = -1;
        foreach ($ordarr as $ord) {
            if ($prev >= 0 && UnicodeType::getType($ord) === 'NSM') {
                // a combining mark belongs to the character before it
                $out[] = $ord;
                continue;
            }

            if (
                $prev >= 0
                && (!$cjk || $prev >= self::FIRST_CJK_ORD || $ord >= self::FIRST_CJK_ORD)
                && $this->isHTMLCharBreak($prev, $ord)
            ) {
                $out[] = $insert;
            }

            $out[] = $ord;
            $prev = $ord;
        }

        return \count($out) === \count($ordarr) ? $text : \implode('', $this->uniconv->ordArrToChrArr($out));
    }

    /**
     * Returns true when word-break: break-all allows a line break between two characters.
     */
    protected function isHTMLCharBreak(int $prev, int $ord): bool
    {
        foreach ([$prev, $ord] as $code) {
            if (
                isset(self::INVISIBLE_ORD[$code])
                || isset(self::NO_BREAK_ORD[$code])
                || isset(self::JOINER_ORD[$code])
                || isset(self::NO_IDEOGRAPHIC_BREAK_TYPES[UnicodeType::getType($code)])
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return a typed default text-dimension structure for HTML text helpers.
     *
     * @return TTextDims
     */
    protected function getHTMLDefaultTextDims(): array
    {
        return self::DIM_DEFAULT;
    }

    /**
     * Prepare HTML text preserving explicit soft hyphen characters.
     *
     * @param string $txt Input text to normalize and convert.
     * @param array<int, int> $ordarr Output array of UTF-8 code points.
     * @param TTextDims $dim Output measured text dimensions.
     * @param string $forcedir If 'R' forces RTL, if 'L' forces LTR.
     * @param bool $baseRtl Out-param: true when the fragment base direction is RTL.
     * @param TBidiLevels $bidi Out-param: Bidi levels of $ordarr (see prepareText()).
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function prepareHTMLText(
        string &$txt,
        array &$ordarr,
        array &$dim,
        string $forcedir = '',
        bool &$baseRtl = false,
        array &$bidi = self::BIDI_NONE,
    ): void {
        $prevSoftHyphen = $this->htmlRenderSoftHyphen;
        $this->htmlRenderSoftHyphen = true;
        try {
            $this->prepareText($txt, $ordarr, $dim, $forcedir, $baseRtl, $bidi);
        } finally {
            $this->htmlRenderSoftHyphen = $prevSoftHyphen;
        }
    }

    /**
     * HTML rendering can opt in to preserve SOFT HYPHEN for discretionary wraps.
     */
    protected function cleanupText(string $txt): string
    {
        $txt = \str_replace("\r", ' ', $txt);
        $txt = \str_replace(self::HTML_KEPT_SPACE, ' ', $txt);

        if (!$this->htmlRenderSoftHyphen) {
            return \str_replace($this->uniconv->chr(UnicodeConstant::SOFT_HYPHEN), '', $txt);
        }

        return $txt;
    }

    /**
     * Reset the cursor to the current HTML block origin.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function resetHTMLLineCursor(array &$hrc, float &$tpx, float &$tpw): void
    {
        $tpx = $hrc['cellctx']['originx'];
        $tpw = $hrc['cellctx']['maxwidth'];
        $hrc['cellctx']['lineoriginx'] = $hrc['cellctx']['originx'];
        $hrc['cellctx']['lineadvance'] = 0.0;
        $hrc['cellctx']['linebottom'] = 0.0;
        $hrc['cellctx']['lineascent'] = 0.0;
        $hrc['cellctx']['linewordspacing'] = 0.0;
        $hrc['cellctx']['linewrapped'] = false;
    }

    /**
     * Reset the cursor to the current table origin.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param array{originx: float, width: float} $table Active table cursor state.
     */
    protected function resetHTMLTableCursor(array &$hrc, float &$tpx, float &$tpw, array $table): void
    {
        $tpx = $table['originx'];
        $tpw = $table['width'];
        $hrc['cellctx']['lineoriginx'] = $table['originx'];
        $hrc['cellctx']['lineadvance'] = 0.0;
        $hrc['cellctx']['linebottom'] = 0.0;
        $hrc['cellctx']['lineascent'] = 0.0;
        $hrc['cellctx']['linewordspacing'] = 0.0;
        $hrc['cellctx']['linewrapped'] = false;
    }

    /**
     * Return true when there is an active float row intersecting the current cursor.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function hasActiveHTMLFloatRow(array &$hrc, float $tpy): bool
    {
        $bottom = $hrc['cellctx']['floatrowbottom'];

        // Treat near-equal coordinates as active so the next block is placed
        // safely below float borders/strokes instead of touching/overlapping.
        return $bottom > ($tpy - self::WIDTH_TOLERANCE);
    }

    /**
     * Move the cursor below the active float row and clear float occupancy state.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function flushHTMLFloatRow(array &$hrc, float &$tpx, float &$tpy, float &$tpw): void
    {
        $bottom = $hrc['cellctx']['floatrowbottom'];
        if ($bottom > $tpy) {
            $tpy = $bottom;
        }

        $hrc['cellctx']['floatrowleftw'] = 0.0;
        $hrc['cellctx']['floatrowrightw'] = 0.0;
        $hrc['cellctx']['floatrowtop'] = 0.0;
        $hrc['cellctx']['floatrowbottom'] = 0.0;
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
    }

    /**
     * Measure the width of the remaining inline run on the current HTML line.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $startkey First DOM array key of the run.
     * @param float $lineOffset Fragment offset on the current line.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function measureHTMLInlineRunWidth(array &$hrc, int $startkey, float $lineOffset = 0.0): float
    {
        $dom = &$hrc['dom'];
        $numel = \count($dom);
        $runwidth = 0.0;

        for ($key = $startkey; $key < $numel; ++$key) {
            $node = $this->getHTMLDOMNode($dom, $key);
            if (!\is_array($node)) {
                continue;
            }

            if ($node['tag']) {
                if ($node['value'] === 'img' && $node['opening']) {
                    $lineheight = $this->getHTMLLineAdvance($hrc, $key);
                    $imgdim = $this->getHTMLResolvedImageDimensions($node, $lineheight, $hrc['cellctx']['maxwidth']);
                    $imgwidth = $imgdim['width'];
                    if ($imgwidth > 0.0) {
                        $runwidth += $imgwidth;
                    }

                    continue;
                }

                if ($key > $startkey && ($node['block'] || $node['value'] === 'br')) {
                    break;
                }

                continue;
            }

            $nodeValue = $node['value'];
            $text = $this->normalizeHTMLText($hrc, $nodeValue, $key);
            if ($text === '') {
                continue;
            }

            // The renderer drops collapsible spaces at line start, so the measured
            // run must drop them too: otherwise the run looks wider than the first
            // fragment and the caller assumes a following inline sibling.
            if (
                $key === $startkey
                && $lineOffset <= self::WIDTH_TOLERANCE
                && !$this->isHTMLPreLikeWhiteSpaceMode($hrc, $key)
            ) {
                $text = \ltrim($text);
                if ($text === '') {
                    continue;
                }
            }

            $this->getHTMLFontMetric($hrc, $key);
            $runwidth += $this->getStringWidth($text);
        }

        return $runwidth;
    }

    /**
     * Collect a maximal inline run of uniform right-to-left text fragments starting
     * at $startKey, for the RTL inter-fragment layout engine.
     *
     * Returns the ordered logical pieces (each text piece carries the DOM key whose
     * baked-in font and color it renders with; each image piece carries its
     * resolved source and box) and the last consumed DOM key. Inline images are
     * accepted as atomic boxes. Returns null for runs this engine does not lay
     * out: mixed direction, links, inline-block and decorated spans, which stay
     * on the forward-cursor path.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @return array{pieces: array<int, THTMLRtlPiece>, endkey: int}|null
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function collectHTMLRtlInlineRun(array &$hrc, int $startKey): ?array
    {
        $dom = &$hrc['dom'];
        $numel = \count($dom);
        $start = $this->getHTMLDOMNode($dom, $startKey);
        if (!\is_array($start) || $start['dir'] !== 'rtl') {
            return null;
        }

        // The run starts at a text fragment or at a leading inline image; any other
        // tag (a block/span boundary) is not a run start this engine begins from.
        if ($start['tag'] && !($start['value'] === 'img' && $start['opening'])) {
            return null;
        }

        $pieces = [];
        $endkey = $startKey;
        for ($key = $startKey; $key < $numel; ++$key) {
            $node = $this->getHTMLDOMNode($dom, $key);
            if (!\is_array($node)) {
                continue;
            }

            if ($node['tag']) {
                $val = $node['value'];
                if ($val === 'img') {
                    if ($node['opening']) {
                        $imgPiece = $this->buildHTMLRtlImagePiece($hrc, $node, $key);
                        if ($imgPiece === null) {
                            // Missing source or non-positive size: defer the whole run to
                            // the forward-cursor path (alt-text fallback etc.).
                            return null;
                        }

                        $pieces[] = $imgPiece;
                    }

                    $endkey = $key;
                    continue;
                }

                if ($key > $startKey && ($node['block'] || $val === 'br')) {
                    break; // end of the inline run
                }

                if ($node['opening']) {
                    $disp = \strtolower(\trim($node['display']));
                    if ($val === 'a' || $disp === 'inline-block' || $node['bgcolor'] !== '' || $node['border'] !== []) {
                        // Links, inline-block and decorated spans keep the existing path.
                        return null;
                    }
                }

                $endkey = $key;
                continue;
            }

            // The whole run must share a single RTL base direction; a fragment of a
            // different direction means mixed bidi across fragments (needs full UBA).
            if ($node['dir'] !== 'rtl') {
                return null;
            }

            $text = $this->normalizeHTMLText($hrc, $node['value'], $key);
            $endkey = $key;
            if ($text === '') {
                continue;
            }

            $pieces[] = [
                'key' => $key,
                'text' => $text,
                'image' => false,
                'src' => '',
                'width' => 0.0,
                'height' => 0.0,
                'valign' => '',
            ];
        }

        if (\count($pieces) < 2) {
            // A single fragment lays out through getTextCell.
            return null;
        }

        return ['pieces' => $pieces, 'endkey' => $endkey];
    }

    /**
     * Build an atomic image piece for the RTL inter-fragment run-list from an <img>
     * DOM node, or null when the image has no usable source or non-positive size (the
     * caller then defers the whole run to the forward-cursor renderer).
     *
     * @param THTMLRenderContext $hrc  HTML render context.
     * @param THTMLAttrib $node <img> DOM node.
     * @param int $key DOM array key.
     *
     * @return THTMLRtlPiece|null
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function buildHTMLRtlImagePiece(array &$hrc, array $node, int $key): ?array
    {
        $attr = $node['attribute'];
        if (!isset($attr['src']) || !\is_string($attr['src']) || $attr['src'] === '') {
            return null;
        }

        $src = $this->resolveHTMLImageSource($attr['src']);
        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
        $imgdim = $this->getHTMLResolvedImageDimensions($node, $lineheight, $hrc['cellctx']['maxwidth']);
        $width = $imgdim['width'];
        $height = $imgdim['height'];
        if ($width <= 0.0 || $height <= 0.0) {
            return null;
        }

        $valign = isset($attr['align']) && \is_string($attr['align']) ? \strtolower(\trim($attr['align'])) : 'bottom';

        return [
            'key' => $key,
            'text' => '',
            'image' => true,
            'src' => $src,
            'width' => $width,
            'height' => $height,
            'valign' => $valign,
        ];
    }

    /**
     * Lay out and render a uniform-RTL multi-fragment inline run right-to-left,
     * wrapping across fragment boundaries and stacking lines top-down: on each line
     * the first logical fragment hugs the right edge and each subsequent fragment is
     * placed to its left. Text fragments render in a box of their own width through
     * getTextCell() with forcedir 'R', keeping their internal glyph order and their
     * baked-in font and color. Inline images are placed as atomic boxes on the line.
     *
     * Returns ['out' => PDF code, 'endkey' => last consumed DOM key], or null to fall
     * back to the forward-cursor renderer: LTR, single fragment, mid-line start,
     * tables/links/PDF-UA, a single word or image wider than the line, or a run
     * taller than the remaining region with no way to continue (see $appendFragment).
     *
     * When the run overflows the current region and a per-page fragment sink is
     * available (addHTMLCell), the remaining right-to-left lines flow into the next
     * region/page: the lines that fit are emitted to the current page through
     * $appendFragment and the final region's lines are returned in 'out'.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param ?callable(string):void $appendFragment Per-page sink for the lines that
     *        fit before a region/page break; null disables region/page continuation.
     *
     * @return array{out: string, endkey: int}|null
     *
     * @throws \Throwable
     */
    protected function renderHTMLRtlInlineRun(
        array &$hrc,
        int $startKey,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): ?array {
        // Engine guards: only a plain inline flow at a fresh line start, no tables,
        // nested block cells, links, or PDF/UA tagging (handled by later increments).
        if (
            $this->isTaggedMode()
            || $hrc['tablestack'] !== []
            || $hrc['bcellctx'] !== []
            || $this->getCurrentHTMLLink($hrc) !== ''
        ) {
            return null;
        }

        $lineOriginX = $hrc['cellctx']['lineoriginx'];
        if ($tpx > ($lineOriginX + self::WIDTH_TOLERANCE)) {
            return null; // mid-line interception is not supported yet
        }

        $availableWidth = $hrc['cellctx']['maxwidth'] > 0 ? $hrc['cellctx']['maxwidth'] : $tpw;
        if ($availableWidth <= 0.0) {
            return null;
        }

        $run = $this->collectHTMLRtlInlineRun($hrc, $startKey);
        if ($run === null) {
            return null;
        }

        // Inline space already taken at the start of the first line (an inside list
        // marker), which shortens that line only.
        $firstLineInset = $hrc['cellctx']['firstlineinset'];

        $built = $this->buildHTMLRtlRunLines($hrc, $run['pieces'], $availableWidth, $firstLineInset);
        if ($built === null) {
            return null;
        }

        $hrc['cellctx']['firstlineinset'] = 0.0;

        $lines = $built['lines'];
        $lineascent = $built['ascent'];
        $lineAdvance = $built['advance'];
        $numLines = \count($lines);

        // A run taller than the space left in the current region flows into the
        // next region/page when there is a per-page fragment sink (addHTMLCell),
        // no fixed cell height, no open styled block buffer and a region or page
        // to advance to. Otherwise it falls back to the forward-cursor path.
        $runHeight = $numLines * $lineAdvance;
        $fitsInRegion = $runHeight <= ($this->getHTMLRemainingHeight($hrc, $tpy) + self::WIDTH_TOLERANCE);
        $canContinue =
            $appendFragment !== null
            && $hrc['cellctx']['maxheight'] <= 0.0
            && $hrc['blockbuf'] === []
            && $this->htmlCanAdvanceRegion();
        if (!$fitsInRegion && !$canContinue) {
            return null;
        }

        // Place each line right-to-left, stacking top-down: the first logical
        // fragment of a line hugs the right edge, each subsequent fragment to its
        // left; lines advance downward in logical (reading) order. When the run
        // overflows the region, the lines that fit are emitted to the current page
        // and the cursor breaks into the next region/page for the remainder.
        $lineRight = $lineOriginX + $availableWidth;
        $align = $this->getHTMLRtlRunAlign($hrc, $startKey);
        $out = '';
        $lastLineTop = $tpy;
        $prevSoftHyphen = $this->htmlRenderSoftHyphen;
        $this->htmlRenderSoftHyphen = true;
        try {
            $y = $tpy;
            $idx = 0;
            while ($idx < $numLines) {
                // How many of the remaining lines fit in the current region from $y?
                // At least one always renders so a single line taller than the region
                // makes progress instead of looping.
                $maxFit = (int) \floor(
                    ($this->getHTMLRemainingHeight($hrc, $y) + self::WIDTH_TOLERANCE) / $lineAdvance,
                );
                if ($maxFit < 1) {
                    $maxFit = 1;
                }

                $regionEnd = \min($numLines, $idx + $maxFit);
                for ($j = $idx; $j < $regionEnd; ++$j) {
                    $line = $lines[$j] ?? null;
                    if (!\is_array($line)) {
                        continue;
                    }

                    $lastLineTop = $y + (($j - $idx) * $lineAdvance);
                    // The first line starts left of the run's right edge by the inset.
                    $rowRight = $j === 0 ? $lineRight - $firstLineInset : $lineRight;
                    $rowWidth = $j === 0 ? $availableWidth - $firstLineInset : $availableWidth;
                    $natural = $align === 'R' ? 0.0 : $this->measureHTMLRtlLineWidth($hrc, $line);
                    $placement = $this->getHTMLRtlLinePlacement(
                        $line,
                        $align,
                        $rowRight,
                        $rowWidth,
                        $natural,
                        $j < ($numLines - 1),
                    );
                    $lineLeft = $rowRight;
                    $lineOut = $this->renderHTMLRtlLine(
                        $hrc,
                        $line,
                        $placement['right'],
                        $lastLineTop,
                        $lineascent,
                        $lineAdvance,
                        $placement['wordspacing'],
                        $lineLeft,
                    );
                    $spread = $rowRight - $lineLeft - $natural;
                    if (
                        $placement['wordspacing'] > 0.0
                        && $spread > self::WIDTH_TOLERANCE
                        && \abs($rowRight - $lineLeft - $rowWidth) > self::WIDTH_TOLERANCE
                    ) {
                        // The width grows linearly with the word spacing: correct it by
                        // the number of spaces that received it.
                        $lineOut = $this->renderHTMLRtlLine(
                            $hrc,
                            $line,
                            $placement['right'],
                            $lastLineTop,
                            $lineascent,
                            $lineAdvance,
                            ($rowWidth - $natural) / ($spread / $placement['wordspacing']),
                        );
                    }

                    $out .= $lineOut;
                }

                $idx = $regionEnd;
                if ($idx >= $numLines || $appendFragment === null) {
                    // All lines placed, or (unreachable: overflow continuation requires
                    // a sink) no per-page sink to flush into.
                    break;
                }

                // More lines remain: flush this region's output onto the current page
                // ($canContinue guarantees a per-page sink) and break to the next
                // region/page. resetHTMLLineCursor (inside breakHTMLIfNeeded) moves the
                // origin, so re-derive the right edge for the (possibly resized) region.
                $breakY = $lastLineTop + $lineAdvance;
                $appendFragment($out);
                $out = '';
                $forceH = $this->getHTMLRemainingHeight($hrc, $breakY) + $lineAdvance + 1.0;
                $this->breakHTMLIfNeeded($hrc, $forceH, $tpx, $breakY, $tpw, $tph);
                $lineOriginX = $hrc['cellctx']['lineoriginx'];
                $availableWidth = $hrc['cellctx']['maxwidth'] > 0 ? $hrc['cellctx']['maxwidth'] : $tpw;
                $lineRight = $lineOriginX + $availableWidth;
                $y = $breakY;
                $lastLineTop = $breakY;
            }
        } finally {
            $this->htmlRenderSoftHyphen = $prevSoftHyphen;
        }

        // Leave the cursor at the last visual line of the final region, so the
        // following block/break flows below the run.
        $this->updateHTMLLineAdvance($hrc, $lineAdvance);
        $linebottom = $lastLineTop + $lineAdvance;
        if ($hrc['cellctx']['linebottom'] <= 0 || $linebottom > $hrc['cellctx']['linebottom']) {
            $hrc['cellctx']['linebottom'] = $linebottom;
        }

        $tpy = $lastLineTop;
        $tpx = $lineRight;
        if ($hrc['cellctx']['maxwidth'] > 0) {
            $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
        }

        $hrc['cellctx']['linewrapped'] = $numLines > 1;

        return ['out' => $out, 'endkey' => $run['endkey']];
    }

    /**
     * Returns the width (user units) of a right-to-left line placed by
     * renderHTMLRtlLine() without word spacing: from its right edge to the left end of
     * the glyphs of its last text fragment.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param array<int, THTMLRtlSegment> $segments Logical-order line segments.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function measureHTMLRtlLineWidth(array &$hrc, array $segments): float
    {
        $groups = $this->groupHTMLRtlLineSegments($segments);
        $width = 0.0;
        $inkWidth = 0.0;
        foreach ($groups as $group) {
            if ($group['image'] || \trim($group['text']) === '') {
                $width += \max(0.0, $group['width']);
                continue;
            }

            $this->getHTMLFontMetric($hrc, $group['key']);
            $leadm = [];
            $lead = \preg_match('/^ +/u', $group['text'], $leadm) === 1 ? $leadm[0] ?? '' : '';
            $body = \substr($group['text'], \strlen($lead));
            $width += ($lead !== '' ? $this->getStringWidth($lead) : 0.0) + $this->getStringWidth($body);
            $inkWidth = $width - $this->getHTMLRtlVisualLeftSpaceWidth($body);
        }

        return $inkWidth;
    }

    /**
     * Returns the width (user units) of the spaces drawn at the left end of a text
     * rendered right-to-left, in the current font.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLRtlVisualLeftSpaceWidth(string $text): float
    {
        $ordarr = [];
        $dim = self::DIM_DEFAULT;
        $baseRtl = false;
        $bidi = self::BIDI_NONE;
        $this->prepareText($text, $ordarr, $dim, 'R', $baseRtl, $bidi);
        $spaces = 0;
        foreach ($this->reorderOrdArr($ordarr, $bidi) as $ord) {
            if (isset(self::INVISIBLE_ORD[$ord])) {
                continue;
            }

            if ($ord !== UnicodeConstant::SPACE) {
                break;
            }

            ++$spaces;
        }

        return $spaces > 0 ? $this->getStringWidth(\str_repeat(' ', $spaces)) : 0.0;
    }

    /**
     * Returns the text alignment of a right-to-left inline run: the CSS text-align of
     * its first node ('L', 'C', 'R' or 'J'), right when it is not set.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getHTMLRtlRunAlign(array &$hrc, int $startKey): string
    {
        $align = \strtoupper((string) ($this->getHTMLDOMNode($hrc['dom'], $startKey)['align'] ?? ''));

        return \in_array($align, ['L', 'C', 'J'], true) ? $align : 'R';
    }

    /**
     * Returns the right edge and the word spacing of a right-to-left line for the run
     * alignment: 'C' and 'L' move the line left by half or all of its free width, 'J'
     * spreads the free width over the spaces of every line but the last one.
     *
     * @param array<int, THTMLRtlSegment> $segments Line segments.
     * @param string $align     Run alignment ('L', 'C', 'R' or 'J').
     * @param float  $right     Right edge of the line box.
     * @param float  $width     Width of the line box.
     * @param float  $lineWidth Width of the line placed at the right edge.
     * @param bool   $justify   False for the last line of the run.
     *
     * @return array{right: float, wordspacing: float}
     */
    protected function getHTMLRtlLinePlacement(
        array $segments,
        string $align,
        float $right,
        float $width,
        float $lineWidth,
        bool $justify,
    ): array {
        $text = '';
        foreach ($segments as $segment) {
            if ($segment['image']) {
                continue;
            }

            $text .= $segment['text'];
        }

        // The spaces at the end of the line (its left end) are not spread.
        $spaces = \substr_count(\rtrim($text, ' '), ' ');

        $free = \max(0.0, $width - $lineWidth);

        return match ($align) {
            'C' => ['right' => $right - ($free / 2.0), 'wordspacing' => 0.0],
            'L' => ['right' => $right - $free, 'wordspacing' => 0.0],
            'J' => ['right' => $right, 'wordspacing' => $justify && $spaces > 0 ? $free / $spaces : 0.0],
            default => ['right' => $right, 'wordspacing' => 0.0],
        };
    }

    /**
     * Render one right-to-left visual line of a collected RTL inline run, returning
     * its PDF code. Segments are grouped per fragment (groupHTMLRtlLineSegments) so
     * each fragment renders through a single getTextCell (keeping its internal Bidi
     * context), and placed right-to-left: the first logical fragment hugs the line's
     * right edge ($lineRight) and the cursor advances leftward. Inline images are
     * placed as atomic boxes; whitespace-only groups advance the cursor without
     * drawing. See renderHTMLRtlInlineRun().
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param array<int, THTMLRtlSegment> $segments Logical-order line segments.
     * @param float $wordSpacing Word spacing added to each space (justified line).
     * @param float $lineLeft    Set to the left edge reached by the line.
     *
     * @throws \Throwable
     */
    protected function renderHTMLRtlLine(
        array &$hrc,
        array $segments,
        float $lineRight,
        float $lineTop,
        float $lineascent,
        float $lineAdvance,
        float $wordSpacing = 0.0,
        float &$lineLeft = 0.0,
    ): string {
        $out = '';
        $cursor = $lineRight;

        // Regroup consecutive segments from the same fragment so each fragment
        // renders through a single getTextCell, keeping its internal Bidi context
        // (bracket pairing, neutral resolution) while still allowing wraps between
        // fragments.
        $groups = $this->groupHTMLRtlLineSegments($segments);
        // The last text group ends the line at its left: its trailing spaces are
        // not part of the line width.
        $lastText = -1;
        foreach ($groups as $gidx => $group) {
            if ($group['image'] || \trim($group['text']) === '') {
                continue;
            }

            $lastText = $gidx;
        }

        $lineLeft = $cursor;
        foreach ($groups as $gidx => $group) {
            if ($group['image']) {
                // Image box on the RTL line: its right edge sits at the cursor and the
                // cursor then advances leftward by the box width. Vertically it is
                // bottom-aligned to the line baseline (lineTop + lineascent) by
                // default, or top/middle.
                $imgWidth = $group['width'];
                if ($imgWidth <= 0.0) {
                    continue;
                }

                $imgHeight = $group['height'];
                $imagex = $cursor - $imgWidth;
                if ($cursor > 0.0) {
                    $imagey = match ($group['valign']) {
                        'top' => $lineTop,
                        'middle' => $lineTop + (($lineAdvance - $imgHeight) / 2.0),
                        default => $lineTop + $lineascent - $imgHeight,
                    };
                    $imagey += $this->getHTMLBaselineOffset($hrc, $group['key']);
                    try {
                        $out .= $this->buildHTMLImageXObject($group['src'], $imagex, $imagey, $imgWidth, $imgHeight);
                        $cursor = $imagex;
                    } catch (\Throwable) {
                        // Broken image source: draw the image alt text in the reserved
                        // slot and advance the cursor by the alt's extent, or by the
                        // box width when there is no alt text.
                        $fallback = $this->renderHTMLRtlImageAlt(
                            $hrc,
                            $group['key'],
                            $cursor,
                            $lineTop + $this->getHTMLBaselineOffset($hrc, $group['key']),
                            $imagex,
                        );
                        $out .= $fallback['out'];
                        $cursor = $fallback['cursor'];
                    }
                } else {
                    $cursor = $imagex;
                }

                continue;
            }

            $groupText = $group['text'];
            if (\trim($groupText) === '') {
                // A whitespace-only group advances the cursor but draws nothing.
                $spacing = $gidx < $lastText ? $wordSpacing * \substr_count($groupText, ' ') : 0.0;
                $cursor -= $group['width'] + $spacing;
                continue;
            }

            $key = $group['key'];
            $node = $this->getHTMLDOMNode($hrc['dom'], $key);
            if (!\is_array($node)) {
                continue;
            }

            $this->getHTMLFontMetric($hrc, $key);
            $renderY = $lineTop + ($lineascent - $group['ascent']);
            $renderY += $this->getHTMLBaselineOffset($hrc, $key);

            // getTextCell drops a fragment's leading collapsible space and keeps its
            // trailing one. Reserve the leading space as an explicit cursor gap to
            // preserve the inter-fragment spacing. The fragment is still rendered
            // whole, keeping its internal Bidi context.
            $leadm = [];
            $lead = \preg_match('/^ +/u', $groupText, $leadm) === 1 ? $leadm[0] ?? '' : '';
            if ($lead !== '') {
                $cursor -= $this->getStringWidth($lead) + ($wordSpacing * \strlen($lead));
            }

            if ($cursor <= 0.0) {
                continue;
            }

            if ($wordSpacing > 0.0) {
                // A justified line: the fragment fills a box widened by the word
                // spacing of its spaces, which ends at the cursor.
                $body = \substr($groupText, \strlen($lead));
                if ($gidx === $lastText) {
                    $body = \rtrim($body, ' ');
                }

                $boxWidth = $this->getStringWidth($body) + ($wordSpacing * \substr_count($body, ' '));
                $style = $node['fontstyle'];
                $strokeWidth = $node['stroke'];
                $out .=
                    $this->getHTMLTextPrefix($hrc, $key)
                    . $this->getTextCell(
                        $body,
                        $cursor - $boxWidth,
                        $renderY,
                        $boxWidth + self::WIDTH_TOLERANCE,
                        0,
                        0,
                        0,
                        'T',
                        'L',
                        static::ZEROCELL,
                        [],
                        $strokeWidth,
                        $wordSpacing,
                        0,
                        0,
                        true,
                        $node['fill'],
                        $strokeWidth > 0,
                        \str_contains($style, 'U'),
                        \str_contains($style, 'D'),
                        \str_contains($style, 'O'),
                        $node['clip'],
                        false,
                        'R',
                    );
                $cursor -= $boxWidth;
                $lineLeft = $gidx === $lastText ? $cursor : $lineLeft;
                continue;
            }

            // Render the fragment, without the leading space already reserved,
            // right-aligned in a box spanning from the page left edge (x = 0) to the
            // cursor. The box is wider than any fragment that fits on the line, so
            // getTextCell never wraps. The cursor then advances by the rendered left
            // edge taken from the bbox.
            $style = $node['fontstyle'];
            $strokeWidth = $node['stroke'];
            $textout = $this->getTextCell(
                \substr($groupText, \strlen($lead)),
                0.0,
                $renderY,
                $cursor,
                0,
                0,
                0,
                'T',
                'R',
                static::ZEROCELL,
                [],
                $strokeWidth,
                0,
                0,
                0,
                true,
                $node['fill'],
                $strokeWidth > 0,
                \str_contains($style, 'U'),
                \str_contains($style, 'D'),
                \str_contains($style, 'O'),
                $node['clip'],
                false,
                'R',
            );
            $out .= $this->getHTMLTextPrefix($hrc, $key) . $textout;
            $bbox = $this->getLastBBox();
            $cursor = $bbox['x'];
            if ($gidx === $lastText) {
                $lineLeft = $cursor + $this->getHTMLRtlVisualLeftSpaceWidth(\substr($groupText, \strlen($lead)));
            }
        }

        if ($lastText < 0) {
            $lineLeft = $cursor;
        }

        return $out;
    }

    /**
     * Render the alt text of an inline image as a right-to-left fallback fragment,
     * used when the image source cannot be drawn. The text is right-aligned so it
     * ends at the image box's right edge ($boxRight) and grows leftward.
     *
     * Returns the emitted PDF code and the resulting (leftward) cursor: the alt
     * text's actual left edge when something was drawn, otherwise $fallbackCursor
     * (the bare image-box advance, used when there is no alt text).
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int   $key            <img> DOM array key.
     * @param float $boxRight        Right edge of the reserved image box (cursor position).
     * @param float $renderY         Top ordinate of the line.
     * @param float $fallbackCursor  Cursor to keep when no alt text is drawn.
     *
     * @return array{out: string, cursor: float}
     *
     * @throws \Throwable
     */
    protected function renderHTMLRtlImageAlt(
        array &$hrc,
        int $key,
        float $boxRight,
        float $renderY,
        float $fallbackCursor,
    ): array {
        if ($boxRight <= 0.0) {
            return ['out' => '', 'cursor' => $fallbackCursor];
        }

        $node = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($node)) {
            return ['out' => '', 'cursor' => $fallbackCursor];
        }

        $attr = $node['attribute'];
        $alt = isset($attr['alt']) && \is_string($attr['alt']) ? $attr['alt'] : '[img]';
        if (\trim($alt) === '') {
            return ['out' => '', 'cursor' => $fallbackCursor];
        }

        $this->getHTMLFontMetric($hrc, $key);
        $textout = $this->getTextCell(
            $alt,
            0.0,
            $renderY,
            $boxRight,
            0,
            0,
            0,
            'T',
            'R',
            static::ZEROCELL,
            [],
            0.0,
            0,
            0,
            0,
            true,
            $node['fill'],
            false,
            false,
            false,
            false,
            $node['clip'],
            false,
            'R',
        );

        return ['out' => $this->getHTMLTextPrefix($hrc, $key) . $textout, 'cursor' => $this->getLastBBox()['x']];
    }

    /**
     * Merge consecutive text segments belonging to the same fragment (DOM key) into
     * single placement groups, concatenating their text and summing their widths, so
     * the fragment renders through one getTextCell with its Bidi context intact. An
     * image segment is always kept standalone (never merged), so it renders as its
     * own atomic box on the line.
     *
     * @param array<int, THTMLRtlSegment> $segments
     *
     * @return array<int, THTMLRtlSegment>
     */
    protected function groupHTMLRtlLineSegments(array $segments): array
    {
        /** @var array<int, THTMLRtlSegment> $groups */
        $groups = [];
        /** @var THTMLRtlSegment|null $cur */
        $cur = null;
        foreach ($segments as $segment) {
            $isImage = $segment['image'];
            if ($cur !== null && !$isImage && !$cur['image'] && $segment['key'] === $cur['key']) {
                $cur['text'] .= $segment['text'];
                $cur['width'] += $segment['width'];
                if ($segment['ascent'] > $cur['ascent']) {
                    $cur['ascent'] = $segment['ascent'];
                }

                continue;
            }

            if ($cur !== null) {
                $groups[] = $cur;
            }

            $cur = $segment;
        }

        if ($cur !== null) {
            $groups[] = $cur;
        }

        return $groups;
    }

    /**
     * Break a collected RTL inline run into visual lines for right-to-left layout.
     *
     * Each text piece is tokenized (under its own baked-in font) into alternating
     * word / whitespace tokens, with the run's logical ends trimmed of collapsible
     * whitespace. A "word" is a maximal run of consecutive non-space tokens, which
     * may span fragment boundaries (for example an Arabic run immediately followed
     * by a Latin span, "الـ" + "PDF"); whitespace tokens are the break
     * opportunities. An image piece is an atomic, unbreakable word token whose width
     * is its rendered box width. The greedy fill returns the lines top-to-bottom in
     * logical (reading) order, each a list of placement segments in logical order.
     * Returns null when there are fewer than two pieces, when a single word or
     * image is wider than the line, or when the run has no measurable content.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param array<int, THTMLRtlPiece> $pieces Logical run pieces.
     * @param float $availableWidth Line width.
     * @param float $firstLineInset Inline space reserved at the start of the first line.
     *
     * @return array{
     *     lines: array<int, array<int, THTMLRtlSegment>>,
     *     ascent: float,
     *     advance: float
     * }|null
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function buildHTMLRtlRunLines(
        array &$hrc,
        array $pieces,
        float $availableWidth,
        float $firstLineInset = 0.0,
    ): ?array {
        if ($availableWidth <= 0.0) {
            return null;
        }

        $count = \count($pieces);

        // Tokenize each piece into word / whitespace tokens measured under its font.
        /** @var array<int, array{key: int, text: string, width: float, ascent: float, space: bool, image: bool, height: float, valign: string, src: string}> $tokens */
        $tokens = [];
        $maxAscent = 0.0;
        $maxAdvance = 0.0;
        $pieceCount = 0;
        foreach ($pieces as $idx => $piece) {
            if ($piece['image']) {
                // An image is one atomic, unbreakable word token. It contributes its
                // height to both the line ascent (bottom edge aligns to the baseline)
                // and the line advance (so a tall image grows the line height).
                ++$pieceCount;
                $imgHeight = $piece['height'];
                if ($imgHeight > $maxAscent) {
                    $maxAscent = $imgHeight;
                }

                if ($imgHeight > $maxAdvance) {
                    $maxAdvance = $imgHeight;
                }

                $tokens[] = [
                    'key' => $piece['key'],
                    'text' => '',
                    'width' => $piece['width'],
                    'ascent' => $imgHeight,
                    'space' => false,
                    'image' => true,
                    'height' => $imgHeight,
                    'valign' => $piece['valign'],
                    'src' => $piece['src'],
                ];
                continue;
            }

            $text = $piece['text'];
            if ($idx === 0) {
                $text = \ltrim($text);
            }

            if ($idx === ($count - 1)) {
                $text = \rtrim($text);
            }

            if ($text === '') {
                continue;
            }

            ++$pieceCount;
            $key = $piece['key'];
            $this->getHTMLFontMetric($hrc, $key);
            $curfont = $this->font->getCurrentFont();
            $ascent = $this->toUnit($curfont['ascent']);
            $advance = $this->getHTMLLineAdvance($hrc, $key);
            if ($ascent > $maxAscent) {
                $maxAscent = $ascent;
            }

            if ($advance > $maxAdvance) {
                $maxAdvance = $advance;
            }

            $parts = \preg_split('/( +)/u', $text, -1, \PREG_SPLIT_DELIM_CAPTURE | \PREG_SPLIT_NO_EMPTY);
            if ($parts === false) {
                return null;
            }

            foreach ($parts as $part) {
                $tokens[] = [
                    'key' => $key,
                    'text' => $part,
                    'width' => $this->getStringWidth($part),
                    'ascent' => $ascent,
                    'space' => \trim($part) === '',
                    'image' => false,
                    'height' => 0.0,
                    'valign' => '',
                    'src' => '',
                ];
            }
        }

        if ($pieceCount < 2 || $tokens === [] || $maxAdvance <= 0.0) {
            return null;
        }

        // Group the tokens into units: a "word" (maximal run of non-space tokens,
        // possibly spanning fragments) or a "space" (maximal run of space tokens).
        // An image token is non-space, so it joins an adjacent word with no
        // intervening space (no break opportunity), exactly like glued text.
        /** @var array<int, array{space: bool, width: float, parts: array<int, THTMLRtlSegment>}> $units */
        $units = [];
        $curParts = [];
        $curWidth = 0.0;
        $curSpace = false;
        $curOpen = false;
        foreach ($tokens as $token) {
            $isSpace = $token['space'];
            if ($curOpen && $isSpace !== $curSpace) {
                $units[] = ['space' => $curSpace, 'width' => $curWidth, 'parts' => $curParts];
                $curParts = [];
                $curWidth = 0.0;
            }

            $curOpen = true;
            $curSpace = $isSpace;
            $curParts[] = [
                'key' => $token['key'],
                'text' => $token['text'],
                'width' => $token['width'],
                'ascent' => $token['ascent'],
                'image' => $token['image'],
                'height' => $token['height'],
                'valign' => $token['valign'],
                'src' => $token['src'],
            ];
            $curWidth += $token['width'];
        }

        // $tokens is non-empty (guarded above), so a final unit is always pending.
        $units[] = ['space' => $curSpace, 'width' => $curWidth, 'parts' => $curParts];

        $tolerance = $availableWidth + self::WIDTH_TOLERANCE;
        // The inset is inline space already taken on the first line, so only that
        // line is measured against the shortened width.
        $firstTolerance = \max(0.0, $availableWidth - $firstLineInset) + self::WIDTH_TOLERANCE;

        // Greedy fill: a deferred space joins the next word or is dropped at a break.
        /** @var array<int, array<int, THTMLRtlSegment>> $lines */
        $lines = [];
        /** @var array<int, THTMLRtlSegment> $line */
        $line = [];
        $lineWidth = 0.0;
        /** @var array<int, THTMLRtlSegment> $pendingSpace */
        $pendingSpace = [];
        $pendingSpaceWidth = 0.0;
        foreach ($units as $unit) {
            if ($unit['space']) {
                $pendingSpace = $unit['parts'];
                $pendingSpaceWidth = $unit['width'];
                continue;
            }

            $wordWidth = $unit['width'];
            if ($wordWidth > $tolerance) {
                // A single word wider than the line needs word-/char-breaking; defer
                // the whole run to the forward-cursor path.
                return null;
            }

            $projected = $lineWidth + ($line === [] ? 0.0 : $pendingSpaceWidth) + $wordWidth;
            $linetolerance = $lines === [] ? $firstTolerance : $tolerance;
            if ($line !== [] && $projected > $linetolerance) {
                // Break: the deferred space sits at the line end and is dropped.
                $lines[] = $line;
                $line = $unit['parts'];
                $lineWidth = $wordWidth;
            } else {
                if ($line !== [] && $pendingSpace !== []) {
                    foreach ($pendingSpace as $space) {
                        $line[] = $space;
                    }

                    $lineWidth += $pendingSpaceWidth;
                }

                foreach ($unit['parts'] as $wpart) {
                    $line[] = $wpart;
                }

                $lineWidth += $wordWidth;
            }

            $pendingSpace = [];
            $pendingSpaceWidth = 0.0;
        }

        if ($line !== []) {
            $lines[] = $line;
        }

        if ($lines === []) {
            return null;
        }

        return ['lines' => $lines, 'ascent' => $maxAscent, 'advance' => $maxAdvance];
    }

    /**
     * Measure the width of the inline chunk that fits on the next visual line.
     *
     * Unlike measureHTMLInlineRunWidth(), this method stops at the first wrap
     * point and returns only the first-line width, even when the remaining run
     * spans multiple wrapped lines.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function measureHTMLInlineLineWidth(array &$hrc, int $startkey, float $maxwidth): float
    {
        return $this->measureHTMLInlineLineMetrics($hrc, $startkey, $maxwidth)['width'];
    }

    /**
     * Measure width and spacing metadata for the next visual inline line.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @return array{width: float, spaces: int, wrapped: bool}
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function measureHTMLInlineLineMetrics(
        array &$hrc,
        int $startkey,
        float $maxwidth,
        float $wordspacing = 0.0,
    ): array {
        if ($maxwidth <= 0.0) {
            return ['width' => 0.0, 'spaces' => 0, 'wrapped' => false];
        }

        $dom = &$hrc['dom'];
        $numel = \count($dom);
        $linewidth = 0.0;
        $contentwidth = 0.0;
        $spaces = 0;
        $wrapped = false;
        $trailspaces = 0;
        $trailspacewidth = 0.0;
        $lastspaceonly = false;
        $wrapspaces = 0;

        for ($key = $startkey; $key < $numel; ++$key) {
            $node = $this->getHTMLDOMNode($dom, $key);
            if (!\is_array($node)) {
                continue;
            }

            if ($node['tag']) {
                if ($node['value'] === 'img' && $node['opening']) {
                    $lineheight = $this->getHTMLLineAdvance($hrc, $key);
                    // Percentages resolve against the containing block, not the
                    // (possibly smaller) residual line width being measured.
                    $containerwidth = $hrc['cellctx']['maxwidth'] > 0.0 ? $hrc['cellctx']['maxwidth'] : $maxwidth;
                    $imgdim = $this->getHTMLResolvedImageDimensions($node, $lineheight, $containerwidth);
                    $imgwidth = $imgdim['width'];

                    if ($imgwidth <= 0.0) {
                        continue;
                    }

                    if ($linewidth > 0.0 && ($linewidth + $imgwidth) > ($maxwidth + self::WIDTH_TOLERANCE)) {
                        $wrapped = true;
                        break;
                    }

                    $linewidth += $imgwidth;
                    $contentwidth = $linewidth;
                    continue;
                }

                if ($key > $startkey && ($node['block'] || $node['value'] === 'br')) {
                    break;
                }

                continue;
            }

            $nodeValue = $node['value'];
            $text = $this->normalizeHTMLText($hrc, $nodeValue, $key);
            if ($text === '') {
                continue;
            }

            if ($key === $startkey && !$this->isHTMLPreLikeWhiteSpaceMode($hrc, $key)) {
                $text = \ltrim($text);
                if ($text === '') {
                    continue;
                }
            }

            $spaceonly = \trim($text) === '';
            $remaining = \max(0.0, $maxwidth - $linewidth - ($spaces * $wordspacing));
            if ($remaining <= 0.0) {
                $wrapped = true;
                break;
            }

            // Switch to the correct font for this node BEFORE measuring, so that
            // getStringWidth() and canHTMLTextKeepVisibleChunkOnCurrentLine() use
            // the fragment's own metrics rather than the previous node's font.
            $this->getHTMLFontMetric($hrc, $key);

            if ($linewidth > 0.0 && !$spaceonly) {
                $forcedir = $node['dir'] === 'rtl' ? 'R' : '';
                $fragmentwidth = $this->getStringWidth($text);
                $keepchunkonline = $this->canHTMLTextKeepVisibleChunkOnCurrentLine($text, $forcedir, $remaining);

                if ($fragmentwidth > ($remaining + self::WIDTH_TOLERANCE) && !$keepchunkonline) {
                    $wrapped = true;
                    break;
                }
            }
            $ordarr = [];
            $dim = $this->getHTMLDefaultTextDims();
            $forcedir = $node['dir'] === 'rtl' ? 'R' : '';
            $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);
            $lines = $this->splitLines($ordarr, $dim, $this->toPoints($remaining));
            if ($lines === []) {
                continue;
            }

            $firstline = $lines[0] ?? null;
            if (!\is_array($firstline)) {
                $wrapped = true;
                break;
            }

            if ((int) $firstline['chars'] <= 0) {
                $wrapped = true;
                break;
            }

            $chunkordarr = \array_slice($ordarr, 0, (int) $firstline['chars']);
            $chunktext = \implode('', $this->uniconv->ordArrToChrArr($chunkordarr));
            if ($linewidth > 0.0 && !$spaceonly && \trim($chunktext) === '') {
                $wrapped = true;
                break;
            }

            $firstLineTotalWidth = $firstline['totwidth'];
            $chunkwidth = $this->toUnit($firstLineTotalWidth);
            $nextspaces = $spaces + (int) $firstline['spaces'];
            $lineOverflows =
                $linewidth > 0.0
                && ($linewidth + $chunkwidth + ($nextspaces * $wordspacing)) > ($maxwidth + self::WIDTH_TOLERANCE);
            if ($lineOverflows) {
                $wrapped = true;
                break;
            }

            $linewidth += $chunkwidth;
            $spaces += (int) $firstline['spaces'];
            if (!$spaceonly) {
                $contentwidth = $linewidth;
            }

            $lastspaceonly = $spaceonly;
            $trailmatch = [];
            if (\preg_match('/ +$/u', $chunktext, $trailmatch) === 1) {
                $trailText = isset($trailmatch[0]) ? $trailmatch[0] : '';
                $trailspaces = \strlen($trailText);
                $trailspacewidth = $trailspaces > 0 ? $this->getStringWidth(\str_repeat(' ', $trailspaces)) : 0.0;
            } else {
                $trailspaces = 0;
                $trailspacewidth = 0.0;
            }

            if ((int) $firstline['chars'] < (int) $dim['chars']) {
                if ($spaceonly) {
                    $wrapspaces = (int) $firstline['spaces'];
                }
                $wrapped = true;
                break;
            }
        }

        if ($wrapspaces > 0 && $lastspaceonly) {
            $spaces = \max(0, $spaces - $wrapspaces);
            if ($contentwidth <= 0.0) {
                $linewidth = \max(0.0, $linewidth - $trailspacewidth);
            }
        }

        if ($trailspaces > 0 && !$lastspaceonly) {
            $spaces = \max(0, $spaces - $trailspaces);
            if ($contentwidth > 0.0) {
                $contentwidth = \max(0.0, $contentwidth - $trailspacewidth);
            } else {
                $linewidth = \max(0.0, $linewidth - $trailspacewidth);
            }
        }

        return [
            'width' => $contentwidth > 0.0 ? $contentwidth : $linewidth,
            'spaces' => $spaces,
            'wrapped' => $wrapped,
        ];
    }

    /**
     * Count the number of breakable spaces rendered on the first line of an inline fragment.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     */
    protected function getHTMLTextFirstLineSpaces(string $text, string $forcedir, float $maxwidth): int
    {
        if ($text === '' || $maxwidth <= 0.0) {
            return 0;
        }

        $ordarr = [];
        $dim = $this->getHTMLDefaultTextDims();
        $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);
        if ($ordarr === [] || (int) $dim['spaces'] <= 0) {
            return 0;
        }

        $lines = $this->splitLines($ordarr, $dim, $this->toPoints($maxwidth));
        if ($lines === []) {
            return 0;
        }

        return (int) ($lines[0]['spaces'] ?? 0);
    }

    /**
     * Returns the base direction of a text fragment: $forcedir when set, otherwise
     * 'R' or 'L' from its first strong character (see isOrdArrBaseRtl()).
     *
     * @param string $text     Text fragment.
     * @param string $forcedir 'R', 'L' or '' (automatic).
     *
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLTextBaseDir(string $text, string $forcedir): string
    {
        if ($forcedir !== '') {
            return $forcedir;
        }

        return $this->isOrdArrBaseRtl(\array_values($this->uniconv->strToOrdArr($text)), '') ? 'R' : 'L';
    }

    /**
     * Returns true when the text node is followed by a line break element,
     * after the closing tags of its inline elements.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key of the text node.
     */
    protected function isHTMLTextFollowedByLineBreak(array $hrc, int $key): bool
    {
        for ($idx = $key + 1; isset($hrc['dom'][$idx]); ++$idx) {
            $node = $hrc['dom'][$idx];
            if (!$node['tag']) {
                return false;
            }

            if ($node['opening']) {
                return $node['value'] === 'br';
            }

            if ($node['block'] ?? false) {
                return false;
            }
        }

        return false;
    }

    /**
     * Split a justified inline text fragment at its first visual line break.
     *
     * Returns [head, tail, separator] where head is the portion that fits on the
     * current line (within $maxwidth), tail is the remainder and separator is true
     * when a word separator between them was removed, or null when the text fits
     * on a single line or cannot be split safely. Each wrapped visual line of a
     * justified paragraph then computes its own word spacing.
     *
     * @return array{0: string, 1: string, 2: bool}|null
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function splitHTMLJustifyFirstLine(string $text, string $forcedir, float $maxwidth): ?array
    {
        if (\trim($text) === '' || $maxwidth <= 0.0) {
            return null;
        }

        $ordarr = [];
        $dim = $this->getHTMLDefaultTextDims();
        $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);
        $numord = \count($ordarr);
        if ($numord === 0) {
            return null;
        }

        $lines = $this->splitLines($ordarr, $dim, $this->toPoints($maxwidth));
        if (\count($lines) < 2) {
            // Fits on a single line: nothing to split.
            return null;
        }

        $headchars = (int) ($lines[0]['chars'] ?? 0);
        if ($headchars <= 0) {
            return null;
        }

        $tailpos = (int) ($lines[1]['pos'] ?? 0);
        if ($tailpos <= 0 || $tailpos >= $numord) {
            return null;
        }

        $headord = \array_slice($ordarr, 0, $headchars);
        $tailord = \array_slice($ordarr, $tailpos);

        $head = \implode('', $this->uniconv->ordArrToChrArr($this->removeOrdArrSoftHyphens($headord)));
        $tail = \implode('', $this->uniconv->ordArrToChrArr($tailord));
        if (\trim($head) === '' || \trim($tail) === '') {
            return null;
        }

        return [$head, $tail, $tailpos > $headchars && $this->isWrapWordSeparator($ordarr[$headchars] ?? null)];
    }

    /**
     * Measure the maximum ascent among inline text fragments in the current run.
     *
     * The run stops at block boundaries and explicit BR tags. When $maxRunWidth is
     * non-negative it also stops once the accumulated inline advance fills the line,
     * so a taller fragment wrapping onto a later line does not inflate the ascent
     * and spacing of earlier lines. The fragment at $startkey always counts; a
     * negative $maxRunWidth scans the whole inline run.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int   $startkey    DOM key of the first fragment on the current line.
     * @param float $maxRunWidth Width still available on the current line, or a
     *                           negative value to scan the whole inline run.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function measureHTMLInlineRunMaxAscent(array &$hrc, int $startkey, float $maxRunWidth = -1.0): float
    {
        $dom = &$hrc['dom'];
        $numel = \count($dom);
        $maxascent = 0.0;
        $bounded = $maxRunWidth >= 0.0;
        $widthLeft = $maxRunWidth;

        for ($key = $startkey; $key < $numel; ++$key) {
            $node = $this->getHTMLDOMNode($dom, $key);
            if (!\is_array($node)) {
                continue;
            }

            // The current line is full: anything beyond this point wraps onto a
            // following line and must not contribute to this line's ascent.
            if ($bounded && $key > $startkey && $widthLeft <= self::WIDTH_TOLERANCE) {
                break;
            }

            if ($node['tag']) {
                if ($node['opening'] && \in_array($node['value'], ['input', 'select', 'textarea'], true)) {
                    $lineheight = $this->getHTMLLineAdvance($hrc, $key);
                    $ctlheight = $lineheight;
                    $attr = $node['attribute'];

                    if ($node['value'] === 'textarea') {
                        $rows = $this->getHTMLTextareaRows($attr);
                        $ctlheight = $lineheight * (float) $rows;
                    } elseif ($node['value'] === 'select') {
                        $ctlheight = $lineheight * (float) $this->getHTMLSelectRows($attr);
                    }

                    if ($ctlheight <= 0.0) {
                        continue;
                    }

                    $valign = isset($attr['align']) && \is_string($attr['align'])
                        ? \strtolower(\trim($attr['align']))
                        : 'bottom';

                    $font = $this->getHTMLFontMetric($hrc, $key);
                    $curAscent = isset($font['ascent']) && \is_numeric($font['ascent'])
                        ? $this->toUnit((float) $font['ascent'])
                        : 0.0;
                    $curHeight = isset($font['height']) && \is_numeric($font['height'])
                        ? $this->toUnit((float) $font['height'])
                        : $curAscent;
                    $descent = \max(0.0, $curHeight - $curAscent);

                    $ascent = match ($valign) {
                        'top' => 0.0,
                        'middle' => $ctlheight / 2.0,
                        default => \max(0.0, $ctlheight - $descent),
                    };
                    if ($ascent > $maxascent) {
                        $maxascent = $ascent;
                    }

                    continue;
                }

                if ($node['value'] === 'img' && $node['opening']) {
                    $lineheight = $this->getHTMLLineAdvance($hrc, $key);
                    $imgdim = $this->getHTMLResolvedImageDimensions($node, $lineheight, $hrc['cellctx']['maxwidth']);
                    $imgheight = $imgdim['height'];
                    if ($imgheight <= 0.0) {
                        continue;
                    }

                    // An image is an atomic inline box: if it does not fit in the
                    // width left on this line it wraps whole onto the next one, so it
                    // (and everything after it) must not raise this line's ascent.
                    if ($bounded && $key > $startkey && $imgdim['width'] > ($widthLeft + self::WIDTH_TOLERANCE)) {
                        break;
                    }

                    $attr = $node['attribute'];
                    $valign = isset($attr['align']) && \is_string($attr['align'])
                        ? \strtolower(\trim($attr['align']))
                        : 'bottom';
                    $ascent = match ($valign) {
                        'top' => 0.0,
                        'middle' => $imgheight / 2.0,
                        default => $imgheight,
                    };
                    if ($ascent > $maxascent) {
                        $maxascent = $ascent;
                    }

                    if ($bounded) {
                        $widthLeft -= $imgdim['width'];
                    }

                    continue;
                }

                if ($key > $startkey && ($node['block'] || $node['value'] === 'br')) {
                    break;
                }

                continue;
            }

            $nodeValue = $node['value'];
            $text = $this->normalizeHTMLText($hrc, $nodeValue, $key);
            if ($text === '') {
                continue;
            }

            $font = $this->getHTMLFontMetric($hrc, $key);
            $ascent = isset($font['ascent']) && \is_numeric($font['ascent'])
                ? $this->toUnit((float) $font['ascent'])
                : 0.0;
            if ($ascent > $maxascent) {
                $maxascent = $ascent;
            }

            if ($bounded) {
                // getHTMLFontMetric() above selected this fragment's font, so the
                // measured advance matches the glyphs that will be laid out.
                $widthLeft -= $this->getStringWidth($text);
            }
        }

        return $maxascent;
    }

    /**
     * Check whether the given inline node starts a new renderable run on the current line.
     *
     * This lets inline alignment logic work even when the line cursor is offset by
     * container padding/margins (for example, table cell paddings).
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function isHTMLInlineRunFirstRenderableNode(array &$hrc, int $key): bool
    {
        if ($key <= 0) {
            return true;
        }

        $dom = &$hrc['dom'];

        for ($idx = $key - 1; $idx >= 0; --$idx) {
            $node = $this->getHTMLDOMNode($dom, $idx);
            if (!\is_array($node)) {
                continue;
            }

            if ($node['tag']) {
                $isOpening = $node['opening'];
                $tagname = $node['value'];
                if ($isOpening && ($tagname === 'br' || $node['block'])) {
                    return true;
                }

                if ($isOpening && $tagname === 'img') {
                    return false;
                }

                continue;
            }

            $text = $this->normalizeHTMLText($hrc, $node['value'], $idx);
            if ($text === '') {
                continue;
            }

            if ($this->strTrim($text) === '') {
                continue;
            }

            return false;
        }

        return true;
    }

    /**
     * Move the HTML cursor to the next line.
     *
     * @param THTMLRenderContext $hrc HTML render context
     * @param int                $key DOM array key.
     *
     * @throws \Throwable
     */
    protected function moveHTMLToNextLine(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float $extra = 0,
    ): void {
        $lineadvance = $this->getCurrentHTMLLineAdvance($hrc, $key) + $extra;
        $linebottom = $hrc['cellctx']['linebottom'] > 0 ? $hrc['cellctx']['linebottom'] : 0.0;
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        $hasExplicitCompactLineHeight =
            \is_array($elm)
            && (
                isset($elm['line-height-absolute'])
                || isset($elm['line-height-font-size-basis']) && $elm['line-height-font-size-basis']
            );

        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);

        $nextByAdvance = $tpy + $lineadvance;
        if ($hasExplicitCompactLineHeight && $linebottom > ($nextByAdvance + self::WIDTH_TOLERANCE)) {
            // CSS allows compact line-heights that can overlap glyph boxes;
            // for explicit values, keep baseline advancement based on line-height.
            $tpy = $nextByAdvance;
            return;
        }

        $tpy = \max($nextByAdvance, $linebottom + $extra);
    }

    /**
     * Persist the maximum closed child block bottom on a parent opening element.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function updateHTMLParentBlockBottom(array &$hrc, int $openkey, float $bottom): void
    {
        if ($openkey < 0 || !isset($hrc['dom'][$openkey])) {
            return;
        }

        $parentkey = $hrc['dom'][$openkey]['parent'];
        if ($parentkey < 0 || !isset($hrc['dom'][$parentkey])) {
            return;
        }

        $current = $hrc['dom'][$parentkey]['childblockbottom'] ?? 0.0;
        if ($bottom > $current) {
            $hrc['dom'][$parentkey]['childblockbottom'] = $bottom;
        }
    }

    /**
     * Return true when a BR follows plain text that already wrapped to a new line.
     *
     * In that case the cursor is already at line start and advancing again would
     * introduce an unintended blank line.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     */
    protected function shouldSkipHTMLBrAdvance(array &$hrc, int $key, float $tpx): bool
    {
        unset($key);

        if (!$hrc['cellctx']['linewrapped']) {
            return false;
        }

        $originx = $hrc['cellctx']['originx'];
        return $tpx <= ($originx + self::WIDTH_TOLERANCE);
    }

    /**
     * Return true when the node uses an explicit compact line-height policy.
     *
     * @param THTMLAttrib $elm
     */
    protected function isHTMLCompactLineHeightNode(array $elm): bool
    {
        $lineHeightAbsolute = $elm['line-height-absolute'] ?? null;
        if (\is_float($lineHeightAbsolute) && $lineHeightAbsolute > 0.0) {
            return true;
        }

        return $elm['line-height-font-size-basis'] ?? false;
    }

    /**
     * Return true when a text fragment contains break opportunities.
     */
    /**
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function hasHTMLTextBreakOpportunity(array &$hrc, int $key, string $text): bool
    {
        if ($this->getHTMLWhiteSpaceMode($hrc, $key) === 'nowrap') {
            return false;
        }

        if ((bool) \preg_match('/[\x{00AD}\x{200B}]/u', $text)) {
            return true;
        }

        if ($this->getOrdArrFirstAutoBreak($this->getHTMLLayoutOrdArr($text)) > 0) {
            return true;
        }

        $trimmed = \trim($text);
        if ($trimmed === '') {
            return false;
        }

        return (bool) \preg_match('/\s/u', $trimmed);
    }

    /**
     * Return true when a breakable fragment can keep a visible leading chunk on the current line.
     *
     * Narrower than hasHTMLTextBreakOpportunity(): a fragment such as " underline ..."
     * may keep flowing after the previous text, while a fragment starting with visible
     * content wraps from the line origin when it does not fit in the remaining width.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function canHTMLTextKeepVisibleChunkOnCurrentLine(
        string $text,
        string $forcedir,
        float $remainingWidth,
    ): bool {
        if ($remainingWidth <= 0.0) {
            return false;
        }

        if (!(bool) \preg_match('/^\s/u', $text)) {
            // The text begins with non-whitespace content, typically punctuation
            // glued to the previous inline fragment on the same line. It stays on
            // the current line when its leading non-space chunk fits within the
            // remaining width.
            $leadMatches = [];
            if (\preg_match('/^\S+/u', $text, $leadMatches) === 1) {
                $lead = $leadMatches[0] ?? '';
                // ideographic text and hyphenated words can break before the end of
                // the non-space chunk
                $leadord = $this->getHTMLLayoutOrdArr($lead);
                $leadbreak = $this->getOrdArrFirstAutoBreak($leadord);
                if ($leadbreak > 0) {
                    $lead = \implode('', $this->uniconv->ordArrToChrArr(\array_slice($leadord, 0, $leadbreak)));
                }

                try {
                    if ($this->getStringWidth($lead) <= ($remainingWidth + self::WIDTH_TOLERANCE)) {
                        return true;
                    }
                } catch (\Throwable) {
                    return false;
                }
            }

            return false;
        }

        $ordarr = [];
        $dim = $this->getHTMLDefaultTextDims();
        try {
            $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);
            // Give splitLines the same tolerance used by wrap guards so boundary fits
            // (for example: one more word after an italic fragment) are not rejected.
            $lines = $this->splitLines($ordarr, $dim, $this->toPoints($remainingWidth + self::WIDTH_TOLERANCE));
        } catch (\Throwable) {
            return false;
        }
        if ($lines === []) {
            return false;
        }

        $firstline = $lines[\array_key_first($lines)] ?? null;
        if ($firstline === null) {
            return false;
        }

        $chars = (int) $firstline['chars'];
        if ($chars <= 0) {
            return false;
        }

        // The code points are in logical order, so the first line is the leading chunk of $text.
        $chunk = \mb_substr($text, 0, $chars);
        return \trim($chunk) !== '';
    }

    /**
     * Open a simple block-level HTML element.
     *
     * @param THTMLRenderContext $hrc HTML render context
     * @param int    $key DOM array key.
     *
     * @throws \Throwable
     */
    protected function openHTMLBlock(array &$hrc, int $key, float &$tpx, float &$tpy, float &$tpw): string
    {
        if (!\array_key_exists($key, $hrc['dom'])) {
            return '';
        }

        $hrc['dom'][$key]['childblockbottom'] = 0.0;
        $node = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($node === null) {
            return '';
        }

        $elm = &$hrc['dom'][$key];
        $marginTop = $node['margin']['T'] ?? 0.0;
        $marginLeft = $node['margin']['L'] ?? 0.0;
        $marginRight = $node['margin']['R'] ?? 0.0;
        $paddingTop = $node['padding']['T'] ?? 0.0;
        $paddingLeft = $node['padding']['L'] ?? 0.0;
        $paddingRight = $node['padding']['R'] ?? 0.0;
        $display = \strtolower(\trim($node['display']));
        $isInlineBlock = $display === 'inline-block';
        $hasFloatAncestor = false;
        $scanParentKey = $node['parent'];
        $scanGuard = 0;
        while ($scanParentKey >= 0 && $scanGuard < 256) {
            $scanNode = $this->getHTMLDOMNode($hrc['dom'], $scanParentKey);
            if ($scanNode === null) {
                break;
            }

            $parentFloat = $scanNode['float'] !== '' ? \strtolower(\trim($scanNode['float'])) : 'none';
            if (\in_array($parentFloat, ['left', 'right'], true)) {
                $hasFloatAncestor = true;
                break;
            }

            $nextParentKey = $scanNode['parent'];
            if ($nextParentKey === $scanParentKey) {
                break;
            }

            $scanParentKey = $nextParentKey;
            ++$scanGuard;
        }

        $float = $node['float'] !== '' ? \strtolower(\trim($node['float'])) : 'none';
        $clear = $node['clear'] !== '' ? \strtolower(\trim($node['clear'])) : 'none';
        if ($this->hasActiveHTMLFloatRow($hrc, $tpy) && \in_array($clear, ['left', 'right', 'both'], true)) {
            $this->flushHTMLFloatRow($hrc, $tpx, $tpy, $tpw);
        }

        $activeFloatRowLeft = 0.0;
        $activeFloatRowRight = 0.0;
        if ($float === 'none' && !$hasFloatAncestor && $this->hasActiveHTMLFloatRow($hrc, $tpy)) {
            // Let normal-flow blocks wrap beside active floats unless clear is requested.
            $activeFloatRowLeft = $hrc['cellctx']['floatrowleftw'];
            $activeFloatRowRight = $hrc['cellctx']['floatrowrightw'];
        }

        if (
            \in_array($clear, ['left', 'right', 'both'], true)
            && $tpx > ($hrc['cellctx']['originx'] + self::WIDTH_TOLERANCE)
        ) {
            // Conservative clear policy: force a new line when the cursor is mid-line.
            $this->moveHTMLToNextLine($hrc, $key, $tpx, $tpy, $tpw);
        }

        $lineadvancectx = $hrc['cellctx']['lineadvance'];
        $linebottomctx = $hrc['cellctx']['linebottom'];
        $hasinlinecontent =
            $tpx > ($hrc['cellctx']['originx'] + self::WIDTH_TOLERANCE)
            && ($lineadvancectx > self::WIDTH_TOLERANCE || $linebottomctx > ($tpy + self::WIDTH_TOLERANCE));
        $isFloatInActiveRow = $this->hasActiveHTMLFloatRow($hrc, $tpy) && \in_array($float, ['left', 'right'], true);
        $lineadvance = $hasinlinecontent ? $this->getCurrentHTMLLineAdvance($hrc, $key) : 0.0;
        $hasExplicitCompactLineHeight = $this->isHTMLCompactLineHeightNode($node);
        if (
            $hasinlinecontent
            && !($hasExplicitCompactLineHeight && $linebottomctx > ($tpy + $lineadvance + self::WIDTH_TOLERANCE))
        ) {
            $lineadvance = \max($lineadvance, \max(0.0, $linebottomctx - $tpy));
        }
        $collapsed = 0.0;
        if (!$hasinlinecontent && $tpy > $hrc['cellctx']['originy']) {
            $pendingBottom = $hrc['cellctx']['pendingblockmarginb'];
            if ($pendingBottom > 0.0 && $marginTop > 0.0) {
                // Deterministic PDF policy: adjacent positive vertical margins collapse to max().
                $collapsed = \round(\min($pendingBottom, $marginTop), 6);
            }
        }

        if (!$isInlineBlock && !$isFloatInActiveRow && ($hasinlinecontent || $tpy > $hrc['cellctx']['originy'])) {
            $tpy += $lineadvance + $marginTop + $this->getHTMLTagVSpace($hrc, $key, 0) - $collapsed;
            // The cursor is now below the previous inline line: clear its
            // metrics so they do not leak into this block's first line
            // (a stale lineascent would misplace a leading inline image).
            $hrc['cellctx']['lineadvance'] = 0.0;
            $hrc['cellctx']['linebottom'] = 0.0;
            $hrc['cellctx']['lineascent'] = 0.0;
            $hrc['cellctx']['linewordspacing'] = 0.0;
            $hrc['cellctx']['linewrapped'] = false;
        }
        $hrc['cellctx']['pendingblockmarginb'] = 0.0;

        $resolvedElm = $node;
        $resolvedElm['float'] = $float;
        $resolvedElm['clear'] = $clear;
        $marginLeft = $this->getHTMLResolvedMarginSide($resolvedElm, $hrc['cellctx']['maxwidth'], 'L');
        $marginRight = $this->getHTMLResolvedMarginSide($resolvedElm, $hrc['cellctx']['maxwidth'], 'R');

        $baseBlockX = $hrc['cellctx']['originx'] + $activeFloatRowLeft + $marginLeft;
        $baseBlockWidth = $hrc['cellctx']['maxwidth'] > 0
            ? \max(
                0.0,
                $hrc['cellctx']['maxwidth'] - $activeFloatRowLeft - $activeFloatRowRight - $marginLeft - $marginRight,
            )
            : 0.0;
        $baseInnerWidth = \max(0.0, $baseBlockWidth - $paddingLeft - $paddingRight);
        $requestedInnerWidth = $this->getHTMLResolvedExplicitWidth($resolvedElm, $baseInnerWidth);
        $explicitInnerWidth = 0.0;
        if ($float === 'none' && $requestedInnerWidth > 0.0 && $baseInnerWidth > 0.0) {
            $explicitInnerWidth = \min($requestedInnerWidth, $baseInnerWidth);
        }
        $floatInnerWidth = 0.0;
        $floatShift = 0.0;
        if (\in_array($float, ['left', 'right'], true)) {
            if (!$this->hasActiveHTMLFloatRow($hrc, $tpy)) {
                $hrc['cellctx']['floatrowleftw'] = 0.0;
                $hrc['cellctx']['floatrowrightw'] = 0.0;
                $hrc['cellctx']['floatrowtop'] = $tpy;
                $hrc['cellctx']['floatrowbottom'] = $tpy;
            }

            $rowLeft = $hrc['cellctx']['floatrowleftw'];
            $rowRight = $hrc['cellctx']['floatrowrightw'];
            $remainingInner = \max(0.0, $baseInnerWidth - $rowLeft - $rowRight);
            $floatOuterExtras = $paddingLeft + $paddingRight + $marginLeft + $marginRight;
            $maxFloatInner = \max(0.0, $remainingInner - $floatOuterExtras);

            if ($requestedInnerWidth > 0.0 && $maxFloatInner > 0.0) {
                $floatInnerWidth = \min($requestedInnerWidth, $maxFloatInner);
                $floatOuterWidth = $floatInnerWidth + $floatOuterExtras;
                if ($float === 'left') {
                    $floatShift = $rowLeft;
                    $hrc['cellctx']['floatrowleftw'] = $rowLeft + $floatOuterWidth;
                } else {
                    $floatShift = \max(0.0, $baseInnerWidth - $rowRight - $floatOuterWidth);
                    $hrc['cellctx']['floatrowrightw'] = $rowRight + $floatOuterWidth;
                }
            }
        }

        $blockX = $baseBlockX + $floatShift;
        if ($floatInnerWidth > 0.0) {
            $blockWidth = $floatInnerWidth + $paddingLeft + $paddingRight;
        } elseif ($explicitInnerWidth > 0.0) {
            $blockWidth = $explicitInnerWidth + $paddingLeft + $paddingRight;
        } else {
            $blockWidth = $baseBlockWidth;
        }

        if ($isInlineBlock && $float === 'none') {
            $inlineRowStartX = $hrc['cellctx']['originx'] + $activeFloatRowLeft;
            $cursorX = \max($tpx, $inlineRowStartX);
            $inlineNeededW = $marginLeft + $blockWidth + $marginRight;
            $availableRightX = $hrc['cellctx']['originx'] + $hrc['cellctx']['maxwidth'] - $activeFloatRowRight;
            $remainingW = \max(0.0, $availableRightX - $cursorX);
            if (
                $inlineNeededW > ($remainingW + self::WIDTH_TOLERANCE)
                && $cursorX > ($inlineRowStartX + self::WIDTH_TOLERANCE)
            ) {
                $this->moveHTMLToNextLine($hrc, $key, $tpx, $tpy, $tpw);
                $cursorX = $hrc['cellctx']['originx'] + $activeFloatRowLeft;
            }

            $blockX = $cursorX + $marginLeft;
            $elm['inlineblockrowy'] = $tpy;
            $elm['inlineblockpageid'] = (int) $this->page->getPageId();
            $elm['inlineblocknextx'] = $blockX + $blockWidth + $marginRight;
        }

        // If this block has its OWN border or background (not merely inherited),
        // start buffering content so that fill is painted before content and border after.
        $hasBorder = $node['border'] !== [];
        $hasBgcolor = \is_string($node['bgcolor']) && $node['bgcolor'] !== '';
        // Exclude inherited values: if the value matches the parent, it was inherited.
        $parentkey = $node['parent'];
        $pelm = $parentkey >= 0 ? $this->getHTMLDOMNode($hrc['dom'], $parentkey) : null;
        if ($pelm !== null) {
            if ($hasBorder && $pelm['border'] === $node['border']) {
                $hasBorder = false;
            }
            if ($hasBgcolor && $pelm['bgcolor'] === $node['bgcolor']) {
                $hasBgcolor = false;
            }
        }
        if ($node['value'] === 'table' || $node['value'] === 'tablehead') {
            // Keep table border rendering in parseHTMLTagCLOSEtable() to avoid
            // double outer-frame painting, but still allow table background to
            // be painted by block buffering before cell content.
            $hasBorder = false;
        }
        // An explicit CSS height must reserve vertical space even when the
        // block has no own background or border; closeHTMLBlock() enforces
        // the minimum box height only through an open block buffer.
        $hasExplicitHeight = $node['height'] > 0.0 && $node['value'] !== 'table' && $node['value'] !== 'tablehead';
        if ($hasBorder || $hasBgcolor || $hasExplicitHeight) {
            $bstyles = $this->getHTMLTableCellBorderStyles($hrc, $key);
            $fillstyle = $this->getHTMLTableCellFillStyle($hrc, $key);
            $decorate = $hasBorder || $hasBgcolor;
            if ($bstyles !== [] || $fillstyle !== null || $hasExplicitHeight) {
                $hrc['blockbuf'][] = [
                    'openkey' => $key,
                    'bx' => $blockX,
                    'by' => $tpy,
                    'bw' => $blockWidth,
                    'buffer' => '',
                    'celldepth' => \count($hrc['bcellctx']),
                    'decorate' => $decorate,
                ];
            }
        }

        $tpy += $paddingTop;

        if ($isInlineBlock && $float === 'none') {
            $tpx = $blockX + $paddingLeft;
            $elm['x'] = $tpx;
            $elm['y'] = $tpy;
        } else {
            $tpx = $hrc['cellctx']['originx'] + $activeFloatRowLeft + $marginLeft + $paddingLeft + $floatShift;
        }
        // Start wrapped inline lines at this block's content origin,
        // not at the outer cell origin.
        $hrc['cellctx']['lineoriginx'] = $tpx;
        $tpw = $hrc['cellctx']['maxwidth'];
        $hrc['cellctx']['textindentapplied'] = false;
        $hrc['cellctx']['firstlineinset'] = 0.0;
        $this->htmlLeadWordSeparator = false;
        $this->htmlWordBreakWritten = false;
        if ($tpw > 0) {
            $tpw = \max(0.0, $tpw - $marginLeft - $marginRight - $paddingLeft - $paddingRight);
        }

        if ($floatInnerWidth > 0.0) {
            $tpw = \min($tpw, $floatInnerWidth);
        } elseif ($explicitInnerWidth > 0.0) {
            $tpw = \min($tpw, $explicitInnerWidth);
        }
        if ($isInlineBlock && $float === 'none') {
            $tpw = \max(0.0, $blockWidth - $paddingLeft - $paddingRight);
        }

        // Scope line-flow metrics to explicit-width block content boxes only,
        // so wrapped inline text honors local width without affecting generic
        // list/float flow behavior.
        if (\in_array($float, ['left', 'right'], true)) {
            $elm['ctxoriginx'] = $hrc['cellctx']['originx'];
            $elm['ctxmaxwidth'] = $hrc['cellctx']['maxwidth'];
            $elm['ctxregionoffset'] = $hrc['cellctx']['regionoffset'] ?? 0.0;
            $hrc['cellctx']['originx'] = $tpx;
            $hrc['cellctx']['maxwidth'] = $tpw;
        } elseif ($float === 'none' && $explicitInnerWidth > 0.0) {
            $elm['ctxoriginx'] = $hrc['cellctx']['originx'];
            $elm['ctxmaxwidth'] = $hrc['cellctx']['maxwidth'];
            $elm['ctxregionoffset'] = $hrc['cellctx']['regionoffset'] ?? 0.0;
            $hrc['cellctx']['originx'] = $tpx;
            $hrc['cellctx']['maxwidth'] = $tpw;
        } elseif ($float === 'none' && $node['padding'] !== []) {
            // For non-float, non-explicit-width blocks, adjust context for padding
            // so children render inside the padding box.
            $elm['ctxoriginx'] = $hrc['cellctx']['originx'];
            $elm['ctxmaxwidth'] = $hrc['cellctx']['maxwidth'];
            $elm['ctxregionoffset'] = $hrc['cellctx']['regionoffset'] ?? 0.0;
            $hrc['cellctx']['originx'] = $blockX + $paddingLeft;
            $hrc['cellctx']['maxwidth'] = $baseBlockWidth - $paddingLeft - $paddingRight;
        }

        if ($isInlineBlock && $float === 'none') {
            $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
        }

        $role = $this->getHTMLStructRole($node);
        if ($role !== '') {
            if ($this->isTaggedMode()) {
                $role = $this->pdfuaClampHeadingRole($role);
            }
            $attr = [];
            if ($this->pdfuaMode === 'pdfua2' && $role === 'L') {
                $listNumbering = $this->getPdfUaListNumbering($node);
                if ($listNumbering !== '') {
                    $attr = ['O' => 'List', 'ListNumbering' => $listNumbering];
                }
            }

            $this->beginStructElem(
                $role,
                $this->page->getPageId(),
                null,
                $attr,
                false,
                $this->getHTMLStructLang($hrc['dom'], $key),
            );
        }

        return '';
    }

    /**
     * Clamp a heading structure role (H1-H6) to prevent skipped levels in PDF/UA mode.
     * Going back to a higher level (e.g. H3 then H1) is always allowed.
     * Non-heading roles are returned unchanged.
     */
    protected function pdfuaClampHeadingRole(string $role): string
    {
        $mtch = [];
        if (\preg_match('/^H([1-6])$/', $role, $mtch) !== 1) {
            return $role;
        }
        if (!isset($mtch[1])) {
            return $role;
        }

        $requested = (int) $mtch[1];
        $clamped = $requested > ($this->pdfuaHeadingLevel + 1) ? $this->pdfuaHeadingLevel + 1 : $requested;
        $this->pdfuaHeadingLevel = $clamped;
        return 'H' . $clamped;
    }

    /**
     * Map an HTML element to the corresponding PDF structure role, or return '' for non-semantic elements.
     *
     * @param array<string, mixed> $elm DOM element.
     */
    protected function getHTMLStructRole(array $elm): string
    {
        $tag = isset($elm['value']) && \is_string($elm['value']) ? $elm['value'] : '';
        return match ($tag) {
            'p' => 'P',
            'h1' => 'H1',
            'h2' => 'H2',
            'h3' => 'H3',
            'h4' => 'H4',
            'h5' => 'H5',
            'h6' => 'H6',
            'ul', 'ol' => 'L',
            'li' => 'LI',
            'table' => 'Table',
            'caption', 'figcaption' => 'Caption',
            'figure' => 'Figure',
            'blockquote' => 'BlockQuote',
            'pre' => 'Code',
            default => '',
        };
    }

    /**
     * Return a trimmed string HTML attribute from a DOM node, or '' when absent.
     *
     * @param array<string, mixed> $elm DOM element.
     */
    protected function getHTMLNodeStringAttr(array $elm, string $name): string
    {
        if (
            !isset($elm['attribute'])
            || !\is_array($elm['attribute'])
            || !isset($elm['attribute'][$name])
            || !\is_string($elm['attribute'][$name])
        ) {
            return '';
        }

        return \trim($elm['attribute'][$name]);
    }

    /**
     * Map an HTML th/td scope attribute to a PDF table header Scope value.
     * row/rowgroup map to Row; col/colgroup and any other value (including the
     * absent default) map to Column.
     *
     * @param array<string, mixed> $elm DOM element.
     */
    protected function getHTMLCellScope(array $elm): string
    {
        return match (\strtolower($this->getHTMLNodeStringAttr($elm, 'scope'))) {
            'row', 'rowgroup' => 'Row',
            default => 'Column',
        };
    }

    /**
     * Return the PDF/UA ListNumbering value for a UL/OL element.
     *
     * @param array<string, mixed> $elm DOM element.
     */
    protected function getPdfUaListNumbering(array $elm): string
    {
        $tag = isset($elm['value']) && \is_string($elm['value']) ? $elm['value'] : '';

        // the presentational type attribute takes precedence, as in getHTMLListMarkerType()
        $listtype = ListStyle::resolveType($this->getHTMLNodeStringAttr($elm, 'type'));
        if ($listtype === '' && isset($elm['listtype']) && \is_string($elm['listtype'])) {
            $listtype = ListStyle::resolveType($elm['listtype']);
        }

        return ListStyle::pdfUaNumbering($listtype, $tag);
    }

    /**
     * Close a simple block-level HTML element.
     *
     * @param THTMLRenderContext $hrc HTML render context
     * @param int    $key DOM array key.
     *
     * @throws \Throwable
     */
    protected function closeHTMLBlock(array &$hrc, int $key, float &$tpx, float &$tpy, float &$tpw): string
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }
        $openkey = $elm['parent'];
        $openelm = ($openkey >= 0 ? $this->getHTMLDOMNode($hrc['dom'], $openkey) : null) ?? $elm;
        // The bottom tag space is measured with the line height of the element, then
        // the font of the closing tag is selected again.
        $vspacekey = $openkey >= 0 && isset($hrc['dom'][$openkey]) ? $openkey : $key;
        $bottomvspace = $this->getHTMLTagVSpace($hrc, $vspacekey, 1);
        if ($vspacekey !== $key && isset($this->tagvspaces[$openelm['value']][1])) {
            $this->getHTMLFontMetric($hrc, $key);
        }
        $openMargin = $openelm['margin'];
        $openPadding = $openelm['padding'];
        $marginB = $openMargin['B'] ?? 0.0;
        $marginR = $openMargin['R'] ?? 0.0;
        $paddingB = $openPadding['B'] ?? 0.0;
        $openDisplay = \strtolower(\trim($openelm['display']));
        $isInlineBlock = $openDisplay === 'inline-block';
        $float = $openelm['float'] !== '' ? \strtolower(\trim($openelm['float'])) : 'none';
        // When a block closes on the same line where inline text was rendered,
        // advance by one line height before applying bottom spacing.
        $lineadvancectx = $hrc['cellctx']['lineadvance'];
        $linebottomctx = $hrc['cellctx']['linebottom'];
        $childblockbottom = $openelm['childblockbottom'] ?? 0.0;
        if ($childblockbottom > $linebottomctx) {
            $linebottomctx = $childblockbottom;
        }
        $hasinlinecontent =
            $tpx > ($hrc['cellctx']['originx'] + self::WIDTH_TOLERANCE)
            || $lineadvancectx > self::WIDTH_TOLERANCE
            || $linebottomctx > ($tpy + self::WIDTH_TOLERANCE);
        $lineadvance = $hasinlinecontent ? $this->getCurrentHTMLLineAdvance($hrc, $key) : 0.0;
        $hasExplicitCompactLineHeight = $this->isHTMLCompactLineHeightNode($openelm);
        if (
            $hasinlinecontent
            && !($hasExplicitCompactLineHeight && $linebottomctx > ($tpy + $lineadvance + self::WIDTH_TOLERANCE))
        ) {
            $lineadvance = \max($lineadvance, \max(0.0, $linebottomctx - $tpy));
        }
        $minBlockHeight = 0.0;
        if ($openelm['height'] > 0.0) {
            $paddingT = $openPadding['T'] ?? 0.0;
            $minBlockHeight = $openelm['height'] + $paddingT + $paddingB;
        }
        $blockHeightExtra = 0.0;

        $out = '';
        $restoreOriginX = $hrc['cellctx']['originx'];
        $restoreMaxWidth = $hrc['cellctx']['maxwidth'];
        if (isset($openelm['ctxoriginx'])) {
            // Adjust the saved originx by any region-break RX shift that occurred
            // while this block was open, so closing the block does not revert to
            // the previous column's x position after a region/page break.
            $currentOffset = $hrc['cellctx']['regionoffset'] ?? 0.0;
            $savedOffset = $openelm['ctxregionoffset'] ?? $currentOffset;
            $restoreOriginX = $openelm['ctxoriginx'] + ($currentOffset - $savedOffset);
        }
        if (isset($openelm['ctxmaxwidth'])) {
            $restoreMaxWidth = $openelm['ctxmaxwidth'];
        }
        if ($hrc['blockbuf'] !== []) {
            $idx = \array_key_last($hrc['blockbuf']);
            if (isset($hrc['blockbuf'][$idx]) && $hrc['blockbuf'][$idx]['openkey'] === $openkey) {
                $blk = $hrc['blockbuf'][$idx];
                \array_pop($hrc['blockbuf']);
                $blkBy = $blk['by'];
                $blkBw = $blk['bw'];
                $blkBx = $blk['bx'];
                $blkBuffer = $blk['buffer'];
                $blockHeight = $tpy + $lineadvance + $paddingB - $blkBy;
                if ($minBlockHeight > 0.0 && $blockHeight < $minBlockHeight) {
                    $blockHeightExtra = $minBlockHeight - $blockHeight;
                    $blockHeight = $minBlockHeight;
                }
                if ($blkBw > 0.0 && $blockHeight > 0.0) {
                    // Buffers opened only to enforce an explicit CSS height
                    // must not paint inherited backgrounds or borders.
                    $decorate = $blk['decorate'];
                    $bstyles = $decorate && $openkey >= 0 ? $this->getHTMLTableCellBorderStyles($hrc, $openkey) : [];
                    $fillstyle = $decorate && $openkey >= 0 ? $this->getHTMLTableCellFillStyle($hrc, $openkey) : null;
                    $openTag = $openkey >= 0 && isset($hrc['dom'][$openkey]['value'])
                        ? $hrc['dom'][$openkey]['value']
                        : '';
                    if ($openkey >= 0 && ($openTag === 'table' || $openTag === 'tablehead')) {
                        // Table border is rendered by parseHTMLTagCLOSEtable().
                        // Block buffer is used only for pre-content background paint.
                        $bstyles = [];
                    }
                    $out .= $this->renderHTMLTableCell(
                        $blkBx,
                        $blkBy,
                        $blkBw,
                        $blockHeight,
                        $blockHeight,
                        'top',
                        $bstyles,
                        $fillstyle,
                        $blkBuffer,
                    );
                } else {
                    $out .= $blkBuffer;
                }
            }
        }

        if (\in_array($float, ['left', 'right'], true)) {
            $floatBtmBdrOv = 0.0;
            if ($openkey >= 0) {
                $bstyles = $this->getHTMLTableCellBorderStyles($hrc, $openkey);
                if (isset($bstyles[2]['lineWidth']) && $bstyles[2]['lineWidth'] > 0.0) {
                    // Borders are centered on the rectangle edge, so reserve
                    // half of the bottom stroke below the content box.
                    $floatBtmBdrOv = $bstyles[2]['lineWidth'] / 2.0;
                }
            }

            $floatBottom = $tpy + $lineadvance + $marginB + $paddingB + $bottomvspace + $floatBtmBdrOv;
            $currentBottom = $hrc['cellctx']['floatrowbottom'];
            $hrc['cellctx']['floatrowbottom'] = \max($currentBottom, $floatBottom);
            $tpy = $hrc['cellctx']['floatrowtop'];
            $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
            $hrc['cellctx']['originx'] = $restoreOriginX;
            $hrc['cellctx']['maxwidth'] = $restoreMaxWidth;
            $hrc['cellctx']['pendingblockmarginb'] = 0.0;

            $roleElm = $hrc['dom'][$key] ?? [];
            $role = $this->getHTMLStructRole($roleElm);
            if ($role !== '') {
                $this->endStructElem();
            }

            return $out;
        }

        if ($isInlineBlock) {
            $inlineNextX = isset($openelm['inlineblocknextx']) ? $openelm['inlineblocknextx'] : $tpx + $marginR;
            $inlineBottom = $tpy + $lineadvance + $paddingB + $marginB + $bottomvspace;
            $linebottom = $hrc['cellctx']['linebottom'];
            if ($inlineBottom > $linebottom) {
                $hrc['cellctx']['linebottom'] = $inlineBottom;
            }
            $this->updateHTMLParentBlockBottom($hrc, $openkey, $inlineBottom);

            $hrc['cellctx']['originx'] = $restoreOriginX;
            $hrc['cellctx']['maxwidth'] = $restoreMaxWidth;
            $tpx = \max($tpx + $marginR, $inlineNextX);
            if (isset($openelm['inlineblockrowy'])) {
                // Restore tpy to the opening position only on the same page: after a
                // page break the stored inlineblockrowy belongs to a different page.
                $storedPageId = $openelm['inlineblockpageid'] ?? -1;
                $currentPageId = (int) $this->page->getPageId();
                if ($storedPageId === $currentPageId) {
                    $tpy = $openelm['inlineblockrowy'];
                }
            }
            if ($hrc['cellctx']['maxwidth'] > 0) {
                $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
            }
            $hrc['cellctx']['pendingblockmarginb'] = 0.0;

            $roleElm = $hrc['dom'][$key] ?? [];
            $role = $this->getHTMLStructRole($roleElm);
            if ($role !== '') {
                $this->endStructElem();
            }

            return $out;
        }

        $hrc['cellctx']['originx'] = $restoreOriginX;
        $hrc['cellctx']['maxwidth'] = $restoreMaxWidth;
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
        $tpy += $lineadvance + $blockHeightExtra + $marginB + $paddingB + $bottomvspace;
        $hrc['cellctx']['pendingblockmarginb'] = $marginB;

        $roleElm = $hrc['dom'][$key] ?? [];
        $role = $this->getHTMLStructRole($roleElm);
        if ($role !== '') {
            $this->endStructElem();
        }

        return $out;
    }

    /**
     * Render raw literal text using the current HTML style context.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function renderHTMLLiteralText(
        array &$hrc,
        int $key,
        string $text,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        if ($text === '') {
            return '';
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }

        $txtelm = $elm;
        $txtelm['tag'] = false;
        $txtelm['opening'] = false;
        $txtelm['self'] = false;
        $txtelm['value'] = $text;

        $txtkey = \count($hrc['dom']);
        $hrc['dom'][$txtkey] = $txtelm;
        $out = $this->parseHTMLText($hrc, $txtkey, $tpx, $tpy, $tpw, $tph);
        unset($hrc['dom'][$txtkey]);

        return $out;
    }

    /**
     * Resolve display text for HTML input controls.
     *
     * @param THTMLAttrib $elm DOM array element.
     */
    protected function getHTMLInputDisplayValue(array $elm): string
    {
        $attr = $elm['attribute'];
        $typeRaw = $attr['type'] ?? '';
        $type = \is_scalar($typeRaw) ? \strtolower(\trim($typeRaw)) : '';

        if ($type === 'hidden') {
            return '';
        }

        if ($type === 'checkbox' || $type === 'radio') {
            return isset($attr['checked']) ? '[x]' : '[ ]';
        }

        if ($type === 'password') {
            $valueRaw = $attr['value'] ?? '';
            $value = \is_scalar($valueRaw) ? $valueRaw : '';
            return $value === '' ? '' : \str_repeat('*', \mb_strlen($value, $this->encoding));
        }

        if ($type === 'submit' || $type === 'button' || $type === 'reset') {
            $valueRaw = $attr['value'] ?? null;
            if (\is_scalar($valueRaw)) {
                return $valueRaw;
            }

            return $type;
        }

        $valueRaw = $attr['value'] ?? null;
        if (\is_scalar($valueRaw)) {
            return $valueRaw;
        }

        $placeholderRaw = $attr['placeholder'] ?? null;
        if (\is_scalar($placeholderRaw)) {
            return $placeholderRaw;
        }

        return '';
    }

    /**
     * Resolve fallback width for HTML input controls when no explicit CSS/HTML width is provided.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param array<string, mixed> $attr Input attributes.
     */
    protected function getHTMLInputFallbackWidth(
        array &$hrc,
        int $key,
        array $attr,
        float $lineheight,
        float $availableWidth,
    ): float {
        $type = '';
        if (isset($attr['type']) && \is_string($attr['type'])) {
            $type = \strtolower(\trim($attr['type']));
        }

        if ($type === 'checkbox' || $type === 'radio') {
            return $lineheight;
        }

        $defaultChars = 20;
        if (isset($attr['size']) && \is_numeric($attr['size'])) {
            $defaultChars = \max(1, (int) $attr['size']);
        }

        $domElm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($domElm === null) {
            return $lineheight;
        }

        $display = $this->getHTMLInputDisplayValue($domElm);
        $displayChars = $display === '' ? 0 : \mb_strlen($display, $this->encoding);
        $targetChars = \max($defaultChars, \min(80, $displayChars));

        try {
            $fieldwidth = $this->getStringWidth(\str_repeat('0', \max(1, $targetChars))) + $lineheight;
        } catch (\Throwable) {
            return $lineheight;
        }

        if ($availableWidth > 0.0 && $fieldwidth > $availableWidth) {
            return $availableWidth;
        }

        return $fieldwidth;
    }

    /**
     * Update inline line metrics using the rendered bottom edge of a form control.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function updateHTMLInlineControlMetrics(
        array &$hrc,
        float $tpy,
        float $lineheight,
        float $controlBottom,
    ): void {
        $this->updateHTMLLineAdvance($hrc, \max($lineheight, $controlBottom - $tpy));
        if ($hrc['cellctx']['linebottom'] <= 0 || $controlBottom > $hrc['cellctx']['linebottom']) {
            $hrc['cellctx']['linebottom'] = $controlBottom;
        }
    }

    /**
     * Resolve display text for HTML select controls.
     *
     * @param THTMLAttrib $elm DOM array element.
     */
    protected function getHTMLSelectDisplayValue(array $elm): string
    {
        $attr = $elm['attribute'];
        if (!isset($attr['opt']) || !\is_string($attr['opt'])) {
            return '';
        }

        $selected = isset($attr['value']) && \is_string($attr['value']) ? $attr['value'] : '';

        $entries = \array_filter(\explode('#!NwL!#', $attr['opt']), static fn($opt): bool => $opt !== '');
        if ($entries === []) {
            return '';
        }

        $selectedvals = [];
        if ($selected !== '') {
            foreach (\explode(',', $selected) as $sel) {
                $sel = \trim($sel);
                if ($sel !== '') {
                    $selectedvals[] = $sel;
                }
            }
        }

        $fallback = '';
        $labels = [];
        $selectedlabels = [];
        foreach ($entries as $entry) {
            $isselected = false;
            if (\str_starts_with($entry, '#!SeL!#')) {
                $isselected = true;
                $entry = \substr($entry, 7);
            }

            if (\str_contains($entry, '#!TaB!#')) {
                $parts = \explode('#!TaB!#', $entry, 2);
                $value = $parts[0];
                $label = $parts[1] ?? '';
            } else {
                $value = $entry;
                $label = $entry;
            }

            if ($fallback === '' && $label !== '') {
                $fallback = $label;
            }

            if ($value !== '' && $label !== '') {
                $labels[$value] = $label;
            }

            if ($isselected && $label !== '') {
                $selectedlabels[] = $label;
            }
        }

        if ($selectedvals !== []) {
            $out = [];
            foreach ($selectedvals as $val) {
                if (!isset($labels[$val])) {
                    continue;
                }

                $out[] = $labels[$val];
            }

            if ($out !== []) {
                return \implode(', ', $out);
            }
        }

        if ($selectedlabels !== []) {
            return \implode(', ', $selectedlabels);
        }

        return $fallback;
    }

    /**
     * Set custom vertical spacing for HTML block tags.
     *
     * Each tag entry has two positions:
     *   [0] = space added before the opening tag (top margin)
     *   [1] = space added after the closing tag (bottom margin)
     *
     * Each position is an array with optional keys:
     *   'h' => float (fixed height in user units)
     *   'n' => int   (number of line-heights to add)
     *
     * Example:
     *   $pdf->setHtmlVSpace(['p' => [['h' => 0, 'n' => 1], ['h' => 0, 'n' => 0]]]);
     *
     * @param array<string, array<int, array{h?: float|int, n?: int}>> $tagvs
     */
    public function setHtmlVSpace(array $tagvs): void
    {
        $this->tagvspaces = $tagvs;
    }

    /**
     * Enable or disable HTML raster image downscaling on import.
     *
     * When enabled, raster images rendered smaller than their intrinsic size
     * are imported at a reduced pixel size before placement.
     */
    public function setHtmlImageImportResize(bool $enabled): void
    {
        $this->htmlImageImportResize = $enabled;
    }

    /**
     * Return the extra vertical space (in user units) for the given tag at a specific position.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     * @param int $position 0 = before open, 1 = after close.
     *
     * @throws \Throwable
     */
    protected function getHTMLTagVSpace(array &$hrc, int $key, int $position): float
    {
        if ($key < 0) {
            return 0.0;
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return 0.0;
        }

        $tag = $elm['value'];
        $tagvspace = $this->tagvspaces[$tag] ?? null;
        if (!\is_array($tagvspace)) {
            return 0.0;
        }

        $tvs = $tagvspace[$position] ?? null;
        if (!\is_array($tvs)) {
            return 0.0;
        }

        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
        $height = isset($tvs['h']) ? (float) $tvs['h'] : 0.0;
        $lines = isset($tvs['n']) ? (int) $tvs['n'] : 0;
        return $height + ($lineheight * $lines);
    }

    /**
     * Decode an RFC 2397 data URI: data:[<mediatype>][;parameter]*[;base64],<data>.
     *
     * The media type defaults to text/plain and its parameters are ignored. The data is
     * percent-decoded, then base64-decoded with ASCII whitespace ignored when the URI
     * carries the base64 flag.
     *
     * @return array{mime: string, data: string}|null The lowercase media type and the
     *         decoded bytes, or null when the source is not a data URI or holds no data.
     */
    protected function decodeHTMLDataUri(string $src): ?array
    {
        $matches = [];
        if (AsciiPattern::matchFolded('/^data:([^,]*),(.*)$/s', \trim($src), $matches) !== 1) {
            return null;
        }

        $params = \explode(';', $matches[1] ?? '');
        $mime = \strtolower(\trim($params[0]));
        $base64 = false;
        foreach (\array_slice($params, 1) as $param) {
            $base64 = $base64 || \strtolower(\trim($param)) === 'base64';
        }

        $data = \rawurldecode($matches[2] ?? '');
        if ($base64) {
            $data = \base64_decode(\preg_replace('/[\t\n\f\r ]+/', '', $data) ?? '', true);
            if ($data === false) {
                return null;
            }
        }

        if ($data === '') {
            return null;
        }

        return ['mime' => $mime === '' ? 'text/plain' : $mime, 'data' => $data];
    }

    /**
     * Return true when the bytes are an SVG document: after an optional UTF-8 BOM,
     * whitespace, XML declaration, processing instructions, comments and DOCTYPE, the
     * root element is svg, with or without a namespace prefix.
     */
    protected function isHTMLSvgImageData(string $data): bool
    {
        if (\str_starts_with($data, "\xEF\xBB\xBF")) {
            $data = \substr($data, 3);
        }

        // the prolog is read from the head of the document only
        return (
            AsciiPattern::matchFolded(
                '/^(?:[\t\n\x0B\f\r ]++|<\?.*?\?>|<!--.*?-->|<!doctype[^>\[]*(?:\[.*?\])?[\t\n\x0B\f\r ]*>)*<(?:[a-z_][0-9a-z_.\-]*:)?svg[\t\n\x0B\f\r \/>]/s',
                \substr($data, 0, 65_536),
            ) === 1
        );
    }

    /**
     * Normalize an HTML image source to a resolvable local/remote/data reference.
     *
     * A data URI is returned as its decoded bytes prefixed with '@'.
     */
    protected function resolveHTMLImageSource(string $src): string
    {
        if (\str_starts_with($src, 'tcpdfobj:')) {
            return $src;
        }

        $datauri = $this->decodeHTMLDataUri($src);
        if ($datauri !== null) {
            return '@' . $datauri['data'];
        }

        if ($src !== '' && $src[0] !== '@' && !\str_contains($src, '://')) {
            $baseDirs = [$this->getHTMLScriptDir($_SERVER)];

            $cwd = \getcwd();
            if (\is_string($cwd)) {
                $baseDirs[] = $cwd;
            }

            $src = $this->file->resolveLocalPath($src, $baseDirs);
        }

        return $src;
    }

    /**
     * Return true if the resolved image source is SVG: image data ('@' prefix) holding an
     * SVG document, or a path or URL with the .svg extension.
     */
    protected function isHTMLSvgImageSource(string $src): bool
    {
        if (\str_starts_with($src, '@')) {
            return $this->isHTMLSvgImageData(\substr($src, 1));
        }

        return AsciiPattern::matchFolded('/\.svg(?:[?#].*)?$/', $src) === 1;
    }

    /**
     * Get intrinsic image dimensions from source data.
     *
     * @return array{width: float, height: float}|null
     */
    protected function getHTMLImageIntrinsicDimensions(string $src): ?array
    {
        if (\str_starts_with($src, 'tcpdfobj:')) {
            $obj = $this->htmlTcpdfObjects[$src] ?? null;
            return $obj === null ? null : ['width' => $obj['width'], 'height' => $obj['height']];
        }

        $cached = $this->htmlImageIntrinsicSizeCache[$src] ?? null;
        if (\is_array($cached)) {
            return $cached;
        }
        if (\array_key_exists($src, $this->htmlImageIntrinsicSizeCache)) {
            return null;
        }

        if ($this->isHTMLSvgImageSource($src)) {
            try {
                $svgraw = $this->getRawSVGData($src, true);
                if ($svgraw !== '') {
                    $svgsize = $this->getSVGSize($svgraw);
                    $svgwidth = $svgsize['viewBox'][2] > 0.0 ? $svgsize['viewBox'][2] : $svgsize['width'];
                    $svgheight = $svgsize['viewBox'][3] > 0.0 ? $svgsize['viewBox'][3] : $svgsize['height'];

                    if ($svgwidth > 0.0 && $svgheight > 0.0) {
                        $dims = ['width' => $svgwidth, 'height' => $svgheight];
                        $this->htmlImageIntrinsicSizeCache[$src] = $dims;
                        return $dims;
                    }
                }
            } catch (\Throwable) {
                $this->htmlImageIntrinsicSizeCache[$src] = null;
                return null;
            }

            $this->htmlImageIntrinsicSizeCache[$src] = null;
            return null;
        }

        $imgdata = '';
        if ($src !== '' && $src[0] === '@') {
            $imgdata = \substr($src, 1);
        } else {
            try {
                $filedata = $this->markupFile->getFileData($src);
                if (\is_string($filedata)) {
                    $imgdata = $filedata;
                }
            } catch (\Throwable) {
                $imgdata = '';
            }
        }

        if ($imgdata === '') {
            $this->htmlImageIntrinsicSizeCache[$src] = null;
            return null;
        }

        \set_error_handler(static fn(): bool => true);
        try {
            $imagesize = \getimagesizefromstring($imgdata);
        } finally {
            \restore_error_handler();
        }

        if (!\is_array($imagesize)) {
            $this->htmlImageIntrinsicSizeCache[$src] = null;
            return null;
        }

        $intrinsicwidth = (float) $imagesize[0];
        $intrinsicheight = (float) $imagesize[1];

        if ($intrinsicwidth <= 0.0 || $intrinsicheight <= 0.0) {
            $this->htmlImageIntrinsicSizeCache[$src] = null;
            return null;
        }

        $dims = ['width' => $intrinsicwidth, 'height' => $intrinsicheight];
        $this->htmlImageIntrinsicSizeCache[$src] = $dims;
        return $dims;
    }

    /**
     * Resolve raster import dimensions in pixels for HTML images.
     *
     * Downscaling is applied only when the rendered size is smaller than the
     * intrinsic size, so tc-lib-pdf-image resamples pixels without re-encoding
     * at equal or larger render sizes.
     *
     * @return array{width: int, height: int}|null
     */
    protected function getHTMLRasterImportDimensions(string $src, float $width, float $height): ?array
    {
        if (!$this->htmlImageImportResize || $width <= 0.0 || $height <= 0.0 || $this->isHTMLSvgImageSource($src)) {
            return null;
        }

        $intrinsic = $this->getHTMLImageIntrinsicDimensions($src);
        if ($intrinsic === null || $intrinsic['width'] <= 0.0 || $intrinsic['height'] <= 0.0) {
            return null;
        }

        $targetWidthPx = (int) \round($this->toPoints($width) / self::DPI_PIXEL_RATIO);
        $targetHeightPx = (int) \round($this->toPoints($height) / self::DPI_PIXEL_RATIO);
        $targetWidthPx = \max(1, $targetWidthPx);
        $targetHeightPx = \max(1, $targetHeightPx);

        if (
            $targetWidthPx >= (int) \round($intrinsic['width'])
            && $targetHeightPx >= (int) \round($intrinsic['height'])
        ) {
            return null;
        }

        return ['width' => $targetWidthPx, 'height' => $targetHeightPx];
    }

    /**
     * Import a raster markup image, downscaling it to its rendered pixel size when beneficial.
     *
     * @param string $src    Resolved image source.
     * @param float  $width  Rendered width in document units.
     * @param float  $height Rendered height in document units.
     *
     * @return int Image instance ID.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws PdfException
     * @throws \Com\Tecnick\Pdf\Image\Exception
     */
    protected function addMarkupRasterImage(string $src, float $width, float $height): int
    {
        $importdim = $this->getHTMLRasterImportDimensions($src, $width, $height);
        if ($importdim === null) {
            return $this->addMarkupImage($src);
        }

        return $this->addMarkupImageResized($src, $importdim['width'], $importdim['height']);
    }

    /**
     * Resolve rendered image dimensions.
     *
     * When only one side is specified, preserve image aspect ratio using intrinsic dimensions.
     * When no side is specified, fallback to current line height.
     * Percentage widths are resolved against the given available width (the
     * containing block); a percentage height behaves as 'auto' because the
     * containing block height is not tracked at this level.
     *
     * @param THTMLAttrib $elm
     * @param float $lineheight Current line height (fallback size) in user units.
     * @param float $availableWidth Containing block width in user units (0 = unknown).
     *
     * @return array{width: float, height: float}
     */
    protected function getHTMLResolvedImageDimensions(
        array &$elm,
        float $lineheight,
        float $availableWidth = 0.0,
    ): array {
        if ($availableWidth > 0.0) {
            $widthFraction = $this->getHTMLPercentDimensionFraction($elm, 'width');
            if ($widthFraction !== null) {
                $elm['width'] = \max(0.0, $availableWidth * $widthFraction);
            }
        }

        if ($this->getHTMLPercentDimensionFraction($elm, 'height') !== null) {
            $elm['height'] = 0.0;
        }

        $width = $elm['width'] > 0 ? $elm['width'] : 0.0;
        $height = $elm['height'] > 0 ? $elm['height'] : 0.0;

        $hasSingleExplicitSide = $width > 0.0 && $height <= 0.0 || $height > 0.0 && $width <= 0.0;
        if (
            $hasSingleExplicitSide
            && isset($elm['attribute']['src'])
            && \is_string($elm['attribute']['src'])
            && $elm['attribute']['src'] !== ''
        ) {
            $src = $this->resolveHTMLImageSource($elm['attribute']['src']);
            $intrinsic = $this->getHTMLImageIntrinsicDimensions($src);
            if ($intrinsic !== null && $intrinsic['width'] > 0.0 && $intrinsic['height'] > 0.0) {
                if ($width > 0.0 && $height <= 0.0) {
                    $height = ($width * $intrinsic['height']) / $intrinsic['width'];
                    $elm['height'] = $height;
                } elseif ($height > 0.0 && $width <= 0.0) {
                    $width = ($height * $intrinsic['width']) / $intrinsic['height'];
                    $elm['width'] = $width;
                }
            }
        }

        if ($width <= 0.0) {
            $width = $lineheight;
        }
        if ($height <= 0.0) {
            $height = $lineheight;
        }

        return ['width' => $width, 'height' => $height];
    }

    /**
     * Emit the PDF code that draws an image (raster or SVG) at the given box.
     *
     * Shared by the forward-cursor renderer (renderHTMLImage) and the RTL
     * inter-fragment engine (renderHTMLRtlInlineRun), so both place images
     * through the same XObject registration. The caller handles the cursor
     * advance, vertical alignment and any alt-text fallback on failure.
     *
     * @param string $src    Resolved image source.
     * @param float  $imagex Image left edge (user units).
     * @param float  $imagey Image top edge (user units).
     * @param float  $width  Image width (user units).
     * @param float  $height Image height (user units).
     *
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\File\Exception
     * @throws \Throwable
     */
    protected function buildHTMLImageXObject(
        string $src,
        float $imagex,
        float $imagey,
        float $width,
        float $height,
    ): string {
        if (\str_starts_with($src, 'tcpdfobj:')) {
            $obj = $this->htmlTcpdfObjects[$src] ?? null;
            if ($obj === null) {
                throw new PdfException('Unknown TCPDF tag object');
            }

            return $this->getXObjectTemplate($obj['tid'], $imagex, $imagey, $width, $height);
        }

        $pageheight = $this->page->getPage()['height'];
        if ($this->isHTMLSvgImageSource($src)) {
            $svgid = $this->addSVG($src, $imagex, $imagey, $width, $height, $pageheight, true);

            return $this->getSetSVG($svgid);
        }

        $imgid = $this->addMarkupRasterImage($src, $width, $height);

        return $this->image->getSetImage($imgid, $imagex, $imagey, $width, $height, $pageheight);
    }

    /**
     * Render an HTML image and advance the inline cursor.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function renderHTMLImage(array &$hrc, int $key, float &$tpx, float &$tpy, float &$tpw): string
    {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return '';
        }

        $attr = $elm['attribute'];
        $alt = isset($attr['alt']) && \is_string($attr['alt']) ? $attr['alt'] : '[img]';
        if (!isset($attr['src']) || !\is_string($attr['src']) || $attr['src'] === '') {
            $lineheight = $this->getHTMLLineAdvance($hrc, $key);
            return $this->renderHTMLLiteralText($hrc, $key, $alt, $tpx, $tpy, $tpw, $lineheight);
        }

        $src = $this->resolveHTMLImageSource($attr['src']);

        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
        $availableWidth = $hrc['cellctx']['maxwidth'] > 0 ? $hrc['cellctx']['maxwidth'] : $tpw;
        $imgdim = $this->getHTMLResolvedImageDimensions($elm, $lineheight, $availableWidth);
        $width = $imgdim['width'];
        $height = $imgdim['height'];

        if ($width <= 0 || $height <= 0) {
            return '';
        }

        // Vertical alignment: top/middle/bottom (default)
        $valign = isset($attr['align']) && \is_string($attr['align']) ? \strtolower(\trim($attr['align'])) : 'bottom';
        $font = $this->getHTMLFontMetric($hrc, $key);
        $curAscent = isset($font['ascent']) && \is_numeric($font['ascent'])
            ? $this->toUnit((float) $font['ascent'])
            : 0.0;
        if ($hrc['cellctx']['lineascent'] <= 0) {
            $lineascent = $this->measureHTMLInlineRunMaxAscent($hrc, $key);
            if ($lineascent <= 0.0) {
                $lineascent = $curAscent;
            }

            $hrc['cellctx']['lineascent'] = $lineascent;
        }

        $lineascent = $hrc['cellctx']['lineascent'];
        if ($lineascent < $curAscent) {
            $lineascent = $curAscent;
            $hrc['cellctx']['lineascent'] = $lineascent;
        }

        $baseliney = $tpy + $lineascent;
        $imagey = match ($valign) {
            'top' => $tpy,
            'middle' => $tpy + (($lineheight - $height) / 2.0),
            default => $baseliney - $height,
        };
        $imagey += $this->getHTMLBaselineOffset($hrc, $key);

        // Horizontal alignment: inherit text-align for inline image runs.
        $lineOriginX = $hrc['cellctx']['lineoriginx'];
        $lineOffset = $tpx - $lineOriginX;
        if ($hrc['cellctx']['maxwidth'] > 0) {
            $remainingWidth = \max(0.0, $tpw);
        } elseif ($tpw > 0) {
            $remainingWidth = $tpw;
        } else {
            $remainingWidth = $availableWidth;
        }

        if ($elm['align'] === '') {
            $halign = $this->rtl ? 'R' : 'L';
        } else {
            $halign = (string) $elm['align'];
        }
        $imagex = $tpx;
        if (
            ($halign === 'C' || $halign === 'R')
            && $availableWidth > 0.0
            && ($lineOffset <= self::WIDTH_TOLERANCE || $this->isHTMLInlineRunFirstRenderableNode($hrc, $key))
            && $width <= ($remainingWidth + self::WIDTH_TOLERANCE)
        ) {
            $lineWidth = $this->measureHTMLInlineLineWidth($hrc, $key, $availableWidth);
            if ($lineWidth > 0.0 && $lineWidth <= ($availableWidth + self::WIDTH_TOLERANCE)) {
                $imagex = $lineOriginX
                + match ($halign) {
                    'R' => \max(0.0, $availableWidth - $lineWidth),
                    default => \max(0.0, ($availableWidth - $lineWidth) / 2.0),
                };
            }
        }

        $out = '';
        try {
            $out = $this->buildHTMLImageXObject($src, $imagex, $imagey, $width, $height);
        } catch (\Throwable) {
            return $this->renderHTMLLiteralText($hrc, $key, $alt, $tpx, $tpy, $tpw, $height);
        }

        $this->addHTMLLinkAnnotation($hrc, $imagex, $imagey, $width, $height);

        $tpx = $imagex + $width;
        $imagebottom = $imagey + $height;
        $this->updateHTMLLineAdvance($hrc, \max($lineheight, $imagebottom - $tpy));
        if ($hrc['cellctx']['linebottom'] <= 0 || $imagebottom > $hrc['cellctx']['linebottom']) {
            $hrc['cellctx']['linebottom'] = $imagebottom;
        }
        if ($hrc['cellctx']['maxwidth'] > 0) {
            $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
        }

        if ($this->isTaggedMode() && $this->isHTMLDecorativeImage($alt)) {
            return $this->tagPdfUaArtifactContent($out);
        }

        if ($this->isTaggedMode()) {
            // Flip the top-left image origin to the bottom-left PDF user space origin.
            $pageheight = $this->page->getPage()['height'];
            $out = $this->tagPdfUaFigureContent($out, $this->page->getPageId(), $alt, [
                $this->toPoints($imagex),
                $this->toPoints($pageheight - $imagey - $height),
                $this->toPoints($imagex + $width),
                $this->toPoints($pageheight - $imagey),
            ]);
        }

        return $out;
    }

    /**
     * Return true for an image marked as decorative by an empty alt attribute,
     * unless it is the content of an open Link or Figure structure element.
     *
     * @param string $alt Resolved alt text of the image.
     */
    protected function isHTMLDecorativeImage(string $alt): bool
    {
        if (\trim($alt) !== '') {
            return false;
        }

        foreach ($this->pdfuaStructStack as $entry) {
            if ($entry['role'] === 'Link' || $entry['role'] === 'Figure') {
                return false;
            }
        }

        return true;
    }

    /**
     * Build border styles for HTML table cells.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @return array<int|string, BorderStyle>
     */
    protected function getHTMLTableCellBorderStyles(array &$hrc, int $key): array
    {
        if ($key < 0) {
            return [];
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return [];
        }

        if ($elm['border'] === []) {
            return [];
        }

        /** @var array<string, BorderStyle> $border */
        $border = $elm['border'];
        $styles = [];

        $hasSideOverrides = isset($border['T']) || isset($border['R']) || isset($border['B']) || isset($border['L']);

        if (isset($border['LTRB']) && !$hasSideOverrides) {
            $styles['all'] = $border['LTRB'];
            return $styles;
        }

        $fallback = isset($border['LTRB']) ? $border['LTRB'] : null;

        if (isset($border['T'])) {
            $styles[0] = $border['T'];
        } elseif ($fallback !== null) {
            $styles[0] = $fallback;
        }
        if (isset($border['R'])) {
            $styles[1] = $border['R'];
        } elseif ($fallback !== null) {
            $styles[1] = $fallback;
        }
        if (isset($border['B'])) {
            $styles[2] = $border['B'];
        } elseif ($fallback !== null) {
            $styles[2] = $fallback;
        }
        if (isset($border['L'])) {
            $styles[3] = $border['L'];
        } elseif ($fallback !== null) {
            $styles[3] = $fallback;
        }

        return $styles;
    }

    /**
     * In collapsed tables, shared borders should be owned by a single cell.
     * Keep the leading top/left edges on the first row/column and let the
     * neighboring preceding cells provide shared edges elsewhere.
     *
     * @param array<int|string, mixed> $styles
     * @return array<int|string, BorderStyle>
     */
    protected function getHTMLCollapsedTableCellBorderStyles(array $styles, bool $keepTop, bool $keepLeft): array
    {
        if ($styles === []) {
            return [];
        }

        if (isset($styles['all'])) {
            $styles = [0 => $styles['all'], 1 => $styles['all'], 2 => $styles['all'], 3 => $styles['all']];
        }

        $normalized = [];
        foreach (\array_keys($styles) as $side) {
            if (!isset($styles[$side]) || !\is_array($styles[$side])) {
                continue;
            }

            $resolved = $this->getCSSDefaultBorderStyle();
            if (isset($styles[$side]['lineWidth']) && \is_numeric($styles[$side]['lineWidth'])) {
                $resolved['lineWidth'] = (float) $styles[$side]['lineWidth'];
            }
            if (isset($styles[$side]['lineCap']) && \is_string($styles[$side]['lineCap'])) {
                $resolved['lineCap'] = $styles[$side]['lineCap'];
            }
            if (isset($styles[$side]['lineJoin']) && \is_string($styles[$side]['lineJoin'])) {
                $resolved['lineJoin'] = $styles[$side]['lineJoin'];
            }
            if (isset($styles[$side]['miterLimit']) && \is_numeric($styles[$side]['miterLimit'])) {
                $resolved['miterLimit'] = (float) $styles[$side]['miterLimit'];
            }
            if (isset($styles[$side]['dashArray']) && \is_array($styles[$side]['dashArray'])) {
                $dashArray = [];
                foreach (\array_keys($styles[$side]['dashArray']) as $dashkey) {
                    if (!\is_numeric($styles[$side]['dashArray'][$dashkey] ?? null)) {
                        continue;
                    }

                    $dashArray[] = (int) $styles[$side]['dashArray'][$dashkey];
                }

                $resolved['dashArray'] = $dashArray;
            }
            if (isset($styles[$side]['dashPhase']) && \is_numeric($styles[$side]['dashPhase'])) {
                $resolved['dashPhase'] = (float) $styles[$side]['dashPhase'];
            }
            if (isset($styles[$side]['lineColor']) && \is_string($styles[$side]['lineColor'])) {
                $resolved['lineColor'] = $styles[$side]['lineColor'];
            }
            if (isset($styles[$side]['fillColor']) && \is_string($styles[$side]['fillColor'])) {
                $resolved['fillColor'] = $styles[$side]['fillColor'];
            }
            if (isset($styles[$side]['cssBorderStyle']) && \is_string($styles[$side]['cssBorderStyle'])) {
                $resolved['cssBorderStyle'] = $styles[$side]['cssBorderStyle'];
            }

            $normalized[$side] = $resolved;
        }

        if (!$keepTop) {
            unset($normalized[0]);
        }
        if (!$keepLeft) {
            unset($normalized[3]);
        }

        return $normalized;
    }

    /**
     * Determine the CSS border-style keyword used for collapsed-border precedence.
     *
     * @param BorderStyleOpt $style
     */
    protected function getHTMLCollapsedBorderStyleName(array $style): string
    {
        if (isset($style['cssBorderStyle'])) {
            return \strtolower($style['cssBorderStyle']);
        }

        if (isset($style['dashArray']) && $style['dashArray'] !== []) {
            $dash = (int) ($style['dashArray'][0] ?? 0);
            if ($dash === 1) {
                return 'dotted';
            }

            return 'dashed';
        }

        $width = isset($style['lineWidth']) ? $style['lineWidth'] : 0.0;

        return $width > 0.0 ? 'solid' : 'none';
    }

    /**
     * Rank CSS border styles for collapsed-border conflict resolution.
     */
    protected function getHTMLCollapsedBorderStyleRank(string $style): int
    {
        return match ($style) {
            'hidden' => 100,
            'double' => 8,
            'solid' => 7,
            'dashed' => 6,
            'dotted' => 5,
            'ridge' => 4,
            'outset' => 3,
            'groove' => 2,
            'inset' => 1,
            'none' => 0,
            default => 7,
        };
    }

    /**
     * Check whether a parsed border style should render.
     *
     * @param BorderStyleOpt $style
     */
    protected function isHTMLRenderableBorderStyle(array $style): bool
    {
        $styleName = $this->getHTMLCollapsedBorderStyleName($style);
        if ($styleName === 'none' || $styleName === 'hidden') {
            return false;
        }

        return isset($style['lineWidth']) && $style['lineWidth'] > 0.0;
    }

    /**
     * Remove border styles that must not be stroked (zero width, none/hidden).
     *
     * @param array<int|string, mixed> $styles
     *
     * @return array<int|string, BorderStyleOpt>
     */
    protected function filterHTMLRenderableBorderStyles(array $styles): array
    {
        $renderable = [];
        foreach (\array_keys($styles) as $skey) {
            if (!isset($styles[$skey]) || !\is_array($styles[$skey])) {
                continue;
            }

            /** @var BorderStyleOpt $style */
            $style = $styles[$skey];
            if ($this->isHTMLRenderableBorderStyle($style)) {
                $renderable[$skey] = $style;
            }
        }

        return $renderable;
    }

    /**
     * Pick the preferred collapsed-border style between adjacent edges.
     * Prefer hidden, then greater width, then CSS style precedence.
     *
     * @param BorderStyle $leftStyle
     * @param BorderStyle $rightStyle
     *
     * @return BorderStyle
     */
    protected function getHTMLCollapsedPreferredBorderStyle(array $leftStyle, array $rightStyle): array
    {
        $leftKind = $this->getHTMLCollapsedBorderStyleName($leftStyle);
        $rightKind = $this->getHTMLCollapsedBorderStyleName($rightStyle);

        if ($leftKind === 'hidden') {
            return $leftStyle + ['lineWidth' => 0.0];
        }

        if ($rightKind === 'hidden') {
            return $rightStyle + ['lineWidth' => 0.0];
        }

        if ($leftKind === 'none') {
            return $rightStyle + ['lineWidth' => 0.0];
        }

        if ($rightKind === 'none') {
            return $leftStyle + ['lineWidth' => 0.0];
        }

        $leftWidth = $leftStyle['lineWidth'];
        $rightWidth = $rightStyle['lineWidth'];

        if ($rightWidth > $leftWidth) {
            return $rightStyle + ['lineWidth' => $rightWidth];
        }

        if ($leftWidth === $rightWidth) {
            $leftRank = $this->getHTMLCollapsedBorderStyleRank($leftKind);
            $rightRank = $this->getHTMLCollapsedBorderStyleRank($rightKind);

            if ($rightRank > $leftRank) {
                return $rightStyle + ['lineWidth' => $rightWidth];
            }
        }

        return $leftStyle + ['lineWidth' => $leftWidth];
    }

    /**
     * Pick the preferred collapsed shared vertical border style.
     * Equal-tie ownership follows table direction: left cell in LTR, right cell in RTL.
     *
     * @param BorderStyle $leftCellStyle
     * @param BorderStyle $rightCellStyle
     *
     * @return BorderStyle
     */
    protected function getHTMLCollapsedPreferredVerticalBorderStyle(
        array $leftCellStyle,
        array $rightCellStyle,
        string $dir = 'ltr',
    ): array {
        if (\strtolower(\trim($dir)) === 'rtl') {
            return $this->getHTMLCollapsedPreferredBorderStyle($rightCellStyle, $leftCellStyle);
        }

        return $this->getHTMLCollapsedPreferredBorderStyle($leftCellStyle, $rightCellStyle);
    }

    /**
     * Build fill style for HTML table cells.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     *
     * @return ?BorderStyle
     */
    protected function getHTMLTableCellFillStyle(array &$hrc, int $key): ?array
    {
        if ($key < 0) {
            return null;
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return null;
        }

        if ($elm['bgcolor'] === '' || !\is_string($elm['bgcolor'])) {
            return null;
        }

        return $this->getHTMLFillStyle($elm['bgcolor']);
    }

    /**
     * Build fill style for HTML background painting.
     *
     * @return BorderStyle
     */
    protected function getHTMLFillStyle(string $fillcolor): array
    {
        return [
            'lineWidth' => 0,
            'lineCap' => 'butt',
            'lineJoin' => 'miter',
            'miterLimit' => 10,
            'dashArray' => [],
            'dashPhase' => 0,
            'lineColor' => '',
            'fillColor' => $fillcolor,
        ];
    }

    /**
     * Return a PDF alpha (ExtGState) command derived from a CSS color value.
     *
     * When $resetOpaque is true, an alpha command is always emitted in
     * transparency-capable modes.
     */
    protected function getHTMLColorAlphaCmd(string $color, bool $resetOpaque = false): string
    {
        if (!$this->isTransparencyAllowed() || $color === '') {
            return '';
        }

        try {
            $col = $this->color->getColorObj($color);
            if ($col === null) {
                return '';
            }

            $rgb = $col->toRgbArray();
            $alpha = $rgb['alpha'] ?? 1.0;
            if ($alpha < 0.0) {
                $alpha = 0.0;
            } elseif ($alpha > 1.0) {
                $alpha = 1.0;
            }
            if (!$resetOpaque && $alpha >= 1.0) {
                return '';
            }

            if ($alpha < 1.0) {
                // A translucent state is now active: flag it so the enclosing
                // cell can restore an opaque alpha before it ends.
                $this->htmlTranslucentAlphaEmitted = true;
            }

            return $this->graph->getAlpha($alpha, 'Normal', $alpha);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Return a PDF alpha (ExtGState) command for a fill style when the fill color
     * carries an alpha channel (RGBA/HSLA) and transparency is allowed.
     *
     * Returns an empty string when no alpha override is needed (alpha == 1.0,
     * transparency is disallowed for the active PDF mode, or color parsing fails).
     *
     * @param array<array-key, mixed> $fillstyle Fill style array with optional 'fillColor' key.
     */
    protected function getHTMLFillAlphaCmd(array $fillstyle): string
    {
        $fillColor = isset($fillstyle['fillColor']) && \is_string($fillstyle['fillColor'])
            ? $fillstyle['fillColor']
            : '';

        return $this->getHTMLColorAlphaCmd($fillColor);
    }

    /**
     * Return a PDF alpha (ExtGState) command for a border stroke derived from
     * its line color.
     *
     * Border strokes are emitted after the cell content, where a translucent
     * state (e.g. an RGBA text or fill color) may still be current. An alpha
     * command is always emitted in transparency-capable modes, so an opaque
     * border is painted at full opacity and a border color carrying its own
     * alpha channel is honored.
     *
     * @param array<array-key, mixed> $strokestyle Stroke style array with optional 'lineColor' key.
     */
    protected function getHTMLStrokeAlphaCmd(array $strokestyle): string
    {
        if (!$this->isTransparencyAllowed()) {
            return '';
        }

        $lineColor = isset($strokestyle['lineColor']) && \is_string($strokestyle['lineColor'])
            ? $strokestyle['lineColor']
            : '';

        if ($lineColor === '') {
            // No explicit border color: reset to fully opaque so a previously
            // active translucent state does not leak into the stroke.
            return $this->graph->getAlpha(1.0, 'Normal', 1.0);
        }

        return $this->getHTMLColorAlphaCmd($lineColor, true);
    }

    /**
     * Determine whether a text background color comes from a block-level ancestor.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function hasBlockLvBgAncestor(array &$hrc, int $key): bool
    {
        if ($key < 0) {
            return false;
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return false;
        }

        if ($elm['bgcolor'] === '' || !\is_string($elm['bgcolor'])) {
            return false;
        }

        $dom = &$hrc['dom'];
        $parent = $elm['parent'];

        while ($parent >= 0) {
            $ancestor = $this->getHTMLDOMNode($dom, $parent);
            if ($ancestor === null) {
                break;
            }

            $parent = $ancestor['parent'];

            if (!$ancestor['tag'] || !$ancestor['opening']) {
                continue;
            }

            if ($ancestor['bgcolor'] === '' || !\is_string($ancestor['bgcolor'])) {
                continue;
            }

            if ($ancestor['bgcolor'] !== $elm['bgcolor']) {
                return false;
            }

            return $ancestor['block'];
        }

        return false;
    }

    /**
     * Find the nearest opening ancestor tag with the given name.
     *
     * The result for each visited node is stored in $hrc['ancestorcache'].
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param string $tagname Lowercase HTML tag name.
     *
     * @return int DOM key or -1 when not found.
     */
    protected function findHTMLAncestorOpeningTag(array &$hrc, int $key, string $tagname): int
    {
        if ($key < 0 || !isset($hrc['dom'][$key])) {
            return -1;
        }

        $parent = $hrc['dom'][$key]['parent'];
        $visited = [];
        $found = -1;

        while ($parent >= 0 && isset($hrc['dom'][$parent])) {
            if (isset($hrc['ancestorcache'][$tagname][$parent])) {
                $found = $hrc['ancestorcache'][$tagname][$parent];
                break;
            }

            if (isset($visited[$parent])) {
                break;
            }
            $visited[$parent] = true;

            $ancestor = $hrc['dom'][$parent];
            if ($ancestor['tag'] && $ancestor['opening'] && $ancestor['value'] === $tagname) {
                $found = $parent;
                break;
            }

            $parent = $ancestor['parent'];
        }

        // each visited node has the same nearest matching node, itself included
        foreach (\array_keys($visited) as $node) {
            $hrc['ancestorcache'][$tagname][$node] = $found;
        }

        if ($found >= 0) {
            $hrc['ancestorcache'][$tagname][$found] = $found;
        }

        return $found;
    }

    /**
     * Build the default action for HTML button-like input elements.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param array<string, string> $attr Input attributes.
     *
     * @return string|array<string, mixed>
     */
    protected function getHTMLInputButtonAction(array &$hrc, int $key, string $type, array $attr): string|array
    {
        if (isset($attr['onclick']) && $attr['onclick'] !== '') {
            return $attr['onclick'];
        }

        if ($type === 'reset') {
            return ['S' => 'ResetForm'];
        }

        if ($type !== 'submit') {
            return '';
        }

        $formkey = $this->findHTMLAncestorOpeningTag($hrc, $key, 'form');
        $formattr = [];
        $formAttr = $formkey >= 0 && isset($hrc['dom'][$formkey]['attribute']);
        if ($formAttr) {
            $formattr = $hrc['dom'][$formkey]['attribute'];
        }

        $action = ['S' => 'SubmitForm'];
        $submitUrl = isset($attr['formaction']) ? \trim($attr['formaction']) : '';
        if ($submitUrl === '' && isset($formattr['action']) && \is_string($formattr['action'])) {
            $submitUrl = \trim($formattr['action']);
        }
        if ($submitUrl !== '') {
            $action['F'] = $submitUrl;
        }

        $method = isset($attr['formmethod']) ? \strtolower(\trim($attr['formmethod'])) : '';
        if ($method === '' && isset($formattr['method']) && \is_string($formattr['method'])) {
            $method = \strtolower(\trim($formattr['method']));
        }

        $flags = ['ExportFormat'];
        if ($method === 'get') {
            $flags[] = 'GetMethod';
        }
        $action['Flags'] = $flags;

        return $action;
    }

    /**
     * Determine whether a boolean HTML attribute is enabled.
     *
     * @param array<string, mixed> $attr
     */
    protected function isHTMLBooleanAttributeEnabled(array $attr, string $name): bool
    {
        $name = \strtolower($name);
        foreach (\array_keys($attr) as $akey) {
            if (\strtolower($akey) !== $name) {
                continue;
            }

            if (\is_bool($attr[$akey] ?? null)) {
                return $attr[$akey];
            }

            if (!\is_string($attr[$akey] ?? null)) {
                return true;
            }

            $value = \strtolower(\trim($attr[$akey]));
            return $value !== 'false' && $value !== '0' && $value !== 'off' && $value !== 'no';
        }

        return false;
    }

    /**
     * Convert HTML form attributes to JavaScript annotation properties.
     *
     * @param array<string, mixed> $attr
     * @param array<string, mixed> $elm
     *
     * @return array<string, mixed>
     */
    protected function getHTMLFormFieldJSProperties(array $attr, string $fieldkind, array $elm = []): array
    {
        $jsp = [];

        $readonly = $this->isHTMLBooleanAttributeEnabled($attr, 'readonly');
        $required = $this->isHTMLBooleanAttributeEnabled($attr, 'required');
        $disabled = $this->isHTMLBooleanAttributeEnabled($attr, 'disabled');
        if ($disabled) {
            // Disabled fields are represented conservatively as read-only widgets.
            $readonly = true;
            // HTML disabled controls do not participate in required validation.
            $required = false;
        }

        if ($readonly) {
            $jsp['readonly'] = 'true';
        }
        if ($required) {
            $jsp['required'] = 'true';
        }

        foreach (\array_keys($attr) as $akey) {
            if (\strtolower($akey) !== 'maxlength') {
                continue;
            }

            if (!\is_numeric($attr[$akey] ?? null)) {
                continue;
            }

            $maxlen = (int) $attr[$akey];
            if ($maxlen > 0) {
                $jsp['charLimit'] = $maxlen;
            }
            break;
        }

        // Conservative per-type defaults that improve generated AcroForm semantics.
        if (\in_array($fieldkind, ['email', 'url', 'tel', 'date', 'number'], true)) {
            $jsp['doNotSpellCheck'] = 'true';
        }
        if ($fieldkind === 'number') {
            $jsp['alignment'] = 'right';
        }

        $this->applyHTMLFormFieldStyleJSProperties($jsp, $elm);

        return $jsp;
    }

    /**
     * Map parsed CSS style information to AcroForm widget JS properties.
     *
     * @param array<string, mixed> $jsp
     * @param array<string, mixed> $elm
     */
    protected function applyHTMLFormFieldStyleJSProperties(array &$jsp, array $elm): void
    {
        $isButtonTag = isset($elm['value']) && $elm['value'] === 'button';

        if (isset($elm['fgcolor']) && $elm['fgcolor'] !== '' && \is_string($elm['fgcolor'])) {
            $jsp['textColor'] = $elm['fgcolor'];
        }

        if (isset($elm['bgcolor']) && $elm['bgcolor'] !== '' && \is_string($elm['bgcolor'])) {
            $jsp['fillColor'] = $elm['bgcolor'];
        }

        if ($isButtonTag && isset($elm['cssdata']) && \is_array($elm['cssdata']) && $elm['cssdata'] !== []) {
            $bestSpec = -1;
            $bestBg = '';
            $bestLineColor = '';
            $bestLineWidth = null;
            $bestBorderStyle = '';

            foreach (\array_keys($elm['cssdata']) as $csskey) {
                if (!isset($elm['cssdata'][$csskey]) || !\is_array($elm['cssdata'][$csskey])) {
                    continue;
                }

                $cssentry = $elm['cssdata'][$csskey];
                if (!isset($cssentry['s']) || $cssentry['s'] === '' || !\is_string($cssentry['s'])) {
                    continue;
                }

                $specPart = \explode('_', $cssentry['s'], 2)[0];
                $specificity = \is_numeric($specPart) ? (int) $specPart : 0;
                if ($specificity < $bestSpec) {
                    continue;
                }

                if (!isset($cssentry['c']) || $cssentry['c'] === '' || !\is_string($cssentry['c'])) {
                    continue;
                }

                $decl = $this->parseHTMLStyleDeclarationMap($cssentry['c']);
                if ($decl === []) {
                    continue;
                }

                $entryBg = '';
                if (isset($decl['background-color']) && $decl['background-color'] !== '') {
                    try {
                        $entryBg = $this->getCSSColor(\trim($decl['background-color']));
                    } catch (\Throwable) {
                        $entryBg = '';
                    }
                } elseif (isset($decl['background']) && $decl['background'] !== '') {
                    $entryBg = $this->getHTMLBackgroundShorthandColor(\trim($decl['background']));
                }

                $entryLineColor = '';
                $entryLineWidth = null;
                $entryBorderStyle = '';

                if (isset($decl['border']) && $decl['border'] !== '') {
                    try {
                        $bstyle = $this->getCSSBorderStyle($decl['border']);
                        if ($bstyle['lineColor'] !== '') {
                            $entryLineColor = $bstyle['lineColor'];
                        }
                        $entryLineWidth = (int) \max(1, \round($this->toPoints($bstyle['lineWidth'])));
                        if (isset($bstyle['cssBorderStyle']) && $bstyle['cssBorderStyle'] !== '') {
                            $cssStyle = \strtolower(\trim($bstyle['cssBorderStyle']));
                            $entryBorderStyle = $cssStyle === 'dashed' || $cssStyle === 'dotted' ? 'dashed' : 'solid';
                        }
                    } catch (\Throwable) {
                        $entryLineColor = '';
                        $entryLineWidth = null;
                        $entryBorderStyle = '';
                    }
                }

                if ($entryBg === '' && $entryLineColor === '' && $entryLineWidth === null && $entryBorderStyle === '') {
                    continue;
                }

                // Higher specificity wins.
                // For ties, keep first encountered entry order.
                if ($specificity > $bestSpec) {
                    $bestSpec = $specificity;
                    $bestBg = $entryBg;
                    $bestLineColor = $entryLineColor;
                    $bestLineWidth = $entryLineWidth;
                    $bestBorderStyle = $entryBorderStyle;
                }
            }

            if ($bestBg !== '') {
                $jsp['fillColor'] = $bestBg;
            }
            if ($bestLineColor !== '') {
                $jsp['strokeColor'] = $bestLineColor;
            }
            if ($bestLineWidth !== null) {
                $jsp['lineWidth'] = $bestLineWidth;
            }
            if ($bestBorderStyle !== '') {
                $jsp['borderStyle'] = $bestBorderStyle;
            }
        }

        $lineColor = '';
        $lineWidth = null;
        $borderStyle = '';
        if (isset($elm['border']) && \is_array($elm['border']) && $elm['border'] !== []) {
            $border = $elm['border'];
            $candidate = [];

            if (isset($border['LTRB']) && $border['LTRB'] !== '' && \is_array($border['LTRB'])) {
                $candidate = $border['LTRB'];
            } else {
                foreach (['L', 'R', 'T', 'B'] as $side) {
                    if (!(isset($border[$side]) && \is_array($border[$side]) && $border[$side] !== [])) {
                        continue;
                    }

                    $candidate = $border[$side];
                    break;
                }
            }

            if (
                isset($candidate['lineColor'])
                && \is_string($candidate['lineColor'])
                && $candidate['lineColor'] !== ''
            ) {
                $lineColor = $candidate['lineColor'];
            }
            if (isset($candidate['lineWidth']) && \is_numeric($candidate['lineWidth'])) {
                $points = $this->toPoints((float) $candidate['lineWidth']);
                $lineWidth = (int) \max(1, \round($points));
            }
            if (
                isset($candidate['cssBorderStyle'])
                && \is_string($candidate['cssBorderStyle'])
                && $candidate['cssBorderStyle'] !== ''
            ) {
                $cssStyle = \strtolower(\trim($candidate['cssBorderStyle']));
                $borderStyle = match ($cssStyle) {
                    'dashed', 'dotted' => 'dashed',
                    'none', 'hidden' => 'solid',
                    default => 'solid',
                };
                if ($cssStyle === 'none' || $cssStyle === 'hidden') {
                    $lineWidth = 0;
                }
            }
        }

        if ($lineColor !== '') {
            $jsp['strokeColor'] = $lineColor;
        }
        if ($lineWidth !== null) {
            $jsp['lineWidth'] = $lineWidth;
        }
        if ($borderStyle !== '') {
            $jsp['borderStyle'] = $borderStyle;
        }

        if (
            (!isset($jsp['alignment']) || $jsp['alignment'] === '')
            && isset($elm['align'])
            && $elm['align'] !== ''
            && \is_string($elm['align'])
        ) {
            $align = \strtoupper(\trim($elm['align']));
            $jsp['alignment'] = match ($align) {
                'R' => 'right',
                'C' => 'center',
                default => 'left',
            };
        }
    }

    /**
     * Resolve the human-readable label text for an HTML form control.
     *
     * Priority:
     * 1) Explicit <label for="control-id"> association.
     * 2) Enclosing <label> ancestor around the control.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getHTMLLabelTextForControl(array &$hrc, int $key): string
    {
        if ($key < 0) {
            return '';
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return '';
        }

        $controlid = isset($elm['attribute']['id']) && \is_string($elm['attribute']['id'])
            ? \trim($elm['attribute']['id'])
            : '';

        if ($controlid !== '') {
            if (!isset($hrc['labelforcache'])) {
                $hrc['labelforcache'] = $this->getHTMLLabelForKeys($hrc['dom']);
            }

            foreach ($hrc['labelforcache'][$controlid] ?? [] as $lkey) {
                $label = $this->getHTMLNodeTextContent($hrc['dom'], $lkey);
                if ($label !== '') {
                    return $label;
                }
            }
        }

        $labelkey = $this->findHTMLAncestorOpeningTag($hrc, $key, 'label');
        if ($labelkey < 0) {
            return '';
        }

        return $this->getHTMLNodeTextContent($hrc['dom'], $labelkey);
    }

    /**
     * Map each non-empty 'for' attribute value of the <label> elements to their DOM keys.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     *
     * @return array<string, list<int>>
     */
    protected function getHTMLLabelForKeys(array $dom): array
    {
        $keys = [];
        foreach ($dom as $lkey => $lnode) {
            if (!$lnode['tag'] || !$lnode['opening'] || $lnode['value'] !== 'label') {
                continue;
            }

            $node = $this->getHTMLDOMNode($dom, $lkey);
            if ($node === null) {
                continue;
            }

            $target = isset($node['attribute']['for']) && \is_string($node['attribute']['for'])
                ? \trim($node['attribute']['for'])
                : '';
            if ($target !== '') {
                $keys[$target][] = $lkey;
            }
        }

        return $keys;
    }

    /**
     * Extract plain text content for a DOM node, including nested text children.
     *
     * @param array<int, THTMLDOMNode> $dom DOM array.
     */
    protected function getHTMLNodeTextContent(array $dom, int $startkey): string
    {
        $node = $dom[$startkey] ?? null;
        if ($node === null || !$node['tag'] || !$node['opening']) {
            return '';
        }

        $endkey = $this->findHTMLClosingTagIndex($dom, $startkey);
        if ($endkey <= $startkey) {
            return '';
        }

        $text = '';
        for ($idx = $startkey + 1; $idx < $endkey; ++$idx) {
            $node = $dom[$idx] ?? [];
            if (($node['tag'] ?? false) || !isset($node['value']) || $node['value'] === '') {
                continue;
            }

            $text .= $node['value'];
        }

        $text = \preg_replace('/\s+/u', ' ', $text) ?? '';
        return \trim($text);
    }

    /**
     * Append a rendered HTML fragment to the active table-cell buffer when needed.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function captureHTMLTableCellBuffer(array &$hrc, string $fragment): bool
    {
        if ($fragment === '' || $hrc['bcellctx'] === []) {
            return false;
        }

        $cellidx = \count($hrc['bcellctx']) - 1;
        if (!isset($hrc['bcellctx'][$cellidx]['buffer'])) {
            return false;
        }

        $cellctx = $hrc['bcellctx'][$cellidx];
        $cellctx['buffer'] .= $fragment;
        $hrc['bcellctx'][$cellidx] = $cellctx;

        return true;
    }

    /**
     * Append rendered output to the top-most open block buffer.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function appendHTMLTopBlockBuffer(array &$hrc, string $fragment): bool
    {
        if ($fragment === '' || $hrc['blockbuf'] === []) {
            return false;
        }

        $blockidx = \array_key_last($hrc['blockbuf']);
        $blockbuf = $hrc['blockbuf'][$blockidx] ?? null;
        if ($blockbuf === null) {
            return false;
        }

        $blockbuf['buffer'] .= $fragment;
        $hrc['blockbuf'][$blockidx] = $blockbuf;

        return true;
    }

    /**
     * Route a rendered fragment to the innermost open capture context
     * (table-cell buffer or block-level buffer).
     *
     * Capture contexts nest while the DOM is walked, so a fragment belongs to
     * the most recently opened one. A block buffer opened inside the current
     * table cell (e.g. a styled <div> inside a <td>) captures the fragment;
     * otherwise the cell buffer captures it.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @return bool True when the fragment was captured by an open buffer.
     */
    protected function captureHTMLFragment(array &$hrc, string $fragment): bool
    {
        if ($fragment === '') {
            return false;
        }

        if ($hrc['blockbuf'] !== []) {
            $blockidx = \array_key_last($hrc['blockbuf']);
            $celldepth = $hrc['blockbuf'][$blockidx]['celldepth'] ?? 0;
            if ($celldepth >= \count($hrc['bcellctx'])) {
                return $this->appendHTMLTopBlockBuffer($hrc, $fragment);
            }
        }

        if ($this->captureHTMLTableCellBuffer($hrc, $fragment)) {
            return true;
        }

        return $this->appendHTMLTopBlockBuffer($hrc, $fragment);
    }

    /**
     * Advance to the next free table column, skipping active row spans.
     *
     * @param THTMLTableState $table
     */
    protected function getHTMLTableNextFreeColumn(array $table): int
    {
        $colindex = $table['colindex'];
        while ($colindex < $table['cols'] && isset($table['occupied'][$colindex]) && $table['occupied'][$colindex]) {
            ++$colindex;
        }

        return $colindex;
    }

    /**
     * Compute the x-position of a given column in a table, accounting for
     * per-column widths and horizontal cellspacing.
     *
     * @param THTMLTableState $table
     */
    protected function getHTMLTableColX(array $table, int $colindex): float
    {
        $cellspacing = $table['cellspacingh'];
        $tox = $table['originx'] + $cellspacing;
        for ($i = 0; $i < $colindex; ++$i) {
            $tox += ($table['colwidths'][$i] ?? $table['colwidth']) + $cellspacing;
        }

        return $tox;
    }

    /**
     * Compute the rendered width of a (possibly spanning) table cell,
     * accounting for per-column widths and horizontal cellspacing between spanned columns.
     *
     * @param THTMLTableState $table
     */
    protected function getHTMLTableColSpanWidth(array $table, int $colindex, int $colspan): float
    {
        $tcw = 0.0;
        $cellspacing = $table['cellspacingh'];
        for ($i = 0; $i < $colspan; ++$i) {
            if ($i > 0) {
                $tcw += $cellspacing;
            }

            $tcw += $table['colwidths'][$colindex + $i] ?? $table['colwidth'];
        }

        return $tcw;
    }

    /**
     * Return the declared dimension fraction (e.g. 0.5 for '50%') when the element
     * specifies the given dimension as a percentage, or null otherwise.
     *
     * The CSS style declaration is checked first, then the HTML attribute.
     * Percentages refer to the containing block and are pre-parsed against the
     * default unit reference, so they are re-resolved at layout time.
     *
     * @param THTMLAttrib $elm
     * @param string      $dimension Dimension name ('width' or 'height').
     */
    protected function getHTMLPercentDimensionFraction(array $elm, string $dimension): ?float
    {
        $rawValue = '';
        if (isset($elm['style'][$dimension]) && $elm['style'][$dimension] !== '') {
            $rawValue = \trim($elm['style'][$dimension]);
        } elseif (
            isset($elm['attribute'][$dimension])
            && $elm['attribute'][$dimension] !== ''
            && \is_string($elm['attribute'][$dimension])
        ) {
            $rawValue = \trim($elm['attribute'][$dimension]);
        }

        $match = [];
        if ($rawValue !== '' && \preg_match('/^([0-9.+\-]+)[\t\n\x0B\f\r ]*%$/', $rawValue, $match) === 1) {
            $percent = $match[1] ?? null;
            if (\is_numeric($percent)) {
                return \floatval($percent) / 100.0;
            }
        }

        return null;
    }

    /**
     * Resolve the explicit width of an element in user units.
     *
     * Percentage widths are resolved against the given available width, not the
     * default unit reference used during early DOM parsing. Absolute lengths use
     * the pre-parsed numeric width value. Returns 0.0 when no usable explicit
     * width is declared.
     *
     * @param THTMLAttrib $elm
     */
    protected function getHTMLElementExplicitWidth(array $elm, float $availableWidth): float
    {
        if ($availableWidth > 0.0) {
            $fraction = $this->getHTMLPercentDimensionFraction($elm, 'width');
            if ($fraction !== null) {
                return \max(0.0, $availableWidth * $fraction);
            }
        }

        return $elm['width'] > 0 ? $elm['width'] : 0.0;
    }

    /**
     * Resolve an explicit width for generic block layout against available inner width.
     *
     * Percentage widths are resolved against the current block container width.
     * Absolute lengths use the pre-parsed numeric width value.
     *
     * @param THTMLAttrib $elm
     */
    protected function getHTMLResolvedExplicitWidth(array $elm, float $availableWidth): float
    {
        if ($availableWidth <= 0.0) {
            return 0.0;
        }

        return $this->getHTMLElementExplicitWidth($elm, $availableWidth);
    }

    /**
     * Resolve horizontal margin values against available width when defined as percentages.
     *
     * @param THTMLAttrib $elm
     */
    protected function getHTMLResolvedMarginSide(array $elm, float $availableWidth, string $side): float
    {
        $fallback = 0.0;
        if ($side === 'L' && isset($elm['margin']['L']) && $elm['margin']['L'] > 0) {
            $fallback = $elm['margin']['L'];
        } elseif ($side === 'R' && isset($elm['margin']['R']) && $elm['margin']['R'] > 0) {
            $fallback = $elm['margin']['R'];
        }

        if ($availableWidth <= 0.0 || $elm['style'] === []) {
            return $fallback;
        }

        $styleKey = $side === 'L' ? 'margin-left' : 'margin-right';
        if (!isset($elm['style'][$styleKey]) || $elm['style'][$styleKey] === '') {
            return $fallback;
        }

        $rawMargin = \trim($elm['style'][$styleKey]);
        $match = [];
        if (\preg_match('/^([0-9.+\-]+)[\t\n\x0B\f\r ]*%$/', $rawMargin, $match) === 1) {
            $marginPercent = $match[1] ?? null;
            if (\is_numeric($marginPercent)) {
                return \max(0.0, ($availableWidth * \floatval($marginPercent)) / 100.0);
            }
        }

        return $fallback;
    }

    /**
     * Returns a table node with its column count and the pending layout used by
     * parseHTMLTagOPENtable() and the height estimates: cell grid, cell spacing,
     * cellpadding and column widths for the given container width.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int $key DOM index of the opening <table> or <tablehead> tag.
     * @param THTMLAttrib $elm Table node.
     * @param float $tableWidth Width of the container of the table.
     * @param string $basefont Font family used when no family of a cell is available.
     *
     * @return THTMLAttrib
     *
     * @throws PdfException
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLTableLayoutNode(
        array $dom,
        int $key,
        array $elm,
        float $tableWidth,
        string $basefont,
    ): array {
        $widthAttr = $elm['attribute']['width'] ?? '';
        $cellspacingAttr = $elm['attribute']['cellspacing'] ?? '';
        $cellpaddingAttr = $elm['attribute']['cellpadding'] ?? '';
        // The column count and the cell columns come from every row of the table.
        $grid = $this->getHTMLTableGrid($dom, $key);
        $tableCols = \max(1, (int) $elm['cols'], $grid['cols']);
        $elm['cols'] = $tableCols;
        $elm['pendinggrid'] = $grid['cells'];
        // Constrain $tableWidth to the table's own CSS width so that percentage-based
        // TD widths resolve against the table width, not the full container width.
        // Percentages are resolved against the current container; absolute values use elm['width'].
        $rawTblWidth = '';
        if (isset($elm['style']['width']) && $elm['style']['width'] !== '') {
            $rawTblWidth = \trim($elm['style']['width']);
        } elseif (\is_string($widthAttr) && $widthAttr !== '') {
            $rawTblWidth = \trim($widthAttr);
        }
        if ($rawTblWidth !== '') {
            $pctM = [];
            if (\preg_match('/^([0-9.+\-]+)[\t\n\x0B\f\r ]*%$/', $rawTblWidth, $pctM)) {
                $pct = $pctM[1] ?? null;
                if (\is_numeric($pct)) {
                    $tableWidth = \min($tableWidth, ($tableWidth * (float) $pct) / 100.0);
                }
            } elseif ($elm['width'] > 0.0) {
                $tableWidth = \min($tableWidth, $elm['width']);
            }
        }

        if ($cellspacingAttr !== '' && \is_numeric($cellspacingAttr)) {
            $elm['pendingcellspacingh'] = $this->toUnit($this->getUnitValuePoints($cellspacingAttr));
        } elseif (isset($elm['border-spacing'])) {
            $elm['pendingcellspacingh'] = $elm['border-spacing']['H'];
        } else {
            $elm['pendingcellspacingh'] = 0.0;
        }

        if ($cellspacingAttr !== '' && \is_numeric($cellspacingAttr)) {
            $elm['pendingcellspacingv'] = $this->toUnit($this->getUnitValuePoints($cellspacingAttr));
        } elseif (isset($elm['border-spacing'])) {
            $elm['pendingcellspacingv'] = $elm['border-spacing']['V'];
        } else {
            $elm['pendingcellspacingv'] = 0.0;
        }

        $elm['pendingcellpadding'] = \is_numeric($cellpaddingAttr) && (float) $cellpaddingAttr > 0
            ? $this->toUnit($this->getUnitValuePoints($cellpaddingAttr))
            : 0.0;
        $effectiveCellSpacing = $this->getHTMLTableCellSpacingH($elm);
        $availableForCols = \max(0.0, $tableWidth - ($effectiveCellSpacing * \max(0, $tableCols + 1)));

        $elm['pendingcolwidths'] = $this->getHTMLTableReplayColWidths(
            $dom,
            $key,
            $tableCols,
        ) ?? $this->computeHTMLTableColWidths(
            $dom,
            $key,
            $tableCols,
            $availableForCols,
            $grid['cells'],
            $elm['pendingcellpadding'],
            $basefont,
        );

        return $elm;
    }

    /**
     * Returns the column widths of a repeated table head: the COL widths of the colgroup
     * injected by injectHTMLTableHeadColWidths(), used as they are.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int $tablekey DOM index of the opening <table> tag.
     * @param int $cols     Total number of columns.
     *
     * @return array<int, float>|null The widths, or null when the table is not a repeated
     *                                head or its colgroup does not give one width per column.
     */
    protected function getHTMLTableReplayColWidths(array $dom, int $tablekey, int $cols): ?array
    {
        if (($dom[$tablekey]['attribute']['data-tcpdf-headreplay'] ?? '') !== '1') {
            return null;
        }

        $widths = [];
        $numel = \count($dom);
        for ($key = $tablekey + 1; $key < $numel; ++$key) {
            $elm = $this->getHTMLDOMNode($dom, $key);
            if ($elm === null || !$elm['tag']) {
                continue;
            }

            if ($elm['value'] !== 'col' && $elm['value'] !== 'colgroup') {
                break;
            }

            if ($elm['value'] === 'col' && $elm['opening']) {
                $widths[] = $elm['width'];
            }
        }

        return \count($widths) === $cols ? $widths : null;
    }

    /**
     * Pre-compute per-column content widths from the body rows of a table.
     *
     * COL/COLGROUP widths come first. The explicit `width` and the text length of the
     * TD/TH cells of the first body row size the columns they cover; later body rows
     * size only the columns the first row does not reach. Columns without a width
     * hint keep the equal default width. With the automatic table layout, the columns
     * narrower than their minimum content width are then widened (see
     * applyHTMLTableMinColWidths()).
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int   $tablekey       DOM index of the opening <table> tag.
     * @param int   $cols           Total number of columns.
     * @param float $availableWidth Width available for column content (table width minus inter-column cellspacing).
     * @param array<int, array{0: int, 1: int}> $grid First column and column span of each cell,
     *                                                keyed by DOM index (see getHTMLTableGrid()).
     * @param float $cellpadding    Table cellpadding attribute (user units), the default cell padding.
     * @param string $basefont      Font family used when no family of a cell is available.
     *
     * @return array<int, float>
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function computeHTMLTableColWidths(
        array $dom,
        int $tablekey,
        int $cols,
        float $availableWidth,
        array $grid = [],
        float $cellpadding = 0.0,
        string $basefont = '',
    ): array {
        $defaultWidth = $cols > 0 ? $availableWidth / $cols : $availableWidth;
        $colwidths = \array_fill(0, \max(0, $cols), $defaultWidth);
        $tableLayout = isset($dom[$tablekey]['table-layout'])
            ? \strtolower(\trim($dom[$tablekey]['table-layout']))
            : 'auto';
        $contentWeights = \array_fill(0, \max(0, $cols), 0.0);
        $hasExplicitHints = false;
        $hasContentHints = false;
        $hintcol = 0;
        $colgroupactive = false;
        $colgrouphascols = false;
        $colgroupstart = 0;
        $colgroupspan = 1;
        $colgroupwidth = 0.0;

        $numel = \count($dom);
        $depth = 0; // nesting depth for sub-tables
        $rowidx = -1; // index of the current body row
        $inBodyRow = false;
        $colid = 0;
        // columns sized by the first body row
        $firstRowCols = [];
        // columns with an explicit width
        $explicitCols = [];

        for ($key = $tablekey + 1; $key < $numel; ++$key) {
            $raw = $dom[$key] ?? null;
            if (!\is_array($raw) || !$raw['tag']) {
                continue;
            }

            $val = $raw['value'];
            // Closing tags are matched by name only.
            $elm = $raw['opening'] ? $this->getHTMLDOMNode($dom, $key) : null;

            // Track nested table depth so we don't accidentally read inner cells.
            if ($elm !== null && $val === 'table') {
                if ($depth === 0 && isset($raw['closekey'])) {
                    // skip a nested table; nothing after an unmatched one is counted
                    if ($raw['closekey'] <= $key) {
                        break;
                    }

                    $key = $raw['closekey'];
                    continue;
                }

                ++$depth;
                continue;
            }

            if ($elm === null && $val === 'table') {
                if ($depth > 0) {
                    --$depth;
                    continue;
                }

                break; // end of the table we're scanning
            }

            if ($depth > 0) {
                continue;
            }

            // Resolve COLGROUP/COL width hints before first-row TD/TH fallback.
            if ($rowidx < 0 && $elm !== null && $val === 'colgroup') {
                $colgroupactive = true;
                $colgrouphascols = false;
                $colgroupstart = $hintcol;
                $colgroupspan = isset($elm['attribute']['span'])
                && $elm['attribute']['span'] !== ''
                && \is_numeric($elm['attribute']['span'])
                    ? \max(1, (int) $elm['attribute']['span'])
                    : 1;
                $colgroupspan = \max(1, \min($colgroupspan, $cols - $colgroupstart));
                $colgroupwidth = $this->getHTMLElementExplicitWidth($elm, $availableWidth);
                continue;
            }

            if ($rowidx < 0 && $elm === null && $val === 'colgroup' && $colgroupactive) {
                if (!$colgrouphascols) {
                    if ($colgroupwidth > 0.0) {
                        $percol = $colgroupwidth / $colgroupspan;
                        for ($i = 0; $i < $colgroupspan; ++$i) {
                            $idx = $colgroupstart + $i;
                            if ($idx >= 0 && $idx < $cols) {
                                $colwidths[$idx] = $percol;
                                $explicitCols[$idx] = true;
                                $hasExplicitHints = true;
                            }
                        }
                    }

                    $hintcol = \min($cols, $colgroupstart + $colgroupspan);
                }

                $colgroupactive = false;
                $colgrouphascols = false;
                $colgroupstart = $hintcol;
                $colgroupspan = 1;
                $colgroupwidth = 0.0;
                continue;
            }

            if ($rowidx < 0 && $elm !== null && $val === 'col') {
                if ($colgroupactive) {
                    $colgrouphascols = true;
                }

                $colspan = isset($elm['attribute']['span'])
                && $elm['attribute']['span'] !== ''
                && \is_numeric($elm['attribute']['span'])
                    ? \max(1, (int) $elm['attribute']['span'])
                    : 1;
                $colspan = \max(1, \min($colspan, $cols - $hintcol));
                $colw = $this->getHTMLElementExplicitWidth($elm, $availableWidth);
                if ($colw > 0.0) {
                    $percol = $colw / $colspan;
                    for ($i = 0; $i < $colspan; ++$i) {
                        $idx = $hintcol + $i;
                        if ($idx >= 0 && $idx < $cols) {
                            $colwidths[$idx] = $percol;
                            $explicitCols[$idx] = true;
                            $hasExplicitHints = true;
                        }
                    }
                }

                $hintcol = \min($cols, $hintcol + $colspan);
                continue;
            }

            // Body rows (header rows carry the 'thead' property).
            if ($val === 'tr') {
                $inBodyRow = $elm !== null && $elm['thead'] === '';
                if ($inBodyRow) {
                    ++$rowidx;
                    $colid = 0;
                }

                continue;
            }

            if (!$inBodyRow || $elm === null || $val !== 'td' && $val !== 'th') {
                continue;
            }

            $colspan = $this->getHTMLTableCellSpanAttr($elm, 'colspan');
            if (isset($grid[$key])) {
                [$colid, $colspan] = $grid[$key];
            }

            $colspan = \min($colspan, $cols - $colid);
            if ($colspan < 1) {
                // The cell maps past the last column and must not be sized
                // (a zero $colspan would divide by zero).
                $colid += 1;
                continue;
            }

            $firstRow = $rowidx === 0;
            $spanned = \range($colid, $colid + $colspan - 1);
            // A later row sizes only the columns that no earlier hint of the same kind reaches.
            $explicitHits = 0;
            $hintHits = 0;
            foreach ($spanned as $idx) {
                $explicitHits += isset($explicitCols[$idx]) ? 1 : 0;
                $hintHits += isset($explicitCols[$idx]) || isset($firstRowCols[$idx]) ? 1 : 0;
                if ($firstRow) {
                    $firstRowCols[$idx] = true;
                }
            }

            $cellw = $this->getHTMLElementExplicitWidth($elm, $availableWidth);
            if ($cellw > 0.0 && ($firstRow || $explicitHits === 0)) {
                $percw = $cellw / $colspan;
                foreach ($spanned as $idx) {
                    $colwidths[$idx] = $percw;
                    $explicitCols[$idx] = true;
                    $hasExplicitHints = true;
                }
            } elseif (
                $cellw <= 0.0
                && ($firstRow || $hintHits === 0)
                && $tableLayout === 'auto'
                && $elm['content'] !== ''
            ) {
                $plain = \rtrim(\strip_tags($elm['content']));
                $plain = \preg_replace('/\s+/u', ' ', $plain) ?? $plain;
                // A cell weighs two characters more than its text, so short and
                // empty cells keep a share of the free width.
                $weight = \mb_strlen($plain, $this->encoding) + 2;
                $percol = (float) $weight / $colspan;
                foreach ($spanned as $idx) {
                    // later rows keep the largest weight of each column
                    $contentWeights[$idx] = $firstRow
                        ? ($contentWeights[$idx] ?? 0.0) + $percol
                        : \max($contentWeights[$idx] ?? 0.0, $percol);
                    $hasContentHints = true;
                }
            }

            $colid += $colspan;
        }

        if ($hasExplicitHints || $hasContentHints) {
            $colwidths = $this->shareHTMLTableFreeWidth($colwidths, $explicitCols, $contentWeights, $availableWidth);
        }

        if ($tableLayout !== 'auto') {
            return $colwidths;
        }

        return $this->applyHTMLTableMinColWidths(
            $colwidths,
            $this->getHTMLTableMinColWidths($dom, $tablekey, $cols, $grid, $cellpadding, $basefont),
            $explicitCols,
        );
    }

    /**
     * Returns the minimum content width (user units) of the columns of a table: the
     * widest text segment that cannot be broken in its single-column cells, measured in
     * the font of the cell, plus the horizontal cell padding. A segment ends at a space,
     * after a hyphen joining two letters and around a CJK character; the text of a cell
     * with white-space: nowrap is a single segment.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param array<int, array{0: int, 1: int}> $grid First column and column span of each cell.
     * @param string $basefont Font family used when no family of a cell is available.
     *
     * @return array<int, float>
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLTableMinColWidths(
        array $dom,
        int $tablekey,
        int $cols,
        array $grid,
        float $cellpadding,
        string $basefont = '',
    ): array {
        // The longest segment, by number of characters, of each column and font.
        /** @var array<int, array<string, array{len: int, txt: string, elm: THTMLAttrib}>> $longest */
        $longest = [];
        $depth = 0;
        $numel = \count($dom);
        for ($key = $tablekey + 1; $key < $numel; ++$key) {
            $elm = $dom[$key] ?? null;
            if (!\is_array($elm) || !$elm['tag']) {
                continue;
            }

            $val = $elm['value'];
            if ($val === 'table' || $val === 'tablehead') {
                if ($elm['opening']) {
                    if ($depth === 0 && isset($elm['tableclosekey'])) {
                        // skip a nested table; nothing after an unmatched one is counted
                        if ($elm['tableclosekey'] <= $key) {
                            break;
                        }

                        $key = $elm['tableclosekey'];
                        continue;
                    }

                    ++$depth;
                    continue;
                }

                if ($depth === 0) {
                    break;
                }

                --$depth;
                continue;
            }

            if ($depth > 0 || !$elm['opening'] || $val !== 'td' && $val !== 'th' || !isset($grid[$key])) {
                continue;
            }

            $elm = $this->getHTMLDOMNode($dom, $key);
            if ($elm === null) {
                continue;
            }

            [$col, $colspan] = $grid[$key];
            if ($colspan !== 1 || $col < 0 || $col >= $cols || $elm['content'] === '') {
                continue;
            }

            $txt = $this->getHTMLTableCellLongestSegment($elm);
            $len = \mb_strlen($txt, 'UTF-8');
            if ($len === 0) {
                continue;
            }

            $sig = $elm['fontname'] . '|' . $elm['fontstyle'] . '|' . (string) $elm['fontsize'];
            if (isset($longest[$col][$sig]) && $longest[$col][$sig]['len'] >= $len) {
                continue;
            }

            $longest[$col][$sig] = ['len' => $len, 'txt' => $txt, 'elm' => $elm];
        }

        $minwidths = [];
        foreach ($longest as $col => $segments) {
            foreach ($segments as $segment) {
                $elm = $segment['elm'];
                $padding = \max(($elm['padding']['L'] ?? 0.0) + ($elm['padding']['R'] ?? 0.0), 2 * $cellpadding);
                $width = $this->getHTMLTextWidthInFont($segment['txt'], $elm, $basefont) + $padding;
                $minwidths[$col] = \max($minwidths[$col] ?? 0.0, $width);
            }
        }

        return $minwidths;
    }

    /**
     * Returns the longest text segment of a table cell that cannot be broken (see
     * getHTMLTableMinColWidths()).
     *
     * @param THTMLAttrib $elm Table cell DOM node.
     */
    protected function getHTMLTableCellLongestSegment(array $elm): string
    {
        $plain = \trim(\html_entity_decode(\strip_tags($elm['content']), ENT_QUOTES, 'UTF-8'));
        if ($plain === '') {
            return '';
        }

        if (\strtolower($elm['white-space']) === 'nowrap') {
            return \preg_replace('/\s+/u', ' ', $plain) ?? $plain;
        }

        $segments = $this->splitHTMLTextParts('/\s+/u', [$plain]);
        if ($this->ideographicbreaks) {
            $segments = $this->splitHTMLTextParts(
                '/(?<=[\x{2E80}-\x{FFEF}\x{20000}-\x{3FFFF}])|(?=[\x{2E80}-\x{FFEF}\x{20000}-\x{3FFFF}])/u',
                $segments,
            );
        }

        if ($this->hyphenbreaks) {
            $segments = $this->splitHTMLTextParts(
                '/(?<=\p{L}[\x{2D}\x{58A}\x{2010}\x{2012}\x{2013}])(?=\p{L})/u',
                $segments,
            );
        }

        $longest = '';
        $longestlen = 0;
        foreach ($segments as $segment) {
            $len = \mb_strlen($segment, 'UTF-8');
            if ($len > $longestlen) {
                $longest = $segment;
                $longestlen = $len;
            }
        }

        return $longest;
    }

    /**
     * Splits each text at the matches of a pattern, dropping the empty parts.
     *
     * @param list<string> $parts Texts to split.
     *
     * @return list<string>
     */
    protected function splitHTMLTextParts(string $pattern, array $parts): array
    {
        $out = [];
        foreach ($parts as $part) {
            $split = \preg_split($pattern, $part);
            if ($split === false) {
                $out[] = $part;
                continue;
            }

            foreach ($split as $piece) {
                if ($piece === '') {
                    continue;
                }

                $out[] = $piece;
            }
        }

        return $out;
    }

    /**
     * Returns the width (user units) of a text in the font of a DOM node. The font
     * stack is left unchanged.
     *
     * @param THTMLAttrib $elm DOM node.
     * @param string $basefont Font family used when no family of the node is available.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLTextWidthInFont(string $txt, array $elm, string $basefont = ''): float
    {
        $curfont = $this->font->getCurrentFont();
        $fontname = $elm['fontname'] === ''
            ? $curfont['key']
            : $this->appendHTMLBaseFontFamily($this->stripHTMLFontKeyStyleSuffix($elm['fontname']), $basefont);
        $fontsize = $elm['fontsize'] > 0.0 ? $elm['fontsize'] : $curfont['size'];
        $fontstyle = '';
        foreach (['B', 'I'] as $style) {
            if (!\str_contains($elm['fontstyle'], $style)) {
                continue;
            }

            $fontstyle .= $style;
        }

        try {
            $this->font->insert($this->pon, $fontname, $fontstyle, $fontsize);
        } catch (\Com\Tecnick\Pdf\Font\Exception) {
            return $this->getStringWidth($txt);
        }

        try {
            return $this->getStringWidth($txt);
        } finally {
            $this->font->popLastFont();
        }
    }

    /**
     * Widen the columns narrower than their minimum content width, taking the width
     * from the columns wider than theirs. The columns with an explicit width keep it,
     * and the sum of the widths is unchanged.
     *
     * @param array<int, float> $colwidths    Column widths.
     * @param array<int, float> $minwidths    Minimum content width of each column.
     * @param array<int, bool>  $explicitCols Columns with an explicit width.
     *
     * @return array<int, float>
     */
    protected function applyHTMLTableMinColWidths(array $colwidths, array $minwidths, array $explicitCols): array
    {
        $deficit = 0.0;
        $slack = 0.0;
        foreach ($colwidths as $col => $width) {
            if (isset($explicitCols[$col])) {
                continue;
            }

            $min = $minwidths[$col] ?? 0.0;
            if ($min > ($width + self::WIDTH_TOLERANCE)) {
                $deficit += $min - $width;
                continue;
            }

            $slack += \max(0.0, $width - $min);
        }

        if ($deficit <= self::WIDTH_TOLERANCE || $slack <= self::WIDTH_TOLERANCE) {
            return $colwidths;
        }

        $moved = \min($deficit, $slack);
        foreach ($colwidths as $col => $width) {
            if (isset($explicitCols[$col])) {
                continue;
            }

            $min = $minwidths[$col] ?? 0.0;
            if ($min > ($width + self::WIDTH_TOLERANCE)) {
                $colwidths[$col] = $width + ((($min - $width) * $moved) / $deficit);
                continue;
            }

            $colwidths[$col] = $width - ((\max(0.0, $width - $min) * $moved) / $slack);
        }

        return $colwidths;
    }

    /**
     * Share the width left by the explicitly sized columns among the other columns.
     *
     * Columns with content share it by content weight, after each column without content
     * has received its equal default share. Without content weights the columns share it
     * equally. Widths are kept as they are when the explicit widths leave no room.
     *
     * @param array<int, float> $colwidths      Column widths.
     * @param array<int, bool>  $explicitCols   Columns with an explicit width.
     * @param array<int, float> $contentWeights Content weight of each column.
     * @param float             $availableWidth Width available for the columns.
     *
     * @return array<int, float>
     */
    protected function shareHTMLTableFreeWidth(
        array $colwidths,
        array $explicitCols,
        array $contentWeights,
        float $availableWidth,
    ): array {
        $free = [];
        $freeWidth = $availableWidth;
        foreach ($colwidths as $idx => $width) {
            if (isset($explicitCols[$idx])) {
                $freeWidth -= $width;
                continue;
            }

            $free[] = $idx;
        }

        if ($free === [] || $freeWidth <= 0.0) {
            return $colwidths;
        }

        $share = $freeWidth / \count($free);
        $weighted = [];
        $sum = 0.0;
        foreach ($free as $idx) {
            $weight = $contentWeights[$idx] ?? 0.0;
            if ($weight <= 0.0) {
                continue;
            }

            $weighted[] = $idx;
            $sum += $weight;
        }

        // Columns without content take the equal share, the others share the rest.
        $weightedWidth = $freeWidth - ((\count($free) - \count($weighted)) * $share);
        foreach ($free as $idx) {
            $weight = $contentWeights[$idx] ?? 0.0;
            $colwidths[$idx] = $weight > 0.0 && $sum > 0.0 ? $weightedWidth * ($weight / $sum) : $share;
        }

        return $colwidths;
    }

    /**
     * Place the cells of a table on its column grid.
     *
     * Every row of the table is scanned, nested tables excluded. A cell starts at the
     * first column of its row that is not covered by a row span of a previous row.
     *
     * @param array<int, THTMLDOMNode> $dom
     * @param int $tablekey DOM index of the opening <table> tag.
     *
     * @return array{cols: int, cells: array<int, array{0: int, 1: int}>} Number of columns,
     *         and the first column and the column span of each cell, keyed by DOM index.
     */
    protected function getHTMLTableGrid(array $dom, int $tablekey): array
    {
        $cells = [];
        $cols = 0;
        /** @var array<int, int> $covered column => number of rows still covered, the current one included */
        $covered = [];
        $col = 0;
        $depth = 0;
        $numel = \count($dom);
        for ($key = $tablekey + 1; $key < $numel; ++$key) {
            $elm = $dom[$key] ?? null;
            if (!\is_array($elm) || !$elm['tag']) {
                continue;
            }

            $val = $elm['value'];
            if ($val === 'table' || $val === 'tablehead') {
                if ($elm['opening']) {
                    if ($depth === 0 && isset($elm['tableclosekey'])) {
                        // skip a nested table; nothing after an unmatched one is counted
                        if ($elm['tableclosekey'] <= $key) {
                            break;
                        }

                        $key = $elm['tableclosekey'];
                        continue;
                    }

                    ++$depth;
                    continue;
                }

                if ($depth === 0) {
                    break;
                }

                --$depth;
                continue;
            }

            if ($depth > 0) {
                continue;
            }

            if ($val === 'tr') {
                if ($elm['opening']) {
                    $col = 0;
                    continue;
                }

                // the row ends: each span covers one row less
                foreach ($covered as $idx => $rows) {
                    if ($rows <= 1) {
                        unset($covered[$idx]);
                        continue;
                    }

                    $covered[$idx] = $rows - 1;
                }

                continue;
            }

            if (!$elm['opening'] || $val !== 'td' && $val !== 'th') {
                continue;
            }

            while (isset($covered[$col])) {
                ++$col;
            }

            $cell = $this->getHTMLDOMNode($dom, $key);
            if ($cell === null) {
                continue;
            }

            $colspan = $this->getHTMLTableCellSpanAttr($cell, 'colspan');
            $rowspan = $this->getHTMLTableCellSpanAttr($cell, 'rowspan');
            $cells[$key] = [$col, $colspan];
            for ($idx = $col; $idx < ($col + $colspan); ++$idx) {
                $covered[$idx] = $rowspan;
            }

            $col += $colspan;
            $cols = \max($cols, $col);
        }

        return ['cols' => $cols, 'cells' => $cells];
    }

    /**
     * Return the colspan or rowspan of a table cell, between 1 and HTML_TABLE_MAX_SPAN.
     *
     * @param THTMLAttrib $elm  Table cell DOM node.
     * @param string      $name Attribute name: 'colspan' or 'rowspan'.
     */
    protected function getHTMLTableCellSpanAttr(array $elm, string $name): int
    {
        $value = $elm['attribute'][$name] ?? '';
        if (!\is_string($value) || !\is_numeric($value)) {
            return 1;
        }

        return \max(1, \min(self::HTML_TABLE_MAX_SPAN, (int) $value));
    }

    /**
     * Render a resolved table cell using the final computed height.
     *
     * @param array<int|string, mixed> $styles
     * @param ?BorderStyle $fillstyle
     */

    /**
     * Normalize a border style array to the graph style dictionary accepted by drawing methods.
     *
     * @param array<array-key, mixed> $style
     *
     * @return array{
     *     dashArray?: array<array-key, int>,
     *     dashPhase?: float,
     *     fillColor?: string,
     *     lineCap?: string,
     *     lineColor?: string,
     *     lineJoin?: string,
     *     lineWidth?: float,
     *     miterLimit?: float
     * }
     */
    protected function normalizeHTMLGraphStyleArray(array $style): array
    {
        $normalized = [];

        if (isset($style['lineWidth']) && \is_numeric($style['lineWidth'])) {
            $normalized['lineWidth'] = (float) $style['lineWidth'];
        }

        if (isset($style['lineCap']) && \is_string($style['lineCap'])) {
            $normalized['lineCap'] = $style['lineCap'];
        }

        if (isset($style['lineJoin']) && \is_string($style['lineJoin'])) {
            $normalized['lineJoin'] = $style['lineJoin'];
        }

        if (isset($style['miterLimit']) && \is_numeric($style['miterLimit'])) {
            $normalized['miterLimit'] = (float) $style['miterLimit'];
        }

        if (isset($style['dashArray']) && \is_array($style['dashArray'])) {
            $dashArray = [];
            foreach (\array_keys($style['dashArray']) as $dashkey) {
                if (!\is_numeric($style['dashArray'][$dashkey] ?? null)) {
                    continue;
                }

                $dashArray[] = (int) $style['dashArray'][$dashkey];
            }

            $normalized['dashArray'] = $dashArray;
        }

        if (isset($style['dashPhase']) && \is_numeric($style['dashPhase'])) {
            $normalized['dashPhase'] = (float) $style['dashPhase'];
        }

        if (isset($style['lineColor']) && \is_string($style['lineColor'])) {
            $normalized['lineColor'] = $style['lineColor'];
        }

        if (isset($style['fillColor']) && \is_string($style['fillColor'])) {
            $normalized['fillColor'] = $style['fillColor'];
        }

        return $normalized;
    }

    /**
     * Normalize a border-style map to graph style dictionaries accepted by Cell/Graph APIs.
     *
     * @param array<int|string, mixed> $styles
     *
     * @return array<int|string, array{
     *     dashArray?: array<array-key, int>,
     *     dashPhase?: float,
     *     fillColor?: string,
     *     lineCap?: string,
     *     lineColor?: string,
     *     lineJoin?: string,
     *     lineWidth?: float,
     *     miterLimit?: float
     * }>
     */
    protected function normalizeHTMLGraphStyleMap(array $styles): array
    {
        $normalized = [];
        foreach (\array_keys($styles) as $key) {
            if (!isset($styles[$key]) || !\is_array($styles[$key])) {
                continue;
            }

            $normalized[$key] = $this->normalizeHTMLGraphStyleArray($styles[$key]);
        }

        return $normalized;
    }

    /**
     * @param array<int|string, mixed> $styles
     * @param array<array-key, mixed>|null $fillstyle
     */
    protected function renderHTMLTableCell(
        float $cellx,
        float $rowtop,
        float $cellw,
        float $cellh,
        float $contenth,
        string $valign,
        array $styles,
        ?array $fillstyle,
        string $buffer,
    ): string {
        $out = '';
        $decor = '';

        if ($fillstyle !== null) {
            $graphFillStyle = $this->normalizeHTMLGraphStyleArray($fillstyle);
            $alphaCmd = $this->getHTMLFillAlphaCmd($fillstyle);
            $decor .=
                $this->graph->getStartTransform()
                . $alphaCmd
                . $this->graph->getBasicRect($cellx, $rowtop, $cellw, $cellh, 'f', $graphFillStyle)
                . $this->graph->getStopTransform();
        }

        $contenth = \max(0.0, $contenth);
        $gap = \max(0.0, $cellh - $contenth);
        $offset = match (\strtolower(\trim($valign))) {
            'middle' => $gap / 2.0,
            'bottom' => $gap,
            default => 0.0,
        };
        if ($offset > self::WIDTH_TOLERANCE && $buffer !== '') {
            $offsetPt = $this->toPoints($offset);
            $buffer = \sprintf(
                "%s1 0 0 1 0 %F cm\n%s%s",
                $this->graph->getStartTransform(),
                -$offsetPt,
                $buffer,
                $this->graph->getStopTransform(),
            );
        }

        if ($decor !== '' && $this->isTaggedMode()) {
            $out .= $this->tagPdfUaArtifactContent($decor);
        } else {
            $out .= $decor;
        }

        $out .= $buffer;

        return $out . $this->renderHTMLTableCellBorders($cellx, $rowtop, $cellw, $cellh, $styles);
    }

    /**
     * Returns the PDF code of the borders of a table cell box, as an Artifact in
     * tagged mode.
     *
     * @param array<int|string, mixed> $styles Border styles by side.
     */
    protected function renderHTMLTableCellBorders(
        float $cellx,
        float $rowtop,
        float $cellw,
        float $cellh,
        array $styles,
    ): string {
        // Zero-width borders (e.g. border="0" or border-width:0) must not be
        // stroked: a zero-width PDF stroke still paints a one-device-pixel line.
        $styles = $this->filterHTMLRenderableBorderStyles($styles);

        if ($styles === []) {
            return '';
        }

        $graphBorderStyles = $this->normalizeHTMLGraphStyleMap($styles);
        $decor = $this->graph->getStartTransform();
        $graphStyleAll = $graphBorderStyles['all'] ?? [];
        if ($graphStyleAll !== []) {
            $decor .= $this->getHTMLStrokeAlphaCmd($graphStyleAll);
            $decor .= $this->graph->getBasicRect($cellx, $rowtop, $cellw, $cellh, 's', $graphStyleAll);
        } else {
            $decor .= $this->drawHTMLRectBorderSides($cellx, $rowtop, $cellw, $cellh, $graphBorderStyles);
        }

        $decor .= $this->graph->getStopTransform();
        if ($this->isTaggedMode()) {
            return $this->tagPdfUaArtifactContent($decor);
        }

        return $decor;
    }

    /**
     * Draw only the explicitly defined rectangle border sides (T,R,B,L).
     *
     * @param array<int|string, array{
     *     dashArray?: array<array-key, int>,
     *     dashPhase?: float,
     *     fillColor?: string,
     *     lineCap?: string,
     *     lineColor?: string,
     *     lineJoin?: string,
     *     lineWidth?: float,
     *     miterLimit?: float
     * }> $styles
     */
    protected function drawHTMLRectBorderSides(
        float $cellx,
        float $rowtop,
        float $cellw,
        float $cellh,
        array $styles,
    ): string {
        if ($styles === []) {
            return '';
        }

        $out = '';

        if (isset($styles[0])) {
            $graphStyle = $this->normalizeHTMLGraphStyleArray($styles[0]);
            $out .=
                $this->getHTMLStrokeAlphaCmd($graphStyle)
                . $this->graph->getLine($cellx, $rowtop, $cellx + $cellw, $rowtop, $graphStyle);
        }

        if (isset($styles[1])) {
            $graphStyle = $this->normalizeHTMLGraphStyleArray($styles[1]);
            $out .=
                $this->getHTMLStrokeAlphaCmd($graphStyle)
                . $this->graph->getLine($cellx + $cellw, $rowtop, $cellx + $cellw, $rowtop + $cellh, $graphStyle);
        }

        if (isset($styles[2])) {
            $graphStyle = $this->normalizeHTMLGraphStyleArray($styles[2]);
            $out .=
                $this->getHTMLStrokeAlphaCmd($graphStyle)
                . $this->graph->getLine($cellx + $cellw, $rowtop + $cellh, $cellx, $rowtop + $cellh, $graphStyle);
        }

        if (isset($styles[3])) {
            $graphStyle = $this->normalizeHTMLGraphStyleArray($styles[3]);
            $out .=
                $this->getHTMLStrokeAlphaCmd($graphStyle)
                . $this->graph->getLine($cellx, $rowtop + $cellh, $cellx, $rowtop, $graphStyle);
        }

        return $out;
    }

    /**
     * Decode a CSS quoted string payload used by pseudo-element content.
     */
    protected function decodeHTMLCSSString(string $text): string
    {
        return \preg_replace_callback(
            '/\\\\([0-9A-Fa-f]{1,6}\s?|.)/us',
            static function (array $match): string {
                $escaped = $match[1] ?? '';

                $hex = \preg_replace('/[\t\n\x0B\f\r ]+$/', '', $escaped) ?? '';
                if ($hex !== '' && \preg_match('/^[0-9A-Fa-f]{1,6}$/', $hex) === 1) {
                    $codepoint = (int) \hexdec($hex);
                    if ($codepoint > 0 && $codepoint <= 0x10_FFFF) {
                        $chr = \mb_chr($codepoint, 'UTF-8');
                        return \is_string($chr) ? $chr : '';
                    }

                    return '';
                }

                return match ($escaped) {
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    default => $escaped,
                };
            },
            $text,
        ) ?? '';
    }

    /**
     * Extract pseudo-element content declaration tokens from CSS style.
     *
     * Supported tokens are quoted strings and quote keywords.
     *
     * @return array<int, string>
     */
    protected function getHTMLPseudoContentTokens(string $style): array
    {
        $match = [];
        if (
            AsciiPattern::matchFolded(
                '/(?:^|;)[\t\n\x0B\f\r ]*content[\t\n\x0B\f\r ]*:[\t\n\x0B\f\r ]*([^;]+?)[\t\n\x0B\f\r ]*(?:;|$)/',
                $style,
                $match,
            ) !== 1
        ) {
            return [];
        }

        $valueRaw = $match[1] ?? '';
        $value = \trim($valueRaw);
        if ($value === '' || \strtolower($value) === 'none') {
            return [];
        }

        $tokens = [];
        $parts = [];
        if (
            AsciiPattern::matchAllFolded(
                '/"(?:[^"\\\\]++|\\\\.)*+"|\'(?:[^\'\\\\]++|\\\\.)*+\'|(?<![0-9A-Za-z_])(?:open-quote|close-quote|no-open-quote|no-close-quote)(?![0-9A-Za-z_])/',
                $value,
                $parts,
            ) === false
        ) {
            return [];
        }

        foreach ($parts[0] ?? [] as $part) {
            if ($part === '') {
                continue;
            }

            $part = \trim($part);
            $plen = \strlen($part);
            if ($plen >= 2 && ($part[0] === '"' || $part[0] === "'")) {
                $tokens[] = $this->decodeHTMLCSSString(\substr($part, 1, -1));
                continue;
            }

            $tokens[] = \strtolower($part);
        }

        return $tokens;
    }

    /**
     * Return quote pairs for the current element, defaulting to auto quotes.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @return array<int, array{open: string, close: string}>
     */
    protected function getHTMLQuotePairs(array &$hrc, int $key): array
    {
        $auto = [
            ['open' => "\u{201C}", 'close' => "\u{201D}"],
            ['open' => "\u{2018}", 'close' => "\u{2019}"],
        ];

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return $auto;
        }

        $quotes = \strtolower(\trim($elm['quotes']));
        if ($quotes === 'none') {
            return [];
        }

        if ($quotes === 'auto' || $quotes === '') {
            return $auto;
        }

        $parts = [];
        if (
            \preg_match_all('/"(?:[^"\\\\]++|\\\\.)*+"|\'(?:[^\'\\\\]++|\\\\.)*+\'/', $elm['quotes'], $parts) === false
        ) {
            return $auto;
        }

        $quoted = [];
        foreach ($parts[0] ?? [] as $part) {
            if (\strlen($part) < 2) {
                continue;
            }

            $quoted[] = $this->decodeHTMLCSSString(\substr($part, 1, -1));
        }

        if (\count($quoted) < 2) {
            return $auto;
        }

        $pairs = [];
        $count = \count($quoted);
        for ($idx = 0; ($idx + 1) < $count; $idx += 2) {
            $open = $quoted[$idx] ?? '';
            $close = $quoted[$idx + 1] ?? '';
            $pairs[] = ['open' => $open, 'close' => $close];
        }

        return $pairs === [] ? $auto : $pairs;
    }

    /**
     * Resolve a quote keyword token and update quote nesting.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param array<int, array{open: string, close: string}> $pairs
     */
    protected function resolveHTMLQuoteKeyword(
        array &$hrc,
        #[\SensitiveParameter]
        string $token,
        #[\SensitiveParameter]
        array $pairs,
    ): string {
        $level = $hrc['quotelevel'];
        $maxidx = \count($pairs) - 1;
        if ($maxidx < 0) {
            if ($token === 'open-quote' || $token === 'no-open-quote') {
                $hrc['quotelevel'] = $level + 1;
            } elseif ($token === 'close-quote' || $token === 'no-close-quote') {
                $hrc['quotelevel'] = \max(0, $level - 1);
            }

            return '';
        }

        if ($token === 'open-quote') {
            $idx = \min($level, $maxidx);
            $hrc['quotelevel'] = $level + 1;
            $pair = $pairs[$idx] ?? null;
            if (!\is_array($pair)) {
                return '';
            }

            return $pair['open'];
        }

        if ($token === 'close-quote') {
            $next = \max(0, $level - 1);
            $idx = \min($next, $maxidx);
            $hrc['quotelevel'] = $next;
            $pair = $pairs[$idx] ?? null;
            if (!\is_array($pair)) {
                return '';
            }

            return $pair['close'];
        }

        if ($token === 'no-open-quote') {
            $hrc['quotelevel'] = $level + 1;
            return '';
        }

        if ($token === 'no-close-quote') {
            $hrc['quotelevel'] = \max(0, $level - 1);
            return '';
        }

        return $token;
    }

    /**
     * Resolve pseudo-element content declaration into rendered text.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     */
    protected function getHTMLPseudoTextContent(array &$hrc, int $key, string $style): string
    {
        $tokens = $this->getHTMLPseudoContentTokens($style);
        if ($tokens === []) {
            return '';
        }

        $pairs = $this->getHTMLQuotePairs($hrc, $key);
        $out = '';
        foreach ($tokens as $token) {
            if (\in_array($token, ['open-quote', 'close-quote', 'no-open-quote', 'no-close-quote'], true)) {
                $out .= $this->resolveHTMLQuoteKeyword($hrc, $token, $pairs);
                continue;
            }

            $out .= $token;
        }

        return $out;
    }

    /**
     * Remove content declaration from pseudo-element CSS style.
     */
    protected function stripHTMLPseudoContentDeclaration(string $style): string
    {
        $withoutContent =
            AsciiPattern::replaceFolded(
                '/(?:^|;)[\t\n\x0B\f\r ]*content[\t\n\x0B\f\r ]*:[\t\n\x0B\f\r ]*[^;]+[\t\n\x0B\f\r ]*(?:;|$)/',
                static fn(): string => ';',
                $style,
            ) ?? '';

        $withoutContent = \preg_replace('/;+/', ';', $withoutContent) ?? '';
        return \trim($withoutContent, " \t\n\r\0\x0B;");
    }

    /**
     * Render pseudo-element generated content in text-only mode.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param string $stylekey Either pseudo-before-style or pseudo-after-style.
     * @param ?callable(string):void $appendFragment
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function renderHTMLPseudoGeneratedText(
        array &$hrc,
        int $key,
        string $stylekey,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): string {
        if (!isset($hrc['dom'][$key]['attribute'][$stylekey])) {
            return '';
        }

        $styleValue = $hrc['dom'][$key]['attribute'][$stylekey];
        $style = \is_string($styleValue) ? \trim($styleValue) : '';
        if ($style === '') {
            return '';
        }

        $text = $this->getHTMLPseudoTextContent($hrc, $key, $style);
        if ($text === '') {
            return '';
        }

        $pseudostyle = $this->stripHTMLPseudoContentDeclaration($style);
        $tmpkey = \count($hrc['dom']);

        $baseNode = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($baseNode)) {
            return '';
        }

        $pseudo = $baseNode;
        $pseudo['tag'] = false;
        $pseudo['opening'] = false;
        $pseudo['self'] = true;
        $pseudo['hide'] = false;
        $pseudo['value'] = $text;
        $pseudo['attribute'] = [];
        if ($pseudostyle !== '') {
            $pseudo['attribute']['style'] = $pseudostyle;
        }
        $pseudo['style'] = [];
        $pseudo['cssdata'] = [];
        $pseudo['csssel'] = [];

        $hrc['dom'][$tmpkey] = $pseudo;
        if ($pseudostyle !== '') {
            $this->parseHTMLStyleAttributes($hrc['dom'], $tmpkey, $key);
        }

        $fragment = $this->parseHTMLText($hrc, $tmpkey, $tpx, $tpy, $tpw, $tph, $appendFragment);
        unset($hrc['dom'][$tmpkey]);

        return $fragment;
    }

    /**
     * Render HTML fragments for a cell and dispatch each fragment to a consumer.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param callable(string):void    $appendFragment
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function renderHTMLCellFragments(
        array &$hrc,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        callable $appendFragment,
    ): void {
        $dom = &$hrc['dom'];
        $numel = \count($dom);
        $key = 0;
        $tabletheadmap = [];
        $nobrstack = [];
        $prevLangStructKeys = $this->htmlLangStructKeys;
        $this->htmlLangStructKeys = [];

        foreach ($dom as $dkey => $dnode) {
            if (
                !$dnode['tag']
                || $dnode['opening']
                || $dnode['value'] === ''
                || $dnode['value'] !== 'table'
                || $dnode['parent'] <= 0
            ) {
                continue;
            }

            $thead = $this->getHTMLDOMNode($dom, $dkey)['thead'] ?? '';
            if ($thead === '') {
                continue;
            }

            $tabletheadmap[$dnode['parent']] = $thead;
        }

        while ($key < $numel) {
            $elm = $this->getHTMLDOMNode($dom, $key);
            if (!\is_array($elm)) {
                ++$key;
                continue;
            }

            // RTL inter-fragment engine: a uniform-RTL multi-fragment inline run is
            // laid out right-to-left as a unit. It is dispatched before the per-node
            // tag/text handlers so a run that begins with an inline <img> is captured
            // whole. It returns null for every case it does not handle, leaving LTR,
            // single-fragment and mid-line starts on the forward-cursor path.
            if (!$elm['tag'] || $elm['value'] === 'img' && $elm['opening']) {
                $hrc['currentkey'] = $key;
                $rtlRun = $this->renderHTMLRtlInlineRun($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
                if ($rtlRun !== null) {
                    if (!$this->captureHTMLFragment($hrc, $rtlRun['out'])) {
                        $appendFragment($rtlRun['out']);
                    }

                    $key = $rtlRun['endkey'] + 1;
                    continue;
                }
            }

            if ($elm['tag']) { // HTML TAG
                if ($elm['opening']) { // opening tag
                    $didpagebreak = false;
                    if ($elm['hide']) {
                        $hidden_node_key = $key;
                        if ($elm['self']) {
                            ++$key; // skip just this self-closing tag
                        } else {
                            // skip this and all children tags
                            while ($key < $numel) {
                                $hiddenElm = $this->getHTMLDOMNode($dom, $key);
                                if (!\is_array($hiddenElm)) {
                                    ++$key;
                                    continue;
                                }

                                if (
                                    $hiddenElm['tag']
                                    && !$hiddenElm['opening']
                                    && $hiddenElm['parent'] === $hidden_node_key
                                ) {
                                    break;
                                }

                                ++$key; // skip hidden objects
                            }
                            ++$key;
                        }

                        // The node after the hidden element is dispatched by its own type.
                        continue;
                    }

                    // The pagebreak attribute of a tcpdf tag is the mode of its own page break.
                    $tcpdfBreakMode = $elm['value'] === 'tcpdf' ? $this->getHTMLTcpdfPageBreakMode($elm) : null;
                    $hasExplicitBreakBefore =
                        $elm['value'] !== 'tcpdf' && ($elm['attribute']['pagebreak'] ?? '') !== '';
                    if ($tcpdfBreakMode !== null) {
                        $didpagebreak = $this->breakHTMLPageWithOpenBlocks(
                            $hrc,
                            $tpx,
                            $tpy,
                            $tpw,
                            $appendFragment,
                            $tcpdfBreakMode,
                        );
                    }

                    if ($this->applyHTMLNamedPageSemantics($hrc, $elm, $hasExplicitBreakBefore, $tpx, $tpy)) {
                        $didpagebreak = $this->breakHTMLPageWithOpenBlocks($hrc, $tpx, $tpy, $tpw, $appendFragment, '');
                    }

                    if ($hasExplicitBreakBefore) {
                        $rawPageBreakBefore = $elm['attribute']['pagebreak'] ?? '';
                        $pagebreakbefore = \is_string($rawPageBreakBefore) ? $rawPageBreakBefore : '';
                        $didpagebreak =
                            $this->breakHTMLPageWithOpenBlocks(
                                $hrc,
                                $tpx,
                                $tpy,
                                $tpw,
                                $appendFragment,
                                $pagebreakbefore,
                            ) || $didpagebreak;
                    }

                    if ($didpagebreak && $elm['value'] === 'tr') {
                        $parent = $elm['parent'];
                        $theadhtml = $this->getHTMLTableRowReplayHead($hrc, $key, $tabletheadmap);
                        if ($theadhtml !== '') {
                            $appendFragment($this->replayHTMLTableHead(
                                $hrc,
                                $theadhtml,
                                $tpx,
                                $tpy,
                                $tpw,
                                $tph,
                                $parent,
                            ));
                        }
                    }

                    // Skip automatic table-row pagination when the cell has an
                    // explicit max height: the caller bounded the HTML box and the
                    // table stays within it. The same guard applies to plain inline
                    // text and <li>.
                    if ($elm['value'] === 'tr' && $hrc['cellctx']['maxheight'] <= 0.0) {
                        $parent = $elm['parent'];
                        $theadhtml = $this->getHTMLTableRowReplayHead($hrc, $key, $tabletheadmap);
                        $rowcells = $this->estimateHTMLTableRowCells($hrc, $key);
                        $requiredh = \max($rowcells['height'], $this->estimateHTMLTableHeadKeepHeight(
                            $hrc,
                            $key,
                            $parent,
                        ));
                        // The rows covered by a cell spanning them move together when
                        // they fit an empty region.
                        $grouph = $this->estimateHTMLTableRowGroupHeight($hrc, $key);
                        if (
                            $grouph > $requiredh
                            && $grouph <= $this->getHTMLTableRowRegionHeight($hrc, $theadhtml, $parent)
                        ) {
                            $requiredh = $grouph;
                        }

                        // The last row moves together with the bottom caption when both
                        // fit an empty region.
                        $captionh = $this->estimateHTMLTableLastRowCaptionHeight($hrc, $key, $parent);
                        if (
                            $captionh > 0.0
                            && ($requiredh + $captionh)
                                <= (
                                    $this->getHTMLTableRowRegionHeight($hrc, $theadhtml, $parent)
                                    + self::WIDTH_TOLERANCE
                                )
                        ) {
                            $requiredh += $captionh;
                        }

                        // Flush any open block-level buffers (e.g. <table border>)
                        // onto the current page before this row's page break, so the
                        // already rendered rows are committed to this page.
                        $region = $this->page->getRegion();
                        $regiontop = $region['RY'];
                        $remaining = $this->getHTMLRemainingHeight($hrc, $tpy);
                        // A row taller than an empty region is split over the pages:
                        // it starts here unless too little room is left for its first
                        // lines, as kept together by the orphans property.
                        $fragmentRow = false;
                        if (
                            !$this->isHTMLFragmentingCell($hrc)
                            && $requiredh
                                > (
                                    $this->getHTMLTableRowRegionHeight($hrc, $theadhtml, $parent)
                                    + self::WIDTH_TOLERANCE
                                )
                            && $this->canFragmentHTMLTableRow($hrc, $key)
                        ) {
                            $fragmentRow = true;
                        }

                        $willBreak = false;
                        if (
                            $requiredh > 0.0
                            && $requiredh > ($remaining + self::WIDTH_TOLERANCE)
                            && $tpy > ($regiontop + self::WIDTH_TOLERANCE)
                            && !$this->isHTMLFragmentingCell($hrc)
                            && (
                                !$fragmentRow
                                || $remaining < \max(
                                    2.0 * $this->getHTMLLineAdvance($hrc, $key),
                                    $rowcells['firstpart'],
                                )
                            )
                        ) {
                            $willBreak = true;
                        }

                        if ($willBreak && $hrc['blockbuf'] !== []) {
                            $flush = $this->flushOpenBlockBuffers($hrc, $tpy);
                            if ($flush !== '') {
                                $appendFragment($flush);
                            }
                        }

                        if ($willBreak && $hrc['tablestack'] !== []) {
                            // Frame the section left on this page before the
                            // table origin is rebased to the next page's top.
                            $tableFrames = $this->renderHTMLOpenTableFramesBeforeBreak($hrc, $tpy);
                            if ($tableFrames !== '') {
                                $appendFragment($tableFrames);
                            }
                        }

                        // In a split row, a row of a nested table that does not fit moves
                        // to the next part of the row.
                        $breakout = '';
                        if ($willBreak || !$fragmentRow) {
                            $breakout = $this->breakHTMLIfNeeded(
                                $hrc,
                                $requiredh,
                                $tpx,
                                $tpy,
                                $tpw,
                                $tph,
                                $theadhtml,
                                $parent,
                            );
                        }

                        if ($willBreak && $hrc['blockbuf'] !== []) {
                            $this->rebaseHTMLBlockBuffers($hrc, $tpy);
                        }

                        if ($willBreak && $hrc['tablestack'] !== []) {
                            $this->resetHTMLTableStackOnPageBreak($hrc, $tpy);
                        }

                        $appendFragment($breakout);
                        if ($fragmentRow) {
                            $this->startHTMLRowFragment($hrc, $theadhtml);
                        }
                    }

                    if (
                        $elm['value'] === 'li'
                        && ($hrc['tablestack'] === [] && $hrc['bcellctx'] === [] || $this->isHTMLFragmentingCell($hrc))
                        && $hrc['cellctx']['maxheight'] <= 0.0
                    ) {
                        $liLineAdvance = $this->getHTMLLineAdvance($hrc, $key);
                        if ($liLineAdvance > 0.0) {
                            $liRequiredH = $liLineAdvance;
                            if ($this->isHTMLListItemTextDeferred(
                                $hrc,
                                $key,
                                $tpy,
                                $hrc['cellctx']['maxwidth'] > 0.0 ? $hrc['cellctx']['maxwidth'] : $tpw,
                            )) {
                                // Move the marker together with the text.
                                $liRequiredH = $this->getHTMLRemainingHeight($hrc, $tpy) + $liLineAdvance;
                            }

                            $appendFragment($this->breakHTMLIfHeightDoesNotFit(
                                $hrc,
                                $liRequiredH,
                                $tpx,
                                $tpy,
                                $tpw,
                                $tph,
                                $appendFragment,
                            ));
                        }
                    }

                    if (
                        \in_array($elm['value'], ['button', 'img', 'input', 'select', 'textarea'], true)
                        && ($hrc['tablestack'] === [] && $hrc['bcellctx'] === [] || $this->isHTMLFragmentingCell($hrc))
                        && $hrc['cellctx']['maxheight'] <= 0.0
                    ) {
                        // Move a form control or image that does not fit the
                        // remaining region height to the next region.
                        $boxH = $this->estimateHTMLInlineBoxHeight(
                            $hrc,
                            $key,
                            $hrc['cellctx']['maxwidth'] > 0.0 ? $hrc['cellctx']['maxwidth'] : $tpw,
                        );
                        $appendFragment($this->breakHTMLIfHeightDoesNotFit(
                            $hrc,
                            $boxH,
                            $tpx,
                            $tpy,
                            $tpw,
                            $tph,
                            $appendFragment,
                        ));
                    }

                    $idAttr = $elm['attribute']['id'] ?? '';
                    if (\is_string($idAttr) && $idAttr !== '') {
                        $name = \trim($idAttr);
                        if ($name !== '') {
                            $this->setNamedDestination($name, -1, $tpx, $tpy);
                        }
                    }

                    // Pre-compute per-column widths and spacing for table tags
                    // and store them directly on the DOM node for parseHTMLTagOPENtable.
                    if ($elm['value'] === 'table' || $elm['value'] === 'tablehead') {
                        $elm = $this->getHTMLTableLayoutNode(
                            $dom,
                            $key,
                            $elm,
                            $tpw > 0 ? $tpw : $hrc['cellctx']['maxwidth'],
                            $hrc['cellctx']['basefont'],
                        );

                        // Ensure replayed THEAD fragments on page breaks keep
                        // the exact per-column widths computed for this table.
                        if ($elm['value'] === 'table' && $elm['thead'] !== '') {
                            $elm['thead'] = $this->injectHTMLTableHeadColWidths(
                                $elm['thead'],
                                $elm['pendingcolwidths'] ?? [],
                            );
                            $tabletheadmap[$key] = $elm['thead'];
                        }
                    }

                    // The keep-together estimate reads the table layout from the DOM node.
                    $dom[$key] = $elm;

                    if (($elm['attribute']['nobr'] ?? '') === 'true') {
                        if ($nobrstack !== []) {
                            $elm['attribute']['nobr'] = '';
                        } elseif (!$elm['self']) {
                            if ($elm['value'] !== 'tr') {
                                $requiredh = $this->estimateHTMLNobrHeight(
                                    $hrc,
                                    $key,
                                    $tpw > 0.0 ? $tpw : $hrc['cellctx']['maxwidth'],
                                );
                                // A block taller than an empty region cannot be kept
                                // together: it starts where it is.
                                if ($requiredh <= ($this->page->getRegion()['RH'] + self::WIDTH_TOLERANCE)) {
                                    $appendFragment($this->breakHTMLIfNeeded($hrc, $requiredh, $tpx, $tpy, $tpw, $tph));
                                }
                            }
                            $nobrstack[] = $elm['value'];
                        }
                    }

                    // A top-level table starts on the next page when its top caption
                    // does not fit with the first row.
                    if (
                        $elm['value'] === 'table'
                        && $hrc['tablestack'] === []
                        && $hrc['bcellctx'] === []
                        && $hrc['cellctx']['maxheight'] <= 0.0
                    ) {
                        $appendFragment($this->breakHTMLIfHeightDoesNotFit(
                            $hrc,
                            $this->estimateHTMLTableCaptionKeepHeight($hrc, $key),
                            $tpx,
                            $tpy,
                            $tpw,
                            $tph,
                            $appendFragment,
                        ));
                    }

                    // Keep the DOM node in sync with local preprocessing updates.
                    $dom[$key] = $elm;

                    $fragment = match ($elm['value']) {
                        'a' => $this->parseHTMLTagOPENa($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'b' => $this->parseHTMLTagOPENb($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'button' => $this->parseHTMLTagOPENbutton($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'blockquote' => $this->parseHTMLTagOPENblockquote($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'body', 'html' => $this->parseHTMLTagOPENbody($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'br' => $this->parseHTMLTagOPENbr($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'caption' => $this->parseHTMLTagOPENcaption($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'col' => $this->parseHTMLTagOPENcol($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'colgroup' => $this->parseHTMLTagOPENcolgroup($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'dd' => $this->parseHTMLTagOPENdd($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'del' => $this->parseHTMLTagOPENdel($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'div' => $this->parseHTMLTagOPENdiv($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'dl' => $this->parseHTMLTagOPENdl($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'figure' => $this->parseHTMLTagOPENfigure($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'figcaption' => $this->parseHTMLTagOPENfigcaption($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'dt' => $this->parseHTMLTagOPENdt($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'em' => $this->parseHTMLTagOPENem($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'font' => $this->parseHTMLTagOPENfont($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'form' => $this->parseHTMLTagOPENform($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h1' => $this->parseHTMLTagOPENh1($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h2' => $this->parseHTMLTagOPENh2($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h3' => $this->parseHTMLTagOPENh3($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h4' => $this->parseHTMLTagOPENh4($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h5' => $this->parseHTMLTagOPENh5($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h6' => $this->parseHTMLTagOPENh6($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'hr' => $this->parseHTMLTagOPENhr($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'i' => $this->parseHTMLTagOPENi($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'img' => $this->parseHTMLTagOPENimg($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'input' => $this->parseHTMLTagOPENinput($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'label' => $this->parseHTMLTagOPENlabel($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'li' => $this->parseHTMLTagOPENli($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'marker' => $this->parseHTMLTagOPENmarker($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'ol' => $this->parseHTMLTagOPENol($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'optgroup' => $this->parseHTMLTagOPENoptgroup($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'option' => $this->parseHTMLTagOPENoption($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'output' => $this->parseHTMLTagOPENoutput($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'p' => $this->parseHTMLTagOPENp($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'code' => $this->parseHTMLTagOPENcode($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'pre' => $this->parseHTMLTagOPENpre($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        's' => $this->parseHTMLTagOPENs($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'select' => $this->parseHTMLTagOPENselect($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'small' => $this->parseHTMLTagOPENsmall($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'span' => $this->parseHTMLTagOPENspan($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'strike' => $this->parseHTMLTagOPENstrike($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'strong' => $this->parseHTMLTagOPENstrong($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'sub' => $this->parseHTMLTagOPENsub($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'sup' => $this->parseHTMLTagOPENsup($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'table' => $this->parseHTMLTagOPENtable($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tablehead' => $this->parseHTMLTagOPENtablehead($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tcpdf' => $this->parseHTMLTagOPENtcpdf($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'td' => $this->parseHTMLTagOPENtd($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'textarea' => $this->parseHTMLTagOPENtextarea($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tfoot' => $this->parseHTMLTagOPENtfoot($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'th' => $this->parseHTMLTagOPENth($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'thead' => $this->parseHTMLTagOPENthead($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tr' => $this->parseHTMLTagOPENtr($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tt' => $this->parseHTMLTagOPENtt($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'u' => $this->parseHTMLTagOPENu($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'ul' => $this->parseHTMLTagOPENul($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        default => '',
                    };
                    if (!$this->captureHTMLFragment($hrc, $fragment)) {
                        $appendFragment($fragment);
                    }

                    if (!$elm['self']) {
                        $this->openHTMLLangStructElem($hrc['dom'], $key);
                    }

                    $beforefragment = $this->renderHTMLPseudoGeneratedText(
                        $hrc,
                        $key,
                        'pseudo-before-style',
                        $tpx,
                        $tpy,
                        $tpw,
                        $tph,
                        $appendFragment,
                    );
                    if (!$this->captureHTMLFragment($hrc, $beforefragment)) {
                        $appendFragment($beforefragment);
                    }

                    if (
                        $elm['self']
                        && (isset($elm['attribute']['pagebreakafter']) && $elm['attribute']['pagebreakafter'] !== '')
                    ) {
                        $this->breakHTMLPageWithOpenBlocks(
                            $hrc,
                            $tpx,
                            $tpy,
                            $tpw,
                            $appendFragment,
                            \is_string($elm['attribute']['pagebreakafter'])
                                ? $elm['attribute']['pagebreakafter']
                                : 'true',
                        );
                    }
                } else { // closing tag
                    if ($nobrstack !== []) {
                        $lastidx = \count($nobrstack) - 1;
                        $lastnobr = $nobrstack[$lastidx] ?? null;
                        if ($lastnobr === $elm['value']) {
                            \array_pop($nobrstack);
                        }
                    }

                    $pseudokey = $elm['parent'];
                    $afterfragment = $this->renderHTMLPseudoGeneratedText(
                        $hrc,
                        $pseudokey,
                        'pseudo-after-style',
                        $tpx,
                        $tpy,
                        $tpw,
                        $tph,
                        $appendFragment,
                    );
                    if (!$this->captureHTMLFragment($hrc, $afterfragment)) {
                        $appendFragment($afterfragment);
                    }

                    $fragment = match ($elm['value']) {
                        'a' => $this->parseHTMLTagCLOSEa($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'b' => $this->parseHTMLTagCLOSEb($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'button' => $this->parseHTMLTagCLOSEbutton($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'blockquote' => $this->parseHTMLTagCLOSEblockquote($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'body', 'html' => $this->parseHTMLTagCLOSEbody($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'br' => $this->parseHTMLTagCLOSEbr($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'caption' => $this->parseHTMLTagCLOSEcaption($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'col' => $this->parseHTMLTagCLOSEcol($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'colgroup' => $this->parseHTMLTagCLOSEcolgroup($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'dd' => $this->parseHTMLTagCLOSEdd($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'del' => $this->parseHTMLTagCLOSEdel($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'div' => $this->parseHTMLTagCLOSEdiv($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'dl' => $this->parseHTMLTagCLOSEdl($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'figure' => $this->parseHTMLTagCLOSEfigure($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'figcaption' => $this->parseHTMLTagCLOSEfigcaption($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'dt' => $this->parseHTMLTagCLOSEdt($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'em' => $this->parseHTMLTagCLOSEem($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'font' => $this->parseHTMLTagCLOSEfont($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'form' => $this->parseHTMLTagCLOSEform($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h1' => $this->parseHTMLTagCLOSEh1($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h2' => $this->parseHTMLTagCLOSEh2($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h3' => $this->parseHTMLTagCLOSEh3($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h4' => $this->parseHTMLTagCLOSEh4($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h5' => $this->parseHTMLTagCLOSEh5($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'h6' => $this->parseHTMLTagCLOSEh6($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'hr' => $this->parseHTMLTagCLOSEhr($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'i' => $this->parseHTMLTagCLOSEi($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'img' => $this->parseHTMLTagCLOSEimg($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'input' => $this->parseHTMLTagCLOSEinput($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'label' => $this->parseHTMLTagCLOSElabel($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'li' => $this->parseHTMLTagCLOSEli($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'marker' => $this->parseHTMLTagCLOSEmarker($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'ol' => $this->parseHTMLTagCLOSEol($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'optgroup' => $this->parseHTMLTagCLOSEoptgroup($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'option' => $this->parseHTMLTagCLOSEoption($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'output' => $this->parseHTMLTagCLOSEoutput($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'p' => $this->parseHTMLTagCLOSEp($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'code' => $this->parseHTMLTagCLOSEcode($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'pre' => $this->parseHTMLTagCLOSEpre($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        's' => $this->parseHTMLTagCLOSEs($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'select' => $this->parseHTMLTagCLOSEselect($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'small' => $this->parseHTMLTagCLOSEsmall($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'span' => $this->parseHTMLTagCLOSEspan($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'strike' => $this->parseHTMLTagCLOSEstrike($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'strong' => $this->parseHTMLTagCLOSEstrong($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'sub' => $this->parseHTMLTagCLOSEsub($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'sup' => $this->parseHTMLTagCLOSEsup($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'table' => $this->parseHTMLTagCLOSEtable($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tablehead' => $this->parseHTMLTagCLOSEtablehead($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tcpdf' => $this->parseHTMLTagCLOSEtcpdf($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'td' => $this->parseHTMLTagCLOSEtd($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'textarea' => $this->parseHTMLTagCLOSEtextarea($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tfoot' => $this->parseHTMLTagCLOSEtfoot($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'th' => $this->parseHTMLTagCLOSEth($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'thead' => $this->parseHTMLTagCLOSEthead($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tr' => $this->parseHTMLTagCLOSEtr($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'tt' => $this->parseHTMLTagCLOSEtt($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'u' => $this->parseHTMLTagCLOSEu($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        'ul' => $this->parseHTMLTagCLOSEul($hrc, $key, $tpx, $tpy, $tpw, $tph),
                        default => '',
                    };
                    $this->flushHTMLPageOutput($hrc, $appendFragment);
                    if (!$this->captureHTMLFragment($hrc, $fragment)) {
                        $appendFragment($fragment);
                    }

                    $this->closeHTMLLangStructElem($elm['parent']);

                    if (isset($elm['attribute']['pagebreakafter']) && $elm['attribute']['pagebreakafter'] !== '') {
                        $this->breakHTMLPageWithOpenBlocks(
                            $hrc,
                            $tpx,
                            $tpy,
                            $tpw,
                            $appendFragment,
                            \is_string($elm['attribute']['pagebreakafter'])
                                ? $elm['attribute']['pagebreakafter']
                                : 'true',
                        );
                    }
                }
            } else { // Text Content
                // The RTL inter-fragment engine was already offered this node at the
                // top of the loop; reaching here means it declined, so render the text
                // fragment through the forward-cursor path.
                $hrc['currentkey'] = $key;
                $fragment = $this->parseHTMLText($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
                if (!$this->captureHTMLFragment($hrc, $fragment)) {
                    $appendFragment($fragment);
                }
            }

            ++$key;
        }

        if ($this->hasActiveHTMLFloatRow($hrc, $tpy)) {
            $this->flushHTMLFloatRow($hrc, $tpx, $tpy, $tpw);
        }

        // close the language elements of unclosed tags
        while ($this->htmlLangStructKeys !== []) {
            \array_pop($this->htmlLangStructKeys);
            $this->endStructElem();
        }

        $this->htmlLangStructKeys = $prevLangStructKeys;
    }

    /**
     * Returns the language declared by the element (lang or xml:lang attribute), or null.
     * An empty or valueless attribute, which declares an unknown language, returns 'und'.
     *
     * @param THTMLAttrib $elm DOM element.
     */
    protected function getHTMLOwnLang(array $elm): ?string
    {
        $lang = $elm['attribute']['lang'] ?? $elm['attribute']['xml:lang'] ?? null;
        if (!\is_string($lang)) {
            return null;
        }

        $lang = \trim($lang);

        // a valueless attribute is parsed as 'true'
        return $lang === '' || $lang === 'true' ? 'und' : $lang;
    }

    /**
     * Returns the language declared by the element or by its closest ancestor that
     * declares one, or null when none does.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function getHTMLDeclaredLang(array $dom, int $key): ?string
    {
        $current = $key;
        while (($node = $this->getHTMLDOMNode($dom, $current)) !== null) {
            $lang = $this->getHTMLOwnLang($node);
            if ($lang !== null) {
                return $lang;
            }

            $parent = $node['parent'];
            if ($parent === $current) {
                break;
            }

            $current = $parent;
        }

        return null;
    }

    /**
     * Returns the language to set on the structure element opened for an element:
     * its declared language when it differs from the language in effect, or null.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function getHTMLStructLang(array $dom, int $key): ?string
    {
        if (!$this->isTaggedMode()) {
            return null;
        }

        $lang = $this->getHTMLDeclaredLang($dom, $key);
        if ($lang === null || \strcasecmp($lang, $this->getPdfUaLangInEffect()) === 0) {
            return null;
        }

        return $lang;
    }

    /**
     * Open a Span (inline) or Div (block) structure element for an element without a
     * structure role of its own that declares a language different from the one in effect.
     *
     * @param array<int, THTMLDOMNode> $dom
     */
    protected function openHTMLLangStructElem(array $dom, int $key): void
    {
        $elm = $this->getHTMLDOMNode($dom, $key);
        if (
            $elm === null
            || !$this->isTaggedMode()
            || $this->getHTMLStructRole($elm) !== ''
            || \in_array($elm['value'], self::HTML_LANG_OWN_STRUCT_TAGS, true)
        ) {
            return;
        }

        $lang = $this->getHTMLOwnLang($elm);
        if ($lang === null || \strcasecmp($lang, $this->getPdfUaLangInEffect()) === 0) {
            return;
        }

        $this->beginStructElem($elm['block'] ? 'Div' : 'Span', $this->page->getPageId(), null, [], false, $lang);
        $this->htmlLangStructKeys[] = $key;
    }

    /**
     * Close the language structure element opened for the element with the given DOM key.
     */
    protected function closeHTMLLangStructElem(int $openkey): void
    {
        if ($this->htmlLangStructKeys === [] || \end($this->htmlLangStructKeys) !== $openkey) {
            return;
        }

        \array_pop($this->htmlLangStructKeys);
        $this->endStructElem();
    }

    /**
     * Returns the PDF code for the border and background box of an HTML cell.
     *
     * Shared by getHTMLCell() and addHTMLCell(): both derive the same box height
     * fallback when no explicit height is given and use the same point
     * conversions.
     *
     * @param float     $posx        Abscissa of upper-left corner.
     * @param float     $posy        Ordinate of upper-left corner.
     * @param float     $cellwidth   Cell width.
     * @param float     $height      Explicit cell height, or <= 0 to derive it.
     * @param float     $tpy         Current vertical pen position after rendering.
     * @param float     $contenty    Top ordinate of the content area.
     * @param float     $offseth     Vertical content offset (padding/border).
     * @param array<int|string, StyleDataOpt> $graphStyles Normalized cell border styles.
     * @param TCellDef  $cellctx     Cell parameters for padding, margin etc.
     *
     * @return string
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function buildHTMLCellBorderBox(
        float $posx,
        float $posy,
        float $cellwidth,
        float $height,
        float $tpy,
        float $contenty,
        float $offseth,
        array $graphStyles,
        array $cellctx,
    ): string {
        $boxheight = $height;
        if ($boxheight <= 0) {
            $curfont = $this->font->getCurrentFont();
            $fontHeight = $curfont['height'];
            $lineh = $this->toUnit($fontHeight);
            $boxheight = \max($lineh, $tpy - $contenty + $lineh + $offseth);
        }

        return $this->drawCell(
            $this->toPoints($posx),
            $this->toYPoints($posy),
            $this->toPoints($cellwidth),
            $this->toPoints($boxheight),
            $graphStyles,
            $cellctx,
        );
    }

    /**
     * Records the bottom of the HTML block just rendered: the cursor, the pending
     * inline line, the bottom padding and margin, and at least the explicit height
     * when the block ends on its first page.
     *
     * @param THTMLRenderContext $hrc     HTML render context.
     * @param TCellDef           $cellctx Cell parameters for padding, margin etc.
     *
     * @throws \Com\Tecnick\Pdf\Page\Exception
     */
    protected function setHTMLCellEnd(
        array &$hrc,
        float $tpx,
        float $tpy,
        array $cellctx,
        float $posy,
        float $height,
        int $startpid,
    ): void {
        $endy = $tpy;
        if ($tpx > ($hrc['cellctx']['originx'] + self::WIDTH_TOLERANCE)) {
            $endy += \max(0.0, $hrc['cellctx']['lineadvance']);
        }

        $endy += $this->toUnit($cellctx['margin']['B'] + $cellctx['padding']['B']);
        $endpid = (int) $this->page->getPageId();
        if ($height > 0.0 && $endpid === $startpid) {
            $endy = \max($endy, $posy + $height);
        }

        $this->htmlCellEnd = ['page' => $endpid, 'y' => $endy];
    }

    /**
     * Returns the page and the ordinate (user units) of the bottom of the last block
     * rendered by getHTMLCell() or addHTMLCell(). A following block placed at this
     * ordinate on this page starts right below it. The page is -1 before the first call.
     *
     * @return array{page: int, y: float}
     */
    public function getLastHTMLCellEnd(): array
    {
        return $this->htmlCellEnd;
    }

    /**
     * Returns the PDF code to render an HTML block inside a rectangular cell.
     * The content is laid out on the current page: content taller than the
     * remaining region continues below it. Use addHTMLCell() for content that
     * continues on the following pages.
     *
     * @param string      $html        HTML code to be processed.
     * @param float       $posx        Abscissa of upper-left corner.
     * @param float       $posy        Ordinate of upper-left corner.
     * @param float       $width       Width.
     * @param float       $height      Height.
     * @param ?TCellDef   $cell        Optional to overwrite cell parameters for padding, margin etc.
     *                                 The margin and padding values are in points.
     * @param array<int|string, BorderStyle> $styles Cell border styles (see: getCurrentStyleArray).
     *
     * @return string
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    public function getHTMLCell(
        string $html,
        float $posx = 0,
        float $posy = 0,
        float $width = 0,
        float $height = 0,
        ?array $cell = null,
        array $styles = [],
    ): string {
        $out = '';
        $savedAlphaState = $this->htmlTranslucentAlphaEmitted;
        $this->htmlTranslucentAlphaEmitted = false;
        $callerfont = $this->captureHTMLCallerFontState();
        $this->htmlLeadWordSeparator = false;
        $this->htmlWordBreakWritten = false;

        $dom = $this->getHTMLDOM($html);

        $hrc = $this->newHTMLRenderContext($dom);

        $drawcell = $styles !== [];
        $graphStyles = $this->normalizeHTMLGraphStyleMap($styles);
        $cellctx = $this->adjustMinCellPadding($graphStyles, $cell);

        $cbox = $this->getHTMLCellContentBox($posx, $posy, $width, $height, $cellctx);
        $cellwidth = $cbox['cellwidth'];
        $offseth = $cbox['offseth'];
        $contentx = $cbox['contentx'];
        $contenty = $cbox['contenty'];
        $contentw = $cbox['contentw'];
        $contenth = $cbox['contenth'];

        $tpx = $contentx;
        $tpy = $contenty;
        $tpw = $contentw;
        $tph = $contenth;

        $startpid = (int) $this->page->getPageId();
        $this->initHTMLCellContext($hrc, $contentx, $contenty, $contentw, $contenth);
        $savedSinglePage = $this->htmlSinglePage;
        $this->htmlSinglePage = true;
        try {
            $this->renderHTMLCellFragments($hrc, $tpx, $tpy, $tpw, $tph, static function (string $fragment) use (
                &$out,
            ): void {
                $out .= $fragment;
            });
        } finally {
            $this->htmlSinglePage = $savedSinglePage;
        }
        $this->setHTMLCellEnd($hrc, $tpx, $tpy, $cellctx, $posy, $height, $startpid);

        if ($drawcell) {
            $out =
                $this->buildHTMLCellBorderBox(
                    $posx,
                    $posy,
                    $cellwidth,
                    $height,
                    $tpy,
                    $contenty,
                    $offseth,
                    $graphStyles,
                    $cellctx,
                ) . $out;
        }

        $this->clearHTMLCellContext($hrc);
        $out .= $this->restoreHTMLCallerFontState($callerfont);

        if ($this->htmlTranslucentAlphaEmitted && $this->isTransparencyAllowed()) {
            // Restore an opaque alpha so the translucency used inside this cell
            // does not leak into operations appended after the returned string
            // (e.g. raw graph primitives that do not reset alpha themselves).
            $out .= $this->graph->getAlpha(1.0, 'Normal', 1.0);
        }

        $this->htmlTranslucentAlphaEmitted = $savedAlphaState;

        return $out;
    }

    /**
     * Adds an HTML block inside a rectangular cell.
     * Accounts for automatic page and region breaks while appending
     * page-specific content directly to each affected page stream.
     *
     * @param string      $html        HTML code to be processed.
     * @param float       $posx        Abscissa of upper-left corner.
     * @param float       $posy        Ordinate of upper-left corner.
     * @param float       $width       Width.
     * @param float       $height      Height.
     * @param ?TCellDef   $cell        Optional to overwrite cell parameters for padding, margin etc.
     *                                 The margin and padding values are in points.
     * @param array<int|string, BorderStyle> $styles Cell border styles (see: getCurrentStyleArray).
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    public function addHTMLCell(
        string $html,
        float $posx = 0,
        float $posy = 0,
        float $width = 0,
        float $height = 0,
        ?array $cell = null,
        array $styles = [],
    ): void {
        $savedAlphaState = $this->htmlTranslucentAlphaEmitted;
        $this->htmlTranslucentAlphaEmitted = false;
        $callerfont = $this->captureHTMLCallerFontState();
        $this->htmlLeadWordSeparator = false;
        $this->htmlWordBreakWritten = false;
        $dom = $this->getHTMLDOM($html);
        $hrc = $this->newHTMLRenderContext($dom);
        $outbypage = [];
        $startpid = $this->page->getPageId();

        $appendFragment = function (string $fragment) use (&$outbypage): void {
            if ($fragment === '') {
                return;
            }

            $pid = (int) $this->page->getPageId();
            // The closure appends to the same page bucket on every call, so the
            // accumulated value must be preserved.
            $outbypage[$pid] = ($outbypage[$pid] ?? '') . $fragment;
        };

        $drawcell = $styles !== [];
        $graphStyles = $this->normalizeHTMLGraphStyleMap($styles);
        $cellctx = $this->adjustMinCellPadding($graphStyles, $cell);

        $cbox = $this->getHTMLCellContentBox($posx, $posy, $width, $height, $cellctx);
        $cellwidth = $cbox['cellwidth'];
        $offseth = $cbox['offseth'];
        $contentx = $cbox['contentx'];
        $contenty = $cbox['contenty'];
        $contentw = $cbox['contentw'];
        $contenth = $cbox['contenth'];

        $tpx = $contentx;
        $tpy = $contenty;
        $tpw = $contentw;
        $tph = $contenth;

        $this->initHTMLCellContext($hrc, $contentx, $contenty, $contentw, $contenth);
        $this->renderHTMLCellFragments($hrc, $tpx, $tpy, $tpw, $tph, $appendFragment);
        $this->setHTMLCellEnd($hrc, $tpx, $tpy, $cellctx, $posy, $height, $startpid);

        $multipage = \count($outbypage) > 1;
        if ($drawcell && !($multipage && $height <= 0)) {
            $cellout = $this->buildHTMLCellBorderBox(
                $posx,
                $posy,
                $cellwidth,
                $height,
                $tpy,
                $contenty,
                $offseth,
                $graphStyles,
                $cellctx,
            );

            $outbypage[$startpid] = $cellout . ($outbypage[$startpid] ?? '');
        }

        $this->clearHTMLCellContext($hrc);
        $restorefontout = $this->restoreHTMLCallerFontState($callerfont);
        if ($restorefontout !== '') {
            $endpid = $this->page->getPageId();
            $outbypage[$endpid] = ($outbypage[$endpid] ?? '') . $restorefontout;
        }

        if ($this->htmlTranslucentAlphaEmitted && $this->isTransparencyAllowed()) {
            // A translucent (alpha < 1) state was used while rendering this cell.
            // Restore an opaque alpha on the current page so the transparency
            // does not leak into subsequent operations whose output is appended
            // after this cell (e.g. raw graph primitives that do not reset alpha).
            $endpid = $this->page->getPageId();
            $outbypage[$endpid] = ($outbypage[$endpid] ?? '') . $this->graph->getAlpha(1.0, 'Normal', 1.0);
        }

        $this->htmlTranslucentAlphaEmitted = $savedAlphaState;

        foreach ($outbypage as $pid => $pageout) {
            $this->page->addContent($pageout, (int) $pid);
        }
    }

    /**
     * Handle a pre-line/pre-like whitespace fragment that contains an explicit
     * newline: render the part before the first "\n", advance the cursor to the
     * next line, then render the remainder. Returns the produced PDF code, or
     * null when the fragment needs no newline handling and normal text flow
     * should continue.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param-out THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     * @param string $text Normalized fragment text.
     * @param float $tpx Abscissa of upper-left corner.
     * @param float $tpy Ordinate of upper-left corner.
     * @param float $tpw Width.
     * @param float $tph Height.
     * @param ?callable(string):void $appendFragment Optional sink used to emit
     *        the partial flush of any open block-level buffers onto the current
     *        page right before a region/page break.
     *
     * @return ?string PDF code when handled, or null to continue normal flow.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function splitHTMLTextPreLineNewline(
        array &$hrc,
        int $key,
        string $text,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): ?string {
        if (
            $this->getHTMLWhiteSpaceMode($hrc, $key) !== 'pre-line'
            && !$this->isHTMLPreLikeWhiteSpaceMode($hrc, $key)
        ) {
            return null;
        }

        if (!\str_contains($text, "\n")) {
            return null;
        }

        $storedElm = $hrc['dom'][$key] ?? null;
        $origElm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($storedElm === null || $origElm === null) {
            return '';
        }

        $splitPos = \strpos($text, "\n");
        if ($splitPos === false) {
            return null;
        }

        $head = \substr($text, 0, $splitPos);
        $tail = \substr($text, $splitPos + 1);

        $headOut = '';
        if ($head !== '') {
            $headHrc = $hrc;
            $headElm = $origElm;
            $headElm['value'] = $head;
            $headHrc['dom'][$key] = $headElm;
            // The removed newline is a word break at the end of the head.
            $prevTrailWordSeparator = $this->htmlTrailWordSeparator;
            $this->htmlTrailWordSeparator = true;
            try {
                $headOut = $this->parseHTMLText($headHrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
            } finally {
                $this->htmlTrailWordSeparator = $prevTrailWordSeparator;
            }
            $hrc = $headHrc;
        }

        $linebottom = $hrc['cellctx']['linebottom'] > 0 ? $hrc['cellctx']['linebottom'] : 0.0;
        $tpy = \max($tpy + $this->getCurrentHTMLLineAdvance($hrc, $key), $linebottom);
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);

        $tailOut = '';
        if ($tail !== '') {
            $tailHrc = $hrc;
            $tailElm = $origElm;
            $tailElm['value'] = $tail;
            $tailHrc['dom'][$key] = $tailElm;
            $tailOut = $this->parseHTMLText($tailHrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
            $hrc = $tailHrc;
        }

        $hrc['dom'][$key] = $storedElm;
        return $headOut . $tailOut;
    }

    /**
     * Lay out a text as the vertical fit probe does.
     *
     * @param string $text Text to lay out.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param float $width Available line width.
     * @param float $offset First line offset.
     * @param int $fitLines Number of head lines.
     *
     * @return array{lines: int, cut: int, shy: bool} Number of lines, and the head
     *         cut after $fitLines lines (see getHTMLVerticalFitHeadCut()).
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function probeHTMLVerticalFitText(
        string $text,
        string $forcedir,
        float $width,
        float $offset,
        int $fitLines,
    ): array {
        $ordarr = [];
        $dim = $this->getHTMLDefaultTextDims();
        $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);
        $lines = $this->splitLines($ordarr, $dim, $this->toPoints($width), $this->toPoints(\min($offset, $width)));
        $numlines = \count($lines);
        $lastFitLine = $lines[\min($fitLines, $numlines) - 1] ?? null;
        if ($numlines <= $fitLines || !\is_array($lastFitLine)) {
            return ['lines' => $numlines, 'cut' => \mb_strlen($text), 'shy' => false];
        }

        $headCut = $this->getHTMLVerticalFitHeadCut(
            $text,
            $ordarr,
            (int) $lastFitLine['pos'],
            (int) $lastFitLine['chars'],
        );

        return ['lines' => $numlines, 'cut' => $headCut['cut'], 'shy' => $headCut['shy']];
    }

    /**
     * Return the source length of the head lines of a laid out text.
     *
     * @param string          $text      Source text.
     * @param array<int, int> $ordarr    Code points returned by prepareHTMLText() for $text.
     * @param int             $linePos   Position of the last head line in $ordarr.
     * @param int             $lineChars Number of code points of the last head line.
     *
     * @return array{cut: int, shy: bool} Number of leading characters of $text in
     *         the head, and whether the head ends at a SOFT HYPHEN.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLVerticalFitHeadCut(string $text, array $ordarr, int $linePos, int $lineChars): array
    {
        $headLen = $linePos + $lineChars;

        return [
            'cut' => $this->getHTMLProbeTextOffset($text, $ordarr, 0, $headLen),
            'shy' => ($ordarr[$headLen - 1] ?? 0) === UnicodeConstant::SOFT_HYPHEN,
        ];
    }

    /**
     * Return the length in the source text of a head slice of prepared code points.
     *
     * prepareHTMLText() can insert ZERO WIDTH SPACE (automatic break points) and
     * SOFT HYPHEN (hyphenation) code points, drop the code points the font has no
     * glyph for (see getLayoutOrdArr()), and the Arabic shaping can replace code
     * points. A slice that does not start at 0 is counted by length.
     *
     * @param string          $text   Source text.
     * @param array<int, int> $ordarr Code points returned by prepareHTMLText() for $text.
     * @param int             $start  Slice start in $ordarr.
     * @param int             $length Slice length.
     *
     * @return int Number of leading characters of $text covered by the slice.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLProbeTextOffset(string $text, array $ordarr, int $start, int $length): int
    {
        $srcarr = \array_values($this->uniconv->strToOrdArr($text));
        if (!$this->dropsUnmappedOrds()) {
            return $this->getHTMLProbeOrdArrOffset($srcarr, $ordarr, $start, $length);
        }

        // prepareHTMLText() dropped the code points the font has no glyph for:
        // count in the kept source code points, then map back to the source text.
        $keptsrc = [];
        $keptpos = [];
        foreach ($srcarr as $pos => $ord) {
            if ($this->isDroppedLayoutOrd($ord)) {
                continue;
            }

            $keptsrc[] = $ord;
            $keptpos[] = $pos;
        }

        $count = $this->getHTMLProbeOrdArrOffset($keptsrc, $ordarr, $start, $length);
        if ($count <= 0) {
            return 0;
        }

        // the dropped code points after the last covered one stay in the head
        return $keptpos[$count] ?? \count($srcarr);
    }

    /**
     * Return the number of source code points covered by a slice of prepared code
     * points (see getHTMLProbeTextOffset()).
     *
     * @param array<int, int> $srcarr Source code points.
     * @param array<int, int> $ordarr Prepared code points.
     * @param int             $start  Slice start in $ordarr.
     * @param int             $length Slice length.
     */
    protected function getHTMLProbeOrdArrOffset(array $srcarr, array $ordarr, int $start, int $length): int
    {
        $numsrc = \count($srcarr);
        $ordarr = \array_values($ordarr);
        $slice = \array_values(\array_slice($ordarr, $start, $length));

        if ($start === 0) {
            $src = $this->alignHTMLProbeOrdArr($srcarr, $slice);
            if ($src >= 0) {
                return $src;
            }
        }

        if (\count($ordarr) === $numsrc) {
            // Nothing inserted: the slice is a permutation of the source head.
            return \count($slice);
        }

        $src = 0;
        foreach ($slice as $ord) {
            if ($ord === UnicodeConstant::ZERO_WIDTH_SPACE || $ord === UnicodeConstant::SOFT_HYPHEN) {
                continue;
            }

            ++$src;
        }

        return $src;
    }

    /**
     * Match a prepared code point prefix against the source code points, skipping
     * inserted ZERO WIDTH SPACE and SOFT HYPHEN code points.
     *
     * @param array<int, int> $srcarr Source code points.
     * @param array<int, int> $prefix Prepared code point prefix.
     *
     * @return int Number of source code points matched, or -1 on a mismatch.
     */
    protected function alignHTMLProbeOrdArr(array $srcarr, array $prefix): int
    {
        $numsrc = \count($srcarr);
        $src = 0;
        foreach ($prefix as $ord) {
            if ($src < $numsrc && ($srcarr[$src] ?? -1) === $ord) {
                ++$src;
                continue;
            }

            if ($ord !== UnicodeConstant::ZERO_WIDTH_SPACE && $ord !== UnicodeConstant::SOFT_HYPHEN) {
                return -1;
            }
        }

        return $src;
    }

    /**
     * Multi-line vertical fit guard: when a wrappable fragment produces more
     * wrapped lines than fit in the remaining region height, only the lines that
     * fit are rendered, the page breaks, and the remainder is processed
     * recursively on the new page region. Returns the produced PDF code, or null
     * when the fragment fits and normal text flow continues.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param-out THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     * @param string $text Normalized fragment text.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param string $halign Horizontal alignment.
     * @param float $lineAdvance Current line advance.
     * @param THTMLAttrib $elm DOM element being rendered.
     * @param string $breakoutPrefix PDF code emitted by an earlier page break.
     * @param float $tpx Abscissa of upper-left corner.
     * @param float $tpy Ordinate of upper-left corner.
     * @param float $tpw Width.
     * @param float $tph Height.
     * @param ?callable(string):void $appendFragment Optional sink used to emit
     *        the partial flush of any open block-level buffers onto the current
     *        page right before a region/page break.
     *
     * @return ?string PDF code when handled, or null to continue normal flow.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function splitHTMLTextForVerticalFit(
        array &$hrc,
        int $key,
        string $text,
        string $forcedir,
        string $halign,
        float $lineAdvance,
        array $elm,
        string $breakoutPrefix,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): ?string {
        if (
            $this->htmlVerticalFitHead
            || ($hrc['tablestack'] !== [] || $hrc['bcellctx'] !== []) && !$this->isHTMLFragmentingCell($hrc)
            || $hrc['cellctx']['maxheight'] > 0.0
            || $lineAdvance <= 0.0
            || !$this->hasHTMLTextBreakOpportunity($hrc, $key, $text)
        ) {
            return null;
        }

        $remainingMV = $this->getHTMLRemainingHeight($hrc, $tpy);
        $maxFitLines = (int) \floor(($remainingMV + self::WIDTH_TOLERANCE) / $lineAdvance);
        if ($maxFitLines < 1) {
            $maxFitLines = 1;
        }

        $lineOffsetMV = $tpx - $hrc['cellctx']['originx'];
        if ($lineOffsetMV < 0.0) {
            $lineOffsetMV = 0.0;
        }

        $availableWidthMV = $hrc['cellctx']['maxwidth'] > 0 ? $hrc['cellctx']['maxwidth'] : $tpw;
        if ($availableWidthMV <= 0.0) {
            $availableWidthMV = $tpw;
        }

        if ($availableWidthMV <= 0.0) {
            return null;
        }

        $probeText = $text;
        $probeOrd = [];
        $probeDim = $this->getHTMLDefaultTextDims();
        $this->prepareHTMLText($probeText, $probeOrd, $probeDim, $forcedir);
        $probeLines = $this->splitLines(
            $probeOrd,
            $probeDim,
            $this->toPoints($availableWidthMV),
            $this->toPoints(\min($lineOffsetMV, $availableWidthMV)),
        );
        $probeCount = \count($probeLines);

        // A paragraph taller than the remaining region height is split when
        // there is room above it in this region (a mid-region break) or when the
        // page offers a further region to flow into: the lines that fit render
        // in this band and the rest break into the next one.
        $atRegionTopMV = $tpy <= ($this->getHTMLFlowTop($hrc) + self::WIDTH_TOLERANCE);
        $canSplitAtTopMV = $atRegionTopMV && $this->htmlCanAdvanceRegion();
        if ($probeCount <= $maxFitLines || $atRegionTopMV && !$canSplitAtTopMV) {
            return null;
        }

        $fitLines = $maxFitLines;

        // Orphan/widow control applies only to a mid-region break, where the
        // lines above the paragraph give room to trade. At a region top, as many
        // lines as fit are rendered and the rest flow on.
        if (!$atRegionTopMV) {
            $orphans = \max(1, (int) $elm['orphans']);
            $widows = \max(1, (int) $elm['widows']);
            $tailLines = $probeCount - $fitLines;
            if ($tailLines > 0 && $tailLines < $widows) {
                $fitLines = \max(0, $probeCount - $widows);
            }

            if ($fitLines < $orphans) {
                if ($hrc['blockbuf'] !== [] && $appendFragment !== null) {
                    $flush = $this->flushOpenBlockBuffers($hrc, $tpy);
                    if ($flush !== '') {
                        $appendFragment($flush);
                    }
                }

                $oldpid = (int) $this->page->getPageId();
                $oldregion = (int) $this->page->getPage()['currentRegion'];
                $oldtpy = $tpy;
                $forceH = $this->getHTMLRemainingHeight($hrc, $tpy) + $lineAdvance + 1.0;
                $brk = $this->breakHTMLIfNeeded($hrc, $forceH, $tpx, $tpy, $tpw, $tph);

                if ($hrc['blockbuf'] !== []) {
                    $this->rebaseHTMLBlockBuffers($hrc, $tpy);
                }

                if ($hrc['tablestack'] !== []) {
                    $this->resetHTMLTableStackOnPageBreak($hrc, $tpy);
                }

                if (
                    (int) $this->page->getPageId() !== $oldpid
                    || (int) $this->page->getPage()['currentRegion'] !== $oldregion
                    || \abs($tpy - $oldtpy) > self::WIDTH_TOLERANCE
                ) {
                    return $breakoutPrefix
                    . $brk
                    . $this->parseHTMLText($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
                }

                // The break did not move the paragraph: the lines that fit stay here.
                $breakoutPrefix .= $brk;
                $fitLines = $maxFitLines;
            }
        }

        $lastFitLine = $probeLines[$fitLines - 1] ?? null;
        if (!\is_array($lastFitLine)) {
            return null;
        }

        $headCut = $this->getHTMLVerticalFitHeadCut(
            $probeText,
            $probeOrd,
            (int) $lastFitLine['pos'],
            (int) $lastFitLine['chars'],
        );
        $probeLen = \mb_strlen($probeText);
        if ($headCut['cut'] <= 0 || $headCut['cut'] >= $probeLen) {
            return null;
        }

        // The head prepared alone (base direction, shaping) can wrap into more
        // lines than in the whole paragraph: shorten it until it fits the
        // available lines.
        for ($iter = 0; $iter < 8; ++$iter) {
            $headProbe = $this->probeHTMLVerticalFitText(
                \mb_substr($probeText, 0, $headCut['cut']),
                $forcedir,
                $availableWidthMV,
                $lineOffsetMV,
                $fitLines,
            );
            if ($headProbe['lines'] <= $fitLines) {
                break;
            }

            if ($headProbe['cut'] <= 0 || $headProbe['cut'] >= $headCut['cut']) {
                return null;
            }

            $headCut = ['cut' => $headProbe['cut'], 'shy' => $headProbe['shy']];
        }

        $cut = $headCut['cut'];
        $head = \mb_substr($probeText, 0, $cut);
        $tail = \mb_substr($probeText, $cut);
        $softHyphen = $this->uniconv->chr(UnicodeConstant::SOFT_HYPHEN);
        if ($headCut['shy'] && !\str_ends_with($head, $softHyphen)) {
            // The head ends at a hyphenation point: keep the hyphen visible.
            $head .= $softHyphen;
        }
        $headSeparator = false;
        if (!$this->isHTMLPreLikeWhiteSpaceMode($hrc, $key)) {
            $trimmedTail = \ltrim($tail);
            $headSeparator = $trimmedTail !== $tail;
            $tail = $trimmedTail;
        }

        if ($head === '' || $tail === '') {
            return null;
        }

        $storedElm = $hrc['dom'][$key] ?? null;
        $origElm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($storedElm === null || $origElm === null) {
            return '';
        }

        $headElm = $origElm;
        $headElm['value'] = $head;
        $hrc['dom'][$key] = $headElm;
        // The paragraph continues in the tail, so the head's last
        // visual line must be justified (not treated as a ragged
        // paragraph end) to match a continuously flowed cell.
        $prevJustifyContinuation = $this->htmlJustifyContinuationLine;
        $this->htmlJustifyContinuationLine = $halign === 'J';
        // The head's value is a pre-cut slice of this single node, so the forward
        // run scan cannot see where the node ends. Measure each head line's ascent
        // from its own font only; a taller sibling that lands on a line raises
        // that line through its own render.
        $prevNoLookahead = $hrc['cellctx']['lineascentnolookahead'];
        $hrc['cellctx']['lineascentnolookahead'] = true;
        $prevVerticalFitHead = $this->htmlVerticalFitHead;
        $this->htmlVerticalFitHead = true;
        $prevTrailWordSeparator = $this->htmlTrailWordSeparator;
        $this->htmlTrailWordSeparator = $headSeparator;
        try {
            $headOut = $this->parseHTMLText($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
        } finally {
            $this->htmlVerticalFitHead = $prevVerticalFitHead;
            $this->htmlTrailWordSeparator = $prevTrailWordSeparator;
            $hrc['cellctx']['lineascentnolookahead'] = $prevNoLookahead;
            $this->htmlJustifyContinuationLine = $prevJustifyContinuation;
        }

        // The head's final line stays open (the cursor remains on it so a
        // following inline fragment can continue it), so tpy is not advanced past
        // it. Drop tpy to the rendered line bottom so breakHTMLIfNeeded() sees the
        // band as consumed and moves the tail to the next region.
        $headBottom = $hrc['cellctx']['linebottom'];
        if ($headBottom > ($tpy + self::WIDTH_TOLERANCE)) {
            $tpy = $headBottom;
        }

        // The head belongs to the current page and is dispatched before the page
        // break through the same routing the caller applies to fragments:
        // table-cell capture, block-level buffer, or direct page append.
        $headDispatch = $breakoutPrefix . $headOut;
        if ($headDispatch !== '' && !$this->captureHTMLFragment($hrc, $headDispatch) && $appendFragment !== null) {
            $appendFragment($headDispatch);
        }

        if ($hrc['blockbuf'] !== [] && $appendFragment !== null) {
            $flush = $this->flushOpenBlockBuffers($hrc, $tpy);
            if ($flush !== '') {
                $appendFragment($flush);
            }
        }

        $forceH = $this->getHTMLRemainingHeight($hrc, $tpy) + $lineAdvance + 1.0;
        $brk = $this->breakHTMLIfNeeded($hrc, $forceH, $tpx, $tpy, $tpw, $tph);

        if ($hrc['blockbuf'] !== []) {
            $this->rebaseHTMLBlockBuffers($hrc, $tpy);
        }

        if ($hrc['tablestack'] !== []) {
            $this->resetHTMLTableStackOnPageBreak($hrc, $tpy);
        }

        $tailElm = $origElm;
        $tailElm['value'] = $tail;
        $hrc['dom'][$key] = $tailElm;
        $prevTextBaseDir = $this->htmlTextBaseDir;
        $this->htmlTextBaseDir = $this->getHTMLTextBaseDir($probeText, $forcedir);
        try {
            $tailOut = $this->parseHTMLText($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
        } finally {
            $this->htmlTextBaseDir = $prevTextBaseDir;
        }

        $hrc['dom'][$key] = $storedElm;

        // HEAD has already been dispatched above onto the
        // current (now previous) page; only return $brk and
        // $tailOut, which belong to the new page.
        return $brk . $tailOut;
    }

    /**
     * Resolve the inline background, padding, border and inline-block minimum
     * width that a text fragment inherits from a decorated inline (or inline
     * inline-block) parent element.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param THTMLAttrib $elm DOM element being rendered.
     *
     * @return array{
     *     bgcolor: string,
     *     padding: array{T: float, R: float, B: float, L: float},
     *     border: array<string, BorderStyle>,
     *     ibminw: float,
     *     inlineblock: bool
     * }
     */
    protected function resolveHTMLInlineDecoration(array &$hrc, array $elm): array
    {
        $decorBgcolor = '';
        $decorPadding = ['T' => 0.0, 'R' => 0.0, 'B' => 0.0, 'L' => 0.0];
        $decorBorder = [];
        $ibMinDecorW = 0.0;
        $isInlineBlockParent = false;
        $parentElm = $elm['tag'] ? null : $this->getHTMLDOMNode($hrc['dom'], $elm['parent']);
        if ($parentElm !== null) {
            if ($parentElm['tag'] && $parentElm['opening']) {
                $parentDisplay = \strtolower(\trim($parentElm['display']));
                $isInlineBlockParent = $parentDisplay === 'inline-block';

                $grandParentElm = $this->getHTMLDOMNode($hrc['dom'], $parentElm['parent']);

                $hasInlineDecoration = false;
                if ($parentElm['bgcolor'] !== '' && \is_string($parentElm['bgcolor'])) {
                    $hasInlineDecoration = true;
                }
                if ($parentElm['padding'] !== []) {
                    foreach (['T', 'R', 'B', 'L'] as $side) {
                        if (!(isset($parentElm['padding'][$side]) && $parentElm['padding'][$side] > 0.0)) {
                            continue;
                        }

                        $hasInlineDecoration = true;
                        break;
                    }
                }
                if ($parentElm['border'] !== []) {
                    $hasInlineDecoration = true;
                }

                $hasOwnBg =
                    $grandParentElm === null
                    || $grandParentElm['bgcolor'] === ''
                    || $grandParentElm['bgcolor'] !== $parentElm['bgcolor'];

                $hasOwnPadding = false;
                if ($parentElm['padding'] !== []) {
                    foreach (['T', 'R', 'B', 'L'] as $side) {
                        $parentPad = isset($parentElm['padding'][$side]) ? $parentElm['padding'][$side] : 0.0;
                        $grandPad = $grandParentElm !== null
                        && $grandParentElm['padding'] !== []
                        && isset($grandParentElm['padding'][$side])
                            ? $grandParentElm['padding'][$side]
                            : 0.0;

                        if ($parentPad > ($grandPad + self::WIDTH_TOLERANCE)) {
                            $hasOwnPadding = true;
                            break;
                        }
                    }
                }

                $hasOwnBorder = false;
                if ($parentElm['border'] !== []) {
                    $hasOwnBorder =
                        $grandParentElm === null
                        || $grandParentElm['border'] === []
                        || $grandParentElm['border'] !== $parentElm['border'];
                }

                // For pure inline elements, only apply decorations if they are not inherited
                if (
                    $parentDisplay === 'inline'
                    && $hasInlineDecoration
                    && ($hasOwnBg || $hasOwnPadding || $hasOwnBorder)
                ) {
                    if (\is_string($parentElm['bgcolor'])) {
                        $decorBgcolor = $parentElm['bgcolor'];
                    }
                    if ($parentElm['padding'] !== []) {
                        foreach ($parentElm['padding'] as $paddingSide => $paddingValue) {
                            if (!\in_array($paddingSide, ['T', 'R', 'B', 'L'], true)) {
                                continue;
                            }

                            $decorPadding[$paddingSide] = $paddingValue;
                        }
                    }
                    if ($hasOwnBorder && $parentElm['border'] !== []) {
                        $decorBorder = $parentElm['border'];
                    }
                }

                // Inline-block decoration for block-like parents is rendered by block open/close;
                // keep parseHTMLText decoration only for inline inline-block containers.
                $isInlineSpanParent = $parentElm['value'] !== '' && $parentElm['value'] === 'span';
                if ($isInlineBlockParent && $hasInlineDecoration && $isInlineSpanParent) {
                    if (\is_string($parentElm['bgcolor'])) {
                        $decorBgcolor = $parentElm['bgcolor'];
                    }
                    if ($parentElm['padding'] !== []) {
                        foreach ($parentElm['padding'] as $paddingSide => $paddingValue) {
                            if (!\in_array($paddingSide, ['T', 'R', 'B', 'L'], true)) {
                                continue;
                            }

                            $decorPadding[$paddingSide] = $paddingValue;
                        }
                    }
                    if ($parentElm['border'] !== [] && isset($parentElm['border']['LTRB'])) {
                        $decorBorder = $parentElm['border'];
                    }
                }

                if ($isInlineBlockParent && $parentElm['width'] > 0) {
                    $inlineWidth = $parentElm['width'];
                    if ($inlineWidth > 0.0) {
                        $borderLeft = 0.0;
                        $borderRight = 0.0;
                        if ($parentElm['border'] !== []) {
                            $bLTRB = $parentElm['border']['LTRB'] ?? null;
                            $bL = $parentElm['border']['L'] ?? null;
                            if ($bL !== null) {
                                $borderLeft = $bL['lineWidth'];
                            } elseif ($bLTRB !== null) {
                                $borderLeft = $bLTRB['lineWidth'];
                            }

                            $bR = $parentElm['border']['R'] ?? null;
                            if ($bR !== null) {
                                $borderRight = $bR['lineWidth'];
                            } elseif ($bLTRB !== null) {
                                $borderRight = $bLTRB['lineWidth'];
                            }
                        }

                        $ibMinDecorW =
                            $inlineWidth + $decorPadding['L'] + $decorPadding['R'] + $borderLeft + $borderRight;
                    }
                }
            }
        }

        return [
            'bgcolor' => $decorBgcolor,
            'padding' => $decorPadding,
            'border' => $decorBorder,
            'ibminw' => $ibMinDecorW,
            'inlineblock' => $isInlineBlockParent,
        ];
    }

    /**
     * Build the PDF code that paints the inline background rectangle(s) for a
     * decorated text fragment. A wrapped fragment is painted as up to three
     * segments (first partial line, full middle block, last partial line) while
     * a single-line or block-ancestor fragment is painted as one rectangle.
     * Returns an empty string when the fragment has no background to paint.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $currentkey Current DOM array key.
     * @param string $decorBgcolor Resolved background color.
     * @param float $decorRectW Decoration rectangle width.
     * @param float $decorRectH Decoration rectangle height.
     * @param array{x: float, y: float, w: float, h: float} $bbox Rendered text bounding box.
     * @param float $lineOffset Horizontal offset of the fragment on its line.
     * @param float $lineOriginX Line origin abscissa.
     * @param float $availableWidth Available line width.
     * @param float $effectiveWordSpacing Effective word spacing applied to the fragment.
     * @param string $text Rendered fragment text.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param float $renderWidth Render box width.
     * @param float $renderOffset First-line render offset.
     * @param bool $wrapped Whether the fragment wrapped onto multiple lines.
     * @param float $lineAdvance Current line advance.
     * @param float $renderStartX Render start abscissa.
     * @param float $renderStartY Render start ordinate.
     *
     * @return string PDF code, or an empty string when there is no background.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function buildHTMLInlineBackground(
        array &$hrc,
        int $currentkey,
        string $decorBgcolor,
        float $decorRectW,
        float $decorRectH,
        array $bbox,
        float $lineOffset,
        float $lineOriginX,
        float $availableWidth,
        float $effectiveWordSpacing,
        string $text,
        string $forcedir,
        float $renderWidth,
        float $renderOffset,
        bool $wrapped,
        float $lineAdvance,
        float $renderStartX,
        float $renderStartY,
    ): string {
        if ($decorBgcolor === '' || $decorRectW <= 0.0 || $decorRectH <= 0.0) {
            return '';
        }

        $background = '';
        $bgx = $bbox['x'];
        $bgw = $bbox['w'];
        $bgy = $bbox['y'];
        $bgh = $bbox['h'];
        $fillstyle = $this->getHTMLFillStyle($decorBgcolor);
        $hasBlockBgAncestor = $this->hasBlockLvBgAncestor($hrc, $currentkey);

        if ($hasBlockBgAncestor) {
            // Block-level backgrounds (for example td/div) are line-wide.
            // Draw them once at line start, otherwise later inline fragments
            // repaint over already-rendered text on the same line.
            if ($lineOffset > self::WIDTH_TOLERANCE) {
                $hasBlockBgAncestor = false;
            }
        }

        if ($hasBlockBgAncestor) {
            $bgx = $lineOriginX;
            $bgw = $availableWidth;
        }

        // A custom-justified inline run is rendered left-aligned with a Tw
        // word spacing that stretches it to fill the line, but bbox['w'] only
        // records the natural (unspaced) string width. Extend the fill by the
        // same amount the cursor advance adds below, so the background covers
        // the trailing glyphs of the justified line instead of stopping short.
        if (!$hasBlockBgAncestor && $effectiveWordSpacing > 0.0) {
            $bgFragmentSpaces = $this->getHTMLTextFirstLineSpaces(
                $text,
                $forcedir,
                \max(0.0, $renderWidth - $renderOffset),
            );
            if ($bgFragmentSpaces > 0) {
                $bgw += $effectiveWordSpacing * $bgFragmentSpaces;
            }
        }

        if ($wrapped && !$hasBlockBgAncestor) {
            $lineheight = \max($lineAdvance, self::WIDTH_TOLERANCE);
            $renderEndY = $bbox['y'] + $bbox['h'];
            $lineSpan = \max(0.0, $renderEndY - $renderStartY);
            $lineCount = \max(2, (int) \ceil(($lineSpan - self::WIDTH_TOLERANCE) / $lineheight));
            $firstWidth = \max(0.0, $renderWidth - $renderOffset);

            $segments = [];
            if ($firstWidth > 0.0 && $lineSpan > 0.0) {
                $segments[] = [
                    'x' => $renderStartX,
                    'y' => $renderStartY,
                    'w' => $firstWidth,
                    'h' => \min($lineheight, $lineSpan),
                ];
            }

            if ($lineCount > 2) {
                $middleH = ($lineCount - 2) * $lineheight;
                if ($middleH > 0.0 && $availableWidth > 0.0) {
                    $segments[] = [
                        'x' => $lineOriginX,
                        'y' => $renderStartY + $lineheight,
                        'w' => $availableWidth,
                        'h' => $middleH,
                    ];
                }
            }

            $lastY = \max($bbox['y'], $renderStartY + (($lineCount - 1) * $lineheight));
            $lastH = $renderEndY - $lastY;
            if ($lastH <= 0.0) {
                $lastY = $bbox['y'];
                $lastH = $bbox['h'];
            }
            if ($bbox['w'] > 0.0 && $lastH > 0.0) {
                $segments[] = [
                    'x' => $bbox['x'],
                    'y' => $lastY,
                    'w' => $bbox['w'],
                    'h' => $lastH,
                ];
            }

            $bgout = '';
            $graphFillStyle = $this->normalizeHTMLGraphStyleArray($fillstyle);
            $alphaCmd = $this->getHTMLFillAlphaCmd($fillstyle);
            foreach ($segments as $segment) {
                $segx = $segment['x'];
                $segy = $segment['y'];
                $segw = $segment['w'];
                $segh = $segment['h'];
                if ($segw <= 0.0 || $segh <= 0.0 || $segx < 0.0) {
                    continue;
                }

                $bgout .= $this->graph->getBasicRect($segx, $segy, $segw, $segh, 'f', $graphFillStyle);
            }

            if ($bgout !== '') {
                $background = $this->graph->getStartTransform() . $alphaCmd . $bgout . $this->graph->getStopTransform();
            }
        }

        if ($background === '' && $bgw > 0.0 && $bgx >= 0.0) {
            $graphFillStyle = $this->normalizeHTMLGraphStyleArray($fillstyle);
            $alphaCmd = $this->getHTMLFillAlphaCmd($fillstyle);
            $background =
                $this->graph->getStartTransform()
                . $alphaCmd
                . $this->graph->getBasicRect($bgx, $bgy, $bgw, $bgh, 'f', $graphFillStyle)
                . $this->graph->getStopTransform();
        }

        return $background;
    }

    /**
     * Build the PDF code that strokes the inline border rectangle for a
     * decorated text fragment, or an empty string when no border should be
     * drawn (no border style, zero-sized rectangle, or a block-level
     * background ancestor already painting the line).
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $currentkey Current DOM array key.
     * @param array<string, BorderStyle> $decorBorder Resolved border styles.
     * @param float $decorRectX Decoration rectangle abscissa.
     * @param float $decorRectY Decoration rectangle ordinate.
     * @param float $decorRectW Decoration rectangle width.
     * @param float $decorRectH Decoration rectangle height.
     * @param bool $isInlineBlockParent Whether the parent is an inline-block element.
     *
     * @return string PDF code, or an empty string when there is no border.
     */
    protected function buildHTMLInlineBorder(
        array &$hrc,
        int $currentkey,
        array $decorBorder,
        float $decorRectX,
        float $decorRectY,
        float $decorRectW,
        float $decorRectH,
        bool $isInlineBlockParent,
    ): string {
        if (!isset($decorBorder['LTRB']) || $decorRectW <= 0.0 || $decorRectH <= 0.0) {
            return '';
        }

        // For inline-block elements, always render the border (don't check for block ancestor bg)
        // For pure inline elements, check if block ancestor has same bgcolor
        if (!$isInlineBlockParent && $this->hasBlockLvBgAncestor($hrc, $currentkey)) {
            return '';
        }

        $graphDecorBorder = $this->normalizeHTMLGraphStyleArray($decorBorder['LTRB']);
        return (
            $this->graph->getStartTransform()
            . $this->graph->getBasicRect($decorRectX, $decorRectY, $decorRectW, $decorRectH, 'D', $graphDecorBorder)
            . $this->graph->getStopTransform()
        );
    }

    /**
     * Split a justified inline run that overflows the current line at its first
     * visual line break, rendering head and tail on separate lines so each line's
     * word spacing is computed for its own content. Returns the produced PDF
     * code, or null when no justified split applies.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param-out THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     * @param string $text Normalized fragment text.
     * @param string $halign Horizontal alignment.
     * @param bool $customJustify Whether the line uses custom word-spacing justification.
     * @param float $lineWordSpacing Word spacing that justifies the first line of the fragment.
     * @param float $fragmentWidth Natural width of the fragment.
     * @param float $remainingWidth Remaining width on the current line.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param string $breakoutPrefix PDF code emitted by an earlier page break.
     * @param float $tpx Abscissa of upper-left corner.
     * @param float $tpy Ordinate of upper-left corner.
     * @param float $tpw Width.
     * @param float $tph Height.
     * @param ?callable(string):void $appendFragment Optional block-buffer flush sink.
     *
     * @return ?string PDF code when handled, or null to continue normal flow.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function splitHTMLTextJustifyOverflow(
        array &$hrc,
        int $key,
        string $text,
        string $halign,
        bool $customJustify,
        float $lineWordSpacing,
        float $fragmentWidth,
        float $remainingWidth,
        string $forcedir,
        string $breakoutPrefix,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): ?string {
        if (
            $halign !== 'J'
            || !$customJustify
            || \trim($text) === ''
            || $fragmentWidth <= ($remainingWidth + self::WIDTH_TOLERANCE)
            || $this->getHTMLWhiteSpaceMode($hrc, $key) === 'nowrap'
            || $this->isHTMLPreLikeWhiteSpaceMode($hrc, $key)
            || !$this->hasHTMLTextBreakOpportunity($hrc, $key, $text)
        ) {
            return null;
        }

        $justifySplit = $this->splitHTMLJustifyFirstLine($text, $forcedir, $remainingWidth);
        if ($justifySplit === null) {
            return null;
        }

        $storedElm = $hrc['dom'][$key] ?? null;
        $origElm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($storedElm === null || $origElm === null) {
            return '';
        }

        $headElm = $origElm;
        $headElm['value'] = $justifySplit[0];
        $hrc['dom'][$key] = $headElm;
        // The head is a complete justified line of this single node; its temporary
        // one-line value would make the forward run scan misread the next sibling as
        // sharing this line. Measure the head's ascent from its own font only.
        $prevNoLookahead = $hrc['cellctx']['lineascentnolookahead'];
        $hrc['cellctx']['lineascentnolookahead'] = true;
        $prevHeadWordSpacing = $this->htmlJustifyHeadWordSpacing;
        $this->htmlJustifyHeadWordSpacing = $lineWordSpacing;
        $prevTrailWordSeparator = $this->htmlTrailWordSeparator;
        $this->htmlTrailWordSeparator = $justifySplit[2];
        try {
            $headOut = $this->parseHTMLText($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
        } finally {
            $this->htmlJustifyHeadWordSpacing = $prevHeadWordSpacing;
            $this->htmlTrailWordSeparator = $prevTrailWordSeparator;
            $hrc['cellctx']['lineascentnolookahead'] = $prevNoLookahead;
        }

        $linebottom = $hrc['cellctx']['linebottom'] > 0 ? $hrc['cellctx']['linebottom'] : 0.0;
        $tpy = \max($tpy + $this->getCurrentHTMLLineAdvance($hrc, $key), $linebottom);
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);

        $tailElm = $origElm;
        $tailElm['value'] = $justifySplit[1];
        $hrc['dom'][$key] = $tailElm;
        $prevTextBaseDir = $this->htmlTextBaseDir;
        $this->htmlTextBaseDir = $this->getHTMLTextBaseDir($text, $forcedir);
        try {
            $tailOut = $this->parseHTMLText($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
        } finally {
            $this->htmlTextBaseDir = $prevTextBaseDir;
        }

        $hrc['dom'][$key] = $storedElm;

        return $breakoutPrefix . $headOut . $tailOut;
    }

    /**
     * Break to the next region when the required height does not fit the
     * remaining region height and there is a region or page to advance to.
     * Open block buffers are flushed before the break and rebased after it.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param float $boxh Required height.
     * @param float $tpx Abscissa of upper-left corner.
     * @param float $tpy Ordinate of upper-left corner.
     * @param float $tpw Width.
     * @param float $tph Height.
     * @param ?callable(string):void $appendFragment Optional block-buffer flush sink.
     *
     * @return string Page-break PDF code, or an empty string when no break occurred.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function breakHTMLIfHeightDoesNotFit(
        array &$hrc,
        float $boxh,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): string {
        if ($boxh <= 0.0) {
            return '';
        }

        $region = $this->page->getRegion();
        $regiontop = $region['RY'];
        $remaining = $this->getHTMLRemainingHeight($hrc, $tpy);
        $willBreak = $boxh > ($remaining + self::WIDTH_TOLERANCE) && $tpy > ($regiontop + self::WIDTH_TOLERANCE);
        if (!$willBreak || !$this->htmlCanAdvanceRegion()) {
            return '';
        }

        if ($hrc['blockbuf'] !== [] && $appendFragment !== null) {
            $flush = $this->flushOpenBlockBuffers($hrc, $tpy);
            if ($flush !== '') {
                $appendFragment($flush);
            }
        }

        $breakout = $this->breakHTMLIfNeeded($hrc, $boxh, $tpx, $tpy, $tpw, $tph);

        $this->rebaseHTMLBlockBuffers($hrc, $tpy);

        return $breakout;
    }

    /**
     * Page/region overflow guard for plain inline text flow: when the next line
     * does not fit in the remaining region height, break to the next region and
     * re-anchor the line-local geometry. Skipped while a table cell is active
     * (table pagination has its own path) or when the cell has an explicit max
     * height. Open block-level buffers are flushed onto the current page before
     * the break and re-based to the new region top. Returns the page-break PDF
     * code, empty when no break occurred.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param-out THTMLRenderContext $hrc HTML render context.
     * @param float $lineAdvance Current line advance.
     * @param float $tpx Abscissa of upper-left corner.
     * @param float $tpy Ordinate of upper-left corner.
     * @param float $tpw Width.
     * @param float $tph Height.
     * @param float $lineOriginX Line origin abscissa (re-anchored on break).
     * @param float $lineOffset Fragment offset on the line (re-anchored on break).
     * @param float $availableWidth Available line width (re-anchored on break).
     * @param float $remainingWidth Remaining line width (re-anchored on break).
     * @param ?callable(string):void $appendFragment Optional block-buffer flush sink.
     *
     * @return string Page-break PDF code, or an empty string when no break occurred.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function breakHTMLTextBeforeLine(
        array &$hrc,
        float $lineAdvance,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        float &$lineOriginX,
        float &$lineOffset,
        float &$availableWidth,
        float &$remainingWidth,
        ?callable $appendFragment = null,
    ): string {
        if (
            ($hrc['tablestack'] !== [] || $hrc['bcellctx'] !== []) && !$this->isHTMLFragmentingCell($hrc)
            || $hrc['cellctx']['maxheight'] > 0.0
            || $lineAdvance <= 0.0
        ) {
            return '';
        }

        $remaining = $this->getHTMLRemainingHeight($hrc, $tpy);
        $willBreak =
            $lineAdvance > ($remaining + self::WIDTH_TOLERANCE)
            && $tpy > ($this->getHTMLFlowTop($hrc) + self::WIDTH_TOLERANCE)
            && $this->htmlCanAdvanceRegion();

        if ($willBreak && $hrc['blockbuf'] !== [] && $appendFragment !== null) {
            $flush = $this->flushOpenBlockBuffers($hrc, $tpy);
            if ($flush !== '') {
                $appendFragment($flush);
            }
        }

        $breakout = $this->breakHTMLIfNeeded($hrc, $lineAdvance, $tpx, $tpy, $tpw, $tph);

        if ($willBreak) {
            // The cursor moved to a new region: re-anchor the line-local
            // state captured above, or the fragment renders at the
            // previous region's X origin (visible with multi-column
            // regions, where the next region starts at a different X).
            $lineOriginX = $hrc['cellctx']['lineoriginx'];
            $lineOffset = \max(0.0, $tpx - $lineOriginX);
            $availableWidth = $hrc['cellctx']['maxwidth'] > 0 ? $hrc['cellctx']['maxwidth'] : $tpw;
            if ($hrc['cellctx']['maxwidth'] > 0) {
                $remainingWidth = \max(0.0, $tpw);
            } elseif ($tpw > 0) {
                $remainingWidth = $tpw;
            } else {
                $remainingWidth = $availableWidth;
            }
        }

        if ($willBreak && $hrc['blockbuf'] !== []) {
            $this->rebaseHTMLBlockBuffers($hrc, $tpy);
        }

        if ($willBreak && $hrc['tablestack'] !== []) {
            $this->resetHTMLTableStackOnPageBreak($hrc, $tpy);
        }

        return $breakout;
    }

    /**
     * When a continuation fragment's trailing collapsible whitespace is the sole
     * cause of overflow, it is stripped before the wrap check and rendering. The
     * fragment text and width are updated in place; the returned advance is the
     * stripped width, for the caller to move the cursor by.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     * @param string $text Fragment text (trimmed in place when stripped).
     * @param float $fragmentWidth Fragment width (reduced in place when stripped).
     * @param float $lineOffset Fragment offset on the current line.
     * @param float $remainingWidth Remaining width on the current line.
     *
     * @return float Width of the stripped trailing whitespace (0.0 when nothing stripped).
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function stripHTMLTrailingOverflowSpace(
        array &$hrc,
        int $key,
        string &$text,
        float &$fragmentWidth,
        float $lineOffset,
        float $remainingWidth,
    ): float {
        if (
            $lineOffset <= self::WIDTH_TOLERANCE
            || $this->isHTMLPreLikeWhiteSpaceMode($hrc, $key)
            || $fragmentWidth <= ($remainingWidth + self::WIDTH_TOLERANCE)
        ) {
            return 0.0;
        }

        $trailVisMatch = [];
        if (\preg_match('/\s+$/u', $text, $trailVisMatch) !== 1) {
            return 0.0;
        }

        $strippedText = \rtrim($text);
        if ($strippedText === '') {
            return 0.0;
        }

        $visibleWidth = $this->getStringWidth($strippedText);
        if ($visibleWidth > ($remainingWidth + self::WIDTH_TOLERANCE)) {
            return 0.0;
        }

        $trailSpaceAdvance = $fragmentWidth - $visibleWidth;
        $text = $strippedText;
        $fragmentWidth = $visibleWidth;
        return $trailSpaceAdvance;
    }

    /**
     * Resolve whether the current line uses custom word-spacing justification
     * and, if so, the per-space word spacing to apply. For a justified run that
     * starts a line, the greedy (zero word-spacing) line fill is measured and
     * the leftover space distributed over its spaces; the result is cached on
     * the cell context so continuation fragments reuse the same spacing.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param-out THTMLRenderContext $hrc HTML render context.
     * @param int $currentkey Current DOM array key.
     * @param string $halign Horizontal alignment.
     * @param float $fragmentWidth Natural width of the fragment.
     * @param float $lineOffset Fragment offset on the current line.
     * @param float $availableWidth Available line width.
     *
     * @return array{custom: bool, spacing: float}
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function resolveHTMLLineJustification(
        array &$hrc,
        int $currentkey,
        string $halign,
        float $fragmentWidth,
        float $lineOffset,
        float $availableWidth,
    ): array {
        $lineWordSpacing = 0.0;
        $customJustify = false;
        if ($halign === 'J') {
            $runWidth = $this->measureHTMLInlineRunWidth($hrc, $currentkey, $lineOffset);
            $hasFollowingInline = $runWidth > ($fragmentWidth + self::WIDTH_TOLERANCE);
            $hasLineWordSpacing = $hrc['cellctx']['linewordspacing'] > 0.0;
            $customJustify = $hasFollowingInline || $lineOffset > self::WIDTH_TOLERANCE && $hasLineWordSpacing;

            if ($customJustify) {
                if ($lineOffset <= self::WIDTH_TOLERANCE && $this->htmlJustifyHeadWordSpacing !== null) {
                    $lineWordSpacing = $this->htmlJustifyHeadWordSpacing;
                    $hrc['cellctx']['linewordspacing'] = $lineWordSpacing;
                } elseif ($lineOffset <= self::WIDTH_TOLERANCE) {
                    // Measure the greedy (zero word-spacing) fill of the line, then
                    // distribute the leftover over its spaces. The break point is taken
                    // at zero spacing on purpose: word spacing is derived to fill exactly
                    // that content to $availableWidth, so applying it never pushes a word
                    // off the line.
                    $lineMetrics = $this->measureHTMLInlineLineMetrics($hrc, $currentkey, $availableWidth);
                    if (
                        $lineMetrics['wrapped']
                        && (int) $lineMetrics['spaces'] > 0
                        && $lineMetrics['width'] < ($availableWidth - self::WIDTH_TOLERANCE)
                    ) {
                        $lineWordSpacing = ($availableWidth - $lineMetrics['width']) / (int) $lineMetrics['spaces'];
                    }

                    $hrc['cellctx']['linewordspacing'] = $lineWordSpacing;
                } else {
                    $lineWordSpacing = $hrc['cellctx']['linewordspacing'];
                }
            } else {
                $hrc['cellctx']['linewordspacing'] = 0.0;
            }
        }

        return ['custom' => $customJustify, 'spacing' => $lineWordSpacing];
    }

    /**
     * Returns the width (internal points) of the inline content that follows a
     * centered or right-aligned left-to-right text fragment on its last line, when the
     * fragment wraps over more than one line; 0 otherwise.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key      DOM key of the fragment.
     * @param string $text     Fragment text.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param string $align    Render alignment of the fragment.
     * @param float  $width    Render box width.
     * @param float  $offset   First line offset in the render box.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function getHTMLTextLastLineTrail(
        array &$hrc,
        int $key,
        string $text,
        string $forcedir,
        string $align,
        float $width,
        float $offset,
    ): float {
        if ($forcedir === 'R' || !\in_array($align, ['C', 'R', 'c', 'r'], true) || $width <= 0.0) {
            return 0.0;
        }

        $this->getHTMLFontMetric($hrc, $key);
        $ordarr = [];
        $dim = $this->getHTMLDefaultTextDims();
        $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);
        $lines = $this->splitLines($ordarr, $dim, $this->toPoints($width), $this->toPoints($offset));
        if (\count($lines) < 2) {
            return 0.0;
        }

        $last = $lines[\array_key_last($lines)] ?? null;
        if ($last === null || $last['septype'] === 'B') {
            return 0.0;
        }

        // A line break or a block boundary before the next text or image ends the line.
        $numel = \count($hrc['dom']);
        for ($next = $key + 1; $next < $numel; ++$next) {
            $node = $this->getHTMLDOMNode($hrc['dom'], $next);
            if ($node === null || !$node['tag'] || $node['value'] === 'img') {
                break;
            }

            if ($node['block'] || $node['value'] === 'br') {
                return 0.0;
            }
        }

        $lastWidth = $this->toUnit($last['totwidth']);
        $trail = $this->measureHTMLInlineLineMetrics($hrc, $key + 1, \max(0.0, $width - $lastWidth))['width'];

        return $this->toPoints($trail);
    }

    /**
     * Resolve the render geometry (origin, width, first-line offset, alignment
     * token and wrap-detection deferral) for a text fragment. Left/justified
     * runs render from the line origin; centered/right runs are positioned by
     * the measured line width when the whole run fits, and fall back to a
     * left-aligned continuation otherwise.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $currentkey Current DOM array key.
     * @param string $halign Horizontal alignment.
     * @param float $lineOriginX Line origin abscissa.
     * @param float $availableWidth Available line width.
     * @param float $lineOffset Fragment offset on the current line.
     * @param float $textIndentOffset CSS text-indent first-line offset.
     * @param bool $customJustify Whether the line uses custom word-spacing justification.
     * @param float $fragmentWidth Natural width of the fragment.
     * @param float $remainingWidth Remaining width on the current line.
     * @param float $curAscent Current font ascent.
     * @param float $lineascent Line ascent.
     * @param string $forcedir Forced text direction ('R' or '').
     *
     * @return array{posx: float, width: float, offset: float, align: string, defer: bool}
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function resolveHTMLTextRenderGeometry(
        array &$hrc,
        int $currentkey,
        string $halign,
        float $lineOriginX,
        float $availableWidth,
        float $lineOffset,
        float $textIndentOffset,
        bool $customJustify,
        float $fragmentWidth,
        float $remainingWidth,
        float $curAscent,
        float $lineascent,
        string $forcedir = '',
    ): array {
        $renderPosX = $lineOriginX;
        $renderWidth = $availableWidth;
        $renderOffset = $lineOffset + $textIndentOffset;
        $renderAlign = $halign;
        if ($customJustify) {
            $renderAlign = 'L';
        }
        $deferWrapDetection = false;
        if (($halign === 'C' || $halign === 'R') && $availableWidth > 0.0) {
            if ($lineOffset > self::WIDTH_TOLERANCE) {
                $renderPosX = $lineOriginX;
                $renderWidth = $availableWidth;
                $renderOffset = $lineOffset;
                // Keep the first continuation chunk adjacent to previous inline text,
                // while preserving center/right alignment on wrapped continuation lines.
                $renderAlign = $halign === 'R' ? 'r' : 'c';
            } elseif ($fragmentWidth <= ($remainingWidth + self::WIDTH_TOLERANCE)) {
                $lineMetrics = $this->measureHTMLInlineLineMetrics($hrc, $currentkey, $availableWidth);
                $lineWidth = $lineMetrics['width'];
                $runWidth = $this->measureHTMLInlineRunWidth($hrc, $currentkey, $lineOffset);
                $hasFollowingInline = $runWidth > ($fragmentWidth + self::WIDTH_TOLERANCE);
                $isLeadingSmall = ($curAscent + self::WIDTH_TOLERANCE) < $lineascent;
                // A line that wraps right after this fragment is complete: only a
                // measurement that stopped before the following inline content is not.
                $lineWidthCollapsed =
                    $hasFollowingInline
                    && !$lineMetrics['wrapped']
                    && $lineWidth <= ($fragmentWidth + self::WIDTH_TOLERANCE);
                $deferWrapDetection = $hasFollowingInline && $isLeadingSmall;
                // The first line is indented from the start side of the block, which is
                // the right one for an RTL direction. The line is placed by hand here,
                // so the indent is taken out of the box it is placed in.
                $indentWidth = \max(0.0, $availableWidth - $textIndentOffset);
                $indentStart = $forcedir === 'R' ? 0.0 : $textIndentOffset;
                if ($lineWidth > 0.0 && $lineWidth <= ($indentWidth + self::WIDTH_TOLERANCE) && !$lineWidthCollapsed) {
                    $renderPosX =
                        $lineOriginX
                        + $indentStart
                        + match ($halign) {
                            'R' => \max(0.0, $indentWidth - $lineWidth),
                            default => \max(0.0, ($indentWidth - $lineWidth) / 2),
                        };
                    // Use the measured lineWidth for rendering to avoid rounding-induced wraps.
                    // The lineWidth has been verified to fit within indentWidth + self::WIDTH_TOLERANCE tolerance.
                    $renderWidth = \min($lineWidth, $indentWidth);
                    $renderOffset = 0.0;
                    $renderAlign = 'L';
                } elseif ($textIndentOffset > 0.0) {
                    // The indented first line does not fit: hand the run to the text
                    // layer, which shortens the first line at its start side and aligns
                    // the wrapped ones on the full width.
                    $renderPosX = $lineOriginX;
                    $renderWidth = $availableWidth;
                    $renderOffset = $textIndentOffset;
                    $renderAlign = $halign;
                } else {
                    // If the full run does not fit, avoid centering only the first fragment.
                    $renderPosX = $lineOriginX;
                    $renderWidth = $remainingWidth;
                    $renderOffset = 0.0;
                    $renderAlign = 'L';
                }
            }
        }

        return [
            'posx' => $renderPosX,
            'width' => $renderWidth,
            'offset' => $renderOffset,
            'align' => $renderAlign,
            'defer' => $deferWrapDetection,
        ];
    }

    /**
     * Compute the abscissa the cursor advances to after rendering a text
     * fragment: the right edge of its bounding box plus any justification and
     * stripped-trailing-space advances, clamped to an inline-block right edge,
     * and extended by the custom word spacing applied to the fragment's spaces.
     *
     * @param array{x: float, y: float, w: float, h: float} $bbox Rendered text bounding box.
     * @param float $trailjustifyadvance Trailing justified-space advance.
     * @param float $trailSpaceAdvance Stripped trailing collapsible-space advance.
     * @param float $inlineBlockEndX Right edge of an inline-block decoration (0.0 when none).
     * @param float $effectiveWordSpacing Effective word spacing applied to the fragment.
     * @param string $text Rendered fragment text.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param float $renderWidth Render box width.
     * @param float $renderOffset First-line render offset.
     *
     * @return float New cursor abscissa.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function computeHTMLTextAdvanceX(
        array $bbox,
        float $trailjustifyadvance,
        float $trailSpaceAdvance,
        float $inlineBlockEndX,
        float $effectiveWordSpacing,
        string $text,
        string $forcedir,
        float $renderWidth,
        float $renderOffset,
    ): float {
        $tpx = $bbox['x'] + $bbox['w'] + $trailjustifyadvance + $trailSpaceAdvance;
        if ($inlineBlockEndX > 0.0) {
            $tpx = \max($tpx, $inlineBlockEndX);
        }
        if ($effectiveWordSpacing > 0.0) {
            $fragmentSpaces = $this->getHTMLTextFirstLineSpaces(
                $text,
                $forcedir,
                \max(0.0, $renderWidth - $renderOffset),
            );
            if ($fragmentSpaces > 0) {
                $tpx += $effectiveWordSpacing * $fragmentSpaces;
            }
        }

        return $tpx;
    }

    /**
     * Returns the baseline offset of a DOM node in user units (positive values move down).
     * A node without its own offset (text, closing tag) takes the offset of its style source.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     */
    protected function getHTMLBaselineOffset(array &$hrc, int $key): float
    {
        $node = $hrc['dom'][$key] ?? null;
        if (!\is_array($node)) {
            return 0.0;
        }

        $offset = $node['baselineoffset'] ?? null;
        if ($offset === null && !($node['tag'] && $node['opening'])) {
            $srckey = $node['stylesrc'] ?? $node['parent'];
            $offset = $srckey !== $key ? $hrc['dom'][$srckey]['baselineoffset'] ?? null : null;
        }

        if ($offset === null || $offset === 0.0) {
            return 0.0;
        }

        return $this->toUnit($offset);
    }

    /**
     * Process HTML Text (content between tags).
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param-out THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     * @param float  $tpx  Abscissa of upper-left corner.
     * @param float  $tpy  Ordinate of upper-left corner.
     * @param float  $tpw  Width.
     * @param float  $tph  Height.
     * @param ?callable(string):void $appendFragment Optional sink used to
     *        emit the partial flush of any open block-level buffers onto the
     *        current page right before a region/page break, so block-level
     *        backgrounds and borders continue across pages.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @return string PDF code.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function parseHTMLText(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): string {
        if ($key < 0) {
            return '';
        }

        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return '';
        }

        $nodeValue = $elm['value'];
        $text = $this->normalizeHTMLText($hrc, $nodeValue, $key);
        if ($text === '') {
            return '';
        }

        // Fragment text before any collapsible space is removed from its ends.
        $sourceText = $text;

        $preLineOut = $this->splitHTMLTextPreLineNewline($hrc, $key, $text, $tpx, $tpy, $tpw, $tph, $appendFragment);
        if ($preLineOut !== null) {
            return $preLineOut;
        }

        $style = $elm['fontstyle'] === '' ? '' : $elm['fontstyle'];
        $forcedir = $elm['dir'] === 'rtl' ? 'R' : '';
        if ($elm['align'] === '') {
            // The initial text-align is 'start', which is the right edge of an RTL element.
            $halign = $forcedir === 'R' ? 'R' : 'L';
        } else {
            $halign = (string) $elm['align'];
        }

        if ($forcedir === '') {
            $forcedir = $this->htmlTextBaseDir;
        }
        $blockOriginX = $hrc['cellctx']['originx'];
        $lineOriginX = $hrc['cellctx']['lineoriginx'];
        if ($tpx <= ($blockOriginX + self::WIDTH_TOLERANCE)) {
            $lineOriginX = $blockOriginX;
            $hrc['cellctx']['lineoriginx'] = $lineOriginX;
        }
        $lineOffset = $tpx - $lineOriginX;
        $availableWidth = $hrc['cellctx']['maxwidth'] > 0 ? $hrc['cellctx']['maxwidth'] : $tpw;
        if ($hrc['cellctx']['maxwidth'] > 0) {
            $remainingWidth = \max(0.0, $tpw);
        } elseif ($tpw > 0) {
            $remainingWidth = $tpw;
        } else {
            $remainingWidth = $availableWidth;
        }

        $parentElm = $elm['tag'] ? null : $this->getHTMLDOMNode($hrc['dom'], $elm['parent']);
        if ($parentElm !== null) {
            $parentDisplayRaw = $parentElm['display'];
            $parentDisplay = \strtolower(\trim($parentDisplayRaw));
            if ($parentDisplay === 'inline-block' && $parentElm['width'] > 0.0) {
                $inlineOriginX = $parentElm['x'];
                $inlineWidth = $parentElm['width'];
                $localOffset = \max(0.0, $tpx - $inlineOriginX);

                $lineOriginX = $inlineOriginX;
                $hrc['cellctx']['lineoriginx'] = $lineOriginX;
                $lineOffset = $localOffset;
                $availableWidth = \min($availableWidth, $inlineWidth);
                $remainingWidth = \max(0.0, $availableWidth - $lineOffset);
            }
        }

        // Text already rendered in the block, on this line or on a previous one.
        $followsText = $lineOffset > self::WIDTH_TOLERANCE || $hrc['cellctx']['textindentapplied'];

        // Extract CSS text-indent for first-line offset (will be passed to getTextCell).
        // Positive values create a first-line indent; negative values create a hanging indent.
        // The text-indent is applied only to the first line by splitLines when used as offset parameter.
        // The block's first-line inset, if any, reserves inline space ahead of the text on
        // the same line and adds to the indent.
        $textIndentOffset = 0.0;
        if ($lineOffset <= self::WIDTH_TOLERANCE && !$hrc['cellctx']['textindentapplied'] && $availableWidth > 0.0) {
            // The indent shortens the first line from the start side of the block, which
            // the text layer resolves from the alignment, so the value stays positive.
            $textIndentOffset = $elm['text-indent'] + $hrc['cellctx']['firstlineinset'];
            $hrc['cellctx']['textindentapplied'] = true;
            $hrc['cellctx']['firstlineinset'] = 0.0;
        }

        // In normal HTML flow, collapsible spaces at line start are ignored.
        // Keeping them would shift the first visible fragment and defeat
        // center/right alignment for wrapped inline runs.
        if (!$this->isHTMLPreLikeWhiteSpaceMode($hrc, $key) && $lineOffset <= self::WIDTH_TOLERANCE) {
            if (\trim($text) === '') {
                $this->htmlLeadWordSeparator = $this->htmlLeadWordSeparator || $followsText;
                return '';
            }

            $text = \ltrim($text);
            if ($text === '') {
                return '';
            }
        }

        $currentkey = $key;
        $hrc['currentkey'] = $currentkey;

        $out = $this->getHTMLTextPrefix($hrc, $currentkey);

        $curfont = $this->font->getCurrentFont();
        $curAscent = $this->toUnit($curfont['ascent']);
        $curHeight = $this->toUnit($curfont['height']);
        // A justified line emitted by splitHTMLTextJustifyOverflow is a complete
        // single-node line, so the forward run scan cannot see where the node ends.
        // Skip the look-ahead for such lines: their ascent is the node's own, and a
        // taller sibling that lands here raises the line height through its own
        // render.
        $skipAscent =
            ($lineOffset <= self::WIDTH_TOLERANCE || $hrc['cellctx']['lineascent'] <= 0)
            && !$hrc['cellctx']['lineascentnolookahead'];
        if ($skipAscent) {
            $lineascent = $this->measureHTMLInlineRunMaxAscent($hrc, $currentkey, $remainingWidth);
            if ($lineascent <= 0.0) {
                $lineascent = $curAscent;
            }

            $hrc['cellctx']['lineascent'] = $lineascent;
        }

        $lineascent = $hrc['cellctx']['lineascent'];
        if ($lineascent < $curAscent) {
            $lineascent = $curAscent;
            $hrc['cellctx']['lineascent'] = $lineascent;
        }

        $lineAdvance = $this->getHTMLLineAdvance($hrc, $currentkey);

        // At line start, fit the whole line, including taller inline boxes and
        // fragments that share it.
        $lineFitH = $lineAdvance;
        if ($lineOffset <= self::WIDTH_TOLERANCE && $lineascent > $curAscent) {
            $lineFitH += $lineascent - $curAscent;
        }

        $breakoutPrefix = $this->breakHTMLTextBeforeLine(
            $hrc,
            $lineFitH,
            $tpx,
            $tpy,
            $tpw,
            $tph,
            $lineOriginX,
            $lineOffset,
            $availableWidth,
            $remainingWidth,
            $appendFragment,
        );

        $verticalFitOut = $this->splitHTMLTextForVerticalFit(
            $hrc,
            $key,
            $text,
            $forcedir,
            $halign,
            $lineAdvance,
            $elm,
            $breakoutPrefix,
            $tpx,
            $tpy,
            $tpw,
            $tph,
            $appendFragment,
        );
        if ($verticalFitOut !== null) {
            return $verticalFitOut;
        }

        $out = $breakoutPrefix . $this->getHTMLTextPrefix($hrc, $currentkey);

        $fragmentWidth = $this->getStringWidth($text);

        $trailSpaceAdvance = $this->stripHTMLTrailingOverflowSpace(
            $hrc,
            $key,
            $text,
            $fragmentWidth,
            $lineOffset,
            $remainingWidth,
        );

        $keepChunkOnLine = $this->canHTMLTextKeepVisibleChunkOnCurrentLine($text, $forcedir, $remainingWidth);
        $linebottom = $hrc['cellctx']['linebottom'] > 0 ? $hrc['cellctx']['linebottom'] : 0.0;
        $needDeepLinePrewrap =
            $linebottom > ($tpy + $this->getCurrentHTMLLineAdvance($hrc, $currentkey) + self::WIDTH_TOLERANCE);
        if (
            $lineOffset > self::WIDTH_TOLERANCE
            && \trim($text) !== ''
            && $fragmentWidth > ($remainingWidth + self::WIDTH_TOLERANCE)
            && (
                $needDeepLinePrewrap && !$keepChunkOnLine
                || !$this->hasHTMLTextBreakOpportunity($hrc, $key, $text)
                || $fragmentWidth <= ($availableWidth + self::WIDTH_TOLERANCE)
                && !$keepChunkOnLine
            )
        ) {
            $tpy = \max($tpy + $this->getCurrentHTMLLineAdvance($hrc, $currentkey), $linebottom);
            $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
            $lineOffset = 0.0;
            $remainingWidth = $tpw;
            $lineOriginX = $hrc['cellctx']['lineoriginx'];
            if ($tpw > 0) {
                $availableWidth = $tpw;
            } elseif ($hrc['cellctx']['maxwidth'] > 0) {
                $availableWidth = $hrc['cellctx']['maxwidth'];
            } else {
                $availableWidth = 0.0;
            }

            // Collapsible spaces must still be removed when we pre-wrap a fragment.
            // Otherwise the new line can start with an artificial indent.
            if (!$this->isHTMLPreLikeWhiteSpaceMode($hrc, $key) && \preg_match('/^\s*\S+$/u', $text) !== 1) {
                $text = \ltrim($text);
                if ($text === '') {
                    return '';
                }

                $fragmentWidth = $this->getStringWidth($text);
            }

            // Forced wraps reset the line cursor; recompute per-line metrics using
            // the fresh line state so subsequent wrap detection uses the new line.
            $lineascent = $this->measureHTMLInlineRunMaxAscent($hrc, $currentkey, $remainingWidth);
            if ($lineascent <= 0.0) {
                $lineascent = $curAscent;
            }

            if ($lineascent < $curAscent) {
                $lineascent = $curAscent;
            }

            $hrc['cellctx']['lineascent'] = $lineascent;
            $lineAdvance = $this->getHTMLLineAdvance($hrc, $currentkey);
        }

        // A left-aligned fragment that wraps after taller content on the current line
        // renders its first line here and the rest from the start of the next line.
        $lineBoxTail = null;
        $lineBoxSeparator = false;
        if (
            $lineOffset > self::WIDTH_TOLERANCE
            && (
                $lineascent > ($curAscent + self::WIDTH_TOLERANCE)
                || $hrc['cellctx']['lineadvance'] > ($lineAdvance + self::WIDTH_TOLERANCE)
            )
            && $this->canSplitHTMLTextLineBox($hrc, $key, $text, $halign, $forcedir, $fragmentWidth, $remainingWidth)
        ) {
            $headSplit = $this->splitHTMLJustifyFirstLine($text, $forcedir, $remainingWidth);
            if (
                $headSplit !== null
                && $this->getStringWidth($headSplit[0]) <= ($remainingWidth + self::WIDTH_TOLERANCE)
            ) {
                [$text, $lineBoxTail, $lineBoxSeparator] = $headSplit;
                $fragmentWidth = $this->getStringWidth($text);
            }
        }

        $justification = $this->resolveHTMLLineJustification(
            $hrc,
            $currentkey,
            $halign,
            $fragmentWidth,
            $lineOffset,
            $availableWidth,
        );
        $customJustify = $justification['custom'];
        $lineWordSpacing = $justification['spacing'];

        // A single getTextCell render shares one word spacing across all of its
        // visual lines. Split a justified run that overflows the current line at
        // the first visual line break and render each part on its own line, where
        // the word spacing is recomputed for that line's full content. Only plain,
        // wrappable text is split; head and tail are both strictly shorter than
        // the input, so the recursion terminates.
        $justifyOut = $this->splitHTMLTextJustifyOverflow(
            $hrc,
            $key,
            $text,
            $halign,
            $customJustify,
            $lineWordSpacing,
            $fragmentWidth,
            $remainingWidth,
            $forcedir,
            $breakoutPrefix,
            $tpx,
            $tpy,
            $tpw,
            $tph,
            $appendFragment,
        );
        if ($justifyOut !== null) {
            return $justifyOut;
        }

        $nodeWordSpacing = $this->getHTMLWordSpacing($hrc, $currentkey);
        $effectiveWordSpacing = $customJustify ? $lineWordSpacing : $nodeWordSpacing;
        if (
            !$customJustify
            && $halign !== 'J'
            && $effectiveWordSpacing > 0.0
            && $fragmentWidth > ($remainingWidth + self::WIDTH_TOLERANCE)
            && $this->getHTMLWhiteSpaceMode($hrc, $currentkey) !== 'nowrap'
            && $this->hasHTMLTextBreakOpportunity($hrc, $key, $text)
        ) {
            // Avoid wrapped non-justified lines being stretched as justified
            // when CSS word-spacing is present.
            $effectiveWordSpacing = 0.0;
        }

        $geometry = $this->resolveHTMLTextRenderGeometry(
            $hrc,
            $currentkey,
            $halign,
            $lineOriginX,
            $availableWidth,
            $lineOffset,
            $textIndentOffset,
            $customJustify,
            $fragmentWidth,
            $remainingWidth,
            $curAscent,
            $lineascent,
            $forcedir,
        );
        $renderPosX = $geometry['posx'];
        $renderWidth = $geometry['width'];
        $renderOffset = $geometry['offset'];
        $renderAlign = $geometry['align'];
        $deferWrapDetection = $geometry['defer'];

        $trailjustifyadvance = 0.0;
        if ($customJustify && $lineWordSpacing > 0.0) {
            $leadmatch = [];
            if (\preg_match('/^ +/u', $text, $leadmatch) === 1) {
                $leadChunk = isset($leadmatch[0]) ? $leadmatch[0] : '';
                $leadspaces = \strlen($leadChunk);
                if ($leadspaces > 0) {
                    $leadadvance = $this->getStringWidth($leadChunk) + ($lineWordSpacing * $leadspaces);
                    $text = \substr($text, $leadspaces);
                    $renderOffset += $leadadvance;
                }
            }

            $trailmatch = [];
            if (\preg_match('/ +$/u', $text, $trailmatch) === 1) {
                $trailChunk = isset($trailmatch[0]) ? $trailmatch[0] : '';
                $trailspaces = \strlen($trailChunk);
                if ($trailspaces > 0 && \trim($text) !== '') {
                    $trailjustifyadvance = $this->getStringWidth($trailChunk) + ($lineWordSpacing * $trailspaces);
                    $text = \substr($text, 0, -$trailspaces);
                }
            }

            if ($text === '') {
                $tpx = $lineOriginX + $renderOffset + $trailjustifyadvance;
                if ($hrc['cellctx']['maxwidth'] > 0) {
                    $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
                }

                // The whitespace-only fragment is a word break before the next one.
                $this->htmlLeadWordSeparator = $this->htmlLeadWordSeparator || $followsText;
                return $out;
            }
        }

        // A left-aligned fragment whose last line is shared with taller content renders
        // its other lines here and the last line from the start of the next line.
        if (
            $lineBoxTail === null
            && !$customJustify
            && $this->canSplitHTMLTextLineBox($hrc, $key, $text, $halign, $forcedir, $fragmentWidth, $remainingWidth)
        ) {
            $tailSplit = $this->splitHTMLTextLastLine($hrc, $key, $text, $forcedir, $renderWidth, $renderOffset);
            if ($tailSplit !== null) {
                [$text, $lineBoxTail, $lineBoxSeparator] = $tailSplit;
            }
        }

        $renderStartX = $renderPosX + $renderOffset;
        $baselineOffset = $this->getHTMLBaselineOffset($hrc, $currentkey);
        $renderStartY = $tpy + ($lineascent - $curAscent);
        $renderStartY += $baselineOffset;
        $lineSpace = $lineAdvance > 0.0 ? $lineAdvance - $curHeight : 0.0;

        // When trailing collapsible space was stripped, widen the render box by the
        // stripped amount so that splitLines inside getTextCell does not squeeze the
        // visible text at the floating-point boundary.
        if ($trailSpaceAdvance > 0.0) {
            $renderWidth += $trailSpaceAdvance;
        }

        if ($this->getHTMLWhiteSpaceMode($hrc, $currentkey) === 'nowrap') {
            // Disable line wraps for nowrap runs even when they exceed available width.
            $nowrapWidth = $renderOffset + $this->getStringWidth($text) + self::WIDTH_TOLERANCE;
            if ($nowrapWidth > $renderWidth) {
                $renderWidth = $nowrapWidth;
            }
        }

        $lastLineTrail = $this->getHTMLTextLastLineTrail(
            $hrc,
            $currentkey,
            $text,
            $forcedir,
            $renderAlign,
            $renderWidth,
            $renderOffset,
        );

        // Inline width probes may switch the active font while scanning following nodes.
        // Re-sync the active font metric for accurate glyph placement.
        $this->getHTMLFontMetric($hrc, $currentkey);

        $prevSoftHyphen = $this->htmlRenderSoftHyphen;
        $textout = '';
        $actualText = '';
        $elmStroke = $elm['stroke'];
        $elmFill = $elm['fill'];
        $elmClip = $elm['clip'];
        // A collapsible space removed from either end of the fragment, or a line
        // break after it, is a word break: it is written as a separator that leaves
        // the layout unchanged.
        $leadSeparator =
            !$this->htmlWordBreakWritten
            && (
                $this->htmlLeadWordSeparator
                || $followsText
                && \ltrim($sourceText) !== $sourceText
                && \ltrim($text) === $text
            );
        $this->htmlLeadWordSeparator = false;
        $nodeTrailSeparator =
            \rtrim($sourceText) !== $sourceText && \rtrim($text) === $text
            || $this->isHTMLTextFollowedByLineBreak($hrc, $key);
        if ($lineBoxTail !== null) {
            $nodeTrailSeparator = $lineBoxSeparator;
        }
        $trailSeparator = $this->htmlTrailWordSeparator ?? $nodeTrailSeparator;
        if ($this->isTaggedMode()) {
            $ordarr = [];
            $dim = self::DIM_DEFAULT;
            $this->prepareText($text, $ordarr, $dim, $forcedir);
            $actualText = $this->getActualTextForOrdarr($ordarr);
            if ($actualText !== '') {
                $actualText = ($leadSeparator ? ' ' : '') . $actualText . ($trailSeparator ? ' ' : '');
            }
        }
        // When this fragment is the head of a paragraph split across regions or
        // bands, its final visual line is not the paragraph's last line (the
        // remainder flows into the next region), so it must be justified like any
        // interior line rather than left ragged. jlast === false justifies the
        // last line too.
        $jlastRender = !$this->htmlJustifyContinuationLine;
        $this->htmlRenderSoftHyphen = true;
        $prevLeadSeparator = $this->textLeadSeparator;
        $prevTrailSeparator = $this->textTrailSeparator;
        $prevOffsetFromLeft = $this->textOffsetFromLeft;
        $prevLastLineTrail = $this->textLastLineTrail;
        $this->textLeadSeparator = $leadSeparator;
        $this->textTrailSeparator = $trailSeparator;
        $this->textLastLineTrail = $lastLineTrail;
        // A fragment that starts mid-line follows the text already placed at its left.
        $this->textOffsetFromLeft = $lineOffset > self::WIDTH_TOLERANCE;
        $glyphLines = $this->textGlyphLines;
        try {
            $textout = $this->getTextCell(
                $text,
                $renderPosX,
                $renderStartY,
                $renderWidth,
                0,
                $renderOffset,
                $lineSpace,
                'T',
                $renderAlign,
                static::ZEROCELL,
                [],
                $elmStroke,
                $effectiveWordSpacing,
                0,
                0,
                $jlastRender,
                $elmFill,
                $elmStroke > 0,
                \str_contains($style, 'U'),
                \str_contains($style, 'D'),
                \str_contains($style, 'O'),
                $elmClip,
                false,
                $forcedir,
            );
        } finally {
            $this->htmlRenderSoftHyphen = $prevSoftHyphen;
            $this->textLeadSeparator = $prevLeadSeparator;
            $this->textTrailSeparator = $prevTrailSeparator;
            $this->textOffsetFromLeft = $prevOffsetFromLeft;
            $this->textLastLineTrail = $prevLastLineTrail;
        }

        if ($this->textGlyphLines > $glyphLines) {
            $this->htmlWordBreakWritten = $trailSeparator || \rtrim($text) !== $text;
        } elseif ($followsText && \trim($text) === '') {
            // The whitespace-only fragment was wrapped away: it is a word break
            // before the next fragment.
            $this->htmlLeadWordSeparator = true;
        }

        if ($textout !== '' && $this->isTaggedMode()) {
            $textout = $this->tagPdfUaTextContent($textout, $this->page->getPageId(), $actualText);
        }

        $out .= $textout;

        $bbox = $this->getLastBBox();
        $wrapThreshold = \max(self::WIDTH_TOLERANCE, $lineAdvance - self::WIDTH_TOLERANCE);
        $wrapped = ($bbox['y'] - $renderStartY) >= $wrapThreshold;
        if (!$deferWrapDetection) {
            // A single-line render still spans the font's natural glyph box,
            // which exceeds the line advance when a compact CSS line-height is
            // set; only a height beyond both indicates a multi-line wrap.
            $wrapped = $wrapped || $bbox['h'] > (\max($lineAdvance, $curHeight) + self::WIDTH_TOLERANCE);
        }

        $inlineBlockEndX = 0.0;
        $decoration = $this->resolveHTMLInlineDecoration($hrc, $elm);
        $decorBgcolor = $decoration['bgcolor'];
        $decorPadding = $decoration['padding'];
        $decorBorder = $decoration['border'];
        $ibMinDecorW = $decoration['ibminw'];
        $isInlineBlockParent = $decoration['inlineblock'];

        $decorRectX = $bbox['x'] - $decorPadding['L'];
        $decorRectY = $bbox['y'] - $decorPadding['T'];
        $decorRectW = $bbox['w'] + $decorPadding['L'] + $decorPadding['R'];
        $decorRectH = $bbox['h'] + $decorPadding['T'] + $decorPadding['B'];
        if ($ibMinDecorW > 0.0 && $decorRectW < $ibMinDecorW) {
            $decorRectW = $ibMinDecorW;
        }
        if ($ibMinDecorW > 0.0) {
            $inlineBlockEndX = $decorRectX + $decorRectW;
        }

        $background = $this->buildHTMLInlineBackground(
            $hrc,
            $currentkey,
            $decorBgcolor,
            $decorRectW,
            $decorRectH,
            $bbox,
            $lineOffset,
            $lineOriginX,
            $availableWidth,
            $effectiveWordSpacing,
            $text,
            $forcedir,
            $renderWidth,
            $renderOffset,
            $wrapped,
            $lineAdvance,
            $renderStartX,
            $renderStartY,
        );

        $inlineBorder = $this->buildHTMLInlineBorder(
            $hrc,
            $currentkey,
            $decorBorder,
            $decorRectX,
            $decorRectY,
            $decorRectW,
            $decorRectH,
            $isInlineBlockParent,
        );

        $this->addHTMLLinkAnnotation($hrc, $bbox['x'], $bbox['y'], $bbox['w'], $bbox['h']);

        if ($wrapped) {
            // Re-anchor the line cursor to the last visual line produced by the
            // multi-line getTextCell render, so that immediately following inline
            // content (for example "(" + <em>...</em>) keeps flowing on the same
            // last line instead of being pushed to a fresh empty line.
            $this->resetHTMLLineCursor($hrc, $tpx, $tpw);
            $tpy = $bbox['y'] - $baselineOffset - ($lineascent - $curAscent);
            $hrc['cellctx']['lineascent'] = $lineascent;
            $tpx = $this->computeHTMLTextAdvanceX(
                $bbox,
                $trailjustifyadvance,
                $trailSpaceAdvance,
                $inlineBlockEndX,
                $effectiveWordSpacing,
                $text,
                $forcedir,
                $renderWidth,
                $renderOffset,
            );
            $this->updateHTMLLineAdvance($hrc, $lineAdvance);
            $hrc['cellctx']['linebottom'] = $bbox['y'] + $bbox['h'];
            if ($hrc['cellctx']['maxwidth'] > 0) {
                $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
            }
            $hrc['cellctx']['linewrapped'] = true;

            return $this->renderHTMLTextLineBoxTail(
                $hrc,
                $key,
                $lineBoxTail,
                $forcedir,
                $this->tagPdfUaArtifactContent($background) . $out . $this->tagPdfUaArtifactContent($inlineBorder),
                $tpx,
                $tpy,
                $tpw,
                $tph,
                $appendFragment,
            );
        }

        $tpx = $this->computeHTMLTextAdvanceX(
            $bbox,
            $trailjustifyadvance,
            $trailSpaceAdvance,
            $inlineBlockEndX,
            $effectiveWordSpacing,
            $text,
            $forcedir,
            $renderWidth,
            $renderOffset,
        );
        $this->updateHTMLLineAdvance($hrc, $lineAdvance);
        $linebottom = $bbox['y'] + $bbox['h'];
        if ($hrc['cellctx']['linebottom'] <= 0 || $linebottom > $hrc['cellctx']['linebottom']) {
            $hrc['cellctx']['linebottom'] = $linebottom;
        }

        if ($hrc['cellctx']['maxwidth'] > 0) {
            $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
        }
        $hrc['cellctx']['linewrapped'] = false;

        return $this->renderHTMLTextLineBoxTail(
            $hrc,
            $key,
            $lineBoxTail,
            $forcedir,
            $this->tagPdfUaArtifactContent($background) . $out . $this->tagPdfUaArtifactContent($inlineBorder),
            $tpx,
            $tpy,
            $tpw,
            $tph,
            $appendFragment,
        );
    }

    /**
     * Returns true when a wrapping left-aligned left-to-right text fragment can be split
     * into parts rendered on separate line boxes.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int $key DOM array key.
     * @param string $text Fragment text.
     * @param string $halign Horizontal alignment.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param float $fragmentWidth Natural width of the fragment.
     * @param float $remainingWidth Remaining width on the current line.
     *
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function canSplitHTMLTextLineBox(
        array &$hrc,
        int $key,
        string $text,
        string $halign,
        string $forcedir,
        float $fragmentWidth,
        float $remainingWidth,
    ): bool {
        return (
            $halign === 'L'
            && $forcedir !== 'R'
            && \trim($text) !== ''
            && $fragmentWidth > ($remainingWidth + self::WIDTH_TOLERANCE)
            && $this->getHTMLWhiteSpaceMode($hrc, $key) !== 'nowrap'
            && !$this->isHTMLPreLikeWhiteSpaceMode($hrc, $key)
            && $this->hasHTMLTextBreakOpportunity($hrc, $key, $text)
        );
    }

    /**
     * Splits a wrapping text fragment before its last visual line when the inline
     * content that follows on that line is taller than the fragment font.
     *
     * Returns [head, tail, separator] where head holds all the lines but the last one,
     * tail is the last line and separator is true when a word separator between them
     * was removed, or null when no split applies.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key      DOM key of the fragment.
     * @param string $text     Fragment text.
     * @param string $forcedir Forced text direction ('R' or '').
     * @param float  $width    Render box width.
     * @param float  $offset   First line offset in the render box.
     *
     * @return array{0: string, 1: string, 2: bool}|null
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     */
    protected function splitHTMLTextLastLine(
        array &$hrc,
        int $key,
        string $text,
        string $forcedir,
        float $width,
        float $offset,
    ): ?array {
        if ($width <= 0.0) {
            return null;
        }

        // A line break or a block boundary before the next text or image ends the line.
        $numel = \count($hrc['dom']);
        for ($next = $key + 1; $next < $numel; ++$next) {
            $node = $this->getHTMLDOMNode($hrc['dom'], $next);
            if ($node === null || !$node['tag'] || $node['value'] === 'img') {
                break;
            }

            if ($node['block'] || $node['value'] === 'br') {
                return null;
            }
        }

        if ($next >= $numel) {
            return null;
        }

        $font = $this->getHTMLFontMetric($hrc, $key);
        $curAscent = isset($font['ascent']) && \is_numeric($font['ascent'])
            ? $this->toUnit((float) $font['ascent'])
            : 0.0;
        $ordarr = [];
        $dim = $this->getHTMLDefaultTextDims();
        $this->prepareHTMLText($text, $ordarr, $dim, $forcedir);
        $lines = $this->splitLines($ordarr, $dim, $this->toPoints($width), $this->toPoints($offset));
        $numlines = \count($lines);
        if ($numlines < 2) {
            return null;
        }

        $last = $lines[$numlines - 1] ?? null;
        $prev = $lines[$numlines - 2] ?? null;
        if ($last === null || $prev === null || $prev['septype'] === 'B') {
            return null;
        }

        $lastWidth = $this->toUnit($last['totwidth']);
        $trailAscent = $this->measureHTMLInlineRunMaxAscent($hrc, $key + 1, \max(0.0, $width - $lastWidth));
        $this->getHTMLFontMetric($hrc, $key);
        if ($trailAscent <= ($curAscent + self::WIDTH_TOLERANCE)) {
            return null;
        }

        $headchars = $prev['pos'] + $prev['chars'];
        $tailpos = $last['pos'];
        if ($headchars <= 0 || $tailpos < $headchars || $tailpos >= \count($ordarr)) {
            return null;
        }

        $headord = \array_slice($ordarr, 0, $headchars);
        $tailord = \array_slice($ordarr, $tailpos);
        $head = \implode('', $this->uniconv->ordArrToChrArr($this->removeOrdArrSoftHyphens($headord)));
        $tail = \implode('', $this->uniconv->ordArrToChrArr($tailord));
        if (\trim($head) === '' || \trim($tail) === '') {
            return null;
        }

        return [$head, $tail, $tailpos > $headchars && $this->isWrapWordSeparator($ordarr[$headchars] ?? null)];
    }

    /**
     * Renders the remaining text of a split fragment from the start of the next line
     * and returns it appended to the PDF code of the first part.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int     $key      DOM array key.
     * @param ?string $tail     Remaining text, or null when the fragment was not split.
     * @param string  $forcedir Forced text direction ('R' or '').
     * @param string  $out      PDF code of the first part.
     * @param float   $tpx      Abscissa of upper-left corner.
     * @param float   $tpy      Ordinate of upper-left corner.
     * @param float   $tpw      Width.
     * @param float   $tph      Height.
     * @param ?callable(string):void $appendFragment Optional block-buffer flush sink.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function renderHTMLTextLineBoxTail(
        array &$hrc,
        int $key,
        ?string $tail,
        string $forcedir,
        string $out,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
        ?callable $appendFragment = null,
    ): string {
        if ($tail === null) {
            return $out;
        }

        $storedElm = $hrc['dom'][$key] ?? null;
        $origElm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($storedElm === null || $origElm === null) {
            return $out;
        }

        $linebottom = $hrc['cellctx']['linebottom'] > 0 ? $hrc['cellctx']['linebottom'] : 0.0;
        $tpy = \max($tpy + $this->getCurrentHTMLLineAdvance($hrc, $key), $linebottom);
        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);

        $tailElm = $origElm;
        $tailElm['value'] = $tail;
        $hrc['dom'][$key] = $tailElm;
        $prevTextBaseDir = $this->htmlTextBaseDir;
        $this->htmlTextBaseDir = $this->getHTMLTextBaseDir($tail, $forcedir);
        try {
            $tailOut = $this->parseHTMLText($hrc, $key, $tpx, $tpy, $tpw, $tph, $appendFragment);
        } finally {
            $this->htmlTextBaseDir = $prevTextBaseDir;
            $hrc['dom'][$key] = $storedElm;
        }

        return $out . $tailOut;
    }

    // FUNCTIONS TO PROCESS HTML OPENING TAGS

    /**
     * Placeholder for opening-tag handlers.
     */

    /**
     * Process HTML opening tag <a>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENa(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }
        $href =
            isset($elm['attribute']['href'])
            && \is_string($elm['attribute']['href'])
            && $elm['attribute']['href'] !== ''
                ? $elm['attribute']['href']
                : '';

        if ($this->isTaggedMode() && $href !== '') {
            $this->beginStructElem(
                'Link',
                $this->page->getPageId(),
                null,
                [],
                false,
                $this->getHTMLStructLang($hrc['dom'], $key),
            );
        }

        $this->pushHTMLLink($hrc, $href);

        return '';
    }

    /**
     * Process HTML opening tag <b>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENb(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <button>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENbutton(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        if (!\is_array($hrc['dom'][$key] ?? null)) {
            return '';
        }

        $elm = &$hrc['dom'][$key];

        if (!isset($elm['attribute']['type']) || $elm['attribute']['type'] === '') {
            $elm['attribute']['type'] = 'button';
        }

        // When button text was normalized into a value attribute, reuse it as caption.
        if (!isset($elm['attribute']['value']) || $elm['attribute']['value'] === '') {
            $elm['attribute']['value'] = '';
        }

        return $this->parseHTMLTagOPENinput($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <blockquote>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENblockquote(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <body>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENbody(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <br>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENbr(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        // with text-indent each-line the line after a forced break is indented again
        if ($hrc['dom'][$key]['text-indent-each-line'] ?? false) {
            $hrc['cellctx']['textindentapplied'] = false;
        }

        if ($this->shouldSkipHTMLBrAdvance($hrc, $key, $tpx)) {
            $hrc['cellctx']['linewrapped'] = false;
            return '';
        }

        $this->moveHTMLToNextLine($hrc, $key, $tpx, $tpy, $tpw);
        return '';
    }

    /**
     * Process HTML opening tag <caption>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENcaption(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <col>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENcol(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <colgroup>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENcolgroup(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <dd>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENdd(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        $out = $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        $indent = $this->getHTMLListIndentWidth();
        $tpx += $indent;
        if ($tpw > 0) {
            $tpw = \max(0.0, $tpw - $indent);
        }

        return $out;
    }

    /**
     * Process HTML opening tag <del>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENdel(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <figure>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENfigure(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <figcaption>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENfigcaption(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <div>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENdiv(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <dl>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENdl(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <dt>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENdt(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <em>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENem(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <font>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENfont(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <form>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENform(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <h1>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENh1(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <h2>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENh2(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <h3>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENh3(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <h4>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENh4(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <h5>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENh5(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <h6>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENh6(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <hr>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENhr(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        if (!\is_array($hrc['dom'][$key] ?? null)) {
            return '';
        }

        unset($tph);
        $out = $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return $out;
        }

        $availableWidth = $tpw > 0 ? $tpw : $hrc['cellctx']['maxwidth'];
        $width = $availableWidth;
        // A percentage width has already been resolved into the block inner
        // width by openHTMLBlock(); the pre-parsed numeric width only applies
        // to absolute lengths.
        if ($elm['width'] > 0 && $this->getHTMLPercentDimensionFraction($elm, 'width') === null) {
            $width = \min($elm['width'], $availableWidth);
        }

        $strokeWidth = $elm['stroke'] > 0 ? $elm['stroke'] : 0.2;
        if ($elm['height'] > 0) {
            $strokeWidth = $elm['height'];
        }

        $lineY = $tpy + ($this->getHTMLLineAdvance($hrc, $key) / 2);
        $lineStyle = [
            'lineWidth' => $strokeWidth,
            'lineCap' => 'butt',
            'lineJoin' => 'miter',
            'dashArray' => [],
            'dashPhase' => 0,
            'lineColor' => $elm['fgcolor'] === '' ? 'black' : $elm['fgcolor'],
        ];
        $outLine = $this->graph->getLine($tpx, $lineY, $tpx + $width, $lineY, $lineStyle);
        // A horizontal rule carries no semantics: in PDF/UA mode its stroke is
        // wrapped as an Artifact (PDF/UA-1 7.1). tagPdfUaArtifactContent is a
        // no-op outside PDF/UA mode.
        $out .= $this->tagPdfUaArtifactContent($outLine);
        $this->moveHTMLToNextLine($hrc, $key, $tpx, $tpy, $tpw);

        return $out;
    }

    /**
     * Process HTML opening tag <i>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENi(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <img>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENimg(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->renderHTMLImage($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <input>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Encrypt\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENinput(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }
        unset($tph);
        $attr = $elm['attribute'];
        $attrStr = [];
        foreach ($attr as $attrName => $attrValue) {
            if (!\is_string($attrValue)) {
                continue;
            }

            $attrStr[$attrName] = $attrValue;
        }
        $type = '';
        if (isset($attrStr['type'])) {
            $type = \strtolower(\trim($attrStr['type']));
        }

        if ($type === 'hidden') {
            return '';
        }

        $name = isset($attrStr['name']) && $attrStr['name'] !== ''
            ? $attrStr['name']
            : 'input_' . \count($this->tagvspaces);
        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
        $fieldy = $tpy + $this->getHTMLBaselineOffset($hrc, $key);
        $maxwidth = $tpw > 0 ? $tpw : $hrc['cellctx']['maxwidth'];
        $explicitwidth = $this->getHTMLElementExplicitWidth($elm, $maxwidth);
        $fieldwidth = $explicitwidth > 0
            ? $explicitwidth
            : $this->getHTMLInputFallbackWidth($hrc, $key, $attrStr, $lineheight, $maxwidth);
        $fieldlabel = $this->getHTMLLabelTextForControl($hrc, $key);
        $fieldelm = $elm;
        $fieldjsp = $this->getHTMLFormFieldJSProperties($attrStr, $type, $fieldelm);

        switch ($type) {
            case 'checkbox':
                $onvalue = isset($attr['value']) && \is_string($attr['value']) ? $attr['value'] : 'Yes';
                $checked = isset($attr['checked']);
                $opt = ['subtype' => 'Widget'];
                if ($fieldlabel !== '') {
                    $opt['tu'] = $fieldlabel;
                }
                $objid = $this->addFFCheckBox($name, $tpx, $fieldy, $lineheight, $onvalue, $checked, $opt, $fieldjsp);
                $this->page->addAnnotRef($objid, $this->page->getPageID());
                $this->updateHTMLInlineControlMetrics($hrc, $fieldy, $lineheight, $fieldy + $lineheight);
                $tpx += $lineheight;
                break;

            case 'radio':
                $onvalue = isset($attr['value']) && \is_string($attr['value']) ? $attr['value'] : 'On';
                $checked = isset($attr['checked']);
                $opt = ['subtype' => 'Widget'];
                if ($fieldlabel !== '') {
                    $opt['tu'] = $fieldlabel;
                }
                $objid = $this->addFFRadioButton(
                    $name,
                    $tpx,
                    $fieldy,
                    $lineheight,
                    $onvalue,
                    $checked,
                    $opt,
                    $fieldjsp,
                );
                $this->page->addAnnotRef($objid, $this->page->getPageID());
                $this->updateHTMLInlineControlMetrics($hrc, $fieldy, $lineheight, $fieldy + $lineheight);
                $tpx += $lineheight;
                break;

            case 'submit':
            case 'button':
            case 'reset':
                $caption = isset($attr['value']) && \is_string($attr['value']) ? $attr['value'] : $type;
                $action = $this->getHTMLInputButtonAction($hrc, $key, $type, $attrStr);
                $padLeft = isset($elm['padding']['L']) ? $elm['padding']['L'] : 0.0;
                $padRight = isset($elm['padding']['R']) ? $elm['padding']['R'] : 0.0;
                $buttonHeight = $this->getHTMLInputButtonHeight($elm, $lineheight);
                $buttonWidth = $fieldwidth;
                $hasExplicitWidth = $explicitwidth > 0;
                if (!$hasExplicitWidth) {
                    $captionWidth = $this->getStringWidth($caption);
                    $buttonWidth = \max($fieldwidth, $captionWidth + $lineheight + $padLeft + $padRight);
                    if ($maxwidth > 0.0 && $buttonWidth > $maxwidth) {
                        $buttonWidth = $maxwidth;
                    }
                }
                $opt = ['subtype' => 'Widget'];
                if ($fieldlabel !== '') {
                    $opt['tu'] = $fieldlabel;
                }
                $objid = $this->addFFButton(
                    $name,
                    $tpx,
                    $fieldy,
                    $buttonWidth,
                    $buttonHeight,
                    $caption,
                    $action,
                    $opt,
                    $fieldjsp,
                );
                $this->page->addAnnotRef($objid, $this->page->getPageID());
                $this->updateHTMLInlineControlMetrics($hrc, $fieldy, $lineheight, $fieldy + $buttonHeight);
                $tpx += $buttonWidth;
                break;

            case 'file':
                $value = isset($attr['value']) && \is_string($attr['value']) ? $attr['value'] : '';
                $opt = ['subtype' => 'text', 'v' => $value];
                if ($fieldlabel !== '') {
                    $opt['tu'] = $fieldlabel;
                }
                $filejsp = \array_merge($fieldjsp, ['fileSelect' => 'true']);
                $objid = $this->addFFText($name, $tpx, $fieldy, $fieldwidth, $lineheight, $opt, $filejsp);
                $this->page->addAnnotRef($objid, $this->page->getPageID());
                $this->updateHTMLInlineControlMetrics($hrc, $fieldy, $lineheight, $fieldy + $lineheight);
                $tpx += $fieldwidth;
                break;

            default:
                // text, password, email, url, number, etc.
                $value = isset($attr['value']) && \is_string($attr['value']) ? $attr['value'] : '';
                if ($value === '' && isset($attr['placeholder'])) {
                    $value = \is_string($attr['placeholder']) ? $attr['placeholder'] : '';
                }

                $opt = ['subtype' => 'text', 'v' => $value];
                if ($fieldlabel !== '') {
                    $opt['tu'] = $fieldlabel;
                }
                $jsp = $fieldjsp;
                if ($type === 'password') {
                    $jsp['password'] = 'true';
                }
                $objid = $this->addFFText($name, $tpx, $fieldy, $fieldwidth, $lineheight, $opt, $jsp);
                $this->page->addAnnotRef($objid, $this->page->getPageID());
                $this->updateHTMLInlineControlMetrics($hrc, $fieldy, $lineheight, $fieldy + $lineheight);
                $tpx += $fieldwidth;
                break;
        }

        if ($hrc['cellctx']['maxwidth'] > 0) {
            $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - $tpx + $hrc['cellctx']['originx']);
        }

        return '';
    }

    /**
     * Process HTML opening tag <label>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENlabel(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <li>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENli(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        $listItemOriginX = $hrc['cellctx']['originx'];
        $listItemMaxWidth = $hrc['cellctx']['maxwidth'];
        $out = $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        $depth = $this->getHTMLListDepth($hrc);
        if ($depth < 1) {
            if ($this->isTaggedMode()) {
                $this->beginStructElem('LBody', $this->page->getPageId());
            }

            return $out;
        }

        $font = $this->getHTMLFontMetric($hrc, $key);

        // When the parent <ul>/<ol> carries an explicit CSS padding/margin override,
        // openHTMLBlock() has already shifted hrc['cellctx']['originx'] (and therefore
        // tpx) into the element's content box. The default gutter width applies only
        // when no CSS override was used.
        $depthidx = $depth - 1;
        $hasCSSIndentOverride =
            isset($hrc['liststack'][$depthidx]['indent']) && $hrc['liststack'][$depthidx]['indent'] > 0.0;
        $indent = $hasCSSIndentOverride ? 0.0 : $this->getHTMLListIndentWidth();

        // liIndent is not added here: openHTMLBlock() has already shifted tpx by the
        // <li> CSS padding/margin. For 'outside' markers the correction is applied
        // below when computing $bulletx.

        $counter = $this->getHTMLListItemCounter($hrc, $key);
        $markerType = $this->getCurrentHTMLListMarkerType($hrc, $key);
        // An inside marker is laid out inline at the item content edge: the space it
        // takes before the item text is known once the marker has been rendered.
        $insideMarker = ($hrc['dom'][$key]['list-style-position'] ?? '') === 'inside';
        $insideTextOffset = 0.0;

        $fontAscent = isset($font['ascent']) && \is_numeric($font['ascent']) ? (float) $font['ascent'] : 0.0;
        // The marker shares the first line box with the item's leading inline
        // content: a taller-than-font element (e.g. an image) raises the line
        // ascent and moves the shared baseline down.
        $runAscent = $this->measureHTMLInlineRunMaxAscent($hrc, $key);
        $this->getHTMLFontMetric($hrc, $key); // restore the li font selected above
        $baseline = $tpy + \max($this->toUnit($fontAscent), $runAscent);
        // For 'outside' markers the bullet hangs in the li's padding area, between
        // the list's content edge and the li's content edge. openHTMLBlock() shifted
        // tpx by the li margin+padding, so the li's own padding on the marker side is
        // taken back to anchor the marker at the li's border-box edge. In RTL the
        // marker hangs off the right edge of the item box.
        $liPadding = 0.0;
        if (!$insideMarker) {
            $liPadding = $this->rtl
                ? $hrc['dom'][$key]['padding']['R'] ?? 0.0
                : $hrc['dom'][$key]['padding']['L'] ?? 0.0;
        }

        $bulletx = $this->rtl ? $tpx + $tpw + $liPadding - $indent : $tpx - $liPadding + $indent;

        // Get marker styles from li::marker selector
        $markerStyles = [];
        if (
            isset($hrc['dom'][$key]['attribute']['pseudo-marker-style'])
            && \is_array($hrc['dom'][$key]['attribute']['pseudo-marker-style'])
        ) {
            $markerStyles = $hrc['dom'][$key]['attribute']['pseudo-marker-style'];
        }

        $out .= $this->getHTMLTextPrefix($hrc, $key);
        if ($this->isTaggedMode()) {
            $this->beginStructElem('Lbl', $this->page->getPageId());
        }

        $markerAdvance = 0.0;
        $bulletOut = $this->getHTMLliBullet(
            depth: $depth,
            count: $counter,
            posx: $bulletx,
            posy: $baseline,
            type: $markerType,
            markerStyles: $markerStyles,
            inside: $insideMarker,
            advance: $markerAdvance,
        );
        if ($insideMarker) {
            $insideTextOffset = $markerAdvance;
        }
        if ($this->isTaggedMode()) {
            $bulletOut = $this->tagPdfUaTextContent($bulletOut, $this->page->getPageId(), '');
            $this->endStructElem();
            $this->beginStructElem('LBody', $this->page->getPageId());
        }

        $out .= $bulletOut;

        // Mark the current list-item line as occupied by the marker so that
        // an immediate nested block (<ul>/<ol>/etc.) starts on the next line
        // instead of being rendered inline with the parent list item marker.
        $this->updateHTMLLineAdvance($hrc, $this->getHTMLLineAdvance($hrc, $key));

        $hrc['listack'][] = [
            'originx' => $listItemOriginX,
            'maxwidth' => $listItemMaxWidth,
        ];

        // The list gutter and the inline marker space are taken from the edge the
        // item text starts at: the left one in LTR, the right one in RTL.
        if ($this->rtl) {
            if ($tpw > 0) {
                $tpw = \max(0.0, $tpw - $indent - $insideTextOffset);
            }
        } else {
            $tpx += $indent + $insideTextOffset;
            if ($tpw > 0) {
                $tpw = \max(0.0, $tpw - $indent);
            }
        }

        // The item content box is where the wrapped lines and the nested blocks go.
        // An inside marker sits inline in that box and shifts the first line only, so
        // it belongs to neither the content edge nor the content width.
        $contentx = $this->rtl ? $tpx : $tpx - $insideTextOffset;
        $contentw = $this->rtl ? $tpw + $insideTextOffset : $tpw;
        $hrc['cellctx']['originx'] = $contentx;
        $hrc['cellctx']['maxwidth'] = $contentw;
        $hrc['cellctx']['lineoriginx'] = $contentx;
        // In LTR the marker space is carried by tpx, which the line start is measured
        // from. RTL lines start at the content box right edge, which tpx does not
        // track, so the space is carried as an explicit first-line inset instead.
        $hrc['cellctx']['firstlineinset'] = $this->rtl ? $insideTextOffset : 0.0;

        return $out;
    }

    /**
     * Process HTML opening tag <marker>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENmarker(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <ol>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENol(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);

        $currentElm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($currentElm)) {
            return '';
        }

        $parentKey = $currentElm['parent'];
        $parentElm = $parentKey >= 0 && \is_array($hrc['dom'][$parentKey] ?? null) ? $hrc['dom'][$parentKey] : null;
        $parentIsLi = \is_array($parentElm) && $parentElm['value'] === 'li';
        $inheritsListStyle =
            isset($hrc['dom'][$key]['style']['list-style'])
            && \strtolower(\trim($hrc['dom'][$key]['style']['list-style'])) === 'inherit';
        $inheritsLStyType =
            isset($hrc['dom'][$key]['style']['list-style-type'])
            && \strtolower(\trim($hrc['dom'][$key]['style']['list-style-type'])) === 'inherit';
        $lineAdvanceCtx = $hrc['cellctx']['lineadvance'];
        if (
            $parentIsLi
            && ($inheritsListStyle || $inheritsLStyType)
            && ($tpx > ($hrc['cellctx']['originx'] + self::WIDTH_TOLERANCE) || $lineAdvanceCtx > self::WIDTH_TOLERANCE)
        ) {
            $baseOriginX = $hrc['cellctx']['originx'];
            // The nested list starts at the list-item text column, not at the inline
            // cursor: text already rendered on the current line must not shift it.
            $lineStartX = $hrc['cellctx']['lineoriginx'];
            $this->moveHTMLToNextLine($hrc, $key, $tpx, $tpy, $tpw);
            // Nested lists inside <li> should continue from the current list-item
            // text column (browser-like), not from the parent list block origin.
            if ($lineStartX > ($baseOriginX + self::WIDTH_TOLERANCE)) {
                $delta = $lineStartX - $baseOriginX;
                $hrc['cellctx']['originx'] = $lineStartX;
                $hrc['cellctx']['maxwidth'] = \max(0.0, $hrc['cellctx']['maxwidth'] - $delta);
                $tpx = $lineStartX;
                if ($hrc['cellctx']['maxwidth'] > 0) {
                    $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
                }
            }
        }

        $out = $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        $this->pushHTMLList($hrc, $key, true);

        return $out;
    }

    /**
     * Process HTML opening tag <optgroup>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENoptgroup(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <option>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENoption(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }
        $label = '';
        if (
            isset($elm['attribute']['value'])
            && $elm['attribute']['value'] !== ''
            && \is_string($elm['attribute']['value'])
        ) {
            $label = $elm['attribute']['value'];
        }

        return $this->renderHTMLLiteralText($hrc, $key, $label, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <output>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENoutput(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }
        $label = '';
        if (
            isset($elm['attribute']['value'])
            && $elm['attribute']['value'] !== ''
            && \is_string($elm['attribute']['value'])
        ) {
            $label = $elm['attribute']['value'];
        }

        return $this->renderHTMLLiteralText($hrc, $key, $label, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <p>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENp(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <pre>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENpre(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        ++$hrc['prelevel'];
        return $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML opening tag <s>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENs(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <select>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENselect(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }
        unset($tph);
        $attr = $elm['attribute'];
        $attrStr = [];
        foreach ($attr as $attrName => $attrValue) {
            if (!\is_string($attrValue)) {
                continue;
            }

            $attrStr[$attrName] = $attrValue;
        }

        $name = isset($attrStr['name']) && $attrStr['name'] !== ''
            ? $attrStr['name']
            : 'select_' . \count($this->tagvspaces);
        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
        $fieldy = $tpy + $this->getHTMLBaselineOffset($hrc, $key);
        $maxwidth = $tpw > 0 ? $tpw : $hrc['cellctx']['maxwidth'];
        $explicitwidth = $this->getHTMLElementExplicitWidth($elm, $maxwidth);
        $fieldwidth = $explicitwidth > 0 ? $explicitwidth : $lineheight * 5;
        $fieldlabel = $this->getHTMLLabelTextForControl($hrc, $key);
        $fieldjsp = $this->getHTMLFormFieldJSProperties($attrStr, 'select', $elm);

        // Parse packed option string into [value, label] pairs and selected entries.
        $values = [];
        $optionValues = [];
        $explicitSelVals = [];
        $optionSelectedValues = [];
        if (isset($attrStr['value']) && $attrStr['value'] !== '') {
            foreach (\explode(',', $attrStr['value']) as $selval) {
                $selval = \trim($selval);
                if ($selval !== '') {
                    $explicitSelVals[] = $selval;
                }
            }
        }
        if (isset($attrStr['opt']) && $attrStr['opt'] !== '') {
            $entries = \array_filter(\explode('#!NwL!#', $attrStr['opt']), static fn($ent): bool => $ent !== '');
            foreach ($entries as $entry) {
                $isSelected = \str_starts_with($entry, '#!SeL!#');
                if ($isSelected) {
                    $entry = \substr($entry, 7);
                }

                if (\str_contains($entry, '#!TaB!#')) {
                    $parts = \explode('#!TaB!#', $entry, 2);
                    $optionValue = $parts[0];
                    $optionLabel = isset($parts[1]) ? $parts[1] : $optionValue;
                    $values[] = [$optionValue, $optionLabel];
                    $optionValues[] = $optionValue;
                    if ($isSelected && !\in_array($optionValue, $optionSelectedValues, true)) {
                        $optionSelectedValues[] = $optionValue;
                    }
                } else {
                    $values[] = [$entry, $entry];
                    $optionValues[] = $entry;
                    if ($isSelected && !\in_array($entry, $optionSelectedValues, true)) {
                        $optionSelectedValues[] = $entry;
                    }
                }
            }
        }

        $size = isset($attrStr['size']) && \is_numeric($attrStr['size']) ? (int) $attrStr['size'] : 0;
        $hasMultiple = $this->isHTMLBooleanAttributeEnabled($attrStr, 'multiple');
        $isListBox = $hasMultiple || $size > 1;

        $selectedValues = [];
        foreach ($optionSelectedValues as $selectedOptionValue) {
            if (!\in_array($selectedOptionValue, $optionValues, true)) {
                continue;
            }

            if (!\in_array($selectedOptionValue, $selectedValues, true)) {
                $selectedValues[] = $selectedOptionValue;
            }
        }
        if ($selectedValues === []) {
            foreach ($explicitSelVals as $explicitValue) {
                if (!\in_array($explicitValue, $optionValues, true)) {
                    continue;
                }

                if (!\in_array($explicitValue, $selectedValues, true)) {
                    $selectedValues[] = $explicitValue;
                }
            }
        }
        if ($selectedValues === [] && $optionValues !== []) {
            $selectedValues[] = $optionValues[0];
        }
        $selectedValue = $selectedValues[0] ?? '';
        $fieldheight = 0.0;

        if ($isListBox) {
            $fieldheight = $lineheight * (float) $this->getHTMLSelectRows($attrStr);
            $jsp = $fieldjsp;
            if ($hasMultiple) {
                $jsp['multipleSelection'] = 'true';
            }

            $opt = ['subtype' => 'Widget'];
            if ($fieldlabel !== '') {
                $opt['tu'] = $fieldlabel;
            }
            if ($selectedValue !== '') {
                $opt['v'] = $selectedValue;
            }
            $selectedIndices = [];
            foreach ($selectedValues as $selectedEntry) {
                $idx = \array_search($selectedEntry, $optionValues, true);
                if (!\is_int($idx) || \in_array($idx, $selectedIndices, true)) {
                    continue;
                }

                $selectedIndices[] = $idx;
            }
            if ($selectedIndices !== []) {
                $opt['i'] = $hasMultiple ? $selectedIndices : [$selectedIndices[0]];
            }

            /** @var TAnnotOpts $opt */
            $objid = $this->addFFListBox($name, $tpx, $fieldy, $fieldwidth, $fieldheight, $values, $opt, $jsp);
        } else {
            $opt = ['subtype' => 'Widget', 'v' => $selectedValue];
            if ($fieldlabel !== '') {
                $opt['tu'] = $fieldlabel;
            }
            $objid = $this->addFFComboBox($name, $tpx, $fieldy, $fieldwidth, $lineheight, $values, $opt, $fieldjsp);
        }
        $this->page->addAnnotRef($objid, $this->page->getPageID());
        $fieldbottom = $isListBox ? $fieldy + $fieldheight : $fieldy + $lineheight;
        $this->updateHTMLInlineControlMetrics($hrc, $fieldy, $lineheight, $fieldbottom);
        $tpx += $fieldwidth;

        if ($hrc['cellctx']['maxwidth'] > 0) {
            $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - $tpx + $hrc['cellctx']['originx']);
        }

        return '';
    }

    /**
     * Process HTML opening tag <small>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENsmall(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <span>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     *
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENspan(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tpw, $tph);
        $node = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($node === null) {
            return '';
        }

        $display = \strtolower(\trim($node['display']));
        $attribute = $node['attribute'];
        unset($node);
        if (!isset($hrc['dom'][$key])) {
            return '';
        }

        $elm = &$hrc['dom'][$key];
        if ($display === 'inline-block') {
            // Store inline-block content origin for child text local wrapping.
            $elm['x'] = $tpx;
            $elm['y'] = $tpy;
        }

        if (isset($attribute['color']) && \is_string($attribute['color']) && $attribute['color'] !== '') {
            $fgcolor = $this->getCSSColor($attribute['color']);
            if ($fgcolor !== '') {
                $elm['fgcolor'] = $fgcolor;
            }
        }

        if (isset($attribute['bgcolor']) && \is_string($attribute['bgcolor']) && $attribute['bgcolor'] !== '') {
            $bgcolor = $this->getCSSColor($attribute['bgcolor']);
            if ($bgcolor !== '') {
                $elm['bgcolor'] = $bgcolor;
            }
        }

        return '';
    }

    /**
     * Process HTML opening tag <strike>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENstrike(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <strong>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENstrong(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <sub>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENsub(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <sup>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENsup(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <table>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtable(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        if (!\is_array($hrc['dom'][$key] ?? null)) {
            return '';
        }

        unset($tph);

        $out = $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null || !isset($hrc['dom'][$key])) {
            return $out;
        }

        $width = $tpw > 0 ? $tpw : $hrc['cellctx']['maxwidth'];
        $rawTableWidth = '';
        if (isset($elm['style']['width']) && $elm['style']['width'] !== '') {
            $rawTableWidth = \trim($elm['style']['width']);
        } elseif (
            isset($elm['attribute']['width'])
            && $elm['attribute']['width'] !== ''
            && \is_string($elm['attribute']['width'])
        ) {
            $rawTableWidth = \trim($elm['attribute']['width']);
        }

        $pctMatch = [];
        if (
            $rawTableWidth !== ''
            && \preg_match('/^([0-9.+\-]+)[\t\n\x0B\f\r ]*%$/', $rawTableWidth, $pctMatch) === 1
        ) {
            $ctxWidth = $width;
            if (isset($elm['ctxmaxwidth']) && $elm['ctxmaxwidth'] > 0.0) {
                $ctxWidth = $elm['ctxmaxwidth'];
            }

            $pctValue = $pctMatch[1] ?? null;
            if (\is_numeric($pctValue)) {
                $width = \max(0.0, ($ctxWidth * (float) $pctValue) / 100.0);
            }
        }

        $cols = \max(1, $elm['cols']);
        $tableref = &$hrc['dom'][$key];
        $tableref['cols'] = $cols;
        unset($tableref);

        // Consume pre-computed column widths and spacing stored on the DOM node.
        $colwidths = isset($elm['pendingcolwidths']) ? $elm['pendingcolwidths'] : [];
        $cellspacingh = $this->getHTMLTableCellSpacingH($elm);
        $cellspacingv = $this->getHTMLTableCellSpacingV($elm);
        $cellpadding = isset($elm['pendingcellpadding']) ? $elm['pendingcellpadding'] : 0.0;
        $availableWidth = \max(0.0, $width - ($cellspacingh * \max(0, $cols + 1)));
        $colwidth = $availableWidth / $cols;

        if ($colwidths === []) {
            $colwidths = \array_fill(0, $cols, $colwidth);
        }

        // Compute actual table width from column widths + cellspacing gutters.
        $contentWidth = ($cellspacingh * ($cols + 1)) + (float) \array_sum($colwidths);
        if ($rawTableWidth !== '' && \preg_match('/^([0-9.+\-]+)[\t\n\x0B\f\r ]*%$/', $rawTableWidth) === 1) {
            // Percentage widths are already resolved against the available box;
            // keep the computed content width to avoid collapsing to tiny values.
            $width = $contentWidth;
        } else {
            $width = \min($width, $contentWidth);
        }

        // Update the block buffer width so the block-level border/background
        // wraps the actual table content, not the full container.
        if ($hrc['blockbuf'] !== []) {
            $bidx = \count($hrc['blockbuf']) - 1;
            $blockOpenKey = isset($hrc['blockbuf'][$bidx]['openkey']) ? $hrc['blockbuf'][$bidx]['openkey'] : -1;
            if ($blockOpenKey === $key) {
                $blockWidth = isset($hrc['blockbuf'][$bidx]['bw']) ? $hrc['blockbuf'][$bidx]['bw'] : $width;
                $hrc['blockbuf'][$bidx]['bw'] = \min($blockWidth, $width);
            }
        }

        // Top of the Table structure element, which includes any caption above the frame.
        $captiontopy = $tpy;
        if (isset($elm['caption-top-html']) && $elm['caption-top-html'] !== '') {
            // Use local copies for caption rendering to prevent corrupting table width.
            // resetHTMLLineCursor called during caption rendering would otherwise modify
            // the table's width via the $tpw reference parameter.
            $captpx = $tpx;
            $captpy = $tpy;
            $captpw = $width;
            $out .= $this->replayHTMLTableCaption($hrc, $elm['caption-top-html'], $key, $captpx, $captpy, $captpw);
            // Only update Y position to move past the caption; preserve original width.
            $tpy = $captpy;
        }

        $tableMinHeight = $elm['height'] > 0.0 ? $elm['height'] : 0.0;
        $rawTableHeight = '';
        if (isset($elm['style']['height']) && $elm['style']['height'] !== '') {
            $rawTableHeight = \trim($elm['style']['height']);
        } elseif (
            isset($elm['attribute']['height'])
            && $elm['attribute']['height'] !== ''
            && \is_string($elm['attribute']['height'])
        ) {
            $rawTableHeight = \trim($elm['attribute']['height']);
        }

        $heightPctMatch = [];
        if (
            $rawTableHeight !== ''
            && \preg_match('/^([0-9.+\-]+)[\t\n\x0B\f\r ]*%$/', $rawTableHeight, $heightPctMatch) === 1
        ) {
            $parentKey = $elm['parent'];
            $parentHeight = 0.0;
            $parentNode = $parentKey >= 0 ? $this->getHTMLDOMNode($hrc['dom'], $parentKey) : null;
            if ($parentNode !== null) {
                if ($parentNode['height'] > 0.0) {
                    $parentHeight = $parentNode['height'];
                }
            }

            $pctValue = $heightPctMatch[1] ?? null;
            if (\is_numeric($pctValue) && $parentHeight > 0.0) {
                $tableMinHeight = \max($tableMinHeight, ($parentHeight * (float) $pctValue) / 100.0);
            }
        }

        // Track regionoffset to account for region/page breaks after table creation.
        // When table cells are rendered later, their X positions must account for any
        // RX shifts that occurred after this table was opened (e.g., multi-column layout).
        $tableRegionoffset = $hrc['cellctx']['regionoffset'] ?? 0.0;

        $hrc['tablestack'][] = [
            'originx' => $tpx,
            'originy' => $tpy,
            'captiontopy' => $captiontopy,
            'width' => $width,
            'dir' => \strtolower(\trim($elm['dir'])),
            'cols' => $cols,
            'colwidth' => $colwidth,
            'colwidths' => $colwidths,
            'cellspacingh' => $cellspacingh,
            'cellspacingv' => $cellspacingv,
            'cellpadding' => $cellpadding,
            'collapse' => $elm['border-collapse'] === 'collapse',
            'hascellborders' => false,
            'prevrowbottom' => [],
            'rowtop' => $tpy + $cellspacingv,
            'rowheight' => 0.0,
            'minheight' => $tableMinHeight,
            'domkey' => $key,
            'colindex' => 0,
            'cells' => [],
            'occupied' => \array_fill(0, $cols, 0),
            'rowspans' => [],
            'regionoffset' => $tableRegionoffset,
            'borderbuf' => '',
            'frag' => null,
        ];

        $tpy += $cellspacingv;
        $tpw = $width;

        return $out;
    }

    /**
     * Process HTML opening tag <tablehead>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtablehead(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENtable($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Serialize a method call for a TCPDF tag (<tcpdf data="..." />).
     *
     * The payload is signed with a random key of this instance: only payloads
     * created by the same instance are accepted when the HTML is rendered.
     *
     * Format: <hlen>+<hmac>+<urlencoded-json>, where the JSON is {'m': method, 'p': params}.
     *
     * @param string $method Method name.
     * @param array<array-key, mixed> $params Method parameters.
     *
     * @return string Serialized data, or an empty string if the parameters cannot be encoded.
     */
    public function serializeHTMLTcpdfTag(string $method, array $params = []): string
    {
        $json = \json_encode(['m' => $method, 'p' => $params]);
        if ($json === false) {
            return '';
        }

        $encoded = \urlencode($json);
        $hash = $this->getHTMLTcpdfTagHash($encoded);

        return \strlen($hash) . '+' . $hash . '+' . $encoded;
    }

    /**
     * Returns the HMAC of an encoded TCPDF tag payload.
     */
    protected function getHTMLTcpdfTagHash(string $encoded): string
    {
        return \hash_hmac('sha256', $encoded, $this->htmlTcpdfTagKey);
    }

    /**
     * Parse serialized TCPDF tag data payload.
     *
     * Supported format: <hlen>+<hmac>+<urlencoded-json>
     * where JSON decodes to: {'m': string, 'p': array}.
     * Returns null when the HMAC does not match (see serializeHTMLTcpdfTag()).
     *
     * @return ?array{m: string, p: array<int, mixed>}
     */
    protected function parseHTMLTcpdfSerializedData(string $data): ?array
    {
        $hpos = \strpos($data, '+');
        if ($hpos === false || $hpos <= 0) {
            return null;
        }

        $hlen = (int) \substr($data, 0, $hpos);
        if ($hlen <= 0 || ($data[$hpos + 1 + $hlen] ?? '') !== '+') {
            return null;
        }

        $hash = \substr($data, $hpos + 1, $hlen);
        $encoded = \substr($data, $hpos + 2 + $hlen);
        if ($encoded === '' || !\hash_equals($this->getHTMLTcpdfTagHash($encoded), $hash)) {
            return null;
        }

        /** @var array<string, mixed>|null $decoded */
        $decoded = \json_decode(\urldecode($encoded), true);
        if (!isset($decoded['m']) || !\is_string($decoded['m'])) {
            return null;
        }

        $method = $decoded['m'];

        $params = [];
        if (isset($decoded['p']) && \is_array($decoded['p'])) {
            $params = \array_values($decoded['p']);
        }

        return [
            'm' => $method,
            'p' => $params,
        ];
    }

    /**
     * Check if a TCPDF HTML callback method is allowed.
     */
    protected function isAllowedHTMLTcpdfMethod(string $method): bool
    {
        if (\defined('K_ALLOWED_TCPDF_TAGS') && \is_string(\constant('K_ALLOWED_TCPDF_TAGS'))) {
            return \str_contains((string) \constant('K_ALLOWED_TCPDF_TAGS'), '|' . $method . '|');
        }

        return \in_array(\strtolower($method), ['pagebreak', 'addpage'], true);
    }

    /**
     * Returns the object drawn by a TCPDF tag method, or null to run the method
     * as a call at the tag position (see runHTMLTcpdfTagCall()).
     *
     * An object is a form XObject template (see newXObjectTemplate()) laid out
     * as an image box of the given size. The display is 'block' or 'inline';
     * valign is 'top', 'middle' or 'bottom' (inline boxes); halign is '', 'L',
     * 'C' or 'R' (block boxes, '' follows the text alignment).
     * Called once per payload; the returned object is reused.
     *
     * @param string $method Method name.
     * @param array<int, mixed> $params Method parameters.
     *
     * @return ?THTMLTcpdfObject
     */
    protected function getHTMLTcpdfTagObject(string $method, array $params): ?array
    {
        unset($method, $params);
        return null;
    }

    /**
     * Runs the method of a TCPDF tag that draws no object and returns the PDF
     * code to add at the tag position.
     *
     * Not called by render passes whose output is discarded.
     *
     * @param string $method Method name.
     * @param array<int, mixed> $params Method parameters.
     * @param float $posx Abscissa of the tag position.
     * @param float $posy Ordinate of the tag position.
     *
     * @return string PDF code.
     */
    protected function runHTMLTcpdfTagCall(string $method, array $params, float $posx, float $posy): string
    {
        unset($posx, $posy);
        /** @var callable $callback */
        $callback = [$this, $method];
        \call_user_func_array($callback, $params);

        return '';
    }

    /**
     * Replace the TCPDF tags that draw an object with the image (and block
     * container) tokens that lay the object out.
     *
     * @param array<int, string> $elm HTML tokens.
     *
     * @return array<int, string>
     */
    protected function expandHTMLTcpdfObjectTags(array $elm): array
    {
        $out = [];
        foreach ($elm as $token) {
            $next = $token[6] ?? '';
            if (\strncasecmp($token, '<tcpdf', 6) !== 0 || !\in_array($next, [' ', "\t", "\n", "\r", '/', '>'], true)) {
                $out[] = $token;
                continue;
            }

            $attr = $this->parseHTMLTagAttributeValues(\substr($token, 1, -1), 'tcpdf');
            $src = $this->getHTMLTcpdfObjectSource($attr['data'] ?? '');
            $obj = $this->htmlTcpdfObjects[$src] ?? null;
            if ($obj === null) {
                $out[] = $token;
                continue;
            }

            $img = \sprintf(
                '<img src="%s" width="%Fpt" height="%Fpt" alt="%s"',
                $src,
                $this->toPoints($obj['width']),
                $this->toPoints($obj['height']),
                $this->escapeHTMLTcpdfAttribute($attr['alt'] ?? $obj['alt']),
            );
            if ($obj['display'] !== 'block') {
                $img .= ' align="' . $obj['valign'] . '"';
            }

            foreach (['class', 'id', 'style'] as $name) {
                if (!isset($attr[$name])) {
                    continue;
                }

                $img .= ' ' . $name . '="' . $this->escapeHTMLTcpdfAttribute($attr[$name]) . '"';
            }

            $img .= ' />';
            if ($obj['display'] !== 'block') {
                $out[] = $img;
                continue;
            }

            $align = match ($obj['halign']) {
                'L' => ' style="text-align:left"',
                'C' => ' style="text-align:center"',
                'R' => ' style="text-align:right"',
                default => '',
            };
            $out[] = '<div' . $align . '>';
            $out[] = $img;
            $out[] = '</div>';
        }

        return $out;
    }

    /**
     * Escape a value for a double-quoted HTML attribute.
     */
    protected function escapeHTMLTcpdfAttribute(string $value): string
    {
        return \htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, $this->encoding);
    }

    /**
     * Returns the image source of the object drawn by a TCPDF tag payload, or
     * an empty string when the payload draws no object.
     *
     * The source carries an HMAC of this instance, so markup cannot refer to an
     * object it did not create through a TCPDF tag.
     */
    protected function getHTMLTcpdfObjectSource(string $data): string
    {
        if ($data === '') {
            return '';
        }

        if (isset($this->htmlTcpdfObjectSources[$data])) {
            return $this->htmlTcpdfObjectSources[$data];
        }

        $this->htmlTcpdfObjectSources[$data] = '';
        $tagdata = $this->parseHTMLTcpdfSerializedData($data);
        if (
            $tagdata === null
            || \in_array(\strtolower($tagdata['m']), ['pagebreak', 'addpage'], true)
            || !$this->isAllowedHTMLTcpdfMethod($tagdata['m'])
        ) {
            return '';
        }

        try {
            $obj = $this->getHTMLTcpdfTagObject($tagdata['m'], $tagdata['p']);
        } catch (\Throwable) {
            return '';
        }

        if ($obj === null || $obj['tid'] === '' || $obj['width'] <= 0.0 || $obj['height'] <= 0.0) {
            return '';
        }

        $src = 'tcpdfobj:' . $this->getHTMLTcpdfTagHash('object:' . \count($this->htmlTcpdfObjects));
        $this->htmlTcpdfObjects[$src] = $obj;
        $this->htmlTcpdfObjectSources[$data] = $src;

        return $src;
    }

    /**
     * Returns the page break mode of a tcpdf tag that calls pageBreak or addPage:
     * 'true', 'left', 'right' (from its pagebreak attribute), or null for any other tag.
     *
     * @param THTMLAttrib $elm
     */
    protected function getHTMLTcpdfPageBreakMode(array $elm): ?string
    {
        $method = '';
        $rawData = isset($elm['attribute']['data']) && \is_string($elm['attribute']['data'])
            ? $elm['attribute']['data']
            : '';
        if ($rawData !== '') {
            $tagdata = $this->parseHTMLTcpdfSerializedData($rawData);
            if ($tagdata === null || !$this->isAllowedHTMLTcpdfMethod($tagdata['m'])) {
                return null;
            }

            $method = \strtolower($tagdata['m']);
        } elseif (isset($elm['attribute']['method']) && \is_string($elm['attribute']['method'])) {
            $method = \strtolower(\trim($elm['attribute']['method']));
        }

        if ($method !== 'pagebreak' && $method !== 'addpage') {
            return null;
        }

        if (
            isset($elm['attribute']['pagebreak'])
            && \is_string($elm['attribute']['pagebreak'])
            && $elm['attribute']['pagebreak'] !== ''
        ) {
            return \strtolower(\trim($elm['attribute']['pagebreak']));
        }

        return 'true';
    }

    /**
     * Process HTML opening tag <tcpdf>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtcpdf(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null || $this->htmlDiscardDepth > 0) {
            return '';
        }
        unset($tph);

        // pageBreak and addPage are run before the tag is dispatched (see
        // getHTMLTcpdfPageBreakMode()).
        if ($this->getHTMLTcpdfPageBreakMode($elm) !== null) {
            return '';
        }

        $rawData = isset($elm['attribute']['data']) && \is_string($elm['attribute']['data'])
            ? $elm['attribute']['data']
            : '';
        if ($rawData === '') {
            return '';
        }

        $tagdata = $this->parseHTMLTcpdfSerializedData($rawData);
        if ($tagdata === null || !$this->isAllowedHTMLTcpdfMethod($tagdata['m'])) {
            return '';
        }

        try {
            $out = $this->runHTMLTcpdfTagCall($tagdata['m'], $tagdata['p'], $tpx, $tpy);
        } catch (\Throwable) {
            return '';
        }

        $this->resetHTMLLineCursor($hrc, $tpx, $tpw);

        return $out;
    }

    /**
     * Resolve the effective padding of a table cell, applying the table
     * cellpadding attribute as a per-side default.
     *
     * The HTML cellpadding attribute provides the default padding for every
     * side of the cell; each side explicitly set via CSS (padding shorthand or
     * padding-<side>) keeps its CSS value.
     *
     * @param THTMLAttrib $elm         DOM element (td/th).
     * @param float       $cellpadding Table cellpadding value in user units.
     *
     * @return array{'T': float, 'R': float, 'B': float, 'L': float}
     */
    protected function getHTMLTableCellPaddingWithDefault(array $elm, float $cellpadding): array
    {
        $padding = [
            'T' => isset($elm['padding']['T']) ? $elm['padding']['T'] : 0.0,
            'R' => isset($elm['padding']['R']) ? $elm['padding']['R'] : 0.0,
            'B' => isset($elm['padding']['B']) ? $elm['padding']['B'] : 0.0,
            'L' => isset($elm['padding']['L']) ? $elm['padding']['L'] : 0.0,
        ];
        if ($cellpadding <= 0.0) {
            return $padding;
        }

        $style = $elm['style'];
        $hasShorthand = isset($style['padding']) && \trim($style['padding']) !== '';
        $sides = ['T' => 'padding-top', 'R' => 'padding-right', 'B' => 'padding-bottom', 'L' => 'padding-left'];
        foreach ($sides as $side => $prop) {
            if ($hasShorthand || isset($style[$prop]) && \trim($style[$prop]) !== '') {
                continue;
            }

            $padding[$side] = $cellpadding;
        }

        return $padding;
    }

    /**
     * Process HTML opening tag <td>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtd(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }

        unset($tph);

        $tableCount = \count($hrc['tablestack']);
        if ($tableCount === 0) {
            return '';
        }

        $tableidx = $tableCount - 1;
        $tableStack = &$hrc['tablestack'];
        $tableNode = $tableStack[$tableidx] ?? null;
        if (!\is_array($tableNode)) {
            return '';
        }

        $table = $tableNode;

        $colindex = $this->getHTMLTableNextFreeColumn($table);
        $table['colindex'] = $colindex;
        $cols = $table['cols'];
        $remaining = \max(1, $cols - $colindex);
        $colspan = 1;
        $rowspan = 1;
        if (
            isset($elm['attribute']['colspan'])
            && $elm['attribute']['colspan'] !== ''
            && \is_numeric($elm['attribute']['colspan'])
        ) {
            $colspan = (int) $elm['attribute']['colspan'];
        }
        if (
            isset($elm['attribute']['rowspan'])
            && \is_numeric($elm['attribute']['rowspan'])
            && $elm['attribute']['rowspan'] > 0
        ) {
            $rowspan = (int) $elm['attribute']['rowspan'];
        }
        $colspan = \max(1, \min($remaining, $colspan));
        $rowspan = \max(1, $rowspan);

        if ($this->isTaggedMode()) {
            $role = $elm['value'] === 'th' ? 'TH' : 'TD';
            $attr = [];
            if ($role === 'TH') {
                // Honor an explicit scope; header cells default to column scope.
                $attr = ['O' => 'Table', 'Scope' => $this->getHTMLCellScope($elm)];
            }

            // Record the cell spans on the structure element so assistive technology can
            // reconstruct the table grid. The owner (/O /Table) is required for the span
            // attributes; the serialiser writes ColSpan/RowSpan as integers.
            if ($colspan > 1) {
                $attr['O'] = 'Table';
                $attr['ColSpan'] = (string) $colspan;
            }

            if ($rowspan > 1) {
                $attr['O'] = 'Table';
                $attr['RowSpan'] = (string) $rowspan;
            }

            // Pass through explicit header-association markup so complex tables can label
            // header cells with an id and point data cells at them. The struct-tree
            // serialiser promotes these to the StructElem /ID and /Headers entries.
            $cellId = $this->getHTMLNodeStringAttr($elm, 'id');
            if ($cellId !== '') {
                $attr['ID'] = $cellId;
            }

            $cellHeaders = $this->getHTMLNodeStringAttr($elm, 'headers');
            if ($cellHeaders !== '') {
                $attr['Headers'] = $cellHeaders;
            }

            // Keep the cell in the structure tree even when empty so the row preserves
            // its full column count and the table matrix stays regular.
            $this->beginStructElem(
                $role,
                $this->page->getPageId(),
                null,
                $attr,
                true,
                $this->getHTMLStructLang($hrc['dom'], $key),
            );
        }

        $cellx = $this->getHTMLTableColX($table, $colindex);
        $cellw = $this->getHTMLTableColSpanWidth($table, $colindex, $colspan);
        $rowtop = $table['rowtop'];
        $rawCellStyles = $this->getHTMLTableCellBorderStyles($hrc, $key);
        $cellbstyles = $rawCellStyles;
        if ($table['collapse']) {
            $expandedStyles = $this->getHTMLCollapsedTableCellBorderStyles($rawCellStyles, true, true);
            $keepTop = $rowtop <= ($table['originy'] + self::WIDTH_TOLERANCE);
            if (!$keepTop && isset($expandedStyles[0])) {
                $curTop = $expandedStyles[0];
                $hasUncoveredTop = false;
                $curTopWinsCovered = true;
                for ($idx = $colindex; $idx < ($colindex + $colspan); ++$idx) {
                    $prevBottom = $table['prevrowbottom'][$idx] ?? null;
                    if ($prevBottom === null) {
                        $hasUncoveredTop = true;
                        continue;
                    }

                    if ($this->getHTMLCollapsedPreferredBorderStyle($prevBottom, $curTop) !== $curTop) {
                        $curTopWinsCovered = false;
                    }
                }

                $keepTop = $hasUncoveredTop || $curTopWinsCovered;
            }

            $cellbstyles = $this->getHTMLCollapsedTableCellBorderStyles($rawCellStyles, $keepTop, true);
            if ($colindex > 0) {
                $leftStyle = isset($cellbstyles[3]) ? $cellbstyles[3] : null;
                if ($table['cells'] !== []) {
                    $previdx = \count($table['cells']) - 1;
                    if (isset($table['cells'][$previdx])) {
                        $prevcell = $table['cells'][$previdx];
                        $prevRightEdge = (int) $prevcell['colindex'] + (int) $prevcell['colspan'];
                        if ($prevRightEdge === $colindex) {
                            $prevstyles = $prevcell['bstyles'];
                            $rightStyle = isset($prevstyles[1]) ? $prevstyles[1] : null;

                            if ($leftStyle !== null || $rightStyle !== null) {
                                if ($rightStyle === null) {
                                    $sharedStyle = $leftStyle;
                                } elseif ($leftStyle === null) {
                                    $sharedStyle = $rightStyle;
                                } else {
                                    $sharedStyle = $this->getHTMLCollapsedPreferredVerticalBorderStyle(
                                        $rightStyle,
                                        $leftStyle,
                                        $table['dir'],
                                    );
                                }

                                $prevstyles[1] = $sharedStyle;
                                $table['cells'][$previdx]['bstyles'] = $prevstyles;
                            }
                        }
                    }
                }

                if ($table['rowspans'] !== []) {
                    foreach ($table['rowspans'] as $spanidx => $rowspanCell) {
                        if (($rowspanCell['colindex'] + $rowspanCell['colspan']) !== $colindex) {
                            continue;
                        }

                        $rightStyle = isset($rowspanCell['bstyles'][1]) ? $rowspanCell['bstyles'][1] : null;
                        if ($leftStyle === null && $rightStyle === null) {
                            break;
                        }

                        if ($rightStyle === null) {
                            $sharedStyle = $leftStyle;
                        } elseif ($leftStyle === null) {
                            $sharedStyle = $rightStyle;
                        } else {
                            $sharedStyle = $this->getHTMLCollapsedPreferredVerticalBorderStyle(
                                $rightStyle,
                                $leftStyle,
                                $table['dir'],
                            );
                        }

                        $rowspanCell['bstyles'][1] = $sharedStyle;
                        $table['rowspans'][$spanidx] = $rowspanCell;
                        break;
                    }
                }

                // Shared vertical edge is drawn only once by the leading cell.
                unset($cellbstyles[3]);
            }
        }

        // Apply table cellpadding as default on the sides without CSS padding.
        $margin = $elm['margin'];
        $padding = $this->getHTMLTableCellPaddingWithDefault($elm, $table['cellpadding']);
        $elm['padding'] = $padding;

        $marginL = $margin['L'] ?? 0.0;
        $marginR = $margin['R'] ?? 0.0;
        $marginT = $margin['T'] ?? 0.0;
        $paddingL = $padding['L'];
        $paddingR = $padding['R'];
        $paddingT = $padding['T'];

        $originx = $cellx + $marginL + $paddingL;
        $originy = $rowtop + $marginT + $paddingT;
        $maxwidth = \max(0.0, $cellw - $marginL - $marginR - $paddingL - $paddingR);

        $prevCellCtx = $hrc['cellctx'];
        $bcellctx = &$hrc['bcellctx'];
        $bcellctx[] = [
            'originx' => $prevCellCtx['originx'],
            'originy' => $prevCellCtx['originy'],
            'maxwidth' => $prevCellCtx['maxwidth'],
            'maxheight' => $prevCellCtx['maxheight'],
            'lineadvance' => $prevCellCtx['lineadvance'],
            'linebottom' => $prevCellCtx['linebottom'],
            'lineascent' => $prevCellCtx['lineascent'],
            'linewordspacing' => $prevCellCtx['linewordspacing'],
            'linewrapped' => $prevCellCtx['linewrapped'],
            'rowtop' => $rowtop,
            'cellx' => $cellx,
            'cellw' => $cellw,
            'colindex' => $colindex,
            'colspan' => $colspan,
            'padding' => $padding,
            'margin' => $margin,
            'bstyles' => $cellbstyles,
            'fillstyle' => $this->getHTMLTableCellFillStyle($hrc, $key),
            'rowspan' => $rowspan,
            'minheight' => $elm['height'] > 0 ? $elm['height'] : 0.0,
            'valign' => \strtolower(\trim($elm['valign'])),
            'buffer' => '',
        ];
        if (($table['frag'] ?? null) !== null) {
            // A cell of a row split over the pages keeps one buffer per part of the row.
            $lastcell = \array_key_last($bcellctx);
            $bcellctx[$lastcell]['frag'] = true;
            $bcellctx[$lastcell]['segindex'] = 0;
            $bcellctx[$lastcell]['segbuffers'] = [];
        }

        $cellctx = &$hrc['cellctx'];
        $cellCtx = $cellctx;
        $cellctx = \array_merge($cellCtx, [
            'originx' => $originx,
            'originy' => $originy,
            'maxwidth' => $maxwidth,
            'lineoriginx' => $originx,
            'lineadvance' => 0.0,
            'linebottom' => 0.0,
            'lineascent' => 0.0,
            'lineascentnolookahead' => false,
            'linewordspacing' => 0.0,
            'linewrapped' => false,
            'textindentapplied' => false,
            'firstlineinset' => 0.0,
            'pendingblockmarginb' => 0.0,
        ]);

        $tpx = $originx;
        $tpy = $originy;
        $tpw = $maxwidth;

        $table['colindex'] += $colspan;

        if ($rowspan > 1) {
            for ($idx = $colindex; $idx < ($colindex + $colspan); ++$idx) {
                $table['occupied'][$idx] = \max($table['occupied'][$idx] ?? 0, $rowspan);
            }
        }

        $tableStack[$tableidx] = $table;

        return '';
    }

    /**
     * Process HTML opening tag <textarea>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     *
     * @throws \Com\Tecnick\File\Exception
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Com\Tecnick\Pdf\Image\Exception
     * @throws \Com\Tecnick\Pdf\Page\Exception
     * @throws \Com\Tecnick\Unicode\Exception
     * @throws PdfException
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtextarea(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($elm === null) {
            return '';
        }
        unset($tph);
        $attr = $elm['attribute'];
        $name = isset($attr['name']) && \is_string($attr['name'])
            ? $attr['name']
            : 'textarea_' . \count($this->tagvspaces);
        $value = isset($attr['value']) && \is_string($attr['value']) ? $attr['value'] : '';
        $fieldlabel = $this->getHTMLLabelTextForControl($hrc, $key);
        $fieldelm = $elm;
        $fieldjsp = $this->getHTMLFormFieldJSProperties($attr, 'textarea', $fieldelm);
        $lineheight = $this->getHTMLLineAdvance($hrc, $key);
        $rows = $this->getHTMLTextareaRows($attr);
        $maxwidth = $tpw > 0 ? $tpw : $hrc['cellctx']['maxwidth'];
        $explicitwidth = $this->getHTMLElementExplicitWidth($elm, $maxwidth);
        $fieldwidth = $explicitwidth > 0 ? $explicitwidth : $maxwidth;
        $hasCols = $explicitwidth <= 0 && isset($attr['cols']) && \is_numeric($attr['cols']);
        if ($hasCols) {
            // Use the current font metrics to map HTML cols to a character-based field width.
            $cols = \max(1, (int) $attr['cols']);
            $fieldwidth = $this->getStringWidth(\str_repeat('0', $cols));
            if ($maxwidth > 0 && $fieldwidth > $maxwidth) {
                $fieldwidth = $maxwidth;
            }
        }
        $fieldheight = $lineheight * $rows;

        $fieldtop = $tpy + $this->getHTMLBaselineOffset($hrc, $key);
        $fieldy = $fieldtop;
        if ($fieldheight > ($lineheight + self::WIDTH_TOLERANCE)) {
            $font = $this->getHTMLFontMetric($hrc, $key);
            $curAscent = isset($font['ascent']) && \is_numeric($font['ascent'])
                ? $this->toUnit((float) $font['ascent'])
                : 0.0;
            if ($hrc['cellctx']['lineascent'] <= 0) {
                $lineascent = $this->measureHTMLInlineRunMaxAscent($hrc, $key);
                if ($lineascent <= 0.0) {
                    $lineascent = $curAscent;
                }

                $hrc['cellctx']['lineascent'] = $lineascent;
            }

            $lineascent = $hrc['cellctx']['lineascent'];
            if ($lineascent < $curAscent) {
                $lineascent = $curAscent;
                $hrc['cellctx']['lineascent'] = $lineascent;
            }

            // Inline textarea baseline sits on the control's bottom edge in browsers.
            // Clamp to line top to avoid upward overlap in conservative PDF flow.
            $targetY = $fieldtop + $lineascent - $fieldheight;
            $fieldy = \max($fieldtop, $targetY);
        }

        $opt = ['subtype' => 'Widget', 'v' => $value];
        if ($fieldlabel !== '') {
            $opt['tu'] = $fieldlabel;
        }
        $jsp = \array_merge($fieldjsp, ['multiline' => 'true']);
        $objid = $this->addFFText($name, $tpx, $fieldy, $fieldwidth, $fieldheight, $opt, $jsp);
        $this->page->addAnnotRef($objid, $this->page->getPageID());
        $this->updateHTMLInlineControlMetrics($hrc, $fieldtop, $lineheight, $fieldy + $fieldheight);
        $tpx += $fieldwidth;

        if ($hrc['cellctx']['maxwidth'] > 0) {
            $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - $tpx + $hrc['cellctx']['originx']);
        }

        return '';
    }

    /**
     * Process HTML opening tag <th>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENth(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        if (!\is_array($hrc['dom'][$key] ?? null)) {
            return '';
        }

        $elm = &$hrc['dom'][$key];

        $hasTextAlignOverride =
            isset($elm['style']['text-align']) && $elm['style']['text-align'] !== ''
            || isset($elm['attribute']['align']) && $elm['attribute']['align'] !== '';
        if (!$hasTextAlignOverride) {
            $elm['align'] = 'C';
        }

        $hasWeightOverride =
            isset($elm['style']['font-weight']) && $elm['style']['font-weight'] !== ''
            || isset($elm['style']['font']) && $elm['style']['font'] !== '';
        $fontstyle = $elm['fontstyle'] ?? '';
        if (!$hasWeightOverride && !\str_contains($fontstyle, 'B')) {
            $elm['fontstyle'] = $fontstyle . 'B';
        }

        return $this->parseHTMLTagOPENtd($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <thead>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENthead(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENtablehead($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <tfoot>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtfoot(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <tr>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtr(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($key, $tph);

        $tableCount = \count($hrc['tablestack']);
        if ($tableCount === 0) {
            return '';
        }

        $tableidx = $tableCount - 1;
        $tableStack = &$hrc['tablestack'];
        $tableNode = $tableStack[$tableidx] ?? null;
        if (!\is_array($tableNode)) {
            return '';
        }

        if ($this->isTaggedMode()) {
            $this->beginStructElem('TR', $this->page->getPageId());
        }

        $table = $tableNode;
        $table['rowtop'] = $tpy;
        $table['rowheight'] = 0.0;
        $table['colindex'] = 0;
        $table['cells'] = [];
        $tableStack[$tableidx] = $table;
        $tableOriginX = $table['originx'];
        $tableWidth = $table['width'];
        $this->resetHTMLTableCursor($hrc, $tpx, $tpw, [
            'originx' => $tableOriginX,
            'width' => $tableWidth,
        ]);

        return '';
    }

    /**
     * Process HTML opening tag <tt>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENtt(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <code>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENcode(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagOPENtt($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML opening tag <u>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENu(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML opening tag <ul>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagOPENul(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);

        $currentElm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if ($currentElm === null) {
            return '';
        }

        $parentKey = $currentElm['parent'];
        $parentElm = $parentKey >= 0 ? $this->getHTMLDOMNode($hrc['dom'], $parentKey) : null;

        $parentIsLi = $parentElm !== null && $parentElm['value'] === 'li';
        $inheritsListStyle =
            isset($currentElm['style']['list-style'])
            && \strtolower(\trim($currentElm['style']['list-style'])) === 'inherit';
        $inheritsLStyType =
            isset($currentElm['style']['list-style-type'])
            && \strtolower(\trim($currentElm['style']['list-style-type'])) === 'inherit';
        $lineAdvanceCtx = $hrc['cellctx']['lineadvance'];
        if (
            $parentIsLi
            && ($inheritsListStyle || $inheritsLStyType)
            && ($tpx > ($hrc['cellctx']['originx'] + self::WIDTH_TOLERANCE) || $lineAdvanceCtx > self::WIDTH_TOLERANCE)
        ) {
            $baseOriginX = $hrc['cellctx']['originx'];
            // The nested list starts at the list-item text column, not at the inline
            // cursor: text already rendered on the current line must not shift it.
            $lineStartX = $hrc['cellctx']['lineoriginx'];
            $this->moveHTMLToNextLine($hrc, $key, $tpx, $tpy, $tpw);
            // Nested lists inside <li> should continue from the current list-item
            // text column (browser-like), not from the parent list block origin.
            if ($lineStartX > ($baseOriginX + self::WIDTH_TOLERANCE)) {
                $delta = $lineStartX - $baseOriginX;
                $hrc['cellctx']['originx'] = $lineStartX;
                $hrc['cellctx']['maxwidth'] = \max(0.0, $hrc['cellctx']['maxwidth'] - $delta);
                $tpx = $lineStartX;
                if ($hrc['cellctx']['maxwidth'] > 0) {
                    $tpw = \max(0.0, $hrc['cellctx']['maxwidth'] - ($tpx - $hrc['cellctx']['originx']));
                }
            }
        }

        $out = $this->openHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        $this->pushHTMLList($hrc, $key, false);

        return $out;
    }

    // FUNCTIONS TO PROCESS HTML CLOSING TAGS

    /**
     * Placeholder for closing-tag handlers.
     */
    /**
     * Process HTML closing tag </a>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEa(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return '';
        }

        $value = \strtolower($elm['value']);

        if ($value === 'a') {
            $hadlink = $this->getCurrentHTMLLink($hrc) !== '';
            $this->popHTMLLink($hrc);
            if ($this->isTaggedMode() && $hadlink) {
                $this->endStructElem();
            }
        }

        return '';
    }

    /**
     * Process HTML closing tag </b>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEb(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </button>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEbutton(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </blockquote>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEblockquote(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </body>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEbody(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </br>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEbr(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </caption>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEcaption(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </col>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEcol(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </colgroup>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEcolgroup(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </dd>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEdd(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </del>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEdel(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </figure>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEfigure(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </figcaption>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEfigcaption(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </div>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEdiv(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </dl>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEdl(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </dt>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEdt(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </em>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEem(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </font>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEfont(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </form>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEform(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </h1>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEh1(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </h2>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEh2(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </h3>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEh3(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </h4>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEh4(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </h5>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEh5(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </h6>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEh6(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEh1($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </hr>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEhr(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </i>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEi(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </img>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEimg(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </input>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEinput(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </label>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSElabel(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </li>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEli(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        // closeHTMLBlock calls endStructElem() once (pops LBody when pdfuaMode is active).
        $out = $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        if ($this->isTaggedMode()) {
            // Pop the LI that was opened by openHTMLBlock.
            $this->endStructElem();
        }

        $saved = \array_pop($hrc['listack']);
        if ($saved !== null) {
            $hrc['cellctx']['originx'] = $saved['originx'];
            $hrc['cellctx']['maxwidth'] = $saved['maxwidth'];
            $tpx = $saved['originx'];
            $tpw = $saved['maxwidth'];
        }

        // An item with no inline content leaves its marker inset unconsumed.
        $hrc['cellctx']['firstlineinset'] = 0.0;

        return $out;
    }

    /**
     * Process HTML closing tag </marker>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEmarker(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </ol>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEol(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        $this->popHTMLList($hrc);

        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </optgroup>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEoptgroup(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </option>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEoption(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </output>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEoutput(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </p>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEp(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </pre>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEpre(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        $hrc['prelevel'] = \max(0, $hrc['prelevel'] - 1);
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }

    /**
     * Process HTML closing tag </s>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEs(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </select>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEselect(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </small>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEsmall(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </span>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEspan(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </strike>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEstrike(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </strong>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEstrong(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </sub>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEsub(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </sup>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEsup(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </table>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtable(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);

        if ($hrc['tablestack'] === []) {
            return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
        }

        $table = \array_pop($hrc['tablestack']);

        $tablebottom = \max($tpy, $table['rowtop']);
        $tpx = $table['originx'];
        $tpw = $table['width'];

        $out = '';

        $tableheight = \max(0.0, $tablebottom - $table['originy']);
        $tablebstyles = [];
        $tablekey = $key;
        if ($tableheight > 0.0) {
            // Use opening <table> styles for outer frame/fill.
            // Closing nodes may inherit unrelated styles from ancestors.
            $parentKey = $hrc['dom'][$key]['parent'] ?? null;
            if (\is_int($parentKey) && isset($hrc['dom'][$parentKey])) {
                $tablekey = $parentKey;
            }

            $tablebstyles = $this->getHTMLTableCellBorderStyles($hrc, $tablekey);
        }

        $borders = $table['borderbuf'] ?? '';
        foreach ($table['rowspans'] as $cell) {
            $height = $cell['usedheight'] > 0.0 ? $cell['usedheight'] : $cell['contenth'];
            $out .= $this->renderHTMLTableCell(
                $cell['cellx'],
                $cell['rowtop'],
                $cell['cellw'],
                $height,
                $cell['contenth'],
                $cell['valign'],
                [],
                $cell['fillstyle'],
                $cell['buffer'],
            );
            $borders .= $this->renderHTMLTableCellBorders(
                $cell['cellx'],
                $cell['rowtop'],
                $cell['cellw'],
                $height,
                $this->sliceHTMLCellBorderStyles($cell['bstyles'], $cell['continued'] ?? false, false),
            );
        }

        // The cell borders are written after every cell fill of the table.
        $out .= $borders;

        if ($tableheight > 0.0 && $tablebstyles !== []) {
            // Draw table frame after cell content for crisp outer edges.
            $out .= $this->renderHTMLTableCell(
                $table['originx'],
                $table['originy'],
                $table['width'],
                $tableheight,
                $tableheight,
                'top',
                $tablebstyles,
                null,
                '',
            );
        }

        if (
            isset($hrc['dom'][$tablekey]['caption-bottom-html'])
            && $hrc['dom'][$tablekey]['caption-bottom-html'] !== ''
        ) {
            // Use local copies for caption rendering to prevent corrupting table width.
            // resetHTMLLineCursor called during caption rendering would otherwise modify
            // the coordinates via reference parameters.
            $captpx = $tpx;
            $captpy = $tpy;
            $captpw = $tpw;
            $out .= $this->replayHTMLTableCaption(
                $hrc,
                $hrc['dom'][$tablekey]['caption-bottom-html'],
                $tablekey,
                $captpx,
                $captpy,
                $captpw,
            );
            // Update cursor position to move past the caption.
            $tpx = $captpx;
            $tpy = $captpy;
            $tpw = $captpw;
        }

        if ($this->isTaggedMode() && $tableheight > 0.0) {
            // Record the box on the open Table element before closeHTMLBlock() ends it.
            // The top and bottom are taken from the captions when present, as they are
            // children of the Table element. Flip to the bottom-left user space origin.
            $boxtop = \min($table['captiontopy'], $table['originy']);
            $boxbottom = \max($tablebottom, $tpy);
            $pageheight = $this->page->getPage()['height'];
            $this->setPdfUaStructElemBBox([
                $this->toPoints($table['originx']),
                $this->toPoints($pageheight - $boxbottom),
                $this->toPoints($table['originx'] + $table['width']),
                $this->toPoints($pageheight - $boxtop),
            ], 'Table');
        }

        // Emit buffered table background/content first, then overlay the
        // table frame/caption so outer borders stay visible above fills.
        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw) . $out;
    }

    /**
     * Process HTML closing tag </tablehead>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtablehead(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEtable($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </tcpdf>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtcpdf(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </td>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtd(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        $elm = $this->getHTMLDOMNode($hrc['dom'], $key);
        if (!\is_array($elm)) {
            return '';
        }

        unset($tph);

        $tableidx = \count($hrc['tablestack']) - 1;
        $cellctx = \array_pop($hrc['bcellctx']);
        if ($tableidx < 0 || $cellctx === null) {
            return '';
        }

        // Use the box metrics resolved when the cell was opened: they already
        // include the table cellpadding attribute applied as a per-side default.
        $cellPaddingB = $cellctx['padding']['B'];
        $cellMarginB = $cellctx['margin']['B'];
        // Only add trailing line advance when inline content is still present
        // on the current line. Block-only content (e.g. nested tables) already
        // updates the vertical cursor and must not add an extra blank line here.
        $lineOriginX = $hrc['cellctx']['originx'];
        $hasinlinecontent = $tpx > ($lineOriginX + self::WIDTH_TOLERANCE);
        $lineAdvance = $hasinlinecontent ? $this->getCurrentHTMLLineAdvance($hrc, $key) : 0.0;
        $cellbottom = $tpy + $lineAdvance + $cellPaddingB + $cellMarginB;
        $contenth = \max(0.0, $cellbottom - $cellctx['rowtop']);
        // The minimum height is resolved from the opening tag.
        $rowheight = \max($contenth, $cellctx['minheight']);
        $table = $hrc['tablestack'][$tableidx] ?? null;
        if ($table === null) {
            return '';
        }

        if ($this->shouldHideHTMLEmptyTableCell($table, $elm, $cellctx)) {
            $cellctx['bstyles'] = [];
            $cellctx['fillstyle'] = null;
        }
        if ($cellctx['bstyles'] !== []) {
            $table['hascellborders'] = true;
        }
        if ($cellctx['rowspan'] > 1) {
            $table['rowspans'][] = [
                'cellx' => $cellctx['cellx'],
                'cellw' => $cellctx['cellw'],
                'colindex' => $cellctx['colindex'],
                'colspan' => $cellctx['colspan'],
                'rowtop' => $cellctx['rowtop'],
                'rowsremaining' => $cellctx['rowspan'],
                'usedheight' => 0.0,
                'contenth' => $rowheight,
                'valign' => $cellctx['valign'],
                'bstyles' => $cellctx['bstyles'],
                'fillstyle' => $cellctx['fillstyle'],
                'buffer' => $cellctx['buffer'],
            ];
        } elseif (($cellctx['frag'] ?? false) && ($table['frag'] ?? null) !== null) {
            // A cell of a split row: its parts are painted with the row (see
            // closeHTMLFragmentedRow()), and the next cell starts on the first part.
            $segindex = $cellctx['segindex'] ?? 0;
            $segbuffers = $cellctx['segbuffers'] ?? [];
            $segbuffers[$segindex] = $cellctx['buffer'];
            $table['cells'][] = [
                'cellx' => $cellctx['cellx'],
                'cellw' => $cellctx['cellw'],
                'colindex' => $cellctx['colindex'],
                'colspan' => $cellctx['colspan'],
                'contenth' => $contenth,
                'valign' => $cellctx['valign'],
                'bstyles' => $cellctx['bstyles'],
                'fillstyle' => $cellctx['fillstyle'],
                'buffer' => '',
                'segbuffers' => $segbuffers,
                'lastseg' => $segindex,
                'lastbottom' => $cellbottom,
                'minheight' => $cellctx['minheight'],
            ];
            $first = $table['frag']['segments'][0] ?? null;
            if ($first !== null) {
                $this->setCurrentPage($first['pid']);
                $this->page->selectRegion($first['region']);
            }
        } else {
            $table['cells'][] = [
                'cellx' => $cellctx['cellx'],
                'cellw' => $cellctx['cellw'],
                'colindex' => $cellctx['colindex'],
                'colspan' => $cellctx['colspan'],
                'contenth' => $contenth,
                'valign' => $cellctx['valign'],
                'bstyles' => $cellctx['bstyles'],
                'fillstyle' => $cellctx['fillstyle'],
                'buffer' => $cellctx['buffer'],
            ];
            $table['rowheight'] = \max($table['rowheight'], $rowheight);
        }
        $hrc['tablestack'][$tableidx] = $table;

        $hrc['cellctx']['originx'] = $cellctx['originx'];
        $hrc['cellctx']['originy'] = $cellctx['originy'];
        $hrc['cellctx']['maxwidth'] = $cellctx['maxwidth'];
        $hrc['cellctx']['maxheight'] = $cellctx['maxheight'];
        $hrc['cellctx']['lineadvance'] = $cellctx['lineadvance'];
        $hrc['cellctx']['linebottom'] = $cellctx['linebottom'];
        $hrc['cellctx']['lineascent'] = $cellctx['lineascent'];
        $hrc['cellctx']['linewordspacing'] = $cellctx['linewordspacing'];
        $hrc['cellctx']['linewrapped'] = $cellctx['linewrapped'];

        $tpy = $cellctx['rowtop'];
        $tpx = $this->getHTMLTableColX($table, $table['colindex']);
        $tpw = \max(0.0, $table['width'] - ($tpx - $table['originx']));

        if ($this->isTaggedMode()) {
            $this->endStructElem();
        }

        return '';
    }

    /**
     * Process HTML closing tag </textarea>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtextarea(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </th>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEth(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEtd($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </thead>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEthead(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEtablehead($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </tfoot>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtfoot(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </tr>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     *
     * @throws \Com\Tecnick\Pdf\Font\Exception
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtr(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);

        $tableidx = \count($hrc['tablestack']) - 1;
        $table = $hrc['tablestack'][$tableidx] ?? null;
        if ($tableidx < 0 || !\is_array($table)) {
            return '';
        }

        if (($table['frag'] ?? null) !== null) {
            return $this->closeHTMLFragmentedRow($hrc, $tableidx, $tpx, $tpy, $tpw);
        }

        $rowheight = $table['rowheight'];
        foreach ($table['rowspans'] as $cell) {
            $remainingHeight = \max(0.0, $cell['contenth'] - $cell['usedheight']);
            $rowsremaining = \max(1, $cell['rowsremaining']);
            $rowheight = \max($rowheight, $remainingHeight / $rowsremaining);
        }
        if ($rowheight <= 0) {
            $curfont = $this->font->getCurrentFont();
            $fontHeight = $curfont['height'];
            $rowheight = $this->toUnit($fontHeight);
        }

        // Enforce explicit table height by expanding the final row when needed.
        // This gives vertical-align (e.g. middle/bottom) usable free space.
        $tableDomKey = $table['domkey'];
        $tableMinHeight = $table['minheight'];
        if ($tableMinHeight > 0.0 && isset($hrc['dom'][$tableDomKey])) {
            $rowOpenKey = $hrc['dom'][$key]['parent'] ?? null;
            if (\is_int($rowOpenKey) && $rowOpenKey > 0) {
                $trids = $this->getHTMLDOMNode($hrc['dom'], $tableDomKey)['trids'] ?? [];
                if ($trids !== []) {
                    $lastTrKey = \array_pop($trids);
                    if ($lastTrKey === $rowOpenKey) {
                        $currentHeight = $table['rowtop'] + $rowheight + $table['cellspacingv'] - $table['originy'];
                        if ($currentHeight < $tableMinHeight) {
                            $rowheight += $tableMinHeight - $currentHeight;
                        }
                    }
                }
            }
        }

        $tpy = $table['rowtop'] + $rowheight + $table['cellspacingv'];

        // Fills and contents are written now; the borders are collected in the
        // table border buffer, written over the fills of the following rows.
        $out = '';
        if ($table['cells'] !== []) {
            foreach ($table['cells'] as $cell) {
                $out .= $this->renderHTMLTableCell(
                    $cell['cellx'],
                    $table['rowtop'],
                    $cell['cellw'],
                    $rowheight,
                    $cell['contenth'],
                    $cell['valign'],
                    [],
                    $cell['fillstyle'],
                    $cell['buffer'],
                );
                $table['borderbuf'] =
                    ($table['borderbuf'] ?? '')
                    . $this->renderHTMLTableCellBorders(
                        $cell['cellx'],
                        $table['rowtop'],
                        $cell['cellw'],
                        $rowheight,
                        $cell['bstyles'],
                    );
            }
        }

        $rowspans = [];
        $completedRowspans = [];
        foreach ($table['rowspans'] as $cell) {
            $cellspacing = $cell['rowsremaining'] > 1 ? $table['cellspacingv'] : 0.0;
            $cell['usedheight'] += $rowheight + $cellspacing;
            --$cell['rowsremaining'];
            if ($cell['rowsremaining'] <= 0) {
                $completedRowspans[] = $cell;
                $out .= $this->renderHTMLTableCell(
                    $cell['cellx'],
                    $cell['rowtop'],
                    $cell['cellw'],
                    $cell['usedheight'],
                    $cell['contenth'],
                    $cell['valign'],
                    [],
                    $cell['fillstyle'],
                    $cell['buffer'],
                );
                $table['borderbuf'] =
                    ($table['borderbuf'] ?? '')
                    . $this->renderHTMLTableCellBorders(
                        $cell['cellx'],
                        $cell['rowtop'],
                        $cell['cellw'],
                        $cell['usedheight'],
                        $this->sliceHTMLCellBorderStyles($cell['bstyles'], $cell['continued'] ?? false, false),
                    );
                continue;
            }

            $rowspans[] = $cell;
        }

        foreach ($table['occupied'] as $idx => $remaining) {
            if ($remaining <= 0) {
                continue;
            }

            $table['occupied'][$idx] = $remaining - 1;
        }

        $prevRowBottom = [];
        $tableCells = $table['cells'];
        foreach ($tableCells as $cell) {
            if (!isset($cell['bstyles'][2])) {
                continue;
            }

            $bottomStyle = $cell['bstyles'][2];
            $start = (int) $cell['colindex'];
            $span = (int) $cell['colspan'];
            for ($idx = $start; $idx < ($start + $span); ++$idx) {
                $prevBottomStyle = $prevRowBottom[$idx] ?? null;
                if (!\is_array($prevBottomStyle)) {
                    $prevRowBottom[$idx] = $bottomStyle;
                    continue;
                }

                $prevRowBottom[$idx] = $this->getHTMLCollapsedPreferredBorderStyle($prevBottomStyle, $bottomStyle);
            }
        }

        foreach ($completedRowspans as $cell) {
            if (!isset($cell['bstyles'][2])) {
                continue;
            }

            $bottomStyle = $cell['bstyles'][2];
            $start = (int) $cell['colindex'];
            $span = (int) $cell['colspan'];
            for ($idx = $start; $idx < ($start + $span); ++$idx) {
                $prevBottomStyle = $prevRowBottom[$idx] ?? null;
                if (!\is_array($prevBottomStyle)) {
                    $prevRowBottom[$idx] = $bottomStyle;
                    continue;
                }

                $prevRowBottom[$idx] = $this->getHTMLCollapsedPreferredBorderStyle($prevBottomStyle, $bottomStyle);
            }
        }

        $table['rowtop'] = $tpy;
        $table['rowheight'] = 0.0;
        $table['colindex'] = 0;
        $table['cells'] = [];
        $table['rowspans'] = $rowspans;
        $table['prevrowbottom'] = $prevRowBottom;
        $tableStack = &$hrc['tablestack'];
        $tableStack[$tableidx] = $table;
        $tableOriginX = $table['originx'];
        $tableWidth = $table['width'];
        $this->resetHTMLTableCursor($hrc, $tpx, $tpw, [
            'originx' => $tableOriginX,
            'width' => $tableWidth,
        ]);

        if ($this->isTaggedMode()) {
            $this->endStructElem();
        }

        return $out;
    }

    /**
     * Process HTML closing tag </tt>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEtt(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </u>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEu(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($hrc, $key, $tpx, $tpy, $tpw, $tph);
        return '';
    }

    /**
     * Process HTML closing tag </code>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEcode(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        return $this->parseHTMLTagCLOSEtt($hrc, $key, $tpx, $tpy, $tpw, $tph);
    }

    /**
     * Process HTML closing tag </ul>.
     *
     * @param THTMLRenderContext $hrc HTML render context.
     * @param int    $key DOM array key.
     * @param float  $tpx Abscissa of upper-left corner.
     * @param float  $tpy Ordinate of upper-left corner.
     * @param float  $tpw Width.
     * @param float  $tph Height.
     *
     * @return string PDF code.
     * @throws \Throwable
     */
    protected function parseHTMLTagCLOSEul(
        array &$hrc,
        int $key,
        float &$tpx,
        float &$tpy,
        float &$tpw,
        float &$tph,
    ): string {
        unset($tph);
        $this->popHTMLList($hrc);

        return $this->closeHTMLBlock($hrc, $key, $tpx, $tpy, $tpw);
    }
}
