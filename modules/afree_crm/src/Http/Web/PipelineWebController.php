<?php

declare(strict_types=1);

namespace Afree\Crm\Http\Web;

use Afree\Base\Contracts\Authorization\Authorizer;
use Afree\Base\Contracts\Navigation\Navigation;
use Afree\Crm\Application\GetPipeline;
use Afree\Crm\Domain\OpportunityStage;
use Afree\Crm\Http\Web\Concerns\HandlesCrmWeb;
use Afree\Crm\Infrastructure\Opportunity;
use Afree\Partners\Contracts\PartnerDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Home of the module: the pipeline board, one column per open stage. */
final class PipelineWebController
{
    use HandlesCrmWeb;

    private const int CARDS_PER_STAGE = 50;

    public function index(
        Request $request,
        GetPipeline $getPipeline,
        Navigation $navigation,
        Authorizer $authorizer,
        PartnerDirectory $partners,
    ): View {
        $columns = [];

        foreach (OpportunityStage::openStages() as $stage) {
            $columns[$stage->value] = Opportunity::query()
                ->where('stage', $stage->value)
                ->orderByRaw('expected_close_date IS NULL')
                ->orderBy('expected_close_date')
                ->orderBy('id')
                ->limit(self::CARDS_PER_STAGE)
                ->get();
        }

        $summary = [];

        foreach ($getPipeline()['stages'] as $stage) {
            $summary[$stage['stage']] = $stage;
        }

        /** @var view-string $view */
        $view = 'crm::crm.pipeline';

        return view($view, [
            'navigation' => $this->navigation($request, $navigation),
            'abilities' => $this->abilities($request, $authorizer),
            'columns' => $columns,
            'summary' => $summary,
            'partners' => $this->partners($partners, collect($columns)->flatten()->pluck('partner_id')),
        ]);
    }
}
