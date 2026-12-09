<?php

namespace App\Domain\Demande;

use App\Domain\Socle\AuditService;
use App\Domain\Socle\Decimal;
use App\Domain\Socle\NumeroService;
use App\Exceptions\RegleMetierException;
use App\Models\Demande\DemandeAchatLigneModel;
use App\Models\Demande\DemandeAchatModel;
use App\Models\Demande\StatutDemandeAchatModel;
use App\Models\Socle\CategorieDepartementModel;
use App\Models\Socle\ProduitModel;
use App\Models\Socle\UtilisateurModel;
use CodeIgniter\Database\BaseConnection;
use Config\Achat;
use Config\Database;
use DateTimeImmutable;
use Throwable;

/**
 * Création d'une demande d'achat et de ses lignes.
 */
class DemandeAchatService
{
    private DemandeAchatModel $demandes;

    private DemandeAchatLigneModel $lignes;

    private StatutDemandeAchatModel $statuts;

    private UtilisateurModel $utilisateurs;

    private ProduitModel $produits;

    private CategorieDepartementModel $categoriesDepartements;

    private NumeroService $numero;

    private BesoinService $besoin;

    private AuditService $audit;

    private BaseConnection $db;

    public function __construct(
        ?DemandeAchatModel $demandes = null,
        ?DemandeAchatLigneModel $lignes = null,
        ?StatutDemandeAchatModel $statuts = null,
        ?UtilisateurModel $utilisateurs = null,
        ?ProduitModel $produits = null,
        ?CategorieDepartementModel $categoriesDepartements = null,
        ?NumeroService $numero = null,
        ?BesoinService $besoin = null,
        ?AuditService $audit = null,
        ?BaseConnection $db = null
    ) {
        $this->demandes               = $demandes ?? new DemandeAchatModel();
        $this->lignes                 = $lignes ?? new DemandeAchatLigneModel();
        $this->statuts                = $statuts ?? new StatutDemandeAchatModel();
        $this->utilisateurs           = $utilisateurs ?? new UtilisateurModel();
        $this->produits               = $produits ?? new ProduitModel();
        $this->categoriesDepartements = $categoriesDepartements ?? new CategorieDepartementModel();
        $this->numero                 = $numero ?? new NumeroService();
        $this->besoin                 = $besoin ?? new BesoinService();
        $this->audit                  = $audit ?? new AuditService();
        $this->db                     = $db ?? Database::connect();
    }

    /**
     * Crée une demande d'achat au statut BROUILLON.
     *
     * @param array{
     *     date_souhaitee?: string|null,
     *     priorite?: string,
     *     motif?: string|null,
     *     lignes: list<array{id_produit: int, quantite_besoin: string|int}>
     * } $donnees
     *
     * @return int Identifiant de la demande créée
     */
    public function creer(array $donnees, int $idDemandeur): int
    {
        $utilisateur = $this->utilisateurs->find($idDemandeur);

        if ($utilisateur === null) {
            throw new RegleMetierException('UTILISATEUR_INTROUVABLE', 'Le demandeur n\'existe pas.', 404);
        }

        $idDepartement = (int) ($utilisateur['id_departement'] ?? 0);

        if ($idDepartement <= 0) {
            throw new RegleMetierException(
                'DEPARTEMENT_UTILISATEUR_INTROUVABLE',
                'Aucun département n\'est associé au demandeur.'
            );
        }

        $lignes = $donnees['lignes'] ?? null;

        if (! is_array($lignes) || $lignes === []) {
            throw new RegleMetierException('LIGNES_VIDES', 'Une demande d\'achat doit contenir au moins une ligne.');
        }

        $priorite = strtoupper(trim((string) ($donnees['priorite'] ?? 'NORMALE')));

        if ($priorite === '') {
            $priorite = 'NORMALE';
        }

        if (! in_array($priorite, Achat::PRIORITES, true)) {
            throw new RegleMetierException(
                'PRIORITE_INVALIDE',
                'La priorité doit être NORMALE ou URGENTE.'
            );
        }

        $dateSouhaitee = $this->lireDateSouhaitee($donnees['date_souhaitee'] ?? null);
        $motif         = $this->lireMotif($donnees['motif'] ?? null);

        $statut = $this->statut('BROUILLON');

        $this->db->transBegin();

        try {
            $reference = $this->numero->suivant('DA');

            $idDemande = $this->demandes->insert([
                'reference'       => $reference,
                'id_demandeur'    => $idDemandeur,
                'id_departement'  => $idDepartement,
                'date_souhaitee'  => $dateSouhaitee,
                'priorite'        => $priorite,
                'motif'           => $motif,
                'id_statut'       => (int) $statut['id_statut'],
                'derogation'      => false,
            ]);

            if ($idDemande === false || (int) $idDemande <= 0) {
                throw new RegleMetierException(
                    'CREATION_DEMANDE_ECHOUEE',
                    'La demande d\'achat n\'a pas pu être créée.',
                    500
                );
            }

            $idDemande = (int) $idDemande;
            $produitsVus = [];

            foreach ($lignes as $index => $ligne) {
                if (! is_array($ligne)) {
                    throw new RegleMetierException(
                        'LIGNE_INVALIDE',
                        'La ligne n° ' . ($index + 1) . ' de la demande est invalide.'
                    );
                }

                $idProduit = (int) ($ligne['id_produit'] ?? 0);

                if ($idProduit <= 0) {
                    throw new RegleMetierException(
                        'PRODUIT_INVALIDE',
                        'La ligne n° ' . ($index + 1) . ' ne contient pas de produit valide.'
                    );
                }

                if (isset($produitsVus[$idProduit])) {
                    throw new RegleMetierException(
                        'PRODUIT_EN_DOUBLE',
                        'Le produit ' . $idProduit . ' apparaît plusieurs fois dans la demande.'
                    );
                }

                $produitsVus[$idProduit] = true;

                $quantiteBesoin = Decimal::normaliser((string) ($ligne['quantite_besoin'] ?? '0'));

                if (! Decimal::estPositif($quantiteBesoin)) {
                    throw new RegleMetierException(
                        'QUANTITE_BESOIN_INVALIDE',
                        'La quantité demandée pour le produit ' . $idProduit . ' doit être supérieure à 0.'
                    );
                }

                $produit = $this->produits->find($idProduit);

                if ($produit === null) {
                    throw new RegleMetierException(
                        'PRODUIT_INTROUVABLE',
                        'Le produit ' . $idProduit . ' n\'existe pas.',
                        404
                    );
                }

                if (array_key_exists('actif', $produit) && (int) $produit['actif'] !== 1) {
                    throw new RegleMetierException(
                        'PRODUIT_INACTIF',
                        'Le produit ' . $idProduit . ' n\'est plus actif.'
                    );
                }

                $categorieAutorisee = $this->categoriesDepartements
                    ->where('id_categorie', (int) $produit['id_categorie'])
                    ->where('id_departement', $idDepartement)
                    ->countAllResults() > 0;

                if (! $categorieAutorisee) {
                    throw new RegleMetierException(
                        'DEPARTEMENT_NON_AUTORISE',
                        'Département non autorisé pour cette catégorie.'
                    );
                }

                $quantiteAcheter = $this->besoin->calculerQuantiteAAcheter($idProduit, $quantiteBesoin);

                if (! Decimal::estPositif($quantiteAcheter)) {
                    throw new RegleMetierException(
                        'QUANTITE_DEJA_EN_STOCK',
                        'Le produit ' . $idProduit . ' est déjà suffisamment disponible en stock.'
                    );
                }

                $insereLigne = $this->lignes->insert([
                    'id_demande_achat'  => $idDemande,
                    'id_produit'        => $idProduit,
                    'quantite_besoin'   => $quantiteBesoin,
                    'quantite_a_acheter' => $quantiteAcheter,
                ]);

                if ($insereLigne === false) {
                    throw new RegleMetierException(
                        'CREATION_LIGNE_ECHOUEE',
                        'La ligne du produit ' . $idProduit . ' n\'a pas pu être enregistrée.',
                        500
                    );
                }
            }

            $this->audit->log(
                $idDemandeur,
                'CREATION_DEMANDE',
                'DEMANDE_ACHAT',
                $idDemande,
                [
                    'reference'  => $reference,
                    'priorite'   => $priorite,
                    'nb_lignes'  => count($lignes),
                ]
            );

            $this->db->transCommit();

            return $idDemande;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Variante correspondant au pseudo-code : demandeur puis données.
     *
     * @param array<string, mixed> $demandeur
     * @param array<string, mixed> $donnees
     *
     * @return array<string, mixed>
     */
    public function creerDemande(array $demandeur, array $donnees): array
    {
        $idDemandeur = (int) ($demandeur['id_utilisateur'] ?? 0);
        $idDemande   = $this->creer($donnees, $idDemandeur);

        return $this->detail($idDemande);
    }

    /**
     * Liste les demandes, éventuellement filtrées par demandeur.
     *
     * @return list<array<string, mixed>>
     */
    public function lister(?int $idDemandeur = null): array
    {
        if ($idDemandeur !== null && $idDemandeur <= 0) {
            throw new RegleMetierException('DEMANDEUR_INVALIDE', 'Le demandeur est invalide.');
        }

        $requete = $this->demandes;

        if ($idDemandeur !== null) {
            $requete = $requete->where('id_demandeur', $idDemandeur);
        }

        $demandes = $requete
            ->orderBy('date_creation', 'DESC')
            ->orderBy('id_demande_achat', 'DESC')
            ->findAll();

        $statuts = $this->libellesStatuts();

        return array_map(
            fn (array $demande): array => $this->normaliserDemande($demande, $statuts),
            $demandes
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(int $idDemande): array
    {
        $demande = $this->demandes->find($idDemande);

        if ($demande === null) {
            throw new RegleMetierException(
                'DEMANDE_INTROUVABLE',
                'La demande d\'achat ' . $idDemande . ' n\'existe pas.',
                404
            );
        }

        $demande = $this->normaliserDemande($demande, $this->libellesStatuts());

        $demande['lignes'] = array_map(
            static function (array $ligne): array {
                $ligne['id_ligne']         = (int) $ligne['id_ligne'];
                $ligne['id_demande_achat'] = (int) $ligne['id_demande_achat'];
                $ligne['id_produit']       = (int) $ligne['id_produit'];

                return $ligne;
            },
            $this->lignes
                ->where('id_demande_achat', $idDemande)
                ->orderBy('id_ligne', 'ASC')
                ->findAll()
        );

        return $demande;
    }

    /**
     * Passe une demande BROUILLON en EN_COMPARAISON.
     */
    public function soumettre(int $idDemande): void
    {
        if ($idDemande <= 0) {
            throw new RegleMetierException('DEMANDE_INVALIDE', 'La demande d\'achat est invalide.');
        }

        $demande = $this->demandes->find($idDemande);

        if ($demande === null) {
            throw new RegleMetierException(
                'DEMANDE_INTROUVABLE',
                'La demande d\'achat ' . $idDemande . ' n\'existe pas.',
                404
            );
        }

        $brouillon   = $this->statut('BROUILLON');
        $comparaison = $this->statut('EN_COMPARAISON');

        $this->db->transBegin();

        try {
            $this->demandes
                ->where('id_demande_achat', $idDemande)
                ->where('id_statut', (int) $brouillon['id_statut'])
                ->set(['id_statut' => (int) $comparaison['id_statut']])
                ->update();

            if ($this->db->affectedRows() !== 1) {
                throw new RegleMetierException(
                    'DEMANDE_DEJA_SOUMISE',
                    'Cette demande n\'est plus au statut BROUILLON.',
                    409
                );
            }

            $this->audit->log(
                (int) $demande['id_demandeur'],
                'SOUMISSION_DEMANDE',
                'DEMANDE_ACHAT',
                $idDemande,
                ['reference' => (string) $demande['reference']]
            );

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function statut(string $libelle): array
    {
        $statut = $this->statuts->where('libelle', $libelle)->first();

        if ($statut === null) {
            throw new RegleMetierException(
                'STATUT_INTROUVABLE',
                'Le statut ' . $libelle . ' n\'existe pas dans la base.',
                500
            );
        }

        return $statut;
    }

    /**
     * @return array<int, string>
     */
    private function libellesStatuts(): array
    {
        $statuts = [];

        foreach ($this->statuts->findAll() as $statut) {
            $statuts[(int) $statut['id_statut']] = (string) $statut['libelle'];
        }

        return $statuts;
    }

    /**
     * @param array<string, mixed> $demande
     * @param array<int, string>   $statuts
     *
     * @return array<string, mixed>
     */
    private function normaliserDemande(array $demande, array $statuts): array
    {
        $demande['id_demande_achat'] = (int) $demande['id_demande_achat'];
        $demande['id_demandeur']     = (int) $demande['id_demandeur'];
        $demande['id_departement']   = (int) $demande['id_departement'];
        $demande['id_statut']        = (int) $demande['id_statut'];
        $demande['derogation']       = (bool) (int) $demande['derogation'];
        $demande['statut']           = $statuts[$demande['id_statut']] ?? null;

        $demande['id_proforma_choisi'] = $demande['id_proforma_choisi'] === null
            ? null
            : (int) $demande['id_proforma_choisi'];
        $demande['id_retour_origine'] = $demande['id_retour_origine'] === null
            ? null
            : (int) $demande['id_retour_origine'];

        return $demande;
    }

    private function lireDateSouhaitee(mixed $valeur): ?string
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        if (! is_string($valeur)) {
            throw new RegleMetierException('DATE_SOUHAITEE_INVALIDE', 'La date souhaitée est invalide.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        if ($date === false || $date->format('Y-m-d') !== $valeur) {
            throw new RegleMetierException(
                'DATE_SOUHAITEE_INVALIDE',
                'La date souhaitée doit être au format AAAA-MM-JJ.'
            );
        }

        return $valeur;
    }

    private function lireMotif(mixed $valeur): ?string
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        if (! is_string($valeur)) {
            throw new RegleMetierException('MOTIF_INVALIDE', 'Le motif de la demande est invalide.');
        }

        return trim($valeur);
    }
}
