@if (session('status'))
    <p role="status" class="rounded-control bg-primary-soft px-4 py-3 text-sm text-success">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div role="alert" class="rounded-control bg-warning-soft p-4 text-sm text-danger"><ul class="list-disc ps-5">
        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul></div>
@endif
