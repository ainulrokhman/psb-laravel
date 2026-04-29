<?php

namespace Tests\Feature;

use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    private UserService $userService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userService = $this->app->make(UserService::class);
    }

    public function testLoginSucess()
    {
        self::assertTrue($this->userService->login('0852613110286', '468581'));
    }

    public function testLoginUserNotFound()
    {
        self::assertFalse($this->userService->login('1213', '123'));
    }

    public function testLoginWrongPin()
    {
        self::assertFalse($this->userService->login('0852613110286', '12311'));
    }
}
