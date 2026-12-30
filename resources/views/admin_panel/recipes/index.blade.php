@extends('admin_panel.layout.app')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="fas fa-book-open text-primary me-2"></i>Recipes</h4>
            <small class="text-muted">Manage recipes with raw materials and batch weight (KG)</small>
        </div>
        <a href="{{ route('recipes.create') }}" class="btn btn-primary fw-semibold">
            <i class="fas fa-plus me-1"></i> New Recipe
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Recipe Name</th>
                            <th style="width: 170px;">1 Batch Weight (KG)</th>
                            <th>Raw Materials</th>
                            <th style="width: 150px;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recipes as $idx => $recipe)
                            <tr>
                                <td class="text-muted fw-semibold">{{ $idx + 1 }}</td>
                                <td class="fw-bold text-dark">{{ $recipe->name }}</td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                        {{ rtrim(rtrim(number_format($recipe->batch_weight_kg, 3), '0'), '.') }} KG
                                    </span>
                                </td>
                                <td>
                                    @foreach($recipe->items as $item)
                                        <span class="badge bg-light text-dark border me-1 mb-1">
                                            {{ $item->rawMaterial ? ($item->rawMaterial->urdu_name ?: ('RM-' . $item->rawMaterial->id)) : 'Deleted' }}:
                                            <strong>{{ rtrim(rtrim(number_format($item->qty, 3), '0'), '.') }}</strong>
                                            {{ $item->rawMaterial->unit ?? '' }}
                                        </span>
                                    @endforeach
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('recipes.edit', $recipe->id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('recipes.destroy', $recipe->id) }}" method="POST" onsubmit="return confirm('Delete this recipe?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="fas fa-book-open fa-2x mb-2 d-block opacity-50"></i>
                                    No recipes found. Click <strong>New Recipe</strong> to create your first one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
