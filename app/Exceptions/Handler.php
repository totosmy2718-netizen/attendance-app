<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * 例外の報告処理とレスポンスの返し方を登録する。
     *
     * @return void
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e): void {
            //
        });

        $this->renderable(
            function (NotFoundHttpException $e, Request $request): ?JsonResponse {
                if (
                    $request->is('api/*')
                    && $e->getPrevious() instanceof ModelNotFoundException
                ) {
                    return response()->json([
                        'error' => '勤怠情報が見つかりませんでした。',
                    ], 404);
                }

                return null;
            }
        );

        $this->renderable(
            function (AccessDeniedHttpException $e, Request $request): ?JsonResponse {
                if (
                    $request->is('api/*')
                    && $e->getPrevious() instanceof AuthorizationException
                ) {
                    return response()->json([
                        'error' => 'この操作を実行する権限がありません。',
                    ], 403);
                }

                return null;
            }
        );
    }
}
