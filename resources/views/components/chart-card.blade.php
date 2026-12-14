@props(['title', 'hint', 'id'])
<x-card pad="p-5">
  <h2 class="text-lg font-bold">{{ $title }}</h2>
  <p class="mb-4 mt-1 text-sm text-gray-500">{{ $hint }}</p>
  <div class="relative h-60"><canvas id="{{ $id }}"></canvas></div>
  {{ $slot }}
</x-card>
