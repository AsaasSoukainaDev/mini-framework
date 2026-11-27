
<?php

require_once dirname(__DIR__) . '/services/DisciplineService.php';

class DisciplineController
{
    private DisciplineService $service;

    public function __construct()
    {
        $this->service = new DisciplineService();
    }

    public function handleRequest(): void
    {
        header('Content-Type: application/json');

        try {
            $method = $_SERVER['REQUEST_METHOD'];

            if ($method === 'GET') {
                echo json_encode($this->service->listerDisciplines());
            } 
            elseif ($method === 'POST') {
                $input = json_decode(file_get_contents('php://input'), true);
                echo json_encode($this->service->ajouterDiscipline($input));
            } 
            else {
                http_response_code(405);
                echo json_encode(['message' => 'Méthode non autorisée']);
            }

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
}
