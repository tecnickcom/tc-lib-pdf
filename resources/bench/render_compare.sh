#!/usr/bin/env bash
#
# Renders every example with two source trees and lists the outputs that differ.
#
# Usage: render_compare.sh TREE_A TREE_B OUTDIR
#
# Each PDF is normalized with qpdf (QDF form, static ID, decrypted) and the creation
# dates, XMP dates, UUIDs and trailer IDs are blanked before hashing. Tree A is rendered
# twice: an example that differs between those two renders is reported as
# non-deterministic instead of changed. Requires qpdf; exits 0 with a message when it
# is missing.

set -u

if [ $# -ne 3 ]; then
	echo "usage: $0 TREE_A TREE_B OUTDIR" >&2
	exit 2
fi

if ! command -v qpdf >/dev/null 2>&1; then
	echo "qpdf not found: render comparison skipped"
	exit 0
fi

TREE_A=$(cd "$1" && pwd)
TREE_B=$(cd "$2" && pwd)
mkdir -p "$3"
OUT=$(cd "$3" && pwd)
JOBS=${JOBS:-$(nproc 2>/dev/null || echo 4)}

render() {
	local tree=$1 dest=$2
	rm -rf "$dest"
	mkdir -p "$dest/raw" "$dest/norm"
	(
		cd "$tree" || exit 1
		ls examples/E*.php | xargs -P "$JOBS" -I{} bash -c '
			f={}; b=$(basename "$f" .php); d="'"$dest"'"
			XDEBUG_MODE=off php -d memory_limit=-1 "$f" > "$d/raw/$b.pdf" 2> "$d/raw/$b.err"
			if ! qpdf --qdf --object-streams=disable --static-id --decrypt "$d/raw/$b.pdf" "$d/norm/$b.qdf" >/dev/null 2>&1 \
				|| [ ! -s "$d/norm/$b.qdf" ]; then
				cp "$d/raw/$b.pdf" "$d/norm/$b.qdf"
			fi
			LC_ALL=C sed -E -i \
				-e "s#\(D:[0-9]{4,14}[^)]*\)#(D:X)#g" \
				-e "s#<(xmp|pdf|xmpMM|dc|pdfaid|photoshop|xmpRights):([A-Za-z]*Date)>[^<]*<#<\1:\2>X<#g" \
				-e "s#uuid:[0-9a-fA-F-]{36}#uuid:X#g" \
				-e "s#/ID *\[ *<[0-9a-fA-F]*> *<[0-9a-fA-F]*> *\]#/ID [X]#g" \
				"$d/norm/$b.qdf"
		'
	)
	(cd "$dest/norm" && md5sum ./*.qdf | sed 's# \./# #' | sort -k2) > "$dest/hashes.txt"
}

render "$TREE_A" "$OUT/a1"
render "$TREE_A" "$OUT/a2"
render "$TREE_B" "$OUT/b"

changed=0
while read -r hash name; do
	hash2=$(awk -v n="$name" '$2 == n {print $1}' "$OUT/a2/hashes.txt")
	hashb=$(awk -v n="$name" '$2 == n {print $1}' "$OUT/b/hashes.txt")
	if [ "$hash" != "$hash2" ]; then
		echo "non-deterministic: ${name%.qdf}"
	elif [ "$hash" != "$hashb" ]; then
		echo "changed: ${name%.qdf}"
		changed=$((changed + 1))
	fi
done < "$OUT/a1/hashes.txt"

for d in a1 b; do
	find "$OUT/$d/raw" -name '*.err' -size +0 -printf '%f\n' | sort > "$OUT/$d/errors.txt"
done
if ! diff -q "$OUT/a1/errors.txt" "$OUT/b/errors.txt" >/dev/null; then
	echo "examples with error output differ:"
	diff "$OUT/a1/errors.txt" "$OUT/b/errors.txt"
fi

echo "changed examples: $changed (normalized files in $OUT)"
