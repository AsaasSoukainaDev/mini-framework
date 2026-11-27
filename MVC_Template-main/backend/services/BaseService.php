<?php
abstract class BaseService
{
    protected function validateLibelle(string $libelle): void
    {
        if (mb_strlen(trim($libelle)) < 4) {
            throw new InvalidArgumentException("Le libellé doit contenir au moins 4 caractères");
        }
    }
}