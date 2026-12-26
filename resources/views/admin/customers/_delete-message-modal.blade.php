{{-- Delete confirmation for the contact inbox. Triggers set data-action / data-name (see resources/js/admin/modal.js). --}}
<dialog id="delete-message" class="adm-modal" aria-labelledby="delete-message-title">
  <form method="POST" action="#">
    @csrf @method('DELETE')
    <div class="border-b px-6 py-5">
      <p class="adm-micro">Confirm deletion</p>
      <h2 id="delete-message-title" class="mt-2 font-serif text-[28px] leading-[1.1] font-medium break-words">Delete message from “<span data-fill="name"></span>”?</h2>
    </div>
    <div class="space-y-3 px-6 py-5 text-[13px] leading-relaxed">
      <p>Only this message is removed. Customer accounts, orders and carts are <strong class="font-semibold">not</strong> affected.</p>
      <p class="text-mute">This cannot be undone.</p>
    </div>
    <div class="flex flex-col-reverse gap-3 border-t px-6 py-4 sm:flex-row sm:justify-end">
      <button type="button" class="adm-btn" data-modal-close>Cancel</button>
      <button type="submit" class="adm-btn-danger">Delete message</button>
    </div>
  </form>
</dialog>
