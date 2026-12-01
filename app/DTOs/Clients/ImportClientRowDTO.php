<?php

declare(strict_types=1);

namespace App\DTOs\Clients;

/**
 * Data Transfer Object immuable représentant une ligne de client validée issue d'un fichier Excel/CSV.
 */
final readonly class ImportClientRowDTO
{
    public function __construct(
        public int $rowNumber,
        public string $name,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $address = null,
        public ?string $taxNumber = null,
        public ?string $notes = null,
    ) {}

    /**
     * Convertit la ligne validée en DTO de persistance client.
     */
    public function toClientDTO(): ClientDTO
    {
        return new ClientDTO(
            name: $this->name,
            email: $this->email,
            phone: $this->phone,
            address: $this->address,
            taxNumber: $this->taxNumber,
            notes: $this->notes,
        );
    }
}
