# Shaped Text

Back to root overview: [README.md](../README.md#in-depth-documentation)

Complex scripts (Devanagari, Bengali, Tamil, Thai, Khmer, Myanmar, Arabic and many others) need OpenType shaping: glyph substitutions (conjuncts, ligatures, contextual forms), reordering, and mark positioning. The text methods of this library map one character to one glyph, so they do not shape text.

A shaping engine running in the application can do it instead. Its output, a list of positioned glyphs, is passed to the library as a `ShapedRun` and drawn with `getShapedTextLine()` or `addShapedTextLine()`. The library draws the glyphs at the given positions and keeps the text extractable. It does not depend on, detect, or configure any engine: a few lines of adapter code convert the engine output to the data described here.

- [Requirements](#requirements)
- [Data Contract](#data-contract)
- [Drawing](#drawing)
- [Text Extraction](#text-extraction)
- [Writing an Adapter](#writing-an-adapter)
- [Conformance Modes](#conformance-modes)
- [Limits](#limits)

## Requirements

- The current font is a `TrueTypeUnicode` font (a font whose text is written as glyph indices). Other font types raise a `Com\Tecnick\Pdf\Exception`.
- The font definition was converted from the same font program file the engine shaped with. Glyph indices differ between versions of a font, so a run shaped with another file draws wrong glyphs. The library only checks that every glyph index is lower than the glyph count of the program.
- The font program file (`.z`) of the definition is readable: glyph widths and the units per em are read from it.

## Data Contract

The types are in the `Com\Tecnick\Pdf\Shaping` namespace.

### ShapedGlyph

One glyph as placed by the engine. All values are validated when the object is created.

| Property | Type | Meaning |
|----------|------|---------|
| `gid` | `int` | Glyph index in the font program, 0 to 65535. |
| `xAdvance` | `float` | Horizontal pen advance after the glyph. |
| `xOffset` | `float` | Horizontal offset of the glyph from the pen, right positive. Default 0. |
| `yOffset` | `float` | Vertical offset of the glyph from the pen, up positive. Default 0. |
| `yAdvance` | `float` | Vertical pen advance after the glyph, up positive. Default 0. |
| `text` | `?string` | UTF-8 text the glyph extracts as, `''` for none. Used by `ShapedRun::fromGlyphTexts()`. |
| `cluster` | `?int` | Position of the first character of the glyph cluster in the text given to the engine. Used by `ShapedRun::fromClusters()`. |

Numbers must be finite. A text must be valid UTF-8 without U+0000, U+FEFF or U+FFFE. A cluster must not be negative.

### Geometry

- Glyphs are listed in drawing order, left to right on the page, for left-to-right and right-to-left text.
- The pen starts at the run origin on the baseline. Each glyph is drawn at the pen position plus its offset, then the pen moves by its advance.
- x grows to the right and y grows upwards.
- Writing is horizontal.
- The glyphs are written to the content stream in reading order (see `getReadingOrder()`), as ISO 32000-1 14.8.2.3.3 requires for show strings. The drawing does not depend on it.

```
         yOffset
            ^   [glyph]
            |   /
  pen ------+--> xOffset
  (baseline)
  |<----- xAdvance ----->| next pen position
```

### ShapedRun

A run of glyphs drawn with one font. It is built with one of two named constructors.

```php
ShapedRun::fromGlyphTexts(
    array $glyphs,
    string $text = '',
    float $unitsPerEm = 0,
    bool $rightToLeft = false,
): ShapedRun
```

Every glyph has `text` set and no `cluster`. Each glyph extracts as its text. `$text` is the logical text of the run, in reading order; when given, it is written as the replacement text of the whole run (see [Text Extraction](#text-extraction)). The reading order is the drawing order, or its reverse when `$rightToLeft` is true.

```php
ShapedRun::fromClusters(
    array $glyphs,
    string $text,
    ClusterUnit $unit,
    float $unitsPerEm = 0,
    int $clusterOffset = 0,
): ShapedRun
```

Every glyph has `cluster` set and no `text`. `$text` is required. The text of each glyph is derived from the clusters (rules below). The reading order is the order of the cluster values, and the drawing order for equal values, so a right-to-left run needs no extra argument.

Arguments:

- `$glyphs`: the glyphs in drawing order. At least one.
- `$unitsPerEm`: the number of run units in one em. `0` means the units per em of the font program, for engines that report unscaled font units. An engine that reports scaled values gives its scale, for example `12` for positions in points of a 12 point font.
- `$unit`: the unit of the cluster values (`ClusterUnit`):
  - `ClusterUnit::Utf8Byte`: byte offset in the UTF-8 text;
  - `ClusterUnit::Utf16CodeUnit`: offset in UTF-16 code units;
  - `ClusterUnit::Codepoint`: index of the Unicode codepoint.
- `$clusterOffset`: the position of the run text in the text given to the engine, in the cluster unit. It is subtracted from every cluster value. An engine that shapes one part of a longer paragraph reports clusters relative to the whole paragraph; this value converts them to positions in the run text.

Getters: `getGlyphs()`, `getGlyphTexts()` (the text of each glyph, in drawing order), `getReadingOrder()` (the positions of the glyphs in `getGlyphs()`, in reading order), `getText()`, `getUnitsPerEm()`, `getAdvance()` (sum of `xAdvance`, in run units).

Errors raise a `Com\Tecnick\Pdf\Exception` with the index of the faulty glyph.

### Cluster Rules

For `fromClusters()`:

1. Every cluster value minus `$clusterOffset` must be the start of a character of `$text` in the given unit. A value outside the text, inside a multi-byte UTF-8 sequence, or between the two code units of a surrogate pair is rejected.
2. The cluster boundaries are the distinct cluster values. A cluster spans the text from its value to the next boundary, or to the end of the text. The text before the smallest boundary joins the first cluster.
3. The whole cluster text goes to the first glyph of the cluster in drawing order. The other glyphs of the cluster extract as `''`.

Examples with the text `abcd` and UTF-8 byte clusters:

| Clusters in drawing order | Glyph texts |
|---------------------------|-------------|
| `0, 2, 3` (a ligature of `ab`) | `ab`, `c`, `d` |
| `3, 2, 0` (right to left) | `d`, `c`, `ab` |
| `0, 0, 2` (two glyphs for one cluster) | `ab`, `''`, `cd` |
| `2, 3` (text before the first cluster) | `abc`, `d` |

## Drawing

```php
$pdf->getShapedTextLine(
    ShapedRun $run,
    float $posx = 0,        // run start, user units
    float $posy = 0,        // baseline, user units
    float $strokewidth = 0,
    float $rise = 0,        // text rise of the baseline
    bool $fill = true,
    bool $stroke = false,
    bool $underline = false,
    bool $linethrough = false,
    bool $overline = false,
    bool $clip = false,
): string

$pdf->addShapedTextLine(ShapedRun $run, int $pid = -1, float $posx = 0, float $posy = 0, ...): void

$pdf->getShapedTextWidth(ShapedRun $run): float // user units
```

- Positions are page coordinates, as for `getTextLine()`.
- `getShapedTextLine()` returns the content without tagging. `addShapedTextLine()` adds the content to a page (`-1` for the current one) and tags it in tagged mode. Tagged documents (PDF/UA, PDF/A level A) use `addShapedTextLine()`.
- The run uses the current font, size, stretching and colours. Stretching scales all horizontal positions. The character spacing of the font does not apply within a run. Synthetic bold and italic apply as for other text.
- `getLastBBox()` returns the box of the run: the run start, the run advance as width, and the ascent and height of the current font.
- `getShapedTextWidth()` returns the run advance at the current font size and stretching. Line breaking, alignment and justification of shaped runs are left to the application.
- Each glyph is recorded in the font with its text. Its width in the font dictionary is read from the font program, so glyphs with no character mapping (reached only through substitutions) are embedded with their own widths and kept by font subsetting.

The text object positions the glyphs with the numbers of `TJ` arrays and the vertical offsets with the text rise (`Ts`). It starts with `0 Tc` and resets a changed text rise with `0 Ts`, so the text state after it is the default one.

## Text Extraction

Two mechanisms carry the text:

- **ToUnicode**: every glyph maps to its own text. A glyph with the text `''` maps to an empty string. A glyph drawn with different texts in different places gets one character code per text.
- **ActualText**: when the run text is not empty and the PDF version is 1.5 or later, the run is wrapped in a `/Span` marked-content sequence with the run text as `ActualText` (ISO 32000-1 14.9.4). In tagged mode, `addShapedTextLine()` places the tagged marked-content sequence inside it.

Text extractors that ignore `ActualText` use the glyph texts. Some of them show an empty glyph text as U+FFFD, and some reverse the characters of a multi-character glyph text in right-to-left text (a lam-alef ligature, a base letter with its marks), so always give the run text.

The `ActualText` is in logical order, as read by assistive technology. Some extractors (for example `pdftotext`) treat the `ActualText` of a right-to-left run as text in visual order and return it reversed.

ActualText on marked content is a PDF 1.5 feature. In PDF 1.4 outputs (PDF/A-1, PDF/X-1a, PDF/X-3, or `setPDFVersion('1.4')`) it is not written and extraction relies on the glyph texts. The version in effect when a run is drawn decides, so set it before drawing.

## Writing an Adapter

Checklist:

1. **Drawing order**: list the glyphs left to right on the page. Reverse the engine output if it is in logical order for right-to-left text. With `fromGlyphTexts()`, pass `$rightToLeft = true` for right-to-left text.
2. **y direction**: negate the y offsets and advances of an engine with y pointing down.
3. **Units**: pass `0` as `$unitsPerEm` for unscaled font units, otherwise the scale the engine used.
4. **Text**: use `fromClusters()` with the engine cluster unit, or compute the text of each glyph and use `fromGlyphTexts()`.
5. **Cluster offset**: when the run is part of a longer text given to the engine, pass the position of the run in that text.
6. **Font**: shape with the font program file the definition was converted from.

Sketch from an engine that reports, for each glyph, its index, cluster, advance and offset in font units:

```php
use Com\Tecnick\Pdf\Shaping\ClusterUnit;
use Com\Tecnick\Pdf\Shaping\ShapedGlyph;
use Com\Tecnick\Pdf\Shaping\ShapedRun;

// $shaped: list of ['id' => int, 'cluster' => int, 'advance' => float, 'dx' => float, 'dy' => float],
// in drawing order, clusters as UTF-8 byte offsets in $text, y up.
$glyphs = [];
foreach ($shaped as $item) {
    $glyphs[] = new ShapedGlyph(
        gid: $item['id'],
        xAdvance: $item['advance'],
        xOffset: $item['dx'],
        yOffset: $item['dy'],
        cluster: $item['cluster'],
    );
}

$run = ShapedRun::fromClusters($glyphs, $text, ClusterUnit::Utf8Byte);
$pdf->addShapedTextLine($run, -1, 20, 40);
```

Sketch from an engine that reports glyph arrays and, for each character, the index of the first glyph of its cluster (left-to-right text):

```php
// $ids: list<int>, $advances: list<float>, $offsets: list<array{float, float}> (y up),
// $charToGlyph: list<int>, one entry per codepoint of $text.
$texts = \array_fill(0, \count($ids), '');
foreach (\mb_str_split($text, 1, 'UTF-8') as $idx => $char) {
    $texts[$charToGlyph[$idx]] .= $char;
}

$glyphs = [];
foreach ($ids as $idx => $gid) {
    $glyphs[] = new ShapedGlyph(
        gid: $gid,
        xAdvance: $advances[$idx],
        xOffset: $offsets[$idx][0],
        yOffset: $offsets[$idx][1],
        text: $texts[$idx],
    );
}

$run = ShapedRun::fromGlyphTexts($glyphs, $text);
```

See [examples/E099_shaped_text.php](../examples/E099_shaped_text.php), which draws stored pangrams built with both constructors. Each text was shaped as a whole and is stored one run per line, with the cluster offset of the line.

## Conformance Modes

- In PDF/UA, PDF/A-1a and every PDF/A-2 and PDF/A-3 level, glyph 0 (`.notdef`) is not drawn: its advance is kept and `getWarnings()` reports it. In the other modes it is drawn.
- Empty glyph texts map to empty strings in the ToUnicode CMap, as allowed by ISO 32000-1 9.10.3.
- Tagged documents use `addShapedTextLine()`, which tags the run inside its `ActualText` Span.

## Limits

- Character codes are 16-bit. When the distinct (glyph, text) pairs of a font exceed the codes above its glyph count, a glyph extracts as the text it was first recorded with, and `getWarnings()` reports it. The run `ActualText` still carries the right text.
- The run width is the sum of the advances. Ink past the last advance, such as a final mark with an offset, is outside the bounding box.
- Writing is horizontal only.
- Only `TrueTypeUnicode` fonts are supported.
