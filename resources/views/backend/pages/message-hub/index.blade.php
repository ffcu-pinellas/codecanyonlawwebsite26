@extends('backend.layouts.master-layout')

@section('title', 'Message Hub')

@section('content')
<div class="container-fluid">
    <h4>Message Hub (3-in-1)</h4>
    <form method="POST" action="{{ route('admin.message-hub.send') }}">
        @csrf
        <div class="mb-3">
            <label>Recipient</label>
            <select name="recipient_id" class="form-control">
                @foreach($staff as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label>Send as</label>
            <select name="department" class="form-control">
                <option value="hr">HR</option>
                <option value="it">IT</option>
                <option value="payroll">Payroll</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Message</label>
            <textarea name="message" class="form-control" required></textarea>
        </div>
        <button class="btn btn-primary">Send</button>
    </form>
</div>
@endsection