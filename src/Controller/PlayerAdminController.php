<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Model\Player;
use App\Repository\PlayerRepositoryInterface;
use App\Service\PlayerAdminService;
use DomainException;

/**
 * Player management for the administrator (FR-26). Every action is admin-only;
 * every POST is CSRF-checked and ends with a redirect (PRG).
 */
final class PlayerAdminController extends Controller
{
    private const FIELDS = ['name', 'position', 'age', 'rating', 'team_id'];

    public function index(Request $request): Response
    {
        $this->requireAdmin();
        $filter = $request->query('team');
        $players = $this->container->get(PlayerRepositoryInterface::class)->all();
        if ($filter === 'free') {
            $players = array_filter($players, static fn (Player $p): bool => $p->teamId === null);
        } elseif ($filter !== '' && ctype_digit($filter)) {
            $players = array_filter($players, static fn (Player $p): bool => $p->teamId === (int) $filter);
        } else {
            $filter = '';
        }
        $players = array_values($players);
        usort($players, static fn (Player $a, Player $b): int => [$a->teamId ?? PHP_INT_MAX, $a->position->order(), $b->rating, $a->name]
            <=> [$b->teamId ?? PHP_INT_MAX, $b->position->order(), $a->rating, $b->name]);

        return $this->render('admin/players', [
            'title' => 'Oyuncu yönetimi',
            'players' => $players,
            'teams' => $this->teams()->all(),
            'filter' => $filter,
            'teamNames' => $this->teamNames(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->requireAdmin();

        return $this->render('admin/player_form', ['title' => 'Yeni oyuncu', 'player' => null, 'teams' => $this->teams()->all()]);
    }

    public function store(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->requireAdmin();
        try {
            $player = $this->container->get(PlayerAdminService::class)->create($this->formInput($request));
            $this->flash('success', $player->name . ' eklendi.');

            return $this->redirect('/admin/players');
        } catch (ValidationException $e) {
            $this->session->flashForm($request->oldInput(['_csrf']), $e->errors);

            return $this->redirect('/admin/players/new');
        }
    }

    public function edit(Request $request): Response
    {
        $this->requireAdmin();
        $player = $this->findPlayer($request);

        return $this->render('admin/player_form', [
            'title' => $player->name . ' – düzenle',
            'player' => $player,
            'teams' => $this->teams()->all(),
        ]);
    }

    public function update(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->requireAdmin();
        $player = $this->findPlayer($request);
        try {
            $this->container->get(PlayerAdminService::class)->update($player->id, $this->formInput($request));
            $this->flash('success', 'Değişiklikler kaydedildi.');

            return $this->redirect('/admin/players');
        } catch (ValidationException $e) {
            $this->session->flashForm($request->oldInput(['_csrf']), $e->errors);
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());
        }

        return $this->redirect('/admin/players/' . $player->id . '/edit');
    }

    public function delete(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->requireAdmin();
        try {
            $player = $this->container->get(PlayerAdminService::class)->delete($request->routeInt('id'));
            $this->flash('success', $player->name . ' silindi.');
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());
        }

        return $this->redirect('/admin/players');
    }

    private function findPlayer(Request $request): Player
    {
        return $this->container->get(PlayerRepositoryInterface::class)->findById($request->routeInt('id'))
            ?? throw HttpException::notFound('Oyuncu bulunamadı.');
    }

    /** @return array<string, string> */
    private function formInput(Request $request): array
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = $request->input($field);
        }

        return $input;
    }
}
