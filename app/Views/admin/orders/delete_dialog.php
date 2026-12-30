<style>
  #order-delete {margin:auto;width:min(92vw,410px);padding:24px;border:1px solid #776040;border-radius:16px;background:#111b17;color:#f4eee1;box-shadow:0 20px 75px #0009}
  #order-delete::backdrop {background:#050807bb;backdrop-filter:blur(4px)}
  #order-delete p {font-size:14px;line-height:1.55;color:#c7cfcb;margin:12px 0 18px}
  #order-delete input[type=password] {width:100%;margin:6px 0 18px;font-size:20px;letter-spacing:.45em;text-align:center}
  #order-delete button {padding:10px 15px;border-radius:8px;font-size:13px}
  #order-delete button[type=submit] {background:#ab343c;color:white;font-weight:600}
  [data-delete-order] {color:#fb9ca1;border:1px solid #a7464b88;border-radius:7px;padding:6px 10px;font-size:12px;margin-left:5px;white-space:nowrap}
  [data-delete-order]:hover {background:#892b33;color:white}
</style>
<dialog id="order-delete" aria-labelledby="delete-title" aria-describedby="delete-warning">
  <form method="post" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="order_number">
    <h2 id="delete-title" class="font-serif text-xl">Delete order <span class="text-gold"></span>?</h2>
    <p id="delete-warning">This permanently removes the unconfirmed order and releases any reserved stock. You can’t undo this action.</p>
    <label class="text-xs" for="delete-pin">Enter your 4-digit deletion PIN</label>
    <input id="delete-pin" class="wb-input" name="delete_pin" type="password" inputmode="numeric" pattern="[0-9]{4}" minlength="4" maxlength="4" autocomplete="off" required autofocus>
    <div class="flex justify-end gap-2">
      <button type="button" class="wb-btn-ghost">Cancel</button>
      <button type="submit">Delete permanently</button>
    </div>
  </form>
</dialog>
<script>
(() => {
  const dialog = document.getElementById('order-delete');
  const form = dialog.querySelector('form');
  document.querySelectorAll('[data-delete-order]').forEach(button => {
    button.addEventListener('click', () => {
      form.reset();
      form.action = button.dataset.deleteOrder;
      form.elements.order_number.value = button.dataset.number;
      dialog.querySelector('h2 span').textContent = button.dataset.number;
      dialog.showModal();
    });
  });
  dialog.querySelector('button[type=button]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => form.reset());
  form.addEventListener('submit', () => { form.querySelector('button[type=submit]').disabled = true; });
})();
</script>
