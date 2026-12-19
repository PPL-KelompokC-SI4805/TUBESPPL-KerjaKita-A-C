<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\MahasiswaProfile;
use App\Models\PenyediaProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // Batas percobaan login (PBI-02): 5 kali gagal per 60 detik per email + IP
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_DECAY_SECONDS = 60;

    // Batas percobaan reset kata sandi (PBI-03): 5 kali gagal per 10 menit per email + IP
    private const RESET_MAX_ATTEMPTS = 5;
    private const RESET_DECAY_SECONDS = 600;

    // Tampilkan Halaman Login
    public function showLogin()
    {
        return view('auth.login');
    }

    // Proses Login (PBI-02) -> Langsung ke Halaman Utama
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = $this->throttleKey('login', $request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::LOGIN_MAX_ATTEMPTS)) {
            return back()->withErrors([
                'email' => $this->pesanTerlaluBanyak('masuk', $throttleKey),
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended('/dashboard')->with('success', 'Selamat datang kembali di KerjaKita!');
        }

        RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    // Tampilkan Halaman Register
    public function showRegister()
    {
        return view('auth.register');
    }

    // Proses Registrasi (PBI-01) -> Langsung ke Halaman Utama
    public function register(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:mahasiswa,penyedia',
            'nama_lengkap' => 'required_if:role,mahasiswa|nullable|string|max:255',
            'nim' => 'nullable|string|max:50',
            'universitas' => 'nullable|string|max:255',
            'program_studi' => 'nullable|string|max:255',
            'nama_organisasi' => 'required_if:role,penyedia|nullable|string|max:255',
            'bidang_usaha' => 'nullable|string|max:255',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'role.required' => 'Pilih peran akun terlebih dahulu.',
            'role.in' => 'Peran akun tidak valid.',
            'nama_lengkap.required_if' => 'Nama lengkap wajib diisi untuk akun mahasiswa.',
            'nama_organisasi.required_if' => 'Nama perusahaan / organisasi wajib diisi untuk akun mitra.',
        ]);

        $user = DB::transaction(function () use ($request) {$newUser = User::create([
                'name' => $request->role === 'mahasiswa' ? $request->nama_lengkap :$request->nama_organisasi,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role,
            ]);

            if ($request->role === 'mahasiswa') {
                MahasiswaProfile::create([
                    'user_id' => $newUser->id,
                    'nama_lengkap' => $request->nama_lengkap,
                    'nim' => $request->nim,
                    'universitas' => $request->universitas,
                    'program_studi' => $request->program_studi,
                    'semester' => 1,
                ]);
            } else {
                PenyediaProfile::create([
                    'user_id' => $newUser->id,
                    'nama_organisasi' => $request->nama_organisasi,
                    'bidang_usaha' => $request->bidang_usaha,
                ]);
            }

            return $newUser;
        });

        Auth::login($user);
        return redirect('/dashboard')->with('success', 'Registrasi akun berhasil!');
    }

    // Tampilkan Halaman Lupa / Ganti Password (PBI-03)
    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    // Proses Reset / Ganti Password dari Halaman Login (PBI-03)
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'nama_terdaftar' => 'required|string|max:255',
            'new_password' => 'required|string|min:8|confirmed',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'nama_terdaftar.required' => 'Nama lengkap / nama organisasi terdaftar wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $throttleKey = $this->throttleKey('reset', $request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::RESET_MAX_ATTEMPTS)) {
            return back()->withErrors([
                'email' => $this->pesanTerlaluBanyak('atur ulang kata sandi', $throttleKey),
            ])->onlyInput('email', 'nama_terdaftar');
        }

        $user = User::with(['mahasiswaProfile', 'penyediaProfile'])
            ->where('email', $request->email)
            ->first();

        // Pesan dibuat sama untuk email tidak terdaftar maupun nama tidak cocok,
        // agar tidak bisa dipakai untuk menebak email yang terdaftar.
        if (! $user || ! $this->namaCocok($user, $request->nama_terdaftar)) {
            RateLimiter::hit($throttleKey, self::RESET_DECAY_SECONDS);

            return back()->withErrors([
                'email' => 'Email atau nama terdaftar tidak cocok dengan data akun KerjaKita.',
            ])->onlyInput('email', 'nama_terdaftar');
        }

        RateLimiter::clear($throttleKey);
        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }

    // Proses Logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    // Kunci rate limiter: jenis aksi + email (huruf kecil) + alamat IP
    private function throttleKey(string $aksi, Request $request): string
    {
        return $aksi . '|' . Str::transliterate(Str::lower((string) $request->input('email'))) . '|' . $request->ip();
    }

    private function pesanTerlaluBanyak(string $aksi, string $throttleKey): string
    {
        $detik = RateLimiter::availableIn($throttleKey);

        return "Terlalu banyak percobaan {$aksi}. Silakan coba lagi dalam {$detik} detik.";
    }

    // Cocokkan nama yang diketik dengan nama akun / nama di profil (tidak peka huruf besar-kecil & spasi)
    private function namaCocok(User $user, string $namaDiketik): bool
    {
        $normal = fn (?string $nama) => Str::of((string) $nama)->squish()->lower()->toString();

        $kandidat = array_filter([
            $user->name,
            $user->mahasiswaProfile?->nama_lengkap,
            $user->penyediaProfile?->nama_organisasi,
        ]);

        foreach ($kandidat as $nama) {
            if ($normal($nama) !== '' && hash_equals($normal($nama), $normal($namaDiketik))) {
                return true;
            }
        }

        return false;
    }
}
