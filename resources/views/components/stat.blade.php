@props(['label', 'value', 'note' => null, 'icon' => null])
<x-card pad="p-5">
  <div class="flex items-start justify-between">
    <div><p class="text-xs text-gray-500">{{ $label }}</p><p class="mt-1 text-3xl font-bold">{{ $value }}</p></div>
    @if($icon)<span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-soft text-brand"><x-glyph :name="$icon" class="h-5 w-5"/></span>@endif
  </div>
  @if($note)<p class="mt-3 text-xs text-gray-500">{{ $note }}</p>@endif
</x-card>
