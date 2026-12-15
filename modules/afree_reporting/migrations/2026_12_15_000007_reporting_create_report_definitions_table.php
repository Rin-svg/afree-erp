<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rapports prédéfinis, communs à toutes les organisations.
     * Le calcul de chaque rapport est dans Afree\Reporting\Application\Reports\ReportCatalog.
     */
    private const array DEFINITIONS = [
        ['ventes_par_client', 'Ventes par client', 'Chiffre d\'affaires hors taxes et nombre de commandes par client sur la période.', 'afree_sales'],
        ['ventes_par_produit', 'Ventes par produit', 'Quantités vendues et chiffre d\'affaires hors taxes par produit sur la période.', 'afree_sales'],
        ['factures_impayees', 'Factures impayées', 'Factures émises qui ne sont pas encore entièrement payées, avec le reste à payer.', 'afree_billing'],
        ['mouvements_de_stock', 'Mouvements de stock', 'Entrées, sorties et variation nette du stock par produit sur la période.', 'afree_inventory'],
        ['effectifs_par_departement', 'Effectifs par département', 'Nombre d\'employés embauchés jusqu\'à la fin de la période, par département.', 'afree_hr'],
    ];

    public function up(): void
    {
        Schema::create('reporting_report_definitions', function (Blueprint $table): void {
            $table->string('code', 64)->primary();
            $table->string('name', 120);
            $table->string('description', 500);
            $table->string('source_module', 64);
            $table->timestampsTz();
        });

        $now = now();
        foreach (self::DEFINITIONS as [$code, $name, $description, $sourceModule]) {
            DB::table('reporting_report_definitions')->insert([
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'source_module' => $sourceModule,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reporting_report_definitions');
    }
};
