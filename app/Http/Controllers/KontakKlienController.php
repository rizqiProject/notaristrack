<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KontakKlienController extends Controller
{
    public function create()
    {
        return view('kantor.klien-create');
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:100',
            'no_telp' => 'nullable|required_without:email|string|max:20',
            'email' => 'nullable|required_without:no_telp|email|max:150|unique:users,email',
            'alamat' => 'nullable|string|max:255',
        ], ['email.unique' => 'Email sudah tercatat. Pilih klien tersebut pada formulir berkas.', 'no_telp.required_without' => 'Isi nomor telepon atau email agar kantor dapat menghubungi klien.']);
        $user = User::create($v + ['role' => 'klien', 'login_aktif' => false, 'username' => 'kontak_'.Str::lower(Str::random(14)), 'password' => Str::random(64)]);

        return redirect()->route('berkas.create', ['klien_id' => $user->id])->with('sukses', 'Kontak klien tercatat. Lanjutkan pencatatan berkas. Akses portal dapat diaktifkan oleh Notaris/PPAT setelah identitas klien dipastikan.');
    }
}
