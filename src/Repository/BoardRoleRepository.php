<?php

namespace App\Repository;

use App\Entity\BoardRole;
use App\Repository\Interface\BoardRoleRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BoardRole>
 *
 * @method BoardRole|null find($id, $lockMode = null, $lockVersion = null)
 * @method BoardRole|null findOneBy(array $criteria, array $orderBy = null)
 * @method BoardRole[]    findAll()
 * @method BoardRole[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BoardRoleRepository extends ServiceEntityRepository implements BoardRoleRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BoardRole::class);
    }

    public function save(BoardRole $entity, bool $flush = true): void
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

    public function remove(BoardRole $entity, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findBoardRoleQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('br');
    }

    public function findAllOrdered(): array
    {
        return $this->findBoardRoleQuery()
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByIds(array $ids): array
    {
        return $this->findBoardRoleQuery()
            ->andWhere(
                (new Expr())->in('br.id', ':ids')
            )
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findNexOrder(): int
    {
        $nexOrder = 0;
        $maxOrder = $this->createQueryBuilder('br')
            ->select('MAX(br.orderBy)')
            ->getQuery()
            ->getSingleScalarResult()
        ;

        if (null !== $maxOrder) {
            $maxOrder = (int) $maxOrder;
            $nexOrder = $maxOrder + 1;
        }

        return $nexOrder;
    }

    public function getBoardRoleQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('br');
    }

    public function filterName(QueryBuilder $qb, string $term): void
    {
        $qb
            ->andWhere(
                $qb->expr()->like('LOWER(br.name)', ':term')
            )
            ->setParameter('term', '%' . strtolower($term) . '%');
    }

    public function filterSortByName(QueryBuilder $qb, string $sort): void
    {
        $direction = strtoupper($sort) === 'ASC' ? 'ASC' : 'DESC';
        $qb
            ->orderBy('br.name', $direction);
    }

    public function filterSortByOrder(QueryBuilder $qb): void
    {
        $qb
            ->orderBy('br.orderBy', 'ASC');
    }

    public function filterActive(QueryBuilder $qb): void
    {
        $qb->andWhere(
            $qb->expr()->isNull('br.deletedAt')
        );
    }
}
