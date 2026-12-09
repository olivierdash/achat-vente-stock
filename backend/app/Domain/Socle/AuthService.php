<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\UtilisateurModel;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Throwable;

class AuthService
{
    private const DUREE_JETON = 28800; // 8 h, en secondes

    private static ?array $courant = null;

    private UtilisateurModel $utilisateurs;
    private ?string $cle;

    public function __construct(?UtilisateurModel $utilisateurs = null, ?string $cle = null)
    {
        $this->utilisateurs = $utilisateurs ?? new UtilisateurModel();
        $this->cle          = $cle;
    }

    public function connecter(string $email, string $motDePasse): array
    {
        $ligne = $this->utilisateurs->trouverParEmail($email);

        if ($ligne === null || ! password_verify($motDePasse, $ligne['mot_de_passe'])) {
            throw new RegleMetierException('IDENTIFIANTS_INVALIDES', 'Email ou mot de passe incorrect.', 401);
        }
        if (! (int) $ligne['actif']) {
            throw new RegleMetierException('COMPTE_INACTIF', 'Ce compte est désactivé.', 401);
        }

        $profil = $this->profil($ligne);

        return ['jeton' => $this->genererJeton($profil), 'utilisateur' => $profil];
    }

    public function genererJeton(array $utilisateur, int $duree = self::DUREE_JETON): string
    {
        $maintenant = time();

        return JWT::encode([
            'iat' => $maintenant,
            'exp' => $maintenant + $duree,
            'sub' => $utilisateur['id_utilisateur'],
        ], $this->cle(), 'HS256');
    }

    public function verifierJeton(string $jeton): array
    {
        $cle = $this->cle();

        try {
            return (array) JWT::decode($jeton, new Key($cle, 'HS256'));
        } catch (ExpiredException) {
            throw new RegleMetierException('JETON_EXPIRE', 'Votre session a expiré.', 401);
        } catch (Throwable) {
            throw new RegleMetierException('JETON_INVALIDE', 'Jeton invalide.', 401);
        }
    }

    public function utilisateurCourant(): ?array
    {
        return self::$courant;
    }

    public function definirUtilisateurCourant(?array $utilisateur): void
    {
        self::$courant = $utilisateur;
    }

    /** Les seules infos de l'utilisateur qu'on expose (jamais le mot de passe). */
    public function profil(array $ligne): array
    {
        return [
            'id_utilisateur' => (int) $ligne['id_utilisateur'],
            'nom'            => $ligne['nom'],
            'email'          => $ligne['email'],
            'role'           => $ligne['role'],
            'id_departement' => (int) $ligne['id_departement'],
        ];
    }

    private function cle(): string
    {
        $cle = $this->cle ?? (string) env('JWT_SECRET', '');

        if ($cle === '') {
            throw new RuntimeException('JWT_SECRET est absent du fichier .env.');
        }

        return $cle;
    }
}