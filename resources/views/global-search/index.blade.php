@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
                            <div>
                                <h4 class="card-title mb-1">Global Search</h4>
                                <p class="text-muted mb-0">
                                    Showing {{ number_format($resultCount) }} result{{ $resultCount === 1 ? '' : 's' }}
                                    (up to 5 per module) for <strong>{{ $term }}</strong>
                                </p>
                            </div>
                        </div>

                        @forelse ($groups as $group)
                            <section class="mb-4" aria-label="{{ $group['label'] }} results">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                                    <h5 class="font-weight-bold mb-0">{{ $group['label'] }}</h5>
                                    <span class="badge badge-light">{{ $group['items']->count() }} shown</span>
                                </div>
                                <div class="list-group">
                                    @foreach ($group['items'] as $item)
                                        <a href="{{ $item['url'] }}" class="list-group-item list-group-item-action">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="mr-3">
                                                    <h6 class="mb-1">{{ $item['title'] }}</h6>
                                                    @if ($item['details'] !== '')
                                                        <small class="text-muted">{{ $item['details'] }}</small>
                                                    @endif
                                                </div>
                                                <i class="ti-arrow-right text-muted" aria-hidden="true"></i>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </section>
                        @empty
                            <div class="text-center text-muted py-5">
                                <i class="ti-search d-block mb-3" style="font-size: 2rem;" aria-hidden="true"></i>
                                <h5>No matching records found</h5>
                                <p class="mb-0">Try another search term or check your module access.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
