<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Pelanggan;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /* =========================
     * VIEW
     * ========================= */
    public function showLoginPage()
    {
        return view('Auth.login');
    }

    public function showLoginRFIDPage()
    {
        return view('Auth.loginRFID');
    }

    /* =========================
     * LOGIN EMAIL + PASSWORD
     * ========================= */
    public function loginProcess(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'Kombinasi email dan password tidak valid.'])
                ->with([
                    'notifikasi' => 'Login Gagal!',
                    'type' => 'error',
                ]);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        // Cek status akun
        if ($user->status !== 'aktif') {
            Auth::logout();
            return redirect()->route('accountNotActive')->with([
                'notifikasi' => 'Akun Anda tidak aktif.',
                'type' => 'error',
            ]);
        }

        return $this->redirectAfterLogin($user);
    }

    /* =========================
     * LOGIN RFID
     * ========================= */
    public function loginRFID(Request $request)
    {
        $user = User::where('RFID', $request->RFID)->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        Auth::login($user);
        request()->session()->regenerate();

        return $this->redirectAfterLogin($user);
    }

    /* =========================
     * LOGOUT
     * ========================= */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('welcomePage')->with([
            'notifikasi' => 'Anda berhasil logout!',
            'type' => 'success',
        ]);
    }

    /* =========================
     * REDIRECT SETELAH LOGIN
     * (INI KUNCI ANTI /home)
     * ========================= */
    private function redirectAfterLogin(User $user)
    {
        if ($user->role === 'pelanggan') {
            $profil = Pelanggan::where('id_user', $user->id)->first();

            if (!$profil) {
                Auth::logout();
                return redirect()->route('welcomePage')->with([
                    'notifikasi' => 'Profil pelanggan tidak ditemukan.',
                    'type' => 'error',
                ]);
            }

            $file = File::where('id_pelanggan', $profil->id)->get();

            return redirect()
                ->route('tes')
                ->with([
                    'notifikasi' => 'Selamat Datang pelanggan',
                    'type'       => 'success',
                    'user'       => $user,
                    'profil'     => $profil,
                    'file'       => $file,
                ]);
        }

        return redirect()
            ->route('tes')
            ->with([
                'notifikasi' => 'Selamat Datang ' . $user->role,
                'type'       => 'success',
                'user'       => $user,
            ]);
    }

    /* =========================
     * RESET PASSWORD
     * ========================= */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        DB::transaction(function () use ($request) {
            User::where('id', $request->user_id)
                ->update(['password' => Hash::make('12345678')]);
        });

        return back()->with([
            'notifikasi' => 'Password berhasil direset.',
            'type' => 'success',
        ]);
    }

    /* =========================
     * UPDATE STATUS USER
     * ========================= */
    public function updateStatus(Request $request, $id_user)
    {
        $request->validate([
            'status' => 'required',
        ]);

        $user = User::findOrFail($id_user);

        if ($user->status === $request->status) {
            return back()->with([
                'notifikasi' => 'Tidak ada perubahan.',
                'type' => 'info',
            ]);
        }

        $user->status = $request->status;
        $user->save();

        return back()->with([
            'notifikasi' => 'Status berhasil diperbarui.',
            'type' => 'success',
        ]);
    }
}
