<?php

declare(strict_types=1);

namespace App\Services\Imports\Contracts;

interface ClientTemplateGeneratorInterface
{
    /**
     * Génère un fichier modèle Excel (.xlsx) temporaire pour l'import de clients et retourne son chemin absolu.
     */
    public function generate(): string;
}
