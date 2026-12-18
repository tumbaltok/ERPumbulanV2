<?php

namespace App\Http\Requests\Cuti;

use App\Http\Requests\Concerns\ValidatesSecurityPin;
use App\Models\JenisCuti;
use App\Models\SubCuti;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePengajuanCutiRequest extends FormRequest
{
    use ValidatesSecurityPin;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return array_merge(
            [
                'jenis_cuti_id' => ['required', 'integer', 'exists:jenis_cutis,id'],
                'sub_cuti_id' => ['nullable', 'integer', 'exists:sub_cutis,id'],
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                'alasan_cuti' => ['required', 'string', 'max:1000'],
                'no_telp' => ['required', 'string', 'min:8', 'max:25', 'regex:/^[0-9+\-\s()]+$/'],
                'tunjangan_cuti' => ['nullable', 'boolean'],
                'submit_action' => ['nullable', 'in:draft,menunggu_upload_ttd'],
            ],
            $this->securityPinRules()
        );
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            $jenis = JenisCuti::find($this->input('jenis_cuti_id'));
            if ($jenis && ! $jenis->isAllowedForUser($user)) {
                $validator->errors()->add('jenis_cuti_id', "Jenis {$jenis->name_cuti} tidak tersedia untuk jenis kelamin akun Anda.");
            }

            if ($jenis && in_array($jenis->kode_cuti, [JenisCuti::KODE_IJIN, JenisCuti::KODE_MELAHIRKAN], true)) {
                if (! $this->filled('sub_cuti_id')) {
                    $validator->errors()->add('sub_cuti_id', "Sub-kategori wajib dipilih untuk {$jenis->name_cuti}.");
                }
            } elseif ($this->filled('sub_cuti_id')) {
                $validator->errors()->add('sub_cuti_id', 'Sub-kategori hanya tersedia untuk Ijin Meninggalkan Pekerjaan dan Cuti Melahirkan.');
            }

            if ($this->filled('sub_cuti_id') && ! $validator->errors()->has('sub_cuti_id')) {
                $sub = SubCuti::find($this->input('sub_cuti_id'));
                if ($sub && (int) $sub->jenis_cuti_id !== (int) $this->input('jenis_cuti_id')) {
                    $validator->errors()->add('sub_cuti_id', 'Sub-kategori cuti tidak sesuai dengan jenis cuti utama yang dipilih.');
                } elseif ($sub && ! $sub->isAllowedForUser($user)) {
                    $validator->errors()->add('sub_cuti_id', "Sub-kategori {$sub->nama_sub_cuti} tidak tersedia untuk jenis kelamin akun Anda.");
                }
            }

            $this->validateUserSecurityPin($validator);
        });
    }

    public function messages(): array
    {
        return array_merge(
            [
                'jenis_cuti_id.required' => 'Jenis cuti / ijin wajib dipilih.',
                'tanggal_mulai.required' => 'Tanggal mulai cuti wajib diisi.',
                'tanggal_selesai.required' => 'Tanggal selesai cuti wajib diisi.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                'alasan_cuti.required' => 'Keperluan / alasan cuti wajib diisi.',
                'no_telp.required' => 'Nomor telepon / HP yang bisa dihubungi wajib diisi.',
                'no_telp.min' => 'Nomor telepon / HP minimal 8 karakter.',
                'no_telp.regex' => 'Format nomor telepon / HP tidak valid.',
            ],
            $this->securityPinMessages()
        );
    }
}
