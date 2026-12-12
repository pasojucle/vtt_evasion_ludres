<?php

declare(strict_types=1);

namespace App\State\RegistrationStep\Provider;

use App\Core\Contract\Filter\FilterConfigInterface;
use App\Core\Contract\Provider\FilterInitializerInterface;
use App\Core\Contract\Provider\ListProviderInterface;
use App\Core\Dto\HandlerContext;
use App\Core\Filter\FilterHydratorTrait;
use App\Dto\Enum\RegistrationOutput;
use App\Dto\Enum\RegistrationType;
use App\Dto\Filter\AbstractFilter;
use App\Dto\Filter\RegistrationStepFilter;
use App\Dto\View\ListGroupView;
use App\Entity\Enum\DisplayModeEnum;
use App\Entity\Enum\LicenceCategoryEnum;
use App\Entity\RegistrationStep;
use App\Mapper\RegistrationStep\RegistrationStepListMapper;
use App\Repository\RegistrationStepRepository;
use Doctrine\ORM\QueryBuilder;

/**
 * @implements ListProviderInterface<RegistrationStepFilter>
 * @implements FilterInitializerInterface<RegistrationStepFilter>
 */
class RegistrationStepListProvider implements ListProviderInterface, FilterInitializerInterface
{
    use FilterHydratorTrait;

    private const ALL_DISPLAY_MODES = [
        DisplayModeEnum::SCREEN,
        DisplayModeEnum::SCREEN_AND_FILE,
        DisplayModeEnum::FILE,
        DisplayModeEnum::FILE_AND_LINK,
    ];

    public function __construct(
        private RegistrationStepRepository $registrationStepRepository,
        private RegistrationStepListMapper $mapper,
    ) {
    }

    public function getCollection(AbstractFilter $filter, FilterConfigInterface $filterConfig, HandlerContext $context): ListGroupView
    {
        $isTrial = $this->isTrial($filter->type);

        $registrationSteps = $this->getQueryBuilder($filter, $isTrial)->getQuery()->getResult();

        return $this->mapper->mapToView(
            $this->getRegistrationStepsByBroup($registrationSteps),
            $context,
            $filter,
            $filterConfig,
            $isTrial,
        );
    }

    /**
     * @param RegistrationStepFilter $filter
     */
    public function initializeFilters(AbstractFilter $filter, ?HandlerContext $context): void
    {
        if (null === $filter->type) {
            $filter->type = RegistrationType::SCHOOL_TRIAL;
        }
    }

    private function getQueryBuilder(RegistrationStepFilter $filter, bool $isTrial): QueryBuilder
    {
        $qb = $this->registrationStepRepository->getRegistrationStepQuery();

        $this->registrationStepRepository->filterCategory($qb, $this->resolveCategories($filter->type));

        $displayModes = $this->resolveDisplayModes($filter->output);
        if ($isTrial) {
            $this->registrationStepRepository->filterTrialDisplayMode($qb, $displayModes);

            return $qb;
        }

        $this->registrationStepRepository->filterYearlyDisplayMode($qb, $displayModes);

        return $qb;
    }

    private function getRegistrationStepsByBroup(array $registrationSteps): array
    {
        $groups = [];
        /** @var RegistrationStep $step */
        foreach ($registrationSteps as $step) {
            $group = $step->getRegistrationStepGroup();
            $groupId = $group->getId();
            if (!array_key_exists($groupId, $groups)) {
                $groups[$groupId]['id'] = $group->getId();
                $groups[$groupId]['title'] = sprintf('%d - %s', $group->getOrderBy() + 1, $group->getTitle());
            }
            $groups[$groupId]['steps'][] = $step;
        }

        return $groups;
    }


    /**
     * @return list<LicenceCategoryEnum>
     */
    private function resolveCategories(?RegistrationType $type): array
    {
        $isSchool = in_array($type, [RegistrationType::SCHOOL_TRIAL, RegistrationType::SCHOOL_YEARLY], true);

        return $isSchool
            ? [LicenceCategoryEnum::SCHOOL, LicenceCategoryEnum::SCHOOL_AND_ADULT]
            : [LicenceCategoryEnum::ADULT, LicenceCategoryEnum::SCHOOL_AND_ADULT];
    }

    private function isTrial(?RegistrationType $type): bool
    {
        return in_array($type, [RegistrationType::SCHOOL_TRIAL, RegistrationType::ADULT_TRIAL], true);
    }

    /**
     * @return list<DisplayModeEnum>
     */
    private function resolveDisplayModes(?RegistrationOutput $output): array
    {
        if (null === $output) {
            return self::ALL_DISPLAY_MODES;
        }

        return match ($output) {
            RegistrationOutput::SCREEN => [DisplayModeEnum::SCREEN, DisplayModeEnum::SCREEN_AND_FILE],
            RegistrationOutput::FILE_PDF => [DisplayModeEnum::FILE, DisplayModeEnum::SCREEN_AND_FILE, DisplayModeEnum::FILE_AND_LINK],
        };
    }
}
