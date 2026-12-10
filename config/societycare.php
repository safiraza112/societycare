<?php

return [
    /*
    | Initial Super Admin created by Database\Seeders\EssentialSetupSeeder.
    | Change the password after the first login.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Society Secretary'),
        'email' => env('ADMIN_EMAIL', 'admin@societycare.test'),
        'password' => env('ADMIN_PASSWORD', 'ChangeMe@123'),
    ],
];
