@props(['icon', 'color' => 'primary', 'label', 'value'])

<div class="col-md-6 col-xl-4 mb-3">
    <div class="card mb-0 dashboard-stat-card">
        <div class="card-body">
            <div class="widget-first">
                <div class="d-flex align-items-center mb-2">
                    <div class="p-2 border border-{{ $color }} border-opacity-10 bg-{{ $color }}-subtle rounded-pill me-2">
                        <div class="bg-{{ $color }} rounded-circle widget-size text-center d-flex align-items-center justify-content-center">
                            <span class="material-icons-outlined text-white" aria-hidden="true">{{ $icon }}</span>
                        </div>
                    </div>
                    <p class="mb-0 text-dark fs-15">{{ $label }}</p>
                </div>
                <h3 class="mb-0 fs-22 text-black">{{ $value }}</h3>
            </div>
        </div>
    </div>
</div>
