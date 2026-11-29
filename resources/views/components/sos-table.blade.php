@props(['headers' => []])
<div class="sos-table-wrap" {{ $attributes }}>
    <table class="sos-table">
        @if($headers)
            <thead>
                <tr>
                    @foreach($headers as $header)
                        <th scope="col">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
