{{-- Shared delete confirmation. Triggers set data-action / data-name / data-count (see resources/js/admin/modal.js). --}}
<dialog id="delete-category" class="adm-modal" aria-labelledby="delete-category-title">
  <form method="POST" action="#">
    @csrf @method('DELETE')
    <div class="border-b px-6 py-5">
      <p class="adm-micro">Confirm deletion</p>
      <h2 id="delete-category-title" class="mt-2 font-serif text-[28px] leading-[1.1] font-medium">Delete “<span data-fill="name"></span>”?</h2>
    </div>
    <div class="space-y-3 px-6 py-5 text-[13px] leading-relaxed">
      <p data-when-count="some">Products attached to this category: <strong class="font-semibold" data-fill="count"></strong>.</p>
      <p>Products will <strong class="font-semibold">not</strong> be deleted. They are only detached from this category and stay in your catalogue.</p>
      <p class="text-mute">The category page will return 404 and old links to it will stop working. This cannot be undone.</p>
    </div>
    <div class="flex flex-col-reverse gap-3 border-t px-6 py-4 sm:flex-row sm:justify-end">
      <button type="button" class="adm-btn" data-modal-close>Cancel</button>
      <button type="submit" class="adm-btn-danger">Delete category</button>
    </div>
  </form>
</dialog>
