@extends('layouts.app')

@section('title', 'Organizer Profile')

@section('sidebar')
@include('organizer.partials.sidebar')
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">Edit Profile</h2>
    <a href="{{ route('organizer.profile.show') }}" class="btn ph-btn-outline btn-sm">
        <i class="fas fa-eye me-1"></i> View Profile
    </a>
</div>
<form method="POST" action="{{ route('organizer.profile.update') }}" enctype="multipart/form-data" id="profileForm">
    @csrf @method('PUT')
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="ph-card p-4 profile-photo-card" id="photo">
                @include('partials.profile-photo-upload', [
                    'currentUrl' => $profile->profilePhotoUrl(),
                    'fallbackName' => $profile->organization_name,
                ])
            </div>
            <div class="ph-card p-4 mt-4" id="banner">
                <h5 class="fw-semibold mb-3">Banner Image</h5>
                @php
                    $bannerPositionY = old('banner_position_y', $profile->banner_position_y);
                    $bannerClass = '';
                    $bannerStyle = '';

                    if ($profile->bannerPhotoUrl()) {
                        $bannerStyle = "background-image: url('".$profile->bannerPhotoUrl()."');";
                    } else {
                        $bannerClass = 'banner-reposition--empty';
                    }
                @endphp
                <div
                    class="banner-reposition rounded mb-2 {{ $bannerClass }}"
                    id="bannerReposition"
                    style="{{ $bannerStyle }} background-position: center {{ $bannerPositionY }}%;"
                >
                    @if(! $profile->bannerPhotoUrl())
                        <span class="banner-reposition-placeholder">No banner uploaded yet</span>
                    @endif
                    <span class="banner-reposition-hint d-none"><i class="fas fa-arrows-up-down me-1"></i>Drag to reposition</span>
                </div>
                <input type="hidden" name="banner_position_y" id="bannerPositionYInput" value="{{ $bannerPositionY }}">
                <div class="d-flex justify-content-between align-items-center mb-2">
                <label class="form-label text-muted small mb-0" for="banner_photo_input">Drag the picture to your preference, or upload a new one (JPG, PNG, WEBP · max 5 MB)</label>
                <button type="button" class="btn ph-btn-outline btn-sm flex-shrink-0 text-nowrap" id="bannerResetPosition">Reset to Center</button>
                </div>
                <input type="file" name="banner_photo" id="banner_photo_input" class="form-control ph-input @error('banner_photo') is-invalid @enderror">
                @error('banner_photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="col-lg-8">
            <div class="ph-card p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-muted small">First Name</label>
                        <input type="text" name="first_name" class="form-control ph-input @error('first_name') is-invalid @enderror" value="{{ old('first_name', auth()->user()->first_name) }}" pattern="[A-Za-z\s'-]+" title="Use letters only; spaces, hyphens, and apostrophes are allowed." oninput="this.value = this.value.replace(/[^A-Za-z\s'-]/g, '')">
                        @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Last Name</label>
                        <input type="text" name="last_name" class="form-control ph-input @error('last_name') is-invalid @enderror" value="{{ old('last_name', auth()->user()->last_name) }}" pattern="[A-Za-z\s'-]+" title="Use letters only; spaces, hyphens, and apostrophes are allowed." oninput="this.value = this.value.replace(/[^A-Za-z\s'-]/g, '')">
                        @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12" id="organizationNameField">
                        <label class="form-label text-muted small">Organization Name</label>
                        <input type="text" name="organization_name" id="organizationName" class="form-control ph-input @error('organization_name') is-invalid @enderror" value="{{ old('organization_name', $profile->organization_name) }}">
                        @error('organization_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small">Organization Type</label>
                        <select name="organization_type" id="organizationType" class="form-select ph-input @error('organization_type') is-invalid @enderror">
                            <option value="agency" @if(old('organization_type', $profile->organization_type) == 'agency') selected @endif>Agency</option>
                            <option value="freelancer" @if(old('organization_type', $profile->organization_type) == 'freelancer') selected @endif>Freelancer</option>
                        </select>
                        @error('organization_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-muted small mb-1">Phone</label>
                        <input type="tel" name="phone" class="form-control ph-input @error('phone') is-invalid @enderror" value="{{ old('phone', $profile->phone) }}" placeholder="0917 123 4567" inputmode="tel" autocomplete="tel" pattern="^(\+63|0|63)?[\s\-]*9\d{2}[\s\-]*\d{3}[\s\-]*\d{4}$" title="Enter a valid Philippine mobile number (e.g. 09XX XXX XXXX or +63 9XX XXX XXXX).">
                        @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6" id="websiteField">
                        <label class="form-label text-muted small">Website / Social Link</label>
                        <input type="url" name="website" id="website" class="form-control ph-input @error('website') is-invalid @enderror" value="{{ old('website', $profile->website) }}" placeholder="https://yourwebsite.com or a social profile link">
                        @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label text-muted small">Location</label>
                        @include('partials.location-select', [
                            'region' => $profile->region,
                            'city' => $profile->city,
                            'barangay' => $profile->barangay,
                            'address' => $profile->location,
                        ])
                    </div>
                    <div class="col-12">
                        <label class="form-label text-muted small">Bio</label>
                        <textarea name="bio" class="form-control ph-input" rows="4">{{ old('bio', $profile->bio) }}</textarea>
                    </div>
                </div>
                <button type="submit" class="btn ph-btn-primary mt-4">Save Profile</button>
            </div>
        </div>
    </div>
</form>

<script data-turbo-eval="always">
document.addEventListener('organizer:page-ready', function () {
(function () {
    const wrap = document.getElementById('bannerReposition');
    const input = document.getElementById('bannerPositionYInput');
    const hint = wrap.querySelector('.banner-reposition-hint');
    const placeholder = wrap.querySelector('.banner-reposition-placeholder');
    const resetBtn = document.getElementById('bannerResetPosition');
    const fileInput = document.getElementById('banner_photo_input');
    const organizationType = document.getElementById('organizationType');
    const organizationNameField = document.getElementById('organizationNameField');
    const organizationName = document.getElementById('organizationName');

    let dragging = false;
    let startClientY = 0;
    let startPosition = parseInt(input.value, 10) || 50;

    function hasImage() {
        return wrap.style.backgroundImage && wrap.style.backgroundImage !== 'none';
    }

    function setPosition(value) {
        value = Math.max(0, Math.min(100, Math.round(value)));
        input.value = value;
        wrap.style.backgroundPosition = 'center ' + value + '%';
    }

    wrap.addEventListener('pointerdown', (e) => {
        if (!hasImage()) return;
        dragging = true;
        startClientY = e.clientY;
        startPosition = parseInt(input.value, 10) || 50;
        wrap.setPointerCapture(e.pointerId);
        hint.classList.remove('d-none');
        e.preventDefault();
    });

    wrap.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        const deltaY = e.clientY - startClientY;
        const range = wrap.offsetHeight || 140;
        setPosition(startPosition - (deltaY / range) * 100);
    });

    ['pointerup', 'pointercancel', 'pointerleave'].forEach((evt) => {
        wrap.addEventListener(evt, () => {
            dragging = false;
            hint.classList.add('d-none');
        });
    });

    resetBtn.addEventListener('click', () => setPosition(50));

    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];

        if (!file) return;

        wrap.style.backgroundImage = "url('" + URL.createObjectURL(file) + "')";
        wrap.classList.remove('banner-reposition--empty');
        if (placeholder) placeholder.remove();
        setPosition(50);
    });

    function toggleOrganizationFields() {
        const isFreelancer = organizationType.value === 'freelancer';

        organizationNameField.classList.toggle('d-none', isFreelancer);
        organizationName.disabled = isFreelancer;
        organizationName.required = !isFreelancer;
    }

    organizationType.addEventListener('change', toggleOrganizationFields);
    toggleOrganizationFields();
})();
}, { once: true });
</script>
@endsection
