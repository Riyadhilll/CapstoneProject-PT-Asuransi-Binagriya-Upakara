@props(['untuk', 'id' => null, 'bag' => 'default'])
@error($untuk, $bag)<p id="galat-{{ $id ?? $untuk }}" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
