<?php

namespace App\Support;

class IstilahPanduan
{
    private const TERMS = [
        'KBLI' => 'Kode pengelompokan kegiatan usaha. Kode dipilih sesuai kegiatan yang benar-benar dijalankan.',
        'NIB' => 'Nomor Induk Berusaha, yaitu identitas pelaku usaha pada sistem OSS. Perizinan tambahan mengikuti kegiatan dan tingkat risikonya.',
        'OSS' => 'Sistem pemerintah untuk pengurusan perizinan berusaha secara elektronik.',
        'AHU' => 'Direktorat Jenderal Administrasi Hukum Umum pada Kementerian Hukum, yang menangani antara lain administrasi badan hukum dan apostille.',
        'SABH' => 'Sistem Administrasi Badan Hukum, yang digunakan untuk permohonan dan pelaporan terkait badan hukum.',
        'SABU' => 'Sistem Administrasi Badan Usaha, yang digunakan untuk pendaftaran dan perubahan badan usaha seperti CV dan firma.',
        'RUPS' => 'Rapat Umum Pemegang Saham, tempat pemegang saham mengambil keputusan perusahaan sesuai kewenangannya.',
        'SKMHT' => 'Surat Kuasa Membebankan Hak Tanggungan. Surat ini memberikan kuasa untuk membuat akta pembebanan hak tanggungan dan memiliki ketentuan waktu.',
        'APHT' => 'Akta Pemberian Hak Tanggungan, yaitu akta PPAT untuk membebankan hak tanggungan atas tanah. Pendaftaran hak tanggungan merupakan tahap berikutnya.',
        'APHB' => 'Akta Pembagian Hak Bersama, yaitu akta PPAT untuk pembagian hak atas tanah yang sebelumnya dimiliki bersama.',
        'PPJB' => 'Perjanjian Pengikatan Jual Beli. Perjanjian ini mengatur kesepakatan dan kewajiban sebelum jual beli dilaksanakan.',
        'AJB' => 'Akta Jual Beli, yaitu akta PPAT untuk perbuatan jual beli hak atas tanah atau hak milik atas satuan rumah susun.',
        'PBB' => 'Pajak Bumi dan Bangunan. Dokumen pajak tanah dan bangunan diperiksa sesuai kebutuhan pengurusan.',
        'BPHTB' => 'Bea Perolehan Hak atas Tanah dan Bangunan. Kewajiban ini diperiksa sesuai jenis perolehan hak dan ketentuan yang berlaku.',
        'SKPT' => 'Surat Keterangan Pendaftaran Tanah, yang memuat informasi pendaftaran tanah sesuai layanan dan keperluannya.',
        'HGB' => 'Hak Guna Bangunan. Jenis hak atas tanah ini memiliki jangka waktu dan ketentuan penggunaan tertentu.',
        'Pemilik manfaat' => 'Orang yang pada akhirnya memiliki, mengendalikan, atau menerima manfaat dari korporasi, sesuai kriteria peraturan.',
        'Waarmerking' => 'Pendaftaran surat di bawah tangan dalam buku khusus oleh notaris. Hal ini berbeda dari pengesahan tanda tangan.',
        'Legalisasi' => 'Untuk surat di bawah tangan, notaris mengesahkan tanda tangan dan menetapkan kepastian tanggal sesuai prosedur.',
        'Roya' => 'Pencoretan catatan hak tanggungan setelah dasar penghapusannya terpenuhi, melalui layanan pertanahan.',
        'Apostille' => 'Sertifikat yang mengesahkan asal tanda tangan atau cap pada dokumen publik untuk penggunaan sesuai Konvensi Apostille. Sertifikat ini tidak mengesahkan isi dokumen.',
        'Inbreng' => 'Pemasukan aset sebagai penyertaan modal. Untuk tanah, bentuk akta dan pendaftarannya mengikuti jenis perbuatan serta keadaan hak.',
    ];

    /** Seluruh istilah, diurutkan menurut abjad, untuk halaman daftar istilah. */
    public static function semua(): array
    {
        $terms = self::TERMS;
        uksort($terms, 'strcasecmp');

        return $terms;
    }

    public static function untuk($panduan): array
    {
        $visible = array_intersect_key($panduan->body, array_flip(['documents', 'stages', 'outputs', 'notes', 'faq']));
        $text = $panduan->judul.' '.$panduan->ringkasan.' '.$panduan->cakupan.' '.json_encode($visible, JSON_UNESCAPED_UNICODE);
        $result = [];
        foreach (self::TERMS as $term => $meaning) {
            if (! preg_match('/\b'.preg_quote($term, '/').'\b/iu', $text)) {
                continue;
            }
            if ($term === 'Legalisasi' && $panduan->kelompok === 'internasional') {
                $meaning = 'Dalam penggunaan dokumen antarnegara, legalisasi memeriksa asal tanda tangan atau cap melalui jalur instansi dan perwakilan yang berlaku. Jalurnya mengikuti negara tujuan dan jenis dokumen.';
            }
            $result[$term] = $meaning;
        }

        return $result;
    }
}
