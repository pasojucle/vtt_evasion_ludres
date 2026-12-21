<?php

namespace App\Repository;

use App\Entity\ContentWidget;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ContentWidget>
 */
class ContentWidgetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContentWidget::class);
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
}
