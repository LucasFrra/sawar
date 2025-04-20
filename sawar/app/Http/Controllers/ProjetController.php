<?php

namespace App\Http\Controllers;

use App\Models\Projet;

class ProjetController extends BaseController
{
    protected string $model = Projet::class;

    public function index()
    {    
        return view('pages.projects.index');
    }

    public function projectIndex()
    {
        $userId = session('user_id');

        $data = Projet::getProjectsForUser($userId);

        return view('pages.projects.project', ["data" => $data]);
    }

    public function getCurrentProjects() {
        $userId = session('user_id');

        $projects = Projet::getProjectsForUser($userId);

        return response()->json($projects);
    }
}
