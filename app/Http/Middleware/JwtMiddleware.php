<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Illuminate\Http\Request;
use UnexpectedValueException;
use Throwable;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Access token is required',
            ], 401);
        }

        try {
            $secret = env('JWT_SECRET');

            if (!$secret) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication configuration error',
                ], 500);
            }

            $decoded = JWT::decode(
                $token,
                new Key($secret, 'HS256')
            );

            // Ensure the token identifies a user.
            if (!isset($decoded->sub)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid access token',
                ], 401);
            }

            // Make the authenticated user ID available downstream.
            $request->attributes->set('auth_user_id', $decoded->sub);

        } catch (ExpiredException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Access token expired',
            ], 401);
        } catch (UnexpectedValueException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid access token',
            ], 401);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication failed',
            ], 401);
        }

        return $next($request);
    }
}