<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Service\LeagueService;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $league = $this->container->get(LeagueService::class);
        $fixtures = $this->container->get(FixtureRepositoryInterface::class);
        $results = $this->container->get(ResultRepositoryInterface::class);

        $currentWeek = $league->currentWeek();
        $latest = [];
        foreach ($currentWeek > 0 ? $fixtures->findByWeek($currentWeek) : [] as $fixture) {
            $latest[] = ['fixture' => $fixture, 'result' => $results->findByFixture($fixture->id)];
        }

        $user = $this->user();
        $myTeam = $user === null ? null : $this->teams()->findByManager($user->id);
        $myNext = null;
        if ($myTeam !== null) {
            foreach ($fixtures->all() as $fixture) {
                if (!$fixture->played && $fixture->involves($myTeam->id)) {
                    $myNext = $fixture;
                    break;
                }
            }
        }

        return $this->render('home', [
            'title' => 'Ana sayfa',
            'season' => $league->season(),
            'currentWeek' => $currentWeek,
            'nextWeek' => $league->nextWeek(),
            'table' => array_slice($league->table(), 0, 5),
            'latest' => $latest,
            'myTeam' => $myTeam,
            'myNext' => $myNext,
            'teamNames' => $this->teamNames(),
        ]);
    }
}
