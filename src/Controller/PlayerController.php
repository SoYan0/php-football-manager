<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TransferRepositoryInterface;
use App\Service\ClubStatsService;

/**
 * Public player page (FR-29): details, goals this season and transfer history.
 */
final class PlayerController extends Controller
{
    public function show(Request $request): Response
    {
        $player = $this->container->get(PlayerRepositoryInterface::class)->findById($request->routeInt('id'))
            ?? throw HttpException::notFound('Oyuncu bulunamadı.');

        return $this->render('players/show', [
            'title' => $player->name,
            'player' => $player,
            'club' => $player->teamId === null ? null : $this->teams()->findById($player->teamId),
            'goals' => $this->container->get(ClubStatsService::class)->playerGoals($player->id),
            'transfers' => $this->container->get(TransferRepositoryInterface::class)->findByPlayer($player->id),
            'teamNames' => $this->teamNames(),
        ]);
    }
}
