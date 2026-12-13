<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\RegistrationStepGroup;
use App\Repository\Interface\RegistrationStepGroupRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method RegistrationStepGroup|null find($id, $lockMode = null, $lockVersion = null)
 * @method RegistrationStepGroup|null findOneBy(array $criteria, array $orderBy = null)
 * @method RegistrationStepGroup[]    findAll()
 * @method RegistrationStepGroup[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RegistrationStepGroupRepository extends ServiceEntityRepository implements RegistrationStepGroupRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RegistrationStepGroup::class);
    }

    public function save(RegistrationStepGroup $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    public function remove(RegistrationStepGroup $entity, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByIds(array $ids): array
    {
        return $this->createQueryBuilder('rsg')
            ->andWhere(
                (new Expr())->in('rsg.id', ':ids')
            )
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findNexOrder(): int
    {
        $nexOrder = 0;
        $maxOrder = $this->createQueryBuilder('rsg')
            ->select('MAX(rsg.orderBy)')
            ->getQuery()
            ->getSingleScalarResult()
        ;

        if (null !== $maxOrder) {
            $maxOrder = (int) $maxOrder;
            $nexOrder = $maxOrder + 1;
        }

        return $nexOrder;
    }

    /**
     * @return RegistrationStepGroup[] Returns an array of RegistrationStepGroup objects
     */
    public function findAll(): array
    {
        return $this->createQueryBuilder('rsg')
            ->join('rsg.registrationSteps', 'rs')->addSelect('rs')
            ->OrderBy('rsg.orderBy', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function getRegistrationStepGroupQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('rsg')
            ->orderBy('rsg.orderBy', 'ASC');
    }

    public function filterName(QueryBuilder $qb, string $term): void
    {
        $qb
            ->andWhere(
                $qb->expr()->like('LOWER(rsg.title)', ':term')
            )
            ->setParameter('term', '%' . strtolower($term) . '%');
    }
}
