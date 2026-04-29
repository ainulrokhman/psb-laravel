<?php

namespace App\Services;

use App\Models\User;

interface UserService
{
    function login(string $phone, string $pin): array;
    function register(array $data): User;
    function getSessionUserByPhone(string $phone): ?User;
}
