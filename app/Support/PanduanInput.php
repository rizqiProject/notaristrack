<?php

namespace App\Support;

use Illuminate\Http\Request;

class PanduanInput
{
    public static function validate(Request $request, array $rules): array
    {
        return $request->validate($rules, [
            'required' => ':attribute perlu diisi.',
            'required_if' => ':attribute perlu diisi untuk pilihan tersebut.',
            'string' => ':attribute harus berupa teks.',
            'max' => ':attribute paling banyak :max karakter.',
            'array' => ':attribute memiliki format atau kolom yang tidak sesuai.',
            'integer' => 'Pilihan :attribute tidak valid.',
            'min' => 'Nilai :attribute tidak valid.',
            'in' => 'Pilihan :attribute tidak tersedia.',
            'exists' => ':attribute yang dipilih tidak ditemukan.',
            'boolean' => 'Pilihan :attribute tidak valid.',
            'date_format' => 'Masukkan tanggal yang valid pada :attribute.',
            'lock_version.required' => 'Halaman belum lengkap. Muat ulang sebelum menyimpan.',
            'lock_version.integer' => 'Muat ulang halaman sebelum menyimpan.',
            'revision.required' => 'Halaman belum lengkap. Muat ulang sebelum menyimpan.',
            'revision.integer' => 'Muat ulang halaman sebelum menyimpan.',
        ], [
            'q' => 'kata pencarian', 'kelompok' => 'kelompok pengurusan', 'judul' => 'judul', 'status' => 'kondisi pekerjaan',
            'waiting_on' => 'pihak yang ditunggu', 'followup' => 'jadwal tindak lanjut', 'active_stage' => 'tahap aktif',
            'next_action' => 'tindakan berikutnya', 'follow_up_at' => 'tanggal tindak lanjut', 'internal_note' => 'catatan internal',
            'berkas_id' => 'berkas terkait', 'user_id' => 'pemilik persiapan', 'assigned_to' => 'penanggung jawab',
            'answers' => 'data awal', 'answers.*' => 'jawaban data awal', 'ready' => 'ketersediaan dokumen', 'ready.*' => 'ketersediaan dokumen',
            'checklist' => 'checklist dokumen', 'checklist.*' => 'data pemeriksaan dokumen', 'checklist.*.review' => 'hasil pemeriksaan',
            'checklist.*.note' => 'catatan atau alasan dokumen', 'stages' => 'tahapan kerja', 'stages.*' => 'data tahapan kerja',
            'stages.*.state' => 'kondisi tahap', 'stages.*.evidence' => 'bukti hasil atau alasan tahap',
            'ringkasan' => 'ringkasan', 'cakupan' => 'cakupan pengurusan', 'documents' => 'dokumen awal', 'conditional' => 'dokumen tambahan',
            'questions' => 'pertanyaan formulir', 'outputs' => 'hasil pengurusan', 'notes' => 'catatan pembaca',
            'internal_notes' => 'catatan kerja kantor', 'sources' => 'sumber rujukan', 'faq' => 'pertanyaan umum',
            'layanan_id' => 'layanan kantor', 'published' => 'publikasi', 'reviewed' => 'pemeriksaan kantor', 'research_date' => 'tanggal peninjauan rujukan',
            'revision' => 'versi halaman', 'lock_version' => 'versi halaman',
        ]);
    }
}
