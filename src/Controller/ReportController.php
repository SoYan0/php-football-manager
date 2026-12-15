<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Service\ReportService;

final class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $reports = $this->container->get(ReportService::class);

        return $this->render('reports/index', [
            'title' => 'İstatistikler',
            'scorers' => $reports->topScorers(10),
            'summary' => $reports->summary(),
            'biggestWin' => $reports->biggestWin(),
        ]);
    }
}
