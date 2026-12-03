#!/bin/sh
# Raises the plugin version, merges it into main through a pull request, and pushes the tag.
# The tag push starts .github/workflows/deploy.yml, which publishes the release to WordPress.org SVN.
# If readme.txt has no "= X.Y.Z =" changelog entry for a bump, it asks for the lines and adds one.
# Enter the current version to release it without a bump. DRY_RUN=1 prints remote steps instead of running them.
set -e
cd "$(dirname "$0")/.."

run() { if [ -n "$DRY_RUN" ]; then echo "+ $*"; else "$@"; fi; }
die() { echo "Error: $*" >&2; exit 1; }

[ "$(git branch --show-current)" = main ] || die "switch to main first."
git diff --quiet HEAD -- . ':!readme.txt' && [ -z "$(git ls-files --others --exclude-standard)" ] \
	|| die "only readme.txt may have uncommitted changes."
run git pull --ff-only -q

current=$(sed -n 's/^ \* Version: *//p' k-integrity-guard.php)
const=$(sed -n "s/^.*const VERSION = '\(.*\)';/\1/p" k-integrity-guard.php)
stable=$(sed -n 's/^Stable tag: *//p' readme.txt)
[ "$current" = "$const" ] && [ "$current" = "$stable" ] \
	|| die "versions differ: header $current, const $const, Stable tag $stable."

suggested=$(echo "$current" | awk -F. '{ $NF = $NF + 1; print }' OFS=.)
printf 'Current version: %s\nNew version [%s]: ' "$current" "$suggested"
read -r new
new=${new:-$suggested}
echo "$new" | grep -Eq '^[0-9]+\.[0-9]+(\.[0-9]+)?$' || die "\"$new\" is not a version like 1.2.3."
git rev-parse -q --verify "refs/tags/$new" >/dev/null && die "tag $new already exists."
[ -z "$(git ls-remote --tags origin "refs/tags/$new")" ] || die "tag $new already exists on origin."
entry=
if ! grep -qx "= $new =" readme.txt; then
	[ "$new" != "$current" ] || die "readme.txt has no \"= $new =\" changelog entry."
	echo "Changelog for $new, one change per line (for example: Fix: ...). Empty line to finish:"
	while read -r line && [ -n "$line" ]; do entry="$entry
* ${line#\* }"
	done
	[ -n "$entry" ] || die "no changelog lines given."
	entry="= $new =$entry"
fi
[ -n "$DRY_RUN" ] || gh secret list | grep -q '^SVN_PASSWORD' \
	|| die "GitHub secret SVN_PASSWORD is missing: run gh secret set SVN_PASSWORD."

printf 'Publish %s to WordPress.org? [y/N] ' "$new"
read -r ok
[ "$ok" = y ] || [ "$ok" = Y ] || die "cancelled."

if [ "$new" != "$current" ]; then
	# perl -pi works the same on macOS and Linux, unlike sed -i.
	perl -pi -e "s/^( \* Version: *)\Q$current\E\$/\${1}$new/; s/const VERSION = '\Q$current\E';/const VERSION = '$new';/" k-integrity-guard.php
	perl -pi -e "s/^Stable tag: *\Q$current\E\$/Stable tag: $new/" readme.txt
	if [ -n "$entry" ]; then
		ENTRY="$entry" perl -pi -e 's/^== Changelog ==\n/$&\n$ENV{ENTRY}\n/' readme.txt
		grep -qx "= $new =" readme.txt || die "could not add the changelog entry: readme.txt has no \"== Changelog ==\" line."
	fi
	branch="release/$new"
	git checkout -q -b "$branch"
	git commit -qam "chore: release $new"
	run git push -q -u origin "$branch"
	run gh pr create --base main --title "Release $new" --body "Raises the version to $new. Merging this, then pushing tag $new, deploys to WordPress.org."
	run gh pr merge --merge --delete-branch
	git checkout -q main
	if [ -n "$DRY_RUN" ]; then git merge -q --ff-only "$branch"; else git pull --ff-only -q; fi
	git branch -D -q "$branch" 2>/dev/null || true
fi

git tag -a "$new" -m "Release $new"
run git push origin "$new"
echo "Tag $new pushed. The deploy is running: gh run watch"
