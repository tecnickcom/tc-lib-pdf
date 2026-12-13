# Benchmarks

Timing, profiling and output comparison tools for tc-lib-pdf. They are not part of `make qa`
and do not run in CI, because timings depend on the machine.

## Targets

From the repository root:

```bash
make bench                         # every case, PHP modes off, opcache and jit
make bench MODE=jit CASE=para,svg  # selected mode and cases
make bench-compare REF=main        # REF against the working tree, plus examples E004 and E093
make bench-profile CASE=table      # Xdebug profile of one case and its summary
make bench-render REF=main         # render every example with REF and the working tree, list differences
```

`MODE` is `off` (opcache disabled), `opcache` (opcache without JIT), `jit` (opcache with
`opcache.jit=tracing`) or `all`. A mode that needs opcache is skipped when opcache is not
available. `bench-compare` and `bench-render` check out `REF` in a temporary git worktree
under `target/bench/ref` with a copy of `REFVENDOR` (default `vendor/`). To measure a change
in a dependency installed in `vendor/`, set `REFVENDOR` to a directory with the dependencies
before the change:

```bash
make bench-compare REFVENDOR=/path/to/vendor-before
```

Results:

- `target/report/bench.json` and `target/report/bench.md` (`make bench`)
- `target/report/bench-compare-<mode>.md` (`make bench-compare`)
- `target/bench/render/` with the normalized PDF files (`make bench-render`)

## Scripts

- `cases.php`: the workloads.
- `run.php`: runs cases against one tree (`--tree`, `--case`, `--n`, `--runs`) and prints one
  JSON line per case: best work time, best `getOutPDFString()` time, pages, output size, peak memory.
- `compare.php`: runs the cases of two trees in alternating processes (`--a`, `--b`, `--rounds`,
  `--php-args`) and times whole examples (`--examples`).
- `profile.php`: summarizes an Xdebug cachegrind file; `--callers=NAME` and `--callees=NAME` list
  the call edges of the matching functions.
- `render_compare.sh`: renders every example with two trees, normalizes the PDF files with `qpdf`
  (dates, IDs and UUIDs blanked) and lists the changed examples. Tree A is rendered twice to
  detect non-deterministic examples.
- `image_backends.php`: splits the alpha channel of PNG images (the `pngalpha` and `pngpal` images,
  or the files given) with every available tc-lib-pdf-image backend (`--runs`, `--level`) and
  prints the best time, the plain PNG size and whether the mask and the plain pixels match the
  first backend: `XDEBUG_MODE=off php resources/bench/image_backends.php`.
- `phpmode.sh`: PHP command line options of a mode.
- `report.php`: Markdown table of the `run.php` output.

## Cases

All text is deterministic pseudo-random words, so repeated runs are comparable and caches are not
favoured by repeated strings. Fonts: DejaVu Sans 9pt unless stated.

| case | workload |
|---|---|
| `para` | paragraphs of 30 words |
| `inline` | paragraphs with `b`, `i` and styled `span` |
| `table` | table of 5 cells per row |
| `styled` | the same table with a `style` attribute on every cell |
| `thead` | table with a repeated header |
| `nested` | table inside a table cell |
| `css` | `<style>` sheet with class and `:nth-child` selectors |
| `list` | nested `ul` and `ol` |
| `textcell` | `addTextCell()` without HTML |
| `smallrep` | many `getHTMLCell()` calls with the same small fragment |
| `smalluniq` | many `getHTMLCell()` calls with different small fragments |
| `fontsizes` | new sizes of a core, a TrueType Unicode and a CID font |
| `svg` | `examples/images/tux.svg` placed n times |
| `pngalpha`, `pngpal` | 1200x500 PNG with alpha, truecolor or palette (GD needed to generate it) |
| `pngalphai`, `pngpali` | the same, interlaced |
| `jpeg` | 1200x500 JPEG |

## Reading the results

- Use the best of several runs and compare trees with `make bench-compare`, which alternates them.
- Xdebug profiles inflate the cost of function calls several times: use them to find call counts
  and candidates, and decide on wall-clock comparisons.
- Check every mode: some gains are smaller with JIT.
