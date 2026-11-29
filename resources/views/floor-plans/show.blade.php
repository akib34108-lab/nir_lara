
@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<style>
    .fp-page {
        overflow-x: hidden;
    }

    .fp-header {
        background: #fff;
        border: 1px solid #e8edf3;
        border-radius: 10px;
        padding: 22px 24px;
        margin-bottom: 22px;
    }

    .fp-header h3 {
        font-size: 22px;
        font-weight: 600;
        color: #263445;
    }

    .fp-subtitle {
        color: #7b8794;
        font-size: 13px;
    }

    .fp-card {
        border: 1px solid #e8edf3;
        border-radius: 10px;
        background: #fff;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(30, 50, 80, .035);
        overflow: hidden;
    }

    .fp-card-header {
        padding: 16px 20px;
        border-bottom: 1px solid #edf0f4;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .fp-card-header h4 {
        margin: 0;
        font-size: 15px;
        font-weight: 600;
        color: #29394b;
    }

    .fp-card-body {
        padding: 20px;
        min-width: 0;
    }

    .fp-info-list {
        margin: 0;
    }

    .fp-info-row {
        display: grid;
        grid-template-columns: minmax(105px, 38%) minmax(0, 1fr);
        gap: 12px;
        padding: 11px 0;
        border-bottom: 1px solid #f0f2f5;
    }

    .fp-info-row:last-child {
        border-bottom: 0;
    }

    .fp-info-label {
        color: #84909e;
        font-size: 12px;
        font-weight: 500;
    }

    .fp-info-value {
        color: #344255;
        font-size: 13px;
        font-weight: 500;
        min-width: 0;
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: normal;
    }

    .fp-description {
        background: #f8fafc;
        border: 1px solid #edf0f4;
        border-radius: 7px;
        padding: 12px;
        color: #536174;
        font-size: 13px;
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    .fp-preview {
        background: #f5f7fa;
        border: 1px solid #e8edf3;
        border-radius: 8px;
        padding: 10px;
    }

    .fp-preview iframe {
        width: 100%;
        height: 650px;
        display: block;
        border: 0;
        border-radius: 5px;
        background: #fff;
    }

    .fp-preview img {
        display: block;
        max-width: 100%;
        height: auto;
        margin: auto;
        border-radius: 5px;
    }

    .fp-stat {
        background: #f8fafc;
        border: 1px solid #edf0f4;
        border-radius: 8px;
        padding: 13px 15px;
        height: 100%;
    }

    .fp-stat-label {
        color: #84909e;
        font-size: 12px;
        margin-bottom: 5px;
    }

    .fp-stat-value {
        color: #29394b;
        font-size: 17px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .fp-section-title {
        font-size: 14px;
        font-weight: 600;
        color: #344255;
        margin: 18px 0 12px;
    }

    .fp-flat-card {
        border: 1px solid #e8edf3;
        border-radius: 9px;
        margin-bottom: 15px;
        overflow: hidden;
    }

    .fp-flat-header {
        padding: 13px 17px;
        background: #f8fafc;
        border-bottom: 1px solid #edf0f4;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .fp-flat-header strong {
        color: #344255;
        font-size: 14px;
    }

    .fp-flat-area {
        font-size: 13px;
        font-weight: 600;
        color: #536b91;
    }

    .fp-room-table {
        width: 100%;
        table-layout: fixed;
        margin-bottom: 0;
    }

    .fp-room-table th,
    .fp-room-table td {
        font-size: 12px;
        padding: 10px;
        vertical-align: middle;
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: normal;
    }

    .fp-room-table thead th {
        background: #f8fafc;
        color: #6c7a89;
        font-weight: 600;
        border-bottom: 1px solid #e8edf3;
    }

    .fp-muted {
        color: #84909e;
        font-size: 12px;
    }

    .fp-badge {
        display: inline-block;
        padding: 5px 9px;
        border-radius: 20px;
        background: #edf3fb;
        color: #496b9c;
        font-size: 11px;
        font-weight: 600;
    }

    @media (max-width: 767px) {
        .fp-header {
            padding: 17px;
        }

        .fp-card-body {
            padding: 15px;
        }

        .fp-info-row {
            grid-template-columns: 105px minmax(0, 1fr);
        }

        .fp-preview iframe {
            height: 450px;
        }
    }
</style>

<div class="main-panel">
    <div class="content-wrapper fp-page">

        {{-- Page Header --}}
        <div class="fp-header">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3 class="mb-1">{{ $floorPlan->title }}</h3>
                    <p class="fp-subtitle mb-0">
                        <i class="ti-home mr-1"></i>
                        {{ $floorPlan->building?->name ?? 'Building unavailable' }}

                        @if($floorPlan->floor)
                            <span class="mx-2">|</span>
                            <i class="ti-layers mr-1"></i>
                            {{ $floorPlan->floor->name }}
                            ({{ $floorPlan->floor->floor_number }})
                        @endif
                    </p>
                </div>

                <div class="mt-3 mt-md-0">
                    @if($floorPlan->floor)
                        <a href="{{ route('floors.show', $floorPlan->floor) }}"
                           class="btn btn-light mr-2">
                            <i class="ti-arrow-left"></i> Floor Details
                        </a>
                    @else
                        <a href="{{ route('floor-plans.index') }}"
                           class="btn btn-light mr-2">
                            <i class="ti-arrow-left"></i> Back
                        </a>
                    @endif

                    @can('floor-plans-edit')
                        <a href="{{ route('floor-plans.edit', $floorPlan) }}"
                           class="btn btn-primary">
                            <i class="ti-pencil"></i> Edit Floor Plan
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <div class="row">

            {{-- LEFT COLUMN --}}
            <div class="col-lg-5">

                {{-- Floor Plan Information --}}
                <div class="fp-card">
                    <div class="fp-card-header">
                        <h4><i class="ti-info-alt mr-2 text-primary"></i>Floor Plan Information</h4>
                        <span class="fp-badge">Plan Details</span>
                    </div>

                    <div class="fp-card-body">
                        <div class="fp-info-list">

                            <div class="fp-info-row">
                                <div class="fp-info-label">Title</div>
                                <div class="fp-info-value">{{ $floorPlan->title }}</div>
                            </div>

                            <div class="fp-info-row">
                                <div class="fp-info-label">File Name</div>
                                <div class="fp-info-value">
                                    {{ $floorPlan->original_name ?: 'No file uploaded' }}
                                </div>
                            </div>

                            <div class="fp-info-row">
                                <div class="fp-info-label">File Type</div>
                                <div class="fp-info-value">
                                    {{ $floorPlan->file_path ? $floorPlan->fileTypeLabel() : 'No file' }}
                                </div>
                            </div>

                            <div class="fp-info-row">
                                <div class="fp-info-label">File Size</div>
                                <div class="fp-info-value">{{ $floorPlan->formattedFileSize() }}</div>
                            </div>

                            <div class="fp-info-row">
                                <div class="fp-info-label">Uploaded</div>
                                <div class="fp-info-value">
                                    {{ $floorPlan->created_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </div>
                            </div>

                            <div class="fp-info-row">
                                <div class="fp-info-label">Last Updated</div>
                                <div class="fp-info-value">
                                    {{ $floorPlan->updated_at?->format('d M Y, h:i A') ?? 'N/A' }}
                                </div>
                            </div>
                        </div>

                        <div class="fp-section-title">Description</div>
                        <div class="fp-description">
                            {{ $floorPlan->description ?: 'No description available.' }}
                        </div>
                    </div>
                </div>

                {{-- Floor Details --}}
                @if($floor = $floorPlan->floor)

                    @php
                        $totalFlatArea = $floor->flats->sum(fn ($flat) => (float) ($flat->area ?? 0));

                        $detailedCommonArea = $floor->commonAreas->sum(
                            fn ($area) => (float) ($area->area ?? 0)
                        );

                        $totalCommonArea = $floor->commonAreas->isNotEmpty()
                            ? $detailedCommonArea
                            : (float) ($floor->common_area ?? 0);

                        $remainingArea = $floor->floor_area !== null
                            ? (float) $floor->floor_area - $totalFlatArea - $totalCommonArea
                            : null;
                    @endphp

                    <div class="fp-card">
                        <div class="fp-card-header">
                            <h4><i class="ti-layers mr-2 text-primary"></i>Floor Details</h4>
                        </div>

                        <div class="fp-card-body">

                            <div class="fp-info-list">
                                <div class="fp-info-row">
                                    <div class="fp-info-label">Floor Name</div>
                                    <div class="fp-info-value">{{ $floor->name }}</div>
                                </div>

                                <div class="fp-info-row">
                                    <div class="fp-info-label">Floor Number</div>
                                    <div class="fp-info-value">{{ $floor->floor_number }}</div>
                                </div>

                                <div class="fp-info-row">
                                    <div class="fp-info-label">Floor Type</div>
                                    <div class="fp-info-value">{{ $floor->floorTypeLabel() ?: 'N/A' }}</div>
                                </div>

                                <div class="fp-info-row">
                                    <div class="fp-info-label">Status</div>
                                    <div class="fp-info-value">{{ $floor->statusLabel() }}</div>
                                </div>
                            </div>

                            <div class="row mt-3">
                                <div class="col-6 mb-3">
                                    <div class="fp-stat">
                                        <div class="fp-stat-label">Floor Area</div>
                                        <div class="fp-stat-value">
                                            {{ $floor->floor_area !== null ? number_format((float) $floor->floor_area, 2).' '.$floor->floor_area_unit : 'N/A' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-6 mb-3">
                                    <div class="fp-stat">
                                        <div class="fp-stat-label">Flat Count</div>
                                        <div class="fp-stat-value">{{ $floor->flats->count() }}</div>
                                    </div>
                                </div>

                                <div class="col-6 mb-3">
                                    <div class="fp-stat">
                                        <div class="fp-stat-label">Total Flat Area</div>
                                        <div class="fp-stat-value">
                                            {{ number_format($totalFlatArea, 2) }} {{ $floor->floor_area_unit }}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-6 mb-3">
                                    <div class="fp-stat">
                                        <div class="fp-stat-label">Common Area</div>
                                        <div class="fp-stat-value">
                                            {{ number_format($totalCommonArea, 2) }} {{ $floor->floor_area_unit }}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <div class="fp-stat">
                                        <div class="fp-stat-label">Remaining Area</div>
                                        <div class="fp-stat-value">
                                            {{ $remainingArea !== null ? number_format($remainingArea, 2).' '.$floor->floor_area_unit : 'N/A' }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="fp-section-title">Floor Description</div>
                            <div class="fp-description">
                                {{ $floor->description ?: 'No description available.' }}
                            </div>

                            <div class="fp-section-title">Notes</div>
                            <div class="fp-description">
                                {{ $floor->notes ?: 'No notes available.' }}
                            </div>

                        </div>
                    </div>
                @endif

            </div>

            {{-- RIGHT COLUMN --}}
            <div class="col-lg-7">

                {{-- Floor Plan Preview --}}
                <div class="fp-card">
                    <div class="fp-card-header">
                        <h4><i class="ti-image mr-2 text-primary"></i>Floor Plan Preview</h4>
                    </div>

                    <div class="fp-card-body">
                        @if($floorPlan->file_path)

                            <div class="fp-preview">
                                @if($floorPlan->mime_type === 'application/pdf')
                                    <iframe
                                        src="{{ route('floor-plans.preview', $floorPlan) }}"
                                        title="Floor plan PDF">
                                    </iframe>
                                @else
                                    <img
                                        src="{{ route('floor-plans.preview', $floorPlan) }}"
                                        alt="Floor plan image"
                                        class="img-fluid">
                                @endif
                            </div>

                            <a href="{{ route('floor-plans.download', $floorPlan) }}"
                               class="btn btn-outline-primary btn-sm mt-3">
                                <i class="ti-download mr-1"></i> Download Floor Plan
                            </a>

                        @else
                            <div class="text-center py-5">
                                <i class="ti-file"
                                   style="font-size: 45px; color: #b6c0cc;"></i>
                                <h5 class="mt-3">No File Uploaded</h5>
                                <p class="fp-muted mb-0">
                                    No floor plan document is available for preview.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Flat Details --}}
                @if($floorPlan->floor)
                    @php
                        $floor = $floorPlan->floor;
                    @endphp

                    <div class="fp-card">
                        <div class="fp-card-header">
                            <h4><i class="ti-home mr-2 text-primary"></i>Flat Details</h4>
                            <span class="fp-badge">{{ $floor->flats->count() }} Flats</span>
                        </div>

                        <div class="fp-card-body">

                            @forelse($floor->flats as $flat)

                                <div class="fp-flat-card">

                                    <div class="fp-flat-header">
                                        <strong>
                                            <i class="ti-layout-grid2 mr-2 text-primary"></i>
                                            {{ $flat->flat_number }}
                                            {{ $flat->name ? ' - '.$flat->name : '' }}
                                        </strong>

                                        <span class="fp-flat-area">
                                            {{ number_format((float) $flat->area, 2) }}
                                            {{ $flat->area_unit }}
                                        </span>
                                    </div>

                                    <div class="p-3">

                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <div class="fp-stat">
                                                    <div class="fp-stat-label">Status</div>
                                                    <div class="fp-stat-value" style="font-size:14px;">
                                                        {{ $flat->status ?: 'N/A' }}
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="col-md-6 mb-3">
                                                <div class="fp-stat">
                                                    <div class="fp-stat-label">Bedrooms</div>
                                                    <div class="fp-stat-value">
                                                        {{ $flat->bedroom_count }}
                                                    </div>
                                                    <small class="fp-muted">
                                                        Master Bedrooms: {{ $flat->master_bedroom_count }}
                                                    </small>
                                                </div>
                                            </div>

                                            <div class="col-6 col-md-3 mb-3">
                                                <div class="fp-stat">
                                                    <div class="fp-stat-label">Bathrooms</div>
                                                    <div class="fp-stat-value">{{ $flat->bathroom_count }}</div>
                                                </div>
                                            </div>

                                            <div class="col-6 col-md-3 mb-3">
                                                <div class="fp-stat">
                                                    <div class="fp-stat-label">Balconies</div>
                                                    <div class="fp-stat-value">{{ $flat->balcony_count }}</div>
                                                </div>
                                            </div>

                                            <div class="col-6 col-md-2 mb-3">
                                                <div class="fp-stat">
                                                    <div class="fp-stat-label">Kitchen</div>
                                                    <div class="fp-stat-value">{{ $flat->kitchen_count }}</div>
                                                </div>
                                            </div>

                                            <div class="col-6 col-md-2 mb-3">
                                                <div class="fp-stat">
                                                    <div class="fp-stat-label">Living</div>
                                                    <div class="fp-stat-value">{{ $flat->living_room_count }}</div>
                                                </div>
                                            </div>

                                            <div class="col-6 col-md-2 mb-3">
                                                <div class="fp-stat">
                                                    <div class="fp-stat-label">Dining</div>
                                                    <div class="fp-stat-value">{{ $flat->dining_room_count }}</div>
                                                </div>
                                            </div>
                                        </div>

                                        @if($flat->description)
                                            <div class="fp-section-title">Description</div>
                                            <div class="fp-description">
                                                {{ $flat->description }}
                                            </div>
                                        @endif

                                        {{-- Room Details --}}
                                        @if($flat->rooms->isNotEmpty())

                                            <div class="fp-section-title">
                                                <i class="ti-layout-grid2 mr-1"></i>
                                                Room Details
                                            </div>

                                            <div class="table-responsive">
                                                <table class="table table-bordered fp-room-table">
                                                    <thead>
                                                        <tr>
                                                            <th style="width:25%;">Room</th>
                                                            <th style="width:20%;">Dimensions</th>
                                                            <th style="width:15%;">Area</th>
                                                            <th style="width:40%;">Features</th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>
                                                        @foreach($flat->rooms as $room)
                                                            <tr>
                                                                <td>{{ $room->name ?: 'Room' }}</td>

                                                                <td>
                                                                    {{ $room->length && $room->width ? $room->length.' x '.$room->width : 'N/A' }}
                                                                </td>

                                                                <td>
                                                                    {{ $room->area !== null ? number_format((float) $room->area, 2).' '.$room->area_unit : 'N/A' }}
                                                                </td>

                                                                <td>
                                                                    <div>Attached Bath:
                                                                        {{ $room->attached_bathroom ? 'Yes' : 'No' }}
                                                                    </div>
                                                                    <div>Doors: {{ $room->door_count }}</div>
                                                                    <div>Windows: {{ $room->window_count }}</div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif

                                    </div>
                                </div>

                            @empty
                                <div class="text-center py-4">
                                    <i class="ti-home"
                                       style="font-size:35px;color:#b6c0cc;"></i>
                                    <p class="fp-muted mt-2 mb-0">No flats have been added to this floor.</p>
                                </div>
                            @endforelse

                        </div>
                    </div>

                    {{-- Common Areas --}}
                    @if($floor->commonAreas->isNotEmpty())

                        <div class="fp-card">
                            <div class="fp-card-header">
                                <h4><i class="ti-map-alt mr-2 text-primary"></i>Common Areas</h4>
                                <span class="fp-badge">{{ $floor->commonAreas->count() }} Areas</span>
                            </div>

                            <div class="fp-card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered fp-room-table">
                                        <thead>
                                            <tr>
                                                <th style="width:20%;">Name</th>
                                                <th style="width:15%;">Type</th>
                                                <th style="width:20%;">Dimensions</th>
                                                <th style="width:15%;">Area</th>
                                                <th style="width:30%;">Description</th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            @foreach($floor->commonAreas as $area)
                                                <tr>
                                                    <td>{{ $area->name }}</td>
                                                    <td>{{ $area->area_type }}</td>

                                                    <td>
                                                        {{ $area->length && $area->width ? $area->length.' x '.$area->width : 'N/A' }}
                                                    </td>

                                                    <td>
                                                        {{ number_format((float) $area->area, 2).' '.$area->area_unit }}
                                                    </td>

                                                    <td>{{ $area->description ?: 'N/A' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    @endif
                @endif

            </div>
        </div>
    </div>

    @include('layouts.partials.footer')
</div>
