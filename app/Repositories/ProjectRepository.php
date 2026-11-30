<?php

namespace App\Repositories;

use App\Models\Project;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;


class ProjectRepository implements ProjectRepositoryInterface
{
    protected string $table = 'projects';

    public function getAll(int $perPage = 10): LengthAwarePaginator
    {
       return DB::table('projects')->where('deleted_at', '=', 0)
        ->orderByDesc('id')
        ->paginate($perPage);
     
    }

        public function checkProjectEligibility(int $projectId): array
        {
            $baseUrl = config('services.resource_eligibility.url');

            if (empty($baseUrl)) {
                throw new \RuntimeException(
                    'Resource Eligibility service URL is not found.'
                );
            }

            $response = Http::timeout(30)->get(
                rtrim($baseUrl, '/') . '/api/projects/' . $projectId . '/eligibility'
            );

            $response->throw();

            $result = $response->json();

            return $result['data'] ?? [];
        }


        public function getEligibleProjectsForEmployee(int $employeeId)
        {
            $projects = DB::table('projects')
                ->where('deleted_at', 0)
                ->orderByDesc('id')
                ->get();

            $eligibleProjects = [];

            foreach ($projects as $project) {

                // Call eligibility method from same repository
                $eligibility = $this->checkProjectEligibility(
                    (int) $project->id
                );

                $eligibleEmployees = collect(
                    $eligibility['eligible'] ?? []
                );

                $isEligible = $eligibleEmployees->contains(
                    function ($employee) use ($employeeId) {
                        return (int) ($employee['employeeId'] ?? 0)
                            === $employeeId;
                    }
                );

                if ($isEligible) {
                    $eligibleProjects[] = $project;
                }
            }

            return collect($eligibleProjects)->values();
        }

    public function findById(int $id): ?Project
    {
        return Project::find($id);
    }

    public function createProject(array $data):int
    {
        return DB::table($this->table)->insertGetId($data);
    }

    public function update(int $id, array $data): ?array
    {
        DB::table('projects')->where('id', $id)->update($data);

    return (array) DB::table('projects')
        ->where('id', $id)->first();
    }

    public function delete(int $id): bool
{
    return DB::table('projects')->where('id', $id)
        ->update([
            'deleted_at' => 1,
            'updated_at' => now(),
        ]) > 0;
}

 public function getDropdownProject(){
        return DB:: table('projects')->select('id', 'projectCode','projectName')->get();
    }

}