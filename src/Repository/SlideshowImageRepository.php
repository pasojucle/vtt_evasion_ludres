<?php

namespace App\Repository;

use App\Entity\Log;
use App\Entity\Member;
use App\Entity\SlideshowImage;
use App\Repository\Interface\SlideshowImageRepositoryInterface;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SlideshowImage>
 *
 * @method SlideshowImage|null find($id, $lockMode = null, $lockVersion = null)
 * @method SlideshowImage|null findOneBy(array $criteria, array $orderBy = null)
 * @method SlideshowImage[]    findAll()
 * @method SlideshowImage[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class SlideshowImageRepository extends ServiceEntityRepository implements SlideshowImageRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SlideshowImage::class);
    }

    public function save(SlideshowImage $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(SlideshowImage $entity, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return SlideshowImage[] Returns an array of SlideshowImage objects
     */
    public function findRoot(): array
    {
        return $this->createQueryBuilder('i')
           ->andWhere(
               (new Expr())->isNull('i.directory')
           )
           ->getQuery()
           ->getResult()
       ;
    }

    /**
     * @return SlideshowImage[] Returns an array of SlideshowImage objects
     */
    public function findOutOfPeriod(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere(
                (new Expr())->lt('i.createdAt', ':deadline')
            )
            ->setParameter('deadline', (new DateTime())->sub(new DateInterval('P1Y')))
            ->getQuery()
            ->getResult()
       ;
    }

    /**
     * @return SlideshowImage[] Returns an array of SlideshowImage objects
     */
    public function findAll(): array
    {
        return $this->createQueryBuilder('i')
            ->join('i.directory', 'd')
            ->orderBy('d.id', 'DESC')
            ->getQuery()
            ->getResult()
       ;
    }


    public function getTotal(): int
    {
        return $this->createQueryBuilder('i')
            ->select((new Expr())->count('i.id'))
            ->join('i.directory', 'd')
            ->orderBy('d.id', 'DESC')
            ->getQuery()
            ->getSingleScalarResult()
       ;
    }

    /**
     * @return SlideshowImage[] Returns an array of SlideshowImage objects
     */
    public function findGreaterThanDate(DateTimeImmutable $viewAt): array
    {
        return $this->createQueryBuilder('i')
            ->join('i.directory', 'd')
            ->andWhere(
                (new Expr())->gt('i.createdAt', ':viewAt')
            )
            ->setParameter('viewAt', $viewAt)
            ->orderBy('d.id', 'ASC')
            ->getQuery()
            ->getResult()
       ;
    }

    /**
     * @return SlideshowImage[] Returns an array of SlideshowImage objects
     */
    public function findNotViewedByUser(Member $member): array
    {
        $viewed = $this->getEntityManager()->createQueryBuilder()
            ->select('log.entityId')
            ->from(Log::class, 'log')
            ->andWhere(
                (new Expr())->eq('log.member', ':member'),
                (new Expr())->eq('log.entity', ':entityName')
            );

        $defaultIfNull = sprintf('COALESCE(%s, \'2020-01-01\')', (new Expr())->max('logMax.viewAt'));
        $latestView = $this->getEntityManager()->createQueryBuilder()
        // ->select((new Expr())->max('logMax.viewAt'))
            ->select($defaultIfNull)
            ->from(Log::class, 'logMax')
            ->andWhere(
                (new Expr())->eq('logMax.member', ':member'),
                (new Expr())->eq('logMax.entity', ':entityName'),
                (new Expr())->lt('logMax.viewAt', ':today'),
            );

        return $this->createQueryBuilder('i')
            ->andWhere(
                (new Expr())->notIn('i.id', $viewed->getDQL()),
                (new Expr())->gt('i.createdAt', (new Expr())->any($latestView->getDQL())),
            )
            ->setParameters(new ArrayCollection([
                new Parameter('member', $member),
                new Parameter('entityName', 'SlideshowImage'),
                new Parameter('today', (new DateTime())),
            ]))
            ->getQuery()
            ->getResult()
       ;
    }

    public function findOneByFilename(string $filename): ?SlideshowImage
    {
        try {
            return $this->createQueryBuilder('i')
                ->andWhere(
                    (new Expr())->eq('i.filename', ':filename')
                )
                ->setParameter('filename', $filename)
                ->getQuery()
                ->getOneOrNullResult();
        } catch (NonUniqueResultException) {
            return null;
        }
    }
}
