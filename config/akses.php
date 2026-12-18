<?php

$viewer = ['laporan.view'];
$operator = [
    ...$viewer, 'karyawan.detail', 'kelola.view', 'data.create', 'data.update',
    'sot.import', 'karyawan.import',
];
$admin = [...$operator, 'data.delete', 'data.restore', 'kpi.publish', 'periode.manage', 'aktivitas.view', 'karyawan.replace', 'sot.replace'];

return [
    'Super Admin' => [...$admin, 'pengguna.manage'],
    'Admin' => $admin,
    'Operator' => $operator,
    'Viewer' => $viewer,
];
