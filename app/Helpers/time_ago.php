<?php
if (!function_exists('time_ago')) {
    function time_ago(?string $datetime): string
    {
        if (!$datetime) return '-';
        $time = strtotime($datetime);
        $diff = time() - $time;
        if ($diff < 60) {
            return 'Baru saja';
        } elseif ($diff < 3600) {
            return floor($diff / 60) . ' menit lalu';
        } elseif ($diff < 86400) {
            return floor($diff / 3600) . ' jam lalu';
        } elseif ($diff < 604800) {
            return floor($diff / 86400) . ' hari lalu';
        }
        return format_datetime($datetime);
    }
}
