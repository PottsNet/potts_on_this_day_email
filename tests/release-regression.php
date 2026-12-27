<?php
declare(strict_types=1);

require getenv('RUNNER_TEMP') . '/webtrees-release/webtrees/vendor/autoload.php';
$module = require dirname(__DIR__) . '/module.php';

function same(mixed $actual, mixed $expected, string $message): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($message . ': ' . json_encode($actual));
    }
}

$time = new ReflectionMethod($module, 'sendTimeFromSettings');
same($time->invoke($module, ['send_time' => '23:59']), '23:59', 'Valid time retained');
same($time->invoke($module, ['send_time' => '24:00']), '06:00', 'Invalid time falls back');
same($time->invoke($module, []), '06:00', 'Default daily send time');

$normalise = new ReflectionMethod($module, 'normaliseSchedulerSettings');
$settings = $normalise->invoke($module, ['send_time' => 'invalid', 'timezone' => '', 'last_cron_attempt' => '']);
same($settings['send_time'], '06:00', 'Legacy invalid schedule normalised');
same(isset($settings['timezone']), false, 'Removed module timezone setting');

$now = new ReflectionProperty($module, 'scheduler_now');
$date = new ReflectionMethod($module, 'localDateKey');
$heading = new ReflectionMethod($module, 'localDateHeading');
foreach (['2026-01-01 06:00:00', '2026-06-01 06:00:00'] as $local) {
    $instant = new DateTimeImmutable($local, new DateTimeZone('Australia/Melbourne'));
    $now->setValue($module, $instant);
    same($date->invoke($module), $instant->format('Y-m-d'), 'Use local date, not UTC date');
    same($heading->invoke($module), $instant->format('j F'), 'Heading uses same local day');
    same($instant->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d') !== $date->invoke($module), true, 'Exercise timezone-boundary case');
}

echo "Scheduler time and date-boundary regression checks passed without sending mail\n";
