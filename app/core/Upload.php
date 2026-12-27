<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Téléversement sécurisé de pièces jointes (vérification taille, extension, type MIME et nom aléatoire).
 */
class Upload
{
    private const ALLOWED_DOCUMENTS = [
        'pdf' => ['application/pdf'],
        'txt' => ['text/plain'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
    ];

    public static function dossierPrive(): string
    {
        // Le dossier est extérieur à l’alias Apache de l’application.
        return dirname(TDW_ROOT) . '/' . basename(TDW_ROOT) . '-pieces';
    }

    public static function storeDocument(array $file): array
    {
        return self::store($file, 'prive', self::ALLOWED_DOCUMENTS);
    }

    public static function media(string $field, bool $video = false): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $formats = $video ? ['mp4' => ['video/mp4']] : [
            'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'webp' => ['image/webp']
        ];
        return self::store($file, 'uploads/medias', $formats)['chemin'];
    }

    private static function store(array $file, string $targetDir, array $formats): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Paramètres de fichier téléversé invalides.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Échec lors du transfert du fichier vers le serveur.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > Config::UPLOAD_MAX_BYTES) {
            throw new RuntimeException('La taille du fichier dépasse la limite autorisée (5 Mo maximum).');
        }

        $originalName = basename((string) ($file['name'] ?? 'document'));
        $ext = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));

        if (!isset($formats[$ext])) {
            throw new RuntimeException('Format de fichier non autorisé.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($file['tmp_name']);
        if (!in_array($detectedMime, $formats[$ext], true)) {
            throw new RuntimeException('Le contenu réel du fichier ne correspond pas à son extension.');
        }

        if (mb_strlen($originalName) > 180) throw new RuntimeException('Nom de fichier trop long.');
        $absoluteDir = $targetDir === 'prive' ? self::dossierPrive() : TDW_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetDir);
        if (!is_dir($absoluteDir)) {
            mkdir($absoluteDir, 0755, true);
        }

        $storedName = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = $absoluteDir . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Impossible d\'enregistrer le fichier téléversé.');
        }

        return [
            'nom_original' => $originalName,
            'nom_stocke' => $storedName,
            'chemin' => rtrim($targetDir, '/') . '/' . $storedName,
            'mime_type' => $detectedMime,
            'taille_octets' => $size,
        ];
    }
}
