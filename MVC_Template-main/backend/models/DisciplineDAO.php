<?php
require_once dirname(__DIR__) . '/config/Database.php';

class DisciplineDAO
{
    protected ?PDO $db = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db;
    }

    protected function getDB(): PDO
    {
        if ($this->db === null) {
            $this->db = Database::getConnection();
        }
        return $this->db;
    }

    public function afficherTous(): array
    {
        return $this->getDB()
            ->query("SELECT * FROM discipline ORDER BY id_discipline ASC")
            ->fetchAll();
    }

    public function ajouter(string $libelle, string $description): bool
    {
        $stmt = $this->getDB()->prepare(
            "INSERT INTO discipline (libelle, description) VALUES (?, ?)"
        );
        return $stmt->execute([$libelle, $description]);
    }
}