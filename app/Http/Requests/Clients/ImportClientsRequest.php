<?php

declare(strict_types=1);

namespace App\Http\Requests\Clients;

use App\Http\Requests\AbstractSpreadsheetImportRequest;
use App\Models\Client;

final class ImportClientsRequest extends AbstractSpreadsheetImportRequest
{
    /**
     * Détermine si l'utilisateur (Directeur ou Comptable) est autorisé à importer des clients.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Client::class) ?? false;
    }
}
