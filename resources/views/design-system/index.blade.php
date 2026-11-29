@extends('layouts.app')

@section('title', 'Design System')

@section('breadcrumbs')
    <x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Design System']]" />
@endsection

@section('content')
<div class="sos-page-header">
    <div>
        <h1 class="sos-page-title">Design system</h1>
        <p class="sos-page-subtitle">Reusable SCHOOL OS components — tokens, buttons, forms, tables, feedback and navigation.</p>
    </div>
    <x-sos-button variant="secondary" icon="sun" data-theme-toggle>Switch theme</x-sos-button>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-6">
        <x-sos-card title="Buttons" subtitle="Variants and sizes">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <x-sos-button variant="primary">Primary</x-sos-button>
                <x-sos-button variant="accent">Accent</x-sos-button>
                <x-sos-button variant="secondary">Secondary</x-sos-button>
                <x-sos-button variant="danger">Danger</x-sos-button>
                <x-sos-button variant="ghost">Ghost</x-sos-button>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                <x-sos-button variant="primary" size="sm" icon="plus">Small</x-sos-button>
                <x-sos-button variant="primary" size="md" icon="plus">Medium</x-sos-button>
                <x-sos-button variant="primary" size="lg" icon="plus">Large</x-sos-button>
                <x-sos-button variant="secondary" disabled>Disabled</x-sos-button>
            </div>
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-sos-card title="Badges" subtitle="Status indicators">
            <div class="d-flex flex-wrap gap-2">
                <x-sos-badge variant="success">Active</x-sos-badge>
                <x-sos-badge variant="warning">Pending</x-sos-badge>
                <x-sos-badge variant="danger">Overdue</x-sos-badge>
                <x-sos-badge variant="info">Info</x-sos-badge>
                <x-sos-badge variant="primary">Primary</x-sos-badge>
                <x-sos-badge variant="neutral">Neutral</x-sos-badge>
            </div>
            <div class="mt-3">
                <x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Design System']]" />
            </div>
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-sos-card title="Stat cards" subtitle="Dashboard metrics">
            <div class="row g-3">
                <div class="col-6"><x-sos-stat-card label="Students" value="1,248" icon="users" sub="Active enrolments" /></div>
                <div class="col-6"><x-sos-stat-card label="Fee collected" value="₹4,82,500" icon="wallet" sub="This session" /></div>
            </div>
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-sos-card title="Form fields" subtitle="Inputs and selects with labels, hints and errors">
            <x-sos-input label="Student name" name="demo_name" value="Aarav Sharma" hint="Full name as on the admission form." />
            <x-sos-select label="Class" name="demo_class" :options="['6' => 'Class 6', '7' => 'Class 7', '8' => 'Class 8']" value="7" placeholder="Select class" />
            <x-sos-input label="Remarks" name="demo_remarks" type="textarea" value="Sample remarks text." />
        </x-sos-card>
    </div>

    <div class="col-12">
        <x-sos-card title="Table" subtitle="With headers, badges and row actions">
            <x-sos-table :headers="['Student', 'Class', 'Status', 'Fee due']">
                <tr><td>Aarav Sharma</td><td>Class 7-A</td><td><x-sos-badge variant="success">Active</x-sos-badge></td><td>₹0</td></tr>
                <tr><td>Meera Patel</td><td>Class 6-B</td><td><x-sos-badge variant="warning">Fee pending</x-sos-badge></td><td>₹2,400</td></tr>
                <tr><td>Rohan Verma</td><td>Class 8-A</td><td><x-sos-badge variant="success">Active</x-sos-badge></td><td>₹0</td></tr>
            </x-sos-table>
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-sos-card title="Tabs" subtitle="Switchable panels">
            <x-sos-tabs :tabs="['overview' => 'Overview', 'fees' => 'Fees', 'attendance' => 'Attendance']" active="overview">
                <div id="tab-overview" data-tab-pane><p class="mb-0">Overview content goes here.</p></div>
                <div id="tab-fees" data-tab-pane class="d-none"><p class="mb-0">Fees content goes here.</p></div>
                <div id="tab-attendance" data-tab-pane class="d-none"><p class="mb-0">Attendance content goes here.</p></div>
            </x-sos-tabs>
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-sos-card title="Filter bar" subtitle="Search and filter controls">
            <x-sos-filter-bar action="#">
                <div class="sos-filter-field">
                    <label class="sos-label" for="ds-search">Search</label>
                    <input type="search" id="ds-search" class="sos-input" placeholder="Search students…">
                </div>
                <div class="sos-filter-field">
                    <label class="sos-label" for="ds-class">Class</label>
                    <select id="ds-class" class="sos-select"><option value="">All classes</option><option>Class 6</option><option>Class 7</option></select>
                </div>
                <x-sos-button type="submit" variant="primary" icon="filter">Apply</x-sos-button>
            </x-sos-filter-bar>
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-sos-card title="Empty state & skeleton" subtitle="Loading and no-data states">
            <x-sos-empty-state icon="inbox" title="No records found" description="Try adjusting the filters, or add a new record to get started.">
                <x-sos-button variant="primary" size="sm" icon="plus">Add record</x-sos-button>
            </x-sos-empty-state>
            <div class="sos-divider"></div>
            <x-sos-skeleton :lines="3" />
        </x-sos-card>
    </div>

    <div class="col-12 col-lg-6">
        <x-sos-card title="Modal, drawer & confirm" subtitle="Overlays triggered from this page">
            <div class="d-flex flex-wrap gap-2">
                <x-sos-button variant="secondary" data-bs-toggle="modal" data-bs-target="#demo-modal">Open modal</x-sos-button>
                <x-sos-button variant="secondary" data-drawer-open="#demo-drawer">Open drawer</x-sos-button>
                <x-sos-button variant="danger" data-bs-toggle="modal" data-bs-target="#demo-confirm">Delete (confirm)</x-sos-button>
                <x-sos-button variant="secondary" onclick="SOS.toast('This is a toast notification.', 'success')">Show toast</x-sos-button>
            </div>
            <p class="sos-hint mt-3 mb-0">Toasts also appear automatically for session success/error messages.</p>
        </x-sos-card>
    </div>
</div>

<x-sos-modal id="demo-modal" title="Example modal">
    <p class="mb-0">This is a modal dialog. It uses Bootstrap's modal with SCHOOL OS styling.</p>
    <x-slot:footer>
        <button type="button" class="sos-btn sos-btn-secondary sos-btn-md" data-bs-dismiss="modal">Close</button>
        <button type="button" class="sos-btn sos-btn-primary sos-btn-md" data-bs-dismiss="modal">Save changes</button>
    </x-slot:footer>
</x-sos-modal>

<x-sos-drawer id="demo-drawer" title="Example drawer">
    <p>Drawers slide in from the right for detail views and quick edits.</p>
    <x-sos-input label="Drawer field" name="demo_drawer_field" value="Sample value" />
</x-sos-drawer>

<x-sos-confirm id="demo-confirm" title="Delete this record?"
    message="This will permanently delete the record. This action cannot be undone."
    confirmLabel="Delete" />
@endsection
