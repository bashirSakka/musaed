<?php

class Support
{
    private int $id;
    private string $name;
    private ?string $description;
    private ?string $unit; // what amounts are counted in
    private ?string $default_amount = null; // filled in when support of this type is recorded
    private ?string $stock = null; // how much is left, or null when it isn't counted (e.g. money)

    public function getStock(): ?float
    {
        return $this->stock === null ? null : (float) $this->stock;
    }

    // e.g. "50" or "12.5", or '' when there is none
    public function getDefaultAmount(): string
    {
        return $this->default_amount === null ? '' : rtrim(rtrim($this->default_amount, '0'), '.');
    }

    public function getUnit(): ?string
    {
        return $this->unit;
    }

    public function getDesc()
    {
        return $this->description;
    }
    public function getName(): string
    {
        return $this->name;
    }

    public function getId(): int
    {
        return $this->id;
    }
}