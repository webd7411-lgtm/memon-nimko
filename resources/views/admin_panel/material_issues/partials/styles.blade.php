<style>
    .mi-page {
        --mi-bg: #f8fafc;
        --mi-border: #e2e8f0;
        --mi-text: #0f172a;
        --mi-muted: #64748b;
        --mi-primary: #2563eb;
        background: var(--mi-bg);
        min-height: 100vh;
        padding-bottom: 3rem;
    }

    .mi-hero {
        position: relative;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #1e3a8a 100%);
        border-radius: 16px;
        padding: 1.5rem 1.75rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 20px 30px -10px rgba(15, 23, 42, .3);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        overflow: hidden;
    }

    .mi-hero::before {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at 10% 90%, rgba(37, 99, 235, .25) 0%, transparent 60%),
            radial-gradient(circle at 90% 10%, rgba(16, 185, 129, .15) 0%, transparent 50%);
        pointer-events: none;
    }

    .mi-hero > * { position: relative; z-index: 1; }

    .mi-hero-title { display: flex; align-items: center; gap: .85rem; }

    .mi-hero-title h2 {
        font-size: 1.45rem;
        font-weight: 800;
        color: #fff;
        margin: 0;
        letter-spacing: -.02em;
    }

    .mi-hero-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 255, 255, .12);
        border: 1px solid rgba(255, 255, 255, .2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #60a5fa;
        font-size: 1.4rem;
    }

    .mi-hero-badge {
        background: rgba(255, 255, 255, .1);
        border: 1px solid rgba(255, 255, 255, .18);
        border-radius: 30px;
        padding: .3rem .9rem;
        font-size: .75rem;
        font-weight: 600;
        color: #93c5fd;
        text-transform: uppercase;
        letter-spacing: .05em;
    }

    .mi-btn {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .55rem 1.15rem;
        border-radius: 10px;
        font-size: .85rem;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all .2s ease;
        text-decoration: none;
    }

    .mi-btn-primary {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #fff !important;
        box-shadow: 0 4px 14px rgba(37, 99, 235, .35);
    }

    .mi-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(37, 99, 235, .45); }

    .mi-btn-glass {
        background: rgba(255, 255, 255, .12);
        color: #fff !important;
        border: 1px solid rgba(255, 255, 255, .2);
    }

    .mi-btn-glass:hover { background: rgba(255, 255, 255, .22); transform: translateY(-1px); }

    .mi-kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .mi-kpi-card {
        background: #fff;
        border: 1px solid var(--mi-border);
        border-radius: 16px;
        padding: 1.2rem 1.25rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, .05);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .mi-kpi-info p {
        margin: 0;
        font-size: .78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--mi-muted);
    }

    .mi-kpi-info h3 {
        margin: .25rem 0 0;
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--mi-text);
    }

    .mi-kpi-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
    }

    .mi-kpi-icon.blue { background: #eff6ff; color: #2563eb; }
    .mi-kpi-icon.green { background: #ecfdf5; color: #10b981; }
    .mi-kpi-icon.amber { background: #fffbeb; color: #f59e0b; }

    .mi-card {
        background: #fff;
        border: 1px solid var(--mi-border);
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, .08);
        overflow: hidden;
    }

    .mi-card-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
    }

    .mi-card-title {
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--mi-text);
        margin: 0;
    }

    .mi-card-body { padding: 1.25rem; }

    .mi-filters { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }

    .mi-input, .mi-select {
        border: 1px solid var(--mi-border);
        border-radius: 10px;
        padding: .5rem .75rem;
        font-size: .85rem;
        color: var(--mi-text);
        background: #fff;
    }

    .mi-input:focus, .mi-select:focus {
        border-color: var(--mi-primary);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .12);
        outline: none;
    }

    .mi-table-wrapper { overflow-x: auto; padding: 0 1rem 1rem; }

    .mi-table { width: 100% !important; margin: 0 !important; border-collapse: separate; border-spacing: 0; }

    .mi-table thead th {
        background: #f8fafc;
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--mi-muted);
        padding: .8rem 1rem;
        border-bottom: 1px solid var(--mi-border);
        white-space: nowrap;
    }

    .mi-table tbody td {
        padding: .8rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: .87rem;
        color: #475569;
    }

    .mi-table tbody tr:hover td { background: #f8fafc; }

    .mi-label {
        font-size: .75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #475569;
        margin-bottom: .35rem;
    }

    .mi-badge {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        border-radius: 30px;
        padding: .25rem .7rem;
        font-size: .72rem;
        font-weight: 700;
        background: #eff6ff;
        color: #1d4ed8;
        white-space: nowrap;
    }

    .mi-badge.muted { background: #f1f5f9; color: #475569; }
    .mi-badge.green { background: #ecfdf5; color: #047857; }
    .mi-badge.amber { background: #fffbeb; color: #b45309; }

    .mi-money { font-weight: 700; color: #0f172a; white-space: nowrap; }

    .mi-empty {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--mi-muted);
    }

    .mi-empty i { font-size: 2.5rem; display: block; margin-bottom: .6rem; }

    .mi-modal .modal-content { border: none; border-radius: 16px; overflow: hidden; }
    .mi-modal .modal-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        color: #fff;
        border-bottom: none;
        padding: 1.1rem 1.4rem;
    }
    .mi-modal .modal-title { font-weight: 800; font-size: 1.05rem; color: #fff; }
    .mi-modal .modal-body { padding: 1.4rem; background: #fff; }
    .mi-modal .modal-footer { background: #f8fafc; border-top: 1px solid #f1f5f9; padding: .9rem 1.4rem; }

    .mi-summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .6rem 1rem;
        margin-bottom: 1rem;
    }

    .mi-summary-item { font-size: .85rem; color: #475569; }
    .mi-summary-item strong { color: #0f172a; }

    .mi-hint { font-size: .72rem; color: #64748b; display: block; margin-top: 2px; }
    .mi-hint.danger { color: #dc2626; font-weight: 600; }
    .mi-hint.ok { color: #059669; font-weight: 600; }

    .mi-row-actions { display: inline-flex; gap: .35rem; flex-wrap: nowrap; }

    .select2-container { width: 100% !important; }
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: .35rem .5rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 24px; }

    .mi-pagination { padding: .75rem 1.25rem; border-top: 1px solid #f1f5f9; }

    @media (max-width: 768px) {
        .mi-hero { padding: 1rem; }
        .mi-hero-title h2 { font-size: 1.05rem; }
        .mi-hero-actions { width: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: .4rem; }
        .mi-hero-actions .mi-btn { justify-content: center; width: 100%; }
        .mi-kpi-grid { grid-template-columns: 1fr; }
        .mi-filters { width: 100%; }
        .mi-filters .mi-input, .mi-filters .mi-select { flex: 1 1 100%; }
        .mi-summary-grid { grid-template-columns: 1fr; }

        .mi-table-wrap thead { display: none; }
        .mi-table-wrap tbody tr {
            display: block;
            border: 1px solid var(--mi-border);
            border-radius: 12px;
            padding: .6rem .7rem;
            margin-bottom: .6rem;
        }
        .mi-table-wrap tbody td {
            display: flex;
            justify-content: space-between;
            gap: .75rem;
            border: none;
            padding: .2rem 0;
            font-size: .8rem;
        }
        .mi-table-wrap tbody td::before {
            content: attr(data-label);
            font-weight: 700;
            color: var(--mi-muted);
            font-size: .68rem;
            text-transform: uppercase;
        }
        .mi-table-wrap tbody td:first-child { display: none; }
    }
</style>
