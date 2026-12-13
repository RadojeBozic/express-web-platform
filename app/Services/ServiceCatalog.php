<?php

namespace App\Services;

class ServiceCatalog
{
    public static function revision(): string
    {
        return hash('sha256', json_encode(config('service_catalog'), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public static function all(): array
    {
        return config('service_catalog.services');
    }

    public static function get(string $code): ?array
    {
        return self::all()[$code] ?? null;
    }

    public static function response(): array
    {
        return [
            'version' => 2, 'currency' => 'RSD', 'revision' => self::revision(),
            'domain_hosting_estimate_minor' => config('service_catalog.domain_hosting_estimate_minor'),
            'max_total_minor' => config('service_catalog.max_total_minor'),
            'services' => array_values(self::all()),
        ];
    }
}
