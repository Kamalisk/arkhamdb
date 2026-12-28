<?php

namespace App\Tests\Controller;

use App\Controller\SocialController;
use App\Entity\Cycle;
use App\Entity\Pack;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Result;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\ObjectRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;

/**
 * Which packs are ticked in the advanced decklist search. No database: the
 * site has two packs here, the Core Set (1) and Core Set 2026 (97).
 */
final class DecklistSearchFormTest extends TestCase
{
    public function testEveryPackIsTickedByDefault(): void
    {
        $form = $this->searchForm([]);

        $this->assertSame(['1' => true, '1-2' => true, '97' => true], $form['ticked']);
        $this->assertSame([3, 0], [$form['on'], $form['off']]);
    }

    public function testPacksFromTheUrlAreKept(): void
    {
        $form = $this->searchForm(['packs' => ['1', '97']]);

        $this->assertSame(['1' => true, '1-2' => false, '97' => true], $form['ticked']);
        $this->assertSame([2, 1], [$form['on'], $form['off']]);
    }

    /** Runs the private searchForm() and returns what it gives the template. */
    private function searchForm(array $query): array
    {
        $cycle = new Cycle();
        $cycle->setName('Core');
        $cycle->setPosition(1);
        foreach ([1 => 'core', 97 => 'core_2026'] as $id => $code) {
            $pack = new Pack();
            (new \ReflectionProperty(Pack::class, 'id'))->setValue($pack, $id);
            $pack->setCode($code);
            $pack->setName($code);
            $cycle->addPack($pack);
        }

        $result = $this->createStub(Result::class);
        $result->method('fetchFirstColumn')->willReturn([1, 97]);
        $result->method('fetchAllAssociative')->willReturn([]);
        $connection = $this->createStub(Connection::class);
        $connection->method('executeQuery')->willReturn($result);
        $repository = $this->createStub(ObjectRepository::class);
        $repository->method('findBy')->willReturn([$cycle]);
        $doctrine = $this->createStub(ManagerRegistry::class);
        $doctrine->method('getConnection')->willReturn($connection);
        $doctrine->method('getRepository')->willReturn($repository);

        $params = [];
        $twig = $this->createStub(Environment::class);
        $twig->method('render')->willReturnCallback(function (string $name, array $context) use (&$params): string {
            $params = $context;

            return '';
        });

        $container = new Container();
        $container->set('doctrine', $doctrine);
        $container->set('twig', $twig);
        $controller = new SocialController();
        $controller->setContainer($container);
        (new \ReflectionMethod($controller, 'searchForm'))->invoke($controller, new Request($query));

        $params['ticked'] = array_column($params['allowed'][0]['packs'], 'checked', 'id');

        return $params;
    }
}
