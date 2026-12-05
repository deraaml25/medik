<?php

return [
    'min' => [
        'string' => ':Attribute minimal harus :min karakter.',
    ],
    'password' => [
        'letters' => ':Attribute harus mengandung minimal satu huruf.',
        'mixed' => ':Attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers' => ':Attribute harus mengandung minimal satu angka.',
        'symbols' => ':Attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':Attribute yang diberikan pernah muncul dalam kebocoran data. Silakan pilih :attribute lain.',
    ],
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'required' => ':Attribute wajib diisi.',
    'email' => ':Attribute harus berupa alamat email yang valid.',
    'unique' => ':Attribute sudah terdaftar.',
    'accepted' => ':Attribute harus disetujui.',

    'attributes' => [
        'name' => 'nama lengkap',
        'email' => 'email',
        'password' => 'kata sandi',
        'persetujuan' => 'persetujuan',
    ],
];
