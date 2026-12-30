#!/bin/bash
# Manual cPanel deployment for the checkout release only.
set -euo pipefail
cd "$(dirname "$0")/.."
live="$HOME/public_html"
test -d "$live/app/Controllers/Admin"
backup=$(mktemp -d "$HOME/checkout-backup-XXXXXXXX")
baseline=faaa2d0e2e725c0e83641681c8aa29ede5fc6dd2
gitbin=/usr/local/cpanel/3rdparty/bin/git
if [[ ! -x $gitbin ]]; then gitbin=git; fi
"$gitbin" cat-file -e "$baseline^{commit}"
files=(
  app/Services/CartService.php app/Controllers/CartController.php
  app/Controllers/PageController.php app/Views/partials/footer.php
  app/Views/partials/mini_cart_drawer.php app/Views/storefront/cart.php
  app/Views/storefront/pages/faq.php app/Views/storefront/account/dashboard.php
  public/assets/js/app.min.js app/Views/layouts/storefront.php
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
