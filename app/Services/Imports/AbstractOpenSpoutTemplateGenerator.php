<?php

declare(strict_types=1);

namespace App\Services\Imports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;

/**
 * Socle partagé OpenSpout pour la génération de modèles Excel (.xlsx) téléchargeables.
 */
abstract class AbstractOpenSpoutTemplateGenerator
{
    abstract protected function tempFilePrefix(): string;

    /**
     * @return array<int, string>
     */
    abstract protected function headers(): array;

    /**
     * @return array<int, string>
     */
    abstract protected function exampleRow(): array;

    /**
     * Génère un fichier modèle Excel (.xlsx) temporaire prêt à être téléchargé et retourne son chemin absolu.
     */
    public function generate(): string
    {
        $filePath = sys_get_temp_dir()
            .DIRECTORY_SEPARATOR
            .$this->tempFilePrefix()
            .bin2hex(random_bytes(16))
            .'.xlsx';

        $writer = new Writer;

        try {
            $writer->openToFile($filePath);
            $writer->addRow(Row::fromValues($this->headers()));
            $writer->addRow(Row::fromValues($this->exampleRow()));
            $writer->close();

            return $filePath;
        } catch (Throwable $exception) {
            try {
                $writer->close();
            } catch (Throwable) {
                // Ignore les erreurs secondaires de fermeture
            }

            if (file_exists($filePath)) {
                @unlink($filePath);
            }

            throw $exception;
        }
    }
}
