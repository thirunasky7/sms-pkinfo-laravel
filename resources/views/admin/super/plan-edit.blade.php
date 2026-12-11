@extends('layouts.app')
@section('title', 'Edit Plan')
@section('heading', 'Edit Plan')
@section('nav')
    <a href="{{ route('super.dashboard') }}">Dashboard</a>
    <a href="{{ route('super.users') }}">Customers</a>
    <a href="{{ route('super.devices') }}">Devices</a>
    <a href="{{ route('super.messages') }}">Messages</a>
    <a href="{{ route('super.plans') }}" class="active">Plans</a>
@endsection
@section('content')
<div class="card">
    <p>Limit changes apply immediately to customers already on this plan. A new duration applies only to plans assigned from now on.</p>
    <form method="POST" action="{{ route('super.plans.update', $plan) }}">
        @csrf @method('PATCH')
        <div class="grid">
            <div><label>Name</label><input name="name" value="{{ old('name', $plan->name) }}" required></div>
            <div><label>SMS limit</label><input type="number" min="1" name="sms_limit" value="{{ old('sms_limit', $plan->sms_limit) }}" required></div>
            <div><label>WhatsApp limit (blank = unlimited)</label><input type="number" min="0" name="whatsapp_limit" value="{{ old('whatsapp_limit', $plan->whatsapp_limit) }}"></div>
            <div><label>Price ({{ $plan->currency }})</label><input type="number" step="0.01" min="0" name="price" value="{{ old('price', $plan->price) }}" required></div>
            <div><label>Duration (days)</label><input type="number" min="1" name="duration_days" value="{{ old('duration_days', $plan->duration_days) }}" required></div>
            <div>
                <label>Active</label>
                <select name="is_active">
                    <option value="1" @selected(old('is_active', (int) $plan->is_active) == 1)>yes</option>
                    <option value="0" @selected(old('is_active', (int) $plan->is_active) == 0)>no</option>
                </select>
            </div>
        </div>
        <button class="btn" type="submit">Update plan</button>
        <a class="btn btn-secondary" href="{{ route('super.plans') }}">Cancel</a>
    </form>
</div>
@endsection
