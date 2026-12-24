<?php

namespace App\Support;

/**
 * Iconos de Material Symbols que usa el sistema. La fuente solo descarga estos:
 * para usar uno nuevo hay que añadirlo aquí (lo comprueba IconosTest).
 */
class Iconos
{
    public const LISTA = [
        'account_balance_wallet', 'add_circle', 'arrow_back', 'bar_chart', 'calendar_month', 'calendar_today', 'call',
        'check_circle', 'chevron_left', 'chevron_right', 'clinical_notes', 'close', 'content_paste', 'download', 'edit',
        'event_busy', 'event_upcoming', 'flutter_dash', 'group', 'healing', 'history', 'home', 'info', 'inventory_2',
        'local_hospital', 'logout', 'medical_services', 'menu', 'monitor_weight', 'payments', 'person', 'person_add',
        'pets', 'prescriptions', 'print', 'receipt_long', 'schedule', 'search', 'settings', 'sound_detection_dog_barking',
        'stethoscope', 'trending_down', 'trending_up', 'view_list', 'visibility', 'warning',
    ];

    public static function fuente(): string
    {
        $nombres = self::LISTA;
        sort($nombres); // Google Fonts exige orden alfabético

        return 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0..1,0&icon_names='
            .implode(',', $nombres).'&display=block';
    }

    public static function especie(?string $especie): string
    {
        $especie = mb_strtolower((string) $especie);

        return match (true) {
            str_contains($especie, 'perr'), str_contains($especie, 'can') => 'sound_detection_dog_barking',
            str_contains($especie, 'ave') => 'flutter_dash',
            default => 'pets',
        };
    }
}
