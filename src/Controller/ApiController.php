<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Model\StandingRow;
use App\Repository\PlayerRepositoryInterface;
use App\Service\LeagueService;

/**
 * JSON endpoints used by public/js/app.js (FR-23, FR-24).
 * The session is closed right after reading it so polling requests are not
 * blocked by PHP's session lock.
 */
final class ApiController extends Controller
{
    public function standings(Request $request): Response
    {
        $this->session->writeClose();
        $league = $this->container->get(LeagueService::class);
        $rows = [];
        foreach ($league->table() as $i => $row) {
            /** @var StandingRow $row */
            $rows[] = $row->toArray($i + 1) + ['url' => url('/teams/' . $row->teamId)];
        }

        return Response::json([
            'week' => $league->currentWeek(),
            'finished' => $league->isFinished(),
            'rows' => $rows,
        ]);
    }

    public function market(Request $request): Response
    {
        $user = $this->user();
        $myTeam = $user === null ? null : $this->teams()->findByManager($user->id);
        $this->session->writeClose();

        [$search, $errors] = TransferController::searchFromRequest($request, $myTeam?->id);
        if ($errors !== []) {
            return Response::json(['errors' => $errors], 422);
        }
        $page = $this->container->get(PlayerRepositoryInterface::class)->searchMarket($search);
        $names = $this->teamNames();

        $players = [];
        foreach ($page->players as $player) {
            $players[] = [
                'id' => $player->id,
                'name' => $player->name,
                'position' => $player->position->value,
                'age' => $player->age,
                'rating' => $player->rating,
                'price' => $player->price(),
                'price_label' => money($player->price()),
                'url' => url('/players/' . $player->id),
                'buy_url' => url('/transfers/' . $player->id . '/buy'),
                'club' => $player->teamId === null ? 'Serbest' : ($names[$player->teamId] ?? '?'),
                'affordable' => $myTeam !== null && $myTeam->budget >= $player->price(),
            ];
        }

        return Response::json([
            'total' => $page->total,
            'page' => $page->page,
            'pages' => $page->pageCount(),
            'can_buy' => $myTeam !== null,
            'players' => $players,
        ]);
    }
}
