<?php

namespace App\Modules\Requests\Application;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class StockerFichier
{
    private const DISK_PRIVATE = 'private';

    public function executer(UploadedFile $fichier): array
    {
        $image = $this->reencoderImage($fichier);
        $empreinte = hash('sha256', $image);
        $nomStockage = $this->genererNomStockage($fichier->getClientOriginalExtension());

        Storage::disk(self::DISK_PRIVATE)->put($nomStockage, $image);

        return [
            'type_mime' => $this->detecterTypeMimeReel($image),
            'taille' => strlen($image),
            'empreinte' => $empreinte,
            'nom_stockage' => $nomStockage,
        ];
    }

    private function reencoderImage(UploadedFile $fichier): string
    {
        $contenu = $fichier->get();
        $image = imagecreatefromstring($contenu);

        if ($image === false) {
            throw new \RuntimeException('Impossible de créer une image à partir du fichier.');
        }

        ob_start();
        $extension = strtolower($fichier->getClientOriginalExtension());

        match ($extension) {
            'jpg', 'jpeg' => imagejpeg($image, null, 90),
            'png' => imagepng($image, null, 9),
            'webp' => imagewebp($image, null, 90),
            default => throw new \RuntimeException('Format non supporté.'),
        };

        $resultat = ob_get_clean();
        imagedestroy($image);

        return $resultat;
    }

    private function detecterTypeMimeReel(string $contenu): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $typeMime = $finfo->buffer($contenu);

        if ($typeMime === false) {
            throw new \RuntimeException('Impossible de détecter le type MIME.');
        }

        return $typeMime;
    }

    private function genererNomStockage(string $extension): string
    {
        return Str::random(40) . '.' . $extension;
    }
}
