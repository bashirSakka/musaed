<?php

// Who support came from, e.g. a donor or an organization
class Source
{
    private int $id;
    private string $name;

    public function getName(): string
    {
        return $this->name;
    }

    public function getId(): int
    {
        return $this->id;
    }
}
