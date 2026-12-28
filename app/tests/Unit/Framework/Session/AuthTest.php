<?php

declare(strict_types=1);

namespace Tests\Unit\Framework\Session;

use App\Framework\Session\Auth;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\ArraySession;

final class AuthTest extends TestCase
{
    public function test_logging_in_gives_the_session_a_new_id_so_one_fixed_before_login_is_useless(): void
    {
        $arraySession = new ArraySession();

        new Auth($arraySession)->login(id: 7, picture: null);

        $this->assertSame(1, $arraySession->regenerations);
    }
}
