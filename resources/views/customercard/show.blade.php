{{-- resources/views/customercard/show.blade.php --}}
@extends('layouts.app', [
    'activePage' => 'customercard', 
    'activeButton' => 'customercard', 
    'title' => 'Zemef ERP', 
    'navName' => 'Ügyfél Kártya részletei'
])

@section('content')
    <div class="content">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <h3 class="mb-0">Ügyfél Kártya részletei</h3>
                        </div>
                        <div class="col-4 text-right">
                            <a href="{{ route('customercard.index') }}" class="btn btn-sm btn-warning">
                                <i class="fa fa-arrow-left"></i> Vissza
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-6">
                            <h6 class="heading-small text-muted mb-4">Kártya alap adatai</h6>

                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label class="form-control-label">Ügyfélkártya megnevezése</label>
                                        <p class="form-control-static">{{ $customercard->name }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-control-label">Kód</label>
                                        <p class="form-control-static">{{ $customercard->code }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-control-label">Kezdő dátum</label>
                                        <p class="form-control-static">{{ $customercard->start_date?->format('Y-m-d') }}</p>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="form-control-label">Vég dátum</label>
                                        <p class="form-control-static">{{ $customercard->end_date?->format('Y-m-d') ?? 'Korlátlan' }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-check">
                                        <label class="form-check-label">
                                            <input class="form-check-input" type="checkbox" disabled
                                                   {{ $customercard->is_active ? 'checked' : '' }}>
                                            <span class="form-check-sign"></span>
                                            Aktív
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <h6 class="heading-small text-muted mb-4">Szabályok és korlátozások</h6>

                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label class="form-control-label">Üzletek</label>
                                        <p class="form-control-static">
                                            @if($customercard->businesses->count())
                                                {{ $customercard->businesses->pluck('name')->implode(', ') }}
                                            @else
                                                <span class="text-muted">Nincs korlátozás</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label class="form-control-label">Ügyfelek</label>
                                        <p class="form-control-static">
                                            @if($customercard->customers->count())
                                                {{ $customercard->customers->pluck('name')->implode(', ') }}
                                            @else
                                                <span class="text-muted">Nincs korlátozás</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    @include('customercard.periods-table', ['readonly' => true])
                    @include('customercard.settings', ['readonly' => true, 'cardOnly' => true])
                    <section class="mt-4">
                        <h5>Pontnapló</h5>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead><tr><th>Dátum</th><th>Ügyfél</th><th>Típus</th><th>Pont</th><th>Lejárat</th><th>Vásárlás</th></tr></thead>
                                <tbody>
                                @forelse($pointTransactions as $transaction)
                                    <tr>
                                        <td>{{ $transaction->created_at?->format('Y.m.d H:i') }}</td>
                                        <td>{{ $transaction->customer?->name ?? 'Törölt ügyfél' }}</td>
                                        <td>{{ ['earned' => 'Jóváírás', 'redeemed' => 'Beváltás', 'expired' => 'Lejárat'][$transaction->type] ?? $transaction->type }}</td>
                                        <td>{{ number_format($transaction->points, 2, ',', ' ') }}</td>
                                        <td>{{ $transaction->expires_at?->format('Y.m.d') ?? '-' }}</td>
                                        <td>{{ $transaction->temp_sale_id ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6">Még nincs pontmozgás.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $pointTransactions->links() }}
                    </section>
                    <div class="row mt-4">
                        <div class="col-lg-12 text-center">
                            <a href="{{ route('customercard.index') }}" class="btn btn-warning">
                                <i class="fa fa-arrow-left"></i> Vissza
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection