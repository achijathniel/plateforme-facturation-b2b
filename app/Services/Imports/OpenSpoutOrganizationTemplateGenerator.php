<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Services\Imports\Contracts\OrganizationTemplateGeneratorInterface;

/**
 * Génère un fichier modèle Excel (.xlsx) contenant les en-têtes officiels d'entreprises et une ligne d'exemple.
 */
final class OpenSpoutOrganizationTemplateGenerator extends AbstractOpenSpoutTemplateGenerator implements OrganizationTemplateGeneratorInterface
{
    protected function tempFilePrefix(): string
    {
        return 'dealtoo_org_tpl_';
    }

    /**
     * {@inheritDoc}
     */
    protected function headers(): array
    {
        return [
            'raison_sociale',
            'nif',
            'email',
            'telephone',
            'adresse',
            'actif',
        ];
    }

    /**
     * {@inheritDoc}
     */
    protected function exampleRow(): array
    {
        return [
            'Société Exemple Côte d\'Ivoire SA',
            'CI-ABJ-2026-B-00001',
            'facturation@exemple-ci.com',
            '+225 27 20 00 00 00',
            'Plateau, Rue du Commerce, Abidjan',
            'oui',
        ];
    }
}
