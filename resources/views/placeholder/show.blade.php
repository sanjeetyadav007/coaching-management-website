@extends('layouts.app')

@section('title', $moduleLabel ?? ucfirst($module ?? 'Module'))

@section('breadcrumbs')
    <x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => $moduleLabel ?? ucfirst($module ?? 'Module')]]" />
@endsection

@section('content')
@php
    $label = $moduleLabel ?? ucwords(str_replace(['-', '_'], ' ', $module ?? 'module'));
    $phase = $phase ?? 2;
@endphp

<x-sos-card>
    <x-sos-empty-state icon="construction" :title="$label . ' — coming in Phase ' . $phase"
        :description="'The ' . $label . ' module is planned for Phase ' . $phase . ' of SCHOOL OS. It is not available yet, and no data is shown here because the module has not been built.'">
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <x-sos-button variant="primary" href="{{ route('dashboard') }}" icon="layout-dashboard">Back to dashboard</x-sos-button>
            <x-sos-button variant="secondary" href="{{ route('settings.index') }}" icon="settings">School settings</x-sos-button>
        </div>
    </x-sos-empty-state>
</x-sos-card>
@endsection
