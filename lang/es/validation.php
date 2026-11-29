<?php

return [
    'required'  => 'El campo :attribute es obligatorio.',
    'email'     => 'El campo :attribute debe ser una dirección de correo válida.',
    'min'       => [
        'numeric' => 'El campo :attribute debe ser al menos :min.',
        'string'  => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'unique'    => 'El :attribute ya está en uso.',
    'string'    => 'El campo :attribute debe ser un texto.',
    'in'        => 'El :attribute seleccionado no es válido.',
    'date'      => 'El campo :attribute debe ser una fecha válida.',
    'after_or_equal'   => 'El campo :attribute debe ser una fecha igual o posterior a :date.',
    'current_password' => 'La contraseña no es correcta.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'numeric'   => 'El campo :attribute debe ser un número.',
    'integer'   => 'El campo :attribute debe ser un número entero.',
    'exists'    => 'El :attribute seleccionado no es válido.',
    'image'     => 'El campo :attribute debe ser una imagen.',
    'mimes'     => 'El campo :attribute debe ser un archivo de tipo: :values.',
    'max'       => [
        'file'   => 'El archivo :attribute no puede pesar más de :max kilobytes.',
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
    ],

    'attributes' => [
        'name'         => 'nombre',
        'email'        => 'correo electrónico',
        'password'     => 'contraseña',
        'phone'        => 'teléfono',
        'price'        => 'precio',
        'year'         => 'año',
        'mileage'      => 'kilometraje',
        'description'  => 'descripción',
        'address'      => 'dirección',
        'maker_id'     => 'marca',
        'model_id'     => 'modelo',
        'city_id'      => 'ciudad',
        'car_type_id'  => 'tipo de carrocería',
        'fuel_type_id' => 'combustible',

        // Reservas: entrega y devolución
        'customer_signature' => 'firma del cliente',
        'staff_signature'    => 'firma del agente',
        'start_mileage'      => 'kilometraje de entrega',
        'end_mileage'        => 'kilometraje de devolución',

        // Órdenes de taller
        'car_id'     => 'vehículo',
        'type'       => 'tipo',
        'odometer'   => 'kilometraje',
        'start_date' => 'fecha de inicio',
        'end_date'   => 'fecha de fin',
        'status'     => 'estado',
        'findings'   => 'hallazgos',
        'cost'       => 'coste',

        // Contraseñas
        'current_password' => 'contraseña actual',
    ],
];
