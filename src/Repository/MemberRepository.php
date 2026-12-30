<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BikeRide;
use App\Entity\BoardRole;
use App\Entity\Cluster;
use App\Entity\Enum\AvailabilityEnum;
use App\Entity\Enum\LevelType;
use App\Entity\Enum\LicenceStateEnum;
use App\Entity\Level;
use App\Entity\Licence;
use App\Entity\Member;
use App\Entity\Session;
use App\Entity\Survey;
use App\Entity\SurveyResponse;
use App\Entity\User;
use App\Repository\Interface\MemberRepositoryInterface;
use App\Service\SeasonService;
use DateInterval;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @method Member|null find($id, $lockMode = null, $lockVersion = null)
 * @method Member|null findOneBy(array $criteria, array $orderBy = null)
 * @method Member[]    findAll()
 * @method Member[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class MemberRepository extends ServiceEntityRepository implements PasswordUpgraderInterface, MemberRepositoryInterface
{
    private SeasonService $seasonService;

    public function __construct(ManagerRegistry $registry, SeasonService $seasonService)
    {
        parent::__construct($registry, Member::class);
        $this->seasonService = $seasonService;
    }

    public function save(Member $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Member $entity, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Used to upgrade (rehash) the member's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $member, string $newEncodedPassword): void
    {
        if (!$member instanceof Member) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', \get_class($member)));
        }

        $member->setPassword($newEncodedPassword);
        $this->getEntityManager()->persist($member);
        $this->getEntityManager()->flush();
    }

    public function findMemberQuery(?array $filters): QueryBuilder
    {
        $qb = $this->createQuery();
        $isYearlyLicence = true;
        if (!empty($filters)) {
            if (array_key_exists('is_yearly_licence', $filters)) {
                $isYearlyLicence = (bool) $filters['is_yearly_licence'];
            }
            if (isset($filters['query'])) {
                $this->addCriteriaByName($qb, $filters['query']);
            }
            if (array_key_exists('member', $filters) && $filters['member'] instanceof Member) {
                $this->addCriteriaByUser($qb, $filters['member']);
            }
            if (isset($filters['levels'])) {
                $this->addCriteriaByLevel($qb, $filters['levels']);
            }
            if (isset($filters['status']) && 1 === preg_match('#^SEASON_(\d{4})$#', $filters['status'], $matches)) {
                $this->addCriteriaBySeason($qb, (int) $matches[1]);
            }
            if (array_key_exists('season', $filters)) {
                $season = (1 === preg_match('#^(SEASON_(\d{4})|(\d+))$#', $filters['season'], $matches))
                    ? (int) sprintf('%s%s', $matches[2], array_key_exists(3, $matches) ? $matches[3] : '')
                    : $filters['season'];
                match ($season) {
                    $this->seasonService::MIN_SEASON_TO_TAKE_PART => $this->addCriteriaGteSeason($qb),
                    Licence::FILTER_IN_PROCESSING => $this->addCriteriaByLicenceStatus($qb, 'addCriteriaTestinInProgress', $isYearlyLicence),
                    Licence::FILTER_TESTING_IN_PROGRESS => $this->addCriteriaByLicenceStatus($qb, 'addCriteriaTestinInProgress', $isYearlyLicence),
                    default => $this->addCriteriaBySeason($qb, $season),
                };
            }
            if (isset($filters['permission']) && !empty($filters['permission'])) {
                $this->addCriteriaByPermission($qb, $filters['permission']);
            }
            if (isset($filters['bikeRide'])) {
                $this->addCriteriaWithNoSession($qb, (int) $filters['bikeRide']);
            }
        }

        if ($isYearlyLicence) {
            $this->addCriteriaMember($qb);
        }

        return $this->orderByASC($qb);
    }

    private function addCriteriaByPermission(QueryBuilder $qb, array $permissions): void
    {
        $qb
            ->leftJoin('m.memberPermissions', 'up')
            ->andWhere(
                $qb->expr()->in('up.permission', ':permissions'),
            )
            ->setParameter('permissions', $permissions)
        ;
    }

    private function addCriteriaByLicenceStatus(QueryBuilder $qb, string $criteria, bool &$isFinalLicence): void
    {
        $currentSeason = $this->seasonService->getCurrentSeason();
        $isFinalLicence = false;
        $this->$criteria($qb, $currentSeason);
    }

    private function addCriteriaWithNoSession(QueryBuilder $qb, int $bikeRideId): QueryBuilder
    {
        $usersWithSession = $this->getEntityManager()->createQueryBuilder()
            ->select('userwithsession.id')
            ->from(Session::class, 'session')
            ->join('session.cluster', 'cluster')
            ->join('session.user', 'userwithsession')
            ->join('cluster.bikeRide', 'bikeRide')
            ->andWhere(
                (new Expr())->eq('bikeRide.id', ':bikeRideId')
            );
        
        return $qb->andWhere(
            $qb->expr()->notIn('m.id', $usersWithSession->getDQL())
        )
            ->setParameter('bikeRideId', $bikeRideId);
    }

    public function findCoverageQuery(?array $filters): QueryBuilder
    {
        $currentSeason = $this->seasonService->getCurrentSeason();
        $qb = $this->createQuery();
        if (isset($filters['query'])) {
            $this->addCriteriaByName($qb, $filters['query']);
        }
        if (!empty($filters['member'])) {
            $this->addCriteriaByUser($qb, $filters['member']);
        }
        if (isset($filters['levels'])) {
            $this->addCriteriaByLevel($qb, $filters['levels']);
        }
        
        $this->addCriteriaBySeason($qb, $currentSeason);
        $this->addCriteriaMember($qb);

        $qb->andWhere(
            $qb->expr()->eq('li.currentSeasonForm', ':currentSeasonForm')
        )
            ->setParameter('currentSeasonForm', false)
        ;

        return $this->orderByASC($qb);
    }

    private function createQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('m')
            ->join('m.identity', 'i')
            ->join('m.licences', 'li')
            ->leftJoin('m.level', 'l')
        ;
    }

    private function orderByASC(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->orderBy('i.name', 'ASC')
        ;
    }

    private function addCriteriaByName(QueryBuilder &$qb, string $fullName): void
    {
        $qb->andWhere(
            $qb->expr()->orX(
                $qb->expr()->like('LOWER(i.name)', ':fullname'),
                $qb->expr()->like('LOWER(i.firstName)', ':fullname'),
            )
        )
        ->setParameter('fullname', sprintf('%%%s%%', strtolower($fullName)));
        ;
    }

    private function addCriteriaByUser(QueryBuilder &$qb, Member $member): void
    {
        $qb->andWhere(
            $qb->expr()->eq('m', ':member')
        )
        ->setParameter('member', $member)
        ;
    }

    private function addCriteriaByLevel(QueryBuilder &$qb, array $filterLevels): void
    {
        $types = [];
        $levels = [];
        $isBoardmember = false;
        if (!empty($filterLevels)) {
            foreach ($filterLevels as $level) {
                switch ($level) {
                    case Level::TYPE_ALL_MEMBER:
                        $types[] = LevelType::SCHOOL;
                        break;
                    case Level::TYPE_ALL_FRAME:
                        $types[] = LevelType::FRAME;
                        break;
                    case Level::TYPE_BOARD_MEMBER:
                        $isBoardmember = true;
                        break;
                    default:
                        $levels[] = $level;
                }
            }
        }
        $orX = $qb->expr()->orX();
        if (!empty($levels)) {
            $orX->add($qb->expr()->in('m.level', ':levels'));
            $qb
                ->setParameter('levels', $levels)
                ;
        }

        if (!empty($types)) {
            $orX->add($qb->expr()->in('l.type', ':types'));
            $qb->setParameter('types', $types);
        }

        if ($isBoardmember) {
            $orX->add($qb->expr()->isNotNull('m.boardRole'));
        }

        if (0 < $orX->count()) {
            $qb->andWhere($orX);
        }
    }

    private function addCriteriaBySeason(QueryBuilder &$qb, int $season): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->orX(
                    $qb->expr()->neq('li.state', ':trialPending'),
                    $qb->expr()->neq('li.state', ':yearlyPending'),
                )
            )
            ->setParameter('season', $season)
            ->setParameter('trialPending', LicenceStateEnum::TRIAL_FILE_PENDING)
            ->setParameter('yearlyPending', LicenceStateEnum::YEARLY_FILE_PENDING)
        ;
    }

    private function addCriteriaRegistrationBySeason(QueryBuilder &$qb, int $season): void
    {
        $qb
            ->orWhere(
                $qb->expr()->andX(
                    $qb->expr()->eq('li.state', ':stateYearlySubmitted'),
                    $qb->expr()->eq('li.season', ':season')
                ),
                $qb->expr()->andX(
                    $qb->expr()->orX(
                        $qb->expr()->eq('li.state', ':stateTrialSubmitted'),
                        $qb->expr()->eq('li.state', ':stateTrialValidated'),
                    ),
                    $qb->expr()->eq('li.season', ':season')
                ),
            )
            ->setParameter('season', $season)
            ->setParameter('stateTrialSubmitted', LicenceStateEnum::TRIAL_FILE_SUBMITTED)
            ->setParameter('stateTrialValidated', LicenceStateEnum::TRIAL_FILE_RECEIVED)
            ->setParameter('stateYearlySubmitted', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
        ;
    }

    private function addCriteriaGteSeason(QueryBuilder &$qb): void
    {
        $qb
            ->groupBy('m.id')
            ->andHaving(
                $qb->expr()->gte($qb->expr()->max('li.season'), ':minSeasonToTakePart')
            )
            ->setParameter('minSeasonToTakePart', $this->seasonService->getMinSeasonToTakePart())
        ;
    }

    private function addCriteriaMember(QueryBuilder &$qb): void
    {
        $qb
            ->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->eq('li.state', ':yearlyValid'),
                    $qb->expr()->eq('li.state', ':yearlySentToFederation'),
                    $qb->expr()->eq('li.state', ':expired'),
                )
            )
            ->setParameter('yearlyValid', LicenceStateEnum::YEARLY_FILE_RECEIVED)
            ->setParameter('yearlySentToFederation', LicenceStateEnum::YEARLY_FILE_REGISTRED)
            ->setParameter('expired', LicenceStateEnum::EXPIRED)
        ;
    }

    private function addCriteriaNew(QueryBuilder &$qb, int $season): void
    {
        $usersWhithOnlyOneLicence = $this->getEntityManager()->createQueryBuilder()
            ->select('user')
            ->from(User::class, 'user')
            ->join('user.licences', 'userLicence')
            ->groupBy('user.id')
            ->andHaving(
                $qb->expr()->eq($qb->expr()->count('userLicence.id'), 1),
                $qb->expr()->eq($qb->expr()->max('userLicence.season'), ':season'),
            );

        $qb
            ->andWhere(
                $qb->expr()->eq('li.state', ':statusNew'),
                $qb->expr()->in('m', $usersWhithOnlyOneLicence->getDQL()),
            )
            ->setParameter('statusNew', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
            ->setParameter('season', $season)
            ->orderBy('i.name', 'ASC')
        ;
    }

    private function addCriteriaRenew(QueryBuilder &$qb, int $season): void
    {
        $usersWhithMoreThanLicence = $this->getEntityManager()->createQueryBuilder()
            ->select('user')
            ->from(User::class, 'user')
            ->join('user.licences', 'userLicence')
            ->groupBy('user.id')
            ->andHaving(
                $qb->expr()->gt($qb->expr()->count('userLicence.id'), 1),
            );

        $qb
            ->andWhere(
                $qb->expr()->eq('li.state', ':statusRenew'),
                $qb->expr()->in('m', $usersWhithMoreThanLicence->getDQL()),
                $qb->expr()->eq('li.season', ':season'),
            )
            ->setParameter('statusRenew', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
            ->setParameter('season', $season)
            ->orderBy('i.name', 'ASC')
        ;
    }

    private function addCriteriaWaitingRenew(QueryBuilder &$qb, int $currentSeason): void
    {
        $usersWhithCurrentSeasonLicence = $this->getEntityManager()->createQueryBuilder()
            ->select('user')
            ->from(User::class, 'user')
            ->join('user.licences', 'userLicence')
            ->andWhere(
                $qb->expr()->eq('userLicence.season', ':currentSeason'),
                $qb->expr()->orX(
                    $qb->expr()->eq('userLicence.state', ':stateSubmitted'),
                    $qb->expr()->eq('userLicence.state', ':stateValidated'),
                    $qb->expr()->eq('userLicence.state', ':stateSentToFederation'),
                )
            );

        $qb
            ->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->eq('li.state', ':stateValidated'),
                    $qb->expr()->eq('li.state', ':stateSentToFederation'),
                    $qb->expr()->eq('li.state', ':stateExpired'),
                ),
                $qb->expr()->eq('li.season', ':previousSeason'),
                $qb->expr()->notIn('m', $usersWhithCurrentSeasonLicence->getDQL()),
            )
            ->setParameter('previousSeason', $currentSeason - 1)
            ->setParameter('currentSeason', $currentSeason)
            ->setParameter('stateSubmitted', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
            ->setParameter('stateValidated', LicenceStateEnum::YEARLY_FILE_RECEIVED)
            ->setParameter('stateSentToFederation', LicenceStateEnum::YEARLY_FILE_REGISTRED)
            ->setParameter('stateExpired', LicenceStateEnum::EXPIRED)
            ->orderBy('i.name', 'ASC')
        ;
    }

    private function addCriteriaTestinInProgress(QueryBuilder &$qb, int $season): void
    {
        $usersWithSessionsPresent = $this->getEntityManager()->createQueryBuilder()
            ->select('sessionsinprogresspresent.id')
            ->from(Session::class, 'sessionsinprogresspresent')
            ->join('sessionsinprogresspresent.user', 'userinprogresspresent')
            ->groupBy('userinprogresspresent.id')
            ->andWhere(
                $qb->expr()->eq('sessionsinprogresspresent.isPresent', 1)
            )
            ->andHaving(
                $qb->expr()->lt($qb->expr()->count('sessionsinprogresspresent.id'), 3)
            );
        $usersWithSessions = $this->getEntityManager()->createQueryBuilder()
            ->select('userinprogress.id')
            ->from(Session::class, 'sessionsinprogress')
            ->join('sessionsinprogress.user', 'userinprogress')
            ->groupBy('userinprogress.id')
            ->andHaving(
                $qb->expr()->lt($qb->expr()->count('sessionsinprogress.id'), 3)
            );
        $qb
            ->leftjoin('m.sessions', 's')
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->orX(
                    $qb->expr()->eq('li.state', ':trialSubmitted'),
                    $qb->expr()->eq('li.state', ':trialReceived'),
                ),
                $qb->expr()->orX(
                    $qb->expr()->isNull('s'),
                    $qb->expr()->in('m.id', $usersWithSessions->getDQL()),
                    $qb->expr()->in('m.id', $usersWithSessionsPresent->getDQL())
                )
            )
            ->setParameter('season', $season)
            ->setParameter('trialSubmitted', LicenceStateEnum::TRIAL_FILE_SUBMITTED)
            ->setParameter('trialReceived', LicenceStateEnum::TRIAL_FILE_RECEIVED)
        ;
    }

    private function addCriteriaToRegister(QueryBuilder &$qb, int $season): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->eq('li.state', ':yearlyReceived'),
            )
            ->setParameter('season', $season)
            ->setParameter('yearlyReceived', LicenceStateEnum::YEARLY_FILE_RECEIVED)
        ;
    }

    private function addCriteriaInProcessing(QueryBuilder &$qb, int $season): void
    {
        $qb
            ->leftjoin('m.sessions', 's')
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->orx(
                    $qb->expr()->eq('li.state', ':stateTrialPending'),
                    $qb->expr()->eq('li.state', ':stateYearlyPending'),
                )
            )
            ->setParameter('season', $season)
            ->setParameter('stateTrialPending', LicenceStateEnum::TRIAL_FILE_PENDING)
            ->setParameter('stateYearlyPending', LicenceStateEnum::YEARLY_FILE_PENDING)
        ;
    }

    private function addCriteriaTestinComplete(QueryBuilder &$qb, int $season): void
    {
        // $usersWithSessions = $this->getEntityManager()->createQueryBuilder()
        //     ->select('userinprogress.id')
        //     ->from(Session::class, 'sessionsinprogress')
        //     ->join('sessionsinprogress.member', 'userinprogress')
        //     ->groupBy('userinprogress.id')
        //     ->andWhere(
        //         $qb->expr()->eq('sessionsinprogress.isPresent', 1)
        //     )
        //     ->andHaving(
        //         $qb->expr()->gt($qb->expr()->count('sessionsinprogress.id'), 2)
        //     );
        $qb
            ->leftjoin('m.sessions', 's')
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->eq('li.state', ':trialValidate'),
                // $qb->expr()->orx(
                //     $qb->expr()->eq('li.state', ':trialSubmitted'),
                //     $qb->expr()->eq('li.state', ':trialValidate'),
                // ),
                // $qb->expr()->in('m.id', $usersWithSessions->getDQL())
            )
            ->setParameter('season', $season)
            // ->setParameter('trialSubmitted', LicenceStateEnum::TRIAL_FILE_SUBMITTED)
            // ->setParameter('trialValidate', LicenceStateEnum::TRIAL_FILE_RECEIVED)
            ->setParameter('trialValidate', LicenceStateEnum::TRIAL_COMPLETED)
        ;
    }

    public function findNextId(): int
    {
        try {
            $result = $this->createQueryBuilder('m')
                ->select('m, MAX(m.id) as idMax')
                ->getQuery()
                ->getSingleResult()
            ;
            $maxId = (int) $result['idMax'];

            return ++$maxId;
        } catch (NoResultException $e) {
            return 0;
        }
    }

    public function findByFullName(?string $fullName, ?bool $hasCurrentSeason = false): array
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.identity', 'i')
        ;
        if (null !== $fullName) {
            $qb->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->like('LOWER(i.name)', $qb->expr()->literal('%' . strtolower($fullName) . '%')),
                    $qb->expr()->like('LOWER(i.firstName)', $qb->expr()->literal('%' . strtolower($fullName) . '%')),
                )
            );
        }

        if (true === $hasCurrentSeason) {
            $currentSeason = $this->seasonService->getCurrentSeason();
            $qb->leftJoin('m.licences', 'l')
                ->andWhere(
                    $qb->expr()->eq('l.season', ':currentSeason')
                )
                ->setParameter('currentSeason', $currentSeason)
            ;
        }

        return $qb
            ->orderBy('i.name')
            ->getQuery()
            ->getResult()
        ;
    }

    // public function findUserLicenceInProgressQuery(?array $filters): QueryBuilder
    // {
    //     $currentSeason = $this->seasonService->getCurrentSeason();

    //     $qb = $this->createQueryBuilder('m')
    //         ->innerJoin('m.identities', 'i')
    //         ->innerJoin('m.licences', 'li')
    //     ;
    //     if (null !== $filters && array_key_exists('isFinal', $filters) && null !== $filters['isFinal']) {
    //         $qb->andWhere(
    //             $qb->expr()->eq('li.final', ':isFinal')
    //         )
    //             ->setParameter('isFinal', $filters['isFinal'])
    //         ;
    //     }

    //     return $qb
    //         ->andWhere(
    //             $qb->expr()->isNull('i.kinship'),
    //             $qb->expr()->orx(
    //                 $qb->expr()->eq('li.status', ':stateTrialPending'),
    //                 $qb->expr()->eq('li.status', ':stateYearlyPending'),
    //             ),
    //             $qb->expr()->eq('li.season', ':season'),
    //         )
    //         ->setParameter('stateTrialPending', LicenceStateEnum::TRIAL_FILE_PENDING)
    //         ->setParameter('stateYearlyPending', LicenceStateEnum::YEARLY_FILE_PENDING)
    //         ->setParameter('season', $currentSeason)
    //         ->orderBy('i.name', 'ASC')
    //         ;
    // }

    public function findlicenceInProgressQuery(?array $filters): QueryBuilder
    {
        $currentSeason = $this->seasonService->getCurrentSeason();
        $qb = $this->createQuery();

        if (!empty($filters)) {
            if (isset($filters['fullName'])) {
                $this->addCriteriaByName($qb, $filters['fullName']);
            }
            if (isset($filters['member'])) {
                $this->addCriteriaByUser($qb, $filters['member']);
            }
            if (isset($filters['query'])) {
                $this->addCriteriaByName($qb, $filters['query']);
            }
            if (isset($filters['levels'])) {
                $this->addCriteriaByLevel($qb, $filters['levels']);
            }
            if (isset($filters['status'])) {
                match ((int) $filters['status']) {
                    Licence::FILTER_TESTING_IN_PROGRESS => $this->addCriteriaTestinInProgress($qb, $currentSeason),
                    Licence::FILTER_TESTING_COMPLETE => $this->addCriteriaTestinComplete($qb, $currentSeason),
                    Licence::FILTER_NEW => $this->addCriteriaNew($qb, $currentSeason),
                    Licence::FILTER_RENEW => $this->addCriteriaRenew($qb, $currentSeason),
                    Licence::FILTER_WAITING_RENEW => $this->addCriteriaWaitingRenew($qb, $currentSeason),
                    Licence::FILTER_IN_PROCESSING => $this->addCriteriaInProcessing($qb, $currentSeason),
                    Licence::FILTER_TO_REGISTER => $this->addCriteriaToRegister($qb, $currentSeason),
                    default => $this->addCriteriaRegistrationBySeason($qb, $currentSeason),
                };
            }
        }
        if (array_key_exists('status', $filters) && null === $filters['status']) {
            $this->addCriteriaRegistrationBySeason($qb, $currentSeason);
        }

        return $this->orderByASC($qb);
    }

    public function findMinorAndTesting(): array
    {
        $qb = $this->createQueryBuilder('m')
            ->innerJoin('m.identitiy', 'i')
            ->innerJoin('m.licences', 'l')
        ;

        $limit = new DateTime();
        $limit->sub(new DateInterval('P18Y'));

        return $qb->andWhere(
            $qb->expr()->gte('i.birthDate', ':limit'),
            $qb->expr()->gte('l.season', ':season'),
        )
            ->setParameter('limit', $limit)
            ->setParameter('season', 2021)
            ->orderBy('i.name')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findFramers(array $filters): QueryBuilder
    {
        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.sessions', 's')
            ->leftJoin('m.level', 'l')
            ->join('m.identity', 'i')
            ->join('m.licences', 'li');

        if (!empty($filters)) {
            if (array_key_exists('query', $filters) && null !== $filters['query']) {
                $this->addCriteriaByName($qb, $filters['query']);
            }
            if (!empty($filters['member'])) {
                $this->addCriteriaByUser($qb, $filters['member']);
            }
        }

        $this->addCriteriaGteSeason($qb);

        return $qb
            ->andWhere(
                (new Expr())->eq('l.type', ':levelType'),
            )
            ->setParameter('levelType', LevelType::FRAME)
            ->orderBy('i.name', 'ASC')
            ;
    }

    public function findByNumberLicenceOrFullName(string $query): array
    {
        return $this->createQueryBuilder('m')
        ->leftJoin('m.identity', 'i')
        ->orWhere(
            (new Expr())->like('LOWER(m.licenceNumber)', ':query'),
            (new Expr())->like('LOWER(i.name)', ':query'),
            (new Expr())->like('LOWER(i.firstName)', ':query'),
        )
        ->setParameters(new ArrayCollection([
            new Parameter('query', '%' . strtolower($query) . '%'),
        ]))
        ->orderBy('m.licenceNumber', 'ASC')
        ->getQuery()
        ->getResult()
        ;
    }

    public function findAllAsc(): array
    {
        return $this->createQueryBuilder('m')
        ->leftJoin('m.identity', 'i')
        ->andWhere(
            (new Expr())->eq('m.protected', 0)
        )
        ->orderBy('m.licenceNumber', 'ASC')
        ->getQuery()
        ->getResult()
        ;
    }

    public function removeBoardRole(BoardRole $boardRole): void
    {
        $this->getEntityManager()->createQueryBuilder()
            ->update(Member::class, 'm')
            ->set('m.boardRole', ':null')
            ->where(
                (new Expr())->eq('m.boardRole', ':boardRole')
            )
            ->setParameters(new ArrayCollection([
                new Parameter('null', null),
                new Parameter('boardRole', $boardRole)
            ]))
            ->getQuery()
            ->execute();
    }

    public function findAllByCurrentSeason(): array
    {
        $season = $this->seasonService->getCurrentSeason();

        return $this->createQueryBuilder('m')
            ->leftJoin('m.licences', 'li')
            ->andWhere(
                (new Expr())->eq('li.season', ':season')
            )
            ->setParameter('season', $season)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findAllMemberByCurrentSeason(): array
    {
        $season = $this->seasonService->getCurrentSeason();

        return $this->createQueryBuilder('m')
            ->join('m.licences', 'li')
            ->join('m.level', 'le')
            ->andWhere(
                (new Expr())->eq('li.season', ':season'),
                (new Expr())->neq('le.type', ':levelType'),
            )
            ->setParameters(new ArrayCollection([
                new Parameter('season', $season),
                new Parameter('levelType', LevelType::FRAME)
            ]))
            ->getQuery()
            ->getResult()
        ;
    }

    public function findNewRegisteredBySeason(int $season): array|string
    {
        $currentSeasonUsers = $this->getEntityManager()->createQueryBuilder()
            ->select('lcsu.id')
            ->from(Licence::class, 'lcs')
            ->leftJoin('lcs.user', 'lcsu')
            ->andWhere(
                (new Expr())->eq('lcs.season', ':season'),
                (new Expr())->orX(
                    (new Expr())->eq('lcs.state', ':yearlySubmitted'),
                    (new Expr())->eq('lcs.state', ':yearlyValidated'),
                    (new Expr())->eq('lcs.state', ':yearlySentToFederation'),
                )
            );

        $lastSeasonUsers = $this->getEntityManager()->createQueryBuilder()
            ->select('llsu.id')
            ->from(Licence::class, 'lls')
            ->leftJoin('lls.user', 'llsu')
            ->andWhere(
                (new Expr())->eq('lls.season', ':lastSeason'),
            );

        return $this->createQueryBuilder('m')
            ->join('m.identity', 'i')
            ->andWhere(
                (new Expr())->in('m.id', $currentSeasonUsers->getDQL()),
                (new Expr())->notIn('m.id', $lastSeasonUsers->getDQL()),
            )
            ->setParameters(new ArrayCollection([
                new Parameter('season', $season),
                new Parameter('lastSeason', $season - 1),
                new Parameter('yearlySubmitted', LicenceStateEnum::YEARLY_FILE_SUBMITTED),
                new Parameter('yearlyValidated', LicenceStateEnum::YEARLY_FILE_RECEIVED),
                new Parameter('yearlySentToFederation', LicenceStateEnum::YEARLY_FILE_REGISTRED),
            ]))
            ->groupBy('m.id')
            ->getQuery()
            ->getResult();
    }

    public function findUnRegisteredBySeason(int $season): array|string
    {
        $currentSeasonUsers = $this->getEntityManager()->createQueryBuilder()
        ->select('lcsu.id')
        ->from(Licence::class, 'lcs')
        ->leftJoin('lcs.user', 'lcsu')
        ->andWhere(
            (new Expr())->eq('lcs.season', ':season'),
        );

        $lastSeasonUsers = $this->getEntityManager()->createQueryBuilder()
        ->select('llsu.id')
        ->from(Licence::class, 'lls')
        ->leftJoin('lls.user', 'llsu')
        ->andWhere(
            (new Expr())->eq('lls.season', ':lastSeason'),
            (new Expr())->orX(
                (new Expr())->eq('lls.state', ':yearlySubmitted'),
                (new Expr())->eq('lls.state', ':yearlyValidated'),
                (new Expr())->eq('lls.state', ':yearlySentToFederation'),
                (new Expr())->eq('lls.state', ':expired'),
            )
        );

        return $this->createQueryBuilder('m')
            ->join('m.identity', 'i')
            ->andWhere(
                (new Expr())->notIn('m.id', $currentSeasonUsers->getDQL()),
                (new Expr())->in('m.id', $lastSeasonUsers->getDQL()),
            )
            ->setParameters(new ArrayCollection([
                new Parameter('season', $season),
                new Parameter('lastSeason', $season - 1),
                new Parameter('yearlySubmitted', LicenceStateEnum::YEARLY_FILE_SUBMITTED),
                new Parameter('yearlyValidated', LicenceStateEnum::YEARLY_FILE_RECEIVED),
                new Parameter('yearlySentToFederation', LicenceStateEnum::YEARLY_FILE_REGISTRED),
                new Parameter('expired', LicenceStateEnum::EXPIRED),

            ]))
            ->groupBy('m.id')
            ->getQuery()
            ->getResult();
    }

    
    public function findReRegisteredBySeason(int $season): array|string
    {
        $currentSeasonUsers = $this->getEntityManager()->createQueryBuilder()
        ->select('lcsu.id')
        ->from(Licence::class, 'lcs')
        ->leftJoin('lcs.user', 'lcsu')
        ->andWhere(
            (new Expr())->eq('lcs.season', ':season'),
        );

        $lastSeasonUsers = $this->getEntityManager()->createQueryBuilder()
        ->select('llsu.id')
        ->from(Licence::class, 'lls')
        ->leftJoin('lls.user', 'llsu')
        ->andWhere(
            (new Expr())->eq('lls.season', ':lastSeason'),
            (new Expr())->orX(
                (new Expr())->eq('lls.state', ':yearlySubmitted'),
                (new Expr())->eq('lls.state', ':yearlyValidated'),
                (new Expr())->eq('lls.state', ':yearlySentToFederation'),
                (new Expr())->eq('lls.state', ':expired'),
            )
        );

        return $this->createQueryBuilder('m')
            ->join('m.identity', 'i')
            ->andWhere(
                (new Expr())->in('m.id', $currentSeasonUsers->getDQL()),
                (new Expr())->in('m.id', $lastSeasonUsers->getDQL()),
            )
            ->setParameters(new ArrayCollection([
                new Parameter('season', $season),
                new Parameter('lastSeason', $season - 1),
                new Parameter('yearlySubmitted', LicenceStateEnum::YEARLY_FILE_SUBMITTED),
                new Parameter('yearlyValidated', LicenceStateEnum::YEARLY_FILE_RECEIVED),
                new Parameter('yearlySentToFederation', LicenceStateEnum::YEARLY_FILE_REGISTRED),
                new Parameter('expired', LicenceStateEnum::EXPIRED),
            ]))
            ->groupBy('m.id')
            ->getQuery()
            ->getResult();
    }

    public function findOneByLicenceNumber(string $licenceNumber): ?Member
    {
        try {
            return $this->createQueryBuilder('m')
                ->andWhere(
                    (new Expr())->eq('m.licenceNumber', ':licenceNumber')
                )
                ->setParameter('licenceNumber', $licenceNumber)
                ->getQuery()
                ->getOneOrNullResult();
        } catch (NonUniqueResultException) {
            return null;
        }
    }

    public function getMemberQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.identity', 'i')->addSelect('i')
            ->leftJoin('m.level', 'le')->addSelect('le')
            ->innerJoin('m.licences', 'li')->addSelect('li')
        ;
    }
    
    public function filterSeason(QueryBuilder $qb, int $season): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('li.season', ':season')
            )
            ->setParameter('season', $season);
    }
    
    public function filterLicenceYearly(QueryBuilder $qb): void
    {
        $qb
            ->andWhere(
                $qb->expr()->like('li.state', ':yearly')
            )
            ->setParameter('yearly', 'yearly%');
    }
    
    public function filterMember(QueryBuilder $qb, int $id): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('m.id', ':id')
            )
            ->setParameter('id', $id);
    }
    
    public function filterPermission(QueryBuilder $qb, array $permissions): void
    {
        $qb
            ->leftJoin('m.memberPermissions', 'up')
            ->andWhere(
                $qb->expr()->in('up.permission', ':permissions'),
            )
            ->setParameter('permissions', $permissions)
        ;
    }

    public function filterLevels(QueryBuilder $qb, array $types, array $ids): void
    {
        $orX = $qb->expr()->orX();

        if (!empty($types)) {
            $orX->add($qb->expr()->in('le.type', ':types'));
            $qb->setParameter('types', $types);
        }

        if (!empty($ids)) {
            $orX->add($qb->expr()->in('le.id', ':ids'));
            $qb->setParameter('ids', $ids);
        }

        if ($orX->count() > 0) {
            $qb
                ->andWhere($orX);
        }
    }

    public function filterBoardMember(QueryBuilder $qb, bool $isBoadMember): void
    {
        $qb->andWhere(
            ($isBoadMember)
            ? $qb->expr()->isNotNull('m.boardRole')
            : $qb->expr()->isNull('m.boardRole')
        );
    }

    public function filterSort(QueryBuilder $qb, string $sort): void
    {
        $direction = strtoupper($sort) === 'ASC' ? 'ASC' : 'DESC';
        $qb
            ->orderBy('i.name', $direction);
    }

    public function filterTestinInProgress(QueryBuilder $qb, int $season): void
    {
        $usersWithSessionsPresent = $this->getEntityManager()->createQueryBuilder()
            ->select('sessionsinprogresspresent.id')
            ->from(Session::class, 'sessionsinprogresspresent')
            ->join('sessionsinprogresspresent.user', 'userinprogresspresent')
            ->groupBy('userinprogresspresent.id')
            ->andWhere(
                $qb->expr()->eq('sessionsinprogresspresent.isPresent', 1)
            )
            ->andHaving(
                $qb->expr()->lt($qb->expr()->count('sessionsinprogresspresent.id'), 3)
            );
        $usersWithSessions = $this->getEntityManager()->createQueryBuilder()
            ->select('userinprogress.id')
            ->from(Session::class, 'sessionsinprogress')
            ->join('sessionsinprogress.user', 'userinprogress')
            ->groupBy('userinprogress.id')
            ->andHaving(
                $qb->expr()->lt($qb->expr()->count('sessionsinprogress.id'), 3)
            );
        $qb
            ->leftjoin('m.sessions', 's')
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->orX(
                    $qb->expr()->eq('li.state', ':trialSubmitted'),
                    $qb->expr()->eq('li.state', ':trialReceived'),
                ),
                $qb->expr()->orX(
                    $qb->expr()->isNull('s'),
                    $qb->expr()->in('m.id', $usersWithSessions->getDQL()),
                    $qb->expr()->in('m.id', $usersWithSessionsPresent->getDQL())
                )
            )
            ->setParameter('season', $season)
            ->setParameter('trialSubmitted', LicenceStateEnum::TRIAL_FILE_SUBMITTED)
            ->setParameter('trialReceived', LicenceStateEnum::TRIAL_FILE_RECEIVED)
        ;
    }

    public function filterTestinComplete(QueryBuilder $qb, int $season): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->eq('li.state', ':trialValidate'),
            )
            ->setParameter('season', $season)
            ->setParameter('trialValidate', LicenceStateEnum::TRIAL_COMPLETED)
        ;
    }


    public function filterNew(QueryBuilder $qb, int $season): void
    {
        $usersWhithOnlyOneLicence = $this->getEntityManager()->createQueryBuilder()
            ->select('user')
            ->from(User::class, 'user')
            ->join('user.licences', 'userLicence')
            ->groupBy('user.id')
            ->andHaving(
                $qb->expr()->eq($qb->expr()->count('userLicence.id'), 1),
                $qb->expr()->eq($qb->expr()->max('userLicence.season'), ':season'),
            );

        $qb
            ->andWhere(
                $qb->expr()->eq('li.state', ':statusNew'),
                $qb->expr()->in('m', $usersWhithOnlyOneLicence->getDQL()),
            )
            ->setParameter('statusNew', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
            ->setParameter('season', $season)
            ->orderBy('i.name', 'ASC')
        ;
    }

    public function filterRenew(QueryBuilder $qb, int $season): void
    {
        $usersWhithMoreThanLicence = $this->getEntityManager()->createQueryBuilder()
            ->select('user')
            ->from(User::class, 'user')
            ->join('user.licences', 'userLicence')
            ->groupBy('user.id')
            ->andHaving(
                $qb->expr()->gt($qb->expr()->count('userLicence.id'), 1),
            );

        $qb
            ->andWhere(
                $qb->expr()->eq('li.state', ':statusRenew'),
                $qb->expr()->in('m', $usersWhithMoreThanLicence->getDQL()),
                $qb->expr()->eq('li.season', ':season'),
            )
            ->setParameter('statusRenew', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
            ->setParameter('season', $season)
            ->orderBy('i.name', 'ASC')
        ;
    }

    public function filterWaitingRenew(QueryBuilder $qb, int $currentSeason): void
    {
        $usersWhithCurrentSeasonLicence = $this->getEntityManager()->createQueryBuilder()
            ->select('user')
            ->from(User::class, 'user')
            ->join('user.licences', 'userLicence')
            ->andWhere(
                $qb->expr()->eq('userLicence.season', ':currentSeason'),
                $qb->expr()->orX(
                    $qb->expr()->eq('userLicence.state', ':stateSubmitted'),
                    $qb->expr()->eq('userLicence.state', ':stateValidated'),
                    $qb->expr()->eq('userLicence.state', ':stateSentToFederation'),
                )
            );

        $qb
            ->andWhere(
                $qb->expr()->orX(
                    $qb->expr()->eq('li.state', ':stateValidated'),
                    $qb->expr()->eq('li.state', ':stateSentToFederation'),
                    $qb->expr()->eq('li.state', ':stateExpired'),
                ),
                $qb->expr()->eq('li.season', ':previousSeason'),
                $qb->expr()->notIn('m', $usersWhithCurrentSeasonLicence->getDQL()),
            )
            ->setParameter('previousSeason', $currentSeason - 1)
            ->setParameter('currentSeason', $currentSeason)
            ->setParameter('stateSubmitted', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
            ->setParameter('stateValidated', LicenceStateEnum::YEARLY_FILE_RECEIVED)
            ->setParameter('stateSentToFederation', LicenceStateEnum::YEARLY_FILE_REGISTRED)
            ->setParameter('stateExpired', LicenceStateEnum::EXPIRED)
            ->orderBy('i.name', 'ASC')
        ;
    }

    public function filterInProcessing(QueryBuilder $qb, int $season): void
    {
        $qb
            ->leftjoin('m.sessions', 's')
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->orx(
                    $qb->expr()->eq('li.state', ':stateTrialPending'),
                    $qb->expr()->eq('li.state', ':stateYearlyPending'),
                )
            )
            ->setParameter('season', $season)
            ->setParameter('stateTrialPending', LicenceStateEnum::TRIAL_FILE_PENDING)
            ->setParameter('stateYearlyPending', LicenceStateEnum::YEARLY_FILE_PENDING)
        ;
    }

    public function filterToRegister(QueryBuilder $qb, int $season): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('li.season', ':season'),
                $qb->expr()->eq('li.state', ':yearlyReceived'),
            )
            ->setParameter('season', $season)
            ->setParameter('yearlyReceived', LicenceStateEnum::YEARLY_FILE_RECEIVED)
        ;
    }

    public function filterRegistrationBySeason(QueryBuilder $qb, int $season): void
    {
        $qb
            ->orWhere(
                $qb->expr()->andX(
                    $qb->expr()->eq('li.state', ':stateYearlySubmitted'),
                    $qb->expr()->eq('li.season', ':season')
                ),
                $qb->expr()->andX(
                    $qb->expr()->orX(
                        $qb->expr()->eq('li.state', ':stateTrialSubmitted'),
                        $qb->expr()->eq('li.state', ':stateTrialValidated'),
                    ),
                    $qb->expr()->eq('li.season', ':season')
                ),
            )
            ->setParameter('season', $season)
            ->setParameter('stateTrialSubmitted', LicenceStateEnum::TRIAL_FILE_SUBMITTED)
            ->setParameter('stateTrialValidated', LicenceStateEnum::TRIAL_FILE_RECEIVED)
            ->setParameter('stateYearlySubmitted', LicenceStateEnum::YEARLY_FILE_SUBMITTED)
        ;
    }

    public function filterNotValidate(QueryBuilder $qb): void
    {
        $qb->andWhere(
            $qb->expr()->eq('li.currentSeasonForm', ':currentSeasonForm')
        )
            ->setParameter('currentSeasonForm', false)
        ;
    }

    public function filterTerm(QueryBuilder $qb, string $term): void
    {
        $qb->andWhere(
            $qb->expr()->orX(
                $qb->expr()->like('LOWER(i.name)', ':term'),
                $qb->expr()->like('LOWER(i.firstName)', ':term'),
            )
        )
        ->setParameter('term', sprintf('%%%s%%', strtolower($term)));
    }

    public function filterActivity(QueryBuilder $qb, BikeRide $activity): void
    {
        $qb
            ->select(['m as member', 'se.availability as availability'])
            ->leftJoin('m.sessions', 'se', 'WITH', (new Expr())->in('se.id', $this->getSubQueryActivitySessions()->getDQL()))
            ->setParameter('activity', $activity)
        ;
    }

    public function filterActivityAndAvailability(QueryBuilder $qb, BikeRide $activity, AvailabilityEnum $availability): void
    {
        $qb
            ->select(['m as member', 'se.availability as availability'])
            ->leftJoin('m.sessions', 'se')
            ->leftJoin('se.cluster', 'cl')
            ->leftJoin('cl.bikeRide', 'br')
            ->andWhere(
                (new Expr())->eq('se.availability', ':availability'),
                (new Expr())->eq('cl.bikeRide', ':activity'),
            )
            ->setParameter('activity', $activity)
            ->setParameter('availability', $availability)
        ;
    }

    public function filterActivityAndUnavailability(QueryBuilder $qb, BikeRide $activity): void
    {
        $availability = AvailabilityEnum::UNAVAILABLE;
        $qb
            ->select(['m as member', 'se.availability as availability'])
            ->leftJoin('m.sessions', 'se', 'WITH', (new Expr())->in('se.id', $this->getSubQueryActivitySessionsByAvailability()->getDQL()))
            ->setParameter('activity', $activity)
            ->setParameter('availability', $availability)
        ;
    }

    private function getSubQueryActivitySessionsByAvailability(): QueryBuilder
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('brse.id')
            ->from(Session::class, 'brse')
            ->leftJoin('brse.cluster', 'cl')
            ->leftJoin('cl.bikeRide', 'br')
            ->andWhere(
                (new Expr())->eq('br.id', ':activity'),
                (new Expr())->eq('brse.availability', ':availability'),
            );
    }

    private function getSubQueryActivitySessions(): QueryBuilder
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('brse.id')
            ->from(Session::class, 'brse')
            ->leftJoin('brse.cluster', 'cl')
            ->leftJoin('cl.bikeRide', 'br')
            ->andWhere(
                (new Expr())->eq('br.id', ':activity'),
            );
    }

    public function filterLevelType(QueryBuilder $qb, LevelType $levelType): void
    {
        $qb
            ->andWhere(
                (new Expr())->eq('le.type', ':levelType'),
            )
            ->setParameter('levelType', $levelType)
        ;
    }

    public function countByLevelAndSeason(Level $level, int $season): int
    {
        return $this->createQueryBuilder('m')
            ->select((new Expr())->count('m'))
            ->join('m.licences', 'li')
            ->andWhere(
                (new Expr())->eq('m.level', ':level'),
                (new Expr())->eq('li.season', ':season')
            )
            ->setParameter('level', $level)
            ->setParameter('season', $season)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findFramersByBikeRide(BikeRide $activity): array
    {
        return $this->createQueryBuilder('mbr')
            ->select(
                sprintf('%s as count', (new Expr())->count('mbr')),
                'SUM(CASE WHEN se.availability = \'registered\' THEN 1 ELSE 0 END) as registered',
                'SUM(CASE WHEN se.availability = \'available\' THEN 1 ELSE 0 END) as available'
            )
            ->leftJoin('mbr.sessions', 'se', 'WITH', (new Expr())->in('se.id', $this->getSubQueryActivitySessions()->getDQL()))
            ->join('mbr.level', 'le')
            ->andWhere(
                (new Expr())->eq('le.type', ':levelType'),
            )
            ->setParameter('activity', $activity)
            ->setParameter('levelType', LevelType::FRAME)
            ->getQuery()
            ->getSingleResult();
        ;
    }



    public function findEvaluablesByCluster(Cluster $cluster): array
    {
        return $this->createQueryBuilder('mbr')
        ->select('DISTINCT mbr', 'le', 'mbrsk', 'sk')
        ->innerJoin('mbr.level', 'le')
        ->innerJoin(
            Session::class,
            'usrse',
            'WITH',
            (new  Expr())->andX(
                (new Expr())->eq('usrse.user', 'mbr'),
                (new Expr())->eq('usrse.cluster', ':cluster'),
                (new Expr())->eq('usrse.isPresent', ':isPresent'),
            )
        )
        ->leftJoin('mbr.memberSkills', 'mbrsk')
        ->leftJoin('mbrsk.skill', 'sk')
        ->leftJoin('sk.clusters', 'skcl', 'WITH', 'skcl = :cluster')
        ->andWhere(
            (new Expr())->eq('le.type', ':levelType'),
            (new Expr())->orX(
                (new Expr())->isNotNull('skcl.id'),
                (new Expr())->isNull('mbrsk.id'),
            )
        )
        ->setParameter('cluster', $cluster)
        ->setParameter('levelType', LevelType::SCHOOL)
        ->setParameter('isPresent', true)
        ->getQuery()
        ->getResult();
    }

    public function findRespondantsBySurvey(Survey $survey): array
    {
        return $this->createQueryBuilder('mbr')
            ->join(SurveyResponse::class, 'sr', 'WITH', (new Expr())->eq('sr.member', 'mbr.id'))
            ->join('sr.surveyIssue', 'si')
            ->andWhere(
                (new Expr())->eq('si.survey', ':survey')
            )
            ->setParameter('survey', $survey)
            ->getQuery()
            ->getResult();
    }
}
