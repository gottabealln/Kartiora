@extends('layouts.storefront')

@section('title', 'Categories — ' . $vendor['name'])

@push('head')
    <style>
        .cat-detail-card {
            background: #FFFFFF;
            border-radius: 22px;
            overflow: hidden;
            border: 1px solid rgba(var(--gv-primary-rgb), 0.1);
            box-shadow: 0 10px 28px rgba(7, 25, 58, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: inherit;
        }
        .cat-detail-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 40px rgba(var(--gv-primary-rgb), 0.14);
            color: inherit;
        }
        .cat-detail-thumb {
            position: relative;
            aspect-ratio: 16 / 10;
            background: var(--gv-bg);
            overflow: hidden;
        }
        .cat-detail-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.35s ease;
        }
        .cat-detail-card:hover .cat-detail-thumb img {
            transform: scale(1.05);
        }
    </style>
@endpush

@section('content')
    <!-- Compact Store Navigation Bar -->
    <nav class="sticky-top py-2 py-md-3" style="background:rgba(255,255,255,0.92);backdrop-filter:blur(14px);border-bottom:1px solid var(--gv-border);">
        <div class="container d-flex align-items-center justify-content-between gap-2">
            <a href="store/{{ $storeQ }}" class="d-inline-flex align-items-center gap-2 text-decoration-none min-w-0">
                <span class="store-brand-mark">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $vendor['name'] }}">
                    @else
                        {{ $vendor['logo_initials'] }}
                    @endif
                </span>
                <div class="lh-sm min-w-0">
                    <div class="fw-bold small text-truncate" style="color:var(--gv-indigo);">{{ $vendor['name'] }}</div>
                    <div class="text-muted" style="font-size:0.72rem;"><i class="bi bi-arrow-left me-1"></i>Back to Home</div>
                </div>
            </a>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <a href="store/{{ $storeQ }}/products" class="btn btn-gv-primary btn-sm px-3">
                    All Products ({{ count($products) }})
                </a>
            </div>
        </div>
    </nav>

    <main class="container py-4 pb-5">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
            <div>
                <div class="small fw-bold text-uppercase mb-1" style="color:var(--gv-accent);letter-spacing:0.08em;">Shop by Collection</div>
                <h1 class="h3 fw-bold mb-1">All <span class="text-gv-blue">Categories</span></h1>
                <p class="text-gv-muted small mb-0">
                    Explore {{ count($categoryMap) }} curated collections and {{ count($products) }} products from {{ $vendor['name'] }}.
                </p>
            </div>
        </div>

        @if(empty($categoryMap))
            <div class="text-center py-5 bg-white rounded-4 shadow-sm">
                <i class="bi bi-grid fs-1 text-gv-blue opacity-50"></i>
                <h5 class="mt-3 fw-bold">No categories yet</h5>
                <p class="text-gv-muted small mb-0">Products added by the seller will automatically appear here by category.</p>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3 g-md-4">
                @foreach($categoryMap as $cat)
                    <div class="col">
                        <a href="store/{{ $storeQ }}/products?category={{ urlencode($cat['name']) }}" class="cat-detail-card">
                            <div class="cat-detail-thumb">
                                <img src="{{ $cat['image'] }}" alt="{{ $cat['name'] }}" loading="lazy">
                                <span class="badge rounded-pill position-absolute top-0 start-0 m-3 px-3 py-1.5"
                                      style="background:rgba(7,25,58,0.78);color:#fff;backdrop-filter:blur(8px);">
                                    {{ $cat['count'] }} {{ $cat['count'] === 1 ? 'item' : 'items' }}
                                </span>
                                @if($cat['max_disc'] > 0)
                                    <span class="badge rounded-pill position-absolute top-0 end-0 m-3 px-2.5 py-1.5"
                                          style="background:var(--gv-accent);color:#fff;">
                                        Up to {{ $cat['max_disc'] }}% OFF
                                    </span>
                                @endif
                            </div>
                            <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h2 class="h5 fw-bold mb-0">{{ $cat['name'] }}</h2>
                                    @if($cat['min_price'] > 0)
                                        <span class="small fw-bold text-gv-blue">From {{ formatINR($cat['min_price']) }}</span>
                                    @endif
                                </div>
                                <p class="small text-gv-muted mb-3">
                                    @if(!empty($cat['description']))
                                        {{ $cat['description'] }}
                                    @elseif(!empty($cat['samples']))
                                        Includes {{ implode(', ', $cat['samples']) }}
                                    @else
                                        New collection — products coming soon.
                                    @endif
                                </p>
                                <div class="mt-auto d-flex align-items-center justify-content-between pt-2 border-top small fw-bold text-gv-blue">
                                    <span>Browse {{ $cat['name'] }}</span>
                                    <i class="bi bi-arrow-right"></i>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </main>

    <!-- Mobile Floating Pill Dock -->
    <div class="gv-mobile-dock d-lg-none">
        <div class="gv-dock-pill">
            <a href="store/{{ $storeQ }}" class="gv-dock-link">
                <i class="bi bi-house-door-fill"></i><span>Home</span>
            </a>
            <a href="store/{{ $storeQ }}/categories" class="gv-dock-link active">
                <i class="bi bi-grid-fill"></i><span>Categories</span>
            </a>
            <a href="store/{{ $storeQ }}/products" class="gv-dock-link">
                <i class="bi bi-box-seam"></i><span>Products</span>
            </a>
        </div>
        <a href="store/{{ $storeQ }}/products" class="gv-dock-fab text-decoration-none" aria-label="Shop Products">
            <i class="bi bi-bag-fill"></i>
        </a>
    </div>
@endsection
