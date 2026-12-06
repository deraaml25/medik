<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RouteUniquenessTest extends TestCase
{
    public function test_tidak_ada_nama_route_ganda(): void
    {
        $names = [];
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if ($name !== null && $name !== '') {
                $this->assertNotContains($name, $names, "Nama route ganda ditemukan: {$name}");
                $names[] = $name;
            }
        }
    }
}
