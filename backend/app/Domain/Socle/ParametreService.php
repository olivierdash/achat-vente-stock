<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\ParametreModel;
use Closure;

class ParametreService
{
    private ParametreModel $parametres;
    private Closure $lireCategorie;

    /**
     * @param Closure|null $lireCategorie fonction (int $idCategorie): ?array
     *        qui renvoie la ligne de categorie_produit (défaut : lecture en base)
     */
    public function __construct(?ParametreModel $parametres = null, ?Closure $lireCategorie = null)
    {
        $this->parametres    = $parametres ?? new ParametreModel();
        $this->lireCategorie = $lireCategorie ?? static fn(int $id): ?array => \Config\Database::connect()
            ->table('categorie_produit')
            ->where('id_categorie', $id)
            ->get()
            ->getRowArray();
    }

    public function get(string $cle): string
    {
        $ligne = $this->parametres->find($cle);

        if ($ligne === null) {
            throw new RegleMetierException('PARAMETRE_INCONNU', "Le paramètre {$cle} n'existe pas.", 404);
        }

        return (string) $ligne['valeur'];
    }

    public function getInt(string $cle): int
    {
        $valeur = filter_var($this->get($cle), FILTER_VALIDATE_INT);

        if ($valeur === false) {
            throw new RegleMetierException('PARAMETRE_INVALIDE', "Le paramètre {$cle} n'est pas un entier.");
        }

        return $valeur;
    }

    public function set(string $cle, string $valeur): void
    {
        if ($this->parametres->find($cle) === null) {
            throw new RegleMetierException('PARAMETRE_INCONNU', "Le paramètre {$cle} n'existe pas.", 404);
        }

        $this->parametres->update($cle, ['valeur' => $valeur]);
    }

    public function seuilEcart(int $idCategorie): array
    {
        $categorie = ($this->lireCategorie)($idCategorie);

        $pct     = $categorie['seuil_ecart_pct'] ?? null;
        $montant = $categorie['seuil_ecart_montant'] ?? null;

        return [
            'pct'     => $pct !== null ? (string) $pct : $this->get('SEUIL_ECART_PCT'),
            'montant' => $montant !== null ? (string) $montant : $this->get('SEUIL_ECART_MONTANT'),
        ];
    }

    public function lister(): array
    {
        return $this->parametres->orderBy('cle', 'ASC')->findAll();
    }
}
