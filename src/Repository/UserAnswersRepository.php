<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserAnswers;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserAnswers>
 */
class UserAnswersRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserAnswers::class);
    }

    /**
     * @throws NonUniqueResultException
     */
    public function getAnswerByUserAndQuestionCode( $user, string $questionCode): ?UserAnswers
   {
       return $this->createQueryBuilder('a')
           ->leftJoin('a.question', 'q')
           ->andWhere('a.user = :user')
           ->setParameter('user', $user)
           ->andWhere('q.code = :code')
           ->setParameter('code', $questionCode)
           ->getQuery()
           ->getOneOrNullResult();



   }


}
