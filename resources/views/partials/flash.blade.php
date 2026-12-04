@if (session('status'))
    <div class="alert alert-ok" role="status">{{ session('status') }}</div>
@endif
@if (session('warning'))
    <div class="alert alert-warn" role="alert">{{ session('warning') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-err" role="alert">{{ session('error') }}</div>
@endif
