<?php

// Who support came from, e.g. a donor or an organization
class Source
{
    public ?int $donations = null; // filled by getDonors(): number of donations and the latest date
    public ?string $last_donation = null;
    private int $id;
    private string $name;
    private ?string $phone = null;
    private ?string $notes = null;

    public function getName(): string
    {
        return $this->name;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }
}
