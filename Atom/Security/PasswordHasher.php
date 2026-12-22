<?php

declare(strict_types=1);

namespace Atom\Security;

use Atom\Atom;

/**
 * PasswordHasher
 * 
 * Szyfrowanie haseł przy użyciu kombinacji algorytmów Argon2id oraz BCrypt
 * z konfiguracją liczby powtórzeń (domyślnie: x5 dla Argon2id, x2 dla BCrypt).
 */
final class PasswordHasher
{
    /**
     * Generuje silny hash dla podanego hasła przy użyciu pipeline'u Argon2id + BCrypt.
     */
    public static function make(string $password): string
    {
        $config = Atom::$app->config->get('auth')['hashing'] ?? [
            'argon_repeats' => 5,
            'bcrypt_repeats' => 2,
        ];

        $argonRepeats = max(1, (int)($config['argon_repeats'] ?? 5));
        $bcryptRepeats = max(1, (int)($config['bcrypt_repeats'] ?? 2));

        $intermediate = self::deriveIntermediateKey($password, $argonRepeats, $bcryptRepeats);

        return password_hash($intermediate, PASSWORD_ARGON2ID);
    }

    /**
     * Weryfikuje hasło z podanym hashem.
     */
    public static function verify(string $password, string $hashedPassword): bool
    {
        $config = Atom::$app->config->get('auth')['hashing'] ?? [
            'argon_repeats' => 5,
            'bcrypt_repeats' => 2,
        ];

        $argonRepeats = max(1, (int)($config['argon_repeats'] ?? 5));
        $bcryptRepeats = max(1, (int)($config['bcrypt_repeats'] ?? 2));

        $intermediate = self::deriveIntermediateKey($password, $argonRepeats, $bcryptRepeats);

        // 1. Sprawdzenie z przetworzonym kluczem intermediate
        if (password_verify($intermediate, $hashedPassword)) {
            return true;
        }

        // 2. Fallback na zwykłe password_verify (stare / standardowe hasła)
        return password_verify($password, $hashedPassword);
    }

    /**
     * Przetwarza wejściowe hasło przez określoną liczbę powtórzeń Argon2id oraz BCrypt.
     */
    private static function deriveIntermediateKey(string $password, int $argonRepeats, int $bcryptRepeats): string
    {
        $current = $password;

        // Wielokrotne powtórzenie (x N) algorytmu Argon2id
        for ($i = 0; $i < $argonRepeats; $i++) {
            if (function_exists('sodium_crypto_pwhash')) {
                $salt = substr(hash('sha256', 'timonix_argon_' . $i, true), 0, SODIUM_CRYPTO_PWHASH_SALTBYTES);
                $current = sodium_crypto_pwhash(
                    32,
                    $current,
                    $salt,
                    SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
                    SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE,
                    SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13
                );
            } else {
                $current = hash_pbkdf2('sha512', $current, 'timonix_argon_' . $i, 1000, 64, true);
            }
        }

        // Wielokrotne powtórzenie (x N) algorytmu BCrypt
        for ($j = 0; $j < $bcryptRepeats; $j++) {
            $salt = '$2y$04$' . substr(md5('timonix_bcrypt_' . $j), 0, 22);
            $current = crypt($current, $salt);
        }

        return hash('sha256', $current);
    }
}
