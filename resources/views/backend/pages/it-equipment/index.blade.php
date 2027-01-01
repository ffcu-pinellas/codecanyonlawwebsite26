@extends('backend.layouts.master-layout')

@section('title', 'IT & Equipment Management')

@section('content')
<div id="wrapper-content">
<div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap:10px;">
        <div>
            <h4 class="text-white mb-0"><i class="fas fa-laptop-code text-warning mr-2"></i>IT &amp; Equipment Management</h4>
            <small class="text-muted">Assign, ship, track, and audit firm hardware and software across staff and applicants.</small>
        </div>
        <button type="button" class="btn btn-warning font-weight-bold text-dark" data-toggle="modal" data-target="#addEquipmentModal">
            <i class="fas fa-plus mr-1"></i> Add Equipment
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <div class="card bg-dark border-secondary shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-hover table-bordered mb-0">
                    <thead style="background:#1e293b;">
                        <tr>
                            <th>Asset Tag</th>
                            <th>Name &amp; Category</th>
                            <th>Serial / Tracking</th>
                            <th>Status</th>
                            <th>Assigned To</th>
                            <th>Expected Delivery</th>
                            <th>Acknowledged</th>
                            <th style="width:130px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($equipment as $item)
                        @php
                            $badge = match($item->status) {
                                'available' => 'badge-success',
                                'preparing', 'requested', 'ordered', 'pending_delivery' => 'badge-primary',
                                'shipped', 'assigned', 'in_use' => 'badge-info',
                                'returned', 'retired', 'decommissioned' => 'badge-secondary',
                                'maintenance', 'repair' => 'badge-warning text-dark',
                                'lost' => 'badge-danger',
                                default => 'badge-light text-dark',
                            };
                        @endphp
                        <tr>
                            <td class="font-weight-bold text-warning">{{ $item->asset_tag ?: '—' }}</td>
                            <td>
                                <strong class="text-white">{{ $item->name }}</strong>
                                <div class="small text-muted text-capitalize">{{ $item->category }}</div>
                                @if($item->notes)
                                    <div class="small text-muted text-truncate" style="max-width:210px;" title="{{ $item->notes }}">{{ $item->notes }}</div>
                                @endif
                            </td>
                            <td>
                                <div><small class="text-muted">SN:</small> <code>{{ $item->serial_number ?: '—' }}</code></div>
                                @if($item->tracking_number)
                                    <div class="small text-info">{{ $item->carrier ? $item->carrier . ': ' : '' }}{{ $item->tracking_number }}</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $badge }} px-2 py-1 text-uppercase">{{ str_replace('_', ' ', $item->status) }}</span></td>
                            <td>
                                @if($item->assignee)
                                    <div>{{ $item->assignee->name }} <span class="badge badge-info">Staff</span></div>
                                    <div class="small text-muted">{{ $item->assigned_at?->format('M d, Y') }}</div>
                                @elseif($item->applicant)
                                    <div>{{ $item->applicant->name }} <span class="badge badge-warning text-dark">Applicant</span></div>
                                @else
                                    <span class="text-muted">Unassigned</span>
                                @endif
                            </td>
                            <td>{{ $item->expected_delivery_at?->format('M d, Y') ?? '—' }}</td>
                            <td>
                                @if($item->acknowledged_at)
                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i>{{ $item->acknowledged_at->format('M d, Y') }}</span>
                                @elseif($item->assigned_to)
                                    <form action="{{ route('admin.it-equipment.acknowledge', $item->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-xs btn-outline-warning" title="Mark Acknowledged">Pending</button>
                                    </form>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="button" class="btn btn-sm btn-outline-info mr-1" data-toggle="modal" data-target="#editEquipmentModal{{ $item->id }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('admin.it-equipment.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this equipment item?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editEquipmentModal{{ $item->id }}" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                <form method="POST" action="{{ route('admin.it-equipment.update', $item->id) }}" class="modal-content bg-dark text-white border-secondary">
                                    @csrf @method('PUT')
                                    <div class="modal-header border-secondary">
                                        <h5 class="modal-title">Edit Equipment</h5>
                                        <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label>Name</label>
                                                <input type="text" name="name" class="form-control bg-dark text-white border-secondary" value="{{ $item->name }}" required>
                                            </div>
                                            <div class="form-group col-md-3">
                                                <label>Category</label>
                                                <select name="category" class="form-control bg-dark text-white border-secondary">
                                                    @foreach($categories as $cat)
                                                        <option value="{{ $cat }}" {{ $item->category === $cat ? 'selected' : '' }}>{{ ucfirst($cat) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group col-md-3">
                                                <label>Status</label>
                                                <select name="status" class="form-control bg-dark text-white border-secondary">
                                                    @foreach($statuses as $st)
                                                        <option value="{{ $st }}" {{ $item->status === $st ? 'selected' : '' }}>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-4">
                                                <label>Asset Tag</label>
                                                <input type="text" name="asset_tag" class="form-control bg-dark text-white border-secondary" value="{{ $item->asset_tag }}">
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label>Serial Number</label>
                                                <input type="text" name="serial_number" class="form-control bg-dark text-white border-secondary" value="{{ $item->serial_number }}">
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label>Expected Delivery</label>
                                                <input type="date" name="expected_delivery_at" class="form-control bg-dark text-white border-secondary" value="{{ $item->expected_delivery_at?->format('Y-m-d') }}">
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-4">
                                                <label>Carrier</label>
                                                <input type="text" name="carrier" class="form-control bg-dark text-white border-secondary" value="{{ $item->carrier }}" placeholder="FedEx, UPS, DHL...">
                                            </div>
                                            <div class="form-group col-md-8">
                                                <label>Tracking Reference</label>
                                                <input type="text" name="tracking_number" class="form-control bg-dark text-white border-secondary" value="{{ $item->tracking_number }}">
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-6">
                                                <label>Assign to Staff</label>
                                                <select name="assigned_to" class="form-control bg-dark text-white border-secondary">
                                                    <option value="">Unassigned</option>
                                                    @foreach($staff as $u)
                                                        <option value="{{ $u->id }}" {{ $item->assigned_to == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group col-md-6">
                                                <label>Or Assign to Pre-Hire Applicant</label>
                                                <select name="applicant_id" class="form-control bg-dark text-white border-secondary">
                                                    <option value="">None</option>
                                                    @foreach($applicants ?? [] as $a)
                                                        <option value="{{ $a->id }}" {{ $item->applicant_id == $a->id ? 'selected' : '' }}>{{ $a->name }} ({{ $a->email }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="form-group mb-0">
                                            <label>Notes</label>
                                            <textarea name="notes" class="form-control bg-dark text-white border-secondary" rows="2">{{ $item->notes }}</textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-secondary">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-warning font-weight-bold text-dark">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">No IT equipment records yet. Click <strong>Add Equipment</strong> to get started.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Add Equipment Modal -->
<div class="modal fade" id="addEquipmentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <form method="POST" action="{{ route('admin.it-equipment.store') }}" class="modal-content bg-dark text-white border-secondary">
            @csrf
            <div class="modal-header border-secondary">
                <h5 class="modal-title"><i class="fas fa-plus-circle text-warning mr-2"></i>Add IT Equipment</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Equipment Name</label>
                        <input type="text" name="name" class="form-control bg-dark text-white border-secondary" placeholder="e.g. MacBook Pro 14&quot;" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Category</label>
                        <select name="category" class="form-control bg-dark text-white border-secondary">
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label>Status</label>
                        <select name="status" class="form-control bg-dark text-white border-secondary">
                            @foreach($statuses as $st)
                                <option value="{{ $st }}">{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Asset Tag</label>
                        <input type="text" name="asset_tag" class="form-control bg-dark text-white border-secondary" placeholder="e.g. CPA-LT-001">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Serial Number</label>
                        <input type="text" name="serial_number" class="form-control bg-dark text-white border-secondary">
                    </div>
                    <div class="form-group col-md-4">
                        <label>Expected Delivery</label>
                        <input type="date" name="expected_delivery_at" class="form-control bg-dark text-white border-secondary">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Carrier</label>
                        <input type="text" name="carrier" class="form-control bg-dark text-white border-secondary" placeholder="FedEx, UPS, DHL...">
                    </div>
                    <div class="form-group col-md-8">
                        <label>Tracking Reference</label>
                        <input type="text" name="tracking_number" class="form-control bg-dark text-white border-secondary">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Assign to Staff (optional)</label>
                        <select name="assigned_to" class="form-control bg-dark text-white border-secondary">
                            <option value="">Unassigned</option>
                            @foreach($staff as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Or Pre-Hire Applicant (optional)</label>
                        <select name="applicant_id" class="form-control bg-dark text-white border-secondary">
                            <option value="">None</option>
                            @foreach($applicants ?? [] as $a)
                                <option value="{{ $a->id }}">{{ $a->name }} ({{ $a->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning font-weight-bold text-dark">Add Equipment</button>
            </div>
        </form>
    </div>
</div>
@endsection
