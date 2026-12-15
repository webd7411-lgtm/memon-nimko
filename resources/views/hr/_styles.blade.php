<style>
    .hr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }
    .hr-page-hdr {
        background: linear-gradient(135deg, #0b1a33 0%, #162d50 50%, #1a4d8c 100%);
        color: #fff;
        border-radius: 14px;
        padding: 1.15rem 1.5rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 8px 24px rgba(11, 26, 51, 0.14);
    }
    .hr-page-hdr h5 {
        color: #fff;
    }
    .table thead th {
        background: #f8fafc;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #64748b;
        font-weight: 700;
        white-space: nowrap;
    }
    /* Crisp Modal Styling for all HR Modals */
    .modal {
        z-index: 1060 !important;
    }
    .modal-backdrop {
        z-index: 1055 !important;
    }
    .modal .modal-content,
    .modal form.modal-content {
        background-color: #ffffff !important;
        color: #0f172a !important;
        border: none !important;
        border-radius: 14px !important;
        box-shadow: 0 20px 60px rgba(11, 26, 51, 0.25) !important;
        overflow: hidden;
    }
    .modal .modal-header {
        background: linear-gradient(135deg, #0b1a33 0%, #1a4d8c 100%) !important;
        color: #ffffff !important;
        border-bottom: none !important;
        padding: 0.95rem 1.25rem !important;
    }
    .modal .modal-header .modal-title {
        color: #ffffff !important;
        font-weight: 700;
    }
    .modal .modal-header .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
        opacity: 0.85;
    }
    .modal .modal-body {
        background-color: #ffffff !important;
        color: #0f172a !important;
        padding: 1.25rem !important;
    }
    .modal .modal-body .form-label {
        color: #334155 !important;
        font-weight: 600;
    }
    .modal .modal-footer {
        background-color: #f8fafc !important;
        border-top: 1px solid #e2e8f0 !important;
        padding: 0.85rem 1.25rem !important;
    }
    @media print {
        .no-print, .rt_nav_header, .btn { display: none !important; }
        body { background: #fff !important; }
        .hr-card { border: none !important; box-shadow: none !important; }
        .hr-page-hdr { background: #fff !important; color: #0f172a !important; box-shadow: none !important; border-bottom: 2px solid #0f172a; border-radius: 0 !important; padding: 0.5rem 0 !important; }
        .hr-page-hdr h5 { color: #0f172a !important; }
    }
</style>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm no-print" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('.hr-select2').select2({ width: '100%' });
    }
});
</script>
