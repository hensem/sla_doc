<?php

namespace App\Services;

use App\Models\Master\IamUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPGangsta_GoogleAuthenticator;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Facades\JWTFactory;

class AuthService
{
    protected $hashIpDeviceService;

    public function __construct()
    {
        //
    }

    public function login($email = '', $pwd = '', $mfaString = '')
    {
        $qIamUser = IamUser::where('email', $email)->first();

        if (! $qIamUser) {
            return -1; // user not found
        }

        if ($this->verify2fa($mfaString, $qIamUser->mfa_key) === false) {
            return -2; // 2fa fail
        }

        if (! Hash::check($pwd, $qIamUser->password)) {
            $qIamUser->fail_attempt = $qIamUser->fail_attempt + 1;
            $qIamUser->save();

            return -3; // password fail
        }

        // success login
        $qIamUser->lastlogin = date('Y-m-d H:i:s');
        $qIamUser->fail_attempt = 0;
        $qIamUser->save();

        try {
            JWTFactory::setTTL(1440);
            $token = JWTAuth::fromUser($qIamUser);

            return $token;
        } catch (JWTException $e) {
            return false;
        }
    }

    public function refreshToken()
    {
        try {
            JWTFactory::setTTL(1440);
            $newToken = JWTAuth::parseToken()->refresh();

            return $newToken;
        } catch (JWTException $e) {
            return false;
        }
    }

    public function devLogin($email = '')
    {
        $qIamUser = IamUser::on('rds_master')->updateOrCreate(
            [
                'email' => $email,
            ],
            [
                'password' => Hash::make(Str::random(12)),
                'lastlogin' => date('Y-m-d H:i:s'),
                'create_by' => 'Admin',
                'usr_active' => 1,
                'country' => 'MY',
            ]
        );

        try {
            JWTFactory::setTTL(1440);
            $token = JWTAuth::fromUser($qIamUser);

            return $token;
        } catch (JWTException $e) {
            return false;
        }
    }

    public function verify2fa($mfaString, $mfaSecretKey)
    {
        $authenticator = new PHPGangsta_GoogleAuthenticator;
        $isValid = $authenticator->verifyCode($mfaSecretKey, $mfaString, 2);

        return $isValid;
    }
}
