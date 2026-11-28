<?php

/**
 * Harness replacement for \CUser: the authorized user of the demo session. In a
 * Bitrix installation the same object is restored from the CMS session.
 */
class CUser
{
    private int $id;
    private string $login;

    public function __construct(?array $userData = null)
    {
        $this->id = (int)($userData['ID'] ?? 0);
        $this->login = (string)($userData['LOGIN'] ?? '');
    }

    public function isAuthorized(): bool
    {
        return $this->id > 0;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getLogin(): string
    {
        return $this->login;
    }
}
