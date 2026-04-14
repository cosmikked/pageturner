<div class="modal-backdrop" id="order-modal">
  <div class="modal" style="width:680px;max-width:95vw;">
    <div class="modal-header">
      <span class="modal-title" id="order-modal-title">Order Detail</span>
      <button class="modal-close" onclick="closeModal('order-modal')"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
    </div>
    <div class="modal-body" id="order-modal-body"></div>
    <div class="modal-footer">
      <button class="btn-secondary" onclick="closeModal('order-modal')">Close</button>
      <button class="btn-primary" onclick="showToast('Order updated successfully','success');closeModal('order-modal')">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        Update Order
      </button>
    </div>
  </div>
</div>