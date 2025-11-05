<?php

namespace App\Services;

use App\Models\Master\IamUser;
use Illuminate\Support\Facades\Cache;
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
            // Set JWT expired TTL (time-to-live)
            JWTFactory::setTTL(config('app.jwt_expired'));
            $token = JWTAuth::fromUser($qIamUser);

            $userId = auth()->id();
            $cacheTTL = now()->addMinutes(config('app.jwt_expired'));
            try {
                // Attempt to store token in Redis
                Cache::set('jwt_token:'.$userId, $token, $cacheTTL);
            } catch (\Exception $e) {
                // Log the error
                LogService::error('Redis Fail - login '.__LINE__, $e->getMessage());

                return false;
            }

            return Cache::get('jwt_token:'.$userId);
            // return $token;
        } catch (JWTException $e) {
            LogService::error('JWT Fail', $e->getMessage());

            return false;
        }
    }

    public function refreshToken()
    {
        try {
            JWTFactory::setTTL(config('app.jwt_expired'));
            $newToken = JWTAuth::parseToken()->refresh();

            $userId = auth()->id();
            $cacheTTL = now()->addMinutes(config('app.jwt_expired'));
            try {
                // Attempt to store token in Redis
                Cache::set('jwt_token:'.$userId, $newToken, $cacheTTL);
            } catch (\Exception $e) {
                // Log the error
                LogService::error('Redis Fail - refreshToken '.__LINE__, $e->getMessage());

                return false;
            }

            return Cache::get('jwt_token:'.$userId);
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
            // Set JWT expired TTL (time-to-live)
            JWTFactory::setTTL(config('app.jwt_expired'));
            $token = JWTAuth::fromUser($qIamUser);

            $userId = $qIamUser->id;
            $cacheTTL = now()->addMinutes(config('app.jwt_expired'));
            try {
                // Attempt to store token in Redis
                Cache::set('jwt_token:'.$userId, $token, $cacheTTL);
                LogService::info('Success set cache', 'jwt_token:'.$userId);
            } catch (\Exception $e) {
                // Log the error
                LogService::error('Redis Fail', $e->getMessage());

                return false;
            }

            return Cache::get('jwt_token:'.$userId);
            // return $token;
        } catch (JWTException $e) {
            LogService::error('JWT Fail', $e->getMessage());

            return false;
        }
    }

    public function verify2fa($mfaString, $mfaSecretKey)
    {
        $authenticator = new PHPGangsta_GoogleAuthenticator;
        $isValid = $authenticator->verifyCode($mfaSecretKey, $mfaString, 2);

        return $isValid;
    }

    public function logout()
    {
        $userId = auth()->user()->id;

        // Invalidate the token
        JWTAuth::invalidate(JWTAuth::getToken());

        // Remove token from cache
        Cache::forget('jwt_token:'.$userId);

        return true;
    }
}
