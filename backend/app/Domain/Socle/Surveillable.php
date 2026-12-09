<?php

namespace App\Domain\Socle;

interface Surveillable
{
    /**
     * Retourne la liste des éléments à surveiller.
     * @return array<int, array{
     *   id: int,
     *   date_debut: string,
     *   date_limite: string,
     *   destinataires_rappel: int[],
     *   cible_escalade: ?int,
     *   libelle: string
     * }>
     */
    public function elementsASurveiller(): array;

    /**
     * Marque le rappel comme envoyé.
     * @return bool true si la mise à jour a réussi (n'était pas déjà marqué)
     */
    public function marquerRappel(int $id): bool;

    /**
     * Marque l'escalade comme envoyée.
     * @return bool true si la mise à jour a réussi (n'était pas déjà marqué)
     */
    public function marquerEscalade(int $id, int $idVers): bool;
}