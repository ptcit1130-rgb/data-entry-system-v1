<?php

use App\Enums\UserRoleStatus;

$password = env('SEED_USER_PASSWORD', 'password');
$laoag    = 'Laoag Branch';
$villasis = 'Villasis Branch';

return [
    'SA' => [
        'role'     => UserRoleStatus::SA->value,
        'email'    => 'ptc.super.admin.ph@gmail.com',
        'name'     => 'PTC Super Admin',
        'password' => env('SUPER_ADMIN_PASSWORD', $password),
        'branch'   => null
    ],

    'admin' => [
        [
            'role'     => UserRoleStatus::Admin->value,
            'email'    => 'ptc.admin.laoag.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $laoag,
        ],
        [
            'role'     => UserRoleStatus::Admin->value,
            'email'    => 'ptc.admin.villasis.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $villasis
        ],
    ],

    'audit' => [
        [
            'role'     => UserRoleStatus::Audit->value,
            'email'    => 'ptc.audit.laoag.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $laoag
        ],
        [
            'role'     => UserRoleStatus::Audit->value,
            'email'    => 'ptc.audit.villasis.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $villasis
        ],
    ],

    'IC' => [
        [
            'role'     => UserRoleStatus::IC->value,
            'email'    => 'ptc.ic.laoag.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $laoag
        ],
        [
            'role'     => UserRoleStatus::IC->value,
            'email'    => 'ptc.ic.villasis.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $villasis
        ],
    ],

    'WH' => [
        [
            'role'     => UserRoleStatus::WH->value,
            'email'    => 'ptc.wh.laoag.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $laoag
        ],
        [
            'role'     => UserRoleStatus::WH->value,
            'email'    => 'ptc.wh.villasis.ph@gmail.com',
            'name'     => 'PTC Foodspheer Asia Corp.',
            'password' => $password,
            'branch'   => $villasis
        ],
    ],
];
