<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Services\Imports\Contracts\ClientTemplateGeneratorInterface;

/**
 * Génère un fichier modèle Excel (.xlsx) contenant les en-têtes officiels pour les clients et une ligne d'exemple.
 */
final class OpenSpoutClientTemplateGenerator extends AbstractOpenSpoutTemplateGenerator implements ClientTemplateGeneratorInterface
{
    protected function tempFilePrefix(): string
    {
        return 'dealtoo_client_tpl_';
    }

    /**
     * {@inheritDoc}
     */
    protected function headers(): array
    {
        return [
            'nom',
            'nif',
            'email',
            'telephone',
            'adresse',
            'notes',
        ];
    }

    /**
     * {@inheritDoc}
     */
    protected function exampleRow(): array
    {
        return [
            'Supermarché Plateau Distribution SARL',
            'CI-ABJ-2026-B-10420',
            'comptabilite@plateau-distrib.ci',
            '+225 27 20 30 40 50',
            'Plateau, Avenue Chardy, Abidjan',
            'Paiement par virement à 30 jours',
        ];
    }
}
