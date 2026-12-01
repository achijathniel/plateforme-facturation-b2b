<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Services\Imports\Contracts\ClientSpreadsheetReaderInterface;

/**
 * Adaptateur OpenSpout pour lire les fichiers Excel (.xlsx) et CSV de clients B2B.
 */
final class OpenSpoutClientReader extends AbstractOpenSpoutSpreadsheetReader implements ClientSpreadsheetReaderInterface
{
    /**
     * Table d'alias FR / EN pour mapper les en-têtes utilisateur vers les champs canoniques clients.
     *
     * @var array<string, string>
     */
    private const HEADER_ALIASES = [
        'name' => 'name',
        'nom' => 'name',
        'client' => 'name',
        'nom_client' => 'name',
        'raison_sociale' => 'name',
        'entreprise' => 'name',
        'societe' => 'name',
        'company' => 'name',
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
        'mobile' => 'phone',
        'address' => 'address',
        'adresse' => 'address',
        'siege' => 'address',
        'localisation' => 'address',
        'ville' => 'address',
        'notes' => 'notes',
        'note' => 'notes',
        'remarques' => 'notes',
        'commentaires' => 'notes',
        'observations' => 'notes',
    ];

    /**
     * {@inheritDoc}
     */
    protected function headerAliases(): array
    {
        return self::HEADER_ALIASES;
    }
}
