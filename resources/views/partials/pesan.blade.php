@if (session('status'))
    <p><strong>{{ session('status') }}</strong></p>
@endif
@if ($errors->any())
    <ul>
        @foreach ($errors->all() as $pesanError)
            <li>{{ $pesanError }}</li>
        @endforeach
    </ul>
@endif
