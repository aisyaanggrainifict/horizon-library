<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Mahasiswa;
use App\Models\Pertemuan;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = Pertemuan::query()->withCount('absensi')->latest('waktu_mulai')->paginate(12);
        $sessionOptions = Pertemuan::query()->orderByDesc('waktu_mulai')->get();
        $absensiQuery = Absensi::with(['mahasiswa', 'pertemuan']);

        if ($request->filled('session_id')) {
            $absensiQuery->where('id_pertemuan', $request->integer('session_id'));
        }

        if ($request->filled('tanggal')) {
            $absensiQuery->whereDate('tanggal_absen', $request->input('tanggal'));
        }

        if ($request->filled('q')) {
            $search = trim($request->string('q')->toString());
            $absensiQuery->whereHas('mahasiswa', function (Builder $query) use ($search): void {
                $query->where('nama', 'like', "%{$search}%")
                    ->orWhere('NIM', 'like', "%{$search}%");
            });
        }

        $absensis = $absensiQuery->latest('tanggal_absen')->paginate(15)->withQueryString();
        $websiteQrReady = $this->configuredPublicHttpsUrl() !== null;

        return view('absensi.index', compact('sessions', 'sessionOptions', 'absensis', 'websiteQrReady'));
    }

    public function storeSession(Request $request)
    {
        $data = $request->validate([
            'session_name' => ['required', 'string', 'max:120'],
            'tanggal' => ['required', 'date'],
            'waktu_mulai' => ['required', 'date_format:Y-m-d\TH:i'],
            'waktu_selesai' => ['required', 'date_format:Y-m-d\TH:i', 'after:waktu_mulai'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        if (substr($data['waktu_mulai'], 0, 10) !== $data['tanggal']
            || substr($data['waktu_selesai'], 0, 10) !== $data['tanggal']) {
            return back()->withErrors([
                'waktu_mulai' => 'Tanggal pada waktu mulai dan berakhir harus sama dengan tanggal sesi.',
            ])->withInput();
        }

        $sessionCode = strtoupper(Str::random(8));

        $session = Pertemuan::create([
            'session_name' => $data['session_name'],
            'pertemuan_ke' => (int) (Pertemuan::max('pertemuan_ke') ?? 0) + 1,
            'tanggal' => $data['tanggal'],
            'kode_absensi' => $sessionCode,
            'waktu_mulai' => $data['waktu_mulai'],
            'waktu_selesai' => $data['waktu_selesai'],
            'status' => $data['status'],
        ]);

        $payload = 'horizon-library:'.$session->id_pertemuan.':'.$sessionCode;
        $session->updateQuietly(['qr_payload' => $payload]);

        return redirect()->route('admin.attendance.index')
            ->with('success', 'Sesi absensi "'.$session->session_name.'" berhasil dibuat.');
    }

    public function toggleSession(Pertemuan $pertemuan)
    {
        $pertemuan->status = $pertemuan->status === 'active' ? 'inactive' : 'active';
        $pertemuan->save();

        return back()->with('success', 'Status sesi absensi berhasil diperbarui.');
    }

    public function show(Pertemuan $pertemuan)
    {
        $pertemuan->load(['absensi.mahasiswa']);
        $attendedIds = $pertemuan->absensi->pluck('id_mahasiswa');
        $belumHadir = Mahasiswa::query()
            ->whereNotIn('id_mahasiswa', $attendedIds)
            ->orderBy('nama')
            ->get();
        $attendanceQrReady = $this->configuredPublicHttpsUrl() !== null;

        return view('absensi.show', compact('pertemuan', 'belumHadir', 'attendanceQrReady'));
    }

    public function checkInForm(Pertemuan $pertemuan, string $kode_absensi): View
    {
        $mahasiswa = $this->mahasiswaForCurrentUser();
        $this->ensureValidSessionCode($pertemuan, $kode_absensi);
        $attendance = $pertemuan->absensi()
            ->where('id_mahasiswa', $mahasiswa->id_mahasiswa)
            ->first();

        return view('absensi.check-in', [
            'pertemuan' => $pertemuan,
            'kodeAbsensi' => $kode_absensi,
            'attendance' => $attendance,
            'isOpen' => $pertemuan->isOpen(),
        ]);
    }

    public function checkIn(Pertemuan $pertemuan, string $kode_absensi): RedirectResponse
    {
        $mahasiswa = $this->mahasiswaForCurrentUser();
        $this->ensureValidSessionCode($pertemuan, $kode_absensi);

        $result = DB::transaction(function () use ($pertemuan, $mahasiswa, $kode_absensi): string {
            $lockedSession = Pertemuan::query()
                ->lockForUpdate()
                ->findOrFail($pertemuan->id_pertemuan);

            $this->ensureValidSessionCode($lockedSession, $kode_absensi);

            if (! $lockedSession->isOpen()) {
                return 'closed';
            }

            $alreadyCheckedIn = Absensi::query()
                ->where('id_pertemuan', $lockedSession->id_pertemuan)
                ->where('id_mahasiswa', $mahasiswa->id_mahasiswa)
                ->exists();

            if ($alreadyCheckedIn) {
                return 'already_checked_in';
            }

            Absensi::create([
                'id_pertemuan' => $lockedSession->id_pertemuan,
                'id_mahasiswa' => $mahasiswa->id_mahasiswa,
                'tanggal_absen' => today()->toDateString(),
                'jam_masuk' => now()->format('H:i:s'),
                'status' => 'Hadir',
            ]);

            return 'created';
        });

        $message = match ($result) {
            'created' => ['success', 'Kehadiran Anda berhasil dicatat.'],
            'already_checked_in' => ['success', 'Kehadiran Anda untuk sesi ini sudah tercatat.'],
            default => ['error', 'Sesi absensi sudah ditutup atau belum dimulai.'],
        };

        return redirect()
            ->route('attendance.check-in.show', [$pertemuan, $kode_absensi])
            ->with($message[0], $message[1]);
    }

    public function previewWebsiteQr(): Response
    {
        return $this->websiteQrResponse(false);
    }

    public function downloadWebsiteQr(): Response
    {
        return $this->websiteQrResponse(true);
    }

    public function previewAttendanceQr(Pertemuan $pertemuan): Response
    {
        return $this->attendanceQrResponse($pertemuan, false);
    }

    public function downloadAttendanceQr(Pertemuan $pertemuan): Response
    {
        return $this->attendanceQrResponse($pertemuan, true);
    }

    private function websiteQrResponse(bool $download): Response
    {
        $baseUrl = $this->configuredPublicHttpsUrl();
        abort_if($baseUrl === null, 503, 'Atur APP_URL ke domain HTTPS publik atau URL Wi-Fi lokal yang diizinkan saat APP_ENV=local.');

        return $this->qrResponse($baseUrl.'/', 'horizon-library-website-qr.svg', $download);
    }

    private function attendanceQrResponse(Pertemuan $pertemuan, bool $download): Response
    {
        $baseUrl = $this->configuredPublicHttpsUrl();
        abort_if($baseUrl === null, 503, 'Atur APP_URL ke domain HTTPS publik atau URL Wi-Fi lokal yang diizinkan saat APP_ENV=local.');
        abort_if(! filled($pertemuan->kode_absensi), 404);

        $path = route('attendance.check-in.show', [
            'pertemuan' => $pertemuan->id_pertemuan,
            'kode_absensi' => $pertemuan->kode_absensi,
        ], false);

        return $this->qrResponse(
            $baseUrl.$path,
            'absensi-sesi-'.$pertemuan->id_pertemuan.'-qr.svg',
            $download,
        );
    }

    private function qrResponse(string $url, string $filename, bool $download): Response
    {
        return response($this->qrCodeSvg($url), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function mahasiswaForCurrentUser(): Mahasiswa
    {
        $mahasiswa = Mahasiswa::query()
            ->where('id_user', auth()->id())
            ->first();

        abort_if(! $mahasiswa, 403, 'Akun ini belum terhubung dengan data mahasiswa.');

        return $mahasiswa;
    }

    private function ensureValidSessionCode(Pertemuan $pertemuan, string $kode_absensi): void
    {
        abort_unless(
            is_string($pertemuan->kode_absensi)
                && hash_equals($pertemuan->kode_absensi, $kode_absensi),
            404,
        );
    }

    private function configuredPublicHttpsUrl(): ?string
    {
        $url = rtrim((string) config('app.url'), '/');
        $parts = parse_url($url);

        if (! is_array($parts)
            || ! is_string($parts['host'] ?? null)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim($parts['host'], '[]'));

        if (config('app.env') === 'local'
            && $scheme === 'http'
            && $host === '10.60.4.150'
            && ($parts['port'] ?? null) === 8000
            && in_array($parts['path'] ?? '', ['', '/'], true)) {
            return $url;
        }

        if ($scheme !== 'https') {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            || ! str_contains($host, '.')
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.example')
            || str_ends_with($host, '.invalid')
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            return null;
        }

        return $url;
    }

    private function qrCodeSvg(string $url): string
    {
        return (new QRCode(new QROptions([
            'outputBase64' => false,
            'scale' => 10,
        ])))->render($url);
    }
}
