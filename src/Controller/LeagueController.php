<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repository\FixtureRepositoryInterface;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\ResultRepositoryInterface;
use App\Service\LeagueService;

final class LeagueController extends Controller
{
    public function standings(Request $request): Response
    {
        $league = $this->container->get(LeagueService::class);

        return $this->render('league/standings', [
            'title' => 'League table',
            'table' => $league->table(),
            'currentWeek' => $league->currentWeek(),
            'season' => $league->season(),
        ]);
    }

    public function fixtures(Request $request): Response
    {
        $league = $this->container->get(LeagueService::class);
        $fixtures = $this->container->get(FixtureRepositoryInterface::class);
        $results = $this->container->get(ResultRepositoryInterface::class);
        $season = $league->season();

        $weeks = $season === null ? 0 : $season->totalWeeks;
        $default = $league->nextWeek() ?? max(1, $league->currentWeek());
        $week = (int) $request->query('week', (string) $default);
        if ($weeks > 0 && ($week < 1 || $week > $weeks)) {
            throw HttpException::notFound('Week ' . $week . ' does not exist.');
        }

        $rows = [];
        foreach ($fixtures->findByWeek($week) as $fixture) {
            $rows[] = ['fixture' => $fixture, 'result' => $results->findByFixture($fixture->id)];
        }

        return $this->render('league/fixtures', [
            'title' => 'Fixtures – week ' . $week,
            'season' => $season,
            'weeks' => $weeks,
            'week' => $week,
            'rows' => $rows,
            'teamNames' => $this->teamNames(),
            'nextWeek' => $league->nextWeek(),
        ]);
    }

    public function match(Request $request): Response
    {
        $fixture = $this->container->get(FixtureRepositoryInterface::class)->findById($request->routeInt('id'))
            ?? throw HttpException::notFound('Match not found.');
        $result = $this->container->get(ResultRepositoryInterface::class)->findByFixture($fixture->id);
        $home = $this->teams()->findById($fixture->homeTeamId) ?? throw HttpException::notFound('Club not found.');
        $away = $this->teams()->findById($fixture->awayTeamId) ?? throw HttpException::notFound('Club not found.');

        $positions = [];
        foreach ($this->container->get(PlayerRepositoryInterface::class)->all() as $player) {
            $positions[$player->id] = $player->position->value;
        }

        return $this->render('league/match', [
            'title' => $home->name . ' – ' . $away->name,
            'fixture' => $fixture,
            'result' => $result,
            'home' => $home,
            'away' => $away,
            'positions' => $positions,
        ]);
    }
}
