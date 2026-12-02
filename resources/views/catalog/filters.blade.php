<form id="filter-form" method="GET" action="{{ url()->current() }}" class="hidden">
    @foreach (collect($filters)->except('urut') as $name => $value)
        @foreach ((array) $value as $v)
            <input type="hidden" name="{{ is_array($value) ? $name.'[]' : $name }}" value="{{ $v }}">
        @endforeach
    @endforeach
</form>
