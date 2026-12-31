@extends('frontend.theme1.auth-staff.layouts.master-layout')

@section('title', $title)

@section('content')
<div class="container-fluid px-0">
    <div class="staff-page-header">
        <div>
            <h4><i class="fas fa-laptop-code mr-2"></i>{{ __('IT & Equipment') }}</h4>
            <p class="text-muted small mb-0">{{ __('Company-issued equipment and assets assigned to you.') }}</p>
        </div>
        <a href="{{ route('staff.dashboard') }}" class="btn btn-outline-secondary btn-sm text-light font-weight-bold px-3">
            <i class="fas fa-arrow-left mr-1"></i> {{ __('Dashboard') }}
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8 mx-auto">
            @if(session('message'))
                <div class="alert alert-{{ session('alert-type', 'success') }} alert-dismissible fade show">
                    {{ session('message') }}
                    <button type="button" class="close" data-dismiss="alert"><span>×</span></button>
                </div>
            @endif

            <div class="card staff-profile-card mb-4">
                <div class="card-header bg-dark border-secondary">
                    <h6 class="mb-0 font-weight-bold text-white"><i class="fas fa-box mr-2 text-warning"></i>{{ __('Assigned Equipment') }}</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead style="background:#1e293b;">
                                <tr>
                                    <th style="width:20%;">{{ __('Item') }}</th>
                                    <th style="width:25%;">{{ __('Model / Description') }}</th>
                                    <th style="width:20%;">{{ __('Serial Number') }}</th>
                                    <th style="width:15%;">{{ __('Status') }}</th>
                                    <th style="width:20%;">{{ __('Issued') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($equipment as $eq)
                                <tr>
                                    <td>
                                        <i class="fas fa-{{ $eq['name'] === 'Laptop' ? 'laptop' : ($eq['name'] === 'Monitor' ? 'desktop' : ($eq['name'] === 'Keyboard' ? 'keyboard' : ($eq['name'] === 'Mouse' ? 'mouse' : ($eq['name'] === 'Headset' ? 'headset' : ($eq['name'] === 'Webcam' ? 'video' : 'network-wired'))))) }} text-warning mr-2"></i>
                                        {{ $eq['name'] }}
                                    </td>
                                    <td>{{ $eq['item'] }}</td>
                                    <td class="font-mono">{{ $eq['serial'] }}</td>
                                    <td>
                                        <span class="badge {{ $eq['status'] === 'assigned' ? 'badge-success' : 'badge-warning' }} px-3 py-2">
                                            {{ ucfirst($eq['status']) }}
                                        </span>
                                    </td>
                                    <td>{{ $eq['issued_at'] ?: __('Pending') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('staff.it-equipment.acknowledge') }}" id="ackForm" class="d-none">
                @csrf
            </form>

            <div class="text-center mt-4">
                <button type="button" class="btn btn-primary btn-lg px-5" onclick="confirmAcknowledge()">
                    <i class="fas fa-check-circle mr-2"></i>{{ __('I Have Received All Equipment') }}
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function confirmAcknowledge() {
        if (confirm('{{ __("Confirm that you have received all listed IT equipment?") }}')) {
            document.getElementById('ackForm').submit();
        }
    }
</script>
@endpush