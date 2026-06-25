<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Service de gestion des images de produits.
 *
 * Responsabilités : upload, validation, génération de nom unique, suppression
 * et résolution d'URL publique. Les images sont stockées dans
 * public/uploads/products/ (chemin résolu depuis %kernel.project_dir%).
 *
 * Types acceptés : JPEG, PNG, WebP, GIF — taille max : 5 Mo.
 * Redimensionnement disponible via resizeAndSaveImage() (extension GD requise).
 */
class ImageService
{
    private string $uploadDirectory;

    /**
     * @param string $projectDir Chemin absolu de la racine du projet (injecté via #[Autowire])
     */
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir
    ) {
        $this->uploadDirectory = $this->projectDir . '/public/uploads/products';

        // Crée le répertoire d'upload s'il n'existe pas encore
        if (!is_dir($this->uploadDirectory)) {
            mkdir($this->uploadDirectory, 0755, true);
        }
    }

    /**
     * Upload une image de produit et remplace optionnellement l'ancienne.
     *
     * Enchaîne : validation → création du répertoire → déplacement → vérification
     * → suppression de l'ancienne image (si fournie). Retourne le nom du fichier
     * généré, à persister dans l'entité Product.
     *
     * @param UploadedFile  $file        Le fichier uploadé par le formulaire
     * @param string|null   $oldFilename Nom de l'ancienne image à supprimer (null = aucune)
     * @return string Nom du fichier créé dans le répertoire d'upload
     * @throws \InvalidArgumentException Si le fichier ne respecte pas les contraintes
     * @throws \RuntimeException         Si l'upload ou la création de répertoire échoue
     */
    public function uploadProductImage(UploadedFile $file, ?string $oldFilename = null): string
    {
        // Étape 1 : valide le type MIME et la taille avant toute opération disque
        $this->validateImage($file);

        // Étape 2 : s'assure que le répertoire cible existe et est accessible en écriture
        if (!is_dir($this->uploadDirectory)) {
            if (!mkdir($this->uploadDirectory, 0755, true)) {
                throw new \RuntimeException('Impossible de créer le répertoire d\'upload: ' . $this->uploadDirectory);
            }
        }

        if (!is_writable($this->uploadDirectory)) {
            throw new \RuntimeException('Le répertoire d\'upload n\'est pas accessible en écriture: ' . $this->uploadDirectory);
        }

        // Étape 3 : génère un nom unique pour éviter les collisions
        $filename = $this->generateUniqueFilename($file);

        try {
            // Étape 4 : déplace le fichier temporaire vers le répertoire d'upload
            $file->move($this->uploadDirectory, $filename);
        } catch (\Exception $e) {
            throw new \RuntimeException('Erreur lors du déplacement du fichier: ' . $e->getMessage(), 0, $e);
        }

        // Étape 5 : vérifie que le fichier est bien présent sur le disque
        if (!file_exists($this->uploadDirectory . '/' . $filename)) {
            throw new \RuntimeException('Le fichier n\'a pas été créé correctement après l\'upload.');
        }

        // Étape 6 : supprime l'ancienne image si elle existait (best-effort, non bloquant)
        if ($oldFilename && file_exists($this->uploadDirectory . '/' . $oldFilename)) {
            try {
                unlink($this->uploadDirectory . '/' . $oldFilename);
            } catch (\Exception $e) {
                // Non-bloquant : un échec de suppression ne doit pas annuler l'upload
                error_log('Avertissement: Impossible de supprimer l\'ancienne image: ' . $e->getMessage());
            }
        }

        return $filename;
    }

    /**
     * Supprime une image de produit du disque.
     *
     * Retourne false si le fichier n'existe pas (idempotent).
     *
     * @param string $filename Nom du fichier à supprimer (sans chemin)
     * @return bool true si le fichier a été supprimé, false s'il était absent
     */
    public function deleteProductImage(string $filename): bool
    {
        $filepath = $this->uploadDirectory . '/' . $filename;

        if (file_exists($filepath)) {
            return unlink($filepath);
        }

        return false; // Fichier déjà absent — pas d'erreur
    }

    /**
     * Retourne l'URL publique d'une image de produit.
     *
     * Le chemin est relatif à la racine web (public/) et utilisable
     * directement dans les templates Twig via asset() ou en attribut src.
     *
     * @param string $filename Nom du fichier image
     * @return string URL publique (ex: '/uploads/products/product_abc123.jpg')
     */
    public function getImageUrl(string $filename): string
    {
        return '/uploads/products/' . $filename;
    }

    /**
     * Valide le type MIME et la taille d'un fichier image uploadé.
     *
     * @param UploadedFile $file Le fichier à valider
     * @throws \InvalidArgumentException Si le type MIME n'est pas autorisé ou si la taille dépasse 5 Mo
     */
    private function validateImage(UploadedFile $file): void
    {
        // Types MIME autorisés — correspond aux formats supportés par l'extension GD
        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (!in_array($file->getMimeType(), $allowedMimeTypes)) {
            throw new \InvalidArgumentException('Le fichier doit être une image (JPEG, PNG, WebP ou GIF)');
        }

        // Limite à 5 Mo pour éviter la saturation du disque et les timeouts
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('L\'image ne doit pas dépasser 5MB');
        }
    }

    /**
     * Génère un nom de fichier unique pour éviter les collisions en upload concurrent.
     *
     * Format : product_<uniqid>.<extension> — ex: product_64f3a1b2c8d4e.jpg
     * L'extension est devinée depuis le MIME type, avec 'jpg' comme fallback.
     *
     * @param UploadedFile $file Le fichier dont on veut deviner l'extension
     * @return string Nom de fichier unique
     */
    private function generateUniqueFilename(UploadedFile $file): string
    {
        $extension = $file->guessExtension() ?? 'jpg';
        return uniqid('product_', true) . '.' . $extension;
    }

    /**
     * Redimensionne une image GD et la sauvegarde à la destination indiquée.
     *
     * Pipeline : lecture des métadonnées → calcul des dimensions → création des
     * ressources GD → gestion de la transparence PNG → rééchantillonnage → sauvegarde
     * → libération mémoire.
     *
     * @param UploadedFile $file        Fichier source uploadé
     * @param string       $destination Chemin absolu de destination
     * @param int          $maxWidth    Largeur maximale cible
     * @param int          $maxHeight   Hauteur maximale cible
     * @throws \RuntimeException Si les métadonnées sont illisibles ou si GD échoue
     */
    private function resizeAndSaveImage(UploadedFile $file, string $destination, int $maxWidth, int $maxHeight): void
    {
        // Lit les dimensions et le type MIME réels depuis le fichier
        $imageInfo = getimagesize($file->getPathname());

        if (!$imageInfo) {
            throw new \RuntimeException('Impossible de lire l\'image');
        }

        [$width, $height] = $imageInfo;
        $mimeType = $imageInfo['mime'];

        // Calcule les nouvelles dimensions en respectant le ratio d'aspect
        $newDimensions    = $this->calculateDimensions($width, $height, $maxWidth, $maxHeight);
        $sourceImage      = $this->createImageFromMimeType($file->getPathname(), $mimeType);
        $destinationImage = imagecreatetruecolor($newDimensions['width'], $newDimensions['height']);

        // Préserve le canal alpha pour les PNG (fond transparent)
        if ($mimeType === 'image/png') {
            imagealphablending($destinationImage, false);
            imagesavealpha($destinationImage, true);
            $transparent = imagecolorallocatealpha($destinationImage, 255, 255, 255, 127);
            imagefilledrectangle($destinationImage, 0, 0, $newDimensions['width'], $newDimensions['height'], $transparent);
        }

        // Rééchantillonnage bilinéaire (meilleure qualité que imagecopyresized)
        imagecopyresampled(
            $destinationImage, $sourceImage,
            0, 0, 0, 0,
            $newDimensions['width'], $newDimensions['height'],
            $width, $height
        );

        $this->saveImage($destinationImage, $destination, $mimeType);

        // Libère les ressources GD pour éviter les fuites mémoire
        imagedestroy($sourceImage);
        imagedestroy($destinationImage);
    }

    /**
     * Calcule les nouvelles dimensions en conservant le ratio d'aspect.
     *
     * Si l'image est plus petite que les dimensions max, elle n'est pas agrandie
     * (ratio > 1 → on conserve les dimensions originales).
     *
     * @param int $width     Largeur originale
     * @param int $height    Hauteur originale
     * @param int $maxWidth  Largeur maximale autorisée
     * @param int $maxHeight Hauteur maximale autorisée
     * @return array{width: int, height: int}
     */
    private function calculateDimensions(int $width, int $height, int $maxWidth, int $maxHeight): array
    {
        // Facteur de réduction minimal pour tenir dans les deux dimensions
        $ratio = min($maxWidth / $width, $maxHeight / $height);

        // Ne pas agrandir les images plus petites que les dimensions cibles
        if ($ratio > 1) {
            return ['width' => $width, 'height' => $height];
        }

        return [
            'width'  => (int) ($width * $ratio),
            'height' => (int) ($height * $ratio),
        ];
    }

    /**
     * Crée une ressource image GD depuis un fichier selon son type MIME.
     *
     * @param string $filepath Chemin absolu du fichier image
     * @param string $mimeType Type MIME (ex: 'image/jpeg')
     * @return \GdImage Ressource GD créée
     * @throws \RuntimeException Si l'extension GD est absente ou le type non supporté
     */
    private function createImageFromMimeType(string $filepath, string $mimeType)
    {
        // GD est requis — vérification explicite pour un message d'erreur clair
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('L\'extension GD n\'est pas disponible. Veuillez l\'activer dans php.ini.');
        }

        return match ($mimeType) {
            'image/jpeg' => imagecreatefromjpeg($filepath),
            'image/png'  => imagecreatefrompng($filepath),
            'image/webp' => imagecreatefromwebp($filepath),
            'image/gif'  => imagecreatefromgif($filepath),
            default      => throw new \RuntimeException('Type d\'image non supporté'),
        };
    }

    /**
     * Sauvegarde une ressource GD vers un fichier selon le type MIME.
     *
     * Qualités utilisées : JPEG/WebP à 85 (bon ratio qualité/taille),
     * PNG niveau 9 (compression maximale, sans perte).
     *
     * @param \GdImage $image    Ressource GD à sauvegarder
     * @param string   $filepath Chemin absolu de destination
     * @param string   $mimeType Type MIME pour choisir la fonction d'encodage
     * @throws \RuntimeException Si GD est absent ou le type non supporté
     */
    private function saveImage($image, string $filepath, string $mimeType): void
    {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('L\'extension GD n\'est pas disponible. Veuillez l\'activer dans php.ini.');
        }

        match ($mimeType) {
            'image/jpeg' => imagejpeg($image, $filepath, 85),  // Qualité 85% — bon compromis
            'image/png'  => imagepng($image, $filepath, 9),    // Compression max (sans perte)
            'image/webp' => imagewebp($image, $filepath, 85),  // Qualité 85%
            'image/gif'  => imagegif($image, $filepath),        // GIF : pas de paramètre qualité
            default      => throw new \RuntimeException('Type d\'image non supporté'),
        };
    }
}
