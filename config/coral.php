<?php

return [

    /*
    | Administrador master, criado pelo AdminSeeder (php artisan db:seed).
    | Sem ADMIN_PASSWORD, o seeder gera uma senha aleatória e a mostra uma única vez.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrador'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
