<?php

namespace App\Http\Controllers;

use App\Models\GuestbookVisit;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GuestbookController extends Controller
{
    public function index(Request $request): View
    {
        $isAdmin = Auth::user()->role === 'admin';
        $visits = GuestbookVisit::with('user')
            ->when(! $isAdmin, fn ($query) => $query->where('id_user', Auth::id()))
            ->latest('visited_at')
            ->paginate(20);
        $guestbookUrl = $this->configuredGuestbookUrl($request);
        $guestbookQrPreviewUrl = $guestbookUrl
            ? route('guestbook.qr.preview')
            : null;
        $guestbookQrLargeUrl = $guestbookUrl
            ? route('guestbook.qr.preview')
            : null;

        return view('guestbook.index', compact(
            'isAdmin',
            'visits',
            'guestbookUrl',
            'guestbookQrPreviewUrl',
            'guestbookQrLargeUrl',
        ));
    }

    public function downloadQr(Request $request): Response
    {
        $guestbookUrl = $this->configuredGuestbookUrl($request);
        abort_if($guestbookUrl === null, 404, 'Alamat jaringan server belum dapat dideteksi untuk membuat QR.');

        return response($this->qrCodeSvg($guestbookUrl), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="buku-tamu-qr.svg"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function previewQr(Request $request): Response
    {
        $guestbookUrl = $this->configuredGuestbookUrl($request);
        abort_if($guestbookUrl === null, 404, 'Alamat jaringan server belum dapat dideteksi untuk membuat QR.');

        return response($this->qrCodeSvg($guestbookUrl), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'inline; filename="buku-tamu-qr.svg"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function store(): RedirectResponse
    {
        GuestbookVisit::create([
            'id_user' => Auth::id(),
            'visited_at' => now(),
        ]);

        return redirect()->route('guestbook.index')
            ->with('success', 'Kunjungan Anda berhasil dikonfirmasi.');
    }

    private function isLocalHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        if (in_array($host, ['localhost', '0.0.0.0', '::1'], true)
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')) {
            return true;
        }

        return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            && str_starts_with($host, '127.');
    }

    private function isPrivateNetworkAddress(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }

        $octets = array_map('intval', explode('.', $address));

        return $octets[0] === 10
            || ($octets[0] === 172 && $octets[1] >= 16 && $octets[1] <= 31)
            || ($octets[0] === 192 && $octets[1] === 168);
    }

    private function configuredGuestbookUrl(Request $request): ?string
    {
        $configuredUrl = rtrim((string) config('app.url'), '/');
        $host = parse_url($configuredUrl, PHP_URL_HOST);
        $scheme = parse_url($configuredUrl, PHP_URL_SCHEME);

        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            if (! is_string($host)
                || strtolower((string) $scheme) !== 'https'
                || ! $this->isPublicDomain($host)) {
                return null;
            }

            return $configuredUrl.route('guestbook.index', [], false);
        }

        if (is_string($host)
            && in_array($scheme, ['http', 'https'], true)
            && ! $this->isLocalHost($host)
            && ! $this->isPrivateNetworkAddress($host)) {
            return $configuredUrl.route('guestbook.index', [], false);
        }

        $requestHost = $request->getHost();
        if ($this->isPrivateNetworkAddress($requestHost)) {
            return $request->getSchemeAndHttpHost().route('guestbook.index', [], false);
        }

        if (is_string($host) && in_array($scheme, ['http', 'https'], true) && ! $this->isLocalHost($host)) {
            return $configuredUrl.route('guestbook.index', [], false);
        }

        $lanAddress = $this->localNetworkAddress($request);
        if ($lanAddress === null) {
            return null;
        }

        $scheme = $request->getScheme();
        $port = $request->getPort();
        $defaultPort = $scheme === 'https' ? 443 : 80;
        $baseUrl = $scheme.'://'.$lanAddress.($port === $defaultPort ? '' : ':'.$port);

        return $baseUrl.route('guestbook.index', [], false);
    }

    private function isPublicDomain(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        return str_contains($host, '.')
            && filter_var($host, FILTER_VALIDATE_IP) === false
            && ! $this->isLocalHost($host)
            && ! $this->isPrivateNetworkAddress($host)
            && ! str_ends_with($host, '.example')
            && ! str_ends_with($host, '.invalid')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    protected function localNetworkAddress(Request $request): ?string
    {
        $addresses = [$request->server('SERVER_ADDR')];
        $hostname = gethostname();

        if ($hostname !== false) {
            $addresses = array_merge($addresses, gethostbynamel($hostname) ?: []);
        }

        foreach (array_unique($addresses) as $address) {
            if (! is_string($address) || filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
                continue;
            }

            if ($this->isPrivateNetworkAddress($address)) {
                return $address;
            }
        }

        return null;
    }

    private function qrCodeSvg(string $url): string
    {
        return (new QRCode(new QROptions([
            'outputBase64' => false,
            'scale' => 10,
        ])))->render($url);
    }
}
