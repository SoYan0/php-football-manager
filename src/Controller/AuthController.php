<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Service\AuthService;

final class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        if ($this->user() !== null) {
            return $this->redirect('/');
        }

        return $this->render('auth/login', ['title' => 'Giriş yap']);
    }

    public function login(Request $request): Response
    {
        $this->verifyCsrf($request);
        $user = $this->container->get(AuthService::class)
            ->attempt($request->input('email'), $request->rawInput('password'));

        if ($user === null) {
            $this->session->flashForm($request->oldInput(['password', '_csrf']), ['email' => 'E-posta veya şifre hatalı.']);

            return $this->redirect('/login');
        }

        $this->session->regenerate();   // prevents session fixation
        $this->csrf->rotate();
        $this->session->set('user_id', $user->id);
        $this->flash('success', 'Tekrar hoş geldiniz, ' . $user->name . '!');

        return $this->redirect($user->isAdmin() ? '/admin' : '/');
    }

    public function showRegister(Request $request): Response
    {
        if ($this->user() !== null) {
            return $this->redirect('/');
        }

        return $this->render('auth/register', ['title' => 'Kayıt ol']);
    }

    public function register(Request $request): Response
    {
        $this->verifyCsrf($request);
        try {
            $user = $this->container->get(AuthService::class)->register(
                $request->input('name'),
                $request->input('email'),
                $request->rawInput('password'),
                $request->rawInput('password_confirmation'),
            );
        } catch (ValidationException $e) {
            $this->session->flashForm($request->oldInput(['password', 'password_confirmation', '_csrf']), $e->errors);

            return $this->redirect('/register');
        }

        $this->session->regenerate();
        $this->csrf->rotate();
        $this->session->set('user_id', $user->id);
        $this->flash('success', 'Hesabınız oluşturuldu. Şimdi yöneteceğiniz kulübü seçin.');

        return $this->redirect('/teams');
    }

    public function logout(Request $request): Response
    {
        $this->verifyCsrf($request);
        $this->session->destroy();

        return $this->redirect('/');
    }
}
