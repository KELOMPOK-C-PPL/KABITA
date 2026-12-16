<?php

$selectedAttributeInvalid = 'Nilai :attribute yang dipilih tidak valid.';
$fileTypeInvalid = 'Isian :attribute harus berupa berkas berformat: :values.';
$invalidFormat = 'Format isian :attribute tidak valid.';
$missingWithValues = 'Isian :attribute tidak boleh diisi jika terdapat :values.';

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines (Bahasa Indonesia)
    |--------------------------------------------------------------------------
    */

    'accepted' => 'Isian :attribute harus diterima.',
    'accepted_if' => 'Isian :attribute harus diterima ketika :other bernilai :value.',
    'active_url' => 'Isian :attribute harus berupa URL yang valid.',
    'after' => 'Isian :attribute harus berupa tanggal setelah :date.',
    'after_or_equal' => 'Isian :attribute harus berupa tanggal setelah atau sama dengan :date.',
    'alpha' => 'Isian :attribute hanya boleh berisi huruf.',
    'alpha_dash' => 'Isian :attribute hanya boleh berisi huruf, angka, setrip, dan garis bawah.',
    'alpha_num' => 'Isian :attribute hanya boleh berisi huruf dan angka.',
    'any_of' => 'Isian :attribute tidak valid.',
    'array' => 'Isian :attribute harus berupa deret (array).',
    'ascii' => 'Isian :attribute hanya boleh berisi karakter alfanumerik dan simbol single-byte.',
    'before' => 'Isian :attribute harus berupa tanggal sebelum :date.',
    'before_or_equal' => 'Isian :attribute harus berupa tanggal sebelum atau sama dengan :date.',
    'between' => [
        'array' => 'Isian :attribute harus memiliki antara :min dan :max butir.',
        'file' => 'Isian :attribute harus berukuran antara :min dan :max kilobita.',
        'numeric' => 'Isian :attribute harus bernilai antara :min dan :max.',
        'string' => 'Isian :attribute harus memiliki panjang antara :min dan :max karakter.',
    ],
    'boolean' => 'Isian :attribute harus bernilai benar atau salah.',
    'can' => 'Isian :attribute berisi nilai yang tidak diizinkan.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'contains' => 'Isian :attribute tidak memiliki nilai yang dibutuhkan.',
    'current_password' => 'Kata sandi saat ini salah.',
    'date' => 'Isian :attribute harus berupa tanggal yang valid.',
    'date_equals' => 'Isian :attribute harus berupa tanggal yang sama dengan :date.',
    'date_format' => 'Isian :attribute harus sesuai dengan format :format.',
    'decimal' => 'Isian :attribute harus memiliki :decimal angka di belakang koma.',
    'declined' => 'Isian :attribute harus ditolak.',
    'declined_if' => 'Isian :attribute harus ditolak ketika :other bernilai :value.',
    'different' => 'Isian :attribute dan :other harus berbeda.',
    'digits' => 'Isian :attribute harus terdiri dari :digits angka.',
    'digits_between' => 'Isian :attribute harus terdiri dari :min sampai :max angka.',
    'dimensions' => 'Isian :attribute memiliki dimensi gambar yang tidak valid.',
    'distinct' => 'Isian :attribute memiliki nilai duplikat.',
    'doesnt_contain' => 'Isian :attribute tidak boleh berisi: :values.',
    'doesnt_end_with' => 'Isian :attribute tidak boleh diakhiri dengan: :values.',
    'doesnt_start_with' => 'Isian :attribute tidak boleh diawali dengan: :values.',
    'email' => 'Isian :attribute harus berupa alamat email yang valid.',
    'ends_with' => 'Isian :attribute harus diakhiri dengan salah satu dari: :values.',
    'enum' => $selectedAttributeInvalid,
    'exists' => 'Nilai :attribute yang dipilih tidak valid atau tidak ditemukan.',
    'extensions' => 'Isian :attribute harus memiliki ekstensi salah satu dari: :values.',
    'file' => 'Isian :attribute harus berupa berkas.',
    'filled' => 'Isian :attribute harus memiliki nilai.',
    'gt' => [
        'array' => 'Isian :attribute harus memiliki lebih dari :value butir.',
        'file' => 'Isian :attribute harus lebih besar dari :value kilobita.',
        'numeric' => 'Isian :attribute harus lebih besar dari :value.',
        'string' => 'Isian :attribute harus memiliki lebih dari :value karakter.',
    ],
    'gte' => [
        'array' => 'Isian :attribute harus memiliki :value butir atau lebih.',
        'file' => 'Isian :attribute harus lebih besar dari atau sama dengan :value kilobita.',
        'numeric' => 'Isian :attribute harus lebih besar dari atau sama dengan :value.',
        'string' => 'Isian :attribute harus memiliki :value karakter atau lebih.',
    ],
    'image' => 'Isian :attribute harus berupa gambar.',
    'in' => $selectedAttributeInvalid,
    'in_array' => 'Isian :attribute tidak terdapat dalam :other.',
    'integer' => 'Isian :attribute harus berupa bilangan bulat.',
    'ip' => 'Isian :attribute harus berupa alamat IP yang valid.',
    'ipv4' => 'Isian :attribute harus berupa alamat IPv4 yang valid.',
    'ipv6' => 'Isian :attribute harus berupa alamat IPv6 yang valid.',
    'json' => 'Isian :attribute harus berupa JSON yang valid.',
    'lowercase' => 'Isian :attribute harus menggunakan huruf kecil.',
    'lt' => [
        'array' => 'Isian :attribute harus memiliki kurang dari :value butir.',
        'file' => 'Isian :attribute harus lebih kecil dari :value kilobita.',
        'numeric' => 'Isian :attribute harus lebih kecil dari :value.',
        'string' => 'Isian :attribute harus memiliki kurang dari :value karakter.',
    ],
    'lte' => [
        'array' => 'Isian :attribute tidak boleh lebih dari :value butir.',
        'file' => 'Isian :attribute tidak boleh lebih dari :value kilobita.',
        'numeric' => 'Isian :attribute tidak boleh lebih besar dari :value.',
        'string' => 'Isian :attribute tidak boleh lebih dari :value karakter.',
    ],
    'mac_address' => 'Isian :attribute harus berupa alamat MAC yang valid.',
    'max' => [
        'array' => 'Isian :attribute tidak boleh memiliki lebih dari :max butir.',
        'file' => 'Isian :attribute tidak boleh lebih besar dari :max kilobita.',
        'numeric' => 'Isian :attribute tidak boleh lebih besar dari :max.',
        'string' => 'Isian :attribute tidak boleh lebih dari :max karakter.',
    ],
    'max_digits' => 'Isian :attribute tidak boleh memiliki lebih dari :max digit.',
    'mimes' => $fileTypeInvalid,
    'mimetypes' => $fileTypeInvalid,
    'min' => [
        'array' => 'Isian :attribute minimal harus memiliki :min butir.',
        'file' => 'Isian :attribute minimal harus berukuran :min kilobita.',
        'numeric' => 'Isian :attribute minimal harus bernilai :min.',
        'string' => 'Isian :attribute minimal harus terdiri dari :min karakter.',
    ],
    'min_digits' => 'Isian :attribute minimal harus memiliki :min digit.',
    'missing' => 'Isian :attribute tidak boleh diisi.',
    'missing_if' => 'Isian :attribute tidak boleh diisi jika :other adalah :value.',
    'missing_unless' => 'Isian :attribute tidak boleh diisi kecuali :other adalah :value.',
    'missing_with' => $missingWithValues,
    'missing_with_all' => $missingWithValues,
    'multiple_of' => 'Isian :attribute harus merupakan kelipatan dari :value.',
    'not_in' => $selectedAttributeInvalid,
    'not_regex' => $invalidFormat,
    'numeric' => 'Isian :attribute harus berupa angka.',
    'password' => [
        'letters' => 'Isian :attribute harus mengandung setidaknya satu huruf.',
        'mixed' => 'Isian :attribute harus mengandung setidaknya satu huruf besar dan satu huruf kecil.',
        'numbers' => 'Isian :attribute harus mengandung setidaknya satu angka.',
        'symbols' => 'Isian :attribute harus mengandung setidaknya satu simbol.',
        'uncompromised' => 'Isian :attribute yang diberikan telah muncul dalam kebocoran data. Silakan pilih :attribute yang berbeda.',
    ],
    'present' => 'Isian :attribute wajib ada.',
    'present_if' => 'Isian :attribute wajib ada jika :other adalah :value.',
    'present_unless' => 'Isian :attribute wajib ada kecuali jika :other adalah :value.',
    'present_with' => 'Isian :attribute wajib ada jika terdapat :values.',
    'present_with_all' => 'Isian :attribute wajib ada jika terdapat seluruh :values.',
    'prohibited' => 'Isian :attribute dilarang diisi.',
    'prohibited_if' => 'Isian :attribute dilarang diisi jika :other adalah :value.',
    'prohibited_unless' => 'Isian :attribute dilarang diisi kecuali :other bernilai salah satu dari :values.',
    'prohibits' => 'Isian :attribute melarang :other untuk ada.',
    'regex' => $invalidFormat,
    'required' => 'Isian :attribute wajib diisi.',
    'required_array_keys' => 'Isian :attribute harus memuat entri untuk: :values.',
    'required_if' => 'Isian :attribute wajib diisi ketika :other bernilai :value.',
    'required_if_accepted' => 'Isian :attribute wajib diisi jika :other disetujui.',
    'required_if_declined' => 'Isian :attribute wajib diisi jika :other ditolak.',
    'required_unless' => 'Isian :attribute wajib diisi kecuali :other bernilai :values.',
    'required_with' => 'Isian :attribute wajib diisi jika terdapat :values.',
    'required_with_all' => 'Isian :attribute wajib diisi jika terdapat seluruh :values.',
    'required_without' => 'Isian :attribute wajib diisi jika :values tidak ada.',
    'required_without_all' => 'Isian :attribute wajib diisi jika tidak ada satu pun dari :values yang ada.',
    'same' => 'Isian :attribute dan :other harus sama.',
    'size' => [
        'array' => 'Isian :attribute harus memuat :size butir.',
        'file' => 'Isian :attribute harus berukuran :size kilobita.',
        'numeric' => 'Isian :attribute harus bernilai :size.',
        'string' => 'Isian :attribute harus berukuran :size karakter.',
    ],
    'starts_with' => 'Isian :attribute harus diawali dengan salah satu dari: :values.',
    'string' => 'Isian :attribute harus berupa teks string.',
    'timezone' => 'Isian :attribute harus berupa zona waktu yang valid.',
    'unique' => ':attribute ini sudah terdaftar / sudah digunakan.',
    'uploaded' => 'Berkas :attribute gagal diunggah.',
    'uppercase' => 'Isian :attribute harus menggunakan huruf kapital.',
    'url' => 'Isian :attribute harus berupa format URL yang valid.',
    'ulid' => 'Isian :attribute harus berupa ULID yang valid.',
    'uuid' => 'Isian :attribute harus berupa UUID yang valid.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'name' => 'Nama Lengkap',
        'email' => 'Email',
        'password' => 'Password',
        'password_confirmation' => 'Konfirmasi Password',
        'judul' => 'Judul Laporan',
        'deskripsi' => 'Deskripsi',
        'isi' => 'Isi',
        'komentar' => 'Komentar',
        'kategori_id' => 'Kategori',
        'wilayah_id' => 'Wilayah',
        'lokasi' => 'Lokasi',
        'alamat' => 'Alamat',
        'foto' => 'Foto',
        'lampiran' => 'Lampiran',
        'role' => 'Peran',
        'status' => 'Status',
        'catatan' => 'Catatan',
        'latitude' => 'Latitude',
        'longitude' => 'Longitude',
    ],

];
