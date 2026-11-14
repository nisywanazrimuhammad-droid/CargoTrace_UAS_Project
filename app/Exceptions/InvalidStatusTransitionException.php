<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvalidStatusTransitionException extends Exception
{
    public function __construct(
        public string $fromStatus,
        public string $toStatus,
        string $message = "",
        int $code = 422
    ) {
        if (empty($message)) {
            $message = "Cannot transition shipment status from '{$fromStatus}' to '{$toStatus}'. Invalid lifecycle transition.";
        }
        parent::__construct($message, $code);
    }

    public function render(Request $request): JsonResponse|false
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => $this->getMessage(),
                'error' => 'INVALID_STATUS_TRANSITION',
                'from_status' => $this->fromStatus,
                'to_status' => $this->toStatus,
            ], 422);
        }

        return false;
    }
}
