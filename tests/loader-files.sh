#!/usr/bin/env bash
# TK-B28: an FTB pack update with the egg's own install script (tests/fixtures/ftb-install.sh, from pelican-eggs
# java/ftb/egg-f-t-b-server.json). The pack site's installer is a stand-in that puts a newer NeoForge next to the old
# one, as a real update does. Without LoaderFiles::OLD removed first, the script ends as finished but leaves no
# unix_args.txt ("Unable to access jarfile start-server.jar"); with it, unix_args.txt is the new NeoForge's.
# A shell script, not PHP: the Hub refuses .php files that write files or start processes.
set -u
here=$(cd "$(dirname "$0")" && pwd)
old=$(php -r 'require $argv[1]; echo implode("\n", Simplify\Toolkit\Services\LoaderFiles::OLD);' "$here/../src/Services/LoaderFiles.php")
failures=()

update() { # $1 = 1 to remove LoaderFiles::OLD first; prints the server folder
  local root server bin
  root=$(mktemp -d); server=$root/server; bin=$root/bin
  mkdir -p "$server/libraries/net/neoforged/neoforge/21.1.77" "$bin"
  echo old > "$server/libraries/net/neoforged/neoforge/21.1.77/unix_args.txt"
  ln -s libraries/net/neoforged/neoforge/21.1.77/unix_args.txt "$server/unix_args.txt"
  if [ "$1" = 1 ]; then
    while IFS= read -r path; do [ -n "$path" ] && rm -rf "${server:?}/$path"; done <<< "$old"
  fi
  printf '#!/bin/sh\nexit 0\n' > "$bin/apt"
  # curl --output serversetup: an installer that adds NeoForge 21.1.219, like FTB's for a newer pack version.
  cat > "$bin/curl" <<'CURL'
#!/bin/sh
while [ $# -gt 0 ]; do [ "$1" = --output ] && out=$2; shift; done
[ -n "${out:-}" ] && printf '#!/bin/sh\nmkdir -p libraries/net/neoforged/neoforge/21.1.219\necho new > libraries/net/neoforged/neoforge/21.1.219/unix_args.txt\n' > "$out"
exit 0
CURL
  chmod +x "$bin/apt" "$bin/curl"
  sed "s#/mnt/server#$server#g" "$here/fixtures/ftb-install.sh" > "$root/install.sh"
  if ! (cd "$root" && PATH="$bin:$PATH" FTB_MODPACK_ID=135 FTB_MODPACK_VERSION_ID=100686 bash install.sh > "$root/log" 2>&1); then
    failures+=("the install script did not end as finished")
  fi
  echo "$server"
}

plain=$(update 0)
if [ -f "$plain/unix_args.txt" ] || [ -f "$plain/start-server.jar" ]; then
  failures+=("the egg script alone now leaves a start file: check whether LoaderFiles is still needed")
fi
cleared=$(update 1)
if [ "$(cat "$cleared/unix_args.txt" 2>/dev/null)" != new ]; then
  failures+=("TK-B28: with LoaderFiles::OLD removed first, unix_args.txt is not the new NeoForge's")
fi
rm -rf "$(dirname "$plain")" "$(dirname "$cleared")"

if [ ${#failures[@]} -gt 0 ]; then
  printf 'FAIL loader-files: %s\n' "${failures[@]}"
  exit 1
fi
echo "PASS loader-files"
