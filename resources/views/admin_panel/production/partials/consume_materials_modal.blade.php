<div class="modal fade" id="consumeMaterialsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:12px;border:none;box-shadow:0 20px 50px rgba(0,0,0,0.18);">
            <div class="modal-header" style="background:#0f172a;color:#fff;border-radius:12px 12px 0 0;">
                <h5 class="modal-title fw-bold"><i class="bi bi-box-seam me-2"></i>Consume Department Materials</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="consumeMaterialsForm">
                @csrf
                <input type="hidden" id="cmBatchId" name="batch_id">
                <div class="modal-body p-4">
                    <div class="alert alert-light border mb-3 py-2">
                        <div class="fw-bold text-dark" id="cmBatchTitle"></div>
                        <small class="text-muted">Raw material kis department se use hua aur qty purchase unit (kg/bag/piece) me enter karein.</small>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="br-filter-label">Department <span class="text-danger">*</span></label>
                            <select name="department_id" id="cmDepartmentId" class="form-select" required>
                                <option value="">Select department...</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="br-filter-label">Raw Material <span class="text-danger">*</span></label>
                            <select name="raw_material_id[]" id="cmRawMaterialId" class="form-select" required>
                                <option value="">Select material...</option>
                                @foreach(\App\Models\RawMaterial::orderBy('name')->get() as $material)
                                    <option value="{{ $material->id }}">
                                        {{ $material->name }} ({{ $material->unit }}; stock unit {{ $material->consumption_unit ?: $material->unit }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="br-filter-label">Qty Used (purchase unit) <span class="text-danger">*</span></label>
                            <input type="number" name="qty[]" id="cmQty" class="form-control" step="0.0001" min="0.0001" required>
                        </div>

                        <div class="col-12">
                            <label class="br-filter-label">Notes</label>
                            <input type="text" name="notes" id="cmNotes" class="form-control" placeholder="Optional notes">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4" id="cmSubmitBtn">
                        <i class="bi bi-check2-circle me-1"></i>Consume Material
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
