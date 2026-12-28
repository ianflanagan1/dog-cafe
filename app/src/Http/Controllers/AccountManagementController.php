<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Http\Controller;
use App\Framework\Http\Request;
use App\Framework\Http\Response;
use App\Framework\Routing\Attributes\Delete;
use App\Framework\Routing\Attributes\Get;
use App\Framework\Routing\Attributes\Post;
use App\Framework\Session\Auth;
use App\Framework\Session\FormTokenHandler;
use App\Framework\Session\VisitorResponse;
use App\Framework\View\ViewRenderer;
use App\Services\AppUserDeletionService;
use App\Views\SettingsPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;

final readonly class AccountManagementController extends Controller
{
    private const string LOGOUT_KEY = 'accountLogout';

    private const string DELETE_KEY = 'accountDelete';

    #[Get(path: '/settings')]
    /**
     * Render account management page.
     */
    public function settings(ViewRenderer $viewRenderer, Auth $auth, FormTokenHandler $formTokenHandler): Response
    {
        $auth->guard(VisitorResponse::LoginPage);

        return $viewRenderer->render(
            status: 200,
            page: new SettingsPage(
                logoutFormToken: $formTokenHandler->createToken(self::LOGOUT_KEY),
                deleteFormToken: $formTokenHandler->createToken(self::DELETE_KEY),
            ),
        );
    }

    #[Post(path: '/logout')]
    public function logout(Request $request, ViewRenderer $viewRenderer, Auth $auth, FormTokenHandler $formTokenHandler): Response
    {
        $auth->guard(VisitorResponse::LoginPage);

        if (!$formTokenHandler->isValidToken(self::LOGOUT_KEY, $request->formToken('logout_form_token'))) {
            return $viewRenderer->error(status: 403);
        }

        $auth->logout();

        return Response::redirect(status: 303, url: SafeUrl::fromLiteral('/'));
    }

    #[Delete(path: '/account')]
    public function deleteAccount(
        Request $request,
        ViewRenderer $viewRenderer,
        Auth $auth,
        FormTokenHandler $formTokenHandler,
        AppUserDeletionService $appUserDeletionService,
    ): Response {
        $auth->guard(VisitorResponse::LoginPage);

        if (!$formTokenHandler->isValidToken(self::DELETE_KEY, $request->formToken('delete_form_token'))) {
            return $viewRenderer->error(status: 403);
        }

        if (!$appUserDeletionService->handle()) {
            return $viewRenderer->error(status: 500);
        }

        return Response::noContent();
    }
}
