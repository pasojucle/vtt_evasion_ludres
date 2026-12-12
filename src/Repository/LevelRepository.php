<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Enum\LevelType;
use App\Entity\Level;
use App\Repository\Interface\LevelRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Level|null find($id, $lockMode = null, $lockVersion = null)
 * @method Level|null findOneBy(array $criteria, array $orderBy = null)
 * @method Level[]    findAll()
 * @method Level[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class LevelRepository extends ServiceEntityRepository implements LevelRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Level::class);
    }

    public function save(Level $level, bool $flush = true): void
    {
        $this->getEntityManager()->persist($level);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }

    public function remove(Level $level, bool $flush = true): void
    {
        $this->getEntityManager()->remove($level);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOneById(int $id): ?Level
    {
        return $this->createQueryBuilder('le')
            ->andWhere(
                (new Expr())->eq('le.id', ':id')
            )
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findLevelQuery(LevelType $type): QueryBuilder
    {
        return $this->createQueryBuilder('l')
            ->andWhere(
                (new Expr())->eq('l.type', ':type'),
                (new Expr())->isNull('l.deletedAt'),
            )
            ->setParameter('type', $type)
            ->orderBy('l.orderBy', 'ASC')
            ->addOrderBy('l.title', 'ASC')
        ;
    }

    /**
     * @return Level[] Returns an array of Level objects
     */
    public function findByType(LevelType $type): array
    {
        $qb = $this->findLevelQuery($type);

        return $qb
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByIds(array $ids): array
    {
        return $this->createQueryBuilder('le')
            ->andWhere(
                (new Expr())->in('le.id', ':ids')
            )
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Level[] Returns an array of Level objects
     */
    public function findAllTypeMember(): array
    {
        $qb = $this->findLevelQuery(LevelType::SCHOOL);

        return $qb
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Level[] Returns an array of Level objects
     */
    public function findAllTypeMemberNotProtected(): array
    {
        $qb = $this->findLevelQuery(LevelType::SCHOOL);

        return $qb
            ->andWhere(
                $qb->expr()->eq('l.isProtected', 0)
            )
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Level[] Returns an array of Level objects
     */
    public function findAllTypeFramer(): array
    {
        $qb = $this->findLevelQuery(LevelType::FRAME);

        return $qb
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * @return Level[] Returns an array of Level objects
     */
    public function findAll(): array
    {
        return $this->createQueryBuilder('l')
            ->andWhere(
                (new Expr())->isNull('l.deletedAt'),
            )
            ->addOrderBy('l.type', 'ASC')
            ->addOrderBy('l.orderBy', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    public function findNexOrderByType(LevelType $type): int
    {
        $nexOrder = 0;
        $maxOrder = $this->createQueryBuilder('l')
            ->select('MAX(l.orderBy)')
            ->andWhere(
                (new Expr())->eq('l.type', ':type')
            )
            ->setParameter('type', $type)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        if (null !== $maxOrder) {
            $maxOrder = (int) $maxOrder;
            $nexOrder = $maxOrder + 1;
        }

        return $nexOrder;
    }

    private function findDefaultByType(LevelType $type): ?Level
    {
        try {
            return $this->createQueryBuilder('l')
                ->andWhere(
                    (new Expr())->eq('l.type', ':type'),
                    (new Expr())->eq('l.isProtected', 1)
                )
                ->setParameter('type', $type)
                ->getQuery()
                ->getOneOrNullResult()
        ;
        } catch (NonUniqueResultException $e) {
            return null;
        }
    }

    public function findAwaitingEvaluation(): ?Level
    {
        return $this->findDefaultByType(LevelType::SCHOOL);
    }

    public function findUnframedAdult(): ?Level
    {
        return $this->findDefaultByType(LevelType::ADULT);
    }

    public function getLevelQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('le');
    }

    public function filterType(QueryBuilder $qb, LevelType $type): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('le.type', ':type')
            )
            ->setParameter('type', $type);
    }

    public function filterSortByTitle(QueryBuilder $qb, string $sort): void
    {
        $direction = strtoupper($sort) === 'ASC' ? 'ASC' : 'DESC';
        $qb
            ->orderBy('le.title', $direction);
    }

    public function filterSortByPosition(QueryBuilder $qb): void
    {
        $qb
            ->orderBy('le.orderBy', 'ASC');
    }

    public function filterActive(QueryBuilder $qb): void
    {
        $qb->andWhere(
            $qb->expr()->isNull('le.deletedAt')
        );
    }
}
