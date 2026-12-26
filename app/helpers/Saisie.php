<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class Saisie
{
    public static function texte(string $cle, int $max, bool $obligatoire = true): string
    {
        $valeur = $_POST[$cle] ?? '';
        if (!is_string($valeur) || mb_strlen($valeur) > $max || ($obligatoire && trim($valeur) === '')) {
            throw new InvalidArgumentException('Champ absent ou incorrect — ' . str_replace('_', ' ', $cle));
        }
        return trim($valeur);
    }

    public static function entier(string $cle, int $min, int $max): int
    {
        $valeur = filter_var($_POST[$cle] ?? null, FILTER_VALIDATE_INT);
        if ($valeur === false || $valeur < $min || $valeur > $max) {
            throw new InvalidArgumentException('Nombre incorrect — ' . str_replace('_', ' ', $cle));
        }
        return $valeur;
    }

    public static function email(string $cle): string
    {
        $email = strtolower(self::texte($cle, 150));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Adresse électronique incorrecte.');
        }
        return $email;
    }

    public static function verifierMotDePasse(): void
    {
        $actuel = (new UtilisateurModel())->trouverParId(Auth::id());
        $secret = $_POST['actuel'] ?? '';
        if (!is_string($secret) || !password_verify($secret, $actuel['mot_de_passe'])) {
            throw new InvalidArgumentException('Mot de passe actuel incorrect.');
        }
    }
}
