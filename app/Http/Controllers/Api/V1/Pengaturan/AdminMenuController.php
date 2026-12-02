<?php

namespace App\Http\Controllers\Api\V1\Pengaturan;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Pengaturan\AdminMenuResource;
use App\Models\Pengaturan\AdminMenu;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminMenuController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $menus = AdminMenu::query()
            ->aktif()
            ->with([
                'subs' => fn ($query) => $query
                    ->aktif()
                    ->urut(),
            ])
            ->urut()
            ->get();

        return AdminMenuResource::collection($menus);
    }
}
