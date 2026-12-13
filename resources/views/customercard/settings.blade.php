@php
    $settings = $settings ?? ($customercard->rules ?? []);
    $readonly = $readonly ?? false;
    $cardOnly = $cardOnly ?? false;
    $discountOnly = $discountOnly ?? false;
    $sections = [
        'product_types' => ['Terméktípus-kedvezmények', $productTypes, 'product_type_id'],
        'categories' => ['Kategóriakedvezmények', $categories, 'id'],
        'services' => ['Szolgáltatáskedvezmények', $services, 'id'],
    ];
@endphp
<fieldset class="mt-4" @if($readonly) disabled @endif>
    @unless($discountOnly)
    <h5>Kártyaszint és pontok</h5>
    <div class="row">
        @foreach(['purchase_min' => 'Összes vásárlás ettől (Ft)', 'purchase_max' => 'Összes vásárlás eddig (Ft)', 'redeem_percent' => 'Pontfelhasználási korlát (%)', 'point_amount' => 'Pontszerzés alapja (Ft)', 'point_value' => 'Adható pont', 'tier_points' => 'Következő szinthez szükséges pont', 'point_expiry_months' => 'Ponttörlés az utolsó vásárlástól (hónap)', 'inactivity_months' => 'Inaktivitási idő (hónap)'] as $key => $label)
            <div class="col-md-4 col-lg-{{ in_array($key, ['purchase_min', 'purchase_max']) ? '3' : '2' }} form-group">
                <label for="rule-{{ $key }}">{{ $label }}</label>
                <input id="rule-{{ $key }}" class="form-control" type="number" step="{{ in_array($key, ['point_expiry_months', 'inactivity_months']) ? '1' : '0.01' }}" min="{{ in_array($key, ['point_expiry_months', 'inactivity_months', 'point_amount', 'point_value']) ? '1' : '0' }}"
                       @if($key === 'redeem_percent') max="100" @endif name="rules[{{ $key }}]" value="{{ old('rules.'.$key, $settings[$key] ?? '') }}">
            </div>
        @endforeach
    </div>
    @endunless
    @unless($cardOnly)
    @foreach($sections as $section => [$heading, $options, $primaryKey])
        @php
            $savedRows = $settings[$section] ?? [];
            if (!$discountOnly && !array_key_exists($section, $settings) && $customercard->exists && $section !== 'services') {
                $legacy = $section === 'product_types' ? $customercard->productTypeRules : $customercard->productGroupRules;
                $savedRows = $legacy->map(fn ($rule) => ['id' => $section === 'product_types' ? $rule->product_type_id : $rule->product_group_id, 'type' => 'percent', 'value' => $rule->percent])->all();
            }
            $rows = session()->hasOldInput() ? old('rules.'.$section, []) : $savedRows;
        @endphp
        <section class="mb-4 rule-section" data-section="{{ $section }}">
            <h5>{{ $heading }}</h5>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead><tr><th style="min-width:180px">Megnevezés</th><th style="min-width:140px">Kedvezmény típusa</th><th style="min-width:120px">Mérték</th><th style="width:50px"></th></tr></thead>
                    <tbody data-next-index="{{ count($rows) }}">
                    @foreach($rows as $index => $row)
                        <tr>
                            <td><select class="form-control" name="rules[{{ $section }}][{{ $index }}][id]" required aria-label="{{ $heading }}">
                                @foreach($options as $option)
                                    <option value="{{ $option->$primaryKey }}" @selected((string)$option->$primaryKey === (string)($row['id'] ?? ''))>{{ $option->name }}</option>
                                @endforeach
                            </select></td>
                            <td><select class="form-control rule-kind" name="rules[{{ $section }}][{{ $index }}][type]" aria-label="Kedvezmény típusa"><option value="percent" @selected(($row['type'] ?? '') === 'percent')>Százalék (%)</option><option value="price" @selected(($row['type'] ?? '') === 'price')>Fix összeg (Ft)</option></select></td>
                            <td><input class="form-control rule-value" type="number" min="0" step="0.01" name="rules[{{ $section }}][{{ $index }}][value]" value="{{ $row['value'] ?? '' }}" required aria-label="Mérték"></td>
                            <td>@unless($readonly)<button type="button" class="btn btn-link btn-danger remove-rule" title="Szabály törlése" aria-label="Szabály törlése"><i class="fa fa-trash"></i></button>@endunless</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @unless($readonly)
                <button type="button" class="btn btn-sm btn-primary add-rule"><i class="fa fa-plus"></i> Szabály hozzáadása</button>
                <template>
                    <tr>
                        <td><select class="form-control" data-field="id" required aria-label="{{ $heading }}"><option value="">- válasszon -</option>@foreach($options as $option)<option value="{{ $option->$primaryKey }}">{{ $option->name }}</option>@endforeach</select></td>
                        <td><select class="form-control rule-kind" data-field="type" aria-label="Kedvezmény típusa"><option value="percent">Százalék (%)</option><option value="price">Fix összeg (Ft)</option></select></td>
                        <td><input class="form-control rule-value" data-field="value" type="number" min="0" max="100" step="0.01" required aria-label="Mérték"></td>
                        <td><button type="button" class="btn btn-link btn-danger remove-rule" title="Szabály törlése" aria-label="Szabály törlése"><i class="fa fa-trash"></i></button></td>
                    </tr>
                </template>
            @endunless
        </section>
    @endforeach
    <h5>Tört nemesfém átvételi bónusz</h5>
    <div class="table-responsive">
        <table class="table table-bordered"><thead><tr><th>Nemesfém</th><th>Típus</th><th>Mérték</th></tr></thead><tbody>
        @foreach(['scrap_gold' => 'Tört arany', 'scrap_silver' => 'Tört ezüst'] as $section => $label)
            <tr>
                <td>{{ $label }}</td>
                <td><select class="form-control rule-kind" name="rules[{{ $section }}][type]" aria-label="{{ $label }} bónusz típusa"><option value="percent" @selected(old('rules.'.$section.'.type', $settings[$section]['type'] ?? '') === 'percent')>Százalék (%)</option><option value="price" @selected(old('rules.'.$section.'.type', $settings[$section]['type'] ?? '') === 'price')>Fix összeg (Ft/g)</option></select></td>
                <td><input class="form-control rule-value" type="number" min="0" step="0.01" name="rules[{{ $section }}][value]" value="{{ old('rules.'.$section.'.value', $settings[$section]['value'] ?? '') }}" aria-label="{{ $label }} bónusz mértéke"></td>
            </tr>
        @endforeach
        </tbody></table>
    </div>
    @endunless
</fieldset>
@unless($readonly || $cardOnly)
@push('js')
<script>
$(function () {
    $('.rule-section').on('click', '.add-rule', function () {
        const section = $(this).closest('.rule-section');
        const body = section.find('tbody');
        const index = Number(body.attr('data-next-index'));
        const fragment = section.find('template')[0].content.cloneNode(true);
        $(fragment).find('[data-field]').each(function () {
            this.name = 'rules[' + section.data('section') + '][' + index + '][' + this.dataset.field + ']';
        });
        body[0].appendChild(fragment);
        body.attr('data-next-index', index + 1);
    }).on('click', '.remove-rule', function () { $(this).closest('tr').remove(); });
    function limitValue() {
        const input = $(this).closest('tr').find('.rule-value');
        if (this.value === 'percent') input.attr('max', 100); else input.removeAttr('max');
    }
    $(document).on('change', '.rule-kind', limitValue);
    $('.rule-kind').each(limitValue);
});
</script>
@endpush
@endunless