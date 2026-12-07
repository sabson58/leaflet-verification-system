<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

/** A business-rule violation in the leaflet workflow; shown to the user as a flash error. */
class WorkflowException extends RuntimeException
{
    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->with('error', $this->getMessage());
    }
}
