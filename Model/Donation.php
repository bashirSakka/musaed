<?php

// A gift received from a donor
class Donation
{
    public ?string $donor_name = null; // filled by queries that join the other tables
    public ?string $support_name = null;
    public ?string $support_unit = null;
    public ?string $beneficiary_name = null; // empty unless the gift is for one person
    public ?string $created_by_name = null;
    public ?string $updated_by_name = null; // who last changed, deleted or restored it
    private int $id;
    private int $source_id;
    private int $support_id;
    private float $amount;
    private string $date_received;
    private ?int $beneficiary_id;
    private ?string $notes;
    private ?int $created_by;
    private string $created_at;
    private ?int $updated_by;
    private ?string $updated_at;
    private ?string $deleted_at; // set when deleted; can be restored

    public function getId(): int
    {
        return $this->id;
    }

    public function getSourceId(): int
    {
        return $this->source_id;
    }

    public function getSupportId(): int
    {
        return $this->support_id;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getDateReceived(): string
    {
        return $this->date_received;
    }

    public function getBeneficiaryId(): ?int
    {
        return $this->beneficiary_id;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getCreatedAt(): string
    {
        return $this->created_at;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updated_at;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }
}
