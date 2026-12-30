#!/bin/bash
# Manual cPanel deployment for the order management release only.
set -euo pipefail
cd "$(dirname "$0")/.."
live="$HOME/public_html"
test -d "$live/app/Controllers/Admin"
backup=$(mktemp -d "$HOME/order-admin-backup-XXXXXXXX")
baseline=1f188e3fdd45e946576377f02a959e8aec6803b9
gitbin=/usr/local/cpanel/3rdparty/bin/git
if [[ ! -x $gitbin ]]; then gitbin=git; fi
"$gitbin" cat-file -e "$baseline^{commit}"
test -s "$HOME/woodland-order-delete.hash"
files=(
  app/Services/UnconfirmedOrderDeletion.php
  app/Views/admin/orders/delete_dialog.php
  app/Controllers/Admin/OrderController.php routes/admin.php
  app/Views/admin/orders/index.php app/Views/admin/orders/detail.php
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
echo "Order management files verified. Backup: $backup"
