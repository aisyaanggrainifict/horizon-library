@php
    $lecturerPhotosByNidn = [
        '0012345678' => 'dosen_01_pria.jpg',
        'DEMO-DOSEN-001' => 'dosen_01_pria.jpg',
        'DEMO-DOSEN-002' => 'dosen_02_hijab_krem.jpg',
        'DEMO-DOSEN-003' => 'dosen_03_pria_kacamata.jpg',
        'DEMO-DOSEN-004' => 'dosen_04_perempuan.jpg',
        'DEMO-DOSEN-005' => 'dosen_05_pria.jpg',
        'DEMO-DOSEN-006' => 'dosen_06_hijab_marun.jpg',
        'DEMO-DOSEN-007' => 'dosen_03_pria_kacamata.jpg',
        'DEMO-DOSEN-008' => 'dosen_04_perempuan.jpg',
        'DEMO-DOSEN-009' => 'dosen_03_pria_kacamata.jpg',
        'DEMO-DOSEN-010' => 'dosen_02_hijab_krem.jpg',
    ];
    $lecturerPhoto = $lecturer->user?->profile_photo_path
        ? asset('storage/' . ltrim($lecturer->user->profile_photo_path, '/'))
        : (isset($lecturerPhotosByNidn[$lecturer->NIDN])
            ? asset('images/dosen/' . $lecturerPhotosByNidn[$lecturer->NIDN])
            : null);
    $lecturerNameParts = preg_split('/\s+/u', trim($lecturer->nama ?: 'Dosen'), -1, PREG_SPLIT_NO_EMPTY);
    $lecturerInitials = mb_strtoupper(
        mb_substr($lecturerNameParts[0] ?? 'D', 0, 1)
        .(count($lecturerNameParts) > 1 ? mb_substr($lecturerNameParts[count($lecturerNameParts) - 1], 0, 1) : '')
    );
@endphp
<span class="lecturer-avatar {{ $sizeClass ?? '' }}">
    @if ($lecturerPhoto)
        <img src="{{ $lecturerPhoto }}" alt="Foto profil {{ $lecturer->nama }}" loading="lazy" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
        <span class="lecturer-avatar-fallback" aria-hidden="true" hidden>{{ $lecturerInitials }}</span>
    @else
        <span class="lecturer-avatar-fallback" aria-label="Inisial dosen">{{ $lecturerInitials }}</span>
    @endif
</span>