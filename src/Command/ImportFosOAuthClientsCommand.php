<?php

namespace App\Command;

use App\Entity\Client as FosClient;
use Doctrine\ORM\EntityManagerInterface;
use League\Bundle\OAuth2ServerBundle\Manager\ClientManagerInterface;
use League\Bundle\OAuth2ServerBundle\Model\Client;
use League\Bundle\OAuth2ServerBundle\ValueObject\Grant;
use League\Bundle\OAuth2ServerBundle\ValueObject\RedirectUri;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

/**
 * Copies the OAuth clients of the 3.4 site (FOSOAuthServerBundle,
 * oauth2_client) to league/oauth2-server-bundle (league_oauth2_client).
 * Apps keep their client id ("<id>_<random_id>") and secret (stored
 * hashed, as league requires). Clients already copied are skipped, so it
 * can run again. Issued tokens can't be copied: users authorize the app
 * once more.
 */
#[AsCommand(name: 'app:oauth:import-fos-clients', description: 'Copy the FOSOAuthServer clients to the league OAuth2 server')]
class ImportFosOAuthClientsCommand extends Command
{
    // FOSOAuthServer (OAuth2 library) grant names => league grant names
    private const GRANTS = [
        'authorization_code' => 'authorization_code',
        'refresh_token' => 'refresh_token',
        'client_credentials' => 'client_credentials',
        'password' => 'password',
        'token' => 'implicit',
    ];

    public function __construct(
        private EntityManagerInterface $em,
        private ClientManagerInterface $clientManager,
        #[Autowire(service: 'league.oauth2_server.password_hasher')]
        private PasswordHasherInterface $secretHasher,
        #[Autowire('%oauth_enable_password_grant%')]
        private bool $passwordGrantEnabled = false,
        #[Autowire('%oauth_enable_implicit_grant%')]
        private bool $implicitGrantEnabled = false,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Save the clients (without it, only show what would be copied)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $force = $input->getOption('force');
        $disabled = array_keys(array_filter(['password' => !$this->passwordGrantEnabled, 'implicit' => !$this->implicitGrantEnabled]));

        $copied = $skipped = 0;
        foreach ($this->em->getRepository(FosClient::class)->findAll() as $fos) {
            $identifier = $fos->getPublicId();
            if (null !== $this->clientManager->find($identifier)) {
                ++$skipped;
                continue;
            }

            $grants = [];
            foreach ($fos->getAllowedGrantTypes() as $grant) {
                if (!isset(self::GRANTS[$grant])) {
                    $io->warning(sprintf('Client %s (%s): grant type "%s" has no league equivalent, left out.', $identifier, $fos->getName(), $grant));
                    continue;
                }
                $grants[] = self::GRANTS[$grant];
            }
            foreach (array_intersect($grants, $disabled) as $grant) {
                $io->warning(sprintf('Client %s (%s) uses the %s grant, which is disabled in league_oauth2_server.yaml.', $identifier, $fos->getName(), $grant));
            }

            $redirectUris = [];
            foreach ($fos->getRedirectUris() as $uri) {
                try {
                    $redirectUris[] = new RedirectUri($uri);
                } catch (\RuntimeException $e) {
                    $io->warning(sprintf('Client %s (%s): %s Left out.', $identifier, $fos->getName(), $e->getMessage()));
                }
            }

            $io->writeln(sprintf('%s %s "%s" grants=[%s] redirect_uris=[%s]', $force ? 'Copying' : 'Would copy', $identifier, $fos->getName(),
                implode(', ', $grants), implode(', ', array_map('strval', $redirectUris))));

            if ($force) {
                $client = new Client((string) $fos->getName(), $identifier, $this->secretHasher->hash((string) $fos->getSecret()));
                $client->setGrants(...array_map(fn ($g) => new Grant($g), array_unique($grants)));
                $client->setRedirectUris(...$redirectUris);
                $client->setActive(true);
                $this->clientManager->save($client);
            }
            ++$copied;
        }

        $io->success(sprintf('%d client(s) %s, %d already there.', $copied, $force ? 'copied' : 'to copy (run with --force to save)', $skipped));

        return Command::SUCCESS;
    }
}
