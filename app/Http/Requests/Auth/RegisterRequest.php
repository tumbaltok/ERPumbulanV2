<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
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
            'job_title' => ['required', 'string', 'max:120', Rule::in(User::registerableJobTitles())],
            'gender' => ['required', 'in:Laki-laki,Perempuan'],
            'station_id' => ['required', 'integer', 'exists:stations,id'],
            'schedule_type' => ['required', 'in:normal,roster'],
            'current_shift_choice' => ['required_if:schedule_type,roster', 'nullable', 'in:pagi,malam,libur'],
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
            'job_title.required' => 'Bagian / Jabatan wajib dipilih.',
            'job_title.in' => 'Pilihan Bagian / Jabatan tidak valid untuk pendaftaran mandiri.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'station_id.required' => 'Penempatan / lokasi kerja wajib dipilih.',
            'schedule_type.required' => 'Jenis jadwal kerja wajib dipilih.',
            'schedule_type.in' => 'Jenis jadwal kerja tidak valid.',
            'current_shift_choice.required_if' => 'Shift awal saat mendaftar wajib dipilih untuk jadwal roster.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ];
    }
}
