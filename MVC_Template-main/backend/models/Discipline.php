<?php
require_once __DIR__ . '/DisciplineDAO.php';

class Discipline extends DisciplineDAO
{
    private ?int   $id_discipline;
    private string $libelle;
    private string $description;

    public function __construct(
        ?int $id_discipline = null,
        string $libelle = '',
        string $description = ''
    ) {
        parent::__construct();
        $this->id_discipline = $id_discipline;
        $this->libelle       = $libelle;
        $this->description   = $description;
    }

    public function getIdDiscipline(): ?int  { return $this->id_discipline; }
    public function getLibelle(): string     { return $this->libelle; }
    public function getDescription(): string { return $this->description; }

    public function toArray(): array
    {
        return [
            'id_discipline' => $this->id_discipline,
            'libelle'       => $this->libelle,
            'description'   => $this->description,
        ];
    }
}