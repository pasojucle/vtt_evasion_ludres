<?php

namespace App\Command;

use App\Entity\Parameter;
use App\Repository\ParameterRepository;
use App\Service\CommandLineService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

#[AsCommand(
    name: 'website:update',
    description: 'Met à jour le site (git, composer, migrations, assets)',
)]
class UpdateCommand
{
    private const COMMANDS = [
        ['cmd' => ['doctrine:migrations:migrate', '--no-interaction'], 'onlyOne' => false],
        ['cmd' => ['geo:load:data'], 'onlyOne' => true],
        ['cmd' => ['geo:convert:town'], 'onlyOne' => true],
        ['cmd' => ['media:migrate-location'], 'onlyOne' => true],
        ['cmd' => ['ux:icons:lock'], 'onlyOne' => false],
        ['cmd' => ['tailwind:build'], 'onlyOne' => false],
        ['cmd' => ['asset-map:compile'], 'onlyOne' => false],
    ];

    public function __construct(
        private ParameterRepository $parameterRepository,
        private EntityManagerInterface $entityManager,
        private CommandLineService $commandLineService,
        private Filesystem $filesystem,
        #[Autowire('%cmd_directory_path%')]
        private string $cmdDirectoryPath,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Mise à jour du site web');
        $this->setMaintenance(true, $io);

        try {
            $this->runProcess(['git', 'reset', '--hard'], $io);
            $this->runProcess(['git', 'pull'], $io);

            $io->info('Version PHP : ' . $this->commandLineService->getPhpVersion());

            $binary = $this->commandLineService->getBinay();
            $composerCmd = ('patrick' === get_current_user())
                ? ['composer', 'install']
                : [$binary, '../composer.phar', 'install', '--no-dev', '--optimize-autoloader', '--no-interaction'];

            $this->runProcess($composerCmd, $io);

            $this->filesystem->mkdir($this->cmdDirectoryPath);



            foreach (self::COMMANDS as $item) {
                $cmdName = $item['cmd'][0];
                $lockFile = rtrim($this->cmdDirectoryPath, '/') . '/' . str_replace(':', '_', $cmdName) . '.lock';

                if ($item['onlyOne'] && $this->filesystem->exists($lockFile)) {
                    $io->text(sprintf('<comment>Ignoré (déjà exécuté) :</comment> %s', $cmdName));
                    continue;
                }

                $this->runProcess([$binary, 'bin/console', ...$item['cmd']], $io);

                if ($item['onlyOne']) {
                    $this->filesystem->touch($lockFile);
                }
            }

            $this->setMaintenance(false, $io);
            $io->success('Mise à jour effectuée avec succès.');

            return Command::SUCCESS;
        } catch (ProcessFailedException $e) {
            $io->error('La mise à jour a échoué. Le site reste en mode maintenance.');
            $io->writeln($e->getMessage());

            return Command::FAILURE;
        }
    }

    private function runProcess(array $command, SymfonyStyle $io): void
    {
        $io->section('Exécution : ' . implode(' ', $command));

        $process = new Process($command, $this->projectDir);
        $process->setTimeout(300);

        $process->mustRun(function (string $type, string $buffer) use ($io): void {
            $io->write($buffer);
        });
    }

    private function setMaintenance(bool $enabled, SymfonyStyle $io): void
    {
        $maintenance = $this->parameterRepository->find('MAINTENANCE_MODE');

        if (!$maintenance instanceof Parameter) {
            $io->warning('Paramètre MAINTENANCE_MODE introuvable en base de données.');
            return;
        }

        $maintenance->setValue($enabled ? '1' : '0');
        $this->entityManager->flush();

        $io->note($enabled ? 'Site passé en mode maintenance.' : 'Mode maintenance désactivé.');
    }
}
