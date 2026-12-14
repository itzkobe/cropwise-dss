<section class="hidden flex-col justify-center gap-6 bg-gradient-to-br from-[#14503b] to-[#2c8556] p-16 text-white lg:flex">
  <div class="flex items-center gap-3">
    <span class="grid h-12 w-12 place-items-center rounded-xl bg-white text-brand"><x-glyph name="flower" class="h-6 w-6"/></span>
    <div><p class="font-semibold">CropWise DSS</p><p class="text-xs text-white/70">Smart Agriculture Platform</p></div>
  </div>
  <span class="w-fit rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm"><x-glyph name="sparkles" class="mr-1 inline h-4 w-4"/>Better decisions. Healthier soil.</span>
  <h1 class="text-6xl font-bold leading-tight">Grow smarter.<br>Restore the soil.</h1>
  <p class="max-w-lg leading-8 text-white/80">A practical decision support platform that helps farmers plan crop rotations, balance soil nutrients, interrupt pest cycles, and estimate farm profitability</p>
  <div class="grid max-w-xl grid-cols-3 gap-4">
    @foreach([['4','Season planning'],['N-P-K','Soil awareness'],['Data-led','Farm decisions']] as [$a,$b])
      <div class="rounded-2xl border border-white/20 bg-white/10 p-5"><p class="text-2xl font-semibold">{{ $a }}</p><p class="mt-2 text-sm text-white/70">{{ $b }}</p></div>
    @endforeach
  </div>
</section>
