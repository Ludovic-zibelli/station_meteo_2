<?php

namespace App\Controller;

use App\Repository\StationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

class StationHistoriqueController extends AbstractController
{
    /**
     * @Route(
     *     "/api/historique/station",
     *     name="api_station_historique",
     *     methods={"GET"}
     * )
     */
    public function historique(
        Request $request,
        StationRepository $stationRepository
    ): JsonResponse {

        // Identifiant de la station météo
        $stationId = filter_var(
            $request->query->get('stationId', 2),
            FILTER_VALIDATE_INT
        );

        // Nombre de résultats
        $limit = filter_var(
            $request->query->get('limit', 50),
            FILTER_VALIDATE_INT
        );

        if ($stationId === false || $stationId < 1) {
            return $this->json(
                ['erreur' => 'Identifiant de station invalide'],
                400
            );
        }

        if ($limit === false || $limit < 1) {
            return $this->json(
                ['erreur' => 'Limite invalide'],
                400
            );
        }

        $limit = min($limit, 500);

        // Dates facultatives
        $debut = $request->query->get('debut');
        $fin = $request->query->get('fin');

        try {
            $dateDebut = $debut !== null
                ? new \DateTimeImmutable($debut)
                : null;

            $dateFin = $fin !== null
                ? new \DateTimeImmutable($fin)
                : null;
        } catch (\Exception $e) {
            return $this->json(
                ['erreur' => 'Format de date invalide'],
                400
            );
        }

        if ($dateDebut !== null && $dateFin !== null
            && $dateDebut > $dateFin) {
            return $this->json(
                ['erreur' => 'La date de début dépasse la date de fin'],
                400
            );
        }

        // Recherche des mesures
        $mesures = $stationRepository->findHistorique(
            $stationId,
            $limit,
            $dateDebut,
            $dateFin
        );

        // Construction du JSON
        $resultats = [];

        foreach ($mesures as $mesure) {
            $resultats[] = [
                'id' => $mesure->getId(),
                'stationId' => $mesure->getStationId(),
                'dateHeure' => $mesure->getDateHeure()
                    ? $mesure->getDateHeure()->format('c')
                    : null,
                'temperature' => $mesure->getTemperature(),
                'humiditer' => $mesure->getHumiditer(),
                'pression' => $mesure->getPression(),
                'lumiere' => $mesure->getLumiere(),
                'anemometre' => $mesure->getAnemometre(),
                'girouette' => $mesure->getGirouette(),
                'pluviometre' => $mesure->getPluviometre(),
            ];
        }

        return new JsonResponse([
            'stationId' => $stationId,
            'nombre' => count($resultats),
            'mesures' => $resultats
        ]);
    }
}