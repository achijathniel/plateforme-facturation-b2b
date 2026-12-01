<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Actions\Clients\ImportClientsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clients\ImportClientsRequest;
use App\Models\Client;
use App\Services\Imports\Contracts\ClientTemplateGeneratorInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PortalClientImportController extends Controller
{
    /**
     * Affiche l'interface d'importation Excel / CSV de clients pour le portail comptable.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Client::class);

        $user = $request->user();
        $user->loadMissing('organization');

        return Inertia::render('Portal/Clients/Import', [
            'organization' => [
                'id' => $user->organization?->id,
                'name' => $user->organization?->name ?? 'Mon Entreprise',
            ],
            'importReport' => session('import_report'),
        ]);
    }

    /**
     * Télécharge un modèle Excel (.xlsx) pré-formaté pour l'importation de clients.
     */
    public function downloadTemplate(Request $request, ClientTemplateGeneratorInterface $generator): BinaryFileResponse
    {
        Gate::authorize('create', Client::class);

        $filePath = $generator->generate();

        return response()
            ->download(
                $filePath,
                'modele-import-clients.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
            )
            ->deleteFileAfterSend(true);
    }

    /**
     * Traite le fichier envoyé et retourne le rapport d'importation détaillé.
     */
    public function store(ImportClientsRequest $request, ImportClientsAction $action): RedirectResponse
    {
        $result = $action->execute($request->user(), $request->uploadedFile(), $request->importMode());

        $redirect = redirect()
            ->route('portal.clients.import.create')
            ->with('import_report', $result->toArray());

        if ($result->aborted) {
            return $redirect->with(
                'error',
                'Importation annulée : veuillez corriger les erreurs signalées dans le rapport ci-dessous.'
            );
        }

        if ($result->createdCount > 0 && $result->errorCount === 0) {
            return $redirect->with(
                'success',
                "{$result->createdCount} client(s) importé(s) avec succès."
            );
        }

        if ($result->createdCount > 0) {
            return $redirect->with(
                'warning',
                "{$result->createdCount} client(s) importé(s), mais {$result->errorCount} ligne(s) ont été ignorées."
            );
        }

        return $redirect->with(
            'error',
            'Aucun client n\'a pu être importé. Vérifiez les motifs ci-dessous.'
        );
    }
}
