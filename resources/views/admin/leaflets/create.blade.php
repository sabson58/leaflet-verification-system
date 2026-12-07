<x-layouts.admin title="Register Leaflet">
    <x-page-header title="Register a new leaflet" subtitle="Record an official leaflet and upload its document for approval."
        :breadcrumbs="['Leaflets' => route('admin.leaflets.index'), 'Register' => null]" />

    <form method="POST" action="{{ route('admin.leaflets.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @include('admin.leaflets._form')
    </form>
</x-layouts.admin>
