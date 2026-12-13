@extends('layouts.app', ['activePage' => 'card-services', 'activeButton' => 'masters', 'title' => 'Zemef ERP', 'navName' => 'Kártyás szolgáltatások'])
@section('content')
<div class="content">
    <h4>Kártyás szolgáltatások</h4>
    @include('alerts.success')
    @include('alerts.errors')
    @if(App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'edit'))
    <form method="post" action="{{ route('customercard.services.store') }}" class="mb-4">
        @csrf
        <label for="service-name">Szolgáltatás megnevezése</label>
        <div class="input-group"><input class="form-control" id="service-name" name="name" value="{{ old('name') }}" maxlength="255" required><div class="input-group-append"><button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Felvétel</button></div></div>
    </form>
    @endif
    <div class="table-responsive"><table class="table table-striped table-bordered"><thead><tr><th>Szolgáltatás</th><th>Aktív</th><th></th></tr></thead><tbody>
    @foreach($services as $service)
        <tr>
            <td><form id="service-{{ $service->id }}" method="post" action="{{ route('customercard.services.update', $service) }}">@csrf @method('patch')</form><input form="service-{{ $service->id }}" class="form-control" name="name" value="{{ $service->name }}" maxlength="255" required aria-label="Szolgáltatás megnevezése" @disabled(!App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'edit'))></td>
            <td><input form="service-{{ $service->id }}" type="hidden" name="is_active" value="0"><input form="service-{{ $service->id }}" type="checkbox" name="is_active" value="1" @checked($service->is_active) aria-label="Aktív" @disabled(!App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'edit'))></td>
            <td>@if(App\Models\CustomerCard\CustomerCard::allows(Auth::user(), 'edit'))<button form="service-{{ $service->id }}" type="submit" class="btn btn-link btn-success" title="Mentés" aria-label="Mentés"><i class="fa fa-save"></i></button>@endif</td>
        </tr>
    @endforeach
    </tbody></table></div>
</div>
@endsection