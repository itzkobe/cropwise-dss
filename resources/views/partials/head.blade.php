<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ?? 'CropWise DSS' }}</title>
<link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
{{-- Dev shortcut: swap for Vite + Tailwind once the layout matches Figma --}}
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['"Hanken Grotesk"','sans-serif']},colors:{brand:{DEFAULT:'#1f6347',dark:'#164a37',soft:'#e4f1ea',ink:'#1f3d36',bg:'#f0f5f3'}}}}}</script>
<style type="text/tailwindcss">@layer components{.input{@apply w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-brand focus:ring-1 focus:ring-brand}.label{@apply mb-1.5 block text-xs font-semibold}}</style>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
</head>
