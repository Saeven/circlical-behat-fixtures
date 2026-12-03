<?php

namespace Spec\CirclicalBehatFixtures\Resources;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\Mapping\Driver\StaticPHPDriver;

final class SqliteEntityManager
{
    public static function create(): EntityManager
    {
        $config = new Configuration();
        $config->setMetadataDriverImpl(new StaticPHPDriver([__DIR__]));
        $config->setProxyDir(sys_get_temp_dir());
        $config->setProxyNamespace('CirclicalBehatFixturesSpecProxies');
        $config->setAutoGenerateProxyClasses(true);

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $entityManager = EntityManager::create($connection, $config);

        (new SchemaTool($entityManager))->createSchema([
            $entityManager->getClassMetadata(Gadget::class),
            $entityManager->getClassMetadata(Tag::class),
        ]);

        return $entityManager;
    }
}
