<?php

declare(strict_types=1);

namespace App\Services;

use App\Framework\Session\Auth;
use App\Users\AppUser;
use App\Users\AppUsers;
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
        private AppUsers $appUsers,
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

        $appUser = $this->appUsers->findById($appUserId);

        if (!$appUser instanceof AppUser) {
            $this->log->record(LogEvent::of(
                level: LogLevel::Error,
                message: 'The user to delete does not exist',
                fields: ['user' => $appUserId],
            ));
            return false;
        }

        if (is_string($appUser->picture)) {
            $this->appUserPictureService->delete($appUser->picture);
        }

        if (!$this->appUsers->anonymise($appUserId)) {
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
