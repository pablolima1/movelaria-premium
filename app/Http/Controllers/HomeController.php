<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesMes;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    use ResolvesMes;

    public function __construct(private readonly DashboardService $service)
    {
    }

    public function index(Request $request): View
    {
        return view('pages.dashboard.home', $this->service->montar($this->resolveMes($request->string('mes')->toString())));
    }
}
