<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;

class ServiceCatalogService
{
    /**
     * Get every service currently offered by the business.
     *
     * @return Collection<int, Service>
     */
    public function getAvailableServices(): Collection
    {
        return Service::query()
            ->orderBy('id')
            ->get(['id', 'name', 'description', 'price']);
    }

    /**
     * Build the structured catalog used as context for the assistant.
     *
     * @return list<array{id: int, nombre: string, descripcion: string, precio: string, moneda: string}>
     */
    public function getCatalogContext(): array
    {
        return $this->getAvailableServices()
            ->toBase()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'nombre' => $service->name,
                'descripcion' => $service->description,
                'precio' => $service->price,
                'moneda' => 'MXN',
            ])
            ->values()
            ->all();
    }
}
