<?php

return [
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'unique' => ':attribute sudah digunakan.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'alpha_dash' => ':attribute hanya boleh berisi huruf, angka, strip, dan garis bawah.',
    'not_in' => ':attribute tidak diperbolehkan.',
    'different' => ':attribute harus berbeda dari :other.',
    'current_password' => 'Password saat ini salah.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berformat: :values.',
    'file' => ':attribute harus berupa berkas.',
    'dimensions' => 'Dimensi :attribute tidak valid.',
    'uploaded' => ':attribute gagal diunggah.',
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'min' => [
        'string' => ':attribute minimal :min karakter.',
    ],
    'max' => [
        'string' => ':attribute maksimal :max karakter.',
        'file' => ':attribute maksimal :max KB.',
    ],
    'password' => [
        'letters' => ':attribute harus mengandung minimal satu huruf.',
        'numbers' => ':attribute harus mengandung minimal satu angka.',
        'mixed' => ':attribute harus mengandung huruf besar dan kecil.',
        'symbols' => ':attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':attribute pernah bocor di internet. Gunakan password lain.',
    ],
    'attributes' => [
        'name' => 'Nama',
        'username' => 'Username',
        'email' => 'Email',
        'login' => 'Email atau username',
        'password' => 'Password',
        'password_confirmation' => 'Konfirmasi password',
        'current_password' => 'Password saat ini',
        'avatar' => 'Foto profil',
        'token' => 'Token',
    ],
];