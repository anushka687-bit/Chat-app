<div class="modal-overlay hidden" id="js-new-chat-modal">
    <div class="modal-panel">
        <div class="modal-header">
            <h2>Start a new conversation</h2>
            <button type="button" class="btn-icon btn-ghost js-close-modal">✕</button>
        </div>
        <div class="modal-body">
            <input type="text" id="js-new-chat-search" placeholder="Search by username or email…" autocomplete="off">
            <div id="js-new-chat-results" class="mt-12"></div>

            <hr style="border:none; border-top:1px solid var(--color-border); margin:18px 0;">

            <a href="{{ route('groups.create') }}" class="btn btn-secondary" style="width:100%;">
                Create a group instead
            </a>
        </div>
    </div>
</div>
