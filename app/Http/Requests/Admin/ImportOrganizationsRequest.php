<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\AbstractSpreadsheetImportRequest;

final class ImportOrganizationsRequest extends AbstractSpreadsheetImportRequest
{
    /**
     * Détermine si l'administrateur est autorisé à effectuer cet import.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }
}
