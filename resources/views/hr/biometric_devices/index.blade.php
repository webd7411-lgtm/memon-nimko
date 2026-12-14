@extends('admin_panel.layout.app')

@section('title', 'Biometric Devices - HR Management')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">
@include('hr._styles')
<div class="hr-page-hdr d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="fw-bold mb-0"><i class="bi bi-fingerprint me-2"></i>Biometric Devices</h5>
    <div class="d-flex gap-2 no-print">
        <button type="button" onclick="window.print()" class="btn btn-outline-light btn-sm fw-semibold">
            <i class="bi bi-printer me-1"></i> Print
        </button>
        <button class="btn btn-light btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#addDeviceModal">
            <i class="bi bi-plus-lg me-1"></i> Add Device
        </button>
    </div>
</div>

@include('hr._filter_bar', ['searchLabel' => 'Device Name / IP / Location', 'resetUrl' => route('biometric-devices.index')])

<div class="hr-card p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr>
                <th>#</th>
                <th>Device Name</th>
                <th>IP Address</th>
                <th>Port</th>
                <th>Serial #</th>
                <th>Location</th>
                <th>Last Synced</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            @forelse($devices as $dev)
                <tr>
                    <td>{{ $dev->id }}</td>
                    <td class="fw-semibold">{{ $dev->device_name }}</td>
                    <td><code>{{ $dev->ip_address }}</code></td>
                    <td>{{ $dev->port }}</td>
                    <td>{{ $dev->serial_number ?? '-' }}</td>
                    <td>{{ $dev->location ?? '-' }}</td>
                    <td class="small text-muted">{{ $dev->last_synced_at ? $dev->last_synced_at->format('d M Y h:i A') : 'Never' }}</td>
                    <td><span class="badge {{ $dev->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($dev->status) }}</span></td>
                    <td class="text-end">
                        <form action="{{ route('biometric-devices.sync', $dev) }}" method="POST" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-outline-success" title="Sync Device"><i class="bi bi-arrow-repeat"></i></button>
                        </form>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDeviceModal{{ $dev->id }}"><i class="bi bi-pencil"></i></button>
                        <form action="{{ route('biometric-devices.destroy', $dev) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete device?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editDeviceModal{{ $dev->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('biometric-devices.update', $dev) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title fw-bold">Edit Biometric Device</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-3"><label class="form-label small fw-semibold">Device Name *</label><input type="text" name="device_name" class="form-control" value="{{ $dev->device_name }}" required></div>
                                <div class="row g-2 mb-3">
                                    <div class="col-8"><label class="form-label small fw-semibold">IP Address *</label><input type="text" name="ip_address" class="form-control" value="{{ $dev->ip_address }}" required></div>
                                    <div class="col-4"><label class="form-label small fw-semibold">Port *</label><input type="number" name="port" class="form-control" value="{{ $dev->port }}" required></div>
                                </div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Serial Number</label><input type="text" name="serial_number" class="form-control" value="{{ $dev->serial_number }}"></div>
                                <div class="mb-3"><label class="form-label small fw-semibold">Location</label><input type="text" name="location" class="form-control" value="{{ $dev->location }}"></div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active" {{ $dev->status === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ $dev->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Update</button></div>
                        </form>
                    </div>
                </div>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-4">No biometric devices configured.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="addDeviceModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('biometric-devices.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Biometric Device</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label small fw-semibold">Device Name *</label><input type="text" name="device_name" class="form-control" required placeholder="Main Entrance ZKTeco"></div>
                <div class="row g-2 mb-3">
                    <div class="col-8"><label class="form-label small fw-semibold">IP Address *</label><input type="text" name="ip_address" class="form-control" required placeholder="192.168.1.201"></div>
                    <div class="col-4"><label class="form-label small fw-semibold">Port *</label><input type="number" name="port" class="form-control" value="4370" required></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Serial Number</label><input type="text" name="serial_number" class="form-control"></div>
                <div class="mb-3"><label class="form-label small fw-semibold">Location</label><input type="text" name="location" class="form-control"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
</div>
@endsection

