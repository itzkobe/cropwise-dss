@props(['heads'])
<x-card pad="p-2" class="overflow-x-auto">
  <table class="w-full text-sm">
    <thead><tr class="text-left text-xs uppercase tracking-wide text-gray-500">@foreach($heads as $h)<th class="px-5 py-4 font-medium">{{ $h }}</th>@endforeach</tr></thead>
    <tbody class="[&>tr]:border-t [&>tr]:border-gray-100 [&_td]:px-5 [&_td]:py-4">{{ $slot }}</tbody>
  </table>
</x-card>
