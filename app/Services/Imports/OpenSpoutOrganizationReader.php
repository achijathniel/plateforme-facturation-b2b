<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Services\Imports\Contracts\OrganizationSpreadsheetReaderInterface;

/**
 * Adaptateur OpenSpout pour lire les fichiers Excel (.xlsx) et CSV d'entreprises.
 */
final class OpenSpoutOrganizationReader extends AbstractOpenSpoutSpreadsheetReader implements OrganizationSpreadsheetReaderInterface
{
    /**
     * Table d'alias FR / EN pour mapper les en-têtes utilisateur vers les champs canoniques.
     *
     * @var array<string, string>
     */
    private const HEADER_ALIASES = [
        'name' => 'name',
        'nom' => 'name',
        'raison_sociale' => 'name',
        'entreprise' => 'name',
        'societe' => 'name',
        'tax_number' => 'tax_number',
        'nif' => 'tax_number',
        'rccm' => 'tax_number',
        'numero_fiscal' => 'tax_number',
        'compte_contribuable' => 'tax_number',
        'ncc' => 'tax_number',
        'email' => 'email',
        'e_mail' => 'email',
        'mail' => 'email',
        'adresse_email' => 'email',
        'courriel' => 'email',
        'phone' => 'phone',
        'telephone' => 'phone',
        'tel' => 'phone',
        'contact' => 'phone',
        'address' => 'address',
        'adresse' => 'address',
        'siege' => 'address',
        'localisation' => 'address',
        'is_active' => 'is_active',
        'actif' => 'is_active',
        'active' => 'is_active',
        'statut' => 'is_active',
        'status' => 'is_active',
    ];

    /**
     * {@inheritDoc}
     */
    protected function headerAliases(): array
    {
        return self::HEADER_ALIASES;
    }
}
