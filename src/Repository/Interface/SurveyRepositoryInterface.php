<?php

declare(strict_types=1);

namespace App\Repository\Interface;

use App\Entity\Survey;

interface SurveyRepositoryInterface
{
    public function save(Survey $survey, bool $flush = true): void;

    public function remove(Survey $survey, bool $flush = true): void;
}
