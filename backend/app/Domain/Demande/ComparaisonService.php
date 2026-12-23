<?php

declare(strict_types=1);

namespace App\Domain\Demande;

use App\Domain\Socle\AuditService;
use App\Domain\Socle\Decimal;
use App\Domain\Socle\ParametreService;
use App\Exceptions\RegleMetierException;
use Closure;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

/**
 * Comparaison des proformas d'une demande et choix du fournisseur
 * (section 5 de docs/Achat_ventes_stock_organise.md).
 *
 * Tous les calculs de montants et d'écarts sont exacts (arithmétique décimale
 * entière, sans float).
 */
class ComparaisonService
{
    /** Précision des montants : SUM(quantite(12,3) * prix_unitaire(15,2)). */
    private const ECHELLE_MONTANT = 5;

    /** Précision affichée pour les écarts en pourcentage. */
    private const ECHELLE_PCT = 3;

    private DemandeAchatService $demandes;
    private ParametreService $parametres;
    private AuditService $audit;
    private BaseConnection $db;
    /** @var Closure(int): ?int */
    private Closure $categorieProduit;

    /**
     * @param Closure|null $categorieProduit fonction (int $idProduit): ?int
     *        catégorie d'un produit (défaut : lecture en base)
     */
    public function __construct(
        ?DemandeAchatService $demandes = null,
        ?ParametreService $parametres = null,
        ?AuditService $audit = null,
        ?BaseConnection $db = null,
        ?Closure $categorieProduit = null
    ) {
        $this->demandes   = $demandes ?? new DemandeAchatService();
        $this->parametres = $parametres ?? new ParametreService();
        $this->audit      = $audit ?? new AuditService();
        $this->db         = $db ?? Database::connect();

        $this->categorieProduit = $categorieProduit ?? static function (int $idProduit): ?int {
            $ligne = Database::connect()->table('produit')
                ->select('id_categorie')
                ->where('id_produit', $idProduit)
                ->get()
                ->getRowArray();

            return $ligne === null ? null : (int) $ligne['id_categorie'];
        };
    }

    /**
     * Applique les règles de la section 5 à une liste d'offres.
     *
     * Chaque offre attend : id_proforma, id_fournisseur, montant_total,
     * delai_livraison_jours, delai_paiement_jours (et optionnellement
     * fournisseur_nom, lignes), tels que renvoyés par
     * DemandeAchatService::listerProformas().
     *
     * @param list<array<string, mixed>> $offres
     *
     * @return array{choix: int, derogation: bool, offres: list<array<string, mixed>>}
     */
    public function choisirFournisseur(
        array $offres,
        string $priorite,
        string $seuilPct,
        string $seuilMontant
    ): array {
        if ($offres === []) {
            throw new RegleMetierException('OFFRES_VIDES', 'Au moins une offre est nécessaire pour comparer.');
        }

        $priorite = strtoupper(trim($priorite));

        if ($priorite !== 'NORMALE' && $priorite !== 'URGENTE') {
            throw new RegleMetierException('PRIORITE_INVALIDE', 'La priorité de la demande est invalide.');
        }

        $seuilPctScaled     = $this->entierDecimal($seuilPct, self::ECHELLE_MONTANT);
        $seuilMontantScaled = $this->entierDecimal($seuilMontant, self::ECHELLE_MONTANT);

        if ($seuilPctScaled < 0 || $seuilMontantScaled < 0) {
            throw new RegleMetierException('SEUIL_INVALIDE', 'Les seuils d\'écart ne peuvent pas être négatifs.');
        }

        $preparees = [];
        $prixMin   = null;

        foreach ($offres as $offre) {
            if (! is_array($offre)) {
                throw new RegleMetierException('OFFRE_INVALIDE', 'Une offre est invalide.');
            }

            $montant = Decimal::normaliser((string) ($offre['montant_total'] ?? ''), self::ECHELLE_MONTANT);

            if (! Decimal::estPositif($montant, self::ECHELLE_MONTANT)) {
                throw new RegleMetierException(
                    'MONTANT_OFFRE_INVALIDE',
                    'Le montant total d\'une offre doit être supérieur à 0.'
                );
            }

            $idProforma = (int) ($offre['id_proforma'] ?? 0);
            if ($idProforma <= 0) {
                throw new RegleMetierException('OFFRE_INVALIDE', 'Une offre est sans identifiant de proforma.');
            }

            $livraison = (int) ($offre['delai_livraison_jours'] ?? 0);
            $paiement  = (int) ($offre['delai_paiement_jours'] ?? 0);

            $offre['id_proforma']           = $idProforma;
            $offre['delai_livraison_jours'] = $livraison;
            $offre['delai_paiement_jours']  = $paiement;
            $offre['montant_total']         = $montant;

            $preparees[] = $offre;

            if ($prixMin === null || Decimal::comparer($montant, $prixMin, self::ECHELLE_MONTANT) < 0) {
                $prixMin = $montant;
            }
        }

        $prixMinScaled = $this->entierDecimal($prixMin, self::ECHELLE_MONTANT);
        $resultats     = [];

        foreach ($preparees as $offre) {
            $montantScaled = $this->entierDecimal($offre['montant_total'], self::ECHELLE_MONTANT);
            $ecartScaled   = $montantScaled - $prixMinScaled;

            $offre['ecart_montant'] = $this->formaterEntier($ecartScaled);
            $offre['ecart_pct']     = $this->formaterPourcentage($ecartScaled, $prixMinScaled);
            $offre['candidate']     = $ecartScaled <= $seuilMontantScaled
                && $this->respecteSeuilPct($ecartScaled, $prixMinScaled, $seuilPctScaled);

            $resultats[] = $offre;
        }

        $retenue = $priorite === 'URGENTE'
            ? $this->meilleureOffre($resultats, 'urgente')
            : $this->meilleureOffre(
                array_values(array_filter($resultats, static fn (array $o): bool => $o['candidate'])),
                'normale'
            );

        foreach ($resultats as &$offre) {
            $offre['retenue'] = $offre['id_proforma'] === $retenue['id_proforma'];
        }
        unset($offre);

        return [
            'choix'      => $retenue['id_proforma'],
            'derogation' => Decimal::comparer($retenue['montant_total'], $prixMin, self::ECHELLE_MONTANT) > 0,
            'offres'     => $resultats,
        ];
    }

    /**
     * Calcule la comparaison complète d'une demande (offres + seuils + choix proposé).
     *
     * @return array<string, mixed>
     */
    public function comparer(int $idDemande): array
    {
        $demande = $this->demandes->detail($idDemande);

        if (strtoupper((string) ($demande['statut'] ?? '')) !== 'EN_COMPARAISON') {
            throw new RegleMetierException(
                'DEMANDE_NON_COMPARAISON',
                'La comparaison n\'est disponible que pour une demande en cours de comparaison.',
                409
            );
        }

        if (! $this->demandes->pretePourChoix($idDemande)) {
            throw new RegleMetierException(
                'PROFORMAS_INSUFFISANTES',
                'Au moins 3 proformas complets sont requis pour comparer les fournisseurs.'
            );
        }

        $lignes = $demande['lignes'] ?? [];
        $idCategorie = $lignes === []
            ? null
            : ($this->categorieProduit)((int) $lignes[0]['id_produit']);

        $seuils = $idCategorie === null
            ? $this->parametres->seuilEcart(0)
            : $this->parametres->seuilEcart($idCategorie);

        $offres = array_values(array_filter(
            $this->demandes->listerProformas($idDemande),
            fn (array $proforma): bool => count($proforma['lignes'] ?? []) === count($lignes)
        ));

        $resultat = $this->choisirFournisseur(
            $offres,
            (string) $demande['priorite'],
            $seuils['pct'],
            $seuils['montant']
        );

        return [
            'id_demande_achat'   => $idDemande,
            'reference'          => $demande['reference'],
            'priorite'           => $demande['priorite'],
            'id_proforma_choisi' => $demande['id_proforma_choisi'] ?? null,
            'derogation'         => (bool) ($demande['derogation'] ?? false),
            'commentaire_choix'  => $demande['commentaire_choix'] ?? null,
            'seuils'             => [
                'pct'     => Decimal::normaliser($seuils['pct'], 2),
                'montant' => Decimal::normaliser($seuils['montant'], 2),
            ],
            'choix'              => $resultat['choix'],
            'derogation_proposee' => $resultat['derogation'],
            'offres'             => $resultat['offres'],
        ];
    }

    /**
     * Enregistre le proforma retenu pour la demande.
     *
     * Sans `idProforma`, le choix proposé par les règles est retenu.
     * La DG gardant le dernier mot, un autre proforma de la demande peut être
     * choisi ; la dérogation est alors recalculée sur ce choix.
     *
     * @return array<string, mixed>
     */
    public function enregistrerChoix(
        int $idDemande,
        ?int $idProforma = null,
        ?string $commentaire = null
    ): array {
        $comparaison = $this->comparer($idDemande);

        if ($comparaison['id_proforma_choisi'] !== null) {
            throw new RegleMetierException(
                'PROFORMA_DEJA_CHOISI',
                'Un proforma a déjà été choisi pour cette demande.',
                409
            );
        }

        $choix = $idProforma ?? (int) $comparaison['choix'];
        $offreChoisie = null;
        $prixMin = null;

        foreach ($comparaison['offres'] as $offre) {
            if ((int) $offre['id_proforma'] === $choix) {
                $offreChoisie = $offre;
            }

            if ($prixMin === null || Decimal::comparer((string) $offre['montant_total'], $prixMin, self::ECHELLE_MONTANT) < 0) {
                $prixMin = (string) $offre['montant_total'];
            }
        }

        if ($offreChoisie === null) {
            throw new RegleMetierException(
                'PROFORMA_INCONNUE',
                'Ce proforma ne fait pas partie des offres de la demande.'
            );
        }

        $derogation = Decimal::comparer((string) $offreChoisie['montant_total'], $prixMin, self::ECHELLE_MONTANT) > 0;
        $commentairePropre = $commentaire === null ? null : trim($commentaire);

        $this->db->transBegin();

        try {
            $this->db->table('demande_achat')
                ->where('id_demande_achat', $idDemande)
                ->where('id_proforma_choisi', null)
                ->update([
                    'id_proforma_choisi' => $choix,
                    'derogation'         => $derogation,
                    'commentaire_choix'  => $commentairePropre === '' ? null : $commentairePropre,
                ]);

            if ($this->db->affectedRows() !== 1) {
                throw new RegleMetierException(
                    'PROFORMA_DEJA_CHOISI',
                    'Un proforma a déjà été choisi pour cette demande.',
                    409
                );
            }

            $demande = $this->demandes->detail($idDemande);

            $this->audit->log(
                (int) $demande['id_demandeur'],
                'CHOIX_PROFORMA',
                'DEMANDE_ACHAT',
                $idDemande,
                [
                    'reference'          => (string) $demande['reference'],
                    'id_proforma_choisi' => $choix,
                    'id_fournisseur'     => (int) $offreChoisie['id_fournisseur'],
                    'montant_total'      => (string) $offreChoisie['montant_total'],
                    'derogation'         => $derogation,
                    'commentaire_choix'  => $commentairePropre === '' ? null : $commentairePropre,
                ]
            );

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $comparaison['id_proforma_choisi'] = $choix;
        $comparaison['derogation']         = $derogation;
        $comparaison['commentaire_choix']  = $commentairePropre === '' ? null : $commentairePropre;
        $comparaison['choix']              = $choix;

        foreach ($comparaison['offres'] as &$offre) {
            $offre['retenue'] = (int) $offre['id_proforma'] === $choix;
        }
        unset($offre);

        return $comparaison;
    }

    /**
     * @param list<array<string, mixed>> $offres
     *
     * @return array<string, mixed>
     */
    private function meilleureOffre(array $offres, string $mode): array
    {
        if ($offres === []) {
            throw new RegleMetierException(
                'AUCUNE_OFFRE_CANDIDATE',
                'Aucune offre ne respecte les seuils d\'écart.'
            );
        }

        $meilleure = $offres[0];

        foreach (array_slice($offres, 1) as $offre) {
            $a = $this->cleTri($offre, $mode);
            $b = $this->cleTri($meilleure, $mode);

            if ($a < $b) {
                $meilleure = $offre;
            }
        }

        return $meilleure;
    }

    /**
     * Clé de départage : livraison puis paiement (normale),
     * ou livraison puis prix puis paiement (urgente).
     * Le tableau garantit un ordre lexicographique exact, sans float ;
     * en cas d'égalité complète, la première offre conserve l'avantage.
     *
     * @param array<string, mixed> $offre
     *
     * @return list<int>
     */
    private function cleTri(array $offre, string $mode): array
    {
        if ($mode === 'urgente') {
            return [
                (int) $offre['delai_livraison_jours'],
                $this->entierDecimal((string) $offre['montant_total'], self::ECHELLE_MONTANT),
                -((int) $offre['delai_paiement_jours']),
            ];
        }

        return [
            (int) $offre['delai_livraison_jours'],
            -((int) $offre['delai_paiement_jours']),
        ];
    }

    /** Formate un entier à l'échelle des montants (5 décimales). */
    private function formaterEntier(int $scaled): string
    {
        $facteur = 10 ** self::ECHELLE_MONTANT;
        $signe = $scaled < 0 ? '-' : '';
        $absolu = abs($scaled);

        return $signe . intdiv($absolu, $facteur) . '.'
            . str_pad((string) ($absolu % $facteur), self::ECHELLE_MONTANT, '0', STR_PAD_LEFT);
    }

    /** Convertit une chaîne décimale en entier à l'échelle demandée. */
    private function entierDecimal(string|int $valeur, int $echelle): int
    {
        $normalise = Decimal::normaliser($valeur, $echelle);
        $signe = str_starts_with($normalise, '-') ? -1 : 1;
        $absolu = ltrim($normalise, '-+');
        [$entier, $decimal] = array_pad(explode('.', $absolu, 2), 2, '');
        $chiffres = ltrim($entier, '0') . str_pad($decimal, $echelle, '0');

        return $signe * (int) ($chiffres === '' ? '0' : $chiffres);
    }

    /** ecart_pct = ecart_montant / prix_min * 100, arrondi à 3 décimales. */
    private function formaterPourcentage(int $ecartScaled, int $prixMinScaled): string
    {
        $facteur = 10 ** self::ECHELLE_PCT;
        $milli = $this->pourcentageMilliemes($ecartScaled, $prixMinScaled);

        $entier = intdiv(abs($milli), $facteur);
        $decimal = str_pad((string) (abs($milli) % $facteur), self::ECHELLE_PCT, '0', STR_PAD_LEFT);

        return ($milli < 0 ? '-' : '') . $entier . '.' . $decimal;
    }

    /** ecart_montant * 100 <= seuil_pct * prix_min, sans arrondi. */
    private function respecteSeuilPct(int $ecartScaled, int $prixMinScaled, int $seuilPctScaled): bool
    {
        $facteur = 100 * (10 ** self::ECHELLE_MONTANT);

        if (extension_loaded('bcmath')) {
            return bccomp(
                bcmul((string) $ecartScaled, (string) $facteur),
                bcmul((string) $seuilPctScaled, (string) $prixMinScaled)
            ) <= 0;
        }

        return $this->produit($ecartScaled, $facteur) <= $this->produit($seuilPctScaled, $prixMinScaled);
    }

    /** Nombre de millièmes de pourcentage (arrondi au plus proche). */
    private function pourcentageMilliemes(int $ecartScaled, int $prixMinScaled): int
    {
        $numerateur = $this->produit($ecartScaled, 100 * (10 ** self::ECHELLE_PCT));

        if ($numerateur >= 0) {
            return intdiv($numerateur + intdiv($prixMinScaled, 2), $prixMinScaled);
        }

        return -intdiv(-$numerateur + intdiv($prixMinScaled, 2), $prixMinScaled);
    }

    /** Produit exact d'entiers à l'échelle ; repli sur BCMath si disponible. */
    private function produit(int $a, int $b): int
    {
        if ($a !== 0 && $b !== 0 && abs($a) > intdiv(PHP_INT_MAX, abs($b))) {
            if (extension_loaded('bcmath')) {
                return (int) bcmul((string) $a, (string) $b);
            }

            throw new RegleMetierException(
                'MONTANT_TROP_GRAND',
                'Le montant dépasse la précision entière supportée ; activez BCMath.'
            );
        }

        return $a * $b;
    }
}
