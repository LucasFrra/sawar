<?php

namespace App\Http\Controllers;

use App\Models\Projet;

class ProjetController extends BaseController
{
    protected string $model = Projet::class;

    public function index()
    {    
        return view('pages.project');
    }

    public function getCurrentProjects() {
        $userId = session('user_id');

        $projects = Projet::getProjectsForUser($userId);

        return response()->json($projects);
    }
}
