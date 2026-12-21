<?php

class SupportRecord
{
    public ?string $support_name = null; // filled by queries that join the supports table
    public ?string $support_unit = null;
    public ?string $source_name = null; // empty when no source was chosen
    private int $id;
    private int $beneficiary_id;
    private int $support_id;
    private ?int $reason_id; // empty once the reason has been deleted
    private ?int $source_id;
    private ?float $amount;
    private string $date_given;
    private ?string $deleted_at; // set when deleted; can be restored

    public function getId(): int
    {
        return $this->id;
    }

    public function getBeneficiaryId(): int
    {
        return $this->beneficiary_id;
    }

    public function getSupportId(): int
    {
        return $this->support_id;
    }

    public function getReasonId(): ?int
    {
        return $this->reason_id;
    }

    public function getSourceId(): ?int
    {
        return $this->source_id;
    }

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function getDateGiven(): string
    {
        return $this->date_given;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }
}
