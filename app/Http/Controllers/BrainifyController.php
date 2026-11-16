<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

abstract class BrainifyController extends Controller
{
    protected function brands(Request $request): Collection
    {
        return $request->user()->brands()->latest()->get();
    }

    /** The brand picked in the session, or the newest one. */
    protected function activeBrand(Request $request): ?Brand
    {
        $brands = $request->user()->brands();
        $id = $request->session()->get('brand_id');

        return ($id ? (clone $brands)->find($id) : null) ?? $brands->latest()->first();
    }

    protected function ownBrand(Request $request, int|string $id): Brand
    {
        return $request->user()->brands()->findOrFail($id);
    }

    protected function authorizeBrand(Request $request, ?Brand $brand): void
    {
        abort_unless($brand && $brand->user_id === $request->user()->id, 404);
    }
}
