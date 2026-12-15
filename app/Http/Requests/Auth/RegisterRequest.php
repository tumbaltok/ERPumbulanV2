<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nip' => ['nullable', 'string', 'max:50', 'unique:users,nip'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'job_title' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'station_id' => ['required', 'integer', 'exists:stations,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'atasan_langsung_id' => ['nullable', 'integer', 'exists:users,id'],
            'atasan_dua_id' => ['nullable', 'integer', 'exists:users,id'],
            'tmt_bekerja' => ['nullable', 'date'],
            'sisa_cuti_tahun_lalu' => ['nullable', 'integer', 'min:0', 'max:30'],
            'kuota_cuti_tahun_berjalan' => ['nullable', 'integer', 'min:0', 'max:30'],
            'signature' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'nip.unique' => 'NIP sudah terdaftar pada sistem.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email sudah digunakan.',
            'job_title.required' => 'Jabatan / Bagian wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'station_id.required' => 'Penempatan / lokasi kerja wajib dipilih.',
            'role_id.required' => 'Peran / hak akses wajib dipilih.',
            'signature.image' => 'File tanda tangan harus berupa gambar.',
            'signature.mimes' => 'Format tanda tangan harus PNG, JPG, atau JPEG.',
            'signature.max' => 'Ukuran file tanda tangan maksimal 2MB.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
