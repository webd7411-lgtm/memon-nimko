<div class="modal fade" id="consumePackingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
            <div class="modal-header" style="background:#78350f;color:#fff;border-radius:12px 12px 0 0;">
                <h5 class="modal-title fw-bold"><i class="bi bi-boxes me-2"></i>Consume Packing Materials</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="consumePackingForm">
                @csrf
                <input type="hidden" id="pcmBatchId" name="batch_id">
                <input type="hidden" id="pcmDepartmentId" name="department_id">
                <div class="modal-body p-4">
                    <div class="alert alert-light border mb-3 py-2">
                        <div class="fw-bold text-dark" id="pcmBatchTitle"></div>
                        <small class="text-muted">Packing material usi department ke packing stock se katega. Qty purchase unit (piece / roll / kg) me enter karein.</small>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-2">
                            <thead>
                                <tr>
                                    <th style="width:55%;">Packing Material</th>
                                    <th style="width:25%;">Qty Used</th>
                                    <th style="width:10%;">Stock</th>
                                    <th style="width:10%;"></th>
                                </tr>
                            </thead>
                            <tbody id="pcmRows"></tbody>
                        </table>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-secondary" id="pcmAddRow">
                        <i class="bi bi-plus-lg"></i> Add Material
                    </button>

                    <div class="mt-3">
                        <label class="br-filter-label">Notes</label>
                        <input type="text" name="notes" id="pcmNotes" class="form-control" placeholder="Optional notes (e.g. packing shift 2)">
                    </div>

                    <div class="alert alert-warning mt-3 mb-0 py-2 small d-none" id="pcmEmptyNotice">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Is department me koi packing material stock available nahi hai. Pehle Packing Materials module se issue karein.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning fw-bold px-4" id="pcmSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i>Consume Packing
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
