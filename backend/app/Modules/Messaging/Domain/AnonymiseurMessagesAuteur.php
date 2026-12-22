<?php

namespace App\Modules\Messaging\Domain;

interface AnonymiseurMessagesAuteur
{
    public function anonymiserPour(int $auteurId): void;
}
