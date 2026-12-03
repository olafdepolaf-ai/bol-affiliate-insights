#!/bin/bash
# Bereid een release voor op een werkbranch en publiceer die na de merge vanaf main.
# Gebruik: bash release.sh prepare [patch|minor|major]
#          bash release.sh publish
# Vereist: git, zip en unzip; voor publish ook gh CLI.

set -euo pipefail

cd "$(dirname "$0")"
PLUGIN_FILE="tb-money-manager.php"
ZIP_FILE="../tb-money-manager.zip"
REPO="olafdepolaf-ai/bol-affiliate-insights"
ACTION="${1:-}"

plugin_version() {
  sed -n 's/^ \* Version: //p' "$PLUGIN_FILE"
}

require_clean_tree() {
  if [ -n "$(git -C .. status --porcelain --untracked-files=no)" ]; then
    echo "De werkboom bevat wijzigingen. Commit of herstel die eerst." >&2
    exit 1
  fi
}

case "$ACTION" in
  prepare)
    if [ "$(git -C .. branch --show-current)" = "main" ]; then
      echo "Bereid een release voor op een werkbranch, niet op main." >&2
      exit 1
    fi
    require_clean_tree

    CURRENT="$(plugin_version)"
    IFS='.' read -r MAJOR MINOR PATCH <<< "$CURRENT"
    case "${2:-patch}" in
      major) MAJOR=$((MAJOR + 1)); MINOR=0; PATCH=0 ;;
      minor) MINOR=$((MINOR + 1)); PATCH=0 ;;
      patch) PATCH=$((PATCH + 1)) ;;
      *) echo "Gebruik patch, minor of major." >&2; exit 1 ;;
    esac
    NEW_VERSION="$MAJOR.$MINOR.$PATCH"
    sed -i '' "s/^ \* Version: $CURRENT$/ * Version: $NEW_VERSION/" "$PLUGIN_FILE"

    for po_file in languages/*.po; do
      [ -f "$po_file" ] || continue
      msgfmt "$po_file" -o "${po_file%.po}.mo"
    done

    # Neem alleen bestanden op die al door Git worden gevolgd, zonder het releasescript.
    # Zo komen lokale secrets en andere genegeerde bestanden nooit in de plugin-zip.
    (
      cd ..
      rm -f tb-money-manager.zip
      git ls-files -z -- tb-money-manager/ | while IFS= read -r -d '' file; do
        [ "$file" = "tb-money-manager/release.sh" ] || printf '%s\n' "$file"
      done | zip -q tb-money-manager.zip -@
    )
    unzip -tq "$ZIP_FILE"
    echo "Versie $NEW_VERSION en plugin-zip voorbereid. Commit beide op deze branch en maak een pull request naar main."
    ;;

  publish)
    if [ "$(git -C .. branch --show-current)" != "main" ]; then
      echo "Publiceer alleen vanaf main, na de merge van de release-PR." >&2
      exit 1
    fi
    require_clean_tree
    LOCAL_HEAD="$(git -C .. rev-parse HEAD)"
    REMOTE_HEAD="$(git -C .. ls-remote origin refs/heads/main | cut -f1)"
    if [ -z "$REMOTE_HEAD" ] || [ "$LOCAL_HEAD" != "$REMOTE_HEAD" ]; then
      echo "Lokale main en origin/main verschillen. Haal eerst de nieuwste main op." >&2
      exit 1
    fi

    VERSION="$(plugin_version)"
    TAG="tbmm-v$VERSION"
    if [ ! -f "$ZIP_FILE" ]; then
      echo "De plugin-zip ontbreekt." >&2
      exit 1
    fi
    unzip -tq "$ZIP_FILE"
    ZIP_VERSION="$(unzip -p "$ZIP_FILE" tb-money-manager/tb-money-manager.php | sed -n 's/^ \* Version: //p')"
    if [ "$VERSION" != "$ZIP_VERSION" ]; then
      echo "Versie in pluginheader ($VERSION) en zip ($ZIP_VERSION) verschillen." >&2
      exit 1
    fi

    REMOTE_TAG="$(git -C .. ls-remote origin "refs/tags/$TAG^{}" | cut -f1)"
    if [ -z "$REMOTE_TAG" ]; then
      REMOTE_TAG="$(git -C .. ls-remote origin "refs/tags/$TAG" | cut -f1)"
    fi
    if [ -n "$REMOTE_TAG" ] && [ "$REMOTE_TAG" != "$LOCAL_HEAD" ]; then
      echo "Tag $TAG bestaat al op een andere commit." >&2
      exit 1
    fi
    if [ -z "$REMOTE_TAG" ]; then
      git -C .. tag "$TAG"
      git -C .. push origin "$TAG"
    fi

    gh release create "$TAG" \
      --repo "$REPO" \
      --title "TB Money Manager v$VERSION" \
      --notes "Versie $VERSION" \
      "$ZIP_FILE#tb-money-manager.zip"
    echo "Release $TAG gepubliceerd. WordPress kan nu de update ophalen."
    ;;

  *)
    echo "Gebruik: bash release.sh prepare [patch|minor|major] of bash release.sh publish" >&2
    exit 1
    ;;
esac
