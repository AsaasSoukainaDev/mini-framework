<?php
// Plus tard : require_once dirname(__DIR__) . '/Services/CategorieService.php';

/** Contrôleur de démonstration pour le routage (voir ArticleController). */
class CategorieController
{
    public function index(): string
    {
        return 'CategorieController::index';
    }

    public function show(int $id): string
    {
        return "CategorieController::show({$id})";
    }

    public function store(): string
    {
        return 'CategorieController::store';
    }
}
