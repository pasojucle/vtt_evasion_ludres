<?php

namespace App\Repository;

use App\Entity\ContentWidget;
use App\Entity\Enum\ContentWidgetType;
use App\Repository\Interface\ContentWidgetRepositoryInterface;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ContentWidget>
 */
class ContentWidgetRepository extends ServiceEntityRepository implements ContentWidgetRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContentWidget::class);
    }

    public function save(ContentWidget $entity, bool $flush = true): void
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

    public function remove(ContentWidget $entity, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findAllOrdered(): array
    {
        return $this->getContentWidgetQuery()
            ->getQuery()
            ->getResult()
        ;
    }

    public function findByIds(array $ids): array
    {
        return $this->getContentWidgetQuery()
            ->andWhere(
                (new Expr())->in('cw.id', ':ids')
            )
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult()
        ;
    }

    public function findNexOrder(ContentWidgetType $type): int
    {
        $nexOrder = 0;
        $maxOrder = $this->createQueryBuilder('cw')
            ->select('MAX(br.orderBy)')
            ->andWhere(
                (new Expr())->eq('cw.type', ':type')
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

    public function findHomeContentWidgets(): array
    {
        $today = new \DateTime();
        $qb = $this->createQueryBuilder('wc');

        return $qb
            ->andWhere(
                $qb->expr()->eq('wc.content', ':route'),
                $qb->expr()->orX(
                    $qb->expr()->andX(
                        $qb->expr()->isNull('wc.startAt'),
                        $qb->expr()->isNull('wc.endAt')
                    ),
                    $qb->expr()->andX(
                        $qb->expr()->lte('wc.startAt', ':today'),
                        $qb->expr()->gte('wc.endAt', ':today')
                    )
                )
            )
            ->setParameters(new ArrayCollection([
                new Parameter('route', 'home'),
                new Parameter('today', $today->format('Y-m-d h:i:s'))
            ]))
            ->orderBy('wc.orderBy', 'ASC')
            ->getQuery()
            ->getResult()
            ;
    }

    public function getContentWidgetQuery(): QueryBuilder
    {
        return $this->createQueryBuilder('cw')
            ->orderBy('cw.orderBy', 'ASC');
    }

    public function filterTitle(QueryBuilder $qb, string $term): void
    {
        $qb
            ->andWhere(
                $qb->expr()->like('LOWER(cw.title)', ':term')
            )
            ->setParameter('term', '%' . strtolower($term) . '%');
    }

    public function filterType(QueryBuilder $qb, ContentWidgetType $type): void
    {
        $qb
            ->andWhere(
                $qb->expr()->eq('cw.type', ':type')
            )
            ->setParameter('type', $type);
    }

    public function filterEnabled(QueryBuilder $qb): void
    {
        $qb
            ->andWhere(
                $qb->expr()->isNull('cw.disabledAt'),
                $qb->expr()->orX(
                    $qb->expr()->isNull('cw.endAt'),
                    $qb->expr()->gte('cw.endAt', ':now'),
                )
            )
            ->setParameter('now', new DateTimeImmutable());
    }

    public function filterPeriod(QueryBuilder $qb, DateTimeImmutable $startAt, DateTimeImmutable $endAt): void
    {
        $qb
            ->andWhere(
                $qb->expr()->between('br.startAt', ':startAt', ':endAt')
            )
            ->setParameter('startAt', $startAt)
            ->setParameter('endAt', $endAt);
    }
}
