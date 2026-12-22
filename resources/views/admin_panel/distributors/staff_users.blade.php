@extends('admin_panel.layout.app')

@section('content')
<style>
    .dist-module-container {
        padding: 12px 18px 30px !important;
    }
    @media (min-width: 992px) {
        .dist-module-container {
            padding: 16px 28px 30px !important;
        }
    }
    .dist-kpi-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #eef2f6;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        padding: 14px 18px !important;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .perm-module-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .perm-module-row {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 12px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .perm-module-title {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        min-width: 145px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .perm-module-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        flex: 1 1 auto;
    }
    .perm-chip {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        padding: 5px 9px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.78rem;
        line-height: 1.2;
        cursor: pointer;
        user-select: none;
        margin: 0;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .perm-chip input[type="checkbox"] {
        position: static !important;
        margin: 0 !important;
        flex-shrink: 0 !important;
        width: 16px !important;
        height: 16px !important;
        cursor: pointer;
    }
    .perm-chip span {
        display: inline-block;
        color: #1e293b;
        font-weight: 500;
    }
    .perm-chip:hover {
        border-color: #0f766e;
        background: #f0fdfa;
    }
</style>

<div class="container-fluid dist-module-container">
    @include('admin_panel.distributors.partials.navigation_tabs')

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 mt-1">
        <div>
            <h5 class="mb-1 fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                <i class="fas fa-user-shield" style="color: #0f766e;"></i>
                Distributor Staff Users &amp; Order Bookers
                <span class="badge rounded-pill text-white" style="background: #0f766e; font-size: 0.68rem;">Company Only</span>
            </h5>
            <p class="text-muted small mb-0">
                Create and manage distributor-side staff accounts &amp; order bookers with page-level portal permissions. Hidden from distributors.
            </p>
        </div>
        <button type="button" class="btn btn-sm text-white fw-semibold px-3 py-2 rounded-3 shadow-sm"
                style="background: linear-gradient(135deg, #0f766e, #0d9488);"
                data-bs-toggle="modal" data-bs-target="#addStaffUserModal">
            <i class="fas fa-user-plus me-1"></i> Add Staff / Booker
        </button>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4">
            <div class="dist-kpi-card">
                <div>
                    <div class="text-muted small fw-semibold">Staff Users</div>
                    <div class="fs-4 fw-bold text-dark">{{ $stats['total_staff'] }}</div>
                </div>
                <div class="rounded-3 p-2 bg-success-subtle text-success"><i class="fas fa-users-cog fa-lg"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="dist-kpi-card">
                <div>
                    <div class="text-muted small fw-semibold">Order Bookers</div>
                    <div class="fs-4 fw-bold text-dark">{{ $stats['total_bookers'] }}</div>
                </div>
                <div class="rounded-3 p-2 bg-info-subtle text-info"><i class="fas fa-user-tie fa-lg"></i></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="dist-kpi-card">
                <div>
                    <div class="text-muted small fw-semibold">Inactive</div>
                    <div class="fs-4 fw-bold text-muted">{{ $stats['inactive'] }}</div>
                </div>
                <div class="rounded-3 p-2 bg-secondary-subtle text-secondary"><i class="fas fa-user-slash fa-lg"></i></div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body py-2.5 px-3">
            <form method="GET" action="{{ route('admin.distributors.staff_users') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-muted mb-1">Distributor</label>
                    <select name="distributor_id" class="form-select form-select-sm">
                        <option value="">All Distributors</option>
                        @foreach($distributors as $dist)
                            <option value="{{ $dist->id }}" {{ request('distributor_id') == $dist->id ? 'selected' : '' }}>
                                {{ $dist->name }} ({{ $dist->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-muted mb-1">Type</label>
                    <select name="usertype" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <option value="distributor_staff" {{ request('usertype') === 'distributor_staff' ? 'selected' : '' }}>Staff User</option>
                        <option value="order_booker" {{ request('usertype') === 'order_booker' ? 'selected' : '' }}>Order Booker</option>
                        <option value="inactive_staff" {{ request('usertype') === 'inactive_staff' ? 'selected' : '' }}>Inactive Staff</option>
                        <option value="inactive_booker" {{ request('usertype') === 'inactive_booker' ? 'selected' : '' }}>Inactive Booker</option>
                    </select>
                </div>
                <div class="col-6 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Name or email...">
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-grow-1"><i class="fas fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('admin.distributors.staff_users') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted text-uppercase">
                            <th class="ps-3">User</th>
                            <th>Distributor</th>
                            <th>Type</th>
                            <th>Allowed Pages / Roles</th>
                            <th class="text-end pe-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffUsers as $su)
                            @php
                                $directPerms = $su->permissions->pluck('name')->filter(fn($p) => str_starts_with($p, 'Portal '))->values()->all();
                                $userRoles = $su->roles->pluck('name')->values()->all();
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $su->name }}</div>
                                    <div class="small text-muted">{{ $su->email }}</div>
                                </td>
                                <td>
                                    @if($su->assignedDistributor)
                                        <span class="fw-semibold text-dark">{{ $su->assignedDistributor->name }}</span>
                                        <div class="small text-muted font-monospace">{{ $su->assignedDistributor->code }}</div>
                                    @else
                                        <span class="text-danger small">Unassigned</span>
                                    @endif
                                </td>
                                <td>
                                    @if($su->usertype === 'distributor_staff')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Staff User</span>
                                    @elseif($su->usertype === 'order_booker')
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">Order Booker</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                    @endif
                                </td>
                                <td style="max-width: 340px;">
                                    @if($su->usertype === 'order_booker')
                                        <span class="badge bg-light text-dark border small">Portal Booker Interface</span>
                                    @else
                                        @foreach($userRoles as $rn)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1 me-1">{{ $rn }}</span>
                                        @endforeach
                                        @foreach($directPerms as $dp)
                                            <span class="badge bg-light text-dark border mb-1 me-1" style="font-weight: 500;">{{ str_replace('Portal ', '', $dp) }}</span>
                                        @endforeach
                                        @if(empty($userRoles) && empty($directPerms))
                                            <span class="text-muted small">No pages assigned</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary rounded-2 me-1 btn-edit-staff"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editStaffUserModal"
                                            data-id="{{ $su->id }}"
                                            data-name="{{ $su->name }}"
                                            data-email="{{ $su->email }}"
                                            data-distributor="{{ $su->distributor_id }}"
                                            data-usertype="{{ $su->usertype }}"
                                            data-perms='@json($directPerms)'
                                            data-roles='@json($userRoles)'
                                            data-url="{{ route('admin.distributors.staff_users.update', $su->id) }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.distributors.staff_users.destroy', $su->id) }}"
                                          class="d-inline" onsubmit="return confirm('Delete/deactivate user {{ addslashes($su->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fas fa-user-shield fa-2x mb-2 d-block opacity-25"></i>
                                    No distributor staff users or order bookers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($staffUsers->hasPages())
            <div class="card-footer bg-white border-0 py-2">
                {{ $staffUsers->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Add Staff / Booker Modal -->
<div class="modal fade" id="addStaffUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('admin.distributors.staff_users.store') }}" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="fas fa-user-plus text-teal me-1"></i> Add Distributor Staff / Order Booker</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 68vh; overflow-y: auto;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Distributor <span class="text-danger">*</span></label>
                            <select name="distributor_id" class="form-select" required>
                                <option value="">-- Select Distributor --</option>
                                @foreach($distributors as $dist)
                                    <option value="{{ $dist->id }}">{{ $dist->name }} ({{ $dist->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Account Type <span class="text-danger">*</span></label>
                            <select name="usertype" class="form-select" id="addUserType" required>
                                <option value="distributor_staff">Staff User (Custom Portal Pages)</option>
                                <option value="order_booker">Order Booker (Booking Pages Only)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required placeholder="e.g. Ali Sales">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Email (Login ID) <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required placeholder="ali@distributor.com">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min 6 chars">
                        </div>
                    </div>

                    <div id="addPermissionsSection" class="mt-3 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-bold small mb-0 text-dark">Allowed Distributor Portal Pages</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="toggleAllPerms('#addPermissionsSection', true)">Select All</button>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger" onclick="toggleAllPerms('#addPermissionsSection', false)">Clear</button>
                            </div>
                        </div>
                        <div class="perm-module-list">
                            @foreach($portalPermissionModules as $moduleName => $modulePerms)
                                <div class="perm-module-row">
                                    <div class="perm-module-title">
                                        <span>{{ $moduleName }}</span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.7rem;" onclick="toggleRowPerms(this, true)">All</button>
                                    </div>
                                    <div class="perm-module-actions">
                                        @foreach($modulePerms as $permName => $actionLabel)
                                            <label class="perm-chip">
                                                <input type="checkbox" name="permissions[]" value="{{ $permName }}">
                                                <span>{{ $actionLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <label class="form-label small fw-semibold text-muted">Optional: Assign Role(s)</label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($roles as $role)
                                    @if(!in_array($role->name, ['Super Admin', 'super-admin', 'Admin'], true))
                                        <label class="perm-chip py-1 px-2">
                                            <input type="checkbox" name="roles[]" value="{{ $role->name }}">
                                            <span>{{ $role->name }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
            </div>
            <div class="modal-footer border-top bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn text-white px-4 fw-semibold" style="background: #0f766e;">
                    <i class="fas fa-save me-1"></i> Save User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Staff / Booker Modal -->
<div class="modal fade" id="editStaffUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="editStaffUserForm" action="" class="modal-content border-0 rounded-4 shadow">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="fas fa-user-edit text-primary me-1"></i> Edit Distributor Staff / Order Booker</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" data-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="max-height: 68vh; overflow-y: auto;">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Distributor <span class="text-danger">*</span></label>
                            <select name="distributor_id" id="editDistributorId" class="form-select" required>
                                @foreach($distributors as $dist)
                                    <option value="{{ $dist->id }}">{{ $dist->name }} ({{ $dist->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Account Type / Status <span class="text-danger">*</span></label>
                            <select name="usertype" id="editUserType" class="form-select" required>
                                <option value="distributor_staff">Staff User (Active)</option>
                                <option value="order_booker">Order Booker (Active)</option>
                                <option value="inactive_staff">Inactive Staff</option>
                                <option value="inactive_booker">Inactive Booker</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="editName" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editEmail" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">New Password <span class="text-muted small">(optional)</span></label>
                            <input type="password" name="password" class="form-control" minlength="6" placeholder="Leave blank to keep">
                        </div>
                    </div>

                    <div id="editPermissionsSection" class="mt-3 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-bold small mb-0 text-dark">Allowed Distributor Portal Pages</label>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" onclick="toggleAllPerms('#editPermissionsSection', true)">Select All</button>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger" onclick="toggleAllPerms('#editPermissionsSection', false)">Clear</button>
                            </div>
                        </div>
                        <div class="perm-module-list">
                            @foreach($portalPermissionModules as $moduleName => $modulePerms)
                                <div class="perm-module-row">
                                    <div class="perm-module-title">
                                        <span>{{ $moduleName }}</span>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.7rem;" onclick="toggleRowPerms(this, true)">All</button>
                                    </div>
                                    <div class="perm-module-actions">
                                        @foreach($modulePerms as $permName => $actionLabel)
                                            <label class="perm-chip">
                                                <input type="checkbox" class="edit-perm-cb" name="permissions[]" value="{{ $permName }}">
                                                <span>{{ $actionLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <label class="form-label small fw-semibold text-muted">Optional: Assign Role(s)</label>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($roles as $role)
                                    @if(!in_array($role->name, ['Super Admin', 'super-admin', 'Admin'], true))
                                        <label class="perm-chip py-1 px-2">
                                            <input type="checkbox" class="edit-role-cb" name="roles[]" value="{{ $role->name }}">
                                            <span>{{ $role->name }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
            </div>
            <div class="modal-footer border-top bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                    <i class="fas fa-save me-1"></i> Update User
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleAllPerms(containerSelector, checked) {
        document.querySelectorAll(containerSelector + ' input[name="permissions[]"]').forEach(function (cb) {
            cb.checked = checked;
        });
    }

    function toggleRowPerms(btn, checked) {
        const row = btn.closest('.perm-module-row');
        if (!row) return;
        const cbs = row.querySelectorAll('input[name="permissions[]"]');
        const allChecked = Array.from(cbs).every(cb => cb.checked);
        cbs.forEach(cb => cb.checked = !allChecked);
    }

    function syncPermVisibility(selectEl, sectionEl) {
        if (!selectEl || !sectionEl) return;
        sectionEl.style.display = (selectEl.value === 'distributor_staff') ? 'block' : 'none';
    }

    document.addEventListener('DOMContentLoaded', function () {
        const addType = document.getElementById('addUserType');
        const addSection = document.getElementById('addPermissionsSection');
        if (addType) {
            syncPermVisibility(addType, addSection);
            addType.addEventListener('change', () => syncPermVisibility(addType, addSection));
        }

        const editType = document.getElementById('editUserType');
        const editSection = document.getElementById('editPermissionsSection');
        if (editType) {
            editType.addEventListener('change', () => syncPermVisibility(editType, editSection));
        }

        document.querySelectorAll('.btn-edit-staff').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('editStaffUserForm').action = this.dataset.url;
                document.getElementById('editName').value = this.dataset.name;
                document.getElementById('editEmail').value = this.dataset.email;
                document.getElementById('editDistributorId').value = this.dataset.distributor;
                document.getElementById('editUserType').value = this.dataset.usertype;

                let perms = [];
                let roles = [];
                try { perms = JSON.parse(this.dataset.perms || '[]'); } catch (e) {}
                try { roles = JSON.parse(this.dataset.roles || '[]'); } catch (e) {}

                document.querySelectorAll('.edit-perm-cb').forEach(cb => cb.checked = perms.includes(cb.value));
                document.querySelectorAll('.edit-role-cb').forEach(cb => cb.checked = roles.includes(cb.value));

                syncPermVisibility(editType, editSection);
            });
        });
    });
</script>
@endsection
