<x-layouts.app :title="__('shopping-list.reading.title')">
    <p>{{ __('shopping-list.reading.intro') }}</p>
    <form method="POST" action="{{ route('shopping-list.item-batches.store') }}">
        @csrf
        @foreach ($suggestions as $suggestion)
            <fieldset>
                <legend>{{ $suggestion->phrase->fragment }}</legend>
                @if ($suggestion->offeredElsewhere)
                    <p class="muted">{{ __('shopping-list.reading.offered_elsewhere') }}</p>
                @elseif ($suggestion->candidates === [])
                    <p class="muted">{{ __('shopping-list.reading.not_found') }}</p>
                @else
                    <ul>
                        @foreach ($suggestion->candidates as $candidate)
                            <li>
                                @if ($candidate->onList)
                                    <span>{{ $candidate->product->name->value }} <span class="muted">({{ __('shopping-list.reading.on_list') }})</span></span>
                                @else
                                    <label>
                                        <input type="checkbox" name="product_ids[]" value="{{ $candidate->product->id->value }}" @checked($candidate->preselected)>
                                        {{ $candidate->product->name->value }}
                                    </label>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </fieldset>
        @endforeach
        <button type="submit">{{ __('shopping-list.reading.confirm') }}</button>
    </form>
    <p><a href="{{ route('shopping-list') }}">{{ __('shopping-list.reading.back') }}</a></p>
</x-layouts.app>
