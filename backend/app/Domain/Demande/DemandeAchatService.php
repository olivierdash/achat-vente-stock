<?php

namespace App\Domain\Demande;

use App\Domain\Socle\AuditService;
use App\Domain\Socle\Decimal;
use App\Domain\Socle\NotificationService;
use App\Domain\Socle\NumeroService;
use App\Exceptions\RegleMetierException;
use App\Models\Demande\DemandeAchatLigneModel;
use App\Models\Demande\DemandeAchatModel;
use App\Models\Demande\EtapeValidationModel;
use App\Models\Demande\ProformaLigneModel;
use App\Models\Demande\ProformaModel;
use App\Models\Demande\StatutDemandeAchatModel;
use App\Models\Socle\CategorieDepartementModel;
use App\Models\Socle\FournisseurModel;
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

    private FournisseurModel $fournisseurs;

    private ProformaModel $proformas;

    private ProformaLigneModel $proformaLignes;

    private EtapeValidationModel $etapes;

    private NumeroService $numero;

    private BesoinService $besoin;

    private AuditService $audit;

    private BaseConnection $db;

    private ChaineValidationService $chaineValidation;

    private NotificationService $notifications;

    public function __construct(
        ?DemandeAchatModel $demandes = null,
        ?DemandeAchatLigneModel $lignes = null,
        ?StatutDemandeAchatModel $statuts = null,
        ?UtilisateurModel $utilisateurs = null,
        ?ProduitModel $produits = null,
        ?CategorieDepartementModel $categoriesDepartements = null,
        ?FournisseurModel $fournisseurs = null,
        ?ProformaModel $proformas = null,
        ?ProformaLigneModel $proformaLignes = null,
        ?EtapeValidationModel $etapes = null,
        ?NumeroService $numero = null,
        ?BesoinService $besoin = null,
        ?AuditService $audit = null,
        ?BaseConnection $db = null,
        ?ChaineValidationService $chaineValidation = null,
        ?NotificationService $notifications = null
    ) {
        $this->demandes               = $demandes ?? new DemandeAchatModel();
        $this->lignes                 = $lignes ?? new DemandeAchatLigneModel();
        $this->statuts                = $statuts ?? new StatutDemandeAchatModel();
        $this->utilisateurs           = $utilisateurs ?? new UtilisateurModel();
        $this->produits               = $produits ?? new ProduitModel();
        $this->categoriesDepartements = $categoriesDepartements ?? new CategorieDepartementModel();
        $this->fournisseurs           = $fournisseurs ?? new FournisseurModel();
        $this->proformas              = $proformas ?? new ProformaModel();
        $this->proformaLignes         = $proformaLignes ?? new ProformaLigneModel();
        $this->etapes                 = $etapes ?? new EtapeValidationModel();
        $this->numero                 = $numero ?? new NumeroService();
        $this->besoin                 = $besoin ?? new BesoinService();
        $this->audit                  = $audit ?? new AuditService();
        $this->db                     = $db ?? Database::connect();
        $this->chaineValidation       = $chaineValidation ?? new ChaineValidationService();
        $this->notifications          = $notifications ?? new NotificationService();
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
     * Saisit le proforma d'un fournisseur pour une demande.
     *
     * Un fournisseur ne peut déposer qu'un proforma par demande, et un prix
     * strictement positif est exigé pour chaque ligne de la demande.
     *
     * @param array<int|string, string|int> $prixParLigne indexé par id_ligne
     *
     * @return int Identifiant du proforma créé
     */
    public function saisirProformas(
        int $idDemande,
        int $idFournisseur,
        int $delaiLivraison,
        int $delaiPaiement,
        array $prixParLigne
    ): int {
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

        $statut = $this->statuts->find((int) $demande['id_statut']);

        if ($statut === null) {
            throw new RegleMetierException(
                'STATUT_INTROUVABLE',
                'Le statut de la demande n\'existe pas dans la base.',
                500
            );
        }

        if (strtoupper((string) $statut['libelle']) !== 'EN_COMPARAISON') {
            throw new RegleMetierException(
                'DEMANDE_NON_COMPARAISON',
                'Les proformas ne peuvent être saisies que pour une demande en cours de comparaison.',
                409
            );
        }

        if ($demande['id_proforma_choisi'] !== null) {
            throw new RegleMetierException(
                'PROFORMA_DEJA_CHOISI',
                'Un proforma a déjà été choisi pour cette demande.',
                409
            );
        }

        if ($idFournisseur <= 0) {
            throw new RegleMetierException('FOURNISSEUR_INVALIDE', 'Le fournisseur est obligatoire.');
        }

        $fournisseur = $this->fournisseurs->find($idFournisseur);

        if ($fournisseur === null) {
            throw new RegleMetierException(
                'FOURNISSEUR_INTROUVABLE',
                'Le fournisseur ' . $idFournisseur . ' n\'existe pas.',
                404
            );
        }

        if (array_key_exists('actif', $fournisseur) && (int) $fournisseur['actif'] !== 1) {
            throw new RegleMetierException(
                'FOURNISSEUR_INACTIF',
                'Le fournisseur ' . $idFournisseur . ' n\'est plus actif.'
            );
        }

        if ($delaiLivraison < 0 || $delaiPaiement < 0) {
            throw new RegleMetierException(
                'DELAI_INVALIDE',
                'Les délais de livraison et de paiement ne peuvent pas être négatifs.'
            );
        }

        $lignes = $this->lignes
            ->where('id_demande_achat', $idDemande)
            ->orderBy('id_ligne', 'ASC')
            ->findAll();

        if ($lignes === []) {
            throw new RegleMetierException('LIGNES_VIDES', 'Une demande d\'achat doit contenir au moins une ligne.');
        }

        $lignesConnues = [];
        foreach ($lignes as $ligne) {
            $lignesConnues[(int) $ligne['id_ligne']] = true;
        }

        foreach (array_keys($prixParLigne) as $cle) {
            if (! is_int($cle) && ! ctype_digit((string) $cle)) {
                throw new RegleMetierException(
                    'LIGNE_INCONNUE',
                    'Une ligne de prix ne correspond à aucune ligne de la demande.'
                );
            }

            if (! isset($lignesConnues[(int) $cle])) {
                throw new RegleMetierException(
                    'LIGNE_INCONNUE',
                    'La ligne ' . $cle . ' ne fait pas partie de la demande.'
                );
            }
        }

        $prixNormalises = [];
        foreach ($lignes as $ligne) {
            $idLigne = (int) $ligne['id_ligne'];

            if (! array_key_exists($idLigne, $prixParLigne) && ! array_key_exists((string) $idLigne, $prixParLigne)) {
                throw new RegleMetierException(
                    'PRIX_LIGNE_MANQUANT',
                    'Un prix unitaire est obligatoire pour chaque ligne de la demande (ligne ' . $idLigne . ').'
                );
            }

            $prix = array_key_exists($idLigne, $prixParLigne)
                ? $prixParLigne[$idLigne]
                : $prixParLigne[(string) $idLigne];

            $prixNormalises[$idLigne] = $this->lirePrixUnitaire($prix, $idLigne);
        }

        $this->db->transBegin();

        try {
            $existe = $this->proformas
                ->where('id_demande_achat', $idDemande)
                ->where('id_fournisseur', $idFournisseur)
                ->first();

            if ($existe !== null) {
                throw new RegleMetierException(
                    'FOURNISSEUR_EN_DOUBLE',
                    'Ce fournisseur a déjà déposé un proforma pour cette demande.',
                    409
                );
            }

            $idProforma = $this->proformas->insert([
                'id_demande_achat'      => $idDemande,
                'id_fournisseur'        => $idFournisseur,
                'delai_livraison_jours' => $delaiLivraison,
                'delai_paiement_jours'  => $delaiPaiement,
            ], true);

            if ($idProforma === false || (int) $idProforma <= 0) {
                throw new RegleMetierException(
                    'CREATION_PROFORMA_ECHOUEE',
                    'Le proforma n\'a pas pu être enregistré.',
                    500
                );
            }

            $idProforma = (int) $idProforma;

            foreach ($prixNormalises as $idLigne => $prix) {
                $this->proformaLignes->insert([
                    'id_proforma'   => $idProforma,
                    'id_ligne'      => $idLigne,
                    'prix_unitaire' => $prix,
                ]);
            }

            $this->audit->log(
                (int) $demande['id_demandeur'],
                'SAISIE_PROFORMA',
                'DEMANDE_ACHAT',
                $idDemande,
                [
                    'reference'             => (string) $demande['reference'],
                    'id_proforma'           => $idProforma,
                    'id_fournisseur'        => $idFournisseur,
                    'delai_livraison_jours' => $delaiLivraison,
                    'delai_paiement_jours'  => $delaiPaiement,
                    'nb_lignes'             => count($prixNormalises),
                ]
            );

            $this->db->transCommit();

            return $idProforma;
        } catch (Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Vrai si la demande possède au moins 3 proformas complets
     * (un prix pour chaque ligne), donc au moins 3 fournisseurs distincts.
     */
    public function pretePourChoix(int $idDemande): bool
    {
        if ($idDemande <= 0) {
            return false;
        }

        $nbLignesDemande = $this->lignes->where('id_demande_achat', $idDemande)->countAllResults();

        if ($nbLignesDemande <= 0) {
            return false;
        }

        $proformas = $this->proformas
            ->where('id_demande_achat', $idDemande)
            ->findAll();

        $complets = 0;

        foreach ($proformas as $proforma) {
            $nbPrix = $this->proformaLignes
                ->where('id_proforma', (int) $proforma['id_proforma'])
                ->countAllResults();

            if ($nbPrix === $nbLignesDemande) {
                ++$complets;
            }
        }

        return $complets >= 3;
    }

    /**
     * Liste les proformas d'une demande avec leurs lignes et leur montant total.
     *
     * @return list<array<string, mixed>>
     */
    public function listerProformas(int $idDemande): array
    {
        if ($idDemande <= 0 || $this->demandes->find($idDemande) === null) {
            throw new RegleMetierException(
                'DEMANDE_INTROUVABLE',
                'La demande d\'achat ' . $idDemande . ' n\'existe pas.',
                404
            );
        }

        $proformas = $this->proformas
            ->where('id_demande_achat', $idDemande)
            ->orderBy('id_proforma', 'ASC')
            ->findAll();

        return array_map(
            fn (array $proforma): array => $this->obtenirProforma((int) $proforma['id_proforma']),
            $proformas
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenirProforma(int $idProforma): array
    {
        $proforma = $this->db->table('proforma p')
            ->select('p.*, f.nom AS fournisseur_nom, v.montant_total')
            ->join('fournisseur f', 'f.id_fournisseur = p.id_fournisseur')
            ->join('v_proforma_total v', 'v.id_proforma = p.id_proforma', 'left')
            ->where('p.id_proforma', $idProforma)
            ->get()->getRowArray();

        if ($proforma === null) {
            throw new RegleMetierException('PROFORMA_INTROUVABLE', 'Proforma introuvable.', 404);
        }

        $proforma['id_proforma']      = (int) $proforma['id_proforma'];
        $proforma['id_demande_achat'] = (int) $proforma['id_demande_achat'];
        $proforma['id_fournisseur']   = (int) $proforma['id_fournisseur'];

        $proforma['lignes'] = array_map(
            static function (array $ligne): array {
                $ligne['id_proforma_ligne'] = (int) $ligne['id_proforma_ligne'];
                $ligne['id_proforma']       = (int) $ligne['id_proforma'];
                $ligne['id_ligne']          = (int) $ligne['id_ligne'];

                return $ligne;
            },
            $this->db->table('proforma_ligne pl')
                ->select('pl.*, l.id_produit, l.quantite_a_acheter, pr.code AS produit_code, pr.nom AS produit_nom')
                ->join('demande_achat_ligne l', 'l.id_ligne = pl.id_ligne')
                ->join('produit pr', 'pr.id_produit = l.id_produit')
                ->where('pl.id_proforma', $idProforma)
                ->orderBy('pl.id_ligne', 'ASC')
                ->get()->getResultArray()
        );

        return $proforma;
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

    private function lirePrixUnitaire(mixed $valeur, int $idLigne): string
    {
        if (! is_string($valeur) && ! is_int($valeur)) {
            throw new RegleMetierException(
                'PRIX_UNITAIRE_INVALIDE',
                'Le prix unitaire de la ligne ' . $idLigne . ' doit être un montant décimal (texte).'
            );
        }

        try {
            $prix = Decimal::normaliser((string) $valeur, 2);
        } catch (RegleMetierException $e) {
            throw new RegleMetierException(
                'PRIX_UNITAIRE_INVALIDE',
                'Le prix unitaire de la ligne ' . $idLigne . ' est invalide : ' . $e->getMessage()
            );
        }

        if (! Decimal::estPositif($prix, 2)) {
            throw new RegleMetierException(
                'PRIX_UNITAIRE_INVALIDE',
                'Le prix unitaire de la ligne ' . $idLigne . ' doit être supérieur à 0.'
            );
        }

        return $prix;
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

    /**
     * Lance la chaîne de validation après le choix du fournisseur.
     *
     * - Montant lu dans la vue `v_proforma_total` (proforma choisi)
     * - Dérogation = le proforma choisi n'est PAS le moins cher
     * - Enregistre les étapes, active la première (`date_reception_etape`)
     * - Statut → EN_VALIDATION
     * - Notifie le premier validateur
     */
    public function lancerValidation(int $idDemande): void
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

        $statutActuel = $this->statuts->find((int) $demande['id_statut']);

        if ($statutActuel === null) {
            throw new RegleMetierException(
                'STATUT_INTROUVABLE',
                'Le statut de la demande n\'existe pas dans la base.',
                500
            );
        }

        if (strtoupper((string) $statutActuel['libelle']) !== 'EN_COMPARAISON') {
            throw new RegleMetierException(
                'DEMANDE_NON_COMPARAISON',
                'La validation ne peut être lancée que depuis une demande en cours de comparaison.',
                409
            );
        }

        if ($demande['id_proforma_choisi'] === null) {
            throw new RegleMetierException(
                'PROFORMA_NON_CHOISI',
                'Aucun proforma n\'a été choisi pour cette demande.',
                409
            );
        }

        // Récupère le proforma choisi pour obtenir son montant
        $proformaChoisi = $this->db->table('v_proforma_total')
            ->where('id_proforma', (int) $demande['id_proforma_choisi'])
            ->get()->getRowArray();

        if ($proformaChoisi === null) {
            throw new RegleMetierException(
                'PROFORMA_INTROUVABLE',
                'Le proforma choisi est introuvable.',
                404
            );
        }

        $montantChoisi = Decimal::normaliser((string) $proformaChoisi['montant_total'], 5);

        // Vérifie si le proforma choisi est le moins cher
        $moinsCher = $this->db->table('v_proforma_total')
            ->where('id_demande_achat', $idDemande)
            ->orderBy('montant_total', 'ASC')
            ->limit(1)
            ->get()->getRowArray();

        $derogation = false;
        if ($moinsCher !== null) {
            $montantMoinsCher = Decimal::normaliser((string) $moinsCher['montant_total'], 5);
            $derogation = Decimal::comparer($montantChoisi, $montantMoinsCher, 5) > 0;
        }

        // Construit la chaîne de validation
        $etapes = $this->chaineValidation->construireChaine(
            (int) $demande['id_demandeur'],
            $montantChoisi,
            $derogation
        );

        $this->db->transBegin();

        try {
            // Met à jour la demande : dérogation + statut EN_VALIDATION
            $statutValidation = $this->statut('EN_VALIDATION');

            $this->demandes
                ->where('id_demande_achat', $idDemande)
                ->where('id_statut', (int) $demande['id_statut'])
                ->set([
                    'id_statut'  => (int) $statutValidation['id_statut'],
                    'derogation' => $derogation ? 1 : 0,
                ])
                ->update();

            if ($this->db->affectedRows() !== 1) {
                throw new RegleMetierException(
                    'DEMANDE_DEJA_TRAITEE',
                    'Cette demande a déjà été traitée.',
                    409
                );
            }

            // Enregistre les étapes
            $maintenant = date('Y-m-d H:i:s');
            $idPremiereEtape = null;

            foreach ($etapes as $index => $etape) {
                $idEtape = $this->etapes->insert([
                    'id_demande_achat'      => $idDemande,
                    'ordre'                 => (int) $etape['ordre'],
                    'id_validateur_attendu' => $etape['id_validateur_attendu'],
                    'id_role_attendu'       => $etape['id_role_attendu'],
                    'id_validateur_reel'    => null,
                    'decision'              => 'EN_ATTENTE',
                    'date_reception_etape'  => $index === 0 ? $maintenant : null,
                    'rappel_envoye'         => false,
                    'date_decision'         => null,
                    'commentaire'           => null,
                ]);

                if ($idEtape === false) {
                    throw new RegleMetierException(
                        'CREATION_ETAPE_ECHOUEE',
                        'L\'étape de validation n\'a pas pu être enregistrée.',
                        500
                    );
                }

                if ($index === 0) {
                    $idPremiereEtape = (int) $idEtape;
                }
            }

            // Audit
            $this->audit->log(
                (int) $demande['id_demandeur'],
                'LANCEMENT_VALIDATION',
                'DEMANDE_ACHAT',
                $idDemande,
                [
                    'reference'          => (string) $demande['reference'],
                    'montant'            => $montantChoisi,
                    'derogation'         => $derogation,
                    'nb_etapes'          => count($etapes),
                    'premiere_etape_ordre' => 1,
                ]
            );

            // Notification au premier validateur
            if ($idPremiereEtape !== null) {
                $premiereEtape = $etapes[0];
                $this->notifierPremiereEtape($idPremiereEtape, $premiereEtape, $demande, count($etapes));
            }

            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Notifie le premier validateur (personne ou rôle) de l'étape active.
     */
    private function notifierPremiereEtape(int $idEtape, array $etape, array $demande, int $nbEtapes): void
    {
        $message = 'Demande ' . (string) $demande['reference'] . ' à valider (étape 1/' . $nbEtapes . ').';

        if ($etape['id_validateur_attendu'] !== null) {
            $this->notifications->notifier(
                (int) $etape['id_validateur_attendu'],
                'A_VALIDER',
                mb_substr($message, 0, 255),
                'ETAPE_VALIDATION',
                $idEtape
            );
        } elseif ($etape['id_role_attendu'] !== null) {
            $role = $this->db->table('roles')->where('id_role', (int) $etape['id_role_attendu'])->get()->getRowArray();
            $libelle = $role['libelle'] ?? ($etape['role'] ?? null);
            if (is_string($libelle) && $libelle !== '') {
                $this->notifications->notifierRole(
                    $libelle,
                    'A_VALIDER',
                    mb_substr($message, 0, 255),
                    'ETAPE_VALIDATION',
                    $idEtape
                );
            }
        }
    }
}
