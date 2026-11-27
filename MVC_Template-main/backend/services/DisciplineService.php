<?php
require_once __DIR__ . '/BaseService.php';
require_once dirname(__DIR__) . '/models/Discipline.php';

class DisciplineService extends BaseService
{
    private Discipline $model;

    public function __construct()
    {
        $this->model = new Discipline();
    }

    public function listerDisciplines(): array
    {
        $rows = $this->model->afficherTous();

        return array_map(function ($row) {
            return [
                'id_discipline' => (int) $row['id_discipline'],
                'libelle'       => $row['libelle'],
                'description'   => $row['description'],
            ];
        }, $rows);
    }

    public function ajouterDiscipline(array $input): array
    {
        $libelle     = $input['libelle']     ?? '';
        $description = $input['description'] ?? '';

        // ✅ Exception dans BaseService
        $this->validateLibelle($libelle);

        $this->model->ajouter($libelle, $description);

        return ['success' => true, 'message' => 'Discipline ajoutée avec succès'];
    }
}