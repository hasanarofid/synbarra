<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Http\Controllers\Controller;
use App\Models\Growth\Vision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class BaseGrowthController extends Controller
{
    protected function authorizeOwnership(Model $record): void
    {
        abort_unless((int) $record->getAttribute('user_id') === (int) auth()->id(), 403, 'Unauthorized access to growth record.');
    }

    protected function resolveActiveVision(Request $request): ?Vision
    {
        $userId = $request->user()->id;
        $requestedYear = $request->integer('year');

        if ($requestedYear) {
            $vision = Vision::where('user_id', $userId)->where('year', $requestedYear)->first();
            if ($vision) {
                return $vision;
            }
        }

        return Vision::where('user_id', $userId)
            ->orderByDesc('is_active')
            ->orderByDesc('year')
            ->first();
    }
}
