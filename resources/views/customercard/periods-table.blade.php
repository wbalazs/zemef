@php($activePeriod = $customercard->isValidFor() ? $customercard->activeDiscountPeriod() : null)
@php($readonly = $readonly ?? false)
<section class="mt-4">
    <h5>Kedvezményidőszakok</h5>
    <div class="table-responsive">
        <table class="table table-striped table-bordered">
            <thead><tr><th>Kezdő dátum</th><th>Vég dátum</th><th>Típus</th><th>Érték</th><th>Státusz</th>@unless($readonly)<th>Műveletek</th>@endunless</tr></thead>
            <tbody>
            @forelse($customercard->discountPeriods->sortByDesc('start_date') as $period)
                <tr>
                    <td>{{ $period->start_date->format('Y.m.d') }}</td>
                    <td>{{ $period->end_date?->format('Y.m.d') ?? 'Korlátlan' }}</td>
                    <td>{{ ['percent' => 'Százalékos', 'price' => 'Fix összeg', 'product_item' => 'Termék alapú'][$period->type] ?? $period->type }}</td>
                    <td>{{ $period->type === 'product_item' ? '-' : $period->value . ($period->type === 'percent' ? ' %' : ' Ft') }}</td>
                    <td>{{ $activePeriod && $activePeriod->id === $period->id ? 'Aktív' : '-' }}</td>
                    @unless($readonly)<td>
                        <a href="{{ route('customercard.discounts.edit', [$customercard, $period]) }}" class="btn btn-link btn-warning btn-sm" title="Szerkesztés" aria-label="Szerkesztés"><i class="fa fa-edit"></i></a>
                        <button type="submit" form="delete-period-{{ $period->id }}" class="btn btn-link btn-danger btn-sm" title="Törlés" aria-label="Törlés"><i class="fa fa-trash"></i></button>
                    </td>@endunless
                </tr>
            @empty
                <tr><td colspan="{{ $readonly ? 5 : 6 }}">Nincs kedvezményidőszak.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @unless($readonly)<a href="{{ route('customercard.discounts.create', $customercard) }}" class="btn btn-sm btn-primary"><i class="fa fa-plus"></i> Kedvezmény hozzáadása</a>@endunless
</section>