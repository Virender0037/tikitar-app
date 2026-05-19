@props(['actions'])

<div class="flex justify-end space-x-2">
    @foreach($actions as $action)
        @if(!array_key_exists('visible', $action) || $action['visible'])
            @if(isset($action['form']))
                <form action="{{ $action['route'] }}" 
                      method="POST" 
                      class="inline" 
                      onsubmit="return confirm('{{ $action['confirm'] }}');">
                    @csrf
                    @method($action['method'])
                    <x-button type="submit" 
                             variant="{{ $action['variant'] ?? 'link-danger' }}"
                             title="{{ $action['title'] ?? '' }}"
                             class="p-1">
                        <x-icon name="{{ $action['icon'] }}" size="4" />
                    </x-button>
                </form>
            @else
                <x-button href="{{ $action['route'] }}" 
                         variant="{{ $action['variant'] ?? 'link-primary' }}"
                         title="{{ $action['title'] ?? '' }}"
                         class="p-1">
                    <x-icon name="{{ $action['icon'] ?? 'view' }}" size="4" />
                </x-button>
            @endif
        @endif
    @endforeach
</div>
