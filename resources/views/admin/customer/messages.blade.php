@extends('layouts.app')
@section('title', 'Messages')
@section('heading', 'Message Logs')
@section('nav')
    <a href="{{ route('customer.dashboard') }}">Dashboard</a>
    <a href="{{ route('customer.devices') }}">Devices</a>
    <a href="{{ route('customer.messages') }}" class="active">Messages</a>
    <a href="{{ route('customer.compose') }}">Send SMS</a>
    <a href="{{ route('customer.whatsapp.overview') }}">WhatsApp</a>
    <a href="{{ route('customer.api') }}">API & Webhooks</a>
    <a href="{{ route('customer.tickets') }}">Support</a>
@endsection
@section('content')
<div class="card">
    <table>
        <thead><tr><th>To</th><th>Body</th><th>Status</th><th>Retries</th><th>When</th></tr></thead>
        <tbody>
        @foreach($messages as $m)
            <tr>
                <td>{{ $m->recipient }}</td>
                <td>{{ \Illuminate\Support\Str::limit($m->body, 60) }}</td>
                <td>{{ $m->status }}</td>
                <td>{{ $m->retry_count }}</td>
                <td>{{ $m->created_at }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    {{ $messages->links() }}
</div>
@endsection
