<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Validation côté serveur des entrées formulaires (Cours 5 — Sécurité & Expressions régulières).
 */
class Validator
{
    private array $errors = [];

    public static function cleanString(mixed $value): string
    {
        if (!is_string($value) && !is_numeric($value)) {
            return '';
        }
        return trim((string) $value);
    }

    public function partenaire(string $nom, string $ville, string $associe): self
    {
        return $this->required('nom', $nom, 'Nom du partenaire')->maxLength('nom', $nom, 180, 'Nom du partenaire')
            ->required('ville', $ville, 'Ville')->maxLength('ville', $ville, 100, 'Ville')
            ->maxLength('etablissement_associe', $associe, 180, 'Établissement associé');
    }

    public function required(string $field, string $value, string $label): self
    {
        if ($value === '') {
            $this->errors[$field] = sprintf('Le champ « %s » est obligatoire.', $label);
        }
        return $this;
    }

    public function maxLength(string $field, string $value, int $max, string $label): self
    {
        if ($value !== '' && mb_strlen($value, 'UTF-8') > $max) {
            $this->errors[$field] = sprintf('Le champ « %s » ne doit pas dépasser %d caractères.', $label, $max);
        }
        return $this;
    }

    public function minLength(string $field, string $value, int $min, string $label): self
    {
        if ($value !== '' && mb_strlen($value, 'UTF-8') < $min) {
            $this->errors[$field] = sprintf('Le champ « %s » doit comporter au moins %d caractères.', $label, $min);
        }
        return $this;
    }

    public function email(string $field, string $value, string $label = 'Adresse électronique'): self
    {
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] = sprintf('Le format du champ « %s » est invalide.', $label);
        }
        return $this;
    }

    public function loginFormat(string $field, string $value, string $label = 'Identifiant'): self
    {
        if ($value !== '' && !preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $value)) {
            $this->errors[$field] = sprintf(
                'Le champ « %s » doit contenir entre 3 et 40 caractères alphanumériques (lettres, chiffres, point, tiret ou tiret bas).',
                $label
            );
        }
        return $this;
    }

    public function positiveNumber(string $field, string $value, string $label): self
    {
        if ($value !== '' && (!is_numeric($value) || (float) $value < 0)) {
            $this->errors[$field] = sprintf('Le champ « %s » doit être un montant numérique positif.', $label);
        }
        return $this;
    }

    public function dateIso(string $field, string $value, string $label): self
    {
        if ($value !== '') {
            $dt = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $value) ? DateTime::createFromFormat('Y-m-d', $value) : false;
            if ($dt === false || $dt->format('Y-m-d') !== $value) {
                $this->errors[$field] = sprintf('Le champ « %s » doit être une date valide (AAAA-MM-JJ).', $label);
            }
        }
        return $this;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function isValid(): bool
    {
        return empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        return !empty($this->errors) ? (string) reset($this->errors) : '';
    }
}
