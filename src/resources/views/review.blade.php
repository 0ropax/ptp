@extends("app")
@section("title", "PTP review")

@push("scripts")

    <script type="module">
        biigle.$declare("ptp.jobId", {!! $ptpJob->id !!});
        biigle.$declare("ptp.volumeId", {!! $volume->id !!});
        biigle.$declare("ptp.annotations", @json($ptpAnnotations));
        biigle.$declare("ptp.jobStatus", @json($ptpJob->status));
        biigle.$declare("ptp.labelTrees", @json($labelTrees));
        biigle.$declare("ptp.userCanEditVolume", @json(auth()->user()->can("edit-in", $volume)));

    </script>

    {{vite_hot(base_path("vendor/biigle/ptp/hot"), ["src/resources/assets/js/main.js"], "vendor/ptp")}}
@endpush



@section("navbar")
    <div class="navbar-text navbar-largo-breadcrumbs">
        @include("volumes.partials.projectsBreadcrumb", ["projects" => $volume->projects]) / <a href="{{ route("volume", $volume->id) }}" title="Show volume {{$volume->name}}" class="navbar-link">{{ $volume->name }}</a> / <a href="{{ route("volumes-ptp", $volume->id) }}">PTP</a> / <strong> Job #{{ $ptpJob->id }} </strong>
    </div>
@endsection


@section("content")
    <div id="ptp-review" class="sidebar-container">
        @include("ptp::index.review")
    </div>
@endsection
