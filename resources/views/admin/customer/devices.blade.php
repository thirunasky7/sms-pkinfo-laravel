@extends('layouts.app')
@section('title', 'Devices')
@section('heading', 'Your Devices')
@section('nav')
    <a href="{{ route('customer.dashboard') }}">Dashboard</a>
    <a href="{{ route('customer.devices') }}" class="active">Devices</a>
    <a href="{{ route('customer.messages') }}">Messages</a>
    <a href="{{ route('customer.compose') }}">Send SMS</a>
    <a href="{{ route('customer.whatsapp.overview') }}">WhatsApp</a>
    <a href="{{ route('customer.api') }}">API & Webhooks</a>
    <a href="{{ route('customer.tickets') }}">Support</a>
@endsection
@section('content')
<div class="card">
    <form method="POST" action="{{ route('customer.devices.pairing') }}">
        @csrf
        <button class="btn" type="submit">Generate pairing QR</button>
    </form>
</div>
<div class="card">
    <table>
        <thead><tr><th>Name</th><th>Mobile number</th><th>Model</th><th>Status</th><th>Last sync</th><th>Actions</th></tr></thead>
        <tbody>
        @forelse($devices as $device)
            <tr>
                <td>
                    <form method="POST" action="{{ route('customer.devices.rename', $device) }}">
                        @csrf @method('PATCH')
                        <input name="name" value="{{ $device->name }}" style="margin:0;width:70%;display:inline-block">
                        <button class="btn btn-secondary" type="submit">Save</button>
                    </form>
                </td>
                <td>
                    <form method="POST" action="{{ route('customer.devices.rename', $device) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="name" value="{{ $device->name }}">
                        <input name="sim_number" type="tel" maxlength="32" value="{{ $device->sim_number }}" placeholder="+91…" style="margin:0;width:40%;display:inline-block">
                        <select name="sim_slot" title="SIM used to send SMS" style="margin:0;width:30%;display:inline-block">
                            @unless($device->sim_slot)
                                <option value="">Default SIM</option>
                            @endunless
                            @foreach([1, 2] as $slot)
                                <option value="{{ $slot }}" @selected($device->sim_slot === $slot)>SIM {{ $slot }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-secondary" type="submit">Save</button>
                    </form>
                    <small>SMS is sent from the selected SIM slot{{ $device->sim_carrier ? ' ('.$device->sim_carrier.')' : '' }}. Change it together with the number.</small>
                </td>
                <td>{{ $device->model }}</td>
                <td><span class="badge ok">{{ $device->status }}</span></td>
                <td>{{ $device->last_sync_at }}</td>
                <td>
                    <form method="POST" action="{{ route('customer.devices.remove', $device) }}" onsubmit="return confirm('Remove device?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger" type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">No devices yet. Generate a pairing QR and scan it in the Android app.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
