<form method="POST" action="{{ route('logistics.first-aid.implement', $site) }}" x-data="{ search: '', selected: {} }">
    @csrf
    <section class="card border-0 shadow-sm mb-3">
        <div class="card-header"><h2 class="h5 mb-0">Nueva implementación de botiquín</h2></div>
        <div class="card-body">
            <div class="row g-3 align-items-start">
                <div class="col-lg-7 col-xl-8 catalog-picker audit-filter-select">
                    <label class="form-label" for="implementation-contractor">Contrata *</label>
                    <select class="form-select @error('contractor_id') is-invalid @enderror" id="implementation-contractor" name="contractor_id" data-catalog-picker data-live-search="true" data-width="100%" required>
                        <option value="">Selecciona una contrata</option>
                        @foreach($contractors as $contractor)<option value="{{ $contractor->id }}" @selected(old('contractor_id') == $contractor->id)>{{ $contractor->name }}</option>@endforeach
                    </select>
                    @error('contractor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-lg-5 col-xl-4">
                    <label class="form-label" for="implemented-on">Fecha de implementación *</label>
                    <input class="form-control @error('implemented_on') is-invalid @enderror" id="implemented-on" name="implemented_on" type="date" max="{{ today('America/Lima')->toDateString() }}" value="{{ old('implemented_on', today('America/Lima')->toDateString()) }}" required>
                    @error('implemented_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <label class="form-label" for="implementation-notes">Observaciones</label>
                    <textarea class="form-control" id="implementation-notes" name="notes" maxlength="500" rows="2">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 first-aid-materials-header">
            <h2 class="h5 mb-0">Materiales del botiquín</h2>
            <input class="form-control first-aid-product-search" type="search" x-model="search" placeholder="Buscar producto..." aria-label="Buscar producto">
        </div>
        @error('items')<div class="alert alert-danger m-3 mb-0">{{ $message }}</div>@enderror
        <div class="table-responsive">
            <table class="table align-middle mb-0 first-aid-materials-table">
                <thead class="table-light"><tr><th>Seleccionar</th><th>Producto</th><th>Presentación</th><th>Stock disponible</th><th style="width:11rem">Cantidad</th></tr></thead>
                <tbody>
                    @forelse($catalog as $index => $product)
                        <tr x-show="search === '' || @js(mb_strtolower($product->description.' '.$product->presentation)).includes(search.toLowerCase())">
                            <td><input class="form-check-input" type="checkbox" x-model="selected[{{ $product->id }}]" aria-label="Seleccionar {{ $product->description }}" @disabled($product->stock < 1)></td>
                            <th scope="row">{{ $product->description }}<small class="d-block fw-normal text-body-secondary">{{ $product->code }}</small></th>
                            <td>{{ $product->presentation }}</td>
                            <td><span class="badge {{ $product->stock > 0 ? 'text-bg-light border' : 'text-bg-danger' }}">{{ $product->stock }}</span></td>
                            <td>
                                <input type="hidden" name="items[{{ $index }}][medication_id]" value="{{ $product->id }}" :disabled="!selected[{{ $product->id }}]">
                                <input class="form-control" name="items[{{ $index }}][quantity]" type="number" min="1" max="{{ $product->stock }}" value="{{ old('items.'.$index.'.quantity', 1) }}" :disabled="!selected[{{ $product->id }}]" :required="selected[{{ $product->id }}]">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-body-secondary py-4">No hay productos activos registrados para botiquines.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($catalog->isNotEmpty())
            <div class="card-footer text-end first-aid-submit"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-box-open me-1"></i>Registrar implementación y descontar stock</button></div>
        @endif
    </section>
</form>
