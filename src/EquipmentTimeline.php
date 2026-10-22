<?php

namespace Glider;

class EquipmentTimeline
{
    private const DATE_FIELDS = [
        'purchase_date' => ['label' => 'timeline.purchase', 'type' => 'purchase'],
        'last_inspection_date' => ['label' => 'timeline.inspection', 'type' => 'inspection'],
        'next_inspection_date' => ['label' => 'timeline.inspection_planned', 'type' => 'inspection-planned'],
        'manufacturer_check_date' => ['label' => 'timeline.manufacturer', 'type' => 'manufacturer'],
        'retired_at' => ['label' => 'timeline.retired', 'type' => 'retired'],
    ];
    // Label older records store for plain inspections; shown in the active language instead.
    private const LEGACY_HISTORY_LABEL = 'Prüfung';

    public static function entries(array $equipment, array $documents = []): array
    {
        $entries = [];
        foreach (self::DATE_FIELDS as $field => $definition) {
            $date = self::validDate($equipment[$field] ?? '');
            if ($date === null) {
                continue;
            }
            $entries[] = [
                'date' => $date,
                'label' => I18n::t($definition['label']),
                'type' => $definition['type'],
                'historical' => false,
            ];
        }

        $history = is_array($equipment['inspection_history'] ?? null) ? $equipment['inspection_history'] : [];
        foreach ($documents as $document) {
            if ((int) ($document['equipment_id'] ?? 0) !== (int) ($equipment['id'] ?? 0)) {
                continue;
            }
            $date = self::validDate($document['inspection_date'] ?? '');
            if ($date !== null) {
                $history[] = ['date' => $date, 'label' => ''];
            }
        }

        $seenHistory = [];
        foreach ($history as $inspection) {
            $date = self::validDate($inspection['date'] ?? $inspection['inspection_date'] ?? '');
            if ($date === null) {
                continue;
            }
            $label = trim((string) ($inspection['label'] ?? ''));
            $label = $label === self::LEGACY_HISTORY_LABEL ? '' : $label;
            $key = $date . '|' . $label;
            if (isset($seenHistory[$key])) {
                continue;
            }
            $seenHistory[$key] = true;
            $entries[] = [
                'date' => $date,
                'label' => $label !== '' ? $label : I18n::t('timeline.inspection_history'),
                'type' => 'inspection-history',
                'historical' => true,
            ];
        }

        usort($entries, static fn (array $left, array $right): int => strcmp($right['date'], $left['date']));
        return $entries;
    }

    public static function validDate(mixed $value): ?string
    {
        $date = trim((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : null;
    }

    public static function ageAtDate(string $purchaseDate, string $eventDate): ?int
    {
        $purchaseDate = self::validDate($purchaseDate);
        $eventDate = self::validDate($eventDate);
        if ($purchaseDate === null || $eventDate === null || $eventDate <= $purchaseDate) {
            return null;
        }

        $purchase = new \DateTimeImmutable($purchaseDate);
        $event = new \DateTimeImmutable($eventDate);
        $age = (int) $purchase->diff($event)->y;
        return $event->format('Y') > $purchase->format('Y') ? $age : null;
    }
}