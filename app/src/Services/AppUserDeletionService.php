<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Session\Auth;
use App\Models\AppUser;
use App\Repositories\AppUserRepository;
use IanFlanagan\PhpLog\Log;
use IanFlanagan\PhpLog\LogEvent;
use IanFlanagan\PhpLog\LogLevel;

/**
 * Service responsible for handling self-service user account deletion and anonymisation.
 */
final readonly class AppUserDeletionService
{
    public function __construct(
        private Auth $auth,
        private AppUserRepository $appUserRepository,
        private AppUserPictureService $appUserPictureService,
        private Log $log,
    ) {
    }

    public function handle(): bool
    {
        $appUserId = $this->auth->id();

        if ($appUserId === null) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Error,
                message: 'Nobody is logged in to delete',
                fields: [],
            ));
            return false;
        }

        $appUser = $this->appUserRepository->findById($appUserId);

        if (!$appUser instanceof AppUser) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Error,
                message: 'The user to delete does not exist',
                fields: ['user' => $appUserId],
            ));
            return false;
        }

        if ($appUser->picture !== null) {
            $this->appUserPictureService->delete($appUser->picture);
        }

        if (!$this->appUserRepository->anonymise($appUserId)) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Error,
                message: 'The user to delete was not anonymised',
                fields: ['user' => $appUserId],
            ));
            return false;
        }

        $this->auth->logout();

        return true;
    }
}
