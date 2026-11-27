<?php
// Plus tard : require_once dirname(__DIR__) . '/Services/ArticleService.php';  (comme DisciplineController)

/**
 * Contrôleur de démonstration pour le routage.
 * Chaque action retourne un texte qui indique qu'elle a été appelée.
 * Plus tard : appeler ArticleService, puis View::render(...).
 */
class ArticleController
{
    public function index(): string
    {
        return 'ArticleController::index';
    }

    public function create(): string
    {
        return 'ArticleController::create';
    }

    public function store(): string
    {
        return 'ArticleController::store';
    }

    public function show(int $id): string
    {
        return "ArticleController::show({$id})";
    }

    public function edit(int $id): string
    {
        return "ArticleController::edit({$id})";
    }

    public function update(int $id): string
    {
        return "ArticleController::update({$id})";
    }

    public function delete(int $id): string
    {
        return "ArticleController::delete({$id})";
    }

    public function parCategorie(int $idCategorie): string
    {
        return "ArticleController::parCategorie({$idCategorie})";
    }
}
