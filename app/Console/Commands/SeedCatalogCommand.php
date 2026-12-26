<?php

namespace App\Console\Commands;

use App\Support\CatalogSeedRuns;
use Illuminate\Console\Command;

class SeedCatalogCommand extends Command
{
    protected $signature = 'nexus:seed-catalog
                            {--again=* : Roda de novo um seeder de dados que já rodou (nome curto, ex.: EmbuMarkings2027Seeder). Pode duplicar ou sobrescrever dados editados}';

    protected $description = 'Permissões em todo deploy; agenda, avisos, servos, marcações e tipos só na primeira vez. Não cria admin nem regional demo.';

    public function handle(): int
    {
        $again = [];
        foreach ((array) $this->option('again') as $name) {
            $seeder = CatalogSeedRuns::resolve((string) $name);
            if ($seeder === null) {
                $this->error('Seeder desconhecido em --again: '.$name.'. Use um destes: '.implode(', ', array_map('class_basename', CatalogSeedRuns::ONCE)));

                return self::FAILURE;
            }
            $again[] = $seeder;
        }

        foreach (CatalogSeedRuns::ALWAYS as $seeder) {
            if (($code = $this->seed($seeder)) !== self::SUCCESS) {
                return $code;
            }
        }

        foreach (CatalogSeedRuns::ONCE as $seeder) {
            $forced = in_array($seeder, $again, true);
            if (! $forced && CatalogSeedRuns::hasRun($seeder)) {
                $this->line('Já rodou, não repete: '.class_basename($seeder));

                continue;
            }
            if (($code = $this->seed($seeder)) !== self::SUCCESS) {
                return $code;
            }
            CatalogSeedRuns::markRun($seeder, $forced ? 'Rodado de novo com --again.' : null);
        }

        $this->info('Catálogo de produção atualizado.');

        return self::SUCCESS;
    }

    private function seed(string $seeder): int
    {
        return $this->call('db:seed', ['--class' => $seeder, '--force' => true]);
    }
}
