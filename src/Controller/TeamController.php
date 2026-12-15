<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Repository\PlayerRepositoryInterface;
use App\Service\Formation\FormationRegistry;
use App\Service\ClubStatsService;
use App\Service\TeamService;
use App\Service\TransferService;
use DomainException;

final class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        $players = $this->container->get(PlayerRepositoryInterface::class);
        $teams = [];
        foreach ($this->teams()->all() as $team) {
            $squad = $players->findByTeam($team->id);
            $ratings = array_map(static fn ($p): int => $p->rating, $squad);
            $teams[] = [
                'team' => $team,
                'size' => count($squad),
                'average' => $ratings === [] ? 0 : round(array_sum($ratings) / count($ratings), 1),
            ];
        }

        return $this->render('teams/index', ['title' => 'Kulüpler', 'teams' => $teams]);
    }

    public function show(Request $request): Response
    {
        $team = $this->teams()->findById($request->routeInt('id')) ?? throw HttpException::notFound('Kulüp bulunamadı.');
        $service = $this->container->get(TeamService::class);
        $user = $this->user();
        $isOwner = $user !== null && $team->managerId === $user->id;
        $lineup = $service->lineup($team);

        return $this->render('teams/show', [
            'title' => $team->name,
            'team' => $team,
            'squad' => $service->squad($team->id),
            'lineup' => $lineup,
            'isOwner' => $isOwner,
            'formations' => $this->container->get(FormationRegistry::class)->all(),
            'minSquad' => TransferService::MIN_SQUAD,
            'quickSalePercent' => TransferService::QUICK_SALE_PERCENT,
            'stats' => $this->container->get(ClubStatsService::class)->clubStats($team->id),
        ]);
    }

    public function myTeam(Request $request): Response
    {
        return $this->redirect('/teams/' . $this->requireOwnTeam()->id);
    }

    public function claim(Request $request): Response
    {
        $this->verifyCsrf($request);
        $user = $this->requireUser();
        try {
            $team = $this->container->get(TeamService::class)->claim($user, $request->routeInt('id'));
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());

            return $this->redirect('/teams');
        }
        $this->flash('success', 'Artık ' . $team->name . ' kulübünün menajerisiniz. Bol şans!');

        return $this->redirect('/teams/' . $team->id);
    }

    public function formation(Request $request): Response
    {
        $this->verifyCsrf($request);
        $team = $this->requireOwnTeam();
        try {
            $this->container->get(TeamService::class)->setFormation($team->id, $request->input('formation'));
            $this->flash('success', 'Diziliş ' . $request->input('formation') . ' olarak değiştirildi.');
        } catch (ValidationException $e) {
            $this->flash('error', implode(' ', $e->errors));
        }

        return $this->redirect('/teams/' . $team->id);
    }
}
