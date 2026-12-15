<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\LeagueService;
use DomainException;

/**
 * Season control panel (admin only, FR-08, FR-10, FR-14).
 */
final class AdminController extends Controller
{
    public function index(Request $request): Response
    {
        $this->requireAdmin();
        $league = $this->container->get(LeagueService::class);

        return $this->render('admin/index', [
            'title' => 'Sezon yönetimi',
            'season' => $league->season(),
            'currentWeek' => $league->currentWeek(),
            'nextWeek' => $league->nextWeek(),
            'finished' => $league->isFinished(),
            'teamCount' => count($this->teams()->all()),
        ]);
    }

    public function generate(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->requireAdmin();
        $seedInput = $request->input('seed');
        if (!ctype_digit($seedInput) || strlen($seedInput) > 10) {
            $this->session->flashForm($request->oldInput(['_csrf']), ['seed' => 'Tohum bir tam sayı olmalıdır (0 – 2147483647).']);

            return $this->redirect('/admin');
        }

        return $this->run(function (LeagueService $league) use ($seedInput): string {
            $season = $league->generateSeason((int) $seedInput);

            return sprintf('Sezon %d tohumu ile oluşturuldu: %d hafta.', $season->seed, $season->totalWeeks);
        });
    }

    public function playWeek(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->requireAdmin();

        return $this->run(function (LeagueService $league): string {
            $results = $league->playNextWeek();

            return sprintf('%d. hafta oynandı (%d maç).', $league->currentWeek(), count($results));
        });
    }

    public function playAll(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->requireAdmin();

        return $this->run(fn (LeagueService $league): string
            => sprintf('%d weeks played. The season is finished.', $league->playRemaining()));
    }

    public function reset(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->requireAdmin();

        return $this->run(function (LeagueService $league): string {
            $league->reset();

            return 'Sezon sıfırlandı. Yeniden başlamak için yeni bir fikstür oluşturun.';
        });
    }

    /**
     * @param callable(LeagueService): string $action
     */
    private function run(callable $action): Response
    {
        try {
            $this->flash('success', $action($this->container->get(LeagueService::class)));
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());
        }

        return $this->redirect('/admin');
    }
}
