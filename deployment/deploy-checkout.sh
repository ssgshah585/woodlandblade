#!/bin/bash
# Manual cPanel deployment for the checkout release only.
set -euo pipefail
cd "$(dirname "$0")/.."
live="$HOME/public_html"
test -d "$live/app/Controllers/Admin"
backup=$(mktemp -d "$HOME/checkout-backup-XXXXXXXX")
baseline=19ccfc75f3a4d8a77cb5b30dca50f3b3d19e8f4b
gitbin=/usr/local/cpanel/3rdparty/bin/git
if [[ ! -x $gitbin ]]; then gitbin=git; fi
"$gitbin" cat-file -e "$baseline^{commit}"
files=(
  app/Services/CartService.php app/Services/CheckoutService.php
  app/Services/InventoryService.php app/Controllers/CartController.php
  app/Controllers/CheckoutController.php app/Libraries/SimplePdf.php
  app/Helpers/ImageProcessor.php app/Core/Database.php
)
conflict=0
for f in "${files[@]}"; do
  test -s "$f"
  test ! -L "$live/$f"
  if [[ -e $live/$f ]]; then
    mkdir -p "$backup/$(dirname "$f")"
    cp -p "$live/$f" "$backup/$f"
    if ! cmp -s "$f" "$live/$f" && ! ( "$gitbin" show "$baseline:$f" | tr -d '\r' | cmp -s - <(tr -d '\r' < "$live/$f") ); then
      echo "Live file differs: $f" >&2
      conflict=1
    fi
  fi
done
test "$conflict" = 0
for f in "${files[@]}"; do
  if cmp -s "$f" "$live/$f"; then continue; fi
  cp "$f" "$backup/staged"
  mv "$backup/staged" "$live/$f"
  cmp "$f" "$live/$f"
done
echo "Checkout files verified. Backup: $backup"
