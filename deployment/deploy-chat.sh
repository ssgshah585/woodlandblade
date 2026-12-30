#!/bin/bash
# Manual cPanel deployment for the chat release only.
set -euo pipefail
cd "$(dirname "$0")/.."
live="$HOME/public_html"
test -d "$live/app/Controllers/Admin"
backup=$(mktemp -d "$HOME/chat-backup-XXXXXXXX")
baseline=174c73aeb87554939cb85a8c48ff0a48337591aa
gitbin=/usr/local/cpanel/3rdparty/bin/git
if [[ ! -x $gitbin ]]; then gitbin=git; fi
"$gitbin" cat-file -e "$baseline^{commit}"
files=(
  config/chat-phone.json config/chat-phone-LICENSE.txt app/Services/ChatContact.php
  app/Services/SupportChatService.php
  app/Controllers/Admin/InquiryController.php app/Controllers/Admin/SupportController.php
  routes/api.php routes/admin.php
  app/Controllers/SupportController.php
  public/assets/js/chat.min.js public/assets/js/admin.min.js
  app/Views/partials/chat_widget.php app/Views/admin/support/index.php
  app/Views/admin/website/inquiries.php app/Views/layouts/admin.php app/Views/layouts/storefront.php
)
conflict=0
for f in "${files[@]}"; do
  test -s "$f"
  test ! -L "$live/$f"
  if [[ -e $live/$f ]]; then
    cp -p --parents "$f" "$backup"  # establish directory structure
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
echo "Chat files verified. Backup: $backup"
