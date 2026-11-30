<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Firebase\JWT\JWT;
use Carbon\Carbon;
class AuthService{
    public function login($email,$password){
         $user = DB::table('users')
            ->where('email', $email)
            ->where('deletedFlag',0)
            ->first();

        // Verify credentials
        if (!$user || !password_verify($password, $user->password)) {
            return [
                'authenticated' => false,
                'message' => 'Invalid email or password',
            ];
        }
          // Create JWT payload
        $payload = [
            'iss' => env('APP_URL'),
            'sub' => (string) $user->id,
            'iat' => time(),
            'exp' => time() + 3600,
        ];

        // Generate token
        $token = JWT::encode(
            $payload,
            env('JWT_SECRET'),
            'HS256'
        );
        $refreshToken = bin2hex(random_bytes(32));
        $expiresAt = Carbon::now()->addDays(7);
        $tokenHash = hash('sha256', $refreshToken);
        $insert=DB::table('token')->insertGetId(['userId'=>$user->id,'refreshToken'=>$tokenHash,'expiresAt'=>$expiresAt]);
        return [
            'authenticated' => true,
            'access_token' => $token,
            'refresh_token'=>$refreshToken,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
        ];
    }
    public function refreshAccessToken(string $refreshToken)
    {
        // 1. Hash the submitted refresh token
        $tokenHash = hash('sha256', $refreshToken);

        // 2. Find the refresh token in database
        $record = DB::table('token')
            ->where('refreshToken', $tokenHash)
            ->where('deletedFlag',0)
            ->first();

        if (!$record) {
            return null;
        }

        // 3. Check expiry
        if (Carbon::parse($record->expiresAt)->isPast()) {
            return null;
        }

        // 4. Get user ID from refresh-token record
        $userId = $record->userId;

        // 5. Generate new JWT
        $now = time();

        $payload = [
            'iss' => env('APP_URL'),
            'sub' => $userId,
            'iat' => $now,
            'exp' => $now + 600, // 10 minutes
        ];

        $secretKey = env('JWT_SECRET');

        $newJwt = JWT::encode($payload, $secretKey, 'HS256');

        // 6. Return the new access token
        return $newJwt;
    }
}

?>