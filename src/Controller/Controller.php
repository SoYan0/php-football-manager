<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Container;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Model\Team;
use App\Model\User;
use App\Repository\TeamRepositoryInterface;
use App\Repository\UserRepositoryInterface;

/**
 * Base controller: authentication, authorisation, CSRF and rendering helpers.
 * Controllers contain no business rules; they call services.
 */
abstract class Controller
{
    protected readonly Session $session;
    protected readonly Csrf $csrf;
    private ?User $currentUser = null;
    private bool $userLoaded = false;

    public function __construct(protected readonly Container $container)
    {
        $this->session = $container->get(Session::class);
        $this->csrf = $container->get(Csrf::class);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        $view = $this->container->get(View::class);
        $user = $this->user();
        $form = $this->session->takeForm();
        $view->share('currentUser', $user);
        $view->share('currentTeam', $user === null ? null : $this->teams()->findByManager($user->id));
        $view->share('csrfToken', $this->csrf->token());
        $view->share('flashes', $this->session->takeFlashes());
        $view->share('old', $form['old']);
        $view->share('errors', $form['errors']);

        return Response::html($view->render($template, $data), $status);
    }

    protected function redirect(string $location): Response
    {
        return Response::redirect(url($location));
    }

    protected function flash(string $type, string $message): void
    {
        $this->session->flash($type, $message);
    }

    protected function user(): ?User
    {
        if (!$this->userLoaded) {
            $id = $this->session->get('user_id');
            $this->currentUser = is_int($id) ? $this->container->get(UserRepositoryInterface::class)->findById($id) : null;
            $this->userLoaded = true;
        }

        return $this->currentUser;
    }

    protected function requireUser(): User
    {
        return $this->user() ?? throw new HttpException(401, 'Lütfen önce giriş yapın.');
    }

    protected function requireAdmin(): User
    {
        $user = $this->requireUser();
        if (!$user->isAdmin()) {
            throw HttpException::forbidden('Bu işlemi yalnızca lig yöneticisi yapabilir.');
        }

        return $user;
    }

    /** The club managed by the logged-in user (authorisation for every club action). */
    protected function requireOwnTeam(): Team
    {
        $user = $this->requireUser();

        return $this->teams()->findByManager($user->id)
            ?? throw HttpException::forbidden('Önce bir kulüp yönetmelisiniz. Kulüpler sayfasından birini seçin.');
    }

    /** Every POST must carry the session's CSRF token. */
    protected function verifyCsrf(Request $request): void
    {
        if (!$this->csrf->isValid($request->input('_csrf'))) {
            throw new HttpException(419, 'Formun süresi doldu. Lütfen geri dönüp sayfayı yenileyin ve tekrar deneyin.');
        }
    }

    protected function teams(): TeamRepositoryInterface
    {
        return $this->container->get(TeamRepositoryInterface::class);
    }

    /**
     * @return array<int, string> team id => name
     */
    protected function teamNames(): array
    {
        $names = [];
        foreach ($this->teams()->all() as $team) {
            $names[$team->id] = $team->name;
        }

        return $names;
    }
}
