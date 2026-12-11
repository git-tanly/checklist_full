<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function redirect(Request $request)
    {
        $config = $this->requireSsoConfig(['portal_url', 'client_id', 'redirect_uri']);

        $state = Str::random(40);
        $request->session()->put('state', $state);

        $query = http_build_query([
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'response_type' => 'code',
            'scope' => '',
            'state' => $state,
        ]);

        return redirect($config['portal_url'].'/oauth/authorize?'.$query);
    }

    public function callback(Request $request)
    {
        // 1. Validasi State untuk mencegah CSRF
        $state = $request->session()->pull('state');
        $incomingState = $request->input('state');

        if (! is_string($state) || $state === '' || ! is_string($incomingState) || ! hash_equals($state, $incomingState)) {
            return redirect('/')->withErrors(['error' => 'State mismatch. Silakan coba login kembali.']);
        }

        $config = $this->requireSsoConfig(['portal_url', 'client_id', 'client_secret', 'redirect_uri']);

        // 2. Tukar Authorization Code dengan Access Token
        $response = Http::asForm()->post($config['portal_url'].'/api/oauth/token', [
            'grant_type' => 'authorization_code',
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $config['redirect_uri'],
            'code' => $request->code,
        ]);

        if ($response->failed()) {
            return redirect('/')->withErrors(['error' => 'Gagal mendapatkan token akses dari Portal SSO.']);
        }

        $accessToken = $response->json()['access_token'];

        // 3. Ambil Data Profil User dari Portal SSO
        $userResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->get($config['portal_url'].'/api/user');

        if ($userResponse->failed()) {
            return redirect('/')->withErrors(['error' => 'Gagal mengambil data profil dari Portal SSO.']);
        }

        $ssoUser = $userResponse->json();
        $ssoData = isset($ssoUser['data']) ? $ssoUser['data'] : $ssoUser;

        // ========================================================
        // 4. LOGIKA JIT PROVISIONING (Otomatisasi Akun Baru)
        // ========================================================
        $user = User::where('email', $ssoData['email'])->first();
        $passwordHash = $ssoData['password'] ?? null;

        if (! $user) {
            // A. CREATE USER BARU
            $user = User::create([
                'sso_id' => $ssoData['id'],
                'name' => $ssoData['name'],
                'email' => $ssoData['email'],
                'password' => $passwordHash,
            ]);

            // B. ASSIGN ROLE DEFAULT: Daily Worker
            // Kita bungkus dalam try-catch berjaga-jaga jika role belum ada di DB
            try {
                $user->assignRole($ssoData['role'] ?? 'Daily Worker');
            } catch (\Exception $e) {
                // Abaikan jika role belum di-seed ke DB
            }

            // C. ASSIGN RESTAURANT DEFAULT: 209 Dining
            if (! empty($ssoData['outlet_id'])) {
                if (is_array($ssoData['outlet_id'])) {
                    $validRestaurantIds = Restaurant::whereIn('id', $ssoData['outlet_id'])->pluck('id')->toArray();
                    if (! empty($validRestaurantIds)) {
                        $user->restaurants()->sync($validRestaurantIds);
                    }
                } else {
                    $restaurant = Restaurant::find($ssoData['outlet_id']);
                    if ($restaurant) {
                        $user->restaurants()->sync([$restaurant->id]);
                    }
                }
            }
        } else {
            // JIKA USER SUDAH ADA: Update data dasar (tanpa menyentuh Role/Restoran)
            $user->update([
                'sso_id' => $ssoData['id'],
                'name' => $ssoData['name'],
                'password' => $passwordHash,
            ]);
        }

        // 5. Login Lokal & Buat Sesi
        Auth::login($user);
        $request->session()->save();

        // 6. Redirect ke halaman tujuan atau ke halaman utama Dashboard
        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $portalUrl = $this->ssoConfigValue('portal_url');

        return redirect($portalUrl !== null ? $portalUrl.'/logout' : '/');
    }

    /**
     * Ambil nilai konfigurasi SSO yang non-kosong.
     */
    private function ssoConfigValue(string $key): ?string
    {
        $value = config('services.sso.'.$key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    /**
     * Pastikan konfigurasi SSO wajib tersedia sebelum dipakai.
     *
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    private function requireSsoConfig(array $keys): array
    {
        $config = [];
        $missing = [];

        foreach ($keys as $key) {
            $value = $this->ssoConfigValue($key);

            if ($value === null) {
                $missing[] = $key;
            } else {
                $config[$key] = $value;
            }
        }

        if ($missing !== []) {
            Log::error('Konfigurasi SSO tidak lengkap.', ['missing' => $missing]);

            abort(503, 'SSO belum dikonfigurasi. Hubungi administrator.');
        }

        return $config;
    }
}
