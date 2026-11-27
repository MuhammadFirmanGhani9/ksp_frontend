<?php
// Data Referensi Master sesuai ERD
$ref_unit_kerja = ['Divisi Operasional', 'Divisi Keuangan', 'Divisi Produksi', 'Divisi Pemasaran', 'IT & Sistem'];
$ref_pekerjaan = ['Karyawan Tetap', 'Karyawan Kontrak', 'Staf Administrasi', 'Supervisor'];
$ref_status_perkawinan = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];
$ref_jenis_dokumen = ['KTP', 'Kartu Keluarga (KK)', 'Slip Gaji Terakhir', 'ID Card Karyawan'];
$ref_bank = ['Bank Nagari', 'BRI', 'BNI', 'Mandiri', 'BCA'];
$ref_jenis_simpanan = ['Simpanan Pokok', 'Simpanan Wajib', 'Simpanan Sukarela'];

// Dummy Tabel ANGGOTA
$dummy_anggota = [
    [
        'id_anggota' => 1,
        'no_anggota' => 'ANG-2026-0001',
        'nik' => '1371011205950002',
        'nama_lengkap' => 'Budi Santoso',
        'tempat_lahir' => 'Padang',
        'tanggal_lahir' => '1995-05-12',
        'jenis_kelamin' => 'L',
        'status_perkawinan' => 'Kawin',
        'alamat' => 'Jl. Khatib Sulaiman No. 45, Padang',
        'no_hp' => '081267891122',
        'email' => 'budi.santoso@email.com',
        'pekerjaan' => 'Staf Administrasi',
        'unit_kerja' => 'Divisi Keuangan',
        'nip_id_karyawan' => 'EMP-0891',
        'penghasilan_per_bulan' => 6500000,
        'status_keanggotaan' => 'Aktif',
        'tanggal_aktif' => '2026-01-15'
    ],
    [
        'id_anggota' => 2,
        'no_anggota' => 'ANG-2026-0002',
        'nik' => '1376025408980001',
        'nama_lengkap' => 'Siti Aminah',
        'tempat_lahir' => 'Payakumbuh',
        'tanggal_lahir' => '1998-08-14',
        'jenis_kelamin' => 'P',
        'status_perkawinan' => 'Belum Kawin',
        'alamat' => 'Jl. Sudirman No. 12, Padang',
        'no_hp' => '085274129900',
        'email' => 'siti.aminah@email.com',
        'pekerjaan' => 'Karyawan Tetap',
        'unit_kerja' => 'Divisi Operasional',
        'nip_id_karyawan' => 'EMP-0914',
        'penghasilan_per_bulan' => 5800000,
        'status_keanggotaan' => 'Aktif',
        'tanggal_aktif' => '2026-02-10'
    ],
    [
        'id_anggota' => 3,
        'no_anggota' => 'ANG-2026-0003',
        'nik' => '1371042011900005',
        'nama_lengkap' => 'Rizky Pratama',
        'tempat_lahir' => 'Bukittinggi',
        'tanggal_lahir' => '1990-11-20',
        'jenis_kelamin' => 'L',
        'status_perkawinan' => 'Kawin',
        'alamat' => 'Jl. Veteran No. 88, Padang',
        'no_hp' => '081363004455',
        'email' => 'rizky.pratama@email.com',
        'pekerjaan' => 'Supervisor',
        'unit_kerja' => 'Divisi Produksi',
        'nip_id_karyawan' => 'EMP-0422',
        'penghasilan_per_bulan' => 9200000,
        'status_keanggotaan' => 'Menunggu Verifikasi',
        'tanggal_aktif' => '2026-11-25'
    ]
];

// Dummy Permohonan Perubahan Data
$dummy_perubahan = [
    [
        'no_formulir' => 'UBH-202611-001',
        'no_anggota' => 'ANG-2026-0001',
        'nama_lengkap' => 'Budi Santoso',
        'tanggal_permohonan' => '2026-11-26',
        'status' => 'Menunggu Konfirmasi',
        'perubahan' => [
            ['nama_field' => 'no_hp', 'data_lama' => '081267890000', 'data_baru' => '081267891122'],
            ['nama_field' => 'alamat', 'data_lama' => 'Jl. Pemuda No. 10, Padang', 'data_baru' => 'Jl. Khatib Sulaiman No. 45, Padang']
        ]
    ]
];
?>