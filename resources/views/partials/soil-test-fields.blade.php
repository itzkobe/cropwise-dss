{{-- Specific soil nutrients from a lab report. All optional: leave blank if there is no soil test yet. --}}
<div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
  <h3 class="font-semibold">Soil nutrients <span class="text-xs font-normal text-gray-500">(from your soil test lab report, optional)</span></h3>
  <p class="mt-1 text-xs text-gray-600">Enter the values exactly as printed on your lab report. With these, fertilizer needs are based on measured nutrients instead of an estimate.</p>
  <div class="mt-3 grid gap-3 md:grid-cols-3">
    <div><label class="label">Date tested</label><input type="date" name="tested_on" value="{{ old('tested_on') }}" class="input">@error('tested_on')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Laboratory</label><input name="lab_name" maxlength="80" value="{{ old('lab_name') }}" class="input"></div>
    <div><label class="label">Phosphorus method</label><select name="phosphorus_method" class="input"><option value="">Not measured</option><option value="bray1" @selected(old('phosphorus_method')==='bray1')>Bray-1</option><option value="olsen" @selected(old('phosphorus_method')==='olsen')>Olsen</option></select>@error('phosphorus_method')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>

    <div><label class="label">Nitrogen, total N (%)</label><input type="number" step="0.001" min="0" name="total_nitrogen_pct" value="{{ old('total_nitrogen_pct') }}" class="input">@error('total_nitrogen_pct')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Phosphorus, available P (ppm)</label><input type="number" step="0.01" min="0" name="available_phosphorus_ppm" value="{{ old('available_phosphorus_ppm') }}" class="input">@error('available_phosphorus_ppm')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Potassium, exchangeable K (cmol(+)/kg)</label><input type="number" step="0.001" min="0" name="exchangeable_potassium_cmol" value="{{ old('exchangeable_potassium_cmol') }}" class="input">@error('exchangeable_potassium_cmol')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>

    <div><label class="label">pH</label><input type="number" step="0.1" min="3" max="10" name="ph" value="{{ old('ph') }}" class="input">@error('ph')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Organic matter (%)</label><input type="number" step="0.01" min="0" name="organic_matter_pct" value="{{ old('organic_matter_pct') }}" class="input"></div>
    <div><label class="label">Calcium, Ca (cmol(+)/kg)</label><input type="number" step="0.01" min="0" name="calcium_cmol" value="{{ old('calcium_cmol') }}" class="input"></div>

    <div><label class="label">Magnesium, Mg (cmol(+)/kg)</label><input type="number" step="0.01" min="0" name="magnesium_cmol" value="{{ old('magnesium_cmol') }}" class="input"></div>
    <div><label class="label">Sulfur, S (ppm)</label><input type="number" step="0.01" min="0" name="sulfur_ppm" value="{{ old('sulfur_ppm') }}" class="input"></div>
    <div><label class="label">Zinc, Zn (ppm)</label><input type="number" step="0.01" min="0" name="zinc_ppm" value="{{ old('zinc_ppm') }}" class="input"></div>

    <div><label class="label">Boron, B (ppm)</label><input type="number" step="0.01" min="0" name="boron_ppm" value="{{ old('boron_ppm') }}" class="input"></div>
  </div>
</div>
