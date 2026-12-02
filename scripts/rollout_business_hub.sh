#!/usr/bin/env bash
# Install the verified cumulative release, then optionally activate ONE test customer.
set -Eeuo pipefail
umask 077
MODE="${1:---apply}"
case "$MODE" in --apply|--check|--status|--enable|--disable) ;; *) echo 'Use --apply, --check, --status, --enable or --disable'; exit 2;; esac
ROOT="$(readlink -f "$HOME/public_html/portal.iworksgt.com")"
[[ -d "$ROOT" && -f "$ROOT/app/bootstrap.php" && "$ROOT" == "$HOME/public_html/"* ]] || { echo 'BLOCK: portal root missing'; exit 3; }
RELEASE=49bf28d63af439d026fcf33c254ea776058639a1
REPO=https://raw.githubusercontent.com/oprahayo/iworksgt-service-portal
OPS="$HOME/iworks-release-operations"
mkdir -p "$OPS"; chmod 0700 "$OPS"
WORK="$(mktemp -d "$OPS/.rollout.XXXXXXXX")"
trap 'rm -rf -- "$WORK"' EXIT
PHP=php
for p in /opt/cpanel/ea-php83/root/usr/bin/php /opt/cpanel/ea-php82/root/usr/bin/php; do
 if [[ -x "$p" ]] && "$p" -r 'exit(extension_loaded("pdo_mysql")&&extension_loaded("mbstring")?0:1);'; then PHP="$p"; break; fi
done
fetch(){ curl -fsSL --retry 2 --max-time 120 "$REPO/$RELEASE/$1" -o "$WORK/$2"; }
if [[ "$MODE" == --apply || "$MODE" == --check ]]; then
 fetch scripts/deploy_business_hub_cumulative.sh deploy.sh
 bash -n "$WORK/deploy.sh"
 bash "$WORK/deploy.sh" "$MODE"
 [[ "$MODE" == --apply ]] || exit 0
fi
fetch scripts/bh_invoicing_pilot_control.php pilot.php
"$PHP" -l "$WORK/pilot.php" >/dev/null
if [[ "$MODE" == --apply ]]; then
 "$PHP" "$WORK/pilot.php" "$ROOT" --status
 if [[ -t 0 ]]; then
  read -r -p 'Activate a single existing test customer now? [y/N] ' choice
  if [[ "$choice" == y || "$choice" == Y ]]; then "$PHP" "$WORK/pilot.php" "$ROOT" --enable; fi
 fi
 echo 'Installation complete. No subscription, online payment or automated email enabled.'
else
 "$PHP" "$WORK/pilot.php" "$ROOT" "$MODE"
fi
