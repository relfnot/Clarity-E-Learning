<?php

declare(strict_types=1);

return [
    'xp_rules' => [
        'assignment_on_time' => 30,
        'assignment_late' => 10,
        'quiz_complete' => 50,
        'attendance_hadir' => 15,
    ],
    'levels' => [
        ['level' => 1, 'title' => 'Pemula', 'min_xp' => 0],
        ['level' => 2, 'title' => 'Penjelajah', 'min_xp' => 100],
        ['level' => 3, 'title' => 'Pembelajar Aktif', 'min_xp' => 250],
        ['level' => 4, 'title' => 'Cendekia', 'min_xp' => 500],
        ['level' => 5, 'title' => 'Pelopor Kelas', 'min_xp' => 900],
        ['level' => 6, 'title' => 'Master Clarity', 'min_xp' => 1500],
    ],
];
