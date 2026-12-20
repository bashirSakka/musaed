<?php

class Support
{
    private int $id;
    private string $name;
    private ?string $description;
    private ?string $unit; // what amounts are counted in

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