<?php

return [
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'email' => 'El campo :attribute debe ser un correo válido.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'different' => 'La nueva contraseña debe ser distinta de la actual.',
    'current_password' => 'La contraseña actual no es correcta.',
    'unique' => 'Ese :attribute ya existe.',
    'exists' => 'El :attribute seleccionado no es válido.',
    'in' => 'El :attribute seleccionado no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'boolean' => 'El campo :attribute debe ser verdadero o falso.',
    'regex' => 'El formato de :attribute no es válido.',
    'max' => ['string' => 'El campo :attribute no puede superar :max caracteres.', 'numeric' => 'El campo :attribute no puede ser mayor que :max.'],
    'min' => ['string' => 'El campo :attribute debe tener al menos :min caracteres.', 'numeric' => 'El campo :attribute debe ser al menos :min.'],
    'between' => ['numeric' => 'El campo :attribute debe estar entre :min y :max.'],
    'password' => [
        'letters' => 'La :attribute debe contener al menos una letra.',
        'mixed' => 'La :attribute debe contener mayúsculas y minúsculas.',
        'numbers' => 'La :attribute debe contener al menos un número.',
        'symbols' => 'La :attribute debe contener al menos un símbolo.',
        'uncompromised' => 'Esta :attribute aparece en filtraciones de datos; elige otra.',
    ],
    'attributes' => [
        'username' => 'usuario', 'password' => 'contraseña', 'current_password' => 'contraseña actual',
        'email' => 'correo electrónico', 'code' => 'código', 'recovery_code' => 'código de recuperación',
        'name' => 'nombre', 'department_id' => 'departamento', 'profile_id' => 'perfil', 'role' => 'rol',
    ],
];
