<?php

namespace App\Modules\Messaging\Infrastructure\Services;

use App\Modules\Messaging\Domain\AnonymiseurMessagesAuteur;
use App\Modules\Messaging\Infrastructure\Models\Message;

final class AnonymiseurMessagesAuteurEloquent implements AnonymiseurMessagesAuteur
{
    public function anonymiserPour(int $auteurId): void
    {
        Message::query()
            ->where('auteur_id', $auteurId)
            ->update(['texte' => '[Message supprimé]']);
    }
}
