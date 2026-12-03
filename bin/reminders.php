<?php

declare(strict_types=1);

use App\Core\Env;
use App\Services\ReminderService;

$rootPath = dirname(__DIR__);
require_once $rootPath . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

Env::load($rootPath);

$result = (new ReminderService())->dispatchDueReminders();
echo sprintf(
    "[reminders] Terkirim: %d notifikasi (j3=%d, h1=%d, h3=%d)\n",
    $result['sent'],
    $result['by_window']['j3'],
    $result['by_window']['h1'],
    $result['by_window']['h3']
);
