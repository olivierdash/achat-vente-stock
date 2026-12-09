<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\ParametreModel;
use CodeIgniter\Cache\CacheInterface;
use Config\Services;

/**
 * Lecture des paramètres configurables, avec cache.
 */
class ParametreService
{
    private const DUREE_CACHE = 3600;

    private ParametreModel $parametres;

    private CacheInterface $cache;

    public function __construct(?ParametreModel $parametres = null, ?CacheInterface $cache = null)
    {
        $this->parametres = $parametres ?? new ParametreModel();
        $this->cache      = $cache ?? Services::cache();
    }

    /**
     * Retourne la valeur d'un paramètre.
     */
    public function get(string $cle): string
    {
        $cle = trim($cle);

        if ($cle === '') {
            throw new RegleMetierException('CLE_PARAMETRE_VIDE', 'La clé du paramètre est obligatoire.');
        }

        $cleCache = $this->cleCache($cle);
        $valeur   = $this->cache->get($cleCache);

        if ($valeur !== null) {
            return (string) $valeur;
        }

        $parametre = $this->parametres->find($cle);

        if ($parametre === null) {
            throw new RegleMetierException(
                'PARAMETRE_INTROUVABLE',
                'Le paramètre "' . $cle . '" n\'existe pas.',
                404
            );
        }

        $valeur = (string) $parametre['valeur'];
        $this->cache->save($cleCache, $valeur, self::DUREE_CACHE);

        return $valeur;
    }

    /**
     * Retourne la valeur entière d'un paramètre.
     */
    public function getInt(string $cle): int
    {
        $valeur = $this->get($cle);

        if (! preg_match('/^[+-]?\d+$/', $valeur)) {
            throw new RegleMetierException(
                'PARAMETRE_NON_ENTIER',
                'Le paramètre "' . $cle . '" doit contenir un entier.'
            );
        }

        return (int) $valeur;
    }

    /**
     * Enregistre ou met à jour un paramètre, puis vide le cache.
     */
    public function set(string $cle, string $valeur, ?string $description = null): void
    {
        $cle = trim($cle);

        if ($cle === '') {
            throw new RegleMetierException('CLE_PARAMETRE_VIDE', 'La clé du paramètre est obligatoire.');
        }

        $donnees = [
            'cle'    => $cle,
            'valeur' => $valeur,
        ];

        if ($description !== null) {
            $donnees['description'] = $description;
        }

        if ($this->parametres->find($cle) === null) {
            $this->parametres->insert($donnees);
        } else {
            $this->parametres->update($cle, $donnees);
        }

        $this->cache->delete($this->cleCache($cle));
    }

    private function cleCache(string $cle): string
    {
        return 'achat_parametre_' . $cle;
    }
}
