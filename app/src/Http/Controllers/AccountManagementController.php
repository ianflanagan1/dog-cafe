<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Framework\Session\Auth;
use App\Framework\Session\FormTokens;
use App\Framework\Session\LoginState;
use App\Framework\View\ViewRenderer;
use App\Http\ErrorResponses;
use App\Input\FormFields;
use App\Services\AppUserDeletionService;
use App\Views\SettingsPage;
use IanFlanagan\PhpEscapedHtmlTemplates\SafeUrl;
use IanFlanagan\PhpHttpServer\EmptyStatus;
use IanFlanagan\PhpHttpServer\RedirectStatus;
use IanFlanagan\PhpHttpServer\ResponseStatus;
use IanFlanagan\PhpHttpServer\WebRequest;
use IanFlanagan\PhpHttpServer\WebResponse;

final readonly class AccountManagementController
{
    public function __construct(
        private ViewRenderer $viewRenderer,
        private ErrorResponses $errorResponses,
        private Auth $auth,
        private FormTokens $formTokens,
        private AppUserDeletionService $appUserDeletionService,
    ) {
    }

    /**
     * Render account management page.
     */
    public function settings(WebRequest $webRequest): WebResponse
    {
        if ($this->auth->loginState() === LoginState::LoggedOut) {
            return $this->errorResponses->logInFirst($webRequest);
        }

        return $this->viewRenderer->render(
            responseStatus: ResponseStatus::Ok,
            page: new SettingsPage($this->formTokens->forPage(), $this->formTokens->forPage()),
        );
    }

    public function logout(WebRequest $webRequest): WebResponse
    {
        if ($this->auth->loginState() === LoginState::LoggedOut) {
            return $this->errorResponses->logInFirst($webRequest);
        }

        if (!$this->formTokens->accept(FormFields::in($webRequest)->first('logout_form_token'))) {
            return $this->errorResponses->forbidden();
        }

        $this->auth->logout();

        return WebResponse::redirect(RedirectStatus::SeeOther, SafeUrl::fromLiteral('/'));
    }

    public function deleteAccount(WebRequest $webRequest): WebResponse
    {
        if ($this->auth->loginState() === LoginState::LoggedOut) {
            return $this->errorResponses->logInFirst($webRequest);
        }

        if (!$this->formTokens->accept(FormFields::in($webRequest)->first('delete_form_token'))) {
            return $this->errorResponses->forbidden();
        }

        return $this->appUserDeletionService->handle()
            ? WebResponse::empty(EmptyStatus::NoContent)
            : $this->errorResponses->systemError($webRequest);
    }
}
