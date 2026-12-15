<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Model\MarketSearch;
use App\Model\MarketSort;
use App\Model\Position;
use App\Repository\PlayerRepositoryInterface;
use App\Repository\TransferRepositoryInterface;
use App\Service\TransferException;
use App\Service\TransferService;

final class TransferController extends Controller
{
    public function market(Request $request): Response
    {
        $user = $this->user();
        $myTeam = $user === null ? null : $this->teams()->findByManager($user->id);
        [$search, $errors] = self::searchFromRequest($request, $myTeam?->id);
        $page = $this->container->get(PlayerRepositoryInterface::class)->searchMarket($search);

        return $this->render('transfers/market', [
            'title' => 'Transfer pazarı',
            'page' => $page,
            'search' => $search,
            'searchErrors' => $errors,
            'teamNames' => $this->teamNames(),
            'myTeam' => $myTeam,
            'mySquadSize' => $myTeam === null ? 0 : $this->container->get(PlayerRepositoryInterface::class)->countByTeam($myTeam->id),
            'maxSquad' => TransferService::MAX_SQUAD,
        ]);
    }

    public function buy(Request $request): Response
    {
        $this->verifyCsrf($request);
        $team = $this->requireOwnTeam();
        try {
            $transfer = $this->container->get(TransferService::class)->buy($team->id, $request->routeInt('id'));
            $this->flash('success', sprintf('%s, %s karşılığında %s kadrosuna katıldı.', $transfer->playerName, money($transfer->fee), $team->name));
        } catch (TransferException $e) {
            $this->flash('error', $e->getMessage());
        }

        return $this->redirect('/transfers' . self::returnQuery($request));
    }

    public function listPlayer(Request $request): Response
    {
        $this->verifyCsrf($request);
        $team = $this->requireOwnTeam();
        $price = $request->input('asking_price');
        if (!ctype_digit($price)) {
            $this->flash('error', 'İstenen fiyat tam sayı (euro) olmalıdır, ör. 750000.');

            return $this->redirect('/teams/' . $team->id);
        }
        try {
            $player = $this->container->get(TransferService::class)->listPlayer($team->id, $request->routeInt('id'), (int) $price);
            $this->flash('success', sprintf('%s, %s fiyatla transfer listesine kondu.', $player->name, money((int) $price)));
        } catch (TransferException $e) {
            $this->flash('error', $e->getMessage());
        }

        return $this->redirect('/teams/' . $team->id);
    }

    public function delist(Request $request): Response
    {
        $this->verifyCsrf($request);
        $team = $this->requireOwnTeam();
        try {
            $player = $this->container->get(TransferService::class)->delist($team->id, $request->routeInt('id'));
            $this->flash('success', $player->name . ' transfer listesinden çıkarıldı.');
        } catch (TransferException $e) {
            $this->flash('error', $e->getMessage());
        }

        return $this->redirect('/teams/' . $team->id);
    }

    public function quickSell(Request $request): Response
    {
        $this->verifyCsrf($request);
        $team = $this->requireOwnTeam();
        try {
            $transfer = $this->container->get(TransferService::class)->quickSell($team->id, $request->routeInt('id'));
            $this->flash('success', sprintf('%s, %s karşılığında satıldı.', $transfer->playerName, money($transfer->fee)));
        } catch (TransferException $e) {
            $this->flash('error', $e->getMessage());
        }

        return $this->redirect('/teams/' . $team->id);
    }

    public function history(Request $request): Response
    {
        return $this->render('transfers/history', [
            'title' => 'Transfer geçmişi',
            'transfers' => $this->container->get(TransferRepositoryInterface::class)->all(),
            'teamNames' => $this->teamNames(),
        ]);
    }

    /**
     * Reads and validates the market search form (used by the page and the JSON API).
     *
     * @return array{0: MarketSearch, 1: list<string>}
     */
    public static function searchFromRequest(Request $request, ?int $excludeTeamId): array
    {
        $errors = [];
        $name = mb_substr($request->query('name'), 0, 50);

        $position = null;
        $positionInput = $request->query('position');
        if ($positionInput !== '') {
            $position = Position::tryFrom($positionInput);
            if ($position === null) {
                $errors[] = 'Bilinmeyen mevki.';
            }
        }

        $maxPrice = null;
        $maxInput = $request->query('max_price');
        if ($maxInput !== '') {
            if (ctype_digit($maxInput)) {
                $maxPrice = (int) $maxInput;
            } else {
                $errors[] = 'En yüksek fiyat tam sayı (euro) olmalıdır.';
            }
        }

        $sort = MarketSort::Rating;
        $sortInput = $request->query('sort');
        if ($sortInput !== '') {
            $sort = MarketSort::tryFrom($sortInput);   // whitelist (FR-30)
            if ($sort === null) {
                $errors[] = 'Bilinmeyen sıralama.';
                $sort = MarketSort::Rating;
            }
        }

        $page = max(1, (int) $request->query('page', '1'));

        return [new MarketSearch($name, $position, $maxPrice, $page, MarketSearch::PER_PAGE, $excludeTeamId, $sort), $errors];
    }

    /** Keeps the user's search filters after buying. */
    private static function returnQuery(Request $request): string
    {
        $query = http_build_query(array_filter([
            'name' => $request->input('r_name'),
            'position' => $request->input('r_position'),
            'max_price' => $request->input('r_max_price'),
            'sort' => $request->input('r_sort') === MarketSort::Rating->value ? '' : $request->input('r_sort'),
        ], static fn (string $v): bool => $v !== ''));

        return $query === '' ? '' : '?' . $query;
    }
}
