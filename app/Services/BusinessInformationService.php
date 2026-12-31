<?php

namespace App\Services;

use App\Models\BusinessInformation;

class BusinessInformationService
{
    /**
     * Build the general business information used as context for the assistant.
     *
     * @return list<array{tema: string, informacion: string}>
     */
    public function getBusinessContext(): array
    {
        return BusinessInformation::query()
            ->orderBy('id')
            ->get(['id', 'topic', 'content'])
            ->toBase()
            ->map(fn (BusinessInformation $information): array => [
                'tema' => $information->topic,
                'informacion' => $information->content,
            ])
            ->values()
            ->all();
    }
}
