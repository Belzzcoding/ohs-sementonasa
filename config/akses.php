<?php

$viewer = ['laporan.view', 'kpi.export', 'sot.export'];
$operator = [
    ...$viewer, 'karyawan.detail', 'karyawan.export', 'kelola.view', 'data.create', 'data.update',
    'sot.import', 'karyawan.import',
];
$admin = [...$operator, 'data.delete', 'data.restore', 'kpi.publish', 'periode.manage', 'aktivitas.view', 'aktivitas.export', 'karyawan.replace', 'sot.replace'];

return [
    'Super Admin' => [...$admin, 'pengguna.manage'],
    'Admin' => $admin,
    'Operator' => $operator,
    'Viewer' => $viewer,
];
