<?php

declare(strict_types=1);

namespace App\Actions\Clients;

use App\DTOs\Clients\ClientDTO;
use App\DTOs\Clients\ImportClientRowDTO;
use App\DTOs\Clients\ImportClientsResultDTO;
use App\Models\Client;
use App\Models\User;
use App\Repositories\Contracts\ClientRepositoryInterface;
use App\Services\Imports\Contracts\ClientSpreadsheetReaderInterface;
use App\Services\Imports\InvalidSpreadsheetException;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

final readonly class ImportClientsAction
{
    public const MAX_ROWS = 1000;

    private const REQUIRED_COLUMNS = ['name'];

    private const COLUMN_LABELS = [
        'name' => 'Nom / Raison sociale (nom / name)',
    ];

    private const FIELD_LABELS = [
        'name' => 'nom',
        'tax_number' => 'nif',
        'email' => 'email',
        'address' => 'adresse',
        'notes' => 'notes',
    ];

    public function __construct(
        private ClientSpreadsheetReaderInterface $reader,
        private ClientRepositoryInterface $repository,
    ) {}

    /**
     * Lit, valide et importe un fichier Excel/CSV de clients pour l'organisation de l'utilisateur.
     *
     * @throws AuthorizationException
     */
    public function execute(User $user, UploadedFile $file, string $mode = 'skip_errors'): ImportClientsResultDTO
    {
        if ($user->isAdmin() || $user->organization_id === null) {
            throw new AuthorizationException('Seul un utilisateur rattaché à une organisation peut importer des clients.');
        }

        Gate::forUser($user)->authorize('create', Client::class);

        $organizationId = (int) $user->organization_id;

        try {
            $parsed = $this->readAndValidateStructure($file, $mode);
        } catch (InvalidSpreadsheetException $exception) {
            return $this->abortedResult($mode, 0, [[
                'row' => 1,
                'name' => null,
                'messages' => [$exception->getMessage()],
            ]]);
        }

        if ($parsed instanceof ImportClientsResultDTO) {
            return $parsed;
        }

        $totalRows = count($parsed['rows']);

        try {
            return DB::transaction(function () use ($organizationId, $parsed, $totalRows, $mode): ImportClientsResultDTO {
                $analysis = $this->analyzeRows($organizationId, $parsed['rows']);
                $errorCount = count($analysis['errors']);

                if ($mode === 'strict' && $errorCount > 0) {
                    return $this->abortedResult($mode, $totalRows, $analysis['errors']);
                }

                return $this->persistValidRows($organizationId, $analysis['valid_rows'], $analysis['errors'], $totalRows, $mode);
            });
        } catch (UniqueConstraintViolationException) {
            return $this->abortedResult($mode, $totalRows, [[
                'row' => 1,
                'name' => null,
                'messages' => ['Un conflit d\'unicité concurrent est survenu pendant l\'import. Veuillez relancer l\'opération.'],
            ]]);
        }
    }

    /**
     * Lit le fichier et contrôle les limites de lignes, colonnes requises et présence de données.
     *
     * @return array{headers: array<int, string>, rows: array<int, array{row_number: int, data: array<string, mixed>}>}|ImportClientsResultDTO
     */
    private function readAndValidateStructure(UploadedFile $file, string $mode): array|ImportClientsResultDTO
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'xlsx');
        $parsed = $this->reader->read($file->getPathname(), $extension, self::MAX_ROWS);

        if ($parsed['exceeded_limit']) {
            return $this->abortedResult($mode, 0, [[
                'row' => self::MAX_ROWS + 2,
                'name' => null,
                'messages' => ['Le fichier dépasse la limite maximale de '.self::MAX_ROWS.' clients par import.'],
            ]]);
        }

        $missingColumns = array_diff(self::REQUIRED_COLUMNS, $parsed['headers']);
        if ($missingColumns !== []) {
            $labels = array_map(
                static fn (string $col): string => self::COLUMN_LABELS[$col] ?? $col,
                $missingColumns
            );

            return $this->abortedResult($mode, 0, [[
                'row' => 1,
                'name' => null,
                'messages' => ['Colonnes obligatoires manquantes dans l\'en-tête : '.implode(', ', $labels).'.'],
            ]]);
        }

        if ($parsed['rows'] === []) {
            return $this->abortedResult($mode, 0, [[
                'row' => 2,
                'name' => null,
                'messages' => ['Aucune ligne de client à importer n\'a été trouvée dans ce fichier.'],
            ]]);
        }

        return $parsed;
    }

    /**
     * Normalise, valide et déduplique chaque ligne face aux clients actifs de l'organisation et au fichier.
     *
     * @param  array<int, array{row_number: int, data: array<string, mixed>}>  $rawRows
     * @return array{
     *     valid_rows: array<int, ImportClientRowDTO>,
     *     errors: array<int, array{row: int, name: ?string, messages: array<int, string>}>
     * }
     */
    private function analyzeRows(int $organizationId, array $rawRows): array
    {
        $prepared = array_map(
            fn (array $entry): array => [
                'row_number' => $entry['row_number'],
                'normalized' => $this->normalizeRow($entry['data']),
            ],
            $rawRows
        );

        $candidateNames = [];
        foreach ($prepared as $item) {
            if (is_string($item['normalized']['name']) && $item['normalized']['name'] !== '') {
                $candidateNames[] = $item['normalized']['name'];
            }
        }

        $existingNames = $this->repository->findExistingNames($organizationId, $candidateNames);
        $seenNames = [];
        $validRows = [];
        $errors = [];

        foreach ($prepared as $item) {
            $rowNumber = $item['row_number'];
            $normalized = $item['normalized'];
            $rowErrors = $this->validateNormalizedRow($normalized);
            $rowErrors = [
                ...$rowErrors,
                ...$this->detectDuplicates($normalized, $rowNumber, $existingNames, $seenNames),
            ];

            if ($rowErrors !== []) {
                $errors[] = [
                    'row' => $rowNumber,
                    'name' => $normalized['name'],
                    'messages' => $rowErrors,
                ];

                continue;
            }

            $nameKey = mb_strtolower((string) $normalized['name']);
            $seenNames[$nameKey] = $rowNumber;

            $validRows[] = new ImportClientRowDTO(
                rowNumber: $rowNumber,
                name: (string) $normalized['name'],
                email: $normalized['email'],
                phone: $normalized['phone'],
                address: $normalized['address'],
                taxNumber: $normalized['tax_number'],
                notes: $normalized['notes'],
            );
        }

        return [
            'valid_rows' => $validRows,
            'errors' => $errors,
        ];
    }

    /**
     * Vérifie l'unicité de la raison sociale contre les clients actifs de l'organisation et les lignes déjà acceptées.
     *
     * @param  array<string, mixed>  $normalized
     * @param  array<string, true>  $existingNames
     * @param  array<string, int>  $seenNames
     * @return array<int, string>
     */
    private function detectDuplicates(
        array $normalized,
        int $rowNumber,
        array $existingNames,
        array $seenNames
    ): array {
        $messages = [];

        if (is_string($normalized['name']) && $normalized['name'] !== '') {
            $nameKey = mb_strtolower($normalized['name']);
            if (isset($existingNames[$nameKey])) {
                $messages[] = "Le client « {$normalized['name']} » existe déjà dans votre carnet d'adresses.";
            } elseif (isset($seenNames[$nameKey])) {
                $messages[] = "Le client « {$normalized['name']} » est en doublon dans le fichier (ligne {$seenNames[$nameKey]}).";
            }
        }

        return $messages;
    }

    /**
     * Persiste les lignes valides en base. Toute UniqueConstraintViolationException remonte
     * afin de déclencher le rollback complet de la transaction parente.
     *
     * @param  array<int, ImportClientRowDTO>  $validRows
     * @param  array<int, array{row: int, name: ?string, messages: array<int, string>}>  $errors
     */
    private function persistValidRows(
        int $organizationId,
        array $validRows,
        array $errors,
        int $totalRows,
        string $mode
    ): ImportClientsResultDTO {
        $createdCount = 0;
        $createdNames = [];

        if ($validRows !== []) {
            $clientDTOs = array_map(
                static fn (ImportClientRowDTO $row): ClientDTO => $row->toClientDTO(),
                $validRows
            );

            $createdCount = $this->repository->createMany($organizationId, $clientDTOs);

            $createdNames = array_map(
                static fn (ImportClientRowDTO $row): string => $row->name,
                $validRows
            );
        }

        $errorCount = count($errors);

        return new ImportClientsResultDTO(
            totalRows: $totalRows,
            createdCount: $createdCount,
            skippedCount: $errorCount,
            errorCount: $errorCount,
            mode: $mode,
            aborted: false,
            errors: $errors,
            createdNames: $createdNames,
        );
    }

    /**
     * @param  array<int, array{row: int, name: ?string, messages: array<int, string>}>  $errors
     */
    private function abortedResult(string $mode, int $totalRows, array $errors): ImportClientsResultDTO
    {
        return new ImportClientsResultDTO(
            totalRows: $totalRows,
            createdCount: 0,
            skippedCount: $totalRows,
            errorCount: count($errors),
            mode: $mode,
            aborted: true,
            errors: $errors,
            createdNames: [],
        );
    }

    /**
     * Nettoie et prépare les champs d'une ligne brute issue du tableur.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeRow(array $data): array
    {
        return [
            'name' => $this->cleanString($data['name'] ?? null),
            'tax_number' => $this->cleanString($data['tax_number'] ?? null),
            'email' => $this->cleanString($data['email'] ?? null),
            'phone' => $this->cleanString($data['phone'] ?? null),
            'address' => $this->cleanString($data['address'] ?? null),
            'notes' => $this->cleanString($data['notes'] ?? null),
        ];
    }

    /**
     * Valide les contraintes métier et de sécurité (CWE-1236) d'une ligne normalisée.
     *
     * @param  array<string, mixed>  $normalized
     * @return array<int, string>
     */
    private function validateNormalizedRow(array $normalized): array
    {
        $validator = Validator::make($normalized, [
            'name' => ['required', 'string', 'max:255'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{5,29}$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'name.required' => 'Le nom ou la raison sociale du client est obligatoire.',
            'name.max' => 'Le nom du client ne doit pas dépasser 255 caractères.',
            'tax_number.max' => 'Le numéro fiscal ne doit pas dépasser 50 caractères.',
            'email.email' => 'L\'adresse email est invalide.',
            'email.max' => 'L\'adresse email ne doit pas dépasser 255 caractères.',
            'phone.max' => 'Le téléphone ne doit pas dépasser 30 caractères.',
            'phone.regex' => 'Le format du numéro de téléphone est invalide.',
            'address.max' => 'L\'adresse ne doit pas dépasser 1000 caractères.',
            'notes.max' => 'Les notes ne doivent pas dépasser 2000 caractères.',
        ]);

        $messages = $validator->fails() ? $validator->errors()->all() : [];

        // Protection anti-injection de formule tableur (CWE-1236)
        foreach (self::FIELD_LABELS as $field => $label) {
            if (is_string($normalized[$field]) && preg_match('/^[=+\-@\t\r]/', $normalized[$field]) === 1) {
                $messages[] = "Le champ « {$label} » ne peut pas commencer par un caractère de formule (=, +, -, @).";
            }
        }

        return $messages;
    }

    private function cleanString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (! is_scalar($value)) {
            return null;
        }

        $str = (string) $value;
        if (! mb_check_encoding($str, 'UTF-8')) {
            $converted = mb_convert_encoding($str, 'UTF-8', 'Windows-1252,ISO-8859-1');
            $str = is_string($converted) ? $converted : mb_scrub($str, 'UTF-8');
        }

        $cleaned = preg_replace('/[\x00-\x1F\x7F]/u', '', $str);
        if ($cleaned === null) {
            $cleaned = preg_replace('/[\x00-\x1F\x7F]/', '', $str) ?? '';
        }

        $trimmed = trim($cleaned);

        return $trimmed === '' ? null : $trimmed;
    }
}
